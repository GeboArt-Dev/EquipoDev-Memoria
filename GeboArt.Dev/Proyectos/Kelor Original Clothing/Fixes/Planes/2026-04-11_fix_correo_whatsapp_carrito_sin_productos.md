---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-04-11 - Fix correo carrito WhatsApp sin productos

## EXPLORE
- El correo se genera en `ClienteController.TrySendWhatsappSharedCartEmail(...)` y toma productos desde `CN_Carrito.TIENDA_CARRITO_CLIENTE_TIENDA(codigoCarrito)`.
- Si backend no tiene filas para ese `CLIENTE_ID` (codigo CT), el correo muestra carrito vacio (`RD$0.00`).
- En frontend, el checkout WhatsApp depende de `flushCartBackendQueue()`, pero si hubo desalineacion local/backend (productos locales sin persistencia remota), el flujo continuaba y enviaba correo sin detalle real.

## PLAN
1. Antes de `registrarClienteWhatsappPedido`, verificar en frontend que backend tenga productos para el `activeCartCode`.
2. Si backend viene vacio y local tiene items, rehidratar backend con inserciones del snapshot local (codigo, precio, cantidad).
3. Revalidar backend luego de la rehidratacion.
4. Si sigue vacio, bloquear envio y mostrar feedback claro para reintento (evitar correo inconsistente).
5. Validar lint puntual del archivo modificado y build frontend.

## IMPLEMENT
- Archivo objetivo:
  - `frontend/components/cart/CartCheckoutView.tsx`
- Cambios:
  - helper local de sincronizacion previa de carrito para flujo WhatsApp.
  - uso del helper dentro de `onSubmitWhatsappFlow` antes de registrar contacto.

## COMMIT
- Commit en `frontend` solo con el archivo del fix.