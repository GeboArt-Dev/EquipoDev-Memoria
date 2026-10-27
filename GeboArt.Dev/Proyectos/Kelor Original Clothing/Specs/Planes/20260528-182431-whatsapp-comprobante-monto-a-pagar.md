---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Comprobante carrito WhatsApp: MONTO A PAGAR

1. Confirmar en codigo los puntos exactos donde aparece `MONTO PAGADO` en comprobante WhatsApp y correo de esa modalidad.
2. Frontend: crear etiqueta dedicada para comprobante WhatsApp (`whatsappReceiptAmount`) y usarla en la vista de `Comprobante de carrito WhatsApp`.
3. Backend: cambiar etiqueta de correo en modalidad ENVIOS facturado de `Monto pagado` a `Monto a pagar`.
4. Verificar con busqueda que no queden ocurrencias relevantes sin cambiar en esa modalidad.
5. Actualizar `README.TECNICO.md` en `frontend` y `backend` con entrada nueva (mas reciente arriba).
