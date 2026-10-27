---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - ENVIO NACIONAL destino/terminal

## Objetivo
Corregir solo el flujo **CONTINUAR POR LA WEB > ENVIO NACIONAL** para:
1. Comprobante web: cambiar etiqueta visual de `SECTOR` a `DESTINO` y mostrar valor plano sin prefijos (`AZUA, CARIBE TOURS`).
2. Backend Imprimir Etiqueta Grande: garantizar que `Destino` y `Terminal` se resuelvan aunque vengan en snapshot `DIRECCION`.

## Alcance
- Frontend: `frontend/components/cart/CartCheckoutView.tsx`
- Backend admin print: `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v3.label-renderer.envios.js`
- Documentacion: `frontend/README.TECNICO.md`, `backend/README.TECNICO.md`

## Criterio minimalista
- Sin cambios de contratos, tablas ni rutas.
- Sin afectar DELIVERY ni RETIRO.
- Reusar helpers existentes (`normalizeText`, `resolveEnvioPartesFromDireccion` via factory context).

## Validacion
- Confirmar en codigo:
  - `ENVIO NACIONAL` en comprobante usa `DESTINO` + valor `provincia, terminal` sin `Provincia:`/`Punto de entrega:`.
  - etiqueta grande envios usa fallback desde `DIRECCION` para provincia/terminal.
