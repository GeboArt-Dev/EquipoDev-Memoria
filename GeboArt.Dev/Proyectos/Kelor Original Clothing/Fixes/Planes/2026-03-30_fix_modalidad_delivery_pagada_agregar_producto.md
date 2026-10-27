---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Fix modalidad DELIVERY_PAGADA en Pedido_Registros

## EXPLORE
- Se identifico el mensaje en `pedido-registros.catalogo.js` al fallar inicio de pedido en trabajo.
- Se revisaron funciones de modalidad en `ui/init/flujo/continuacion`.

## PLAN
1. Normalizar modalidad (incluyendo alias de texto) a valores canonicos (`DELIVERY`, `DELIVERY_PAGADA`, `ENVIOS`).
2. Aplicar normalizacion en los puntos criticos de Pedido_Registros (UI, inicio borrador, carga desde lista, continuacion, agregar).
3. Mejorar mensaje al agregar cuando la modalidad/origen es valida pero no se pudo iniciar el pedido en trabajo.
4. Validar sintaxis JS.
5. Commit + push en rama activa y actualizar PR.

## IMPLEMENT
- Se agrego `window.PedidoNormalizarTipoPedido`.
- Se aplico normalizacion en `pedido-registros.ui.js`, `pedido-registros.init.js`, `pedido-registros.flujo.js`, `pedido-registros.continuacion.js`, `pedido-registros.catalogo.js`.
- Se ajusto mensaje de bloqueo en agregar productos para diferenciar fallo de inicio de pedido vs falta de cliente/carrito.

## COMMIT + PR
- En ejecucion.
