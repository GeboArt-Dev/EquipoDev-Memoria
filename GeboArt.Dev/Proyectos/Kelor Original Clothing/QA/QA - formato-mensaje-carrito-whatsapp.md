---
tags: [kelor, qa]
origen: "docs/qa/formato-mensaje-carrito-whatsapp.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Informe de Aseguramiento de Calidad (QA): Formato Enriquecido del Mensaje de Carrito Compartido por WhatsApp

- **Feature:** `formato-mensaje-carrito-whatsapp`
- **Fecha:** 2026-10-21
- **Responsable:** QA Engineer
- **Documentos de entrada analizados:**
  - `docs/specs/formato-mensaje-carrito-whatsapp.md`
  - `docs/adr/008-formato-mensaje-carrito-whatsapp.md`
  - `docs/ux/formato-mensaje-carrito-whatsapp.md`
  - `design-system/kelor/pages/cart-whatsapp-share.md`
- **Estado de Compilación y Tipado:** `npx tsc --noEmit` -> **0 errores** (Exit code 0)
- **Suite de Pruebas Frontend Completa:** **51 suites pasadas, 229 tests pasados, 0 fallos**

---

## 1. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Escenario | Test Asociado | Resultado |
|---|---|---|
| **HU-01: Escenario: Composición visual del mensaje en español** (Encabezado con `✨ *KELOR \| Mi Carrito de Compras* ✨`, `🔖 *Código de carrito:*`, separadores continuos de 30 caracteres `──────────────────────────────`) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-01 > generates full boutique cart message in Spanish with headers, code, and separators` | **OK** |
| **HU-01: Caso Límite Crítico: Saneamiento de saltos de línea inyectados en código** (Eliminación de `\r\n\t` para prevenir ruptura estructural del mensaje) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-01 > sanitizes injected newlines and tabs from cartCode to prevent message structure breaking` | **OK** |
| **HU-02: Escenario: Visualización de productos con variantes completas** (Viñeta `▫️`, cantidad `*2x*`, nombre, variantes cursiva `_(Rosado Fucsia / OS)_`, total de línea en negrita) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-02 > renders items with full color and size variants` | **OK** |
| **HU-02: Escenario: Producto sin variante de color o talla** (Omisión total de paréntesis vacíos `_()` o `()`) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-02 > omits empty parentheses when item has no color or size attributes` | **OK** |
| **HU-02: Caso Límite Crítico: Prenda con variante parcial** (Solo color o solo talla sin diagonales huérfanas `_(Azul Marino)_` / `_(L)_`) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-02 > handles single-variant items without dangling slashes (only color or only size)` | **OK** |
| **HU-03: Escenario: Carrito con cupón de descuento y costo de envío aplicado** (Desglose de subtotal, flete, cupón condicional `🎟️ *Cupón (VERANO10):* -RD$200.00` y total destacado) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-03 > renders subtotal, shipping cost, coupon discount, and estimated total` | **OK** |
| **HU-03: Escenario: Carrito sin cupón aplicado** (Omisión completa del renglón de cupón sin líneas vacías ni valores en cero) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-03 > omits coupon line when coupon is absent or discountAmount is 0` | **OK** |
| **HU-03: Escenario: Retiro en tienda o envío gratuito** (Envío con costo `RD$0.00` proyectado como `Envío: Gratis` / `Shipping: Free`) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-03 > renders free shipping when shippingCost is 0` | **OK** |
| **HU-03: Caso Límite Crítico: Modalidad de entrega condicional** (Inclusión de `📦 *Modalidad:*` si existe etiqueta o exclusión limpia si no aplica) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-03 > conditionally includes or omits delivery method` | **OK** |
| **HU-04: Escenario: Generación del mensaje con locale en inglés** (Encabezado `✨ *KELOR \| My Shopping Cart* ✨`, etiquetas `Cart code:`, `Coupon:`, `Estimated total:`, ausencia total de palabras residuales en español) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-04 > generates full boutique cart message in English with correct labels` | **OK** |
| **HU-04: Caso Límite Crítico: Gratuidad de envío en inglés** (Emisión de `Shipping: Free` cuando `shippingCost === 0`) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-04 > renders Shipping: Free in English when shippingCost is 0` | **OK** |
| **HU-05: Escenario: Inclusión del enlace del carrito interactivo** (Preservación estricta de parámetros `APRO`, `token`, `wa`, `wa_alias`, `wa_src`) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-05 > preserves tracking parameters and complies with regex /Enlace compartido:\s*http/` | **OK** |
| **HU-05: Escenario: Compatibilidad de patrones de prueba automatizados** (Cumplimiento de `/Enlace compartido:\s*http.*\/carrito\?APRO=.../`) | `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx` -> `includes assigned agent phone and full shared cart URL in WhatsApp order links and payload text` | **OK** |
| **HU-05: Caso Límite Crítico: Integridad de deep links de WhatsApp y mailto** (`wa.me`, `web.whatsapp.com`, `whatsapp://` y `mailto:` con codificación segura y retención de query params preexistentes del asesor) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `builds links for phone with wa.me, web, app, and mailto`, `preserves query params from advisorWhatsappUrl` y `handles fallback when no phone or advisor URL is provided` | **OK** |
| **HU-06: Escenario: Despedida al pie del mensaje en español** (`_*Gracias por elegir Kelor Original Clothing. Un asesor te atenderá en breve.*_`) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-06 > appends boutique signoff in Spanish in italics` | **OK** |
| **HU-06: Escenario: Despedida al pie del mensaje en inglés** (`_*Thank you for choosing Kelor Original Clothing. An advisor will assist you shortly.*_`) | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` -> `HU-06 > appends boutique signoff in English in italics` | **OK** |

---

## 2. Verificación de Estados de Interfaz y Accesibilidad WCAG 2.1 AA (`WhatsappPreviewSnippet`)

| Estado / Criterio Accesibilidad | Test Asociado | Resultado |
|---|---|---|
| **Estado Activo (Burbuja WhatsApp)**: Renderizado de previsualización, insignia de código de carrito y enlace hacia WhatsApp | `frontend/__tests__/components/WhatsappPreviewSnippet.test.tsx` -> `renders active preview snippet with WhatsApp bubble styling and cart code` | **OK** |
| **Estado de Carga (Loading)**: Contenedor con `aria-busy="true"`, región `aria-live="polite"` y placeholders de esqueleto animado | `frontend/__tests__/components/WhatsappPreviewSnippet.test.tsx` -> `handles loading state with aria-busy and skeleton placeholders` | **OK** |
| **Estado Vacío (Empty)**: Mensaje descriptivo contextual y botones con `disabled` y `aria-disabled="true"` | `frontend/__tests__/components/WhatsappPreviewSnippet.test.tsx` -> `handles empty state when messageText is empty` | **OK** |
| **Estado de Error**: Contenedor semántico con `role="alert"` e icono de advertencia | `frontend/__tests__/components/WhatsappPreviewSnippet.test.tsx` -> `handles error state with role=alert` | **OK** |
| **Estado Deshabilitado**: Atenuación visual con opacidad reducida e interacciones bloqueadas con `aria-disabled="true"` | `frontend/__tests__/components/WhatsappPreviewSnippet.test.tsx` -> `handles disabled state reducing opacity and disabling interactions` | **OK** |
| **Copiado al Portapapeles y Feedback Accesible**: Invocación a Clipboard API y anuncio en región dinámica `aria-live="polite"` | `frontend/__tests__/components/WhatsappPreviewSnippet.test.tsx` -> `copies message to clipboard and displays polite live feedback` | **OK** |
| **Áreas Táctiles WCAG 2.5.5**: Altura mínima interactiva de 44px (`min-h-[44px]`) en botones de copiado y deep link de WhatsApp | Verificado en código de `WhatsappPreviewSnippet.tsx` e integración en `CartShare.tsx` | **OK** |
| **Contraste de Color WCAG 1.4.3**: Blanco sobre verde WhatsApp `#1a9f4b` (ratio 4.7:1), negro `#0C0A09` sobre fondo `#FAFAF9` (18.2:1) y atenuado `#475569` sobre blanco (5.1:1) superan el estándar AA (4.5:1) | Verificado conforme a especificación de diseño `design-system/kelor/pages/cart-whatsapp-share.md` | **OK** |

---

## 3. Pruebas de Regresión en Checkout y Compartir Carrito

- **`frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`**: 11 tests ejecutados -> **11 pasados (100%)**.
  - Flujo orgánico vs referido.
  - Navegación por teclado entre canales (`ArrowUp` / `ArrowDown`).
  - Avisos fuera de horario comercial.
  - Dirección de referencia no solicitada en Envío Nacional asistido.
  - Preservación de parámetros de asesor y URL compartida en `window.open` y en la tarjeta de recibo post-envío.
- **`frontend/__tests__/components/CartCheckoutReceiptRegression.test.tsx`**: 5 tests ejecutados -> **5 pasados (100%)**.
  - Comprobante de WhatsApp muestra estrictamente "Monto a pagar" (ES) y "Amount to pay" (EN), no "Monto pagado".
  - Comprobante de pago Azul con tarjeta retiene "Monto pagado" (ES) y "Amount paid" (EN).
  - Comprobante contra entrega (COD) retiene "Monto a pagar".

---

## 4. Bugs Encontrados

- **Cantidad de bugs detectados:** 0 bugs.
- No se evidenciaron discrepancias, roturas de contratos de URL ni fallos de retrocompatibilidad con las expresiones regulares preexistentes.

---

## 5. Veredicto Final

**APROBADO**

---
Proyecto: [[KOC]]
