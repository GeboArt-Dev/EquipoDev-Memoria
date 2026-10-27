---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Workplan - Fix orden descendente board local en cliente

## Objetivo
Garantizar que en Pedido Consulta V2 el orden visible respete `CODIGO_ID DESC` y no se degrade por parseo de fecha/hora en frontend.

## EXPLORE
1. Revisar `pedido-consulta.v2.tables.js` y funcion de ordenamiento.
2. Confirmar prioridad actual de timestamp vs codigo.

## PLAN
1. Cambiar el sort cliente para priorizar `CODIGO_ID` descendente.
2. Dejar fecha/hora como criterio secundario.
3. Mantener criterio final por `CODIGO`.

## IMPLEMENT
1. Editar `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v2.tables.js`.

## COMMIT + PR
1. Commit y push en rama actual para actualizar PR abierto.
