---
tags: [kelor, qa]
origen: "docs/qa/fix-comprobantes-monto-a-pagar.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Informe de Aseguramiento de Calidad (QA)

- **Fix / Defecto**: Rotulado de comprobantes sin cobro online: "Monto a pagar" vs "Monto pagado"
- **Fecha de Evaluación**: 2026-10-21
- **Responsable**: QA Engineer
- **Componentes Validados**:
  - `frontend/components/cart/CartCheckoutView.tsx`
  - `frontend/__tests__/components/CartCheckoutReceiptRegression.test.tsx`
  - `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`
  - `README.md`
- **Veredicto Final**: **APROBADO**

---

## 1. Resumen Ejecutivo

Se ejecutó la validación técnica formal del fix aplicado a los comprobantes de checkout que no solicitan o no han liquidado un pago financiero inmediato.

### Causas Raíz Validadas (RCA)
1. **Diferenciación de etiquetas por flujo de cobro**: Anteriormente, los comprobantes de pedido y de carrito compartido reutilizaban de manera estática la etiqueta `labels.paymentReceiptAmount` ("Monto pagado" / "Amount paid").
2. **Evaluación condicional del método y estado de pago**: Se implementó la función discriminante `isReceiptWithoutPaymentRequest(receipt, options)` que analiza `paymentRequested`, `paymentMethod` (COD / contra entrega), los metadatos de tarjeta y el estado de selección de contra entrega.
3. **Comprobante de WhatsApp**: En la confirmación de carrito compartido para WhatsApp se fijó explícitamente `labels.paymentReceiptAmountToPay` ("Monto a pagar" / "Amount to pay"), garantizando consistencia semántica al no haber mediado cobro.
4. **Preservación estricta de pagos con tarjeta**: En pedidos abonados y confirmados mediante la pasarela Azul (`paymentMethod: "CARD"` / `paymentRequested: true`), se preserva de manera inalterada la etiqueta "Monto pagado" ("Amount paid").

### Métricas de Ejecución de Pruebas
- **TypeScript Typecheck (`npx tsc --noEmit`)**: 0 errores de compilación.
- **Pruebas de Regresión Específicas**:
  - `CartCheckoutReceiptRegression.test.tsx`: 5 tests pasados (100%).
  - `CartCheckoutViewWhatsapp.test.tsx`: 11 tests pasados (100%).
- **Frontend Jest Suite Global (`npm test`)**: 49 suites pasadas de 49 (206 tests pasados, 0 fallados).
- **Backend .NET Suite (`dotnet test`)**: 31 tests pasados de 31 (0 fallados).

---

## 2. Matriz de Trazabilidad: Criterios Gherkin vs Tests

| Criterio de Aceptación (Gherkin) | Test Asociado | Resultado |
|---|---|:---:|
| **Criterio 1: Comprobante WhatsApp en Español (Caso Feliz)**<br>Dado un usuario que completa el flujo de checkout por WhatsApp en español (`es`),<br>Cuando se genera y visualiza el comprobante de resumen del pedido compartido,<br>Entonces se muestra la etiqueta "Monto a pagar" y no aparece "Monto pagado". | [`CartCheckoutReceiptRegression.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutReceiptRegression.test.tsx)<br>*(displays "Monto a pagar" (and NOT "Monto pagado") in WhatsApp share receipt (ES))* | **OK** |
| **Criterio 2: Comprobante WhatsApp en Inglés (Internacionalización)**<br>Dado un usuario que completa el flujo de checkout por WhatsApp en inglés (`en`),<br>Cuando se genera y visualiza el comprobante de resumen del pedido compartido,<br>Entonces se muestra la etiqueta "Amount to pay" y no aparece "Amount paid". | [`CartCheckoutReceiptRegression.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutReceiptRegression.test.tsx)<br>*(displays "Amount to pay" (and NOT "Amount paid") in WhatsApp share receipt (EN))* | **OK** |
| **Criterio 3: Comprobante Web Contra Entrega / COD (Caso Límite Crítico)**<br>Dado un pedido web registrado con modalidad de entrega a domicilio y método contra entrega (`COD`),<br>Cuando se despliega el comprobante de la orden (`paymentReceipt`),<br>Entonces se visualiza "Monto a pagar" en la tarjeta de total y no "Monto pagado". | [`CartCheckoutReceiptRegression.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutReceiptRegression.test.tsx)<br>*(displays "Monto a pagar" (and NOT "Monto pagado") in Cash on Delivery (COD) order receipt)* | **OK** |
| **Criterio 4: Comprobante de Pago Aprobado con Tarjeta Azul (No-Regresión ES)**<br>Dado un pago online aprobado con tarjeta a través de la pasarela Azul en español,<br>Cuando se renderiza el comprobante formal de pago confirmado,<br>Entonces se visualiza estrictamente "Monto pagado" y no aparece "Monto a pagar". | [`CartCheckoutReceiptRegression.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutReceiptRegression.test.tsx)<br>*(displays "Monto pagado" (and NOT "Monto a pagar") in online card payment receipt (Azul))* | **OK** |
| **Criterio 5: Comprobante de Pago Aprobado con Tarjeta Azul (No-Regresión EN)**<br>Dado un pago online aprobado con tarjeta a través de la pasarela Azul en inglés,<br>Cuando se renderiza el comprobante formal de pago confirmado,<br>Entonces se visualiza estrictamente "Amount paid" y no aparece "Amount to pay". | [`CartCheckoutReceiptRegression.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutReceiptRegression.test.tsx)<br>*(displays "Amount paid" (and NOT "Amount to pay") in online card payment receipt in English)* | **OK** |
| **Criterio 6: Integridad de Flujos Previos de WhatsApp**<br>Dado el conjunto integral de tests de interacción y enlaces de WhatsApp,<br>Cuando se ejecuta la suite `CartCheckoutViewWhatsapp.test.tsx`,<br>Entonces todos los 11 casos de prueba pasan sin regresiones. | [`CartCheckoutViewWhatsapp.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx)<br>*(11 tests passed)* | **OK** |
| **Criterio 7: Consistencia de Tipado TypeScript**<br>Dado el código modificado en `CartCheckoutView.tsx`,<br>Cuando se ejecuta `npx tsc --noEmit`,<br>Entonces no existen inconsistencias en propiedades de etiquetas ni firmas de funciones. | `npx tsc --noEmit` en `frontend`<br>*(código 0, 0 errores)* | **OK** |
| **Criterio 8: Suite Completa de Pruebas de Regresión**<br>Dado el repositorio frontend y backend del proyecto,<br>Cuando se ejecutan las suites completas `npm test` y `dotnet test`,<br>Entonces 49 suites de frontend (206 tests) y 31 tests backend pasan al 100%. | `npm test` + `dotnet test`<br>*(237 tests exitosos combinados)* | **OK** |

---

## 3. Accesibilidad y Estados de Interfaz (WCAG 2.1 AA)

- **Contraste de color y legibilidad**: Las etiquetas `paymentReceiptAmountToPay` emplean clases con variable semántica `--text-muted` sobre fondos `--surface-strong` con bordes `--border`, cumpliendo con una relación de contraste superior a 4.5:1.
- **Estructura semántica**: La tarjeta de importe se presenta dentro de contenedores accesibles con tipografía nítida (`text-[11px] font-semibold uppercase tracking-[0.12em]`) y valor monetario destacado (`text-base font-semibold`).
- **Claridad de información para el usuario**: Al reemplazar "Monto pagado" por "Monto a pagar" en pedidos no cobrados en línea, se elimina la ambigüedad cognitiva para usuarios y asesores de ventas, evitando reclamos por cobros duplicados o confusión respecto al estado financiero de la orden.

---

## 4. Bugs Encontrados

| ID | Pasos para Reproducir | Comportamiento Esperado vs Obtenido | Severidad | Estado |
|---|---|---|---|---|
| - | Ningún defecto detectado durante la validación. | Comportamiento exacto acorde a especificación y diseño. | - | N/A |

---

## 5. Veredicto Final

# **APROBADO**

El cambio cumple estrictamente con el objetivo de negocio y la fidelidad técnica requerida: discrimina de manera determinista los flujos donde media un cobro en línea frente a aquellos pendientes de cobro (WhatsApp y COD), manteniendo una cobertura de pruebas automatizadas del 100% y 0 regresiones.

---
Proyecto: [[KOC]]
