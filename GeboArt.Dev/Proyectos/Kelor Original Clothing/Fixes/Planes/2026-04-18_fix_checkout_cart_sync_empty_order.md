---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-04-18 fix checkout cart sync empty order

## Problema
El checkout del frontend muestra productos en pantalla, pero al confirmar la orden el backend responde que no puede procesarse un pedido sin productos.

## Hipotesis
El flujo de pago no garantiza que los items visibles en el carrito local ya esten sincronizados en el carrito backend que valida la orden.

## Objetivo
Evitar que el checkout intente confirmar un pedido cuando el backend aun no conoce los productos del carrito.

## Plan minimo
1. Reusar la sincronizacion existente del carrito antes de confirmar una orden.
2. Aplicar la misma defensa en los dos caminos de checkout: pago web y pedido por WhatsApp.
3. Verificar que el build del frontend siga limpio.

## Criterio de cierre
La orden debe avanzar con los items del carrito visibles, sin disparar el mensaje de carrito vacio cuando el estado local ya contiene productos.
