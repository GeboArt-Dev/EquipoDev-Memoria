---
tags: [CheckIn, adr, ui-redesign, flyonui]
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-09
---

# ADR 016 - Rediseño Integral de Interfaz Gráfica y Dashboard Operativo Estilo FlyonUI

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Referencia de diseño visual: `FlyonUI Dashboard Template` (Referencia CEO `media_1794195391445_9961d905.png`)  
Documentación complementaria: [[GeboArt.Dev/Proyectos/CheckIn/Documentacion/ADR-Rediseño-UI-FlyonUI|ADR-Rediseño-UI-FlyonUI]]  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-09  
Autor: Arquitecto de Software TÊTE 360 (GeboArt.Dev)  

---

## 1. Diagnóstico Técnico y Análisis de Causa Raíz (RCA)

### 1.1 Declaración del Problema y Reclamo del Cliente
El cliente/CEO reporta:
> *"En las últimas 3 sesiones he estado intentando dar instrucciones al equipo para mejorar la interfaz gráfica de CHECK-IN y en los resultados no veo nada visualmente notable. Adjunto una imagen del estilo visual y estructura que espero que nuestro proyecto adopte adaptándola a su tipo e información."*

### 1.2 Hallazgos de la Auditoría Técnica (RCA)

| Eje Auditado | Diagnóstico en el Repositorio | Certeza |
|:---|:---|:---:|
| **Historial de Commits de las últimas 3 sesiones** | Los commits recientes (`7a5834b4`, `902c532a`, `7c76b1b4`, `05d6a637`) se concentraron en tareas de infraestructura, migración de docs a Obsidian, testing de idempotencia, reglas de validación biométrica facial (backend/hook aislado) y la pantalla `/pair` para quioscos. **Ningún commit intervino el shell administrativo (`/admin/layout.tsx`), la barra lateral, la barra superior ni el dashboard principal (`/admin/page.tsx`).** | `[Seguro]` |
| **Arquitectura de UI Actual** | El panel actual fue construido con un enfoque puramente utilitario y minimalista: tarjetas planas con bordes neutros (`border border-border bg-surface shadow-card`), sin sistema de elevación visual, sin jerarquía tipográfica enriquecida y sin paleta de acentos pasteles. | `[Seguro]` |
| **Motor de Visualización y Gráficos** | El componente de visualización `AttendanceChart` (`src/app/admin/dashboard/attendance-chart.tsx`) está implementado mediante simples etiquetas `<div>` con altura en porcentaje CSS inline (`style={{ height: ... }}`). **No existe ninguna biblioteca de gráficos instalada** (`package.json` carece de Recharts, Chart.js o ApexCharts), imposibilitando renderizar gráficos modernos como los de la referencia. | `[Seguro]` |
| **Estructura del Shell (Sidebar y Topbar)** | `Sidebar` (`sidebar.tsx`) es una columna plana de 240px (`w-60`) sin secciones categorizadas (`PAGES`, `GESTIÓN`, `REPORTES`), sin badges con contadores vivos y sin cápsulas de selección suave (`pill active`). La `Topbar` carece de buscador global flotante, selector de sucursal y campana de notificaciones con badges reactivos. | `[Seguro]` |
| **Purga y Versión de Tailwind CSS** | El proyecto opera sobre **Tailwind CSS v4** (`tailwindcss": "^4"`, `@tailwindcss/turbopack": "^4"`). Los tokens semánticos existen en `src/app/globals.css` (`--brand`, `--brand-soft`, `--bg`, etc.), pero no han sido extendidos para soportar la paleta de contenedores pasteles (`bg-brand/10`, `bg-emerald-500/10`, etc.) ni la curvatura de radio moderno (`rounded-2xl`). | `[Seguro]` |

---

## 2. Decisión Arquitectónica

Se aprueba la **adopción integral del sistema de diseño y layout modular inspirado en FlyonUI Dashboard Template**, adaptado a la semántica y flujo de negocio de CheckIn (Gestión de Asistencia, Turnos, Colaboradores y Nómina RD en Next.js 16 App Router).

### 2.1 Principios Rectores del Rediseño

1. **Adopción de Biblioteca de Visualización Moderna**: Incorporación de `recharts` (versión compatible con React 19 y Server Components mediante directiva `"use client"` aislada) para soportar gráficos de barras bicolores con esquinas redondeadas, medidores radiales / gauges de cumplimiento de turnos y mini sparklines en tarjetas KPI.
2. **Reestructuración del Shell Administrativo**:
   - **Sidebar Moderno FlyonUI (260px)**: Cabecera con logo y badge de versión, agrupaciones semánticas con títulos en mayúsculas pequeñas (`MONITOREO EN VIVO`, `GESTIÓN OPERATIVA`, `COLABORADORES Y EQUIPO`, `NÓMINA Y REPORTES`, `CONFIGURACIÓN`), estados activos con píldoras de fondo suave (`bg-brand-soft text-brand font-semibold rounded-xl`), y badges numéricos con acentos de color.
   - **Topbar Flotante con Estilo "Island"**: Barra superior moderna desacoplada con sombra suave, buscador global integrado con atajo de teclado (`⌘K`), selector de sucursal, reloj en vivo con huso de Santo Domingo (`America/Santo_Domingo`), alternador de tema suave, campana de alertas con dot animado y perfil de usuario con avatar y chip de rol.
3. **Rediseño del Dashboard con Sistema de Tarjetas Modulares (FlyonUI Cards)**:
   - **Fila 1: Tarjetas de Métricas Rápidas (6 KPIs con Contenedores Pasteles)**:
     1. *Presentes Ahora*: Icono esmeralda pastel, cifra grande, porcentaje del equipo activo y mini barra de progreso.
     2. *Tasa de Asistencia*: Medidor radial o mini gráfico de barras de llegadas por hora.
     3. *Marcajes por Revisar*: Icono ámbar pastel, contador de pendientes y alerta accionable.
     4. *Tardanzas del Día*: Icono fucsia/rojo pastel con minutos acumulados de retraso.
     5. *En Descanso / Almuerzo*: Icono azul pastel con colaboradores en pausa activa.
     6. *Terminales Kiosco Activas*: Icono violeta con estado de conectividad en sucursales.
   - **Fila 2: Analítica y Tendencias**:
     - *Gráfico de Barras Bicolor de Asistencia vs Tardanzas (14 días)*: Reemplazo definitivo de los divs CSS por un gráfico Recharts con barras dobles redondeadas (púrpura para asistencia regular y cian para incidencias/tardanzas) y tooltips interactivos con backdrop blur.
     - *Medidor Radial de Cumplimiento de Turnos (Shift Adherence Gauge)*: Donut semicircular con porcentaje de puntualidad del mes y comparativa con el período anterior.
   - **Fila 3: Operación en Vivo y Lista de Atención**:
     - *Tabla Moderna de Marcajes en Vivo*: Avatares con iniciales o fotografía, badges de tipo de marcaje (Entrada, Almuerzo, Salida) con esquinas redondeadas, indicador de verificación (Geocerca OK / Facial OK) y botón de acción rápida.
     - *Panel de Alertas y Marcajes Flagged*: Lista de atención con squircle icons de advertencia para aprobación con un clic.

---

## 3. Alternativas Evaluadas y Descartadas

| Alternativa | Evaluación Técnica | Decisión |
|:---|:---|:---:|
| **Opción 1: Instalar el paquete npm vanilla `flyonui` con su script JS global** | El paquete vanilla `flyonui` depende de scripts imperativos en el cliente (`HSStaticMethods.autoInit()`) similares a Preline UI. En Next.js 16 con React 19 y Server Actions / Streaming SSR, los inicializadores imperativos de DOM causan desincronización de hidratación (`hydration mismatch`), parpadeos visuales al navegar con `next/navigation` y fugas de memoria en SPA transitions [Seguro]. | **Descartada** |
| **Opción 2: Mantener el layout actual aplicando solo clases Tailwind aisladas** | Intentar "parchear" los componentes actuales sin introducir una arquitectura de layout FlyonUI, sin biblioteca de gráficos y sin categorizar el sidebar mantendría el aspecto plano, estático y tosco que motivó el reclamo del cliente [Seguro]. | **Descartada** |
| **Opción 3 (Elegida): Implementar componentes React 19 nativos con Tailwind CSS v4 siguiendo la especificación visual exacta de FlyonUI + Recharts** | Proporciona control total del bundle, cero deuda técnica de scripts imperativos externos, soporte nativo de Server Components con streaming suspense, compatibilidad total con tema claro/oscuro y fidelidad estética idéntica a la imagen de referencia. | **Aprobada** |

---

## 4. Contratos de Componentes y Arquitectura Frontend

### 4.1 Árbol de Componentes del Shell y Dashboard

```
src/app/admin/
├── layout.tsx                     # Shell unificado con background #f8f7fa (light) / #101218 (dark)
├── shell/
│   ├── sidebar.tsx                # Sidebar 260px con navegación por grupos semánticos y badges
│   ├── topbar.tsx                 # Topbar flotante moderna con buscador ⌘K, notificaciones y perfil
│   ├── mobile-nav.tsx             # Drawer lateral y barra inferior táctil optimizada
│   └── nav-group.tsx              # Componente de grupo con subtítulo y lista de módulos
└── dashboard/
    ├── kpi-stat-card.tsx          # Tarjeta KPI FlyonUI con squircle pastel, metric, trend badge y mini spark
    ├── attendance-bicolor-chart.tsx # Gráfico de barras dobles interactivo (Recharts)
    ├── adherence-gauge-card.tsx   # Medidor radial de cumplimiento y puntualidad mensual
    ├── live-punches-card.tsx      # Lista/tabla de marcajes en vivo con avatares y tabs de filtro
    └── quick-attention-card.tsx   # Tarjeta de alertas operativas (tardanzas, fuera de geocerca)
```

### 4.2 Especificación de Tokens y Utilidades Visuales

```css
/* Extensión de tokens en globals.css para la estética FlyonUI */
:root {
  --canvas-bg: #f8f7fa;
  --card-radius: 1rem;       /* 16px - rounded-2xl */
  --badge-radius: 9999px;    /* rounded-full */
  --shadow-flyon-sm: 0 2px 4px 0 rgba(16, 18, 24, 0.04);
  --shadow-flyon-card: 0 4px 18px 0 rgba(76, 59, 207, 0.06), 0 1px 3px 0 rgba(0, 0, 0, 0.04);
  
  /* Pasteles de acento para contenedores squircle */
  --pastel-brand: rgba(76, 59, 207, 0.1);
  --pastel-success: rgba(20, 108, 58, 0.1);
  --pastel-warning: rgba(245, 158, 11, 0.12);
  --pastel-danger: rgba(225, 29, 72, 0.1);
  --pastel-info: rgba(6, 182, 212, 0.1);
}
```

---

## 5. Plan de Implementación y Asignación de Roles

| Tarea | Rol Responsable | Artefactos / Archivos Involucrados |
|:---|:---:|:---|
| **Fase 1: Dependencias y Tokens** | `backend-dev` | Instalar `recharts` (o wrapper React 19). Configurar tokens semánticos en `globals.css` (sombras suaves, radios `rounded-2xl`, colores de acento pasteles). |
| **Fase 2: Shell Administrativo (Sidebar & Topbar)** | `frontend-dev` | Reescribir `Sidebar` con agrupación por módulos (`MONITOREO`, `OPERACIÓN`, `PERSONAL`, `NÓMINA`), badges activos e items estilo cápsula. Implementar `Topbar` flotante con buscador, notificaciones y perfil con avatar. |
| **Fase 3: Componentes de Métricas (Stat Cards)** | `frontend-dev` | Crear `KpiStatCard` con soporte para squircle icons con colores pasteles, tendencia con flechas de color (+/- %), y micro-gráficos. |
| **Fase 4: Gráficos Interactivos con Recharts** | `frontend-dev` | Implementar `AttendanceBicolorChart` (barras redondeadas duales asistencia vs anomalías) y `AdherenceGaugeCard` (gauge radial porcentual) con soporte completo de tema claro y oscuro. |
| **Fase 5: Tablas y Listas Modernas** | `frontend-dev` | Modernizar `LiveTable` y `AttentionList` integrando avatares con bordes de estado, badges tipo pill y tabs de filtrado con micro-interacciones suaves. |
| **Fase 6: Pruebas de Regresión y Accesibilidad** | `qa-engineer` | Pruebas de renderizado responsive (360px móvil a 1920px desktop), accesibilidad WCAG 2.1 AA (contraste en badges pasteles y textos alternativos en gráficos Recharts), y verificación de ausencia de hidratation warnings. |

---

## 6. Riesgos y Mitigaciones

1. **Riesgo: Incompatibilidad de Recharts con React 19 / SSR**:
   - *Mitigación*: Envolver todos los componentes de gráficos en componentes cliente (`"use client"`) con renderizado diferido o dinámico (`next/dynamic` con `ssr: false` o placeholder esqueleto de carga con dimensiones idénticas) para garantizar CLS = 0 y cero advertencias de hidratación.
2. **Riesgo: Sobrecarga visual o pérdida de densidad de datos**:
   - *Mitigación*: Mantener una escala de espaciado equilibrada (`p-5`, `gap-5`), tipografía tabular para números (`tabular-nums`) y diseño mobile-first responsivo que colapse elegantemente en pantallas móviles.

---

ADR listo para aprobación del dueño.
