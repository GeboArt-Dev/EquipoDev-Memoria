---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Task Plan: Catalog Filters (Price Range, Colors, Size)

## Objective
Enhance `/catalogo` frontend filtering with:
- Price range (based on lowest and highest values among available items)
- Color filter
- Size filter

## Explore findings
- `components/catalog/CatalogCollectionView.tsx` already has category/section filters and local color/size filtering.
- Existing color/size options are built from all products, not from the currently available subset.
- No explicit price range filter exists.

## Minimal implementation
1. Build a `baseAvailableProducts` list from current context (visibility + section + query + category).
2. Derive filter options from that base list:
   - unique colors
   - unique sizes
   - min/max price bounds
3. Add local state for selected price range and keep it synced with available bounds.
4. Apply filters in this order on base list:
   - color
   - size
   - price range
5. Keep UX simple:
   - dual range inputs for min and max price
   - labels with current formatted values
   - reset button restores defaults

## Validation
- Run `npm run lint` in `frontend`.
- Verify only intended file changed (plus existing unrelated local changes untouched).
