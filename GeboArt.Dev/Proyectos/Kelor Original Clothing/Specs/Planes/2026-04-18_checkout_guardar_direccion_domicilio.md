---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan de trabajo - Checkout guarda direccion domicilio

Fecha: 2026-04-18
Caso: Guardar direccion de ENTREGA A DOMICILIO desde checkout para sugerirla en futuros checkouts.

## EXPLORE (completado)
- El checkout ya consulta direcciones guardadas (`clienteApi.fetchDireccionesTienda`) y sugiere predeterminada por modalidad.
- El modal `Datos de entrega` permite editar zona/destino/direccion, pero no persiste cambios en libreta de direcciones.
- Ya existe endpoint BFF reutilizable para guardar/modificar direccion: `POST /api/account/client/addresses`.
- Perfil Mi cuenta ya guarda direcciones con `clienteApi.guardarModificarDireccionTienda`.

## PLAN (minimalista)
1. Reutilizar contrato existente de guardado de direccion (sin crear nuevos endpoints).
2. Implementar en checkout una funcion unica para persistir direccion del modal (crear/modificar).
3. Auto-guardar solo cuando:
   - usuario autenticado,
   - modalidad `ENTREGA_A_DOMICILIO`,
   - no hay direcciones guardadas para esa modalidad,
   - datos del modal completos,
   - al proceder a pago.
4. Agregar guardado opcional manual en modal `Datos de entrega` (boton Guardar direccion).
5. Refrescar lista local de direcciones tras guardar para que quede sugerida en el siguiente checkout.
6. Mantener alcance acotado a frontend checkout (sin tocar backend legacy ni SP).

## IMPLEMENT (completado)
- Archivo principal: `frontend/components/cart/CartCheckoutView.tsx`.
- Agregar estados UX de guardado (saving/feedback) y etiquetas i18n minimas.
- Integrar guardado automatico y manual usando `clienteApi.guardarModificarDireccionTienda`.

## Validacion (completado)
- `npm run lint` OK.
- `npm run build` OK.

## COMMIT / PR (pendiente)
- Commit unico, mensaje enfocado al caso.
- Push rama `fix/checkout-guardar-direccion-domicilio`.
- Crear PR con evidencia funcional y riesgos.
