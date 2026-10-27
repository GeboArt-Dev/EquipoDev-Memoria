---
tags: [kelor, qa]
origen: "docs/qa/fix-checkout-whatsapp-direccion-referencia.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Informe de Aseguramiento de Calidad (QA)

- **Fix / Defecto**: `frontend#219` - Checkout CONTINUAR POR WHATSAPP: ocultar y dejar opcional el campo 'Dirección de referencia'
- **Fecha de Evaluación**: 2026-10-21
- **Responsable**: QA Engineer
- **Componentes Validados**:
  - `frontend/components/cart/CartCheckoutView.tsx`
  - `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`
  - `backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Veredicto Final**: **APROBADO**

---

## 1. Resumen Ejecutivo

Se ejecutó la validación técnica formal de la corrección del defecto `frontend#219` en el flujo de Checkout de Kelor Original Clothing. 

El defecto provocaba que, al seleccionar el canal "Continuar por WhatsApp" con la modalidad de "Envío Nacional" (retiro en terminal de transporte), el formulario exigiera de manera obligatoria una dirección física de referencia, bloqueando la habilitación del botón de envío de pedido para clientes que únicamente retiran en parada/terminal.

El parche técnico validado confirma:
1. **Ocultamiento y Condicionalidad de Dirección**: En WhatsApp con Envío Nacional, el campo de referencia domiciliaria fue removido de la interfaz y `whatsappRequiresAddress` se restringió exclusivamente a Entrega a Domicilio (`whatsappRequiresAddress = whatsappHomeDeliverySelected`), permitiendo enviar el pedido con provincia y terminal sin requerir dirección física.
2. **Preservación de Obligatoriedad en Entrega a Domicilio**: Cuando el usuario selecciona "Entrega a domicilio" en WhatsApp, el campo de dirección física completa continúa siendo estrictamente obligatorio antes de habilitar el botón de envío.
3. **No Regresión en Flujo Web**: El flujo "Continuar por la Web" permanece 100% inalterado, manteniendo su resumen de referencia de entrega y modal de configuración para envíos nacionales y a domicilio.
4. **Verificación Automatizada Completa**:
   - TypeScript `npx tsc --noEmit`: 0 errores.
   - Frontend Jest: 47 suites aprobadas, 191 tests aprobados (0 fallos), incluyendo los 8 tests especializados en `CartCheckoutViewWhatsapp.test.tsx`.
   - Backend .NET: 24 tests aprobados (0 fallos).

---

## 2. Matriz de Trazabilidad: Criterios Gherkin vs Tests

| Criterio de Aceptación (Gherkin) | Test Asociado | Resultado |
|---|---|:---:|
| **Criterio 1: Supresión de campo y obligatoriedad en WhatsApp Envío Nacional**<br>Dado un usuario en el checkout con canal WhatsApp y modalidad Envío Nacional,<br>Cuando visualiza el formulario de contacto,<br>Entonces no se renderiza el campo de dirección de referencia y el pedido puede enviarse completando únicamente nombre, teléfono, correo, provincia y terminal. | [`CartCheckoutViewWhatsapp.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx)<br>*(does not render reference address field in WhatsApp national shipping and allows submitting without it)* | **OK** |
| **Criterio 2: Obligatoriedad de dirección en WhatsApp Entrega a Domicilio**<br>Dado un usuario en el checkout con canal WhatsApp y modalidad Entrega a Domicilio,<br>Cuando completa zona y destino pero deja la dirección vacía,<br>Entonces el campo de dirección completa es visible y obligatorio (`*`), manteniendo deshabilitado el envío hasta completarlo. | [`CartCheckoutViewWhatsapp.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx)<br>*(requires address field in WhatsApp checkout when Entrega a Domicilio is selected)* | **OK** |
| **Criterio 3: No regresión del campo de referencia en flujo Web**<br>Dado un usuario en el checkout con el canal Web ("Continuar por la Web"),<br>Cuando selecciona modalidad Envío Nacional y abre la configuración de entrega,<br>Entonces el campo de dirección de referencia y su resumen se mantienen íntegros y operativos. | [`CartCheckoutViewWhatsapp.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx)<br>*(preserves reference address field and summary in Web checkout flow for national shipping)* | **OK** |
| **Criterio 4: Preservación de selección accesible de canales y teclado**<br>Dado un usuario que navega por teclado entre los canales Web y WhatsApp,<br>Cuando usa las teclas de flecha,<br>Entonces se alterna el canal seleccionado manteniendo roles ARIA `radiogroup` y `radio` accesibles. | [`CartCheckoutViewWhatsapp.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx)<br>*(allows keyboard navigation between channel radio options with arrow keys)* | **OK** |
| **Criterio 5: Validación de Tipos Estricta**<br>Dado el código TypeScript del monorepo frontend,<br>Cuando se ejecuta `npx tsc --noEmit`,<br>Entonces no se reportan errores de compilación ni discrepancias de tipos. | `npx tsc --noEmit` en `frontend`<br>*(código 0, 0 errores)* | **OK** |
| **Criterio 6: Suite Completa de Pruebas Frontend**<br>Dada la totalidad de suites de pruebas unitarias y de integración de frontend,<br>Cuando se ejecuta `npm test`,<br>Entonces las 47 suites y 191 pruebas finalizan con éxito sin regresiones colaterales. | `npm test` en `frontend`<br>*(47 test suites passed, 191 tests passed)* | **OK** |
| **Criterio 7: Suite Completa de Pruebas Backend**<br>Dada la suite de pruebas unitarias en .NET Framework 4.7.2 (`KelorMVC.Tests.csproj`),<br>Cuando se ejecuta `dotnet test`,<br>Entonces los 24 tests pasan exitosamente. | `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`<br>*(24 passed, 0 failed)* | **OK** |

---

## 3. Accesibilidad y Estados de Interfaz (WCAG 2.1 AA)

- **Campos de Formulario WhatsApp**: Las etiquetas y placeholders indican con claridad los campos obligatorios (`*`).
- **Navegación por Teclado**: Los controles de selección de canal implementan el patrón WAI-ARIA `radiogroup` con navegación completa mediante teclas de cursor (`ArrowUp`, `ArrowDown`, `ArrowLeft`, `ArrowRight`).
- **Regiones y Notificaciones**: Los mensajes de carga y feedback de catálogo utilizan elementos semánticos legibles por tecnología de asistencia.

---

## 4. Bugs Encontrados

| ID | Pasos para Reproducir | Comportamiento Esperado vs Obtenido | Severidad | Estado |
|---|---|---|---|---|
| - | Ningún bug detectado durante la validación técnica. | El formulario de WhatsApp en Envío Nacional permite tramitar pedidos sin exigir dirección domiciliaria; Entrega a Domicilio y flujo Web continúan funcionando según especificación. | - | N/A |

---

## 5. Veredicto Final

# **APROBADO**

---
Proyecto: [[KOC]]
