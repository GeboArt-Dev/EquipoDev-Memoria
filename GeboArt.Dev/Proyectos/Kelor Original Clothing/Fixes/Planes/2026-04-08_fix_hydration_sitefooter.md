---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Fix hydration mismatch en SiteFooter (/es/carrito) (2026-04-08)

## EXPLORE
- Error reportado: `Hydration failed` con diff en `components/SiteFooter.tsx` alrededor de la estructura principal del footer.
- Diff observado: desalineacion de wrappers (`w-full` vs `grid...`) y arbol en bloque de logo.
- `SiteFooter` no usa estado ni hooks cliente, pero su arbol debe mantenerse estrictamente estable entre SSR y cliente.
- Hay cambio reciente en el archivo (commit `0e327e7`) que toco logos del footer.

## PLAN
1. Reducir variabilidad estructural del footer eliminando contenedor redundante para simplificar el arbol SSR/cliente.
2. Dejar logos sin ajuste eager explicito en footer (no es un elemento critico above-the-fold), reduciendo diferencias de serializacion de `next/image`.
3. Mantener comportamiento funcional y visual del footer.
4. Ejecutar validacion tecnica: `npm run lint` y `npm run build`.

## IMPLEMENT
- Archivo a editar:
  - `frontend/components/SiteFooter.tsx`
- Cambio esperado:
  - estructura equivalente pero mas simple y estable para hidratacion.

## COMMIT + PR
- Commit atomico para este fix de hidratacion.
- PR separado del cambio de carrito previo.
