---
tags: [kelor, adr]
tipo: adr
proyecto: "Kelor Original Clothing"
estado: pendiente de aprobación (revisión 4, con las decisiones del dueño P-1 a P-12)
fecha: 2026-10-29
---

# ADR 016: identidad del cliente por CODIGO = teléfono (WhatsApp, registro / "He comprado antes", OTP y login)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|KOC]] · Spec (aprobada): [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - whatsapp-cliente-existente-filas-anuladas|Spec - whatsapp-cliente-existente-filas-anuladas]]

Relacionadas: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 009 - checkout-registro-cliente-existente-estado|ADR 009]], [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 011 - carrito-checkout-whatsapp|ADR 011]], [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - registro-web-cliente-duplicado|Fix - registro-web-cliente-duplicado]], [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - deteccion de cliente existente|Aprendizaje - deteccion de cliente existente]].

**Diagnóstico.** Hoy la identidad del cliente se decide en cuatro sitios, cada uno con su propio criterio:
- El bloqueo de "cuenta restringida" mira la fila más reciente que coincide por correo, contacto, código o celular.
- WhatsApp solo busca entre las filas activas y exige que coincidan exactamente el correo y el celular.
- El registro compara contra todas las filas que no están anuladas.

Ninguno aplica la regla de Kelor (CODIGO = teléfono).

La solución tiene cuatro piezas:
- **Una función pura única** que resuelve la identidad a partir de las filas candidatas.
- **Un SP de solo lectura** que lee esas filas.
- **Una función SQL en línea** que calcula si cada fila está en baja real o pendiente de activación. La usan también la activación por enlace y la defensa del alta.
- **Adaptadores pequeños, también puros,** con los que cada uno de los cuatro flujos traduce el resultado.

La lógica actual solo se conserva para los clientes cuyo CODIGO no es un teléfono (D-11).

---

## 0. Decisiones del dueño sobre este ADR (2026-10-29)

| ID | Decisión | Cómo se aplica |
|---|---|---|
| P-1 | Sí. WhatsApp sigue exigiendo la casilla "He comprado antes" en `Coincidencia` y `SoloTelefono`, como hoy. | 2.5, `MapearWhatsapp`. |
| P-2 | **Las altas web pendientes de activar no son baja real.** Solo es baja real la ficha marcada como ANULADO (en NOMBRE, CORREO o CLAVE) o desactivada por el admin. | 2.2, 2.6. |
| P-3 | Sí. D-11 prevalece sobre HU-06 esc. 2 cuando las otras filas tienen un CODIGO que no es teléfono. | Tabla 2.4, fila 7. |
| P-4 | Sí. El perfil (`CLIENTE_MODIFICAR_TIENDA_WEB`) queda fuera de alcance; el orquestador abre un pendiente aparte. | 2.5. |
| P-5 | Sí. DataBaseMs pasa de 1.0.0 (línea base) a 1.1.0. | DB-4. |
| P-6 | Confirmado. En el registro, `SoloTelefono` lleva a `VALIDACION_ASESOR_REQUERIDA`, sin OTP. | 2.5, `MapearRegistro`. |
| P-7 | Sí. Se acepta R-2. El teléfono se valida según el país; por ahora solo existe República Dominicana: `^(809\|829\|849)\d{7}$`. Un CODIGO de 10 dígitos con otro prefijo se trata como Legacy. | 2.1, 4.3, FE-1. |
| P-8 | "Pendiente de activación" **deja de depender del token**. Criterio base: `ACTIVO = 0`, `ESTADO = 'False'`, no ANULADO (NOMBRE, CORREO ni CLAVE), clave web hasheada (64 caracteres hexadecimales) y `PRIMER_INICIO = 1`. | 2.2, 4.3. |
| P-9 | En el login, si la ficha está pendiente y la clave es correcta, se muestra `activation_required` y **el servidor envía un enlace nuevo si no hay ninguno vigente**. La misma regla se aplica a `ACTIVACION_PENDIENTE` en el registro. | 2.5, 2.7. |
| P-10 | En WhatsApp, el pedido de una ficha pendiente se asocia a esa ficha. | 2.5. |
| P-11 | Si hay varias fichas vigentes con CODIGO = T, se elige así: 1) la que tiene el correo válido igual al escrito; 2) si ninguna, la que tiene clave web; 3) si no, la de CODIGO_ID más alto. | 2.2, tabla 2.4 (paso 0). |
| **P-12** | **Opción B.** Tiene tres partes:<br>a) Se excluyen de "pendiente" las fichas con algún token cuyo `RESULTADO_USO = 'activated'`.<br>b) Cuando el admin desactiva o anula una ficha, queda una marca en BD: `sp_Cliente_Estado` (al pasar a inactivo), `sp_Cliente_Eliminar` y `CLIENTE_ELIMINAR_WEB` ponen `PRIMER_INICIO = 0`.<br>c) `CLIENTE_ACTIVAR_TIENDA_WEB` solo activa fichas que cumplen el criterio de pendiente. Si la ficha está en baja real, el token se invalida y la activación falla con el mensaje que ya existe.<br>La interfaz del admin no cambia. | 2.2, 2.10, 4.3 (apartados 1 y 6 a 8), R-10. |

---

## 1. Contexto

### 1.1 Historias cubiertas
HU-01 a HU-10 (todas Must salvo HU-08, que es Should). HU-11 queda fuera (Won't).

### 1.2 Verificación del código actual

| Hallazgo | Evidencia | Certeza |
|---|---|---|
| El bloqueo ejecuta `SELECT TOP (1) … WHERE CORREO/CONTACTO/CODIGO/CELULAR = @c ORDER BY CODIGO_ID DESC` y bloquea si esa fila está inactiva o es ANULADO. Si no encuentra nada, recurre a las tablas de tokens. | `CD_Clientes.CLIENTE_BAJA_ADMIN_POR_CREDENCIAL_WEB` (L3693-3823), `IsClienteAdminDisabledState` (L703) | `[Seguro]` |
| `HasRestrictedAccountIdentity` se usa en WhatsApp, en el alta web, en la vinculación y en el perfil. No se usa en `…_REGISTRO_EXISTENTE_BUSCAR_WEB` ni en `…_SOLICITAR_OTP_WEB`. | `ClienteController.cs` L2010, L1465, L1685 y L1352 | `[Seguro]` |
| En el login, el bloqueo por credencial solo actúa cuando falla la autenticación. `CLIENTE_LOGIN_TIENDA_WEB` filtra por `CORREO` y `ACTIVO = 1`. | `AccesoController.cs` L718-811 | `[Seguro]` |
| WhatsApp busca en `CLIENTE_CONSULTA_ACTIVO_WEB` y exige que coincidan exactamente el correo y el celular. Si la ficha no tiene correo válido, da conflicto. Si coincide exactamente, actualiza la ficha sin comprobar el resultado. | L2015-2074 | `[Seguro]` |
| `CLIENTE_CONSULTA_IDENTIDAD_WEB` excluye las filas ANULADO y no devuelve `CONTACTO`. | SP | `[Seguro]` |
| Las dos defensas del alta web comparan contra todas las filas, también las ANULADO. Por eso impiden el alta que pide D-13. | `CD_Clientes.cs` L574-659 y L2100; SP `CLIENTE_INSERTAR_TIENDA_WEB` L23 | `[Seguro]` |
| **Alta web:**<br>- Inserta la fila con `ACTIVO = 0`, `ESTADO = 'False'`, la clave como hash SHA-256 en hexadecimal y `PRIMER_INICIO = 1`.<br>- `SendEmail_ACTIVACION_CLIENTE` crea un token válido 30 minutos.<br>- La activación (`CLIENTE_ACTIVAR_CON_TOKEN_WEB` → SP `CLIENTE_ACTIVAR_TIENDA_WEB`) exige `ESTADO = 'False' AND ACTIVO = 'False'` y pone a True **todas las filas con ese CODIGO** (`WHERE RTRIM(CODIGO)=RTRIM(@CODIGO)`). No toca `PRIMER_INICIO`.<br>- **Si la activación falla, se hace rollback y el token queda sin usar.** | SP `CLIENTE_ACTIVAR_TIENDA_WEB`, `CD_Clientes.cs` L2357-2470 | `[Seguro]` |
| **`PRIMER_INICIO` solo se pone a 0 en `CLIENTE_DIRECCIONES_TIENDA_INSERTAR_WEB`**, es decir, cuando el cliente guarda una dirección en "Mi cuenta". No lo modifican el login, la activación, el restablecimiento de clave, `sp_Cliente_Estado`, `sp_Cliente_Eliminar`, `CLIENTE_ELIMINAR_WEB` ni las ediciones del admin. | grep `PRIMER_INICIO` en `backend/` y `DataBaseMs/` | `[Seguro]` |
| **Quién lee `PRIMER_INICIO`:**<br>- El frontend Next.js solo lo copia a la sesión (`auth-bff.ts` L175-184, `authService.ts` L182-189, `auth-store.ts` L738). **Ningún componente lo usa.**<br>- La tienda MVC antigua (`CapaPresentacionTienda`, en desuso) lo guarda en la cookie `PRIMER_INICIO`. `Login.js` (`Primer_Inicio()`) redirige a la página de dirección si vale `'1'`, y a la portada si no. | grep en `frontend/` y `backend/CapaPresentacionTienda` | `[Seguro]` |
| **Desactivación por el admin** (`sp_Cliente_Estado`): actualiza `ACTIVO = @ACTIVO` y `ESTADO = 'True'/'False'`. No toca la clave ni `PRIMER_INICIO`. | SP | `[Seguro]` |
| **Anulación por el admin** (`sp_Cliente_Eliminar`, `CLIENTE_ELIMINAR_WEB`): pone NOMBRE, CORREO y CLAVE a `'ANULADO'`, `ACTIVO = 0` y `ESTADO = 'False'`. | SP | `[Seguro]` |
| La edición del admin (`CLIENTE_MODIFICAR_WEB`) pone `CLAVE = @CODIGO`, así que la ficha deja de tener un hash web. | SP | `[Seguro]` |
| `CLIENTE_MODIFICAR_TIENDA_TIENDA_WEB` (confirmación del OTP) actualiza con `WHERE CODIGO = @CODIGO`, es decir, todas las filas que comparten CODIGO. | SP L21-29 | `[Seguro]` |
| `ClienteController.CLIENTE_ACTIVAR_TIENDA_WEB` (L2539) es una acción pública que activa a partir de CODIGO y CORREO, **sin token**, con el mismo SP. | `ClienteController.cs` L2539-2548 | `[Seguro]` |
| `SendEmail_ACTIVACION_CLIENTE` es público y genera un enlace en cada llamada. | L4422-4460 | `[Seguro]` |
| Hoy, un alta pendiente que intenta iniciar sesión recibe `ACCOUNT_DEACTIVATED_ADMIN`. El texto `activationRequired` ya existe en el frontend. | `login/route.ts` L67-73, `AuthLoginForm.tsx` L260 | `[Seguro]` |
| `APP_CLIENTE_WHATSAPP_CONTACTO` guarda `RESULTADO` y `MENSAJE`, y el admin ya los muestra. El asesor abre el pedido mediante `CATALOGO_CARRITO_DETALLE_WEB`. | Tabla, `EcommerceController.cs` L3312-3340, `pedido-registros.init.js` L2694 | `[Seguro]` |
| Al escribir el teléfono, el frontend quita los caracteres no numéricos, recorta a 15 dígitos y acepta entre 10 y 15. | `CartCheckoutView.tsx` L5786, `AuthRegisterForm.tsx` L968, `auth-store.ts` L163-172 | `[Seguro]` |

---

## 2. Decisión

### 2.1 Regla de teléfono por país (P-7)
- **Backend:** `TelefonoReglas` (`CapaNegocio`) es un diccionario `pais → Regex`. Por ahora solo contiene `"DO" → ^(809|829|849)\d{7}$`, y DO es el país por defecto. `EsTelefonoValido(raw, pais = "DO")` valida el texto tal como llega, sin normalizarlo (solo hace trim).
- **Frontend:** `src/lib/phone-input.ts` replica el diccionario (`PHONE_RULES`, `DEFAULT_PHONE_COUNTRY = "DO"`, `isTelefonoValido`).
- **SQL:** la expresión equivalente está en la función de 4.3.
- **Añadir un país** solo requiere una entrada nueva en esos tres sitios. Hay tests espejo para que no se desalineen.

### 2.2 Vocabulario

| Predicado | Definición |
|---|---|
| `EsCodigoTelefonico(fila)` | `EsTelefonoValido(Trim(CODIGO), "DO")`. |
| `Anulado(fila)` | NOMBRE, CORREO o CLAVE vale `"ANULADO"` (con trim, sin distinguir mayúsculas). |
| `TieneClaveWeb(fila)` | La CLAVE tiene 64 caracteres hexadecimales. |
| **`PendienteActivacion(fila)`** (P-8 + P-12) | Se cumplen todas estas condiciones:<br>- `!ACTIVO`<br>- `Trim(ESTADO) = 'False'`<br>- `!Anulado`<br>- `TieneClaveWeb`<br>- `PRIMER_INICIO = 1`<br>- **No existe** ningún token de ese CODIGO en `APP_CLIENTE_ACTIVACION_TOKEN` con `RESULTADO_USO = 'activated'`. Si la tabla no existe, esta última condición se omite. |
| **`BajaReal(fila)`** | `Anulado`, o bien `!ACTIVO` y `!PendienteActivacion`. |
| `CorreoValido(x)` | `MailAddress` lo acepta **y** cumple `^[^@\s]+@[^@\s]+\.[^@\s]+$`. |
| **Ficha vigente** | Fila no anulada que está activa o pendiente de activación. |
| **Ficha de T** (P-11) | De las fichas vigentes con `Trim(CODIGO) == T`, se elige: 1) la que tiene el correo válido igual a C; 2) si no hay, la que tiene clave web; 3) si no, la de CODIGO_ID más alto. Cada paso solo se aplica si el anterior deja más de una candidata o ninguna. Si todas las filas de T están en baja real, la ficha se considera **en baja**. |
| **Fila legacy** (D-11) | `ACTIVO`, `!Anulado` y `!EsCodigoTelefonico`. |
| **Dueño del correo C** | La fila con `CORREO == C` (o la que se obtiene de los tokens de C) que **no** tiene a la vez CODIGO no telefónico y baja real. Se prefiere la vigente y, entre ellas, la de CODIGO_ID más alto. |
| **Rastro de T** | Alguna fila distinta de la ficha tiene T en los dígitos de CELULAR o CONTACTO, o en RNC. |

**Cómo cierra P-12 la contradicción de la revisión 3.** `PRIMER_INICIO = 1` solo significa que el cliente nunca guardó una dirección; no demuestra que la cuenta nunca se activara. P-12 lo resuelve en tres capas:
- **a) Evidencia por token.** Una cuenta activada por enlace tiene un token `activated`, así que no cumple el criterio de pendiente.
- **b) Marca del admin.** Desde el despliegue, toda desactivación o anulación pone `PRIMER_INICIO = 0`. Esa ficha queda fuera del criterio aunque no tenga ningún token.
- **c) Activación protegida.** Aunque una ficha se clasificara mal, el SP de activación solo reactiva las que cumplen el criterio, y lo hace con la misma función.
- Lo que queda sin cubrir se recoge en R-10.

**Por qué la marca es `PRIMER_INICIO`** `[Seguro]`:
- No exige cambiar el esquema y ya forma parte del criterio: ponerlo a 0 excluye la ficha directamente.
- `ESTADO` (`varchar(5)`) lo leen y escriben la activación (exige `'False'`) y el admin (`'True'` o `'False'`). Un valor nuevo afectaría a esos lectores.
- `RESTABLECER` ya tiene su propio significado (reinicio de clave).
- Efecto colateral: ver 2.10.

### 2.3 Función pura única: `IdentidadClienteResolver.Resolver`
Está en `backend/CapaNegocio/IdentidadClienteResolver.cs`. Es `public static`, no accede a la BD y la comparten los cuatro flujos. Recibe `PendienteActivacion`, `Anulado` y `TieneClaveWeb` como datos de cada fila, ya calculados por la función SQL de 4.3.

```csharp
// Contrato ilustrativo
public enum ResolucionIdentidad
{ Legacy, Restringida, CorreoDeOtraFicha, FichaCorreoDistinto, Coincidencia, SoloTelefono, SinFichaConRastro, Nuevo }

public sealed class IdentidadResultado
{
    public ResolucionIdentidad Resolucion;
    public IdentidadCandidato Ficha;
    public bool FichaPendienteActivacion;     // P-2/P-8/P-12
    public int FichasVigentesMismoCodigo;     // P-11
    public IdentidadCandidato DuenoCorreo;
    public string MotivoRestriccion;          // "FICHA_EN_BAJA" | "CORREO_DE_FICHA_EN_BAJA"
}

public static IdentidadResultado Resolver(
    IReadOnlyCollection<IdentidadCandidato> filas, string telefono /* "" en login por correo */, string correo);
```

### 2.4 Tabla de decisión (se aplica la primera fila que se cumpla)

| # | Condición (T = teléfono escrito, C = correo escrito) | Resolución | Base |
|---|---|---|---|
| 0 | *Paso previo:* elegir la ficha de T según P-11 (2.2) | — | P-11 |
| 1 | Hay filas con CODIGO = T, pero **ninguna** es vigente. Todas están en baja real: ANULADO, desactivadas por el admin, activadas por token o marcadas con `PRIMER_INICIO = 0`. | `Restringida` (FICHA_EN_BAJA) | D-01, P-2, P-12, HU-04 |
| 2 | Ficha vigente (activa o **pendiente**) con correo válido igual a C | `Coincidencia` | HU-01, HU-02 |
| 3 | Ficha vigente, y C tiene otro dueño en **baja real** | `Restringida` (CORREO_DE_FICHA_EN_BAJA) | D-10 |
| 4 | Ficha vigente, y C tiene otro dueño **vigente** | `CorreoDeOtraFicha` | D-10 |
| 5 | Ficha vigente con correo válido distinto de C | `FichaCorreoDistinto` | D-03, HU-07 |
| 6 | Ficha vigente sin correo válido | `SoloTelefono` | D-02 |
| 7 | No hay ficha de T, y alguna **fila legacy** coincide con T por CELULAR o con C por CORREO. Incluye los CODIGO de 10 dígitos que no empiezan por 809, 829 u 849. | `Legacy` | D-11, P-3, P-7 |
| 8 | No hay ficha de T, y C tiene un dueño en baja real | `Restringida` (CORREO_DE_FICHA_EN_BAJA) | D-10 |
| 9 | No hay ficha de T, y C tiene un dueño vigente | `CorreoDeOtraFicha` | D-10 |
| 10 | No hay ficha de T, y T deja rastro en otras filas | `SinFichaConRastro` | D-05, HU-05, HU-06 esc. 2 |
| 11 | Ninguna de las anteriores | `Nuevo` | HU-07 esc. 2 |

- Las demás fichas vigentes con el mismo CODIGO no cuentan como "dueño" del correo en las filas 3 y 4.
- En el login por correo (T vacío) solo se evalúan las filas 7 a 9.
- Si la credencial del login cumple la regla de 2.1, se trata como T y solo se aplica la fila 1.

### 2.5 Adaptadores por flujo

**`MapearWhatsapp(resultado, heCompradoAntes)`**

| Resolución | Respuesta (textos actuales) | ¿Pedido? | Cliente | Escritura en `CLIENTE` | `RESULTADO` del contacto |
|---|---|---|---|---|---|
| `Legacy` | La rama actual completa | Como hoy | Como hoy | Como hoy | Como hoy |
| `Restringida` | `RestrictedAccountMessage` | No | — | Ninguna | — |
| `CorreoDeOtraFicha` / `FichaCorreoDistinto` | El conflicto actual, con `REQUIERE_CLIENTE_EXISTENTE = false` | No | — | Ninguna | — |
| `Coincidencia` o `SoloTelefono` **sin** la casilla (P-1) | "Encontramos una compra anterior…", con `REQUIERE_CLIENTE_EXISTENTE = true` | No | — | Ninguna | — |
| `Coincidencia` con la casilla, ficha activa | Éxito | Sí | Ficha | Actualización best-effort, **solo por CODIGO_ID** | `CLIENTE_EXISTENTE` |
| `Coincidencia` con la casilla, ficha **pendiente** (P-10) | Éxito | Sí | Ficha | **Ninguna** | `CLIENTE_EXISTENTE` + "; ficha pendiente de activacion web" |
| `SoloTelefono` con la casilla | Éxito, mismo comprobante | Sí | Ficha | **Ninguna** (D-12) | `CLIENTE_EXISTENTE_SIN_CORREO` |
| `SinFichaConRastro` | Éxito, mismo comprobante (D-09) | Sí | Ninguno | **Ninguna** | `VALIDACION_IDENTIDAD` |
| `Nuevo` | Éxito | Sí | Ficha nueva | 1 INSERT | `CLIENTE_REGISTRADO` |

Si `FichasVigentesMismoCodigo > 1`, se añade a `MENSAJE` el texto "; hay N fichas con este CODIGO (se uso CODIGO_ID X)".

**`MapearRegistro(resultado, fichaTieneClaveWeb, pendiente)`**

| Resolución | BUSCAR / SOLICITAR_OTP / VINCULACIÓN (`ESTADO`) | Alta web (`CLIENTE_INSERTAR_TIENDA_WEB`) |
|---|---|---|
| `Legacy` | Lógica actual | Lógica actual |
| `Restringida` | `RestrictedAccountMessage` sin `ESTADO`, en los 6 endpoints | `RestrictedAccountMessage` |
| `CorreoDeOtraFicha` | `CORREO_EN_OTRA_CUENTA` | `CORREO_EN_OTRA_CUENTA` |
| `Coincidencia`, ficha **pendiente** | `CUENTA_WEB_EXISTENTE` | `{ resultado: 1, ESTADO: "ACTIVACION_PENDIENTE", mensaje: "" }`, sin INSERT ni UPDATE, más el reenvío de 2.7. La clave escrita no se guarda. |
| `Coincidencia`, ficha activa | Con clave web: `CUENTA_WEB_EXISTENTE`. Sin clave web: `OTP_REQUERIDO` | `CUENTA_WEB_EXISTENTE` / `ACTIVAR_CUENTA_EXISTENTE` |
| `FichaCorreoDistinto` | Con clave web: `CUENTA_WEB_EXISTENTE`. Sin clave web: `VALIDACION_ASESOR_REQUERIDA` | `CUENTA_WEB_EXISTENTE` / `ACTIVAR_CUENTA_EXISTENTE` |
| `SoloTelefono` | Con clave web: `CUENTA_WEB_EXISTENTE`. Sin clave web: **`VALIDACION_ASESOR_REQUERIDA`, sin OTP** (P-6) | `CUENTA_WEB_EXISTENTE` / `ACTIVAR_CUENTA_EXISTENTE` |
| `SinFichaConRastro`, `Nuevo` | `NO_ENCONTRADO`, es decir, alta normal (D-13) | INSERT con las defensas de 4.3 |

Además:
- **VERIFICAR y CONFIRMAR** (OTP) usan el mismo resolutor:
  - Solo continúan con `Coincidencia` sobre una ficha **activa** y sin clave web.
  - Con `Restringida`, devuelven `RestrictedAccountMessage`.
  - En cualquier otro caso, devuelven el texto actual "Conviertete en cliente KELOR…".
  - Con `Legacy`, siguen usando `FindActiveExacto`.
- CONFIRMAR actualiza solo la ficha resuelta, por CODIGO_ID (4.3, apartado 5).
- En la vinculación, `Principal` es la ficha de T.

**`MapearLogin(resultado, claveCoincide)`** (solo se aplica en la rama de autenticación fallida)

| Resolución | Respuesta |
|---|---|
| `Legacy` | `CLIENTE_BAJA_ADMIN_POR_CREDENCIAL_WEB` actual |
| `Restringida` | `ACCOUNT_DEACTIVATED_ADMIN` |
| Dueño del correo **pendiente** y clave correcta | `ACCOUNT_ACTIVATION_PENDING` y reenvío según 2.7 |
| Cualquier otro caso | `"Invalid credentials."` |

El perfil (`CLIENTE_MODIFICAR_TIENDA_WEB`) no cambia (P-4).

### 2.6 Qué pasa con una ficha pendiente de activación en cada flujo

| Flujo | Hoy | Con este ADR |
|---|---|---|
| WhatsApp | Cuenta restringida | El pedido se asocia a la ficha, que no se activa ni se modifica (con la casilla marcada) |
| Registro web con el mismo correo y teléfono | Cuenta restringida | `ACTIVACION_PENDIENTE`, y el servidor reenvía el enlace si no hay uno vigente |
| "He comprado antes" / OTP | `VALIDACION_ASESOR_REQUERIDA` | `CUENTA_WEB_EXISTENTE`, sin OTP |
| Login con la clave correcta | `ACCOUNT_DEACTIVATED_ADMIN` | `ACCOUNT_ACTIVATION_PENDING` (se muestra `activationRequired`) y reenvío |
| Login con una clave errónea | `ACCOUNT_DEACTIVATED_ADMIN` | "Invalid credentials." |
| Clic en el enlace de activación | Activa todas las filas con ese CODIGO | Activa **solo** la fila pendiente con ese CODIGO y correo. Una ficha en baja real **no** se activa (2.10). |

### 2.7 Reenvío del enlace de activación, decidido por el servidor (P-9)
1. Si no existe `APP_CLIENTE_ACTIVACION_TOKEN`, no se reenvía nada y la respuesta al cliente no cambia.
2. Dentro de una transacción se busca un token vigente para ese CODIGO:
   ```sql
   SELECT TOP (1) 1 FROM dbo.APP_CLIENTE_ACTIVACION_TOKEN WITH (UPDLOCK, HOLDLOCK)
   WHERE LTRIM(RTRIM(CLIENTE_CODIGO)) = @codigo AND USADO = 0 AND FECHA_EXPIRACION > SYSDATETIME()
   ```
3. **Si hay un token vigente**, no se reenvía.
4. **Si no lo hay**, se crea uno con la lógica de `CLIENTE_ACTIVACION_TOKEN_CREAR_WEB`, que invalida los anteriores. El token dura 30 minutos y se envía al **CORREO de la ficha**.
5. El correo se envía después del commit, con el helper `EnviarCorreoActivacion`. Ese helper se extrae de `SendEmail_ACTIVACION_CLIENTE` sin cambiar su comportamiento.
6. Si el envío falla, se registra con `Trace.TraceError` y la respuesta no cambia.

Decisiones asociadas:
- No se añade un campo `ENLACE_REENVIADO`: el texto que ve el cliente es el mismo en ambos casos.
- `auth-store.registerUser` deja de llamar a `enviarActivacionCliente` cuando recibe `ACTIVACION_PENDIENTE`.
- **Límite:** como máximo un correo por ficha cada 30 minutos por estas vías.
- **Riesgo de spam:** por la vía del alta, el titular podría recibir hasta unos 48 correos al día. El endpoint público `SendEmail_ACTIVACION_CLIENTE` queda en el pendiente de limitar la frecuencia.

### 2.8 Caso real
Con las filas 15672 (CODIGO 8097053899, activa, correo `,.`) y 15379 (CODIGO 17, ANULADO), la resolución es **`SoloTelefono`**:
- WhatsApp, con la casilla: el pedido se asocia a 8097053899.
- Registro y "He comprado antes": `VALIDACION_ASESOR_REQUERIDA`.
- Alta: `ACTIVAR_CUENTA_EXISTENTE`.
- OTP: no se envía.
- Login fallido: "Invalid credentials.".

### 2.9 Componentes y archivos

| Repo | Acción | Archivo | Propósito |
|---|---|---|---|
| backend | Crear | `CapaEntidad/IdentidadCandidato.cs` | DTO con `CODIGO_ID`, `CODIGO`, `NOMBRE`, `CORREO`, `CELULAR`, `CONTACTO`, `RNC_TEXTO`, `ACTIVO`, `ANULADO`, `PENDIENTE_ACTIVACION`, `TIENE_CLAVE_WEB`, `CLAVE_COINCIDE`, `POR_TOKEN`. **Nunca incluye la clave.** |
| backend | Crear | `CapaNegocio/TelefonoReglas.cs`, `CapaNegocio/IdentidadClienteResolver.cs` | 2.1 a 2.5, con XML-doc. |
| backend | Modificar | `CapaDatos/CD_Clientes.cs`, `CapaNegocio/CN_Clientes.cs` | Nuevos: `CLIENTE_IDENTIDAD_CANDIDATOS_WEB`, `ClienteConflictoAltaExiste`, `CLIENTE_ACTIVACION_REENVIAR_SI_NO_VIGENTE_WEB`, `CLIENTE_REGISTRO_EXISTENTE_CONFIRMAR_ID_WEB`. **En `CLIENTE_ACTIVAR_CON_TOKEN_WEB`, si el SP de activación rechaza la ficha, el token se marca como usado con `RESULTADO_USO = 'rejected_not_pending'` y se hace commit en lugar de rollback.** |
| backend | Modificar | `CapaPresentacionTienda/Controllers/ClienteController.cs` | Seam `IdentidadCandidatosProvider`. Integración en WhatsApp, alta, BUSCAR, SOLICITAR_OTP, VERIFICAR, CONFIRMAR y VINCULACION. Helper `EnviarCorreoActivacion`. |
| backend | Modificar | `CapaPresentacionTienda/Controllers/AccesoController.cs` | En la rama de autenticación fallida: `ACCOUNT_ACTIVATION_PENDING` y reenvío. |
| backend | Modificar | `CapaEntidad/Catalogo_Carrito_Detalle.cs`, `CapaDatos/CD_Catalogo.cs` | `VALIDACION_IDENTIDAD`. |
| backend (admin) | Modificar | `pedido-registros.init.js`, vista de contactos de WhatsApp | Aviso HU-08. La interfaz para desactivar o anular **no cambia** (P-12). |
| backend | Crear / Modificar | `IdentidadClienteResolverTests.cs`, `TelefonoReglasTests.cs`, `IdentidadClienteFlujosTests.cs`, `ActivacionReenvioTests.cs`, `ActivacionConTokenTests.cs`; ajustar los tests del fix anterior | Sección 7. |
| DataBaseMs | Crear | `migrations/<fecha>_cliente_identidad_por_codigo_telefono.sql`, su rollback y `tests/cliente_identidad_candidatos_web.sql` | 4.3, apartados 1 a 8. |
| DataBaseMs | Modificar | `store procedure/` (`CLIENTE_INSERTAR_TIENDA_WEB`, `CATALOGO_CARRITO_DETALLE_WEB`, `CLIENTE_ACTIVAR_TIENDA_WEB`, `sp_Cliente_Estado`, `sp_Cliente_Eliminar`, `CLIENTE_ELIMINAR_WEB` y los nuevos), la carpeta de funciones y `README.md` | Definiciones vigentes. SemVer 1.0.0 → 1.1.0. |
| frontend | Crear | `src/lib/phone-input.ts` y su test | 2.1. |
| frontend | Modificar | `AuthRegisterForm.tsx`, `CartCheckoutView.tsx`, `src/lib/auth-store.ts`, `app/api/auth/login/route.ts` | HU-10, P-2, P-9. |

### 2.10 Efectos de la marca `PRIMER_INICIO = 0` (P-12 b)
- **Frontend Next.js** `[Seguro]`: `primer_inicio` solo se copia de la respuesta del login a la sesión y ningún componente lo lee. Si el admin reactiva una ficha (`sp_Cliente_Estado` con `@ACTIVO = 1`), esta queda con `PRIMER_INICIO = 0` y **el cliente no nota ninguna diferencia**.
- **Tienda MVC antigua** (`CapaPresentacionTienda`, en desuso) `[Seguro]`: tras el primer login, `Login.js` lleva a la página de dirección si la cookie vale `'1'` y a la portada si no. Una ficha reactivada sin direcciones guardadas iría a la portada en lugar del formulario de dirección. Es un efecto menor `[Probable]`, porque esa tienda ya no se usa.
- **Reactivación por el admin:** `sp_Cliente_Estado` con `@ACTIVO = 1` **no** restaura `PRIMER_INICIO`. No hace falta, porque una ficha activa nunca se evalúa como pendiente. Si se vuelve a desactivar, sigue en 0 y cuenta como baja real.
- **Activación por enlace (P-12 c):**
  - `CLIENTE_ACTIVAR_TIENDA_WEB` solo actualiza, por CODIGO_ID, las filas con ese CODIGO y CORREO que tienen `PENDIENTE_ACTIVACION = 1` en la función. Así deja de activar todas las filas que comparten CODIGO.
  - Si ninguna cumple, devuelve `@RESULTADO = 0` con el mensaje actual `'El cliente no existe'`.
  - En ese caso, `CD_Clientes.CLIENTE_ACTIVAR_CON_TOKEN_WEB` marca el token como `rejected_not_pending` y devuelve el mensaje existente. No hay textos nuevos.
- **Acción pública `ClienteController.CLIENTE_ACTIVAR_TIENDA_WEB` (sin token):** el SP también la limita a fichas pendientes. Cerrarla queda fuera de alcance y se incluye en el pendiente de seguridad.

---

## 3. Alternativas descartadas

| # | Alternativa | Motivo |
|---|---|---|
| A | Parchear solo `CLIENTE_BAJA_ADMIN_POR_CREDENCIAL_WEB` | `[Seguro]` No resuelve el caso del correo `,.` ni cubre D-10, HU-05 ni HU-06. |
| B | Cuatro parches independientes | `[Seguro]` Repite la divergencia que causó el problema. |
| C | Resolver toda la identidad en T-SQL | `[Probable]` Son 11 ramas con prioridades y no admite tests unitarios rápidos. |
| D | Ampliar `CLIENTE_CONSULTA_IDENTIDAD_WEB` | `[Seguro]` Cambia la fuente de la que depende `Legacy`. |
| E | Limpiar los duplicados en la BD | `[Seguro]` Fuera de alcance; la consolidación queda pendiente (P-11). |
| F | Enviar el OTP al correo escrito | `[Seguro]` Permitiría apropiarse de la cuenta (P-6). |
| G | Distinguir "pendiente" por `ESTADO`/`ACTIVO` o por `RESTABLECER` | `[Seguro]` `sp_Cliente_Estado` deja los mismos valores. |
| H | Guardar la clave escrita en un alta pendiente | `[Seguro]` Permitiría fijar la clave de otra persona. |
| I | Decidir "pendiente" solo por los tokens | `[Seguro]` En dev no detecta ninguna ficha (anexo A). |
| J | Que el frontend decida el reenvío | `[Seguro]` No tendría límite. |
| K | Marcar la baja con un valor nuevo de `ESTADO` (p. ej. `'Baja'`) | `[Seguro]` La activación y el admin leen y escriben `ESTADO` con `'True'`/`'False'`; un valor nuevo los afectaría. `PRIMER_INICIO` no tiene lectores que influyan en la identidad ni en la activación (2.10). |
| L | Añadir una columna `BAJA_ADMIN` | `[Seguro]` Cambia el esquema, y P-12 permite evitarlo. |

---

## 4. Contratos

### 4.1 API pública de la tienda

| Endpoint | Request | Cambio en la respuesta | Errores |
|---|---|---|---|
| `POST Cliente/CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB` | `CELULAR` validado con la regla 2.1 | La forma no cambia (D-09). En `SinFichaConRastro`, `CODIGO = ""`. | Textos actuales. Si falla la consulta: `RegistroMensajeConsultaFallida`, sin crear filas. |
| `POST Cliente/CLIENTE_INSERTAR_TIENDA_WEB` | Igual | Nuevo `{ resultado: 1, ESTADO: "ACTIVACION_PENDIENTE", mensaje: "" }`, sin INSERT | Mismos textos |
| `…_BUSCAR_WEB` / `…_SOLICITAR_OTP_WEB` | Igual | Nuevo caso: `RestrictedAccountMessage` sin `ESTADO` | Mismos textos |
| `…_VERIFICAR_OTP_WEB` / `…_CONFIRMAR_WEB` / `…_SOLICITAR_VINCULACION_WEB` | Igual | La forma no cambia. CONFIRMAR solo actualiza la ficha resuelta. | Mismos textos |
| `POST Acceso/LoginJwt`, `Acceso/Index` | Igual | `mensaje` admite `ACCOUNT_ACTIVATION_PENDING` | — |
| BFF `frontend/app/api/auth/login` | — | `ACCOUNT_ACTIVATION_PENDING` → `activation_required` | — |
| `Cliente/CLIENTE_ACTIVAR_CON_TOKEN_WEB` (enlace) | Sin cambios | La forma no cambia. Si la ficha está en baja real: `resultado` falso, con el mensaje existente del SP o "No se pudo activar la cuenta.", y el token queda invalidado. | Textos existentes |
| `SendEmail_ACTIVACION_CLIENTE` | Sin cambios | Sin cambios | — |

### 4.2 Admin (asesor, HU-08)

- `CATALOGO_CARRITO_DETALLE_WEB` devuelve `data.VALIDACION_IDENTIDAD` con uno de estos valores: `""`, `"FICHA_SIN_CORREO"` o `"VALIDACION_IDENTIDAD"`.
- `pedido-registros.init.js` muestra un aviso con role `status`, insertado con `text()`:
  - `VALIDACION_IDENTIDAD`: "Pedido marcado para validación de identidad: no existe ficha con CODIGO = teléfono. Confirma la identidad antes de asignar o crear el cliente." Además muestra el nombre, el teléfono y el correo escritos.
  - `FICHA_SIN_CORREO`: "La ficha del cliente no tenía correo válido. Correo escrito por el cliente: {correo}. Actualiza la ficha solo tras validarlo."
- La lista de contactos de WhatsApp muestra etiquetas para los `RESULTADO` nuevos.
- El enlace público `/c/` no muestra la marca.
- Al desactivar o anular, las pantallas y las respuestas no cambian; solo cambia el efecto en la BD (`PRIMER_INICIO = 0`).

| `RESULTADO` | `MENSAJE` (traza interna, ≤ 250 caracteres) |
|---|---|
| `CLIENTE_EXISTENTE` (existente) | "Cliente reutilizado para gestion por WhatsApp.", más los sufijos de ficha pendiente o de duplicados cuando aplican |
| `CLIENTE_REGISTRADO` (existente) | "Cliente creado para gestion por WhatsApp." |
| `CLIENTE_EXISTENTE_SIN_CORREO` (nuevo) | "Cliente identificado por CODIGO = telefono; la ficha no tiene correo valido." |
| `VALIDACION_IDENTIDAD` (nuevo) | "Sin ficha con CODIGO = telefono; validar identidad antes de asignar cliente." |

### 4.3 Datos: una migración idempotente, sin cambios de esquema y sin tocar los datos existentes

La migración solo cambia cómo se comportarán a partir de ahora los SP del admin y de la activación. No ejecuta ningún `UPDATE` sobre filas existentes.

**1. Función en línea `dbo.CLIENTE_ESTADO_IDENTIDAD_WEB()`.** Es la única definición SQL de los predicados de 2.2. Devuelve, por `CODIGO_ID`, las columnas `CODIGO_TEL`, `ANULADO`, `CLAVE_WEB`, `PENDIENTE_ACTIVACION` y `BAJA_REAL`.

```sql
-- ilustrativo
PENDIENTE_ACTIVACION = CASE WHEN ISNULL(C.ACTIVO,0)=0
     AND LTRIM(RTRIM(ISNULL(C.ESTADO,'')))='False'
     AND <no anulado en NOMBRE/CORREO/CLAVE>
     AND LEN(LTRIM(RTRIM(ISNULL(C.CLAVE,''))))=64 AND LTRIM(RTRIM(C.CLAVE)) NOT LIKE '%[^0-9A-Fa-f]%'
     AND ISNULL(C.PRIMER_INICIO,0)=1
     AND NOT EXISTS (SELECT 1 FROM dbo.APP_CLIENTE_ACTIVACION_TOKEN T
                     WHERE LTRIM(RTRIM(T.CLIENTE_CODIGO)) = LTRIM(RTRIM(C.CODIGO)) AND T.RESULTADO_USO = 'activated')
   THEN 1 ELSE 0 END
```

Si `APP_CLIENTE_ACTIVACION_TOKEN` no existe, la migración crea la función **sin** la condición `NOT EXISTS` (rama `IF OBJECT_ID(...)` con `EXEC sp_executesql`) y no aborta.

**2. SP de solo lectura `dbo.CLIENTE_IDENTIDAD_CANDIDATOS_WEB(@TELEFONO VARCHAR(10) = '', @CORREO VARCHAR(170) = '', @CLAVE_HASH VARCHAR(64) = '')`.**
- Devuelve las columnas del DTO.
- `CLAVE_COINCIDE` = `@CLAVE_HASH <> '' AND Trim(CLAVE) = @CLAVE_HASH`. **Nunca devuelve `CLAVE`.**
- Filtra por cualquiera de estas condiciones: CODIGO = T; dígitos de CELULAR, CONTACTO o RNC = T; CORREO = C; o CODIGO histórico obtenido de los tokens de C (`POR_TOKEN`).

**3. `dbo.CLIENTE_INSERTAR_TIENDA_WEB`.** El INSERT y los textos no cambian. El `IF NOT EXISTS` evalúa las mismas condiciones que `ClienteConflictoAltaExiste`:

| Conflicto | Motivo |
|---|---|
| `Trim(CODIGO) = @CELULAR`, en cualquier estado | Una sola ficha por teléfono |
| CORREO igual en una fila que **no** cumpla a la vez `CODIGO_TEL = 0` y `BAJA_REAL = 1` | D-10 |
| CELULAR igual en una fila legacy activa | D-11, P-7 |

**4. `dbo.CATALOGO_CARRITO_DETALLE_WEB`.** Añade la columna `VALIDACION_IDENTIDAD VARCHAR(40)`.

**5. `dbo.CLIENTE_REGISTRO_EXISTENTE_CONFIRMAR_ID_WEB`.** Hace lo mismo que `CLIENTE_MODIFICAR_TIENDA_TIENDA_WEB`, pero con `WHERE CODIGO_ID = @CODIGO_ID AND ISNULL(ACTIVO,0) = 1`.

**6. `dbo.CLIENTE_ACTIVAR_TIENDA_WEB` (`CREATE OR ALTER`, misma firma; P-12 c).**

```sql
-- ilustrativo
UPDATE C SET ESTADO='True', ACTIVO='True'
FROM dbo.CLIENTE C INNER JOIN dbo.CLIENTE_ESTADO_IDENTIDAD_WEB() E ON E.CODIGO_ID = C.CODIGO_ID
WHERE RTRIM(C.CODIGO)=RTRIM(@CODIGO) AND RTRIM(C.CORREO)=RTRIM(@CORREO) AND E.PENDIENTE_ACTIVACION = 1;
IF @@ROWCOUNT > 0 SET @RESULTADO = 1 ELSE SET @MENSAJE = 'El cliente no existe';   -- texto existente
```

**7. `dbo.sp_Cliente_Estado` (P-12 b).** Añade `PRIMER_INICIO = CASE WHEN @ACTIVO = 0 THEN 0 ELSE PRIMER_INICIO END`. El resto (`ACTIVO`, `ESTADO` y mensajes) no cambia.

**8. `dbo.sp_Cliente_Eliminar` y `dbo.CLIENTE_ELIMINAR_WEB` (P-12 b).** Añaden `PRIMER_INICIO = 0` al `UPDATE` de anulación. Las validaciones previas y los mensajes no cambian. Esas fichas ya eran baja real por ANULADO; la marca solo lo refuerza.

**Rollback:**
- Restaura las definiciones anteriores de los apartados 3, 4, 6, 7 y 8, copiadas de `store procedure/`.
- Elimina 5, 2 y 1 con `DROP … IF EXISTS`.
- Los `PRIMER_INICIO = 0` que se escriban mientras esté desplegado no se revierten. No hace falta: solo hacen que esas fichas se traten como baja real (2.10).

**Test SQL** (`BEGIN TRAN … ROLLBACK`). Cubre:
- El caso real, D-10 y D-11 / P-7.
- P-8 / P-12:
  - Ficha pendiente sin token → pendiente.
  - Ficha pendiente con token `activated` → baja real.
  - `PRIMER_INICIO = 0` → baja real.
  - `CLAVE = 'ANULADO'` → baja real.
- Marca del admin:
  - **`sp_Cliente_Estado` con `@ACTIVO = 0` deja `PRIMER_INICIO = 0`.**
  - Con `@ACTIVO = 1` no toca `PRIMER_INICIO`.
  - **`sp_Cliente_Eliminar` y `CLIENTE_ELIMINAR_WEB` dejan `PRIMER_INICIO = 0`.**
- Activación:
  - **`CLIENTE_ACTIVAR_TIENDA_WEB` sobre una ficha pendiente activa solo esa fila**, aunque haya un duplicado activo con el mismo CODIGO.
  - **Sobre una ficha desactivada por el admin devuelve `@RESULTADO = 0` y no cambia ninguna fila.**
- P-11.
- La defensa del INSERT.
- El SP 5.

**Orden de despliegue:** BD → backend → frontend. Si el backend se despliega sin la migración, falla cerrado.

---

## 5. Seguridad
1. **Autenticación y autorización:**
   - No se añaden endpoints.
   - La activación por enlace **ya no puede reactivar una ficha en baja real** (P-12 c).
   - La acción pública `CLIENTE_ACTIVAR_TIENDA_WEB` (sin token) queda limitada por el SP a fichas pendientes.
2. **Toma de cuenta:**
   - `SoloTelefono` nunca concede credenciales.
   - `ACTIVACION_PENDIENTE` no guarda la clave escrita.
   - El enlace solo se envía al correo de la ficha.
   - `ACCOUNT_ACTIVATION_PENDING` exige la clave correcta.
   - La confirmación del OTP no se propaga a las fichas duplicadas.
3. **Validación:** el teléfono se valida con la regla de país y el SQL va parametrizado. El hash de la clave nunca se devuelve.
4. **Fallar cerrado:**
   - WhatsApp y el registro no insertan nada si falla la consulta.
   - El login no bloquea.
   - Si el reenvío falla, la respuesta no cambia.
   - Si la activación se rechaza, el token se invalida.
5. **Enumeración y spam:** las respuestas mantienen su forma. El reenvío está limitado por la vigencia del token (2.7). El endpoint público `SendEmail_ACTIVACION_CLIENTE` queda en el pendiente de limitar la frecuencia.
6. **Secretos:** no se añade ninguno.

---

## 6. Plan de implementación

**Dependencias y paralelismo:**
- En paralelo desde el principio: DB-1, BE-1 y FE-1 a FE-5.
- BE-2 necesita el contrato de DB-1.
- BE-3 a BE-5 necesitan BE-1 y BE-2.
- BE-6 necesita DB-1.
- AD-1 y AD-2 necesitan BE-6.
- QA va al final.

### DataBaseMs (`backend-dev`)
- **DB-1:** migración con los apartados 1 a 8 de 4.3. Idempotente, sin `USE` y con la rama condicional para la tabla de tokens.
- **DB-2:** rollback y actualización de `store procedure/` (incluidos `CLIENTE_ACTIVAR_TIENDA_WEB`, `sp_Cliente_Estado`, `sp_Cliente_Eliminar` y `CLIENTE_ELIMINAR_WEB`) y de la carpeta de funciones.
- **DB-3:** `tests/cliente_identidad_candidatos_web.sql` con los casos de 4.3.
- **DB-4:** README con SemVer (1.0.0 → 1.1.0), política, fuente canónica (el README), historial y orden de despliegue. Debe indicar de forma explícita que los SP del admin ahora ponen `PRIMER_INICIO = 0`.

### Backend (`backend-dev`)
- **BE-1:** `IdentidadCandidato`, `TelefonoReglas` e `IdentidadClienteResolver`.
- **BE-2:** en CD/CN:
  - `CLIENTE_IDENTIDAD_CANDIDATOS_WEB`
  - `ClienteConflictoAltaExiste`
  - `CLIENTE_ACTIVACION_REENVIAR_SI_NO_VIGENTE_WEB`
  - `CLIENTE_REGISTRO_EXISTENTE_CONFIRMAR_ID_WEB`
  - **En `CLIENTE_ACTIVAR_CON_TOKEN_WEB`:** si el SP devuelve `RESULTADO = 0`, llamar a `MarkTokenAsUsed(…, "rejected_not_pending")` y hacer commit en vez de rollback; devolver `false` con el mensaje existente.
  - Cada uno con su seam.
- **BE-3:** WhatsApp (2.5).
- **BE-4:** registro y OTP en los 6 endpoints. `ACTIVACION_PENDIENTE` con reenvío y CONFIRMAR con el SP 5.
- **BE-5:** login (`MapearLogin` y reenvío).
- **BE-6:** `VALIDACION_IDENTIDAD`.
- **BE-7:** tests MSTest (sección 7) y ajuste de los tests del fix anterior. `dotnet test` en verde.
- **BE-8:** versión 1.2.1 → **1.3.0**.

### Admin del backend (`frontend-dev`, repo `backend`)
- **AD-1:** aviso en `pedido-registros.init.js`, con role `status` y contraste AA.
- **AD-2:** etiquetas de `RESULTADO`.
- La interfaz para desactivar y anular no cambia.

### Frontend (`frontend-dev`)
- **FE-1:** `phone-input.ts` con tests espejo.
- **FE-2:** en los tres campos de teléfono:
  - Conservar el valor tal como se escribe.
  - `inputMode="numeric"`, `pattern="(809|829|849)\d{7}"` y sin `maxLength`.
  - Mensaje ES "Escribe 10 dígitos que empiecen por 809, 829 u 849, sin espacios ni símbolos." / EN "Enter 10 digits starting with 809, 829 or 849, with no spaces or symbols.", con `aria-describedby` y `aria-invalid`.
  - Objetivo táctil de al menos 44 px.
- **FE-3:** `registerUser`: aplicar la regla del teléfono y no reenviar la activación cuando llega `ACTIVACION_PENDIENTE`.
- **FE-4:** el BFF de login traduce `ACCOUNT_ACTIVATION_PENDING` a `activation_required`. Comprobar que la vista de activación muestra el error existente cuando el token se rechaza.
- **FE-5:** tests de componentes y de `auth-store`. Lint, tsc y `npm test`.
- **FE-6:** versión 1.2.1 → **1.3.0**.

### QA (`qa-engineer`)
- **Q-1:** matriz de la sección 7.
- **Q-2:** conteo de solo lectura de `CLIENTE` antes y después:
  - WhatsApp: 0 filas nuevas y 0 modificadas.
  - Alta: +1.
  - `ACTIVACION_PENDIENTE`: 0.
  - CONFIRMAR con duplicado: 1 fila.
  - Activación con duplicado: 1 fila.
- **Q-3:**
  - HU-04: 12 de 12.
  - HU-09 caso real: 4 de 4.
  - P-2 de extremo a extremo.
  - P-9: un solo correo por vigencia.
  - **P-12:** desactivar una ficha en el admin deja `PRIMER_INICIO = 0` y la ficha recibe "cuenta restringida" en los 4 flujos. Un enlace de activación anterior de esa ficha devuelve el error existente, no la reactiva e invalida el token.
- **Q-4:**
  - Conversión de pedidos en el admin para los casos `VALIDACION_IDENTIDAD`, `FICHA_SIN_CORREO`, pendiente y duplicado (R-5).
  - Reactivar desde el admin una ficha marcada y comprobar que el cliente inicia sesión con normalidad (2.10).
- **Q-5:** sin regresiones en los ADR 009 y 011 ni en el checkout con pago.
- **Q-6:** README de los tres repos y nota de QA.

---

## 7. Plan de tests

### 7.1 Unitarios de `Resolver`

| ID | Filas | Entrada (T, C) | Esperado | HU / D |
|---|---|---|---|---|
| U-01 | **Caso real en dev:** 15672 {8097053899, activa, `,.`} + 15379 {17, ANULADO, inactiva, kelvinsax2031@gmail.com, CELULAR 8097053899} | 8097053899, kelvinsax2031@gmail.com | `SoloTelefono`, ficha 15672 | HU-01, HU-03 |
| U-02 | U-01 + 15653 {17, ANULADO, CONTACTO 8097053899}; variante con RNC | igual | `SoloTelefono` | HU-01 |
| U-03 | U-01 con el CELULAR de la ficha vacío o igual a T | igual | `SoloTelefono` | D-01 |
| U-04 | Ficha {T, C} + N = 1, 2 o 5 filas posteriores con otro CODIGO | T, C | `Coincidencia` | HU-01 esc. 2 |
| U-05 | Ficha con CORREO `""`, `",."`, `"sin-arroba"` o `"nombre@"` | T, x@dominio.com | `SoloTelefono` | HU-02 |
| U-06 | Ficha con correo = C | T, C | `Coincidencia` | HU-02 |
| U-07 | Ficha en baja real: inactiva sin hash; inactiva con hash y `PRIMER_INICIO = 0`; `ESTADO = 'True'`; NOMBRE, CORREO o CLAVE = ANULADO | T, cualquiera | `Restringida` | HU-04, P-2, P-12 |
| U-08 | Ficha en baja real + fila activa con CELULAR = T | T, C | `Restringida` | HU-04 esc. 2 |
| U-09 | Fila inactiva en baja real más reciente + fila activa | T, C | Gana la activa | 2.2 |
| U-10 | Sin ficha; T en CELULAR o CONTACTO de 1 o 3 filas con otro CODIGO | T, C | `SinFichaConRastro` | HU-05 |
| U-11 | Ficha + 3 filas activas con otro CODIGO DO y CELULAR = T, en 10 órdenes distintos | T, C | Siempre la ficha | HU-06 |
| U-12 | Ficha con correo válido ≠ C | T, otro | `FichaCorreoDistinto` | HU-07 |
| U-13 | Sin filas | T, C | `Nuevo` | HU-07 |
| U-14 | Ana {8091111111, ana@x.com, activa} | 8292222222, ana@x.com | `CorreoDeOtraFicha` | D-10 |
| U-15 | Ana en baja real | igual | `Restringida` (CORREO_DE_FICHA_EN_BAJA) | D-10 |
| U-16 | Solo {CODIGO 17, ANULADO, CORREO C} | T, C | `Nuevo` | D-10 |
| U-17 | Fila legacy activa con CODIGO `18097053899`, `+18097053899`, `(829) 979-6586`, `OFERTA` o `7865551234` y CELULAR = T | T, C | `Legacy` | D-11, P-7 |
| U-18 | Fila legacy activa con CORREO = C | T, C | `Legacy` | D-11 |
| U-19 | Ficha + fila legacy con CELULAR = T | T, C | Se resuelve por la ficha | D-06 |
| U-20 | Login: solo el C de la fila 15379 | "", C | No restringida | HU-09 |
| U-21 | Login: C de una ficha DO en baja real; variante `POR_TOKEN` | "", C | `Restringida` | HU-04 |
| U-22 | Ficha **pendiente** {ACTIVO 0, ESTADO False, hash, `PRIMER_INICIO = 1`, sin token `activated`, CORREO = C} | T, C | `Coincidencia`, pendiente | P-8 |
| U-23 | Ficha pendiente con correo ≠ C | T, C' | `FichaCorreoDistinto`, pendiente | P-8 |
| U-24 | Dueño de C pendiente con otro teléfono | T2, C | `CorreoDeOtraFicha` | P-8, D-10 |
| U-25 | `TelefonoReglas`: rechaza 7 entradas y acepta 4, como en la revisión 3 | — | — | HU-10, P-7 |
| U-26 | `CorreoValido` | — | — | D-02 |
| U-27 | Dos fichas activas con CODIGO = T: A {100, correo C} y B {200, otro correo} | T, C | Gana A; `FichasVigentesMismoCodigo = 2` | P-11 |
| U-28 | Dos fichas activas sin C: A {100, con clave web} y B {200, sin clave} | T, C | Gana A | P-11 |
| U-29 | Dos fichas activas sin C ni clave: A {100} y B {200} | T, C | Gana B | P-11 |
| **U-30** | Como U-22, pero `PENDIENTE_ACTIVACION = 0` porque hay un token `activated` (lo calcula la función SQL; aquí se simula en el DTO) | T, C | `Restringida` (FICHA_EN_BAJA) | P-12 a |
| **U-31** | Como U-22, pero con `PRIMER_INICIO = 0` (marca del admin) | T, C | `Restringida` | P-12 b |

### 7.2 Adaptadores, reenvío y activación
- **`MapearWhatsapp`, `MapearRegistro` y `MapearLogin`:** como en la revisión 3.
- **`ActivacionReenvio`:**
  - Sin token vigente: crea uno y lo envía.
  - Con token vigente: no hace nada.
  - Con llamadas concurrentes: un solo correo.
  - Sin la tabla de tokens: no reenvía.
  - Si el envío falla: la respuesta es la misma.
- **`ActivacionConTokenTests` (P-12 c), con un seam sobre el SP:**
  - Token válido y SP con `RESULTADO = 1`: el token queda `activated` y la respuesta es OK.
  - **Token válido y SP con `RESULTADO = 0` (ficha en baja real):**
    - el token se marca como `rejected_not_pending` y se hace commit;
    - la respuesta es `false` con el mensaje existente;
    - una segunda llamada con el mismo token devuelve "Token ya fue utilizado." (texto existente).

### 7.3 Integración de controlador
- Caso real en los 4 flujos.
- HU-04: 12 de 12.
- P-2, P-8 y P-12 en los 4 flujos.
- HU-09 con alta.
- D-11 / P-7.
- P-11 en CONFIRMAR.
- Fallo cerrado.

### 7.4 SQL (DB-3)
Los casos de 4.3, incluidos "la desactivación del admin pone la marca" y "se rechaza la activación de una ficha en baja real".

### 7.5 Frontend
FE-1, FE-3, FE-4 y FE-5.

---

## 8. Riesgos y consecuencias

### Positivas
- `[Seguro]` Identidad, activación y defensa del alta comparten una sola regla y una sola fuente.
- `[Seguro]` Se desbloquean las 20 fichas de la línea base (a), y las altas pendientes tienen un camino de activación con límite. **Una ficha dada de baja por el admin ya no se puede reactivar mediante un enlace.**
- `[Seguro]` Ni la confirmación del OTP ni la activación tocan los duplicados del mismo CODIGO.

### Riesgos

| # | Riesgo | Certeza | Mitigación |
|---|---|---|---|
| R-1 | Los 129 clientes legacy de dev conservan la lógica actual, incluido el bloqueo falso. | `[Seguro]` | D-11. Pendiente de normalizar. |
| R-2 | Un cliente D-11 tiene que escribir un teléfono DO. | `[Probable]` | Aceptado (P-7). |
| R-3 | Una ficha DO desactivada por el admin pasa a "cuenta restringida" en "He comprado antes". | `[Seguro]` | HU-04 / HU-09. |
| R-4 | En dev hay 40 CODIGO DO con varias fichas activas. | `[Seguro]` | P-11. Las escrituras se hacen por CODIGO_ID. Consolidación pendiente. |
| R-5 | Conversión de pedidos sin cliente, de fichas pendientes o de duplicados. | `[Especulando]` | Q-4. |
| R-6 | Los dígitos se extraen con `REPLACE` sobre 6 separadores. | `[Probable]` | Efecto acotado. |
| R-7 | Recorrido completo de `CLIENTE` y un `NOT EXISTS` por cada candidata. | `[Probable]` | La función se evalúa sobre filas ya filtradas (en la activación, por CODIGO). |
| R-8 | Backend desplegado antes que la migración. | `[Seguro]` | Falla cerrado. |
| R-9 | El perfil conserva el bloqueo falso. | `[Seguro]` | Pendiente aparte. |
| R-10 | **Riesgo residual de P-12.** Afecta a una cuenta web que reúne cuatro condiciones:<br>1. se activó **antes de que existieran los tokens de activación** (antes de 2026-02; el primer token en dev es del 2026-02-23);<br>2. nunca guardó una dirección;<br>3. el admin la desactivó **antes del despliegue**;<br>4. por eso no tiene token `activated` ni la marca del admin.<br>Esa cuenta cumple el criterio de pendiente: puede recibir `activation_required` en lugar de "cuenta restringida" y **puede reactivarse con un enlace nuevo** que solo llega a su correo. En dev son, como máximo, las 39 de A-1 (22 de 2024 y 12 de 2025). No se puede distinguir cuáles son altas sin activar y cuáles son bajas del admin. A partir del despliegue, toda baja del admin lleva la marca. | `[Seguro]` (mecanismo); `[Especulando]` (cantidad real en producción) | Consulta A-6 (solo lectura) para que el asesor revise el listado antes o después del despliegue y vuelva a desactivar desde el admin las que deban seguir de baja; así reciben la marca. No se ejecuta ningún SQL que modifique datos. |
| R-11 | Las altas web pendientes reales con una dirección guardada (`PRIMER_INICIO = 0`) se tratan como baja. | `[Probable]`: sin la cuenta activa no se puede guardar una dirección | Un asesor la reactiva. |
| R-12 | La tienda MVC antigua no mostraría el formulario de dirección tras el primer login de una ficha reactivada por el admin (2.10). | `[Probable]` | Esa tienda está en desuso; en Next.js no hay efecto. |

---

## 9. Puntos abiertos

Ninguno. El dueño cerró P-1 a P-12 el 2026-10-29.

Versiones (SemVer, `/feature` → versión menor):
- backend 1.2.1 → **1.3.0**
- frontend 1.2.1 → **1.3.0**
- DataBaseMs **1.0.0** (línea base) → **1.1.0**

---

## Anexo A. Consultas de solo lectura en dev (`db_aa1fe7_kelordevelopment`)

Se ejecutan con `sqlcmd -C -N` y la contraseña en `SQLCMDPASSWORD`, tomada de `KELOR_DEV_DB_PWD` (nunca se imprime). Solo `SELECT`.

```sql
SET NOCOUNT ON;
;WITH C AS (
  SELECT CODIGO_ID, LTRIM(RTRIM(ISNULL(CODIGO,''))) AS COD, ISNULL(ACTIVO,0) AS ACTIVO,
         LTRIM(RTRIM(ISNULL(ESTADO,''))) AS ESTADO, ISNULL(PRIMER_INICIO,0) AS PRIMER_INICIO,
         CASE WHEN UPPER(LTRIM(RTRIM(ISNULL(NOMBRE,''))))='ANULADO' OR UPPER(LTRIM(RTRIM(ISNULL(CORREO,''))))='ANULADO'
                OR UPPER(LTRIM(RTRIM(ISNULL(CLAVE,''))))='ANULADO' THEN 1 ELSE 0 END AS ANULADO,
         CASE WHEN LEN(LTRIM(RTRIM(ISNULL(CLAVE,''))))=64 AND LTRIM(RTRIM(CLAVE)) NOT LIKE '%[^0-9A-Fa-f]%' THEN 1 ELSE 0 END AS CLAVE_WEB
  FROM dbo.CLIENTE),
F AS (
  SELECT C.*,
    CASE WHEN LEN(COD)=10 AND COD NOT LIKE '%[^0-9]%' AND LEFT(COD,3) IN ('809','829','849') THEN 1 ELSE 0 END AS COD_DO,
    CASE WHEN LEN(COD)=10 AND COD NOT LIKE '%[^0-9]%' THEN 1 ELSE 0 END AS COD_10,
    CASE WHEN EXISTS (SELECT 1 FROM dbo.APP_CLIENTE_ACTIVACION_TOKEN T WHERE LTRIM(RTRIM(T.CLIENTE_CODIGO))=C.COD) THEN 1 ELSE 0 END AS TIENE_TOKEN,
    CASE WHEN EXISTS (SELECT 1 FROM dbo.APP_CLIENTE_ACTIVACION_TOKEN T WHERE LTRIM(RTRIM(T.CLIENTE_CODIGO))=C.COD AND T.RESULTADO_USO='activated') THEN 1 ELSE 0 END AS TOKEN_ACTIVADO
  FROM C)
SELECT 'A-1' AS Q, CASE WHEN ANULADO=1 THEN '1_ANULADO'
       WHEN ESTADO='False' AND CLAVE_WEB=1 AND TIENE_TOKEN=1 AND TOKEN_ACTIVADO=0 THEN '2_PENDIENTE_ACTIVACION'
       WHEN CLAVE_WEB=1 AND TOKEN_ACTIVADO=1 THEN '3_WEB_ACTIVADA_LUEGO_DESACTIVADA'
       WHEN CLAVE_WEB=1 AND TIENE_TOKEN=0 THEN '4_CLAVE_WEB_SIN_TOKEN'
       ELSE '5_SIN_CLAVE_WEB_DESACTIVADA' END AS GRUPO, COUNT(*) AS N
FROM F WHERE ACTIVO=0 AND COD_DO=1
GROUP BY CASE WHEN ANULADO=1 THEN '1_ANULADO'
       WHEN ESTADO='False' AND CLAVE_WEB=1 AND TIENE_TOKEN=1 AND TOKEN_ACTIVADO=0 THEN '2_PENDIENTE_ACTIVACION'
       WHEN CLAVE_WEB=1 AND TOKEN_ACTIVADO=1 THEN '3_WEB_ACTIVADA_LUEGO_DESACTIVADA'
       WHEN CLAVE_WEB=1 AND TIENE_TOKEN=0 THEN '4_CLAVE_WEB_SIN_TOKEN'
       ELSE '5_SIN_CLAVE_WEB_DESACTIVADA' END;
```

Consultas complementarias (usan el mismo CTE):
- **A-2:** fichas pendientes según su último token.
- **A-3:** el grupo 4.
- **A-4:** CODIGO DO repetidos.
- **A-5:** CODIGO de 10 dígitos con otro prefijo, total de legacy y legacy con clave web.
- **A-6 (R-10, para revisión del asesor; no ejecutada):** listado de fichas que cumplen el criterio de pendiente (`ACTIVO = 0`, `ESTADO = 'False'`, no ANULADO, `CLAVE_WEB = 1`, `PRIMER_INICIO = 1`, `TOKEN_ACTIVADO = 0`), con `CODIGO_ID`, `COD`, `FECHA` y si tienen token. Las que el negocio sepa que son bajas se vuelven a desactivar desde el admin, lo que deja la marca puesta.

| Consulta | Resultado en dev |
|---|---|
| A-1 (grupos 1 a 5, con el criterio por tokens de la revisión 2) | Inactivas con CODIGO DO: 1_ANULADO = 3; 2_PENDIENTE_ACTIVACION = **0**; 3_WEB_ACTIVADA_LUEGO_DESACTIVADA = 0; 4_CLAVE_WEB_SIN_TOKEN = **35**; 5_SIN_CLAVE_WEB = 1 |
| A-2 | Sin filas (no hay pendientes con token) |
| A-3 | **35**, todas con `ESTADO = 'False'` |
| A-4 | **40 CODIGO DO repetidos (81 filas); en los 40 casos hay más de una fila activa** |
| A-5 (10 dígitos sin 809, 829 u 849; total legacy; con clave web) | 29 de 10 dígitos con otro prefijo (268, 347, 297, 284…); total legacy **129**; legacy con clave web hasheada: **3** |
| A-6 | Sin ejecutar (listado operativo, R-10) |

**Ejecutado por el orquestador el 2026-10-29 en `db_aa1fe7_kelordevelopment`, solo `SELECT`.** Datos complementarios:
- `APP_CLIENTE_ACTIVACION_TOKEN` en dev tiene **10 tokens** de 8 códigos, entre el 2026-02-23 y el 2026-04-15: 9 `activated` y 1 `expired`. Algunos `CLIENTE_CODIGO` tienen 11 dígitos (p. ej. `18492019391`).
- Inactivas, no ANULADO, con clave web hasheada y `ESTADO = 'False'`: 39, **todas con `PRIMER_INICIO = 1`** (22 de 2024, 12 de 2025 y 5 de 2026).
- **Con el criterio final (P-8 + P-12 a), las 39 se consideran "pendiente de activación"**, porque ninguna tiene token `activated` (A-1, grupo 3 = 0). Son la población del riesgo R-10.

ADR listo para aprobación del dueño

---
Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|KOC]]
