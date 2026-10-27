---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Pedido recuperado no debe caer en AGREGAR al completar

## EXPLORE
- Se reviso `pedido-registros.continuacion.js`.
- El flujo de completar usaba "iniciado" solo para `ESTADO_ID` 1 y 8.
- Pedidos recuperados (estado `INICIADO_PENDIENTE`, id 7) entraban al flujo "procesado", enviandolos a estado que termina en tablero AGREGAR.

## PLAN
1. Crear helper para determinar cuando un pedido debe usar flujo iniciado.
2. Incluir `ESTADO_ID = 7` (y estado textual equivalente) como flujo iniciado.
3. Reusar helper en `Continuar_Pedido` para evitar bifurcacion incorrecta.
4. Validar sintaxis del JS.
5. Commit + push para actualizar PR activo.

## IMPLEMENT
- Archivo: `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.continuacion.js`.
- Se agrego `ContinuacionPedidoUsaFlujoIniciado(item)`.
- Regla nueva de flujo iniciado:
  - `ESTADO_ID` en `1, 7, 8`, o
  - `ESTADO` en `INICIADO`, `INICIADO_PENDIENTE`, `BORRADOR`.
- Se reemplazo condicion hardcodeada en `Continuar_Pedido` para usar el helper.

## COMMIT + PR
- Commit: `d34a5c1`
- Rama: `fix/mejoras-correccion-errores`
- PR actualizado: https://github.com/Kelor-Original-Clothing/backend/pull/45
