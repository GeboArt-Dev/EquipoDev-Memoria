---
tags: [kelor, spec]
tipo: spec
proyecto: "Kelor Original Clothing"
estado: aprobado
fecha: 2026-11-02
---

# Spec: acceso a pedidos y estado de pago por cuenta (resto del C-2)

- Fecha: 2026-11-02.
- Estado: borrador, pendiente de aprobación del dueño.
- Tipo: seguridad (exposición de datos personales). Origen: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]], sección "Acceso por cuenta (resto del C-2)".
- Patrón de referencia: `CartAccountGuard` (una cuenta exige su propia sesión; invitado solo con `^CT\d{4,}$`), introducido en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - cupon-sesion-y-acceso-carrito-cuenta|Fix - cupon-sesion-y-acceso-carrito-cuenta]] y descrito en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - control de acceso por cuenta en carrito|Aprendizaje - control de acceso por cuenta en carrito]].
- Precedente de compatibilidad: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - restablecer-clave-autenticado|Fix - restablecer-clave-autenticado]] (lo que solo usa la tienda MVC en desuso queda inoperante).
- Repos afectados: `backend/` y `frontend/`. `DataBaseMs/` solo si el ADR lo justifica.
- Proyecto: [[KOC]]

## Diagnóstico

Cualquier persona en Internet puede leer pedidos ajenos (cliente, teléfono, dirección, importes y productos) llamando directamente al backend MVC, que es público, con solo el código del pedido o el `CLIENTE_ID`. El BFF de Next sí comprueba la sesión en "Mis pedidos", pero el backend no, así que esa comprobación se salta llamando al backend sin pasar por Next.

### Hechos verificados en el código (2026-11-02, solo lectura)

| # | Endpoint (backend `CapaPresentacionTienda`) | Qué decide el acceso hoy | Qué devuelve | Evidencia |
|---|---|---|---|---|
| E-1 | `Tienda/TIENDA_ORDEN_PEDIDO_BUSCAR_WEB` (POST) | Solo `CODIGO` del request | `CLIENTE_ID`, `DIRECCION`, fecha, importes, tipo, `PEDIDO`, estado | `[Seguro]` `TiendaController.cs` L1492-1520; SP `TIENDA_ORDEN_PEDIDO_BUSCAR_WEB` filtra solo por `CODIGO_ORDEN` |
| E-2 | `Tienda/TIENDA_ORDEN_PEDIDO_PRODUCTOS_CONSULTAR_WEB` (**GET** o POST) | Solo `CODIGO` (también `codigo` u `orden` del request, query incluida) | Productos, precios, cantidades. Si no encuentra la orden `OR…`, prueba como pedido administrativo `P…` y su carrito | `[Seguro]` `TiendaController.cs` L2453-2533 |
| E-3 | `Tienda/TIENDA_ORDEN_PEDIDO_CONSULTA_WEB` (POST) | `CLIENTE_ID` del request | Todos los pedidos del cliente con `DIRECCION`, provincia, terminal, punto de entrega, `IDEMPOTENCY_KEY`, `NFACTURA` | `[Seguro]` L1322-1370 |
| E-4 | `Tienda/PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB` (POST) | `CLIENTE_ID` del request | Igual que E-3 sin `IDEMPOTENCY_KEY` | `[Seguro]` L1373-1422 |
| E-5 | `Tienda/TIENDA_MIS_PEDIDOS_RESUMEN_WEB` (**GET** o POST) | `CLIENTE_ID` del request | Resumen de pedidos con dirección, estado, URL de evidencia de entrega | `[Seguro]` L1425-1489 |
| E-6 | `Tienda/TIENDA_PEDIDO_TEMPORAL_BUSCAR_WEB` (POST) | `CLIENTE_ID` del request | Pedido temporal con `DIRECCION`, `TIPO_DIRECCION`, importes y `CUPON` | `[Seguro]` L1524-1549 (la inserción sí usa `DenyCartAccount`, L1578) |
| E-7 | `Tienda/TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` (**GET** o POST) | `CLIENTE_ID` del request | Catálogo con el nivel de precio de ese cliente (C-7) | `[Seguro]` L1123-1223 |
| E-8 | `Carrito/AZUL_PAGO_ESTADO_WEB` (POST) | Exige un `CLIENTE_ID` no vacío (request o cookie `CLIENTE_ID`), pero **no comprueba** que coincida con el del intento de pago. Busca el intento solo por `OrderNumber`/`CustomOrderId`; si no lo encuentra, usa el `IDEMPOTENCY_KEY` del request | `confirmado`, `estado`, `materializado`, `clienteId`, `orderNumber`, `customOrderId`, `idempotencyKey`, `pedidoAdminCodigo` | `[Seguro]` `CarritoController.cs` L5444-5575 |
| E-9 | BFF `frontend/app/api/payments/azul/status/route.ts` | CSRF y límite de 40 intentos/10 min por IP+cliente+orden; `CLIENTE_ID` del body o de la cookie | Si el pago está confirmado, llama a E-1 y E-2 y añade un comprobante con productos, destino, `clientId`, fecha, importe | `[Seguro]` L151-182 y L237-300 |
| E-10 | BFF `frontend/app/api/account/orders/[orderCode]/products/route.ts` | Sesión validada (`resolveAccountClientCode`) y pertenencia comprobada en Next con E-3 antes de llamar a E-2 | Productos del pedido | `[Seguro]` L247-301 y L305-311. La protección existe solo en Next. |

### Adivinabilidad de los identificadores (punto 6)

- `[Seguro]` Los códigos de pedido son **secuenciales**: `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` asigna `CODIGO_ORDEN = 'OR' + CODIGO_ID` y `PEDIDO = 'P' + CODIGO_ID` (SP L95-131), ambos de una identidad incremental. La regla `CODIGO = 'P' + CODIGO_ID` está fijada también en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-29_fix_pedido_codigo_derivado_codigoid|el fix de 2026-03-29]]. Con E-1/E-2, recorrer `OR1…ORn` o `P1…Pn` devuelve todos los pedidos de la tienda.
- `[Seguro]` El `OrderNumber` de Azul es la hora UTC al milisegundo (`yyMMddHHmmssfff`, `BuildOrderNumber`, `CarritoController.cs` L2129-2135) y viaja en la URL de retorno (`?o=`, L5143-5145). Es acotable por fecha: un día tiene 86,4 millones de valores, y una ventana de minutos, decenas de miles.
- `[Seguro]` El `CustomOrderId` es `KELOR-<OrderNumber>-<últimos 12 dígitos del cliente>` (L2137-2158). Con ADR 016 el código de cliente es el teléfono, así que incluye el teléfono del cliente.
- `[Seguro]` El `CLIENTE_ID` de una cuenta es su teléfono (ADR 016). Para E-3 a E-6 basta conocer el teléfono de una persona para obtener sus direcciones e historial.
- `[Seguro]` Los códigos de carrito de invitado `CT[YY]#####` son secuenciales (ADR 012, C-2).
- `[Probable]` El límite de intentos del BFF (E-9) no protege nada, porque el backend se puede llamar directamente y no tiene límite.

### Asesores y admin (punto 5)

- `[Seguro]` El admin es otra aplicación (`CapaPresentacionAdmin`) con controladores propios protegidos por `[ValidarSesion]`. Su `TiendaController` solo expone `PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB`.
- `[Probable]` Ni el admin ni los asesores llaman a E-1…E-8 de la tienda: usan la capa de negocio directamente. No se ha podido confirmar con una búsqueda de texto completa en los scripts del admin. HU-10 exige este inventario antes de implementar.

### Tienda MVC antigua (punto 7)

- `[Probable]` Los scripts jQuery de la tienda MVC (`Scripts/Kelor/*.js`, por ejemplo `Orden_Compra.js`) llaman a algunas de estas consultas sin JWT. Con esta feature dejan de funcionar para las cuentas, igual que pasó con el carrito tras el C-2 y con la recuperación de clave.

## 1. Objetivo

Que ningún pedido, dirección, teléfono ni estado de pago se pueda leer sin probar en el servidor que quien pregunta es su dueño: la sesión de la cuenta, o la credencial de corta duración del navegador que inició el pago. Beneficia a los clientes (privacidad de domicilio, teléfono y compras) y al dueño (riesgo legal y reputacional por una fuga masiva enumerando códigos secuenciales).

## 2. Historias de usuario

| ID | Historia | Prioridad |
|---|---|---|
| HU-01 | Como cliente con sesión, quiero ver en "Mis pedidos" solo mis pedidos, para que nadie más pueda ver mi historial ni mis direcciones. | Must |
| HU-02 | Como cliente con sesión, quiero abrir el detalle y los productos de un pedido mío, y que un pedido ajeno se comporte como si no existiera, para que mis compras sean privadas aunque los códigos sean secuenciales. | Must |
| HU-03 | Como dueño, quiero que, sin sesión, ninguna consulta de pedidos (por código o por `CLIENTE_ID`) devuelva datos, para cerrar la enumeración por código y por teléfono. | Must |
| HU-04 | Como cliente que vuelve de Azul sin una sesión válida (caducada, invitado o en otra pestaña), quiero ver si mi pago se confirmó, sin datos personales, para saber si la compra se completó. | Must |
| HU-05 | Como dueño, quiero que solo el navegador que inició el pago pueda consultar su estado sin sesión, mediante una credencial de corta duración ligada a ese intento de pago, para que el número de orden de Azul (adivinable y presente en la URL) no sirva de llave. | Must |
| HU-06 | Como cliente con sesión que vuelve de Azul, quiero ver el comprobante completo (productos, total, destino) solo si el pedido es de mi cuenta, para tener mi recibo sin exponerlo a terceros. | Must |
| HU-07 | Como cliente, quiero que mi pedido temporal (dirección, cupón e importes del checkout) solo lo pueda leer mi sesión, para que no se filtre mi dirección antes de pagar. | Must |
| HU-08 | Como dueño, quiero que el catálogo solo muestre el nivel de precio de una cuenta a su propia sesión y que, sin ella, muestre el precio de invitado sin error, para cerrar C-7 sin romper la navegación. | Should |
| HU-09 | Como invitado sin cuenta, quiero consultar el estado de mi pedido con el código y un dato de contacto, con un límite de intentos, para seguir mi compra sin registrarme. | Could (depende de P-04) |
| HU-10 | Como asesor o administrador, quiero que mis consultas de pedidos en el admin funcionen igual que antes, para no interrumpir la operación. | Must |
| HU-11 | Como dueño, quiero que las consultas de pedidos que solo usa la tienda MVC en desuso queden inoperantes para las cuentas, sin errores no controlados, para no mantener una superficie pública sin sesión. | Must |
| HU-12 | Como dueño, quiero que las denegaciones sean uniformes y sin datos, que el código de pedido y la credencial de pago no viajen en la URL de estas consultas y que quede registro de los intentos denegados, para no dar oráculos y poder detectar enumeración. | Should |
| HU-13 | Como dueño, quiero cambiar el formato de los códigos de pedido a no secuenciales. | Won't en esta iteración (ver P-07) |

## 3. Criterios de aceptación

Definiciones usadas en los criterios:
- **Cuenta A / cuenta B**: dos clientes con cuenta y sesión propia, con al menos 1 pedido cada uno.
- **Llamada directa**: petición al backend MVC sin pasar por el BFF de Next.
- **Denegación canónica**: respuesta con `SESION_REQUERIDA` (o la equivalente que fije el ADR), `data` vacío y ningún campo de pedido, cliente ni pago.
- **Datos personales**: nombre, teléfono o `CLIENTE_ID`, correo, dirección, provincia, terminal, punto de entrega, `CUPON`, `IDEMPOTENCY_KEY`, `CustomOrderId`, evidencia de entrega.

### HU-01: listado de pedidos propio (Must)
```gherkin
Escenario: la sesión decide de quién son los pedidos
  Dado que la cuenta A tiene sesión válida
  Cuando consulta su listado de pedidos enviando en el request el CLIENTE_ID de la cuenta B
  Entonces la respuesta contiene solo pedidos de la cuenta A, o la denegación canónica
  Y contiene 0 pedidos de la cuenta B

Escenario: las tres consultas de listado aplican la misma regla
  Dado TIENDA_ORDEN_PEDIDO_CONSULTA_WEB, PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB y TIENDA_MIS_PEDIDOS_RESUMEN_WEB
  Cuando cada una se llama de forma directa con la sesión de A y el CLIENTE_ID de B
  Entonces las 3 devuelven 0 filas de B

Escenario: no hay regresión en "Mis pedidos"
  Dado que la cuenta A tiene sesión válida
  Cuando abre "Mis pedidos" en la tienda Next
  Entonces ve el mismo número de pedidos que antes del cambio (comparado con el mismo usuario de prueba en staging)

Escenario: identificador resuelto
  Dado que el CLIENTE_ID del request es una variante de formato de la cuenta A (solo dígitos, con prefijo o espacios)
  Cuando la cuenta A consulta
  Entonces la pertenencia se evalúa sobre el identificador ya resuelto, no sobre el texto del request
  Y una variante que resuelve a la cuenta B se deniega
```

### HU-02: detalle y productos de un pedido (Must)
```gherkin
Escenario: pedido propio
  Dado que la cuenta A tiene sesión válida y el pedido X es suyo
  Cuando consulta el resumen (TIENDA_ORDEN_PEDIDO_BUSCAR_WEB) y los productos (TIENDA_ORDEN_PEDIDO_PRODUCTOS_CONSULTAR_WEB) de X por su código OR… o P…
  Entonces recibe los datos de X

Escenario: pedido ajeno igual que inexistente
  Dado que la cuenta A tiene sesión válida y el pedido Y es de la cuenta B
  Cuando consulta Y por cualquiera de sus códigos (OR…, P… o el de su carrito)
  Entonces la respuesta es idéntica, campo a campo, a la de un código que no existe
  Y no contiene ningún dato de Y

Escenario: la comprobación está en el backend
  Dado una llamada directa al backend con la sesión de A y el código de Y
  Cuando se consulta resumen o productos
  Entonces se deniega igual que a través del BFF

Escenario: enumeración secuencial
  Dado que la cuenta A prueba 200 códigos consecutivos OR… y P… en los que hay pedidos de otras cuentas
  Cuando termina el recorrido
  Entonces solo obtuvo datos de los pedidos de la cuenta A
```

### HU-03: sin sesión no hay datos de pedidos (Must)
```gherkin
Escenario: consultas por código sin sesión
  Dado una llamada directa sin sesión
  Cuando se llama a TIENDA_ORDEN_PEDIDO_BUSCAR_WEB o TIENDA_ORDEN_PEDIDO_PRODUCTOS_CONSULTAR_WEB con el código de un pedido de cuenta existente
  Entonces la respuesta es la denegación canónica y no contiene datos personales ni productos

Escenario: consultas por CLIENTE_ID sin sesión
  Dado una llamada directa sin sesión
  Cuando se llama a E-3, E-4 o E-5 con el teléfono o CLIENTE_ID de una cuenta existente
  Entonces la respuesta es la denegación canónica

Escenario: sesión caducada o manipulada
  Dado un token de sesión caducado, con firma inválida o de otra cuenta
  Cuando se repiten los dos escenarios anteriores
  Entonces el resultado es el mismo que sin sesión

Escenario: la cookie CLIENTE_ID no da identidad
  Dado una llamada sin sesión que solo lleva la cookie CLIENTE_ID con el código de una cuenta
  Cuando se consulta cualquiera de E-1 a E-8
  Entonces no se devuelve ningún dato de esa cuenta
```

### HU-04: estado del pago al volver de Azul sin sesión válida (Must)
```gherkin
Escenario: pago confirmado, sin sesión, mismo navegador
  Dado que un cliente inició un pago en Azul desde este navegador hace menos del plazo de validez (P-02)
  Y su sesión no es válida al volver
  Cuando la página de retorno consulta el estado
  Entonces ve uno de estos estados: confirmado, pendiente de confirmar o no confirmado
  Y como mucho el código visible del pedido y el importe cobrado (P-03)
  Y la respuesta no contiene ningún dato personal, ni la lista de productos, ni el destino

Escenario: pago pendiente
  Dado que Azul todavía no confirmó el pago
  Cuando se consulta el estado con la credencial válida
  Entonces el estado es "pendiente de confirmar" y la página indica cómo seguir (texto a definir por UX)

Escenario: invitar a iniciar sesión para el comprobante
  Dado que el estado es confirmado y el pedido pertenece a una cuenta
  Cuando no hay sesión válida
  Entonces la página ofrece iniciar sesión para ver el comprobante completo y vuelve a la misma pantalla tras el login

Escenario: sin regresión en la confirmación
  Dado el flujo actual de AZUL_PAGO_CONFIRMAR_WEB
  Cuando se completa un pago de prueba aprobado, uno rechazado y uno cancelado en el entorno de pruebas de Azul
  Entonces los 3 se registran igual que antes del cambio (pedido materializado solo en el aprobado)
```

### HU-05: solo quien inició el pago consulta su estado (Must)

Valoración de la propuesta del orquestador: `[Probable]` adecuada. Una credencial aleatoria emitida al preparar el pago y ligada a ese intento (y por tanto al pedido temporal) es la única prueba de posesión disponible sin sesión, porque el `OrderNumber` es una marca de tiempo y está en la URL, y el `CLIENTE_ID` es el teléfono. Condiciones de negocio que debe cumplir, sin fijar el mecanismo (lo decide el ADR):
- solo la tiene el navegador que inició el pago, y no viaja en la URL de ida ni de vuelta de Azul;
- es imprevisible, de corta duración (P-02) y sirve solo para leer el estado de ese intento;
- no da acceso a ningún otro dato ni endpoint, y no sustituye a la sesión.

Límite aceptado `[Probable]`: si el cliente vuelve de Azul en otro navegador o dispositivo, o borra los datos del navegador, no tiene la credencial; verá el mensaje genérico de HU-04 y podrá iniciar sesión (cuenta) o usar HU-09 (invitado, si se aprueba).

```gherkin
Escenario: con la credencial correcta
  Dado un intento de pago preparado desde el navegador N
  Cuando N consulta el estado de ese intento antes de que caduque la credencial
  Entonces recibe el estado de HU-04

Escenario: número de orden sin credencial
  Dado un tercero que conoce el OrderNumber y el CustomOrderId de un pago ajeno
  Cuando consulta el estado sin credencial, con una credencial inventada o con la credencial de otro intento suyo
  Entonces recibe una respuesta idéntica a la de un número de orden que no existe
  Y no recibe estado, pedido, cliente, clave de idempotencia ni CustomOrderId

Escenario: credencial caducada
  Dado que pasó el plazo de validez (P-02) desde que se preparó el pago
  Cuando N consulta el estado solo con la credencial
  Entonces recibe la respuesta de "no disponible" sin datos y se le ofrece iniciar sesión

Escenario: el CLIENTE_ID del request no da acceso
  Dado una llamada directa a AZUL_PAGO_ESTADO_WEB con el CLIENTE_ID correcto del propietario y su OrderNumber, sin credencial ni sesión
  Cuando se consulta el estado
  Entonces se deniega igual que en "número de orden sin credencial"

Escenario: la clave de idempotencia del request no sirve para buscar
  Dado una llamada directa con un IDEMPOTENCY_KEY de otro pago
  Cuando se consulta el estado
  Entonces no se devuelve el estado de ese otro pago

Escenario: la credencial no está en la URL
  Dado los registros de IIS y del proxy durante un pago de prueba completo
  Cuando se buscan en las URL registradas el valor de la credencial
  Entonces hay 0 apariciones

Escenario: límite de intentos en el backend
  Dado una misma IP que consulta el estado con credenciales inválidas
  Cuando supera el umbral de intentos fallidos (propuesta: 20 en 10 minutos, P-05)
  Entonces el backend rechaza las siguientes consultas de esa IP durante el periodo de bloqueo, aunque se llame de forma directa
```

### HU-06: comprobante completo solo para el dueño (Must)
```gherkin
Escenario: sesión de la cuenta propietaria
  Dado que la cuenta A tiene sesión válida y el pago confirmado es suyo
  Cuando vuelve de Azul
  Entonces ve el comprobante con productos, total, coste de envío y destino

Escenario: sesión de otra cuenta
  Dado que la cuenta B tiene sesión válida y conoce el OrderNumber de un pago de A
  Cuando consulta el estado
  Entonces recibe la respuesta de "no existe" de HU-05
  Y no recibe comprobante

Escenario: credencial sin sesión no da comprobante
  Dado el navegador N con la credencial válida y sin sesión
  Cuando consulta el estado de un pago confirmado
  Entonces no recibe productos, destino ni CLIENTE_ID (solo lo de HU-04)
```

### HU-07: pedido temporal (Must)
```gherkin
Escenario: pedido temporal de una cuenta
  Dado una llamada directa a TIENDA_PEDIDO_TEMPORAL_BUSCAR_WEB con el CLIENTE_ID de la cuenta A
  Cuando no hay sesión o la sesión es de la cuenta B
  Entonces la respuesta es la denegación canónica, sin dirección ni cupón

Escenario: la propia cuenta
  Dado que la cuenta A tiene sesión válida
  Cuando su checkout consulta su pedido temporal
  Entonces recibe sus datos y el checkout funciona igual que antes (pago Azul y contra entrega de prueba completados)

Escenario: carrito de invitado
  Dado un pedido temporal de un carrito de invitado CT…
  Cuando se consulta
  Entonces se aplica la regla que decida el dueño en P-06 y el checkout de invitado no se rompe
```

### HU-08: nivel de precio en el catálogo (Should)
```gherkin
Escenario: sin sesión con CLIENTE_ID de una cuenta
  Dado una llamada a TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB sin sesión y con el CLIENTE_ID de una cuenta de nivel 3
  Cuando se consulta el catálogo
  Entonces los precios son los del invitado, iguales a los de CLIENTE_ID "0"
  Y la respuesta no es un error

Escenario: sesión propia
  Dado que la cuenta de nivel 3 tiene sesión válida
  Cuando consulta el catálogo
  Entonces ve sus precios de nivel 3, igual que antes del cambio

Escenario: caché anónima intacta
  Dado el catálogo anónimo cacheado
  Cuando llegan peticiones sin sesión con CLIENTE_ID de cuentas
  Entonces se sirven desde la misma caché anónima y no se crean entradas por cuenta
```

### HU-09: consulta de invitado (Could, depende de P-04)
```gherkin
Escenario: código y dato de contacto correctos
  Dado un pedido de invitado con código C y el dato de contacto D registrado en el pedido (P-04)
  Cuando el invitado introduce C y D
  Entonces ve el estado del pedido, sin dirección completa ni teléfono completo

Escenario: datos incorrectos
  Dado un código existente con un dato de contacto incorrecto, o un código inexistente
  Cuando el invitado los introduce
  Entonces el mensaje es idéntico en los dos casos

Escenario: límite de intentos
  Dado un mismo código o una misma IP
  Cuando se superan los intentos fallidos permitidos (propuesta: 5 en 15 minutos, P-05)
  Entonces las siguientes consultas se rechazan durante el bloqueo sin indicar si el código existe
  Y el límite se aplica también en llamadas directas al backend

Escenario: no sirve para pedidos de cuenta
  Dado un pedido que pertenece a una cuenta
  Cuando se consulta por la vía de invitado
  Entonces se responde como inexistente y se ofrece iniciar sesión
```

### HU-10: asesores y admin (Must)
```gherkin
Escenario: inventario previo
  Dado el código del admin (controladores, vistas y scripts) y de cualquier otro cliente interno
  Cuando se buscan llamadas a los 8 endpoints E-1 a E-8 de la tienda
  Entonces el ADR registra el resultado con archivo y línea, o "0 usos"

Escenario: sin regresión
  Dado un asesor con sesión en el admin
  Cuando consulta pedidos web, su detalle, la facturación y la asignación de delivery de 3 pedidos de prueba
  Entonces obtiene los mismos datos que antes del cambio
```

### HU-11: tienda MVC antigua (Must)
```gherkin
Escenario: consultas de cuenta sin JWT
  Dado la tienda MVC antigua, que no envía JWT
  Cuando una cuenta abre sus pedidos o el detalle de una orden
  Entonces el backend responde la denegación canónica, sin error 500 ni excepción en el registro

Escenario: decisión registrada
  Dado el README del backend y Pendientes
  Cuando se revisan tras la entrega
  Entonces indican qué pantallas de la tienda MVC dejan de funcionar y enlazan a la retirada pendiente
```

### HU-12: denegaciones uniformes, sin URL y con registro (Should)
```gherkin
Escenario: forma única
  Dado los 8 endpoints E-1 a E-8
  Cuando cada uno deniega
  Entonces todos usan la misma forma de denegación y ninguno devuelve data distinto de vacío

Escenario: sin códigos en la URL
  Dado las consultas de pedidos por código o por cliente
  Cuando se llaman con el código o el CLIENTE_ID en la query string
  Entonces no devuelven datos (solo se aceptan en el cuerpo de la petición)

Escenario: registro de denegaciones
  Dado 50 consultas denegadas seguidas desde una IP
  Cuando se revisa el registro del servidor
  Entonces aparecen las 50 con fecha, endpoint y motivo
  Y no aparece ningún dato personal, código de cliente completo ni credencial
```

### HU-13: códigos no secuenciales (Won't)
Sin criterios en esta iteración. El riesgo queda cubierto si se cumplen HU-02, HU-03 y HU-05. Ver P-07.

## 4. Prioridad MoSCoW (resumen)

- **Must**: HU-01, HU-02, HU-03, HU-04, HU-05, HU-06, HU-07, HU-10, HU-11.
- **Should**: HU-08, HU-12.
- **Could**: HU-09 (solo si P-04 confirma que existen pedidos de invitado sin cuenta).
- **Won't**: HU-13.

Orden recomendado `[Probable]`: HU-10 (inventario) → HU-01, HU-02, HU-03 y HU-07 → HU-04, HU-05 y HU-06 (pago, una sola entrega coordinada frontend + backend) → HU-12 → HU-08 → HU-09.

## 5. Fuera de alcance

- Los callbacks `AZUL_PAGO_CONFIRMAR_WEB` / `_PRUEBA` (protegidos hoy por hash y pedido temporal). Solo entra su no regresión (HU-04).
- Cambiar el formato de los códigos de pedido, de carrito `CT…` o del `OrderNumber` de Azul (HU-13).
- Quitar los dígitos del teléfono del `CustomOrderId` enviado a Azul (hallazgo colateral; ver P-08).
- Firmar o retirar la cookie `CLIENTE_ID` (hallazgo Mayor ya registrado en Pendientes, con su propio `/fix`). Esta spec solo exige que no dé identidad en E-1 a E-8.
- Resto del C-2 en Pendientes: mutaciones del carrito sin `usedCartCode`, `CD_Carrito.IsCtCode`, reemplazo atómico de `ensureCheckoutCartItemsSynchronized`, `fetchItems` de carritos ajenos y `/api/account/bootstrap`.
- `TIENDA_BONOS_CLIENTE_BUSCAR_WEB` (`TiendaController.cs` L2540), que también recibe `CLIENTE` del request: hallazgo colateral, ver P-09.
- Retirar la tienda MVC antigua o redirigirla a Next.
- Cambios en el admin.

## 6. Riesgos

| ID | Riesgo | Certeza | Mitigación en la spec |
|---|---|---|---|
| R-1 | Hoy se puede volcar toda la base de pedidos (direcciones y teléfonos) recorriendo `OR1…ORn` / `P1…Pn` contra el backend público. | `[Seguro]` | HU-02, HU-03 |
| R-2 | Con el teléfono de una persona se obtiene su historial y sus direcciones (E-3 a E-6). | `[Seguro]` | HU-01, HU-03, HU-07 |
| R-3 | El estado de un pago y su comprobante se obtienen con el `OrderNumber`, que es una marca de tiempo y está en la URL de retorno. | `[Seguro]` | HU-05, HU-06 |
| R-4 | Un cliente que vuelve de Azul en otro navegador no tiene la credencial y no ve el estado sin iniciar sesión. Puede generar consultas a soporte o pagos repetidos. | `[Probable]` | Mensaje de HU-04 e inicio de sesión; HU-09 para invitados. Medir con M-6. |
| R-5 | Romper "Mis pedidos", el checkout o el retorno de Azul si el frontend y el backend se despliegan desordenados. | `[Probable]` | El ADR fija el orden de despliegue (precedente D-3 del ADR 012). |
| R-6 | Un uso no inventariado de E-1…E-8 (admin, scripts, integraciones) deja de funcionar. | `[Especulando]` | HU-10 (inventario previo). |
| R-7 | Los carritos y pedidos temporales de invitado `CT…` siguen siendo legibles con su código secuencial (riesgo residual del C-2). | `[Seguro]` | P-06 |
| R-8 | La tienda MVC antigua deja de mostrar pedidos a las cuentas. | `[Probable]` | HU-11 (aceptado por precedente) |
| R-9 | El límite de intentos del BFF actual da falsa sensación de protección. | `[Seguro]` | HU-05 y HU-09 exigen el límite también en el backend. |

## 7. Métrica de éxito

| ID | Métrica | Valor actual | Objetivo |
|---|---|---|---|
| M-1 | Endpoints de E-1 a E-8 que devuelven datos de otra cuenta en una llamada directa sin sesión o con sesión ajena | 8 de 8 `[Seguro]` | 0 de 8 |
| M-2 | Pedidos ajenos obtenidos al recorrer 200 códigos consecutivos `OR…`/`P…` con la sesión de una cuenta de prueba | todos los existentes | 0 |
| M-3 | Campos de datos personales en la respuesta de estado de pago sin sesión | al menos 4 (`clienteId`, `customOrderId`, `idempotencyKey` y el comprobante del BFF) | 0 |
| M-4 | Apariciones de la credencial de pago en URL de los registros de IIS y del proxy en un pago de prueba | n/a | 0 |
| M-5 | Casos de la matriz cuenta A / cuenta B / sin sesión / sesión caducada × E-1…E-8 cubiertos por tests automáticos en verde | 0 | 100 % |
| M-6 | Retornos de Azul legítimos (mismo navegador, dentro del plazo) que muestran el estado en la prueba manual de staging | sin medir | 10 de 10 |
| M-7 | Regresiones en "Mis pedidos", checkout (Azul y contra entrega) y admin en el checklist de staging | n/a | 0 |
| M-8 | Consultas con credencial inválida que el backend acepta tras superar el umbral de bloqueo (P-05) | sin límite | 0 |

## 8 bis. Decisiones del dueño (2026-11-02)

Spec **aprobada** por el dueño el 2026-11-02, con estas respuestas:

- **P-01**: sí a la credencial de corta duración ligada al intento de pago, con su límite (otro navegador o dispositivo debe iniciar sesión).
- **P-02**: 60 minutos.
- **P-03**: sin sesión solo se muestran el estado y el código `P…`, sin el importe.
- **P-04**: lo único que se puede consultar sin sesión de usuario, mediante una credencial, son los pedidos del flujo **"Continuar por WhatsApp"**. Ningún otro pedido se consulta sin sesión. HU-09 se reinterpreta así: aplica solo a esos pedidos, y el mecanismo de la credencial (sin teléfono como segundo factor) lo define el ADR.
- **P-05**: sí a los límites (20 en 10 min por IP para el estado del pago; 5 en 15 min para la consulta sin sesión), aplicados en el backend y no solo en el BFF.
- **P-06**: se acepta por ahora el riesgo de los pedidos temporales y carritos `CT…`; queda en Pendientes.
- **P-07**: códigos de pedido no secuenciales en una iteración posterior.
- **P-08**: se registra en Pendientes que el `CustomOrderId` enviado a Azul lleva el teléfono.
- **P-09**: `TIENDA_BONOS_CLIENTE_BUSCAR_WEB` entra en esta feature.
- **P-10**: en el catálogo sin sesión con un `CLIENTE_ID` de cuenta, precio de invitado sin error.

## 8. Preguntas abiertas para el dueño

- **P-01** ¿Aceptas la propuesta de credencial de corta duración ligada al intento de pago (HU-05) y su límite (otro navegador o dispositivo no ve el estado sin iniciar sesión, R-4)?
- **P-02** ¿Qué plazo de validez tiene esa credencial? Propuesta: 60 minutos desde que se prepara el pago. Un plazo mayor amplía la ventana de uso de una credencial robada; uno menor puede dejar sin estado a quien tarda en pagar.
- **P-03** Sin sesión, ¿qué se muestra exactamente además del estado? ¿El código visible del pedido (`P…`)? ¿El importe cobrado? Ninguno es dato personal, pero el código es secuencial.
- **P-04** ¿Existen hoy pedidos de clientes sin cuenta (invitados) que necesiten consultarse después? El SP de contra entrega exige que el cliente exista en `CLIENTE`, y el registro por WhatsApp crea fichas. Si existen, ¿qué dato de contacto vale como segundo factor? El teléfono es el propio `CLIENTE_ID` y puede conocerlo un tercero; la alternativa es enviar un enlace o código al correo o WhatsApp del pedido.
- **P-05** Umbrales de límite de intentos: ¿confirmas 20 consultas fallidas en 10 minutos por IP para el estado de pago y 5 en 15 minutos por código o IP para invitados?
- **P-06** Pedidos temporales y carritos de invitado `CT…`: ¿se aceptan como riesgo residual (código secuencial, sin sesión posible) o se exige también una credencial para leerlos?
- **P-07** ¿Quieres en una iteración posterior códigos de pedido no secuenciales para lo que ve el cliente? Afecta a facturación, etiquetas y admin, que usan `P + CODIGO_ID`.
- **P-08** El `CustomOrderId` que se envía a Azul incluye los últimos 12 dígitos del teléfono del cliente. ¿Se registra como pendiente aparte?
- **P-09** `TIENDA_BONOS_CLIENTE_BUSCAR_WEB` recibe `CLIENTE` del request y devuelve los cupones del cliente. ¿Se incluye en esta feature (Should) o va a Pendientes?
- **P-10** HU-08: sin sesión y con un `CLIENTE_ID` de cuenta, ¿confirmas mostrar precios de invitado (sin error) en vez de pedir el inicio de sesión?

Spec lista para aprobación del dueño.

Proyecto: [[KOC]]
