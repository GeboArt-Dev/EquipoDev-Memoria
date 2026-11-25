---
tags: [AgendySuite, fix]
---
# Fix - Flag precio abierto en productos y servicios (2026-11-25)

Proyecto: [[Proyectos/AgendySuite/Inicio]]. Autorizado por el dueño sin ADR (dev + reviewer).

- Columna `PR001.PR01_PRECIOABIERTO BOOLEAN NOT NULL DEFAULT FALSE` (bootstrap + migración `20261125_productos_precio_abierto.sql`).
- Producto expone `precio_abierto` (bool) en crear/editar/listar (`/api/productos`).
- Cotizaciones y facturas (crear/editar): si la línea referencia un producto con precio abierto, `precio_unitario` debe ser finito y >= 0; si no, 400. Flag inactivo: sin cambios. No se tocó el cálculo de montos/ITBIS.
- Tests: `backend/internal/handlers/precio_abierto_test.go`.
- Limitación: `precio_unitario` es float64, omitido == 0 (se acepta 0).
