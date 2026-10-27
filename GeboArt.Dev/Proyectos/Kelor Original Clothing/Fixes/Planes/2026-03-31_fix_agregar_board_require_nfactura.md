---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-31 - AGREGAR board requiere NFACTURA

## Contexto
Se requiere que los pedidos que califican para board `AGREGAR` solo aparezcan si tienen `NFACTURA` asignado.

## EXPLORE
1. Verificar filtro actual `IsPedidoAgregarRecuperadoFinalizado`.
2. Confirmar mapeo de `NFACTURA` en `MapPedidoConsulta`.

## PLAN
1. Incluir `NFACTURA` en `MapPedidoConsulta`.
2. Agregar condición `NFACTURA` no vacía en `IsPedidoAgregarRecuperadoFinalizado`.
3. Mantener reglas de tipo ya definidas (excluir LOCAL; incluir DELIVERY_PAGADA).

## IMPLEMENT
- Cambio puntual en `CapaPresentacionAdmin/Controllers/PedidosController.cs`.
