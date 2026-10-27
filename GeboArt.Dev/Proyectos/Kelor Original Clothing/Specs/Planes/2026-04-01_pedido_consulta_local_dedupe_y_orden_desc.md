---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Pedido Consulta Local: desduplicado y orden descendente

## Objetivo
En el board `Local y Retiro en tienda`:
1. Eliminar filas duplicadas del mismo pedido.
2. Ordenar siempre por `CODIGO_ID` descendente (mas reciente primero).

## EXPLORE
1. Revisar endpoint `PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB` en la rama `TIPO == 0`.
2. Confirmar estructura de `Pedidos` (`CODIGO_ID` int, `CODIGO` string).

## PLAN
1. Crear helper backend para desduplicar por `CODIGO` (case-insensitive), conservando la fila mas reciente (`max CODIGO_ID`).
2. Ordenar la lista final en descendente por `CODIGO_ID`.
3. Aplicar helper al resultado del board local.

## IMPLEMENT
1. Editar `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`.
2. Integrar helper en el flujo `TIPO==0`.

## COMMIT + PR
1. Commit en rama actual con fix de orden/dedupe.
2. Push para actualizar PR abierto.
