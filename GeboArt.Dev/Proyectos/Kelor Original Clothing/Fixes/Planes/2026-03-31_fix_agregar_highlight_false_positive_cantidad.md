---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-31 - Fix AGREGAR: falso positivo en "Cantidad anterior"

## Contexto
En `Pedido Consulta V2 -> AGREGAR`, se resaltan como modificados ítems no modificados cuando `CANTIDAD_VIEJA` llega en `0`.

## EXPLORE
1. Revisar lógica de resaltado en `pedido-consulta.v2.detail.js`.
2. Confirmar regla actual: `D == 0 || CANTIDAD_VIEJA != CANTIDAD`.

## PLAN
1. Centralizar cálculo de cambio por ítem:
   - Nuevo por estado: `D == 0`.
   - Cambio de cantidad válido: solo cuando `CANTIDAD_VIEJA > 0` y `CANTIDAD_VIEJA != CANTIDAD`.
2. Usar esa regla tanto para borde amarillo como para el texto `Cantidad anterior`.
3. Evitar mostrar `Cantidad anterior: 0 -> ...` salvo cuando el ítem realmente es nuevo.

## IMPLEMENT
- Ajuste puntual en `pedido-consulta.v2.detail.js`.

## COMMIT + PR
- Commit en rama activa y actualización de PR abierto.
