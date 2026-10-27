---
tags: [kelor, qa]
origen: "docs/qa/fix-enlace-carrito-compartido-whatsapp.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Informe de Aseguramiento de Calidad (QA)

- **Fix / Defecto**: Enlace de carrito compartido vacío y omisión de datos del carrito hacia el agente de WhatsApp
- **Fecha de Evaluación**: 2026-10-21
- **Responsable**: QA Engineer
- **Componentes Validados**:
  - `frontend/components/cart/CartCheckoutView.tsx`
  - `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`
  - `backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Veredicto Final**: **APROBADO**

---

## 1. Resumen Ejecutivo

Se ejecutó la validación técnica formal de la corrección del defecto de omisión de datos en el enlace de carrito compartido y despacho hacia WhatsApp en Kelor Original Clothing.

### Causas Raíz Validadas (RCA)
1. **Fallback de origen resiliente**: `shareOrigin` en React se inicializaba como `""`, provocando que si el usuario enviaba el pedido antes de que el efecto local actualizara el estado, `buildSharedCartUrl` y `sharePayload` resolvieran `""`, omitiendo la URL del carrito compartido. Ahora se implementó una resolución resiliente con fallback directo a `typeof window !== "undefined" && window.location.origin ? window.location.origin : ""`.
2. **Inclusión obligatoria del parámetro `text` y teléfono**: Cuando el backend devolvía `AGENTE_ASIGNADO.whatsappUrl` con o sin parámetros de consulta (por ejemplo `https://wa.me/18095550101` o `https://wa.me/18095550999?source=crm`), anteriormente se sobrescribía el enlace perdiendo el parámetro `?text=${encodedShareText}`. Con el parche, se normaliza el teléfono del asesor (`effectivePhone`) y se garantiza que tanto `tokenizedWhatsappWebHref`, `tokenizedWhatsappDesktopHref` como `tokenizedWhatsappAppHref` incluyan siempre el teléfono del asesor y el texto del carrito codificado.
3. **Condicionalidad del rotulado de enlace**: En `shareText`, la línea de enlace se condicionó estrictamente a `sharedCartUrl ? `${labels.linkLabel}: ${sharedCartUrl}` : ""` evitando texto residual huérfano.

### Ejecución de Pruebas Automatizadas
- **TypeScript Typecheck (`npx tsc --noEmit`)**: 0 errores de compilación de tipos.
- **Frontend Jest Suite (`npm test`)**: 47 suites pasadas de 47 (193 tests pasados, 0 fallados), incluyendo los 10 tests de `CartCheckoutViewWhatsapp.test.tsx`.
- **Backend .NET Suite (`dotnet test`)**: 24 tests pasados de 24 (0 fallados).

---

## 2. Matriz de Trazabilidad: Criterios Gherkin vs Tests

| Criterio de Aceptación (Gherkin) | Test Asociado | Resultado |
|---|---|:---:|
| **Criterio 1: Resolución Resiliente de URL de Carrito Compartido**<br>Dado un usuario en el checkout con artículos en el carrito,<br>Cuando se genera la orden o el enlace para compartir antes de que el estado `shareOrigin` sincronice,<br>Entonces `buildSharedCartUrl` y `sharePayload` utilizan el origen efectivo (`window.location.origin`), produciendo una URL canónica válida con código APRO y token. | [`CartCheckoutViewWhatsapp.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx)<br>*(includes assigned agent phone and full shared cart URL in WhatsApp order links and payload text)* | **OK** |
| **Criterio 2: Preservación de Teléfono y Carrito ante URL Base sin Parámetros**<br>Dado un asesor asignado cuya URL de WhatsApp viene como `https://wa.me/1809xxxxxxx` sin parámetros de consulta,<br>Cuando el usuario envía el pedido asistido por WhatsApp,<br>Entonces los enlaces generados (`tokenizedWhatsappWebHref`, `whatsapp://`, etc.) conservan el teléfono del asesor y adjuntan `?text=` con los productos, subtotales y enlace del carrito. | [`CartCheckoutViewWhatsapp.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx)<br>*(includes assigned agent phone and full shared cart URL in WhatsApp order links and payload text)* | **OK** |
| **Criterio 3: Preservación de Parámetros Previos del Asesor con Parámetro Text**<br>Dado un asesor asignado cuya URL contiene parámetros de consulta existentes (ej. `?source=crm`),<br>Cuando se genera el enlace de despacho de WhatsApp,<br>Entonces se concatena correctamente el parámetro `&text=` con el carrito codificado sin corromper la URL ni perder el teléfono. | [`CartCheckoutViewWhatsapp.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx)<br>*(preserves advisor phone and attaches encoded cart text even when advisor whatsappUrl has existing query params)* | **OK** |
| **Criterio 4: Integridad en Recibo y Apertura Automática**<br>Dado un pedido enviado exitosamente por WhatsApp,<br>Cuando se abre la conversación y se muestra el recibo post-envío en pantalla,<br>Entonces tanto la llamada a `window.open` como el enlace del recibo (`Abrir conversación de WhatsApp`) contienen el número telefónico del asesor y el texto completo del carrito con la URL compartida. | [`CartCheckoutViewWhatsapp.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx)<br>*(includes assigned agent phone and full shared cart URL in WhatsApp order links and payload text)* | **OK** |
| **Criterio 5: Validación Estricta de Tipos TypeScript**<br>Dado el monorepo de Frontend,<br>Cuando se ejecuta `npx tsc --noEmit`,<br>Entonces no se reporta ninguna incompatibilidad de tipos ni regresión en componentes. | `npx tsc --noEmit` en `frontend`<br>*(código 0, 0 errores)* | **OK** |
| **Criterio 6: Cobertura Total de Regresión Frontend**<br>Dada la suite completa de pruebas unitarias y de integración de Frontend,<br>Cuando se ejecuta `npm test`,<br>Entonces todas las suites y pruebas pasan sin regresiones colaterales. | `npm test` en `frontend`<br>*(47 test suites passed, 193 tests passed)* | **OK** |
| **Criterio 7: Cobertura de Regresión Backend**<br>Dada la suite de pruebas unitarias en C# .NET (`KelorMVC.Tests.csproj`),<br>Cuando se ejecuta `dotnet test`,<br>Entonces los 24 tests de controladores y balanceador de WhatsApp pasan exitosamente. | `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`<br>*(24 passed, 0 failed)* | **OK** |

---

## 3. Accesibilidad y Estados de Interfaz (WCAG 2.1 AA)

- **Recibo de confirmación de WhatsApp**: El bloque de recibo utiliza el rol y nombre accesible adecuado (`role="link"`, `name="Abrir conversación de WhatsApp"`).
- **Enlaces a cliente externo**: Los enlaces externos y el disparador de apertura en nueva pestaña conservan los atributos `rel="noopener noreferrer"`.
- **Feedback visual y auditivo**: Las notificaciones de estado y éxito del registro de pedido por WhatsApp continúan empleando atributos ARIA legibles por lectores de pantalla.

---

## 4. Bugs Encontrados

| ID | Pasos para Reproducir | Comportamiento Esperado vs Obtenido | Severidad | Estado |
|---|---|---|---|---|
| - | Ningún bug detectado durante la validación técnica. | Los enlaces de WhatsApp y el recibo de compra incluyen de forma incondicional el teléfono del asesor y el texto del carrito con el enlace compartido completo. | - | N/A |

---

## 5. Veredicto Final

**APROBADO**

---
Proyecto: [[KOC]]
