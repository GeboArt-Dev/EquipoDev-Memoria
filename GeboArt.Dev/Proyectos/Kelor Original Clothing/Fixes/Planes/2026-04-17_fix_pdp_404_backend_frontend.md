---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan de trabajo - 2026-04-17 - 404 al abrir producto

## Problema reportado
Al hacer clic en cualquier producto, la pagina de detalle responde 404.

## Diagnostico
- Frontend `app/[locale]/[slug]/[codigo]/page.tsx` hace `notFound()` cuando `getProductDetailData` detecta producto no disponible.
- En `src/services/product-detail.ts` la disponibilidad del detalle dependia de `stock` confiable; si faltaba, terminaba en 404.
- En backend (`CapaPresentacionTienda` + `CapaDatos`), el endpoint de detalle no propagaba de forma confiable `CANTIDAD/CANTIDAD_DISPONIBLE/ACTIVO` y el endpoint de colores forzaba `CANTIDAD=0` y `ACTIVO=false`.

## Plan de correccion
1. Frontend: tolerar stock no confiable en detalle (no 404 si no hay señal explicita de inactivo/sin inventario).
2. Frontend: normalizar lectura de stock para no confiar en `CANTIDAD=0` default cuando no hay inventario real.
3. Backend data layer: lectura segura de columnas opcionales y propagar `CANTIDAD/CANTIDAD_DISPONIBLE/ACTIVO` cuando existan.
4. Backend controller: incluir `CANTIDAD/CANTIDAD_DISPONIBLE/ACTIVO` en respuesta de `TIENDA_PRODUCTO_BUSCAR_WEB`.
5. Validar build frontend y build backend (hasta donde permita entorno local).

## Resultado esperado
- El detalle de producto deja de caer en 404 para productos validos.
- La disponibilidad se basa en señales reales y no en defaults forzados.
