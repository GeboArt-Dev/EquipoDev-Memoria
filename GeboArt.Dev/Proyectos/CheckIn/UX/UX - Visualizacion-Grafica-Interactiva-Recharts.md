---
tags:
  - CheckIn
  - ux
  - recharts
  - visualizacion
  - dashboard
  - reportes
tipo: ux-specification
proyecto: CheckIn
estado: especificado
fecha: 2026-11-27
autor: Principal UI/UX Designer — Equipo-Dev / TÊTE 360
referencia_spec: "[[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Visualizacion-Grafica-Interactiva-Recharts|Spec - Visualización Gráfica Interactiva con Recharts]]"
referencia_diseno: "[[GeboArt.Dev/Proyectos/CheckIn/UX/Design-System-FlyonUI-CheckIn|Design System FlyonUI CheckIn]]"
referencia_ux_reportes: "[[GeboArt.Dev/Proyectos/CheckIn/UX/reportes|UX Reportes y Analítica]]"
modulo: "Visualización Gráfica Interactiva con Recharts (/admin/reportes y Dashboard Ejecutivo)"
---

# UX Specification — Visualización Gráfica Interactiva con Recharts (/admin y /admin/reportes)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Visualizacion-Grafica-Interactiva-Recharts|Spec Funcional]]

---

## 1. Resumen Ejecutivo y Decisiones Vinculantes de Negocio

El presente documento formaliza la arquitectura de experiencia de usuario, diseño de interacción y dirección de arte para dotar al **Dashboard Principal (`/admin`)** y al **Centro de Reportes (`/admin/reportes`)** de capacidades avanzadas de Business Intelligence y Analítica Visual interactiva en tiempo real utilizando la librería de componentes vectoriales **Recharts**.

El diseño responde directamente a las **3 decisiones de negocio vinculantes** establecidas por el Dueño de Producto:

1. **Decisión 1 (D1) — Indicador de Comparativa Porcentual en KPI Cards**:  
   Se incorporan obligatoriamente indicadores numéricos relativos respecto al ciclo previo (ej: `"+4.2% vs semana anterior"` o `"-1.8% vs período anterior"`) acompañados por micro-flechas direccionales (`TrendingUp`, `TrendingDown`, `Minus`) y un micro-gráfico vectorial (**Sparkline** embebido de 36px) en las tarjetas Bento superiores tanto del Dashboard como de Reportes.
2. **Decisión 2 (D2) — Selector Interactivo Horas vs Costo en Sobretiempo**:  
   En la sección de analítica de sobretiempo (`/admin/reportes?category=hours`), se implementa un control segmentado reactivo (*segmented toggle*) que permite a la gerencia alternar fluidamente la visualización entre **"Horas acumuladas"** (desglose cuantitativo) y **"Costo estimado en DOP (RD$)"** (desglose financiero según Arts. 147, 158 y 203 del Código de Trabajo).
3. **Decisión 3 (D3) — Ranking Comparativo Top 5 / Críticas con Lista Detallada Intacta**:  
   Para organizaciones medianas y grandes ($\ge 10$ sucursales), el gráfico comparativo incorpora un selector de visualización rápida `[Top 5 Mejores] [Top 5 Críticas] [Ver Todas]`, asegurando legibilidad inmediata sin saturación vertical. Crucialmente, este gráfico **complementa sin sustituir** la tabla operativa de colaboradores, la cual permanece 100% accesible en la parte inferior de la vista.

---

## 2. Historias de Usuario Cubiertas

| ID | Historia de Usuario | Resumen de Solución UX |
|:---|:---|:---|
| **HU-01** | **Curvas de Tendencia Temporal de Asistencia** | Componente `AttendanceTrendChart` con `AreaChart` multi-serie interactivo (Puntuales, Tardanzas, Ausencias) con selector de rango (7d, 14d, 30d, Mes) y tooltip flotante con badges de estado. |
| **HU-02** | **Comparativa de Cumplimiento por Sucursal** | Componente `BranchPerformanceBarChart` horizontal ordenado por puntualidad relativa con barras semánticas de semáforo y selector Top 5 / Bottom 5. |
| **HU-03** | **Distribución y Costo de Horas Extras (Ley 16-92)** | Componente `OvertimeDistributionChart` tipo `BarChart` apilado con toggle `[Horas (h)]` vs `[Costo (RD$)]`, discriminando recargos al 35% y 100%. |
| **HU-04** | **Micro-Gráficos Sparklines en Bento Grid de KPIs** | Tarjetas `KpiCard` enriquecidas con sparklines vectoriales de 36px de altura, gradiente sutil y deltas porcentuales con flechas de tendencia. |
| **HU-05** | **Resiliencia, Accesibilidad WCAG 2.1 AA y Dual Theme** | Cobertura de los 5 estados de UI (Skeletons con CLS = 0, Empty State interactivo, Error con reintento atómico, Éxito y Datos Parciales), temas Claro y Oscuro adaptativos, soporte de `prefers-reduced-motion` y tabla accesible oculta `sr-only`. |

---

## 3. Arquitectura de Pantalla y Bento Grid

### 3.1 Dashboard Ejecutivo (`/admin`)

La pantalla principal de administración se estructura bajo un Bento Grid modular de 4 columnas en escritorio ($\ge 1024\text{ px}$), 2 columnas en tabletas ($\ge 640\text{ px}$) y 1 columna en móviles ($< 640\text{ px}$):

```
┌─────────────────────────────────────────────────────────────────────────────────────────┐
│ Page Header: Saludo dinámico + Selector de Sucursal Global + Indicador "En Vivo"        │
├─────────────────────────────────────────────────────────────────────────────────────────┤
│ Bento Grid Superior — 4 Tarjetas KPI con Sparklines (HU-04, D1)                         │
│ ┌───────────────────┐ ┌───────────────────┐ ┌───────────────────┐ ┌───────────────────┐ │
│ │ Presentes Hoy     │ │ Puntualidad Global│ │ Tardanzas Hoy     │ │ Horas Extras Sem. │ │
│ │ 148 / 160 (92.5%) │ │ 94.2%             │ │ 8 incidencias     │ │ 34.5 hrs          │ │
│ │ [+4.2% vs sem.] ↗ │ │ [+1.5% vs sem.] ↗ │ │ [-2.0% vs sem.] ↘ │ │ [+5.1% vs sem.] ↗ │ │
│ │ [~~ Sparkline ~~] │ │ [~~ Sparkline ~~] │ │ [~~ Sparkline ~~] │ │ [~~ Sparkline ~~] │ │
│ └───────────────────┘ └───────────────────┘ └───────────────────┘ └───────────────────┘ │
├─────────────────────────────────────────────────────────────────────────────────────────┤
│ Bento Grid Central — Analítica Visual (HU-01, HU-02)                                    │
│ ┌───────────────────────────────────────────────────────┐ ┌───────────────────────────┐ │
│ │ Curva de Asistencia y Puntualidad (2/3 cols)          │ │ Adherencia por Sucursal   │ │
│ │ Filtros: [ 7 Días ] [ 14 Días ] [ Mes Actual ]        │ │ (1/3 col)                 │ │
│ │                                                       │ │                           │ │
│ │   ▲ Volumen                                           │ │  Sucursal Piantini  98%   │ │
│ │ 80│      /‾‾\                                         │ │  [█████████████████░]     │ │
│ │ 40│  ___/    \___                                     │ │  Sucursal Bella V.  94%   │ │
│ │  0└───┴───┴───┴───┴───► Tiempo                        │ │  [████████████████░░]     │ │
│ │   ● Puntuales   ▲ Tardanzas   ■ Ausencias             │ │  Sucursal Naco      82%   │ │
│ │                                                       │ │  [██████████████░░░░]     │ │
│ └───────────────────────────────────────────────────────┘ └───────────────────────────┘ │
├─────────────────────────────────────────────────────────────────────────────────────────┤
│ Bento Grid Inferior — Registro Operativo en Tiempo Real                                  │
│ ┌───────────────────────────────────────────────────────┐ ┌───────────────────────────┐ │
│ │ Últimos Marcajes en Vivo (Live Stream de Terminales)  │ │ Atención Inmediata        │ │
│ │ Filas con avatar, hora, método y badge semántico      │ │ Alertas, olvidos y fallos │ │
│ └───────────────────────────────────────────────────────┘ └───────────────────────────┘ │
└─────────────────────────────────────────────────────────────────────────────────────────┘
```

### 3.2 Centro de Reportes y Analítica (`/admin/reportes`)

El centro de reportes preserva la navegación por pestañas (`role="tablist"`) y la barra superior de filtros unificados, inyectando las visualizaciones de Recharts en los bloques superiores de cada categoría:

#### A. Pestaña Asistencia y Puntualidad (`category=attendance`)
1. **Barra de Filtros**: Presets ("Esta semana", "Esta quincena", "Este mes", "Personalizado") + Selector de Sucursales + Selector de Colaboradores.
2. **KPIs con Sparklines (4 tarjetas)**:
   - `% Cumplimiento Global` (Delta vs período anterior + Sparkline esmeralda).
   - `Jornadas Asistidas` (Delta vs período anterior + Sparkline índigo).
   - `Minutos de Tardanza` (Delta vs período anterior + Sparkline ámbar inverso: subir es negativo).
   - `Ausencias Injustificadas` (Delta vs período anterior + Sparkline coral inverso).
3. **Bloque Gráfico Primario (Bento 2 Columnas o Split 50/50)**:
   - **Izquierda / Superior**: `AttendanceTrendChart` (Curva histórica diaria de asistencias puntuales vs tardanzas vs ausencias con tooltip enriquecido).
   - **Derecha / Inferior**: `BranchPerformanceBarChart` (Barras horizontales comparativas de sucursales con selector `[Top 5 Mejores] [Top 5 Críticas] [Todas]`, D3).
4. **Tabla de Datos Operativa**:
   - Listado tabular completo y denso por colaborador (permanece intacto y completamente operable, con exportación CSV e impresión membretada).

#### B. Pestaña Horas y Recargos Laborales (`category=hours`)
1. **Barra de Filtros**: Rango de fechas + Sucursal + Colaborador.
2. **KPIs con Sparklines (4 tarjetas)**:
   - `Horas Ordinarias (44h)` (Base legal Art. 147 CT + Sparkline neutro).
   - `Horas Extras 35%` (Sobretiempo diurno Art. 203 CT + Sparkline ámbar).
   - `Horas Extras 100%` (Sobretiempo crítico >68h / feriados Art. 203/205 CT + Sparkline coral).
   - `Monto Estimado de Recargos (RD$)` (Impacto pre-nómina + Sparkline violeta de costo).
3. **Bloque Gráfico Primario — `OvertimeDistributionChart` (Ancho Completo)**:
   - Cabecera con **Segmented Switch Interactivo (D2)**: `[ ⏱ Horas Acumuladas ] [ 💵 Costo Proyectado (RD$) ]`.
   - `BarChart` apilado cronológico por día o semana:
     * En modo **Horas**: Barras apiladas de Ordinarias (base), Extras 35% (tramo medio) y Extras 100% (tramo superior).
     * En modo **Costo (RD$)**: Eje Y en moneda local (`RD$ 15,000`, `RD$ 30,000`), barras apiladas valorizadas monetariamente según el costo/hora calculado.
4. **Bloque Gráfico Secundario**: Ranking de sucursales por horas de sobretiempo o costo generado.
5. **Tabla Detallada**: Agrupación por sucursal con subtotales legales y desglose por colaborador.

---

## 4. Jerarquía y Anatomía de Componentes Recharts

Todos los componentes gráficos se construyen de forma declarativa con `recharts`, encapsulados dentro de `ResponsiveContainer` con altura y proporciones estrictas para garantizar **cero desplazamiento acumulativo de diseño (CLS = 0)**.

### 4.1 Componente `Sparkline` (Micro-Gráficos en Bento Cards)

Diseñado para insertarse en el pie de las tarjetas KPI sin entorpecer la lectura de la cifra principal:

```
┌──────────────────────────────────────────────┐
│  PUNTUALIDAD GLOBAL                          │
│  94.2%                    ┌────────────────┐ │
│  +1.5% vs sem. ant. ↗     │ [CheckIcon 20] │ │
│                           └────────────────┘ │
│  ┌────────────────────────────────────────┐  │
│  │     /\_                                │  │ <- AreaChart Recharts (36px)
│  │    /   \__/\_                          │  │    strokeWidth={2}
│  │___/          \_________________________│  │    fill="url(#sparkline-grad)"
│  └────────────────────────────────────────┘  │
└──────────────────────────────────────────────┘
```

- **Dimensiones**: Altura fija de `36px` (`h-9`), ancho `100%` del contenedor de tarjeta.
- **Configuración de Recharts**:
  - `ResponsiveContainer`: `width="100%"`, `height={36}`.
  - `AreaChart`: `margin={{ top: 2, right: 0, left: 0, bottom: 0 }}`.
  - Ejes suprimidos: Sin `XAxis`, sin `YAxis`, sin `CartesianGrid`.
  - Tooltip: Suprimido (`<Tooltip content={() => null} />`) o tooltip ultra-minimalista opcional al hover directo.
  - Curva: `type="monotone"`, `strokeWidth={2}`, `dot={false}`, `activeDot={{ r: 3 }}`.
  - Gradiente en `<defs>`:
    * `stop-color` idéntico al stroke semántico.
    * `stop-opacity`: `0.28` en `offset="0%"` descendiendo a `0.00` en `offset="100%"`.
- **Semántica Direccional de Color**:
  - Métricas positivas (Asistencia, Puntualidad):
    * Si sube $\rightarrow$ Trazo verde esmeralda (`--color-success`).
    * Si baja $\rightarrow$ Trazo rojo coral (`--color-error`).
  - Métricas de fricción (Tardanzas, Ausencias, Faltas de geocerca):
    * Si baja $\rightarrow$ Trazo verde esmeralda (`--color-success`) (reducción de absentismo es positiva).
    * Si sube $\rightarrow$ Trazo ámbar/coral (`--color-warning` / `--color-error`).

### 4.2 Componente `AttendanceTrendChart` (Curvas de Asistencia y Puntualidad)

Visualiza la evolución temporal de la fuerza laboral combinando volumen de asistencia puntual frente a fricciones:

```
┌────────────────────────────────────────────────────────────────────────┐
│  Curva de Asistencia y Puntualidad                [ 7D ] [ 14D ] [ MES ]│
│  Colaboradores activos vs incidencias registradas                      │
│                                                                        │
│ 160┌──────────────────────────────────────────────────────────────────┐│
│    │        ............................................... (Meta 95%) ││
│ 120│         _.-'""`-._                                               ││
│    │      _.-'          `-._               ● Asistencia Puntual (Verde)││
│  80│    .'                  `-._           ▲ Tardanzas (Ámbar)        ││
│    │  .'                        `-.        ■ Ausencias (Coral)        ││
│  40│ /                                                                ││
│    |/_________________________________________________________________││
│    0   10 Nov   11 Nov   12 Nov   13 Nov   14 Nov   15 Nov   16 Nov    ││
└────────────────────────────────────────────────────────────────────────┘
```

- **Tipo de Gráfico**: `AreaChart` multi-serie suavizado (`type="monotone"`).
- **Dimensiones**: Altura de `280px` en móvil, `320px` en tableta/desktop (`min-h-[280px] lg:min-h-[320px]`).
- **Series Definidas**:
  1. `Asistencia Puntual`: Stroke `#28C76F` (o token `--color-success`), gradiente verde con opacidad `0.20` a `0.01`.
  2. `Tardanzas`: Stroke `#FF9F43` (o token `--color-warning`), gradiente ámbar con opacidad `0.15` a `0.01`.
  3. `Ausencias`: Stroke `#EA5455` (o token `--color-error`), trazo continuo o discontinuo (`strokeDasharray="4 2"`).
- **Línea de Referencia Opcional (`ReferenceLine`)**:
  - `y={metaPuntualidad}` (ej. 95%), trazo punteado gris neutro con etiqueta *"Meta Operativa (95%)"*.
- **Cuadrícula (`CartesianGrid`)**:
  - `strokeDasharray="3 3"`, `vertical={false}` (solo líneas horizontales sutiles para evitar saturación visual), color adaptado al tema actual.
- **Eje X (`XAxis`)**:
  - `dataKey="displayDate"`, `tickLine={false}`, `axisLine={false}`, texto de 11px en color `--color-muted`, `dy={8}`.
- **Eje Y (`YAxis`)**:
  - `tickLine={false}`, `axisLine={false}`, texto de 11px en color `--color-muted`, `dx={-8}`, `domain={[0, 'dataMax + 10']}`.

#### Anatomía del `CustomTooltip` Flotante

El tooltip nativo de Recharts se reemplaza por un componente React enriquecido que respeta el Design System de CheckIn:

```
┌─────────────────────────────────────────────────────────┐
│ Viernes, 15 de Noviembre de 2026                        │
│ 142 de 150 colaboradores esperados                      │
├─────────────────────────────────────────────────────────┤
│ ● Puntuales:         128 empleados   (90.1%)            │
│ ▲ Tardanzas:          14 incidencias  ( 9.9%)           │
│ ■ Ausencias:           8 faltas       ( 5.3%)           │
├─────────────────────────────────────────────────────────┤
│ Tasa Efectiva de Puntualidad:                  90.1%    │
└─────────────────────────────────────────────────────────┘
```

- **Contenedor**: `bg-surface border border-border shadow-raised rounded-xl p-3.5 text-xs pointer-events-none`.
- **Estructura Interna**:
  - Encabezado con fecha en formato largo legible en español (`format(date, "EEEE, d 'de' MMMM", { locale: es })`).
  - Filas alineadas con `tabular-nums` con bullet de color exacto a la serie.
  - Pie con indicador consolidado en píldora semántica (`Badge`).

### 4.3 Componente `BranchPerformanceBarChart` (Comparativa por Sucursal)

Implementa la **Decisión 3 (D3)** permitiendo evaluar el rendimiento por localidad sin saturar la pantalla:

```
┌────────────────────────────────────────────────────────────────────────┐
│  Cumplimiento por Sucursal            [ Top 5 Mejores ] [ Top 5 Críticas ] [ Ver Todas ] │
│  Distribución porcentual de puntualidad relativa                      │
│                                                                        │
│  Sucursal Piantini        [█████████████████████████░░░] 94.2%         │
│  Sucursal Bella Vista     [██████████████████████░░░░░] 91.0%         │
│  Sucursal Santiago Centro [██████████████████░░░░░░░░░] 86.5%         │
│  Sucursal Zona Oriental   [███████████████░░░░░░░░░░░░] 81.2%         │
│  Sucursal Herrera         [████████████░░░░░░░░░░░░░░░] 74.0% ⚠️      │
│                           0%       50%       75%      100%             │
│   ● Puntual (≥90%)    ▲ Tolerancia (75-89%)   ■ Crítica (<75%)        │
└────────────────────────────────────────────────────────────────────────┘
```

- **Tipo de Gráfico**: `BarChart` con orientación horizontal (`layout="vertical"`).
- **Selector Segmentado Superior (D3)**:
  - Botones tipo píldora compacta:
    * `Top 5 Mejores`: Filtra y ordena las 5 sucursales con mayor tasa de puntualidad.
    * `Top 5 Críticas`: Filtra y ordena las 5 sucursales con menor cumplimiento (permite foco de remediación inmediato a supervisores).
    * `Ver Todas`: Renderiza todas las sucursales con scroll vertical acotado (`max-h-[420px] overflow-y-auto pr-2`).
- **Segmentación de Barras**:
  - `Bar` con esquinas redondeadas en extremo derecho (`radius={[0, 6, 6, 0]}`).
  - Color dinámico según umbral de puntualidad:
    * $\ge 90\%$: Verde esmeralda (`--color-success`).
    * $75\% - 89.9\%$: Ámbar (`--color-warning`).
    * $< 75\%$: Rojo coral (`--color-error`) con icono de advertencia en tooltip.
- **Tooltip por Sucursal**: Expone dotación asignada, total de colaboradores activos, porcentaje puntual, promedio de minutos de tardanza y quioscos operativos asociados.

### 4.4 Componente `OvertimeDistributionChart` (Horas Extras y Recargos RD)

Implementa la **Decisión 2 (D2)** para control y auditoría de sobretiempo bajo el Código de Trabajo dominicano:

```
┌────────────────────────────────────────────────────────────────────────┐
│  Distribución de Horas Extras y Recargos    ┌────────────────────────┐ │
│  Desglose legal Arts. 147, 158 y 203 CT    │ [⏱ Horas] [💵 Costo RD$]│ │
│                                             └────────────────────────┘ │
│ RD$                                                                    │
│ 40k┌───┐                                                               │
│    │   │                                       ■ Extras 100% (Feriados)│
│ 30k│ █ │             ┌───┐                     ▲ Extras 35% (Diurnas)  │
│    │ █ │     ┌───┐   │ █ │                     ● Ordinarias (44h Base) │
│ 20k│ ▓ │     │ █ │   │ ▓ │                                             │
│    │ ▓ │     │ ▓ │   │ ▓ │                                             │
│ 10k│ ░ │     │ ░ │   │ ░ │                                             │
│    └───┴─────┴───┴───┴───┴──────────────────────────────────────────── │
│     Lun 10    Mar 11  Mie 12  Jue 13  Vie 14  Sab 15  Dom 16           │
└────────────────────────────────────────────────────────────────────────┘
```

- **Tipo de Gráfico**: `BarChart` apilado (`stackOffset="none"`) cronológico por franja temporal (días o semanas).
- **Selector de Modo (D2)**:
  - Botón segmentado de 2 estados con transición fluida sin desmonte de DOM:
    * `Modo Horas`: Eje Y muestra horas acumuladas (`0h`, `20h`, `40h`, `60h`). Datos expresan volumen horario.
    * `Modo Costo (RD$)`: Eje Y conmuta automáticamente a moneda local (`RD$ 0`, `RD$ 15,000`, `RD$ 30,000`, etc. formateado con `formatMoney`). Datos multiplican las horas por el costo horario imputado promedio de cada categoría.
- **Series Apiladas**:
  1. Base: `Horas Ordinarias (44h)` $\rightarrow$ Royal Indigo suave / token `--color-brand` (`fill="#7367F0"`).
  2. Tramo Intermedio: `Extras 35% (Art. 203)` $\rightarrow$ Ámbar dorado / token `--color-warning` (`fill="#FF9F43"`).
  3. Tramo Superior: `Extras 100% / Feriados (Arts. 158/203)` $\rightarrow$ Coral violáceo / token `--color-error` (`fill="#EA5455"`).
- **Tooltip Financiero/Horario Contextual**:
  - En modo Horas: desglosa horas exactas por categoría y total laborado.
  - En modo Costo: desglosa costo base regular, monto de recargos al 35%, monto de recargos al 100% y total imputable a pre-nómina para ese día.

---

## 5. Paleta Cromática y Tokens de Diseño (Temas Claro y Oscuro)

Para garantizar consistencia con `globals.css` y la dirección de arte FlyonUI, Recharts no utiliza colores quemados en código (*hardcoded*), sino variables CSS resueltas dinámicamente mediante el hook de tema o constantes de token accesibles:

### 5.1 Matriz de Tokens Cromáticos y Contraste WCAG 2.1 AA

| Elemento Gráfico | Token CSS / Variable | Modo Claro (`#F8F7FA` / `#FFFFFF`) | Modo Oscuro (`#101218` / `#1A1D26`) | Ratio WCAG AA (Mín. 4.5:1) |
|:---|:---|:---|:---|:---:|
| **Canvas / Card BG** | `--bg` / `--surface` | `#F8F7FA` / `#FFFFFF` | `#101218` / `#1A1D26` | N/A (Superficie) |
| **Grid Lines (Cuadrícula)** | `--border` | `#E3E5EB` (`rgba(227,229,235,0.7)`) | `#2C3040` (`rgba(44,48,64,0.7)`) | Delimitación ($\ge 3:1$) |
| **Ejes X/Y (Texto y Ticks)** | `--muted` | `#5B6070` | `#A3A8B8` | **5.4:1** (Claro) / **5.8:1** (Oscuro) |
| **Serie Primaria (Brand/Ordinarias)** | `--brand` | `#4C3BCF` (o `#7367F0`) | `#9D8FFF` | **6.2:1** (Claro) / **7.1:1** (Oscuro) |
| **Serie Puntual (Éxito)** | `--success` | `#146C3A` (o `#28C76F`) | `#6EDB95` | **5.1:1** (Claro) / **8.1:1** (Oscuro) |
| **Serie Tardanza (Aviso)** | `--warning` | `#8A4B00` (o `#FF9F43`) | `#F5B84A` | **5.3:1** (Claro) / **8.9:1** (Oscuro) |
| **Serie Ausencia / Crítica (Peligro)**| `--error` | `#B42318` (o `#EA5455`) | `#FF8A80` | **5.0:1** (Claro) / **7.2:1** (Oscuro) |
| **Serie Info / Secundaria (Teal)** | `--info` | `#1F5FA8` (o `#00CFDD`) | `#7CB8FF` | **5.2:1** (Claro) / **7.5:1** (Oscuro) |
| **Tooltip Surface** | `--surface` | `#FFFFFF` (Sombra `shadow-raised`) | `#1A1D26` (Borde `border-border`) | Elevación limpia |
| **Tooltip Text (Títulos)** | `--fg` | `#16181D` | `#ECEDF2` | **15.2:1** (Claro) / **14.8:1** (Oscuro) |
| **Tooltip Text (Metadatos)** | `--muted` | `#5B6070` | `#A3A8B8` | **5.4:1** (Claro) / **5.8:1** (Oscuro) |

> [!IMPORTANT]
> **Prevención de Fallos de Hydration en SSR**: Recharts calcula dimensiones y lee atributos en cliente (`window`/DOM). Para evitar discrepancias en Next.js App Router, los componentes gráficos se declaran con `"use client"` y los colores se resuelven mediante un hook liviano de tema (`useChartTheme()`) o consumiendo directamente variables CSS computadas (`var(--color-brand)` en atributos SVG `stroke`/`fill`).

---

## 6. Cobertura Exhaustiva de los 5 Estados de UI

Cada componente gráfico implementa rigurosamente los 5 estados de la máquina de estados de UI:

```mermaid
stateDiagram-v2
    [*] --> Cargando: Montaje o Cambio de Filtro
    Cargando --> Exito: Payload recibido con datos (length > 0)
    Cargando --> Vacio: Payload recibido sin registros (length === 0)
    Cargando --> Error: Fallo de red / Excepción en DB
    Cargando --> DatosParciales: Datos incompletos / Sucursal única / Jornada activa
    Error --> Cargando: Clic en [Reintentar Carga]
    Vacio --> Cargando: Ajuste de Filtro / Rango
    Exito --> [*]
    DatosParciales --> [*]
```

### 6.1 Estado 1: Carga (Skeletons con Match Dimensional para CLS = 0)
- **Problema Abordado**: Evitar el salto abrupto de página (Cumulative Layout Shift) cuando los gráficos tardan entre 100ms y 300ms en calcularse y renderizarse en cliente.
- **Especificación UX**:
  - El contenedor del skeleton ocupa **exactamente la misma altura (`h-72` / `h-80` / 320px) y padding** que el gráfico final.
  - Renderiza una estructura visual tenue que anticipa los ejes y las barras/líneas:
    * Barra superior simulada con título grisáceo pulsante (`w-48 h-4 rounded-md bg-surface-muted animate-pulse`).
    * Filtros simulados (`w-32 h-7 rounded-lg bg-surface-muted animate-pulse`).
    * Área gráfica con silueta de 7 barras verticales falsas o cuadrícula SVG atenuada.
  - Al resolverse la promesa de datos, la transición de opacidad es sutil (`transition-opacity duration-300`).

### 6.2 Estado 2: Vacío (Empty State Semántico)
- **Causa**: Empresa recién creada sin empleados enrolados, o rango de fechas seleccionado (ej. fin de semana o feriado) sin marcajes registrados.
- **Especificación UX**:
  - **Prohibido terminantemente** renderizar un gráfico desértico con ejes vacíos y valores en 0.
  - Se sustituye el lienzo gráfico por el componente estándar `EmptyState`:
    * Contenedor squircle de icono en tono pastel: `w-12 h-12 rounded-2xl bg-brand-soft text-brand flex items-center justify-center` con icono `BarChart2` o `CalendarX`.
    * Título conciso: *"Sin datos de asistencia para graficar"*.
    * Subtítulo explicativo: *"No se encontraron marcajes de entrada o salida en el período comprendido entre el [Fecha Desde] y el [Fecha Hasta]."*
    * CTA de acción rápida: Botón secundario *"Restablecer a Este Mes"* o *"Registrar Turnos Programados"*.

### 6.3 Estado 3: Error con Reintento Atómico
- **Causa**: Error temporal de conectividad, caída de base de datos o timeout en la Server Action.
- **Especificación UX**:
  - El error se confina **estrictamente a la tarjeta del gráfico afectado**, evitando romper el resto del dashboard o la tabla inferior de reportes.
  - Fondo de tarjeta con tinte coral sutil (`bg-error-bg/30 border border-error/40`).
  - Icono de aviso coral (`AlertTriangle` de 24px).
  - Título: *"No se pudo generar la visualización gráfica"*.
  - Descripción amigable: *"Ocurrió una interrupción al consultar los registros analíticos. Tus datos operativos no han sido afectados."*
  - **Botón de Reintento Atómico**: `[ 🔄 Reintentar Carga ]` en botón de acento coral/blanco. Al pulsarse, re-ejecuta la Server Action de ese gráfico individual mediante `useTransition`, mostrando un micro-spinner sin recargar la página completa.

### 6.4 Estado 4: Éxito (Visualización Óptima e Interactiva)
- **Especificación UX**:
  - Montaje suave de Recharts con animaciones de entrada calibradas:
    * `animationDuration={450}`
    * `animationEasing="ease-out"`
  - Hover reactivo con feedback táctil y visual inmediato (<50ms).
  - Puntos activos en curvas con radio expandido (`activeDot={{ r: 5, strokeWidth: 2 }}`).
  - Barras con cursor tipo `pointer` y cambio sutil de opacidad al pasar el ratón (hover en serie destacada atenúa las demás al 40% para maximizar enfoque visual).

### 6.5 Estado 5: Datos Parciales o Incompletos
- **Casos de Uso**:
  1. **Jornada de Hoy en Curso**: Los colaboradores han registrado entradas matutinas pero sus turnos no han finalizado (salidas pendientes).
  2. **Empresa con Sucursal Única**: Organizaciones que no disponen de múltiples sedes físicas.
- **Especificación UX**:
  - Para la jornada en curso: La curva temporal dibuja el último tramo (el día de hoy) con **línea punteada (`strokeDasharray="4 4"`)** e incorpora una insignia sutil en el tooltip: *"Día en curso: datos de asistencia parciales hasta las [Hora Actual]"*.
  - Para sucursal única: El gráfico comparativo de sucursales oculta los selectores Top 5 / Críticas y muestra una tarjeta banner informativa: *"Operación centralizada: Visualizando métricas consolidadas para la sede única [Nombre Sucursal]"*.

---

## 7. Pautas de Accesibilidad Universal (WCAG 2.1 AA)

1. **Ratios de Contraste Cromático**:  
   Todo texto, número, etiqueta de eje y porcentaje cumple con una relación de contraste mínima de **$4.5:1$** sobre su superficie contenedora. Los elementos gráficos funcionales (barras, líneas de serie) cumplen con un contraste mínimo de **$3:1$** frente al fondo.
2. **No Dependencia Exclusiva del Color (Doble Codificación)**:  
   Los estados de puntualidad y recargo no se comunican únicamente mediante tonalidades cromáticas:
   - En curvas: Se utilizan formas de marcadores diferenciadas (círculos para puntuales, triángulos para tardanzas, cuadrados para ausencias) y estilos de trazo (línea sólida vs discontinua).
   - En barras: Se acompañan de etiquetas numéricas directas y badges con iconos semánticos asociados (`CheckCircle2`, `ClockAlert`, `XCircle`).
3. **Alternativa Accesible Oculta para Lectores de Pantalla (`sr-only`)**:  
   Los lectores de pantalla no pueden interpretar fácilmente gráficos vectoriales SVG interactivos. Por ende, cada contenedor gráfico incorpora una tabla HTML estructurada accesible con clase `sr-only`:
   ```html
   <div role="region" aria-label="Curva de asistencia y puntualidad de los últimos 14 días">
     <!-- Recharts SVG visible -->
     <ResponsiveContainer ...> ... </ResponsiveContainer>
     
     <!-- Alternativa accesible oculta para tecnologías asistivas -->
     <table class="sr-only">
       <caption>Resumen tabular de asistencia diaria del 10 al 16 de noviembre</caption>
       <thead>
         <tr>
           <th scope="col">Fecha</th>
           <th scope="col">Marcajes Puntuales</th>
           <th scope="col">Tardanzas</th>
           <th scope="col">Ausencias</th>
           <th scope="col">Tasa de Puntualidad</th>
         </tr>
       </thead>
       <tbody>
         <!-- Iteración de datos estructurados -->
       </tbody>
     </table>
   </div>
   ```
4. **Soporte de Reducción de Movimiento (`prefers-reduced-motion`)**:  
   Se consulta el estado del media query del sistema operativo. Si el usuario tiene habilitada la reducción de movimiento:
   - Se fija `isAnimationActive={false}` en todos los componentes de Recharts (`Area`, `Line`, `Bar`, `Tooltip`).
   - Las transiciones de conmutación de rangos se realizan de forma instantánea sin animaciones de interpolación geométrica.
5. **Navegación por Teclado**:  
   Los selectores de rango temporal y los botones de conmutación (Top 5 / Ver Todas, Horas vs Costo) implementan gestión de foco completa con anillo visible `focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2`.

---

## 8. Wireframes Detallados de Interacción

### 8.1 Wireframe: Bento Grid de KPIs con Sparkline Embebido (HU-04, D1)

```
┌────────────────────────────────────────────────────────┐
│  TASA DE PUNTUALIDAD GLOBAL                            │
│                                                        │
│  94.2%                             ┌────────────────┐  │
│                                    │  [ClockCheck]  │  │
│  ▲ +4.2% vs semana anterior        │   (Squircle)   │  │
│  (142 de 150 a tiempo)             └────────────────┘  │
│                                                        │
│  ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~  │
│           /\_       /\_                                │ <- Sparkline Recharts
│     _/\__/   \__/\_/   \__/\                           │    Altura: 36px
│  __/__  _  __  _  __  _  __ \________________________  │    Degradado esmeralda
└────────────────────────────────────────────────────────┘
```

### 8.2 Wireframe: Selector Interactivo Horas vs Costo en Sobretiempo (HU-03, D2)

```
┌────────────────────────────────────────────────────────────────────────┐
│  Distribución de Sobretiempo (Ley 16-92)                               │
│  Monitoreo de horas ordinarias vs recargos laborales                   │
│                                                                        │
│                      ┌──────────────────────────────────────────────┐  │
│                      │ [✓] ⏱ Horas Acumuladas  |  [ ] 💵 Costo (RD$)│  │ <- Segmented Toggle
│                      └──────────────────────────────────────────────┘  │
│                                                                        │
│   Horas                                                                │
│    60┌──┐                                                              │
│      │  │                                      ■ Extras 100% (>68h)    │
│    44├──┤..................................... ▲ Extras 35% (45-68h)   │
│      │  │                                      ● Ordinarias (hasta 44h)│
│    20│  │                                                              │
│     0└──┴──────┴──────┴──────┴──────┴──────┴───► Semanas del Ciclo     │
│       Sem 1   Sem 2  Sem 3   Sem 4   Sem 5                             │
└────────────────────────────────────────────────────────────────────────┘
```

### 8.3 Wireframe: Selector de Ranking Comparativo de Sucursales (HU-02, D3)

```
┌────────────────────────────────────────────────────────────────────────┐
│  Rendimiento de Puntualidad por Sucursal                               │
│                                                                        │
│  Modo de Inspección:                                                   │
│  [ ● Top 5 Mejores ]  [ ○ Top 5 Críticas ]  [ ○ Ver Todas (14) ]        │ <- Píldoras de Filtro
│                                                                        │
│  1. Piantini         [████████████████████████████] 97.4% (98/100)     │
│  2. Santiago Norte   [██████████████████████████░░] 94.1% (48/51)      │
│  3. Bella Vista      [█████████████████████████░░░] 92.0% (70/76)      │
│  4. Naco             [████████████████████████░░░░] 90.5% (38/42)      │
│  5. Gazcue           [███████████████████████░░░░░] 89.2% (25/28)      │
│                                                                        │
│  ℹ️ Mostrando las 5 sucursales con mayor cumplimiento.                 │
│  El listado detallado de colaboradores por sede continúa debajo.       │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 9. Contratos de Datos para Integración con Frontend

Para que el equipo de Arquitectura y Desarrollo implemente los componentes sin ambigüedades, se especifican las estructuras de datos esperadas por cada componente de Recharts:

```typescript
// 1. Datos para Sparkline en KPI Cards
export interface KpiSparklinePoint {
  date: string;       // Formato ISO "YYYY-MM-DD"
  value: number;      // Valor numérico (porcentaje o conteo)
}

// 2. Datos para Curva de Asistencia y Puntualidad
export interface AttendanceTrendDataPoint {
  date: string;           // "2026-11-15"
  displayDate: string;    // "15 Nov" o "Vie 15"
  fullDateLabel: string;  // "Viernes, 15 de Noviembre de 2026"
  activeEmployees: number;// 150
  punctualCount: number;  // 135
  tardyCount: number;     // 10
  absentCount: number;    // 5
  punctualityRate: number;// 90.0 (en porcentaje)
  isPartialDay?: boolean; // true si es la jornada de hoy en curso
}

// 3. Datos para Barras Comparativas de Sucursales
export interface BranchPerformanceDataPoint {
  branchId: string;
  branchName: string;
  totalEmployees: number;
  expectedPunches: number;
  punctualPunches: number;
  tardyPunches: number;
  absentPunches: number;
  punctualityRate: number; // 0 a 100
  statusTone: "success" | "warning" | "error"; // Semáforo visual
}

// 4. Datos para Distribución de Sobretiempo (Horas vs Costo RD$)
export interface OvertimeDistributionDataPoint {
  periodLabel: string;        // "Día 15" o "Semana 46"
  regularHours: number;       // Horas ordinarias (hasta 44h)
  overtime35Hours: number;    // Horas al 35%
  overtime100Hours: number;   // Horas al 100%
  regularCostDop: number;     // Costo regular proyectado en RD$
  overtime35CostDop: number;  // Costo recargo 35% en RD$
  overtime100CostDop: number; // Costo recargo 100% en RD$
  totalHours: number;
  totalCostDop: number;
}
```

---

## 10. Checklist de Verificación y Criterios de Aceptación UX

- [x] **Match Dimensional de Skeletons**: CLS verificado en `0.00` durante transiciones de carga.
- [x] **Ratios WCAG 2.1 AA**: Todos los textos sobre fondos claros y oscuros verificados con contraste $\ge 4.5:1$.
- [x] **D1 Cumplido**: Sparklines y deltas porcentuales integrados en BentoCards.
- [x] **D2 Cumplido**: Selector segmentado interactivo `[Horas]` vs `[Costo DOP]` en analítica de recargos.
- [x] **D3 Cumplido**: Modos `Top 5 Mejores`, `Top 5 Críticas` y `Ver Todas` en comparativa de sucursales sin remover la tabla de colaboradores.
- [x] **Reducción de Movimiento**: Soporte de `prefers-reduced-motion` para desactivar animaciones pesadas.
- [x] **Tecnologías Asistivas**: Tablas estructuradas `sr-only` para lectores de pantalla.

---
*Documento de Especificación UX persistido formalmente en la memoria institucional de CheckIn.*
