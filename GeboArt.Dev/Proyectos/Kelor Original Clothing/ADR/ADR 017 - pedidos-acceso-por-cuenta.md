---
tags: [kelor, adr]
tipo: adr
proyecto: "Kelor Original Clothing"
estado: aprobado
fecha: 2026-11-02
---

# ADR 017: pedidos y estado de pago con acceso por cuenta (resto del C-2)

- Fecha: 2026-11-02.
- Estado: **propuesto**, pendiente de aprobación del dueño.
- Spec (aprobada 2026-11-02, decisiones P-01 a P-10): [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - pedidos-acceso-por-cuenta|Spec - pedidos-acceso-por-cuenta]].
- Proyecto: [[KOC]]
- Relacionados: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 011 - carrito-checkout-whatsapp|ADR 011]] (token del enlace `/c/`), [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 012 - carrito-compartido-flag-volumen-y-token|ADR 012]] (C-2, token solo en el body), [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 014 - externalizar-secretos-backend|ADR 014]] (secretos), [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 016 - identidad-cliente-por-codigo-telefono|ADR 016]] (CODIGO = teléfono), [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - control de acceso por cuenta en carrito|Aprendizaje - control de acceso por cuenta en carrito]].
- Repos afectados: `backend/` y `frontend/`. **`DataBaseMs/` no cambia** (sección 5).
- Regla de esta nota: solo nombres de claves de configuración, nunca valores.

**Diagnóstico.** `[Seguro]` La identidad ya existe y es fiable en el backend: `PricingClientResolver.Resolve(Request)` devuelve el `sub` del JWT access validado (cookie `kelor_at_v1` o Bearer), y el BFF y el proxy `/api/legacy` reenvían la cookie al MVC. Lo que falta es usarla en las 9 consultas de lectura (E-1 a E-8 de la spec y `TIENDA_BONOS_CLIENTE_BUSCAR_WEB`), igual que `CartAccountGuard` ya hace en las mutaciones. La solución más simple que cumple la spec tiene cuatro piezas:
1. Una política pura de propiedad (`PedidoAccesoPolicy`) que compara la clave de cuenta del `sub` con la del request **y** con la de cada fila ya resuelta.
2. Una credencial de estado de pago **sin estado en BD**: HMAC ligado al `OrderNumber`, 60 minutos, emitida en `AZUL_PAGO_PREPARAR_WEB` y guardada por el BFF en una cookie `HttpOnly`.
3. Para los pedidos de "Continuar por WhatsApp", **la credencial ya existe**: el token HMAC del enlace `/c/` (ADR 011). Se le añaden caducidad, alcance mínimo y límite de intentos; no se crea otra.
4. Un limitador de intentos en memoria del proceso IIS, con la IP real del cliente acreditada por el BFF mediante un secreto compartido.

---

## 0. Hallazgos nuevos respecto a la spec (2026-11-02, solo lectura)

| ID | Hallazgo | Evidencia | Certeza | Tratamiento |
|---|---|---|---|---|
| H-01 | La ruta BFF `app/api/payments/azul/status` **no la usa ninguna pantalla**: `paymentsApi.consultarEstadoPagoAzul` (`src/services/api.ts` L1246) no tiene llamadores. Hoy el retorno de Azul usa `payments/azul/confirm` y, si vence el tiempo, `tiendaApi.fetchOrdenesCliente` (E-3) con el `CLIENTE_ID` local (`CartCheckoutView.tsx` L7449-7496). | grep en `frontend/` | `[Seguro]` | HU-04 exige que la página de retorno use `status` sin sesión (F-04). |
| H-02 | La respuesta de `AZUL_PAGO_CONFIRMAR_WEB` incluye `paymentReceipt` con `clientId`, `destination` e `items` (L8259-8284, y L6293-6305 en la rama "ya confirmado"), y `diagnostic = diagnostic` **sin condición** (L8285) con `paymentReceiptDireccionRaw` (L8219). El BFF `confirm` lo reenvía tal cual al navegador (`confirm/route.ts` L271-292). Basta tener los parámetros de retorno de Azul (con `AuthHash`). | `CarritoController.cs`, `confirm/route.ts` | `[Seguro]` | El backend `confirm` está fuera de alcance (spec §5). El BFF recorta la respuesta sin sesión propietaria (F-03). Riesgo residual R-03 y pregunta Q-04. |
| H-03 | `tiendaApi.validarCuponCliente` envía `CODIGO`, `CLIENTE` y `FECHA` en la **query string** (`apiRequest` con `params`, `api.ts` L1551-1559; `http-client.ts` L69-84 monta los `params` en la URL). | código | `[Seguro]` | Pasa al body (F-06). |
| H-04 | `TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB` solo acepta códigos `^CT\d{7,18}$` (`SharedCartReplaceValidator.EsCodigoCarritoValido`); con un código de cuenta responde la vacía histórica. Sin token y sin contacto devuelve `codigoPedido` y `estado` del vínculo (L408-434). | `CarritoController.cs` L363-435 | `[Seguro]` | Sin token deja de devolver `codigoPedido` y `estado` (sección 3.3). |
| H-05 | El token del enlace de WhatsApp es `HMAC-SHA256(WHATSAPP_SHARED_CART_TOKEN_SECRET o JWT_SECRET, CODIGO_CARRITO)`: 43 caracteres base64url (largo) o sus 16 primeros (corto, 96 bits, el que va en el enlace del correo, `ClienteController.cs` L3565-3576). Es determinista, **no caduca**, no tiene límite de intentos y con token válido devuelve `contacto` (nombre, correo, celular, dirección) aunque el pedido ya esté procesado. | `CarritoController.cs` L140-197 y L340-359; `CN_SecretoCarritoCompartido.cs` | `[Seguro]` | Sección 3.3. |
| H-06 | `frontend/app/api/account/orders/[orderCode]/receipt/route.ts` y `fetchPedidoDestinoFallback` de `account/orders/route.ts` llaman a `${LEGACY_MVC_BASE_URL}/Pedidos/PEDIDOS_PEDIDO_BUSCAR_WEB`. La tienda **no tiene** `PedidosController` (solo lo tiene el admin, protegido por `BaseController`). Además, `receipt` no comprueba la propiedad (comentario L95-97). | `CapaPresentacionTienda/Controllers` (9 controladores) | `[Probable]` (devuelve 404 y la evidencia de entrega no se muestra) | Fuera de alcance: no expone datos hoy. Se propone anotarlo en Pendientes. |
| H-07 | `AccesoController.TryValidateJwtToken` acepta cualquier `token_use` si `expectedTokenUse` llega vacío. Los 4 llamadores actuales pasan el tipo. | L541-661 y grep | `[Seguro]` | Motivo para **no** firmar la credencial de pago como JWT (alternativa A-04). |
| H-08 | El backend no tiene ningún limitador de intentos; el único está en el BFF (`src/server/rate-limit.ts`). | grep `RateLimit|Limitador` en `backend/` | `[Seguro]` | Sección 3.4. |

---

## 1. Contexto

### 1.1 Historias cubiertas

| HU | Cobertura |
|---|---|
| HU-01, HU-02, HU-03 | `PedidoAccesoPolicy` en E-1 a E-5 (secciones 3.1 y 4.2). |
| HU-04, HU-05, HU-06 | Credencial de estado de pago y nuevo `AZUL_PAGO_ESTADO_WEB` (3.2, 4.3). BFF `prepare`, `status` y `confirm` (F-01 a F-04). |
| HU-07 | E-6 con `CartAccountGuard`; los carritos `CT…` siguen legibles (P-06). |
| HU-08 | E-7 con cliente efectivo = `sub` o invitado (3.1.4). |
| HU-09 (reinterpretada por P-04) | Solo pedidos de "Continuar por WhatsApp", con el token del enlace, caducidad, alcance mínimo y 5 intentos fallidos en 15 min (3.3). |
| HU-10 | Inventario (sección 6). |
| HU-11 | Impacto en la tienda MVC (sección 6.2). |
| HU-12 | Denegación canónica, sin códigos en la query y registro (3.5). |
| P-09 | `TIENDA_BONOS_CLIENTE_BUSCAR_WEB` (3.1.5). |
| HU-13 | Won't (P-07). |

### 1.2 Cómo se crean y se consultan hoy los pedidos de "Continuar por WhatsApp"

`[Seguro]`, por lectura del código:
1. **Creación.** El checkout con `checkoutChannel === "WHATSAPP"` llama a `Cliente/CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`. Este crea o reutiliza la ficha (ADR 016), un carrito compartido `CT<YY>#####` y una fila en `APP_CLIENTE_WHATSAPP_CONTACTO` (`ACTIVO`, `FECHA_REGISTRO`). Devuelve `CODIGO_CARRITO`, `TOKEN_CARRITO` y `TOKEN_CARRITO_CORTO` (`ClienteController.cs` L2604-2613) y envía el correo con el enlace `/{locale}/carrito?APRO=<CT…>&t=<token corto>` (L3565-3576).
2. **Pedido.** El asesor convierte el carrito en un pedido administrativo `P…`, enlazado por `PEDIDOS_CARRITO_VINCULO` (`PEDIDOS_CARRITO_VINCULO_BUSCAR_POR_CARRITO_WEB`).
3. **Consulta sin sesión.** El comprobante (`kelor_wa_receipt_v1`, sessionStorage) y el enlace `/c/` llaman a `TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB` (POST, token en el body, ADR 012) para saber si sigue editable o ya tiene pedido (`CartCheckoutView.tsx` L2598, L2740, L6222). La edición reenvía con `TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB` (token obligatorio).
4. Las líneas del carrito `CT…` se leen con `TIENDA_CARRITO_CLIENTE_TIENDA` solo con el código: es el riesgo residual aceptado en P-06.

Conclusión: el único canal sin sesión que necesita un pedido de WhatsApp es `ESTADO` (y `REEMPLAZAR` para editar). Ningún pedido de WhatsApp se consulta hoy por E-1/E-2 sin sesión `[Seguro]` (grep de llamadores).

### 1.3 Restricciones

- El stack no cambia: ASP.NET MVC net472 en IIS (site4now) y Next.js BFF.
- Secretos según ADR 014: archivo externo `appSettings file=`, leídos con `SecretosConfig`; sin valores de respaldo en el código.
- Solo la rama `development` y staging (DA-08 del ADR 014). Producción va en una autorización aparte.
- El dueño aplica las migraciones; esta feature no tiene ninguna.

---

## 2. Opciones consideradas (resumen; detalle en la sección 8)

| Tema | Opción elegida | Opciones descartadas |
|---|---|---|
| Propiedad del pedido | Política pura sobre `sub` del JWT, comprobada sobre el request y sobre cada fila resuelta | Solo en el BFF (estado actual, se salta); usar siempre `sub` ignorando el request |
| Credencial de pago | HMAC sin estado ligado al `OrderNumber`, cookie `HttpOnly` del BFF | Columna con hash en `APP_PAGO_INTENT_WEB`; JWT con `token_use`; parámetro en la URL de retorno |
| Credencial de WhatsApp | Reutilizar el token del enlace, con caducidad, alcance mínimo y límite | Token aleatorio nuevo en BD; segundo factor teléfono o correo (descartado por P-04) |
| Estado del limitador | Memoria del proceso (`ConcurrentDictionary`) | Tabla SQL; `HttpRuntime.Cache` |
| IP del limitador | IP declarada por el BFF con secreto compartido; si no, IP de la conexión | Solo IP de la conexión (el BFF comparte IP); bloqueo por código |

---

## 3. Decisión

### 3.1 Consultas de pedidos con sesión obligatoria (E-1 a E-7 y bonos)

#### 3.1.1 Política pura `CapaNegocio/PedidoAccesoPolicy.cs`

```csharp
// Contrato ilustrativo
public static class PedidoAccesoPolicy
{
    // Igual que normalizeAccountClientKey del BFF: dígitos si hay 6 o más; si no, MAYÚSCULAS con trim.
    // Un código de invitado ^CT\d{4,}$ devuelve "" (nunca es una cuenta).
    public static string ClaveCuenta(string clienteId);

    // true solo si sub no está vacío y ClaveCuenta(clienteIdFila) == ClaveCuenta(sub).
    public static bool EsPropietario(string clienteIdFila, string sessionSub);

    // Listados: SinSesion | Ajeno (el CLIENTE_ID del request no resuelve al sub) | Permitido.
    public static DecisionListado EvaluarListado(string clienteIdRequest, string sessionSub);
}
```

- `[Seguro]` La clave reproduce `normalizeAccountClientKey` (`frontend/src/server/account-client-bff.ts` L24-30), que es la que usa "Mis pedidos" para generar sus candidatos. Así, las variantes de formato que hoy envía el BFF (código, solo dígitos, cookie con la misma clave) siguen funcionando (HU-01, escenario 4).
- Se aplica **dos veces** (aprendizaje de C-2, "validar después de resolver"): sobre el `CLIENTE_ID` del request antes de consultar, y sobre el `CLIENTE_ID` de **cada fila** devuelta por el SP. Las filas que no pasan se descartan.
- `CartAccountGuard` no se reutiliza tal cual: permite los códigos `CT…`, y por P-04 un pedido de invitado no se consulta por estas vías.

#### 3.1.2 Listados por cliente: E-3, E-4 y E-5

`TIENDA_ORDEN_PEDIDO_CONSULTA_WEB`, `PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB` y `TIENDA_MIS_PEDIDOS_RESUMEN_WEB`:
1. Solo `[HttpPost]`. E-5 deja de aceptar GET (la única llamada GET del frontend, `tiendaApi.fetchMisPedidosResumen`, no tiene llamadores y es POST).
2. Si la query string trae un identificador (3.5.2) → denegación canónica.
3. `EvaluarListado`: `SinSesion` o `Ajeno` → denegación canónica `SESION_REQUERIDA`.
4. `Permitido` → se llama al SP con el `CLIENTE_ID` del request (como hoy) y se filtran las filas con `EsPropietario(fila.CLIENTE_ID, sub)`.
5. La forma de la respuesta con datos no cambia.

#### 3.1.3 Pedido por código: E-1 y E-2

`TIENDA_ORDEN_PEDIDO_BUSCAR_WEB` y `TIENDA_ORDEN_PEDIDO_PRODUCTOS_CONSULTAR_WEB`:
1. Solo `[HttpPost]` (E-2 deja de aceptar GET). Se eliminan las lecturas `Request["codigo"|"orden"]` de E-2: solo `CODIGO` del body.
2. Query string con identificador, o sin sesión → denegación canónica. **La sesión se comprueba antes de buscar**, así que sin sesión no hay oráculo de existencia.
3. Con sesión se resuelve el **propietario** antes de devolver nada (`ResolverPropietarioPedido(codigo)`, privado en `TiendaController`):
   - código de orden de tienda (`OR…`): `CLIENTE_ID` de `CN_Tienda_Orden.TIENDA_ORDEN_PEDIDO_BUSCAR_WEB`;
   - si no aparece, pedido administrativo (`P…`): `CLIENTE_ID` de `CN_Pedidos.PEDIDOS_PEDIDO_BUSCAR_WEB`. backend-dev confirma en el SP que esa columna es el código del cliente y no su nombre (`Pedidos` tiene `CLIENTE_ID` y `CLIENTE`).
4. Si no hay propietario o `!EsPropietario` → `{ data: [] }`, **idéntica** a la de un código inexistente (HU-02, escenario 2).
5. Si es propietario, E-1 devuelve sus filas (filtradas otra vez por fila) y E-2 sigue su cadena actual de búsqueda (orden de tienda → orden del carrito del pedido → `PEDIDOS_CARRITO_CONSULTA_WEB`), **siempre a partir del pedido ya autorizado**. Nunca se busca con un código distinto que no se haya autorizado antes.
6. `[Probable]` La diferencia de tiempo entre "ajeno" (una búsqueda más) e "inexistente" es de una consulta indexada y no se considera un oráculo práctico. Ver R-08.

#### 3.1.4 Catálogo: E-7 (`TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`, HU-08 y P-10)

- Sigue aceptando GET (lo cachea el proxy con ETag; ADR 013 V-2).
- Cliente efectivo: si el `CLIENTE_ID` del request no está vacío ni es `"0"` y `!PedidoAccesoPolicy.EsPropietario(CLIENTE_ID, sub)`, se usa `"0"`. Con eso entra en la rama `esAnonimo` y usa **la misma clave de la caché anónima** (HU-08, escenario 3). No hay error.
- Con la sesión de esa cuenta, nada cambia.
- `[Probable]` El proxy marca este endpoint con `public, max-age=0, must-revalidate` y ETag por contenido: cada petición se revalida contra el origen con las cookies del solicitante, así que el CDN no sirve precios de nivel a un anónimo.

#### 3.1.5 Cupones: `TIENDA_BONOS_CLIENTE_BUSCAR_WEB` (P-09)

- `[Seguro]` El SP devuelve, para el cliente indicado, si ya usó el cupón (`USADO`, `FECHA_CLIENTE`) y solo lo encuentra si coincide su nivel de precio (`C.PRECIO`). Es un oráculo de uso y de nivel por teléfono.
- Decisión: solo POST con body; query con identificador → denegación canónica; si `CLIENTE` es de una cuenta (`ClaveCuenta(CLIENTE) != ""`) y `!EsPropietario(CLIENTE, sub)` → denegación canónica `SESION_REQUERIDA`.
- Vacío, `"0"` o `CT…`: el comportamiento actual (el SP no encuentra la ficha y el cupón no aplica).

#### 3.1.6 Pedido temporal: E-6 (`TIENDA_PEDIDO_TEMPORAL_BUSCAR_WEB`, HU-07 y P-06)

- Solo POST; query con identificador → denegación canónica.
- `DenyCartAccount(sub, CLIENTE_ID)` (el `CartAccountGuard` existente): una cuenta exige su sesión; los `CT…` siguen permitidos (P-06).
- Además, filtro por fila con `CartAccountGuard.Allows(fila.CLIENTE_ID, sub)`.
- `[Seguro]` Ningún componente Next llama a E-6. Los usos internos (`CarritoController` L6316 y L6328) van por `CN_Tienda_Orden` y no cambian.

### 3.2 Estado de pago Azul: credencial de corta duración (HU-04, HU-05, HU-06; P-01, P-02, P-03, P-05)

#### 3.2.1 Credencial `CREDENCIAL_ESTADO`

| Aspecto | Decisión |
|---|---|
| Emisión | En `AZUL_PAGO_PREPARAR_WEB`, solo después de guardar el intento (`APP_PAGO_INTENT_WEB_GUARDAR` y sus ítems), y solo en la respuesta de éxito: `data.control.CREDENCIAL_ESTADO`. |
| Formato | `v1.<exp>.<firma>`: `exp` en segundos Unix (10 dígitos) y `firma` en base64url sin relleno (43 caracteres). Regex: `^v1\.\d{10}\.[A-Za-z0-9_-]{43}$`. Unos 57 caracteres. |
| Firma | `HMAC-SHA256(K, "kelor:pago-estado:v1|" + ORDER_NUMBER + "|" + exp)`. Va ligada al intento por su clave primaria (`ORDER_NUMBER`). |
| Clave `K` | `PAGO_ESTADO_TOKEN_SECRET` (dedicada, de 32 caracteres o más, en el archivo externo de ADR 014). Si falta: `HMAC-SHA256(JWT_SECRET, "kelor:pago-estado:v1")` como clave derivada, con el mismo patrón que `CN_SecretoCarritoCompartido`. Si faltan las dos, falla cerrado: no se emite credencial y el pago sigue sin ella. |
| Imprevisibilidad | 256 bits de HMAC con clave del servidor. Sin `K` no se puede calcular, aunque se conozcan el `OrderNumber` y la hora. |
| Caducidad | `exp = ahora + 3600 s` (P-02). Se rechaza si `exp <= ahora` o si `exp > ahora + 3600 + 60`. |
| Validación | Formato → `exp` → recálculo → comparación en **tiempo constante**. Si el `OrderNumber` no existe, se calcula igual (mismo coste). |
| Revocación | Individual: no hace falta (60 minutos). Global: rotar `PAGO_ESTADO_TOKEN_SECRET` invalida todas las credenciales vigentes. |
| Alcance | Solo `AZUL_PAGO_ESTADO_WEB`, y solo el estado de ese `OrderNumber`. No vale en ningún otro endpoint ni sustituye a la sesión. |
| Transporte | Backend → BFF `prepare` (body de la respuesta). El BFF la **quita** del JSON que entrega al navegador y la guarda en la cookie `kelor_pago_estado`: `HttpOnly; Secure; SameSite=Lax; Path=/api/payments/azul; Max-Age=3600`. BFF `status` → backend: campo `CREDENCIAL_ESTADO` del body JSON. **Nunca en la URL**: ni en la de ida a Azul ni en la de vuelta (que solo lleva `?o=`). |
| Varios intentos | Cada `prepare` sobrescribe la cookie. Un intento anterior queda consultable solo con sesión. |

`SameSite=Lax` en lugar de `Strict`: `[Probable]` la petición `status` es un `fetch` del mismo sitio después de una navegación entrante desde Azul; `Lax` evita depender de cómo cada navegador clasifica esa cadena y sigue bloqueando los POST de otros sitios.

#### 3.2.2 Autorización en `AZUL_PAGO_ESTADO_WEB` (función pura `EstadoPagoPolicy.Resolver`)

Orden de evaluación:
1. IP bloqueada por el limitador (`ESTADO_PAGO`) → `LIMITE_INTENTOS`.
2. Query string con `OrderNumber` o `CREDENCIAL_ESTADO`, u `OrderNumber` fuera de `^\d{15}$` → `NO_DISPONIBLE` (cuenta como fallo).
3. Se busca el intento **solo por `ORDER_NUMBER`**. Ya no se busca por `CustomOrderId`, ni se usa `IDEMPOTENCY_KEY`, `CLIENTE_ID` ni la cookie `CLIENTE_ID` del request.
4. **Alcance `CUENTA`**: hay intento, hay sesión y `PedidoAccesoPolicy.EsPropietario(intento.CLIENTE_ID, sub)`.
5. **Alcance `CREDENCIAL`**: si no, credencial válida para ese `OrderNumber` y hay intento.
6. En otro caso → `NO_DISPONIBLE`, idéntica a la de un número inexistente; cuenta como fallo para el limitador (HU-05, escenarios 2, 4 y 5; HU-06, escenario 2).

Estado normalizado (HU-04): `CONFIRMADO` si `ESTADO = CONFIRMED` o hay materialización; `PENDIENTE` si `PREPARED`; `NO_CONFIRMADO` en el resto. backend-dev enumera los valores que escriben `confirm` y `_PRUEBA` y los mapea en la política. La clave de idempotencia y el vínculo del carrito para detectar la materialización salen **solo del intento**.

#### 3.2.3 Comprobante (HU-06)

- El backend nunca devuelve el comprobante en `ESTADO`.
- El BFF `status` solo lo hidrata (E-1 y E-2, que ahora comprueban la propiedad con la cookie reenviada) si `alcance === "CUENTA"`.
- Con `CREDENCIAL`, el BFF devuelve solo `estado` y `codigoPedido`, sin importe (P-03).

### 3.3 Pedidos de "Continuar por WhatsApp": la credencial del enlace (P-04, HU-09 reinterpretada)

**Decisión: se reutiliza el token HMAC del enlace (H-05) como única credencial sin sesión para estos pedidos, y se endurece.** No se crea un token nuevo, porque los enlaces ya enviados por correo y WhatsApp tienen que seguir funcionando.

| Aspecto | Decisión |
|---|---|
| Formato | Sin cambios: largo (43 caracteres) o corto (16 caracteres, 96 bits), `[A-Za-z0-9_-]`. |
| Firma | Sin cambios: `HMAC-SHA256(WHATSAPP_SHARED_CART_TOKEN_SECRET o JWT_SECRET, CODIGO_CARRITO)`. No contiene ni exige el teléfono. |
| Imprevisibilidad | `[Seguro]` 96 bits como mínimo. Con 5 fallos por IP en 15 minutos, la búsqueda por fuerza bruta no es viable. |
| Caducidad (nueva) | El token solo es válido si existe el contacto de WhatsApp, su `ACTIVO = 1` y `ahora <= FECHA_REGISTRO + WHATSAPP_ENLACE_VIGENCIA_DIAS`. Es un parámetro no secreto (`APP_TIENDA_PARAMETRO` o `web.config`); valor por defecto 30 días, rango 1 a 90 (Q-02). Si caduca → `TOKEN_INVALIDO` canónico: la vista "enlace no válido" ya existe. |
| Revocación | Global: rotar `WHATSAPP_SHARED_CART_TOKEN_SECRET` (todos los enlaces mueren). Por carrito: `[Probable]` desactivar el contacto (`ACTIVO = 0`). Una revocación individual con interfaz en el admin queda para otra iteración (admin fuera de alcance). |
| Alcance mínimo | Solo `ESTADO` y `REEMPLAZAR` del carrito compartido. Con el pedido **ya procesado** (hay vínculo), `ESTADO` devuelve `codigoPedido` y `estado` con `contacto: null`: los datos personales solo hacen falta para editar. Con el carrito editable, `contacto` como hoy (lo necesita la edición, ADR 011). No da acceso a E-1 a E-8. |
| Sin token | Rama `SinToken` (código `CT…` sin contacto, carrito de invitado): devuelve solo `disponible`, con `codigoPedido` y `estado` vacíos (H-04). Se mantiene el oráculo de 1 bit ya registrado (ADR 012, R-6) y P-06. |
| Límite de intentos | Política `CONSULTA_WHATSAPP`: 5 fallos en 15 minutos **por IP** → bloqueo de 15 minutos de `ESTADO` (con token) y de `REEMPLAZAR` para esa IP, en el backend (P-05). Cuenta como fallo: token enviado e inválido o caducado, o formato inválido con token. |
| Por código | No se bloquea un código: los `CT…` son secuenciales, y 5 intentos fallidos por código permitirían a cualquiera dejar sin enlace a todos los clientes. Los fallos por código se **registran** (3.5.3) para detectar ataques distribuidos. Ver Q-01. |
| Transporte | Igual que en ADR 012: solo en el body de un POST; un `TOKEN` en la query → `TOKEN_INVALIDO`. El enlace del correo lleva el token en la URL por necesidad (ADR 012, 3.2.8), y el frontend lo retira de la barra de direcciones. |

Durante el bloqueo, `ESTADO` responde con la forma canónica de ADR 012 y `estado: "LIMITE_INTENTOS"` (sin código de pedido ni contacto) y `REEMPLAZAR` con `motivo: "LIMITE_INTENTOS"`. Ninguna de las dos revela si el código existe.

### 3.4 Límite de intentos en el backend (IIS, net472)

- **Componente puro** `CapaNegocio/Limites/LimitadorIntentos.cs`, con reloj (`Func<DateTime>`) y almacén inyectables. Operaciones: `EstaBloqueado(politica, clave)`, `RegistrarFallo(politica, clave)` y `ReintentarEnSegundos`. Ventana fija por clave: al alcanzar el máximo se fija `BloqueadoHasta`.
- **Políticas**:

| Política | Máximo de fallos | Ventana | Bloqueo | Endpoints |
|---|---|---|---|---|
| `ESTADO_PAGO` | 20 | 10 min | 10 min | `AZUL_PAGO_ESTADO_WEB` |
| `CONSULTA_WHATSAPP` | 5 | 15 min | 15 min | `TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB` (con token) y `…_REEMPLAZAR_WEB` |

- **Dónde se guarda el estado**: `AlmacenIntentosMemoria`, un `ConcurrentDictionary<string, Entrada>` estático del proceso del pool de IIS.
  - Limpieza oportunista de entradas caducadas cada 1.000 escrituras y tope de 50.000 claves (si se llena, se expulsan primero las caducadas y después las más antiguas).
  - No usa `HttpRuntime.Cache`, para que `CACHE_PURGAR_WEB` (`clave=todo`) no borre los contadores.
  - `[Seguro]` Un reciclaje del pool reinicia los contadores, y con varios procesos (web garden) cada uno cuenta por separado. `[Probable]` site4now usa un solo proceso por sitio; backend-dev lo comprueba (R-05).
- **Clave = IP del cliente** (`IpClienteResolver`):
  1. Si la petición trae `X-Kelor-Bff-Clave` igual (en tiempo constante) a `BFF_CONFIANZA_SECRET`, se usa `X-Kelor-Cliente-Ip`, que debe ser una IPv4 o IPv6 válida.
  2. Si no, y está configurado `RATE_LIMIT_IP_HEADER` (por ejemplo `CF-Connecting-IP`, solo si el backend está detrás de Cloudflare; Q-06), se usa esa cabecera.
  3. Si no, `Request.UserHostAddress`.
  - La clave guardada es `HMAC(BFF_CONFIANZA_SECRET o K, ip)`, truncada a 16 bytes. No se guardan IPs en claro.
  - Sin el secreto de confianza, todo el tráfico del BFF compartiría una sola IP y un ataque bloquearía a todos los clientes. Por eso `BFF_CONFIANZA_SECRET` es obligatorio antes del despliegue del backend (sección 7), y el backend registra un aviso si recibe `X-Kelor-Cliente-Ip` sin clave válida.
- **Frontend**: el BFF conserva su propio límite (defensa en profundidad) y añade las dos cabeceras en **todas** las llamadas al MVC desde `src/server/legacy-upstream.ts` (F-05). La lista blanca de cabeceras del proxy (`pickRequestHeaders`) impide que un navegador las inyecte.

### 3.5 Denegaciones uniformes, sin códigos en la URL y con registro (HU-12)

#### 3.5.1 Denegación canónica

Forma única (la de `DenyCartAccount`) para E-1 a E-8 y bonos:

```json
{ "respuesta": false, "codigo": "<CODIGO>", "mensaje": "<texto fijo>", "data": [], "cantidad": 0 }
```

| `codigo` | Uso | `mensaje` |
|---|---|---|
| `SESION_REQUERIDA` | E-1 a E-7 y bonos, sin sesión o con identificador ajeno | `CheckoutPriceGuard.MensajeSesionRequerida` (existente) |
| `NO_DISPONIBLE` | E-8 sin sesión propietaria ni credencial válida, o inexistente | "Estado de pago no disponible." |
| `LIMITE_INTENTOS` | E-8 bloqueado | "Demasiados intentos. Inténtalo más tarde." Añade `reintentarEnSegundos`. |

Se implementa una sola vez en `CapaPresentacionTienda/Infrastructure/DenegacionCanonica.cs`, que usan `TiendaController` y `CarritoController`. Los dos `DenyCartAccount` existentes delegan en ella, sin cambiar su forma.

#### 3.5.2 Identificadores en la query string

`ConsultaSegura.TieneIdentificadorEnQuery(Request)` → `true` si `Request.QueryString` contiene cualquiera de estos nombres, sin distinguir mayúsculas: `CODIGO`, `orden`, `CLIENTE_ID`, `clienteId`, `CLIENTE`, `OrderNumber`, `CustomOrderId`, `IDEMPOTENCY_KEY`, `CREDENCIAL_ESTADO` o `TOKEN`. Se aplica en E-1 a E-6, en E-8 y en bonos. E-7 (catálogo) queda fuera: no es una consulta de pedidos y su `CLIENTE_ID` ya no da acceso (3.1.4).

#### 3.5.3 Registro

`RegistroAcceso.Denegado(endpoint, motivo, ipClave)` → `Trace.TraceWarning("[Acceso] denegado endpoint={0} motivo={1} ip={2}")`.
- Motivos: `SIN_SESION`, `AJENO`, `QUERY`, `CREDENCIAL_INVALIDA`, `CREDENCIAL_CADUCADA`, `LIMITE`, `TOKEN_WA_INVALIDO` o `TOKEN_WA_CADUCADO`.
- `ip` es la clave HMAC truncada (8 bytes en hexadecimal), con la que se pueden correlacionar intentos sin guardar la IP.
- Para WhatsApp se añade `codigoHash` (HMAC truncado del código), sin el código en claro.
- Nunca se registran `CLIENTE_ID`, teléfono, código de pedido completo, credencial ni token.
- `[Probable]` `Trace` solo deja rastro si hay un *listener* configurado (ya está en Pendientes). backend-dev lo comprueba en staging (Q-07).

---

## 4. Contratos

### 4.1 Resumen de endpoints afectados (backend, `CapaPresentacionTienda`)

| # | Endpoint | Método | Entrada (body JSON) | Autorización | Respuesta con acceso | Denegación |
|---|---|---|---|---|---|---|
| E-1 | `Tienda/TIENDA_ORDEN_PEDIDO_BUSCAR_WEB` | POST | `CODIGO` | Sesión y propietario de la orden | `{ data: [Tienda_Orden] }` (sin cambios) | Sin sesión o query: `SESION_REQUERIDA`. Ajeno: `{ data: [] }`, como inexistente. |
| E-2 | `Tienda/TIENDA_ORDEN_PEDIDO_PRODUCTOS_CONSULTAR_WEB` | **solo POST** (antes GET y POST) | `CODIGO` (sin alias `codigo`/`orden`) | Sesión y propietario de la orden o del pedido `P…` | `{ data: [Tienda_Orden_Producto] }` | Igual que E-1 |
| E-3 | `Tienda/TIENDA_ORDEN_PEDIDO_CONSULTA_WEB` | POST | `CLIENTE_ID` | Sesión y `ClaveCuenta(CLIENTE_ID) == ClaveCuenta(sub)`; filtro por fila | Sin cambios (incluye `IDEMPOTENCY_KEY` de los pedidos propios) | `SESION_REQUERIDA` |
| E-4 | `Tienda/PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB` | POST | `CLIENTE_ID` | Igual que E-3 | Sin cambios | `SESION_REQUERIDA` |
| E-5 | `Tienda/TIENDA_MIS_PEDIDOS_RESUMEN_WEB` | **solo POST** | `CLIENTE_ID` | Igual que E-3 | Sin cambios | `SESION_REQUERIDA` |
| E-6 | `Tienda/TIENDA_PEDIDO_TEMPORAL_BUSCAR_WEB` | POST | `CLIENTE_ID` | `CartAccountGuard` (cuenta → su sesión; `CT…` permitido, P-06) | Sin cambios | `SESION_REQUERIDA` |
| E-7 | `Tienda/TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` | GET o POST | Sin cambios | Ninguna; el nivel solo con la sesión de la cuenta | Sin cambios; precio de invitado si no hay sesión propietaria | No deniega (P-10) |
| — | `Tienda/TIENDA_BONOS_CLIENTE_BUSCAR_WEB` | POST | `CODIGO`, `CLIENTE`, `FECHA` | Cuenta → su sesión; vacío, `0` o `CT…` como hoy | Sin cambios | `SESION_REQUERIDA` |
| E-8 | `Carrito/AZUL_PAGO_ESTADO_WEB` | POST | `OrderNumber`, `CREDENCIAL_ESTADO` (opcional) | Sesión propietaria del intento **o** credencial válida | 4.3 | `NO_DISPONIBLE` o `LIMITE_INTENTOS` |
| — | `Carrito/AZUL_PAGO_PREPARAR_WEB` | POST | Sin cambios | Sin cambios | Añade `data.control.CREDENCIAL_ESTADO` y `data.control.CREDENCIAL_ESTADO_EXPIRA` (Unix) | Sin cambios |
| — | `Carrito/TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB` | POST | Sin cambios | Token del enlace vigente; límite de 5 en 15 min | Procesado: `contacto: null`. `SinToken`: `codigoPedido` y `estado` vacíos | `TOKEN_INVALIDO` (incluye caducado) o `estado: "LIMITE_INTENTOS"` |
| — | `Carrito/TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB` | POST | Sin cambios | Token vigente; límite | Sin cambios | Motivos existentes + `LIMITE_INTENTOS` |

Ilustración de la denegación de E-1 sin sesión y de E-1 ajeno con sesión:

```json
// sin sesión (y cualquier código, exista o no)
{ "respuesta": false, "codigo": "SESION_REQUERIDA", "mensaje": "…", "data": [], "cantidad": 0 }
// con sesión, pedido ajeno o inexistente (idénticas)
{ "data": [] }
```

### 4.2 Cabeceras nuevas BFF → backend

| Cabecera | Valor | Lo valida |
|---|---|---|
| `X-Kelor-Bff-Clave` | `BFF_CONFIANZA_SECRET` | `IpClienteResolver`, en tiempo constante |
| `X-Kelor-Cliente-Ip` | IP del cliente según `readClientIp(x-forwarded-for)` del BFF | Solo si la clave es válida; IPv4 o IPv6 |

### 4.3 `AZUL_PAGO_ESTADO_WEB` (nuevo contrato)

Request:

```json
{ "OrderNumber": "261102153012345", "CREDENCIAL_ESTADO": "v1.1793640000.<43 caracteres>" }
```

Los campos `CLIENTE_ID`, `CustomOrderId` e `IDEMPOTENCY_KEY` se ignoran si llegan (compatibilidad del BFF antiguo).

Respuestas:

```json
// alcance CUENTA
{ "respuesta": true, "codigo": "OK", "alcance": "CUENTA", "estado": "CONFIRMADO",
  "confirmado": true, "materializado": true, "codigoPedido": "P12345",
  "orderNumber": "261102153012345", "mensaje": "Pago confirmado." }
// alcance CREDENCIAL (P-03: solo estado y código P…)
{ "respuesta": true, "codigo": "OK", "alcance": "CREDENCIAL", "estado": "PENDIENTE",
  "confirmado": false, "codigoPedido": "", "mensaje": "Pago aun no confirmado." }
// denegación (idéntica para inexistente, sin credencial, credencial inventada, caducada o de otro intento, sesión ajena)
{ "respuesta": false, "codigo": "NO_DISPONIBLE", "mensaje": "Estado de pago no disponible.", "data": [], "cantidad": 0 }
```

**Se eliminan de la respuesta** `clienteId`, `customOrderId` e `idempotencyKey` (M-3).

### 4.4 BFF (frontend)

| Ruta | Cambio de contrato |
|---|---|
| `POST /api/payments/azul/prepare` | Si el backend devuelve `data.control.CREDENCIAL_ESTADO`, pone la cookie `kelor_pago_estado` (3.2.1) y **borra** los dos campos del JSON de respuesta. El resto no cambia. |
| `POST /api/payments/azul/status` | Request: `{ OrderNumber }` (se aceptan y se ignoran los campos actuales). Ya no exige `CLIENTE_ID`. Lee la cookie `kelor_pago_estado` y la envía como `CREDENCIAL_ESTADO`. Si hay sesión, envía también `CLIENTE_ID` = código de la sesión (`resolveAccountClientCode`), solo para que funcione contra el backend antiguo durante la transición. Respuesta: `{ ok, alcance, estado, confirmado, codigoPedido, paymentReceipt? }`. `paymentReceipt` solo con `alcance: "CUENTA"`. `LIMITE_INTENTOS` → 429 con `retry-after`. `NO_DISPONIBLE` → 200 con `ok: false, error: "not_available"`. Límite propio por IP (sin `clienteId`). |
| `POST /api/payments/azul/confirm` | Si no hay sesión, o si `ClaveCuenta(sesión)` no coincide con `paymentReceipt.clientId`, la respuesta al navegador conserva `respuesta`, `mensaje` y `paymentReceipt.{orderNumber, generatedOrderNumber}` y **elimina** `paymentReceipt.{clientId, items, destination, amountPaid, shippingCost, cardNumber, authorizationCode}` y `diagnostic`. Se aplica también al resultado del job asíncrono. Con sesión propietaria no cambia. |
| `GET /api/account/orders` y `…/[orderCode]/products` | Si el backend responde `codigo: "SESION_REQUERIDA"`, devuelven el 401 actual (`buildAuthRequiredResponse`) en lugar de tratarlo como lista vacía (aprendizaje de C-2). |
| `/api/legacy/*` y todas las rutas BFF | Añaden las cabeceras de 4.2 (en `fetchLegacyUpstream`). |

Cliente (`src/services/api.ts`):

```ts
paymentsApi.consultarEstadoPagoAzul(payload: { OrderNumber: string }):
  Promise<{ ok: boolean; alcance?: "CUENTA" | "CREDENCIAL"; estado?: "CONFIRMADO" | "PENDIENTE" | "NO_CONFIRMADO";
            codigoPedido?: string; paymentReceipt?: PaymentReceiptSnapshot; error?: string }>
tiendaApi.validarCuponCliente(codigo, clienteId, fecha) // POST con body JSON { CODIGO, CLIENTE, FECHA }
// se elimina tiendaApi.fetchMisPedidosResumen (sin llamadores)
```

### 4.5 Configuración (solo nombres)

| Clave | Dónde | Secreta | Obligatoria | Uso |
|---|---|---|---|---|
| `PAGO_ESTADO_TOKEN_SECRET` | Archivo externo del backend (ADR 014) | Sí | Recomendada (si falta, se deriva de `JWT_SECRET`) | Firma de `CREDENCIAL_ESTADO` |
| `BFF_CONFIANZA_SECRET` | Archivo externo del backend | Sí | Sí, antes del despliegue del backend | Valida `X-Kelor-Bff-Clave` |
| `LEGACY_BFF_TRUST_SECRET` | Variables de entorno del frontend (mismo valor) | Sí | Sí | Envía `X-Kelor-Bff-Clave` |
| `RATE_LIMIT_IP_HEADER` | `web.config` del backend | No | No | Cabecera de IP del proxy de confianza (Q-06) |
| `WHATSAPP_ENLACE_VIGENCIA_DIAS` | `APP_TIENDA_PARAMETRO` o `web.config` | No | No (30 por defecto) | Caducidad del enlace de WhatsApp |

Las plantillas `config/secretos-tienda.example.config` y `.env.example` añaden los nombres con el marcador `__…__` (regla S04 del escáner de ADR 014: hay que añadir los dos secretos nuevos al patrón).

---

## 5. Base de datos

**Sin cambios de esquema, SP ni datos.** `[Seguro]` La credencial de pago no se guarda (HMAC sin estado). La de WhatsApp usa columnas que ya existen (`APP_CLIENTE_WHATSAPP_CONTACTO.FECHA_REGISTRO` y `ACTIVO`). El limitador vive en memoria. No hay migración ni rollback de BD. `DataBaseMs` no cambia de versión.

`WHATSAPP_ENLACE_VIGENCIA_DIAS` funciona con su valor por defecto. Si el dueño quiere otro, lo crea en `APP_TIENDA_PARAMETRO` (un `INSERT` suyo, opcional).

---

## 6. Impacto en la tienda MVC antigua y en el admin (HU-10, HU-11)

### 6.1 Inventario de usos (HU-10, grep del 2026-11-02 sin `deploy/`, `bin/` ni `obj/`)

| Consumidor | E-1 | E-2 | E-3 | E-4 | E-5 | E-6 | E-7 | E-8 | Bonos |
|---|---|---|---|---|---|---|---|---|---|
| **Admin** (`CapaPresentacionAdmin`, controladores, vistas y scripts) | 0 usos HTTP | 0 usos HTTP | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Admin, capa de negocio directa (no cambia) | — | `Pedidos_CarritoController.cs` L228 y L316 (`CN_Tienda_Orden.TIENDA_ORDEN_PEDIDO_PRODUCTOS_CONSULTAR_WEB`) | — | — | — | — | — | — | — |
| **Tienda MVC** (jQuery) | `Scripts/Kelor/Orden_Compra.js` L295; `_Layout.cshtml` L630; `_LayoutBlanco.cshtml` L483 | `Orden_Compra.js` L447; `_Layout.cshtml` L631; `_LayoutBlanco.cshtml` L484 | `Orden_Compra.js` L13; `_Layout.cshtml` L629; `_LayoutBlanco.cshtml` L482 | 0 | 0 | `_Layout.cshtml` L622 (registro de URL; sin llamada en scripts) | 0 | 0 | `Scripts/Kelor/Carrito_Compra.js` L106; `_Layout.cshtml` L638 |
| **Next (BFF)** | `api/payments/azul/status/route.ts` L240 | `status/route.ts` L243; `api/account/orders/[orderCode]/products/route.ts` L305 | `products/route.ts` L14 y L195 | `api/account/orders/route.ts` L12 y L300 | 0 | 0 | — | `status/route.ts` L129 | — |
| **Next (navegador, vía `/api/legacy`)** | 0 | `CartCheckoutView.tsx` L1602 (`tiendaApi.fetchOrdenProductos`, POST) | `CartCheckoutView.tsx` L7472 (`fetchOrdenesCliente`, POST) | 0 | `api.ts` L1382 (sin llamadores) | 0 | `api.ts` L352 y L365 (GET) | `api.ts` L1246 (sin llamadores) | `CartCheckoutView.tsx` L6518 → `api.ts` L1551 (query, H-03) |
| Backend interno, capa de negocio (no cambia) | — | `TiendaController` L635; `CarritoController` L3075, L3081, L3242 | `TiendaController` L1880; `CarritoController` L2633, L2769, L2885 | `CarritoController` L3816 | — | `CarritoController` L6316, L6328 | — | — | — |

- `[Seguro]` El admin no llama por HTTP a ningún endpoint afectado: usa `CN_*` directamente y este ADR no modifica `CN_*` ni `CD_*`. HU-10 escenario 2 se verifica en staging (Q-08 de la sección 9).
- `[Probable]` No hay otros clientes internos (integraciones o tareas programadas): no aparecen en los repos. El dueño lo confirma si conoce alguno externo.

### 6.2 Tienda MVC antigua (HU-11)

`[Probable]` La tienda MVC no envía JWT. Para una cuenta, dejan de funcionar:
- "Mis órdenes" (`Orden_Compra.js` L13, E-3): lista vacía.
- El detalle de la orden y sus productos (L295 y L447, E-1 y E-2).
- La validación de cupón (`Carrito_Compra.js` L106).

El backend responde la denegación canónica (HTTP 200, `data: []`), no un 500. `[Probable]` Los scripts leen `data` y muestran la lista vacía sin excepción; QA lo comprueba en la consola del navegador y en el registro del servidor. Mismo precedente que [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - restablecer-clave-autenticado|Fix - restablecer-clave-autenticado]] y que el C-2. El README del backend lo documenta y Pendientes enlaza la retirada de la tienda MVC (lo actualiza el orquestador).

---

## 7. Orden de despliegue y compatibilidad (solo `development` y staging)

**Orden: secretos → frontend → backend.** No hay BD. Va al revés del orden por defecto, con la misma justificación que D-3 del ADR 012: el frontend nuevo es compatible con el backend antiguo, pero no al revés en el cupón.

| Paso | Qué | Por qué en este orden |
|---|---|---|
| 0 | El dueño añade `BFF_CONFIANZA_SECRET` (y, si quiere, `PAGO_ESTADO_TOKEN_SECRET`) a `tienda-staging.config` y `LEGACY_BFF_TRUST_SECRET` (mismo valor) al entorno del frontend de staging. Recicla el pool. | Sin el secreto, el limitador del backend agruparía todo el tráfico del BFF en una IP (3.4). |
| 1 | Merge del frontend en `development` (con autorización del dueño). | Envía las cabeceras (el backend antiguo las ignora); el cupón va en el body (el backend antiguo lo acepta: el *model binding* de MVC lee el JSON); `status` envía `CLIENTE_ID` de la sesión (el backend antiguo responde como hoy); `prepare` sin credencial → no pone cookie; `confirm` recorta sin sesión (no depende del backend). |
| 2 | Merge del backend en `development`. | Activa las comprobaciones. |
| 3 | Batería de humo en los primeros 15 minutos (sección 9, Q-03). | — |

Compatibilidad durante la transición:
- Entre los pasos 1 y 2: un retorno de Azul sin sesión ve "estado no disponible, inicia sesión" (no hay credencial todavía). Con sesión, el flujo actual (`confirm` y `fetchOrdenesCliente`) funciona igual. Ventana aceptable `[Probable]`.
- Pestañas abiertas antes del paso 2 que llamen a E-2 o E-5 por GET: no hay llamadas GET en el frontend actual `[Seguro]`.
- Credenciales de pago emitidas antes de una rotación de `PAGO_ESTADO_TOKEN_SECRET`: dejan de valer; el cliente inicia sesión (R-04).
- **Rollback**: volver a desplegar la versión anterior del backend. El frontend nuevo sigue funcionando con ella (paso 1). No hay nada que revertir en BD.
- Producción: fase aparte, con su autorización (DA-08 del ADR 014). Mismo orden y secretos propios de producción.

---

## 8. Alternativas descartadas

| # | Alternativa | Motivo técnico |
|---|---|---|
| A-01 | Mantener la comprobación solo en el BFF | `[Seguro]` El backend es público (spec, E-1 a E-10); el BFF se salta llamando directamente. |
| A-02 | Credencial de pago aleatoria con su hash en una columna nueva de `APP_PAGO_INTENT_WEB` | Exige migración, rollback y una escritura más en `prepare`. Daría revocación individual, que con 60 minutos de vida no aporta. El HMAC con el `ORDER_NUMBER` ya la liga al intento. |
| A-03 | Credencial en la URL de retorno de Azul (`?k=`) | La spec la prohíbe (HU-05): quedaría en los registros de IIS, del proxy, de Azul y en el historial. |
| A-04 | Firmar la credencial como JWT (`token_use = pago_estado`) con `JWT_SECRET` | H-07: un validador sin tipo la aceptaría como sesión. Mezcla dominios de clave sin beneficio. |
| A-05 | Token nuevo, aleatorio y guardado en BD para los pedidos de WhatsApp | Rompe los enlaces ya enviados por correo y WhatsApp, exige migración y, para revocar, una interfaz en el admin (fuera de alcance). El token actual ya es imprevisible; solo le faltaban caducidad, alcance y límite. |
| A-06 | Segundo factor por teléfono o correo para consultar sin sesión (HU-09 original) | Descartado por el dueño (P-04). El teléfono es el propio `CLIENTE_ID` (ADR 016). |
| A-07 | Estado del limitador en una tabla SQL | Una escritura por fallo, un trabajo de limpieza y una migración. La persistencia frente a reciclajes no compensa (R-05). |
| A-08 | Limitador con `HttpRuntime.Cache` | `CACHE_PURGAR_WEB` con `clave=todo` puede vaciarlo, y su expiración no es determinista bajo presión de memoria. |
| A-09 | Clave del limitador = IP de la conexión | Las llamadas del BFF llegan todas desde la IP del servidor Next: un atacante bloquearía el estado de pago de todos los clientes. |
| A-10 | Bloqueo por código de carrito o de pedido | Los códigos son secuenciales: 5 fallos por código dejarían sin enlace a cualquier cliente (denegación de servicio dirigida). Con 96 bits no aporta seguridad. Se registra en lugar de bloquear. |
| A-11 | En los listados, ignorar el `CLIENTE_ID` del request y consultar siempre con `sub` | Algunos pedidos pueden estar guardados con una variante de formato del código (por eso el BFF prueba candidatos). Consultar solo por `sub` podría ocultar pedidos propios (regresión de HU-01, escenario 3). La comparación por clave más el filtro por fila cubre las dos cosas. |
| A-12 | Reutilizar `CartAccountGuard` en E-1 a E-5 | Permite los `CT…` sin sesión. Por P-04, ningún pedido que no sea de WhatsApp se consulta sin sesión. |

---

## 9. Plan de implementación

Tests del backend: MSTest en `backend/tests/KelorMVC.Tests/` (`dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`). Tests del frontend: Jest en `frontend/__tests__/`. Checks locales antes del push: los mismos del pipeline (lint, tsc, `npm test`, build; `msbuild` Release, `dotnet test` y el escáner de secretos en `-Modo arbol`).

### Backend (`backend-dev`)

| # | Tarea | Archivos | Tests (criterio cubierto) |
|---|---|---|---|
| B-01 | `PedidoAccesoPolicy` (3.1.1), con XML-doc. | `CapaNegocio/PedidoAccesoPolicy.cs` | `PedidoAccesoPolicyTests`: clave con prefijo, espacios y solo dígitos (HU-01, esc. 4); variante que resuelve a B → `Ajeno`; `CT…` nunca es propietario; `sub` vacío → `SinSesion`; código corto legacy (ADR 016). Tests espejo de `normalizeAccountClientKey`. |
| B-02 | `DenegacionCanonica`, `ConsultaSegura.TieneIdentificadorEnQuery` y `RegistroAcceso` (3.5). Los dos `DenyCartAccount` delegan en ella. | `CapaPresentacionTienda/Infrastructure/*.cs` | Forma idéntica en los 3 códigos (HU-12, esc. 1); cada nombre de 3.5.2 en la query → `true`; `TraceListener` de prueba: 50 denegaciones → 50 líneas con endpoint y motivo y ningún centinela de `CLIENTE_ID`, código, credencial ni IP en claro (HU-12, esc. 3). |
| B-03 | E-3, E-4 y E-5 (3.1.2). E-5 solo POST. | `TiendaController.cs` L1322-1489 | Seam para el `sub` y para los `CN_*`. Matriz cuenta A / cuenta B / sin sesión / sesión caducada / firma inválida × E-3, E-4, E-5 (HU-01, esc. 1-2; HU-03, esc. 2-3; M-5); fila de B devuelta por el SP con la clave de A → filtrada; cookie `CLIENTE_ID` sin JWT → denegación (HU-03, esc. 4); query → denegación (HU-12, esc. 2). |
| B-04 | E-1 y E-2 (3.1.3): solo POST, `ResolverPropietarioPedido`, cadena de E-2 a partir del pedido autorizado. Sin alias `codigo`/`orden`. | `TiendaController.cs` L1491-1520 y L2453-2533 | Propio por `OR…` y `P…` → datos (HU-02, esc. 1); ajeno por `OR…`, `P…` o código de carrito → JSON idéntico byte a byte al de un inexistente (HU-02, esc. 2); sin sesión → canónica sin buscar (verificar que no se llama al `CN_*`) (HU-03, esc. 1); 200 códigos consecutivos con la sesión de A → solo filas de A (HU-02, esc. 4; M-2). |
| B-05 | E-6 (3.1.6), E-7 (3.1.4) y bonos (3.1.5). | `TiendaController.cs` L1123-1223, L1524-1549 y L2540-2568 | E-6: A sin sesión o con sesión de B → canónica; `CT…` → datos (HU-07, esc. 1 y 3). E-7: `CLIENTE_ID` de nivel 3 sin sesión → misma lista y misma clave de caché que `"0"`, sin error (HU-08, esc. 1 y 3); con sesión → nivel 3 (HU-08, esc. 2). Bonos: cuenta sin sesión → canónica; invitado → como hoy. |
| B-06 | `CredencialEstadoPago` (pura: `Emitir`, `Validar`) y `CN_SecretoCredencialPago` (clave dedicada o derivada; fallo cerrado). | `CapaNegocio/CredencialEstadoPago.cs`, `CapaNegocio/CN_SecretoCredencialPago.cs` | Ida y vuelta; caducada (reloj inyectado + 3601 s); `exp` manipulado; firma de otro `OrderNumber`; formato inválido; comparación en tiempo constante (sin cortocircuito, por inspección del código); clave derivada distinta de `JWT_SECRET`; sin las dos claves → no se emite (HU-05, esc. 1-3). |
| B-07 | `AZUL_PAGO_PREPARAR_WEB` emite la credencial en `data.control` (3.2.1). | `CarritoController.cs` ~L5421-5441 | La respuesta de éxito trae la credencial válida para su `ORDER_NUMBER`; las respuestas de error no. |
| B-08 | `EstadoPagoPolicy` (pura) y reescritura de `AZUL_PAGO_ESTADO_WEB` (3.2.2 y 4.3): solo `ORDER_NUMBER`, sin cookie `CLIENTE_ID`, sin `IDEMPOTENCY_KEY` del request, sin `clienteId`, `customOrderId` ni `idempotencyKey` en la respuesta. | `CapaNegocio/EstadoPagoPolicy.cs`, `CarritoController.cs` L5444-5575 | Tabla de verdad: sesión propietaria / sesión ajena / credencial válida, caducada, inventada o de otro intento / sin nada × intento existente e inexistente (HU-05, esc. 2, 4 y 5; HU-06, esc. 2-3); `CREDENCIAL` → solo `estado` y `codigoPedido` (P-03; M-3 = 0 campos personales); `IDEMPOTENCY_KEY` ajeno en el request → no cambia el resultado (HU-05, esc. 5); mapeo de los estados a CONFIRMADO, PENDIENTE y NO_CONFIRMADO (HU-04, esc. 1-2). |
| B-09 | `LimitadorIntentos`, `AlmacenIntentosMemoria` e `IpClienteResolver` (3.4). Integración en E-8, `ESTADO` y `REEMPLAZAR`. | `CapaNegocio/Limites/*.cs`, `CapaPresentacionTienda/Infrastructure/IpClienteResolver.cs`, `CarritoController.cs` | 20 fallos en 10 min → el 21.º bloqueado aunque la credencial sea válida; tras 10 min, libre (reloj inyectado) (HU-05, esc. 7; M-8 = 0); WhatsApp: 5 en 15 min (HU-09, esc. 3); los éxitos no cuentan; cabecera de IP sin clave válida → IP de la conexión; IP no válida → IP de la conexión; tope de 50.000 claves y limpieza; concurrencia (100 hilos, conteo exacto). |
| B-10 | WhatsApp (3.3): vigencia por `FECHA_REGISTRO` y `ACTIVO`, `contacto: null` si está procesado, `SinToken` sin `codigoPedido` ni `estado`, `LIMITE_INTENTOS`. `SharedCartStatusPolicy` recibe `vigente` y `procesado`. | `CarritoController.cs` L363-435 y la validación de `REEMPLAZAR` (~L460); `CapaNegocio/SharedCartStatusPolicy.cs` | Token válido y vigente → estado (HU-09, esc. 1); caducado o contacto inactivo → `TOKEN_INVALIDO` idéntico al de inexistente (HU-09, esc. 2); procesado → sin contacto; 5 fallos → bloqueo (HU-09, esc. 3); sin teléfono en la entrada. Actualizar los tests de ADR 012 (`SharedCartStatusPolicy`). |
| B-11 | Configuración: nombres nuevos en las plantillas `.example.config`, regla S04 del escáner con `PAGO_ESTADO_TOKEN_SECRET` y `BFF_CONFIANZA_SECRET`, `RATE_LIMIT_IP_HEADER` y `WHATSAPP_ENLACE_VIGENCIA_DIAS` documentados. Comprobar en staging si hay *trace listener*, si hay un solo proceso por pool y qué cabecera de IP llega (solo lectura) (Q-06, Q-07). | `config/*.example.config`, `tools/secretos/reglas.psd1`, `Web.config` (no secretos) | Test de contrato de ADR 014: ninguna clave nueva con valor en archivos versionados. |
| B-12 | Pruebas de la confirmación sin regresión: los tests existentes de `AZUL_PAGO_CONFIRMAR_WEB` siguen en verde; no se toca su código (HU-04, esc. 4). | — | `dotnet test` en verde. |

### Frontend (`frontend-dev`)

Diseño mobile-first y WCAG 2.1 AA en todos los textos y CTA nuevos: `role="status"` y `aria-live="polite"` en los estados del pago, CTA de al menos 44 px y contraste AA. No hay nota de UX para esta feature: los textos se proponen aquí y los valida el dueño en la revisión.

| # | Tarea | Archivos | Tests (criterio cubierto) |
|---|---|---|---|
| F-01 | BFF `prepare`: cookie `kelor_pago_estado` y retirada de la credencial del JSON (4.4). | `app/api/payments/azul/prepare/route.ts` | `Set-Cookie` con `HttpOnly`, `Secure`, `SameSite=Lax`, `Path=/api/payments/azul` y `Max-Age=3600`; el body no contiene la credencial; sin credencial, no hay cookie (HU-05, esc. 1 y 6). |
| F-02 | BFF `status` (4.4): sin `CLIENTE_ID` obligatorio, credencial desde la cookie, comprobante solo con `CUENTA`, 429, límite por IP. | `app/api/payments/azul/status/route.ts` | Con `CREDENCIAL` no se llama a E-1/E-2 y la respuesta no tiene `clientId`, `items` ni `destination` (HU-06, esc. 3); con `CUENTA` sí (HU-06, esc. 1); `NO_DISPONIBLE` → sin datos (HU-05, esc. 2); la credencial nunca aparece en la URL de upstream (mock de `fetchLegacyUpstream`) (HU-05, esc. 6; M-4). |
| F-03 | BFF `confirm`: recorte sin sesión propietaria, también en el job asíncrono (4.4; H-02). | `app/api/payments/azul/confirm/route.ts` | Sin sesión → solo `respuesta`, `mensaje` y el código `P…`, sin `diagnostic` (HU-04, esc. 1); con la sesión propietaria → sin cambios (HU-06, esc. 1); sesión de B → recortado. |
| F-04 | Página de retorno de Azul: sin sesión o con el tiempo agotado, usa `consultarEstadoPagoAzul({ OrderNumber })` en lugar de `fetchOrdenesCliente`. Muestra uno de 3 estados ("Pago confirmado", "Pago pendiente de confirmar: te avisaremos por correo; no repitas el pago", "Pago no confirmado") con el código `P…` y el CTA "Inicia sesión para ver tu comprobante". Tras el login vuelve a `/carrito?o=<OrderNumber>` y vuelve a consultar con la sesión. Con sesión válida, el flujo actual no cambia. Sin leer `CartCheckoutView.tsx` entero (L7360-7500 y L6880-6920 son los puntos). | `components/cart/CartCheckoutView.tsx`, diccionarios `es.ts` y `en.ts` | Tests de componente: sin sesión con `CREDENCIAL` → estado y `P…`, sin importe ni productos (HU-04, esc. 1-2; P-03); CTA con `returnTo` correcto (HU-04, esc. 3); `NO_DISPONIBLE` → texto genérico y CTA (HU-05, esc. 3); con sesión → comprobante completo (HU-06, esc. 1). |
| F-05 | Cabeceras de confianza en `fetchLegacyUpstream` (4.2), con `LEGACY_BFF_TRUST_SECRET` y la IP de `readClientIp`. | `src/server/legacy-upstream.ts`, `src/lib/env.ts`, `.env.example` | Las cabeceras se envían en todas las llamadas; sin variable, no se envía ninguna; el proxy no deja pasar las del navegador (`pickRequestHeaders`). |
| F-06 | Cupón en el body (H-03); retirar `tiendaApi.fetchMisPedidosResumen` y el tipo del request de `consultarEstadoPagoAzul` (4.4). | `src/services/api.ts` | `validarCuponCliente` → POST sin query (HU-12, esc. 2). |
| F-07 | `account/orders` y `…/products`: `SESION_REQUERIDA` del backend → 401, sin adoptar `data: []`. `loadPaymentReceiptItemsFromOrderCodes` ignora las denegaciones. | `app/api/account/orders/route.ts`, `…/[orderCode]/products/route.ts`, `CartCheckoutView.tsx` L1589-1616 | 401 ante la canónica; "Mis pedidos" con la sesión de A muestra los mismos pedidos que antes (mock) (HU-01, esc. 3). |
| F-08 | WhatsApp: el comprobante y el enlace `/c/` tratan `estado: "LIMITE_INTENTOS"` con el aviso "Demasiados intentos. Espera unos minutos y vuelve a abrir el enlace." (`role="alert"`). El enlace caducado usa la vista `token_invalid` existente con el CTA "Inicia sesión para ver tus pedidos". Comprobar que ningún flujo sin token usa `codigoPedido` (H-04; ADR 012, filas L113-115). | `CartCheckoutView.tsx`, `src/lib/whatsapp-cart-lifecycle.ts` | Tests de `whatsapp-cart-lifecycle` con `LIMITE_INTENTOS` y con caducado (HU-09, esc. 2-3). |
| F-09 | Versión 1.3.7 → **1.4.0** en `package.json` y README. | `package.json`, `README.md` | — |

### QA (`qa-engineer`)

| # | Tarea | Cubre |
|---|---|---|
| Q-01 | Matriz M-5 en staging con llamadas **directas** al backend (cuenta A, cuenta B, sin sesión, sesión caducada, firma inválida, solo cookie `CLIENTE_ID`) × E-1 a E-8 y bonos. | HU-01 a HU-03, HU-07, HU-12; M-1, M-5 |
| Q-02 | Recorrido de 200 códigos `OR…`/`P…` con la sesión de una cuenta de prueba. | HU-02, esc. 4; M-2 |
| Q-03 | Pagos de prueba en Azul (aprobado, rechazado y cancelado) con sesión, sin sesión (sesión caducada a propósito) y en otro navegador: materialización igual que antes; estados correctos; 10 de 10 retornos legítimos muestran el estado. Buscar la credencial en los registros de IIS y del proxy: 0 apariciones. | HU-04, HU-05, HU-06; M-3, M-4, M-6 |
| Q-04 | Límites: 21 consultas de estado con credencial inventada desde una IP (directo y vía BFF); 6 aperturas de un enlace de WhatsApp con token erróneo; comprobar que otra IP sigue funcionando. | HU-05, esc. 7; HU-09, esc. 3; M-8 |
| Q-05 | Admin: pedidos web, detalle, facturación y asignación de delivery de 3 pedidos de prueba, igual que antes. | HU-10, esc. 2; M-7 |
| Q-06 | Tienda MVC con una cuenta: "Mis órdenes", detalle y cupón → vacío, sin 500 ni excepción en el registro. | HU-11, esc. 1 |
| Q-07 | README del backend (versión, pantallas MVC afectadas, claves nuevas, orden de despliegue) y del frontend; documentación XML y JSDoc de las funciones nuevas; nota `QA - pedidos-acceso-por-cuenta`. | HU-11, esc. 2; DoD |

Orden: B-01, B-02, B-06 y B-09 en paralelo → B-03, B-04, B-05 → B-07, B-08 → B-10 → B-11, B-12. Frontend: F-05 y F-06 primero (no dependen del backend) → F-01 a F-04 (después de B-07 y B-08, contra su contrato) → F-07, F-08 → F-09. Despliegue según la sección 7.

---

## 10. Seguridad

- **Autenticación**: sesión = JWT access validado (`token_use = access`); nunca `CLIENTE_ID`, correo ni cookies sin firmar. Credencial de pago: HMAC ligado al intento, 60 minutos. WhatsApp: token HMAC del enlace, vigente y con límite.
- **Autorización**: propiedad comprobada sobre el request y sobre cada fila resuelta; ajeno = inexistente; la sesión se comprueba antes de cualquier búsqueda.
- **Validación de entradas**: `OrderNumber` `^\d{15}$`; credencial `^v1\.\d{10}\.[A-Za-z0-9_-]{43}$`; código de carrito `^CT\d{7,18}$`; IP declarada parseada como IPv4 o IPv6; identificadores solo en el body; SQL parametrizado (no cambia).
- **Secretos**: 2 claves nuevas en el archivo externo (ADR 014) y 1 variable de entorno en el frontend; derivación con etiqueta si falta la dedicada; fallo cerrado; nunca en registros. Rotación: `PAGO_ESTADO_TOKEN_SECRET` en cualquier momento (solo afecta a pagos en curso sin sesión); `BFF_CONFIANZA_SECRET` a la vez en backend y frontend.
- **Cookies**: `kelor_pago_estado` `HttpOnly`, `Secure`, `SameSite=Lax`, ruta mínima y 1 hora.
- **Oráculos**: respuestas idénticas para inexistente, ajeno y credencial inválida; el bloqueo no revela existencia.
- **Fuera de alcance, sin empeorar**: la cookie `CLIENTE_ID` sin firmar (`/fix` propio en Pendientes), la falta de revocación de los refresh tokens (`RefreshJwt`), el backend `confirm` (H-02) y los carritos `CT…` (P-06).

---

## 11. Riesgos y consecuencias

| ID | Riesgo o consecuencia | Certeza | Mitigación |
|---|---|---|---|
| R-01 | **Positivo**: cierra la enumeración de pedidos por código y por teléfono en las 9 consultas, y el estado de pago por `OrderNumber`. | `[Seguro]` | — |
| R-02 | La tienda MVC deja de mostrar pedidos, detalle y cupón a las cuentas. | `[Probable]` | Aceptado por precedente (HU-11). Q-06. |
| R-03 | El backend `AZUL_PAGO_CONFIRMAR_WEB` sigue devolviendo el comprobante y `diagnostic` (con la dirección) a quien tenga los parámetros de retorno de Azul. El recorte es solo del BFF. | `[Seguro]` | Fuera de alcance de la spec. Q-04: `/fix` aparte. |
| R-04 | Quien vuelve de Azul en otro navegador, después de 60 minutos o tras una rotación de la clave, no ve el estado sin iniciar sesión. | `[Seguro]` | Mensaje y CTA (F-04). Medir con M-6. |
| R-05 | El limitador se reinicia con cada reciclaje del pool, y con varios procesos el límite se multiplica. | `[Seguro]` | El atacante no controla los reciclajes; la entropía de las credenciales hace inviable la fuerza bruta igualmente. B-11 comprueba el número de procesos. |
| R-06 | Si falta `BFF_CONFIANZA_SECRET` o no coincide, todo el tráfico del BFF comparte un contador y un ataque bloquea a todos. | `[Probable]` | Paso 0 del despliegue; aviso en el registro; humo de Q-04. |
| R-07 | IP compartida (CGNAT móvil u oficina): 5 fallos de WhatsApp bloquean 15 minutos a usuarios legítimos de esa IP. | `[Probable]` | Solo cuentan los fallos; los enlaces legítimos no fallan. Medir en el registro. |
| R-08 | Diferencia de tiempo entre "ajeno" e "inexistente" en E-1/E-2 con sesión. | `[Especulando]` | Una consulta indexada; exige sesión de cuenta y deja registro. |
| R-09 | El enlace de WhatsApp sigue sin revocación individual con interfaz; un enlace filtrado da el estado (y, si es editable, el contacto) durante su vigencia. | `[Seguro]` | Caducidad, `contacto: null` tras procesar, límite. Revocación individual a Pendientes. |
| R-10 | Algún pedido propio guardado con una variante de código que no coincida con la clave de cuenta deja de verse. | `[Especulando]` | La clave reproduce la del BFF actual; Q-01 compara "Mis pedidos" antes y después (HU-01, esc. 3). |
| R-11 | Despliegue desordenado (backend antes que frontend): la validación de cupón falla mientras tanto. | `[Seguro]` | Orden de la sección 7. |
| R-12 | El *trace listener* no está configurado y el registro de HU-12 no deja rastro. | `[Probable]` | B-11 y Q-07. |
| R-13 | Uso no inventariado fuera de los repos (integración externa) de E-1 a E-8. | `[Especulando]` | Inventario (6.1) y confirmación del dueño. |

### SemVer previsto

- **backend: 1.3.1 → 2.0.0 (MAYOR).** La política del propio README define MAYOR como "cambio incompatible de los endpoints públicos de la tienda o de las firmas que consume el frontend". Este ADR:
  - retira el GET de E-2 y E-5;
  - exige sesión en 7 consultas que hoy responden sin ella;
  - elimina `clienteId`, `customOrderId` e `idempotencyKey` de `AZUL_PAGO_ESTADO_WEB`;
  - deja inoperantes pantallas de la tienda MVC.

  Que sea por seguridad no lo convierte en compatible. El precedente 1.3.1 (retirada de `CLIENTE_ACTIVAR_TIENDA_WEB` como parche) no sigue esa política, y conviene no repetirlo (Q-05). Si 1.3.1 sigue sin publicarse al implementar, se publica directamente 2.0.0 incluyéndolo.
- **frontend: 1.3.7 → 1.4.0 (MENOR).** Su contrato público (rutas de la tienda, URL de retorno de Azul y enlaces `/c/`) se mantiene. Las rutas BFF son internas, y las consume solo este frontend, que se despliega a la vez.
- **DataBaseMs:** sin cambios.

---

## 12. Preguntas para el dueño

- **Q-01** Límite de WhatsApp: ¿confirmas bloquear **solo por IP** (5 fallos en 15 min) y registrar, sin bloquear, los fallos por código? Bloquear por código permitiría dejar sin enlace a cualquier cliente, porque los `CT…` son secuenciales (A-10).
- **Q-02** Vigencia del enlace de WhatsApp para consultar o editar: ¿30 días desde que se registra el contacto? Antes de este cambio no caducaba nunca.
- **Q-03** Secretos: ¿creas en staging `BFF_CONFIANZA_SECRET` (backend) y `LEGACY_BFF_TRUST_SECRET` (frontend, mismo valor) antes del despliegue? `PAGO_ESTADO_TOKEN_SECRET` es recomendable; si falta, se deriva de `JWT_SECRET`.
- **Q-04** `AZUL_PAGO_CONFIRMAR_WEB` devuelve el comprobante completo y `diagnostic` (con la dirección) a quien tenga los parámetros de retorno de Azul (H-02). El BFF lo recorta, pero el backend no. ¿Abrimos un `/fix` aparte para el backend?
- **Q-05** ¿Apruebas 2.0.0 (MAYOR) para el backend, según su propia política, en lugar de tratarlo como menor?
- **Q-06** ¿El backend está detrás de Cloudflare u otro proxy que ponga la IP real (por ejemplo `CF-Connecting-IP`)? Si es así, se configura `RATE_LIMIT_IP_HEADER` para las llamadas directas.
- **Q-07** ¿Hay un *trace listener* configurado en staging y en producción? Sin él, el registro de denegaciones (HU-12) no deja rastro.
- **Q-08** ¿Conoces algún consumidor de estos endpoints fuera de los repos (integraciones, apps, scripts del asesor)? El inventario de los repos da 0 usos HTTP en el admin.
- **Q-09** Hallazgo H-06 (las rutas BFF de evidencia de entrega y de destino llaman a un controlador `Pedidos` que la tienda no tiene): ¿se registra en Pendientes?

ADR listo para aprobación del dueño.

Proyecto: [[KOC]]

## 13. Decisiones del dueño (2026-11-02)

ADR **aprobado** por el dueño el 2026-11-02, con estas respuestas, que mandan sobre la sección 12:

- **Q-01**: bloquear solo por IP; los fallos se registran por código, pero el código no se bloquea.
- **Q-02**: el enlace de WhatsApp vale 30 días.
- **Q-03**: el dueño crea en staging `BFF_CONFIANZA_SECRET` (backend) y `LEGACY_BFF_TRUST_SECRET` (frontend, mismo valor) y también `PAGO_ESTADO_TOKEN_SECRET`, para no derivarlo de `JWT_SECRET`. La derivación queda solo como respaldo y debe avisar en el log.
- **Q-04**: `/fix` aparte para `AZUL_PAGO_CONFIRMAR_WEB` (comprobante completo y `diagnostic`). Hasta entonces, el BFF lo recorta (F-03).
- **Q-05**: backend 2.0.0. El fix de activación sin token (1.3.1) queda como excepción documentada en el README: cierre de seguridad sin consumidores legítimos.
- **Q-06**: el backend **está detrás de Cloudflare**. La IP de una conexión directa sale de `CF-Connecting-IP`, y solo si la petición llega desde un rango de IP de Cloudflare; si no, se usa la IP de la conexión. `X-Kelor-Cliente-Ip` solo se acepta con `X-Kelor-Bff-Clave` válida. B-09 debe cubrir los tres casos con tests.
- **Q-07**: verificado por el orquestador el 2026-11-02. Ningún `CapaPresentacionTienda/Web*.config` del repo tiene `system.diagnostics` ni listeners, así que `Trace.TraceError` no deja rastro. Tarea nueva **B-13**: el registro de denegaciones y de la derivación de clave escribe en un archivo propio de la tienda, como `admin-trace-*.log` del admin, sin datos personales, con rotación y fuera de lo que borra el sync de msdeploy (`App_Data` se elimina en cada despliegue, ver Pendientes). Documentar la ruta en el README.
- **Q-08**: el dueño cree que **sí hay consumidores fuera de los repos**. Hay que confirmarlo antes de desplegar el backend 2.0.0 (puerta de despliegue). Cómo:
  1. Cloudflare → Analytics/Security → Events, filtrar por las rutas de E-1…E-8, bonos y `AZUL_PAGO_ESTADO_WEB`, y agrupar por User-Agent e IP, de 30 días como mínimo;
  2. o los logs W3C de IIS del sitio, con el mismo filtro, excluyendo la IP del servidor Next.
  Cualquier origen que no sea el BFF o la tienda MVC es un consumidor externo y debe adaptarse antes del despliegue.
- **Q-09**: H-06 se registra en Pendientes.

## 14. Enmienda 2026-11-03: vigencia del enlace de WhatsApp

Por decisión del dueño ([[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - vigencia-enlace-whatsapp|Fix - vigencia-enlace-whatsapp]]), **Q-02 queda sustituida** y también lo que dicen las filas de la tabla de configuración y de los contratos sobre `WHATSAPP_ENLACE_VIGENCIA_DIAS`.

- **Fuente:** la vigencia del enlace `/c/` es `APP_TIENDA_PARAMETRO.CART_LIFETIME_DAYS`, la configuración "Vigencia del carrito en días" del admin (Configuraciones de e-Commerce).
- **Rango y defecto:** 1 a 30 días, con 2 por defecto, igual que el admin y el Next. La clave `WHATSAPP_ENLACE_VIGENCIA_DIAS` se elimina.
- **Desde cuándo se cuenta:** sigue siendo `APP_CLIENTE_WHATSAPP_CONTACTO.FECHA_REGISTRO`, que es fija, por seguridad: un enlace usado de vez en cuando no se renueva.
- **Valor:** el dueño confirma **2 días** y acepta que los enlaces caduquen a los 2 días del registro. En dev, 261 de 264 enlaces activos caducan al desplegar. Antes de desplegar en producción hay que revisar allí el valor.
- **Texto al cliente:** el correo y el checkout no deben prometer que el enlace dura más que el carrito (R-1 de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-vigencia-enlace-whatsapp|la revisión]]).
