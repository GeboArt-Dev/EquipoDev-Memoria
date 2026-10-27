---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan fix pedidos envios destino vacio (2026-05-06)

1. Confirmar flujo exacto de perdida
- Validado: `CartCheckoutView` no envia `PROVINCIA/TERMINAL/DIRECCION` en `confirmarPagoAzul`.
- Validado: `CarritoController.AZUL_PAGO_CONFIRMAR_WEB` en modo ENVIO sobrescribe `ordenFinal.DIRECCION` con datos del request aunque vengan vacios.

2. Implementar fix minimalista backend
- En `AZUL_PAGO_CONFIRMAR_WEB`, para ENVIO:
  - Mantener `ordenFinal.DIRECCION`/`ordenFinal.TERMINAL`/`ordenFinal.PROVINCIA` existentes si el request viene vacio.
  - Solo sobrescribir con request cuando haya valor util.
  - Reusar segmentos de direccion persistida para fallback (`Provincia`, `Terminal`, `Punto de entrega`, `Direccion`).

3. Validar
- Build del proyecto tocado (`backend/CapaPresentacionTienda`).
- Verificacion rapida por lectura de codigo de que el fallback evita guardar destino vacio.

4. Entrega
- Reportar causa raiz + archivos cambiados + resultado de validacion.
- Sin commit hasta confirmacion del usuario.
