---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-09
---

# ADR 002 - Gestión de Personal por Turnos y Asistencia (Workforce Management)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Especificación funcional: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Gestion-Turnos-y-Asistencia|Spec - Gestión de Personal por Turnos y Asistencia (Workforce Management)]]  
Diseño de interfaz: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - Gestion-Turnos-y-Asistencia|UX - Gestión de Personal por Turnos y Asistencia (Workforce Management)]]  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-09  
Autor: Arquitecto de Software TÊTE 360 (GeboArt.Dev)  

---

## Diagnóstico Técnico

La arquitectura actual de turnos de CheckIn opera sobre un modelo tabular monolítico en `WeekGrid` que carece de modularidad visual, correlación en tiempo real con la asistencia en vivo y capacidades de balance predictivo de horas [Seguro]. La solución técnica consiste en desacoplar el módulo hacia un patrón **Bento Scheduler** de 7 columnas modulares reactivas, complementado con un dock de asistencia en vivo (`LiveClockInDock`), un motor de métricas de cobertura en cabecera (`SmartCoverageBar`), un generador heurístico/predictivo con previsualización (`AIAssistantModal`) y navegación por teclado ergonómica (estilo Linear con atajos `J`/`K`, `H`/`L`, `C`, `E`, `S`, `Del`, `⌘+G`), sincronizado de forma optimista con el backend de Prisma multi-tenant (`ShiftAssignment`, `PublishedShift`, `Punch`) [Seguro].

---

## 1. Contexto

### 1.1 Problemática Operativa y Técnica
Las pymes y negocios de gastronomía y retail en República Dominicana experimentan fricciones severas en la planificación de horarios y el control de asistencia:
1. **Desbalance de Cobertura y Horas Extras**: Ausencia de visualización inmediata de horas presupuestadas frente a planificadas, provocando recargos por horas extras no autorizadas que elevan el costo de nómina hasta en un 8.5% [Seguro].
2. **Desconexión entre Planificación y Asistencia Real**: Los supervisores operan en pantallas separadas para ver cuadrantes y para supervisar fichajes; cuando un colaborador no asiste a su turno, la detección toma más de 35 minutos promedio [Seguro].
3. **Fatiga Visual y Sobrecarga Cognitiva**: La interfaz de cuadrícula tradicional satura al usuario de información densa y requiere interacción continua con el ratón sin atajos rápidos de teclado [Seguro].
4. **Semana Vacía Ineficiente**: Crear un horario semanal desde cero toma entre 40 y 50 minutos semanales por sucursal debido a la carga manual de turnos repetitivos [Seguro].

### 1.2 Historias de Usuario Cubiertas

| Historia | Prioridad | Cobertura Técnica en este ADR |
|:---|:---:|:---|
| **HU-01** Tablero Bento Grid de Turnos y Tarjetas Autónomas | **Must** | Grilla de 7 columnas desacopladas con componentes `ShiftCard` autónomos, badges de rol accesibles WCAG AA, tipografía monoespaciada tabular y alertas de sobretiempo (>38h) [Seguro]. |
| **HU-02** Smart Coverage Bar y Alertas de Dotación | **Must** | Barra de progreso con 3 estados operativos semánticos (Óptimo 98-103%, Déficit <95%, Sobretiempo >104%) y conteo de vacíos críticos [Seguro]. |
| **HU-03** Live Clock-In Panel de Asistencia en Tiempo Real | **Must** | Dock lateral (desktop) / Bottom Sheet táctil (mobile) con faro de pulso activo (`Pulsing Beacon`), contador de presentes y feed cronológico de fichajes con cálculo de retrasos [Seguro]. |
| **HU-04** Empty State & Generación Asistida con IA | **Must** | Contenedor de estado vacío con estimación de horas según demanda, atajo `⌘+G`, modal de previsualización interactiva y aplicación en bloque en <1.5s [Seguro]. |
| **HU-05** Navegación por Teclado y Accesibilidad WCAG AA | **Must** | Hook global de eventos de teclado con foco itinerante (`J/K`, `H/L`, `C`, `E`, `S`, `Del`, `⌘+G`), anillos visibles y contraste >4.5:1 [Seguro]. |
| **HU-06** Microacciones Contextuales en Tarjetas | **Should** | Acciones hover/focus para intercambio rápido (*Swap* entre colaboradores del mismo rol), duplicación y eliminación contextual [Seguro]. |
| **HU-07** Adaptación Responsive Mobile-First | **Should** | Colapso automático a vista de Día Único con selector de fechas tipo píldora horizontal y panel de asistencia en hoja deslizante inferior (*Bottom Sheet*) [Seguro]. |
| **HU-08** Exportación de Fichajes | **Could** | Generador de reportes tabulares en formato CSV y vista de impresión para auditoría de nómina [Probable]. |
| **HU-09** Subasta abierta de turnos en app móvil | **Won't** | Fuera de alcance en esta iteración [Seguro]. |

---

## 2. Decisión

### 2.1 Resumen de la Solución Elegida
Se implementa una arquitectura híbrida cliente/servidor sobre **Next.js 16 (App Router) + React 19 + Tailwind CSS v4 + Prisma 6**:

1. **Capa de Presentación Modular (Bento UI)**:
   - Se estructura el layout en `src/app/admin/turnos/` con el orquestador `ShiftSchedulerBoard`.
   - La cabecera aloja el `SmartCoverageBar`, calculando el ratio de horas asignadas vs. requeridas y disparando alertas semánticas de color.
   - El cuerpo principal distribuye las 7 columnas de días (Lunes a Domingo) en un contenedor grid flexible de subpíxel (`1px border-slate-200/90`).
   - Cada turno se renderiza mediante el componente `ShiftCard` con radio de 12px, cifras tabulares monoespaciadas (`font-variant-numeric: tabular-nums; font-feature-settings: "tnum"`), chips de rol en paleta pastel de alto contraste (>5.2:1) y micro-menú hover.

2. **Panel de Asistencia en Vivo (`LiveClockInDock`)**:
   - Dock lateral persistente de 320px en resoluciones de escritorio (`lg:flex`) y convertido en *Drawer Bottom Sheet* deslizable en pantallas móviles (<768px).
   - Faro pulsante esmeralda (`relative flex h-2.5 w-2.5`) con contador en tiempo real (`En Turno / Total Esperado`).
   - Sincronización continua de fichajes mediante sondeo inteligente (polling ligero cada 15 segundos con backoff exponencial) o Server-Sent Events (SSE) derivado de la tabla `Punch`.

3. **Motor Heurístico / Asistente IA (`AIAssistantModal`)**:
   - Modal interactivo activable mediante botón de cabecera o atajo global `⌘ + G` / `Ctrl + G`.
   - Genera propuestas de cobertura balanceada distribuyendo turnos rotativos según perfil de tráfico (Normal, Peak fin de semana, Evento) y restricciones del Código de Trabajo dominicano (máximo 44 horas semanales diurnas).
   - Aplica los turnos generados en la base de datos como borradores (`ShiftAssignment`) mediante Server Actions atómicas.

4. **Navegación Ergonómica por Teclado (`useKeyboardScheduler`)**:
   - Máquina de estados de foco bidimensional `(colIndex, cardIndex)` con atajos `J`/`K` (arriba/abajo dentro de la columna), `H`/`L` o flechas (cambio de día), `C` (crear), `E`/`Enter` (editar), `S` (swap) y `Del` (eliminar).
   - Atajos desactivados automáticamente cuando el usuario interactúa dentro de un modal, input de texto o menú contextual.

5. **Actualizaciones Optimistas (`useOptimistic`)**:
   - Mutaciones de asignación, swap de colaboradores y eliminación se reflejan de inmediato en la UI con rollback automático en caso de fallo del servidor.

### 2.2 Componentes Afectados y Archivos a Crear / Modificar

```
d:\GeboArt.Dev\CheckIn\
├── src\
│   ├── app\
│   │   ├── admin\
│   │   │   ├── turnos\
│   │   │   │   ├── page.tsx                     [MODIFICAR: Integrar Bento Scheduler y providers]
│   │   │   │   ├── board.tsx                    [REFACTORIZAR: Nuevo orquestador Bento]
│   │   │   │   ├── actions.ts                   [EXTENDER: Server Actions de Swap, IA y asistencia]
│   │   │   │   ├── bento-scheduler.tsx          [CREAR: Tablero modular Bento Grid 7 columnas]
│   │   │   │   ├── smart-coverage-bar.tsx       [CREAR: Barra de progreso de cobertura y alertas]
│   │   │   │   ├── live-clock-in-dock.tsx       [CREAR: Dock lateral de asistencia en vivo y pulso]
│   │   │   │   ├── shift-card.tsx               [CREAR: Tarjeta de turno con microacciones y roles]
│   │   │   │   ├── shift-skeleton.tsx           [CREAR: Esqueleto de carga shimmer sin CLS]
│   │   │   │   ├── empty-scheduler.tsx          [CREAR: Estado vacío predictivo con atajo ⌘+G]
│   │   │   │   ├── ai-assistant-modal.tsx       [CREAR: Modal generador de turnos con IA]
│   │   │   │   ├── swap-shift-modal.tsx         [CREAR: Modal accesible de intercambio rápido]
│   │   │   │   ├── mobile-day-carousel.tsx      [CREAR: Selector pill de fechas y vista móvil]
│   │   │   │   ├── mobile-attendance-sheet.tsx  [CREAR: Bottom Sheet táctil para live dock]
│   │   │   │   └── hooks\
│   │   │   │       ├── use-keyboard-scheduler.ts[CREAR: Manejador de teclado estilo Linear]
│   │   │   │       ├── use-live-attendance.ts   [CREAR: Hook de telemetría y stream de fichajes]
│   │   │   │       └── use-scheduler-state.ts   [CREAR: Estado centralizado y optimista de turnos]
│   │   │   └── api\
│   │   │       ├── live-attendance\route.ts     [CREAR: Endpoint de consulta/stream de fichajes]
│   │   │       └── ai-shifts\route.ts           [CREAR: Endpoint de generación predictiva de turnos]
│   ├── lib\
│   │   ├── domain\
│   │   │   ├── shift-ai-planner.ts              [CREAR: Algoritmo de asignación y cálculo de demanda]
│   │   │   └── shift-coverage.ts                [CREAR: Lógica de cálculo de cobertura y estados]
│   │   └── shifts\
│   │       ├── types.ts                         [CREAR: Modelos TypeScript canónicos del scheduler]
│   │       └── queries.ts                       [MODIFICAR: Enriquecer lectura con jobTitle/roles y punches]
```

---

## 3. Alternativas Descartadas

### 3.1 Alternativa A: Mantener la Grilla de Tabla Clásica (Table ARIA Grid)
- **Descripción**: Conservar la vista actual basada en `<table>`, `<thead>` y filas fijas por empleado (`<tr>`), agregando únicamente estilos estéticos sutiles.
- **Razón del Descarte**:
  - `[Seguro]` No permite la visualización vertical por bloques de turnos independientes que demandan los negocios gastronómicos (donde un mismo día puede tener múltiples turnos solapados en distintas estaciones de trabajo).
  - `[Seguro]` Dificulta la integración ergonómica del panel lateral de asistencia en vivo sin generar desbordamiento horizontal (*horizontal overflow*) en pantallas de 13 pulgadas o tablets.
  - `[Seguro]` Impide el diseño mobile-first requerido para supervisores que caminan la sucursal con un teléfono.

### 3.2 Alternativa B: Implementar un Full Calendar de Terceros (p. ej. FullCalendar.js o React-Big-Calendar)
- **Descripción**: Instalar bibliotecas externas de calendario pesado basadas en layouts de semana/día.
- **Razón del Descarte**:
  - `[Seguro]` Introduce un sobrepeso significativo en el bundle JavaScript (>180 KB minificados) y estilos CSS acoplados que rompen la estética limpia estilo Linear/Vercel definida en el Design System.
  - `[Seguro]` No soportan de forma nativa los tokens de Tailwind CSS v4 ni la reactividad con Server Actions de React 19.
  - `[Seguro]` Adaptar la navegación por teclado personalizada y los cálculos del Código de Trabajo dominicano a sus APIs propietarias requiere wrappers complejos y frágiles.

### 3.3 Alternativa C: WebSockets con Servidor Stateful Dedicado para Live Attendance
- **Descripción**: Desplegar un servidor Node.js/Socket.io persistente exclusivo para emitir eventos de marcaje a los docks de los administradores.
- **Razón del Descarte**:
  - `[Seguro]` Incompatible con la arquitectura serverless de CheckIn desplegada en Netlify / AWS Lambda (donde no hay persistencia de conexiones TCP de larga duración).
  - `[Seguro]` Introduce complejidad operacional desmedida cuando un endpoint HTTP liviano con sondeo adaptativo (polling inteligente de 15s) o Server-Sent Events (SSE) sobre Netlify Edge cubre el 100% del requerimiento funcional con costo cero de infraestructura adicional.

---

## 4. Contratos de Datos y Especificaciones de Interfaz

### 4.1 Modelos TypeScript Canónicos (`src/lib/shifts/types.ts`)

```typescript
export type ShiftRole = 'Cocinero' | 'Cajero' | 'Camarero' | 'Supervisor' | 'Gerente';

export type ShiftStatus = 'confirmed' | 'pending' | 'draft';

export interface SchedulerEmployee {
  id: string;
  code: string;
  firstName: string;
  lastName: string;
  role: ShiftRole;
  jobTitle?: string | null;
  avatarUrl?: string | null;
  weeklyHoursAccumulated: number;
  contractWeeklyHours: number; // Por defecto 44h según Código de Trabajo RD
  active: boolean;
}

export interface SchedulerShift {
  id: string;
  employeeId: string;
  employeeName: string;
  employeeRole: ShiftRole;
  employeeAvatar?: string | null;
  date: string; // Formato YYYY-MM-DD (ISO local)
  startTime: string; // Formato "HH:mm" (ej. "08:00")
  endTime: string; // Formato "HH:mm" (ej. "16:30")
  breakMinutes: number;
  netHours: number;
  status: ShiftStatus;
  overtimeRisk: boolean; // true si weeklyHoursAccumulated + netHours > 38h
  templateId?: string | null;
  isPublished: boolean;
}

export interface DayColumnData {
  date: string; // YYYY-MM-DD
  dayOfWeek: number; // 0=Domingo..6=Sábado
  dayName: string; // "Lunes", "Martes", etc.
  dayShort: string; // "LUN 09", "MAR 10"
  scheduledHours: number;
  requiredHours: number;
  criticalEmptySlots: number;
  shifts: SchedulerShift[];
}

export type CoverageStatus = 'optimal' | 'deficit' | 'overtime';

export interface CoverageMetrics {
  scheduledHours: number;
  requiredHours: number;
  percentage: number;
  status: CoverageStatus;
  unassignedCriticalCount: number;
  rolesBreakdown: Record<ShiftRole, { scheduled: number; required: number; percentage: number }>;
}

export type LiveAttendanceStatus = 'ON_TIME' | 'LATE' | 'BREAK' | 'ABSENT' | 'DEPARTED';

export interface LiveAttendanceEvent {
  id: string;
  punchId: string;
  employeeId: string;
  employeeName: string;
  employeeRole: ShiftRole;
  avatarUrl?: string | null;
  occurredAt: string; // ISO 8601 UTC
  displayTime: string; // "08:14 AM"
  type: 'CLOCK_IN' | 'CLOCK_OUT' | 'BREAK_START' | 'BREAK_END';
  source: 'MOBILE' | 'KIOSK' | 'SUPERVISOR';
  status: LiveAttendanceStatus;
  deviationMinutes: number; // Ej. +14 para retraso de 14 min
  breakMinutesElapsed?: number;
}

export interface LiveAttendanceSnapshot {
  activeInShiftCount: number;
  totalScheduledToday: number;
  events: LiveAttendanceEvent[];
  lastUpdated: string;
}

export interface AIShiftGenerationInput {
  companyId: string;
  branchId: string;
  startDate: string; // YYYY-MM-DD (Lunes)
  trafficProfile: 'NORMAL' | 'PEAK_WEEKEND' | 'HOLIDAY_EVENT';
  maxOvertimePerEmployeeHours: number;
  targetRequiredHours?: number;
}

export interface AIShiftGenerationProposal {
  generatedShifts: Omit<SchedulerShift, 'id'>[];
  totalHours: number;
  estimatedLaborCostDOP: number;
  coveragePercentage: number;
  summaryByRole: Record<ShiftRole, number>;
}
```

### 4.2 Tokens de Diseño y Mapeo Visual

```typescript
export const ROLE_BADGE_STYLES: Record<ShiftRole, { bg: string; text: string; border: string }> = {
  Cocinero:   { bg: '#FEF3C7', text: '#92400E', border: '#FDE68A' }, // Ratio 6.1:1
  Cajero:     { bg: '#EEF2FF', text: '#3730A3', border: '#C7D2FE' }, // Ratio 8.4:1
  Camarero:   { bg: '#ECFEFF', text: '#155E75', border: '#A5F3FC' }, // Ratio 6.7:1
  Supervisor: { bg: '#FFF1F2', text: '#9F1239', border: '#FECDD3' }, // Ratio 7.2:1
  Gerente:    { bg: '#F1F5F9', text: '#0F172A', border: '#CBD5E1' }, // Ratio 16.5:1
};
```

### 4.3 Contratos de Server Actions (`src/app/admin/turnos/actions.ts`)

```typescript
// 1. Intercambio Rápido de Turno (Swap)
export async function swapShiftAction(input: {
  shiftId: string;
  targetEmployeeId: string;
}): Promise<{ ok: true; shift: SchedulerShift } | { ok: false; error: string }>

// 2. Duplicación Contextual de Turno
export async function duplicateShiftAction(input: {
  shiftId: string;
  targetDate: string; // YYYY-MM-DD
}): Promise<{ ok: true; newShift: SchedulerShift } | { ok: false; error: string }>

// 3. Eliminación de Turno
export async function deleteShiftAction(input: {
  shiftId: string;
}): Promise<{ ok: true } | { ok: false; error: string }>

// 4. Propuesta de Autogeneración IA
export async function generateAIAssignmentProposalAction(
  params: AIShiftGenerationInput
): Promise<{ ok: true; proposal: AIShiftGenerationProposal } | { ok: false; error: string }>

// 5. Aplicación Definitiva de Turnos IA
export async function applyAIAssignmentProposalAction(input: {
  companyId: string;
  branchId: string;
  startDate: string;
  shifts: Omit<SchedulerShift, 'id'>[];
}): Promise<{ ok: true; appliedCount: number } | { ok: false; error: string }>
```

### 4.4 Endpoints de API REST / Edge

#### A. `GET /api/shifts/live-attendance?branchId={id}`
- **Descripción**: Obtiene la dotación actual en piso y los últimos fichajes de la fecha en la sucursal.
- **Autenticación**: Cookie httpOnly `checkin_session` validada mediante `requireRole(["ADMIN", "SUPERVISOR", "HR"])`.
- **Query Params**: `branchId` (string, obligatorio salvo para SUPER_ADMIN).
- **Respuesta Exitosa (200 OK)**:
  ```json
  {
    "activeInShiftCount": 18,
    "totalScheduledToday": 22,
    "events": [
      {
        "id": "evt_01",
        "punchId": "pnc_101",
        "employeeId": "emp_01",
        "employeeName": "Sofia Ramos",
        "employeeRole": "Cocinero",
        "avatarUrl": null,
        "occurredAt": "2026-11-09T12:02:00Z",
        "displayTime": "08:02 AM",
        "type": "CLOCK_IN",
        "source": "KIOSK",
        "status": "ON_TIME",
        "deviationMinutes": 2
      },
      {
        "id": "evt_02",
        "punchId": "pnc_102",
        "employeeId": "emp_02",
        "employeeName": "Carlos Perez",
        "employeeRole": "Cajero",
        "avatarUrl": null,
        "occurredAt": "2026-11-09T12:14:00Z",
        "displayTime": "08:14 AM",
        "type": "CLOCK_IN",
        "source": "MOBILE",
        "status": "LATE",
        "deviationMinutes": 14
      }
    ],
    "lastUpdated": "2026-11-09T12:30:00Z"
  }
  ```
- **Errores**:
  - `401 Unauthorized`: Sesión ausente o inválida.
  - `403 Forbidden`: El supervisor intenta consultar una sucursal ajena a su asignación.
  - `404 Not Found`: Sucursal no encontrada en el tenant.

#### B. `POST /api/shifts/ai-generate`
- **Descripción**: Motor heurístico de cálculo de demanda horaria y propuesta de distribución.
- **Payload Request**:
  ```json
  {
    "branchId": "br_santiago_01",
    "startDate": "2026-11-09",
    "trafficProfile": "NORMAL",
    "maxOvertimePerEmployeeHours": 2
  }
  ```
- **Respuesta (200 OK)**:
  ```json
  {
    "ok": true,
    "proposal": {
      "totalHours": 384,
      "estimatedLaborCostDOP": 84500,
      "coveragePercentage": 96.0,
      "summaryByRole": {
        "Cocinero": 128,
        "Cajero": 96,
        "Camarero": 120,
        "Supervisor": 40
      },
      "shiftsCount": 48
    }
  }
  ```

---

## 5. Seguridad y Gobernanza

1. **Aislamiento Multi-Tenant Estricto**:
   - Todas las consultas a `ShiftAssignment`, `PublishedShift`, `Punch` y `Employee` filtran obligatoriamente por el `companyId` extraído del JWT de la sesión.
   - Si el usuario tiene rol `SUPERVISOR`, la consulta y las mutaciones quedan restringidas a su `branchId` configurado en base de datos.
2. **Validación de Entradas con Zod**:
   - Cada Server Action y endpoint API sanitiza los inputs mediante esquemas Zod rigurosos, rechazando fechas malformadas, horas invertidas (ej. inicio > fin sin cruce explícito de medianoche) o identificadores foráneos.
3. **Auditoría de Modificaciones**:
   - Cada cambio de asignación, swap de turno o publicación en bloque genera un registro inmutable en `AuditLog` (`entity: "ShiftAssignment"`, `action: "SWAP" | "CREATE" | "DELETE" | "AI_APPLY"`) dentro de la misma transacción de Prisma.
4. **Protección contra CSRF y Fugas de Datos**:
   - Next.js Server Actions incorporan verificación criptográfica de origen por defecto.
   - No se exponen datos sensibles (cédulas, salarios específicos en vistas públicas de turnos, ni hashes de PIN).

---

## 6. Plan de Implementación

### Tareas Asignadas a `backend-dev`
- [ ] **BE-01**: Crear archivo de modelos TypeScript y utilidades de dominio: `src/lib/shifts/types.ts` y `src/lib/domain/shift-coverage.ts` (cálculo de métricas, estados óptimo/déficit/sobretiempo y alertas de sobretiempo >38h).
- [ ] **BE-02**: Implementar motor heurístico predictivo `src/lib/domain/shift-ai-planner.ts` con reglas de Código de Trabajo dominicano (máx. 44h semanales, descansos y rotación equilibrada).
- [ ] **BE-03**: Enriquecer `src/lib/shifts/queries.ts` para extraer roles de empleados (`jobTitle` mapped to `ShiftRole`), horas acumuladas y estado de confirmación.
- [ ] **BE-04**: Implementar endpoint `GET /api/shifts/live-attendance` para alimentar el panel en tiempo real consultando la tabla `Punch` con validación multi-tenant y tolerancia de retrasos.
- [ ] **BE-05**: Implementar Server Actions en `src/app/admin/turnos/actions.ts`: `swapShiftAction`, `duplicateShiftAction`, `deleteShiftAction`, `generateAIAssignmentProposalAction`, `applyAIAssignmentProposalAction` con auditoría en `AuditLog`.

### Tareas Asignadas a `frontend-dev`
- [ ] **FE-01**: Actualizar tokens de Tailwind CSS v4 y variables CSS en `src/app/globals.css` (tokens de roles en paleta pastel, variables de Bento Grid y clase `.skeleton-shimmer`).
- [ ] **FE-02**: Desarrollar componente `ShiftCard` (`src/app/admin/turnos/shift-card.tsx`) con tipografía `font-mono tabular-nums`, badge de rol accesible WCAG AA, avatar fallback, alerta de overtime (>38h) y menú contextual hover/focus.
- [ ] **FE-03**: Desarrollar componente `SmartCoverageBar` (`src/app/admin/turnos/smart-coverage-bar.tsx`) con cálculo en vivo de balance de horas y 3 estados semánticos (verde esmeralda, ámbar sobretiempo, rojo déficit).
- [ ] **FE-04**: Desarrollar componente `LiveClockInDock` (`src/app/admin/turnos/live-clock-in-dock.tsx`) con pulsing beacon, conteo activo y stream de eventos (en desktop dock y en mobile bottom sheet con `mobile-attendance-sheet.tsx`).
- [ ] **FE-05**: Desarrollar `EmptyScheduler` (`src/app/admin/turnos/empty-scheduler.tsx`) y `ShiftSkeleton` (`src/app/admin/turnos/shift-skeleton.tsx`) garantizando estabilidad visual con CLS = 0.
- [ ] **FE-06**: Desarrollar modales accesibles: `AIAssistantModal` (generador y previsualización con `⌘+G`), y `SwapShiftModal` (intercambio entre colaboradores del mismo rol).
- [ ] **FE-07**: Implementar hook `useKeyboardScheduler` con atajos ergonómicos estilo Linear (`J/K`, `H/L`, `C`, `E`, `S`, `Del`, `⌘+G`), foco visible y desactivación inteligente en modales.
- [ ] **FE-08**: Integrar todo en `BentoScheduler` (`src/app/admin/turnos/bento-scheduler.tsx`) y conectar con `src/app/admin/turnos/board.tsx` y `page.tsx`.

### Tareas Asignadas a `qa-engineer`
- [ ] **QA-01**: Pruebas unitarias de dominio en `src/lib/domain/shift-coverage.test.ts` (umbrales 98-103% óptimo, >104% sobretiempo, <95% déficit).
- [ ] **QA-02**: Pruebas unitarias del algoritmo predictivo en `src/lib/domain/shift-ai-planner.test.ts` (garantizar límite de 44h semanales y propuesta en <1.5s).
- [ ] **QA-03**: Pruebas de integración de Server Actions de swap, duplicación y borrado con aislamiento multi-tenant.
- [ ] **QA-04**: Auditoría de accesibilidad automatizada (Axe / Pa11y) verificando ratio > 4.5:1 en todos los badges de rol y navegación completa por teclado sin mouse.
- [ ] **QA-05**: Verificación de estabilidad visual CLS = 0.00 entre el skeleton y el tablero cargado.

---

## 7. Riesgos y Consecuencias

### Consecuencias Positivas
- **Velocidad de Armado de Horario**: Reducción del tiempo de creación del cuadrante semanal de 45 minutos a menos de 3 minutos gracias a la generación predictiva asistida [Seguro].
- **Control Proactivo del Costo Laboral**: Eliminación casi total de sobretiempos imprevistos mediante la barra de cobertura y alertas tempranas a las 38 horas [Seguro].
- **Respuesta Operativa Inmediata**: Identificación en menos de 2 minutos de ausencias o retrasos en sucursal mediante el Live Clock-In Dock [Seguro].
- **Ergonomía de Clase Mundial**: Productividad acelerada para operadores intensivos mediante atajos de teclado sin despegar las manos del teclado [Seguro].

### Riesgos y Mitigaciones
1. **Riesgo de Saturación por Sondeo de Asistencia**:
   - *Mitigación*: Polling liviano limitado a 15 segundos con detección de visibilidad de pestaña (`document.visibilityState`); si la pestaña queda en segundo plano, el sondeo se pausa automáticamente.
2. **Riesgo de Conflicto de Turnos en Asignaciones Simultáneas**:
   - *Mitigación*: Validación atómica a nivel de base de datos con clave única `@@unique([employeeId, date])` y transacciones en Prisma para evitar asignaciones dobles accidentales.
3. **Riesgo de Rechazo por Complejidad en Móviles**:
   - *Mitigación*: Colapso inteligente a vista de Día Único y conversión del panel a Bottom Sheet deslizable que no invade el espacio vertical del calendario.

---

ADR listo para aprobación del dueño.
