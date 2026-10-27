---
tags: [kelor, fix]
origen: "docs/fixes/checkout-whatsapp-direccion-referencia.md"
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: Checkout WhatsApp Dirección Referencia Opcional

- **Fecha**: 2026-10-21
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
En `frontend/components/cart/CartCheckoutView.tsx`, la bandera `whatsappRequiresAddress` evaluaba `whatsappNationalShippingSelected || whatsappHomeDeliverySelected`, forzando que `whatsappAddressComplete` exigiera `whatsappForm.address` incluso en Envío Nacional a terminal donde el paquete se retira en parada y no se requiere dirección domiciliaria. Además, se renderizaba un campo `<input>` obligatorio para `${labels.catalogReference} *` que bloqueaba el botón de envío.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `frontend/components/cart/CartCheckoutView.tsx`: Se redefinió `whatsappRequiresAddress = whatsappHomeDeliverySelected;`, desvinculando la exigencia de dirección para Envío Nacional en WhatsApp, y se removió el campo `<input>` de dirección de referencia del bloque de Envío Nacional en WhatsApp. Se mantuvo intacta la validación obligatoria para Entrega a Domicilio y todo el flujo Web Checkout.
  - `README.md`: Registro de la remediación técnica y suites de prueba.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`
- **Comprobación**: Se añadieron casos de prueba automatizados con mocks de catálogos que validan:
  1. Ausencia del campo de dirección de referencia y habilitación del botón de envío sin dirección en WhatsApp Envío Nacional.
  2. Preservación estricta de la obligatoriedad de dirección en WhatsApp Entrega a Domicilio.
  3. Mantenimiento del campo de dirección de referencia y su resumen en el flujo Web Checkout.

## 4. Verificación de No-Regresión
- **Suite ejecutada**:
  - `npx tsc --noEmit` en frontend (0 errores).
  - `npm test` en frontend (47 suites pasadas, 191 tests pasados, 8/8 en `CartCheckoutViewWhatsapp.test.tsx`).
  - `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (24/24 tests pasados).
- **Resultado**: APROBADO (0 fallos, suite íntegra en verde).
- **Revisión de Seguridad**: Sin hallazgos bloqueantes en Code Review (0 vulnerabilidades OWASP, sanitización de payloads y contratos de API preservados).

---
Proyecto: [[KOC]]
