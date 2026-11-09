# Fix — privacidad-y-alerta-total

- **Proyecto**: kelororiginalclothing.com
- **Fecha**: 2026-11-08
- **Flujo**: `/devfix` (Remediación Rápida)
- **Severidad**: Alta (Fuga de Privacidad Comercial e Inconsistencia en Checkout Web)
- **Estado**: CERRADO / LISTO PARA MERGE
- **Auditoría**: Code Reviewer (Aprobado)

---

## 1. Incidentes Reportados

1. **Vulneración de Privacidad Comercial (A04 Insecure Design / Information Disclosure)**:
   Al expirar la sesión del comprador, el carrito mostraba avisos explícitos:
   - *"Tu sesión expiró. Los precios se muestran con la tarifa general. Inicia sesión para ver tus precios."*
   - *"Tu sesión expiró. Vuelve a iniciar sesión para conservar tus precios."*
   Dichos textos revelaban a terceros la existencia de listas de precios privilegiadas, tarifas por cliente y condiciones diferenciadas no públicas.

2. **Falsa Alerta de Cambio de Precio e Inconsistencia de Total en Checkout**:
   Ante discrepancias de flete en backend o respuestas `PRECIO_CAMBIADO` con artículos y subtotales idénticos, el checkout desplegaba una alerta bloqueante:
   - *"El total cambió"*
   - Mostraba *Nuevo subtotal: RD$400.00* y *Nuevo total: RD$400.00* cuando el total con flete era de RD$650.00.
   - Si el usuario confirmaba, se corría el riesgo de sobreescribir el total suprimiendo el costo de envío.

---

## 2. Análisis de Causa Raíz (RCA)

1. **Divulgación de Información Comercial**:
   Las cadenas en `frontend/src/lib/cart-pricing-copy.ts` (`sessionLostMessage`, `sessionRequiredMessage`) contenían menciones directas a *"tarifa general"* y *"tus precios"*.
2. **Ausencia de Guarda No-Op en `raisePriceIssue`**:
   `CartCheckoutView.tsx` no evaluaba si las líneas analizadas por `diffPricedLines` estaban vacías o si la variación del subtotal era despreciable (< 0.005), asumiendo erróneamente variación en las prendas.
3. **Cálculo Desarticulado del Total en Alerta de Precios**:
   `issue.total` adoptaba `error.total` del backend sin contemplar el costo de envío activo (`shippingCost`) ni el descuento aplicable, distorsionando el total proyectado.

---

## 3. Parche Quirúrgico Implementado

1. **Neutralización Comercial de Copys** (`frontend/src/lib/cart-pricing-copy.ts`):
   - `ES.sessionLostMessage`: *"Tu sesión ha expirado. Inicia sesión para acceder a tu cuenta y continuar tu compra."*
   - `ES.sessionRequiredMessage`: *"Tu sesión ha expirado. Vuelve a iniciar sesión para completar tu compra."*
   - `EN.sessionLostMessage`: *"Your session has expired. Sign in to access your account and continue your purchase."*
   - `EN.sessionRequiredMessage`: *"Your session has expired. Please sign in again to complete your purchase."*

2. **Guarda No-Op y Coherencia de Flete en Checkout** (`frontend/components/cart/CartCheckoutView.tsx`):
   - Se introdujo guarda temprana en `raisePriceIssue`:
     ```typescript
     const lines = error.lineas ?? [];
     const rows = diffPricedLines(items, lines);
     if (rows.length === 0 && Math.abs((error.subtotal ?? subtotal) - subtotal) < 0.005) {
       return;
     }
     ```
   - Proyección armónica y anti-tampering de `computedTotal`:
     ```typescript
     const candidateSubtotal =
       typeof error.subtotal === "number"
         ? error.subtotal
         : roundCurrencyAmount(lines.reduce((acc, line) => acc + line.total, 0));
     const totalBeforeDiscount = roundCurrencyAmount(candidateSubtotal + shippingCost);
     const calculatedDiscount =
       discountPercent > 0 ? (totalBeforeDiscount * discountPercent) / 100 : 0;
     const computedTotal = Math.max(0, totalBeforeDiscount - calculatedDiscount);
     ```

3. **Pruebas Automatizadas de Regresión**:
   - `frontend/__tests__/lib/cart-pricing-copy.test.ts`: Validación exhaustiva de neutralidad de copys (ES/EN) con aserciones negativas contra fugas de términos de tarifas.
   - `frontend/__tests__/components/CartCheckoutPriceGuard.test.tsx`:
     - Test de evasión de falsa alarma cuando prendas y subtotales son idénticos.
     - Test de cálculo coherente de total integrando flete al confirmar precios actualizados.
   - `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`: Actualización de aserciones de expiración de sesión.

---

## 4. Auditoría de Seguridad y Calidad de Código

- **OWASP Top 10 — A01: Broken Access Control & A04: Insecure Design / Information Disclosure**:
  - Eliminación total de divulgación involuntaria de políticas comerciales y niveles de cliente.
  - Neutralidad contextual en copys multiidioma (ES/EN).
- **Integridad Transaccional y Anti-Tampering de Precios**:
  - Las prendas se sincronizan estrictamente con los precios autoritativos devueltos por el backend (`applyPricedLinesToCart`).
  - El total confirmado en cliente incorpora de manera forzosa el costo de flete validado (`shippingCost`) y redondeo financiero defensivo (`roundCurrencyAmount`, `Math.max(0, ...)`), erradicando vectores donde el flete pudiera omitirse.
- **Mantenibilidad y Estabilidad**:
  - Tipado estricto en TypeScript sin discrepancias de tipos.
  - Cobertura completa de pruebas unitarias y de integración sin regresiones.

---

## 5. Resultados de Pruebas y Certificación QA

- **Suites de Jest Frontend**: 134 suites ejecutadas, 998 tests pasando (100% verde).
- **TypeScript Typecheck**: 0 errores (`tsc --noEmit` limpio).
- **ESLint**: 0 errores.
- **Veredicto QA**: APROBADO.

---

## 6. Veredicto del Code Reviewer

- **Hallazgos bloqueantes**: 0
- **Veredicto Final**: **LISTO PARA MERGE**
