---
tags: [kelororiginalclothing.com, qa]
---

# QA - Privacidad Comercial y Erradicación de Falsa Alerta de Precios (`fix-checkout-falsa-alerta-precio-privacidad`)

Proyecto: [[kelororiginalclothing.com]]  
Módulo: Frontend / Checkout Web / Carrito / Textos de Precios & Guardia de Subtotales  
Fecha de Ejecución: 2026-11-08  
Responsable: QA Engineer  

---

## 1. Alcance de la Certificación

Validación integral y de no-regresión para la Fase 2 del flujo `/devfix` que cubre dos problemáticas críticas en el Frontend:

1. **Protección de Privacidad Comercial (`cart-pricing-copy.ts`)**:
   - Neutralización de copys de sesión expirada en español e inglés (`sessionLostMessage` y `sessionRequiredMessage`).
   - Erradicación absoluta de referencias a "tarifa general", "ver tus precios" o "conservar tus precios" para no revelar listas de precios privilegiadas o diferenciadas a terceros o compradores anónimos.

2. **Supresión de Falsa Alerta 'El total cambió' y Coherencia de Flete (`CartCheckoutView.tsx`)**:
   - Guarda defensiva No-Op en `raisePriceIssue`: Si los artículos no cambiaron de precio individual (`diffPricedLines.length === 0`) y la discrepancia entre el subtotal del error y el subtotal actual es nula o despreciable (`< 0.005`), se descarta la falsa alerta y no se levanta el panel.
   - Cálculo coherente del total proyectado: En caso de variación legítima de tarifas en catálogo, `issue.total` computa estrictamente el subtotal nuevo más el flete seleccionado (`shippingCost`) deduciendo descuentos proporcionales, eliminando contradicciones con el resumen de compra y previniendo la pérdida financiera del flete.

### Archivos Auditados y Validados
- `frontend/src/lib/cart-pricing-copy.ts`
- `frontend/components/cart/CartCheckoutView.tsx`
- `frontend/__tests__/lib/cart-pricing-copy.test.ts`
- `frontend/__tests__/components/CartCheckoutPriceGuard.test.tsx`
- `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`
- `README.md`

---

## 2. Matriz de Verificación de Criterios (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|:---:|
| **Escenario Feliz: Redacción comercial neutra sin filtración de pricing (ES)**<br>Dado un usuario cuya sesión expira en el carrito o checkout<br>Cuando se visualiza el aviso de sesión (`sessionLostMessage` / `sessionRequiredMessage`) en español<br>Entonces el texto orienta a acceder a la cuenta para continuar la compra sin mencionar tarifas ni listas de precios. | `cart-pricing-copy: ES: copys neutros sin exposición de tarifas ni condiciones especiales (caso feliz)`<br>`CartCheckoutPriceGuard.test.tsx: HU-05 y HU-11: avisos de sesion y etiqueta de tarifa en el carrito` | **OK** |
| **Escenario Feliz: Neutral commercial copy without pricing leaks (EN)**<br>Given an English locale user whose session expires<br>When the session expiration notice is rendered<br>Then it prompts signing in to continue the purchase without leaking "general rate" or tier references. | `cart-pricing-copy: EN: neutral commercial copy without leaking pricing tiers or special rates (caso feliz)`<br>`CartCheckoutPriceGuard.test.tsx: EN session notices` | **OK** |
| **Escenario Límite 1: Resiliencia ante locales mixtos o no soportados**<br>Dado un locale con formato en mayúsculas (`EN`), cadena vacía o código no soportado (`fr`)<br>Cuando se solicita la copia del pricing<br>Entonces se retorna la variante en inglés para 'EN' o se aplica degradación elegante hacia el español neutro por defecto. | `cart-pricing-copy: caso límite: locales mixtos, mayúsculas y fallback a ES ante locales no soportados` | **OK** |
| **Escenario Feliz: Descarte de falsa alerta cuando productos y subtotal son idénticos**<br>Dado un checkout con entrega a domicilio donde el backend emite `PRECIO_CAMBIADO` con líneas idénticas y mismo subtotal<br>Cuando `raisePriceIssue` evalúa la respuesta<br>Entonces aplica la guarda de No-Op y el panel `checkout-price-guard-panel` permanece oculto. | `CartCheckoutPriceGuard.test.tsx: no activación del banner cuando los productos y subtotal son idénticos (falsa alerta evitada)` | **OK** |
| **Escenario Feliz: Coherencia de cálculo de total nuevo integrando costo de envío**<br>Dado un cambio real de precio en los artículos durante el checkout con flete activo (RD$150.00)<br>Cuando se levanta el panel de confirmación obligatoria de nuevo total<br>Entonces el nuevo subtotal refleja las prendas actualizadas (RD$2,864.00) y el nuevo total suma exactamente el envío (RD$3,014.00). | `CartCheckoutPriceGuard.test.tsx: PRECIO_CAMBIADO cuando las prendas sí cambian de precio: coherencia del total con costo de envío` | **OK** |
| **No-Regresión: Canal WhatsApp con sesión expirada**<br>Dado el intento de compartir el carrito por WhatsApp con sesión vencida<br>Cuando se intercepta la acción<br>Entonces el banner fijo presenta el copy neutro sin fallos de enlace de login. | `CartCheckoutViewWhatsapp.test.tsx: share cart with expired session preserves neutral notice` | **OK** |

---

## 3. Ejecución de la Suite de Pruebas Automatizadas

### Frontend Next.js / Jest (Pruebas Focalizadas de la Feature)
- **Comando Ejecutado**: `npm test -- __tests__/lib/cart-pricing-copy.test.ts __tests__/components/CartCheckoutPriceGuard.test.tsx __tests__/components/CartCheckoutViewWhatsapp.test.tsx`
- **Resultados**:
  - Test Suites: **3 pasadas de 3**
  - Tests Totales: **62 pasados de 62**
  - Fallados: **0**
  - Tiempo de ejecución: **15.883 s**
  - Estado: **PASS (100% éxito)**

### Frontend Next.js / Jest (Suite Global de No-Regresión)
- **Comando Ejecutado**: `npm test`
- **Resultados**:
  - Test Suites: **134 pasadas de 134**
  - Tests Totales: **998 pasados de 998**
  - Fallados: **0**
  - Snapshots: **0**
  - Tiempo de ejecución: **21.584 s**
  - Estado: **PASS (100% verde sin regresiones)**

### Verificación de Tipos TypeScript
- **Comando Ejecutado**: `npx tsc --noEmit`
- **Resultado**: Código de salida `0` (0 errores de compilación de tipos).

---

## 4. Reporte de Bugs Encontrados

Durante la auditoría del código y la ejecución de las suites de prueba:
- **Total de Bugs Encontrados**: **0**
- No se detectaron regresiones ni filtraciones de información de tarifas en los flujos evaluados.

---

## 5. Veredicto Final

**APROBADO**

El parche neutraliza exitosamente los mensajes de sesión hacia un estándar transaccional y comercial privado, erradica la falsa alerta de *"El total cambió"* cuando no existen variaciones en las prendas del carrito y asegura la inclusión transparente del costo de envío en las confirmaciones de totales modificados.
