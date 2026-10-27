---
tags: [kelor, adr]
origen: "docs/adr/009-checkout-registro-cliente-existente-estado.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# 009. Manejo de ESTADO de Cliente Existente en el Panel de Autenticación del Checkout

- **Estado:** Aprobado por el dueño (2026-10-22), P-1 a P-3 tal como están redactados; P-4 modificado (prellenar el formulario de WhatsApp)
- **Fecha:** 2026-10-21
- **Autor:** Software Architect
- **Entradas analizadas:**
  - `docs/specs/checkout-registro-cliente-existente-estado.md` (incluida la sección 7, "Decisiones del dueño")
  - `frontend/components/cart/CartCheckoutView.tsx`
  - `frontend/components/auth/AuthRegisterForm.tsx`
  - `frontend/components/auth/AuthPasswordRecoveryView.tsx`
  - `frontend/src/services/api.ts`
  - `frontend/src/lib/auth-store.ts`
  - `frontend/lib/routes.ts`
  - `frontend/components/ui/InlineNotice.tsx`
  - `backend/CapaPresentacionTienda/Controllers/ClienteController.cs` (solo lectura, para verificar el contrato)
  - `DataBaseMs/store procedure/dbo.CLIENTE_VINCULACION_SOLICITUD_INSERTAR_WEB.StoredProcedure.sql` (solo lectura)
  - `frontend/__tests__/components/CartCheckoutEmailAliasRegression.test.tsx`
  - `frontend/__tests__/components/AuthRegisterExistingCustomer.test.tsx`

---

## 1. Contexto

`[Seguro]` El "modal" de autenticación del checkout es, en realidad, un panel en línea dentro del aside de `CartCheckoutView.tsx`. Se muestra cuando `checkoutShowAuthSection && webCheckoutSelected && !isAuthenticated` (aprox. líneas 8340-8656). Su envío lo gestiona `onSubmitCheckoutAuth` (aprox. 3474-3809). En este ADR se le sigue llamando "modal", igual que en la spec.

`[Seguro]` Comportamiento actual que provoca el problema:
1. **Paso "lookup" de "He comprado antes en KELOR"** (aprox. 3561-3628). Cuando `buscarClienteRegistroExistente` falla, el código decide con `isExistingCustomerNotFoundMessage(backendMessage)`, es decir, adivinando por el texto. Todo lo demás se muestra como error `danger`. Ante `VALIDACION_ASESOR_REQUERIDA` no hay ninguna acción posible y el cliente queda bloqueado.
2. **Registro normal** (aprox. 3752-3775). Solo trata `activation_required`. Los errores `existing_customer_detected` y `account_exists`, que `registerUser` ya obtiene a partir de `ESTADO` (`auth-store.ts`, aprox. 636-647), acaban en `mapCheckoutAuthError`, que solo pinta el texto.
3. **Mensajes del backend**. Llegan siempre en español (`ResolveRegistroMensaje` en `ClienteController.cs`, aprox. 874-889), también en el sitio en inglés.

`[Seguro]` Contrato real del backend (verificado en `ClienteController.cs`):

| Endpoint (cliente API) | `resultado = 1` | `resultado = 0` con `ESTADO` | `resultado = 0` sin `ESTADO` |
|---|---|---|---|
| `buscarClienteRegistroExistente` | `ESTADO = OTP_REQUERIDO` + `data` | `NO_ENCONTRADO`, `VALIDACION_ASESOR_REQUERIDA`, `CUENTA_WEB_EXISTENTE`, `CORREO_EN_OTRA_CUENTA` | validación de entrada, cuenta restringida |
| `solicitarOtpRegistroExistente` | OTP enviado | cualquier estado distinto de `OTP_REQUERIDO` | validación, restringida, fallo de envío |
| `solicitarVinculacionRegistroExistente` | `ESTADO = SOLICITUD_REGISTRADA` | cualquier estado distinto de `VALIDACION_ASESOR_REQUERIDA` | validación, restringida, fallo de inserción y **límite de 3 pendientes** |
| `registrarClienteTienda` (vía `registerUser`) | alta | `ACTIVAR_CUENTA_EXISTENTE`, `CUENTA_WEB_EXISTENTE`, `CORREO_EN_OTRA_CUENTA` | otros |

`[Seguro]` Solicitudes repetidas (decisión 5 del dueño): el procedimiento almacenado devuelve el `ID` de la solicitud pendiente que ya existe (`@RESULTADO > 0`). El controlador responde entonces `resultado = 1`, `ESTADO = SOLICITUD_REGISTRADA` con el mensaje estándar, así que el frontend ya lo recibe como confirmación. En cambio, el límite de 3 pendientes devuelve `resultado = 0` **sin `ESTADO`**. Ver el punto P-2 en la sección 8.

`[Seguro]` La página de recuperación (`AuthPasswordRecoveryView.tsx`, línea 132) ya lee `?email=` para prellenar el correo. `CartCheckoutView` ya calcula `forgotPasswordPath = getForgotPasswordPath(locale)` (línea 1929).

`[Seguro]` El carrito vive en `localStorage` (`src/lib/cart-store.ts`). Ninguna de las acciones de este ADR lo escribe ni lo limpia. Para cambiar al canal WhatsApp basta con `setCheckoutChannel("WHATSAPP")`, que ya existe (línea 7643) y no toca el carrito.

### Historias de usuario cubiertas
- **HU-01 (Must):** la decisión se toma por `ESTADO`, hay equivalencia con `/registro` y existe una respuesta de reserva para `ESTADO` ausente o desconocido.
- **HU-02 (Must):** "Solicitar validación" dentro del modal.
- **HU-03 (Must):** confirmación que incluye el correo, indica que el carrito se conserva "en este dispositivo" y ofrece WhatsApp como alternativa.
- **HU-04 (Must):** "Iniciar sesión" con el correo prellenado en el mismo modal, y "Recuperar contraseña" en una pestaña nueva.
- **HU-05 (Must):** "Activar mi cuenta" desde el registro normal.
- **HU-06 (Should):** orientación ante `CORREO_EN_OTRA_CUENTA`, con el correo editable y CTA de WhatsApp.
- **HU-07 (Must):** sin regresión en OTP, en `NO_ENCONTRADO` ni en el bloqueo del alias "+".
- **HU-08 (Must):** textos ES/EN propios del frontend.

---

## 2. Decisión

`[Seguro]` La decisión tiene tres partes:
1. Se crea un **helper puro** `frontend/src/lib/registro-existente-estado.ts`, que traduce `ESTADO` (o el código de error de `registerUser`) a una **acción**.
2. `CartCheckoutView.tsx` se refactoriza **solo en el panel de autenticación** para usar ese helper en todas las respuestas de los cuatro endpoints implicados.
3. **`AuthRegisterForm.tsx` no se modifica en esta iteración.** La equivalencia con `/registro` se garantiza con una matriz de tests: los del helper, más los de `AuthRegisterExistingCustomer.test.tsx`, que no cambian.

### 2.1 Por qué un helper compartible sin migrar todavía `AuthRegisterForm`
- `[Seguro]` El helper elimina del checkout cualquier decisión basada en el texto (métrica "cero decisiones por texto") y permite probar los 7 estados más los casos ausente y desconocido en milisegundos, sin renderizar un componente de unas 8.700 líneas.
- `[Seguro]` `AuthRegisterForm` ya cumple la spec para los 7 estados (ver la tabla de equivalencia de la sección 4.3) y tiene tests propios en verde. La spec (sección 5) excluye cambiar `/registro`, salvo para mantener la equivalencia, y esa equivalencia ya existe.
- `[Probable]` Migrar `AuthRegisterForm` al helper no aporta valor al cliente en esta iteración y abre un segundo frente de regresión en el flujo que hoy funciona. Queda como deuda explícita (sección 7, R-6). El helper se diseña para que esa migración posterior sea mecánica.

### 2.2 Componentes afectados y archivos

| Acción | Archivo | Propósito |
|---|---|---|
| **Crear** | `frontend/src/lib/registro-existente-estado.ts` | Helper puro: `normalizeRegistroExistenteEstado`, `resolveRegistroExistenteAccion` y `resolveRegistroErrorAccion`. Sin React ni efectos secundarios. |
| **Crear** | `frontend/__tests__/lib/registro-existente-estado.test.ts` | Matriz unitaria del helper: 7 estados, ausente, desconocido, normalización de mayúsculas y espacios, y códigos de error. |
| **Modificar** | `frontend/components/cart/CartCheckoutView.tsx` | Nuevas claves ES/EN en `labelsByLocale`. Estado `checkoutAuthExistingAction` y guardas de envío. Extraer `runCheckoutExistingLookup`. Nuevos manejadores (asesor, activar, pasar a login, WhatsApp). Ramas de `registerUser`. Render de las acciones. Eliminar `isExistingCustomerNotFoundMessage`. |
| **Crear** | `frontend/__tests__/components/CartCheckoutExistingCustomerEstado.test.tsx` | Tests de integración del panel por `ESTADO` e idioma, con el patrón de mocks de `CartCheckoutEmailAliasRegression.test.tsx`. |
| **Verificar sin cambios** | `frontend/__tests__/components/CartCheckoutEmailAliasRegression.test.tsx`, `CartCheckoutViewWhatsapp.test.tsx`, `CartCheckoutReceiptRegression.test.tsx`, `AuthRegisterExistingCustomer.test.tsx` | Regresión: alias "+", canal WhatsApp, recibo y equivalencia con `/registro`. |
| **Sin cambios** | `frontend/components/auth/AuthRegisterForm.tsx`, `frontend/src/lib/auth-store.ts`, `frontend/src/services/api.ts`, backend y base de datos | Fuera de alcance. Los tipos y contratos actuales son suficientes. |

---

## 3. Alternativas descartadas

### Alternativa A: lógica en línea dentro de `CartCheckoutView.tsx`, sin helper
- `[Seguro]` Repetiría el `switch` de `ESTADO` en al menos cuatro puntos: lookup, OTP, vinculación y registro normal, dentro de un componente gigante. Probar los 9 casos del contrato exigiría renderizar el checkout completo en cada uno, con tests lentos y frágiles. Además, una segunda copia de la tabla, separada de `/registro`, tiende a divergir.

### Alternativa B: helper compartido y migrar `AuthRegisterForm` en la misma iteración
- `[Probable]` Garantiza la equivalencia de forma estructural, pero modifica un flujo en producción que ya cumple la spec, duplica la superficie de QA y contradice "prefiere la solución más simple" y la sección 5 de la spec. El beneficio, una única fuente de verdad también en `/registro`, puede obtenerse después sin coste adicional porque el helper ya existe.

### Alternativa C: añadir `estado` a `AuthResult` en `auth-store.registerUser`
- `[Seguro]` `registerUser` ya traduce `ACTIVAR_CUENTA_EXISTENTE` → `existing_customer_detected` y `CUENTA_WEB_EXISTENTE` → `account_exists` de forma biunívoca, así que exponer `estado` no añade información útil para las acciones del registro normal. Tocar `auth-store` (usado por login, sesión y registro) no compensa el riesgo.

### Alternativa D: reutilizar `/registro` redirigiendo o abriendo un iframe desde el checkout
- `[Seguro]` Saca al cliente del checkout, lo que contradice el objetivo de la spec y HU-04 ("no sale de la pantalla de checkout").

---

## 4. Contratos

### 4.1 Helper `frontend/src/lib/registro-existente-estado.ts` (ilustrativo)

```typescript
import type { RegistroExistenteEstado } from "@/src/services/api";

export type RegistroExistenteAccion =
  | "solicitar_otp"         // OTP_REQUERIDO
  | "solicitar_asesor"      // VALIDACION_ASESOR_REQUERIDA
  | "iniciar_sesion"        // CUENTA_WEB_EXISTENTE
  | "corregir_correo"       // CORREO_EN_OTRA_CUENTA
  | "activar_cuenta"        // ACTIVAR_CUENTA_EXISTENTE
  | "crear_cuenta"          // NO_ENCONTRADO
  | "solicitud_registrada"  // SOLICITUD_REGISTRADA
  | "desconocido";          // ausente o fuera de los 7 valores

/** trim + toUpperCase; devuelve null si no es uno de los 7 valores. */
export function normalizeRegistroExistenteEstado(value: unknown): RegistroExistenteEstado | null;

/** Decide solo por ESTADO; nunca recibe ni inspecciona el texto del mensaje. */
export function resolveRegistroExistenteAccion(estado: unknown): RegistroExistenteAccion;

/** Códigos de registerUser: existing_customer_detected -> activar_cuenta,
 *  account_exists -> iniciar_sesion; cualquier otro -> desconocido. */
export function resolveRegistroErrorAccion(errorCode: unknown): RegistroExistenteAccion;
```

Reglas del helper:
- La firma no admite `mensaje`. Esto es una garantía de tipos de que la decisión no se basa en el texto.
- `isExistingCustomerNotFoundMessage` se **elimina** de `CartCheckoutView.tsx`. Sigue existiendo en `AuthRegisterForm.tsx`, que no se toca.

### 4.2 Estado nuevo en `CartCheckoutView`

| Estado / ref | Tipo | Uso |
|---|---|---|
| `checkoutAuthExistingAction` | `"none" \| "advisor" \| "account_exists" \| "activate" \| "email_other_account" \| "request_registered"` | Qué acciones se pintan bajo el formulario. |
| `checkoutAuthAdvisorSubmitting` | `boolean` | Deshabilita "Solicitar validación" y cambia su texto. |
| `checkoutAuthAdvisorInFlightRef` | `React.useRef<boolean>` | Guarda síncrona contra el doble clic antes de que se vuelva a renderizar (mismo patrón que `checkoutInFlightRef`). |

- `checkoutAuthExistingNoMatch` se mantiene tal cual para `NO_ENCONTRADO`, para no alterar el flujo existente.
- `checkoutAuthExistingAction` vuelve a `"none"` en estos casos:
  - al iniciar `onSubmitCheckoutAuth`;
  - al cambiar de pestaña Login/Registro;
  - al marcar o desmarcar "He comprado antes en KELOR";
  - al editar el correo o el teléfono.
- **No** se reinicia dentro de `resetCheckoutAuthExistingFlow`. Ese callback lo dispara un efecto (líneas 2167-2171) y el reinicio podría coincidir con las acciones del registro normal (`activate` y `account_exists`, con `checkoutAuthExistingCustomer = false`).

### 4.3 Tabla de contrato: `ESTADO` o error → qué ve el cliente → acción ofrecida

Textos: según la decisión 6 del dueño, para los 7 estados se muestra **siempre el texto propio del frontend** (ES/EN) y nunca `mensaje`. Los datos que se interpolan (`{email}`) salen del estado del formulario, no del mensaje.

| # | Flujo | Disparador | Tono `InlineNotice` | Texto (clave) | Acción ofrecida | Equivalencia `/registro` |
|---|---|---|---|---|---|---|
| 1 | He comprado antes | `buscar` responde `resultado = 1` (`OTP_REQUERIDO` o sin `ESTADO`) y `solicitarOtp` responde ok | `neutral` | `checkoutAuthExistingOtpHint` (existente) | Paso OTP, igual que hoy. Después, "ready" y confirmar | Igual (paso OTP) |
| 2 | He comprado antes | `ESTADO = NO_ENCONTRADO` | `danger` (como hoy) | `checkoutAuthExistingNoMatch` (existente) | Botón "Crear cuenta nueva" (existente) → registro normal | Igual |
| 3 | He comprado antes | `ESTADO = VALIDACION_ASESOR_REQUERIDA` (en `buscar` o en `solicitarOtp`) | `neutral` (role `status`, no bloquea) | `checkoutAuthEstadoAdvisorRequired` | Botón "Solicitar validación". **No** se llama a `solicitarOtpRegistroExistente` si vino de `buscar` | Igual (`existingAction = "advisor"`) |
| 4 | He comprado antes / Crear cuenta / respuesta a la vinculación | `ESTADO = CUENTA_WEB_EXISTENTE`, o `registerUser` → `account_exists` | `warning` | `checkoutAuthEstadoAccountExists` | "Iniciar sesión" (cambia el mismo panel a login con el correo prellenado) + "Recuperar contraseña" (pestaña nueva, `?email=`) | Igual (`account_exists`) |
| 5 | He comprado antes / respuesta a la vinculación | `ESTADO = CORREO_EN_OTRA_CUENTA` | `warning` | `checkoutAuthEstadoEmailOtherAccount` | Correo editable (no se deshabilita ningún campo) + CTA "Escribir por WhatsApp" (cambia al canal WhatsApp). Sin "Solicitar validación" ni "Activar mi cuenta" | Igual en acción: ninguna acción de vinculación; se corrige y se reintenta. El CTA de WhatsApp es un añadido de la decisión 7 |
| 5b | Crear cuenta | `registerUser` → `email_exists` (incluye `CORREO_EN_OTRA_CUENTA`) | `danger` | `checkoutAuthEmailExists` (existente, vía `mapCheckoutAuthError`) | Ninguna. Se corrige y se reintenta (sin cambios respecto a hoy) | Igual (`mapError(email_exists)`) |
| 6 | Crear cuenta | `registerUser` → `existing_customer_detected` (`ACTIVAR_CUENTA_EXISTENTE`) | `neutral` | `checkoutAuthEstadoActivateAccount` | Botón "Activar mi cuenta" → marca "He comprado antes", conserva correo y teléfono y ejecuta `runCheckoutExistingLookup`. Continúa según las filas 1-5. No se crea ninguna cuenta | Igual (`handleActivateExistingAccount`) |
| 7 | Vinculación | `solicitarVinculacion` responde `ESTADO = SOLICITUD_REGISTRADA` (incluida una solicitud pendiente reutilizada) | `success` | `checkoutAuthAdvisorRequestRegistered` con `{email}` + `checkoutAuthAdvisorWhatsappHint` | Desaparece "Solicitar validación". CTA "Terminar mi compra por WhatsApp" → `setCheckoutChannel("WHATSAPP")`. El carrito no se toca | Igual en acción (`existingAction = "none"` + aviso). El CTA de WhatsApp es un añadido de la decisión 2 |
| 8a | Vinculación | `resultado = 0` sin `ESTADO`, o con `OTP_REQUERIDO`, `VALIDACION_ASESOR_REQUERIDA` o un `ESTADO` desconocido | `warning` | Reserva (regla R-F) | "Solicitar validación" vuelve a estar habilitado para reintentar | Igual (`/registro` muestra el error y mantiene el botón) |
| 8b | Vinculación | `ESTADO = NO_ENCONTRADO` | `danger` | `checkoutAuthExistingNoMatch` | Botón "Crear cuenta nueva" | Comportamiento razonable; `/registro` solo muestra el error. Caso marginal por carrera |
| 9 | Cualquier flujo de esta tabla | `ESTADO` ausente con `resultado = 0`, o `ESTADO` fuera de los 7 valores, o `ACTIVAR_CUENTA_EXISTENTE` o `SOLICITUD_REGISTRADA` recibidos en lookup u OTP (fuera de contexto) | `danger` | Reserva (regla R-F) | Ninguna acción nueva. Correo y teléfono editables y botón principal habilitado para reintentar. El panel sigue abierto y el carrito no se toca | `/registro` muestra el mensaje |

**Regla de reserva R-F** (filas 8a y 9):
- `locale = es`: `mensaje` del backend pasado por `sanitizeText`, sin HTML y truncado a 220 caracteres (como `mapCheckoutAuthError`). Si viene vacío: `checkoutAuthEstadoUnknown`.
- `locale = en`: `checkoutAuthEstadoUnknown` siempre, porque el mensaje del backend está en español (decisión 6). Ver P-1.
- Las excepciones de red (`catch`) mantienen el comportamiento actual (`requestError.message || checkoutAuthBackendUnavailable`). No forman parte del contrato de `ESTADO`.

**Comportamiento tras `SOLICITUD_REGISTRADA`** (fila 7):
- El aviso dice que la solicitud se recibió, que un asesor confirmará la identidad y escribirá a `{email}` (el correo normalizado que se envió) y que el carrito sigue guardado **en este dispositivo**. No promete plazos (decisiones 1 y 3).
- El CTA de WhatsApp solo cambia `checkoutChannel`. El flujo de WhatsApp existente (horario, asesor, formulario) se encarga del resto, incluido el aviso de fuera de horario. No se prellenan datos en `whatsappForm`, para mantener mínima la superficie del cambio.
- Si el cliente cambia el correo o el teléfono, la acción vuelve a `"none"` y puede repetir la búsqueda.

### 4.4 Manejadores nuevos o modificados (contrato de comportamiento)

| Manejador | Entrada | Efecto |
|---|---|---|
| `runCheckoutExistingLookup(email, phone)` (extraído del paso "lookup") | Correo y teléfono normalizados | 1) Si `hasPlusAlias` es verdadero: `checkoutEmailAliasNotAllowed` y **no** se llama al backend. 2) `buscar`: si no es ok, resuelve la acción por `ESTADO` (tabla 4.3). 3) Si es ok: prellena los datos y llama a `solicitarOtp`. Si este no es ok, resuelve la acción por `ESTADO` (filas 3, 4, 5, 2 o 9). Si es ok, pasa al paso OTP. Lo usan el submit del paso "lookup" y "Activar mi cuenta". |
| `handleCheckoutAuthRequestAdvisor()` | Correo, teléfono y nombre del estado | Si la ref está activa, sale. Si no, activa la ref y `checkoutAuthAdvisorSubmitting`, y llama a `clienteApi.solicitarVinculacionRegistroExistente({ CORREO, CELULAR, NOMBRE })` con los **mismos** valores normalizados que se usaron en el lookup. Resuelve según las filas 7, 4, 5, 8a, 8b o 9. En `finally` libera la ref y el estado. |
| `handleCheckoutAuthActivateAccount()` | — | Ejecuta `setCheckoutAuthExistingCustomer(true)` y `setCheckoutAuthExistingStep("lookup")`, deja la acción en `"none"`, activa `checkoutAuthSubmitting` y llama a `runCheckoutExistingLookup`. |
| `handleCheckoutAuthSwitchToLogin()` | — | Ejecuta `setCheckoutAuthMode("login")` y `setCheckoutAuthExistingCustomer(false)`, deja la acción en `"none"`, limpia la contraseña y fija `checkoutAuthEmail = normalizeEmailAddress(checkoutAuthEmail)`. Muestra el aviso `neutral` `checkoutAuthSwitchedToLogin`. No usa `router.push` (no hay navegación). |
| "Recuperar contraseña" | — | `<Link href={`${forgotPasswordPath}?email=${encodeURIComponent(email)}`} target="_blank" rel="noopener noreferrer">`, con un texto `sr-only` `checkoutAuthOpensNewTab`. |
| `handleCheckoutAuthContinueWhatsapp()` | — | `setCheckoutChannel("WHATSAPP")`. No lee ni escribe el carrito. |
| Rama de `registerUser` en `onSubmitCheckoutAuth` | `result.error` | `resolveRegistroErrorAccion(result.error)`: `activar_cuenta` → fila 6, `iniciar_sesion` → fila 4. Cualquier otro código sigue el flujo actual (`activation_required` y luego `mapCheckoutAuthError`). |

### 4.5 Nuevas etiquetas (`labelsByLocale` de `CartCheckoutView.tsx`)

| Clave | ES | EN |
|---|---|---|
| `checkoutAuthEstadoAdvisorRequired` | Encontramos tu historial de compras, pero tu correo y tu teléfono no están vinculados al mismo perfil. Un asesor debe confirmar tu identidad antes de activar tu cuenta web. | We found your purchase history, but your email and phone are not linked to the same profile. An advisor must confirm your identity before activating your web account. |
| `checkoutAuthRequestAdvisor` | Solicitar validación | Request validation |
| `checkoutAuthRequestingAdvisor` | Enviando solicitud... | Sending request... |
| `checkoutAuthAdvisorRequestRegistered` | Recibimos tu solicitud. Un asesor confirmará tu identidad y te escribirá a {email}. Tu carrito sigue guardado en este dispositivo. | We received your request. An advisor will confirm your identity and write to you at {email}. Your cart is still saved on this device. |
| `checkoutAuthAdvisorWhatsappHint` | Si no quieres esperar, puedes terminar tu compra ahora por WhatsApp. | If you'd rather not wait, you can finish your purchase now on WhatsApp. |
| `checkoutAuthContinueWhatsapp` | Terminar mi compra por WhatsApp | Finish my purchase on WhatsApp |
| `checkoutAuthEstadoAccountExists` | Ya tienes una cuenta web con estos datos. Inicia sesión o recupera tu contraseña para continuar con tu compra. | You already have a web account with these details. Sign in or recover your password to continue your purchase. |
| `checkoutAuthLogin` | Iniciar sesión | Sign in |
| `checkoutAuthRecoverPassword` | Recuperar contraseña | Recover password |
| `checkoutAuthOpensNewTab` | (se abre en una pestaña nueva) | (opens in a new tab) |
| `checkoutAuthSwitchedToLogin` | Escribe tu contraseña para iniciar sesión y continuar con tu compra. | Enter your password to sign in and continue your purchase. |
| `checkoutAuthEstadoActivateAccount` | Ya compraste en KELOR con estos datos. Activa tu cuenta para conservar tus puntos y pedidos en lugar de crear una cuenta nueva. | You have bought from KELOR with these details. Activate your account to keep your points and orders instead of creating a new one. |
| `checkoutAuthActivateAccount` | Activar mi cuenta | Activate my account |
| `checkoutAuthEstadoEmailOtherAccount` | Este correo está registrado a nombre de otro cliente. Usa el correo con el que compraste o escríbenos por WhatsApp para ayudarte. | This email is registered to another customer. Use the email you bought with, or message us on WhatsApp for help. |
| `checkoutAuthContactWhatsapp` | Escribir por WhatsApp | Message us on WhatsApp |
| `checkoutAuthEstadoUnknown` | No pudimos validar tus datos. Revísalos e intenta de nuevo. | We could not validate your details. Please check them and try again. |

Se reutilizan sin cambios: `checkoutAuthExistingNoMatch`, `checkoutAuthExistingOtpHint`, `checkoutAuthExistingCreateNewAccount`, `checkoutAuthEmailExists` y `checkoutEmailAliasNotAllowed`. El fallback de OTP con el idioma en línea (líneas 3604-3606) puede pasar a una clave `checkoutAuthExistingOtpSendFailed` (ES "No se pudo enviar el código. Verifica tus datos e intenta de nuevo." / EN "Could not send the code. Check your details and try again."). Es opcional y no cambia el comportamiento.

### 4.6 Esquema de datos y migraciones
`[Seguro]` No aplica: no hay endpoints nuevos, ni cambios en la API, ni migraciones. Los contratos `clienteApi.*` existentes ya tipan `ESTADO?: RegistroExistenteEstado`.

---

## 5. Seguridad

1. **Autenticación y autorización:** sin cambios. Login, OTP y confirmación usan los mismos servicios. La vinculación la valida un asesor en el backend y el frontend no habilita ninguna cuenta.
2. **Validación de entradas:**
   - El correo y el teléfono se normalizan (`normalizeEmailAddress` y `normalizePhoneDigits(...).slice(0, 15)`) antes de cada llamada, también en "Activar mi cuenta" y "Solicitar validación".
   - El bloqueo del alias "+" se mantiene en el atributo `pattern` (validación nativa) y se **añade** dentro de `runCheckoutExistingLookup`, para que "Activar mi cuenta" no pueda saltárselo.
   - `ESTADO` pasa por una lista blanca (`normalizeRegistroExistenteEstado`). Un valor inesperado nunca habilita acciones.
3. **Salida:** el mensaje del backend (solo en la reserva ES) se pasa por `sanitizeText` y se le quitan las etiquetas HTML. React escapa el contenido y no se usa `dangerouslySetInnerHTML`.
4. **Datos personales en la URL:** "Recuperar contraseña" pone el correo en la query (`?email=`), igual que `/registro` hoy. Se mitiga con `rel="noopener noreferrer"`, que evita filtrar el `Referer` a terceros desde la pestaña nueva.
5. **Abuso:** la guarda síncrona (ref) y el botón deshabilitado evitan envíos duplicados. El backend ya deduplica las solicitudes pendientes y las limita a 3 por cliente.
6. **Secretos:** no se manejan secretos ni tokens nuevos. La operación es solo del cliente sobre endpoints públicos existentes.

---

## 6. Plan de implementación

### Fase 0: DevOps (`backend-dev`)
- **B-01:** confirmar que el impacto en backend y base de datos es nulo (no hay que modificar nada). Después del cambio de frontend, ejecutar `npm run lint`, `npx tsc --noEmit` y `npm test` en `frontend/` y comunicar el resultado.

### Fase 1: lógica pura (`frontend-dev`)
- **F-01:** crear `frontend/src/lib/registro-existente-estado.ts` según la sección 4.1, con documentación JSDoc en cada función.
- **F-02:** crear `frontend/__tests__/lib/registro-existente-estado.test.ts` con estos casos:
  - `it.each` de los 7 `ESTADO` → acción esperada (HU-01, equivalencia).
  - `undefined`, `null`, `""`, `"FOO"` y `123` → `desconocido` (HU-01, ausente o desconocido).
  - `" cuenta_web_existente "` → `iniciar_sesion` (normalización).
  - `resolveRegistroErrorAccion`: `existing_customer_detected` → `activar_cuenta`, `account_exists` → `iniciar_sesion`, `email_exists` y `register_failed` → `desconocido`.
  - Un test de tabla de equivalencia documentada que fije la correspondencia con las acciones de `AuthRegisterForm` (`advisor`, `account_exists`, `activate`, `no match`, `OTP`).

### Fase 2: panel de autenticación del checkout (`frontend-dev`), archivo `frontend/components/cart/CartCheckoutView.tsx`
- **F-03:** añadir las claves de la sección 4.5 en los bloques EN y ES de `labelsByLocale`. TypeScript obliga a que ambos bloques tengan las mismas claves (`CheckoutAuthLabels = ReturnType<...>`).
- **F-04:** añadir el estado `checkoutAuthExistingAction`, `checkoutAuthAdvisorSubmitting` y `checkoutAuthAdvisorInFlightRef`, y los reinicios de la sección 4.2 (pestañas, checkbox, `onChange` de correo y teléfono, inicio del submit).
- **F-05:** extraer `runCheckoutExistingLookup` del paso "lookup", aplicar la tabla 4.3 a las respuestas de `buscar` y de `solicitarOtp`, y eliminar `isExistingCustomerNotFoundMessage`. El flujo OTP, "ready" y confirmar (líneas 3631-3749) **no se modifica**.
- **F-06:** rama de `registerUser` con `resolveRegistroErrorAccion` (filas 4 y 6). `activation_required` y `mapCheckoutAuthError` quedan intactos.
- **F-07:** manejadores `handleCheckoutAuthRequestAdvisor`, `handleCheckoutAuthActivateAccount`, `handleCheckoutAuthSwitchToLogin` y `handleCheckoutAuthContinueWhatsapp` (sección 4.4).
- **F-08:** renderizar las acciones dentro del `<form>`, después del botón "Crear cuenta nueva" y antes del submit, todas con `type="button"`. El estilo copia el de `AuthRegisterForm` (líneas 1049-1084), adaptado a los tokens del panel (`rounded-full`, borde `--accent`). Accesibilidad WCAG 2.1 AA:
  - objetivos táctiles de al menos 44 px (`min-h-11`);
  - foco visible (`focus-visible:ring-2`);
  - `aria-disabled` y `disabled` mientras se envía la solicitud;
  - aviso con role `status` (tonos `neutral` y `success`) o `alert` (tonos `warning` y `danger`), a través de `InlineNotice`;
  - texto `sr-only` en el enlace que abre una pestaña nueva;
  - en móvil, botones en columna a ancho completo; desde `sm:`, "Iniciar sesión" y "Recuperar contraseña" en dos columnas.
- **F-09:** crear `frontend/__tests__/components/CartCheckoutExistingCustomerEstado.test.tsx`:
  - Reutilizar los mocks de `CartCheckoutEmailAliasRegression.test.tsx`.
  - Añadir `jest.mock('@/src/lib/auth-store', () => ({ ...jest.requireActual(...), registerUser: jest.fn(), loginUser: jest.fn() }))` y un `writeCart`/`clearCart` espía en el mock de `cart-store`.
  - Helper de navegación: canal Web → "Retiro en tienda" → "Continuar a cuenta" → pestaña "Registrarme".
  - Usar `describe.each(["es", "en"])` donde aplique.

| Test (`it`) | Mock clave | Verificación | Criterio de aceptación |
|---|---|---|---|
| T01 decide por ESTADO aunque cambie el mensaje | `buscar` → `{resultado:0, ESTADO:"CUENTA_WEB_EXISTENTE", mensaje:"texto inventado xyz"}` | Aparecen "Iniciar sesión" y "Recuperar contraseña"; "texto inventado xyz" no aparece | HU-01 esc. 1, HU-04 esc. 1 |
| T02 ESTADO ausente → mensaje y reintento | `buscar` → `{resultado:0, mensaje:"Correo y telefono validos son requeridos."}` | ES: se muestra el mensaje. Correo y teléfono habilitados y botón "Continuar" habilitado. `writeCart`/`clearCart` sin llamadas | HU-01 esc. 3 |
| T03 ESTADO desconocido | `ESTADO:"FOO"` | Igual que T02, sin acciones nuevas | HU-01 esc. 3 |
| T04 VALIDACION_ASESOR ofrece la solicitud sin OTP | `ESTADO:"VALIDACION_ASESOR_REQUERIDA"` | Botón "Solicitar validación". El aviso tiene role `status`. `solicitarOtpRegistroExistente` sin llamadas | HU-02 esc. 1 |
| T05 envío con los mismos datos y sin duplicados | vinculación con una promesa diferida | Se llama con `{CORREO, CELULAR}` iguales a los del lookup. El botón queda `disabled` mientras está pendiente. Un doble clic produce una sola llamada | HU-02 esc. 2 |
| T06 fallo de la solicitud permite reintentar | vinculación → `{resultado:0, mensaje:"Este cliente ya tiene solicitudes pendientes..."}` | Se muestra el mensaje (ES). El botón vuelve a estar habilitado | HU-02 esc. 3 |
| T07 confirmación tras SOLICITUD_REGISTRADA | vinculación → `{resultado:1, ESTADO:"SOLICITUD_REGISTRADA"}` | El texto contiene el correo, "en este dispositivo" / "on this device" y "Terminar mi compra por WhatsApp". Desaparece "Solicitar validación" | HU-03 esc. 1 |
| T08 el carrito se conserva y el CTA cambia a WhatsApp | igual que T07 + clic en el CTA | La radio WhatsApp tiene `aria-checked="true"`. Los productos renderizados (nombre, cantidad, talla y color) son idénticos antes y después. `writeCart`/`clearCart` sin llamadas | HU-03 esc. 2 |
| T09 CUENTA_WEB_EXISTENTE en registro normal | `registerUser` → `{ok:false, error:"account_exists"}` | Acciones "Iniciar sesión" y "Recuperar contraseña" | HU-04 esc. 2 |
| T10 Iniciar sesión con el correo prellenado | después de T01 o T09, clic en "Iniciar sesión" | La pestaña Login está activa. `#checkout-auth-email` tiene exactamente el correo escrito. `router.push`/`replace` sin llamadas | HU-04 esc. 3 |
| T11 tras iniciar sesión vuelve a la compra | T10 + `loginUser` → `{ok:true}` | `router.replace(checkoutPath)` y carrito sin cambios | HU-04 esc. 4 |
| T12 Recuperar contraseña en una pestaña nueva | T01 | `href` = `${getForgotPasswordPath(locale)}?email=<codificado>`, `target="_blank"`, `rel` contiene `noopener` | HU-04 esc. 5 |
| T13 ACTIVAR ofrece la activación sin duplicar la cuenta | `registerUser` → `existing_customer_detected` | Botón "Activar mi cuenta". `registerUser` se llama 1 sola vez | HU-05 esc. 1 |
| T14 Activar continúa según el ESTADO | T13 + `buscar` → `VALIDACION_ASESOR_REQUERIDA` (variante: ok + `solicitarOtp` ok) | Checkbox "He comprado antes" marcado. `buscar` se llama con el mismo correo y teléfono. Aparece "Solicitar validación" (variante: aparece el campo OTP) | HU-05 esc. 2 |
| T15 CORREO_EN_OTRA_CUENTA orienta sin acciones de vinculación | `ESTADO:"CORREO_EN_OTRA_CUENTA"` | Texto de orientación. El correo es editable. No hay "Solicitar validación" ni "Activar mi cuenta". Hay CTA "Escribir por WhatsApp". El carrito no cambia | HU-06 |
| T16 regresión OTP de extremo a extremo | `buscar` ok, `solicitarOtp` ok, `verificarOtp` ok, `confirmar` ok, `loginUser` ok | Paso OTP → ready → `router.replace(checkoutPath)` | HU-07 esc. 1 |
| T17 NO_ENCONTRADO → crear cuenta | `ESTADO:"NO_ENCONTRADO"` | Texto `checkoutAuthExistingNoMatch` y botón "Crear cuenta nueva". El clic desmarca "He comprado antes" | HU-07 esc. 2 |
| T18 alias "+" también vía Activar | `registerUser` → `existing_customer_detected` con el estado de correo forzado a `a+b@x.com` (o una prueba directa de `runCheckoutExistingLookup` mediante el submit con `noValidate`) | `buscar` sin llamadas y se muestra `checkoutEmailAliasNotAllowed` | HU-07 esc. 3 (además de los tests existentes en verde) |
| T19 textos EN sin restos en español | `locale:"en"`, mocks con `mensaje` en español | Botones y confirmación en inglés. El `mensaje` en español no aparece en el documento (incluida la reserva R-F) | HU-08 |
| T20 textos ES | `locale:"es"` | Botones y confirmación en español | HU-08 |

- **F-10:** ejecutar en verde, sin modificarlos, `CartCheckoutEmailAliasRegression.test.tsx`, `CartCheckoutViewWhatsapp.test.tsx`, `CartCheckoutReceiptRegression.test.tsx` y `AuthRegisterExistingCustomer.test.tsx`.

### Fase 3: QA y documentación (`qa-engineer`)
- **Q-01:** validar la matriz de equivalencia: 7 estados × ES/EN = 14 casos, comparando las acciones del checkout (T01-T20) con las de `/registro` (`AuthRegisterExistingCustomer.test.tsx` y prueba manual). Completar los tests esenciales que falten.
- **Q-02:** comprobar en `CartCheckoutView.tsx` que ningún `if` depende de `mensaje` en el panel de autenticación (buscar con grep `includes(` sobre mensajes) y que `isExistingCustomerNotFoundMessage` ya no existe en ese archivo.
- **Q-03:** prueba manual mobile-first (320-390 px): legibilidad del aviso, botones de al menos 44 px, orden de tabulación y lectura del aviso con lector de pantalla.
- **Q-04:** actualizar el README del frontend (sección de checkout o autenticación) con el comportamiento por `ESTADO` en el checkout y documentar el helper (JSDoc ya incluido en F-01). Emitir `docs/qa/checkout-registro-cliente-existente-estado.md`.

---

## 7. Riesgos y consecuencias

### Impactos positivos
- `[Seguro]` Desaparecen del checkout las decisiones basadas en el texto: los cambios de redacción en el backend dejan de romper el flujo.
- `[Seguro]` El cliente de tienda física puede pedir validación, activar su cuenta o iniciar sesión sin salir del checkout, y dispone de WhatsApp como alternativa inmediata.
- `[Probable]` El helper puro deja preparada una fuente de verdad única para migrar `/registro` después.

### Riesgos y mitigaciones
| # | Riesgo | Certeza | Mitigación |
|---|---|---|---|
| R-1 | Regresión en un componente de unas 8.700 líneas (deps de `useCallback`, cierres sobre estado obsoleto) | `[Probable]` | Cambios limitados al panel de autenticación. Extraer `runCheckoutExistingLookup` con `useCallback` y dependencias completas (exhaustive-deps del lint). No tocar los pasos OTP, "ready" y confirmar. T16 cubre el recorrido OTP completo. |
| R-2 | El efecto de las líneas 2167-2171 reinicia el flujo de cliente existente al cambiar de pestaña o de checkbox y podría borrar la acción o el paso al pasar a login o al activar | `[Probable]` | La acción vive fuera de `resetCheckoutAuthExistingFlow`. "Activar" fija `existingCustomer = true` antes del lookup, así que el efecto no se dispara. T10 y T14 lo verifican. |
| R-3 | Que "Activar mi cuenta" se salte el bloqueo del alias "+" | `[Probable]` | Comprobación de `hasPlusAlias` dentro de `runCheckoutExistingLookup` (T18). Los tests de alias existentes siguen en verde. |
| R-4 | Envío doble de "Solicitar validación" | `[Seguro]` | Ref síncrona + `disabled` (T05). El backend además deduplica. |
| R-5 | En EN se pierde el detalle de los errores sin `ESTADO` (por ejemplo, "Correo y telefono validos son requeridos.") | `[Seguro]` | Texto genérico EN coherente con la decisión 6. Pendiente de aprobación (P-1). |
| R-6 | Divergencia futura entre `/registro` (sin migrar) y el checkout | `[Probable]` | Tabla de equivalencia en los tests del helper. Tarea de seguimiento: migrar `AuthRegisterForm` al helper en una iteración posterior. |
| R-7 | El carrito caduca (2 días por defecto) antes de que responda el asesor | `[Seguro]` | El texto no promete conservarlo hasta la respuesta ("en este dispositivo") y se ofrece WhatsApp como alternativa inmediata (decisiones 1 y 2). |
| R-8 | Correo en la URL de recuperación | `[Seguro]` | Mismo patrón que `/registro`. `rel="noopener noreferrer"`. |
| R-9 | Cambio en el texto del aviso del paso OTP (pasa a usar siempre `checkoutAuthExistingOtpHint` en lugar de `otpResponse.mensaje`) | `[Probable]` | El comportamiento es idéntico y solo cambia el origen del texto (decisión 6). Los tests existentes ya simulan `solicitarOtp` sin `mensaje`. |

---

## 8. Puntos que el dueño debe aprobar

- **P-1 (reserva en inglés):** con `ESTADO` ausente o desconocido, en ES se muestra el `mensaje` del backend (HU-01 esc. 3) y en EN el texto genérico `checkoutAuthEstadoUnknown` (decisión 6). En la práctica, HU-01 esc. 3 se cumple al pie de la letra solo en ES.
- **P-2 (límite de 3 solicitudes pendientes):** el backend lo devuelve como `resultado = 0` **sin `ESTADO`**, así que el frontend no puede distinguirlo sin leer el texto (lo que la spec prohíbe). Se trata como "fallo, reintentable" (fila 8a, tono `warning`, no `danger`) y en ES se muestra el mensaje del backend. Si el dueño quiere que se muestre como confirmación (decisión 5), haría falta un `ESTADO` nuevo en el backend, que queda fuera de alcance.
- **P-3 (`AuthRegisterForm` sin migrar):** la equivalencia con `/registro` se garantiza por tests, no por código compartido. La migración queda como deuda (R-6).
- **P-4 (CTA de WhatsApp):** solo cambia el canal del checkout a WhatsApp, sin prellenar el formulario de WhatsApp con el correo y el teléfono.
  - **Decisión del dueño (2026-10-22): modificado.** El CTA "Terminar mi compra por WhatsApp" (y el de `CORREO_EN_OTRA_CUENTA`) cambia el canal a WhatsApp **y prellena** nombre, correo y teléfono del formulario de WhatsApp con lo escrito en el modal, sin sobrescribir campos que el cliente ya hubiera rellenado en ese formulario.

---

ADR aprobado por el dueño el 2026-10-22 (P-1 a P-3 tal como están; P-4 modificado: prellenar el formulario de WhatsApp).

---
Proyecto: [[KOC]]
