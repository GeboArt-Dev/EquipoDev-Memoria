---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-04-11 - Mejora flujo Completar por WhatsApp (sin paso duplicado)

## EXPLORE
- El flujo actual de checkout usa wizard con pasos `flow/auth/payment/share` en `frontend/components/cart/CartCheckoutView.tsx`.
- En canal WhatsApp, el usuario llena formulario en `flow`, pulsa `Continuar a compartir`, y luego debe pulsar de nuevo `Completar por WhatsApp` en `share`.
- Hay una regresion visual: al pasar a `share`, el bloque principal del formulario queda sin contenido (sensacion de colapso) y fuerza una segunda accion poco intuitiva.
- La validacion de cliente existente ya esta implementada en `onSubmitWhatsappFlow()`:
  - backend puede responder `REQUIERE_CLIENTE_EXISTENTE`.
  - se muestra aviso + checkbox (`whatsappShowExistingCustomer` / `whatsappExistingCustomer`).
  - al marcar checkbox, vuelve a habilitarse el submit.

## PLAN
1. Eliminar el paso redundante para WhatsApp a nivel de UX (no requerir transicion `flow -> share` para enviar).
2. Reusar el CTA principal del resumen como accion final de WhatsApp cuando el canal seleccionado sea `WHATSAPP`:
- mismo boton, misma posicion;
- habilitado solo cuando formulario este completo (`whatsappSubmitEnabled`).
3. Mantener la validacion de cliente existente en el mismo bloque sin colapsar pantalla:
- si backend exige confirmacion, mostrar aviso + checkbox en caliente;
- al marcar checkbox, reactivar CTA para reintentar envio.
4. Ajustar el wizard para WhatsApp con menor friccion (sin exponer paso `share` como etapa separada).
5. Verificar con `npm run lint` (frontend) para asegurar integridad de tipos y JSX.

## IMPLEMENT
- Archivo objetivo:
  - `frontend/components/cart/CartCheckoutView.tsx`
- Cambios esperados:
  - simplificar pasos visibles para WhatsApp;
  - convertir CTA primario del bloque `flow` en submit real de WhatsApp;
  - conservar mensajes dinamicos + checkbox de cliente existente.

## COMMIT
- Preparar commit en rama actual una vez validado lint/build.
- No incluir cambios en `backend/Database` ni en archivos fuera de scope.