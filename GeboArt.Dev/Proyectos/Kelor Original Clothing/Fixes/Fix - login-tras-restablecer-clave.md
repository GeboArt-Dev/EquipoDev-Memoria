---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: cerrado (verificado en tiendafrontendtest el 2026-11-03)
fecha: 2026-11-03
---

# Fix: "Credenciales invalidas" al iniciar sesión tras restablecer la clave

- **Fecha**: 2026-11-03
- **Tipo**: /devfix (bugfix)
- **Estado**: **Resuelto en rama** (ver Actualización 4). Las secciones 2 a 5 y las Actualizaciones 1 a 3 quedan como histórico de hipótesis descartadas.
- **Rama**: `fix/login-tras-restablecer-clave` (backend, desde `origin/development` 4eda838). Sin cambios ni commits.

## 1. Síntoma
El dueño restableció la clave de `geboartdev@gmail.com` (cliente `18492019391`) con el flujo del Next y después el login responde "Credenciales invalidas". Token 26 de `APP_CLIENTE_PASSWORD_RESET_TOKEN`: creado 04:11:51, usado 04:13:02, `password_reset`.

## 2. Evidencia (solo SELECT en la BD de desarrollo; sin hashes ni claves)
- Filas de `CLIENTE` con CODIGO `18492019391` o correo `geboartdev@gmail.com`:
  - 15769: CODIGO `18492019391-DUP`, correo `dup.geboartdev@gmail.com`, ACTIVO=0.
  - 15771: CODIGO `18492019391`, correo `geboartdev@gmail.com`, ACTIVO=1, ESTADO=True, RESTABLECER=False, PRECIO=3, TIPO_CF=1, VENDEDOR=1 (los tres joins existen).
  - Solo 15771 coincide con CODIGO + correo del token, así que `CLIENTE_PASSWORD_RESET_CON_TOKEN_WEB` (resuelve por CODIGO + correo, prefiere activa con joins y actualiza por CODIGO_ID) solo pudo actualizar 15771. El duplicado no explica el fallo.
- La clave de 15771 mide 64 caracteres (hash), no es el hash de vacío, `undefined`, `null`, CODIGO ni correo, y ninguna otra fila comparte esa clave.
- Hipótesis 1 (ficha distinta): descartada. Hipótesis 3 (filtro de login): descartada. 15771 pasa `ACTIVO=1` y los 3 INNER JOIN.
- Hipótesis 2 (formato de hash): descartada en el código. Reset y login usan `NormalizeText` (trim) y `CN_Recursos.ConvertirSha256` (UTF-8, hex en minúsculas). El Next recorta igual (`sanitizeText`) y el proxy `/api/legacy` no transforma el cuerpo.
- Ejecutado `CLIENTE_LOGIN_TIENDA_WEB` (SP de solo lectura) con el hash almacenado de 15771: devuelve la fila, y las conversiones de `CD_Clientes.CLIENTE_LOGIN_TIENDA_WEB` (ACTIVO, RESTABLECER, CODIGO_ID) no fallan. La definición desplegada del SP coincide con `DataBaseMs/store procedure/`.
- No hay triggers en `CLIENTE`. No hay filas en `APP_CLIENTE_SEGURIDAD_OTP` de `LOGIN_WEB_SIGNIN` posteriores a 04:13 (la última es del 22/10, justo después de un reset que sí funcionó); un navegador de confianza podría saltarse el OTP, así que esto no es concluyente.

## 3. Texto "Credenciales invalidas"
- `AuthUtils`/`AuthLoginForm` lo muestran para el código `invalid_credentials`.
- El BFF (`app/api/auth/login/route.ts`, `resolveLoginFailureCode`) devuelve `invalid_credentials` por defecto ante **cualquier** fallo del backend que no reconozca: `resultado` 0 con otro mensaje (por ejemplo "JWT is not configured on server."), o una respuesta no JSON (`payload = {}`, caso de un 500 HTML).
- Por tanto el texto no prueba que la clave sea incorrecta.

## 4. Causa más probable (sin confirmar)
Asimetría de transporte entre las dos operaciones:
- el restablecimiento envía la clave en un cuerpo **JSON**, que `JsonValueProviderFactory` no pasa por la validación de peticiones de ASP.NET;
- el login la envía como **formulario** (`application/x-www-form-urlencoded`), donde el binding de MVC sí la valida (no hay `[ValidateInput(false)]` ni `[AllowHtml]` en el proyecto).

Una clave con `<` seguido de letra, `<!`, `</` o `&#` se guarda sin error y luego hace que `LoginJwt` lance `HttpRequestValidationException` (500 HTML), que el BFF muestra como "Credenciales invalidas". Es compatible con la evidencia pero **no está demostrada**: no se conoce la clave y el backend remoto está tras Cloudflare Access, así que no se probó.

## 5. Para confirmar (lo hace el dueño; la clave no sale de su equipo)
En SSMS contra la BD de desarrollo, sustituyendo `<CLAVE_NUEVA>` por la clave tal como la escribió (solo vale para claves ASCII):

```sql
SELECT CASE WHEN CLAVE = LOWER(CONVERT(varchar(64), HASHBYTES('SHA2_256', CONVERT(varchar(100), N'<CLAVE_NUEVA>')), 2))
            THEN 'IGUAL' ELSE 'DISTINTA' END AS RESULTADO
FROM dbo.CLIENTE WHERE CODIGO_ID = 15771;
```
- `IGUAL`: el restablecimiento funcionó y el fallo está en el login (revisar la salida del backend/IIS Express en el momento del intento: "potentially dangerous Request.Form value" confirma la causa de la sección 4). Plan de parche: `[ValidateInput(false)]` o `[AllowHtml]` solo para `CLAVE` en `LoginJwt`/`Index`, y que el BFF distinga respuestas no JSON de credenciales inválidas; test de regresión por reflexión + prueba del BFF.
- `DISTINTA`: algo alteró la clave entre el campo y el SP (o se escribió después); se reabre la investigación en el transporte del restablecimiento.

## 6. Pendientes derivados
- Consolidar `18492019391` / `-DUP` (ya en Pendientes); no es la causa de este fallo.
- BFF de login: no mapear a `invalid_credentials` los fallos no reconocidos (frontend; requiere autorización).

Proyecto: [[KOC]]

## Actualización (2026-11-03)
- **En local:** el dueño probó en localhost el restablecimiento y el inicio de sesión, y **funcionan**. Se descarta un fallo del código del restablecimiento y la hipótesis de los caracteres `<` y `&#` como causa general.
- **Diferencia de entorno:**
  - Nube: el frontend lee variables de entorno del pool IIS y el backend lee el archivo `tienda-staging.config`, junto al `Web.config`.
  - Local: `_secretos\backend-tienda.config` y `.env` del Next.
- **Hipótesis principal:** falta en la nube una clave del backend, sobre todo `JWT_SECRET`, o la app no puede leer el archivo.
  - El último OTP `LOGIN_WEB_SIGNIN` en la BD es del 22/10, anterior al traslado de secretos del 28-29/10 (fix 1.2.1).
  - Con `JWT_SECRET` ausente, `LoginJwt` responde "JWT is not configured on server.", y el BFF lo convierte en `invalid_credentials` ("Credenciales invalidas").
  - Además, desde la 2.0.0 (#236) **un valor `__X__` de la plantilla se trata como si faltara**.
- **Comprobar en la nube:** que `tienda-staging.config` tiene `JWT_SECRET`, `DB_CONEXION`, `SMTP_FROM_EMAIL` y `SMTP_FROM_PASSWORD` (el OTP del login se envía por correo) con valores reales, y que el pool lo lee.
- **Mejora pendiente:** que el BFF no convierta los fallos desconocidos del backend en `invalid_credentials`.

## Actualización 2 (2026-11-03, /devfix sobre `development`: backend da6e906, frontend 5763c9b)
Sondeos de solo lectura contra `https://tiendafrontendtest.kelororiginalclothing.com` (cuentas y tokens inexistentes; no se modificó ningún dato):
- **Backend accesible y con BD:** `/api/legacy/api/public/config` devuelve la configuración real de la BD, y `Acceso/LoginJwt` responde JSON (`{"resultado":0,"mensaje":"Invalid credentials."}`), no HTML.
- **`JWT_SECRET` configurado:** `Acceso/ValidateJwt` con un token falso responde "Invalid JWT signature." (si faltara, diría "JWT is not configured on server."). **Queda descartada la hipótesis principal de la Actualización 1.**
- **Código idéntico:** entre el código local que probó el dueño (backend 4eda838, frontend 9b0ede9) y `development`, no cambia `AccesoController` (login) ni el reset (`CLIENTE_RECUPERAR_CLAVE_CON_TOKEN_WEB`, `CD_Clientes.CLIENTE_PASSWORD_RESET_CON_TOKEN_WEB`, `postLegacyJson`, `resetPasswordWithToken`). Ambos recortan la clave y usan SHA-256 UTF-8 hex. Reset y login usan el mismo `LEGACY_MVC_BASE_URL` y una única cadena `DB_CONEXION`.
- **Conclusión:** el 401 sale de `TryAuthenticate`: `CLIENTE_LOGIN_TIENDA_WEB` no devuelve fila para correo + hash.
- **Dueño:** el reset en la nube mostró éxito (verde). El correo enlazaba a `http://localhost:3000/es/restablecer-clave?...` y el dueño cambió el dominio a mano a tiendafrontendtest.
- **Hallazgo lateral 1 (defecto):** en `CD_Clientes.CLIENTE_PASSWORD_RESET_CON_TOKEN_WEB`, con un token inexistente se llama a `transaction.Rollback()` dentro del `using` del `SqlDataReader` aún abierto. Por eso el endpoint responde "There is already an open DataReader associated with this Command which must be closed first." (reproducido 3/3 en la nube), y la UI lo muestra en rojo en lugar de "Token inválido". No cambia datos y no explica el 401, pero expone un mensaje interno.
- **Hallazgo lateral 2 (configuración):** `ECOMMERCE_FRONTEND_BASE_URL_TEST` vive en la BD, que comparten local y staging, y apunta a `localhost:3000`. Los correos de reset (y de activación, carrito, etc.) que envía staging enlazan a localhost.
- **Siguiente paso:** SELECT del dueño en SSMS (tokens de hoy, fichas con ese correo, coincidencia de hash sin mostrarlo y joins del login) y el campo `message` del cuerpo del 401 en DevTools.

## Actualización 3 (2026-11-03): causa acotada al entorno de la nube
- SELECT del dueño en DBeaver sobre `db_aa1fe7_kelordevelopment`:
  - Tokens 26-31 de hoy, todos usados; el último es el 31 (11:01, `password_reset`).
  - Ficha 15771: `ACTIVO=1`, la clave coincide con la nueva (`IGUAL`) y pasa los 3 joins del login.
  - Ficha 15769: ahora tiene el código `18492019392`, el mismo correo y `ACTIVO=0`. Clave `DISTINTA`; el SP la excluye.
- Réplica del SP con la clave: 1 fila. `ACTIVO` y `RESTABLECER` son `bit` sin NULL (`ACTIVO=1`, `RESTABLECER=0`), `PRIMER_INICIO=1`, `PRECIO=3`. **Se descarta una causa de datos o de conversión.**
- Login en localhost con la misma cuenta, clave y BD: **funciona**. El 401 de la nube tiene `message` "Invalid credentials.".
- **Mecanismo:** `CD_Clientes.CLIENTE_LOGIN_TIENDA_WEB` tiene `catch { lista = new List<Cliente>(); }`. Cualquier excepción del SP o de la conexión se convierte en lista vacía, y `LoginJwt` responde "Invalid credentials.". En la nube esa llamada falla, pero el reset funciona porque usa SQL en línea en la misma transacción, no el SP.
- **Hipótesis principal (la verifica el dueño):** `DB_CONEXION` de `tienda-staging.config` usa un usuario o catálogo distinto del local, sin `EXECUTE` sobre `dbo.CLIENTE_LOGIN_TIENDA_WEB` (o con otra diferencia de conexión). Encaja con que el último OTP `LOGIN_WEB_SIGNIN` sea del 22/10, anterior al traslado de secretos del 28-29/10.
- **Parche de código propuesto (pendiente de autorización):** registrar en `Trace` el tipo de la excepción y el número de `SqlException` en ese `catch`, sin datos sensibles. Corregir también el `Rollback()` con el `DataReader` abierto del reset (hallazgo lateral 1).

## Actualización 4 (2026-11-03): causa raíz confirmada y parche
- **Prueba decisiva del dueño (consola del navegador en tiendafrontendtest, con su clave):**
  - `POST /api/legacy/Acceso/LoginJwt` (proxy) → 200 `OTP_REQUIRED`: el backend acepta la clave.
  - `POST /api/auth/login` (BFF) → 401 `invalid_credentials`.
- **RCA:**
  - El backend de prueba está detrás de Cloudflare Access.
  - El proxy `/api/legacy` añade `CF-Access-Client-Id/Secret`, pero el BFF (`postLegacyForm` → `fetchLegacyUpstream`) no.
  - Access responde con su pantalla (no JSON), `route.ts` usa `payload = {}` y lo mapea a `invalid_credentials`.
  - En local no hay Access. También explica el 502 de `/api/legacy/health`.
  - Afecta además a refresh, logout, session, cuenta y pagos del BFF.
  - El reset no tenía ningún problema.
- **Parche (frontend 1.4.2, rama `fix/bff-cloudflare-access-headers`, sin commit):** `fetchLegacyUpstream` añade el service token solo hacia el origen de `LEGACY_MVC_BASE_URL` o `SERVER_API_BASE_URL`.
- **Test de regresión:** `__tests__/server/legacy-upstream-cloudflare-access.test.ts`, 2 de 4 fallan sin el parche.
- **Verificación:**
  - Jest 981/981, `tsc`, `eslint` y `next build` OK.
  - [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-bff-cloudflare-access-headers|QA APROBADO]] y [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-bff-cloudflare-access-headers|Revisión APROBADA]].
- **Tras el despliegue:** login en tiendafrontendtest (debe pedir el OTP) y `/api/legacy/health` con 200.
- **Pendientes que no causan este fallo:**
  - Hallazgo lateral 1: `Rollback()` con el `DataReader` abierto en el reset con token inválido (backend).
  - ~~Hallazgo lateral 2~~: `ECOMMERCE_FRONTEND_BASE_URL_TEST` = localhost es una configuración temporal del dueño para pruebas (FFB > ECOMMERCE > CONFIGURACION). No es un defecto.
  - El `catch` vacío de `CD_Clientes.CLIENTE_LOGIN_TIENDA_WEB`.
  - El BFF no debería mapear las respuestas no JSON a `invalid_credentials`.
- **Aprendizaje:** el texto "Credenciales inválidas" del BFF no prueba que la clave sea incorrecta. Para aislar el fallo, comparar `/api/legacy/Acceso/LoginJwt` (proxy) con `/api/auth/login` (BFF) desde la consola del navegador.

- **2026-11-03:** el hallazgo lateral 1 y el `catch` vacío del login se corrigen en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - reset-datareader-y-log-login|Fix - reset-datareader-y-log-login]] (backend 2.0.1). El frontend 1.4.2 (PR #244) se fusionó en `development` el 2026-11-03 (305c8cf).

## Verificación (2026-11-03)
- El dueño restableció la contraseña e inició sesión sin problemas en tiendafrontendtest, con frontend 1.4.2 (#244, 305c8cf) y backend 2.0.1 (#240, b284158) desplegados desde `development`. **Fix cerrado.**
