# Fix — supresion-falsa-alarma-precio-subtotal

- **Proyecto**: kelororiginalclothing.com
- **Fecha**: 2026-11-09
- **Flujo**: /devfix (Remediación Rápida)
- **Severidad**: Alta (Falsa Alarma Bloqueante de Precio Cambiado en Checkout)
- **Estado**: CERRADO / LISTO PARA MERGE
- **Auditoría**: Code Reviewer (Aprobado)

---

## 1. Incidente Reportado

Al intentar procesar una orden de compra (tanto en contra entrega como mediante pasarela Azul):
1. El backend responde con código de error PRECIO_CAMBIADO pero con montos de líneas idénticos y 	otal igual al subtotal (omitiendo el flete en el campo 	otal del payload de error del backend).
2. El frontend comparaba este error.total (ej. 500) contra el total mostrado en UI que incluye el flete (ej. 750), interpretándolo falsamente como un recálculo legítimo del backend.
3. Se disparaba repetidamente el panel modal de advertencia *"El total cambió. Revisa los precios actualizados y confirma para continuar"* a pesar de que ni las prendas ni el subtotal habían variado, impidiendo al usuario finalizar la orden.

---

## 2. Análisis de Causa Raíz (RCA)

1. **Adopción Incondicional de error.total como Gran Total (CartCheckoutView.tsx)**:
   En el commit 87f0b4, aisePriceIssue asignaba directamente candidateTotal = roundCurrencyAmount(error.total) sin verificar si error.total era en realidad un eco del subtotal (sin flete ni recargos) enviado por el backend.
2. **Comparación Asimétrica de Gran Total vs Subtotal**:
   Al existir un costo de envío (shippingCost > 0), el total visualizado por el usuario es subtotal + flete. Si el backend devuelve error.total == candidateSubtotal, el frontend detectaba Math.abs(candidateTotal - currentTotal) >= 0.01 (ej. |500 - 750| = 250), abriendo erróneamente el modal de cambio de total.
3. **Persistencia de Mensaje Falso en Notificaciones Fallback**:
   Cuando las líneas y los totales coincidían pero el backend incluía el texto *"El total cambió"*, la notificación fallback mostraba dicho mensaje desorientando al cliente.

---

## 3. Parche Quirúrgico Implementado

1. **Detección Defensiva de Eco de Subtotal (rontend/components/cart/CartCheckoutView.tsx)**:
   - Cálculo previo de computedGrandTotal integrando candidateSubtotal, shippingCost y discountPercent.
   - Evaluación booleana isSubtotalEcho:
     `	ypescript
     const isSubtotalEcho =
       typeof error.total === "number" &&
       shippingCost > 0 &&
       (Math.abs(error.total - candidateSubtotal) < 0.01 ||
         (discountPercent === 0 && error.total <= candidateSubtotal)) &&
       computedGrandTotal > candidateSubtotal;
     `
   - Si isSubtotalEcho es verdadero, error.total se descarta como gran total objetivo y candidateTotal asume con seguridad computedGrandTotal.
2. **Sanitización del Mensaje Fallback**:
   - Se filtra el mensaje si contiene referencias textuales a cambios de total inexistentes (!error.mensaje.toLowerCase().includes("total cambi")), recurriendo a un aviso estándar de revisión seguro y localizado.
3. **Cobertura con Tests Unitarios de Regresión (rontend/__tests__/components/CartCheckoutPriceGuard.test.tsx)**:
   - Test unitario específico para pago contra entrega con PRECIO_CAMBIADO y 	otal == subtotal.
   - Test unitario específico para pago con tarjeta (Azul) con PRECIO_CAMBIADO y 	otal == subtotal.

---

## 4. Auditoría de Seguridad y Defensividad (OWASP)

- **OWASP Top 10 — A04: Insecure Design & Price Tampering**:
  - El frontend no inventa precios ni altera tarifas. Si las prendas o el subtotal realmente sufren cambios (ows.length > 0 o subtotalDiffers), el guardián de precios se activa de inmediato.
  - La condición isSubtotalEcho solo opera cuando shippingCost > 0 y error.total coincide exactamente con o es menor/igual al subtotal, garantizando que verdaderos incrementos o decrementos de flete/descuento del servidor sigan reconciliándose.
- **OWASP Top 10 — A08: Software and Data Integrity**:
  - Los cálculos monetarios emplean aritmética flotante con tolerancia segura (< 0.01 y >= 0.005) y normalización vía oundCurrencyAmount.
- **Experiencia de Usuario y No-Bloqueo**:
  - Se erradica el bucle infinito de modales engañosos de cambio de precio sin relajar las validaciones de consistencia financiera.

---

## 5. Resultados de Pruebas y Certificación QA

- **TypeScript Typecheck**: 0 errores (	sc --project frontend/tsconfig.json --noEmit exit 0).
- **Jest Suite de la Feature (CartCheckoutPriceGuard.test.tsx)**: 31/31 tests pasados (100% verde).
- **Suite de Carrito**: 9/9 suites, 179/179 tests pasados.
- **Jest Suite Global de No-Regresión**: 134 suites pasadas, 1001 tests en verde (0 fallos).
- **Certificación QA**: APROBADO por QA Engineer.

---

## 6. Veredicto del Code Reviewer

- **0 hallazgos bloqueantes detectados.**
- **Veredicto**: **LISTO PARA MERGE**
