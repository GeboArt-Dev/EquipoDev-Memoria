---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Pedido Consulta V2 pendiente_envio_nacional usa CELULAR

## EXPLORE
- Se reprodujo el escenario en `pedido-v2-view` (pendiente_envio_nacional).
- Error reportado: `Invalid column name 'TELEFONO'`.
- En V2 detail no se enviaba `CELULAR` en payload de facturacion.
- Persisten SP/objetos SQL legacy con `TELEFONO` para flujo de finalizacion desde consulta.

## PLAN
1. Actualizar payload V2 para enviar `CELULAR`.
2. Crear SQL de correccion para procedimientos objetivo de Pedido Consulta V2 (`TELEFONO -> CELULAR`).
3. Commit + push al PR.

## IMPLEMENT
- JS:
  - `CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v2.detail.js`
  - payload de facturacion ahora incluye `CELULAR`.
- SQL:
  - `Database/2026-03-30_fix_pedidos_consulta_facturar_celular.sql`
  - reescribe procedimientos objetivo usados en consulta/facturacion para usar `CELULAR` en `PEDIDOS_WEB` y `CLIENTE`.
  - valida precondiciones de esquema y falla explicitamente si quedan referencias `TELEFONO`.

## COMMIT + PR
- Commit: `b518912`
- Rama: `fix/mejoras-correccion-errores`
- PR actualizado: https://github.com/Kelor-Original-Clothing/backend/pull/45
