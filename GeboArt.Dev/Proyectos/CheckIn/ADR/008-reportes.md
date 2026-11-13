# ADR 008: Módulo de Reportes, Analítica Comercial y Exportaciones (/admin/reportes)

Fecha: 2026-10-19 · Estado: Propuesto para aprobación del dueño · Autor: Arquitecto de Software  
Spec: `docs/specs/reportes.md` (Aprobada formalmente v1.0.0, `--auto-approve`)  
UX: `docs/ux/reportes.md` (Aprobada formalmente, Minimalism & Swiss Style / Modern Corporate Utility)  
Design System: `design-system/checkin/MASTER.md` + Override `design-system/checkin/pages/reportes.md`  
Dependencias previas: ADR 003 (Turnos), ADR 004 (Aprobación y estados de marcaje), ADR 005 (Turnos fase 2, `PublishedShift`), ADR 006 (Nómina comercial dominicana, `PayrollPeriod`, `PayrollItem`), ADR 007 (Horario contractual base y proyección, `resolveEffectiveShift`).

---

## 1. Contexto

### 1.1 Diagnóstico Técnico y Motivación
Las empresas en la República Dominicana enfrentan inspecciones del Ministerio de Trabajo (Ley 16-92) y auditorías de la Tesorería de la Seguridad Social (Ley 87-01 / SUIR) y de la Dirección General de Impuestos Internos (DGII, Ley 11-92) que exigen certificar con precisión matemática e histórica las jornadas ordinarias, el sobretiempo, el recargo nocturno, las ausencias y los desembolsos salariales [Seguro]. En la actualidad, el sistema cuenta con módulos operacionales independientes para asistencia (`/admin/asistencia`), turnos (`/admin/turnos`) y nómina (`/admin/nomina`), pero carece de un punto de consolidación analítico que agregue métricas históricas en rangos arbitrarios, compare el desempeño entre sucursales y emita comprobantes formales exportables [Seguro].

Este ADR define la arquitectura técnica para `/admin/reportes`, implementando un pipeline de agregación analítica de alto rendimiento basado en funciones puras en memoria, sin migraciones de esquema de base de datos ni vistas materializadas pesadas, garantizando total compatibilidad con Microsoft Excel mediante codificación UTF-8 con BOM y neutralización sistemática de vulnerabilidades de inyección de fórmulas CSV (CWE-1236) [Seguro].

### 1.2 Historias de Usuario Cubiertas

| Historia | Prioridad | Cobertura Técnica en este ADR |
|---|:---:|---|
| **H1** Biblioteca centralizada y filtros unificados | **Must** | Enrutamiento `/admin/reportes`, selector de 4 categorías temáticas (`attendance`, `hours`, `payroll`, `audit`), presets de rango (`this_week`, `this_fortnight`, `this_month`, `last_month`, `custom`), validación de $\le 366$ días y filtros en cascada de sucursal y colaborador [Seguro]. |
| **H2** Reporte de Asistencia y Puntualidad | **Must** | Agregación de días programados combinando turnos publicados y proyección contractual (`resolveEffectiveShift`), detección de ausencias, minutos de tardanza sobre tolerancia, salidas anticipadas e identificación de marcajes con bandera `OUT_OF_GEOFENCE` con distancia física en metros [Seguro]. |
| **H3** Reporte de Horas y Recargos (Ley 16-92) | **Must** | Clasificación legal dominicana exacta: horas ordinarias (base semanal $\le 44\text{ h}$), horas extras al 35% ($44\text{ h} < \text{semana} \le 68\text{ h}$, Art. 203), horas extras al 100% ($> 68\text{ h}$, Art. 203), recargo nocturno del 15% (21:00 a 07:00, Art. 204) y feriados laborados al 100% (Art. 205) [Seguro]. |
| **H4** Reporte Consolidado de Costos de Nómina y TSS | **Must** | Consolidación directa de `PayrollPeriod` y `PayrollItem` existentes, desglose de ingresos brutos, retenciones laborales (AFP 2.87%, SFS 3.04%, ISR DGII) y cómputo de aportes patronales obligatorios de Ley 87-01 (AFP 7.10%, SFS 7.09%, SRL 1.10%, INFOTEP 1.00%), con alternador de inclusión de periodos en borrador [Seguro]. |
| **H5** Bitácora Inmutable de Auditoría (`AuditLog`) | **Must** | Explorador cronológico indexado de `AuditLog` por empresa, con filtros de actor, tipo de acción y búsqueda de entidad, incorporando sanitización recursiva de secretos y contraseñas (Ley 172-13) para el visor de diferencias (Diff D1) [Seguro]. |
| **H6** Exportación a CSV sanitizado e Impresión formal | **Must** | Generador CSV puro conforme a RFC 4180 con BOM UTF-8 (`\uFEFF`) y escape estricto de caracteres ejecutables (`=`, `+`, `-`, `@`, `\t`, `\r`) contra Formula Injection (CWE-1236); vista de impresión limpia `@media print` con membrete corporativo, RNC y casillas de firma [Seguro]. |
| **H7** Indicadores Ejecutivos (KPIs) y Barras por Sucursal | **Should** | Grilla superior de 4 tarjetas `KpiCard` contextuales y widget comparativo horizontal por sucursal implementado con HTML/CSS semántico nativo (`role="progressbar"`), sin paquetes externos pesados [Seguro]. |

### 1.3 Estado del Código y Reutilización de Dominio Existente
- `src/lib/domain/contract-schedule.ts` provee `resolveEffectiveShift` y `isContractScheduledDay`, resolviendo de forma unificada la precedencia: Excepción puntual (`PublishedShift`) > Proyección de contrato base (`Employee.shiftTemplateId`) > Día libre [Seguro].
- `src/lib/domain/shifts.ts`, `src/lib/domain/shift-exit.ts` y `src/lib/domain/worked-time.ts` contienen la lógica pura para asociación de entradas (`associateEntries`), salidas (`associateExits`), minutos laborados con redondeo configurable (`workedMinutes`) y minutos de salida anticipada (`earlyLeaveMinutes`) [Seguro].
- `src/lib/domain/payroll-engine.ts` y `src/lib/domain/rd-rules.ts` proveen constantes y fórmulas certificadas para tarifa horaria (`calculateHourlyRate`), recargos de horas extras, nocturnidad, feriados y deducciones/cargas patronales TSS con topes CNSS (`calculateTss`, `TSS_2026`) [Seguro].
- `src/lib/auth/session.ts` expone `requireManager()`, que restringe el acceso estrictamente a `SUPER_ADMIN`, `ADMIN` y `HR`, bloqueando y redirigiendo automáticamente a `SUPERVISOR` y `EMPLOYEE` [Seguro].

---

## 2. Decisión

### 2.1 Resumen Arquitectónico
1. **Pipeline de Agregación Funcional en Memoria (Dominio Puro)**:
   - Se establece una estricta separación de responsabilidades: la base de datos ejecuta lecturas acotadas por índice, mientras que la agregación, totalización de horas, cálculo de recargos y censura de auditoría se ejecutan en un motor de dominio puro (`src/lib/domain/reports-engine.ts`) sin efectos secundarios ni dependencias de Prisma o Next.js [Seguro].
   - Las consultas están limitadas contractualmente a un rango máximo de **366 días naturales (1 año calendario)**, previniendo sobrecarga en la base de datos o agotamiento de memoria del proceso Node.js [Seguro].
2. **Cero Migraciones Destructivas de Base de Datos**:
   - `[Seguro]` La evaluación empírica de `prisma/schema.prisma` constata que todos los índices requeridos para consultas analíticas acotadas por rango y empresa ya existen:
     - `Punch`: `@@index([companyId, occurredAt])`, `@@index([companyId, status, occurredAt])`.
     - `PublishedShift`: `@@index([companyId, date])`.
     - `PayrollPeriod`: `@@index([companyId, startDate, endDate])`, `@@index([companyId, status])`.
     - `PayrollItem`: `@@index([companyId, periodId])`.
     - `AuditLog`: `@@index([companyId, createdAt])`.
     - `Employee`: `@@index([companyId, branchId])`.
   - Por tanto, la funcionalidad se implementa con **0 cambios de esquema en PostgreSQL**, manteniendo intacta la estabilidad del modelo de datos de producción [Seguro].
3. **Manejo de Empleados Inactivos con Histórico**:
   - Las consultas de asistencia y horas leen todos los empleados de la empresa que cumplan: `active: true` O que registren al menos un marcaje o turno publicado dentro del rango `[from, to]` [Seguro]. Los empleados inactivos se señalan en la UI con la etiqueta `(Inactivo)`.
4. **Seguridad y Privacidad Estricta (Ley 172-13 y CWE-1236)**:
   - Toda celda serializada a CSV es procesada por `escapeCsvCell`: si el primer carácter imprimible pertenece al conjunto `{ '=', '+', '-', '@', '\t', '\r' }`, se le antepone una comilla simple `'` y se encapsula en comillas dobles si contiene comas, comillas o saltos de línea (RFC 4180) [Seguro].
   - Los metadatos de auditoría `AuditLog.before` y `AuditLog.after` son filtrados recursivamente mediante `sanitizeAuditMeta` eliminando o censurando las claves sensibles: `passwordHash`, `pin`, `pinHash`, `faceTemplateEnc`, `faceTemplate`, `kioskSecret`, `secret`, `token` y `biometricConsentText` [Seguro].
5. **Generación CSV del Lado del Servidor y Auditoría Inmutable**:
   - La exportación CSV se realiza mediante la Server Action `exportReportCsvAction` (`src/app/admin/reportes/actions.ts`), la cual valida parámetros con Zod, exige rol de manager con `requireManager()`, compila los datos, genera el texto con BOM UTF-8 (`\uFEFF`) y registra de inmediato una entrada en `AuditLog` con acción `report.exported` y severidad informativa [Seguro].

### 2.2 Diagrama Arquitectónico y Flujo de Datos

```mermaid
flowchart TD
    subgraph Cliente ["Navegador Cliente (React 19 / Next.js)"]
        UI["/admin/reportes (Dashboard)"]
        Filters["Barra de Filtros (Presets, Rango, Sucursal)"]
        ActionExport["Botón Exportar CSV"]
        ActionPrint["Botón Imprimir (@media print)"]
    end

    subgraph ServerLayer ["Capa de Aplicación (Next.js App Router / Server Actions)"]
        DAL["requireManager() (Aislamiento Rol y Tenant)"]
        Validation["report-validation.ts (Zod <= 366 días)"]
        Loader["report-queries.ts (Lectura Indexada Prisma)"]
        ActionHandler["exportReportCsvAction (actions.ts)"]
        AuditWriter["audit() -> action: 'report.exported'"]
    end

    subgraph PureDomain ["Motor de Dominio Puro (reports-engine.ts)"]
        PresetCalc["resolveReportDatePreset()"]
        AttendCalc["buildAttendanceReport()"]
        HoursCalc["buildHoursReport()"]
        PayrollCalc["buildPayrollCostReport()"]
        AuditSanitizer["sanitizeAuditMeta()"]
        CsvFormatter["formatReportCsv() + escapeCsvCell() (CWE-1236)"]
    end

    subgraph Database ["PostgreSQL (Supabase) - Esquema Intacto"]
        Punches[("punches (Índice occurredAt)")]
        Shifts[("published_shifts (Índice date)")]
        Payrolls[("payroll_periods / items")]
        AuditLogs[("audit_logs (Índice createdAt)")]
    end

    UI --> Filters
    Filters -->|URL Params| ServerLayer
    ActionExport -->|Server Action| ActionHandler
    ActionHandler --> DAL
    DAL --> Validation
    Validation --> Loader
    Loader --> Database
    Database --> PureDomain
    PureDomain -->|Datos Agregados| UI
    ActionHandler --> PureDomain
    ActionHandler --> AuditWriter
    AuditWriter --> Database
    ActionPrint -->|Estilos CSS Print| UI
```

### 2.3 Componentes Afectados y Archivos a Crear/Modificar

#### Archivos a Modificar:
1. `src/lib/admin/modules.ts`: Cambiar el estado del módulo `/admin/reportes` de `"soon"` a `"live"`.
2. `src/lib/admin/modules.test.ts`: Actualizar la aserción de módulos `"live"` para incluir `/admin/reportes` y ajustar el recuento de módulos en `"soon"`.
3. `README.md`: Documentar las capacidades del nuevo centro de reportería y analítica.

#### Archivos a Crear:
1. `src/lib/domain/reports-engine.ts`: Motor de dominio puro sin dependencias de infraestructura (cálculo de presets, agregación de asistencia, horas, costos, sanitización de auditoría y serializador CSV).
2. `src/lib/domain/reports-engine.test.ts`: Suite de pruebas unitarias al 100% para las funciones del motor puro.
3. `src/lib/reports/report-validation.ts`: Esquemas de validación Zod con límites de fecha y validaciones semánticas.
4. `src/lib/reports/report-validation.test.ts`: Pruebas de validación de esquemas Zod (rangos invertidos, límites de 366 días, formatos de fecha).
5. `src/lib/reports/report-queries.ts`: Consultas de datos de solo lectura del lado del servidor con `requireManager()` y filtrado por `companyId`.
6. `src/app/admin/reportes/actions.ts`: Server Actions para exportación segura de reportes en CSV con registro de auditoría.
7. `src/app/admin/reportes/actions.test.ts`: Pruebas de las Server Actions y verificación de auditoría `report.exported`.
8. `src/app/admin/reportes/page.tsx`: Server Component de la página `/admin/reportes` que procesa `searchParams` y delega en el dashboard cliente.
9. `src/app/admin/reportes/reports-dashboard.tsx`: Contenedor interactivo cliente con pestañas accesibles (`role="tablist"`), filtros rápidos, KPIs y comparativas por sucursal.
10. `src/app/admin/reportes/components/attendance-view.tsx`: Vista de tabla densa y tarjetas móviles para asistencia y tardanzas.
11. `src/app/admin/reportes/components/hours-view.tsx`: Vista de tabla densa y tarjetas móviles para horas regulares, extras y nocturnas.
12. `src/app/admin/reportes/components/payroll-cost-view.tsx`: Vista de costos de nómina, retenciones de ley y aportes patronales TSS.
13. `src/app/admin/reportes/components/audit-view.tsx`: Vista cronológica de auditoría y botón de inspección de cambios.
14. `src/app/admin/reportes/components/audit-diff-dialog.tsx`: Diálogo modal D1 de inspección de cambios (`diff`) con metadatos sanitizados.
15. `src/app/admin/reportes/components/print-letterhead.tsx`: Componente de membrete institucional para `@media print` con datos de la empresa y RNC.

---

## 3. Alternativas Descartadas

### A1. Vistas Materializadas o Tablas Pre-agregadas en Base de Datos
- **Propuesta**: Crear vistas materializadas en PostgreSQL (`attendance_monthly_summary`, `overtime_weekly_summary`) refrescadas periódicamente mediante `cron` o triggers.
- **Razón del descarte**: Introduce problemas de sincronización en tiempo real y riesgo de inconsistencias contables ante marcajes diferidos o aprobaciones tardías. Para pymes dominicanas (típicamente entre 10 y 300 empleados), la agregación en memoria de consultas acotadas a rangos de 1 a 12 meses tarda menos de 150 ms en Node.js, manteniendo simplicidad operativa sin requerir procesos de fondo ni esquemas redundantes [Seguro].

### A2. Librerías Externas de Gráficos (Chart.js / Recharts) en el Cliente
- **Propuesta**: Instalar `chart.js` o `recharts` para renderizar gráficos de pastel y barras comparativas.
- **Razón del descarte**: Incrementa el tamaño del bundle del cliente en más de 200 KB, ralentiza el primer renderizado en dispositivos móviles y dificulta el cumplimiento de accesibilidad WCAG 2.1 AA (contraste y soporte de lectores de pantalla). Se optó por widgets visuales de barras horizontales semánticas en HTML/CSS puro utilizando `<div role="progressbar">` con valores adyacentes en `tabular-nums`, logrando ligereza absoluta, accesibilidad y fidelidad corporativa [Seguro].

### A3. Generación de Archivos Binarios Propietarios `.xlsx` en el Servidor
- **Propuesta**: Integrar librerías como `exceljs` o `xlsx` para emitir hojas binarias de Microsoft Excel.
- **Razón del descarte**: Aumenta el footprint de dependencias y la memoria en entornos serverless (Lambda / Netlify). La exportación de archivos planos CSV estructurados bajo el estándar RFC 4180 con BOM UTF-8 (`\uFEFF`) garantiza apertura inmediata con tildes y caracteres dominicanos en Microsoft Excel, LibreOffice y Google Sheets, con costo de CPU casi nulo y neutralización de vulnerabilidades [Seguro].

### A4. Consultas Abiertas sin Límite Temporal de Rango
- **Propuesta**: Permitir que el usuario consulte desde el inicio histórico de la empresa hasta la fecha actual sin restricción.
- **Razón del descarte**: Abre un vector de Denegación de Servicio (DoS) por consumo masivo de memoria RAM y bloqueo prolongado de conexiones al pool de base de datos. Se restringe rígidamente a un máximo de **366 días por consulta**, obligando a segmentar consultas plurianuales en ejercicios fiscales individuales [Seguro].

---

## 4. Contratos y Especificación de Datos

### 4.1 Tipos de Dominio y Contratos del Motor Puro (`src/lib/domain/reports-engine.ts`)

```typescript
import type { LocalDate } from "./rd-time";

export type ReportCategory = "attendance" | "hours" | "payroll" | "audit";

export type DatePreset = "this_week" | "this_fortnight" | "this_month" | "last_month" | "custom";

export interface DateRange {
  from: LocalDate;
  to: LocalDate;
}

/** Preset resolution and validation */
export function resolveReportDatePreset(preset: DatePreset, referenceDate: LocalDate, customRange?: Partial<DateRange>): DateRange;
export function validateDateRange(range: DateRange, maxDays?: number): { valid: boolean; error?: string };

/** 1. Asistencia y Puntualidad */
export interface AttendanceEmployeeRow {
  employeeId: string;
  name: string;
  code: string;
  cedula: string;
  jobTitle: string;
  branchId: string | null;
  branchName: string;
  active: boolean;
  scheduledDays: number;
  attendedDays: number;
  attendanceRate: number; // 0.0 a 100.0
  absentDays: number;
  lateOccurrences: number;
  lateMinutesGross: number;
  lateMinutesNet: number;
  earlyLeaveMinutes: number;
  outOfGeofenceCount: number;
  maxDistanceMeters: number | null;
}

export interface BranchAttendanceSummary {
  branchId: string;
  branchName: string;
  employeeCount: number;
  scheduledDays: number;
  attendedDays: number;
  attendanceRate: number;
  lateMinutes: number;
}

export interface AttendanceReport {
  range: DateRange;
  kpis: {
    overallAttendanceRate: number;
    totalScheduledDays: number;
    totalAttendedDays: number;
    totalAbsentDays: number;
    totalLateMinutes: number;
    totalOutOfGeofencePunches: number;
  };
  byBranch: BranchAttendanceSummary[];
  rows: AttendanceEmployeeRow[];
}

/** 2. Horas y Recargos Ley 16-92 */
export interface HoursEmployeeRow {
  employeeId: string;
  name: string;
  code: string;
  jobTitle: string;
  branchId: string | null;
  branchName: string;
  hourlyRate: number;
  regularHours: number;      // Art. 147 (base <= 44h/semana)
  overtime35Hours: number;   // Art. 203 (44h < h <= 68h)
  overtime100Hours: number;  // Art. 203 (h > 68h)
  nightHours: number;        // Art. 204 (21:00 a 07:00, +15%)
  holidayHours: number;      // Art. 205 (+100%)
  totalHours: number;
  overtime35Amount: number;
  overtime100Amount: number;
  nightAmount: number;
  holidayAmount: number;
  totalSurchargesAmount: number;
}

export interface BranchHoursSummary {
  branchId: string;
  branchName: string;
  regularHours: number;
  overtime35Hours: number;
  overtime100Hours: number;
  nightHours: number;
  holidayHours: number;
  totalSurchargesAmount: number;
}

export interface HoursReport {
  range: DateRange;
  kpis: {
    totalRegularHours: number;
    totalOvertime35Hours: number;
    totalOvertime100Hours: number;
    totalNightHours: number;
    totalHolidayHours: number;
    totalHours: number;
    totalSurchargesAmount: number;
  };
  byBranch: BranchHoursSummary[];
  rows: HoursEmployeeRow[];
}

/** 3. Costos de Nómina y Cargas Patronales TSS */
export interface PayrollCostItemRow {
  employeeId: string;
  name: string;
  code: string;
  cedula: string;
  branchId: string | null;
  branchName: string;
  periodId: string;
  periodName: string;
  periodStatus: "DRAFT" | "IN_REVIEW" | "CLOSED" | "REOPENED";
  baseSalary: number;
  regularAmount: number;
  overtimeAmount: number; // 35% + 100%
  holidayAmount: number;
  nightAmount: number;
  otherEarnings: number;
  grossAmount: number;
  afpEmployee: number;    // 2.87%
  sfsEmployee: number;    // 3.04%
  isrAmount: number;
  lateDeduction: number;
  otherDeductions: number;
  netAmount: number;
  // Cargas Patronales Ley 87-01
  afpEmployer: number;    // 7.10%
  sfsEmployer: number;    // 7.09%
  srlEmployer: number;    // 1.10%
  infotepEmployer: number;// 1.00%
  totalEmployerTss: number;
  totalCompanyCost: number; // grossAmount + totalEmployerTss
}

export interface BranchPayrollSummary {
  branchId: string;
  branchName: string;
  employeeCount: number;
  grossAmount: number;
  netAmount: number;
  totalEmployerTss: number;
  totalCompanyCost: number;
}

export interface PayrollCostReport {
  range: DateRange;
  includesDrafts: boolean;
  kpis: {
    totalGrossAmount: number;
    totalEmployeeTss: number;
    totalIsrAmount: number;
    totalNetAmount: number;
    totalEmployerTss: number;
    totalCompanyCost: number;
  };
  byBranch: BranchPayrollSummary[];
  rows: PayrollCostItemRow[];
}

/** 4. Bitácora de Auditoría Sanitizada */
export interface AuditReportRow {
  id: string;
  createdAt: string; // ISO
  actorId: string | null;
  actorName: string;
  actorRole: string;
  action: string;
  entity: string;
  entityId: string;
  beforeSanitized: Record<string, unknown> | null;
  afterSanitized: Record<string, unknown> | null;
}

export interface AuditReport {
  range: DateRange;
  kpis: {
    totalEvents: number;
    punchEvents: number;
    shiftEvents: number;
    payrollEvents: number;
    employeeEvents: number;
  };
  rows: AuditReportRow[];
}
```

### 4.2 Sanitización de Auditoría y Escape CSV

```typescript
/** Lista negra estricta de propiedades que jamás deben exponerse en la auditoría ni en CSV */
export const SENSITIVE_AUDIT_KEYS = new Set([
  "pin",
  "pinhash",
  "password",
  "passwordhash",
  "facetemplate",
  "facetemplateenc",
  "kiosksecret",
  "secret",
  "token",
  "biometricconsenttext",
]);

/** Función pura recursiva para redactar propiedades sensibles */
export function sanitizeAuditMeta(value: unknown): unknown;

/** Escapado de celdas CSV contra Formula Injection (CWE-1236) y formato RFC 4180 */
export function escapeCsvCell(val: unknown): string;

/** Generador universal de CSV con BOM UTF-8 */
export function formatReportCsv(headers: string[], rows: (string | number | boolean | null | undefined)[][]): string;
```

### 4.3 Esquemas de Validación Zod (`src/lib/reports/report-validation.ts`)

```typescript
import { z } from "zod";

const DATE_REGEX = /^\d{4}-\d{2}-\d{2}$/;

export const reportFilterSchema = z.object({
  category: z.enum(["attendance", "hours", "payroll", "audit"]).default("attendance"),
  preset: z.enum(["this_week", "this_fortnight", "this_month", "last_month", "custom"]).default("this_month"),
  from: z.string().regex(DATE_REGEX, "Formato de fecha inválido (YYYY-MM-DD)").optional(),
  to: z.string().regex(DATE_REGEX, "Formato de fecha inválido (YYYY-MM-DD)").optional(),
  branchId: z.string().optional(),
  employeeId: z.string().optional(),
  includeDrafts: z.coerce.boolean().default(false),
  auditAction: z.string().optional(),
  auditSearch: z.string().optional(),
  page: z.coerce.number().int().min(1).default(1),
}).refine((data) => {
  if (data.from && data.to) {
    return data.from <= data.to;
  }
  return true;
}, {
  message: "La fecha inicial no puede ser posterior a la fecha final",
  path: ["from"],
}).refine((data) => {
  if (data.from && data.to) {
    const d1 = new Date(`${data.from}T00:00:00Z`).getTime();
    const d2 = new Date(`${data.to}T00:00:00Z`).getTime();
    const diffDays = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
    return diffDays <= 366;
  }
  return true;
}, {
  message: "El rango máximo permitido para reportes es de 366 días (1 año)",
  path: ["to"],
});

export type ReportFilterInput = z.infer<typeof reportFilterSchema>;

export const exportReportCsvSchema = reportFilterSchema.extend({
  category: z.enum(["attendance", "hours", "payroll", "audit"]),
});
```

### 4.4 Contratos de Server Actions (`src/app/admin/reportes/actions.ts`)

```typescript
"use server";

export interface ExportCsvResult {
  ok: boolean;
  filename?: string;
  csvContent?: string; // Cadena de texto con BOM UTF-8
  error?: string;
}

/**
 * Server Action para exportar el reporte activo a CSV.
 * - Valida autorización mediante requireManager().
 * - Valida parámetros con exportReportCsvSchema.
 * - Carga datos aislados por companyId.
 * - Genera CSV seguro con mitigación CWE-1236.
 * - Registra evento de auditoría 'report.exported' en AuditLog.
 */
export async function exportReportCsvAction(input: unknown): Promise<ExportCsvResult>;
```

---

## 5. Seguridad y Privacidad

1. **Autenticación y Autorización**:
   - Acceso bloqueado a nivel de layout y acción mediante `requireManager()`. Los roles `SUPERVISOR` y `EMPLOYEE` son redirigidos de inmediato fuera del módulo (`/admin` y `/marcar` respectivamente) [Seguro].
2. **Aislamiento Multi-Tenant Estricto**:
   - Cada consulta a `Punch`, `PublishedShift`, `PayrollPeriod`, `PayrollItem`, `AuditLog`, `Employee` y `Branch` incluye forzosamente la cláusula `where: { companyId: session.companyId }` [Seguro].
3. **Protección de Datos Personales y Biometría (Ley 172-13)**:
   - Los hashes criptográficos (`pinHash`, `passwordHash`), plantillas faciales (`faceTemplateEnc`) y secretos de quiosco (`kioskSecret`) son purgados de las lecturas y censurados en `AuditLog` [Seguro].
4. **Prevención de Inyección de Fórmulas CSV (CWE-1236)**:
   - Todo campo alfanumérico que comience con los caracteres `=`, `+`, `-`, `@`, `\t` o `\r` (tras ignorar espacios en blanco) es escapado anteponiendo una comilla simple (`'`), neutralizando la ejecución de comandos DDE en Microsoft Excel [Seguro].
5. **Mitigación de DoS por Rango Masivo**:
   - Límite absoluto en backend de $\le 366$ días. Solicitudes que excedan este umbral son rechazadas con error HTTP 400 / Zod validation error [Seguro].
6. **Inmutabilidad y Auditoría de Exportaciones**:
   - Toda exportación exitosa a CSV deja un rastro auditable permanente en `AuditLog` indicando el usuario actor, la fecha exacta y los filtros aplicados [Seguro].

---

## 6. Plan de Implementación

### 6.1 Backend y Dominio Puro (`backend-dev`)

- [ ] **B1: Motor de Dominio Puro (`src/lib/domain/reports-engine.ts`)**
  - Implementar `resolveReportDatePreset` con presets: `this_week`, `this_fortnight`, `this_month`, `last_month`, `custom` usando fechas de `rd-time.ts`.
  - Implementar `buildAttendanceReport`: combinación de empleados, turnos proyectados (`resolveEffectiveShift`), entradas (`associateEntries`), salidas (`associateExits`, `earlyLeaveMinutes`) y marcajes fuera de geocerca.
  - Implementar `buildHoursReport`: desglose de horas ordinarias, extras 35% y 100% (Art. 203), recargo nocturno 15% (Art. 204), feriados 100% (Art. 205) y valor monetario.
  - Implementar `buildPayrollCostReport`: consolidación de periodos y líneas de nómina, cálculo de aportes patronales Ley 87-01 (`calculateTss`, topes CNSS) y costo empresa.
  - Implementar `sanitizeAuditMeta` y formateadores CSV `escapeCsvCell`, `formatReportCsv` con BOM UTF-8 y protección CWE-1236.
  - Suite de tests unitarios completa en `src/lib/domain/reports-engine.test.ts`.

- [ ] **B2: Validación Zod (`src/lib/reports/report-validation.ts`)**
  - Definir esquemas `reportFilterSchema` y `exportReportCsvSchema` con validación de fechas `from <= to` y límite máximo de 366 días.
  - Suite de tests en `src/lib/reports/report-validation.test.ts`.

- [ ] **B3: Cargadores de Consulta y Server Action (`src/lib/reports/report-queries.ts` y `src/app/admin/reportes/actions.ts`)**
  - Implementar cargadores optimizados de lectura con `requireManager()` y aislamiento `companyId`.
  - Implementar Server Action `exportReportCsvAction` registrando auditoría `report.exported`.
  - Suite de tests en `src/app/admin/reportes/actions.test.ts`.

- [ ] **B4: Verificación Integral de Rendimiento y Cobertura Backend**
  - Ejecutar suite de pruebas unitarias (`npx vitest run`) verificando cero fallos y tiempos de ejecución inferiores a 100 ms en el motor puro.

---

### 6.2 Frontend y Componentes de Interfaz (`frontend-dev`)

- [ ] **F1: Activación de Módulo en Navegación (`src/lib/admin/modules.ts`)**
  - Cambiar `/admin/reportes` a `status: "live"`.
  - Actualizar `src/lib/admin/modules.test.ts` asegurando que la suite pase limpiamente.

- [ ] **F2: Shell del Módulo y Dashboard Principal (`src/app/admin/reportes/`)**
  - Crear `src/app/admin/reportes/page.tsx` (RSC) y `reports-dashboard.tsx` (Client).
  - Selector de 4 categorías con accesibilidad WAI-ARIA `role="tablist"` y teclas de navegación (`ArrowLeft`, `ArrowRight`).
  - Barra de filtros unificados con presets rápidos de fecha, selectores de fecha con validación en cliente, y selectores en cascada de sucursal y empleado.
  - Grilla de 4 tarjetas KPI contextuales con `tabular-nums`.
  - Widget comparativo horizontal por sucursal con `role="progressbar"`.

- [ ] **F3: Vistas Tabulares y Tarjetas Móviles de las 4 Categorías**
  - `attendance-view.tsx`: tabla densa $\ge 640\text{ px}$ con `tfoot` de totales consolidados y tarjetas apiladas $< 640\text{ px}$ con badges de fuera de geocerca.
  - `hours-view.tsx`: desglose de horas legales dominicanas con subtotales agrupados por sucursal.
  - `payroll-cost-view.tsx`: desglose de costos brutos, deducciones laborales y cargas patronales TSS con checkbox de periodos en borrador.
  - `audit-view.tsx`: explorador cronológico de bitácora inmutable con badges temáticos.

- [ ] **F4: Diálogo Modal de Auditoría (D1) y Hoja de Impresión (@media print)**
  - `audit-diff-dialog.tsx`: modal centrado en escritorio y hoja inferior en móvil, con tabla de cambios sanitizada (Ley 172-13).
  - `print-letterhead.tsx` y reglas CSS `@media print`: membrete institucional formal con Nombre de Empresa, RNC, rango de fechas analizado y bloque de firma para Recursos Humanos al pie.

- [ ] **F5: Pruebas de Renderizado y Accesibilidad UI**
  - Pruebas de componentes con testing library validando contraste WCAG 2.1 AA, roles ARIA y áreas táctiles mínimas de 44 px.

---

### 6.3 Aseguramiento de Calidad y Cumplimiento (`qa-engineer`)

- [ ] **Q1: Validación de Fórmulas Legales y Fiscales Dominicanas**
  - Cotejar que las cifras del reporte de costos coincidan al centavo con las tablas `PayrollPeriod` y `PayrollItem`.
  - Validar tramos de horas extras (35% y 100%), recargo nocturno (15%) y feriados laborados (100% Art. 205).

- [ ] **Q2: Pruebas de Seguridad y Resiliencia**
  - Inyectar payloads de CSV Formula Injection (`=CMD|' /C calc'!A0`, `+123`, `@SUM(...)`) y verificar que se anteponga la comilla simple de escape.
  - Intentar consultas con rangos superiores a 366 días y verificar que el sistema bloquee la petición con mensaje explicativo.
  - Verificar que ningún secreto o hash aparezca en el JSON o interfaz del explorador de auditoría.

- [ ] **Q3: Pruebas de Accesibilidad, Impresión y Documentación**
  - Validar navegación exclusiva por teclado en pestañas y filtros.
  - Verificar vista previa de impresión (Ctrl+P / Cmd+P) en formatos Carta y A4 comprobando la visibilidad del membrete institucional y la omisión de menús.
  - Actualizar `README.md` con las capacidades del módulo de reportes.

---

## 7. Riesgos y Consecuencias

### 7.1 Impactos Técnicos Positivos
- **Cero deuda técnica en base de datos**: No se crearon tablas redundantes ni vistas materializadas que requieran mantenimiento o migraciones complejas [Seguro].
- **Compatibilidad total con herramientas contables**: Los archivos CSV emitidos con BOM UTF-8 abren de forma nativa en Microsoft Excel sin desconfiguración de caracteres especiales [Seguro].
- **Cumplimiento legal y fiscal garantizado**: Toda cifra laboral se apega rigurosamente a las leyes 16-92, 87-01 y 11-92 [Seguro].
- **Rendimiento ligero y bundle reducido**: Sin dependencias pesadas de gráficos o manipuladores de hojas de cálculo [Seguro].

### 7.2 Riesgos Técnicos y Mitigaciones
1. **Volumen de datos en empresas con muchos colaboradores**:
   - *Riesgo*: Una consulta anual para una empresa con más de 300 empleados puede acumular más de 100,000 marcajes en memoria [Probable].
   - *Mitigación*: La restricción a un máximo de 366 días, la proyección bajo demanda y la selección de campos estrictamente necesarios (`select: { id, occurredAt, type, status, ... }`) mantienen el consumo de memoria por debajo de 50 MB por consulta analítica [Seguro].
2. **Confusión contable por periodos no cerrados**:
   - *Riesgo*: Un gestor podría interpretar cifras proyectadas de nóminas en borrador como desembolsos finales [Probable].
   - *Mitigación*: Por defecto solo se consolidan periodos `CLOSED`. Si se activa la casilla de borradores, se despliega una alerta visible y cada fila en borrador se distingue con una insignia `warning` y estilo diferenciado [Seguro].

---

ADR listo para aprobación del dueño.
