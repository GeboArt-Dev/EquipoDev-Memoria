---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "022"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-17
p0_backlog: 1
normativa_laboral: "Codigo de Trabajo RD (Art. 222, 203), Ley 87-01 (TSS), Ley 172-13 (Proteccion de Datos)"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Recibo-de-Pago-Oficial-Dominicano-2-Copias]]"
---

# ADR 022: Recibo de Pago Oficial Dominicano con Asistencia Diaria y Modo 2 Copias

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-17
- **Proyecto**: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog P0]]
- **Dominio**: Nómina Comercial, Generación Vectorial de Documentos PDF, Cumplimiento Legal Laboral RD (Art. 222 CT, Ley 87-01, Ley 172-13)
- **Referencia Canónica de Diseño**: Formato oficial de recibo laboral quincenal de Kelor (`media_1794957303625_04e62e7e.pdf`)

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El Artículo 222 del Código de Trabajo de la República Dominicana exige que todo pago de salario sea respaldado por un comprobante de pago que el trabajador debe firmar al momento de recibir su remuneración. Las empresas dominicanas requieren archivar físicamente en Gestión Humana el ejemplar suscrito ("COPIA EMPRESA") y entregar de forma obligatoria un duplicado al colaborador ("COPIA COLABORADOR") para evitar contingencias laborales y demandas ante el Ministerio de Trabajo.
- `[Seguro]` En la versión actual de CheckIn, la visualización de volantes de nómina (`src/components/payroll/payslip-document.tsx`) se realiza exclusivamente mediante renderizado web en pantalla con la función genérica del navegador `window.print()`. Esto genera inconsistencias visuales graves entre navegadores, saltos de página huérfanos que separan las firmas del cuerpo de la nómina y la omisión total de la grilla de asistencia diaria auditada de los 15 días del período quincenal.
- `[Seguro]` El cálculo del salario diario y valor de hora normal dominicano está tipificado formalmente en el Artículo 34 del Reglamento 258-93 para la aplicación del Código de Trabajo: valor día = `sueldo mensual / 23.83` y valor hora normal = `sueldo mensual / 190.64` (o `valor día / 8`).
- `[Probable]` La consolidación automatizada en servidor de las marcas de asistencia (`Punch`), turnos publicados (`PublishedShift`) y métricas de jornada diaria dentro del motor del recibo reducirá a cero las disputas por horas extras o deducciones en el día de pago.
- `[Especulando]` La emisión de recibos vectoriales descargables en lote con ordenación secuencial intercalada (Empresa y Colaborador continuos) reducirá en más de un 80% el tiempo operativo dedicado por los encargados de RRHH a la impresión física y clasificación de volantes cada 15 y 30 de mes.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura en dos capas desacopladas para la emisión de comprobantes de pago oficiales:

1. **Motor de Datos del Recibo (`src/lib/domain/payroll/payslip-data-engine.ts`)**: Servicio de dominio puro y determinista que extrae los datos de `PayrollPeriod`, `PayrollItem`, `Company`, `Employee`, `PublishedShift` y `Punch`, consolidando:
   - Parámetros salariales oficiales dominicanos (`sueldo`, `valor día`, `valor hora normal`, `hora extra 35%`, `hora feriado 100%`).
   - Grilla cronológica diaria completa de los 15 días (o N días) del período: fecha, horas de entrada, salida a comer, regreso, salida, minutos de tardanza, minutos de exceso de almuerzo, minutos de salida anticipada, tiempo post-jornada y observación formal (Libre, Feriado, Marcaje Regular o Nota de Supervisión).
   - Conversión determinista del monto líquido neto a texto en mayúsculas en español con centavos mediante `src/lib/domain/payroll/number-to-words-do.ts`.
   - Aportes patronales informativos de la seguridad social (AFP 7.10%, SFS 7.09%, SRL 1.10%, INFOTEP 1.00%).
2. **Generador de Documentos Vectoriales PDF (`src/lib/domain/payroll/payslip-pdf.ts`)**: Motor de renderizado vectorial basado en `pdfkit` (stack validado en ADR 021) que genera el documento en formato Carta (`LETTER`), garantizando ajuste estricto a **1 página por copia**:
   - Modo "1 copia" (Original) o modo "2 copias por juego" (`COPIA EMPRESA` y `COPIA COLABORADOR`).
   - Bloque de membrete legal con RNC, Registro Mercantil, datos del colaborador con máscara de Cédula bajo Ley 172-13.
   - Grilla de asistencia diaria de 15 filas con micro-tipografía legible (7.5 pt a 8 pt).
   - Resumen financiero de haberes y deducciones a dos columnas.
   - Bloque destacado de Neto Líquido en números y letras mayúsculas.
   - Bloque horizontal de doble firma: "Por la Empresa" (izquierda) y "Recibido Conforme" (derecha con fecha manuscrita).
   - Código de verificación de integridad y no-repudio criptográfico SHA-256.

```mermaid
flowchart TD
    subgraph UI ["Capa de Presentación (/admin/nomina/[id])"]
        BTN_BATCH["Botón: Imprimir Recibos de Pago\n(Barra Superior)"] --> DLG["PrintPayslipsDialog\n(Selección: 1 o 2 copias, Todos o Filtro)"]
        BTN_ROW["Icono: Descargar Recibo\n(Fila de Colaborador)"] --> DLG_IND["Descarga Inmediata\n(Copia Empresa + Colaborador)"]
    end

    subgraph API ["Endpoints de Streaming HTTP"]
        DLG -->|GET /api/admin/nomina/periodo/:id/recibos/pdf?copias=2| API_BATCH["Route Handler Lote\n(stream PDF consolidado)"]
        DLG_IND -->|GET /api/admin/nomina/periodo/:id/recibo/:itemId/pdf?copias=2| API_IND["Route Handler Individual\n(stream PDF colaborador)"]
    end

    subgraph CoreDomain ["Capa de Dominio Puro"]
        API_BATCH --> DATA_ENG["payslip-data-engine.ts\n(Consolidación de asistencia 15 días y nómina)"]
        API_IND --> DATA_ENG
        
        DATA_ENG --> WORDS["number-to-words-do.ts\n(Importe neto a letras en mayúsculas)"]
        DATA_ENG --> RD_RULES["payroll-engine.ts / rd-rules.ts\n(Fórmulas legales: sueldo ÷ 23.83 ÷ 8)"]
        
        DATA_ENG --> PDF_ENG["payslip-pdf.ts (PDFKit)\n- Header legal y máscara Cédula\n- Grilla 15 días\n- Haberes vs Deducciones\n- Bloque doble firmas\n- Rótulo COPIA EMPRESA / COLABORADOR"]
    end

    subgraph StorageBD ["Base de Datos PostgreSQL (Multi-tenant)"]
        DATA_ENG -.->|Consultas Prisma| DB[(PayrollPeriod, PayrollItem,\nPublishedShift, Punch, Company)]
    end

    PDF_ENG -->|Buffer binario PDF| API
```

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

- **Librería de Componentes UI**: Se mantiene la suite nativa de componentes del proyecto (`@/components/ui/dialog`, `@/components/ui/button`, `@/components/ui/badge`, `@/components/ui/alert`) basada en Tailwind CSS v4, asegurando consistencia con el Design System existente y accesibilidad WCAG 2.1 AA.
- **Suite de Iconografía Vectorial**: `lucide-react` (iconos `Printer`, `FileText`, `Download`, `CheckCircle2`, `Layers`, `Copy`).
- **Visualización de Datos y Layout Shell**:
  - Diálogo modal accesible `PrintPayslipsDialog` montado con `@/components/ui/dialog`.
  - Selector de modo de impresión con tarjetas interactivas accesibles estilo Bento:
    - **Opción A (Recomendada legal)**: "2 Copias por Colaborador (Copia Empresa + Copia Colaborador)".
    - **Opción B**: "1 Copia por Colaborador (Comprobante Único)".
  - Selector de alcance: "Todos los colaboradores del período ([N])" o "Solo colaboradores seleccionados".
  - Barra de progreso o indicador accesible de descarga de archivo binario stream.
- **Autorización de Dependencias**: No se requieren librerías externas adicionales. `pdfkit` y `@types/pdfkit` ya se encuentran instalados y autorizados en el árbol de dependencias (`package.json`).

---

## 4. Alternativas Descartadas

### 4.1. Generación HTML a PDF en Servidor mediante Headless Browser (Puppeteer / Playwright)
- **Motivo de Descarte**: Consumo desproporcionado de memoria RAM (200MB - 400MB por proceso Chromium) e incompatibilidad con tiempos de respuesta en entornos serverless. `pdfkit` genera el documento de forma vectorial en milisegundos con un footprint de memoria inferior a 15MB.

### 4.2. Impresión Exclusiva por Navegador (`window.print`)
- **Motivo de Descarte**: Incumple los criterios probatorios del Ministerio de Trabajo al variar las fuentes, márgenes y encabezados según la impresora o navegador del usuario. Imposibilita la descarga en archivo digital consolidado para auditoría externa y no permite la alternancia controlada de sellos de copia ("COPIA EMPRESA" / "COPIA COLABORADOR").

### 4.3. Ordenación en Lote por Bloques Separados (Todos los Empresa primero, luego todos los Colaborador)
- **Motivo de Descarte**: Obligaría a RRHH a despaginar y buscar manualmente al colaborador para grapar o firmar ambos ejemplares. La ordenación secuencial intercalada (Empresa 1, Colaborador 1, Empresa 2, Colaborador 2) optimiza la entrega inmediata y permite la impresión dúplex de una sola tirada.

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Estructura de Dominio: `PayslipViewData`

```typescript
export interface DailyAttendanceRow {
  dateStr: string;           // "16/11"
  dayName: string;           // "Lun", "Mar", etc.
  fullDate: string;          // "2026-11-16"
  scheduledStart: string;    // "08:00" o "—"
  scheduledEnd: string;      // "17:00" o "—"
  clockIn: string;           // "08:04" o "—"
  breakStart: string;        // "12:02" o "—"
  breakEnd: string;          // "13:01" o "—"
  clockOut: string;          // "17:05" o "—"
  minutesLate: number;       // Minutos de tardanza sobre inicio
  lunchExcessMin: number;    // Minutos exceso sobre descanso pactado
  earlyDepartureMin: number; // Minutos salida antes de hora de fin
  postShiftHours: number;    // Horas registradas tras fin de turno
  observation: string;       // "Libre", "Feriado", "—", nota supervisión
}

export interface PayslipViewData {
  copyType: "EMPRESA" | "COLABORADOR" | "ORIGINAL";
  company: {
    id: string;
    name: string;
    rnc: string;
    commercialRegistry?: string;
    address?: string;
    phone?: string;
    logoUrl?: string | null;
  };
  period: {
    id: string;
    name: string;
    startDate: string;       // "16 de Noviembre de 2026"
    endDate: string;         // "30 de Noviembre de 2026"
    paymentDate: string;     // "30 de Noviembre de 2026"
    frequency: string;       // "Quincenal"
  };
  employee: {
    id: string;
    code: string;
    fullName: string;
    maskedCedula: string;    // "***-****456-7"
    rawCedula?: string;
    jobTitle: string;
    department?: string;
    hireDate: string;        // "01/03/2024"
    nss?: string;            // Número Seguridad Social TSS
    bankName?: string;
    bankAccountMasked?: string;
  };
  salaryParameters: {
    monthlySalary: number;   // RD$ 17,000.00
    periodBaseSalary: number;// RD$ 8,500.00
    dailySalaryRate: number; // RD$ 713.39 (sueldo / 23.83)
    hourlyRateNormal: number;// RD$ 89.17 (sueldo / 190.64)
    overtime35Rate: number;  // RD$ 120.38 (VHN * 1.35)
    holiday100Rate: number;  // RD$ 178.34 (VHN * 2.0)
  };
  attendanceGrid: DailyAttendanceRow[];
  hoursSummary: {
    expectedHours: number;
    workedHours: number;
    regularHours: number;
    overtime35Hours: number;
    overtime100Hours: number;
    holidayHours: number;
  };
  earnings: Array<{ concept: string; hoursOrUnits?: string; amount: number }>;
  grossTotal: number;
  deductions: Array<{ concept: string; rateOrBase?: string; amount: number }>;
  deductionsTotal: number;
  netAmount: number;
  netAmountInWords: string;  // "OCHO MIL NOVECIENTOS TREINTA Y OCHO PESOS DOMINICANOS CON 55/100"
  employerContributions: {
    afpAmount: number;       // 7.10%
    sfsAmount: number;       // 7.09%
    srlAmount: number;       // 1.10%
    infotepAmount: number;   // 1.00%
    total: number;
  };
  signOff: {
    employerRepresentative: string;
    employerTitle: string;
    collaboratorName: string;
    collaboratorCedula: string;
  };
  integrityHash: string;     // SHA-256
}
```

---

### 5.2. Endpoint 1: Recibo Individual en PDF

- **Ruta**: `GET /api/admin/nomina/periodo/:id/recibo/:itemId/pdf`
- **Autenticación**: Sesión de usuario obligatoria (`ADMIN`, `HR`, `SUPER_ADMIN`). Aislamiento multi-tenant validando `companyId`.
- **Query Parameters**:
  - `copias`: `"1"` | `"2"` (por defecto `"2"`).

#### Response Exitosa:
- **Status**: `200 OK`
- **Headers**:
  - `Content-Type: application/pdf`
  - `Content-Disposition: inline; filename="Recibo_[Codigo]_[Periodo].pdf"`
  - `Cache-Control: private, no-cache, no-store, must-revalidate`

#### Responses de Error:
```json
// 401 Unauthorized
{
  "error": "No autorizado para consultar la nómina",
  "code": "UNAUTHORIZED"
}

// 404 Not Found
{
  "error": "Colaborador o período de nómina no encontrado",
  "code": "NOT_FOUND"
}
```

---

### 5.3. Endpoint 2: Lote Completo de Recibos de la Quincena en PDF

- **Ruta**: `GET /api/admin/nomina/periodo/:id/recibos/pdf`
- **Autenticación**: Sesión de usuario obligatoria (`ADMIN`, `HR`, `SUPER_ADMIN`).
- **Query Parameters**:
  - `copias`: `"1"` | `"2"` (por defecto `"2"`).
  - `collaboratorIds`: Lista opcional separada por comas de `employeeId` a incluir. Si se omite, se procesan todos los items calculados del período.

#### Response Exitosa:
- **Status**: `200 OK`
- **Headers**:
  - `Content-Type: application/pdf`
  - `Content-Disposition: attachment; filename="Recibos_Nomina_[NombrePeriodo].pdf"`

#### Responses de Error:
```json
// 400 Bad Request
{
  "error": "El período no contiene colaboradores calculados",
  "code": "EMPTY_PERIOD"
}
```

---

## 6. Seguridad y Gobernanza Nivel 3

- **Protección de Datos Personales (Ley 172-13 RD)**:
  - En la visualización estándar y en las copias impresas entregadas, el número de Cédula de Identidad se enmascara estrictamente con el formato `***-****NNN-C` utilizando `maskCedula()`.
  - La cuenta bancaria se enmascara mostrando únicamente los últimos 4 dígitos.
- **Aislamiento Multi-Tenant Estricto (PostgreSQL RLS)**:
  - Todo acceso a `PayrollPeriod`, `PayrollItem`, `Employee`, `PublishedShift` y `Punch` incluye como filtro ineludible el `companyId` autenticado en la sesión (`requireManager()`).
- **Compuertas de Gobernanza Nivel 3**:
  - La generación y descarga de recibos en PDF es una operación de consulta y renderizado de lectura (`READ`), por lo que no altera saldos financieros ni destruye datos.
  - La apertura, modificación de ajustes o cierre del período continúa protegida por sus compuertas de gobernanza y trazabilidad en `AuditLog`.

---

## 7. Plan de Implementación Atómico y Asignación de Roles

### 7.1. Backend (`backend-dev`)
1. **Tarea B1 — Utilidad Determinista de Números a Letras RD**:
   - Crear `src/lib/domain/payroll/number-to-words-do.ts` con la función pura `formatMontoEnLetrasRD(monto: number): string`.
   - Soporte exhaustivo para millones, miles, centenas y formato exacto legal `"CON XX/100 PESOS DOMINICANOS"`.
2. **Tarea B2 — Motor de Datos del Recibo Quincenal**:
   - Crear `src/lib/domain/payroll/payslip-data-engine.ts`.
   - Función `buildPayslipData(companyId, periodId, itemId, opts)` que consulta e integra la grilla diaria de 15 días contrastando turnos (`PublishedShift`) y marcajes (`Punch`), tardanzas y excesos de descanso.
   - Cálculo de tasas salariales dominicanas (`sueldo / 23.83`, `sueldo / 190.64`, `VHN * 1.35`, `VHN * 2.0`).
   - Integración de aportes patronales informativos (AFP 7.10%, SFS 7.09%, SRL 1.10%, INFOTEP 1.00%).
3. **Tarea B3 — Generador de Documentos Vectoriales en PDFKit**:
   - Crear `src/lib/domain/payroll/payslip-pdf.ts` utilizando `pdfkit`.
   - Plantilla exacta vectorizada réplica del comprobante oficial Kelor:
     - Header con membrete y rótulo dinámico (`COPIA EMPRESA` / `COPIA COLABORADOR`).
     - Grilla diaria de 15 días con alineación y ancho fijo de columnas.
     - Bloques simétricos de Haberes y Deducciones.
     - Caja destacada de Neto Líquido con importe en números y letras mayúsculas.
     - Bloque inferior de aportes patronales y doble firma formal.
     - Hash SHA-256 de integridad.
   - Función para generar lote completo concatenado con orden intercalado.
4. **Tarea B4 — Endpoints de Streaming HTTP**:
   - Crear `src/app/api/admin/nomina/periodo/[id]/recibo/[itemId]/pdf/route.ts` para recibo individual.
   - Crear `src/app/api/admin/nomina/periodo/[id]/recibos/pdf/route.ts` para lote quincenal masivo.

### 7.2. Frontend (`frontend-dev`)
1. **Tarea F1 — Diálogo Modal `PrintPayslipsDialog`**:
   - Crear `src/app/admin/nomina/[id]/print-payslips-dialog.tsx`.
   - Selector accesible Bento: 2 copias por juego vs 1 copia única.
   - Selector de alcance: todos o filtrados.
   - Botón CTA "Descargar PDF Quincenal" con gestión de descarga streaming.
2. **Tarea F2 — Integración en `PeriodDetailView`**:
   - Actualizar `src/app/admin/nomina/[id]/period-detail-view.tsx`.
   - Agregar botón "Imprimir Recibos de Pago" en la barra de acciones superior.
   - Agregar botón/icono individual de descarga rápida de recibo en cada fila de la tabla de colaboradores.
3. **Tarea F3 — Enlace en `PayslipDocument` (Drawer / Vista Web)**:
   - Añadir en `src/components/payroll/payslip-document.tsx` el botón de acción secundaria "Descargar PDF Oficial Dominicano (2 Copias)" que llame directamente al endpoint individual.

### 7.3. Control de Calidad (`qa-engineer`)
1. **Tarea Q1 — Pruebas Unitarias del Motor de Letras y Fórmulas**:
   - Crear suite de tests `src/lib/domain/payroll/__tests__/number-to-words-do.test.ts`.
   - Validar casos extremos: `0.00`, `15250.50`, `8938.55`, `100000.00`, centavos impares.
   - Validar fórmulas salariales: `17000 / 23.83 = 713.39`, `17000 / 190.64 = 89.17`.
2. **Tarea Q2 — Pruebas de Integración y PDF Snapshot**:
   - Validar que el PDF generado por colaborador contiene exactamente 1 página por copia (2 páginas por juego) sin desbordes.
   - Validar la presencia de los 15 días cronológicos en la grilla.
   - Validar el enmascaramiento de cédula bajo Ley 172-13.

---

## 8. Riesgos, Trade-offs y Mitigaciones

| Riesgo / Trade-off | Impacto | Mitigación Arquitectónica |
|---|:---:|---|
| **Riesgo 1**: Generación lenta en lotes de empresas con más de 100 colaboradores | Medio | Generación en streaming directo mediante buffer secuencial de `pdfkit` sin almacenamiento temporal en disco. El tiempo estimado para 100 colaboradores (200 páginas) es ≤ 3.5 segundos. |
| **Riesgo 2**: Desborde vertical de la grilla en meses de 31 días (quincena de 16 días) | Alto | La altura de fila de la grilla se ajusta dinámicamente a 13.5 pt para quincenas de 16 días y 14.5 pt para quincenas de 13 a 15 días, asegurando que el bloque de firmas nunca caiga en una segunda hoja huérfana. |
| **Riesgo 3**: Discrepancias en turnos sin marcajes o días libres | Medio | La función `buildPayslipData` clasifica explícitamente los días sin turno como "Libre", los feriados según la tabla `Holiday`, y las inasistencias con guión "—" y observación "Ausente", sin arrojar errores de `null`. |
| **Riesgo 4**: Falla en descarga de PDFs de gran tamaño en navegadores móviles | Bajo | Se aplican headers HTTP canónicos `Content-Disposition: attachment` para forzar la descarga nativa en el dispositivo en lugar de forzar previsualización en el visor web embebido. |
