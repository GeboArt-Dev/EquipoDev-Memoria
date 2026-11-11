---
tags: [checkin, adr, ui-redesign, mobile-portal, portal-colaborador]
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-09
---

# ADR 018 - Rediseño del Portal de Marcaje del Colaborador (/marcar)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Referencia de diseño visual: Dark-mode moderno con tarjeta de marcaje en vivo esmeralda neón, radar de geocerca en tiempo real, burbujas de asistencia semanal (L-M-M-J-V-S) y badge de horas acumuladas.  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-09  
Autor: Arquitecto de Software TÊTE 360 (GeboArt.Dev)  

---

## 1. Contexto y Diagnóstico Técnico

### 1.1 Solicitud del CEO y Objetivo
El CEO ha instruido modernizar integralmente la experiencia del colaborador en su terminal personal de marcaje móvil (`/marcar`), transformando la actual vista utilitaria en un portal de autoservicio de alta fidelidad estética y operativa:
- **Estilo visual**: Dark-mode inmersivo de alta tecnología (glassmorphism oscuro, acentos verde esmeralda neón `#10b981`, tipografía tabular refinada).
- **Tarjeta de marcaje en vivo (`LivePunchCard`)**: Reloj digital en vivo sincronizado con Santo Domingo (`America/Santo_Domingo`), estado de geocerca en tiempo real con indicador radar, estado laboral dinámico (`EN TURNO`, `EN DESCANSO`, `FUERA DE TURNO`) y botón de acción principal de alta ergonomía táctil.
- **Burbujas de asistencia semanal (`WeeklyAttendanceBubbles`)**: Gráfico horizontal interactivo de los 6 días laborales (Lunes a Sábado: L, M, M, J, V, S) que refleja el cumplimiento real (Puntual, Retraso, Libre, Ausente) y el % de cumplimiento del ciclo.
- **Contador de horas acumuladas (`AccumulatedHoursBadge`)**: Visualizador de horas trabajadas en el ciclo frente a la jornada ordinaria legal (44 h Código de Trabajo RD) y cronómetro de turno activo.
- **Historial reciente colapsable (`RecentPunchesAccordion`)**: Lista limpia y accesible de los últimos marcajes con estados y flags sin sobrecargar el viewport móvil.

### 1.2 Auditoría Técnica de la Estructura Actual (`src/app/marcar/`)

| Archivo / Componente | Estado Actual | Diagnóstico Arquitectónico | Certeza |
|:---|:---|:---|:---:|
| `src/app/marcar/page.tsx` | Server Component monolítico con `<EmployeeView>` | Consulta a `db.employee` solo obtiene `branch.requireSelfieMobile`, omitiendo `branch.name`, `branch.latitude`, `branch.longitude` y `branch.radiusM`. No consulta los marcajes de la semana en curso (solo una ventana de 16 horas `STATUS_WINDOW_H`). | `[Seguro]` |
| `src/app/marcar/punch-pad.tsx` | Grid plano 2x2 de 4 botones (`CLOCK_IN`, `CLOCK_OUT`, `BREAK_START`, `BREAK_END`) | No guía al colaborador según su estado actual (los 4 botones se muestran juntos); botones estáticos sin jerarquía visual ni acentos esmeralda. Orquesta correctamente offline queue, selfie y consentimientos Ley 172-13. | `[Seguro]` |
| `src/app/marcar/status-card.tsx` | Tarjeta básica centrada con `<Badge>` | Solo muestra un badge genérico; no muestra tiempo transcurrido en turno, ni estado de geocerca, ni reloj integrado. | `[Seguro]` |
| `src/app/marcar/clock.tsx` | Reloj con intervalo de 30 segundos | Tipografía sobria, sin segundos en vivo, desacoplado de la tarjeta de acción. | `[Seguro]` |
| `src/app/marcar/my-shifts.tsx` | Tarjeta "Tu turno de hoy" + `<details>` de 2 semanas | Funcional pero estéticamente desconectada de la referencia moderna; no presenta burbujas circulares semanales interactivas L-M-M-J-V-S. | `[Seguro]` |
| `/api/punches` + `offline-queue.ts` | Endpoint REST robusto con Zod, geo y selfie | Totalmente desacoplado de la UI; debe preservarse intacto sin romper contratos ni lógica de validación antifraude. | `[Seguro]` |

---

## 2. Decisión Arquitectónica

Se aprueba el **rediseño integral del Portal del Colaborador (`/marcar`)** bajo una arquitectura de componentes modulares, responsivos (Mobile-First) y desacoplados, implementando un contenedor central dark-mode con bordes sutiles, microinteracciones táctiles y telemetría de geolocalización en vivo.

```
+-------------------------------------------------------------------+
|                       EmployeeHeader                              |
|  [Logo/Avatar] Hola, Carlos Manuel         [Sucursal Piantini] [Salir]
+-------------------------------------------------------------------+
|                       LivePunchCard (Emerald Dark Glow)           |
|  +-------------------------------------------------------------+  |
|  |  10:42:15 a.m. - Lunes, 9 de Noviembre 2026                 |  |
|  |  ((o)) Geocerca: Dentro de rango (a 12m de Sucursal)        |  |
|  |  [ CHIP: EN TURNO ] Desde las 08:00 a.m. (2h 42m activo)    |  |
|  |                                                             |  |
|  |       [  REGISTRAR SALIDA  ]  (Botón principal)             |  |
|  |       [ Iniciar Almuerzo ]   [ Cambiar Tipo v ]             |  |
|  +-------------------------------------------------------------+  |
+-------------------------------------------------------------------+
|             WeeklyAttendanceBubbles (L - M - M - J - V - S)       |
|  ( L )       ( M )       ( M )       ( J )       ( V )       ( S )|
| 08:00 OK   08:14 Tard   Hoy: ON     Prog.       Prog.       Libre |
|  [Barra / Badge: 95% de Asistencia Semanal - 2/6 días]           |
+-------------------------------------------------------------------+
|                    AccumulatedHoursBadge                          |
|  Horas en la semana: 18h 45m / 44h legales   [==========....] 42% |
+-------------------------------------------------------------------+
|                   RecentPunchesAccordion                          |
|  v Últimos 5 marcajes (Entrada, Almuerzo, Salida)                  |
+-------------------------------------------------------------------+
```

### 2.1 Componentes Afectados y Estructura de Archivos

```
src/app/marcar/
├── page.tsx                     (MODIFICAR: Inyección de datos enriquecidos: branch name/coords, weekPunches)
├── portal-shell.tsx             (CREAR: Client Component orquestador unificado de UI)
├── employee-header.tsx          (CREAR: Saludo, badge de sucursal con pin y logout accesible)
├── live-punch-card.tsx          (CREAR: Reloj digital, radar de geocerca en vivo, estado y botón dinámico)
├── weekly-attendance-bubbles.tsx(CREAR: Burbujas L-M-M-J-V-S con cálculo de puntualidad y % cumplimiento)
├── accumulated-hours-badge.tsx  (CREAR: Contador de horas semanales vs 44h y progreso visual)
├── recent-punches-accordion.tsx (CREAR: Historial de marcajes desplegable estilizado)
├── geo-radar.tsx                (CREAR: Sensor en vivo de distancia Haversine a la sucursal)
├── clock.tsx                    (CONSERVAR/REFACTORIZAR: Soporte de reloj con segundos y hora local RD)
├── punch-pad.tsx                (REFACTORIZAR/ADAPTAR: Integrar lógica de marcaje dentro de live-punch-card)
├── camera-capture-modal.tsx     (CONSERVAR: Cero regresión, modal de selfie con canvas WebP)
├── biometric-consent-dialog.tsx (CONSERVAR: Cero regresión, diálogo Ley 172-13)
└── offline-queue.ts             (CONSERVAR: Cola localStorage con reintento al reconectar)
```

---

## 3. Decisión de Stack Visual y UI

1. **Librería de Componentes y Tokens**:
   - Tailwind CSS v4 con variables semánticas en modo oscuro (`dark` container / glassmorphism).
   - Paleta esmeralda moderna: `emerald-500` (`#10b981`), `emerald-400` (`#34d399`), con gradientes sutiles `from-emerald-500/20 to-emerald-950/40` y anillos de luz `ring-emerald-500/50`.
   - Paletas complementarias: Ámbar (`amber-400`/`amber-500`) para descansos y retrasos tolerados, Pizarra/Índigo para días libres, y Carmesí (`rose-500`) para ausencias o flags críticos.
2. **Suite de Iconografía Vectorial**:
   - `lucide-react` (instalada en el proyecto): `MapPin`, `Clock`, `LogOut`, `CheckCircle2`, `AlertTriangle`, `Coffee`, `Briefcase`, `Calendar`, `ChevronDown`, `ChevronUp`, `ShieldCheck`, `WifiOff`, `Camera`.
3. **Suite de Visualización y Gráficos**:
   - Burbujas vectoriales SVG/HTML nativas con CSS flexbox y Tailwind para rendimiento instantáneo de 60fps en dispositivos móviles de gama baja y media.
   - Barra de progreso nativa accesible (`role="progressbar"`, `aria-valuenow`) para el acumulador de 44h.
4. **Layout Shell**:
   - Contenedor Mobile-First centrado (`max-w-md mx-auto px-4 py-4 space-y-4`), perfectamente operable con una sola mano en pantallas táctiles de 360px a 430px de ancho.
5. **Autorización de Dependencias**:
   - `frontend-dev` queda autorizado a utilizar `lucide-react` y las utilidades existentes de `date-fns` y Tailwind v4 sin necesidad de librerías externas pesadas adicionales.

---

## 4. Alternativas Descartadas

| Alternativa | Evaluación Técnica | Decisión |
|:---|:---|:---:|
| **1. Cargar Recharts en el portal móvil `/marcar` para las burbujas** | Recharts incrementa el bundle del cliente en ~180 KB gzipped y genera retrasos de hidratación en móviles con redes 3G/4G inestables. Las burbujas de 6 días son componentes estáticos y discretos fácilmente renderizables con SVG y HTML semántico [Seguro]. | **Descartada** |
| **2. Eliminar el selector de tipo de marcaje y forzar automatización ciega** | Si el empleado olvidó marcar la salida anterior o necesita marcar una excepción justificada, un botón ciego causaría incongruencias operativas que sobrecargarían al supervisor en `/admin/aprobaciones`. Se mantiene el botón contextual inteligente pero con un selector rápido de anulación accesible [Seguro]. | **Descartada** |
| **3. Forzar petición continua de GPS cada 1 segundo** | Agota rápidamente la batería del smartphone del colaborador. Se adopta una estrategia eficiente: polling de GPS cada 30 segundos en reposo y lectura de alta precisión (`enableHighAccuracy: true`, timeout 8s) al presionar el botón de marcaje [Seguro]. | **Descartada** |

---

## 5. Contratos de Datos y Componentes

### 5.1 Enriquecimiento de Datos en `src/app/marcar/page.tsx` (Server Component)

```typescript
// Contrato de datos extraído por el Server Component
export interface CollaboratorPortalData {
  employee: {
    id: string;
    firstName: string;
    lastName: string;
    companyName: string;
    branch: {
      id: string;
      name: string;
      latitude: number | null;
      longitude: number | null;
      radiusM: number;
      requireSelfieMobile: boolean;
    } | null;
    requireSelfie: boolean;
    biometricConsentAt: string | null;
    biometricConsentText: string | null;
  };
  serverNow: string;
  statusPunches: ServerStatusPunch[];      // Últimas 16 horas para deriveWorkStatus
  weekPunches: WeekPunchItem[];             // Desde el lunes de la semana actual hasta hoy
  weekSchedule: WeekDayScheduleItem[];      // L-M-M-J-V-S generados desde myShifts
  recentPunches: RecentPunchItem[];         // Últimos 5-10 marcajes para el acordeón
}

export interface WeekPunchItem {
  id: string;
  type: "CLOCK_IN" | "CLOCK_OUT" | "BREAK_START" | "BREAK_END";
  status: "APPROVED" | "PENDING" | "REJECTED";
  occurredAt: string;
}

export interface WeekDayScheduleItem {
  date: string; // "YYYY-MM-DD"
  dayName: string; // "L", "M", "M", "J", "V", "S"
  dayNumber: number; // 9
  isFreeDay: boolean;
  scheduledStart: string | null;
  scheduledEnd: string | null;
  toleranceMin: number;
}
```

### 5.2 Contratos de Props de los Componentes Cliente

#### A. `LivePunchCard`
```typescript
export interface LivePunchCardProps {
  workStatus: WorkStatusResult;
  branchGeo: { lat: number; lng: number; radiusM: number; branchName: string } | null;
  serverNow: string;
  busy: PunchType | null;
  onPunch: (type: PunchType) => void;
  isPadBlocked: boolean;
}
```

#### B. `WeeklyAttendanceBubbles`
```typescript
export interface DayBubbleStatus {
  dayLetter: "L" | "M" | "M" | "J" | "V" | "S";
  dayDate: string; // "2026-11-09"
  dayNum: number;  // 9
  state: "PUNCTUAL" | "LATE" | "ABSENT" | "REST" | "TODAY_PENDING" | "TODAY_ACTIVE" | "FUTURE";
  firstInTime?: string; // "08:02 a.m."
  label: string; // "Puntual", "Tardanza (14m)", "Libre", "En turno"
}

export interface WeeklyAttendanceBubblesProps {
  days: DayBubbleStatus[];
  compliancePercentage: number; // e.g. 96
  workedDaysCount: number;      // e.g. 3
  scheduledDaysCount: number;   // e.g. 5
}
```

#### C. `AccumulatedHoursBadge`
```typescript
export interface AccumulatedHoursBadgeProps {
  workedMinutesThisWeek: number; // e.g. 1125 (18h 45m)
  weeklyTargetMinutes: number;   // 2640 (44h Código de Trabajo)
  activeShiftMinutes?: number;   // minutos acumulados en la sesión actual
  isCurrentlyWorking: boolean;
}
```

#### D. `GeoRadar` (Cálculo Haversine)
```typescript
export interface GeoRadarState {
  status: "CHECKING" | "INSIDE" | "OUTSIDE" | "DENIED" | "UNAVAILABLE" | "NO_GEOFENCE";
  distanceMeters: number | null;
  accuracyMeters: number | null;
  branchName: string | null;
}
```

### 5.3 Contrato de Envío (`/api/punches` - Cero Regresión)
Se mantiene idéntico según ADR 011 y el endpoint existente:
```typescript
// POST /api/punches
// Request Body:
{
  type: "CLOCK_IN" | "CLOCK_OUT" | "BREAK_START" | "BREAK_END",
  occurredAt: string, // ISO 8601
  deferred: boolean,
  source: "MOBILE",
  geo?: { lat: number, lng: number, accuracyM?: number },
  clientId: string,   // UUID v4
  selfie?: string     // Base64 WebP si requireSelfie = true
}
```

---

## 6. Seguridad y Gobernanza de Datos

1. **Aislamiento Multi-Tenant y Autenticación**:
   - `requireRole("EMPLOYEE")` valida la cookie de sesión cifrada con `jose` (ADR 001). Todos los queries de Prisma se filtran estrictamente por `companyId: s.companyId!` y `employeeId: s.employeeId`.
2. **Consentimiento Biométrico Legal (Ley 172-13 RD)**:
   - Si `requireSelfie` es `true` y `biometricConsentAt` es `null`, la interfaz bloquea el registro hasta que el colaborador acepte o rechace formalmente en `BiometricConsentDialog`.
3. **Resiliencia Offline y Geolocalización**:
   - Los marcajes sin conectividad se almacenan en `localStorage` mediante `offline-queue.ts` y se sincronizan automáticamente al recuperar la señal (`window.addEventListener("online")`).
   - El cálculo de distancia en `GeoRadar` es informativo para el colaborador; la validación definitiva de la geocerca se realiza server-side en `/api/punches` (`evaluatePunch`).

---

## 7. Plan de Implementación Ordenado

### Fase 1: Backend & Contratos (`backend-dev`)
- [ ] En `src/app/marcar/page.tsx`, expandir la consulta `db.employee` para incluir campos de sucursal: `name`, `latitude`, `longitude`, `radiusM`.
- [ ] Incorporar la consulta de marcajes de la semana en curso (`weekPunches`) desde el lunes de la semana actual a las 00:00 hasta la fecha actual.
- [ ] Diseñar el generador de datos para `weekSchedule` y las burbujas semanales cruzando `myShifts` y `weekPunches`.

### Fase 2: Componentes UI y Layout Mobile-First (`frontend-dev`)
- [ ] Implementar `src/app/marcar/geo-radar.tsx` con el cálculo de distancia Haversine y badge radar pulsante.
- [ ] Implementar `src/app/marcar/employee-header.tsx` con bienvenida, badge de sucursal e icono de salida.
- [ ] Implementar `src/app/marcar/live-punch-card.tsx` con diseño esmeralda oscuro, reloj en tiempo real, estado de turno y botón dinámico contextual.
- [ ] Implementar `src/app/marcar/weekly-attendance-bubbles.tsx` con los 6 días (L-M-M-J-V-S), badges de estado y porcentaje de cumplimiento semanal.
- [ ] Implementar `src/app/marcar/accumulated-hours-badge.tsx` con barra de progreso y comparativa contra 44h semanales.
- [ ] Implementar `src/app/marcar/recent-punches-accordion.tsx` con la lista colapsable de últimos marcajes.
- [ ] Ensamblar todo en `src/app/marcar/portal-shell.tsx` manteniendo la integración con `CameraCaptureModal`, `BiometricConsentDialog` y `offline-queue`.

### Fase 3: Pruebas y Certificación de Calidad (`qa-engineer`)
- [ ] Validar cero regresiones en la suite de pruebas unitarias (`deriveWorkStatus`, `workedMinutes`).
- [ ] Test de flujo completo: marcaje con selfie, marcaje sin selfie, denegación de geolocalización, y encolamiento offline.
- [ ] Verificación de accesibilidad WCAG 2.1 AA (contraste en dark-mode, etiquetas `aria-*` en botones de ponche y acordeón).

---

## 8. Riesgos y Consecuencias

### 8.1 Impactos Positivos
- **Experiencia de Usuario Superior**: El colaborador experimenta una terminal moderna, clara y motivadora que le confirma al instante su puntualidad, horas trabajadas y geocerca.
- **Reducción de Errores Operativos**: Al mostrar un botón principal inteligente adaptado al estado (`EN TURNO` -> `REGISTRAR SALIDA` / `DESCANSO`), se eliminan dobles entradas accidentales.
- **Transparencia en Jornadas Laborales**: La visualización de horas acumuladas reduce fricciones y consultas al departamento de RRHH.

### 8.2 Riesgos Mitigados
- **Riesgo**: Dispositivos con permisos de GPS desactivados.  
  *Mitigación*: `GeoRadar` maneja estados amigables (`"Activa tu ubicación para verificar la sucursal"`) y permite enviar el marcaje con flag pendiente si las políticas de la empresa lo autorizan.
- **Riesgo**: Desincronización de reloj entre el teléfono y el servidor.  
  *Mitigación*: Se utiliza el servidor como fuente de verdad (`serverNow`) y el reloj visual se calcula con zona horaria estricta de Santo Domingo.

---

ADR listo para aprobación del dueño.
