---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-04-11 - Fix materializacion COD delivery + visibilidad en Pedido_Consulta

## Contexto del incidente
- Checkout web (`Pago contra entrega`, modalidad `Delivery`) devolvia:
  - "La orden fue registrada, pero no se pudo materializar en PEDIDOS_WEB. El producto no cuenta con cantidad disponible".
- Efecto operativo:
  - la orden tienda se crea, pero la sincronizacion administrativa puede quedar incompleta,
  - pedidos frontend anteriores pueden no aparecer en boards esperados.

## Causa raiz
1. `TiendaController.TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` sincroniza detalle admin via `PEDIDOS_CARRITO_OPERACION_WEB`.
2. Ese SP opera con logica de inventario (descuento/validacion de disponibilidad).
3. En pedidos web ya aceptados, esa segunda validacion puede fallar por stock al momento de materializar, interrumpiendo el flujo.

## Implementacion
### A) Materializacion robusta COD (TiendaController)
- Se agrego detector `EsMensajeSinDisponibilidadInventario(...)`.
- Se agrego fallback `SincronizarPedidoCarritoAdminSinInventario(...)`:
  - inserta/actualiza lineas en `PEDIDOS_CARRITO_WEB` sin volver a tocar inventario,
  - preserva `CODIGO_R`, `CODIGO`, `DESCRIPCION`, `PRECIO`, `CANTIDAD`, `FECHA`, `HORA`.
- En el loop de sync:
  - si `PEDIDOS_CARRITO_OPERACION_WEB` falla por disponibilidad, se ejecuta fallback para la cantidad pendiente,
  - si fallback funciona, el pedido sigue su flujo y puede pasar a pendiente/board.

### B) Visibilidad de frontend en consulta (PedidosController)
- Para `TIPO==1`:
  - board interno web (`ESTADO==6`): concatena tambien `ESTADO==1` solo para origen frontend,
  - board envio/delivery (`ESTADO==2`): concatena `ESTADO==1` solo para origen frontend.
- Objetivo:
  - no perder pedidos frontend que quedaron en `INICIADO` por falla transitoria previa de materializacion.

## Resultado esperado
1. Nuevos COD delivery no deben caer en error de materializacion por disponibilidad duplicada.
2. Pedidos frontend (incluyendo casos iniciados por fallas previas) deben reflejarse en boards de `Pedido_Consulta`.
