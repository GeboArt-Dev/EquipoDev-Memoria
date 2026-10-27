---
tags: [kelor, qa]
origen: "docs/qa/checkout-registro-cliente-existente-estado.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Informe de Aseguramiento de Calidad (QA)

- **Feature**: `checkout-registro-cliente-existente-estado` - Manejo de `ESTADO` de cliente existente en el panel de autenticación del checkout
- **Fecha de Evaluación**: 2026-10-22
- **Responsable**: QA Engineer
- **Referencias**: `docs/specs/checkout-registro-cliente-existente-estado.md`, `docs/adr/009-checkout-registro-cliente-existente-estado.md` (P-4 modificado: los CTA de WhatsApp prellenan solo los campos vacíos)
- **Componentes Validados** (rama `feat/checkout-registro-cliente-existente-estado`, cambios sin commit):
  - `frontend/src/lib/registro-existente-estado.ts` (nuevo)
  - `frontend/components/cart/CartCheckoutView.tsx` (panel de autenticación)
  - `frontend/__tests__/lib/registro-existente-estado.test.ts` (nuevo)
  - `frontend/__tests__/components/CartCheckoutExistingCustomerEstado.test.tsx` (nuevo, T01-T20)
  - `frontend/__tests__/components/CartCheckoutEstadoMatrixQA.test.tsx` (nuevo, escrito por QA: matriz Q-01 y seguridad)
  - `frontend/README.md`
- **Veredicto Final**: **APROBADO** (con la prueba manual visual Q-03 pendiente; ver sección 5)

---

## 1. Resultados de Ejecución

| Comando (en `frontend/`) | Resultado |
|---|---|
| `npx jest` | **58 suites passed, 306 tests passed, 0 failed** (antes de añadir los tests de QA: 57 suites, 288 tests) |
| `npx tsc --noEmit -p .` | **0 errores** (exit 0) |

Los tests de QA añaden 1 suite y 18 tests. Las advertencias `act(...)` de la consola provienen de los tests que no esperan las actualizaciones asíncronas finales y no hacen fallar la suite.

---

## 2. Q-01: Matriz de equivalencia 7 `ESTADO` x ES/EN (14 casos)

Acción de `/registro` = `AuthRegisterForm` (sin cambios; cubierta por `AuthRegisterExistingCustomer.test.tsx` y por el test de tabla de equivalencia del helper). Acción del checkout = verificada en `CartCheckoutEstadoMatrixQA.test.tsx` (`QA Q-01`), un caso por celda.

| ESTADO | Acción en `/registro` | Acción en el checkout | ES | EN |
|---|---|---|:---:|:---:|
| `NO_ENCONTRADO` | Aviso "sin coincidencia" y pasar a "Crear cuenta" | Texto propio y botón "Crear cuenta nueva" | OK | OK |
| `OTP_REQUERIDO` | Paso OTP | Paso OTP; sin acciones de asesor | OK | OK |
| `VALIDACION_ASESOR_REQUERIDA` | "Solicitar validación" | "Solicitar validación"; no se llama a `solicitarOtp` | OK | OK |
| `CUENTA_WEB_EXISTENTE` | "Iniciar sesión / Recuperar contraseña" | "Iniciar sesión" y "Recuperar contraseña" | OK | OK |
| `CORREO_EN_OTRA_CUENTA` | Ninguna acción de vinculación; corregir correo | Correo editable y CTA WhatsApp; sin "Solicitar validación" ni "Activar mi cuenta" | OK | OK |
| `ACTIVAR_CUENTA_EXISTENTE` | "Activar mi cuenta" | "Activar mi cuenta" (vía `registerUser`); no se crea cuenta | OK | OK |
| `SOLICITUD_REGISTRADA` | Confirmación; desaparece el botón | Confirmación con correo y "en este dispositivo"; CTA WhatsApp; desaparece el botón | OK | OK |

Resultado: **14 de 14 en verde**.

---

## 3. Matriz de Trazabilidad: Criterios Gherkin vs Tests

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|:---:|
| HU-01 Acción depende del ESTADO aunque cambie el mensaje | `T01`; `registro-existente-estado.test.ts` (7 estados) | OK |
| HU-01 Equivalencia con `/registro` (7 valores) | Matriz Q-01 (14 casos); test de equivalencia del helper | OK |
| HU-01 ESTADO ausente o no reconocido (mensaje, reintento, carrito intacto) | `T02`, `T03`, `T19`; QA `SEG reserva ES` | OK |
| HU-02 Ofrecer la solicitud (sin OTP, no bloqueante) | `T04`, `T20`; QA matriz `VALIDACION_ASESOR`; QA `SEG VALIDACION en paso OTP` | OK |
| HU-02 Enviar con los mismos datos y sin duplicados | `T05` (doble clic = 1 llamada, botón `disabled`) | OK |
| HU-02 Fallo al registrar permite reintentar | `T06` | OK |
| HU-03 Confirmación con correo, "en este dispositivo" y botón oculto | `T07` (ES/EN); QA matriz `SOLICITUD_REGISTRADA` | OK |
| HU-03 El carrito se conserva | `T08` (ES/EN; sin `writeCart`/`clearCart`) | OK |
| HU-04 Cuenta web existente en "He comprado antes" | `T01`; QA matriz `CUENTA_WEB_EXISTENTE` | OK |
| HU-04 Cuenta web existente en registro normal | `T09` | OK |
| HU-04 Iniciar sesión con el correo rellenado, sin navegar | `T10` | OK |
| HU-04 Tras iniciar sesión vuelve a la compra | `T11` | OK |
| HU-04 Recuperar contraseña (pestaña nueva, correo codificado) | `T12` (ES/EN); QA `SEG enlace recuperar` | OK |
| HU-05 Ofrecer activación sin cuenta duplicada | `T13`; QA matriz `ACTIVAR_CUENTA_EXISTENTE` | OK |
| HU-05 Activar continúa según el ESTADO con datos rellenados | `T14` (asesor), `T14b` (OTP) | OK |
| HU-06 Correo en otra cuenta (editable, sin acciones de vinculación, carrito intacto) | `T15`; QA matriz `CORREO_EN_OTRA_CUENTA` | OK |
| HU-07 Activación por OTP sin regresión | `T16`; QA matriz `OTP_REQUERIDO` | OK |
| HU-07 Cliente no encontrado | `T17`; QA matriz `NO_ENCONTRADO` | OK |
| HU-07 Bloqueo del alias "+" (incluida la vía "Activar mi cuenta" y "Solicitar validación") | `T18`; `CartCheckoutEmailAliasRegression.test.tsx`; QA `SEG alias "+"` | OK |
| HU-08 Textos en español e inglés | `T19`, `T19b`, `T20`; matriz Q-01 ES/EN | OK |
| P-4 (decisión del dueño): WhatsApp prellena solo campos vacíos | `T08` (prellena), `T08b` (no sobrescribe), `T15` | OK |

---

## 4. Q-02, Seguridad y Regresiones

| Verificación | Método | Resultado |
|---|---|:---:|
| `isExistingCustomerNotFoundMessage` ya no existe en `CartCheckoutView.tsx` | `grep` sin coincidencias; el diff muestra su eliminación | OK |
| Ningún `if` del panel de autenticación decide según el texto de `mensaje` | `grep "includes(" ` con `mensaje`/`message`: la única coincidencia (línea 1585) es del pago Azul, fuera del panel. En el panel, `mensaje` solo se pasa como texto a `applyCheckoutAuthEstado` (líneas 3600, 3623, 3688), que decide con `resolveRegistroExistenteAccion(estado)`. Los usos `mensaje \|\|` de las líneas 3863 y 3918 son los pasos OTP/confirmar, que ya existían y solo eligen el texto del aviso | OK |
| Alias "+" bloqueado, también por "Activar mi cuenta" y "Solicitar validación" | `hasPlusAlias` en `runCheckoutExistingLookup` y en `handleCheckoutAuthRequestAdvisor`; `T18` y test QA | OK |
| No se pide OTP en `VALIDACION_ASESOR_REQUERIDA` | `T04` y matriz: `solicitarOtp` sin llamadas; test QA con el estado en el paso OTP: no aparece el campo OTP | OK |
| El carrito no se modifica | `expectCartUntouched` en T02, T08, T15; el panel no importa `writeCart`/`clearCart` en sus manejadores | OK |
| "Recuperar contraseña": `target=_blank`, `rel="noopener noreferrer"`, correo con `encodeURIComponent` | Código (líneas ~8895) y `T12`, test QA | OK |
| Sin XSS | No hay `dangerouslySetInnerHTML` nuevo; correo y mensajes se renderizan como texto de React; la reserva ES quita etiquetas HTML y trunca a 220. Test QA con `<img onerror>` y 400 caracteres: no hay `<img>` y el texto es <= 225 | OK |
| Sin doble envío de la solicitud | Ref síncrona `checkoutAuthAdvisorInFlightRef` + `disabled`; `T05` | OK |

---

## 5. Q-03: Revisión mobile-first (por código)

**La prueba manual visual en navegador (320-390 px) queda PENDIENTE: no hay navegador disponible. No se ha validado el aspecto visual real, el orden de tabulación ni la lectura con lector de pantalla.**

Revisión del código (`CartCheckoutView.tsx`, líneas ~8856-8928):
- Objetivos táctiles: todos los botones y el enlace "Recuperar contraseña" llevan `min-h-11` (44 px).
- Foco visible: `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--accent)] focus-visible:ring-offset-2` en todos los controles nuevos.
- Estado deshabilitado: `disabled` + `aria-disabled` + `disabled:opacity-50` en "Solicitar validación", "Activar mi cuenta" y "Iniciar sesión".
- Distribución: botones a ancho completo en móvil; "Iniciar sesión" y "Recuperar contraseña" en `grid-cols-1 sm:grid-cols-2`.
- Enlace a pestaña nueva: texto `sr-only` `checkoutAuthOpensNewTab`.
- Aviso: se usa `InlineNotice`; `T04` verifica `role="status"` para el aviso de asesor (tono neutral). Los tonos `warning`/`danger` dependen de `InlineNotice`, sin cambios.

---

## 6. Q-04: README

`frontend/README.md` refleja el comportamiento:
- Se añadió la sección `### 📦 Nuevas Capacidades y Cambios (checkout-registro-cliente-existente-estado)`, correcta (decisión por `ESTADO`, textos propios y reserva, WhatsApp con prellenado solo de campos vacíos, login y recuperación).
- Faltaban las filas de la tabla `### 🔧 Referencia Técnica de Funciones y Hooks`. QA añadió 9 filas (3 funciones del helper y 6 funciones de `CartCheckoutView`), con una frase cada una.

---

## 7. Bugs Encontrados

| ID | Pasos para Reproducir | Esperado vs Obtenido | Severidad |
|---|---|---|---|
| - | Ningún defecto bloqueante. | - | - |

### Observaciones (no bloqueantes)
1. **Límite de 3 solicitudes pendientes (P-2, aprobado)**: el backend responde `resultado = 0` sin `ESTADO`; en ES se muestra su mensaje con tono `warning` y en EN el texto genérico. Se comporta como lo aprobó el dueño.
2. **Prueba manual visual Q-03 pendiente**: debe hacerla una persona en 320-390 px, con lector de pantalla, antes de producción.
3. **Deuda R-6**: `AuthRegisterForm` sigue sin usar el helper; la equivalencia depende de los tests (matriz Q-01 y `AuthRegisterExistingCustomer.test.tsx`).
4. **Ruido de consola**: los tests de integración emiten advertencias `act(...)` sin efecto en el resultado.

---

## 8. Veredicto Final

**APROBADO.** Todos los criterios Gherkin de HU-01 a HU-08 y la decisión P-4 tienen test y están en verde (306/306, `tsc` sin errores). La única pendiente es la prueba manual visual Q-03.

---
Proyecto: [[KOC]]
