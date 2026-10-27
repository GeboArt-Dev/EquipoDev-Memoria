---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Plan - Checkout Mobile Item Card Space

## Objective
Use the horizontal space beside the product image in mobile checkout item cards to display item details instead of stacking them below.

## Scope
- Frontend only.
- File: `frontend/components/cart/CartCheckoutView.tsx`.
- Keep desktop/tablet behavior unchanged.

## Implementation steps
1. Update the item card grid base layout to 2 columns on mobile (`image + info`).
2. Keep existing responsive breakpoints (`sm`, `md`) and current desktop right column behavior.
3. Ensure quantity/price/remove block stays below content on mobile by spanning full card width.
4. Verify no logic changes in quantity/remove actions.
5. Update `frontend/README.TECNICO.md` with a new technical entry (newest-first).

## Validation
- Visual check in mobile viewport: image left, item info right.
- Visual check in desktop viewport: no regressions.
- Optional lint run (known repo-level lint debt may fail for unrelated reasons).
