---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan Detallado - Hotfix iPad `/Pedidos/Pedido_Registros`

Fecha: 2026-03-28  
Motivo: en iPad (1024px) se solapan/cortan acciones del bloque superior por mantener layout de escritorio.

## Hallazgo
- El breakpoint de una sola columna estaba en `<=991.98px`.
- En `1024px` la vista seguia en 2 columnas (main + resumen) y el header se mantenia en fila (`flex-lg-row`), reduciendo demasiado el ancho util.

## Implementacion
1. En `@@media (max-width: 1199.98px)`:
   - Forzar `pedido-modern-grid` a 1 columna.
   - Reordenar `main/aside` como flujo vertical.
   - Forzar `pedido-builder-top` en columna.
2. En el mismo breakpoint:
   - `pedido-header-actions-wrap` a 100%.
   - Botonera principal/secundaria a una columna.
   - Eliminar `min-width` de botones para evitar clipping.

## Verificacion esperada
- En iPad (1024x1366) no hay botones cortados.
- Resumen y bloque principal se muestran uno debajo del otro.
- No se rompe vista desktop grande (>1200px).
