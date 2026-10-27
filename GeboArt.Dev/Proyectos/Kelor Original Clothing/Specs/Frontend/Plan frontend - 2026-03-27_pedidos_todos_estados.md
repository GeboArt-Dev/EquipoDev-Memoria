---
tags: [kelor, plan]
origen: "frontend/docs/plans/2026-03-27_pedidos_todos_estados.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Plan FrontEnd - `/pedidos` mostrar todos los pedidos con su estado

Fecha: 2026-03-27

## Objetivo
En una sesion iniciada, cuando el cliente entre a `/pedidos`, debe ver todos los pedidos realizados y el estado actual de cada uno de forma clara.

## Hallazgos (EXPLORE)
- La vista usa `AccountOrdersView`.
- La carga de datos se hace via `tiendaApi.fetchOrdenesCliente(clienteId)` hacia `Tienda/TIENDA_ORDEN_PEDIDO_CONSULTA_WEB`.
- No existe filtro de estado en la llamada del frontend.
- La normalizacion actual de estado solo contempla un subconjunto (0-3 y etiquetas legacy), por lo que estados operativos adicionales pueden verse incorrectos o poco claros.

## Implementacion propuesta
1. Tipado de datos
- Extender `TiendaOrdenPedido` para aceptar campos de estado opcionales adicionales (`ESTADO`, `ESTADO_NOMBRE`, `ESTADO_DESCRIPCION`) sin romper compatibilidad.

2. Normalizacion de estado en `AccountOrdersView`
- Reemplazar el mapeo actual por uno robusto con soporte para:
  - IDs operativos: `1 INICIADO`, `2 PENDIENTE`, `3 PROCESO`, `4 AGREGAR`, `5 FINALIZADO`, `6 ANULADO`, `7 INICIADO_PENDIENTE`, `8 BORRADOR`.
  - Equivalentes legacy conocidos (`EN PROCESO`, `COMPLETADO`, `CANCELADO`, etc.).
- Priorizar etiquetas legibles y localizadas (ES/EN).
- Si llega un estado no reconocido, mostrarlo en formato legible (sin forzar "En proceso" por defecto).

3. Regla funcional
- Mantener el comportamiento de listar todo lo recibido por API para el cliente autenticado.
- No introducir filtros de estado en frontend.

## Criterios de aceptacion
- En `/pedidos`, usuario autenticado visualiza todos sus pedidos devueltos por backend.
- Cada pedido muestra un estado entendible y consistente con el valor devuelto.
- Estados 1-8 se reflejan con etiqueta correcta.
- Sin regresiones en compilacion/lint del frontend.

## Validacion
- Ejecutar `npm run lint`.
- Ejecutar `npm run build` (si aplica en entorno local).

## Riesgos controlados
- Si backend agrega estados nuevos no mapeados, se mostraran en modo legible (fallback), evitando etiquetas incorrectas.

---
Proyecto: [[KOC]]
