---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Issue #54 Criterios de recuperacion por modalidad

## Objetivo
Ajustar las restricciones de recuperacion para que:
- El bloqueo por pago aplicado solo afecte pedidos `LOCAL`.
- `ENVIOS` / `DELIVERY` / `DELIVERY_PAGADA` se bloqueen solo cuando ya tienen delivery asignado.
- `RECOGIDA` se bloquee cuando ya fue entregada.

## EXPLORE
1. Revisar validaciones backend en `CD_Pedidos` para recuperacion (`PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`).
2. Revisar marcado de bloqueos en listado admin (`PedidosController`).
3. Revisar validaciones preventivas en frontend (`pedido-registros.flujo.js`).

## PLAN
1. Backend:
- En `CD_Pedidos`, condicionar `PedidoFacturaCobradaBloqueaRecuperacion` a tipo `LOCAL`.
- En `CD_Pedidos`, condicionar `PedidoEstaAsignadoAMensajero` a tipos de envio/delivery.
- Agregar validacion para `RECOGIDA` entregada (consulta a `FACTURA_RECOGIDA_LOCAL.RECIBIDA` / estado entregado).
- Integrar la nueva validacion en `PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`.

2. Controller (flags para UI):
- En `PedidosController`, hacer que `BLOQUEADO_COBRADO` solo se calcule para `LOCAL`.

3. Frontend:
- En `pedido-registros.flujo.js`, aplicar bloqueo por cobrado solo a `LOCAL`.
- Ajustar mensaje preventivo para reflejar "factura local ya fue cobrada".

## IMPLEMENT
1. Editar:
- `backend/CapaDatos/CD_Pedidos.cs`
- `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`
- `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.flujo.js`
2. Validar compilacion de proyectos disponibles.

## COMMIT + PR
1. Commit con mensaje enfocado en issue #54.
2. Push y PR enlazando `Closes #54`.
