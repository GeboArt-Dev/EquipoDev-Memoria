---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan Detallado - Fix overlay de resumen en scroll (`/Pedidos/Pedido_Registros`)

Fecha: 2026-03-28

## Problema
- En anchos tipo tablet (una sola columna), el bloque "Resumen del pedido" queda fijo durante scroll y el contenido del catalogo pasa por debajo.

## Causa
- Combinacion de layout en columna unica + reglas `sticky` no suficientemente acotadas.

## Solucion
1. Hacer `pedido-modern-aside` estatico por defecto.
2. Activar `sticky` solo en escritorio amplio (`min-width: 1200px`).
3. En `max-width: 1199.98px`, forzar `position: static !important` tanto para `pedido-modern-aside` como para `pedido-state-sticky`.

## Resultado esperado
- En tablet/movil no hay superposicion del resumen sobre productos.
- En desktop amplio se mantiene experiencia sticky del panel lateral.
