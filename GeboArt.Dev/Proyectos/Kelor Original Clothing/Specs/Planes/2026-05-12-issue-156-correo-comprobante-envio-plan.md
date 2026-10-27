---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan issue 156 - Correo comprobante sin costo envio (WhatsApp Envio Nacional)

## Hallazgo validado
- `SendEmail_Envio_Facturado_Etapa_2` arma desglose con `ResolveEnvioEmailAmounts`.
- Si `CN_Factura_Envio.FACTURA_ENVIO_BUSCAR_WEB(codigoFactura)` no devuelve fila, el flujo cae a fallback y puede dejar `shipping=0` cuando `total==subtotal`.
- En flujo WhatsApp, ese lookup puede fallar por dependencias de joins del SP.

## Correccion
1. Endurecer `CD_Factura_Envio.FACTURA_ENVIO_BUSCAR_WEB`:
   - mantener lectura por SP como camino principal.
   - agregar fallback directo a tabla `FACTURA_ENVIO` (LEFT JOIN opcionales) cuando lista venga vacia.
2. Mantener salida compatible con mapeo actual (`SUBTOTAL`, `COSTO_ENVIO`, `TOTAL`, etc.).
3. Actualizar `backend/README.TECNICO.md` con entrada tecnica.

## Resultado esperado
- El correo `Comprobante de pago` en modalidad Envio Nacional via WhatsApp muestra `Costo de envio` real cuando la factura existe.
