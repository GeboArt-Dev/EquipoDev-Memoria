---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix checkout bloqueado por sincronizacion de carrito

Fecha: 2026-04-18
Proyecto: frontend
Archivo objetivo: components/cart/CartCheckoutView.tsx

## 1) EXPLORE (sin cambios)
- Mensaje localizado en `CartCheckoutView.tsx` (flujo WhatsApp y flujo Web checkout).
- El flujo de boton `COMPLETAR ORDEN` llama `ensureCheckoutCartItemsSynchronized(checkoutCartCode)`.
- Si esa funcion devuelve `false`, se hace `return` y se muestra: "No pudimos sincronizar los productos del carrito. Intenta de nuevo."
- La funcion de sincronizacion es de mejor esfuerzo pero actualmente se usa como bloqueo duro en checkout web.

## 2) CUESTIONAR REQUISITO
- Requisito implícito actual: "No permitir completar orden si no se confirma rehidratacion remota del carrito".
- Hallazgo: este requisito es demasiado estricto para el objetivo de checkout; puede fallar por condiciones transitorias aun cuando el usuario tiene carrito local valido.
- Decisión minimalista: eliminar el bloqueo duro en checkout web.

## 3) ELIMINAR PARTES O PROCESOS
- Quitar la compuerta que cancela `onProceedToPayment` cuando `ensureCheckoutCartItemsSynchronized` devuelve `false`.
- Mantener el resto del flujo de pago intacto.

## 4) OPTIMIZAR LO ESENCIAL
- Solo se toca el punto de fallo que bloquea orden.
- Sin refactors amplios ni cambios de API.

## 5) ACELERAR
- Menos pasos antes de pago (se elimina verificacion bloqueante).
- Menos friccion para usuario en checkout.

## 6) AUTOMATIZAR (al final)
- Validacion rapida con lint/tsc del archivo objetivo.
- Commit enfocado al fix.

## 7) Resultado esperado
- `COMPLETAR ORDEN` no se detiene por error transitorio de sincronizacion del carrito.
- Menos fallas y menos complejidad en la ruta critica de checkout.
