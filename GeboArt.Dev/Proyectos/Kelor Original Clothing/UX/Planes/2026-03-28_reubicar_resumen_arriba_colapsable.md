---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Plan Detallado - Reubicar resumen arriba manteniendo colapso

Fecha: 2026-03-28

## Objetivo
Mostrar el bloque **Resumen del pedido** arriba en vistas responsive, sin perder su estilo/comportamiento colapsable.

## Cambios
1. En `Pedido_Registros.cshtml`, breakpoint `max-width: 1399.98px`:
   - `pedido-modern-aside` pasa a `order: 1`
   - `pedido-modern-main` pasa a `order: 2`
   - ajuste de margenes para separacion correcta al estar arriba.
2. En `max-width: 991.98px`:
   - mantener el mismo orden (resumen arriba).

## Validacion esperada
- En tablet/mobile: resumen aparece primero y sigue colapsando.
- No se altera desktop amplio.
