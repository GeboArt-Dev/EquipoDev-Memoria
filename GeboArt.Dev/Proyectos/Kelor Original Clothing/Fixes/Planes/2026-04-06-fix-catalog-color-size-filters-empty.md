---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Task Plan: Fix missing Color/Size filters in /catalogo

## Problem
Color and Size filters are not visible in catalog UI.

## Root-cause hypothesis
Catalog products mapped from backend models may not include `COLORES/TALLAS` fields consistently, but they do include `COLOR_ID` and `SIZE_ID`. Current mapper in `productService` does not reliably fallback to those fields, producing empty `colorOptions/sizeOptions`.

## Minimal fix
1. Extend `CatalogModelItem` optional fields for color/size aliases.
2. In `mapCatalogModelToHomeProduct`, merge options from:
   - COLORES/COLOR/COLOR_NOMBRE/COLOR_ID for colors
   - TALLAS/SIZES/SIZE_OPTIONS/TALLAS_DISPONIBLES/SIZE_ID for sizes
3. In `enrichCatalogProductMeta`, add same fallback while collecting sets.
4. Validate with lint.
