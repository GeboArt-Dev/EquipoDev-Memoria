---
tags: [kelor-original-clothing, guia]
tipo: guia
proyecto: "Kelor Original Clothing"
estado: vigente
fecha: 2026-10-27
---

# Guía: secretos del backend (configuración, despliegue y rotación)

Proyecto: [[KOC]] · Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - externalizar-secretos-backend|Spec - externalizar-secretos-backend]] · ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 014 - externalizar-secretos-backend|ADR 014]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - externalizar-secretos-backend|QA - externalizar-secretos-backend]]

**Regla de esta guía: solo nombres de archivos y de claves. No contiene ningún valor.** Los valores los pone el dueño en los archivos de secretos, nunca en el repo ni en el vault.

## 1. Resumen y límites

- Desde la versión 1.2.0 el backend lee sus secretos de un archivo `appSettings` externo (atributo `file=` del `Web.config`), fuera del repo y fuera de `wwwroot`. Cambiar ese archivo **no reinicia** la aplicación: hay que reciclar el pool (o reiniciar IIS Express en local).
- La historia de git **no se purga** (D-05): los valores antiguos siguen en ella. Por eso la rotación (§6) es obligatoria para cerrar la feature.
- **R-PROD: no desplegar a producción hasta la fase 2.** El job `deploy_production` no se modificó y producción todavía no tiene archivo de secretos. Si se despliega código de `development` a producción, arranca sin `DB_CONEXION`, SMTP, JWT ni clave Azul y falla en la primera petición.
- Estado: fase 1 (`development` y staging) implementada; la feature queda **pendiente de rotación por el dueño** (la rotación de Gmail y de producción es de la fase 2).
- Decisión del dueño (2026-10-27, posterior al ADR): no se crea una segunda contraseña de aplicación de Gmail para staging; staging y producción usan la misma credencial SMTP. Por eso Gmail se rota solo en la fase 2.

## 2. Qué secreto va en qué archivo y con qué clave

Claves comunes a Tienda y Admin: `DB_CONEXION`, `SMTP_FROM_EMAIL`, `SMTP_FROM_PASSWORD`, `CACHE_PURGE_TOKEN` (el mismo valor en Tienda y Admin de un mismo entorno). Solo Tienda: `JWT_SECRET`, `AZUL_AUTH_KEY`, `AZUL_AUTH_KEY_TEST`, `AZUL_AUTH_KEY_PROD`. Opcionales (con valor por defecto no secreto): `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENABLE_SSL`.

| Secreto | Clave | Local (backend) | Staging (fase 1) | Producción (fase 2, no ejecutar aún) |
|---|---|---|---|---|
| Base de datos | `DB_CONEXION` | `_secretos\backend-tienda.config` y `_secretos\backend-admin.config` | `<raíz FTP>\_secretos\tienda-staging.config` y `admin-staging.config` | `tienda-produccion.config` y `admin-produccion.config` |
| SMTP (contraseña de aplicación de Gmail) | `SMTP_FROM_PASSWORD` (y `SMTP_FROM_EMAIL`) | ambos archivos locales | ambos archivos de staging | ambos archivos de producción |
| Token de purga de caché | `CACHE_PURGE_TOKEN` | ambos archivos locales (mismo valor) | ambos de staging (mismo valor) | ambos de producción (mismo valor) |
| JWT | `JWT_SECRET` | `backend-tienda.config` | `tienda-staging.config` | `tienda-produccion.config` |
| Clave Azul | `AZUL_AUTH_KEY_TEST` (pruebas), `AZUL_AUTH_KEY_PROD` y `AZUL_AUTH_KEY` (producción) | `backend-tienda.config` | `tienda-staging.config` | `tienda-produccion.config` |
| Confianza BFF → backend (ADR 017) | `BFF_CONFIANZA_SECRET` (mismo valor que `LEGACY_BFF_TRUST_SECRET` del frontend en ese entorno) | `backend-tienda.config` | `tienda-staging.config` | `tienda-produccion.config` |
| Credencial de estado de pago Azul (ADR 017) | `PAGO_ESTADO_TOKEN_SECRET` (valor propio, distinto de los demás) | `backend-tienda.config` | `tienda-staging.config` | `tienda-produccion.config` |

**Secretos del ADR 017** (backend 2.0.0, añadido 2026-11-03):
- **Longitud y formato:** 32 caracteres o más; un valor `__X__` de la plantilla se rechaza como si faltara.
- **Valores por entorno:** cada entorno tiene sus propios valores (staging ≠ producción). Hay que crearlos **antes** de desplegar el backend 2.0.0.
- **Generarlos** en PowerShell (64 caracteres base64url, sin `&`, `<` ni `+`/`/`, seguros dentro del XML):
  `$b = New-Object byte[] 48; [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b); [Convert]::ToBase64String($b).TrimEnd('=').Replace('+','-').Replace('/','_')`
  Se ejecuta una vez para el par BFF/frontend y otra para `PAGO_ESTADO_TOKEN_SECRET`. Guardarlos en el gestor de contraseñas; no pegarlos en chats, notas ni commits.
- **Si falta `BFF_CONFIANZA_SECRET`** o no coincide con el del frontend, el backend ve todas las llamadas con la IP del servidor Next. Con eso, el límite de intentos de un cliente bloquearía a todos.
- **Si falta `PAGO_ESTADO_TOKEN_SECRET`**, se deriva de `JWT_SECRET` y se registra un aviso.
- En el frontend, `LEGACY_BFF_TRUST_SECRET` va en las variables de entorno del pool IIS: ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Despliegue|Wiki frontend - Despliegue]].

- Local: `D:\GeboArt.Dev\kelororiginalclothing.com\_secretos\` (carpeta padre del clon de `backend`; no es un repo git).
- **Frontend (T-17): el token de purga no existe en el frontend.** No aparece en su código, en sus `.env*` (`.env.example`, `.env.local`, `.env.production`) ni en sus workflows de `.github`. El emisor es el Admin y el receptor la Tienda (backend). Al rotar el token solo se cambia en el backend: los dos archivos de cada entorno con el mismo valor nuevo. No se verificaron los nombres de secretos del repo frontend en GitHub (`gh secret list`), porque no se pidió esa autorización; si existiera allí, no lo lee ningún código.
- **Admin, `machineKey`** (H-11): archivo `machineKey.secrets.config` en la raíz del sitio Admin (§11); no es un `appSettings`.
- **Opcional, Tienda:** `WHATSAPP_SHARED_CART_TOKEN_SECRET` (clave dedicada de firma de los tokens del carrito compartido). Si falta se usa `JWT_SECRET`; si faltan ambas, esos tokens no se firman (falla cerrado, ya no hay semilla de respaldo). Si se define en la BD como parámetro, Cliente lo lee de ahí; Carrito solo lee `appSettings`.
- Plantillas con marcadores `__X__`: `backend/config/secretos-tienda.example.config`, `secretos-admin.example.config` y `machinekey-admin.example.config`. Git ignora por nombre `backend-*.config`, `*-staging.config`, `*-produccion.config`, `*.secrets.config` y `machinekey-*.config`.
- Catálogos de BD (DA-04): `db_aa1fe7_kelordevelopment` = desarrollo (lo usan local y staging). `db_aa1fe7_kelor02` (aparece en `Web.Debug.config`, `Web.Staging.config` y `Settings.settings` antiguos) y el catálogo del `IISProfile.pubxml` los clasifica el dueño: producción, prueba o en desuso. **Pendiente de decisión del dueño** antes de la fase 2.

## 3. Configuración local de un desarrollador (HU-08)

1. Clonar el repo y crear `..\_secretos\` junto al clon.
2. Copiar las dos plantillas `config/secretos-*.example.config` a `backend-tienda.config` y `backend-admin.config` y sustituir cada `__X__` por el valor de desarrollo.
3. Compilar o iniciar desde Visual Studio. Comprobar que `git status` no muestra archivos de secretos.
4. Si falta una clave, la operación falla de forma controlada: el log (`Trace`) registra una sola vez `[Config] Falta la clave <NOMBRE> en appSettings (archivo externo).` y el cliente recibe un mensaje genérico. Hace falta un *trace listener* para ver el log (comprobarlo en staging).

## 4. Staging (fase 1): qué subir por FTP y qué configurar en GitHub

> **Cambio 2026-10-29 (fix 1.2.1, ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - secretos-dentro-del-sitio|Fix - secretos-dentro-del-sitio]]):** site4now no da a la app permiso de lectura fuera de la carpeta del sitio y el panel no permite cambiar permisos. Los archivos de secretos van **dentro de la carpeta de cada sitio**, no en `_secretos\`.

1. Subir por FTP con **Upload** (no con Copy desde otra carpeta del File Manager: la copia conserva los permisos de origen y la app recibe "Access to the path ... is denied"):
   - `tienda-staging.config` → `tiendabackendtest\` (junto al `Web.config`).
   - `admin-staging.config` → `adminbackendtest\` (junto al `Web.config`).
   Mismas claves y las credenciales **actuales**. IIS no sirve archivos `.config`, y el despliegue tiene un `-skip` para no borrarlos.
2. Variables de GitHub del environment `staging` (no son secretos): `SECRETOS_ARCHIVO_TIENDA` = `tienda-staging.config` y `SECRETOS_ARCHIVO_ADMIN` = `admin-staging.config` (solo el nombre: la ruta se resuelve desde la carpeta del `Web.config`). Si están vacías, el workflow falla a propósito. Ruta física de los sitios (sale en los errores de ASP.NET): `h:\root\home\kelor2023-001\www\<sitio>\`.
3. **Tras cada despliegue, comprobar a mano el login de Admin.** El smoke test da por buena la pantalla de Cloudflare Access, y si la app no puede leer el archivo, `appSettings file=` lo ignora sin error: el login dice "usuario incorrecto" aunque la clave sea correcta.
4. Reciclar el pool de cada sitio cada vez que se cambie un archivo.
5. Comprobar que la ruta del archivo y `/deploy/_staging/` responden 404 o 403 por HTTP y HTTPS.
6. Actualizar los `.pubxml` locales (§9).
7. Subir también `machineKey.secrets.config` a la raíz del sitio Admin (§11).

El workflow solo cambia en la parte de `development` y staging (escaneo de secretos, `-setParam SecretosArchivo` y el `-skip` del archivo de secretos en el sync y en el rollback). El job `deploy_production` no se tocó. **Pendiente del dueño: verificar el workflow en GitHub** (no se ejecutó nunca).

## 5. T-01: spike en staging (lo hace el dueño con el dev)

> **Resultado (2026-10-29): NO.** El dueño omitió el spike y desplegó directo. `file=` con `..\_secretos\...` resolvía bien la ruta, pero la app no tiene permiso de lectura fuera de su carpeta (error "Access to the path ... is denied" al probar una copia). Se aplicó una variante del plan B: archivo junto al `Web.config` en lugar de `App_Data` (el sync de msdeploy borra `App_Data` entero). Lo que sigue en esta sección queda como histórico.

Objetivo: comprobar que site4now permite que `appSettings file=` lea un archivo fuera de `wwwroot` y obtener la ruta absoluta definitiva para `SECRETOS_ARCHIVO_*`. Solo nombres; el archivo de prueba lleva una clave inocua.

1. **Qué subir.** Por FTP, el archivo local `D:\GeboArt.Dev\kelororiginalclothing.com\_secretos\spike\prueba.config`. Solo contiene la clave `PRUEBA_SECRETOS` con un valor inocuo (`ok`). No subas ningún otro archivo de `_secretos`.
2. **A dónde.** `<raíz FTP de la cuenta>\_secretos\prueba.config`: fuera de `wwwroot`, al mismo nivel que la carpeta del sitio. Anota la **ruta física absoluta** (el panel de site4now la muestra como ruta del sitio, o se deduce conectando por FTP: carpeta del sitio + `..\_secretos\prueba.config`). No se puede deducir sin el panel.
3. **Rama temporal** desde `development` (o desde la rama de la feature; ahí `file=` ya existe y solo cambia el valor de `SecretosArchivo`):
   - En `CapaPresentacionTienda/Web.config`: `<appSettings file="<ruta absoluta anotada>">`.
   - Un endpoint temporal de diagnóstico que devuelva solo `true` o `false` según `ConfigurationManager.AppSettings["PRUEBA_SECRETOS"] == "ok"`. No debe devolver el valor ni la ruta.
4. **Desplegar a staging y llamar al endpoint.**
   - `true`: `file=` lee fuera de la aplicación; esa ruta absoluta es el valor de `SECRETOS_ARCHIVO_TIENDA` y `SECRETOS_ARCHIVO_ADMIN` (cada una con su archivo).
   - `false` o error 500: no lo permite (confianza parcial). Pasar al plan B.
5. **Comprobar por HTTP y HTTPS** que dan **404 o 403**: `https://<staging>/_secretos/prueba.config` y `https://<staging>/deploy/_staging/`.
6. **Retirar** el endpoint y la rama temporal, y borrar `prueba.config` del FTP.
7. **Plan B** (si da `false`): `SecretosArchivo` pasa a `App_Data\secretos.config` (dentro del sitio; `App_Data` y `.config` no se sirven por HTTP). Solo cambia el valor del parámetro de Web Deploy (las variables `SECRETOS_ARCHIVO_*`), el mecanismo es el mismo. Además hay que añadir, en el job `deploy_staging`, **en el `msdeploy` del despliegue y en el del rollback**: `-skip:objectName=filePath,absolutePath=App_Data\secretos\.config`, y excluir `App_Data` en los perfiles de VS. Sin el `-skip`, el sync borra el archivo y la app falla de forma controlada (el `-skip` del plan B **no está** en el workflow: se añade solo si el spike da `false`).

Nota de QA: el mecanismo `file=` y la sustitución del parámetro `SecretosArchivo` se verificaron en local, pero la lectura fuera de la aplicación **en site4now sigue sin verificarse** hasta T-01. La `machineKey` (§11) no depende de T-01.

## 6. Rotación (la hace el dueño después de QA)

Orden:

1. **Fase 1 (solo desarrollo y staging), después de QA:**
   0. Antes de rotar `JWT_SECRET`: definir `WHATSAPP_SHARED_CART_TOKEN_SECRET` (ver Avisos).
   1. Contraseña del usuario de BD de desarrollo (y la del `db_owner` de desarrollo) en el Database Manager; actualizar `DB_CONEXION` en los dos archivos locales y en los dos de staging.
   2. `CACHE_PURGE_TOKEN` de staging: valor nuevo propio de staging, el mismo en Admin y Tienda.
   3. `JWT_SECRET` de staging.
   4. `AZUL_AUTH_KEY_TEST`, si el proveedor permite regenerarla.
   5. Reciclar los pools y repetir la batería de humo.
2. **Fase 2 (producción, con autorización aparte):** `machineKey` de Admin (§11; cierra las sesiones de Admin); contraseña de aplicación de Gmail (revocar la expuesta; se comparte entre entornos, ver §1), contraseña de BD de producción, `CACHE_PURGE_TOKEN` de producción, `JWT_SECRET` de producción y `AZUL_AUTH_KEY_PROD` y `AZUL_AUTH_KEY` con el proveedor.
3. Tras cada paso: reciclar los pools y repetir la batería de humo (catálogo, pedido de prueba, login de cliente, OTP/registro/restablecimiento, correo del admin, purga desde el admin, pago Azul de prueba).
4. Confirmar la rotación con fecha en la nota de QA (solo que se hizo, sin valores).

Avisos:

- **Rotar `JWT_SECRET` cierra la sesión de todos los clientes del entorno: tendrán que iniciar sesión otra vez.** Hacerlo en horario de poco tráfico.
- **Rotar `JWT_SECRET` también invalida los enlaces de carrito compartido ya enviados** cuando no existe `WHATSAPP_SHARED_CART_TOKEN_SECRET` (esos tokens se firman con `JWT_SECRET`). Antes de rotar, define la clave dedicada `WHATSAPP_SHARED_CART_TOKEN_SECRET` en el archivo de secretos de Tienda (con el mismo valor en el parámetro de BD, si lo usas), para que los enlaces sigan válidos.
- Rotar el token de purga solo en un lado deja la purga rechazada: cambiar siempre Admin y Tienda a la vez.
- No se rota la credencial Gmail de prueba del método borrado `CN_Recursos.EnvarCorreo` (DA-02).
- Reciclar el pool de cada sitio tras cambiar cualquier archivo de secretos.

## 7. Scripts T-SQL (`backend/tools/secretos/sql`)

Los ejecuta **el dueño**; el agente solo hace `SELECT`. Ninguno lleva contraseña.

1. Crear el usuario (nombre propuesto `kelor_app_dev`; distinto del `db_owner` actual) y su contraseña en el **Database Manager de site4now**. Quedan 2 de los 5 usuarios SQL del plan: libera antes los de prueba.
2. `script0-precondiciones.sql`: solo lectura. Comprueba que existen `APP_SECUENCIA_ANUAL` y `APP_PAGO_INTENT_ITEMS` (si falta alguna, crearla con el usuario `db_owner` **antes** de cambiar la app) y lista procedimientos con DDL o SQL dinámico.
3. `script1-usuario-desarrollo.sql` en `db_aa1fe7_kelordevelopment`, en modo SQLCMD: cambiar el valor de `USUARIO_APP` por el usuario creado. Quita `db_owner` al usuario y le da `db_datareader`, `db_datawriter` y `EXECUTE` sobre el esquema `dbo`.
4. Cambiar `DB_CONEXION` en los archivos de secretos, reciclar los pools y repetir la batería. Prueba negativa con el usuario nuevo: `CREATE TABLE` debe fallar con el error 262.
5. `script2-usuario-produccion.sql`: **fase 2, no ejecutar**. Hay que sustituir `__BD_PRODUCCION__` por el catálogo que clasifique el dueño.
6. Vuelta atrás: restaurar la cadena anterior en `DB_CONEXION` y reciclar el pool.

## 8. Control local de secretos: hooks

- Se activa **solo al compilar** por primera vez en un clon (target `ActivarHooksGit`; no actúa en CI). Comprobar con `git config core.hooksPath` (debe dar `.githooks`).
- Respaldo manual: `backend/tools/secretos/instalar-hooks.ps1` (o `.sh`).
- Escáner a mano: `backend/tools/secretos/escanear-secretos.ps1 -Modo arbol` (debe dar 0 hallazgos). Falsos positivos: línea en `.secretscan-allow` con `ruta|regla|sha256|justificación`.
- **Límites:** `git commit --no-verify` y `git push --no-verify` saltan el control, y **no hay control en el servidor de GitHub** (push protection exige licencia de pago). El workflow de `development` ejecuta el escáner como respaldo. Si git no está en el `PATH` de Visual Studio, el target avisa pero no falla.
- Un archivo de secretos copiado **dentro** del repo con un nombre distinto de `secretos-*.config` o `*.secrets.config` no queda ignorado por `.gitignore`; el pre-commit lo bloquearía por su contenido (regla S04), pero conviene mantenerlos en `_secretos\`.

## 9. Limpieza de los `.pubxml` locales (H-05)

Los `.pubxml` no están versionados, pero tienen credenciales en tu disco. En `CapaClienteTienda\Properties\PublishProfiles\IISProfile.pubxml` y en los perfiles `... - Web Deploy.pubxml` (y los `.user`) de Admin y Tienda: quitar `PublishDatabaseSettings` y el `MSDeployParameterValue` de la cadena de conexión, y añadir el parámetro `SecretosArchivo` con la ruta del servidor. Tras rotar, esos valores antiguos dejan de servir.

## 10. `deploy\_staging` del Admin (HU-12)

No se borró nada. Se evita que se publique: `FilesToIncludeForPublish=OnlyFilesToRunTheApp` en el `.csproj`, `hiddenSegments` `deploy` en el `Web.config` y, en tu perfil de VS, mover el destino de publicación a `D:\GeboArt.Dev\kelororiginalclothing.com\_publish\admin\` (fuera del proyecto) para que no crezca la recursión. Borrar los niveles ya existentes queda como decisión tuya aparte (D-17); son copias de la cadena antigua y dejan de servir tras rotar. Verificar en VS: dos publicaciones seguidas no aumentan el número de niveles.

## 11. H-11: `machineKey` de Admin (decisión del dueño: incluida)

La `machineKey` de `CapaPresentacionAdmin/Web.config` estaba en texto plano y versionada. Ya no: `appSettings file=` no sirve para `<machineKey>`, así que `Web.config` la enlaza con `<machineKey configSource="machineKey.secrets.config" />` a un archivo **sin versionar dentro de la aplicación**.

- **Archivo (solo nombre):** `CapaPresentacionAdmin/machineKey.secrets.config` (local, ignorado por git; copia de respaldo en `_secretos\machinekey-admin.config`). Plantilla: `backend/config/machinekey-admin.example.config`.
- **Decisión y alternativas:** se descartó autogenerar la clave (puede invalidar sesiones y cookies de formularios al reciclar el pool o cambiar de servidor en hosting compartido) y pasarla con `-setParam` desde secretos de GitHub (obliga a valores inválidos en local). `configSource` mantiene la clave fija. No depende de T-01.
- **Riesgos:** el archivo debe existir en el servidor antes del despliegue (si falta, Admin da error de configuración 500.19); y `msdeploy -verb:sync` lo borraría, por eso el workflow de staging pasa `-skip:skipAction=Delete,objectName=filePath,absolutePath=machineKey\.secrets\.config$` en el despliegue y en el rollback. **Pendiente de comprobar en el primer despliegue a staging.**
- **Paso del dueño (fase 1, antes del merge a `development`):** subir por FTP `machineKey.secrets.config` a la **raíz del sitio Admin de staging** (junto a `Web.config`, dentro del sitio), con la misma clave que el archivo local o una propia de staging. En los perfiles de VS no marcar "Eliminar archivos adicionales" para ese archivo. Reciclar el pool. Comprobar que `https://<staging-admin>/machineKey.secrets.config` da 404/403.
- **Rotación (fase 2, producción):** generar una clave nueva (validationKey de 128 hex y decryptionKey de 48 o 64 hex), ponerla en el archivo y reciclar el pool. **Rotarla cierra las sesiones de Admin** (cookies de formularios); hacerlo fuera de horario. La clave anterior sigue en el historial de git, por eso la rotación es obligatoria.

## 12. Dónde está cada cosa

- Código: `CapaDatos/Configuracion/SecretosConfig.cs`, `CapaNegocio/Correo/`, `CapaNegocio/CN_CachePurga.cs`.
- Escáner, hooks y SQL: `backend/tools/secretos/`, `backend/.githooks/`.
- Documentación del repo: `backend/README.USO.md` ("Configuración de secretos") y `backend/README.TECNICO.md`.

Proyecto: [[KOC]]
