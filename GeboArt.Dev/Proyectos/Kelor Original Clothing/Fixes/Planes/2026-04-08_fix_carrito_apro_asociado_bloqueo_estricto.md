---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Fix carrito APRO asociado sigue visible (2026-04-08)

## EXPLORE
- URL reportada: `/es/carrito?APRO=CT2607683`.
- `CartCheckoutView` bloquea solo con condicion estricta:
  - `response.disponible === false && codigoPedido no vacio`
- `SiteHeader` replica la misma regla para bloquear drawer/contador.
- Si el backend devuelve un caso parcial (por ejemplo vinculo presente pero bandera distinta), el frontend no bloquea.

## PLAN
1. Normalizar criterio de bloqueo en frontend:
- Bloquear cuando exista `codigoPedido` (vinculo detectado), o
- Bloquear cuando `disponible === false`.
2. Aplicar la misma logica en:
- `frontend/components/cart/CartCheckoutView.tsx`
- `frontend/components/SiteHeader.tsx`
3. Mantener mensajes por sesion ya implementados para caso bloqueado.
4. Ejecutar `npm run lint` y `npm run build` en frontend.

## IMPLEMENT
- Cambios minimos sin tocar backend ni contratos.

## COMMIT + PR
- Commit atomico con fix de bloqueo APRO asociado.
- PR independiente.
