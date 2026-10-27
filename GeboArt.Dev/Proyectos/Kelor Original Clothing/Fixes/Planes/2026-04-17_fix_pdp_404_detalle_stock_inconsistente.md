---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Fix PDP 404 por inconsistencia de stock en detalle

## Contexto
- Caso: `http://localhost:3000/es/producto/VECOMENE-L` devuelve 404.
- Evidencia:
  - `TIENDA_PRODUCTO_RECIENTES_WEB` y `TIENDA_PRODUCTOS_DESTACADOS_WEB` reportan `CANTIDAD=2`, `CANTIDAD_DISPONIBLE=2`.
  - `TIENDA_PRODUCTO_BUSCAR_WEB` reporta `CANTIDAD=0`, `CANTIDAD_DISPONIBLE=0`, `ACTIVO=false` para el mismo codigo.
- Efecto: frontend interpreta producto no disponible y ejecuta `notFound()`.

## Hipotesis
- El SP de detalle/colores no siempre expone columnas completas de stock/activo y el mapeo en backend cae en valores por defecto (`0`/`false`).

## Plan
1. Añadir helper en `CD_Tienda_Productos` para consultar snapshot de `PRODUCTO` por `CODIGO` (`CANTIDAD`, `ACTIVO`, `TIPO`, `MODELO`, `COLOR`, `SIZE`).
2. En `TIENDA_PRODUCTO_BUSCAR_WEB`:
   - detectar columnas faltantes (`ACTIVO`, `CANTIDAD`, `CANTIDAD_DISPONIBLE`, ids)
   - hidratar desde snapshot cuando falten.
3. En `TIENDA_PRODUCTO_COLORES_BUSCAR_WEB` aplicar la misma hidratacion.
4. Validar endpoints:
   - `/api/legacy/Productos/TIENDA_PRODUCTO_BUSCAR_WEB`
   - `/api/public/product-detail?locale=es&codigo=VECOMENE-L`
5. Commit + push + preparar nota de PR.

## Criterio de exito
- El detalle de `VECOMENE-L` deja de responder 404 por datos incompletos.
- Los campos de disponibilidad en detalle quedan consistentes con home para el mismo codigo.
