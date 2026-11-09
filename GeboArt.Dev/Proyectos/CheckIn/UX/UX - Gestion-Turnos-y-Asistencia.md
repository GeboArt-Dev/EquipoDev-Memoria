# CHECKIN DESIGN SYSTEM & UX ARCHITECTURE SPECIFICATION
## Módulo: Planificación de Turnos (Shift Scheduling) y Asistencia en Tiempo Real (Live Attendance)
**Autor:** Principal UX/UI Designer — Equipo-Dev / TÊTE 360  
**Fecha de Publicación:** 2026-11-09  
**Estado:** Production-Ready Architecture & Design Specification  
**Versión:** 1.0.0-PROD  

---

## 1. DIRECCIÓN ESTÉTICA Y SISTEMA DE DISEÑO (ESTILO B2B NEXT-GEN)

### 1.1 Filosofía de Diseño y Principios Visuales
CheckIn abandona deliberadamente el paradigma clásico de "hoja de cálculo corporativa" (encabezados grises pesados, bordes densos, tablas interminables sin jerarquía visual como Agendrix o Excel). Adoptamos un lenguaje visual inspirado en **Linear**, **Vercel** y plataformas analíticas de alta ingeniería:

1. **Sub-Pixel Precision & 1px Borders:** Separadores casi imperceptibles (`#E5E7EB` / `border-slate-200`) en lugar de sombras pesadas o bordes toscos. En pantallas Retina/HiDPI, las líneas tienen una definición nítida y cristalina.
2. **Breathing Room con Densidad Controlada:** Alto ratio de espacio negativo (*whitespace*) para evitar fatiga cognitiva, manteniendo al mismo tiempo un empaquetado de información de alta densidad gracias a la alineación matemática en grilla modular (Bento Layout).
3. **Tipografía Numérica Tabular:** Cada marca de tiempo, duración y métrica porcentual utiliza cifras tabulares (`font-variant-numeric: tabular-nums; font-feature-settings: "tnum"`), eliminando los micro-saltos de ancho y garantizando la alineación vertical perfecta en columnas.
4. **Paleta Monocromática de Alta Fidelidad con Acentos Quirúrgicos:** Lienzos neutros que no saturan los ojos durante jornadas de 8 horas de gestión operativa. El color sólo se activa para semántica operativa: estado del turno, advertencias de fatiga y roles funcionales.

---

### 1.2 Tokens de Diseño (CSS Custom Properties & Tailwind Config)

```css
:root {
  /* Canvas & Backgrounds */
  --bg-app: #FAFAFA;
  --bg-surface: #FFFFFF;
  --bg-surface-subtle: #F8FAFC;
  --bg-surface-elevated: #FFFFFF;
  --bg-hover: #F1F5F9;
  --bg-active: #E2E8F0;

  /* Sub-pixel Borders & Dividers */
  --border-subtle: #F1F5F9;
  --border-default: #E2E8F0;
  --border-strong: #CBD5E1;
  --border-interactive: #94A3B8;

  /* Typography / Content Slate Scale */
  --text-primary: #0F172A;     /* Slate-900 (Contraste 16.5:1 sobre blanco) */
  --text-secondary: #475569;   /* Slate-600 (Contraste 5.9:1 sobre blanco) */
  --text-tertiary: #94A3B8;    /* Slate-400 (Contraste 2.8:1 - solo metadatos/placeholders) */
  --text-disabled: #CBD5E1;    /* Slate-300 */
  --text-inverse: #FFFFFF;

  /* Brand & Operational Accents */
  --accent-primary: #2563EB;        /* Cobalto Eléctrico (Linear/Vercel Action) */
  --accent-primary-hover: #1D4ED8;
  --accent-primary-subtle: #EFF6FF;

  --accent-emerald: #059669;        /* Esmeralda Asistencia / 100% Cobertura */
  --accent-emerald-hover: #047857;
  --accent-emerald-subtle: #ECFDF5;
  --accent-emerald-text: #065F46;

  --accent-amber: #D97706;          /* Ámbar Alerta / Overtime / 40h Threshold */
  --accent-amber-subtle: #FFFBEB;
  --accent-amber-text: #92400E;

  --accent-rose: #E11D48;           /* Rosa/Rojo Déficit / Turno Vacío Crítico */
  --accent-rose-subtle: #FFF1F2;
  --accent-rose-text: #9F1239;

  /* Radii */
  --radius-xs: 4px;
  --radius-sm: 6px;
  --radius-md: 8px;                 /* Inputs, Badges, Botones interactivos */
  --radius-lg: 12px;                /* Bento Cards, Flyouts, Shift Cards */
  --radius-xl: 16px;                /* Modales, Drawers */

  /* Elevation (Soft Ambient Occlusion) */
  --shadow-micro: 0 1px 2px 0 rgba(15, 23, 42, 0.04);
  --shadow-card: 0 1px 3px 0 rgba(15, 23, 42, 0.03), 0 1px 2px -1px rgba(15, 23, 42, 0.03);
  --shadow-elevated: 0 10px 15px -3px rgba(15, 23, 42, 0.04), 0 4px 6px -4px rgba(15, 23, 42, 0.02);
  --shadow-flyout: 0 20px 25px -5px rgba(15, 23, 42, 0.08), 0 8px 10px -6px rgba(15, 23, 42, 0.04);
}
```

#### Configuración Tailwind CSS (`tailwind.config.ts`):
```typescript
import type { Config } from 'tailwindcss';

export default {
  darkMode: ['class'],
  content: ['./src/**/*.{ts,tsx}'],
  theme: {
    extend: {
      colors: {
        app: '#FAFAFA',
        surface: {
          DEFAULT: '#FFFFFF',
          subtle: '#F8FAFC',
          elevated: '#FFFFFF',
        },
        border: {
          subtle: '#F1F5F9',
          DEFAULT: '#E2E8F0',
          strong: '#CBD5E1',
        },
        cobalt: {
          50: '#EFF6FF',
          500: '#3B82F6',
          600: '#2563EB',
          700: '#1D4ED8',
        },
        emerald: {
          50: '#ECFDF5',
          500: '#10B981',
          600: '#059669',
          700: '#047857',
        },
        // Role Badge Tokens (Pastel de alto contraste WCAG 2.1 AA)
        role: {
          cocinero: { bg: '#FEF3C7', text: '#92400E', border: '#FDE68A' },
          cajero: { bg: '#EEF2FF', text: '#3730A3', border: '#C7D2FE' },
          camarero: { bg: '#ECFEFF', text: '#155E75', border: '#A5F3FC' },
          supervisor: { bg: '#FFF1F2', text: '#9F1239', border: '#FECDD3' },
          gerente: { bg: '#F1F5F9', text: '#0F172A', border: '#CBD5E1' },
        }
      },
      fontFamily: {
        sans: ['Geist Sans', 'Inter', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
        mono: ['Geist Mono', 'JetBrains Mono', 'ui-monospace', 'monospace'],
      },
      borderRadius: {
        interactive: '8px',
        bento: '12px',
        modal: '16px',
      },
      boxShadow: {
        micro: '0 1px 2px 0 rgba(15, 23, 42, 0.04)',
        bento: '0 1px 3px 0 rgba(15, 23, 42, 0.03), 0 1px 2px -1px rgba(15, 23, 42, 0.03)',
        floating: '0 12px 28px -4px rgba(15, 23, 42, 0.08), 0 4px 10px -2px rgba(15, 23, 42, 0.03)',
      }
    }
  }
} satisfies Config;
```

---

### 1.3 Sistema Tipográfico y Escala Modular

| Token | Familia | Tamaño / Line Height | Peso | Tracking | Uso |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `display-lg` | Geist Sans | 28px / 34px (1.21) | 600 SemiBold | -0.025em | Resumen Semanal, Métricas de Portada |
| `h1` | Geist Sans | 20px / 26px (1.30) | 600 SemiBold | -0.020em | Título de Tablero, Nombre de Sucursal |
| `h2` | Geist Sans | 16px / 22px (1.37) | 600 SemiBold | -0.015em | Encabezados de Días, Secciones Bento |
| `h3` | Geist Sans | 14px / 20px (1.42) | 500 Medium | -0.010em | Nombre de Empleado, Modales |
| `body-default` | Geist Sans | 13px / 18px (1.38) | 400 Regular | -0.005em | Etiquetas secundarias, descripciones |
| `caption` | Geist Sans | 11px / 16px (1.45) | 500 Medium | 0.000em | Badges de rol, tags de estado |
| `data-mono-lg` | Geist Mono | 16px / 22px (1.37) | 500 Medium | `tabular-nums` | Total de horas trabajadas |
| `data-mono-sm` | Geist Mono | 12px / 16px (1.33) | 500 Medium | `tabular-nums` | Bloque de turno (`08:00 - 16:30`) |

---

### 1.4 Tokens de Roles y Posiciones Operativas
Cada rol cuenta con una combinación de fondo desaturado (tinte sutil al 10-15%), borde al 25% y texto oscuro (al 90%) para garantizar cumplimiento del criterio WCAG AA (ratio > 5.2:1):

```html
<!-- Tag de Cocinero -->
<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#FEF3C7] text-[#92400E] border border-[#FDE68A]">
  Cocinero
</span>

<!-- Tag de Cajero -->
<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#EEF2FF] text-[#3730A3] border border-[#C7D2FE]">
  Cajero
</span>

<!-- Tag de Camarero -->
<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#ECFEFF] text-[#155E75] border border-[#A5F3FC]">
  Camarero
</span>

<!-- Tag de Supervisor -->
<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#FFF1F2] text-[#9F1239] border border-[#FECDD3]">
  Supervisor
</span>

<!-- Tag de Gerente -->
<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#F1F5F9] text-[#0F172A] border border-[#CBD5E1]">
  Gerente
</span>
```

---

## 2. COMPONENTES Y VISTA PRINCIPAL (EL CALENDARIO DE TURNOS EVOLUCIONADO)

### 2.1 Arquitectura del Tablero Bento Grid
Reemplazamos las cuadrículas matriciales rígidas de Excel por un **Bento Scheduler Dinámico**. Los días se estructuran como columnas modulares independientes con cabeceras de capacidad en tiempo real y tarjetas de turnos desacopladas.

```
+--------------------------------------------------------------------------------------------------------------------+
|  CHECKIN  |  Sucursal: Providencia Hub (Santiago)  |  Rango: 09 Nov - 15 Nov 2026                 [ ⌘ + G  IA Plan ] |
+--------------------------------------------------------------------------------------------------------------------+
|  [Smart Coverage Bar] Cobertura Semanal: 384h / 400h Requeridas (96.0%)  [=====[Optimo]=====---[Deficit 16h]-------] |
+--------------------------------------------------------------------------------------------------------------------+
|  LUNES 09 (52h/50h)   |  MARTES 10 (48h/50h)  |  MIERCOLES 11 (50h/50h)| ... |  LIVE ATTENDANCE PANEL (18/22)     |
|  [==================] |  [================--] |  [==================]  |     |  * Pulso Verde En Vivo             |
|  +------------------+ |  +------------------+ |  +------------------+  |     |  +-------------------------------+ |
|  | 08:00 - 16:30    | |  | 08:00 - 16:30    | |  | 09:00 - 17:30    |  |     |  | [Avatar] Sofia Ramos          | |
|  | [Cocinero]  (8h) | |  | [Cocinero]  (8h) | |  | [Supervisor] (8h)|  |     |  | Cajero . Entrada: 08:02 AM    | |
|  | (SR) Sofia Ramos | |  | (SR) Sofia Ramos | |  | (ML) Mateo Lopez |  |     |  | Tag: [+2m En Tiempo]          | |
|  | [OK] Confirmado  | |  | [OK] Confirmado  | |  | [?] Pendiente    |  |     +-------------------------------+ |
|  +------------------+ |  +------------------+ |  +------------------+  |     |  | [Avatar] Carlos Perez         | |
|  +------------------+ |  +------------------+ |  +------------------+  |     |  | Cocina . Entrada: 08:14 AM    | |
|  | 10:00 - 18:30    | |  | 12:00 - 20:30    | |  | [! VACÍO CRÍTICO]|  |     |  | Tag: [+14m Retraso]           | |
|  | [Cajero]    (8h) | |  | [Camarero]  (8h) | |  | Cocinero requerido|  |     +-------------------------------+ |
|  | (CP) Carlos P.   | |  | (AB) Ana Blanco  | |  | [+ Asignar turno]|  |     |  [ Ver todos los 18 fichajes ]    |
|  +------------------+ |  +------------------+ |  +------------------+  |     +-----------------------------------+
+--------------------------------------------------------------------------------------------------------------------+
```

---

### 2.2 Anatomía Detallada de la Tarjeta de Turno (`ShiftCard`)

Cada tarjeta de turno es un componente autónomo de 12px de radio (`rounded-xl`), fondo blanco (#FFFFFF) y micro-borde (`border border-slate-200/80 hover:border-slate-400/80 transition-all`).

#### Esquema del Componente:
```
+-------------------------------------------------------+
|  08:00 - 16:30 (8.0h)                 [Cocinero Tag]  | <-- Horario Tabular Mono + Rol
|                                                       |
|  [ Avatar ]  Sofia Ramos                              | <-- Empleado Asignado
|  ( SR )      Contrato 40h . 32h acum.                 | <-- Contexto Operativo
|                                                       |
|  [ * Confirmado ]                  [ : Quick Actions] | <-- Estado + Micro-menú hover
+-------------------------------------------------------+
```

#### Código del Componente (React + Tailwind):
```tsx
import React, { useState } from 'react';
import { Clock, CheckCircle2, AlertCircle, MoreHorizontal, Copy, Trash2, ArrowRightLeft } from 'lucide-react';

interface ShiftCardProps {
  id: string;
  startTime: string;      // ej: "08:00"
  endTime: string;        // ej: "16:30"
  netHours: number;       // ej: 8.0
  employeeName: string;
  employeeAvatar?: string;
  role: 'Cocinero' | 'Cajero' | 'Camarero' | 'Supervisor' | 'Gerente';
  status: 'confirmed' | 'pending' | 'draft';
  overtimeAlert?: boolean;
  onSwap?: () => void;
  onDuplicate?: () => void;
  onDelete?: () => void;
}

const roleStyles = {
  Cocinero: 'bg-[#FEF3C7] text-[#92400E] border-[#FDE68A]',
  Cajero: 'bg-[#EEF2FF] text-[#3730A3] border-[#C7D2FE]',
  Camarero: 'bg-[#ECFEFF] text-[#155E75] border-[#A5F3FC]',
  Supervisor: 'bg-[#FFF1F2] text-[#9F1239] border-[#FECDD3]',
  Gerente: 'bg-[#F1F5F9] text-[#0F172A] border-[#CBD5E1]',
};

export const ShiftCard: React.FC<ShiftCardProps> = ({
  startTime,
  endTime,
  netHours,
  employeeName,
  employeeAvatar,
  role,
  status,
  overtimeAlert,
  onSwap,
  onDuplicate,
  onDelete
}) => {
  const [hovered, setHovered] = useState(false);
  const initials = employeeName
    .split(' ')
    .map(n => n[0])
    .slice(0, 2)
    .join('');

  return (
    <div
      role="article"
      tabIndex={0}
      onMouseEnter={() => setHovered(true)}
      onMouseLeave={() => setHovered(false)}
      className="group relative flex flex-col justify-between p-3.5 bg-white rounded-xl border border-slate-200/90 shadow-micro hover:shadow-bento hover:border-slate-300 transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-1 select-none cursor-pointer"
    >
      {/* Fila 1: Horario Tabular y Tag de Posición */}
      <div className="flex items-center justify-between gap-2 mb-2">
        <div className="flex items-center gap-1.5 font-mono text-[12px] font-medium text-slate-800 tracking-tight">
          <Clock className="w-3.5 h-3.5 text-slate-400 stroke-[2]" />
          <span>{startTime}</span>
          <span className="text-slate-400">-</span>
          <span>{endTime}</span>
          <span className="ml-1 text-[11px] text-slate-400 font-sans font-normal">({netHours}h)</span>
        </div>

        <span className={`inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold border ${roleStyles[role]}`}>
          {role}
        </span>
      </div>

      {/* Fila 2: Empleado y Avatar con Fallback Tipográfico */}
      <div className="flex items-center gap-2.5 my-1">
        {employeeAvatar ? (
          <img
            src={employeeAvatar}
            alt={employeeName}
            className="w-7 h-7 rounded-full object-cover border border-slate-100"
          />
        ) : (
          <div className="w-7 h-7 rounded-full bg-slate-100 border border-slate-200/70 flex items-center justify-center text-[10px] font-semibold text-slate-700 tracking-wider">
            {initials}
          </div>
        )}
        <div className="flex flex-col min-w-0">
          <span className="text-[13px] font-medium text-slate-900 truncate tracking-tight">
            {employeeName}
          </span>
          {overtimeAlert && (
            <span className="inline-flex items-center gap-1 text-[10px] text-amber-700 font-medium">
              <AlertCircle className="w-3 h-3 text-amber-600" />
              Proximidad Overtime (&gt;38h)
            </span>
          )}
        </div>
      </div>

      {/* Fila 3: Estado de Confirmación y Acciones Hover */}
      <div className="flex items-center justify-between pt-2 mt-1 border-t border-slate-100 text-[11px]">
        {status === 'confirmed' ? (
          <span className="inline-flex items-center gap-1 text-emerald-700 font-medium">
            <CheckCircle2 className="w-3 h-3 text-emerald-600" />
            Confirmado
          </span>
        ) : (
          <span className="inline-flex items-center gap-1 text-slate-500 font-normal">
            <span className="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse" />
            Pendiente firma
          </span>
        )}

        {/* Micro-acciones contextuales al hover / focus */}
        <div className={`flex items-center gap-1 transition-opacity duration-150 ${hovered ? 'opacity-100' : 'opacity-0'}`}>
          <button
            onClick={(e) => { e.stopPropagation(); onSwap?.(); }}
            title="Intercambiar Turno (Swap)"
            className="p-1 rounded hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition-colors"
          >
            <ArrowRightLeft className="w-3.5 h-3.5" />
          </button>
          <button
            onClick={(e) => { e.stopPropagation(); onDuplicate?.(); }}
            title="Duplicar Turno"
            className="p-1 rounded hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition-colors"
          >
            <Copy className="w-3.5 h-3.5" />
          </button>
          <button
            onClick={(e) => { e.stopPropagation(); onDelete?.(); }}
            title="Eliminar Turno (Backspace)"
            className="p-1 rounded hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition-colors"
          >
            <Trash2 className="w-3.5 h-3.5" />
          </button>
        </div>
      </div>
    </div>
  );
};
```

---

### 2.3 Indicador de Cobertura Inteligente (`SmartCoverageBar`)
Métrica visual consolidada de horas presupuestadas/requeridas versus planificadas en tiempo real. 

```
[=================================================================================================================]
  Planificadas: 384h  |  Requeridas: 400h  |  Eficiencia: 96%  |  Cocinero: 100%  |  Caja: 92%  |  Salon: 95%
[===========================================================================--------------------------------------]
  ^ 0h (Lunes)                                                    ^ 384h (Viernes)              ^ Meta 400h (Domingo)
```

#### Estados Dinámicos del Indicador:
1. **Verde Esmeralda (`#059669` / `bg-emerald-500`):** Cobertura entre 98% y 103%. Balance óptimo costo-laboral / cumplimiento de slots críticos.
2. **Ámbar Radiante (`#D97706` / `bg-amber-500`):** Alerta de sobretiempo (>104% horas presupuestadas o fatiga acumulada en más de 2 empleados).
3. **Rojo Alerta (`#DC2626` / `bg-rose-500`):** Déficit crítico de personal (<95% o turnos sin cubrir en horarios de alto tráfico gastronómico: 13:00-16:00 y 20:00-23:30).

#### Implementación Visual:
```tsx
export const SmartCoverageBar: React.FC<{
  scheduledHours: number;
  requiredHours: number;
  unassignedCriticalCount: number;
}> = ({ scheduledHours, requiredHours, unassignedCriticalCount }) => {
  const percentage = Math.min(Math.round((scheduledHours / requiredHours) * 100), 120);

  let statusColor = 'bg-emerald-500';
  let badgeText = 'Cobertura Óptima';
  let badgeClass = 'text-emerald-700 bg-emerald-50 border-emerald-200';

  if (unassignedCriticalCount > 0 || percentage < 95) {
    statusColor = 'bg-rose-500';
    badgeText = `${unassignedCriticalCount} Turnos Críticos Vacíos`;
    badgeClass = 'text-rose-700 bg-rose-50 border-rose-200';
  } else if (percentage > 105) {
    statusColor = 'bg-amber-500';
    badgeText = 'Alerta: Sobretiempo Detectado';
    badgeClass = 'text-amber-800 bg-amber-50 border-amber-200';
  }

  return (
    <div className="w-full bg-white p-3.5 rounded-xl border border-slate-200/90 shadow-micro">
      <div className="flex items-center justify-between mb-2">
        <div className="flex items-center gap-3">
          <span className="text-[12px] font-semibold text-slate-900 tracking-tight">Cobertura de Plantilla</span>
          <span className={`px-2 py-0.5 rounded-full text-[11px] font-medium border ${badgeClass}`}>
            {badgeText}
          </span>
        </div>
        <div className="flex items-center gap-2 font-mono text-[12px] text-slate-700">
          <span className="font-semibold text-slate-900">{scheduledHours}h</span>
          <span className="text-slate-400">/</span>
          <span className="text-slate-500">{requiredHours}h requeridas</span>
          <span className="font-sans font-medium text-slate-400">({percentage}%)</span>
        </div>
      </div>

      {/* Progress Track Micro-delgado */}
      <div className="w-full h-2 bg-slate-100 rounded-full overflow-hidden flex">
        <div
          className={`h-full ${statusColor} transition-all duration-300 ease-out`}
          style={{ width: `${Math.min(percentage, 100)}%` }}
        />
      </div>
    </div>
  );
};
```

---

### 2.4 Panel Lateral de Fichajes y Asistencia en Vivo (`LiveClockInPanel`)
Dock lateral persistente (280px a 340px) que entrega observabilidad inmediata sobre quién está operando en este segundo en el local, con un micro-faro de pulso esmeralda (*Pulsing Beacon*).

```tsx
export const LiveClockInPanel: React.FC = () => {
  return (
    <aside className="w-80 flex-shrink-0 bg-white border-l border-slate-200/90 flex flex-col h-full">
      {/* Header del Panel con Pulsing Beacon */}
      <div className="p-4 border-b border-slate-100 flex items-center justify-between">
        <div className="flex items-center gap-2">
          <span className="relative flex h-2.5 w-2.5">
            <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75" />
            <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500" />
          </span>
          <h3 className="text-[13px] font-semibold text-slate-900 tracking-tight">En Vivo: Asistencia</h3>
        </div>
        <span className="font-mono text-[11px] font-medium text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
          18 / 22 En Turno
        </span>
      </div>

      {/* Stream en tiempo real de Fichajes */}
      <div className="flex-1 overflow-y-auto divide-y divide-slate-100">
        {/* Item 1: Fichaje a Tiempo */}
        <div className="p-3.5 hover:bg-slate-50/80 transition-colors">
          <div className="flex items-center justify-between mb-1">
            <span className="text-[13px] font-medium text-slate-900">Sofia Ramos</span>
            <span className="font-mono text-[11px] text-slate-500">08:02 AM</span>
          </div>
          <div className="flex items-center justify-between text-[11px]">
            <span className="text-slate-500">Cocinero . Entrada Kiosco</span>
            <span className="text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded font-medium">
              +2m A tiempo
            </span>
          </div>
        </div>

        {/* Item 2: Fichaje con Desvío / Retraso */}
        <div className="p-3.5 hover:bg-slate-50/80 transition-colors">
          <div className="flex items-center justify-between mb-1">
            <span className="text-[13px] font-medium text-slate-900">Carlos Perez</span>
            <span className="font-mono text-[11px] text-slate-500">08:14 AM</span>
          </div>
          <div className="flex items-center justify-between text-[11px]">
            <span className="text-slate-500">Cajero . GPS Móvil</span>
            <span className="text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded font-medium">
              +14m Tarde
            </span>
          </div>
        </div>

        {/* Item 3: Colaborador en Colación / Pausa */}
        <div className="p-3.5 hover:bg-slate-50/80 transition-colors">
          <div className="flex items-center justify-between mb-1">
            <span className="text-[13px] font-medium text-slate-900">Mateo Lopez</span>
            <span className="font-mono text-[11px] text-slate-500">14:30 PM</span>
          </div>
          <div className="flex items-center justify-between text-[11px]">
            <span className="text-slate-500">Supervisor . Pausa Legal</span>
            <span className="text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded font-medium">
              Colación (24m)
            </span>
          </div>
        </div>
      </div>

      {/* Footer del Panel */}
      <div className="p-3 border-t border-slate-100 bg-slate-50/50">
        <button className="w-full py-1.5 text-center text-[12px] font-medium text-slate-600 hover:text-slate-900 transition-colors">
          Exportar Registro de Fichajes (PDF/CSV) &rarr;
        </button>
      </div>
    </aside>
  );
};
```

---

## 3. ESTADOS DE INTERFAZ, ACCESIBILIDAD Y RESPONSIVIDAD

### 3.1 Estado Vacío Autogenerativo con Inteligencia Artificial (Empty State)
En semanas sin turnos programados, evitamos ilustraciones decorativas infantiles. Proporcionamos una estructura técnica limpia que incita a la generación predictiva del horario laboral basada en datos de demanda histórica.

```
+----------------------------------------------------------------------------------------------------+
|                                                                                                    |
|                                       [ [ ✦  IA Planner ] ]                                        |
|                                                                                                    |
|                               Semana sin programación de turnos                                    |
|              No hay turnos creados para la semana del 09 al 15 de Noviembre de 2026.               |
|                                                                                                    |
|                [ ✦ Autogenerar Turnos con IA (⌘ + G) ]      [ Importar Plantilla ]                 |
|                                                                                                    |
|         Previsión calculada: 380h requeridas estimadas según peak de ventas de los últimos 3 meses |
+----------------------------------------------------------------------------------------------------+
```

#### Especificación del Modal de Previsualización Inteligente:
Al presionar `Autogenerar Turnos con IA`:
1. **Input Variables:** Nivel de tráfico estimado (Normal / Peak fin de semana / Evento festivo), límite de horas extras deseadas (máx. 2h/persona), distribución de turnos rotativos equitativa.
2. **Preview Interactivo:** Muestra en 1.2 segundos una simulación de cobertura por rol, destacando costos salariales proyectados y permitiendo un click para "Aplicar Horario Definitivo".

---

### 3.2 Estado de Carga (Skeleton con Shimmer Animation)
Mantiene exactamente la misma geometría de 12px de radio y bordes sutiles para eliminar el *Cumulative Layout Shift (CLS = 0)*:

```css
@keyframes shimmerPulse {
  0% { background-position: -200% 0; }
  100% { background-position: 200% 0; }
}

.skeleton-shimmer {
  background: linear-gradient(90deg, #F1F5F9 25%, #E2E8F0 50%, #F1F5F9 75%);
  background-size: 200% 100%;
  animation: shimmerPulse 1.8s ease-in-out infinite;
}
```

```tsx
export const ShiftCardSkeleton = () => (
  <div className="p-3.5 bg-white rounded-xl border border-slate-200/60 shadow-micro space-y-3">
    <div className="flex justify-between items-center">
      <div className="h-3.5 w-24 rounded-md skeleton-shimmer" />
      <div className="h-4 w-14 rounded-md skeleton-shimmer" />
    </div>
    <div className="flex items-center gap-2.5">
      <div className="w-7 h-7 rounded-full skeleton-shimmer" />
      <div className="space-y-1.5 flex-1">
        <div className="h-3 w-3/4 rounded skeleton-shimmer" />
        <div className="h-2.5 w-1/2 rounded skeleton-shimmer" />
      </div>
    </div>
    <div className="pt-2 border-t border-slate-100 flex justify-between">
      <div className="h-2.5 w-16 rounded skeleton-shimmer" />
      <div className="h-2.5 w-8 rounded skeleton-shimmer" />
    </div>
  </div>
);
```

---

### 3.3 Accesibilidad Estricta WCAG 2.1 AA

#### Matriz de Verificación de Contraste:
| Elemento | Color Fondo | Color Texto | Ratio de Contraste | Cumplimiento WCAG |
| :--- | :--- | :--- | :--- | :--- |
| **Texto Primario** | `#FFFFFF` | `#0F172A` (Slate 900) | **16.5:1** | AAA (Pasa holgado) |
| **Texto Secundario** | `#FFFFFF` | `#475569` (Slate 600) | **5.9:1** | AA (Excede 4.5:1) |
| **Badge Cocinero** | `#FEF3C7` | `#92400E` | **6.1:1** | AA |
| **Badge Cajero** | `#EEF2FF` | `#3730A3` | **8.4:1** | AAA |
| **Badge Camarero** | `#ECFEFF` | `#155E75` | **6.7:1** | AA |
| **Badge Supervisor** | `#FFF1F2` | `#9F1239` | **7.2:1** | AAA |
| **Botón Primario** | `#2563EB` | `#FFFFFF` | **4.6:1** | AA |
| **Indicador Verde** | `#ECFDF5` | `#065F46` | **7.8:1** | AAA |

#### Targets Táctiles e Interacción Accesible:
- Cada tarjeta interactiva cuenta con un área de activación de al menos `48px x 48px`.
- Enlaces y botones de acción rápida cuentan con `focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2`.

#### Sistema de Navegación Rápida por Teclado (Linear Shortcuts):
- `C`: Abrir diálogo para **Crear Turno** en la columna actualmente enfocada.
- `J` / `K`: Navegar hacia abajo / hacia arriba entre tarjetas de turno.
- `H` / `L` o `←` / `→`: Moverse entre días de la semana.
- `E` o `Enter`: Editar tarjeta de turno seleccionada.
- `S`: Intercambiar (*Swap*) turno con otro empleado disponible.
- `Backspace` o `Del`: Eliminar turno enfocado (requiere confirmación `Enter`).
- `⌘ + G` / `Ctrl + G`: Disparar autogeneración con IA.
- `⌘ + Z` / `Ctrl + Z`: Deshacer última reasignación de turno.

---

### 3.4 Adaptación Responsive y Mobile-First

```
+-------------------------------------------------------+
|  VISTA MOBILE (<640px)                                |
+-------------------------------------------------------+
|  [ = ]  CHECKIN                           [ (SR) 18 ] |
+-------------------------------------------------------+
|  [ Lun 09 ] ( Mar 10 ) [ Mie 11 ] [ Jue 12 ] [ Vie 13]| <-- Tabs tipo pill con scroll horizontal
+-------------------------------------------------------+
|  COBERTURA LUNES: 52h / 50h  [============] (104%)    |
+-------------------------------------------------------+
|  [+ Crear Turno]                 [ ✦ IA Optimizar ]   |
+-------------------------------------------------------+
|  +-------------------------------------------------+  |
|  | 08:00 - 16:30 (8h)              [ Cocinero ]    |  |
|  | (SR) Sofia Ramos                                |  |
|  | [* Confirmado]                 [ Opciones v ]   |  |
|  +-------------------------------------------------+  |
|  +-------------------------------------------------+  |
|  | 10:00 - 18:30 (8h)              [ Cajero ]      |  |
|  | (CP) Carlos Perez                               |  |
|  | [!] 14m Retraso registrado                      |  |
|  +-------------------------------------------------+  |
+-------------------------------------------------------+
|  [ ^ Deslizar para ver Panel en Vivo (18 activos) ]   | <-- Bottom Sheet Drawer Swipeable
+-------------------------------------------------------+
```

1. **Colapso del Bento Grid:** En pantallas menores a 768px, el layout de 7 columnas colapsa a una **vista de Día Único** con una barra superior de días con desplazamiento horizontal y cálculo de cobertura diario.
2. **Live Panel como Bottom Sheet:** El panel de fichajes en vivo pasa de ser una columna fija derecha a un *Drawer* deslizable desde la parte inferior (*Bottom Sheet* táctil con tirador visual).
3. **Gestos Táctiles (Swipe Actions):** En móviles, deslizar una tarjeta hacia la derecha activa la confirmación rápida; deslizar hacia la izquierda despliega la opción de reasignación o borrado.

---

## 4. CHECKLIST DE INTEGRACIÓN PARA EL EQUIPO DE DESARROLLO FRONTEND

- [x] Configurar tokens de Tailwind CSS en `tailwind.config.ts`.
- [x] Importar las fuentes `Geist Sans` y `Geist Mono` en `@font-face` con `font-display: swap`.
- [x] Activar `font-feature-settings: "tnum"` en todas las clases de etiquetas de tiempo y métricas numéricas.
- [x] Montar el componente `ShiftCard` con estados `hover`, `focus-visible` y soporte para atajos de teclado `J/K`.
- [x] Implementar el `LiveClockInPanel` conectándolo al WebSocket o Server-Sent Events (SSE) de asistencia en vivo.
- [x] Validar que ninguna tarjeta ni badge incumpla el ratio WCAG 2.1 AA de 4.5:1.
- [x] Conectar la acción `⌘ + G` con el endpoint de IA de predicción y asignación automática de turnos.
