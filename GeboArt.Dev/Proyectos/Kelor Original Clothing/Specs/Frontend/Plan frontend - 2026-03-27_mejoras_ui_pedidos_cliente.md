---
tags: [kelor, plan]
origen: "frontend/docs/plans/2026-03-27_mejoras_ui_pedidos_cliente.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Plan FrontEnd - Mejoras UI en /pedidos

Fecha: 2026-03-27

## Objetivo
Mejorar la experiencia de "Mis pedidos" con estados claros, acciones utiles y mejor adaptacion movil.

## Implementacion
1. Estado visual:
- Badge semantico por estado (finalizado, anulado, pendiente, proceso, borrador).

2. Acciones por pedido:
- `Ver detalle` / `Ocultar detalle` con carga de productos desde API.
- `Repetir pedido` (lleva al catalogo).
- `Imprimir`.

3. Filtro por estado:
- Chips de estado con contador y opcion `Todos`.

4. Responsive:
- Grid de resumen optimizado para movil y desktop.
- Panel de detalle por pedido con lista de items.

## Criterios de aceptacion
- Los pedidos pueden filtrarse por estado.
- Cada tarjeta muestra badge con estilo semantico.
- El detalle de un pedido se abre sin salir de la pagina.

---
Proyecto: [[KOC]]
