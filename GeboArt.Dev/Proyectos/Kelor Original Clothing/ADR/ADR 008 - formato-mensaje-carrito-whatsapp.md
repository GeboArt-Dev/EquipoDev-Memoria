---
tags: [kelor, adr]
origen: "docs/adr/008-formato-mensaje-carrito-whatsapp.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# 008. Formato Enriquecido del Mensaje de Carrito Compartido por WhatsApp

- **Estado:** Propuesto (Aprobado en Modo Autónomo)
- **Fecha:** 2026-10-21
- **Autor:** Software Architect
- **Entradas analizadas:**
  - `docs/specs/formato-mensaje-carrito-whatsapp.md`
  - `docs/ux/formato-mensaje-carrito-whatsapp.md`
  - `design-system/kelor/pages/cart-whatsapp-share.md`
  - `frontend/components/cart/CartCheckoutView.tsx`
  - `frontend/components/cart/CartShare.tsx`
  - `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`

---

## 1. Contexto

`[Seguro]` En el estado actual del checkout de la tienda (`frontend/components/cart/CartCheckoutView.tsx`), la construcción del mensaje de WhatsApp para compartir el carrito o confirmar pedidos se encuentra duplicada en dos bloques independientes de código:
1. El hook `useMemo` de `sharePayload` (líneas ~4818–4855), utilizado para generar los enlaces de compartir por WhatsApp y correo electrónico.
2. La función de envío `onSubmitWhatsappFlow` (líneas ~5629–5657), invocada al registrar los datos de contacto del cliente y transferirlo al chat del asesor comercial asignado.

`[Seguro]` Dicha lógica ensambla texto plano sin formato visual enriquecido (carece de negritas `*texto*` de WhatsApp, viñetas estilizadas, líneas divisorias estables o jerarquía entre prendas, cupones y totales), lo que resta percepción de exclusividad boutique a Kelor y entorpece la lectura rápida de inventario por el asesor comercial.

`[Seguro]` La suite de pruebas automatizadas `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx` valida de forma estricta que la cadena del mensaje contenga la URL del carrito compartido cumpliendo con la expresión regular retrocompatible:
```typescript
expect(textParam).toMatch(/Enlace compartido:\s*http.*\/carrito\?APRO=CT9160/);
```
Cualquier alteración que interponga caracteres no espaciados (como asteriscos de negrita `*`) entre los dos puntos `:` y la URL causaría una regresión inmediata en los tests existentes.

### Historias de Usuario Cubiertas (Spec & UX)
- **HU-01: Formato enriquecido y estructura visual del mensaje (Must)**: Encabezado boutique (`✨ *KELOR | Mi Carrito de Compras* ✨`), código de carrito destacado (`🔖 *Código de carrito:* CT2608851`) y separadores limpios de 30 caracteres (`──────────────────────────────`).
- **HU-02: Desglose claro de prendas y variantes (Must)**: Cantidades en negrita (`*2x*`), nombre del artículo, variantes de color y talla en cursiva entre paréntesis (`_(Rosado Fucsia / OS)_`) u omitidas sin paréntesis vacíos si no aplican, y subtotal de renglón en negrita (`*RD$1,080.00*`).
- **HU-03: Bloque financiero transparente con cupones y envío (Must)**: Subtotal bruto, costo de flete o gratuidad (`Envío: Gratis` / `Shipping: Free`), cupón condicional con código y monto (`🎟️ *Cupón (VERANO10):* -RD$498.00`), modalidad de entrega (`📦 *Modalidad:* Envío Nacional`) y total final destacado (`💰 *Total estimado:* *RD$4,832.00*`).
- **HU-04: Soporte multilenguaje integral (Español e Inglés) (Must)**: Adaptación completa a los locales `es` y `en` sin cadenas residuales hardcodeadas.
- **HU-05: Preservación y compatibilidad técnica de enlaces compartidos (Must)**: Conservación íntegra de parámetros (`APRO`, `token`, `wa`, `wa_alias`, `wa_src`) y garantía de coincidencia con la expresión regular `/Enlace compartido:\s*http/`.
- **HU-06: Firma y cortesía boutique de Kelor (Should)**: Cierre cálido y refinado en cursiva reforzando la atención personalizada (`_*Gracias por elegir Kelor Original Clothing. Un asesor te atenderá en breve.*_`).

---

## 2. Decisión

`[Seguro]` Se decide desacoplar y centralizar la construcción de los mensajes y enlaces de WhatsApp en un módulo helper puro de TypeScript ubicado en `frontend/src/lib/whatsapp-cart-message.ts`.

`[Probable]` Esta centralización elimina el 100% de la duplicación lógica entre `sharePayload` y `onSubmitWhatsappFlow`, garantiza consistencia tipográfica entre idiomas y permite una cobertura de pruebas unitarias al 100% de las ramas de formato sin sobrecargar el renderizado de la vista de checkout (de más de 8,900 líneas).

### Componentes Afectados y Archivos a Crear / Modificar

| Acción | Archivo | Responsabilidad / Propósito |
|---|---|---|
| **Crear** | `frontend/src/lib/whatsapp-cart-message.ts` | Helper puro con funciones `buildWhatsappCartMessage` y `buildWhatsappShareLinks`. Contratos tipados, plantillas `es`/`en`, formateo de variantes, cupones condicionales, separadores universales y enlaces codificados. |
| **Crear** | `frontend/components/cart/WhatsappPreviewSnippet.tsx` | Componente de UI previsualizador estilo burbuja de WhatsApp para `CartShare.tsx` y para la tarjeta de recibo posterior a la asignación del asesor. |
| **Modificar** | `frontend/components/cart/CartCheckoutView.tsx` | Reemplazar la construcción manual de texto en `sharePayload` (`useMemo`) y en `onSubmitWhatsappFlow` por la invocación del helper unificado `buildWhatsappCartMessage`. |
| **Modificar** | `frontend/components/cart/CartShare.tsx` | Integrar `WhatsappPreviewSnippet` para previsualización inmediata del mensaje formateado antes de compartir o copiar. |
| **Crear** | `frontend/__tests__/lib/whatsapp-cart-message.test.ts` | Suite de tests unitarios exhaustivos para el helper puro (variantes, cupones, locales `es`/`en`, regex compatibility, URLs). |
| **Verificar** | `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx` | Ejecución de suite de integración preexistente para asegurar 0 regresiones en checkout. |

---

## 3. Alternativas Descartadas

### Alternativa A: Mantener la lógica inline en `CartCheckoutView.tsx` duplicada en `useMemo` y `onSubmitWhatsappFlow`
- **Justificación de descarte**: `[Seguro]` Duplicar la plantilla en dos secciones de un componente de 8,924 líneas introduce una alta propensión a divergencias de formato (por ejemplo, que el botón "Compartir carrito" muestre un mensaje distinto al que se envía tras rellenar el formulario de entrega). Además, dificulta testear casos borde de variantes y cupones de forma rápida.

### Alternativa B: Generar el texto formateado en el Backend C# / API
- **Justificación de descarte**: `[Seguro]` El flujo de compartir carrito opera localmente en el cliente sin persistencia previa en base de datos; además, requeriría modificar controladores de la API y deserializar entidades de catálogo fuera del alcance de la iteración. Rompería la directiva de la spec (Sección 5: Fuera de Alcance).

### Alternativa C: Usar separadores con guiones ASCII simples (`------------------------------`)
- **Justificación de descarte**: `[Probable]` En clientes de WhatsApp de Android y iOS, múltiples guiones consecutivos combinados con caracteres de negrita (`*`) pueden disparar fallos de renderizado o confundirse con tachado (`~`). El caracter de línea continua Unicode `\u2500` (`─`) repetido 30 veces es seguro, compatible universalmente con pantallas de 320px–390px y codificado limpiamente por `encodeURIComponent`.

---

## 4. Contratos Técnicos

### 4.1 Contrato del Helper: `frontend/src/lib/whatsapp-cart-message.ts`

```typescript
import type { Locale } from "@/lib/locales";

export interface WhatsappCartMessageItem {
  name: string;
  quantity: number;
  price: number;
  color?: string | null;
  size?: string | null;
  currency?: string | null;
}

export interface BuildWhatsappCartMessageOptions {
  cartCode: string;
  locale: Locale | string;
  items: WhatsappCartMessageItem[];
  subtotal: number;
  shippingCost?: number;
  discountAmount?: number;
  appliedCouponCode?: string | null;
  total: number;
  currency?: string;
  sharedCartUrl?: string;
  deliveryMethodLabel?: string | null;
}

export interface WhatsappShareLinksOptions {
  phone?: string | null;
  text: string;
  subject?: string;
  advisorWhatsappUrl?: string | null;
}

export interface WhatsappShareLinks {
  text: string;
  encodedText: string;
  whatsappWebHref: string;
  whatsappDesktopHref: string;
  whatsappAppHref: string;
  mailtoHref: string;
}

/**
 * Genera el texto enriquecido del mensaje de WhatsApp acorde a la spec boutique Kelor.
 */
export function buildWhatsappCartMessage(options: BuildWhatsappCartMessageOptions): string;

/**
 * Genera los URLs seguros codificados para WhatsApp Web, App y Mailto.
 */
export function buildWhatsappShareLinks(options: WhatsappShareLinksOptions): WhatsappShareLinks;
```

### 4.2 Plantillas de Salida Garantizadas

#### Español (`es`):
```text
✨ *KELOR | Mi Carrito de Compras* ✨
🔖 *Código de carrito:* {cartCode}
──────────────────────────────

▫️ *{quantity}x* {name} _({color} / {size})_: *{lineTotal}*
▫️ *{quantity}x* {name}: *{lineTotal}*

──────────────────────────────
Subtotal: {subtotal}
Envío: {shippingCost > 0 ? formattedShipping : "Gratis"}
🎟️ *Cupón ({appliedCouponCode}):* -{discountAmount}
📦 *Modalidad:* {deliveryMethodLabel}
💰 *Total estimado:* *{total}*
──────────────────────────────

🔗 Enlace compartido:
{sharedCartUrl}

_*Gracias por elegir Kelor Original Clothing. Un asesor te atenderá en breve.*_
```

#### Inglés (`en`):
```text
✨ *KELOR | My Shopping Cart* ✨
🔖 *Cart code:* {cartCode}
──────────────────────────────

▫️ *{quantity}x* {name} _({color} / {size})_: *{lineTotal}*
▫️ *{quantity}x* {name}: *{lineTotal}*

──────────────────────────────
Subtotal: {subtotal}
Shipping: {shippingCost > 0 ? formattedShipping : "Free"}
🎟️ *Coupon ({appliedCouponCode}):* -{discountAmount}
📦 *Delivery method:* {deliveryMethodLabel}
💰 *Estimated total:* *{total}*
──────────────────────────────

🔗 Shared link:
{sharedCartUrl}

_*Thank you for choosing Kelor Original Clothing. An advisor will assist you shortly.*_
```

### 4.3 Reglas Estrictas de Formateo
1. **Regla de Variantes**:
   - Con color y/o talla: `▫️ *{cant}x* {nombre} _({variantes})_: *{precio}*`
   - Sin color ni talla: `▫️ *{cant}x* {nombre}: *{precio}*` (cero paréntesis vacíos).
2. **Regla de Cupón**:
   - Si `appliedCouponCode` existe y `discountAmount > 0`: se renderiza la línea completa con emoji `🎟️`.
   - Si no hay cupón: la línea se omite al 100% (cero líneas vacías o valores `-RD$0.00`).
3. **Regla de Envío**:
   - `shippingCost > 0`: `Envío: RD$350.00` / `Shipping: RD$350.00`
   - `shippingCost === 0`: `Envío: Gratis` / `Shipping: Free`
4. **Regla de Regex de Enlace Retrocompatible**:
   - La etiqueta se genera como:
     - `es`: `"🔗 Enlace compartido:\n" + url`
     - `en`: `"🔗 Shared link:\n" + url`
   - Se omite cualquier asterisco `*` en `Enlace compartido:` para asegurar que la regex `/Enlace compartido:\s*http/` evalúe a `true` sin fricción.

---

## 5. Seguridad

1. **Validación de Entradas**:
   - Todos los strings de entrada (`name`, `color`, `size`, `appliedCouponCode`, `deliveryMethodLabel`) se sanean con `.trim()` y se escapan contra saltos de línea inyectados maliciosamente (`\r`, `\n` reemplazados por espacios).
2. **Codificación URL Segura**:
   - Toda llamada a deep links de WhatsApp o Mailto utiliza `encodeURIComponent(text)` de forma estricta. Ningún parámetro de query string se concatena en bruto.
3. **Sanitización de Números Telefónicos**:
   - Los números de teléfono se normalizan extrayendo exclusivamente dígitos (`replace(/\D/g, "")`). Se previenen inyecciones de esquemas no estándar.
4. **Sin Exposición de Secretos**:
   - La operación es 100% client-side. No se manejan tokens de API secretos ni credenciales en el cliente; el token `token` del carrito compartido es el token público/temporal ya implementado en el sistema de sesiones de Kelor.

---

## 6. Plan de Implementación

### Fase 1: Arquitectura y DevOps (`backend-dev`)
- **Tarea B-01**: `[Seguro]` Justificación técnica y validación de impacto nulo en Backend C# / SQL Server (la feature opera 100% en el frontend Next.js).
- **Tarea B-02**: Verificar que las reglas de compilación, typechecking y tests de frontend en el pipeline CI/CD o build local no tengan advertencias bloqueantes (`npm run build` / `npm test`).

### Fase 2: Componentes de Interfaz y Lógica (`frontend-dev`)
- **Tarea F-01**: Crear el helper puro `frontend/src/lib/whatsapp-cart-message.ts` implementando `buildWhatsappCartMessage` y `buildWhatsappShareLinks`, respetando contratos bilingües y reglas de formato de WhatsApp.
- **Tarea F-02**: Refactorizar `CartCheckoutView.tsx`:
  - Reemplazar el ensamble de texto en `sharePayload` (`useMemo`) con `buildWhatsappCartMessage`.
  - Reemplazar el ensamble de texto en `onSubmitWhatsappFlow` con `buildWhatsappCartMessage`.
  - Conectar ambos al helper de links `buildWhatsappShareLinks`.
- **Tarea F-03**: Crear el componente `frontend/components/cart/WhatsappPreviewSnippet.tsx` con diseño mobile-first y tokens de diseño (`#1C1917`, `#A16207`, WhatsApp `#1a9f4b`) simulando la burbuja de chat e integrarlo en `CartShare.tsx` y en el recibo de checkout.
- **Tarea F-04**: Asegurar accesibilidad WCAG 2.1 AA: contraste ≥ 4.5:1, feedback dinámico de copiado con `aria-live="polite"`, iconos decorativos con `aria-hidden="true"` y objetivos táctiles ≥ 44px (48px en móvil).

### Fase 3: Pruebas y Aseguramiento de Calidad (`qa-engineer`)
- **Tarea Q-01**: Desarrollar la suite de pruebas unitarias `frontend/__tests__/lib/whatsapp-cart-message.test.ts` con cobertura de:
  - Generación en español (`es`) y en inglés (`en`).
  - Productos con variantes completas vs sin variantes.
  - Carrito con cupón vs sin cupón.
  - Envío con costo vs envío gratis.
  - Modalidad de entrega presente vs ausente.
  - Coincidencia con regex retrocompatible `/Enlace compartido:\s*http/`.
  - Codificación URL de WhatsApp (`wa.me`, `web.whatsapp.com`, `whatsapp://`).
- **Tarea Q-02**: Ejecutar la suite de tests de regresión preexistente `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx` y `CartCheckoutReceiptRegression.test.tsx` garantizando 100% de éxito.
- **Tarea Q-03**: Actualizar la documentación y verificar el checklist de criterios de aceptación de la spec.

---

## 7. Riesgos y Consecuencias

### Impactos Positivos
- **Consistencia Absoluta**: Centralización en una única fuente de la verdad para compartir y checkout.
- **Estética Boutique Superior**: Presentación pulcra, sofisticada y legible al primer vistazo en WhatsApp.
- **Mantenibilidad y Testabilidad**: Pruebas unitarias ultra-rápidas e independientes sin requerir simular React DOM completo.
- **Cero Regresiones**: Coincidencia garantizada con expresiones regulares de pruebas automatizadas previas.

### Riesgos y Mitigaciones
- **Riesgo 1**: `[Probable]` Longitud excesiva de URL al codificar carritos con más de 15 productos.
  - *Mitigación*: WhatsApp Web y wa.me soportan URLs de más de 4,000 caracteres. Además, el enlace persistente `APRO={cartCode}` permite reactivar el carrito en la web con un solo toque.
- **Riesgo 2**: `[Seguro]` Caracteres de formato markdown rotos por variantes con asteriscos o guiones accidentales.
  - *Mitigación*: Se limpian y escapan caracteres problemáticos en nombres de variantes antes de interpolar en la plantilla.

---

## 8. Supuestos Técnicos Adoptados (Modo Autónomo)
1. **Separador Estándar**: Se adopta la línea continua `──────────────────────────────` (Unicode `\u2500` x30) por compatibilidad universal en dispositivos móviles estrechos.
2. **Regex Retrocompatible**: La etiqueta `🔗 Enlace compartido:` no lleva asteriscos para no interferir con `\s*http`.
3. **Cupón Condicional**: Se excluye la línea de cupón si no hay cupón activo o el descuento es 0.
4. **Modalidad Opcional**: Se incluye `📦 *Modalidad:*` si se dispone de la etiqueta descriptiva, omitiéndose si no aplica.

---

ADR listo para aprobación del dueño.

---
Proyecto: [[KOC]]
