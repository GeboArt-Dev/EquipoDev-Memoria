---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Permitir recuperar pedido LOCAL facturado

## Objetivo
Permitir recuperar (editar/continuar) pedidos `LOCAL` aunque tengan `NFACTURA`.

## EXPLORE
1. Revisar flujo de recuperacion desde `Pedido_Registros`.
2. Identificar validacion que bloquea local facturado.

## PLAN
1. Quitar la restriccion `PedidoEsLocalFacturadoNoEditable` en capa de datos.
2. Mantener el resto del flujo de cambio de estado/edicion sin fallback.

## IMPLEMENT
1. Editar `backend/CapaDatos/CD_Pedidos.cs`:
- `PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`
- `PEDIDOS_PEDIDO_VER_MODIFICAR_WEB`
- `PEDIDOS_PEDIDO_MODIFICAR_LOCAL_WEB`
2. Eliminar helper privado de bloqueo y constante asociada.

## COMMIT + PR
1. Commit en rama actual.
2. Push para actualizar PR abierto.
