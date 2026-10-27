---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix checkout Azul confirm provincia (sin fallback)

## Objetivo
Garantizar que el retorno de Azul en flujo CONTINUAR POR LA WEB > ENVIO NACIONAL envíe provincia/terminal/dirección en confirmación para permitir materialización estricta en backend.

## Pasos
1. Extender contrato `paymentsApi.confirmarPagoAzul` para aceptar y enviar `PROVINCIA`, `TERMINAL`, `PUNTO_ENTREGA`, `DIRECCION`.
2. Incluir esos campos en `confirmPayload` dentro de `CartCheckoutView.tsx` usando el payload ya capturado en checkout.
3. Mantener backend sin cambios (validación estricta existente).
4. Actualizar `frontend/README.TECNICO.md` con causa raíz, ajuste y resultado esperado.
5. Validación rápida por inspección de referencias (`rg`) para asegurar que confirm usa campos de ubicación.
