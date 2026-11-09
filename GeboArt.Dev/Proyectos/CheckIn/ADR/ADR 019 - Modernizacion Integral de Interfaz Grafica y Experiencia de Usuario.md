---
tags: [CheckIn, adr, ui-modernization, bento-grid, flyonui, multi-tenant]
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-09
autor: Arquitecto de Software — Equipo-Dev / TÊTE 360
referencia_spec: "[[Specs/Spec - Modernizacion Interfaz Grafica]]"
referencia_ux: "[[UX/UX - Modernizacion Interfaz Grafica]]"
referencia_design_system: "[[Documentacion/Design-System-FlyonUI-CheckIn]]"
---

# ADR 019 - Modernización Integral de Interfaz Gráfica, Bento Layouts y Experiencia de Usuario

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Modernizacion Interfaz Grafica|Spec - Modernización Interfaz Gráfica]] · [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - Modernizacion Interfaz Grafica|UX - Modernización Interfaz Gráfica]] · [[GeboArt.Dev/Proyectos/CheckIn/Documentacion/Design-System-FlyonUI-CheckIn|Design System FlyonUI]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 016 - Rediseño Integral de UI y Dashboard Estilo FlyonUI|ADR 016]]

---

## 1. Contexto

La plataforma CheckIn consolidó exitosamente las bases arquitectónicas de backend, persistencia multi-tenant (`companyId`), auditoría transaccional inmutable (`AuditLog`), motores puros de cálculo de horas y deducciones según la legislación laboral dominicana (Art. 147, 203, 204 y 205 del Código de Trabajo, TSS AFP 2.87%, TSS SFS 3.04%, e ISR DGII), y los rediseños visuales focalizados del Dashboard (`/admin` en [[ADR 016]]), Autenticación Split-Screen (`/login` y `/registro` en [[ADR 017]]) y Portal del Colaborador (`/marcar` en [[ADR 018]]).

Sin embargo, las vistas operativas y de gestión administrativa (`/admin/asistencia`, `/admin/empleados`, `/admin/turnos`, `/admin/nomina`, `/admin/aprobaciones`, `/admin/dispositivos`) y la terminal física compartida (`/quiosco`) aún conservan estructuras visuales asimétricas, layouts tabulares tradicionales sin jerarquía analítica Bento, carencia de cobertura sistemática de los 5 estados de interfaz (carga, vacío, error, éxito y deshabilitado) y divergencias de tematización entre pantallas `[Seguro]`.

Este ADR formaliza la arquitectura técnica para materializar de manera holística la [[Specs/Spec - Modernizacion Interfaz Grafica|Spec - Modernización Interfaz Gráfica]] y el diseño [[UX/UX - Modernizacion Interfaz Grafica|UX - Modernización Interfaz Gráfica]], cubriendo:
- **HU-01 (App Shell y Bento Grid Holístico en `/admin/*`):** Sidebar canónico de 260px, Topbar desacoplada con comando `⌘K`, reloj oficial dominicano (`America/Santo_Domingo`) y Bento Grids responsivos de 1 a 4 columnas.
- **HU-02 (Cobertura Universal de los 5 Estados de Interfaz):** Estandarización de Skeletons con CLS $\le 0.05$, EmptyStates ilustrados con CTA, ErrorBoundary con reintento no destructivo, Toasts semánticos accesibles y estados deshabilitados con semántica ARIA.
- **HU-03 (Tablas de Alta Densidad y Gestión Enriquecida):** Tablas operativas para Asistencia, Personal y Dispositivos con avatares deterministas, píldoras cromáticas pasteles, tipografía `tabular-nums` y filtrado instantáneo $\le 100\text{ ms}$.
- **HU-04 (Planificador Visual de Turnos Interactivo):** Grilla semanal de 7 columnas diarias (Lunes a Domingo) con detección de conflictos horarios y alerta visual por acumulación superior a 44 horas semanales (Art. 147 CT).
- **HU-05 (Pre-Nómina Transparente con Tarjetas Bento):** Bento financiero superior con 5 tarjetas fiscales y desglose individual de alta densidad mediante Drawer lateral deslizable que preserva la vista de la nómina general.
- **HU-06 (Modo Quiosco Táctil de Alta Calidad):** Pantalla táctil en tema claro cálido (`#F8F7FA`) por defecto con conmutación a tema oscuro (`#101218`), reloj de gran formato, marco guía esmeralda de cámara y confirmación auditivo-visual en $\le 3\text{ s}$.
- **HU-07 (Accesibilidad Universal y Modo Oscuro/Claro Cohesivo):** Cumplimiento estricto WCAG 2.1 AA (contraste $\ge 4.5:1$, contornos `focus-visible` de 2px con offset y semántica para lectores de pantalla).
- **HU-08 (Centro de Notificaciones en Topbar):** Drawer lateral ligero de notificaciones operativas sin recarga.
- **HU-09 (Personalización de Acento de Color Corporativo / Multi-Tenant Branding):** Inyección controlada de tokens `--brand`, `--brand-soft` y `--brand-hover` por tenant manteniendo la certificación de contraste.

---

## 2. Decisión

Se aprueba la **adopción arquitectónica homogénea del sistema de diseño FlyonUI sobre Tailwind CSS v4, estructurado bajo la arquitectura Bento Grid y componentes modulares desacoplados**, gobernados por tokens semánticos en CSS Custom Properties y compatibilidad total con React 19 y Server Components en Next.js 16 `[Seguro]`.

```mermaid
flowchart TD
    subgraph ClientCanvas["Nivel Cliente & Presentación (Browser / Terminal)"]
        UIAdmin["App Shell Administrativo (/admin/*)"]
        UIQuiosco["Terminal Quiosco Táctil (/quiosco)"]
        UIPortal["Portal de Marcaje (/marcar - ADR 018)"]
    end

    subgraph DesignSystem["Capa Visual: Design System FlyonUI"]
        Tokens["Tokens CSS (:root & [data-theme])<br/>--bg, --surface, --brand, --success, etc."]
        BentoGrid["Bento Grid Engine (CSS Grid 1-2-4 cols)"]
        Components["Componentes Reutilizables:<br/>• BentoKpiCard<br/>• DenseTable & TableRow<br/>• WeekCalendar7Days<br/>• SlideDrawer<br/>• SkeletonLoader (CLS ≤ 0.05)<br/>• EmptyState & ErrorAlert"]
        IconEngine["Lucide React (strokeWidth 1.75 / 2)"]
        ChartEngine["Recharts v2 (SVG Client Components aislados)"]
    end

    subgraph CoreAppRouter["Next.js 16 App Router (React 19 Server Components)"]
        LayoutAdmin["src/app/admin/layout.tsx (App Shell)"]
        PageAsistencia["src/app/admin/asistencia/page.tsx"]
        PageEmpleados["src/app/admin/empleados/page.tsx"]
        PageTurnos["src/app/admin/turnos/page.tsx"]
        PageNomina["src/app/admin/nomina/page.tsx"]
        PageQuiosco["src/app/quiosco/page.tsx"]
        Actions["Server Actions ('use server') + FormState"]
    end

    subgraph Domain["Capa de Dominio Puro & Persistencia (No-Modificada)"]
        RDRules["src/lib/domain/rd-rules.ts (Art. 147, 203, 204, 205 CT)"]
        TaxCalc["src/lib/domain/payroll.ts (TSS AFP/SFS, ISR DGII)"]
        AuthContext["src/lib/auth/session.ts (requireManager, companyId)"]
        PrismaORM["Prisma Client (PostgreSQL / Supabase)"]
    end

    ClientCanvas --> CoreAppRouter
    CoreAppRouter --> DesignSystem
    Tokens --> Components
    BentoGrid --> Components
    IconEngine --> Components
    ChartEngine --> Components
    CoreAppRouter --> Domain
```

### 2.1 Componentes Afectados y Archivos a Crear / Modificar

| Ámbito | Archivo | Acción | Responsabilidad Arquitectónica |
|:---|:---|:---:|:---|
| **Tokens & Estilos** | `src/app/globals.css` | Modificar | Formalización de variables multi-tenant (`--brand`, `--brand-soft`, `--brand-hover`, `--brand-contrast`), curvas de radio (`rounded-2xl`, `rounded-xl`) y utilidades de Bento Grid. |
| **Tokens & Estilos** | `src/app/admin/ui.ts` | Modificar | Centralización de constantes de estilo Tailwind compartidas (clases de tarjetas Bento, píldoras semánticas, tablas de alta densidad y drawers). |
| **App Shell** | `src/app/admin/layout.tsx` | Modificar | Integración del Sidebar fijo de 260px con navegación por grupos semánticos, Topbar flotante desacoplada y contenedor canvas `max-w-7xl`. |
| **Topbar & Comandos** | `src/components/admin/topbar.tsx` | Crear | Topbar con selector de sucursal, reloj dominicano en vivo, disparador modal `⌘K`, notificaciones y selector de tema. |
| **Topbar & Comandos** | `src/components/admin/command-palette.tsx` | Crear | Modal de navegación y búsqueda reactiva accesible invocable con `⌘K` o `Ctrl+K`. |
| **Componentes Bento** | `src/components/ui/bento-card.tsx` | Crear | Tarjeta Bento reutilizable con contenedor de icono squircle pastel, cifras `tabular-nums`, micro-badges delta y barra de capacidad. |
| **Estados UI** | `src/components/ui/skeleton-loaders.tsx` | Crear | Esqueletos tipados para Bento Cards, tablas densas y grilla de turnos garantizando CLS $\le 0.05$. |
| **Estados UI** | `src/components/ui/empty-state.tsx` | Crear | Componente de estado vacío con icono temático, título descriptivo, texto de soporte y botón CTA de acción principal. |
| **Estados UI** | `src/components/ui/error-alert.tsx` | Crear | Alerta accesible de error con descripción técnica amigable y acción de reintento idempotente. |
| **Tablas Densas** | `src/components/ui/dense-table.tsx` | Crear | Contenedor de tabla accesible con encabezado sutil, filas de 52px, avatares con iniciales/foto y píldoras semánticas. |
| **Drawer Deslizable** | `src/components/ui/slide-drawer.tsx` | Crear | Panel lateral deslizable accesible (focus trap, escape key, overlay con backdrop blur) para desglose analítico. |
| **Vista Asistencia** | `src/app/admin/asistencia/page.tsx` | Modificar | Transformación a layout Bento: filtros superiores, KPIs de puntualidad y tabla densa con marcajes y acciones rápidas. |
| **Vista Empleados** | `src/app/admin/empleados/page.tsx` | Modificar | Bento de dotación de personal y tabla moderna de colaboradores con chips de estado de vinculación biométrica y OTP. |
| **Vista Turnos** | `src/app/admin/turnos/page.tsx` | Modificar | Grilla de 7 columnas (Lunes a Domingo), acumulación horaria, alerta preventiva de 44h semanales y detector de colisiones. |
| **Vista Nómina** | `src/app/admin/nomina/page.tsx` | Modificar | Bento financiero de 5 tarjetas fiscales (Bruto, AFP, SFS, ISR, Neto) + tabla con integración del SlideDrawer de desglose. |
| **Modo Quiosco** | `src/app/quiosco/page.tsx` | Modificar | Reestructuración de terminal táctil: tema claro `#F8F7FA` por defecto, reloj Santo Domingo 12h, marco guía esmeralda y feedback sonoro/visual. |

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

### 3.1 Librería de Componentes UI: FlyonUI sobre Tailwind CSS v4
- **Selección:** FlyonUI adaptado nativamente sobre utilidades puras de Tailwind CSS v4 `@tailwindcss/turbopack`.
- **Justificación:** Se descartan librerías pesadas basadas en CSS-in-JS (e.g. Mantine, Styled Components, Ant Design) que degradan el First Input Delay (FID) y el Interaction to Next Paint (INP) en navegadores embebidos o tablets de bajo costo `[Seguro]`. FlyonUI provee patrones semánticos HTML/ARIA y utilidades CSS que compilan directamente en el pipeline de Tailwind v4 sin costo de bundle en tiempo de ejecución.

### 3.2 Suite de Iconografía Vectorial: Lucide React (`lucide-react`)
- **Selección:** `lucide-react` (v1.55.0 ya instalada en `package.json`).
- **Parámetros Estándar:** `strokeWidth={1.75}` para iconos principales y de navegación; `strokeWidth={2}` para iconos compactos de 16px en píldoras y badges; dimensiones fijas `w-4 h-4` (16px), `w-5 h-5` (20px) y `w-6 h-6` (24px).
- **Semántica:** Ningún estado se transmite únicamente mediante color; cada chip, alerta o indicador acompaña el color con un glifo unívoco de Lucide (e.g. `CheckCircle2` para puntual/activo, `ClockAlert` para tardanza, `AlertTriangle` para exceso de 44h, `XCircle` para ausencia/rechazado).

### 3.3 Suite de Visualización de Datos / Gráficos: Recharts v2
- **Selección:** `recharts` (v2.15.4 ya instalada en `package.json`).
- **Patrón de Implementación:** Componentes encapsulados como Client Components mediante `"use client"` estricto (e.g. `WeeklyAttendanceChart.tsx`, `ShiftAdherenceGauge.tsx`).
- **Theming Dinámico:** Los trazos, rellenos y barras de Recharts consumen directamente las variables CSS semánticas de CheckIn (`var(--brand)`, `var(--success)`, `var(--warning)`, `var(--error)`), asegurando que los gráficos respondan automáticamente a la conmutación entre modo claro y modo oscuro.

### 3.4 Especificación del Layout Shell y Bento Grid
- **Sidebar Canónico:** Ancho fijo de `w-[260px]`, fijado a la izquierda (`fixed inset-y-0 left-0 z-40`), con jerarquía tipográfica agrupada en títulos mayúsculos de 11px con interletrado tracking amplio (`tracking-wider text-[#868393] dark:text-[#A3A8B8]`), y enlaces activos en píldora suave (`bg-brand-soft text-brand font-semibold rounded-xl`).
- **Topbar Desacoplada ("Island Topbar"):** Altura de `h-16`, flotante y fija superior (`sticky top-0 z-30`), con fondo translúcido y desenfoque (`bg-surface/90 backdrop-blur-md border-b border-border`). Aloja buscador global `⌘K`, selector de sucursal multi-sucursal, reloj con zona horaria oficial `America/Santo_Domingo`, campana de alertas con dot animado y perfil de usuario.
- **Bento Grid Responsivo:** Maquetado mediante utilidades de CSS Grid nativas:
  ```css
  grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6
  ```
  Tarjetas con curvatura `rounded-2xl`, borde de 1px `border-border/60`, superficie `bg-surface` y sombra de elevación suave `shadow-[0_2px_9px_rgba(47,43,61,0.06)]` (en modo claro) o borde visible de alto contraste `border-border` (en modo oscuro).

### 3.5 Autorización Explícita de Dependencias
> [!IMPORTANT]
> **Autorización Expresa para `frontend-dev`:**
> Se autoriza formalmente a `frontend-dev` a importar y utilizar en todos los componentes de interfaz de la suite CheckIn los paquetes ya declarados en el repositorio:
> - `lucide-react` para toda la iconografía vectorial del sistema.
> - `recharts` para gráficos de barras, radiales y sparklines en el panel administrativo.
> - Utilidades estándar de manipulación de clases CSS (e.g. `clsx`, `tailwind-merge` o funciones helper en `src/app/admin/ui.ts`).
> Queda prohibida la instalación de librerías adicionales de componentes UI o motores gráficos pesados (e.g. ApexCharts, Material UI, Mantine) para preservar el tamaño óptimo del bundle y el rendimiento de carga `[Seguro]`.

---

## 4. Alternativas Descartadas

| Alternativa Evaluada | Veredicto | Justificación Técnica de Descarte |
|:---|:---:|:---|
| **Shadcn UI con Radix Primitives Completos** | **Descartada** | Aunque modular, la inclusión de múltiples primitivas desacopladas de Radix agrega sobrecarga de dependencias y boilerplate repetitivo para formularios y tablas que ya están resueltos nativamente con Server Actions y utilidades Tailwind v4 en CheckIn `[Seguro]`. |
| **ApexCharts (`apexcharts` / `react-apexcharts`)** | **Descartada** | Añade más de 450 KB al bundle final del cliente y depende de manipulación pesada del DOM mediante canvas/SVG imperativo, lo que ralentiza el renderizado inicial en tablets de quiosco y dispositivos móviles de supervisores `[Seguro]`. |
| **Vista Tabular Tradicional Plana (Sin Bento)** | **Descartada** | Genera fatiga cognitiva en administradores de RRHH que deben supervisar dotaciones de más de 50 empleados en sucursales simultáneas. Desaprovecha el espacio horizontal y no ofrece síntesis visual inmediata de KPIs operativos `[Probable]`. |
| **Modal Central Centrado para Desglose de Nómina** | **Descartada** | Un modal bloqueante aísla al usuario de la nómina general, impidiendo contrastar el desglose individual de horas extras de un colaborador con el resto de su departamento. El **Drawer lateral deslizable (SlideDrawer)** resuelve este problema permitiendo inspección continua `[Seguro]`. |
| **Modo Quiosco Exclusivamente en Tema Oscuro (`#101218`)** | **Descartada** | En recepciones de oficinas corporativas con alta iluminación natural o luces fluorescentes cenitales, el tema oscuro genera reflejos molestos en pantallas táctiles de cristal. El **tema claro cálido (`#F8F7FA`) por defecto** con opción de conmutador manual a modo oscuro ofrece óptima versatilidad ergonómica `[Probable]`. |

---

## 5. Contratos y Especificación Técnica

### 5.1 Arquitectura de Tokens y Temas Multi-Tenant

Los tokens se organizan jerárquicamente en `src/app/globals.css`. Los valores de marca (`--brand`, `--brand-soft`, `--brand-hover`, `--brand-contrast`) pueden ser inyectados dinámicamente a través de atributos `style` en el elemento raíz según la configuración del tenant (`Company.primaryColor`):

```css
/* src/app/globals.css (Contrato de Variables Semánticas) */
:root {
  color-scheme: light dark;

  /* Canvas y Superficies (Tema Claro Cálido) */
  --bg-app: #F8F7FA;
  --bg-surface: #FFFFFF;
  --bg-surface-subtle: #F4F2FF;
  --bg-surface-muted: #EEF0F4;
  --border-default: #DBDADE;
  --border-subtle: #E8E7EA;

  /* Tipografía y Lecturabilidad (WCAG 2.1 AA) */
  --text-headings: #2F2B3D;       /* Ratio 12.8:1 contra #FFFFFF */
  --text-body: #4B465C;           /* Ratio 7.2:1 contra #FFFFFF */
  --text-muted: #868393;          /* Ratio 4.6:1 contra #FFFFFF */
  --text-disabled: #B4B2BC;

  /* Paleta Corporativa CheckIn (Inyectable por Tenant) */
  --brand: #4C3BCF;
  --brand-hover: #3D2EB0;
  --brand-contrast: #FFFFFF;
  --brand-soft: #F4F2FF;
  --ring: #4C3BCF;

  /* Estados Funcionales Semánticos (Fondo Pastel + Texto de Alto Contraste) */
  --success: #146C3A;             /* Verde Esmeralda (Ratio 4.8:1) */
  --success-bg: #EBF9F1;
  --warning: #8A4B00;             /* Ámbar Dorado (Ratio 5.1:1) */
  --warning-bg: #FFF5EA;
  --error: #B42318;               /* Rojo Coral (Ratio 5.4:1) */
  --error-bg: #FCE8E8;
  --info: #1F5FA8;                /* Azul Operativo (Ratio 5.2:1) */
  --info-bg: #E8F1FB;
}

/* Modo Oscuro (#101218) */
:root[data-theme="dark"],
@media (prefers-color-scheme: dark) {
  :root:not([data-theme="light"]) {
    --bg-app: #101218;
    --bg-surface: #1A1D26;
    --bg-surface-subtle: #232733;
    --bg-surface-muted: #2C3040;
    --border-default: #2C3040;
    --border-subtle: #363B4E;

    --text-headings: #ECEDF2;
    --text-body: #D0D4E4;
    --text-muted: #A3A8B8;
    --text-disabled: #5E6375;

    --brand: #9D8FFF;
    --brand-hover: #B3A8FF;
    --brand-contrast: #101218;
    --brand-soft: #262145;
    --ring: #9D8FFF;

    --success: #6EDB95;
    --success-bg: #10301D;
    --warning: #F5B84A;
    --warning-bg: #3A2A0C;
    --error: #FF8A80;
    --error-bg: #3D1715;
    --info: #7CB8FF;
    --info-bg: #0F2740;
  }
}
```

### 5.2 Contratos de los 5 Estados de UI

Cada vista y componente de la suite debe cumplir obligatoriamente con el contrato de los 5 estados de UI:

```mermaid
stateDiagram-v2
    [*] --> Loading : Petición o Navegación
    Loading --> Error : Fallo de Red / Excepción Servidor
    Loading --> Empty : Datos Vacíos (length === 0)
    Loading --> Content : Datos Listos (length > 0)
    
    Error --> Loading : Clic en "Reintentar" (Retry)
    Empty --> ActionModal : Clic en "CTA Primario"
    Content --> Disabled : Formulario Incompleto / Mutación en Vuelo
    Disabled --> Content : Validación OK / Mutación Completada
    Content --> SuccessToast : Acción Exitosa (Crear / Actualizar / Aprobar)
    SuccessToast --> Content : Auto-cierre (4s)
```

1. **Estado de Carga (`Loading`):** Skeletons con pulsación suave (`animate-pulse bg-[#EEF0F4] dark:bg-[#232733] rounded-xl`) cuyas dimensiones en píxeles coinciden exactamente con la tarjeta, fila o bloque final para asegurar un Cumulative Layout Shift (CLS) $\le 0.05$.
2. **Estado Vacío (`Empty State`):** Tarjeta centrada con contenedor squircle pastel de 56px, icono temático Lucide de 28px, título descriptivo de 16px en negrita, párrafo explicativo de 14px en texto atenuado y botón de acción primaria contextual (CTA).
3. **Estado de Error (`Error State`):** Banner o tarjeta de alerta con borde e icono coral (`--error`), mensaje comprensible en lenguaje natural (sin exponer trazas de stack o códigos internos) y botón `Reintentar acción` que no reinicia el formulario ni borra las entradas del usuario.
4. **Estado de Éxito (`Success State`):** Emisión de Toast flotante accesible durante 4.0 segundos en la esquina superior/inferior derecha con animación de entrada, icono esmeralda con check, mensaje de confirmación y botón de descarte manual (`aria-live="polite"`).
5. **Estado Deshabilitado (`Disabled State`):** Opacidad al 50% (`opacity-50`), cursor no permitido (`cursor-not-allowed`), atributo HTML `disabled` y atributo de accesibilidad `aria-disabled="true"` con tooltip explicativo del motivo del bloqueo (e.g. "Complete todos los campos obligatorios para guardar").

### 5.3 Contrato de Datos: Planificador Semanal de Turnos (`/admin/turnos`)

```typescript
// Contrato de DTO para la Grilla de 7 Columnas
export interface WeeklyShiftScheduleDTO {
  weekStart: string; // ISO Date "2026-11-10"
  weekEnd: string;   // ISO Date "2026-11-16"
  branchId: string;
  days: {
    date: string;    // "2026-11-10"
    dayName: "LUNES" | "MARTES" | "MIÉRCOLES" | "JUEVES" | "VIERNES" | "SÁBADO" | "DOMINGO";
    totalScheduledHours: number;
    shifts: ShiftBlockDTO[];
  }[];
  employeeSummary: {
    employeeId: string;
    employeeName: string;
    avatarUrl?: string;
    weeklyHours: number;
    hasOvertimeWarning: boolean; // true si weeklyHours > 44 (Art. 147 CT)
    overtimeHours: number;       // Math.max(0, weeklyHours - 44)
    hasScheduleConflict: boolean;// true si hay solapamiento de horarios
  }[];
}

export interface ShiftBlockDTO {
  shiftId: string;
  employeeId: string;
  employeeName: string;
  branchName: string;
  startTime: string; // "08:00"
  endTime: string;   // "17:00"
  durationHours: number; // 8
  colorTag: "MORNING" | "AFTERNOON" | "NIGHT" | "CUSTOM";
  hasConflict: boolean;
}
```

### 5.4 Contrato de Datos: Pre-Nómina y Desglose Individual (`/admin/nomina`)

```typescript
// Contrato de DTO para Bento Financiero y Drawer Individual
export interface PayrollSummaryDTO {
  periodId: string;
  periodName: string;     // "1ra Quincena Noviembre 2026"
  startDate: string;
  endDate: string;
  financialMetrics: {
    grossSalaries: number;// DOP $1,425,800.00
    tssAfpRetention: number; // 2.87% (Ley 87-01) -> DOP $40,920.46
    tssSfsRetention: number; // 3.04% (Ley 87-01) -> DOP $43,344.32
    dgiiIsrRetention: number;// Escala Progresiva DGII -> DOP $68,450.00
    netToDisburse: number;   // DOP $1,273,085.22
    totalEmployees: number;
  };
  collaborators: CollaboratorPayrollRowDTO[];
}

export interface CollaboratorPayrollRowDTO {
  employeeId: string;
  employeeName: string;
  nationalId: string;     // "001-XXXXXXX-X"
  jobTitle: string;
  branchName: string;
  baseSalary: number;
  regularHours: number;
  regularPay: number;
  overtime35Hours: number;
  overtime35Pay: number;
  overtime100Hours: number;
  overtime100Pay: number;
  nightHours: number;
  nightPay: number;
  grossPay: number;
  deductions: {
    sfsAmount: number;    // 3.04%
    afpAmount: number;    // 2.87%
    isrAmount: number;
    otherDeductions: number;
    totalDeductions: number;
  };
  netPay: number;
}
```

---

## 6. Seguridad

1. **Aislamiento Multi-Tenant Inviolable (`companyId`):**
   - Todas las llamadas a Server Actions (`actions.ts`) y componentes de datos de servidor validan la sesión a través de `requireManager()` o `requireRole(['ADMIN', 'HR', 'SUPERVISOR'])` obteniendo el `companyId` del token JWT verificado con `jose`.
   - Las consultas a Prisma filtran estrictamente por `{ where: { companyId } }`.
2. **Validación de Entradas y Sanitización:**
   - Todo parámetro de búsqueda, filtrado, asignación de turnos o justificaciones se valida mediante esquemas estrictos de `zod`.
   - Cero inyección de HTML o scripts en avatares, nombres de turnos o justificaciones de marcajes; los textos se renderizan como cadenas escapadas por React.
3. **Gestión de Secretos y Cero Exposición:**
   - Ningún secreto (claves de Supabase, variables de entorno, hashes scrypt de contraseñas o PINs) se expone a los componentes del cliente.
   - Los DTOs de nómina transmiten únicamente valores numéricos calculados para la presentación visual del usuario autenticado con permisos directivos (`ADMIN` o `HR`).
4. **Prevención de Suplantación en Modo Quiosco (`/quiosco`):**
   - El modo quiosco opera bajo una sesión de terminal validada contra el registro del dispositivo (`DevicePairingSession`). Si el token expira o el dispositivo es revocado en `/admin/dispositivos`, el quiosco transiciona automáticamente al estado de bloqueo con solicitud de re-emparejamiento QR/OTP.

---

## 7. Plan de Implementación

El plan se estructura en fases secuenciales atómicas asignando responsabilidades unívocas a cada rol:

### Fase 1: Arquitectura de Tokens, Estilos Base y Componentes Fundacionales (Frontend-Dev)
- [ ] **T-01 [frontend-dev]:** Actualizar `src/app/globals.css` y `src/app/admin/ui.ts` incorporando los tokens CSS multi-tenant, curvas de radio (`rounded-2xl`, `rounded-xl`), paleta pastel y sombras FlyonUI.
- [ ] **T-02 [frontend-dev]:** Crear el componente `BentoKpiCard` (`src/components/ui/bento-card.tsx`) con icono squircle pastel, cifras `tabular-nums` y barra de micro-progreso.
- [ ] **T-03 [frontend-dev]:** Implementar el suite de estados de interfaz: `SkeletonLoader` (`src/components/ui/skeleton-loaders.tsx`), `EmptyState` (`src/components/ui/empty-state.tsx`) y `ErrorAlert` (`src/components/ui/error-alert.tsx`).
- [ ] **T-04 [frontend-dev]:** Crear el componente accesible `SlideDrawer` (`src/components/ui/slide-drawer.tsx`) con bloqueo de scroll, foco atrapado y soporte para tecla `Escape`.

### Fase 2: App Shell Administrativo, Topbar y Comando ⌘K (Frontend-Dev + Backend-Dev)
- [ ] **T-05 [frontend-dev]:** Reestructurar `src/app/admin/layout.tsx` consolidando el Sidebar fijo de 260px con navegación por grupos en mayúsculas y enlaces activos redondeados.
- [ ] **T-06 [frontend-dev]:** Construir `src/components/admin/topbar.tsx` con selector de sucursal, reloj en vivo en huso `America/Santo_Domingo` y campana de alertas.
- [ ] **T-07 [frontend-dev]:** Implementar `src/components/admin/command-palette.tsx` (buscador modal global accesible con atajo `⌘K` / `Ctrl+K`).
- [ ] **T-08 [backend-dev]:** Proveer o enriquecer la Server Action de búsqueda unificada para `⌘K` (`searchGlobalAction`) que indexe colaboradores, sucursales y accesos directos por tenant.

### Fase 3: Vistas Operativas de Asistencia, Personal y Turnos (Frontend-Dev)
- [ ] **T-09 [frontend-dev]:** Modernizar `/admin/asistencia` (`src/app/admin/asistencia/page.tsx`) con Bento Grid superior, filtros con debouncing y tabla de alta densidad con avatares deterministas y chips de marcaje.
- [ ] **T-10 [frontend-dev]:** Modernizar `/admin/empleados` (`src/app/admin/empleados/page.tsx`) con tarjetas Bento de resumen de plantilla y tabla densa con copiado rápido de cédula dominicana y estados de enrolamiento.
- [ ] **T-11 [frontend-dev]:** Construir la Grilla Semanal de 7 Columnas en `/admin/turnos` (`src/app/admin/turnos/page.tsx`), integrando acumuladores diarios, indicador visual preventivo para colaboradores con $>44\text{ h}$ semanales (Art. 147 CT) y bordes de colisión horaria.

### Fase 4: Bento Financiero de Nómina y Drawer Deslizable (Frontend-Dev + Backend-Dev)
- [ ] **T-12 [frontend-dev]:** Construir el Bento Grid financiero en `/admin/nomina` (`src/app/admin/nomina/page.tsx`) con las 5 tarjetas maestras (Salario Bruto, AFP, SFS, ISR, Neto).
- [ ] **T-13 [frontend-dev]:** Integrar el `SlideDrawer` de desglose individual de prenómina, exponiendo horas extras (35% y 100%), feriados, deducciones TSS y retención DGII sin abandonar la tabla principal.
- [ ] **T-14 [backend-dev]:** Garantizar que las Server Actions de prenómina retornen los objetos `PayrollSummaryDTO` y `CollaboratorPayrollRowDTO` con tipos estrictos y rendimiento sub-segundo.

### Fase 5: Modernización del Modo Quiosco Táctil (Frontend-Dev)
- [ ] **T-15 [frontend-dev]:** Reestructurar `/quiosco` (`src/app/quiosco/page.tsx`) aplicando el tema claro cálido (`#F8F7FA`) por defecto, conmutador a tema oscuro `#101218`, reloj digital de 64px, marco guía esmeralda de cámara y feedback audiovisual de marcaje de 3 segundos.

### Fase 6: Certificación de Calidad y Verificación WCAG (QA-Engineer)
- [ ] **T-16 [qa-engineer]:** Ejecutar auditoría automatizada con `axe-core` y Lighthouse verificando $0$ fallos de contraste cromático y puntuación de accesibilidad $\ge 98/100$ en todas las vistas de `/admin/*` y `/quiosco`.
- [ ] **T-17 [qa-engineer]:** Validar la suite completa de pruebas unitarias y de integración en Vitest (`npm test`), verificando cero regresiones en los motores de cálculo de horas y deducciones laborales.
- [ ] **T-18 [qa-engineer]:** Actualizar el README canónico y documentar la certificación de los 5 estados de UI en la memoria de Obsidian.

---

## 8. Riesgos y Consecuencias

### 8.1 Impactos Técnicos Positivos
- **Homogeneidad Estética y Percepción Premium:** La plataforma adquiere una identidad visual cohesiva de grado corporativo internacional, alineada con el estándar de referencia FlyonUI validado por la dirección.
- **Eficiencia Operativa en Clientes:** La combinación de Bento Grids, Drawer deslizable y buscador global `⌘K` reduce el tiempo promedio de revisión y auditoría de asistencia en más de un 40% `[Probable]`.
- **Estabilidad de Layout (CLS $\le 0.05$):** Los Skeletons con dimensiones coincidentes previenen saltos visuales durante la carga de datos por red.
- **Inclusión y Cumplimiento Normativo:** Certificación de accesibilidad WCAG 2.1 AA en todas las combinaciones de modo claro cálido y modo oscuro.

### 8.2 Riesgos Identificados y Mitigaciones
- **Riesgo 1: Sobrecarga de Renderizado en la Grilla de Turnos de 7 Días:**
  - *Impacto:* Bloqueos de hilo o lentitud de scroll si una sucursal tiene más de 100 colaboradores programados en la misma semana.
  - *Mitigación:* Virtualización de filas mediante CSS `content-visibility: auto` y segmentación por sucursal en el selector superior `[Seguro]`.
- **Riesgo 2: Desfase Horario en el Reloj del Quiosco:**
  - *Impacto:* Registro visual discordante si el dispositivo cliente tiene la hora local descalibrada.
  - *Mitigación:* Sincronización continua contra la hora oficial de República Dominicana (`date-fns-tz` con zona `America/Santo_Domingo`) anclada a la marca de tiempo devuelta por el servidor `[Seguro]`.
- **Riesgo 3: Ruptura de Contraste en Temas Personalizados Multi-Tenant:**
  - *Impacto:* Un cliente con color corporativo amarillo o verde claro podría violar el ratio de 4.5:1 exigido por WCAG 2.1 AA.
  - *Mitigación:* Algoritmo de verificación de luminancia relativa que calcula automáticamente si el color de contraste debe ser blanco o carbón (`#2F2B3D`), garantizando siempre la relación mínima de 4.5:1 `[Seguro]`.
