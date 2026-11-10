---
tags: [CheckIn, qa]
fecha: 2026-11-09
flujo: devfix
feature: Fix Tema Oscuro Dashboard
---

# QA - Fix Tema Oscuro Dashboard

Proyecto: [[CheckIn]] · Flujo `/devfix` · Bug: "Tema oscuro se ve raro: contenido principal del dashboard con fondo blanco y texto blanco ilegible".

## Alcance verificado
- Diff de `src/app/admin/layout.tsx`, `src/app/admin/page.tsx`, `src/app/admin/dashboard/{kpi-card,attendance-chart,adherence-gauge-card,live-table,attention-list}.tsx`, `README.md`, `tests/qa-dark-mode-theming.test.tsx`.
- Escaneo estático de colores fijos claros (`bg-white`, `bg-[#F8F7FA]`, `bg-[#E…/F…]`, `#fff/#ffffff`, `"white"`, paletas Tailwind fijas `bg-gray-50`, etc., `stroke/fill="#…"`) en `src/app/admin/**` y `src/components/**` (excluye `auth/`, que es un hero oscuro intencional).
- Contraste WCAG 2.1 AA de los tokens dark de `src/app/globals.css` y re-verificación de `BUG-01` en `adherence-gauge-card.tsx` y `attendance-chart.tsx`.

## Ejecución de suite
`npm test` (Vitest): **103 archivos / 1595 tests — 100 % OK, 0 fallos** (6,92 s).
- Suite específica del parche `tests/qa-dark-mode-theming.test.tsx`: 7/7 tests OK (incluye aserciones `not.toContain("text-[#7367F0]")`).
- Suite paralela `tests/regression-pair-lan-cta.test.ts`: 5/5 tests OK.

## Tabla de verificación

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| Dado tema oscuro, el lienzo del App Shell usa `--bg` (#101218) y no `#F8F7FA` | `qa-dark-mode-theming › AdminLayout utiliza bg-bg…` | OK |
| Tokens de lienzo/superficie definidos en claro, oscuro-sistema y oscuro-manual | `qa-dark-mode-theming › globals.css define tokens…` + `src/lib/ui/contrast.test.ts` | OK |
| KpiCard / Greeting / AttendanceChart / AdherenceGauge / LiveTable / AttentionList sin `bg-white`, con `bg-surface` + `shadow-card` | `qa-dark-mode-theming › Criterio 1` (5 casos SSR) | OK |
| Límite: ejes y grilla de Recharts siguen el tema (`var(--border)`, `var(--muted)`) | `qa-dark-mode-theming › AttendanceChart… variables CSS` | OK |
| Límite: track del gauge adaptativo (`var(--surface-muted)`) | `qa-dark-mode-theming › AdherenceGaugeCard…` | OK |
| Resto de pantallas `/admin/*` ADR 019 y componentes compartidos sin fondos fijos claros | Escaneo estático QA exhaustivo | OK |
| Todo texto del dashboard en dark cumple AA ≥ 4.5:1 (`text-brand` en reemplazo de `text-[#7367F0]`) | `qa-dark-mode-theming` + Cálculo de contraste QA | OK |

## Escaneo de pantallas `/admin/*` y componentes compartidos
| Ruta / componente | Hallazgo | Estado dark |
|---|---|---|
| asistencia, empleados, turnos, nomina (+`[id]`), sucursales, reportes, configuracion | Sin `bg-white`/hex claros; usan tokens semánticos adaptativos (`bg-bg`, `bg-surface`, `bg-surface-muted`) | OK |
| dispositivos `pair-qr-modal.tsx:226` | `bg-white` en contenedor del código QR | OK (intencional: el scanner óptico requiere contraste blanco perimetral) |
| configuracion `branding-tab.tsx:107` | `backgroundColor` = color de marca del cliente (preview dinámico) | OK (intencional) |
| `components/ui/*` (bento-card, dense-table, slide-drawer, skeleton-loaders, error-alert, dialog) | Solo tokens semánticos; overlays `bg-black/40` o `bg-black/50` | OK |
| `components/admin/command-palette`, `notifications-drawer`, shell `topbar`/`nav-item`/`bottom-nav` | Tokens semánticos; badges con acentos de estado | OK |
| `payslip-document.tsx:460` | `#ffffff !important` exclusivo en bloque `@media print` | OK (print) |

## Contraste WCAG 2.1 AA (tokens dark)
| Par de Tokens | Ratio de Contraste | Criterio WCAG AA (≥ 4.5:1) |
|---|---|---|
| fg / bg · surface · surface-muted | 16.01 · 14.40 · 12.74 | OK (Cumple AAA) |
| muted / bg · surface · surface-muted | 7.89 · 7.09 · 6.28 | OK (Cumple AA) |
| brand / surface · surface-muted · brand-soft | 6.26 · 5.54 · 5.63 | OK (Cumple AA) |
| brand-contrast / brand | 6.96 | OK (Cumple AA) |
| success/success-bg · warning/warning-bg · error/error-bg · info/info-bg | 8.36 · 7.81 · 6.91 · 7.34 | OK (Cumple AA) |
| border / surface (control no textual) | 1.29 | Decorativo / sustituido por `shadow-card` 1px |

## Bugs encontrados y resueltos

### BUG-01 (RESUELTO) — Valores en violeta fijo `#7367F0` sustituidos por `text-brand`
- **Ubicación**:
  1. `src/app/admin/dashboard/adherence-gauge-card.tsx:83`: sustituido `text-[#7367F0]` por `text-brand` (ratio 5.54:1 sobre `surface-muted` `#232733` en dark).
  2. `src/app/admin/dashboard/attendance-chart.tsx:111`: sustituido `text-[#7367F0]` por `text-brand` (ratio 6.26:1 sobre `surface` `#1a1d26` en dark).
- **Cobertura de regresión**: Aserciones `expect(chartSrc).not.toContain("text-[#7367F0]")` y `expect(gaugeSrc).not.toContain("text-[#7367F0]")` verificadas en `tests/qa-dark-mode-theming.test.tsx`.

## Veredicto final
**APROBADO** — El fallo de fondos blancos fijos en tema oscuro y el ajuste de contraste `BUG-01` (`text-brand` en `AdherenceGaugeCard` y `AttendanceChart`) están completamente resueltos y blindados con pruebas de regresión. Suite completa en verde (103 archivos / 1595 tests).
