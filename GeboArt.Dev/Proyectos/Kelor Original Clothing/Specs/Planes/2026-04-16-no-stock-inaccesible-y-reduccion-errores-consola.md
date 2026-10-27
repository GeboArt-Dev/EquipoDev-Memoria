---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# No stock inaccesible + reduccion de ruido en consola

Fecha: 2026-04-16
Proyecto: `D:\GeboArt.Dev\kelororiginalclothing.com\frontend`

## 1. EXPLORE

- Se confirmo que `card/summary` devuelve `404` cuando el producto no esta disponible.
- La regla de negocio de disponibilidad ya existe (`isVisibleProduct`: requiere `stock > 0` y activo).
- En `home.ts`, el bloque de `overlapPromoProducts` podia incorporar productos no visibles en un flujo de fallback.
- En cliente, los codigos no disponibles no se cacheaban de forma negativa, provocando reintentos repetidos.

## 2. PLAN

1. Forzar filtro de disponibilidad en `resolveOverlapPromoProducts`.
2. Mantener producto no accesible, pero responder `200` controlado para `card/summary` cuando no disponible.
3. Implementar negative-cache en cliente para no repetir llamadas de resumen a codigos no disponibles.

## 3. IMPLEMENT

- `home.ts`:
  - En `resolveOverlapPromoProducts`, el fallback por detalle ahora filtra con `isVisibleProduct`.
  - Se evita agregar a `ordered` cualquier producto no visible.
- `app/api/public/card/summary/route.ts`:
  - Cuando el producto no esta disponible mantiene `ok: false`, pero responde `200` con `status: "unavailable"` y `cache-control: no-store`.
  - La regla de no accesibilidad no cambia: el detalle sigue rechazando no disponibles.
- `product-detail-summary-client.ts`:
  - Se agrego negative-cache para codigos no disponibles (`SUMMARY_UNAVAILABLE_TTL_MS = 5 min`).
  - Se cachean respuestas `404` o `status: "unavailable"` para evitar reintentos repetidos.
  - Se limpia la cache negativa cuando llega un resumen valido.
- Validacion:
  - `npm run build` OK.
