---
tags: [CheckIn, fix]
proyecto: CheckIn
fecha: 2026-11-09
estado: APROBADO
---
# Fix — Tema Oscuro en App Shell y Dashboard (`/admin`)

- **Proyecto**: [[CheckIn]]
- **Certificación QA**: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Fix Tema Oscuro Dashboard|QA - Fix Tema Oscuro Dashboard]]
- **Veredicto Code Reviewer**: APROBADO / LISTO PARA MERGE (0 hallazgos bloqueantes)

## 1. Análisis de Causa Raíz (RCA)
En `src/app/admin/layout.tsx` el contenedor raíz utilizaba un fondo claro fijo (`bg-[#F8F7FA]`), y las tarjetas del Dashboard (`Greeting`, `KpiCard`, `AttendanceChart`, `AdherenceGaugeCard`, `LiveTable`, `AttentionList`) empleaban `bg-white`, colores SVG estáticos (`#DBDADE`, `#868393`) y etiquetas `text-[#7367F0]`. Al activar el tema oscuro (`data-theme="dark"`), las variables globales de tipografía cambiaban a tonos claros (`#ecedf2`), provocando texto claro sobre fondo blanco ilegible y un contraste inferior a 4.5:1.

## 2. Parche Mínimo Aplicado
- [`src/app/admin/layout.tsx`](file:///d:/GeboArt.Dev/CheckIn/src/app/admin/layout.tsx): Migrado el lienzo de `bg-[#F8F7FA]` al token semántico `bg-bg` (`#f8f7fa` en claro, `#101218` en oscuro).
- [`src/app/admin/page.tsx`](file:///d:/GeboArt.Dev/CheckIn/src/app/admin/page.tsx) y [`src/app/admin/dashboard/kpi-card.tsx`](file:///d:/GeboArt.Dev/CheckIn/src/app/admin/dashboard/kpi-card.tsx): Migrados contenedores de `bg-white` a `bg-surface` (`#ffffff` en claro, `#1a1d26` en oscuro) con `shadow-card` y esquemas semánticos adaptativos (`bg-success-bg text-success`, `bg-brand-soft text-brand`, etc.).
- [`src/app/admin/dashboard/attendance-chart.tsx`](file:///d:/GeboArt.Dev/CheckIn/src/app/admin/dashboard/attendance-chart.tsx) y [`src/app/admin/dashboard/adherence-gauge-card.tsx`](file:///d:/GeboArt.Dev/CheckIn/src/app/admin/dashboard/adherence-gauge-card.tsx): Grilla y ejes Recharts vinculados a `var(--border)` y `var(--muted)`, track en `var(--surface-muted)` y etiquetas migradas de `text-[#7367F0]` a `text-brand` (contraste ≥ 5.54:1 WCAG 2.1 AA).
- [`src/app/admin/dashboard/live-table.tsx`](file:///d:/GeboArt.Dev/CheckIn/src/app/admin/dashboard/live-table.tsx) y [`src/app/admin/dashboard/attention-list.tsx`](file:///d:/GeboArt.Dev/CheckIn/src/app/admin/dashboard/attention-list.tsx): Contenedores en `bg-surface` y elementos secundarios en `bg-surface-muted`.

## 3. Pruebas de Regresión y Verificación
- **Suite de regresión**: `tests/qa-dark-mode-theming.test.tsx` (7/7 tests en verde).
- **Suite global**: 103/103 archivos superados (1.595/1.595 tests en verde, 0 fallos).
