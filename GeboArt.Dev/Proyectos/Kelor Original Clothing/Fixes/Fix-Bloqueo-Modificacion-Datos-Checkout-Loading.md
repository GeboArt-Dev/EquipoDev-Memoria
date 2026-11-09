# Fix: Bloqueo de Modificación de Datos y Feedback Visual en Checkout durante Procesamiento Asíncrono

**Fecha:** 2026-11-09  
**Proyecto:** Kelor Original Clothing  
**Componente:** `frontend/components/cart/CartCheckoutView.tsx`  
**Pruebas:** `frontend/__tests__/components/CartCheckoutPriceGuard.test.tsx`  
**Estado:** Resuelto y Verificado en Verde (134 suites / 1000 tests)  

---

## 1. Contexto y Problema Reportado
El usuario reportó que durante el procesamiento de un pedido (por ejemplo, orden con Pago contra entrega "COD" con estado *"Registrando tu pedido contra entrega..."*, o pago con tarjeta, o envío por WhatsApp), la interfaz permitía al usuario seguir interactuando con controles críticos del carrito y checkout:
1. Los controles de cantidad (`+`, `-`) y el botón de eliminación (`Quitar` / icono de papelera) seguían activos.
2. Los selectores de modalidad de entrega, botones de canal (Web / WhatsApp) y campos de entrada de datos seguían interactivos.
3. El botón de confirmación/pago mostraba el texto pero carecía de loading spinner vectorial accesible (`SpinnerIcon`) integrado.
4. No existía un overlay visual accesible ni bloqueo general sobre la columna de artículos del carrito (`aria-busy="true"`), posibilitando reenvíos duplicados o cambios de estado con peticiones asíncronas en vuelo.

---

## 2. Causa Raíz
1. `paymentBusy` cubría únicamente el estado interno del botón de pago (`paymentPreparing || paymentConfirming || ...`), pero no se propagaba a los botones de incremento/decremento (`onDecrease`, `onIncrease`) ni a la eliminación de prendas (`onRemove`), los cuales solo dependían de `busyKey === item.key`.
2. Las opciones de canal (`WEB`, `WHATSAPP`), modalidades de entrega (`RetiroEnTienda`, `EnvioNacional`, `EntregaADomicilio`), selectores geográficos del formulario y botón de vaciar carrito (`onClearCart`) no contemplaban la condición de procesamiento de orden.
3. Múltiples retornos tempranos en `onProceedToPayment` omitían la limpieza explícita de `setPaymentPreparing(false)`, arriesgando bloqueos permanentes ante validaciones locales insatisfechas.

---

## 3. Solución Implementada

### A. Estado Unificado de Procesamiento (`isCheckoutProcessing`)
Se formalizó la bandera reactiva unificada:
```tsx
const isCheckoutProcessing =
  paymentBusy ||
  whatsappSubmitting ||
  checkoutAuthSubmitting ||
  checkoutAuthAdvisorSubmitting ||
  checkoutAuthLoginOtpResendSubmitting ||
  paymentNotice?.message === labels.paymentCodProcessing;
```

### B. Bloqueo Exhaustivo de Modificaciones
Se aplicó la condición `isCheckoutProcessing` a:
- Controles de cantidad de cada artículo (`-`, `+`) y botón de eliminación (`Quitar`).
- Bloqueo de navegación preventiva en enlaces de productos del carrito (`onClick={(e) => { if (isCheckoutProcessing) e.preventDefault(); }}`).
- Deshabilitación de botones de canal de compra (`WEB`, `WHATSAPP`).
- Deshabilitación de botones de modalidad de entrega y botón de configuración de dirección.
- Deshabilitación de todos los campos e inputs del formulario de WhatsApp y modal de dirección web (`name`, `phone`, `email`, selects de provincia/terminal/zona/destino, dirección, país y checkbox de cliente existente).
- Radios de método de pago (`COD`, `CARD`) y checkbox de consentimiento de términos y condiciones.
- Botones de navegación del Wizard (paso anterior / pasos de cabecera) y acción de vaciar carrito (`onClearCart`).

### C. Feedback Visual y Accesibilidad (WCAG 2.1 AA)
- **Overlay en Columna de Productos:** Se incorporó un contenedor con `aria-busy={isCheckoutProcessing}` y overlay centrado con `role="status"` y `aria-live="polite"`, presentando `SpinnerIcon` animado junto con el mensaje de estado (*"Registrando tu pedido contra entrega..."* o correspondiente).
- **Spinner en Aviso Superior:** El componente `InlineNotice` de cabecera ahora renderiza `SpinnerIcon` animado cuando el tono es neutral y el checkout está procesando.
- **Botón de Pago con Loader Activo:** El botón principal de confirmación renderiza `SpinnerIcon className="h-4 w-4 shrink-0 animate-spin text-current"` y `aria-busy={isCheckoutProcessing}` con atributos `disabled:cursor-not-allowed disabled:opacity-45`.

---

## 4. Verificación y Resultados
- **TypeScript:** `npx tsc --project frontend/tsconfig.json --noEmit` -> 0 errores.
- **ESLint:** `npm run lint` -> 0 errores.
- **Jest Unit Tests:** 134 suites pasadas / 1000 tests aprobados (incluyendo nuevo test de regresión `procesamiento de orden contra entrega bloquea controles, muestra feedback visual y loader`).
- **Next.js Production Build:** `next build` -> Exitoso con Turbopack.

---

## 5. Entregables, Pull Requests y Releases

### Frontend
- **Branch:** `fix/checkout-loading-data-lock`
- **Commit:** `0fd8797` (`fix(checkout): bloquear modificacion de datos y feedback visual durante procesamiento asincrono`)
- **Pull Request:** [#248](https://github.com/Kelor-Original-Clothing/frontend/pull/248) (MERGED en `development`)
- **Release:** [Frontend v1.4.4](https://github.com/Kelor-Original-Clothing/frontend/releases/tag/v1.4.4)
- **Suite de Pruebas:** 134 suites pasadas / 1000 tests aprobados

### Backend
- **Branch:** `fix/checkout-shipping-resolution-fallback`
- **Commit:** `6ec214d` (`fix(backend): resolver provincia con fallback a provincia_id y actualizar logo dark login`)
- **Pull Request:** [#245](https://github.com/Kelor-Original-Clothing/backend/pull/245) (MERGED en `development`)
- **Release:** [Backend v2.0.3](https://github.com/Kelor-Original-Clothing/backend/releases/tag/v2.0.3)
- **Suite de Pruebas:** 811 tests aprobados (0 fallos) en `KelorMVC.Tests.dll`
