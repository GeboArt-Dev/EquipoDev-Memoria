# Fix — desbloqueo-checkout-contra-entrega

- **Proyecto**: kelororiginalclothing.com
- **Fecha**: 2026-11-09
- **Flujo**: `/devfix` (Remediación Rápida)
- **Severidad**: Crítica (Bloqueo en Checkout con Pago Contra Entrega)
- **Estado**: CERRADO / LISTO PARA MERGE
- **Auditoría**: Code Reviewer (Aprobado)

---

## 1. Incidente Reportado

Al presionar el botón **"Completar orden"** seleccionando **"Pago contra entrega"** (con términos y condiciones aceptados):
1. El botón indicaba brevemente el estado de carga y volvía a su estado inicial.
2. La pantalla no avanzaba a la confirmación de la orden ni desplegaba ninguna alerta o feedback visual.
3. El pedido no se insertaba en la base de datos debido a un rechazo con código `PRECIO_CAMBIADO` emitido por el backend por discrepancia de flete.

---

## 2. Análisis de Causa Raíz (RCA)

1. **Salida Silenciosa (Silent Return) en `raisePriceIssue` (`CartCheckoutView.tsx`)**:
   La guarda introducida en el fix previo para evitar falsas alertas salía de forma prematura mediante `return;` si `rows.length === 0` y el subtotal no variaba (`Math.abs(diff) < 0.005`), ignorando cambios en el flete o en el `total` general enviado por el servidor.
2. **Estado de Carga Zombi**:
   Al retornar silenciosamente sin mostrar el modal ni advertencias, `setPaymentPreparing(false)` no se ejecutaba de forma determinista ante todas las ramas, congelando la interacción del usuario.
3. **Discrepancia en Parámetros Geográficos de Delivery**:
   Si los nombres de zona y destino se encontraban desincronizados en `webModeForm`, el backend resolvía costo de envío cero (`envioServidor = 0`), detonando la disparidad entre el total local y el calculado por el servidor.

---

## 3. Parche Quirúrgico Implementado

1. **Reconciliación de Total y Supresión de Salida Silenciosa (`frontend/components/cart/CartCheckoutView.tsx`)**:
   - Apagado inmediato de flags de carga (`setPaymentPreparing(false)` y `setWhatsappSubmitting(false)`) al invocar `raisePriceIssue`.
   - Adopción prioritaria de `error.total` enviado por el backend como `candidateTotal` cuando existe discrepancia de flete o descuentos del servidor.
   - Evaluación explícita de `totalDiffers`: si `rows.length === 0`, subtotal no difiere y total no difiere, se emite una notificación de advertencia segura (`fallbackMsg`) sin congelar la pantalla.
   - Si el total difiere, se abre el panel de reconciliación (`setPriceIssue`), permitiendo al usuario confirmar el nuevo total calculado por el servidor.
2. **Blindaje de Ubicación Geográfica en Envío (`frontend/components/cart/CartCheckoutView.tsx`)**:
   - Fallback defensivo hacia las colecciones `zoneOptions` y `destinationOptions` mediante búsqueda por identificador (`find(z => z.id === ...)`).
   - Mapeo consistente de `ZONA`, `DESTINO` y `PROVINCIA` en `tiendaApi.insertarOrdenDelivery`.
3. **Resiliencia de Tipado de Errores (`frontend/src/services/api.ts`, `frontend/src/lib/checkout-price-guard.ts`)**:
   - Inclusión del campo opcional `mensaje?: string` en la interfaz `CheckoutPriceError`.
   - Normalización y sanitización de mensajes en `parseCheckoutPriceError`.
   - Corrección de tono en feedback de WhatsApp a `"danger"`.

---

## 4. Auditoría de Seguridad y Defensividad (OWASP)

- **OWASP Top 10 — A04: Insecure Design & Anti-Tampering**:
  - El cliente jamás impone unilateralmente montos o tarifas; toda reconciliación de precios y fletes proviene de la respuesta autoritativa del servidor (`candidateTotal` respaldado por el backend).
  - El botón "Confirmar nuevo total" envía de vuelta el `TOTAL` certificado por la base de datos, re-validado en la transacción del backend.
- **OWASP Top 10 — A09: Security Logging & Monitoring Failures / Zombie States**:
  - Se eliminaron salidas silenciosas que ocultaban excepciones operativas.
  - El ciclo de vida de los estados de carga (`paymentPreparing`, `whatsappSubmitting`) está garantizado en todos los flujos de error y en bloques `finally`.
- **Prevención de Divulgación de Información**:
  - Los mensajes fallback son contextuales y seguros, sin exponer trazas de base de datos ni identificadores internos.

---

## 5. Resultados de Pruebas y Certificación QA

- **TypeScript Typecheck**: 0 errores (`tsc --project frontend/tsconfig.json --noEmit` exit 0).
- **Jest Suite de la Feature (`CartCheckoutPriceGuard.test.tsx`)**: 29/29 tests pasados (100% verde).
- **Jest Suite Global de No-Regresión**: 134 suites pasadas, 999 tests en verde (0 fallos).
- **Certificación QA**: Aprobado por QA Engineer.

---

## 6. Veredicto del Code Reviewer

- **Veredicto**: **LISTO PARA MERGE**
- **0 hallazgos bloqueantes detectados.**