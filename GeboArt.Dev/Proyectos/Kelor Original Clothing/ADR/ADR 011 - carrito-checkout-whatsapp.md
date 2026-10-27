---
tags: [kelor, adr]
origen: "docs/adr/011-carrito-checkout-whatsapp.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 011: Ciclo de vida del carrito tras el checkout por WhatsApp (limpieza, edición desacoplada y vaciado)

- Estado: **Aprobado** (con las correcciones del dueño C-0 a C-3, sección 2.2)
- Fecha: 2026-10-22
- Spec: `docs/specs/carrito-checkout-whatsapp.md` (aprobada)
- UX: no existe `docs/ux/carrito-checkout-whatsapp.md`. La interfaz se deriva de la spec y de los componentes actuales del comprobante y del diálogo "Vaciar carrito". La spec excluye el rediseño visual.

## 0. Alcance

- **Incluido:** solo el flujo "Continuar por WhatsApp" (`checkoutChannel === "WHATSAPP"`), en el que no hay pago durante el checkout. Esto abarca el comprobante, "Editar", el reenvío, "Vaciar" durante la edición, los enlaces `/c/<código>` (`?APRO=`) y el contador del carrito que se muestra en el header.
- **Excluido (sin cambios):** el checkout con pago, tanto contra entrega como con tarjeta Azul (`checkoutChannel === "WEB"`). Esto incluye:
  - las llamadas a `clearCart()` en ~L6465 (contra entrega) y ~L6897 (tarjeta);
  - la preparación y confirmación de pago, el recibo de pago (`showPaymentReceipt`) y la idempotencia del checkout web.
- **Garantía de no impacto** `[Seguro]`, verificada contra el plan de la sección 8:
  - Ninguna tarea modifica funciones del flujo web.
  - Los cambios compartidos en `cart-store.ts` no alteran el comportamiento en modo normal:
    - `clearCart()` sigue llamando a `eliminarTodo` sobre el código del carrito propio. Solo lo omite si ese código es el de una sesión de edición o una instantánea de WhatsApp. Ninguno de los dos puede ser el carrito del checkout web, porque durante la edición el canal queda fijado en WhatsApp y tras compartir el código local se reinicia.
    - El control de época de `syncCartFromBackend` solo descarta respuestas obsoletas.
  - Q-01 incluye pruebas de regresión del flujo web (sección 9).

## 1. Contexto

El diagnóstico es que el carrito del dispositivo, el carrito compartido del servidor y el comprobante usan el mismo estado: `kelor_cart_v1`, el código persistido y las líneas vivas `items`. Por eso los tres problemas de la spec tienen una única causa raíz. La solución separa esos tres estados y define transiciones explícitas entre ellos.

Historias cubiertas: HU-01 a HU-06 (Must), HU-07 y HU-08 (Should) y HU-09 (Could). HU-10 queda fuera (Won't).

### 1.1 Verificación de los hallazgos del PO

| Hallazgo | Verificación |
|---|---|
| `onSubmitWhatsappFlow` (~L5711-5995) termina en `activateWhatsappShareReceipt` (~L5379) sin limpiar el carrito | `[Seguro]` Confirmado. `activateWhatsappShareReceipt` solo actualiza `whatsappShareNotice` y `whatsappShareReceiptEditing`, y borra el contexto de edición. |
| El comprobante pinta con `items` vivos | `[Seguro]` Confirmado: líneas en L7235-7290, total en L7214 y L7328, y unidades en L7222 (`displayedTotalUnits` sale de `totalUnits` de `items`). |
| `onEditSharedCartFromReceipt` (~L5281) recarga desde el backend | `[Seguro]` Confirmado. Llama a `setCartClientCode(code)` y `syncCartFromBackend(true)`. Con sesión iniciada, `setCartClientCode` no tiene efecto porque `getCartClientCode()` (`cart-store.ts` L462) siempre prioriza `readAuthenticatedClientCode()`. |
| `onConfirmClearCart` (~L5276) solo llama a `clearCart()` | `[Seguro]` Confirmado. |
| Rama `!hasItems && whatsappShareNotice` (~L7542-7587) | `[Seguro]` Confirmado. Es la tarjeta "Tu carrito fue compartido correctamente". |
| `onStartNewCartFromReceipt` (~L5341) reinicia sin tocar el servidor | `[Seguro]` Confirmado. |
| `addCartItem` (~L1163/L1220) escribe con `getCartClientCode()` | `[Seguro]` Confirmado. |
| `updateCartQuantity` (~L1266/L1289) escribe al backend en el momento | `[Seguro]` Confirmado. |
| `clearCart` (~L1355) llama a `eliminarTodo(code)` | `[Seguro]` Confirmado (L1365-1371). |
| `SiteHeader.tsx` pone el contador en 0 con `APRO` salvo en modo edición; la clave `kelor_whatsapp_receipt_editing_v1` y el evento `kelor:whatsapp-receipt-edit-changed` no los emite nadie | `[Seguro]` Confirmado (L45, L710-771 y L578). En `frontend/` (sin `node_modules`) no hay ningún productor de esa clave ni de ese evento. |
| `SiteHeader.tsx` sobrescribe el contador con el `cartCount` de bootstrap cada 30 s | `[Seguro]` Confirmado (L808-815 y L919-922). |

### 1.2 Hallazgos adicionales

- `[Seguro]` `SiteHeader.tsx` (L872-893) y `CartCheckoutView.tsx` (L2604-2616) **adoptan** el código `APRO` como código del carrito del dispositivo, con `setCartClientCode(aproCartCode)` + `syncCartFromBackend`. Así, abrir un enlace `/c/<código>` reemplaza el carrito propio del visitante por el compartido, y las ediciones posteriores se escriben en vivo en el servidor.
- `[Seguro]` Con sesión iniciada, el código del carrito es el código del cliente (`user.id`, formato `CT…`). El backend (`CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`, `ClienteController.cs` L1868-1886) solo cambia el código si **no** es anual (`CLIENTE_CARRITO_MATERIALIZAR_CODIGO_WEB`, `CD_Clientes.cs` L3981). Con un código anual, el carrito compartido de un usuario con sesión es su propio carrito de cuenta. Por eso el `cartCount` de bootstrap vuelve a mostrar las unidades compartidas (HU-01, escenario con sesión).
- `[Seguro]` El token del enlace es determinista por código (`BuildWhatsappSharedCartToken(codigoCarrito)` y `BuildWhatsappSharedCartShortToken`) y se valida en tiempo constante (`IsWhatsappSharedCartTokenValid`, `CarritoController.cs` L177-193). Reenviar con el mismo código conserva el mismo enlace y el mismo token (P-02) sin cambios en el backend.
- `[Seguro]` `TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB` (`CarritoController.cs` L337-445) devuelve:
  - `tokenRequerido=true, tokenValido=false, disponible=false, estado="TOKEN_INVALIDO"` si el carrito tiene contacto de WhatsApp y el token no coincide;
  - `disponible=false` y `codigoPedido` si tiene un pedido vinculado;
  - `disponible=true` con `contacto` en el resto de casos.
- `[Seguro]` Ya existe `overwriteBackendCartWithSnapshot` (`cart-store.ts` L911). Ejecuta `eliminarTodo` y después un `insertarProducto` **por unidad**: no es atómico y no valida el token.
- `[Seguro]` Existe `carritoApi.setSharedEditMode` → `TIENDA_CARRITO_COMPARTIDO_MODO_EDICION_WEB`, pero ningún componente lo usa.
- `[Seguro]` `fetchItems` (`TIENDA_CARRITO_CLIENTE_TIENDA`) devuelve `PRECIO` (precio guardado) y `CANTIDAD_DISPONIBLE`. `toSafeAvailableQuantity` convierte `<= 0` en `undefined`, así que el restaurador debe leer el valor crudo (sección 4.3).
- `[Seguro]` Pruebas: el frontend usa Jest 30 + jsdom + Testing Library (`frontend/jest.config.ts`, `npm test`). El backend usa MSTest en net472 (`backend/tests/KelorMVC.Tests`, `dotnet test`). Playwright está instalado, pero no hay una suite e2e operativa (ver ADR 010).

## 2. Decisiones del dueño (vinculantes)

### 2.1 Respuestas a las preguntas abiertas de la spec

| ID | Decisión | Cómo la aplica este ADR |
|---|---|---|
| P-01 | "Vaciar" tras editar deja **intacto** el pedido compartido en el servidor; solo se reinicia el carrito local. | Durante la edición, `clearCart()` cierra la sesión de edición y ejecuta `resetLocalCart()`, que nunca llama al backend. Esto vale para la edición que se abre desde el comprobante y para la que se abre desde el enlace. Además, `clearCart()` nunca ejecuta `eliminarTodo` sobre un código protegido (sección 4.3). |
| P-02 | Al reenviar se conserva el **mismo** código y enlace, con contenido actualizado. | El reenvío usa el código y el token de la sesión de edición. El backend no lo rematerializa porque ya es anual y no pertenece a una cuenta. El token no cambia. |
| P-03 | Los cambios durante la edición **no** se escriben en el servidor hasta reenviar. | La edición es una copia de trabajo local ("modo desacoplado"): las mutaciones del store no se encolan al backend. Al reenviar, un endpoint nuevo reemplaza las líneas de forma atómica. |
| P-04 | Si hay un carrito nuevo con líneas y se pulsa "Editar", se pide confirmación y se reemplaza. | `beginWhatsappCartEdit` devuelve `needs_confirmation`. Al confirmar, se vacía el carrito propio (que no es el compartido) y se restaura el compartido. Aplica igual al abrir un enlace `/c/` (C-1). |
| P-05 | Con sesión, el carrito nuevo **siempre** usa un código distinto del compartido. | Al compartir, si el código recibido es de una cuenta, el backend separa las líneas a un código anual nuevo (sección 3.3). Confirmado en C-2. |
| P-06 | El comprobante sigue visible al recargar durante la sesión del navegador; después, carrito vacío. | Instantánea del comprobante en `sessionStorage` + marcador `?wa_receipt=<código>` en la URL (sección 4.2). |
| P-07 | Al restaurar: precio vigente, con aviso si cambió. Sin existencia suficiente: ajustar la cantidad y avisar. | `beginWhatsappCartEdit` recalcula precios, limita cantidades a la existencia, quita las líneas sin existencia y devuelve `adjustments[]`, que se muestran en un aviso. Precisado en C-3. |
| P-08 | En el comprobante, el contador del header muestra 0. | El header solo lee el carrito local, que está vacío tras compartir. El badge de la página muestra las unidades de la instantánea (HU-02). |
| P-09 | Sin línea base. | La métrica de reportes de asesores queda sin meta numérica. La métrica de backend a 14 días se mantiene. |
| P-10 | Se acepta un umbral de 2 s. | La sincronización funciona por eventos: `kelor:cart-changed` en la misma pestaña y `storage` entre pestañas. Es inmediata y no depende de sondeos. |

### 2.2 Correcciones del dueño al aprobar el ADR

| ID | Corrección | Cómo la aplica este ADR |
|---|---|---|
| C-0 | Todo aplica **solo** al flujo "Continuar por WhatsApp" (sin pago en el checkout). El checkout con pago (contra entrega o tarjeta) no cambia. | Sección 0 (alcance y garantía de no impacto). Ninguna tarea de la sección 8 toca el flujo web. Q-01 añade pruebas de regresión del flujo web. |
| C-1 | Los enlaces `/c/<código>` **no** son de solo lectura. El cliente puede editar desde el enlace si el carrito no tiene número de pedido. Si ya lo tiene, se muestra sin posibilidad de edición. Al abrir `/c/` con un carrito sin pedido se entra en la **misma sesión de edición v2** que "Editar", con P-01 a P-04 y sin adoptar el código `APRO`. | Sección 3.4 (entrada por enlace) y contratos 4.3 y 4.6. Cambian A-6, A-7 y R-8, y las tareas F-05, F-06, F-07 y Q-01. |
| C-2 | P-05 confirmado: con sesión, al compartir y quedarse en el comprobante, el carrito se limpia. Se mantiene la separación de código. | Sin cambios respecto a la sección 3.3. |
| C-3 | Todos los productos controlan existencia. Regla general: un artículo sin existencia no se muestra en el frontend. | R-4 queda resuelto. P-07: al restaurar, una línea sin existencia se quita con aviso y una con existencia parcial se ajusta. B-03 se reduce a confirmar el precio vigente para invitados. |

## 3. Decisión

### 3.1 Modelo de tres estados

| Estado | Qué es | Dónde vive | Quién escribe |
|---|---|---|---|
| **Carrito local** (activo) | El carrito que el dispositivo está armando. Es lo único que leen el header, el carrito flotante, el cajón y la página en modo carrito. | `localStorage`: `kelor_cart_v1`, `kelor_cart_code_v1`, `kelor_cart_meta_v1` y la cookie `KELOR_CCC` (sin cambios) | `cart-store.ts` |
| **Carrito compartido** | El pedido que tiene el asesor, con código `CT<YY>#####` y token. Su fuente de verdad es el servidor. | Backend: `TIENDA_CARRITO_WEB` y `APP_CLIENTE_WHATSAPP_CONTACTO` | Solo el registro inicial (`CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`) y el reenvío (`TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB`, endpoint nuevo) |
| **Instantánea del comprobante** | Copia de solo lectura de lo enviado: código, asesor, líneas y totales. | `sessionStorage`: `kelor_wa_receipt_v1` | `whatsapp-receipt-snapshot.ts` |

Además existe una **sesión de edición** (`localStorage`: `kelor_wa_cart_edit_v2`). Se abre desde "Editar" en el comprobante o al abrir un enlace `/c/<código>` sin pedido. Mientras está activa, el carrito local es una copia de trabajo del compartido y el store funciona en modo **desacoplado**: no lee del backend ni escribe en él.

### 3.2 Transiciones

```
             compartir OK                       "Editar" (+confirmación P-04)
[Carrito] ─────────────────► [Comprobante] ─────────────────────────────► [Edición]
    ▲   resetLocalCart()      snapshot+marker     beginWhatsappCartEdit()   ▲   │
    │                                                                        │   │
    │      abrir /c/<código> sin pedido (+confirmación P-04) ────────────────┘   │
    │      abrir /c/<código> con pedido ──► [No disponible] (solo lectura)       │
    │                                                                            │
    │◄──────────── "Vaciar" (P-01): endEdit + resetLocalCart() ─────────────────┤
    │◄──────────── "Nuevo carrito": clear snapshot + resetLocalCart() ──[Comprobante]
    │                                                                            │
    └──── [Comprobante v2] ◄── reenviar OK: replace atómico + registro ─────────┘
                               + snapshot nueva + endEdit + resetLocalCart()
```

| Acción | Carrito local | Código local | Servidor (compartido) | Instantánea / marcador |
|---|---|---|---|---|
| Compartir por primera vez (OK) | `[]` | Invitado: se borra. Con sesión: se mantiene el de la cuenta, ya vacío en el servidor por P-05. | Queda registrado tal cual. Con sesión, las líneas se mueven a un código nuevo. | Se guarda la instantánea y se añade `?wa_receipt=` |
| Recargar el comprobante | `[]` | sin cambio | sin cambio | Se lee la instantánea si el marcador coincide (P-06) |
| Salir del comprobante e ir a `/carrito` sin marcador | sin cambio | sin cambio | sin cambio | Se ignora: estado vacío normal (HU-01 "Navegar") |
| "Editar" desde el comprobante | Líneas del servidor con precio vigente, cantidades ajustadas y sin líneas agotadas | sin cambio (nunca se adopta el código compartido) | **Sin escritura** | Se mantiene la instantánea y se quita el marcador |
| Abrir `/c/<código>` sin pedido y con token válido | Igual que "Editar" (con confirmación P-04 si hay líneas propias) | **sin cambio** (no se adopta `APRO`) | **Sin escritura** | `APRO` y el token se retiran de la URL |
| Abrir `/c/<código>` con pedido asignado | **sin cambio** | **sin cambio** | Lectura | Vista "no disponible" con el número de pedido; sin edición |
| Abrir `/c/<código>` con token inválido | **sin cambio** | **sin cambio** | Ninguna | Vista "enlace no válido" actual (`token_invalid`) |
| Cambios durante la edición | Locales | sin cambio | **Sin escritura** (P-03) | - |
| Reenviar (OK) | `[]` | sin cambio | Reemplazo atómico, mismo código (P-02) | Nueva instantánea y marcador |
| "Vaciar" durante la edición | `[]` | Invitado: se borra. Con sesión: se mantiene. | **Intacto** (P-01) | Se borran |
| "Nuevo carrito" desde el comprobante | `[]` | Igual que en "Vaciar" | Intacto | Se borran |

### 3.3 Separación de código para usuarios con sesión (P-05, confirmada en C-2)

Mecanismo elegido: **separar en el backend al compartir**. En `CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`, antes de materializar:

1. Si `CODIGO_CARRITO` corresponde a una cuenta (`dbo.CLIENTE.CODIGO` activo), se reserva un código anual nuevo con la secuencia `CARRITO` (`TryReserveAnnualSequence`, la misma que usa `MATERIALIZAR`).
2. En una transacción se **mueven** solo las líneas de `TIENDA_CARRITO_WEB` a ese código.
3. El contacto de WhatsApp, el token y el correo se generan con el código nuevo, que se devuelve en `CODIGO_CARRITO`. El frontend ya maneja `returnedCode !== activeCartCode` (L5891).

Efectos:
- El carrito de la cuenta queda vacío en el servidor. Bootstrap, el sondeo de 30 s y la sincronización dan 0 de forma natural (HU-01 con sesión, a 60 s).
- El próximo producto va al código de cuenta, que es distinto del compartido (HU-06).
- El reenvío usa el código compartido (anual y que no es de cuenta), así que no hay una segunda separación (P-02).

### 3.4 Entrada por enlace `/c/<código>` (C-1)

El redirect actual `/c/<código>` → `/{locale}/carrito?APRO=<código>&t=<token>` no cambia. En `CartCheckoutView` se reemplaza el efecto de L2528 por el siguiente flujo, que **nunca** llama a `setCartClientCode(aproCartCode)` ni a `syncCartFromBackend` con ese código.

1. **Normalización.** `aproCartCode` se pasa a mayúsculas y se valida con `^CT\d{4,}$`. El token se limpia con `[A-Za-z0-9\-_]` (como hoy en `aproCartToken`). Si el código no tiene un formato válido, se muestra la vista "enlace no válido".
2. **Validación del token en el servidor.** `carritoApi.fetchSharedStatus(código, token)` → `TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB`. Allí `IsWhatsappSharedCartTokenValid` compara en tiempo constante con el token largo y con el corto, que son deterministas por código y se derivan de un secreto del servidor. El frontend no decide la validez del token. Ese mismo token se vuelve a validar en el servidor al reenviar (`TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB`) y al reanudar una sesión tras recargar.
3. **Decisión según la respuesta.** El carrito local y el código local no cambian en ningún caso.

   | Respuesta | Vista |
   |---|---|
   | `tokenRequerido && !tokenValido` | `sharedCartUnavailable` con `reason: "token_invalid"`: vista de error actual (L7122-7128). No hay edición. |
   | `codigoPedido` no vacío, o `disponible === false` | `sharedCartUnavailable` con `reason: "processed"` y el número de pedido: vista "Este carrito ya fue convertido en el pedido N" (L7122-7128), **sin edición** y con el CTA actual al catálogo. Se mantiene la limpieza heredada de L2574-2580 solo si el código local coincide con el compartido (dispositivos con la adopción anterior al despliegue). |
   | `disponible === true` | `beginWhatsappCartEdit({ source: "link", cartCode, token, agentAlias: contacto.agenteAlias })`. |

4. **Resultado de `beginWhatsappCartEdit`.**
   - `resumed`: ya existe una sesión del mismo código, por ejemplo al recargar con `APRO` en la URL. Se conserva la copia de trabajo local y no se vuelven a pedir las líneas.
   - `needs_confirmation`: hay líneas propias o una sesión de otro código. Se muestra el diálogo P-04. Con "Cancelar" se navega a `/{locale}/carrito` sin `APRO`, con el carrito propio intacto. Con "Reemplazar y editar" se repite la llamada con `confirmReplaceLocal: true`.
   - `ok`: se aplican las líneas, el formulario (desde `contacto`) y el aviso P-07.
   - `unavailable` o `error`: vista correspondiente, sin tocar el estado local.
5. **Limpieza de la URL.** Con `ok` o `resumed` se hace `router.replace("/{locale}/carrito?wa=…&wa_alias=…&wa_src=agent")`, sin `APRO` ni token. El token queda solo en la sesión v2. Una recarga posterior reanuda la sesión con el efecto de L2493.
6. **Alias del asesor.** Se conserva la lógica actual que guarda `agenteAlias` en `sessionStorage` y en la cookie `KELOR_WA_*` (L2588-2602).

Mientras se valida el enlace se mantiene `sharedCartStatusLoading` (estado "Validando carrito compartido…"). El header muestra siempre el conteo local, con el carrito propio antes de confirmar y la copia de trabajo después, así que en `/c/` deja de existir el "0 forzado".

### 3.5 Reenvío atómico (P-02 y P-03)

Endpoint nuevo `TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB`. Valida el token y el estado (que no esté procesado) y reemplaza todas las líneas del código compartido en una sola transacción. Orden del reenvío en el frontend, igual para la edición desde el comprobante y desde el enlace:

1. Validar el formulario (como hoy).
2. `carritoApi.replaceSharedCart(código, token, líneas)`.
3. `clienteApi.registrarClienteWhatsappPedido({ CODIGO_CARRITO: código, … })`, como hoy, para actualizar el contacto, el asesor y el correo.
4. Guardar la nueva instantánea, cerrar la sesión de edición, `resetLocalCart()` y añadir el marcador.

Si falla el paso 2, no se toca nada: la edición sigue abierta y se muestra el error. Si falla el paso 3, las líneas ya están actualizadas en el servidor: se muestra el error y la edición sigue abierta para reintentar. El reemplazo es total, así que el reintento es idempotente.

### 3.6 Header y contadores (HU-01, HU-03, HU-07)

`SiteHeader` usa **una sola fuente**: `getCartCount()` del store local, actualizado por `subscribeCart` (evento propio y evento `storage`). Se elimina:
- `setCartCount(bootstrapRes.data.cartCount)`. Bootstrap se sigue usando para favoritos y notificaciones.
- La adopción del código `APRO` (L872-893).
- `sharedCartBlocked`, la clave `kelor_whatsapp_receipt_editing_v1` y el evento `kelor:whatsapp-receipt-edit-changed`, que ya no tienen función.

`[Probable]` Lo que aportaba bootstrap (conteo en un dispositivo nuevo con sesión) ya lo cubre `refreshCartSnapshot → syncCartFromBackend`, porque `getCartClientCode()` devuelve el código de cuenta. El cambio afecta solo al contador del header y no a la lógica del checkout con pago (sección 0).

### 3.7 Archivos

**Crear**

| Archivo | Responsabilidad |
|---|---|
| `frontend/src/lib/whatsapp-receipt-snapshot.ts` | Leer, guardar y borrar la instantánea del comprobante (`sessionStorage`) y validar el marcador de URL. |
| `frontend/src/lib/whatsapp-cart-lifecycle.ts` | Orquestar `completeWhatsappShare`, `beginWhatsappCartEdit` (fuentes `receipt` y `link`), `publishWhatsappCartEdit`, `discardWhatsappCartEdit` y el desacople de transición. Importa `cart-store`, `whatsapp-cart-edit`, `whatsapp-receipt-snapshot` y `services/api`. |
| `frontend/__tests__/lib/whatsapp-receipt-snapshot.test.ts` | Pruebas unitarias. |
| `frontend/__tests__/lib/whatsapp-cart-lifecycle.test.ts` | Pruebas unitarias de las transiciones (sección 3.2). |
| `frontend/__tests__/lib/cart-store-detached-edit.test.ts` | Pruebas del modo desacoplado, `resetLocalCart`, la época y la protección de códigos. |
| `frontend/__tests__/components/CartCheckoutWhatsappLifecycle.test.tsx` | Pruebas de integración de los escenarios Gherkin y de la entrada por enlace (qa-engineer). |
| `frontend/__tests__/components/SiteHeaderCartCount.test.tsx` | Pruebas del contador del header (qa-engineer). |
| `backend/tests/KelorMVC.Tests/Services/SharedCartReplaceValidationTests.cs` | Pruebas MSTest del validador del reemplazo. |
| `backend/tests/KelorMVC.Tests/Services/WhatsappCartSeparationTests.cs` | Pruebas MSTest de la regla de separación. |

**Modificar**

| Archivo | Cambio |
|---|---|
| `frontend/src/lib/cart-store.ts` | Modo desacoplado, `resetLocalCart`, época del carrito, códigos protegidos en `clearCart` y descarte de sincronizaciones obsoletas entre pestañas. Sin cambios en el modo normal que usa el checkout con pago. |
| `frontend/src/lib/whatsapp-cart-edit.ts` | Pasa a ser la sesión de edición v2: solo almacenamiento, sin depender de `getCartClientCode()`, y con migración y borrado de la v1. |
| `frontend/src/services/endpoints.ts`, `frontend/src/services/api.ts` | Añadir `carritoApi.replaceSharedCart`. |
| `frontend/components/cart/CartCheckoutView.tsx` | Conectar el ciclo de vida: comprobante desde la instantánea; Editar, Vaciar y Reenviar; entrada por enlace (sección 3.4); diálogo P-04; aviso P-07; eliminar la tarjeta de L7544-7587. **No** se tocan las funciones del checkout con pago. |
| `frontend/components/SiteHeader.tsx` | Contador de fuente única (sección 3.6) y una llamada al desacople de transición. |
| `frontend/__tests__/lib/whatsapp-cart-edit.test.ts`, `cart-store.test.ts`, `cart-store-sync.test.ts`, `components/CartCheckoutReceiptRegression.test.tsx`, `components/CartCheckoutViewWhatsapp.test.tsx` | Adaptar las pruebas y los mocks a los nuevos contratos. |
| `backend/CapaPresentacionTienda/Controllers/ClienteController.cs` | Separación P-05 en `CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`. |
| `backend/CapaNegocio/CN_Clientes.cs`, `backend/CapaDatos/CD_Clientes.cs` | `CLIENTE_CARRITO_SEPARAR_CODIGO_WEB`. |
| `backend/CapaPresentacionTienda/Controllers/CarritoController.cs` | Acción `TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB`. |
| `backend/CapaNegocio/CN_Carrito.cs`, `backend/CapaDatos/CD_Carrito.cs` | `TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB` (transaccional). |
| `README.md` del proyecto | Documentar el ciclo de vida y las claves de almacenamiento (qa-engineer). |

No hay migraciones de esquema: se reutilizan `TIENDA_CARRITO_WEB`, `CLIENTE_TEMPORAL_PAGINA_WEB` y la secuencia anual `CARRITO`. Solo se añade el script idempotente de índices `DataBaseMs/migrations/2026-10-22_carrito_compartido_reemplazo_indices.sql` (sin cambios de datos ni de columnas).

## 4. Contratos

### 4.1 Claves de almacenamiento y eventos

| Clave / evento | Ámbito | Contenido | Estado |
|---|---|---|---|
| `kelor_cart_v1`, `kelor_cart_code_v1`, `kelor_cart_meta_v1`, cookie `KELOR_CCC` | localStorage / cookie | Sin cambios de formato | Existente |
| `kelor_cart_epoch_v1` | localStorage | Entero. Se incrementa en cada `resetLocalCart`, `beginWhatsappCartEdit` y `endWhatsappCartEdit`. | **Nueva** |
| `kelor_wa_cart_edit_v2` | localStorage | `WhatsappCartEditSession` (sección 4.3), con TTL de 24 h | **Nueva**. Reemplaza `kelor_wa_cart_edit_v1`, que se borra al leer. |
| `kelor_wa_receipt_v1` | sessionStorage | `WhatsappReceiptSnapshot` (sección 4.2) | **Nueva** |
| `kelor_wa_detach_checked_v1` | sessionStorage | Códigos ya verificados por el desacople de transición | **Nueva** |
| `kelor_whatsapp_receipt_editing_v1` / `kelor:whatsapp-receipt-edit-changed` | - | - | **Se eliminan** (código muerto) |
| `kelor:cart-changed` | window | Sin payload. Se emite en cada cambio del carrito local, incluido `resetLocalCart`. | Existente |
| `kelor:wa-cart-edit-changed` | window | `CustomEvent<{ active: boolean; cartCode: string }>` | **Nuevo**. Lo usa la vista del carrito; el header no lo necesita. |
| Parámetro de URL `wa_receipt` | URL de `/carrito` | Código del carrito compartido. No es secreto: el token no va en la URL. | **Nuevo** |
| Parámetros de URL `APRO` y `t`/`token` | URL de `/carrito` | Entrada por enlace. Se retiran de la URL tras entrar en edición (sección 3.4). | Existentes |

### 4.2 Instantánea del comprobante (`whatsapp-receipt-snapshot.ts`)

```ts
export const WA_RECEIPT_STORAGE_KEY = "kelor_wa_receipt_v1";
export const WA_RECEIPT_QUERY_PARAM = "wa_receipt";

export type WhatsappReceiptSnapshot = {
  version: 1;
  cartCode: string;            // CT<YY>#####
  cartToken: string;           // necesario para "Editar" y estado; nunca en la URL
  cartUrl: string;
  agent: { alias: string; name: string; phone: string; whatsappUrl: string };
  emailSent: boolean;
  whatsappWebHref: string; whatsappDesktopHref: string; whatsappAppHref: string;
  currency: string;
  lines: Array<{ key: string; code: string; name: string; imageUrl: string;
                 color?: string; size?: string; quantity: number; unitPrice: number }>;
  totals: { units: number; subtotal: number; shipping: number; discount: number; total: number };
  createdAt: number;
};

export function saveWhatsappReceiptSnapshot(s: WhatsappReceiptSnapshot): void;
export function readWhatsappReceiptSnapshot(expectedCartCode: string): WhatsappReceiptSnapshot | null; // null si no coincide/inválida
export function clearWhatsappReceiptSnapshot(): void;
```

Reglas de la vista:
- El comprobante se muestra solo si `?wa_receipt=X` coincide con la instantánea guardada y no hay una sesión de edición activa. Un `?APRO=` ya no muestra el comprobante: entra en edición o en la vista de "no disponible" (sección 3.4).
- Todo el bloque del comprobante (L7129-7404) lee **solo** de la instantánea: líneas, `totals.total`, `totals.units`, subtotal, envío y descuento.
- El badge de la página (L7087) muestra `snapshot.totals.units` mientras el comprobante está visible (HU-02). En el resto de casos usa `displayedTotalUnits`.
- El efecto de estado del comprobante (L2718-2774) usa el código y el token de la instantánea en lugar de `aproCartCode` y `aproCartToken`.
- Se elimina la rama de la tarjeta "Tu carrito fue compartido correctamente" (L7544-7587). Con el carrito vacío se muestra siempre el estado vacío estándar (HU-01 "Navegar" y HU-05).

### 4.3 Store y sesión de edición

`frontend/src/lib/whatsapp-cart-edit.ts` solo maneja almacenamiento y no importa `cart-store`, para evitar ciclos:

```ts
export const WA_EDIT_SESSION_KEY = "kelor_wa_cart_edit_v2";
export const WA_EDIT_EVENT = "kelor:wa-cart-edit-changed";
export type WhatsappCartEditSession = {
  cartCode: string; token: string; agentAlias: string;
  source: "receipt" | "link"; startedAt: number;
};
export function readWhatsappCartEditSession(): WhatsappCartEditSession | null; // TTL 24 h; borra v1 y vencidas
export function isWhatsappCartEditActive(): boolean;
export function saveWhatsappCartEditSession(s: Omit<WhatsappCartEditSession, "startedAt">): void; // emite WA_EDIT_EVENT
export function clearWhatsappCartEditSession(): void;                                          // emite WA_EDIT_EVENT
```

`frontend/src/lib/cart-store.ts` añade las funciones siguientes. Las firmas públicas actuales no cambian.

```ts
export const CART_EPOCH_STORAGE_KEY = "kelor_cart_epoch_v1";
export function resetLocalCart(): void;
//  markLocalMutation(); writeCart([]); limpia la clave de idempotencia del código actual;
//  invitado: borra el código persistido y la cookie; con sesión: conserva el código de cuenta;
//  incrementa la época; emite CART_EVENT. NUNCA llama al backend.
export function bumpCartEpoch(): void;
export function getCartEpoch(): number;
```

Cambios de comportamiento (el modo desacoplado se aplica cuando `isWhatsappCartEditActive()` es verdadero):

| Función | Modo normal (incluye el checkout con pago) | Modo desacoplado |
|---|---|---|
| `addCartItem` | Sin cambio | Escribe en local; **no** encola tareas al backend ni crea código |
| `updateCartQuantity` / `removeCartItem` | Sin cambio | Solo escribe en local |
| `syncCartFromBackend` | Descarta la respuesta si cambió la época o el código persistido durante el fetch (carreras entre pestañas) | Devuelve `readCart()` sin hacer fetch |
| `clearCart` | Igual que hoy, incluidas las llamadas de L6465/L6897. Solo **no** llama a `eliminarTodo` si el código coincide con el de la sesión de edición o con el de la instantánea guardada. | `clearWhatsappCartEditSession()` + `resetLocalCart()`, sin backend (P-01) |
| `flushCartBackendQueue` | Sin cambio | Espera la cola, sin sincronizar |

`frontend/src/lib/whatsapp-cart-lifecycle.ts`:

```ts
export type RestoreAdjustment = {
  code: string; name: string;
  kind: "price_changed" | "quantity_reduced" | "out_of_stock_removed";
  before: number; after: number;     // precio o cantidad según kind
};

export function completeWhatsappShare(input: {
  snapshot: WhatsappReceiptSnapshot;
}): void; // save snapshot → clearWhatsappCartEditSession → resetLocalCart

export async function beginWhatsappCartEdit(input: {
  source: "receipt" | "link";
  cartCode: string; token: string; agentAlias: string;
  customerId?: string;               // readAuthenticatedCustomerId() para el precio por nivel
  confirmReplaceLocal?: boolean;     // P-04
}): Promise<
  | { status: "resumed" }                                        // ya existe una sesión del mismo código
  | { status: "needs_confirmation"; localUnits: number }
  | { status: "unavailable"; reason: "processed" | "token_invalid" | "not_found"; orderCode?: string }
  | { status: "error"; message: string }
  | { status: "ok"; items: CartItem[]; adjustments: RestoreAdjustment[];
      contact: SharedWhatsappContactSnapshot | null }
>;
//  0) Si la sesión activa tiene el mismo cartCode → "resumed" (no vuelve a pedir líneas ni pisa la copia de trabajo).
//  1) fetchSharedStatus(code, token): si el token no es válido → unavailable/token_invalid;
//     si hay codigoPedido o disponible=false → unavailable/processed (con orderCode). En ambos casos
//     no se toca el estado local.
//  2) Si hay líneas locales (carrito propio o sesión de otro código) y !confirmReplaceLocal → needs_confirmation.
//     Al confirmar: si había sesión de otro código → discardWhatsappCartEdit(); si no → clearCart() del
//     carrito propio (su código nunca es el compartido gracias a P-05).
//  3) fetchItems(code) → líneas; precio vigente (repriceLocalItemsForAuthenticatedClient con sesión;
//     catalogoApi.fetchDetalleProducto + resolveProductCommercialPrice sin sesión, según B-03).
//     Existencia (C-3): se lee CANTIDAD_DISPONIBLE en crudo; si es <= 0 o falta → se quita la línea
//     (out_of_stock_removed); si es < cantidad → cantidad = existencia (quantity_reduced).
//  4) saveWhatsappCartEditSession({ …, source }) → writeCart(items) → bumpCartEpoch → emit.

export async function publishWhatsappCartEdit(): Promise<
  | { status: "ok"; cartCode: string; units: number }
  | { status: "unavailable"; reason: "processed" | "token_invalid" }
  | { status: "error"; message: string }
>; // carritoApi.replaceSharedCart(session.cartCode, session.token, readCart())

export function discardWhatsappCartEdit(): void; // clearWhatsappCartEditSession + resetLocalCart (P-01)

export async function detachLegacySharedCartCode(): Promise<void>;
//  Transición (R-5): solo invitados y sin sesión de edición. Si el código persistido responde
//  fetchSharedStatus con tokenRequerido=true → resetLocalCart(). Una vez por código y pestaña.
```

### 4.4 Endpoints de backend

#### 4.4.1 Nuevo: `POST /Carrito/TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB`

Request (`Content-Type: application/json`, mismo formato que `postLegacyJson`):

```json
{
  "CODIGO_CARRITO": "CT2600123",
  "TOKEN": "<token del enlace>",
  "ITEMS": [ { "CODIGO": "P-001", "CANTIDAD": 2, "PRECIO": 1290.00 } ]
}
```

Respuesta (HTTP 200, convención legacy `resultado`):

```json
{ "resultado": true, "mensaje": "", "codigoCarrito": "CT2600123", "cantidadTotal": 3, "lineas": 2 }
{ "resultado": false, "motivo": "TOKEN_INVALIDO" | "PROCESADO" | "VALIDACION" | "ERROR", "mensaje": "..." }
```

| Validación | Regla | Motivo |
|---|---|---|
| `CODIGO_CARRITO` | Anual `^CT\d{7,18}$` (formato) | `VALIDACION` |
| `TOKEN` | Obligatorio; `IsWhatsappSharedCartTokenValid` (tiempo constante, token largo o corto). Si el carrito no existe o no tiene contacto de WhatsApp, el token se compara contra un código ficticio y la respuesta es idéntica (mismo motivo y mensaje): no se revela qué códigos existen. `NO_ENCONTRADO` se elimina del contrato. | `TOKEN_INVALIDO` |
| Estado | Sin vínculo con un pedido real (`PEDIDOS_CARRITO_VINCULO_BUSCAR_POR_CARRITO_WEB` sin `CODIGO`) | `PROCESADO` |
| `ITEMS` | Entre 1 y 100 líneas, sin códigos duplicados | `VALIDACION` |
| `CODIGO` | Texto de 1 a 50 caracteres; producto existente y activo | `VALIDACION` |
| `CANTIDAD` | Entero de 1 a 99 y `<=` existencia actual (C-3: todos los productos controlan existencia) | `VALIDACION` |
| `PRECIO` | Decimal > 0 y <= 1.000.000 | `VALIDACION` |

Ejecución:
- En una transacción se borran (`DELETE`) las líneas del código y se inserta (`INSERT`) una fila por producto con su `CANTIDAD`, con las mismas columnas que `TIENDA_CARRITO_INSERTAR_WEB`. El precio y la descripción los calcula el servidor (`PRODUCTO_PRECIO_CLIENTE_TIENDA`, `DESCRIPCION_PRODUCTO`); el `PRECIO` del request solo se valida.
- Tras el commit se aplica `TryApplyCartBulkPricingRule(código, producto)` por cada producto distinto, para mantener paridad de precio con la inserción actual.
- No envía correo ni modifica el contacto.

#### 4.4.2 Modificado: `CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`

- La firma y la respuesta no cambian.
- Comportamiento nuevo: si `CODIGO_CARRITO` es un código de cuenta (`dbo.CLIENTE.CODIGO` activo), antes de `CLIENTE_CARRITO_MATERIALIZAR_CODIGO_WEB` se llama a `CLIENTE_CARRITO_SEPARAR_CODIGO_WEB(origen, out nuevo, out mensaje)`. Este método, en una sola transacción:
  - reserva la secuencia anual `CARRITO`;
  - inserta la fila de `CLIENTE_TEMPORAL_PAGINA_WEB` para el código nuevo, con el mismo patrón que `CLIENTE_TEMPORAL_PAGINA_INSERTAR_WEB`;
  - ejecuta `UPDATE TIENDA_CARRITO_WEB SET CLIENTE_ID = nuevo WHERE CLIENTE_ID = origen`.

  **No** mueve `TIENDA_PRODUCTO_MEGUSTA_WEB` ni datos de la cuenta.
- Si la separación falla, devuelve `{ resultado: 0, mensaje }` y el frontend conserva el carrito. Si la cuenta no tiene líneas, devuelve `{ resultado: 0, mensaje: "El carrito está vacío." }`.
- **Regla de propiedad (seguridad):** la separación solo se ejecuta si el código recibido es de una cuenta activa y coincide (sin distinguir mayúsculas) con el cliente autenticado de la petición. El cliente se obtiene del access JWT (claim `sub`) que el BFF guarda en la cookie `kelor_at_v1` y reenvía el proxy `/api/legacy`, o del encabezado `Authorization: Bearer`, validado con la firma, emisor, audiencia y vigencia del servidor (`AccesoController.TryValidateJwtToken`). Si el código es de una cuenta y la petición es anónima o de otra cuenta, responde `{ resultado: 0, mensaje: "No se pudo compartir el carrito." }` antes de crear clientes o mover líneas. Un código que no es de cuenta no se separa. Un access token vencido se trata como anónimo.
- **Respuestas de rechazo:** si la petición es anónima o de otra cuenta, responde `{ resultado: 0, motivo: "SESION_REQUERIDA", mensaje: "Tu sesión expiró. Vuelve a intentarlo." }`, con el mismo motivo en ambos casos para no revelar cuál es. `motivo` solo aparece en esta respuesta. Si la consulta que determina si el código es de una cuenta falla (`CLIENTE_CODIGO_ES_CUENTA_WEB` devuelve `null`), la regla devuelve `Error` (fail-closed): responde `{ resultado: 0, mensaje: "No se pudo compartir el carrito. Intenta de nuevo." }`, sin `motivo`, sin crear clientes ni mover líneas.
- **Caso heredado:** un carrito de cuenta que se compartió antes del despliegue y se reenvía sin sesión válida (o con la sesión de otra cuenta) ahora se rechaza con `SESION_REQUERIDA`. El usuario debe iniciar sesión de nuevo para reenviarlo.
- **JWT:** `TryValidateJwtToken` también rechaza tokens con `nbf` más de 60 s en el futuro (solo si el claim está presente).
- `CODIGO_CARRITO` y `TOKEN_CARRITO` de la respuesta usan el código nuevo.

#### 4.4.3 Sin cambios

`TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB` (es el validador del token del enlace), `TIENDA_CARRITO_CLIENTE_TIENDA` (`fetchItems`), `TIENDA_CARRITO_INSERTAR_WEB`, `…ELIMINAR_TODO…`, `account/bootstrap` y todos los endpoints de pago. `TIENDA_CARRITO_COMPARTIDO_MODO_EDICION_WEB` sigue sin uso.

### 4.5 Frontend: cliente de API

```ts
// endpoints.ts
carrito.sharedReplace = "Carrito/TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB";
// api.ts
carritoApi.replaceSharedCart(codigoCarrito: string, token: string,
  items: Array<{ CODIGO: string; CANTIDAD: number; PRECIO: number }>)
  : Promise<{ resultado?: boolean; motivo?: string; mensaje?: string; cantidadTotal?: number }>;
```

### 4.6 Reglas de UI en `CartCheckoutView.tsx` (solo canal WhatsApp)

- **Primer envío correcto:**
  1. Construir la instantánea a partir de `items` y los totales actuales (subtotal, envío, descuento y total), **antes** de limpiar.
  2. Llamar a `completeWhatsappShare`.
  3. Ejecutar `router.replace(/{locale}/carrito?wa_receipt=<código>)`, conservando `wa`, `wa_alias` y `wa_src`.
- **"Editar" desde el comprobante:** `beginWhatsappCartEdit({ source: "receipt", … })`.
  - Con `needs_confirmation` se abre un diálogo modal con el mismo patrón accesible del diálogo de vaciado (L9256): `role="dialog"`, `aria-modal`, foco inicial en "Cancelar" y cierre con Escape.
    - Texto: "Tienes N artículos en tu carrito actual. Si editas el pedido compartido, se reemplazarán."
    - Botones: "Cancelar" y "Reemplazar y editar".
  - Con `ok`:
    - Se ejecuta `setItems`.
    - El contacto restaura el formulario con el efecto existente de L2633.
    - Se quita el marcador de la URL.
    - Si `adjustments.length > 0`, se muestra un `InlineNotice tone="warning"` con `role="status"` y `aria-live="polite"` que nombra cada producto afectado e indica el precio anterior y el nuevo, la cantidad ajustada o que se quitó por falta de existencia (HU-09).
- **Entrada por enlace `?APRO=`:** sección 3.4, con el mismo diálogo P-04 y el mismo aviso P-07. Si el carrito tiene pedido, se muestra la vista `processed` sin edición. Si el token no es válido, se muestra la vista `token_invalid`.
- **Reenvío** (`onSubmitWhatsappFlow` con sesión de edición activa, de cualquier origen):
  - `activeCartCode` es el código de la sesión, **no** `getCartClientCode()`.
  - Se omiten `ensureCheckoutCartItemsSynchronized` y la creación de un código nuevo.
  - Orden: `publishWhatsappCartEdit()` → registro → instantánea → `completeWhatsappShare`.
- **"Vaciar" confirmado:**
  - Se llama a `clearCart()`; el store resuelve P-01.
  - Un helper nuevo, `resetWhatsappReceiptUiState()`, limpia el estado de UI con la misma lista que `onStartNewCartFromReceipt` (L5351-5375) más `clearWhatsappReceiptSnapshot()`, sin navegar.
  - "Cancelar" no cambia nada.
- **"Nuevo carrito"** (`onStartNewCartFromReceipt`): `clearWhatsappReceiptSnapshot()` + `resetLocalCart()`. La navegación sigue igual.
- **Reanudar la edición tras navegar o recargar** (efecto de L2493):
  - Se usa `readWhatsappCartEditSession()`, sin compararla con `getCartClientCode()`.
  - Se revalida con `fetchSharedStatus(session.cartCode, session.token)`. Si el carrito está procesado o el token ya no es válido, se llama a `discardWhatsappCartEdit()` y se muestra un aviso.
  - **No** se vuelven a pedir las líneas, porque la copia de trabajo es la local.
- **Canal durante la edición:** queda fijado en WhatsApp, como hoy (#214/#215). El checkout con pago no está disponible hasta salir de la edición. Esta es la única interacción con el flujo de pago, y no modifica su lógica.

## 5. Alternativas descartadas

| # | Alternativa | Motivo objetivo |
|---|---|---|
| A-1 | Arreglo mínimo de UI: emitir la bandera de edición al header, limpiar `whatsappShareNotice` en "Vaciar" y llamar a `clearCart()` tras compartir | `clearCart()` vaciaría el pedido del asesor en el servidor (contradice P-01). La edición seguiría escribiendo en vivo (contradice P-03). Con sesión, bootstrap seguiría devolviendo las unidades compartidas (HU-01 falla a los 60 s). |
| A-2 | P-05 solo en el frontend: con sesión, usar un código de invitado para el carrito nuevo | El carrito de la cuenta en el servidor seguiría siendo el pedido compartido: bootstrap, `/Pedidos` y el checkout con pago de usuarios con sesión leerían líneas ajenas, lo que viola C-0. Además habría dos códigos activos por usuario y `getCartClientCode()` dejaría de priorizar el de cuenta. |
| A-3 | Reenviar con el `overwriteBackendCartWithSnapshot` existente | No es atómico (`eliminarTodo` y luego un request por unidad), así que el asesor puede ver el carrito vacío o a medias. Con 20 unidades son 21 requests. No valida el token ni el estado procesado. |
| A-4 | Bloquear el carrito durante la edición con `TIENDA_CARRITO_COMPARTIDO_MODO_EDICION_WEB` (pseudo-pedido `EN_EDICION`) | Escribe en el servidor al empezar a editar y obliga a liberar el bloqueo si el cliente abandona; si no se libera, queda un estado colgado. `[Probable]` Además altera la respuesta de `fetchSharedStatus` mientras exista el pseudo-vínculo. P-03 se cumple sin bloqueo. |
| A-5 | Guardar la instantánea del comprobante en `localStorage` | Reaparecería en otras pestañas y en sesiones futuras, y P-06 la limita a la sesión del navegador. `sessionStorage` + marcador resuelven a la vez la recarga y la navegación a `/carrito`. |
| A-6 | Mantener la adopción del código `APRO` como carrito del dispositivo (comportamiento actual de `/c/`) | Reemplaza en silencio el carrito propio del visitante, escribe cada cambio en vivo en el carrito del asesor (contradice P-03) y "Vaciar" ejecutaría `eliminarTodo` sobre el pedido compartido (contradice P-01). La sesión de edición v2 ofrece la misma capacidad de editar desde el enlace (C-1) sin esos efectos. |
| A-7 | Enlaces `/c/` de solo lectura, con edición únicamente desde el comprobante (propuesta inicial de este ADR) | La rechazó el dueño (C-1): el enlace llega por correo y por WhatsApp y es la vía natural para que el cliente corrija su pedido desde otro dispositivo o en otro momento. |

## 6. Seguridad

- **Autenticación y autorización**
  - El enlace `/c/` y el reemplazo exigen el token del enlace. El token es un permiso de capacidad derivado en el servidor por código, y se valida en el servidor en tiempo constante (`IsWhatsappSharedCartTokenValid`, token largo o corto) en tres momentos: al abrir el enlace (`ESTADO`), al reanudar la sesión y al reenviar (`REEMPLAZAR`).
  - Abrir un enlace con un token válido solo crea una copia de trabajo **local**. La única escritura en el servidor es el reenvío, que vuelve a validar el token y el estado.
  - La separación P-05 no confía en ninguna bandera del cliente: el backend decide si el código pertenece a una cuenta consultando `dbo.CLIENTE`.
- **Validación de entradas**
  - Reglas de la sección 4.4.1, con consultas parametrizadas (`SqlParameter`) y una única transacción.
  - En el frontend, `APRO` se valida con `^CT\d{4,}$` y el token se normaliza a `[A-Za-z0-9\-_]` antes de persistir o enviar.
- **Secretos y exposición del token**
  - No se introducen secretos nuevos.
  - El token se guarda en `kelor_wa_cart_edit_v2` (localStorage, TTL 24 h, igual que la v1 actual) y en `kelor_wa_receipt_v1` (sessionStorage).
  - Se retira de la URL tras entrar en edición, para que no quede en el historial ni en el `Referer` de la navegación posterior. Nunca va en `wa_receipt`, en logs ni en analítica.
  - Su exposición ante XSS es la misma que hoy: ya viaja en el enlace y en el correo.
- **CSRF:** `[Probable]` las acciones legacy no usan antiforgery. El reemplazo queda mitigado porque requiere el token.
- **Riesgo existente, fuera de alcance:** `TIENDA_CARRITO_INSERTAR_WEB`, `…OPERACION_WEB` y `…ELIMINAR_TODO…` aceptan cualquier `CLIENTE_ID` sin token y confían en el `PRECIO` que envía el cliente. Este ADR no empeora la situación y deja de usar esos endpoints sobre códigos compartidos. Se recomienda un ADR de endurecimiento aparte.

## 7. Riesgos y consecuencias

**Positivas**
- `[Seguro]` Una sola fuente para el contador elimina las tres vías de desincronización detectadas: el forzado a 0 con `APRO`, bootstrap cada 30 s y la bandera huérfana.
- `[Seguro]` El pedido del asesor solo cambia con acciones explícitas del cliente (compartir o reenviar), venga la edición del comprobante o del enlace. Esto habilita la métrica de 14 días de la spec.
- `[Seguro]` El checkout con pago no cambia (sección 0).
- `[Probable]` La lógica sale del componente de ~9.300 líneas a módulos con pruebas unitarias.

**Negativas y riesgos**

| ID | Riesgo | Certeza | Mitigación |
|---|---|---|---|
| R-1 | Regresiones en `CartCheckoutView.tsx` por su tamaño, incluido el flujo con pago | `[Probable]` | Lógica en `whatsapp-cart-lifecycle.ts`. Los cambios en la vista se limitan al canal WhatsApp. Las suites de regresión existentes, más pruebas específicas del flujo web, deben quedar en verde (Q-01). |
| R-2 | `CLIENTE_TEMPORAL_PAGINA_WEB` podría exigir columnas o reglas no previstas para el código separado | `[Especulando]` | B-01 replica exactamente `CLIENTE_TEMPORAL_PAGINA_INSERTAR_WEB`. Verificación manual del enlace `/c/<nuevo>` (Q-02). |
| R-3 | `ResolverAsesorConHorario` se llama con el código original. Si persiste la asignación por código, quedaría ligada al código de cuenta. | `[Probable]` | B-01 verifica `CN_WhatsappBalancer` y, si persiste por código, re-registra la asignación con el código nuevo dentro del mismo flujo. |
| R-4 | ~~Semántica de `CANTIDAD_DISPONIBLE`~~ | Resuelto (C-3) | Todos los productos controlan existencia. `<= 0` o ausente significa sin existencia: la línea se quita con aviso. |
| R-5 | Transición: invitados con un carrito compartido antes del despliegue conservan el código compartido en local | `[Seguro]` | `detachLegacySharedCartCode()` una vez por código y pestaña. Los usuarios con sesión que compartieron antes del despliegue no se pueden desacoplar desde el frontend; es un riesgo residual que caduca con la vigencia del carrito (2 días por defecto) o al convertirse en pedido. |
| R-6 | El reenvío vuelve a enviar el correo del carrito y a registrar el contacto | `[Seguro]` | Es el comportamiento actual de reenviar; no cambia. |
| R-7 | Fallo entre el reemplazo y el registro: el asesor ve líneas nuevas sin mensaje nuevo | `[Probable]` | La edición sigue abierta con el error y un reintento idempotente. El asesor siempre ve una versión completa, nunca parcial. |
| R-8 | Cualquier persona con el enlace (código + token) puede abrir una copia de trabajo y **reenviar** cambios al pedido, como el propio cliente. Por ejemplo, si el asesor abre `/c/` en su dispositivo, entra en edición local. | `[Seguro]` | Es una decisión del dueño (C-1). Hoy el riesgo ya existe y es mayor: quien tiene el enlace adopta el código y modifica el carrito en vivo. Con este diseño, abrir el enlace no escribe nada; solo el reenvío explícito escribe, con el token validado y únicamente si el carrito no tiene pedido. Con pedido asignado, el enlace no permite editar. |
| R-9 | Un `syncCartFromBackend` en curso en otra pestaña podría reescribir líneas antiguas | `[Probable]` | Descarte por época (`kelor_cart_epoch_v1`) y por cambio de código persistido. Caso cubierto en las pruebas. |
| R-10 | Carritos con muchas unidades en el reemplazo (un INSERT por unidad) | `[Probable]` | Límite de 99 unidades por línea y 100 líneas, en una transacción y un único request. |
| R-11 | Al abrir `/c/` con líneas propias, el diálogo P-04 interrumpe la navegación | `[Seguro]` | "Cancelar" lleva al carrito propio intacto. El enlace se puede reabrir más tarde. |

## 8. Plan de implementación

Todas las tareas se limitan al canal WhatsApp. **Ninguna** modifica las funciones del checkout con pago: preparación y confirmación Azul, contra entrega, `showPaymentReceipt`, `clearCart()` en L6465/L6897 e idempotencia web (C-0). Las dependencias se indican en "Depende de"; las tareas sin dependencia entre sí pueden ir **en paralelo**.

### Backend (`backend-dev`)

| # | Tarea | Archivos | Depende de | ¿Paralelo? |
|---|---|---|---|---|
| B-01 | Separación P-05: `CLIENTE_CARRITO_SEPARAR_CODIGO_WEB` (transacción con secuencia `CARRITO`, fila temporal y `UPDATE` de `TIENDA_CARRITO_WEB`) y su llamada en `CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB` antes de materializar, solo para códigos de cuenta. Verificar R-3 (balancer). Extraer la regla `DebeSepararCarrito(esCodigoCuenta, esAnual)` como método estático puro. | `CD_Clientes.cs`, `CN_Clientes.cs`, `ClienteController.cs` | - | Sí, con B-02 y con todas las F |
| B-02 | Endpoint `TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB` según la sección 4.4.1, incluida la validación `CANTIDAD <= existencia`. Extraer el validador puro `SharedCartReplaceValidator.Validate(request)`. | `CarritoController.cs`, `CN_Carrito.cs`, `CD_Carrito.cs` | - | Sí |
| B-03 | (Reducida por C-3.) Confirmar en el PR si `catalogoApi.fetchDetalleProducto` (endpoint de detalle) devuelve el precio público vigente cuando se llama sin cliente (`""` o `"0"`) para invitados. Si no, indicar el endpoint alternativo existente. No implica código. | (sin código) | - | Sí |
| B-04 | Pruebas MSTest: `WhatsappCartSeparationTests.cs` (tabla de la regla) y `SharedCartReplaceValidationTests.cs` (límites, duplicados, token vacío, formato de código y cantidad mayor que la existencia). | `backend/tests/KelorMVC.Tests/Services/` | B-01, B-02 | - |

### Frontend (`frontend-dev`)

| # | Tarea | Archivos | Depende de | ¿Paralelo? |
|---|---|---|---|---|
| F-01 | `carritoApi.replaceSharedCart` y su endpoint. | `src/services/endpoints.ts`, `src/services/api.ts` | Contrato 4.4.1 (no la implementación) | Sí |
| F-02 | Sesión de edición v2 con el campo `source` (sección 4.3), migración de v1 y evento. Adaptar `__tests__/lib/whatsapp-cart-edit.test.ts`. | `src/lib/whatsapp-cart-edit.ts` | - | Sí |
| F-03 | Instantánea del comprobante y su prueba. | `src/lib/whatsapp-receipt-snapshot.ts`, `__tests__/lib/whatsapp-receipt-snapshot.test.ts` | - | Sí |
| F-04 | `cart-store`: modo desacoplado, `resetLocalCart`, época, códigos protegidos y descarte entre pestañas, con `cart-store-detached-edit.test.ts`. Debe incluir una prueba de que `clearCart()` en modo normal sigue llamando a `eliminarTodo` sobre el código propio (camino del checkout con pago). Adaptar `cart-store.test.ts` y `cart-store-sync.test.ts`. | `src/lib/cart-store.ts` | F-02 (lectura de la sesión) | Sí, con F-01 y F-03 |
| F-05 | `whatsapp-cart-lifecycle.ts` (sección 4.3) con `whatsapp-cart-lifecycle.test.ts`. Cubre las fuentes `receipt` y `link`; `resumed` para el mismo código; la confirmación P-04 con carrito propio y con una sesión de otro código; `unavailable` con `processed` y `orderCode` o con `token_invalid`; los ajustes P-07/C-3 (precio cambiado, cantidad reducida, línea sin existencia quitada); la publicación; el descarte y el desacople de transición. | `src/lib/whatsapp-cart-lifecycle.ts` | F-01, F-02, F-03, F-04, B-03 | - |
| F-06 | `SiteHeader`: contador de fuente única (sección 3.6), que elimina la adopción de `APRO` (L872-893), `sharedCartBlocked` y la bandera huérfana. Añadir una llamada única a `detachLegacySharedCartCode()` al montar. | `components/SiteHeader.tsx` | F-04, F-05 | Sí, con F-07 |
| F-07 | `CartCheckoutView`, solo en el canal WhatsApp:<br>• conectar las reglas de la sección 4.6;<br>• **reemplazar el efecto `APRO` de L2528 por la entrada por enlace de la sección 3.4**: validación del token por `ESTADO`, vista `processed` o `token_invalid`, `beginWhatsappCartEdit({ source: "link" })`, diálogo P-04 con "Cancelar" hacia el carrito propio y limpieza de `APRO` y del token en la URL;<br>• ajustar el efecto de estado del comprobante (L2718) para que use la instantánea;<br>• diálogo P-04 y aviso P-07 accesibles (WCAG 2.1 AA: foco, `aria-live`, contraste con los tokens existentes, botones de al menos 44×44 px, mobile-first);<br>• eliminar la tarjeta de L7544-7587;<br>• adaptar los mocks de `CartCheckoutReceiptRegression.test.tsx` y `CartCheckoutViewWhatsapp.test.tsx`.<br>No tocar las funciones de pago. | `components/cart/CartCheckoutView.tsx` y las pruebas citadas | F-05 | Sí, con F-06 |

### QA y documentación (`qa-engineer`)

| # | Tarea | Archivos | Depende de |
|---|---|---|---|
| Q-01 | Pruebas de integración en Jest/RTL, como invitado y con sesión, con mocks de `carritoApi` y `clienteApi`. Tiempos de 2 s y 60 s con `jest.useFakeTimers()` (intervalo de 30 s del header). Pestañas con `StorageEvent`. Cubre:<br>• los Gherkin HU-01 a HU-09;<br>• la **entrada por enlace**: sin pedido → edición; con pedido → no editable; token inválido; P-04 desde el enlace con Cancelar y con Reemplazar; recarga con `APRO` → `resumed`; "Vaciar" tras entrar por enlace sin llamadas a `eliminarTodo` con el código compartido; reenvío desde el enlace con el mismo código;<br>• la **regresión del checkout con pago**: el flujo de contra entrega y el de tarjeta siguen llamando a `clearCart()`, y este a `eliminarTodo` sobre el código propio. | `__tests__/components/CartCheckoutWhatsappLifecycle.test.tsx`, `__tests__/components/SiteHeaderCartCount.test.tsx` | F-06, F-07 |
| Q-02 | Validación manual contra el backend real:<br>• 20 ejecuciones de "Editar → Vaciar" y 20 de "Comprobante → Editar → Reenviar → Editar → Vaciar" (métricas de la spec);<br>• `/c/<código>` desde otro dispositivo: editar, reenviar y comprobar que el asesor ve la nueva versión con el mismo enlace;<br>• `/c/` de un carrito ya convertido en pedido;<br>• usuario con sesión (P-05);<br>• una compra de prueba contra entrega para confirmar que el flujo con pago no cambia. | `docs/qa/carrito-checkout-whatsapp.md` | B-01, B-02, F-07 |
| Q-03 | Actualizar el README del proyecto: ciclo de vida del carrito de WhatsApp (comprobante, edición desde el comprobante y desde el enlace, vaciado), claves de almacenamiento (sección 4.1), endpoint nuevo y comandos de prueba. Revisar el TSDoc de las funciones públicas de `whatsapp-cart-lifecycle.ts`, `whatsapp-receipt-snapshot.ts` y de las nuevas de `cart-store.ts`. | `README.md` y los módulos citados | F-05 |

### Orden recomendado
1. En paralelo: B-01, B-02, B-03, F-01, F-02 y F-03.
2. F-04, que necesita F-02.
3. B-04 y F-05.
4. En paralelo: F-06 y F-07.
5. Q-01 y Q-03, y después Q-02.

## 9. Estrategia de pruebas

| Nivel | Qué cubre | Cómo se ejecuta |
|---|---|---|
| Unitarias frontend (Jest 30, jsdom) | **Store:** modo desacoplado; `resetLocalCart` sin llamadas a `carritoApi`; `clearCart` sin `eliminarTodo` sobre códigos protegidos ni durante la edición (P-01); `clearCart` en modo normal sin cambios (checkout con pago); época y descarte de sincronizaciones obsoletas (R-9).<br>**Sesión v2:** TTL, migración de v1 y campo `source`.<br>**Instantánea:** código que no coincide, JSON corrupto y `sessionStorage` inaccesible.<br>**Ciclo de vida:** fuentes `receipt` y `link`; `resumed`; P-04 `needs_confirmation`; `unavailable` (processed/token_invalid); P-07/C-3 (precio cambiado, cantidad reducida, sin existencia quitada); `publish` con `TOKEN_INVALIDO` o `PROCESADO`. | En `frontend/`: `npm test` (todo) o `npx jest __tests__/lib/whatsapp-cart-lifecycle.test.ts` (un archivo). |
| Integración frontend (RTL) | Escenarios Gherkin HU-01 a HU-09: contador del header a 2 s y a 60 s; comprobante con el carrito vacío; Editar, Reenviar, Vaciar y Cancelar; recarga con `wa_receipt`; navegación sin marcador; entrada por enlace (sin pedido, con pedido, token inválido, P-04, `resumed`, Vaciar y Reenviar); pestañas con `StorageEvent`; regresión del checkout con pago. Se verifica con `expect(carritoApi.eliminarTodo).not.toHaveBeenCalledWith(<código compartido>)`. | Igual: `npm test`. |
| Calidad estática | Tipos y lint | En `frontend/`: `npx tsc --noEmit` y `npm run lint`. |
| Unitarias backend (MSTest, net472) | Regla de separación y validador del reemplazo (métodos puros, sin base de datos). | `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (el patrón que usa `docs/fixes/backend-first-product-metadata.md`). |
| Manual / QA | Transacciones SQL reales (separación y reemplazo), enlace en otro dispositivo, enlace con pedido, métricas de 20 ejecuciones, usuario con sesión y una compra de prueba con pago. | Q-02, documentado en `docs/qa/carrito-checkout-whatsapp.md`. No hay una suite e2e de Playwright operativa: `frontend/e2e/` no existe y su `webServer` requiere el backend. |

Mapa mínimo de criterios y pruebas:

| Criterio | Prueba clave |
|---|---|
| HU-01, limpieza (invitado y con sesión, 60 s) | Q-01: tras el envío, `getCartCount()` es 0 y el invitado no tiene código persistido. Con el intervalo de 30 s ejecutado dos veces, el contador sigue en 0 con `fetchItems(cuenta)` vacío. |
| HU-01, servidor intacto | F-04 y F-05: ninguna llamada a `eliminarTodo`, `eliminarProducto` ni `operarCantidad` con el código compartido. |
| HU-02, detalle | Q-01: el comprobante muestra 2 líneas, 3 unidades y RD$3,580 con el carrito local vacío; el badge de la página muestra 3. |
| HU-03, restauración y formulario | F-05 y Q-01: líneas, variantes y los 6 campos; el header muestra lo mismo que la página. |
| HU-03, restauración con `?APRO=` | Q-01: abrir el enlace sin pedido lleva a la edición; el header muestra lo mismo que la página y el código local no cambia. |
| HU-03, carrito ya convertido | Q-01: comprobante y enlace con `codigoPedido` → sin edición y carrito local sin cambios. |
| HU-04, reenvío | F-05: `replaceSharedCart` con 2 unidades y el mismo código y token (desde el comprobante y desde el enlace); nueva instantánea; carrito local en 0. |
| HU-05, vaciar, recargar y cancelar | F-04 y Q-01, desde ambas fuentes de edición. |
| HU-06, código distinto | F-04: `addCartItem` tras compartir pide un código nuevo (invitado). B-04: separación con sesión. |
| HU-07, pestañas | Q-01 con `StorageEvent`. |
| HU-08, recarga | F-03 y Q-01 con el marcador `wa_receipt`. |
| HU-09, avisos | F-05 y Q-01 (`role="status"`), con precio, cantidad reducida y línea sin existencia. |
| C-0, checkout con pago sin cambios | F-04 y Q-01 (regresión); Q-02 (compra de prueba contra entrega). |

ADR listo para aprobación del dueño

---
Proyecto: [[KOC]]
