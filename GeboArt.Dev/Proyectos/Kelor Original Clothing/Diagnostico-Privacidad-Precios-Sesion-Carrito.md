# Diagnóstico y Propuesta: Protección de Privacidad Comercial y Neutralización de Mensajes de Tarifas en Carrito

**Fecha**: 2026-11-08  
**Proyecto**: kelororiginalclothing.com  
**Módulo**: Frontend (`cart-pricing-copy.ts`, `CartSessionLostNotice`, `CartDrawer`, `CartCheckoutView`)  
**Tema**: Privacidad comercial / Prevención de exposición de precios diferenciados o tarifas por cliente  

---

## 1. Problema Identificado
Al expirar la sesión de un usuario en el navegador, el carrito muestra un banner amarillo visible con el texto:
> *"Tu sesión expiró. Los precios se muestran con la tarifa general. Inicia sesión para ver tus precios."*

Este mensaje comunica involuntariamente a cualquier usuario que existen tarifas especiales, listas de precios diferenciadas o condiciones privilegiadas según el cliente logueado, lo cual vulnera la confidencialidad de la política de precios de la empresa.

---

## 2. Textos Identificados y Puntos de Exposición

### A. Mensaje Principal (`sessionLostMessage`)
- **Ubicación**: `frontend/src/lib/cart-pricing-copy.ts:22-23` (ES) y `43-44` (EN).
- **Texto actual ES**: *"Tu sesión expiró. Los precios se muestran con la tarifa general. Inicia sesión para ver tus precios."*
- **Componentes**:
  - `CartDrawer.tsx:356` (drawer lateral cuando `hasItems === true` y `sesionPerdida === true`).
  - `CartCheckoutView.tsx:7708` (vista de checkout previo al resumen).

### B. Textos Secundarios con la misma problemática
1. **`sessionRequiredMessage` (`cart-pricing-copy.ts:27, 48`)**:
   - Actual ES: *"Tu sesión expiró. Vuelve a iniciar sesión para conservar tus precios."*
   - Usado en validaciones de guardia de precios en checkout y WhatsApp.
2. **`tariffLabel` (`cart-pricing-copy.ts:26, 47`)**:
   - Actual ES: *"Se aplica tu tarifa de cliente"* (badge visible que también revela precios especiales).

---

## 3. Propuestas de Redacción Neutra (Copy)

### Para `sessionLostMessage` (Banner en Carrito y Checkout):
* **Opción 1 (Recomendada - Clara y orientada a la compra)**:
  - **ES**: *"Tu sesión ha expirado. Inicia sesión para acceder a tu cuenta y continuar tu compra."*
  - **EN**: *"Your session has expired. Sign in to access your account and continue your purchase."*
* **Opción 2 (Breve y transaccional)**:
  - **ES**: *"Tu sesión ha finalizado. Inicia sesión para continuar con tu pedido."*
  - **EN**: *"Your session has ended. Sign in to proceed with your order."*
* **Opción 3 (Enfocada en el carrito guardado)**:
  - **ES**: *"Tu sesión expiró. Inicia sesión para sincronizar tu cuenta y completar tu compra."*
  - **EN**: *"Your session expired. Sign in to sync your account and complete your purchase."*

### Para `sessionRequiredMessage` (Bloqueo en Checkout / Price Guard):
* **ES**: *"Tu sesión ha expirado. Vuelve a iniciar sesión para completar tu compra."*
* **EN**: *"Your session has expired. Please sign in again to complete your purchase."*

### Para `tariffLabel`:
* **Recomendación**: Ocultar el badge o cambiarlo a *"Descuento de cuenta aplicado"* para no hacer alusión a tarifas personalizadas.

---

## 4. Archivos Impactados
* `frontend/src/lib/cart-pricing-copy.ts`
* `frontend/__tests__/components/CartCheckoutPriceGuard.test.tsx`
* `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`
