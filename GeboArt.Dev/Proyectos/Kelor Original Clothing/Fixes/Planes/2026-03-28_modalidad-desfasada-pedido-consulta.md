---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan: corregir modalidad desfasada entre Pedido_Registros y Pedido_Consulta

Fecha: 2026-03-28
Modulo afectado: `/Pedidos/Pedido_Registros` -> `/Pedidos/Pedido_Consulta`

## Problema
Al seleccionar una modalidad en `Pedido_Registros` y completar, en `Pedido_Consulta` el pedido puede aparecer con otro `TIPO_PEDIDO`.

## Hallazgos
1. En frontend (`pedido-registros.init.js`) la funcion `ResolverTipoInicioPedidoBorrador()` solo devolvia `RECOGIDA` o `LOCAL`, aunque el usuario hubiese seleccionado `ENVIOS`, `DELIVERY` o `DELIVERY_PAGADA`.
2. En flujo de completar (`pedido-registros.continuacion.js`) la decision operativa se apoyaba en `item.TIPO_PEDIDO` del registro persistido, que podia estar desfasado.
3. En backend (`CD_Pedidos.cs`) los metodos de continuar pedido no sincronizaban `TIPO_PEDIDO` antes de ejecutar sus SP de estado/totales.

## Estrategia de solucion
1. Corregir `ResolverTipoInicioPedidoBorrador()` para respetar la modalidad seleccionada (whitelist segura).
2. En `pedido-registros.continuacion.js`, usar la modalidad seleccionada en UI para decidir flujo de transferencia y no depender de un `TIPO_PEDIDO` posiblemente viejo.
3. Incluir `TIPO_PEDIDO` en el payload base de continuar pedido.
4. En `CD_Pedidos.cs`, sincronizar `TIPO_PEDIDO` en `PEDIDOS_WEB` (si viene valido) justo antes de ejecutar los SP de continuar pedido.

## Criterios de aceptacion
- Crear pedido en cualquier modalidad y completar: en `Pedido_Consulta` debe verse la misma modalidad elegida.
- El flujo de transferencia debe corresponder a la modalidad seleccionada.
- No romper flujos existentes de Local/Retiro/Envio/Delivery/Delivery pagada.

## Verificacion
- Compilar backend en Visual Studio (proyecto web .NET Framework).
- Prueba manual minima:
  1. Nuevo pedido -> elegir modalidad A -> completar.
  2. Validar en `Pedido_Consulta` que `TIPO_PEDIDO` = modalidad A.
  3. Repetir para dos modalidades adicionales (incluyendo `DELIVERY_PAGADA` si aplica).
