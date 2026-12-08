---
tipo: guia-operativa
proyecto: Smart Logic Solutions (SLS)
rama: development
estado: listo-para-prueba
fecha: 2026-12-01
tags: [geboart-dev, sls, whatsapp, meta-api, deploy, test, github-actions, msdeploy, site4now, checklist]
---

# Guía Operativa: Despliegue CI/CD y Prueba End-to-End de WhatsApp Cloud API (`Development` / `staging`)

[[SLS|← Volver al Índice de SLS]] · [[001-integracion-whatsapp-backend|ADR 001]] · [[002-externalizar-secretos-sql-smtp|ADR 002]] · [[QA - Despliegue-Test-WhatsApp-Development|QA: Despliegue Test WhatsApp]] · [[QA - Externalizar-Secretos-SQL-SMTP|QA: Secretos SQL/SMTP/WhatsApp]]

Esta guía detalla el flujo oficial vigente para desplegar el backend compilado puro de **Smart Logic Solutions (SLS)** hacia IIS en **Site4Now** mediante **GitHub Actions (`.github/workflows/backend-iis-deploy.yml`)** y Web Deploy (`msdeploy`/WMSVC), gestionar el **archivo único de secretos por ambiente** (`_secrets/appSettings.secrets.config` en local y en `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config` en IIS), configurar **Meta for Developers**, validar la comunicación bidireccional de WhatsApp (`hello_world`, webhook `INBOUND` y texto libre en ventana de 24h) y ejecutar el cierre obligatorio de seguridad y rotación de credenciales post-pruebas.

---

## 1. Los Únicos 5 Secrets en GitHub (`Settings ➔ Environments ➔ staging`) y Formato Obligatorio para Site4Now

El pipeline CI/CD utiliza **exclusivamente 5 Environment Secrets** en GitHub para la conexión y publicación vía Web Deploy hacia IIS *(y los mismos 5 nombres en el environment `production` cuando se autorice el paso a producción)*:

| Secret en GitHub | Requerido | Formato Exacto Requerido en Site4Now |
|---|---|---|
| `IIS_SITE_ADMIN` | **Sí** | **ID interno del sitio o subsitio en IIS de Site4Now** (ej. `usuario-001-site2` o `usuario-001-subsite3`), exactamente como aparece en el atributo **`msdeploySite`** del archivo `.PublishSettings` descargado del panel de Site4Now. **Nunca** usar el dominio público (`test.slsrd.com`) ni `Default Web Site/...`. |
| `APP_BASE_URL_ADMIN` | **Sí** | URL pública HTTPS base del sitio desplegado (ej. `https://test.slsrd.com`, sin `/` final). |
| `MSDEPLOY_ENDPOINT_ADMIN` | **Sí** | Endpoint WMSVC apuntando al **mismo ID interno** en `?site=`: `https://<winXXXX>.site4now.net:8172/msdeploy.axd?site=<IIS_SITE_ADMIN>` *(ej. `https://win8135.site4now.net:8172/msdeploy.axd?site=usuario-001-subsite3`)*. **Web Deploy** debe estar habilitado (*Enable Web Deploy*) en el panel de Site4Now para ese sitio/subsitio. |
| `MSDEPLOY_USERNAME` | **Sí** | Usuario de publicación Web Deploy (`userName` en `.PublishSettings`). |
| `MSDEPLOY_PASSWORD` | **Sí** | Contraseña de publicación Web Deploy (`userPWD` en `.PublishSettings` o la definida en el panel de Site4Now). |

> [!WARNING] Regla Crítica en Site4Now para evitar el error WMSVC (`The server experienced an issue processing the request`)
> En hosting compartido **Site4Now**, el servicio Web Management Service (`WMSVC` en el puerto `8172`) autoriza al usuario **únicamente** sobre el identificador interno de IIS asignado al sitio/subsitio:
> 1. Entra al panel de Site4Now del sitio o subsitio destino, activa **Enable Web Deploy** y descarga el archivo **`.PublishSettings`**.
> 2. Copia el valor exacto de **`msdeploySite`** (ej. `usuario-001-site2` o `usuario-001-subsite3`) en **`IIS_SITE_ADMIN`**. **Jamás** coloques el dominio público (`test.slsrd.com`) ni `Default Web Site/...`: WMSVC fallará inmediatamente con `The server experienced an issue processing the request`.
> 3. Configura **`MSDEPLOY_ENDPOINT_ADMIN`** como `https://<winXXXX>.site4now.net:8172/msdeploy.axd?site=<IIS_SITE_ADMIN>`, asegurándote de que el valor de `?site=` coincida exactamente con `IIS_SITE_ADMIN` *(si ingresas solo `<winXXXX>.site4now.net` o `.../msdeploy.axd` sin `?site=`, el workflow anexa automáticamente `?site=<IIS_SITE_ADMIN>`; si difieren, el workflow emitirá un `::warning::` en Actions)*.

> [!NOTE] Gestión de secretos fuera de GitHub y Paquete Compilado Puro (`admin.zip`)
> - No se requieren Secrets ni Variables de SQL, SMTP ni WhatsApp (`WHATSAPP_*`), `SECRETOS_ARCHIVO_ADMIN` ni `Parameters.xml` en GitHub. `CapaPresentacionAdmin/Web.config` **no declara ninguna clave secreta ni placeholders** de SQL, SMTP ni WhatsApp (`WhatsApp_PhoneNumberId` y `WhatsApp_WabaId` también movidos fuera de `Web.config`), conservando únicamente las claves no secretas de aplicación (`webpages:*`, `AppVersion`, `ClientValidationEnabled`, `UnobtrusiveJavaScriptEnabled`, `WhatsApp_ApiVersion`, `WhatsApp_EnableTestEndpoint="false"`) y el enlace `file="..\_secrets\appSettings.secrets.config"` (transformado a `_secrets\appSettings.secrets.config` en Release por `Web.Release.config`), delegando todas las credenciales e IDs al archivo único `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config` en el servidor IIS.
> - `admin.zip` empaqueta **exclusivamente la versión compilada de ejecución** (`OnlyFilesToRunTheApp`), excluyendo `connections.config`, `bundleconfig.json`, símbolos `.pdb`, código fuente/SQL (`.cs`, `.csproj`, `.sql`), fuentes/mapas frontend (`.scss`, `.less`, `.map`, `.bindings`), `_secrets` y cualquier directiva `<setAcl>` (`IncludeSetACLProviderOnDestination=False`).

---

## 2. Arquitectura Dual de `_secrets` y Archivo Único de Secretos en Site4Now IIS

Todos los secretos del sistema —cadenas de conexión SQL Server (`DB_CONEXION`, `DB_CONEXION_KELOR`, `DB_CONEXION_MAYA`), credenciales SMTP (`Correo`, `Clave`) y credenciales de Meta WhatsApp Cloud API (`WhatsApp_*`)— se centralizan en **un único archivo por ambiente**: `appSettings.secrets.config`. El archivo legado `connections.config` fue eliminado y **ya no se utiliza ni debe subirse al servidor**.

Para evitar fugas en el repositorio, mantener compatibilidad con IIS Express/VS local y evitar bloqueos de permisos NTFS o WMSVC (`setAcl`) en hosting compartido (Site4Now), `appSettings.secrets.config` opera con una **arquitectura dual** mediante transformación XDT (`CapaPresentacionAdmin/Web.Release.config`):

| Entorno | Ubicación exacta de `appSettings.secrets.config` | Atributo `<appSettings file="...">` efectivo | Plantilla / Protección |
|---|---|---|---|
| **Desarrollo local** | `<raíz-repo>\_secrets\appSettings.secrets.config` *(por encima de `CapaPresentacionAdmin\`)* | `..\_secrets\appSettings.secrets.config` (`Web.config`) | Copiar desde `_secrets\appSettings.secrets.example.config`; ignorado por `.gitignore` (`_secrets/*.config` + `!_secrets/appSettings.secrets.example.config`). |
| **Servidor remoto (Site4Now IIS)** | `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config` *(carpeta `_secrets` **dentro** de la raíz del sitio IIS)* | `_secrets\appSettings.secrets.config` *(transformado por `Web.Release.config`)* | Subido con **Upload** dentro de `/<carpeta-del-sitio>/_secrets/`; bloqueado en HTTP por `<hiddenSegments>` (`404.8`) y preservado en `msdeploy` por `-skip:skipAction=Delete,absolutePath=\\_secrets(\\|$)` + **Recycle App Pool** tras actualizarlo. |

### 2.1 En desarrollo local

1. Crea el archivo **`<raíz-repo>\_secrets\appSettings.secrets.config`** *(al mismo nivel que `KelorMVC.sln`, por encima de `CapaPresentacionAdmin\`)* utilizando como plantilla **`_secrets\appSettings.secrets.example.config`**.
2. `CapaPresentacionAdmin\Web.config` apunta a `..\_secrets\appSettings.secrets.config`, por lo que en ejecución local lee automáticamente las cadenas SQL, credenciales SMTP y secretos de Meta sin versionar valores reales (`.gitignore` ignora `_secrets/*.config` manteniendo versionado `_secrets/appSettings.secrets.example.config` y bloquea `CapaPresentacionAdmin/connections.config`).

### 2.2 En servidor remoto (Site4Now IIS) — Archivo Único `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config`

Dado que `admin.zip` **no incluye** `_secrets` y `msdeploy` opera con `-skip:objectName=setAcl` y reglas `-skip:skipAction=Delete` (preservando intacto `_secrets` en cada despliegue y rollback), en el servidor remoto toda la configuración sensible se gestiona en **un solo archivo**: **`/<carpeta-del-sitio>/_secrets/appSettings.secrets.config`**.

1. **Crear la carpeta `_secrets` en la raíz del sitio/subsitio IIS (`/<carpeta-del-sitio>/_secrets`):**
   - En el File Manager de Site4Now, sitúate en la **raíz del sitio/subsitio IIS** (`/<carpeta-del-sitio>/`, al mismo nivel donde vive `Web.config`) y crea la carpeta **`_secrets`**.
   - **¿Por qué dentro de la raíz del sitio?** Porque `CapaPresentacionAdmin/Web.Release.config` aplica `xdt:Transform="SetAttributes(file)"` para transformar automáticamente la ruta a **`_secrets\appSettings.secrets.config`**, evitando fallos de lectura fuera de la raíz del sitio en Site4Now.
   - **Seguridad IIS (`404.8`):** `Web.config` declara `<security><requestFiltering><hiddenSegments><add segment="_secrets" /></hiddenSegments></requestFiltering></security>`, por lo que IIS bloquea cualquier acceso HTTP directo a `/_secrets/*` devolviendo **HTTP `404.8`**.
2. **Subir `appSettings.secrets.config` con `Upload`:**
   - Prepara localmente tu archivo `appSettings.secrets.config` con el bloque XML completo (ver paso 3) sustituyendo cada placeholder `PEGAR_AQUI_*` por el valor real del ambiente.
   - Dentro de `/<carpeta-del-sitio>/_secrets/`, súbelo usando el botón **Upload** del File Manager de Site4Now *(no lo copies ni muevas desde otra carpeta fuera del sitio para garantizar que herede los permisos NTFS de lectura del AppPool)*.
3. **Reciclar el App Pool (`Recycle App Pool`):**
   - **Obligatorio tras crear o actualizar `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config`:** En el panel de Site4Now, ejecuta **Recycle App Pool** para que IIS recargue en memoria el archivo externo de `<appSettings>`.
4. **Contenido completo de `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config` (con placeholders):**

```xml
<?xml version="1.0" encoding="utf-8"?>
<appSettings>
  <!-- 1. Base de Datos SQL Server (sobrescriben Web.config en el ambiente) -->
  <!-- Formato ejemplo: Server=SERVIDOR;Database=BASE_DATOS;User Id=USUARIO;Password=PEGAR_AQUI_PASSWORD;Encrypt=True;TrustServerCertificate=True; -->
  <add key="DB_CONEXION" value="PEGAR_AQUI_DB_CONEXION" />
  <add key="DB_CONEXION_KELOR" value="PEGAR_AQUI_DB_CONEXION_KELOR" />
  <add key="DB_CONEXION_MAYA" value="PEGAR_AQUI_DB_CONEXION_MAYA" />

  <!-- 2. Correo SMTP (sobrescriben Web.config en el ambiente) -->
  <add key="Correo" value="PEGAR_AQUI_SMTP_CORREO" />
  <add key="Clave" value="PEGAR_AQUI_SMTP_CLAVE" />

  <!-- 3. Secretos Meta WhatsApp Cloud API (sobrescriben Web.config en el ambiente) -->
  <add key="WhatsApp_AppSecret" value="PEGAR_AQUI_APP_SECRET_META" />
  <add key="WhatsApp_AccessToken" value="PEGAR_AQUI_ACCESS_TOKEN_META" />
  <add key="WhatsApp_VerifyToken" value="PEGAR_AQUI_VERIFY_TOKEN_META" />
  <add key="WhatsApp_PhoneNumberId" value="1432207403309675" />
  <add key="WhatsApp_WabaId" value="3218729708313317" />
  <add key="WhatsApp_ApiVersion" value="v20.0" />

  <!-- Habilitar en "true" SOLO durante pruebas en el servidor de test; cambiar a "false" al terminar -->
  <add key="WhatsApp_EnableTestEndpoint" value="true" />
</appSettings>
```

- Mantén `WhatsApp_EnableTestEndpoint` en `"true"` **únicamente** mientras realizas las pruebas en el servidor de test. En producción debe permanecer en `"false"` (o sin sobrescribir, usando el `"false"` por defecto de `Web.config`).

---

## 3. Ejecución Única del Script SQL de WhatsApp

Conéctate a la instancia de SQL Server apuntada por **`DB_CONEXION`** en `_secrets/appSettings.secrets.config` y ejecuta **una sola vez**:

- **`mssql_database/migrations/001_Tablas_Procedimientos_WhatsApp.sql`** *(también disponible como artefacto `whatsapp-sql-scripts` en el run de GitHub Actions)*.

Verifica que queden creadas:
- Tablas: `dbo.SLS_WhatsApp_Idempotencia`, `dbo.SLS_WhatsApp_Mensajes`, `dbo.SLS_WhatsApp_Logs`.
- Procedimientos almacenados: los 6 `sp_SLS_WhatsApp_*`.

---

## 4. Despliegue, Configuración en Meta y Pruebas End-to-End

### 4.1 Push de la rama `development` ➔ `origin/development`

> [!NOTE] Rama local alineada con remoto (`development`)
> La rama local está configurada con upstream directo hacia `origin/development`, por lo que realiza push directo:
> ```powershell
> git push
> # o explícitamente:
> git push origin development
> ```

El workflow `.github/workflows/backend-iis-deploy.yml`:
1. Ejecuta el job `build`: `nuget restore`, verificación de higiene de secretos (`Verify repository secrets hygiene`: ausencia de `connections.config`, `Web.config` con **0** claves secretas ni placeholders —solo claves no secretas de aplicación, `WhatsApp_EnableTestEndpoint="false"` y `file="..\_secrets\appSettings.secrets.config"`— y cero tokens `EAA...` / `Password=` / literales en `NetworkCredential`), compilación `Release`, ejecución de los **29/29** tests unitarios (`WhatsAppUnitTests.exe`), empaquetado compilado puro `admin.zip` (`OnlyFilesToRunTheApp`, sin `connections.config`, `.pdb`, fuentes/mapas ni `<setAcl>`, con `Web.Release.config` transformando `<appSettings file="_secrets\appSettings.secrets.config">`), verificación automatizada del ZIP (`Verify compiled-only package`) y publicación de artefactos.
2. Ejecuta el job `deploy_staging`: normaliza el endpoint WMSVC (`?site=<IIS_SITE_ADMIN>`), despliega `admin.zip` vía `msdeploy` omitiendo ACLs (`-skip:objectName=setAcl`) y preservando `_secrets`, `machineKey.secrets.config`, `.well-known` (y `connections.config` por compatibilidad/rollback) mediante reglas `skipAction=Delete`, valida `/` y `/webhook/whatsapp` en el smoke test y ejecuta rollback automático si falla.
3. Bloquea `deploy_production` ante `push` (solo corre bajo `workflow_dispatch` manual con `environment: production`).

### 4.2 Configuración en Meta for Developers

1. **Token de Acceso (Paso 1):**
   - Entra a [Meta for Developers](https://developers.facebook.com/) ➔ tu app ➔ **WhatsApp** ➔ **Configuración de la API** (*API Setup*).
   - Confirma **Phone Number ID:** `1432207403309675` y **WABA ID:** `3218729708313317`.
   - Haz clic en **Generar token de acceso** (temporal de 24h para pruebas; para producción usar System User Token permanente) y pégalo en `WhatsApp_AccessToken` dentro de `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config`.
2. **App Secret:**
   - Ve a **Configuración de la app** ➔ **Básica** (*App Settings* ➔ *Basic*), muestra **Clave secreta de la app** (*App Secret*) y pégala en `WhatsApp_AppSecret` dentro de `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config`.
3. **Verify Token:**
   - Genera un token secreto aleatorio propio (ej. `SLS_Verify_<random_hex>`), configúralo en `WhatsApp_VerifyToken` dentro de `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config` y ejecuta **Upload** + **Recycle App Pool**.
4. **Número personal permitido:**
   - En **WhatsApp** ➔ **Configuración de la API** ➔ **Paso 1** (desplegable **Para** / *To*), abre **Administrar lista de números de teléfono**, agrega tu número personal con código de país (ej. `+1809XXXXXXX`) y valida el código OTP recibido por WhatsApp *(evita el error `#131030`)*.
5. **Callback URL, Verify Token y campo `messages`** *(tras completar el deploy en `staging` y el Recycle App Pool)*:
   - Ve a **WhatsApp** ➔ **Configuración** (*Configuration*) ➔ **Webhook** ➔ **Editar**.
   - **Callback URL:** `https://<TU-DOMINIO-TEST>/webhook/whatsapp`
   - **Verify Token:** `<TU_VERIFY_TOKEN_SECRETO>` *(exactamente el configurado en `WhatsApp_VerifyToken`)*
   - Haz clic en **Verificar y guardar**.
   - En **Campos de webhook** (*Webhook fields*), suscribe el campo **`messages`**.

### 4.3 Comandos de Prueba

Sustituye `<TU-DOMINIO-TEST>` por `APP_BASE_URL_ADMIN`, `<TU_VERIFY_TOKEN_SECRETO>` por el valor configurado en `WhatsApp_VerifyToken` y `<TU-TELEFONO>` por tu número autorizado en Meta (ej. `18095551234` o `+1 (809) 555-1234`).

#### Prueba 1: Handshake (`GET /webhook/whatsapp`)

```powershell
$BaseUrl = "https://<TU-DOMINIO-TEST>"
$VerifyToken = "<TU_VERIFY_TOKEN_SECRETO>"

$challenge = Invoke-RestMethod -Method Get -Uri "$BaseUrl/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=$VerifyToken&hub.challenge=test_challenge_123"
Write-Output "Challenge recibido: $challenge"
```

```bash
curl -i -X GET "https://<TU-DOMINIO-TEST>/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=<TU_VERIFY_TOKEN_SECRETO>&hub.challenge=test_challenge_123"
```

**Resultado esperado:** HTTP `200 OK` con cuerpo exacto `test_challenge_123`.

#### Prueba 2: Plantilla `hello_world` (`POST /webhook/whatsapp/test-send`)

```powershell
$BaseUrl = "https://<TU-DOMINIO-TEST>"
$VerifyToken = "<TU_VERIFY_TOKEN_SECRETO>"

$headers = @{ "X-SLS-Test-Token" = $VerifyToken }
$body = @{ to = "<TU-TELEFONO>"; tipo = "hello_world" } | ConvertTo-Json

$resp = Invoke-RestMethod -Method Post -Uri "$BaseUrl/webhook/whatsapp/test-send" -Headers $headers -ContentType "application/json; charset=utf-8" -Body $body
$resp | ConvertTo-Json -Depth 5
```

```bash
curl -i -X POST "https://<TU-DOMINIO-TEST>/webhook/whatsapp/test-send" \
  -H "Content-Type: application/json; charset=utf-8" \
  -H "X-SLS-Test-Token: <TU_VERIFY_TOKEN_SECRETO>" \
  -d '{"to":"<TU-TELEFONO>","tipo":"hello_world"}'
```

**Resultado esperado:** HTTP `200 OK` con `"exito": true`, `"metaMensajeId": "wamid...."`, recepción de *"Hello World"* en tu teléfono y registro `OUTBOUND` en `dbo.SLS_WhatsApp_Mensajes`.

#### Prueba 3: Bidireccional (Respuesta `INBOUND` + Texto libre en ventana 24h)

1. Desde tu WhatsApp personal, **responde** al mensaje *"Hello World"* con un texto (y opcionalmente una ubicación) para abrir la ventana de 24 horas y verifica en SQL Server:
   ```sql
   SELECT TOP 10 Id, Direccion, RemitenteTelefono, TipoContenido, CuerpoTexto, Latitud, Longitud, EstadoEntrega, FechaCreacion
   FROM dbo.SLS_WhatsApp_Mensajes
   ORDER BY Id DESC;

   SELECT TOP 10 *
   FROM dbo.SLS_WhatsApp_Logs
   ORDER BY Id DESC;
   ```
2. Envía un texto libre saliente dentro de la ventana de 24 horas:

```powershell
$BaseUrl = "https://<TU-DOMINIO-TEST>"
$VerifyToken = "<TU_VERIFY_TOKEN_SECRETO>"

$headers = @{ "X-SLS-Test-Token" = $VerifyToken }
$body = @{
    to    = "<TU-TELEFONO>"
    tipo  = "texto"
    texto = "Prueba bidireccional SLS exitosa dentro de ventana 24h."
} | ConvertTo-Json

$resp = Invoke-RestMethod -Method Post -Uri "$BaseUrl/webhook/whatsapp/test-send" -Headers $headers -ContentType "application/json; charset=utf-8" -Body $body
$resp | ConvertTo-Json -Depth 5
```

```bash
curl -i -X POST "https://<TU-DOMINIO-TEST>/webhook/whatsapp/test-send" \
  -H "Content-Type: application/json; charset=utf-8" \
  -H "X-SLS-Test-Token: <TU_VERIFY_TOKEN_SECRETO>" \
  -d '{"to":"<TU-TELEFONO>","tipo":"texto","texto":"Prueba bidireccional SLS exitosa dentro de ventana 24h."}'
```

### 4.4 Cierre Obligatorio y Rotación de Credenciales Post-Pruebas

1. **Desactivar endpoint de prueba:** Vuelve a subir vía **Upload** el archivo **`/<carpeta-del-sitio>/_secrets/appSettings.secrets.config`** en el servidor IIS cambiando **`WhatsApp_EnableTestEndpoint` a `"false"`**, y ejecuta **Recycle App Pool**:

```xml
<add key="WhatsApp_EnableTestEndpoint" value="false" />
```

Confirma que el endpoint temporal queda cerrado respondiendo **HTTP `404 Not Found`** incluso con el token válido:

```powershell
try {
    Invoke-RestMethod -Method Post -Uri "https://<TU-DOMINIO-TEST>/webhook/whatsapp/test-send" -Headers @{ "X-SLS-Test-Token" = "<TU_VERIFY_TOKEN_SECRETO>" } -ContentType "application/json" -Body '{"to":"18095551234"}'
} catch {
    $_.Exception.Response.StatusCode.value__  # Debe imprimir: 404
}
```

> [!IMPORTANT] Rotación Obligatoria de Contraseñas Históricas al Concluir las Pruebas
> Dado que en commits históricos previos existieron credenciales de SQL Server, SMTP y un `WhatsApp_VerifyToken` anterior, al concluir las pruebas debes **rotar obligatoriamente**:
> 1. **Contraseñas de SQL Server** utilizadas en `DB_CONEXION`, `DB_CONEXION_KELOR` y `DB_CONEXION_MAYA`.
> 2. **Contraseña / App Password SMTP** configurada en `Clave`.
> 3. **`WhatsApp_VerifyToken`** (tanto en Meta for Developers como en `_secrets/appSettings.secrets.config`).
> Tras actualizar `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config` mediante **Upload**, ejecuta **Recycle App Pool** en Site4Now.
