---
tags: [kelor, qa]
origen: "docs/qa/carrito-checkout-whatsapp.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# QA: Ciclo de vida del carrito tras el checkout por WhatsApp (ADR 011)

- Spec: `docs/specs/carrito-checkout-whatsapp.md`
- ADR: `docs/adr/011-carrito-checkout-whatsapp.md` (aprobado, con correcciones C-0 a C-3 de la sección 2.2)
- Fecha: 2026-10-22 (ronda 1) y ronda 2 (ver sección 10)
- Alcance de esta validación: automatizada (Jest/RTL y MSTest). No hay base de datos ni E2E; la validación contra el backend real queda como checklist Q-02 (sección 7).

## Veredicto final

**RECHAZADO**

Motivo: el criterio HU-03 (Must) falla con el contrato real del backend (QA-001: al editar se pierden talla y color). Hay además dos hallazgos de severidad Media (QA-002 coherencia de precio y QA-003 sesión de edición vacía). Los tres bugs originales del dueño están corregidos y el checkout con pago no cambia.

## 1. Resultados de los comandos

| Comando | Resultado |
|---|---|
| `npm test` (frontend/) | 71 suites, 481 tests, todos en verde (incluye los 36 nuevos de QA; 2 son `it.failing`, ver QA-001 y QA-003) |
| `npx tsc --noEmit` (frontend/) | 0 errores |
| `npx eslint` sobre los archivos modificados y los tests nuevos | 0 errores. 1 aviso en `src/services/api.ts:32` (`BACKEND_TARGET` sin uso; no pertenece al código del endpoint nuevo) |
| `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | 83 de 83 en verde (incluye `SharedCartReplaceValidationTests` y `WhatsappCartSeparationTests`) |

## 2. Tests añadidos por QA (Q-01)

- `frontend/__tests__/components/CartCheckoutWhatsappLifecycle.test.tsx` (31 tests). Usa el `cart-store`, la sesión de edición, la instantánea y el ciclo de vida reales; solo simula la red (servidor falso con estado) y la URL (`router.replace` actualiza `useSearchParams`).
- `frontend/__tests__/components/SiteHeaderCartCount.test.tsx` (5 tests). No existía ningún test de `SiteHeader`. Usa `jest.useFakeTimers()` (2 s, 30 s y 60 s), `StorageEvent` entre pestañas, bootstrap devolviendo `cartCount=3` y el cajón real.

Marcas `it.failing`: pasan mientras el bug exista y avisan en rojo cuando se corrija, para que el dev las convierta en `it`.

## 3. Tabla de verificación

LC = `CartCheckoutWhatsappLifecycle.test.tsx`; SH = `SiteHeaderCartCount.test.tsx`.

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-01 Carrito limpio tras compartir (invitado): header 0 en ≤ 2 s, flotante y cajón en 0, carrito guardado sin líneas ni código compartido | LC "HU-01 invitado…"; SH "HU-01 invitado: … 0 en <= 2 s y siguen en 0 tras 60 s" | OK |
| HU-01 Carrito limpio (usuario con sesión): 0 en ≤ 2 s y sigue en 0 tras 60 s | LC "HU-01 usuario con sesión: se separa el código (P-05)…"; SH "HU-01 usuario con sesión … cartCount=3 de bootstrap" | OK |
| HU-01 La limpieza local no altera el pedido compartido | LC "HU-01 invitado" (servidor intacto, 0 llamadas a `eliminarTodo`) y `expectSharedServerUntouched`. El paso "abrir /c/ desde otro dispositivo" depende del backend real | OK (frontend). Verificar en Q-02 paso 4 |
| HU-01 Navegar desde el comprobante: `/carrito` vacío y sin tarjeta "compartido correctamente" | LC "HU-01 'Navegar'…"; LC "'Nuevo carrito' desde el comprobante…" | OK |
| HU-02 Detalle visible con carrito limpio (código, asesor, líneas con talla y color, "Artículos totales" = 3, monto, badge ≠ "0") | LC "HU-01 invitado" (aserciones de HU-02) | OK |
| HU-03 Restaurar líneas, variantes y contador (mismo código, color, talla, cantidad; badge = header; estable a 60 s) | LC "restaura líneas, variantes y formulario…"; SH "HU-03 con ?APRO=… a los 60 s" (con filas que incluyen COLOR y SIZE) | **FALLA** con el contrato real: QA-001 (`it.failing` "QA-001 HU-03…") |
| HU-03 Restaurar datos del formulario (6 valores) | LC "restaura líneas, variantes y formulario…" (nombre, teléfono, correo, provincia, terminal y modalidad inferida por la presencia de terminal) | OK |
| HU-03 Restaurar con la URL del enlace (`?APRO=`): header = página | LC "sin pedido y token válido: entra en edición local…"; SH "HU-03 con ?APRO=" | OK |
| HU-03 Editar un carrito ya convertido en pedido | LC "HU-03 convertido en pedido…" (botón deshabilitado, local en 0); LC "con pedido: vista de carrito procesado…" (enlace) | OK |
| HU-03 Editar dos veces: se restaura la última versión | LC "reenvía con el mismo código y token…" (segunda edición restaura 2 unidades) | OK |
| HU-03 Productos agregados después del checkout y luego "Editar" (P-04) | LC "HU-03 P-04 desde el comprobante: Cancelar…; Reemplazar…" | OK |
| HU-04 Reenviar el carrito editado (3 → 2 unidades, comprobante nuevo, local en 0, mismo código y token) | LC "reenvía con el mismo código y token…"; LC "Reenviar desde el enlace…"; límites: LC "PROCESADO en el reemplazo…" y "R-7: si falla el registro…" | OK (el total recalculado usa precios locales; ver QA-002) |
| HU-05 Vaciar inicia un carrito nuevo (sin tarjeta, header 0, sin código ni sesión) | LC "vacía a un carrito normal…"; LC "Vaciar tras entrar por el enlace…"; LC "usuario con sesión: Editar y Vaciar…" | OK |
| HU-05 Primer producto después de vaciar: código distinto del compartido | LC "recargar tras vaciar … el primer producto nuevo usa un código distinto" | OK |
| HU-05 Recargar después de vaciar: sigue vacío, no reabre la edición | LC "recargar tras vaciar sigue vacío…" | OK |
| HU-05 Enlace ya enviado al asesor después de vaciar (P-01: contenido intacto) | LC "vacía a un carrito normal…" (`eliminarTodo` nunca llamado; servidor con 2 líneas) | OK |
| HU-05 Cancelar el vaciado | LC "Cancelar el vaciado no cambia líneas, cantidades ni formulario" | OK |
| HU-06 Nuevo producto tras el comprobante: código distinto y enlace compartido sin cambios | LC "HU-06 producto nuevo tras el comprobante…" | OK |
| HU-07 Sincronizar pestañas (comprobante, editar, vaciar) en ≤ 2 s sin recargar | SH "HU-07 pestañas: un StorageEvent…" (Editar y Vaciar); comprobante cubierto por SH "HU-01 invitado" | OK |
| HU-08 Recargar el comprobante (header 0, líneas no editables, comprobante según P-06) | LC "HU-08 recargar el comprobante…"; límite LC "HU-08 límite: un marcador que no coincide…" | OK |
| HU-09 Cambió el precio o la existencia: aviso con el nombre del producto (P-07/C-3) | LC "HU-09 aviso: precio cambiado, cantidad reducida y línea sin existencia…" | OK (el aviso de precio da falsos positivos; QA-002) |
| C-1 Enlace `/c/` sin pedido → edición local sin adoptar el código; retira APRO y token de la URL | LC "sin pedido y token válido…" | OK |
| C-1 Enlace con pedido → solo lectura | LC "con pedido: vista de carrito procesado…" | OK |
| C-1 Token inválido y formato de código inválido | LC "token inválido…" y "formato de código inválido…" | OK |
| C-1 P-04 desde el enlace: Cancelar y Reemplazar | LC "P-04 desde el enlace…" y "WCAG 2.1 AA del diálogo P-04…" | OK |
| C-1 Recarga con APRO: `resumed` sin volver a pedir líneas | LC "recargar con APRO en la URL reanuda la sesión…" | OK |
| C-0 Checkout con pago sin cambios: tarjeta (retorno Azul aprobado) vacía el carrito y llama a `eliminarTodo` con el código propio | LC "tarjeta (retorno Azul aprobado)…" | OK |
| C-0 Checkout con pago: contra entrega vacía el carrito y llama a `eliminarTodo` con el código propio (flujo completo por la interfaz) | LC "contra entrega: crea la orden…" | OK |
| Invariante: `eliminarTodo`, `eliminarProducto`, `operarCantidad` e `insertarProducto` nunca se llaman con el código compartido en el flujo WhatsApp | `expectSharedServerUntouched` en 6 tests de LC (más las aserciones directas de `eliminarTodo` en otros 4) | OK |
| Accesibilidad WCAG 2.1 AA (UX derivada: no hay `docs/ux/`): diálogo P-04 (rol, nombre, descripción, foco inicial, trampa de Tab, Escape, ≥ 44 px) y aviso `role="status"` con `aria-live="polite"` | LC "WCAG 2.1 AA del diálogo P-04…" y LC "HU-09 aviso…" | OK |

Backend (MSTest, métodos puros): `SharedCartReplaceValidationTests` y `WhatsappCartSeparationTests` en verde. Las transacciones SQL no se pueden probar sin base de datos (Q-02).

## 4. Los tres bugs originales del dueño

| Bug | Resultado | Evidencia |
|---|---|---|
| (a) Carrito y header quedan en 0 al mostrar el comprobante | Corregido | LC "HU-01 invitado" y "HU-01 usuario con sesión"; SH "HU-01 invitado" y "usuario con sesión" (60 s con bootstrap devolviendo 3) |
| (b) "Editar" carga el carrito y el header coincide con la página | Corregido para líneas, cantidades y formulario. Con el contrato real faltan talla y color (QA-001) | LC "restaura líneas…"; SH "HU-03 con ?APRO=" |
| (c) "Vaciar" tras editar deja un carrito vacío normal, sin tarjeta y sin tocar el servidor | Corregido | LC "vacía a un carrito normal…" (0 llamadas a `eliminarTodo`, servidor con 2 líneas, sesión y código borrados) |

## 5. Contrato frontend ↔ backend (`TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB`)

| Elemento | Frontend (`api.ts` L473-489, `whatsapp-cart-lifecycle.ts` L215-248) | Backend (`CarritoController.cs` L447-534, `SharedCartReplaceValidator.cs`) | Coincide |
|---|---|---|---|
| Método y cuerpo | `POST`, JSON | `[HttpPost]`, `CarritoCompartidoReemplazoSolicitud` | Sí |
| `CODIGO_CARRITO` | código normalizado en mayúsculas (`^CT\d{4,}$` en el frontend) | `^CT\d{7,18}$` | Sí (el backend es más estricto; códigos de 4-6 dígitos no son anuales) |
| `TOKEN` | token de la sesión de edición, solo `[A-Za-z0-9\-_]` | obligatorio, máx. 128, `IsWhatsappSharedCartTokenValid` (largo o corto) | Sí |
| `ITEMS[].CODIGO / CANTIDAD / PRECIO` | `item.code / item.quantity / item.price` | 1-100 líneas, sin duplicados, `CANTIDAD` entera 1-99, `PRECIO` > 0 y ≤ 1.000.000 | Sí, con dos aristas: el frontend no limita a 99 por línea y un `PRECIO` 0 se rechaza aunque el servidor lo ignora (mensaje de validación sin tratamiento especial) |
| Respuesta OK | `resultado`, `codigoCarrito`, `cantidadTotal` | `{ resultado:true, mensaje:"", codigoCarrito, cantidadTotal, lineas }` | Sí (`lineas` no se usa) |
| Motivos | `TOKEN_INVALIDO` → `unavailable/token_invalid`; `PROCESADO` → `unavailable/processed`; el resto → `error` con `mensaje` | `TOKEN_INVALIDO`, `PROCESADO`, `VALIDACION`, `NO_ENCONTRADO`, `ERROR` | Sí |
| Códigos HTTP | No depende del código HTTP | Siempre 200 (convención legacy `resultado`) | Sí |
| Orden | `replaceSharedCart` y después `registrarClienteWhatsappPedido` con el mismo `CODIGO_CARRITO` | no registra contacto ni envía correo | Sí (LC verifica el orden de llamadas) |
| Precio | envía el precio local | lo valida pero lo recalcula con `PRODUCTO_PRECIO_CLIENTE_TIENDA` y aplica la regla 3 y 5 | Coincide con lo declarado, pero origina QA-002 |
| `ESTADO` (`fetchSharedStatus`) | lee `tokenRequerido`, `tokenValido`, `codigoPedido`, `disponible`, `contacto` | sin cambios | Sí |
| `CANTIDAD_DISPONIBLE` | `Number(row.CANTIDAD_DISPONIBLE)` (ausente = sin existencia) | la devuelve siempre `TIENDA_CARRITO_CLIENTE_TIENDA` (`CD_Carrito.cs` L216) | Sí |
| `COLOR` / `SIZE` | `mapBackendCartItem` los lee de la fila | la entidad `Carrito` y `CD_Carrito.cs` L207-219 **no los devuelven** | **No: QA-001** |

## 6. Bugs encontrados

### QA-001 — Al editar se pierden talla y color con el contrato real (frontend, severidad Media-Alta)

Incumple HU-03 (Must): "las mismas 2 líneas con el mismo código de producto, color, talla y cantidad".

- Pasos: compartir un carrito de 2 líneas con talla y color por "Continuar por WhatsApp"; en el comprobante pulsar "Editar carrito" (o abrir `/c/<código>` desde otro dispositivo).
- Esperado: las líneas restauradas muestran talla y color, igual que en el primer comprobante.
- Obtenido: las líneas restauradas no traen `color` ni `size`. `fetchItems` (`TIENDA_CARRITO_CLIENTE_TIENDA`) no devuelve `COLOR` ni `SIZE`: la entidad `Carrito` solo tiene `CODIGO_ID, CODIGO, DESCRIPCION, PRECIO, CANTIDAD, TOTAL, RUTA_IMAGEN, CANTIDAD_DISPONIBLE, D, MEGUSTA` (`backend/CapaEntidad/Carrito.cs`; `backend/CapaDatos/CD_Carrito.cs` L207-219). Antes del ADR esto no se notaba porque la sincronización completaba `color` y `size` con el carrito local (`cart-store.ts` L1116-1139) y ahora el carrito local está vacío al editar.
- Efecto: se pierden las etiquetas "Talla" y "Color" en el carrito en edición y en el comprobante nuevo, y el mensaje de WhatsApp reenviado. El nombre de la línea (`DESCRIPCION`) sí incluye color y talla, por eso no se pierde la información en el servidor.
- Archivo:línea: `frontend/src/lib/whatsapp-cart-lifecycle.ts` L143-148 (`mapBackendCartItem(row)` sin completar variantes); `frontend/src/lib/cart-store.ts` L1050-1051.
- Test: `it.failing` "QA-001 HU-03…" en LC.
- Sugerencia: con `source: "receipt"`, completar `color` y `size` desde `snapshot.lines` por `code`. Con `source: "link"` (otro dispositivo) no hay instantánea: obtenerlos del detalle de producto (`fetchDetalleProducto`) o añadir `COLOR`/`SIZE` a la respuesta del backend.
- Responsable: frontend (opción backend si se amplía la respuesta).

### QA-002 — El precio que ve el cliente al editar puede diferir del que guarda el servidor (frontend y backend, severidad Media)

B-03 se confirma: `fetchDetalleProducto("0", …)` devuelve `PRECIO` de nivel 1 más `PRECIO_OFERTA`. El servidor guarda otro valor: `dbo.PRODUCTO_PRECIO_CLIENTE_TIENDA` (nivel del cliente u oferta) y después la regla 3 y 5 (`TIENDA_CARRITO_3_Y_5_OPERACION_WEB`, `PRECIO2` cuando se alcanzan 3 o más unidades; se aplica por combinación tipo/modelo, así que el frontend no puede replicarla por línea).

- Pasos: con un carrito de 3 o más unidades del mismo tipo/modelo (precio guardado = `PRECIO2`), pulsar "Editar carrito" como invitado.
- Esperado: el precio mostrado es el vigente real y el aviso P-07 solo aparece si de verdad cambió.
- Obtenido:
  1. `beginWhatsappCartEdit` sobrescribe el precio guardado por el de nivel 1 u oferta (`whatsapp-cart-lifecycle.ts` L150-153 y L180-188, `cart-store.ts` L1009-1034). Aparece un aviso "el precio cambió de X a Y" falso, con un precio mayor.
  2. Durante la edición la regla por cantidad no se recalcula (modo desacoplado), así que subir de 2 a 3 unidades no baja el precio en pantalla.
  3. Al reenviar, el comprobante nuevo y el mensaje de WhatsApp se construyen con los precios locales (`CartCheckoutView.tsx` L5594-5610 y L6157), mientras que el asesor ve los precios que el servidor recalculó. Los totales pueden no coincidir.
  4. Con sesión, `repriceLocalItemsForAuthenticatedClient` aplica el nivel del cliente pero tampoco la regla 3 y 5.
- Alcance: el servidor manda y no se corrompen datos (el precio del request se ignora, que es lo correcto). El riesgo es de confianza: total mostrado distinto del total del asesor y avisos falsos. Por eso Media y no Alta.
- Sugerencia: tras `replaceSharedCart` OK, releer `fetchItems(código)` y construir la instantánea con los precios guardados; al restaurar, no comparar contra el precio por nivel cuando el carrito ya tiene la regla 3 y 5 aplicada (o no mostrar `price_changed` si la diferencia se explica por esa regla). Opcional en backend: que la respuesta del reemplazo incluya el total guardado.
- Responsable: frontend (principal) y backend (opcional).

### QA-003 — Sesión de edición vacía atrapa al cliente si todas las líneas están agotadas (frontend, severidad Media-Baja)

- Pasos: tras compartir, dejar sin existencia todas las líneas del carrito compartido; pulsar "Editar carrito".
- Esperado: no se abre una edición sin líneas; se informa y el comprobante o el carrito normal siguen disponibles.
- Obtenido: se guarda la sesión de edición con `items = []` (`whatsapp-cart-lifecycle.ts` L192-211). El carrito queda vacío y sin botón "Vaciar carrito"; el pago web queda bloqueado (`openedFromSharedCartLink` es verdadero con sesión de edición) y cualquier producto que se agregue desde el catálogo entra en la copia de trabajo del pedido compartido (modo desacoplado), con riesgo de reenviar productos ajenos al pedido del asesor. La sesión dura 24 h o hasta que el cliente reenvíe (hace falta al menos una línea) o vacíe.
- Archivo:línea: `frontend/src/lib/whatsapp-cart-lifecycle.ts` L155-211.
- Test: `it.failing` "QA-003…" en LC.
- Sugerencia: si `items.length === 0`, devolver `unavailable` (o `error`) sin guardar la sesión y sin tocar lo local, con el aviso de las líneas quitadas.
- Responsable: frontend.

### Observaciones (no bloquean)

| ID | Hallazgo | Severidad | Responsable |
|---|---|---|---|
| O-1 | Durante una edición activa (hasta 24 h) no hay indicador fuera de `/carrito` de que "agregar al carrito" va a la copia de trabajo del pedido compartido, y el pago web queda bloqueado hasta reenviar o vaciar. Es consecuencia del diseño aprobado (ADR 4.3 y 4.6), pero conviene una señal visible (por ejemplo, en el header) o un "Cancelar edición" explícito. | Baja | frontend / owner (UX) |
| O-2 | `TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB` responde `NO_ENCONTRADO` antes de validar el token (`CarritoController.cs` L466-476). Como los códigos son secuenciales, permite saber qué códigos existen sin token. `ESTADO` ya tiene un comportamiento similar, por lo que no empeora la situación actual. | Baja | backend |
| O-3 | La prop `sharedCartBlocked` de `CartDrawer` quedó sin uso (`CartDrawer.tsx` L32, L190, L222-286, L340, L390). Código muerto declarado por el dev. | Baja | frontend |
| O-4 | Ventana de carrera declarada entre la comprobación "no es pedido" y el reemplazo (`CarritoController.cs` L478-498): un pedido creado en esos milisegundos podría recibir líneas nuevas. Aceptable para esta iteración; documentada. | Baja | backend |
| O-5 | El servidor rechaza productos con `ACTIVO` NULL o 0 (desviación declarada). Es coherente con C-3. La inserción usa una fila por producto con `CANTIDAD` (el ADR decía una fila por unidad); hay que confirmar en Q-02 que la materialización de pedidos y `TIENDA_CARRITO_CLIENTE_TIENDA` lo agrupan igual que las filas de `TIENDA_CARRITO_INSERTAR_WEB`. | Baja | backend |
| O-6 | Tras separar el carrito de una cuenta, un segundo envío de la misma cuenta no hereda el asesor del primero (afinidad "PREVIO_SESION"; ver `docs/qa/notas-backend-011.md` R-3). | Baja | backend / owner |
| O-7 | Al terminar la edición con éxito no se mueve el foco ni se anuncia el cambio de vista (WCAG 4.1.3). Los avisos de ajuste sí usan `role="status"`. | Baja | frontend |

Las desviaciones declaradas por los devs se evaluaron así: el precio del request se valida y se ignora (correcto, ver QA-002 para el efecto en pantalla); `beginWhatsappCartEdit` vacía lo local después de cargar las líneas (correcto: ante un error no se pierde el carrito propio); el efecto de contacto ya no pisa el formulario editado (correcto, probado); se eliminó `setCartClientCode(finalCartCode)` en el primer envío (correcto, probado: el invitado queda sin código compartido); la prop `sharedCartBlocked` sin uso (O-3).

## 7. Q-02: validación manual con el backend real (checklist para el dueño)

Entorno: usar pruebas o preproducción con una copia de la base. Aplicar los pasos en orden; anotar el resultado de cada uno.

1. **Aplicar el script SQL de índices.**
   1. Hacer respaldo de la base del entorno.
   2. Ejecutar `DataBaseMs/migrations/2026-10-22_carrito_compartido_reemplazo_indices.sql` (por ejemplo con `sqlcmd -S <servidor> -d <base> -E -i DataBaseMs\migrations\2026-10-22_carrito_compartido_reemplazo_indices.sql`; usar las credenciales del entorno, sin escribirlas en ningún documento). El script es idempotente.
   3. Comprobar que existen `IX_TIENDA_CARRITO_WEB_CLIENTE_ID`, `IX_CLIENTE_TEMPORAL_PAGINA_WEB_CODIGO` e `IX_PRODUCTO_CODIGO` (o un índice previo con `CODIGO` como primera columna): `SELECT name FROM sys.indexes WHERE object_id IN (OBJECT_ID('dbo.TIENDA_CARRITO_WEB'), OBJECT_ID('dbo.CLIENTE_TEMPORAL_PAGINA_WEB'), OBJECT_ID('dbo.PRODUCTO'))`.
2. **Desplegar** backend y frontend con estos cambios.
3. **Compartir como invitado.** Con 2 líneas y 3 unidades, completar "Continuar por WhatsApp".
   - El header, el carrito flotante y el cajón muestran 0 en 2 s.
   - En DevTools: `kelor_cart_v1` es `[]`, no existe `kelor_cart_code_v1` ni la cookie `KELOR_CCC` con el código compartido, y existe `kelor_wa_receipt_v1` en `sessionStorage`.
   - El comprobante muestra código, asesor, líneas con talla y color, "Artículos totales" = 3 y el monto.
4. **Pedido intacto (HU-01).** Abrir `/c/<código>?t=<token>` desde otro dispositivo o navegador sin sesión: se ven las mismas líneas y unidades. En SQL: `SELECT * FROM dbo.TIENDA_CARRITO_WEB WHERE CLIENTE_ID = '<código>'`.
5. **Recargar y navegar.** Recargar el comprobante (sigue visible, header 0). Pulsar "Seguir comprando" y volver a `/carrito` sin `wa_receipt`: estado vacío, sin la tarjeta "compartido correctamente".
6. **Editar desde el comprobante.**
   - Verificar talla y color de las líneas (aquí se confirma QA-001 con el backend real).
   - Los 6 campos del formulario aparecen restaurados.
   - Badge de la página y header muestran lo mismo; esperar 60 s y volver a comparar.
   - Cambiar una cantidad y confirmar que en SQL las filas del código compartido **no** cambian (P-03).
7. **Reenviar.** Bajar de 3 a 2 unidades y reenviar.
   - El comprobante muestra 2 unidades, el local y el header quedan en 0 en 2 s.
   - SQL: las filas del código compartido reflejan la nueva cantidad; el enlace y el token son los mismos; el asesor ve 2 unidades.
   - Comparar el total del comprobante con la suma de `TIENDA_CARRITO_WEB.TOTAL` del código (QA-002; probar con 3 o más unidades de un mismo tipo/modelo para activar la regla 3 y 5).
   - Comparar la forma de las filas con las de un carrito creado por `TIENDA_CARRITO_INSERTAR_WEB` (una fila por producto con `CANTIDAD`, O-5) y confirmar que "Mis pedidos", la conversión a pedido y `TIENDA_CARRITO_CLIENTE_TIENDA` las leen igual.
8. **Editar → Vaciar (20 ejecuciones).** Ninguna muestra la tarjeta "Tu carrito fue compartido correctamente". SQL: las filas del compartido siguen intactas. Recargar `/carrito`: sigue vacío y sin edición. Agregar un producto: queda bajo un código distinto del compartido.
9. **Comprobante → Editar → Reenviar → Editar → Vaciar (20 ejecuciones).** Badge y header idénticos a los 2 s y a los 60 s de cada acción.
10. **Entrada por enlace.**
    - Sin pedido: `/c/<código>?t=<token>` entra en edición, la URL pierde `APRO` y el token, y el carrito local no adopta el código compartido.
    - Con un carrito propio en el dispositivo: aparece el diálogo P-04; probar "Cancelar" (carrito propio intacto) y "Reemplazar y editar".
    - Reenviar desde el enlace: el asesor ve la nueva versión con el mismo enlace.
    - Recargar durante la edición: se reanuda sin volver a pedir las líneas.
11. **Enlace de un carrito ya convertido en pedido.** Convertir un carrito compartido en pedido desde el panel del asesor; abrir `/c/<código>`: vista "carrito procesado" sin edición. En el comprobante, "Editar carrito" aparece deshabilitado. Probar el reemplazo contra ese código con un cliente HTTP: responde `motivo: "PROCESADO"`.
12. **Token inválido.** Alterar el parámetro `t`: vista "enlace no válido" y carrito local sin cambios. El reemplazo responde `motivo: "TOKEN_INVALIDO"`.
13. **Usuario con sesión (P-05).**
    - Iniciar sesión, agregar 2 líneas y compartir.
    - SQL: las líneas pasaron a un código anual nuevo (`TIENDA_CARRITO_WEB`), existe su fila en `CLIENTE_TEMPORAL_PAGINA_WEB` y el código de cuenta quedó sin líneas.
    - El header muestra 0 a los 2 s y a los 60 s (esperar dos refrescos).
    - Agregar un producto: queda bajo el código de cuenta. Editar y reenviar: usa el código compartido, sin segunda separación.
    - Probar el enlace `/c/<código nuevo>` y verificar el asesor asignado.
14. **Existencia (C-3).** Bajar `PRODUCTO.CANTIDAD` de un producto del carrito compartido a un valor menor y luego a 0; pulsar "Editar carrito": el aviso nombra el producto, la cantidad se ajusta o la línea se quita. Con todos los productos en 0 se reproduce QA-003. Intentar reenviar una cantidad mayor que la existencia: respuesta `VALIDACION` y la edición sigue abierta.
15. **Varias pestañas.** Con 2 pestañas y 3 unidades, ejecutar comprobante, editar y vaciar en la pestaña A; el header de B coincide en ≤ 2 s sin recargar.
16. **Checkout con pago sin cambios.** Una compra de prueba contra entrega y otra con tarjeta (entorno de pruebas de Azul): el carrito queda vacío al aprobar y las filas del código propio se borran en SQL.
17. **Límites del reemplazo.** Probar con un carrito de 100 líneas y de 99 unidades en una línea (respuesta en tiempo razonable) y con 101 líneas (respuesta `VALIDACION`).

Criterio de aceptación de Q-02: pasos 3 a 17 sin diferencias; los pasos 6, 7 y 14 deben confirmar la corrección de QA-001, QA-002 y QA-003 tras el nuevo ciclo de dev.

## 8. Documentación (README)

El `README.md` ya incluye el bloque "Decisiones de diseño frontend (carrito-checkout-whatsapp, ADR 011)" añadido por el frontend. Las secciones `### 📦 Nuevas Capacidades y Cambios (carrito-checkout-whatsapp)` y la tabla de `### 🔧 Referencia Técnica de Funciones y Hooks` se incorporan al validar la feature, es decir, cuando el veredicto pase a APROBADO, para no documentar como válido un comportamiento con bugs abiertos.

## 9. Siguiente paso

Volver al paso 5 del flujo: el frontend corrige QA-001, QA-002 y QA-003 (y el backend opcionalmente la respuesta de QA-002). Después QA convierte los dos `it.failing` en `it`, repite la suite y el dueño ejecuta Q-02.

## 10. Ronda 2

### Veredicto de la ronda 2

**RECHAZADO** (pendiente de un hallazgo menor, QA-004). QA-001, QA-002 y QA-003 y O-2 quedan corregidos y validados; el veredicto de la sección "Veredicto final" de la ronda 1 queda sustituido por este. El README no se actualiza hasta APROBADO.

### Comandos

| Comando | Resultado |
|---|---|
| `npm test` (frontend/) | 71 suites, 487 tests, todos en verde (incluye 1 `it.failing` nuevo, QA-004) |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint` (archivos modificados y tests) | 0 errores; mismo aviso previo en `src/services/api.ts:32` |
| `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | 88 de 88 en verde (5 nuevos de O-2) |

### Revalidación

| Hallazgo | Resultado | Evidencia |
|---|---|---|
| QA-001 con `source: "receipt"` | Corregido | LC "QA-001 HU-03…" ahora es `it` y pasa (variantes desde `snapshot.lines`) |
| QA-001 con `source: "link"` sin instantánea | **Parcial: QA-004** | ver abajo |
| QA-002 | Corregido, con límites (abajo) | `readStoredPrices` tras el reemplazo; comprobante y mensaje usan `storedPrices` (`CartCheckoutView.tsx` L6038-6043); el aviso solo sale si el precio guardado no coincide con ningún precio del detalle |
| QA-003 | Corregido | LC "QA-003…" ahora es `it` y sigue probando el criterio: aviso visible, `getCartCount() === 0` y `readWhatsappCartEditSession() === null` (el dev solo cambió el texto esperado) |
| Alineación con el backend (`^CT\d{7,18}$`, tope 99, precio 0 → 0.01) | Correcta | `whatsapp-cart-lifecycle.ts` L283-286. 0.01 es aceptable: el servidor ignora el precio y solo lo valida (> 0); solo evita un rechazo espurio |
| O-2 | Corregido | El reemplazo responde `TOKEN_INVALIDO` con el mismo mensaje para un carrito inexistente, comparando contra un código ficticio (`CarritoController.cs` L466-477); el frontend ya trata `TOKEN_INVALIDO` como `token_invalid` |
| O-3 y O-7 | No hechos (declarado); siguen como observaciones Baja | |

### Nuevo hallazgo

**QA-004 (frontend, Media-Baja): con entrada por enlace sin instantánea la talla se muestra como id numérico.**
- Contraste con el backend: `TIENDA_PRODUCTO_BUSCAR_WEB` (`ProductosController.cs` L792-815, entidad `Tienda_Productos`) devuelve `COLORES`, `COLOR_ID`, `SIZE_ID` (id numérico), `TALLAS` (etiqueta, p. ej. "M") y `COLOR_NOMBRE`. No devuelve `COLOR` ni `SIZE`. El color llega bien por `COLORES`. La talla no: `fetchCurrentProductInfo` lee `SIZE ?? SIZE_ID` (`cart-store.ts` L1055-1056) y toma el id.
- Pasos: abrir `/c/<código>?t=<token>` en un dispositivo sin instantánea y sin carrito propio.
- Esperado: "Talla: M". Obtenido: "Talla: 5" (el id), también en el comprobante y en el mensaje de WhatsApp al reenviar.
- Test: `it.failing` "QA-004…" en LC (simula la forma real del detalle). Con `source: "receipt"` no ocurre.
- Corrección: leer `TALLAS` antes que `SIZE_ID` (y no aceptar valores solo numéricos como etiqueta). Responsable: frontend.
- Salvedad: el procedimiento `TIENDA_PRODUCTO_BUSCAR_WEB` no está versionado en el repositorio; la forma de la respuesta se dedujo de la entidad y del controlador. Confirmar en Q-02 paso 6 con un enlace desde otro dispositivo.

### Evaluación de la heurística de precio (QA-002)

- **Falsos negativos: sí existen.** Si el precio del producto sube y el nuevo precio de otro nivel coincide con el valor guardado (ejemplo: guardado 1500 = antiguo nivel 1; ahora nivel 1 = 1800 y nivel 2 = 1500), el valor está "explicado", no hay aviso y se conserva 1500 en pantalla. Impacto bajo: el servidor recalcula al reenviar, y el comprobante y el mensaje usan `storedPrices`, así que el monto final es el correcto. La ventana de error es solo la edición.
- **Falsos positivos:** los de la ronda 1 desaparecen (el precio por volumen está entre los declarados). Persiste un aviso legítimo si un precio guardado antiguo ya no coincide con ningún nivel.
- **¿Puede engañar el subtotal durante la edición?** Sí, en los dos sentidos, porque la regla por volumen no se recalcula en pantalla. Al subir de 2 a 3 unidades el subtotal queda más alto que el final; al bajar de 3 a 2 queda **más bajo** que el final (se mantiene el precio de volumen). Mitigación existente: el comprobante posterior muestra el monto guardado por el servidor. Recomendación (Baja, frontend): texto aclaratorio bajo el subtotal en modo edición ("el total final lo confirma tu asesor") o recálculo con el precio del servidor al reenviar antes de confirmar. No bloquea.

### Bugs abiertos

| ID | Severidad | Responsable |
|---|---|---|
| QA-004 | Media-Baja | frontend |
| Subtotal en edición sin aclaración (arriba) | Baja | frontend |
| O-1, O-3, O-4, O-5, O-6, O-7 | Baja | según la tabla de la ronda 1 |

Siguiente paso: el frontend corrige QA-004 (cambio de una línea) y QA convierte el `it.failing` en `it`, reejecuta la suite y, si queda en verde, emite APROBADO y completa el README (ronda 3).

## 11. Ronda 3 (final)

### Veredicto final

**APROBADO**

### Comandos

| Comando | Resultado |
|---|---|
| `npm test` (frontend/) | 71 suites, 490 tests, todos en verde (ya no queda ningún `it.failing` de esta feature) |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint` (archivos modificados y tests) | 0 errores; solo el aviso previo `src/services/api.ts:32` (`BACKEND_TARGET` sin uso) |
| `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | 88 de 88 en verde |

### Revalidación

| Hallazgo | Resultado | Evidencia |
|---|---|---|
| QA-004 | Corregido | `fetchCurrentProductInfo` usa `TALLAS` y luego `SIZE`; el color, `COLORES`, `COLOR_NOMBRE` y `COLOR`; `pickReadableLabel` descarta valores solo numéricos (`cart-store.ts` L1008-1014 y L1063-1065). El test de QA-004 en LC ahora es `it` y pasa con la forma real del detalle (`SIZE_ID` numérico y `TALLAS`); además hay 2 tests nuevos del dev en `whatsapp-cart-lifecycle.test.ts` |
| Nota del subtotal | Corregido y probado | Texto "Los descuentos por volumen se confirman al reenviar el pedido." bajo el subtotal solo con sesión de edición activa (`CartCheckoutView.tsx` L8037-8043, ES y EN). Añadí el test LC "QA-002 nota del subtotal…": ausente en carrito normal, presente al editar, ausente tras Vaciar |

### Bugs abiertos

Ninguno bloqueante. Quedan observaciones de severidad Baja, sin cambios respecto a la ronda 1: O-1 (sin indicador de edición fuera de `/carrito`), O-3 (prop `sharedCartBlocked` sin uso), O-4 (carrera declarada), O-5 (forma de las filas insertadas, a confirmar en Q-02), O-6 (afinidad del asesor en el segundo envío) y O-7 (foco al terminar la edición). Falsos negativos acotados de la heurística de precio (ronda 2): sin impacto en el monto final.

### Condición pendiente

Q-02 (validación manual con el backend real, sección 7) sigue a cargo del dueño; en particular confirmar los pasos 6 y 7 (variantes con enlace desde otro dispositivo, forma de las filas y totales) y aplicar el script SQL de índices.

### Documentación

`README.md` actualizado: sección "Nuevas Capacidades y Cambios (carrito-checkout-whatsapp)" y 15 filas nuevas en la "Referencia Técnica de Funciones y Hooks".

---
Proyecto: [[KOC]]
