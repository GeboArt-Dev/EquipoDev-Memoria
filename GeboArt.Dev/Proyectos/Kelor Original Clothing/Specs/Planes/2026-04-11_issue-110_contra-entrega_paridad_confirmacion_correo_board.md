---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Issue 110 - Paridad Contra Entrega (confirmacion, correo, board)

## Objetivo
Cerrar la brecha funcional de `Pago contra entrega` para que siga la misma experiencia observable que tarjeta en:
1. Vista de confirmacion de pedido en checkout.
2. Correo al cliente con detalle de productos.
3. Visibilidad del pedido en `Backend > Pedidos Consulta` (board correspondiente).

## Enfoque minimalista
- Reutilizar piezas existentes de `CarritoController` para materializacion admin y recibo.
- Evitar crear nuevos procesos paralelos innecesarios.
- Cambiar solo el flujo de contra entrega de delivery; no tocar flujos de tarjeta ni WhatsApp.

## EXPLORE (sin cambios)
- Confirmado: `Tienda/TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` inserta orden tienda pero no completa pipeline de materializacion/recibo.
- Confirmado: `Carrito/AZUL_PAGO_CONFIRMAR_WEB` si ejecuta:
  - materializacion a `PEDIDOS_WEB` + detalle `PEDIDOS_CARRITO_WEB` + continuidad de estado,
  - enlace carrito-pedido,
  - armado de `paymentReceipt`,
  - correo de comprobante con detalle.
- Confirmado frontend: en COD se consume `tiendaApi.insertarOrdenDelivery` y solo muestra notice; no setea `paymentReceipt` ni `paymentReturnState`.

## PLAN de implementación
1. Backend: agregar endpoint en `CarritoController` para confirmar orden contra entrega (`DELIVERY`) usando el mismo pipeline de materializacion/recibo/email del flujo robusto.
2. Backend: devolver `paymentReceipt` consistente para que frontend renderice vista de confirmacion.
3. Frontend: redirigir llamada COD al nuevo endpoint (sin afectar tarjeta).
4. Frontend: en éxito COD, poblar `paymentReceipt` + `paymentReturnState="approved"` para mostrar la vista de pedido.
5. Verificación local:
   - build backend,
   - build frontend,
   - revisión estática de payload/response en puntos clave.
6. Commit(s) y push en rama de issue; actualizar PR correspondiente.

## Riesgos y mitigación
- Riesgo: duplicidad de pedido por reintentos del cliente.
  - Mitigación: lock global existente + búsqueda/reutilización por vínculo de carrito cuando exista.
- Riesgo: falta de items por discrepancia de código cliente/cart.
  - Mitigación: sincronización de carrito CT->cliente real antes de insertar y fallback de lectura de items.

## Resultado esperado
- Al completar contra entrega:
  - se muestra vista de confirmación con detalle,
  - llega correo con items y montos,
  - pedido aparece en board admin correspondiente.
