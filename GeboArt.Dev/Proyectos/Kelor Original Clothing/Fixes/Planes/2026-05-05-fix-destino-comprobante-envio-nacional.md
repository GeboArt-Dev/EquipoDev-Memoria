---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Fix destino en comprobante web (ENVIO_NACIONAL)

## Contexto
En checkout web, el comprobante de pago muestra `Destino: -` aunque el cliente selecciono destino/modalidad de envio.

## Hallazgo (explore)
- `CarritoController.BuildCheckoutDireccionSnapshot(...)` no agrega segmento `Destino:` cuando `TIPO_DIRECCION = ENVIO_NACIONAL`.
- `CarritoController.ResolveReceiptDestinationDisplay(...)` para `ENVIO_NACIONAL` no considera ni `Destino:` del snapshot ni el parametro `destino` como fallback.
- En `AZUL_PAGO_CONFIRMAR_WEB`, al construir `paymentReceipt.destination`, se invoca `ResolveReceiptDestinationDisplay(..., destino: string.Empty)`.

## Plan
1. Agregar `Destino: <valor>` al snapshot de direccion en `ENVIO_NACIONAL` cuando venga en request.
2. Ajustar `ResolveReceiptDestinationDisplay` para `ENVIO_NACIONAL`:
   - Priorizar segmento `Destino:` si existe.
   - Usar parametro `destino` como fallback.
   - Mantener fallback final a `direccion`.
3. Pasar destino real en llamadas de `ResolveReceiptDestinationDisplay` dentro de `AZUL_PAGO_CONFIRMAR_WEB` usando `ordenFinal.DESTINO` y fallback `request.DESTINO`.
4. Verificar compilacion puntual del backend.
