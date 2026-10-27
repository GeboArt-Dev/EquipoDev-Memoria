---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Backend Downtime Page Overrides

> **PROJECT:** Kelor
> **Generated:** 2026-10-19 11:57:58
> **Page Type:** Empty State

> ⚠️ **IMPORTANT:** Rules in this file **override** the Master file (`design-system/MASTER.md`).
> Only deviations from the Master are documented here. For all other rules, refer to the Master.

---

## Page-Specific Rules

### Layout Overrides

- **Max Width:** 1200px
- **Layout:** Responsive grid

### Spacing Overrides

- No overrides — use Master spacing

### Typography Overrides

- No overrides — use Master typography

### Color Overrides

- No overrides — use Master colors

### Component Overrides

- Avoid: Visual-only error indication
- Avoid: Show only a top-level error without identifying each invalid field
- Avoid: Replace inline errors with a visual-only summary or move focus on every blur

---

## Page-Specific Components

- No unique components for this page

---

## Recommendations

- Accessibility: Use aria-live or role=alert for errors
- Forms: Show a specific error below the input and reference it with aria-describedby
- Forms / Accessibility: Place it at the top of the form; move focus to its heading or container after failed submit; link each item to its invalid field; retain inline errors
