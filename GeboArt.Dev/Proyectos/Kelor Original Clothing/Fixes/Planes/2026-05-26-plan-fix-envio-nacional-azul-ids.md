---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan detallado - ENVIO NACIONAL Azul con PROVINCIA_ID/TERMINAL_ID

Fecha: 2026-05-26
Modo: EXPLORE + PLAN (sin cambios de implementacion)

## 1) Hallazgo validado (causa)

1. `frontend/components/cart/CartCheckoutView.tsx` arma `confirmPayload` con `PROVINCIA`, `TERMINAL`, `PUNTO_ENTREGA`, `DIRECCION`, pero no incluye `PROVINCIA_ID` ni `TERMINAL_ID`.
2. `frontend/src/services/api.ts` en `paymentsApi.confirmarPagoAzul(...)` no define ni reenvia `PROVINCIA_ID`/`TERMINAL_ID` en el body.
3. `backend/CapaPresentacionTienda/Controllers/CarritoController.cs` (`AzulPagoConfirmarRequest`) tampoco tiene `PROVINCIA_ID`/`TERMINAL_ID`.
4. En materializacion (`AZUL_PAGO_CONFIRMAR_WEB`), la ruta de ENVIOS resuelve provincia/banco desde texto (`request.PROVINCIA`, `request.PUNTO_ENTREGA`, `request.TERMINAL`) via `ResolveProvinciaIdForPedidos` y `ResolveBancoIdForPedidos`.
5. Aunque `AZUL_PAGO_PREPARAR_WEB` guarda IDs en `Pago_Intent_Web`, al confirmar no se usan como fuente prioritaria/canonica para materializar.

Resultado: desalineacion de contrato entre prepare y confirm. El flujo puede fallar con mensajes como provincia/terminal no recibido o provincia no resolvio a CODIGO_ID valido.

## 2) Objetivo de correccion (NO FALLBACK)

1. Hacer canonico en confirm ENVIOS el uso de IDs (`PROVINCIA_ID`, `TERMINAL_ID`) ya capturados en checkout/prepare.
2. Evitar conversion por descripcion cuando el ID existe.
3. Mantener la politica SIN FALLBACK para ENVIOS: si faltan IDs validos, abortar con mensaje claro.

## 3) Implementacion propuesta (minima)

1. Frontend contrato confirm:
- Agregar `PROVINCIA_ID` y `TERMINAL_ID` a `confirmPayload` en `CartCheckoutView.tsx`.
- Agregar esos campos al tipo y body de `paymentsApi.confirmarPagoAzul(...)` en `frontend/src/services/api.ts`.

2. Backend request confirm:
- Agregar `PROVINCIA_ID` y `TERMINAL_ID` en `AzulPagoConfirmarRequest`.

3. Backend materializacion ENVIOS:
- Priorizar IDs para construir `Pedidos.PROVINCIA_ID` y `Pedidos.BANCO_ID`.
- Si `PROVINCIA_ID` no es numerico/valido => error directo (sin fallback por texto).
- Resolver `BANCO_ID` desde `TERMINAL_ID` (o mapa canonico actual) y validar.
- Solo usar texto (`PROVINCIA/TERMINAL`) para campos descriptivos/recibo, no para decision critica del ID.

4. Pago intent como respaldo de consistencia:
- Si request no trae IDs y existe `Pago_Intent_Web` con IDs, usar esos IDs como fuente controlada (misma transaccion de checkout).
- Si tampoco hay IDs en intent => abortar ENVIOS con error claro.

## 4) Validaciones

1. Caso feliz ENVIOS + Azul:
- Prepare con `PROVINCIA_ID/TERMINAL_ID`.
- Confirm materializa `PEDIDOS_WEB` con `PROVINCIA_ID` correcto y `BANCO_ID` consistente con terminal.

2. Caso invalido:
- Confirm sin IDs ni intent valido => respuesta negativa explicita, no inserta pedido.

3. No regresion:
- DELIVERY/RECOGIDA no cambian comportamiento.
- COD ENVIOS sigue funcionando.

## 5) Documentacion

1. Actualizar `frontend/README.TECNICO.md` y `backend/README.TECNICO.md` con:
- causa raiz,
- contrato confirmado de campos,
- regla estricta ENVIOS SIN FALLBACK.

## 6) Entrega

1. Implementar cambios.
2. Ejecutar pruebas puntuales del flujo.
3. Mostrar diff/resumen.
4. Commit solo tras confirmacion del usuario.
