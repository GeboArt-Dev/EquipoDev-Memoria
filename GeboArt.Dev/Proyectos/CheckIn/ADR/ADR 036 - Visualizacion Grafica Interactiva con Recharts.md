---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "036"
estado: aprobado
aprobado_por: "Aprobado por el Dueño"
propuesto_por: "Architect — Equipo-Dev / TÊTE 360"
fecha: 2026-11-27
p1_backlog: 13
normativa_laboral: "Arts. 147, 158, 203, 204 y 205 del Código de Trabajo de la República Dominicana (Ley 16-92); Resolución CNS No. 01/2023; Regla de Cálculo de Valor Hora Normal (VHN = Salario / 190.64)"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Visualizacion-Grafica-Interactiva-Recharts]]"
ux_origen: "[[UX - Visualizacion-Grafica-Interactiva-Recharts]]"
---

# ADR 036: Visualización Gráfica Interactiva con Recharts (/admin/reportes y Dashboard Ejecutivo)

- **Estado**: Aprobado por el Dueño
- **Fecha**: 2026-11-27
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P1]]
- **Dominio**: Business Intelligence Reactivo, Analítica de Asistencia y Puntualidad, Auditoría Financiera de Sobretiempo (Ley 16-92), Recharts ^2.15.4 en Next.js 16 App Router (React 19), Bento Grid Responsivo, WCAG 2.1 AA y Primitivas Web Baseline (`[HV-FE-001]`)
- **Especificación Funcional**: [[Spec - Visualizacion-Grafica-Interactiva-Recharts]]
- **Especificación UX**: [[UX - Visualizacion-Grafica-Interactiva-Recharts]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` **Infraestructura de Dependencias y Entorno**: El proyecto CheckIn opera bajo Next.js 16.4.5 App Router con React 19.3.0, Tailwind CSS 4 y PostgreSQL mediante Prisma ORM. La dependencia vectorial de visualización `recharts` (^2.15.4) ya se encuentra instalada en `package.json`, junto con `lucide-react` (^1.55.0) y `date-fns` (^4.4.0). No se requiere la instalación de librerías de gráficos adicionales.
- `[Seguro]` **Riesgo Crítico de Hydration Mismatch en React 19 / SSR**: Los componentes SVG de `recharts` dependen de la lectura del DOM (`window`, dimensiones de caja contenedora, IDs generados internamente para `<defs>` y `<linearGradient>`). En el renderizado en servidor de Next.js App Router, renderizar directamente `<ResponsiveContainer>` provoca discrepancias de hidratación (*Hydration Mismatches*) o caídas en cliente. Se requiere un patrón arquitectónico de montaje cliente determinista (`ssr: false` vía dynamic import o hook de guardia `useMounted()`).
- `[Seguro]` **Marco Legal Dominicano de Jornada y Recargos de Sobretiempo (Ley 16-92)**:
  1. *Jornada Ordinaria (Art. 147 CT)*: Máximo legal de 44 horas semanales diurnas u 8 horas diarias.
  2. *Horas Suplementarias al 35% (Art. 203 Ord. 1 CT)*: Aquellas laboradas en exceso de la jornada semanal ordinaria de 44 horas hasta las 68 horas semanales; se pagan con un recargo del treinta y cinco por ciento (35%) sobre el valor de la hora normal.
  3. *Horas Extraordinarias al 100% (Arts. 158 y 203 Ord. 2 CT)*: Las horas que excedan de 68 semanales, así como los descansos semanales y los días feriados oficiales declarados por el Ministerio de Trabajo, se compensan con un recargo del cien por ciento (100%).
  4. *Valor de la Hora Normal (VHN)*: Según la doctrina y el estándar del Ministerio de Trabajo:
     $$\text{VHN} = \frac{\text{Salario Mensual}}{190.64}$$
- `[Seguro]` **Decisiones Vinculantes del Dueño de Producto Incorporadas**:
  1. *Decisión 1 (D1)*: Incorporación de indicadores comparativos porcentuales ($+/- \%$ vs ciclo inmediatamente anterior) en las Bento Cards de KPIs acompañados por micro-gráficos vectoriales (**Sparklines** de 36px) con gradiente semántico.
  2. *Decisión 2 (D2)*: Control segmentado reactivo en el gráfico de sobretiempo de `/admin/reportes?category=hours` para alternar sin recarga entre **"Horas acumuladas"** (desglose horario) y **"Costo proyectado en DOP (RD$)"** (desglose financiero imputable a nómina).
  3. *Decisión 3 (D3)*: Ranking comparativo de sucursales con filtro tri-estado `[Top 5 Mejores] [Top 5 Críticas] [Ver Todas]`, manteniendo intacta y plenamente operable la tabla tabular detallada de colaboradores debajo del área gráfica.
- `[Probable]` La agregación analítica realizada en consultas dedicadas en PostgreSQL con índices compuestos en `[companyId, punchTime]` reduce la latencia de respuesta del backend a menos de 45 ms para rangos mensuales de hasta 1,000 colaboradores.
- `[Especulando]` La visualización gráfica del costo financiero de sobretiempo en tiempo real permitirá a los gerentes de operaciones reducir en un 12% a 18% las desviaciones presupuestarias previas a la generación del DGT-2 y la planilla de nómina quincenal.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura desacoplada en 4 niveles para la ingestión, agregación, entrega y visualización interactiva de métricas de asistencia y horas extras:

```mermaid
flowchart TD
    subgraph UI ["1. Capa de Presentación (React 19 / Client Components)"]
        DASH["/admin (Dashboard Ejecutivo)\nBento Grid 4 Columnas"]
        REP["/admin/reportes (Centro de BI)\nTabs: Attendance / Hours"]
        SPARK["KpiSparkline (36px AreaChart)"]
        TREND["AttendanceTrendChart (AreaChart Dual)"]
        BRANCH["BranchPerformanceBarChart (Horizontal BarChart)\nFiltro: Top 5 / Críticas / Todas"]
        OVERTIME["OvertimeDistributionChart (Stacked BarChart)\nToggle: Horas vs Costo DOP"]
    end

    subgraph ClientWrapper ["2. Aislamiento Anti-Hydration & Tokens"]
        WRAP["ChartContainer ('use client' + Dynamic Import ssr:false)\nSkeletons CLS = 0 + useChartTokens() Hook"]
    end

    subgraph Actions ["3. Capa de Agregación & Server Actions"]
        ACT_TREND["getAttendanceTrendsAction(filters)"]
        ACT_BRANCH["getBranchPerformanceAction(filters)"]
        ACT_OVERTIME["getOvertimeDistributionAction(filters)"]
        ACT_SPARK["getKpiSparklinesAction(filters)"]
    end

    subgraph Domain ["4. Motor de Dominio Analítico (Puro / Inmutable)"]
        ENGINE["analytics-engine.ts\n- Clasificación 44h / 35% / 100%\n- VHN = Salario / 190.64\n- Deltas porcentuales vs ciclo previo"]
    end

    subgraph DB ["5. Persistencia PostgreSQL (Multi-Tenant)"]
        PRISMA["Prisma ORM (Aislamiento CompanyId)\nÍndices: [companyId, punchTime], [companyId, date]"]
    end

    DASH --> WRAP
    REP --> WRAP
    WRAP --> SPARK
    WRAP --> TREND
    WRAP --> BRANCH
    WRAP --> OVERTIME

    TREND --> ACT_TREND
    BRANCH --> ACT_BRANCH
    OVERTIME --> ACT_OVERTIME
    SPARK --> ACT_SPARK

    ACT_TREND --> ENGINE
    ACT_BRANCH --> ENGINE
    ACT_OVERTIME --> ENGINE
    ACT_SPARK --> ENGINE

    ENGINE --> PRISMA
```

### Componentes Afectados y Archivos a Crear / Modificar

#### A. Nuevos Archivos de Dominio y Backend
1. `src/lib/domain/analytics-engine.ts`: Motor de dominio puro para cálculo de tasas de asistencia, agrupamiento por sucursales, series temporales continuas y cálculo legal de horas suplementarias (35%) y extraordinarias (100%) con su valor en DOP ($VHN = \text{Salario}/190.64$).
2. `src/lib/analytics/analytics-queries.ts`: Consultas SQL/Prisma agregadas con aislamiento estricto por `session.companyId`, filtrado por rol (administrador vs supervisor de sucursal) y paginación acotada.
3. `src/lib/analytics/analytics-actions.ts`: Server Actions seguras con validación Zod (`reportFilterSchema`), tipadas con `ActionState` y revalidación granular.

#### B. Nuevos Archivos de Presentación (Frontend)
1. `src/components/analytics/chart-container.tsx`: Wrapper cliente que encapsula `ResponsiveContainer`, previene el hydration mismatch (vía guard `mounted` o `dynamic(..., { ssr: false })`), gestiona los 5 estados de UI (Skeleton, Empty, Error, Éxito, Parcial) y provee la tabla `sr-only` accesible.
2. `src/components/analytics/kpi-sparkline.tsx`: Micro-gráfico vectorial de 36px de altura sin ejes ni cuadrícula, con degradado sutil y dirección semántica de color según la polaridad de la métrica.
3. `src/components/analytics/attendance-trend-chart.tsx`: Gráfico de áreas multi-serie (Puntuales, Tardanzas, Ausencias) con selector de rango (7 días, 14 días, mes actual) y tooltip flotante con badges temáticos.
4. `src/components/analytics/branch-performance-bar-chart.tsx`: Gráfico de barras horizontales ordenado por puntualidad relativa con selector reactivo `[Top 5 Mejores] [Top 5 Críticas] [Ver Todas]`.
5. `src/components/analytics/overtime-distribution-chart.tsx`: Gráfico de barras compuestas apiladas con switch segmentado reactivo `[Horas Acumuladas]` vs `[Costo Proyectado (RD$)]`.

#### C. Archivos Existentes a Refactorizar / Modificar
1. `src/app/admin/page.tsx`: Actualización del Bento Grid superior inyectando `KpiSparkline` y sustitución de la curva de asistencia con datos sintéticos por `AttendanceTrendChart` conectado al backend real.
2. `src/app/admin/reportes/reports-dashboard.tsx`: Inyección de los bloques gráficos de analítica en las pestañas `attendance` y `hours`, integrando los selectores del dueño y preservando la tabla tabular operativa al 100%.
3. `prisma/schema.prisma`: Verificación de índices compuestos `[companyId, punchTime]` en el modelo `Punch` y `[companyId, date]` en turnos para optimizar lecturas analíticas.

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

Siguiendo el estándar de diseño corporativo y el pre-flight check de `Aprendizajes/Hipotesis-Validadas.md` (`[HV-FE-001]`):

1. **Librería de Componentes UI**: **FlyonUI** + **Tailwind CSS 4**. Se implementa un Bento Grid mobile-first con espaciado consistente (`gap-4 sm:gap-6`), bordes sutiles (`border border-border/60`), superficies elevadas (`bg-surface shadow-card`) y esquinas redondeadas (`rounded-2xl`).
2. **Suite de Iconografía Vectorial**: **`lucide-react`** (^1.55.0). Íconos consistentes en trazo de 20px / 24px (`TrendingUp`, `TrendingDown`, `Minus`, `ClockCheck`, `AlertTriangle`, `CalendarX`, `BarChart3`).
3. **Suite de Visualización de Datos / Gráficos**: **`recharts`** (^2.15.4). Autorizada como **única** librería gráfica del proyecto. No se permite importar bibliotecas externas adicionales.
4. **Layout Shell**:
   - Sidebar fija con navegación administrativa.
   - Topbar con selector de sucursal global y alternador de tema claro/oscuro.
   - Bento Grid responsivo: 4 columnas en escritorios grandes ($\ge 1024\text{ px}$), 2 columnas en tabletas ($\ge 640\text{ px}$) y 1 columna fluida en móviles ($< 640\text{ px}$).
5. **Gestión de Color Adaptativo y Modo Claro / Oscuro**:
   - Prohibido el uso de colores HEX quemados (*hardcoded*) en trazos y rellenos de Recharts.
   - Todos los componentes SVG consumen variables CSS del sistema de diseño resueltas dinámicamente (`var(--color-brand)`, `var(--color-success)`, `var(--color-warning)`, `var(--color-error)`, `var(--border)`, `var(--muted)`).
   - El contraste texto-fondo cumple estrictamente con el ratio $\ge 4.5:1$ exigido por WCAG 2.1 AA.
6. **Autorización Explícita de Dependencias**:
   - Se autoriza expresamente a `frontend-dev` para emplear los paquetes ya instalados `recharts` (^2.15.4) y `lucide-react` (^1.55.0), sin adición de paquetes npm pesados para modales o tooltips.
   - Se instruye el uso de primitivas web Baseline (`[HV-FE-001]`): `@container` queries para adaptabilidad contextual y tablas estructuradas accesibles con clase `sr-only` para lectores de pantalla.

---

## 4. Alternativas Descartadas

### 4.1. Gráficos Generados en Servidor (SSR Canvas / SVG Estático o Puppeteer)
- **Motivo de Descarte**: La generación de imágenes o SVG complejos en funciones serverless de Netlify o Lambda introduce penalizaciones de latencia de 400ms a 1,200ms por petición, bloquea el renderizado inicial y destruye la interactividad fluida (tooltips al cursor, alternancia instantánea de modo Horas/Costo y ordenamiento dinámico Top 5).

### 4.2. Migración a Chart.js, ApexCharts o Highcharts
- **Motivo de Descarte**: Incompatible con el principio de economía de bundles y gobernanza técnica. `recharts` (^2.15.4) ya está presente en las dependencias de producción, es nativo de React, soporta renderizado declarativo por SVG y satisface holgadamente las necesidades analíticas de CheckIn sin introducir dependencias comerciales (Highcharts) ni wrappers desactualizados de Canvas.

### 4.3. Procesamiento y Agregación Analítica Completa en el Cliente (Navegador)
- **Motivo de Descarte**: Descargar todos los marcajes biométricos y turnos brutos del mes hacia el navegador del cliente para agruparlos en JavaScript degrada la memoria en dispositivos móviles, consume ancho de banda innecesario y constituye un riesgo de seguridad de datos laborales. La agregación debe computarse en PostgreSQL y el motor de dominio backend.

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Endpoint 1: Tendencias Temporales de Asistencia
`POST /api/admin/analytics/attendance-trends`

#### Request Body (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "AttendanceTrendsRequest",
  "type": "object",
  "required": ["preset"],
  "properties": {
    "preset": { "type": "string", "enum": ["7d", "14d", "30d", "this_month", "custom"] },
    "from": { "type": "string", "pattern": "^\\d{4}-\\d{2}-\\d{2}$" },
    "to": { "type": "string", "pattern": "^\\d{4}-\\d{2}-\\d{2}$" },
    "branchId": { "type": ["string", "null"] }
  }
}
```

#### Successful Response (200 OK):
```json
{
  "status": "success",
  "data": {
    "summary": {
      "averagePunctualityRate": 92.4,
      "totalExpectedPunches": 1250,
      "totalPunctual": 1155,
      "totalTardy": 65,
      "totalAbsent": 30
    },
    "series": [
      {
        "date": "2026-11-15",
        "displayDate": "15 Nov",
        "fullDateLabel": "Viernes, 15 de Noviembre de 2026",
        "activeEmployees": 150,
        "punctualCount": 138,
        "tardyCount": 8,
        "absentCount": 4,
        "punctualityRate": 92.0,
        "isPartialDay": false
      }
    ]
  }
}
```

### 5.2. Endpoint 2: Rendimiento Comparativo por Sucursal
`POST /api/admin/analytics/branch-performance`

#### Request Body (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "BranchPerformanceRequest",
  "type": "object",
  "required": ["preset"],
  "properties": {
    "preset": { "type": "string", "enum": ["this_week", "this_fortnight", "this_month", "custom"] },
    "from": { "type": "string", "pattern": "^\\d{4}-\\d{2}-\\d{2}$" },
    "to": { "type": "string", "pattern": "^\\d{4}-\\d{2}-\\d{2}$" },
    "viewMode": { "type": "string", "enum": ["top5", "bottom5", "all"], "default": "top5" }
  }
}
```

#### Successful Response (200 OK):
```json
{
  "status": "success",
  "data": {
    "viewMode": "top5",
    "totalBranches": 8,
    "branches": [
      {
        "branchId": "br_piantini_01",
        "branchName": "Piantini",
        "totalEmployees": 45,
        "expectedPunches": 450,
        "punctualPunches": 435,
        "tardyPunches": 12,
        "absentPunches": 3,
        "punctualityRate": 96.6,
        "statusTone": "success"
      }
    ]
  }
}
```

### 5.3. Endpoint 3: Distribución de Horas Extras y Recargos Laborales (Ley 16-92)
`POST /api/admin/analytics/overtime-distribution`

#### Request Body (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "OvertimeDistributionRequest",
  "type": "object",
  "required": ["preset", "mode"],
  "properties": {
    "preset": { "type": "string", "enum": ["this_week", "this_fortnight", "this_month", "custom"] },
    "mode": { "type": "string", "enum": ["hours", "cost_dop"] },
    "from": { "type": "string", "pattern": "^\\d{4}-\\d{2}-\\d{2}$" },
    "to": { "type": "string", "pattern": "^\\d{4}-\\d{2}-\\d{2}$" },
    "branchId": { "type": ["string", "null"] }
  }
}
```

#### Successful Response (200 OK):
```json
{
  "status": "success",
  "data": {
    "mode": "cost_dop",
    "currency": "DOP",
    "totals": {
      "totalRegularHours": 1760.0,
      "totalOvertime35Hours": 85.5,
      "totalOvertime100Hours": 24.0,
      "totalRegularCostDop": 352000.0,
      "totalOvertime35CostDop": 23085.0,
      "totalOvertime100CostDop": 9600.0,
      "grandTotalCostDop": 384685.0
    },
    "points": [
      {
        "periodLabel": "Semana 46",
        "regularHours": 440.0,
        "overtime35Hours": 22.5,
        "overtime100Hours": 6.0,
        "regularCostDop": 88000.0,
        "overtime35CostDop": 6075.0,
        "overtime100CostDop": 2400.0,
        "totalHours": 468.5,
        "totalCostDop": 96475.0
      }
    ]
  }
}
```

### 5.4. Endpoint 4: Micro-Series para KPI Sparklines
`POST /api/admin/analytics/kpi-sparklines`

#### Successful Response (200 OK):
```json
{
  "status": "success",
  "data": {
    "attendanceRate": {
      "current": 94.2,
      "previous": 90.0,
      "deltaPercent": 4.2,
      "trend": "up",
      "tone": "success",
      "sparkline": [
        { "date": "2026-11-10", "value": 90.0 },
        { "date": "2026-11-11", "value": 91.5 },
        { "date": "2026-11-12", "value": 93.0 },
        { "date": "2026-11-13", "value": 92.5 },
        { "date": "2026-11-14", "value": 94.0 },
        { "date": "2026-11-15", "value": 94.2 }
      ]
    },
    "tardyIncidents": {
      "current": 8,
      "previous": 10,
      "deltaPercent": -20.0,
      "trend": "down",
      "tone": "success",
      "sparkline": [
        { "date": "2026-11-10", "value": 12 },
        { "date": "2026-11-15", "value": 8 }
      ]
    }
  }
}
```

### 5.5. Estructura Canónica de Error HTTP Tipado (400, 401, 403, 500)
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "AnalyticsApiErrorResponse",
  "type": "object",
  "required": ["status", "error"],
  "properties": {
    "status": { "type": "string", "enum": ["error"] },
    "error": {
      "type": "object",
      "required": ["code", "message"],
      "properties": {
        "code": {
          "type": "string",
          "enum": [
            "UNAUTHORIZED",
            "FORBIDDEN",
            "INVALID_FILTERS",
            "DATE_RANGE_EXCEEDED",
            "INTERNAL_ANALYTICS_ERROR"
          ]
        },
        "message": { "type": "string" },
        "details": { "type": "object" }
      }
    }
  }
}
```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Aislamiento Multi-Tenant Estricto e Inviolable**:
   - Toda consulta analítica valida la sesión mediante `requireRole(Role.ADMIN, Role.HR, Role.SUPERVISOR, Role.SUPER_ADMIN)` e inyecta obligatoriamente `where: { companyId: session.companyId }`.
   - Queda terminantemente prohibido procesar filtros `companyId` provenientes del cliente; el identificador de empresa se deriva exclusivamente de la sesión criptográfica en servidor.
2. **Control de Acceso Basado en Roles (RBAC)**:
   - Los roles `ADMIN` y `HR` pueden consultar todas las sucursales y tienen acceso al desglose financiero en pesos dominicanos (DOP).
   - El rol `SUPERVISOR` tiene forzado en servidor el parámetro `branchId: session.branchId` asignado. Si un supervisor intenta consultar métricas de otra sucursal, el backend aborta la petición con error `403 FORBIDDEN`.
   - El desglose monetario de costos salariales está restringido exclusivamente a roles directivos (`ADMIN`, `HR`, `SUPER_ADMIN`). Para el rol `SUPERVISOR`, el endpoint enmascara los valores de costo en cero o devuelve error de autorización.
3. **Validación Exhaustiva de Entradas**:
   - Se validan todos los rangos temporales mediante Zod y funciones puras de fecha dominicana (`rd-time.ts`), bloqueando rangos mayores a 366 días para mitigar ataques de denegación de servicio por consultas masivas.
4. **Gobernanza Nivel 3**:
   - Coste de infraestructura: **$0 USD adicionales**. La solución opera íntegramente sobre las instancias existentes de PostgreSQL y la infraestructura serverless de Next.js, sin aprovisionar servicios analíticos externos de pago (sin BigQuery, Datadog ni Snowflake).

---

## 7. Plan de Implementación Técnica y Asignación de Roles

### Tareas Asignadas a `backend-dev`:
- [x] **Tarea BE-1**: Crear el motor de analítica pura `src/lib/domain/analytics-engine.ts` implementando las fórmulas legales dominicanas (Arts. 147, 158, 203 CT) y cálculo de VHN ($VHN = \text{salario} / 190.64$).
- [x] **Tarea BE-2**: Implementar la capa de consultas agregadas en base de datos `src/lib/analytics/analytics-queries.ts` con aislamiento por `session.companyId` y filtro de sucursal.
- [x] **Tarea BE-3**: Exponer las Server Actions seguras en `src/lib/analytics/analytics-actions.ts` (`getAttendanceTrendsAction`, `getBranchPerformanceAction`, `getOvertimeDistributionAction`, `getKpiSparklinesAction`) con validación Zod.
- [x] **Tarea BE-4**: Verificar y aplicar migraciones de índices compuestos en `prisma/schema.prisma` si la telemetría lo exige (Verificado: índices `[companyId, occurredAt]`, `[companyId, type, occurredAt]` e `[companyId, date]` ya presentes).

### Tareas Asignadas a `frontend-dev`:
- [x] **Tarea FE-1**: Implementar el componente wrapper `src/components/analytics/chart-container.tsx` con soporte de `ResponsiveContainer`, dynamic import anti-hydration, gestión de tema claro/oscuro y tabla accesible `sr-only` (`[HV-FE-001]`).
- [x] **Tarea FE-2**: Crear el componente `src/components/analytics/kpi-sparkline.tsx` e integrarlo en las tarjetas Bento superiores del Dashboard y Centro de Reportes junto a los indicadores $+/-\%$.
- [x] **Tarea FE-3**: Implementar el componente `src/components/analytics/attendance-trend-chart.tsx` con selector de rango (7d, 14d, mes) y tooltip semántico enriquecido.
- [x] **Tarea FE-4**: Construir el componente `src/components/analytics/branch-performance-bar-chart.tsx` con selector segmentado reactivo `[Top 5 Mejores] [Top 5 Críticas] [Ver Todas]`.
- [x] **Tarea FE-5**: Desarrollar el componente `src/components/analytics/overtime-distribution-chart.tsx` con selector reactivo `[Horas Acumuladas]` vs `[Costo Proyectado (RD$)]`.
- [x] **Tarea FE-6**: Integrar y conectar las vistas completas en `src/app/admin/page.tsx` y `src/app/admin/reportes/reports-dashboard.tsx`, garantizando que la tabla tabular de colaboradores permanezca 100% operativa.
- [x] **Tarea FE-7**: Validar componentes con `npx modern-web-guidance@latest search "chart container"` y asegurar CLS = 0 con Skeletons proporcionales.

### Tareas Asignadas a `qa-engineer`:
- [ ] **Tarea QA-1**: Desarrollar la suite de pruebas unitarias `tests/domain/analytics-engine.test.ts` verificando la exactitud matemática de las horas suplementarias (35%), extraordinarias (100%) y el divisor legal 190.64.
- [ ] **Tarea QA-2**: Crear pruebas de integración para las Server Actions evaluando aislamiento multi-tenant y restricción RBAC para supervisores de sucursal.
- [ ] **Tarea QA-3**: Comprobar el tiempo de renderizado de Recharts en cliente ($< 250\text{ ms}$) y verificar CLS = 0.00 entre estado de Skeleton y gráfico hidratado.
- [ ] **Tarea QA-4**: Auditar el contraste visual de textos, ejes y tooltips en ambos temas (Claro y Oscuro) certificando cumplimiento WCAG 2.1 AA ($\ge 4.5:1$).
- [ ] **Tarea QA-5**: Ejecutar `npx modern-web-guidance@latest legacy-scan .` en los componentes de UI creados garantizando ausencia de patrones obsoletos.

---

## 8. Riesgos y Consecuencias

| Riesgo Técnico Identificado | Impacto | Probabilidad | Mitigación Arquitectónica |
|:---|:---:|:---:|:---|
| **Discrepancia de hidratación en SSR (React 19 / Recharts)** | Alto | `[Seguro]` | Aislamiento en `ChartContainer` con `"use client"` y carga diferida (`ssr: false`) o guard `useMounted()`. |
| **Degradación de rendimiento por renderizado SVG masivo en móviles con muchas sucursales** | Medio | `[Probable]` | Adopción de la **Decisión 3 (D3)** con filtro `Top 5`, acotando el render inicial a 5 barras y limitando `Ver Todas` con scroll virtualizado. |
| **Inconsistencias de zona horaria entre servidor y cliente** | Medio | `[Seguro]` | Todo agrupamiento de fechas se calcula con las funciones canónicas de `src/lib/domain/rd-time.ts` forzando `America/Santo_Domingo` (UTC-4). |
| **Fuga de información confidencial de costos de nómina a mandos medios** | Alto | `[Probable]` | Validación estricta en el handler de servidor: el modo `cost_dop` requiere rol `ADMIN` o `HR`; si el usuario es `SUPERVISOR`, los montos monetarios se sustituyen por `null`. |
| **Saltos bruscos de diseño (CLS > 0.1) al cargar gráficos** | Medio | `[Probable]` | Skeletons dimensionalmente simétricos con altura fija predefinida (`h-72` a `h-80`) y reservas de espacio CSS. |
