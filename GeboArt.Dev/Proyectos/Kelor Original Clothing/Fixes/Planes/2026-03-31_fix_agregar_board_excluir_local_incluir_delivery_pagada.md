---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-31 - AGREGAR board: excluir LOCAL, incluir DELIVERY_PAGADA

## Contexto
Pedido `P49622` (`DELIVERY_PAGADA`, estado `AGREGAR`) no aparece en board AGREGAR.
Regla solicitada: `IsPedidoAgregarRecuperadoFinalizado` no debe considerar `LOCAL`; los demas tipos si.

## EXPLORE
1. Revisar filtro de `AGREGAR` en `PedidosController`.
2. Verificar tipos actualmente permitidos por `IsTipoPedidoAgregarRecuperado`.

## PLAN
1. Ajustar `IsTipoPedidoAgregarRecuperado`:
   - Excluir `LOCAL`.
   - Incluir `DELIVERY_PAGADA`.
   - Mantener `RECOGIDA`, `ENVIOS` y `DELIVERY`.
2. No tocar flujo de otros tableros.

## IMPLEMENT
- Cambio puntual en `CapaPresentacionAdmin/Controllers/PedidosController.cs`.

## COMMIT + PR
- Commit en rama actual y actualización de PR abierto.
