---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Lock temporal EN PROCESO desde Pedido Consulta V2

Fecha: 2026-04-01

## EXPLORE
- Revisar `pedido-consulta.v2.detail.js` para detectar donde se valida bloqueo por edicion en `Pedido_Registros`.
- Revisar `pedido-registros.flujo.js` y `pedido-registros.continuacion.js` para render de estado en:
  - `Lista de Pedidos`
  - `Historial de Pedidos`

## PLAN
- Mover la alerta de "pedido siendo modificado" al momento de abrir `FormModal_PENDIENTE_V2`.
- Crear lock temporal por pedido en `localStorage` al abrir `FormModal_PENDIENTE_V2`.
- Limpiar lock al cerrar modal y en `beforeunload`.
- Hacer que `Pedido_Registros` lea ese lock y muestre estado visual `EN PROCESO` mientras el modal siga abierto.
- Refrescar tablas de `Pedido_Registros` cuando cambie el lock (evento `storage`).

## IMPLEMENT
- Archivo: `Scripts/Pedidos/pedido-consulta.v2.detail.js`
  - Se agrega lock temporal `kelor.pedido.consulta.activo`.
  - Se valida bloqueo de edicion al abrir modal pendiente y se muestra alerta ahi.
  - Se deshabilita Facturar cuando aplica bloqueo.
  - Se limpia lock al cerrar modal y al salir de la pagina.
- Archivo: `Scripts/Pedidos/pedido-registros.flujo.js`
  - Se agrega lector de lock temporal desde Consulta.
  - Se agrega resolver de estado visual `EN PROCESO`.
  - `Lista de Pedidos` usa estado visual.
  - Se recargan tablas ante cambios de lock via `storage`.
- Archivo: `Scripts/Pedidos/pedido-registros.continuacion.js`
  - `Historial de Pedidos` usa estado visual con lock.
  - Se agrega color visual para `EN PROCESO`.

## COMMIT + PR
- Pendiente en esta iteracion.
