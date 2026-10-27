---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan de trabajo - Duplicado de pedido en checkout web (COD)

Fecha: 2026-04-17
Incidente: En checkout web de entrega a domicilio se crean dos pedidos administrativos (ej. P49777 y P49778) con mismos datos y misma marca de tiempo.

## Objetivo
Evitar la doble creacion de pedidos en checkout con pago contra entrega manteniendo el flujo actual.

## Hipotesis validada en exploracion
1. El handler frontend `onProceedToPayment` permite carreras de doble click antes de que `paymentPreparing` cambie a `true`.
2. El backend `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` no corta reintentos cuando el `CARRITO_CODIGO` ya fue vinculado a un pedido finalizado.

## Cambios a implementar
1. Frontend
- Archivo: `frontend/components/cart/CartCheckoutView.tsx`
- Agregar guardia in-memory (ref) de "single-flight" para bloquear invocaciones concurrentes de `onProceedToPayment`.
- Liberar guardia en `finally` para no dejar el checkout bloqueado ante errores.

2. Backend
- Archivo: `backend/CapaPresentacionTienda/Controllers/TiendaController.cs`
- En `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB`, validar temprano si `CARRITO_CODIGO` ya esta vinculado a un pedido existente.
- Si ya existe vinculo, responder `respuesta = true` con `paymentReceipt` reutilizando el pedido existente y sin volver a insertar.

## Validacion
1. Compilar frontend (lint/build rapido segun disponibilidad).
2. Compilar backend (`dotnet build` de la solucion).
3. Revisar `git diff` para asegurar cambio minimo y enfocado.

## Commit y PR
1. Commit en frontend con mensaje enfocado en "single-flight checkout COD".
2. Commit en backend con mensaje enfocado en "idempotencia por carrito".
3. Crear PR(s) con resumen del bug, causa y fix.
