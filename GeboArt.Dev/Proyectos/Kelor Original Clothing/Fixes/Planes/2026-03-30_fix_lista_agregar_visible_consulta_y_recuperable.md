---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Fix AGREGAR: visible en Pedido Consulta y recuperable desde Lista

## Contexto
Se detecta inconsistencia:
- En `/Pedidos/Pedido_Registros > Lista de Pedidos` el pedido aparece `ESTADO=AGREGAR`.
- En `/Pedidos/Pedido_Consulta` board `AGREGAR` no aparece.
- Ademas, desde Lista se bloqueaba recuperar/editar pedidos en estado `AGREGAR`.

## EXPLORE
1. Revisar bloqueo de recuperacion en `pedido-registros.flujo.js`.
2. Revisar filtro del board `AGREGAR` en `PedidosController.PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB`.

## PLAN
1. Permitir recuperar desde lista pedidos en estado `AGREGAR`.
2. Corregir el predicado `IsPedidoAgregarRecuperadoFinalizado` para incluir:
   - `ESTADO_ID = 4`, o
   - `ESTADO = AGREGAR`,
   manteniendo compatibilidad con `FINALIZADO`.
3. Verificar diff y subir commit a PR activa.

## IMPLEMENT
- `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.flujo.js`
- `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`

## COMMIT + PR
- Commit en rama `fix/mejoras-correccion-errores`.
- Push y actualizacion de PR #47.
