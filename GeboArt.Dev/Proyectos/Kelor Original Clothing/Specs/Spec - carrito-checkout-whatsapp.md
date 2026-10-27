---
tags: [kelor, spec]
origen: "docs/specs/carrito-checkout-whatsapp.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación: Ciclo de vida del carrito tras el checkout por WhatsApp (limpieza, edición y vaciado)

## Diagnóstico y calibración epistémica

El carrito que se comparte por "Continuar por WhatsApp" se queda guardado en el dispositivo del cliente después del comprobante. Además, la página del carrito y el contador del header leen estados distintos, y "Vaciar carrito" no cierra el contexto del carrito compartido. Los tres problemas que reporta el dueño se confirman en el código, aunque el segundo con un matiz: la página sí carga las líneas y lo que falla es el contador del header.

### Problema 1: el carrito no se limpia al mostrar el comprobante de WhatsApp. Confirmado.
- `[Seguro]` `onSubmitWhatsappFlow` (`frontend/components/cart/CartCheckoutView.tsx`, ~L5711-5995) termina en `activateWhatsappShareReceipt` (~L5379). Este paso solo guarda el estado del comprobante en memoria (`whatsappShareNotice`). No llama a `clearCart()`, no borra `kelor_cart_v1` ni el código persistido (`kelor_cart_code_v1` / cookie `KELOR_CCC`) y no emite el evento del carrito.
- `[Seguro]` El checkout web sí limpia el carrito al aprobar el pago: `clearCart()` en ~L6465 (contra entrega) y en ~L6897 (tarjeta). Solo el flujo WhatsApp se queda sin limpieza.
- `[Seguro]` El comprobante de WhatsApp pinta sus líneas, su total y "Artículos totales" a partir del carrito vivo (`items`, ~L7235 y ~L7222). Si se limpia el carrito sin más, el comprobante se queda vacío. Hace falta conservar una copia propia del pedido compartido.
- `[Probable]` Como el código del carrito sigue siendo el del carrito compartido, todo lo que el cliente agregue después del checkout entra en el carrito que ya tiene el asesor (`addCartItem` usa `getCartClientCode()`, `frontend/src/lib/cart-store.ts` ~L1220).
- `[Probable]` Al recargar `/carrito` sin `APRO`, el comprobante desaparece porque vivía solo en memoria, y vuelven a verse las líneas del carrito compartido, que se pueden editar.

### Problema 2: al pulsar "Editar carrito" el header no se actualiza. Confirmado con matiz.
- `[Seguro]` `onEditSharedCartFromReceipt` (~L5281) sí recarga las líneas desde el backend (`syncCartFromBackend(true)` y luego `setItems`), así que la página muestra el carrito. Coincide con la captura 2.
- `[Probable]` El header (`frontend/components/SiteHeader.tsx` ~L738 y ~L578) fuerza el contador a 0 cuando la URL trae `APRO` y no encuentra el indicador de edición `kelor_whatsapp_receipt_editing_v1` en sessionStorage ni recibe el evento `kelor:whatsapp-receipt-edit-changed`. En las ~7.800 líneas revisadas de `CartCheckoutView.tsx` no aparece nada que escriba ese indicador ni que emita ese evento. Por eso el header muestra 0 aunque la página tenga 3 artículos.
- `[Probable]` Si el usuario tiene sesión iniciada, el header reemplaza cada 30 s su contador por `cartCount` de `/api/account/bootstrap` (`SiteHeader.tsx` ~L813). Ese valor corresponde al cliente de la sesión, no necesariamente al carrito compartido que se está editando, y es otra posible fuente de desincronización.
- `[Seguro]` Al editar, cada cambio de cantidad o eliminación se envía en el momento al backend con el código del carrito compartido (`updateCartQuantity`, `cart-store.ts` ~L1289). El asesor ve los cambios antes de que el cliente vuelva a enviar el pedido.
- `[Seguro]` Al editar se recargan los datos del formulario (nombre, correo, teléfono, modalidad y dirección) desde `fetchSharedStatus().contacto` (~L5307 y ~L2633-2672).

### Problema 3: "Vaciar carrito" después de editar muestra la tarjeta "Tu carrito fue compartido correctamente". Confirmado.
- `[Seguro]` `onConfirmClearCart` (~L5276) solo llama a `clearCart()`. No reinicia `whatsappShareNotice`, ni `whatsappShareReceiptEditing`, ni el contexto de edición (`kelor_wa_cart_edit_v1`), ni el asesor o el formulario.
- `[Seguro]` Con el carrito vacío y `whatsappShareNotice` todavía presente, la página entra en la rama `!hasItems && whatsappShareNotice` (~L7542-7587) y pinta la tarjeta "Tu carrito fue compartido correctamente" con el enlace anterior. Es la pantalla de la captura 1.
- `[Seguro]` `clearCart()` (`cart-store.ts` ~L1355) también llama a `carritoApi.eliminarTodo(code)` sobre el código del carrito compartido. Así se vacían en el servidor las líneas del carrito cuyo enlace ya tiene el asesor.
- `[Seguro]` Ya existe la acción "Nuevo carrito" del comprobante (`onStartNewCartFromReceipt`, ~L5341). Esa acción sí reinicia el estado local completo sin borrar el carrito compartido en el servidor, y sirve de referencia para el comportamiento que espera el dueño.
- `[Probable]` Si el usuario tiene sesión, el código del carrito puede ser su código de cliente (`readAuthenticatedClientCode`, `cart-store.ts` ~L224 y ~L462). En ese caso "iniciar un carrito nuevo" no generaría un código distinto. Ver P-05.

---

## 1. Objetivo

Que el carrito compartido por WhatsApp quede cerrado en el dispositivo del cliente en cuanto se muestra el comprobante, que se pueda reabrir completo y coherente (página y header) con "Editar carrito", y que "Vaciar carrito" deje un carrito nuevo y limpio sin restos del pedido compartido. Beneficiarios: el cliente, que deja de ver estados contradictorios, y los asesores de WhatsApp, que reciben un pedido que no cambia por accidente.

---

## 2. Historias de usuario y prioridad MoSCoW

| ID | Historia | Prioridad |
|---|---|---|
| HU-01 | Como cliente que acaba de compartir su carrito por WhatsApp, quiero que mi carrito quede vacío (en la página y en el header) al ver el comprobante, para no confundir el pedido enviado con una compra nueva. | Must |
| HU-02 | Como cliente en el comprobante, quiero seguir viendo el detalle del pedido compartido (código, asesor, líneas, cantidades, total) aunque mi carrito se haya limpiado, para tener constancia de lo que envié. | Must |
| HU-03 | Como cliente que pulsa "Editar carrito" en el comprobante, quiero recuperar exactamente las líneas, cantidades, variantes y datos del formulario del pedido compartido, con el contador del header igual al de la página, para corregir mi pedido sin volver a armarlo. | Must |
| HU-04 | Como cliente que editó su carrito compartido, quiero volver a enviarlo y obtener un comprobante actualizado, para que el asesor trabaje con la versión correcta. | Must |
| HU-05 | Como cliente que editó su carrito compartido, quiero que "Vaciar carrito" deje el carrito vacío y empiece uno nuevo, sin mostrar la tarjeta de "compartido correctamente", para empezar de cero. | Must |
| HU-06 | Como cliente que agrega productos después de compartir su carrito, quiero que esos productos vayan a un carrito nuevo, para no alterar el pedido que ya tiene el asesor. | Must |
| HU-07 | Como cliente con varias pestañas abiertas, quiero que la limpieza, la edición y el vaciado se reflejen en todas, para no ver contadores distintos. | Should |
| HU-08 | Como cliente que recarga la página del comprobante, quiero que mi carrito siga vacío y ver un estado coherente, para no reabrir el pedido sin querer. | Should |
| HU-09 | Como cliente que edita un pedido cuyos productos cambiaron de precio o de existencia, quiero que se me avise de los cambios antes de volver a enviarlo, para no enviar un pedido imposible de cumplir. | Could |
| HU-10 | Como asesor, quiero que la web me muestre el historial de versiones de un carrito compartido. | Won't (esta iteración) |

---

## 3. Criterios de aceptación (Gherkin)

### HU-01: limpieza al mostrar el comprobante
```gherkin
Escenario: Carrito limpio tras compartir por WhatsApp (invitado)
  Dado un invitado con 2 líneas y 3 unidades en el carrito
  Cuando completa "Continuar por WhatsApp" y se muestra el comprobante
  Entonces el contador del carrito en el header muestra 0 en un máximo de 2 segundos
  Y el contador del carrito flotante y del cajón del carrito muestran 0
  Y el carrito guardado en el dispositivo no contiene líneas
  Y el carrito guardado en el dispositivo ya no tiene asociado el código del carrito compartido

Escenario: Carrito limpio tras compartir por WhatsApp (usuario con sesión)
  Dado un usuario con sesión con 2 líneas y 3 unidades en el carrito
  Cuando completa "Continuar por WhatsApp" y se muestra el comprobante
  Entonces el contador del header muestra 0 en un máximo de 2 segundos
  Y sigue en 0 después de 2 refrescos automáticos del header (60 segundos)

Escenario: La limpieza local no altera el pedido compartido
  Dado un carrito compartido con código CTxxxxxxx y 3 unidades
  Cuando se muestra el comprobante y el carrito local se limpia
  Entonces al abrir el enlace /c/CTxxxxxxx desde otro dispositivo se ven las mismas 2 líneas y 3 unidades

Escenario: Navegar desde el comprobante
  Dado que se muestra el comprobante
  Cuando el cliente pulsa "Seguir comprando" y luego abre /carrito
  Entonces /carrito muestra el estado vacío y no muestra la tarjeta "Tu carrito fue compartido correctamente"
```

### HU-02: el comprobante conserva su detalle
```gherkin
Escenario: Detalle visible con carrito limpio
  Dado que se muestra el comprobante de un pedido con 2 líneas y 3 unidades por RD$3,580
  Cuando el carrito local ya está en 0
  Entonces el comprobante muestra el código del carrito, el asesor asignado, las 2 líneas con talla, color y cantidad, "Artículos totales" = 3 y un monto de RD$3,580
  Y el badge de la página no muestra "0 ARTÍCULOS" mientras el comprobante está visible (ver P-08)
```

### HU-03: restauración completa al editar
```gherkin
Escenario: Restaurar líneas, variantes y contador
  Dado el comprobante de un carrito compartido no procesado con 2 líneas (Conjunto Playero Limón x1, Bermuda 2 colores rojo vino x2)
  Cuando el cliente pulsa "Editar carrito"
  Entonces la página muestra las mismas 2 líneas con el mismo código de producto, color, talla y cantidad
  Y el badge de la página y el contador del header muestran 3 en un máximo de 2 segundos
  Y ambos valores siguen iguales después de 60 segundos sin interacción

Escenario: Restaurar datos del formulario de WhatsApp
  Dado un pedido compartido con nombre, teléfono, correo, modalidad "Envío nacional", provincia y terminal
  Cuando el cliente pulsa "Editar carrito"
  Entonces el formulario "Datos para pedido por WhatsApp" muestra esos 6 valores sin que el cliente los vuelva a escribir

Escenario: Restaurar con la URL del enlace compartido (?APRO=)
  Dado que el cliente abrió el carrito desde /c/CTxxxxxxx y está en el comprobante
  Cuando pulsa "Editar carrito"
  Entonces el contador del header muestra la misma cantidad que la página (no 0)

Escenario: Editar un carrito ya convertido en pedido
  Dado un carrito compartido que el asesor ya convirtió en pedido
  Cuando el cliente intenta "Editar carrito"
  Entonces el botón está deshabilitado o se muestra "Este carrito ya no está disponible para edición"
  Y el carrito local sigue en 0

Escenario: Editar dos veces
  Dado que el cliente editó, volvió a enviar y obtuvo un segundo comprobante
  Cuando pulsa "Editar carrito" otra vez
  Entonces se restauran las líneas y datos de la última versión enviada, no los de la primera

Escenario: Productos agregados después del checkout y luego "Editar"
  Dado que tras el comprobante el cliente agregó 1 producto nuevo a un carrito nuevo
  Cuando vuelve al comprobante y pulsa "Editar carrito"
  Entonces el resultado sigue la regla que se decida en P-04
```

### HU-04: reenvío tras editar
```gherkin
Escenario: Reenviar el carrito editado
  Dado un carrito compartido en edición al que el cliente quitó 1 unidad (de 3 a 2)
  Cuando pulsa "Completar por WhatsApp" con el formulario válido
  Entonces se muestra un comprobante con "Artículos totales" = 2 y el total recalculado
  Y el carrito local y el contador del header vuelven a 0 en un máximo de 2 segundos
  Y el enlace que recibe el asesor muestra 2 unidades (código y vigencia del enlace según P-02)
```

### HU-05: "Vaciar carrito" tras editar
```gherkin
Escenario: Vaciar inicia un carrito nuevo
  Dado un carrito compartido en edición con 3 unidades
  Cuando el cliente pulsa "Vaciar carrito" y confirma "Sí, vaciar carrito"
  Entonces la página muestra el estado "Tu carrito está vacío"
  Y no muestra la tarjeta "Tu carrito fue compartido correctamente" ni el enlace compartido
  Y el badge de la página y el contador del header muestran 0 en un máximo de 2 segundos
  Y el dispositivo ya no guarda el código del carrito compartido ni su contexto de edición

Escenario: Primer producto después de vaciar
  Dado que el cliente vació el carrito en edición
  Cuando agrega 1 producto desde el catálogo
  Entonces ese producto se guarda en un carrito con un código distinto del carrito compartido
  Y el enlace compartido anterior no muestra ese producto

Escenario: Recargar después de vaciar
  Dado que el cliente vació el carrito en edición
  Cuando recarga /carrito
  Entonces sigue viendo "Tu carrito está vacío" y el header muestra 0
  Y no se reabre el modo edición del carrito compartido

Escenario: Enlace ya enviado al asesor después de vaciar
  Dado que el asesor ya recibió el enlace /c/CTxxxxxxx
  Cuando el cliente vacía el carrito en edición
  Entonces al abrir el enlace, el asesor ve el resultado que se decida en P-01 (contenido intacto, carrito anulado o carrito vacío)

Escenario: Cancelar el vaciado
  Dado un carrito compartido en edición
  Cuando el cliente pulsa "Vaciar carrito" y luego "Cancelar"
  Entonces las líneas, las cantidades, el formulario y el contador del header no cambian
```

### HU-06: productos agregados después del checkout
```gherkin
Escenario: Nuevo producto tras el comprobante
  Dado que se mostró el comprobante del carrito CTxxxxxxx
  Cuando el cliente agrega 1 producto desde el catálogo
  Entonces el header muestra 1
  Y el producto queda en un carrito con un código distinto de CTxxxxxxx
  Y el enlace /c/CTxxxxxxx sigue mostrando solo las líneas compartidas
```

### HU-07: varias pestañas
```gherkin
Escenario: Sincronizar pestañas
  Dado que hay 2 pestañas de la tienda abiertas con 3 unidades en el carrito
  Cuando en la pestaña A se muestra el comprobante, se pulsa "Editar carrito" o se vacía el carrito
  Entonces el contador del header de la pestaña B muestra el mismo valor que A en un máximo de 2 segundos sin recargar
```

### HU-08: recargar en el comprobante
```gherkin
Escenario: Recargar el comprobante
  Dado que se muestra el comprobante
  Cuando el cliente recarga la página
  Entonces el header muestra 0 y la página no muestra las líneas del carrito compartido como carrito editable
  Y lo que se muestre en su lugar (comprobante o carrito vacío) sigue lo que se decida en P-06
```

### HU-09: cambios de precio o existencia al editar
```gherkin
Escenario: Cambió el precio o la existencia
  Dado un carrito compartido en el que 1 producto cambió de precio o tiene menos existencia que la cantidad pedida
  Cuando el cliente pulsa "Editar carrito"
  Entonces se muestra un aviso con el nombre del producto afectado antes de permitir reenviar
  Y el precio y la cantidad que se aplican siguen lo que se decida en P-07
```

---

## 4. Fuera de alcance
- Cambios en el checkout web (tarjeta Azul y contra entrega), salvo no romper su limpieza actual.
- Rediseño visual del comprobante o de la página del carrito.
- Cambios en la asignación de asesores, en el mensaje de WhatsApp o en el formato del enlace `/c/<código>`.
- Panel o vista del asesor (historial de versiones del carrito, HU-10).
- Notificar al asesor por correo o WhatsApp cuando el cliente edita o vacía un carrito compartido.
- Recuperar entre dispositivos distintos un carrito local vaciado.

---

## 5. Métricas de éxito
- 100 % de los escenarios Gherkin de HU-01 a HU-08 en verde en la suite automatizada y en la validación de QA, en invitado y en usuario con sesión.
- 0 casos, en 20 ejecuciones manuales de QA de "Editar → Vaciar", en que aparezca la tarjeta "Tu carrito fue compartido correctamente" con el carrito vacío.
- 0 diferencias entre el badge de la página y el contador del header en 20 ejecuciones de "Comprobante → Editar → Reenviar → Editar → Vaciar", medido 2 s y 60 s después de cada acción.
- 0 carritos compartidos con líneas agregadas después del comprobante, medido en el backend durante 14 días tras la salida a producción (carritos con fecha de modificación de líneas posterior al registro del contacto de WhatsApp, excluidas las ediciones explícitas que se reenviaron).
- Reportes de asesores sobre "carrito cambió o quedó vacío sin aviso": la línea base y la meta están pendientes (P-09).

---

## 6. Preguntas abiertas
- **P-01: "Vaciar" y el carrito compartido en el servidor.** Hoy "Vaciar carrito" borra las líneas del carrito compartido en el servidor, y el asesor que abra el enlace lo ve vacío. ¿"Borrar el carrito actual" significa (a) dejar intacto el pedido compartido y solo desvincularlo del dispositivo, (b) anularlo para que el enlace del asesor diga que fue cancelado por el cliente, o (c) vaciarlo como hoy?
- **P-02: código y enlace al reenviar.** Al reenviar un carrito editado, ¿se mantiene el mismo código (CTxxxxxxx) y el mismo enlace, de modo que el enlace viejo del asesor muestre la versión nueva, o se genera un código o token nuevo e invalida el anterior?
- **P-03: cambios en vivo durante la edición.** Hoy cada cambio de cantidad hecho en "Editar" se refleja en el carrito del asesor antes de reenviar. ¿Es aceptable o los cambios deben aplicarse solo al pulsar reenviar? Si el cliente edita y abandona sin reenviar, ¿qué versión debe tener el asesor?
- **P-04: carrito nuevo con productos y luego "Editar" el compartido.** Si tras el comprobante el cliente armó un carrito nuevo y vuelve a "Editar carrito" del pedido compartido, ¿se reemplaza el carrito nuevo, se combinan las líneas o se bloquea la edición con un aviso?
- **P-05: usuario con sesión.** Si el código del carrito de un usuario con sesión coincide con su código de cliente, ¿cómo se distingue el pedido compartido del "carrito nuevo"? ¿Debe el usuario con sesión recibir siempre un código de carrito distinto por cada pedido compartido?
- **P-06: recargar en el comprobante.** ¿El comprobante debe seguir visible tras recargar o volver a la página (y por cuánto tiempo), o basta con mostrar el carrito vacío? El enlace compartido también llega por correo.
- **P-07: precio y existencia al editar.** Al restaurar, ¿se usa el precio vigente o el precio con que se compartió? Si no hay existencia suficiente, ¿se ajusta la cantidad automáticamente, se elimina la línea o solo se avisa?
- **P-08: badge "0 ARTÍCULOS" en el comprobante.** Con el carrito limpio, ¿el badge superior de la página debe mostrar 0 (carrito actual) o las unidades del pedido compartido mientras el comprobante está visible?
- **P-09: línea base de incidencias.** ¿Hay registro de cuántos pedidos por WhatsApp llegaron alterados o vacíos al asesor en los últimos 30 días, para fijar la meta de reducción?
- **P-10: umbral de sincronización.** Se proponen 2 segundos como tiempo máximo para que el header y las pestañas reflejen los cambios. ¿El dueño lo valida o prefiere otro umbral?

Spec lista para aprobación del dueño

---
Proyecto: [[KOC]]
