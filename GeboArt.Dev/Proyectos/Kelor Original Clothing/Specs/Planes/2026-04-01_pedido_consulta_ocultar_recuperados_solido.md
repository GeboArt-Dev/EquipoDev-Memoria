---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Opcion solida: ocultar pedidos recuperados en Pedido Consulta

Fecha: 2026-04-01
Proyecto: kelororiginalclothing.com/backend

## Objetivo
Cuando un pedido es recuperado desde `Pedidos/Pedido_Registros` y su estado pasa a `INICIADO_PENDIENTE (ESTADO_ID = 7)`, no debe aparecer en `Pedidos/Pedido_Consulta` hasta que vuelva al flujo operativo correspondiente.

## EXPLORE
1. Revisar controlador `PedidosController.PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB`.
2. Identificar inclusiones explicitas de `ESTADO_ID = 7`.
3. Verificar filtros de board Local/Retiro, Envio/Delivery y Agregar.

## PLAN
1. Quitar expansion de consulta que concatena estado 7 para Pedido Consulta.
2. Ajustar predicado `IsPedidoEstadoPendienteBoardLocal` para no tratar 7 como pendiente visible en Consulta.
3. Mantener sin cambios la logica de Pedido Registros (donde 7 sigue siendo valido para continuar recuperacion).
4. Validar compilacion y revisar diff final.

## IMPLEMENT
- Archivo objetivo: `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`
- Cambios puntuales:
  - `ConsultarPedidosPorEstadoExpandido`: eliminar `Concat(...ESTADO 7...)`.
  - `IsPedidoEstadoPendienteBoardLocal`: remover condicion `estadoId == "7"`.

## Validacion esperada
1. Recuperar pedido en Pedido Registros -> estado real pasa a 7.
2. En Pedido Consulta no debe verse en boards pendientes ni agregar por el solo hecho de estar recuperado.
3. Al completar nuevamente desde Pedido Registros, vuelve a su board correspondiente por flujo normal.

## Commit sugerido
`fix(pedidos-consulta): ocultar pedidos recuperados por estado 7 en vista v2`
