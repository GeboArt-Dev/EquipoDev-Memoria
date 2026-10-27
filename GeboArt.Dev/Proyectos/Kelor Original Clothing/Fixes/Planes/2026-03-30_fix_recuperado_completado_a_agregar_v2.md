---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Fix: recuperado+completado debe caer en AGREGAR (Pedido Consulta V2)

## Contexto
Pedidos recuperados (estado `INICIADO_PENDIENTE` / `ESTADO_ID=7`) al completar estan entrando al flujo de "iniciado", y luego no aparecen en el board `AGREGAR`.

## EXPLORE
1. Revisar la bifurcacion de flujo en `pedido-registros.continuacion.js`.
2. Confirmar como se decide el board AGREGAR en `PedidosController`.

## PLAN
1. Ajustar `ContinuacionPedidoUsaFlujoIniciado(item)` para que `ESTADO_ID=7` (recuperado) NO use flujo iniciado.
2. Permitir que recuperado+completado use flujo procesado y caiga en AGREGAR.
3. Mantener reglas para `1` y `8` (iniciado y borrador).
4. Validar sintaxis del JS y revisar diff.

## IMPLEMENT
- Archivo: `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.continuacion.js`

## COMMIT + PR
1. Commit en rama activa.
2. Push para actualizar PR #47.
