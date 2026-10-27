---
tags: [kelor, adr]
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 013: Precio por nivel del cliente autenticado en el carrito y política global de ofertas

- Estado: **Aprobado** (modo continuo; los supuestos de la sección 2 quedan adoptados y los puntos V-1 y V-2 se confirman con el dueño durante QA, sin bloquear la implementación).
- Fecha: 2026-10-22
- Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - precio-nivel-cliente-carrito]] (aprobada, enfoque A)
- Antecedentes: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 011 - carrito-checkout-whatsapp]] y [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 012 - carrito-compartido-flag-volumen-y-token]]
- Repos afectados: `backend/`, `frontend/` y `DataBaseMs/`, en la rama `fix/carrito-checkout-whatsapp`, encima de los cambios del ADR 012 que aún no tienen commit.

## 1. Contexto

### 1.1 Historias cubiertas

Must: HU-01, HU-02, HU-03, HU-04, HU-05, HU-06, HU-07, HU-08, HU-09, HU-10 y HU-13. Could: HU-11. Won't: HU-12, que queda fuera.

### 1.2 Diagnóstico verificado en el código

**Precio del carrito (servidor):**
- `[Seguro]` `dbo.TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB` (`DataBaseMs/store procedure/…RECALCULAR_WEB.StoredProcedure.sql`, L51) calcula el precio base con `dbo.PRODUCTO_PRECIO_CLIENTE_TIENDA(P.CODIGO, C.CLIENTE_ID)`. Usa el **código del carrito** (`CT…`) como cliente, así que obtiene el nivel 1. Esa es la causa raíz de HU-01.
- `[Seguro]` `PRODUCTO_PRECIO_CLIENTE_TIENDA` combina la oferta con `MAX(nivel, oferta)` (función, L28-44), que equivale a la política (b).
- `[Seguro]` `CartPricingApplier.Apply(clienteId, flags)` se llama tras cada mutación: inserción y cantidad (`CarritoController.cs` L4020 y L4170), eliminar (L4112), 3_Y_5 (L4138), recálculo (L4154), reemplazo (L498), sincronización del pago Azul (L3998) y delivery (`TiendaController.cs` L1750). En ninguno se pasa la sesión.
- `[Seguro]` En el pago Azul y en delivery el carrito `CT` se copia al carrito del **cliente indicado en el body** (`request.CLIENTE_ID` o el correo, `CarritoController.cs` L4183-4252 y `TiendaController.cs` L1628-1662). Después se recalcula con ese código. Hoy el nivel cobrado depende de un dato del navegador sin verificar, lo que contradice R-5 y S-01.
- `[Seguro]` La cabecera del pedido delivery guarda `@SUBTOTAL` y `@TOTAL` del request. Las líneas salen de `TC.PRECIO` (`TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB`, L59-92).

**Precio del catálogo (tarjeta, detalle y vista rápida):**
- `[Seguro]` Los SP del catálogo reciben `@CLIENTE_ID` por query y devuelven `PRECIO = dbo.CLIENTE_PRECIO_PRODUCTO(@CLIENTE_ID, CODIGO)` (nivel sin oferta) y `PRECIO_OFERTA = dbo.Producto_Precio_Oferta(TIPO, MODELO)`. Ejemplos: `TIENDA_PRODUCTO_BUSCAR_WEB` L16-18 y `CATALOGO_PRODUCTO_DETALLE_BUSCAR_WEB` L16-18. El `CLIENTE_ID` lo pone el SSR de Next con el `sub` del JWT **decodificado sin verificar la firma** (`src/server/session-client-code.ts`) o el navegador con `session.user.id`.
- `[Seguro]` `CLIENTE_PRECIO_PRODUCTO` (`functions/…`, L20-34) devuelve **PRECIO4** a un cliente que existe con `PRECIO` nulo (cae en el `ELSE`). Es otro defecto, contra HU-03 ("cliente sin nivel asignado").
- `[Seguro]` La oferta se combina hoy de **cuatro maneras distintas**:

| Lugar | Archivo | Regla actual |
|---|---|---|
| Carrito (SQL) | `PRODUCTO_PRECIO_CLIENTE_TIENDA` | `MAX(nivel, oferta)`, sin mirar `PAGINA` |
| Detalle compuesto y vista rápida (C#) | `CN_Tienda_Productos.cs` L216-225 | `MIN(nivel, oferta)` |
| Tarjetas (frontend) | `home.ts` L585-624 y `productService.ts` L433-468 | Oferta si existe (de hecho, (c)), solo si `isOfferEnabledForRecord` (`PAGINA = 1` o el código está en la página de ofertas) |
| Reajuste local del carrito (frontend) | `cart-store.ts` L861-885 | `MIN(nivel, oferta)` |

- `[Seguro]` Todos los resolutores del frontend ya dan prioridad a `PRECIO_FINAL` cuando llega mayor que 0 (`home.ts` L615-617, `product-detail.ts` L135-137, `productService.ts` L459-461). Ningún endpoint del backend lo envía todavía.
- `[Seguro]` El catálogo anónimo se cachea 15 min en memoria (`TiendaCacheHelper`, `ProductosController.cs` L263-292). El proxy `/api/legacy` cachea los GET públicos del catálogo con `s-maxage=120, stale-while-revalidate=300` (`route.ts` L9-27 y L168-171), con la URL (incluida la query `CLIENTE_ID`) como clave.

**Definición de "oferta vigente":**
- `[Seguro]` `Producto_Precio_Oferta` considera vigente la oferta si `hoy < FECHA_FINAL` (exclusivo) y `PRECIO_OFERTA > 0`. Ignora `PAGINA`, `ESTADO` y `FECHA_INICIO` (L17-28).
- `[Seguro]` `PRODUCTO_PRODUCTO_CONSULTAR_PAGINA_OFERTA_WEB` usa `FECHA_FINAL >= hoy` y `PAGINA = 1` (L31). El frontend usa esa lista para decidir si una tarjeta muestra la oferta.

**Sesión:**
- `[Seguro]` `ClienteController.ResolveAuthenticatedAccountCode()` (L72-108) lee la cookie `kelor_at_v1` o el Bearer y valida con `AccesoController.TryValidateJwtToken(token, …, "access")` (`internal static`, L477). Devuelve el `sub`, que es `CLIENTE.CODIGO`.
- `[Seguro]` El access token dura 30 min (`JWT_EXP_MINUTES`, `Web.config` L32) y el refresh, 30 días. La cookie es httpOnly, `path=/` y `SameSite=Strict` (`auth-bff.ts` L188-194). Solo `/api/auth/session` renueva el token (`app/api/auth/session/route.ts` L88-158). El proxy `/api/legacy` reenvía `cookie` y `authorization` (L46-67), pero **no renueva** el token: tras 30 min sin pasar por `/api/auth/session`, el MVC trata la petición como de un invitado.
- `[Seguro]` Todas las llamadas del carrito desde el navegador pasan por `/api/legacy` (`api.ts` L50-111): insertar, cantidad, eliminar, recálculo, lectura, reemplazo, estado, delivery y registro de WhatsApp. El pago Azul pasa por `/api/payments/azul/prepare`, que reenvía la cabecera `cookie` (L109). Todas llegan al MVC con la cookie de sesión.
- `[Seguro]` `logoutUser()` borra el código de carrito (`auth-store.ts` L811-819). Lo mismo hace `hydrateSessionFromServer` cuando la sesión desaparece (L558-565, H-D del ADR 012). Esto contradice S-05.

### 1.3 Hallazgos colaterales (fuera de alcance; se documentan)

- **C-5** `[Seguro]` En `AZUL_PAGO_PREPARAR_WEB`, si `request.TOTAL` es mayor que 0 y menor o igual que el total calculado, se cobra `request.TOTAL` (`CarritoController.cs` L4429-4435). Un cliente que manipule el request puede **pagar menos**. Gravedad alta. Se recomienda un Fix dedicado: cobrar siempre el total del servidor, con el descuento del cupón validado en el servidor. Este ADR mitiga en parte con el guardián de subtotal (D-7), pero no cambia la regla de `TOTAL`.
- **C-6** `[Seguro]` `CLIENTE_PRECIO_PRODUCTO` da PRECIO4 a los clientes con nivel nulo. **Se corrige en este ADR** (D-3), porque afecta a HU-03.
- **C-7** `[Seguro]` El catálogo acepta cualquier `CLIENTE_ID` por query y muestra el precio de nivel de ese cliente. Solo afecta a lo que se **muestra**, nunca a lo que se cobra (D-1). El endurecimiento queda para el ADR de C-2.
- **C-8** `[Probable]` La tienda MVC antigua (jQuery) no tiene sesión JWT. Con este ADR, sus carritos se calculan como de invitado (PRECIO1). La spec lo acepta ("hereda el comportamiento").

## 2. Supuestos adoptados (modo continuo) y validaciones

| ID | Supuesto | Validación |
|---|---|---|
| SA-1 | **Oferta vigente en la web** = fila de `PRODUCTO_OFERTA` con `PRECIO_OFERTA > 0`, `hoy < FECHA_FINAL` (la semántica actual del carrito) y **`PAGINA = 1`**. Si un tipo y modelo tiene varias filas vigentes, se usa la de mayor `CODIGO_ID`. Es exactamente lo que muestran hoy las tarjetas (intersección de `Producto_Precio_Oferta` y la lista de la página de ofertas). | **V-1**: el dueño confirma que `PAGINA = 1` significa "oferta aplicable en la tienda web". Si no, se cambia **solo** la función `TIENDA_OFERTAS_VIGENTES_WEB` (D-3). |
| SA-2 | Un `PRECIOn` nulo o menor o igual que 0 para el nivel del cliente se trata como no definido y se usa PRECIO1. | — |
| SA-3 | Clave `OFFER_PRICE_POLICY` en `APP_TIENDA_PARAMETRO` con los valores `MIN` (a), `MAX` (b) y `OFERTA` (c). Si está vacía, no se puede leer o tiene otro valor, se usa `MIN`. | — |
| SA-4 | El precio de un carrito propio es el de la sesión de la **última petición que lo modificó o recalculó**. Un carrito compartido (con contacto de WhatsApp) solo se recalcula con la sesión de quien lo reenvía (`REEMPLAZAR`) o en el recálculo global. | — |
| SA-5 | El recálculo global (despliegue, cambio de toggle o de política) usa el cliente de precio **guardado** en cada línea. Así un pedido compartido conserva el nivel de quien lo compartió (HU-09, HU-13). | — |
| SA-6 | Cerrar o perder la sesión **conserva** el código `CT` y las líneas, y las recalcula a PRECIO1 (S-05). Esto sustituye la limpieza del código de H-D del ADR 012 §3.3. | — |
| SA-7 | Importes en `DECIMAL(18,2)`: "igual" significa una diferencia menor que 0,005. | — |
| SA-8 | Tras un cambio de política, la tarjeta puede tardar como máximo unos 7 min en reflejarlo: caché de la política en la tienda (60 s), más `s-maxage` (120 s) y `stale-while-revalidate` (300 s) del proxy. El dinero lo protege HU-10 (D-7). | **V-2**: el dueño acepta el desfase o pide purgar el caché del proxy al guardar. |
| SA-9 | Si la petición llega sin sesión válida pero el navegador tiene una sesión local, el frontend intenta renovarla **una vez** con `/api/auth/session` y reintenta. Solo si sigue sin sesión la da por perdida (HU-05). | — |
| SA-10 | La etiqueta de HU-11 ("Se aplica tu tarifa de cliente") aparece si el nivel del `sub` es distinto de 1. El nivel nunca se envía al asesor. | — |

## 3. Decisión

### D-1. El cliente de precio sale solo del JWT validado en el servidor

- Nuevo `CapaPresentacionTienda/Infrastructure/PricingClientResolver.cs` con `string Resolve(HttpRequestBase request)`. Devuelve el `sub` validado o `""` (invitado). Extrae la lógica de `ClienteController.ResolveAuthenticatedAccountCode()`, que pasa a delegar en él:
  - candidatos: la cookie `kelor_at_v1` y después el Bearer;
  - validación con `AccesoController.TryValidateJwtToken(…, "access")`, que comprueba firma, `exp` y `token_use`;
  - el `sub` debe cumplir `^[A-Za-z0-9]{1,20}$` y **no** puede ser un código `CT…`; si no, se trata como invitado.
- **Ningún** `CLIENTE_ID`, `CORREO` ni cookie `CLIENTE_ID` del request influye ya en el precio. Siguen sirviendo para identificar el carrito y el cliente del pedido, pero no para el nivel.
- `CartPricingContext` (nuevo, `CapaNegocio/CartPricingContext.cs`) agrupa `Flags` (ADR 012), `Politica` (D-4) y `ClientePrecio` (`sub` o `"0"`). Se resuelve **una vez por petición**.

### D-2. El cliente de precio se guarda en cada línea

- Columna nueva `TIENDA_CARRITO_WEB.CLIENTE_PRECIO VARCHAR(20) NULL`:
  - `'0'`: línea calculada como invitado;
  - `<código>`: línea calculada con la sesión de ese cliente;
  - `NULL`: fila anterior al despliegue (modo heredado, D-5).
- Sirve para tres cosas:
  1. el recálculo global conserva el nivel de cada carrito (SA-5);
  2. la lectura del carrito puede decir si el precio guardado corresponde a la sesión actual (`requiereRecalculo`, D-6);
  3. auditoría de las métricas M-1, M-2 y M-4 sin depender de logs.
- `[Seguro]` La migración de código del carrito (`CD_Clientes.cs` L4037, `UPDATE … SET CLIENTE_ID`) conserva la columna. La restauración de instantáneas (`CD_Catalogo.cs` L282-326) usa la lista dinámica de columnas, así que también. Ningún `INSERT` sin lista de columnas toca la tabla (búsqueda sin resultados).

### D-3. Una sola fuente del precio final en el servidor

| Pieza | Dónde | Regla |
|---|---|---|
| Nivel | `dbo.CLIENTE_PRECIO_PRODUCTO(@CLIENTE, @PRODUCTO)` (se corrige con `ALTER`) | Nivel `CLIENTE.PRECIO` en 1..4. Si el cliente no existe, el nivel es nulo o no válido, o el `PRECIOn` es ≤ 0 → PRECIO1 (R-3, SA-2, C-6). |
| Oferta web | `dbo.TIENDA_OFERTAS_VIGENTES_WEB()` (nueva, función con valores de tabla en línea) | SA-1. Devuelve `(TIPO, MODELO, PRECIO_OFERTA)`. |
| Política | `dbo.TIENDA_PRECIO_FINAL(@NIVEL, @OFERTA, @POLITICA)` (nueva, escalar pura, sin acceso a tablas) | Oferta ≤ 0 o nula → `@NIVEL`. `MIN` → `MIN(nivel, oferta)`; `MAX` → `MAX(nivel, oferta)`; `OFERTA` → `oferta`; otro valor → `MIN`. |
| Volumen | `TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB` (existente) | `PRECIO = MIN(precioFinal, regla activa)` (R-4, ADR 012 D-4); `TOTAL = PRECIO * CANTIDAD`. |

- **Carrito:** `TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB` usa las tres piezas. La regla por grupos sigue usando `MAX(PRECIO2, oferta)` como precio de la regla; la oferta que usa sale de `TIENDA_OFERTAS_VIGENTES_WEB`.
- **Catálogo:** no se tocan los SP del catálogo (más de 8; ver AD-2). El C# completa cada producto que devuelve:
  - `PRECIO_OFERTA` = la oferta de `TIENDA_OFERTAS_VIGENTES_WEB` para su `(TIPO_ID, MODELO_ID)`, o 0. Se lee con una sola consulta cacheada 60 s en `TiendaCacheHelper`, con la clave nueva `KEY_OFERTAS_WEB`.
  - `PRECIO_FINAL` = `OfferPricePolicy.Combine(PRECIO, PRECIO_OFERTA, politica)`.
  - Se aplica **fuera** de la función del caché anónimo, sobre cada respuesta, para que un cambio de política no espere a que caduquen los 15 min.
- `OfferPricePolicy.Combine` (C#) es el **espejo** de `TIENDA_PRECIO_FINAL`: una fórmula de tres ramas, cubierta por la misma tabla de verdad en MSTest y en la matriz SQL (sección 8). Es la única duplicación que se acepta, y es deliberada (ver AD-2).
- `CN_Tienda_Productos.TIENDA_PRODUCTO_DETALLE_COMPUESTO_WEB` (L216-225) deja su propio `MIN`:
  - `price` = `PRECIO_FINAL`;
  - `originalPrice` = el nivel si es mayor que el final.
- **Frontend:** **ninguna** lógica de oferta ni de nivel. `PRECIO_FINAL` siempre manda (D-8).
- `PRODUCTO_PRECIO_CLIENTE_TIENDA` **no cambia**. Solo la usan la inserción y el reemplazo para un precio **provisional** que el recálculo de la misma petición sobrescribe. Si ese recálculo fallara, el provisional es PRECIO1 o `MAX(PRECIO1, oferta)`: nunca menor que el precio correcto, y lo corrigen la siguiente lectura (D-6) y el guardián del checkout (D-7).

### D-4. Política de ofertas configurable (HU-13)

- Clave `OFFER_PRICE_POLICY` en `APP_TIENDA_PARAMETRO`. La migración la inserta con `'MIN'` y `ACTIVO = 1` **solo si no existe**.
- `CapaNegocio/OfferPricePolicy.cs`:
  - `enum OfferPricePolicyKind { Min, Max, Oferta }`;
  - `TryParse` (sin distinguir mayúsculas; solo `MIN`, `MAX` y `OFERTA`);
  - `Resolve()`: lectura estricta de la BD; vacío, excepción o valor no válido → `Min` (S-08). Sin respaldo en `web.config`, porque nunca existió;
  - `ResolveCached(60 s)`, solo para el catálogo; el carrito y el checkout leen en cada petición;
  - `Combine(...)` y `ToSqlValue()`.
- **Admin** (FFB › E-commerce › Configuración):
  - grupo de 3 radios "Política de aplicación de ofertas", con su `fieldset`/`legend` y la fórmula y un ejemplo con COBLEQAZ-OS en cada opción;
  - `TIENDA_FRONT_CONFIG_GUARDAR_WEB` recibe `OFFER_PRICE_POLICY`. Si viene vacío o no llega, no se escribe. Si el valor no es válido → `{ resultado:false, mensaje:"Valor no valido para la politica de ofertas." }`, sin escribir nada (la validación va **antes** de cualquier escritura, igual que `PlanSave`);
  - si cambian la política o algún toggle, se hace **un solo** `CartPricingApplier.ApplyAll(flags, politica)`.
- La configuración pública **no** expone la política: el frontend no la necesita, porque usa `PRECIO_FINAL`.

### D-5. Contrato nuevo del recálculo SQL

Con `@CLIENTE_ID` informado y `@CLIENTE_PRECIO_EXPLICITO = 1` (lo que hace siempre el C# nuevo):
- precia con `@CLIENTE_PRECIO`; vacío o nulo equivale a `'0'`;
- escribe `TC.CLIENTE_PRECIO` en **todas** las líneas del carrito.

Con `@CLIENTE_ID = NULL` (recálculo global), o con `@CLIENTE_PRECIO_EXPLICITO = 0` (C# anterior durante el despliegue):
- precia cada línea con `COALESCE(TC.CLIENTE_PRECIO, TC.CLIENTE_ID)`, que reproduce el comportamiento heredado para las filas `NULL`;
- `@POLITICA` nulo equivale a `'MAX'`, el comportamiento actual, para que el C# anterior no cambie de resultado entre el despliegue del SQL y el del backend.

### D-6. Recálculo por cambio de sesión (HU-04, HU-05 y HU-10)

- **Servidor (fuente de verdad):** cada mutación y cada `RECALCULAR` precia con el `sub` de esa petición. Así, iniciar o perder la sesión se refleja en la siguiente operación sin que el frontend envíe ningún cliente.
- **Lectura sin escritura** (respeta AA-4 del ADR 012). `TIENDA_CARRITO_CLIENTE_TIENDA` devuelve además:
  - `requiereRecalculo`: `true` si alguna línea tiene un `CLIENTE_PRECIO` distinto del `sub` actual (o de `"0"`) o nulo;
  - `sesionPrecio` y `tarifaCliente`.
- **Frontend:**
  - `syncCartFromBackend`: si `requiereRecalculo`, llama a `recalcularPrecios(CT)` y relee. Es una llamada condicionada, no en cada sondeo.
  - Nueva `repriceActiveCartForSession()`. Se llama:
    - tras `loginUser` correcto, con el objetivo de 2 s de M-6;
    - tras `logoutUser`, después de que el BFF borre las cookies;
    - cuando `hydrateSessionFromServer` detecta un cambio de usuario o la pérdida de la sesión.
  - **Sesión caducada (SA-9):** si una respuesta del carrito trae `sesionPrecio: "INVITADO"` pero hay sesión local, se llama a `hydrateSessionFromServer(true)`, que renueva con el refresh token, y se reintenta una vez.
    - Si se recupera, el precio de nivel vuelve sin que el usuario lo note.
    - Si no, se limpia la sesión local, **se conserva el `CT`** y se muestra el aviso de HU-05: "Tu sesión expiró. Los precios se muestran con la tarifa general. Inicia sesión para ver tus precios.", con el CTA "Iniciar sesión".
- **Carritos compartidos:** el endpoint `RECALCULAR` **no** recalcula un carrito con contacto de WhatsApp. Responde `respuesta:true, omitido:"COMPARTIDO"`. Así, alguien que solo mira un pedido compartido no le cambia el precio (HU-09).

### D-7. Lo cobrado o enviado = lo mostrado (HU-07, HU-09 y HU-10)

Guardián puro `CapaNegocio/CheckoutPriceGuard.cs`:

```
Evaluate(precioConSesion: bool, sub: string, subtotalMostrado: decimal?, subtotalServidor: decimal)
  -> OK | SESION_REQUERIDA | PRECIO_CAMBIADO
```

1. `precioConSesion && sub == ""` → `SESION_REQUERIDA`, sin escribir nada.
2. `subtotalMostrado` informado y `|subtotalMostrado − subtotalServidor| ≥ 0,005` → `PRECIO_CAMBIADO`, con el subtotal nuevo y las líneas.
3. Si no → `OK`.

Puntos de aplicación. En cada uno, primero `Apply(carrito, contexto)` y **después** se leen los totales:

| Flujo | Acción | Momento | Efecto con un resultado distinto de OK |
|---|---|---|---|
| Pago con tarjeta | `AZUL_PAGO_PREPARAR_WEB` | Regla 1 al inicio. `Apply` en `chargeTotalsClientId` justo antes de `freshTotalItem` (L4589); después, la regla 2 | No se crea el pedido temporal ni el pago |
| Contra entrega | `TiendaController.TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` | Regla 1 antes del bloqueo; reglas 2 y 3 tras la sincronización y el `Apply` (L1750) | No se inserta el pedido |
| WhatsApp, primer envío | `ClienteController.CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB` | Regla 1 (reutiliza el `SESION_REQUERIDA` existente, L1756-1769); regla 2 sobre el carrito ya sincronizado | No se registra; el frontend no abre WhatsApp |
| WhatsApp, reenvío | `TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB` | Regla 1 **antes** de reemplazar; regla 2 después del `Apply` (L498) | `SESION_REQUERIDA`: no se escribe nada. `PRECIO_CAMBIADO`: el carrito queda con los precios correctos del servidor y el frontend **no abre WhatsApp** hasta que el cliente confirme el nuevo total |

- `SUBTOTAL_MOSTRADO` es la suma de los totales de línea antes del envío y del descuento. Un cliente antiguo que no lo envía solo pasa por la regla 1, por compatibilidad.
- El monto cobrado sale del servidor: subtotal más envío y menos descuento. C-5 no se toca.

### D-8. Frontend sin cálculo de precio

- `cart-store.ts`: se eliminan `repriceLocalItemsForAuthenticatedClient`, `fetchAuthenticatedCustomerPriceTier`, el caché de niveles y la rama `preferredTier` de `resolveProductCommercialPrice`. `fetchCurrentProductInfo` usa `PRECIO_FINAL`. El precio local al agregar es el de la tarjeta (`PRECIO_FINAL`) y lo reemplaza el del servidor en la siguiente sincronización.
- `home.ts`, `product-detail.ts` y `productService.ts`:
  - `PRECIO_FINAL > 0` manda siempre, también sobre `isOfferEnabledForRecord` (se quita la anulación de `home.ts` L599-600);
  - la cadena anterior queda solo como respaldo si el backend no envía `PRECIO_FINAL` (despliegue escalonado);
  - el precio tachado es `PRECIO`, el nivel, cuando es mayor que el final.
- `usePriceTierAccess` no cambia (solo gobierna la descarga de imágenes para el nivel 3).

## 4. Alternativas descartadas

| # | Alternativa | Motivo objetivo |
|---|---|---|
| AD-1 | Pasar el `CLIENTE_ID` del navegador a los SP del carrito | Viola R-5 y S-01: cualquiera obtendría el precio de otro cliente cambiando un campo. |
| AD-2 | Añadir `@POLITICA` y la nueva oferta a los más de 8 SP del catálogo (`TIENDA_PRODUCTO_*`, `CATALOGO_*`, `USP_*`) | Más de 8 `ALTER` con rollback y riesgo sobre consultas calientes (ver los ADR 003 a 007) para obtener lo mismo que un postproceso en C# con una consulta cacheada. Se acepta en su lugar un espejo de 3 ramas en C# con una tabla de verdad compartida. |
| AD-3 | Que el catálogo lea el nivel del JWT en lugar de la query `CLIENTE_ID` | El proxy cachea los GET del catálogo como `public` con la URL como clave. Con la cookie, se serviría el precio de nivel de un cliente a otros (envenenamiento del caché). Lo mostrado no es lo cobrado: el cobro ya se protege con D-1 y D-7. |
| AD-4 | Que el SQL lea la política de `APP_TIENDA_PARAMETRO` dentro de `TIENDA_PRECIO_FINAL` | Una lectura de tabla por fila en una UDF escalar impide su inlining y crea dos rutas de resolución (ya se descartó en AA-2 del ADR 012). El C# resuelve una vez por petición. |
| AD-5 | Recalcular en cada lectura del carrito | Ya descartado (AA-4 del ADR 012): escrituras por cada sondeo y cambios en carritos compartidos con solo leerlos. Se usa `requiereRecalculo`. |
| AD-6 | Mover el carrito al código del cliente al iniciar sesión (opción B) | El dueño eligió la opción A. Además, rompería el desacople de los carritos compartidos del ADR 011. |
| AD-7 | Guardar el nivel en lugar del código del cliente en `CLIENTE_PRECIO` | Si el admin cambia el nivel del cliente, un recálculo global no lo reflejaría. El código resuelve el nivel vigente. |
| AD-8 | Cambiar `Producto_Precio_Oferta` para que exija `PAGINA = 1` | La usan funciones del punto de venta y de facturación (`PRODUCTO_PRECIO_CLIENTE_FACTURA_LOCAL`, `…_PEDIDO`). Rompería ofertas fuera de la web. Se crea una función propia de la tienda. |

## 5. Contratos

### 5.1 SQL

```sql
-- Funciones nuevas (ilustrativas)
dbo.TIENDA_PRECIO_FINAL(@PRECIO_NIVEL DECIMAL(18,2), @PRECIO_OFERTA DECIMAL(18,2), @POLITICA VARCHAR(10))
  RETURNS DECIMAL(18,2)                 -- pura; NULL/<=0 de oferta => nivel; politica desconocida => MIN
dbo.TIENDA_OFERTAS_VIGENTES_WEB()
  RETURNS TABLE (TIPO, MODELO, PRECIO_OFERTA)  -- SA-1, una fila por TIPO+MODELO (mayor CODIGO_ID)

-- SP modificado
dbo.TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB
  @CLIENTE_ID               VARCHAR(20) = NULL,   -- NULL = todos
  @APLICAR_GRUPOS           BIT = 0,
  @APLICAR_LINEA            BIT = 0,
  @POLITICA                 VARCHAR(10) = NULL,   -- NULL = 'MAX' (compatibilidad, D-5)
  @CLIENTE_PRECIO           VARCHAR(20) = NULL,   -- sub del JWT o '0'
  @CLIENTE_PRECIO_EXPLICITO BIT = 0,              -- 1 = usar @CLIENTE_PRECIO y guardarlo
  @MENSAJE                  VARCHAR(500) OUTPUT,
  @RESULTADO                BIT OUTPUT
-- Por linea:
--   cliente = CASE WHEN explicito=1 AND @CLIENTE_ID IS NOT NULL THEN ISNULL(NULLIF(@CLIENTE_PRECIO,''),'0')
--                  ELSE COALESCE(TC.CLIENTE_PRECIO, TC.CLIENTE_ID) END
--   nivel   = CLIENTE_PRECIO_PRODUCTO(cliente, P.CODIGO)
--   oferta  = ISNULL(OW.PRECIO_OFERTA, 0)   (LEFT JOIN TIENDA_OFERTAS_VIGENTES_WEB() OW)
--   final   = TIENDA_PRECIO_FINAL(nivel, oferta, ISNULL(@POLITICA,'MAX'))
--   PRECIO  = MIN(final, regla activa);  TOTAL = PRECIO * CANTIDAD
--   SET CLIENTE_PRECIO = cliente  (solo con explicito=1)

-- SP modificado: TIENDA_CARRITO_CLIENTE_TIENDA -> anade la columna CLIENTE_PRECIO al resultado (misma firma)
```

- **Funciones:** `CLIENTE_PRECIO_PRODUCTO`, con la firma intacta (D-3).
- **Esquema:** la columna `TIENDA_CARRITO_WEB.CLIENTE_PRECIO VARCHAR(20) NULL`, sin valor por defecto ni índice nuevo (las búsquedas siguen por `CLIENTE_ID`).
- **Datos:** la fila `APP_TIENDA_PARAMETRO('OFFER_PRICE_POLICY','MIN',ACTIVO=1)`, que se inserta solo si no existe.

**Migraciones** (`DataBaseMs/migrations/`, aplicadas **después** de `2026-10-25_precio_cliente_tienda_invitado_precio1` y de las del ADR 012):
1. `2026-10-26_precio_nivel_cliente_politica_ofertas.sql`, idempotente:
   - la columna (`IF COL_LENGTH(...) IS NULL`);
   - las dos funciones nuevas;
   - el `ALTER` de `CLIENTE_PRECIO_PRODUCTO`, `TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB` y `TIENDA_CARRITO_CLIENTE_TIENDA`;
   - la fila de parámetro.

   Se usa el patrón existente del repo para crear o alterar (`IF OBJECT_ID … IS NULL EXEC('CREATE … AS RETURN 0')` y después `ALTER`), porque no hay constancia de que el servidor soporte `CREATE OR ALTER`.
2. `rollback_2026-10-26_precio_nivel_cliente_politica_ofertas.sql`. Se ejecuta **después** de revertir el C#:
   - restaura las tres definiciones anteriores (copiadas de `store procedure/` y `functions/` del commit previo y de un `sp_helptext` de producción);
   - borra las dos funciones;
   - borra la columna (`IF COL_LENGTH(...) IS NOT NULL ALTER TABLE … DROP COLUMN`);
   - borra la fila `OFFER_PRICE_POLICY`.
3. `2026-10-27_recalculo_inicial_politica_ofertas.sql`, actualización masiva. Requiere la confirmación del dueño y ejecutarse fuera de horario:
   - mismo patrón que `2026-10-24_carrito_precios_recalculo_inicial.sql`;
   - copia `PRECIO`, `TOTAL` y `CLIENTE_PRECIO` en `TIENDA_CARRITO_WEB_PRECIOS_BKP_20261027`, solo la primera vez;
   - lee los toggles y la política de `APP_TIENDA_PARAMETRO` (política vacía o no válida → `MIN`);
   - ejecuta el SP con `@CLIENTE_ID = NULL`.

   Su rollback (`rollback_2026-10-27_…sql`) restaura desde la copia.
4. Sincronizar `DataBaseMs/functions/` y `DataBaseMs/store procedure/` con las definiciones nuevas, y `tables/dbo.TIENDA_CARRITO_WEB.Table.sql` con la columna.

### 5.2 Endpoints de la tienda (MVC; desde el navegador vía `/api/legacy`)

Campos nuevos en las respuestas. Todos son aditivos y compatibles hacia atrás.

| Endpoint | Request (sin cambios salvo lo indicado) | Respuesta añadida |
|---|---|---|
| `POST Carrito/TIENDA_CARRITO_INSERTAR_WEB`, `…_OPERACION_WEB`, `…_CLIENTE_ELIMINAR_PRODUCTO_WEB`, `…_3_Y_5_OPERACION_WEB` | Igual | `sesionPrecio: "AUTENTICADO" \| "INVITADO"`, `tarifaCliente: boolean` |
| `POST Carrito/TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB` | `{ CLIENTE_ID }`, igual | `sesionPrecio`, `tarifaCliente`, `omitido?: "COMPARTIDO"`. `CLIENTE_ID` no válido → `{ respuesta:false, mensaje:"Solicitud no valida." }` |
| `GET\|POST Carrito/TIENDA_CARRITO_CLIENTE_TIENDA` | Igual | `{ data:[…], requiereRecalculo: boolean, sesionPrecio, tarifaCliente }`. Las líneas **no** exponen `CLIENTE_PRECIO`. |
| `POST payments/azul/prepare` → `Carrito/AZUL_PAGO_PREPARAR_WEB` | **+** `SUBTOTAL_MOSTRADO: number`, `PRECIO_CON_SESION: boolean` | Error `{ respuesta:false, codigo:"SESION_REQUERIDA", mensaje }` o `{ respuesta:false, codigo:"PRECIO_CAMBIADO", mensaje, subtotal, lineas:[{ codigo, descripcion, precio, cantidad, total }] }`. El BFF (`app/api/payments/azul/prepare/route.ts`) reenvía `codigo`, `subtotal` y `lineas` en su respuesta 400. |
| `POST Tienda/TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` | **+** `SUBTOTAL_MOSTRADO`, `PRECIO_CON_SESION` | Los mismos dos errores con `codigo` |
| `POST Cliente/CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB` | **+** `SUBTOTAL_MOSTRADO`, `PRECIO_CON_SESION` | `motivo:"SESION_REQUERIDA"` (existente) o `motivo:"PRECIO_CAMBIADO"`, con `subtotal` y `lineas` |
| `POST Carrito/TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB` | **+** `SUBTOTAL_MOSTRADO`, `PRECIO_CON_SESION` | `motivo:"SESION_REQUERIDA"` (sin escribir) o `resultado:true, precioCambiado:true, subtotal, lineas` |

- Mensajes del servidor (en español; el frontend usa sus propios textos en español e inglés):
  - `SESION_REQUERIDA`: "Tu sesión expiró. Vuelve a iniciar sesión para conservar tus precios.";
  - `PRECIO_CAMBIADO`: "El total cambió. Revisa los precios actualizados y confirma para continuar."
- Validación: `SUBTOTAL_MOSTRADO` debe estar entre 0 y 10.000.000 y tener 2 decimales; si no, se ignora (solo aplica la regla 1). `PRECIO_CON_SESION` solo admite booleanos; cualquier otro valor equivale a `false`.

### 5.3 Catálogo

- Toda proyección del catálogo que hoy asigna `PRECIO_OFERTA` añade **`PRECIO_FINAL: decimal`** y sustituye `PRECIO_OFERTA` por la oferta web (D-3). Lista exhaustiva: `grep "PRECIO_OFERTA ="` en:
  - `ProductosController.cs`: 15 apariciones, incluidas las ramas anónimas cacheadas;
  - `TiendaController.cs`: `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`;
  - `PublicController.cs`: `MapHomeProduct` L209-217 y el banner L2223-2226, que pasa a usar `PRECIO_FINAL`.
- Entidades con la propiedad nueva `PRECIO_FINAL`: `Tienda_Productos`, `Producto_Modelo`, `Producto_Oferta` y `Producto_Paginacion`.
- `TIENDA_PRODUCTO_DETALLE_COMPUESTO_WEB`: `price = PRECIO_FINAL`; `originalPrice = nivel` si es mayor.

### 5.4 Admin

`TIENDA_FRONT_CONFIG_GUARDAR_WEB`:
- recibe el parámetro nuevo `OFFER_PRICE_POLICY: "MIN" | "MAX" | "OFERTA"`;
- la consulta de configuración devuelve `offerPricePolicy` (valor por defecto `"MIN"`) con su metadata.

### 5.5 Frontend (contratos internos)

```ts
// src/services/api.ts
type CartPricingMeta = { sesionPrecio?: "AUTENTICADO" | "INVITADO"; tarifaCliente?: boolean };
carritoApi.fetchItems(code): Promise<ApiListResponse<…> & CartPricingMeta & { requiereRecalculo?: boolean }>
carritoApi.recalcularPrecios(code): Promise<ApiMessageResponse & CartPricingMeta & { omitido?: "COMPARTIDO" }>
type CheckoutPriceError = { codigo: "SESION_REQUERIDA" | "PRECIO_CAMBIADO"; subtotal?: number; lineas?: PricedLine[] };
// src/lib/cart-store.ts
export async function repriceActiveCartForSession(): Promise<CartItem[]>;   // recalcula el CT activo con la sesion actual
export function getCartPricingState(): { tarifaCliente: boolean; sesionPerdida: boolean }; // HU-05/HU-11
```

## 6. Seguridad

- **Autenticación:**
  - el nivel de precio solo sale de un access JWT con firma HS256 válida, sin caducar y con `token_use = access` (`TryValidateJwtToken`). La cookie es httpOnly y `SameSite=Strict`;
  - el refresh token **nunca** se acepta para dar precio;
  - el `sub` decodificado sin verificar en el SSR de Next solo afecta a lo que se **muestra** (C-7).
- **Autorización:**
  - ningún campo del request decide el nivel (D-1);
  - un atacante sin sesión que llame a `RECALCULAR` sobre un `CT` ajeno solo puede subirlo a PRECIO1. La siguiente lectura del dueño del carrito lo corrige (`requiereRecalculo`), y el checkout vuelve a calcular con su sesión;
  - un cliente con sesión que recalcule un `CT` ajeno solo le baja el precio a ese carrito, y el checkout del dueño lo vuelve a calcular con su propia sesión (D-7). El riesgo residual de C-2 sigue en el ADR de endurecimiento;
  - los carritos compartidos solo cambian de precio con el token (`REEMPLAZAR`) o con el recálculo global.
- **Validación de entradas:**
  - `sub` con el patrón `^[A-Za-z0-9]{1,20}$` y distinto de `CT…`;
  - política solo `MIN`, `MAX` u `OFERTA`: en la tienda, un valor desconocido equivale a `MIN`; en el admin, se rechaza;
  - `SUBTOTAL_MOSTRADO` acotado; `PRECIO_CON_SESION` booleano;
  - SQL siempre parametrizado (la política viaja como parámetro, nunca concatenada).
- **Fail-safe de precio:** si el recálculo falla, la línea conserva un precio provisional que nunca es menor que el correcto, y el guardián impide cobrar un total distinto del mostrado.
- **Secretos:** no se añaden. `JWT_SECRET` sigue en `web.config` del servidor y no aparece en logs ni documentos. No se registra el `sub` junto con importes en los logs.
- **Privacidad:** el mensaje al asesor y el comprobante no muestran la tarifa ni el nivel (P-07). `tarifaCliente` solo se devuelve a la propia sesión.
- **Admin:** `EnsureAuthenticatedEcommerceJson` sin cambios; `EcommerceController.cs` se edita conservando Windows-1252.

## 7. Plan de implementación

Hay dos dependencias de orden en el despliegue:
- las migraciones SQL 1 y 2 van antes que el backend, y el backend antes que el frontend;
- el recálculo inicial (migración 3) va al final, con la confirmación del dueño.

### Backend, base de datos y DevOps (`backend-dev`)

| # | Tarea | Archivos | Depende de | ¿Paralelo? |
|---|---|---|---|---|
| B-01 | Migración 1 y su rollback (5.1); migración 3 y su rollback; sincronizar `functions/`, `store procedure/` y `tables/` | `DataBaseMs/migrations/2026-10-26_…`, `rollback_2026-10-26_…`, `2026-10-27_…`, `rollback_2026-10-27_…`, `functions/dbo.TIENDA_PRECIO_FINAL…`, `functions/dbo.TIENDA_OFERTAS_VIGENTES_WEB…`, `functions/dbo.CLIENTE_PRECIO_PRODUCTO…`, `store procedure/dbo.TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB…`, `store procedure/dbo.TIENDA_CARRITO_CLIENTE_TIENDA…`, `tables/dbo.TIENDA_CARRITO_WEB.Table.sql` | — | Sí, con B-02 y B-03 |
| B-02 | `OfferPricePolicy` (parseo, resolución estricta con `Min` por defecto, caché de 60 s, `Combine`, `ToSqlValue`) y `CheckoutPriceGuard` (puro) | `CapaNegocio/OfferPricePolicy.cs`, `CapaNegocio/CheckoutPriceGuard.cs`, `CapaNegocio/CapaNegocio.csproj` | — | Sí |
| B-03 | `PricingClientResolver` (D-1); `ClienteController.ResolveAuthenticatedAccountCode` delega en él | `CapaPresentacionTienda/Infrastructure/PricingClientResolver.cs`, `ClienteController.cs`, `.csproj` | — | Sí |
| B-04 | `CartPricingContext`; `CD_Carrito`/`CN_Carrito.TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB(clienteId, grupos, linea, politica, clientePrecio, explicito, out mensaje)`; `CartPricingApplier.Apply(clienteId, CartPricingContext)` y `ApplyAll(flags, politica)`; `TIENDA_CARRITO_CLIENTE_TIENDA` lee `CLIENTE_PRECIO` | `CapaNegocio/CartPricingContext.cs`, `CartPricingApplier.cs`, `CN_Carrito.cs`, `CapaDatos/CD_Carrito.cs`, `CapaEntidad/Carrito.cs` | B-01 (contrato), B-02 | No |
| B-05 | Todos los `Apply` con `CartPricingContext.ForRequest(Request)`: L4020, L4112, L4138, L4154, L4170, L498 y `SyncCheckoutCartToCliente` (L3998). `RECALCULAR` omite los carritos compartidos. Campos `sesionPrecio`/`tarifaCliente`, y `requiereRecalculo` en `CLIENTE_TIENDA`. `TiendaController` L1750. | `CarritoController.cs`, `TiendaController.cs` | B-03, B-04 | No |
| B-06 | Guardián D-7 en Azul (antes de L4589), delivery, registro de WhatsApp y reemplazo; el BFF de Azul reenvía `codigo`, `subtotal` y `lineas` | `CarritoController.cs`, `TiendaController.cs`, `ClienteController.cs`, `CapaEntidad` (request de Azul y `Tienda_Orden`: `SUBTOTAL_MOSTRADO`, `PRECIO_CON_SESION`), `frontend/app/api/payments/azul/prepare/route.ts` (solo el reenvío de campos de error) | B-02, B-05 | No |
| B-07 | Catálogo (D-3, 5.3): `CatalogPricing.Apply(lista, ofertasWeb, politica)` y el caché `KEY_OFERTAS_WEB` (60 s). Aplicar en todas las proyecciones, fuera del caché anónimo, y en el detalle compuesto. Entidades con `PRECIO_FINAL`. | `CapaNegocio/CatalogPricing.cs`, `CD_Tienda_Productos.cs` (consulta de ofertas web), `CN_Tienda_Productos.cs`, `ProductosController.cs`, `TiendaController.cs`, `PublicController.cs`, `TiendaCacheHelper`, `CapaEntidad/*.cs` | B-01, B-02 | Sí, con B-04, B-05 y B-06 |
| B-08 | Admin (D-4, 5.4): radios en las dos copias de la vista, JS (`ecommerce.frontconfig.js`, `ecommerce.js` y sus copias en la raíz), consulta y guardado, validación previa a cualquier escritura, un solo `ApplyAll` si cambia la política o un toggle | `CapaPresentacionAdmin/Controllers/EcommerceController.cs` (Windows-1252), `Views/Ecommerce/_EcommerceConfiguraciones.cshtml`, `Views/_EcommerceConfiguraciones.cshtml`, `Scripts/Ecommerce/*.js` y sus copias | B-02, B-04 | Sí, con B-05..B-07 |
| B-09 | Tests MSTest (8.1) | `backend/tests/KelorMVC.Tests/Services/OfferPricePolicyTests.cs`, `CheckoutPriceGuardTests.cs`, `PricingClientResolverTests.cs`, `CatalogPricingTests.cs`; adaptar `CartPricingApplierTests.cs` | B-02..B-08 | Con cada tarea |

### Frontend (`frontend-dev`)

Diseño mobile-first y WCAG 2.1 AA en todo texto, CTA o estado nuevo:
- avisos en la región `role="status"`/`aria-live="polite"` existente;
- foco visible y objetivos táctiles de al menos 44 px;
- contraste de 4,5:1 o más;
- textos en español e inglés (S-07).

| # | Tarea | Archivos | Depende de | ¿Paralelo? |
|---|---|---|---|---|
| F-01 | Tipos y cliente de API (5.5); `prepararPagoAzul`, delivery, registro de WhatsApp y reemplazo envían `SUBTOTAL_MOSTRADO` y `PRECIO_CON_SESION` | `src/services/api.ts` | B-05/B-06 (contrato) | Sí |
| F-02 | `cart-store`: eliminar el cálculo local de nivel y oferta (D-8); `requiereRecalculo` → recálculo y relectura; `repriceActiveCartForSession`; detección de `INVITADO` con sesión local → renovar una vez → aviso (SA-9); `getCartPricingState`; `fetchCurrentProductInfo` con `PRECIO_FINAL` | `src/lib/cart-store.ts`, `src/lib/whatsapp-cart-lifecycle.ts` (lectura de `knownPrices`) | F-01 | No (secuencial con F-03) |
| F-03 | `auth-store`: recálculo tras el inicio de sesión; `logoutUser` conserva el `CT`, espera al BFF y recalcula; `hydrateSessionFromServer` sin usuario conserva el `CT` y recalcula (SA-6) | `src/lib/auth-store.ts` | F-02 | No |
| F-04 | Resolutores del catálogo: `PRECIO_FINAL` manda; se quita la anulación por `offerAllowed`; tachado = `PRECIO` | `src/services/home.ts`, `src/services/product-detail.ts`, `src/services/productService.ts` | B-07 (contrato) | Sí |
| F-05 | Checkout y WhatsApp (HU-07, HU-09 y HU-10):<br>- enviar el subtotal mostrado y la bandera de sesión;<br>- `SESION_REQUERIDA`: mensaje y CTA "Iniciar sesión" que vuelve al carrito, conservando el formulario (el borrador del checkout ya existe) o la copia de edición;<br>- `PRECIO_CAMBIADO`: panel con las líneas que cambiaron (antes → ahora) y el total nuevo, y el botón explícito "Confirmar nuevo total" / "Confirm new total", que reintenta con el subtotal nuevo; no se abre WhatsApp ni se redirige a Azul sin esa confirmación | `components/cart/CartCheckoutView.tsx`, `src/lib/whatsapp-cart-lifecycle.ts` | F-01, F-02 | No |
| F-06 | Aviso de HU-05 (carrito, cajón y carrito flotante) y etiqueta de HU-11 "Se aplica tu tarifa de cliente" / "Your customer rate is applied" | `components/cart/*` (vista del carrito, cajón y flotante), diccionarios de i18n | F-02 | Sí, con F-04 y F-05 |
| F-07 | Tests Jest (8.1) | `__tests__/lib/cart-store-session-pricing.test.ts`, `__tests__/lib/auth-store-cart-session.test.ts`, `__tests__/services/commercial-price-final.test.ts`, `__tests__/components/CartCheckoutPriceGuard.test.tsx`; adaptar `cart-store.test.ts`, `cart-store-sync.test.ts` y `CartCheckoutWhatsappLifecycle.test.tsx` | F-01..F-06 | Con cada tarea |

### Pruebas, README y documentación (`qa-engineer`)

| # | Tarea | Depende de |
|---|---|---|
| Q-01 | `DataBaseMs/tests/precio_nivel_politica_matrix.sql` (8.2), con `ROLLBACK` y solo en `db_aa1fe7_kelordevelopment`. Ejecutar también `carrito_precios_toggles_matrix.sql` del ADR 012, que debe seguir en verde. | B-01 |
| Q-02 | Revisar y completar MSTest y Jest; todas las suites en verde, incluidas las del checkout con pago | B-09, F-07 |
| Q-03 | Matriz manual (8.3): 3 políticas × invitado / nivel 3 / nivel 4 × sin volumen / regla por línea / regla por grupos, en tarjeta, detalle, vista rápida, carrito, comprobante de WhatsApp y resumen del checkout | B-05..B-08, F-01..F-06 |
| Q-04 | Sesión: inicio de sesión ≤ 2 s (M-6); cierre de sesión; caducidad real (`JWT_EXP_MINUTES = 2` en TEST); renovación silenciosa; HU-10 en el pago, en contra entrega y en el reenvío | B-06, F-02..F-05 |
| Q-05 | Consultas de auditoría M-1 y M-4 con `CLIENTE_PRECIO`. Se guardan en `DataBaseMs/tests/auditoria_precio_nivel.sql` (solo lectura). | B-01 |
| Q-06 | Nota de QA en el vault `Proyectos/Kelor Original Clothing/QA/QA - precio-nivel-cliente-carrito.md`:<br>- README del backend: clave `OFFER_PRICE_POLICY`, funciones nuevas, columna `CLIENTE_PRECIO`, guardián de checkout y orden de despliegue;<br>- README del frontend: `PRECIO_FINAL` como única fuente, `repriceActiveCartForSession` y los códigos `SESION_REQUERIDA`/`PRECIO_CAMBIADO`;<br>- JSDoc y XML-doc de las funciones nuevas;<br>- versión menor (SemVer `/feature`) en el README y en `frontend/package.json` | Q-01..Q-05 |

## 8. Pruebas

### 8.1 Unitarias

**MSTest:**
- `OfferPricePolicy`:
  - `"MIN"`, `"min"` y `" Max "` se reconocen; `""`, `null`, `"A"`, `"xyz"` y una excepción de BD dan `Min`;
  - `Combine`: tabla de 8.2 sin volumen, más oferta ≤ 0 con cada política (da el nivel) y la política `OFERTA` con una oferta mayor que el nivel (da la oferta).
- `PricingClientResolver`:
  - un JWT de acceso válido da el `sub`;
  - un token caducado, un refresh token, una firma alterada, un `sub` `CT26000123`, un `sub` con caracteres no válidos o sin cookie ni Bearer dan `""`;
  - si la cookie no es válida, se usa el Bearer válido.
- `CheckoutPriceGuard`: los tres resultados; la frontera de 0,005; sin `subtotalMostrado`, solo la regla 1.
- `CartPricingApplier`: pasa la política, el cliente de precio y `explicito = 1` en `Apply`; en `ApplyAll`, `explicito = 0` y la política resuelta.
- `CatalogPricing`: `PRECIO_OFERTA` se sustituye por la oferta web o por 0; `PRECIO_FINAL` según la política; aplicarlo a una lista cacheada no la deja con la política anterior.
- Admin: una política no válida da error sin escribir nada; un valor ausente no se escribe; un cambio de política hace un solo `ApplyAll`.

**Jest:**
- Sincronización con `requiereRecalculo: true`: una llamada a `recalcularPrecios` y una relectura. Con `false`: ninguna. En el sondeo, sin recálculos repetidos.
- `INVITADO` con sesión local: `hydrateSessionFromServer(true)` y un reintento. Si sigue igual, se limpia la sesión, se conserva el `CT` y aparece el aviso de HU-05.
- `loginUser` → `repriceActiveCartForSession`; `logoutUser` conserva `kelor_cart_code_v1` y la cookie `KELOR_CCC` y recalcula después de que el BFF responda.
- Resolutores del catálogo: con `PRECIO_FINAL` presente, el precio es `PRECIO_FINAL` aunque el código no esté en la página de ofertas. Sin `PRECIO_FINAL`, la cadena anterior no cambia.
- `cart-store` ya no llama a `buscarClienteTienda` ni a `fetchDetalleProducto` para reajustar precios.
- Checkout:
  - `SESION_REQUERIDA` muestra el mensaje exacto de HU-10 y el CTA, no redirige y conserva el formulario;
  - `PRECIO_CAMBIADO` muestra las líneas y exige la confirmación, y el reintento envía el subtotal nuevo;
  - en el reenvío de WhatsApp con la sesión caducada se conserva la copia de edición y no se abre WhatsApp.
- HU-11: la etiqueta aparece con `tarifaCliente: true` y tiene nombre accesible.

### 8.2 Matriz SQL de precios (Q-01)

Datos de prueba:
- "Camiseta X": PRECIO1..4 = 590/500/440/400, sin oferta.
- "COBLEQAZ-OS": PRECIO1..4 = 600/500/450/420, oferta 400 con `PAGINA = 1`, vigente.
- Variantes: la misma oferta con `PAGINA = 0`; una oferta con `FECHA_FINAL = hoy`.
- Clientes: invitado (`'0'`), nivel 3, nivel 4, cliente con `PRECIO` nulo y cliente de nivel 3 con `PRECIO3 = 0` en un producto.
- El carrito siempre es un `CT`, y el SP se llama con `@CLIENTE_PRECIO_EXPLICITO = 1`.

COBLEQAZ-OS (1 unidad sin volumen; 3 unidades con cada regla). La regla por línea da `PRECIO2 = 500`; la regla por grupos da `MAX(500, 400) = 500`.

| Política | Invitado, 1 u | Nivel 3, 1 u | Invitado, línea 3 u | Nivel 3, línea 3 u | Invitado, grupos 3 u | Nivel 3, grupos 3 u |
|---|---|---|---|---|---|---|
| MIN (a) | 400 | 400 | 400 | 400 | 400 | 400 |
| MAX (b) | 600 | 450 | 500 | 450 | 500 | 450 |
| OFERTA (c) | 400 | 400 | 400 | 400 | 400 | 400 |

Camiseta X, con cualquier política:

| Caso | Precio esperado |
|---|---|
| Invitado, 1 u | 590 |
| Nivel 3, 1 u | 440 |
| Nivel 4, 1 u | 400 |
| Invitado, línea 3 u | 500 |
| Nivel 3, línea 3 u | 440 |
| Nivel 4, línea 3 u | 400 |
| Invitado, grupos 3 u | 500 |
| Nivel 3, grupos 3 u | 440 |

Casos adicionales:

| Caso | Esperado |
|---|---|
| COBLEQAZ-OS con `PAGINA = 0`, invitado, cualquier política | 600 |
| COBLEQAZ-OS con `FECHA_FINAL = hoy` | Sin oferta: 600 (invitado) y 450 (nivel 3) |
| Cliente con `PRECIO` nulo; cliente de nivel 3 con `PRECIO3 = 0` | PRECIO1 |
| `@POLITICA = 'XYZ'` | Como `MIN` |
| Recálculo global: `CLIENTE_PRECIO` de nivel 3 en un `CT` | 440 |
| Recálculo global: `CLIENTE_PRECIO = '0'` en un carrito cuyo `CLIENTE_ID` es un cliente de nivel 3 | 590 |
| Recálculo global: `CLIENTE_PRECIO` nulo con `CLIENTE_ID` de nivel 3 (heredado) | 440 |
| Llamada heredada (`explicito = 0`, `@POLITICA` nulo) | Mismo resultado que el SP del ADR 012 |
| Cualquier paso | `TOTAL = PRECIO * CANTIDAD`; con `explicito = 1`, `CLIENTE_PRECIO` igual en todas las líneas del carrito |
| `CLIENTE_PRECIO_PRODUCTO` | Para un `CT`, `'0'`, nulo o un cliente con nivel nulo, da PRECIO1, nunca PRECIO4 |

### 8.3 Manual de extremo a extremo (Q-03 y Q-04)

1. Con cada política:
   - comparar la tarjeta, el detalle y la vista rápida con el carrito, el comprobante de WhatsApp y el resumen del checkout (invitado, nivel 3 y nivel 4);
   - deben ser idénticos e iguales a 8.2.
2. HU-04: como invitado, 2 × Camiseta X a 590; iniciar sesión como nivel 3; antes de 2 s se ven 440 y 880, con el mismo `CT` y las mismas líneas.
3. HU-05:
   - cerrar sesión → 590, mismo `CT`;
   - borrar las dos cookies de sesión → aviso y 590;
   - volver a iniciar sesión → 440.
4. Con `JWT_EXP_MINUTES = 2` y el refresh vigente, esperar 3 min y modificar el carrito. Debe seguir en 440 sin aviso (renovación silenciosa).
5. HU-07 y HU-10: pago con tarjeta y contra entrega como nivel 3.
   - El monto de la pasarela y el pedido son 880 más el envío.
   - Con la sesión caducada antes de "Pagar": no se cobra, aparece el mensaje y se conserva el formulario.
   - Cambiar la política en el admin con el resumen abierto: aparece `PRECIO_CAMBIADO` y hay que confirmar.
6. HU-09:
   - compartir como nivel 3 → 440;
   - editar sin cambios y reenviar → sin cambios;
   - reenviar desde `/c/` como nivel 4 → 400;
   - abrir el enlace como invitado sin reenviar → el pedido conserva 440.
7. HU-13: cambiar la política con carritos abiertos; al abrirlos, se ven los precios nuevos sin hacer ninguna operación. Los pedidos ya registrados no cambian.

## 9. Riesgos y consecuencias

**Positivas**
- `[Seguro]` El precio cobrado deja de depender de cualquier dato del navegador. Desaparece el cobro de PRECIO1 a los clientes de nivel 2 a 4 y el cobro por un nivel indicado en el body.
- `[Seguro]` Una sola definición de nivel, de oferta web y de política en el servidor. El frontend deja de calcular precios (cuatro implementaciones divergentes se eliminan).
- `[Seguro]` Se corrige el PRECIO4 de los clientes sin nivel en el catálogo (C-6).
- `[Seguro]` `CLIENTE_PRECIO` permite auditar M-1, M-2 y M-4 con SQL.
- `[Probable]` Menos llamadas desde el navegador: desaparecen las búsquedas de nivel y de detalle por línea para reajustar precios.

**Negativas y riesgos**

| ID | Riesgo | Certeza | Mitigación |
|---|---|---|---|
| R-1 | **Cambio de comportamiento acordado (S-09):** con `MIN` por defecto, los clientes de nivel 2 a 4 pagan la oferta cuando es menor que su nivel; hoy el carrito aplica `MAX` | `[Seguro]` | Aceptado por el dueño. Comunicarlo a ventas. |
| R-2 | **Cambio de comportamiento:** un invitado que paga indicando el correo o el código de un cliente con nivel deja de recibir ese nivel (hoy lo recibía en Azul y delivery) | `[Seguro]` | Es lo que pide R-5. El checkout muestra PRECIO1 y el guardián mantiene la coherencia. Comunicarlo a los asesores. |
| R-3 | SA-1 (`PAGINA = 1`) deja sin oferta en el carrito las ofertas con `PAGINA = 0` que hoy aplicaba el servidor y mostraba el detalle | `[Probable]` | V-1. Si el dueño lo rechaza, se cambia solo `TIENDA_OFERTAS_VIGENTES_WEB`. |
| R-4 | Desfase de hasta unos 7 min de la tarjeta tras un cambio de política (SA-8) | `[Seguro]` | El guardián D-7 impide cobrar un precio distinto del mostrado. V-2: opcionalmente, purgar el caché del proxy. |
| R-5 | El espejo C#/SQL de la fórmula de la política diverge en el futuro | `[Probable]` | Tabla de verdad idéntica en MSTest y en Q-01, y un comentario cruzado en ambos archivos. |
| R-6 | El access token caduca cada 30 min y el proxy no lo renueva. Sin SA-9, el carrito bajaría a PRECIO1 en silencio | `[Seguro]` | Renovación y reintento únicos (D-6). Q-04, paso 4. |
| R-7 | La tienda MVC antigua pierde el precio de nivel (C-8) | `[Probable]` | Aceptado por la spec. Si sigue en uso, un ADR para emitir el JWT también en el MVC. |
| R-8 | La conservación del `CT` al cerrar sesión expone el contenido del carrito en un dispositivo compartido (deshace H-D del ADR 012) | `[Probable]` | Lo decide S-05. El carrito no contiene datos personales y el precio vuelve a PRECIO1. |
| R-9 | Ventana entre el despliegue del SQL y el del backend | `[Seguro]` | El SP mantiene el modo heredado (`explicito = 0` y `@POLITICA` nulo = `MAX`), que da el mismo resultado que hoy. |
| R-10 | Una consulta más por petición del catálogo para las ofertas web | `[Probable]` | Cacheada 60 s. Es una sola consulta de una tabla pequeña. |
| R-11 | Oráculo y manipulación del recálculo sin token (C-2) | `[Seguro]` | Impacto acotado (sección 6). Se cierra en el ADR de endurecimiento. |
| R-12 | C-5: un cliente puede pagar menos en Azul enviando un `TOTAL` menor | `[Seguro]` | Fuera de alcance. Se recomienda un Fix prioritario. |
| R-13 | Regresiones en `CartCheckoutView.tsx`, `cart-store.ts` y `auth-store.ts`, archivos grandes con cambios del ADR 012 aún sin commit | `[Probable]` | Cambios acotados a las funciones citadas; suites del ADR 011 y del ADR 012 en verde (Q-02). |

## 10. Despliegue

1. Requisito previo (P-05): `2026-10-25_precio_cliente_tienda_invitado_precio1.sql` y las migraciones del ADR 012 aplicadas en producción. Guardar el `sp_helptext` de producción de `TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB`, `TIENDA_CARRITO_CLIENTE_TIENDA` y `CLIENTE_PRECIO_PRODUCTO`.
2. SQL: migración `2026-10-26_…`. Es segura con el C# y el JS actuales (R-9).
3. Backend (B-02..B-08). Desde aquí, el precio sale del JWT y se aplica la política `MIN`.
4. Frontend (F-01..F-06). Sin `PRECIO_FINAL`, el respaldo de los resolutores mantiene el comportamiento anterior. Por eso el orden backend → frontend no rompe nada.
5. Con la confirmación del dueño y fuera de horario: `2026-10-27_recalculo_inicial_politica_ofertas.sql`. Avisar a ventas y asesores (R-1 y R-2).
6. Q-04 y Q-05 en producción; auditoría diaria de M-1 y M-4 durante 14 días.
7. **Rollback:** primero el frontend (opcional, es compatible); después el backend; después el `rollback_2026-10-27` si hace falta restaurar los precios; y por último el `rollback_2026-10-26`.

ADR listo para aprobación del dueño

---
Proyecto: [[KOC]]
