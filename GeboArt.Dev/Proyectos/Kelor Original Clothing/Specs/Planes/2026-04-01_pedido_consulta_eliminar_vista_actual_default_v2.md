---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Pedido Consulta sin vista Actual

## Objetivo
Eliminar la vista "Actual" en `/Pedidos/Pedido_Consulta` y dejar "Nueva V2" como experiencia predeterminada y unica.

## EXPLORE
1. Revisar composicion de `Pedido_Consulta.cshtml`.
2. Revisar selector UI en `_PedidoConsultaHeaderSwitch.cshtml`.
3. Revisar logica de resolucion de UI en `PedidosController`.

## PLAN
1. Renderizar solo `_PedidoConsultaV2` en la vista principal.
2. Remover el switch visual y script de cambio de UI desde la pagina.
3. Forzar `new` en backend para cookies/parametros legacy.

## IMPLEMENT
1. Editar:
- `backend/CapaPresentacionAdmin/Views/Pedidos/Pedido_Consulta.cshtml`
- `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`
2. Mantener compatibilidad:
- `PEDIDOS_CONSULTA_UI_SET` persistira siempre `new`.

## COMMIT + PR
1. Commit en rama actual con mensaje de eliminacion de vista Actual.
2. Push de rama.
3. Actualizar PR abierto con los cambios.
