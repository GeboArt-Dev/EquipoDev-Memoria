---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Home Promociones Destacadas Marquee Editable

Fecha: 2026-04-06
Scope: backend + frontend

## Objetivo
Hacer que la seccion "Promociones destacadas" tenga comportamiento marquee y que su texto sea editable desde Admin > E-Commerce > Contenido.

## Implementacion
1. Backend Tienda: agregar endpoint publico `api/public/header-promo` (controller `Public`, action `HeaderPromo`) con datos por locale.
2. Backend Admin: agregar configuracion de contenido para promo marquee (ES/EN) con endpoints de consulta/guardado.
3. Admin UI: agregar panel en `Ecommerce_Contenido` para editar texto marquee por idioma.
4. Frontend servicio contenido: usar version token de `Public/ConfigVersion` para invalidar cache de header promo.
5. Frontend UI: en `SiteHeader`, convertir bloque promo a marquee en desktop y mobile.
6. Validar frontend (`npm run lint` + `npm run build`).

## Criterio de aceptacion
- "Promociones destacadas" se desplaza tipo marquee.
- El texto mostrado cambia al guardar en Admin > E-Commerce > Contenido.
- Fallback sigue funcionando si backend no responde.
