---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Normalizar LOCAL/RECOGIDA de AGREGAR a PENDIENTE (sin factura)

## Objetivo
Evitar que pedidos `LOCAL/RECOGIDA` sin `NFACTURA` en estado `AGREGAR/FINALIZADO` queden fuera de `Pedido Consulta V2` y normalizarlos al board `Local y Retiro en tienda`.

## EXPLORE
1. Revisar endpoint `PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB`.
2. Revisar reglas de normalizacion y filtros por board.

## PLAN
1. Reusar normalizacion de estado en backend.
2. Para `TIPO=0` y `ESTADO=2`, incluir candidatos de estados 4 y 5.
3. Tras normalizar, filtrar solo pendientes/en proceso para board local.

## IMPLEMENT
1. Editar `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`.
2. Agregar helper para identificar estados pendientes del board local.
3. Ajustar rama `TIPO==0`.

## COMMIT + PR
1. Commit en rama actual con fix de normalizacion.
2. Push para actualizar PR activo.
