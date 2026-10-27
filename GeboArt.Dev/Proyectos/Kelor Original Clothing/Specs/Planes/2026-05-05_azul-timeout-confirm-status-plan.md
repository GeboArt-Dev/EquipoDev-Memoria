---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Robustecer timeout en confirmacion AZUL sin romper flujos existentes

## Objetivo
Evitar que un timeout de transporte en `payments/azul/confirm` se interprete como fallo cuando backend ya confirmo el pago y/o materializo el pedido.

## Alcance
- Backend tienda (`CarritoController`): exponer consulta de estado por `OrderNumber`/`CustomOrderId`/`IDEMPOTENCY_KEY`/`CLIENTE_ID`.
- Frontend BFF (`/api/payments/azul/status`): proxy seguro al endpoint legacy.
- Frontend servicios (`paymentsApi`): cliente para consulta de estado.
- Frontend checkout (`CartCheckoutView`): usar estado de confirmacion como primera recuperacion tras timeout y mantener fallback existente por orden.

## Criterios de no regresion
1. No cambiar flujo exitoso actual de `prepare` ni `confirm`.
2. No modificar semantica de validacion hash ni aprobacion AZUL en backend.
3. Cualquier timeout del frontend debe intentar resolver estado confirmado antes de marcar error al usuario.
4. Cambios encapsulados y sin afectar endpoints legacy no relacionados.

## Implementacion
1. Agregar en `CarritoController` una accion `AZUL_PAGO_ESTADO_WEB`:
   - Normalizar entradas y resolver `CLIENTE_ID` con misma logica segura.
   - Buscar `Pago_Intent_Web` por `OrderNumber`/`CustomOrderId`.
   - Si no aparece por esos campos, fallback por `IDEMPOTENCY_KEY` usando `TIENDA_ORDEN` mas reciente del cliente.
   - Responder JSON con `respuesta`, `confirmado`, `estado`, `materializado`, `orderNumber`, `idempotencyKey`, `mensaje`.
2. Crear route `frontend/app/api/payments/azul/status/route.ts`:
   - CSRF + rate limit + proxy a `Carrito/AZUL_PAGO_ESTADO_WEB`.
3. Extender `paymentsApi` con `consultarEstadoPagoAzul(...)`.
4. En `CartCheckoutView`:
   - Ante timeout en confirm, llamar `consultarEstadoPagoAzul` antes de `recoverReceiptAfterTimeout`.
   - Si `confirmado=true`, finalizar pago usando recibo backend (si llega) o fallback existente.

## Verificacion
- Build TypeScript frontend.
- Revisión estática de firmas y rutas.
- Validación de que fallback previo por `IDEMPOTENCY_KEY` siga activo si estado no se puede resolver.

## Riesgos y mitigaciones
- Riesgo: endpoint nuevo no encuentra intent por idempotency.
  - Mitigacion: conservar fallback actual por consulta de ordenes cliente.
- Riesgo: afectar latencia de checkout.
  - Mitigacion: status endpoint liviano y solo se invoca en timeout.
