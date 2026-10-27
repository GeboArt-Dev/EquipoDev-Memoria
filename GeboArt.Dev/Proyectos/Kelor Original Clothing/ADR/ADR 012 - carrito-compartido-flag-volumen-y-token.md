---
tags: [kelor, adr]
origen: "docs/adr/012-carrito-compartido-flag-volumen-y-token.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 012: Reglas de precio por volumen gobernadas por sus toggles y token del carrito compartido fuera de la URL

- Estado: **Aprobado**. Incluye las decisiones del dueño D-1 a D-3 y el resultado de V-1 y V-3 (sección 2). La precedencia entre las dos reglas (sección 3.1.3) la valida el dueño en la revisión de código.
- Fecha: 2026-10-22
- Origen: hallazgos del `code-reviewer` sobre la implementación del ADR 011 (`docs/adr/011-carrito-checkout-whatsapp.md`). El dueño autorizó saltar al `product-owner` porque son hallazgos acotados. No hay spec ni UX nuevas: los criterios de aceptación salen de la sección 8 de este ADR.
- Repos afectados: `backend/`, `frontend/` y `DataBaseMs/`, cada uno en la rama `fix/carrito-checkout-whatsapp`.

## 1. Contexto

### 1.1 Hallazgos cubiertos

| ID | Hallazgo | Relación con el ADR 011 |
|---|---|---|
| H-A | El reemplazo del carrito compartido aplica la regla por volumen solo si el flag está activo, pero la inserción la aplica siempre | §4.4.1 ("paridad de precio con la inserción"), HU-09 |
| H-B | El token del carrito compartido viaja como parámetro GET en `fetchSharedStatus` y queda en los logs de IIS y de los proxies | §6 "Secretos y exposición del token" |
| H-C | En `CartCheckoutView.tsx`, si el segundo intento devuelve otra vez `SESION_REQUERIDA`, no se muestra el mensaje local | §4.4.2 |
| H-D | En `auth-store.ts`, `hydrateSessionFromServer(true)` sin sesión no limpia el código de carrito de la cuenta | §4.4.2 |
| H-E | (V-3, confirmado por el dueño) Con dos clics seguidos en "Agregar al carrito" se suman dos unidades y luego se resta una | Hallazgo colateral C-1 de la primera versión de este ADR |

Requisito del dueño para H-A: cada regla experimental se enciende y se apaga **de verdad** desde el admin. En Off no se aplica en ningún camino: inserción, cantidad, eliminar, reemplazo, pago Azul y delivery. Con cualquier combinación de toggles, el carrito tiene precios **correctos y coherentes**.

### 1.2 Investigación del punto A: reglas por volumen y flag

#### A.1 Qué es el "FFB" y de dónde se lee el flag

- `[Seguro]` El "FFB" es el backoffice. La configuración está en **FFB › E-commerce › Configuración**:
  - vista `backend/CapaPresentacionAdmin/Views/Ecommerce/_EcommerceConfiguraciones.cshtml` L48 (con una copia en `Views/_EcommerceConfiguraciones.cshtml` L48), con la casilla `#chkCartBulkPricingEnabled`: "Activar regla de precio especial por cantidad en carrito";
  - scripts `Scripts/Ecommerce/ecommerce.frontconfig.js` y `Scripts/Ecommerce/ecommerce.js` (con copias en la raíz de `CapaPresentacionAdmin/`);
  - controlador `EcommerceController.cs`: consulta en L2898-2967 y guardado en `TIENDA_FRONT_CONFIG_GUARDAR_WEB`, L2981-3039.
- `[Seguro]` El valor se guarda en la clave `CART_BULK_PRICING_ENABLED` de `dbo.APP_TIENDA_PARAMETRO`. Se lee con `SELECT TOP 1 VALOR … WHERE CLAVE = @CLAVE AND ACTIVO = 1` (`backend/CapaDatos/CD_Configuracion.cs` L244-274). Si hay un error de base de datos, la excepción se ignora y se devuelve `""`.
- `[Seguro]` Producción tiene la clave con `VALOR = 0` y `ACTIVO = 1` (V-1, confirmado por el dueño).
- `[Seguro]` Orden de resolución en la tienda (`CarritoController.ResolveCartBulkPricingEnabled`, `backend/CapaPresentacionTienda/Controllers/CarritoController.cs` L1240-1258):
  1. Primero `APP_TIENDA_PARAMETRO`.
  2. Si viene vacío, `web.config` (`ReadSetting`, L714-722).
  3. Si tampoco existe, el **valor por defecto es `"1"` (On)**. `ParseEnabledFlag(value, true)`, L1257.
- `[Seguro]` Ese valor por defecto On se repite en:
  - `PublicController.cs` L1662 y L1699, que lo expone como `cartBulkPricingEnabled`;
  - `EcommerceController.cs` L2898 y L2914 (consulta) y L3009 (guardado);
  - `ecommerce.frontconfig.js` L14, L80, L152, L231 y L321;
  - `frontend/src/services/public-config.ts` L127.
- `[Seguro]` Con `!== false ? "1" : "0"` (L152 y L231), el admin **escribe `"1"`** cuando al snapshot le falta el campo. Cada guardado de la configuración reescribe el flag (L3039).

#### A.2 Quién consulta el flag y quién no

| Camino | Archivo:línea | ¿Consulta el flag? |
|---|---|---|
| Inserción (`TIENDA_CARRITO_INSERTAR_WEB`, acción) | `CarritoController.cs` L4098-4102 → `TryApplyCartBulkPricingRule` (L1260-1283) | Sí, para el paso posterior. Pero el SP ya aplica su propia regla **sin flag** (ver A.3). |
| Cantidad +/- (`TIENDA_CARRITO_OPERACION_WEB`) | `CarritoController.cs` L4241-4245 | Sí (`TryApply…`) |
| Eliminar línea | `CarritoController.cs` L4190-4194 | Sí (`TryApply…`) |
| Acción pública `TIENDA_CARRITO_3_Y_5_OPERACION_WEB` (la usa el jQuery de la tienda MVC: `Scripts/Kelor/Carrito_Compra.js` L546) | `CarritoController.cs` L4216-4231 | Sí |
| Reemplazo del carrito compartido (ADR 011) | `CarritoController.cs` L512-520 | Sí (`TryApply…`, una vez por tipo/modelo) |
| `SyncCheckoutCartToCliente` (preparar pago Azul cuando el código del carrito y el del cliente difieren) | `CarritoController.cs` L4075-4079 | **No.** Llama a `TIENDA_CARRITO_3_Y_5_OPERACION_WEB` directamente. |
| Sincronización de carrito antes de `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` | `TiendaController.cs` L1748-1749 | **No.** Llama al SP directamente. |

#### A.3 Qué hace cada procedimiento

**Precio base o "de nivel" (lógica estable):**
- `[Seguro]` `dbo.PRODUCTO_PRECIO_CLIENTE_TIENDA(codigo, cliente)` (`DataBaseMs/functions/dbo.PRODUCTO_PRECIO_CLIENTE_TIENDA.UserDefinedFunction.sql` L17-46) devuelve `PRECIO1..4` según `CLIENTE.PRECIO` (nivel 1 por defecto). Si hay oferta vigente y el precio de nivel es menor que la oferta, devuelve la oferta: `MAX(nivel, oferta)`.
- No depende de la cantidad y no cambia en este ADR.

**Reglas por volumen.** Hay dos reglas experimentales, **independientes por decisión del dueño (D-1)**:

| Regla | Dónde está hoy | Definición | ¿Respeta el flag? |
|---|---|---|---|
| **Por grupos** | `TIENDA_CARRITO_INSERTAR_WEB` (`DataBaseMs/store procedure/dbo.TIENDA_CARRITO_INSERTAR_WEB.StoredProcedure.sql` L36-76; igual en `DataBaseMs/migrations/2026-06-20_esquema_to_test_production_sp_add1_sp_mod2.sql` L96-136) | Si el carrito suma **más de 4 unidades** (L36), todas las líneas pasan a `MAX(PRECIO2, oferta)` (L39-49). Si no, las líneas de cada grupo tipo+modelo que sume **más de 2 unidades** (L55-57) pasan a `MAX(PRECIO2, oferta)` (L60-72). | **No.** Siempre se aplica dentro del SP. |
| **Por línea** | `TIENDA_CARRITO_3_Y_5_OPERACION_WEB` (`…/dbo.TIENDA_CARRITO_3_Y_5_OPERACION_WEB.StoredProcedure.sql`) | Un `UPDATE` incondicional (L38-45) recalcula todas las líneas: `PRECIO2` en cada línea con `CANTIDAD > 2` y precio base en el resto. Las ramas `@MAYOR_3`/`@MAYOR_5` (L27-36, L51-89) repiten la misma expresión. | Solo se invoca cuando el C# lo decide (A.2), con `CART_BULK_PRICING_ENABLED` |

- `[Seguro]` Con el flag en On, al insertar se aplica primero la regla por grupos (dentro del SP) y después `TryApply` ejecuta la regla por línea, que sobrescribe todas las líneas.
- `[Seguro]` Con Off, **la regla por grupos sigue activa en la inserción**, y la regla por línea se aplica en pago Azul y en delivery.
- `[Seguro]` El reemplazo (`CD_Carrito.TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB`, `backend/CapaDatos/CD_Carrito.cs` L424-508) inserta solo con precio base (L469).
- `[Seguro]` **Defecto en el SP de cantidad.** `TIENDA_CARRITO_OPERACION_WEB` (L31 y L43) hace `SET CANTIDAD = CANTIDAD+1, TOTAL = PRECIO*CANTIDAD+1`. En T-SQL, el `SET` usa los valores **previos** de la fila, así que `TOTAL = PRECIO*cantidad_anterior ± 1`. Por ejemplo, si la cantidad pasa de 1 a 2 con precio 1.000, `TOTAL` queda en 1.001.
  - La inserción y 3_Y_5 corrigen `TOTAL` desde C# (`CD_Carrito.cs` L343-360 y L602-619). El cambio de cantidad no lo corrige (L633-667).
  - Con On, la regla por línea recalcula `TOTAL` y oculta el defecto. **Con Off, `TOTAL` queda mal.**
  - `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` copia `TC.TOTAL` a la orden (L92). `TIENDA_CARRITO_TOTALES_CLIENTE_TIENDA_WEB` lo suma (L13).

#### A.4 Impacto hoy en producción (`CART_BULK_PRICING_ENABLED = 0`)

| Camino | Precio resultante hoy | ¿Coherente? |
|---|---|---|
| Inserción (`addCartItem`, primer envío por WhatsApp vía `ensureCheckoutCartItemsSynchronized`) | Regla por grupos, sin ningún toggle | No: se aplica una regla experimental sin control |
| Cantidad +/- | Conserva el `PRECIO` anterior y no recalcula. `TOTAL` corrupto (±1). | No |
| Eliminar línea | Conserva los precios y no revierte el descuento | No |
| Reemplazo (reenvío desde la edición) | Solo precio base | Coherente con Off, **incoherente con la inserción** |
| Pago Azul (`SyncCheckoutCartToCliente`) y delivery (`TiendaController`) | Regla por línea, **sin consultar el flag** | No |

Ejemplo concreto `[Seguro]`, por lectura del código:
1. Un cliente comparte 3 unidades del mismo modelo. La inserción guarda `PRECIO2`.
2. Edita, no cambia nada y reenvía. El reemplazo guarda el precio base, así que **el mismo pedido sube de precio**.
3. El comprobante usa `storedPrices` (`frontend/components/cart/CartCheckoutView.tsx` L6048-6064; `frontend/src/lib/whatsapp-cart-lifecycle.ts` L252-265 y L295), así que muestra el precio más alto. Mientras tanto, la copia de edición mostraba `PRECIO2`, porque `PRECIO2` está entre los `knownPrices` (L196-212).

`[Seguro]` El texto "Los descuentos por volumen se confirman al reenviar el pedido." (`CartCheckoutView.tsx` L8063-8069) aparece con cualquier `editSession`, sin mirar el flag. **Con Off es engañoso**: el reenvío no aplica volumen y además puede quitar el descuento que dio la inserción.

`[Probable]` Con sesión, `syncCartFromBackend` reajusta los precios al nivel del cliente y reescribe el carrito con `overwriteBackendCartWithSnapshot` (`frontend/src/lib/cart-store.ts` L1184-1226 y L972-1006). Así, frontend y servidor se pelean el precio cuando el servidor aplica volumen.

### 1.3 Investigación del punto B: token en la URL

| Llamada | Archivo:línea | Transporte del token |
|---|---|---|
| `carritoApi.fetchSharedStatus` | `frontend/src/services/api.ts` L440-465 | **GET**, con `TOKEN` y `T` en la query string (`apiRequest` sin `method` usa GET, L66-83) |
| — al reanudar la edición | `CartCheckoutView.tsx` L2571-2572 | GET con token |
| — estado del comprobante | `CartCheckoutView.tsx` L2710-2711 | GET con token |
| — `begin` (comprobante o enlace) | `whatsapp-cart-lifecycle.ts` L119 | GET con token |
| — primer envío (verifica el código propio) | `CartCheckoutView.tsx` L6067-6073 | GET con `whatsappShareNotice.cartToken` o `aproCartToken`, aunque el token **no sea del código** consultado |
| — `detach` | `whatsapp-cart-lifecycle.ts` L341 | GET sin token (`""`) |
| — repetir pedido | `frontend/components/account/AccountOrdersView.tsx` L1469 | GET sin token |
| `setSharedEditMode` | `api.ts` L466-472 | POST, en el body (sin uso) |
| `replaceSharedCart` | `api.ts` L473-489 | POST, en el body |
| `fetchItems` (líneas, incluido el carrito compartido) | `api.ts` L490-493 | POST, **sin token** (C-2) |

- `[Seguro]` `TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB` ya acepta POST: `[AcceptVerbs(Get | Post)]` en `CarritoController.cs` L336-337. El binding desde un body JSON ya funciona en este controlador (reemplazo, L453-454).
- `[Seguro]` El backend lee el token también de `Request["t"|"T"|"apro_token"|"token"|"tkn"]` (L347-353; lo mismo en `MODO_EDICION`, L546-555). `Request[...]` incluye la query string.
- `[Seguro]` Respuesta actual de `ESTADO`:
  - con contacto de WhatsApp y token inválido → `TOKEN_INVALIDO`;
  - **sin contacto** (carrito inexistente o propio) → `disponible: true` y `tokenRequerido: false`.

  Con cualquier token se distingue qué códigos son compartidos. **No cumple O-2.**
- `[Seguro]` Proxy `/api/legacy` (`frontend/app/api/legacy/[...path]/route.ts`):
  - reenvía la query tal cual (L42) y el body de los POST sin registrarlo (L121-122);
  - nunca cachea un POST (L125-126) y responde con `no-store, private` (L198-200);
  - en un error de upstream **devuelve `upstreamUrl` con la query** en el JSON (L210-217).
- `[Seguro]` Enlace `/c/<código>?t=…`:
  - `frontend/proxy.ts` L165-204 responde con un 307 a `/{locale}/carrito?APRO=<código>&token=<token>`.
  - `CartCheckoutView` lee el token (L2222-2228) y solo lo quita de la URL en `resumed`, `out_of_stock` y `ok`. En `unavailable` y `error` (L5435-5471) se queda en la barra de direcciones.
  - `[Probable]` No hay ninguna petición SSR con el token, porque `CartCheckoutView` es un componente cliente cargado con `dynamic`. Lo confirma Q-04.

### 1.4 Investigación de H-E (V-3): "dos clics suman dos y luego restan uno"

Causa `[Seguro]`, por lectura del código; coincide con el síntoma que confirmó el dueño:

1. `ProductDetailView.handleAddToCart` (`frontend/components/product/ProductDetailView.tsx` L379-423) no tiene guardia de petición en vuelo. Llama a `addCartItem` en cada clic. El mismo patrón se repite en `components/home/ProductCard.tsx` L503, `components/home/ProductQuickView.tsx` L198 y `src/hooks/useProductQuickView.ts` L306.
2. `addCartItem` (`cart-store.ts` L1310-1411) suma la unidad en local al momento (L1331-1341 y L1363-1364): el usuario ve **2**. Después encola una tarea de backend por clic (`enqueueBackendTask`, L396-398).
3. Cada tarea llama a `insertarProducto` (L1394-1396).
4. `TIENDA_CARRITO_INSERTAR_WEB` **no suma unidades**: si el producto ya está en el carrito, devuelve `RESULTADO = 0` y "El Producto ya Existe en el Carrito." (SQL L26 y L86-89).
5. La primera tarea crea la línea con cantidad 1. La segunda falla, y el fallo se ignora (L1399-1401, "failed partially").
6. Después, `syncCartFromBackend(true)` (L1407) lee del servidor `CANTIDAD = 1` y sobrescribe el carrito local (L1271-1272): el usuario ve **1**. Esa es la resta.

El mismo defecto afecta a todos los bucles de "un insert por unidad":
- `addCartItem` con `quantity > 1`, con `Promise.all` en paralelo (L1394-1398);
- `overwriteBackendCartWithSnapshot` (L988-999), también en paralelo;
- `ensureCheckoutCartItemsSynchronized` (`CartCheckoutView.tsx` L5905-5935);
- `SyncCheckoutCartToCliente` (`CarritoController.cs` L4051-4070);
- `TiendaController.cs` L1725-1746.

Como las peticiones en paralelo no tienen bloqueo en el SP (comprueba y luego inserta sin `UPDLOCK`), además podrían crear líneas duplicadas si el SP llegara a aceptar la segunda inserción `[Probable]`.

### 1.5 Hallazgos colaterales (fuera de alcance; se documentan)

- **C-2** `[Seguro]` `TIENDA_CARRITO_CLIENTE_TIENDA` (`fetchItems`) devuelve las líneas de cualquier `CLIENTE_ID` sin token, y los códigos `CT[YY]#####` son secuenciales. Ya estaba recogido en el ADR 011 §6. Se recomienda un ADR de endurecimiento.
- **C-3** `[Seguro]` Para la oferta, el frontend calcula `MIN(nivel, oferta)` (`cart-store.ts` L874-882) y SQL calcula `MAX(nivel, oferta)` (función, L30-37). Con la decisión A, el servidor es la única fuente del precio guardado, pero la vista previa local puede diferir hasta la sincronización.
- **C-4** `[Seguro]` `TIENDA_CARRITO_OPERACION_WEB` solo permite sumar si `P.CANTIDAD > TC.CANTIDAD+1` (L27-29). Con existencia 3 no se puede llegar a 3 unidades con "+". Este ADR no lo cambia; se recomienda validarlo con el dueño.
- **Codificación** `[Seguro]`: `EcommerceController.cs` (admin) no es UTF-8 (Windows-1252). `backend-dev` debe editarlo conservando la codificación.

## 2. Decisiones del dueño y verificaciones

| ID | Decisión (vinculante) |
|---|---|
| D-1 | Hay **dos reglas experimentales independientes**, cada una con su propio toggle en FFB › E-commerce › Configuración: **(1) por grupos** (la de `TIENDA_CARRITO_INSERTAR_WEB`) y **(2) por línea** (la de `TIENDA_CARRITO_3_Y_5_OPERACION_WEB`). Las definiciones son las de la tabla de A.3. |
| D-2 | No se elimina ninguna regla. Cada una se enciende y se apaga de verdad desde el admin, y en Off **no se aplica en ningún camino** (inserción, cantidad, eliminar, reemplazo, pago Azul y delivery). Tras el despliegue rige el valor que esté en el admin. |
| D-3 | El GET de `ESTADO` se retira **en el mismo despliegue**, sin ventana ni contador. Orden obligatorio: el frontend antes que el backend, o a la vez. |
| V-1 | Confirmado: en producción, `CART_BULK_PRICING_ENABLED` tiene `VALOR = 0` y `ACTIVO = 1`. |
| V-2 | La fuente de verdad son los SP del repositorio (`DataBaseMs`) y del ambiente de prueba. Producción se actualiza desde ahí. **No bloquea.** Ver la nota de despliegue de la sección 10. |
| V-3 | Confirmado (H-E). Tiene una tarea propia y separada: B-08 y F-10. |
| D-4 (sustituye la precedencia de 3.1.3) | **Las dos reglas son mutuamente excluyentes: solo una puede estar activa a la vez.** En el admin, activar un toggle desactiva el otro (en la UI y al guardar). El backend rechaza guardar las dos en `"1"` (`resultado: false`, mensaje claro) y escribe las dos claves en la misma operación. Defensa en profundidad: si las dos claves llegan a estar en `"1"` (edición manual de la tabla), `CartPricingFlags` registra un aviso y **no aplica ninguna** (falla cerrado = Off). El SP de recálculo recibe a lo sumo un parámetro activo; si recibe los dos en 1, no aplica ninguna regla. La fórmula queda: `PRECIO = MIN(base, regla_activa)` o `base` si no hay regla, y `TOTAL = PRECIO * CANTIDAD`. P1 y P2 dejan de aplicar. |
| D-5 (C-4) | **Se corrige.** El cliente puede comprar mientras haya existencia: la cantidad de una línea puede llegar **exactamente** a la existencia disponible (`P.CANTIDAD >= nueva cantidad`), en el SP de cantidad, en la inserción que suma unidades (B-08) y en el reemplazo. Nunca puede superarla. Tarea en B-02 y B-08, con un caso en la matriz Q-01. |
| Estado | **Aprobado por el dueño** con D-4 y D-5. |

## 3. Decisión

### 3.1 Punto A: dos toggles, un solo recálculo y todos los caminos gobernados

#### 3.1.1 Claves en `APP_TIENDA_PARAMETRO`

| Regla | Clave | Justificación |
|---|---|---|
| Por línea | **`CART_BULK_PRICING_ENABLED`** (se mantiene) | Es la que **ya gobernaba** la regla por línea: `TryApplyCartBulkPricingRule` → 3_Y_5 (A.2). Producción la tiene en `0`, que es justo el estado que el dueño espera para esa regla, así que se conserva su significado sin migrar datos. |
| Por grupos | **`CART_GROUP_PRICING_ENABLED`** (nueva) | Hoy no existe ningún control para esta regla. La migración la inserta con `VALOR = '0'` y `ACTIVO = 1` **solo si no existe** (D-2: rige el admin; ver R-1). |

**No se renombra** `CART_BULK_PRICING_ENABLED`:
- `[Seguro]` La usan `PublicController`, `EcommerceController`, tres scripts de JS del admin con sus copias y el frontend (`public-config.ts`).
- Renombrarla obligaría a migrar el valor y a coordinar todos esos despliegues sin ningún beneficio funcional.
- La ambigüedad del nombre se resuelve en la etiqueta de la UI y en el README.
- En el contrato C# se nombra con claridad: `CartPricingFlags.Linea` (clave `CART_BULK_PRICING_ENABLED`) y `CartPricingFlags.Grupos` (clave `CART_GROUP_PRICING_ENABLED`).

#### 3.1.2 Toggles en el admin

Dos casillas en `_EcommerceConfiguraciones.cshtml` (las dos copias), con textos explícitos:
- `#chkCartBulkPricingEnabled`: "Precio por volumen por línea: `PRECIO2` en cada producto con 3 o más unidades."
- `#chkCartGroupPricingEnabled` (nueva): "Precio por volumen por grupos: con 5 o más unidades en el carrito, todas las líneas; o con 3 o más del mismo tipo y modelo, ese grupo, a `MAX(PRECIO2, oferta)`."

Cada casilla tiene su `label` asociado y ambas comparten la nota "Si las dos están activas se aplica el menor precio (ver ayuda)".

Cambios en el controlador y los scripts:
- `EcommerceController`:
  - la consulta (L2898-2967) devuelve `cartBulkPricingEnabled` y `cartGroupPricingEnabled`, con valor por defecto **`"0"`**, y añade la metadata de la nueva clave;
  - el guardado recibe `CART_GROUP_PRICING_ENABLED`.
- **Fin de la escritura de `"1"` por defecto:**
  - en JS, los valores por defecto (L14, L80, L152, L231, L321 y equivalentes) pasan a `=== true`;
  - en el servidor, si el parámetro llega `null` o vacío, **no se guarda esa clave** (se omite el `GuardarParametroSeguro` correspondiente) y se conserva el valor existente;
  - solo `1/0/true/false/on/off/si/no` son válidos; cualquier otro valor da un error de validación.
- Si cambia alguno de los dos valores, el guardado ejecuta el recálculo global (3.1.4).

#### 3.1.3 Recálculo único y precedencia (propuesta; el dueño la valida en la revisión)

`dbo.TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB(@CLIENTE_ID, @APLICAR_GRUPOS, @APLICAR_LINEA)` recalcula **todas** las líneas del carrito en una transacción, con un solo `UPDATE`. Con `@CLIENTE_ID = NULL`, recalcula todos los carritos.

Fórmula para cada línea:

```
base     = PRODUCTO_PRECIO_CLIENTE_TIENDA(codigo, cliente)
grupos   = SI @APLICAR_GRUPOS = 1 Y PRECIO2 > 0
              Y (unidades_carrito > 4 O unidades_tipo_modelo > 2)
           ENTONCES MAX(PRECIO2, oferta)  SI NO  base
linea    = SI @APLICAR_LINEA = 1 Y PRECIO2 > 0 Y CANTIDAD > 2
           ENTONCES PRECIO2               SI NO  base
PRECIO   = MIN(base, grupos, linea)
TOTAL    = PRECIO * CANTIDAD
```

**Precedencia recomendada (P1): "el menor precio aplicable, nunca por encima del base".** Motivos:
- es conmutativa: el resultado no depende del orden en que se evalúen las reglas;
- es monótona: añadir unidades nunca sube el precio;
- respeta cada regla tal como la definió el dueño, y con un solo toggle activo produce exactamente esa regla;
- el `MIN` con `base` evita que un cliente de nivel 3 o 4 (más barato que `PRECIO2`) pague más por comprar volumen.

Al validar, el dueño debe saber dos cosas:
- **Diferencia frente al comportamiento actual:** hoy, la regla por grupos podía subir el precio de un cliente de nivel 3 o 4 hasta `PRECIO2`. Con P1, no.
- **Combinación de reglas:** la regla por línea da `PRECIO2` aunque haya una oferta mayor, porque no tiene el mínimo de oferta de la regla por grupos. Con las dos activas, P1 elige `PRECIO2` en esas líneas.

**Alternativa P2: "por grupos prevalece".** Si la regla por grupos aplica, se usa `grupos`; si no, `linea`. P2 respeta siempre el mínimo de oferta cuando aplica la regla por grupos, pero no es monótona: un grupo puede dar un precio más alto que la regla por línea. Si el dueño elige P2, el cambio afecta solo a la expresión `PRECIO` del SP (B-02).

#### 3.1.4 Resto de la decisión A

1. `TIENDA_CARRITO_INSERTAR_WEB` deja de aplicar volumen: se eliminan los bloques L36-76. La regla por grupos vive **solo** en el SP de recálculo.
2. Se corrige `TOTAL` en `TIENDA_CARRITO_OPERACION_WEB`: `TOTAL = PRECIO * (CANTIDAD ± 1)`.
3. `TIENDA_CARRITO_3_Y_5_OPERACION_WEB` deja de invocarse desde C# y **no se borra**.
4. `CapaNegocio/CartPricingFlags.cs` resuelve los dos toggles: primero BD, después `web.config` y por último **Off** (fail-closed). Se lee **una vez por petición**. Lo usan `CarritoController`, `TiendaController`, `PublicController` y el admin.
5. `CartPricingApplier.Apply(clienteId, flags)` se llama una sola vez tras cada mutación correcta en:
   - inserción, cantidad, eliminar y reemplazo (sustituye el bucle de L512-520);
   - `SyncCheckoutCartToCliente` y `TiendaController`, que ahora sí respetan los toggles;
   - la acción pública 3_Y_5, que recalcula con los dos toggles y responde `respuesta = true`.
6. Si cambia algún toggle en el admin, se ejecuta el SP con `@CLIENTE_ID = NULL`. También se ejecuta una vez al desplegar.
7. Endpoint nuevo `TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB`. El frontend lo usa en lugar de reescribir el carrito al reajustar los precios con sesión.
8. `PublicController` expone `cartBulkPricingEnabled` (por línea) y `cartGroupPricingEnabled` (por grupos), las dos con valor por defecto `false`.
9. El frontend muestra la nota de volumen solo si `editSession && (cartBulkPricingEnabled || cartGroupPricingEnabled)`. El valor de respaldo de `public-config` es `false`. El primer envío usa los precios guardados.

Resultado esperado. En todos los caminos (inserción, cantidad, eliminar, reemplazo, pago Azul y delivery) se cumple `TOTAL = PRECIO * CANTIDAD`:

| Grupos | Línea | Precio |
|---|---|---|
| Off | Off | `base` en todas las líneas |
| On | Off | Regla por grupos |
| Off | On | Regla por línea |
| On | On | Precedencia P1 (o P2 si el dueño la elige) |

Al bajar del umbral, el precio vuelve al base.

### 3.2 Punto B: el token viaja solo en el body de un POST y el GET se retira en el mismo despliegue

1. **Frontend.** `fetchSharedStatus` usa `postLegacyJson` con `{ CODIGO_CARRITO, TOKEN }`. No se envía `T`. Se despliega **antes** que el backend o a la vez (D-3). Funciona con el backend actual, que ya acepta POST.
2. **Backend.** `ESTADO` pasa a **`[HttpPost]`** en este mismo despliegue. Sin GET, sin ventana y sin contador.
3. **Respuesta uniforme (O-2).** Si el request trae un `TOKEN` no vacío y el carrito no tiene contacto de WhatsApp (no existe o no es compartido), el token se compara en tiempo constante contra `SharedCartReplaceValidator.CodigoFicticio`. La respuesta es **idéntica** a la de un token inválido. La lógica va en la función pura `SharedCartStatusPolicy.Resolve(existe, tokenEnviado, tokenValido)`.
4. **Llamadas sin token.** `detach`, repetir pedido y primer envío sin token **nunca reciben `contacto`**. Queda un oráculo residual de 1 bit ("este código tiene contacto"), que necesita el desacople R-5 del ADR 011 (ver R-6).
5. **Primer envío** (L6067-6073): solo se envía token si pertenece a `activeCartCode`. Si no, va `""`.
6. **Nombres alternativos del token.** Se eliminan `T` y las lecturas `Request["t"|"T"|"apro_token"|"token"|"tkn"]` en `ESTADO` y en `MODO_EDICION`.
7. **Clientes con el JS antiguo.** Una pestaña abierta antes del despliegue recibirá 404 al validar, que es la respuesta de ASP.NET MVC ante un verbo no permitido. `begin` mostrará "No se pudo validar el carrito compartido." y basta con recargar. Lo acepta el dueño (D-3) y queda en las notas de despliegue.
8. **Enlace `/c/`.** El token sigue en el enlace y en la URL del 307; es inevitable. El frontend lo quita de la barra de direcciones también en `unavailable`, sin volver a validar ni cambiar la vista. En `error` lo conserva para poder reintentar. Ninguna llamada al backend lleva el token en la URL.
9. **Proxy `/api/legacy`.** No necesita cambios para el POST. Se quita `upstreamUrl` del cuerpo de error (L210-217).

### 3.3 Hallazgos menores del frontend

- **H-C** (`CartCheckoutView.tsx` L6143-6157). Si el reintento devuelve otra vez `SESION_REQUERIDA`:
  - se muestra **siempre** "Tu sesión expiró. Vuelve a iniciar sesión e inténtalo de nuevo." (en inglés: "Your session expired. Please sign in again and retry.");
  - se añade un CTA "Iniciar sesión" / "Sign in" hacia la ruta de login (`lib/routes.ts` L12-14 y L107), con regreso al carrito;
  - se conserva el formulario.
- **H-D** (`auth-store.ts` L558-563). En la rama `!result.user`, y **solo si existía una sesión local** (`readSession()` no nulo), se hace la misma limpieza que en `logoutUser` (L813-815): `CART_CODE_STORAGE_KEY` y la cookie `CART_CODE_COOKIE`. No se llama a `logout()` y no se toca el código de un invitado.

### 3.4 Bug H-E (V-3): agregar dos veces el mismo producto (tarea separada)

Se corrige en las dos capas sin tocar la lógica del checkout con pago. El único efecto sobre ese flujo es que sus bucles de un insert por unidad pasan a funcionar.

1. **Backend: comportamiento correcto ante dos inserciones del mismo producto.** `TIENDA_CARRITO_INSERTAR_WEB` pasa a ser "**agregar una unidad**":
   - **Si la línea no existe**, inserta con cantidad 1, igual que hoy.
   - **Si la línea existe** y `P.CANTIDAD >= TC.CANTIDAD + 1`, hace `CANTIDAD = CANTIDAD + 1` y `TOTAL = PRECIO * (CANTIDAD + 1)`, y devuelve `RESULTADO = 1`.
   - **Si no hay existencia**, devuelve `RESULTADO = 0` y "No hay más existencia de este producto."
   - La comprobación y la escritura se hacen en una transacción con `WITH (UPDLOCK, HOLDLOCK)` sobre la fila (`CLIENTE_ID`, `CODIGO`). Así, dos peticiones concurrentes no crean líneas duplicadas: se serializan y suman 2.
   - La firma no cambia.
   - Efecto: los bucles de `SyncCheckoutCartToCliente`, `TiendaController`, `ensureCheckoutCartItemsSynchronized` y `overwriteBackendCartWithSnapshot` sincronizan bien las cantidades mayores que 1 sin cambiar su código.
2. **Frontend: guardia de petición en vuelo.**
   - Nueva función exportada `addCartItemAndWait(input): Promise<CartItem[]>` en `cart-store.ts`. Llama a `addCartItem` y se resuelve cuando termina **su** tarea de backend (la tarea encolada devuelve su promesa).
   - Los cuatro puntos de "Agregar" (`ProductDetailView` L379-423, `ProductCard` L503, `ProductQuickView` L198 y `useProductQuickView` L306) usan un estado `adding`. Mientras está en vuelo, el botón queda `disabled`, con `aria-busy="true"` y la etiqueta "Agregando…" / "Adding…", y se ignoran los clics.
   - En modo de edición de WhatsApp no hay backend: la promesa se resuelve de inmediato.
   - En `cart-store.ts`, los `Promise.all` de inserción en paralelo (L1394-1398 y L988-999) pasan a ejecutarse **en secuencia**, para no depender solo del bloqueo SQL.
3. **Por qué en las dos capas:**
   - el backend garantiza la corrección también para el jQuery antiguo, los bucles del checkout y los clientes con JS en caché;
   - el frontend evita los dobles clics accidentales y el parpadeo del contador.
4. **Cambio visible en la tienda MVC antigua** `[Probable]`: agregar un producto existente suma una unidad en lugar de mostrar "El Producto ya Existe en el Carrito.". Ningún JS depende de ese texto (`[Seguro]`: solo aparece en los SQL).

### 3.5 Archivos

| Repo | Archivo | Cambio |
|---|---|---|
| DataBaseMs | `migrations/2026-10-XX_carrito_precios_toggles_volumen.sql` (nuevo) + `rollback_…sql` | `CREATE` del SP de recálculo; `ALTER` de INSERTAR (quitar volumen) y de OPERACION (`TOTAL`); inserción condicional de `CART_GROUP_PRICING_ENABLED`; recálculo inicial |
| DataBaseMs | `migrations/2026-10-XX_carrito_insertar_suma_unidad.sql` (nuevo) + `rollback_…sql` | H-E: `ALTER` de INSERTAR para agregar una unidad con bloqueo. Se ejecuta **después** de la migración anterior. |
| DataBaseMs | `store procedure/dbo.TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB.StoredProcedure.sql` (nuevo), `…INSERTAR_WEB…`, `…OPERACION_WEB…` | Sincronizados con las migraciones |
| DataBaseMs | `tests/carrito_precios_toggles_matrix.sql`, `tests/carrito_insertar_doble.sql` (nuevos) | Matrices transaccionales con `ROLLBACK` |
| backend | `CapaNegocio/CartPricingFlags.cs`, `CapaNegocio/CartPricingApplier.cs`, `CapaNegocio/SharedCartStatusPolicy.cs` (nuevos) | Lógica pura y testeable |
| backend | `CapaDatos/CD_Carrito.cs`, `CapaNegocio/CN_Carrito.cs` | `TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB(clienteId, aplicarGrupos, aplicarLinea, out mensaje)` |
| backend | `CapaPresentacionTienda/Controllers/CarritoController.cs` | Secciones 3.1.4 y 3.2.2-6 |
| backend | `CapaPresentacionTienda/Controllers/TiendaController.cs` | L1748-1749 → un solo `Apply` tras el bucle |
| backend | `CapaPresentacionTienda/Controllers/PublicController.cs` | Dos flags con valor por defecto Off (L1662, L1699 y la respuesta) |
| backend | `CapaPresentacionAdmin/Controllers/EcommerceController.cs` (Windows-1252), `Views/Ecommerce/_EcommerceConfiguraciones.cshtml`, `Views/_EcommerceConfiguraciones.cshtml`, `Scripts/Ecommerce/ecommerce.frontconfig.js`, `Scripts/Ecommerce/ecommerce.js` y sus copias en la raíz de `CapaPresentacionAdmin/` | Dos toggles, sin `"1"` por defecto, recálculo global al cambiar |
| backend | `tests/KelorMVC.Tests/Services/*.cs` (nuevos) | MSTest |
| frontend | `src/services/api.ts`, `src/services/endpoints.ts` | `fetchSharedStatus` por POST; `recalcularPrecios` |
| frontend | `components/cart/CartCheckoutView.tsx`, `app/[locale]/[slug]/page.tsx`, `src/services/public-config.ts` | Secciones 3.1.4.9, 3.2.5, 3.2.8 y H-C |
| frontend | `src/lib/cart-store.ts`, `src/lib/whatsapp-cart-lifecycle.ts`, `src/lib/auth-store.ts` | Reajuste de precios por recálculo; `readStoredPrices` exportada; H-D; H-E (`addCartItemAndWait` e inserciones secuenciales) |
| frontend | `components/product/ProductDetailView.tsx`, `components/home/ProductCard.tsx`, `components/home/ProductQuickView.tsx`, `src/hooks/useProductQuickView.ts` | H-E: guardia de petición en vuelo |
| frontend | `app/api/legacy/[...path]/route.ts` | Sin `upstreamUrl` en el error |

## 4. Alternativas descartadas

| # | Alternativa | Motivo objetivo |
|---|---|---|
| AA-1 | Aplicar `TryApplyCartBulkPricingRule` siempre en el reemplazo (paridad con la inserción) | Hace permanente una regla experimental con su toggle en Off. Viola D-2 y no resuelve cantidad, eliminar, pago ni delivery. |
| AA-2 | Que el SP lea los toggles directamente de `APP_TIENDA_PARAMETRO` | Duplicaría en SQL la resolución con el `web.config` y el valor por defecto: dos fuentes de verdad. `PublicController` necesita el mismo valor. |
| AA-3 | Un `@APLICAR` en cada SP existente (INSERTAR y 3_Y_5) | Dos implementaciones, cuatro puntos de mantenimiento y una precedencia implícita según el orden de llamada. El defecto de `TOTAL` en OPERACION seguiría sin cubrir. |
| AA-4 | Recalcular los precios al leer (`TIENDA_CARRITO_CLIENTE_TIENDA`) | Convierte una lectura en una escritura, multiplica las escrituras por el polling de 30 s y cambia carritos ya enviados sin que haya ninguna acción. |
| AA-5 | Calcular el volumen en el frontend | El cliente lo puede manipular. Las órdenes copian el `PRECIO` y el `TOTAL` del servidor. |
| AA-6 | Un solo toggle para las dos reglas | Contradice D-1. |
| AA-7 | Renombrar `CART_BULK_PRICING_ENABLED` a `CART_LINE_PRICING_ENABLED` | Obliga a migrar el valor y a coordinar el admin, `PublicController`, el JS y el frontend, sin beneficio funcional (3.1.1). |
| AB-1 | Endpoint nuevo `…_ESTADO_V2_WEB` | Nada que no dé la misma acción con POST. Duplica la política. |
| AB-2 | Token en una cabecera (`X-Cart-Token`) | El proxy reenvía solo una lista blanca de cabeceras (L46-67). Habría que tocar el proxy y el MVC. |
| AB-3 | Mantener el GET durante una ventana con contador | Lo descartó el dueño (D-3). Prolonga la exposición del token en los logs. |
| AB-4 | Eliminar ya el modo sin token | Rompería `detach` (R-5 del ADR 011), la repetición de pedido y la verificación del primer envío. Se resuelve en el ADR de endurecimiento con C-2. |
| AE-1 | H-E solo en el frontend (deshabilitar el botón) | No arregla los bucles de un insert por unidad del checkout, el jQuery antiguo ni los clientes con JS en caché. |
| AE-2 | H-E con una clave de idempotencia por petición | Exige una tabla nueva y cambios en todos los clientes. "Agregar una unidad" con bloqueo es más simple y ya da el comportamiento esperado: dos clics suman dos. |

## 5. Contratos

### 5.1 SP nuevo `dbo.TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB`

```sql
-- Contrato (ilustrativo)
@CLIENTE_ID     VARCHAR(20) NULL,   -- NULL = todos los carritos (despliegue / cambio de toggle)
@APLICAR_GRUPOS BIT,                -- CART_GROUP_PRICING_ENABLED resuelto
@APLICAR_LINEA  BIT,                -- CART_BULK_PRICING_ENABLED resuelto
@MENSAJE        VARCHAR(500) OUTPUT,
@RESULTADO      BIT OUTPUT          -- 1 ok, 0 error (con ROLLBACK)
-- Un UPDATE en TRY/TRANSACTION con la fórmula de 3.1.3 (P1):
--   PRECIO = MIN(base, grupos, linea);  TOTAL = PRECIO * CANTIDAD
```

- Las unidades se cuentan sobre todas las líneas del mismo `CLIENTE_ID`, como hoy en INSERTAR. `unidades_tipo_modelo` usa `PRODUCTO.TIPO` y `PRODUCTO.MODELO`.
- Es idempotente.

### 5.2 SP modificados

- `TIENDA_CARRITO_INSERTAR_WEB`. La firma no cambia.
  - Migración A: se elimina el volumen (L36-76).
  - Migración H-E: agrega una unidad a la línea existente, con bloqueo (3.4.1). Mensajes: `RESULTADO = 1` en los dos casos de éxito; `RESULTADO = 0` con "Este Producto ya no Está Disponible." si no hay existencia para crear la línea, y con "No hay más existencia de este producto." si no la hay para sumar.
- `TIENDA_CARRITO_OPERACION_WEB`. La firma no cambia. Pasa a `TOTAL = PRECIO * (CANTIDAD + 1)` en L31 y a `TOTAL = PRECIO * (CANTIDAD - 1)` en L43.

### 5.3 Endpoint nuevo `POST /Carrito/TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB`

| Campo | Regla | Error |
|---|---|---|
| `CLIENTE_ID` (body JSON) | Obligatorio, de 1 a 20 caracteres `[A-Za-z0-9]` | `{ respuesta: false, mensaje: "Solicitud no valida." }` |

- Respuesta: `{ respuesta: boolean, mensaje: string }`.
- Ejecuta `CartPricingApplier.Apply(CLIENTE_ID, flags)`.

### 5.4 `TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB`, contrato nuevo

- Método: **solo `POST`**. Un GET recibe 404.
- Request (body JSON): `{ "CODIGO_CARRITO": "CT26000123", "TOKEN": "<43 o 16 caracteres [A-Za-z0-9_-]>" }`. `TOKEN` puede ir vacío.
- La forma de la respuesta no cambia: `{ disponible, codigoCarrito, codigoPedido, estado, tokenRequerido, tokenValido, contacto }`.

| Caso | Respuesta | Motivo |
|---|---|---|
| `CODIGO_CARRITO` vacío o fuera de `^CT\d{7,18}$` | Sin token: la respuesta vacía actual (L357-366). Con token: `TOKEN_INVALIDO` canónico. | Validación sin revelar nada |
| Con token, sin contacto (no existe o no es compartido) | `TOKEN_INVALIDO` canónico, tras comparar contra `CodigoFicticio` | O-2 |
| Con token, con contacto y token inválido | `TOKEN_INVALIDO` canónico | — |
| Con token válido, sin pedido vinculado | `disponible: true`, `tokenRequerido: true`, `tokenValido: true`, `contacto` | — |
| Con token válido y pedido vinculado | `disponible: false`, `codigoPedido`, `estado`, `contacto` | — |
| Sin token, con contacto | `TOKEN_INVALIDO` canónico | Igual que hoy (`detach`) |
| Sin token, sin contacto | `disponible` y `codigoPedido` según el vínculo, `tokenRequerido: false`, **`contacto: null`** | Comprobación del código propio |

`TOKEN_INVALIDO` canónico: `{ disponible:false, codigoCarrito:<código normalizado>, codigoPedido:"", estado:"TOKEN_INVALIDO", tokenRequerido:true, tokenValido:false, contacto:null }`.

### 5.5 Configuración pública y admin

- `PublicController` (configuración pública): `cartBulkPricingEnabled: boolean` (por línea) y `cartGroupPricingEnabled: boolean` (por grupos), las dos con valor por defecto `false`. Sus `sources` correspondientes.
- Admin, `TIENDA_FRONT_CONFIG_GUARDAR_WEB`: parámetros nuevos u opcionales `CART_BULK_PRICING_ENABLED` y `CART_GROUP_PRICING_ENABLED`.
  - Vacío o ausente: no se escribe la clave.
  - Valor no válido: `{ resultado:false, mensaje:"Valor no valido para la regla de precio." }`.
  - La consulta devuelve las dos claves.

### 5.6 Frontend: cliente de API y store

```ts
// api.ts
carritoApi.fetchSharedStatus(codigoCarrito: string, token?: string)
  // POST endpoints.carrito.sharedStatus, body { CODIGO_CARRITO, TOKEN: token ?? "" }
carritoApi.recalcularPrecios(clienteId: string): Promise<ApiMessageResponse>
  // POST "Carrito/TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB", body { CLIENTE_ID }
// cart-store.ts
addCartItemAndWait(input: CartInput): Promise<CartItem[]>   // H-E
```

### 5.7 Esquema de datos

- No hay tablas ni columnas nuevas.
- Fila nueva `APP_TIENDA_PARAMETRO('CART_GROUP_PRICING_ENABLED', '0', ACTIVO = 1)`, que se inserta solo si no existe.
- `CART_BULK_PRICING_ENABLED` no se toca.

## 6. Seguridad

- **Autenticación y autorización:**
  - El token del enlace sigue siendo la capacidad de acceso (ADR 011 §6). Se valida en tiempo constante (`FixedTimeEquals`, L105-120). La rama de carrito inexistente cuesta lo mismo: una consulta de contacto y un HMAC.
  - El recálculo no necesita autorización adicional: es idempotente y solo aplica reglas del servidor. Su superficie es la misma que la de `INSERTAR`/`OPERACION` (riesgo existente).
  - Los toggles solo se cambian desde el admin con sesión (`EnsureAuthenticatedEcommerceJson`).
- **Validación de entradas:**
  - formato de `CODIGO_CARRITO` y `CLIENTE_ID`, y `NormalizeTokenInput`;
  - SQL parametrizado;
  - toggles: solo valores booleanos reconocidos. En la tienda, un valor no reconocido se interpreta como Off; en el admin, se rechaza.
- **Exposición del token:** solo viaja en el body de un POST (`ESTADO` y `REEMPLAZAR`). No aparece en `cs-uri-query` de IIS, en el proxy ni en el cuerpo de error. Sigue en la URL de `/c/` y del 307, y se quita de la barra de direcciones en los resultados terminales salvo `error`.
- **Secretos:** no se añade ninguno.
- **Fail-closed:** si un toggle no se puede leer, se toma Off.
- **Integridad del carrito (H-E):** la transacción con `UPDLOCK, HOLDLOCK` impide las líneas duplicadas por concurrencia.

## 7. Plan de implementación

Las dependencias se indican por tarea. Las tareas sin dependencia entre sí pueden ir en paralelo. H-E (B-08, F-10 y Q-06) es un bloque separado que se puede revisar e integrar de forma independiente.

### Backend y DevOps (`backend-dev`)

| # | Tarea | Archivos | Depende de | ¿Paralelo? |
|---|---|---|---|---|
| B-01 | `CartPricingFlags` (`Grupos` y `Linea`; resolución BD → `web.config` → Off; lecturas inyectables). Sustituir `ResolveCartBulkPricingEnabled`. `PublicController` expone las dos claves con valor por defecto `false`. Tests MSTest. | `CapaNegocio/CartPricingFlags.cs`, `CarritoController.cs`, `PublicController.cs` | — | Sí, con B-02, B-06 y B-08 |
| B-02 | Migración A: `CREATE` del SP de recálculo (5.1, con la precedencia P1); `ALTER` de INSERTAR (quitar L36-76) y de OPERACION (`TOTAL`); inserción condicional de `CART_GROUP_PRICING_ENABLED`; `rollback`; sincronizar `store procedure/` | `DataBaseMs/…` | — | Sí, con B-01 |
| B-03 | `CD_Carrito`/`CN_Carrito.TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB(clienteId, aplicarGrupos, aplicarLinea, out mensaje)`, con `clienteId` admitiendo `null` | `CD_Carrito.cs`, `CN_Carrito.cs` | B-02 (contrato) | Sí, con B-01 |
| B-04 | `CartPricingApplier` y sustitución de **todas** las llamadas de A.2: L4101, L4244, L4193, L4216-4231, L512-520 (una sola llamada), L4075-4079 y `TiendaController` L1748-1749 (una vez tras el bucle). Toggles leídos una vez por acción. Eliminar `TryApplyCartBulkPricingRule`. | `CapaNegocio/CartPricingApplier.cs`, `CarritoController.cs`, `TiendaController.cs` | B-01, B-03 | No |
| B-05 | Endpoint de recálculo (5.3). Admin: segundo toggle en la vista (dos copias), consulta y guardado (5.5), valor por defecto `"0"` en L2898/L2914/L3009, no escribir sin campo, JS `=== true` (L14, L80, L152, L231, L321, `ecommerce.js` L1248/L1282 y copias), recálculo global si cambia algún toggle. Conservar Windows-1252 en `EcommerceController.cs`. | `CarritoController.cs`, admin (3.5) | B-04 | Sí, con B-06 |
| B-06 | `ESTADO` según 5.4: **solo `[HttpPost]`**, `SharedCartStatusPolicy` pura, comparación contra `CodigoFicticio`, `contacto` nulo sin token. Eliminar `T` y las lecturas `Request[...]` (L340-354, y L541-555 en `MODO_EDICION`). Sin contador. (Fusiona las antiguas B-06 y B-07.) | `CarritoController.cs`, `CapaNegocio/SharedCartStatusPolicy.cs` | — (se despliega después de F-01 o a la vez) | Sí, con B-01..B-05 |
| B-08 | **H-E (separada):** migración `carrito_insertar_suma_unidad` según 3.4.1 y 5.2, con `rollback`. No se toca el C# del checkout con pago. | `DataBaseMs/…` | B-02 (mismo SP; se aplica encima) | Sí, con B-03..B-06 |

### Frontend (`frontend-dev`)

Diseño mobile-first y WCAG 2.1 AA en cualquier texto, CTA o estado nuevo.

| # | Tarea | Archivos | Depende de | ¿Paralelo? |
|---|---|---|---|---|
| F-01 | `fetchSharedStatus` por `postLegacyJson` con `{ CODIGO_CARRITO, TOKEN }`, sin `T`. Añadir `recalcularPrecios` y su endpoint. **Se despliega antes que B-06 o a la vez.** | `src/services/api.ts`, `src/services/endpoints.ts` | — | Sí |
| F-02 | Primer envío (L6067-6073): solo se envía el token si pertenece a `activeCartCode` | `CartCheckoutView.tsx` | — | Sí |
| F-03 | Enlace `/c/`: en `unavailable` (L5435-5459), quitar `token`/`t`/`T`/`tkn`/`apro_token` conservando `APRO`, **sin** volver a disparar `begin` (el efecto de L2604-2626 no se ejecuta si solo desaparece el token). En `error` se conserva. | `CartCheckoutView.tsx` | — | Sí |
| F-04 | Pasar `cartBulkPricingEnabled` y `cartGroupPricingEnabled` desde `app/[locale]/[slug]/page.tsx` (L334-344). La nota de L8063-8069 solo aparece si `editSession && (línea \|\| grupos)`. Respaldo `false` en `public-config.ts` L127 y tipo para la nueva clave. | `page.tsx`, `CartCheckoutView.tsx`, `public-config.ts` | B-01 (contrato) | Sí |
| F-05 | Primer envío: tras `ensureCheckoutCartItemsSynchronized`, el mensaje y el comprobante usan los precios guardados (exportar `readStoredPrices`, misma lógica que L6048-6064) | `whatsapp-cart-lifecycle.ts`, `CartCheckoutView.tsx` | — | Sí |
| F-06 | `syncCartFromBackend` (L1187-1225): sustituir `overwriteBackendCartWithSnapshot` por `recalcularPrecios(clientCode)` y una nueva lectura con `fetchItems` | `src/lib/cart-store.ts` | F-01; B-05 para la prueba integrada | Sí |
| F-07 | H-C: mensaje fijo y CTA "Iniciar sesión" (enlace descriptivo, foco visible, objetivo táctil de al menos 44 px, dentro de la región de aviso existente) | `CartCheckoutView.tsx` | — | Sí |
| F-08 | H-D: limpiar el código de carrito sin `result.user`, solo con sesión local previa | `src/lib/auth-store.ts` | — | Sí |
| F-09 | Proxy: sin `upstreamUrl` en el error; traza del servidor sin query | `app/api/legacy/[...path]/route.ts` | — | Sí |
| F-10 | **H-E (separada):** `addCartItemAndWait`; inserciones en secuencia (L1394-1398 y L988-999); guardia `adding` en los cuatro puntos de "Agregar" (botón `disabled`, `aria-busy`, texto "Agregando…", sin cambios de diseño) | `cart-store.ts`, `ProductDetailView.tsx`, `ProductCard.tsx`, `ProductQuickView.tsx`, `useProductQuickView.ts` | — (B-08 para la prueba integrada) | Sí |

### Pruebas, README y documentación (`qa-engineer`)

| # | Tarea | Depende de |
|---|---|---|
| Q-01 | `DataBaseMs/tests/carrito_precios_toggles_matrix.sql` (8.2), solo en el ambiente de prueba (`db_aa1fe7_kelordevelopment`) y con `ROLLBACK` | B-02 |
| Q-02 | Revisar y completar los tests unitarios (8.1). Todas las suites existentes en verde, incluidas las del checkout con pago. | B-01..B-08, F-01..F-10 |
| Q-03 | Matriz manual de los cuatro estados de toggles (8.3) en TEST, cambiando los toggles desde el admin | B-04, B-05, F-04..F-06 |
| Q-04 | Logs de IIS (backend y host del frontend) y del proxy: ninguna petición a `ESTADO` con `TOKEN` en `cs-uri-query`; un GET a `ESTADO` responde 404; no hay fetch SSR con el token | B-06, F-01 |
| Q-05 | `docs/qa/012-carrito-compartido-flag-volumen-y-token.md`. README del backend: las dos claves y su significado, la precedencia, el valor por defecto Off, el endpoint de recálculo, `ESTADO` solo POST y el nuevo comportamiento de INSERTAR. README del frontend: `fetchSharedStatus` POST y `addCartItemAndWait`. JSDoc de las funciones nuevas. | Q-01..Q-04, Q-06 |
| Q-06 | **H-E:** `DataBaseMs/tests/carrito_insertar_doble.sql` (8.4) y prueba manual de doble clic en ficha, tarjeta y vista rápida, más el checkout con pago con cantidad 2 | B-08, F-10 |

## 8. Pruebas

### 8.1 Unitarias

**Backend (MSTest, `backend/tests/KelorMVC.Tests`):**
- `CartPricingFlags`:
  - `"1"`, `"ON"`, `"true"` y `"si"` dan On; `"0"` y `"off"` dan Off; `""`, `null` y `"abc"` dan **Off**;
  - precedencia BD → `web.config` → valor por defecto, con una excepción de BD dando Off;
  - las dos claves se resuelven de forma independiente.
- `CartPricingApplier`, con el delegado del SP inyectado: cada acción llama una sola vez con `(grupos, linea)` resueltos. La acción 3_Y_5 recalcula y responde `respuesta = true`.
- `SharedCartStatusPolicy`: la tabla completa de 5.4. "Con token, sin contacto" y "con token y contacto, token inválido" producen **el mismo** objeto. Sin token nunca se devuelve `contacto`.
- Admin, función pura de parseo del guardado: un campo ausente no se escribe; un valor no válido da error.

**Frontend (Jest):**
- `fetchSharedStatus` hace POST con el body correcto y la URL no lleva `TOKEN` ni `T`.
- La nota de volumen aparece con cada toggle por separado y con los dos; no aparece con ambos en Off ni sin definir. Adaptar QA-002 (`CartCheckoutWhatsappLifecycle.test.tsx` L985).
- El comprobante usa `storedPrices` en el primer envío y en el reenvío.
- F-02: el token ajeno no se envía.
- F-03: la vista `processed` se mantiene y desaparece el token.
- F-06: se llama a `recalcularPrecios` y no a `eliminarTodo` ni a `insertarProducto`.
- F-07: el texto fijo aparece aunque el backend mande `mensaje`, y el CTA apunta al login.
- F-08: con sesión previa se limpia el código; un invitado lo conserva.
- F-10:
  - dos clics seguidos producen una sola petición en vuelo y el botón queda deshabilitado con `aria-busy`;
  - `addCartItem` con `quantity: 3` hace tres inserciones **en secuencia**;
  - tras la sincronización con un backend simulado que suma unidades, la cantidad local no baja.

### 8.2 Matriz SQL de precios (Q-01)

Datos de prueba:
- productos A1 y A2 del mismo tipo y modelo, con `PRECIO1 = 1000` y `PRECIO2 = 800`, sin oferta;
- producto B de otro modelo, con los mismos precios;
- A3 del modelo A, con oferta 900;
- un cliente de nivel 1 y otro de nivel 3 con `PRECIO3 = 700`.

Después de cada paso (insertar, cantidad +/-, eliminar y reemplazo) se llama al SP de recálculo, igual que hará el C#.

| Escenario | G=0/L=0 | G=1/L=0 | G=0/L=1 | G=1/L=1 (P1) |
|---|---|---|---|---|
| A1 ×3 | 1000 | 800 | 800 | 800 |
| A1 ×2 + A2 ×1 (grupo de 3, ninguna línea con más de 2) | 1000 | 800 | 1000 | 800 |
| A1 ×2 + B ×2 + A2 ×1 (5 en el carrito) | 1000 | 800 en todas | 1000 | 800 en todas |
| A3 ×3 (oferta 900) | 1000 | 900 | 800 | 800 |
| Bajar A1 de 3 a 2 (solo A1) | 1000 | 1000 | 1000 | 1000 |
| Cliente de nivel 3, A1 ×3 | 700 | 700 | 700 | 700 |
| Cualquier paso | `TOTAL = PRECIO * CANTIDAD` | ídem | ídem | ídem |
| Recálculo global tras apagar los dos toggles | Todas las líneas vuelven al base | | | |

### 8.3 Manual end to end (Q-03)

Con los cuatro estados de toggles, como invitado y con sesión:
1. Agregar productos y cambiar la cantidad: el precio del carrito, el de `fetchItems` y el del comprobante coinciden.
2. Primer envío por WhatsApp: el mensaje, el correo del asesor y el comprobante muestran los mismos precios.
3. Editar y reenviar sin cambios: los precios no cambian.
4. Nota de volumen: aparece solo si hay algún toggle activo.
5. Pago Azul con un código de carrito distinto del cliente, y pedido delivery: los importes de la orden coinciden con el carrito.
6. Cambiar un toggle en el admin con un carrito abierto: tras recargar, los precios reflejan el nuevo valor. Guardar otra sección de la configuración no cambia ningún toggle.

### 8.4 H-E (Q-06)

- **SQL** (con `ROLLBACK`):
  - dos llamadas seguidas a INSERTAR con el mismo producto dejan `CANTIDAD = 2` y `TOTAL = PRECIO * 2`;
  - con existencia 1, la segunda llamada devuelve `RESULTADO = 0` y "No hay más existencia de este producto.";
  - dos sesiones concurrentes dejan **una** sola línea con `CANTIDAD = 2`.
- **Manual:** doble clic rápido en ficha, tarjeta y vista rápida. El contador termina en el número de unidades realmente agregadas y no baja. Checkout con pago con un producto de cantidad 2: la orden tiene 2 unidades.

## 9. Riesgos y consecuencias

**Positivas**
- `[Seguro]` Dos reglas con control real desde el admin, una sola función de precio y un único punto de lectura de los toggles. El precio deja de depender del camino de entrada.
- `[Seguro]` Se corrige `TOTAL` tras cambiar la cantidad. Las órdenes copian `TC.TOTAL`.
- `[Seguro]` El token deja de aparecer en los logs de IIS y del proxy, y en el cuerpo de error.
- `[Seguro]` Agregar dos veces el mismo producto suma dos unidades. Los bucles de sincronización del checkout dejan de fallar con cantidades mayores que 1.
- `[Probable]` Se acaba la pelea de precios entre frontend y servidor con sesión.

**Negativas y riesgos**

| ID | Riesgo | Certeza | Mitigación |
|---|---|---|---|
| R-1 | **Nota de despliegue obligatoria.** Con los toggles en Off (producción: `CART_BULK_PRICING_ENABLED = 0`, y `CART_GROUP_PRICING_ENABLED` se crea en `0`), los clientes **dejan de recibir el descuento por grupos que hoy se aplica en la inserción sin respetar ningún flag**, y el descuento por línea que se aplica sin flag en pago Azul y delivery. Es el comportamiento que quiere el dueño (D-2). | `[Seguro]` | Avisar a ventas y asesores antes del despliegue. Si se quiere mantener el descuento, se activa el toggle correspondiente en el admin; el recálculo global lo propaga al momento. |
| R-2 | El recálculo global cambia precios de carritos compartidos ya enviados al asesor (al desplegar o al cambiar un toggle) | `[Seguro]` | Es inherente a cambiar una regla de precio. Ejecutarlo fuera de horario. Los carritos caducan en 2 días por defecto. |
| R-3 | Pestañas abiertas con el JS antiguo reciben 404 en `ESTADO` | `[Seguro]` | Lo acepta el dueño (D-3). Al recargar se resuelve. Orden: frontend antes que backend. |
| R-4 | Un `UPDATE` adicional por mutación | `[Seguro]` | Antes, con On, ya se hacía uno o más. Ahora es uno exacto. |
| R-5 | Lectura fallida de un toggle activo: esa petición queda sin la regla | `[Probable]` | Es coherente dentro de la petición. La siguiente mutación lo corrige. |
| R-6 | Oráculo residual de 1 bit sin token, y lectura de líneas sin token (C-2) | `[Seguro]` | Sin PII. Se cierra en el ADR de endurecimiento, que también retira `detach`. |
| R-7 | Discrepancia `MIN`/`MAX` de la oferta (C-3) | `[Seguro]` | Manda el servidor (F-05 y F-06). Se resuelve en un ADR aparte. |
| R-8 | La precedencia P1 no es la que espera el dueño | `[Probable]` | Se valida en la revisión de código. Pasar a P2 cambia solo la expresión `PRECIO` del SP y la matriz de 8.2. |
| R-9 | H-E: la tienda MVC antigua cambia de "ya existe" a sumar una unidad | `[Probable]` | Es el comportamiento esperado al agregar. Ningún JS depende del texto. |
| R-10 | H-E: el bloqueo `UPDLOCK, HOLDLOCK` en INSERTAR añade contención | `[Probable]` | El bloqueo cubre solo la fila (`CLIENTE_ID`, `CODIGO`) de un único carrito y dura una transacción corta. |
| R-11 | Regresiones en `CartCheckoutView.tsx`, `cart-store.ts` y los componentes de producto | `[Probable]` | Los cambios se limitan a las líneas citadas. Las suites de regresión, incluido el flujo web, deben quedar en verde (Q-02). |

## 10. Despliegue

Notas obligatorias:
- **V-2:** los SP de producción se actualizan desde `DataBaseMs` y el ambiente de prueba, que son la fuente de verdad. Antes de aplicar las migraciones, guardar un `sp_helptext` de producción de `TIENDA_CARRITO_INSERTAR_WEB`, `TIENDA_CARRITO_OPERACION_WEB` y `TIENDA_CARRITO_3_Y_5_OPERACION_WEB` para poder hacer rollback.
- **R-1:** tras el despliegue rigen los toggles del admin. Con Off, desaparecen los descuentos que hoy se aplican sin control. Hay que comunicarlo a ventas y asesores.

Orden:
1. **SQL:** migración A (B-02) y después la migración H-E (B-08).
   - Es seguro con el C# y el JS actuales: INSERTAR queda sin volumen, suma unidades, y `TOTAL` se corrige.
   - Después, ejecutar una vez `TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB(NULL, <grupos del admin>, <línea del admin>)`, con confirmación del dueño porque es una actualización masiva.
2. **Frontend (F-01..F-10).**
3. **Backend (B-01, B-03..B-06)**, después del frontend o a la vez (D-3). Desde este momento, un GET a `ESTADO` responde 404.
4. Q-04 y Q-06 en producción. Actualizar los README y `docs/qa/012-…`.
5. **Rollback:**
   - el C# antes que el SQL;
   - los `rollback_…sql` restauran INSERTAR y OPERACION;
   - volver a la versión anterior del frontend no rompe nada mientras el backend acepte POST;
   - si se revierte el backend a uno que acepta GET, el frontend nuevo sigue funcionando.

ADR listo para aprobación del dueño

---
Proyecto: [[KOC]]
