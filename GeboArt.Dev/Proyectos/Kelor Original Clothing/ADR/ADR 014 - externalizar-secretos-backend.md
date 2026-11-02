---
tags: [kelor-original-clothing, adr]
tipo: adr
proyecto: "Kelor Original Clothing"
estado: aprobado
fecha: 2026-10-27
aprobado: 2026-10-27
---

# ADR 014: externalizar los secretos del backend (SMTP, base de datos, token de purga, JWT y clave Azul)

- Fecha: 2026-10-27.
- Estado: **aprobado por el dueño (2026-10-27)**. Sus respuestas a P-01…P-08 están en "Decisiones del dueño" (DA-01…DA-08).
- Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - externalizar-secretos-backend|Spec - externalizar-secretos-backend]] (aprobada el 2026-10-27, decisiones D-01 a D-19).
- Proyecto: [[KOC]]
- Repositorio afectado: `backend/` (ASP.NET MVC, net472). El frontend solo se lee (D-14).
- Alcance de ejecución: **solo la rama `development` y su entorno (staging, con la BD de desarrollo)**. La parte de producción queda documentada como **fase 2**, que necesita una autorización aparte (DA-08).
- Regla de esta nota: solo se citan archivos, líneas y **nombres** de claves. No aparece ningún valor de contraseña, usuario de BD, cadena de conexión ni token.

Diagnóstico técnico: `[Seguro]` todas las aplicaciones leen la configuración con `System.Configuration.ConfigurationManager`. `[Probable]` La solución más simple que cumple los criterios es un archivo `appSettings` externo enlazado con el atributo `file=` del `<appSettings>` de cada `Web.config`. Ese archivo estaría fuera de `wwwroot` en site4now y fuera del repo en local. Se añaden un lector único de secretos en `CapaDatos`, un componente SMTP único en `CapaNegocio` y un control local de secretos con hooks de git que activa un target de MSBuild. La lectura desde fuera de la carpeta de la aplicación en site4now está sin verificar: la tarea T-01 (autorizada) la comprueba antes que todo lo demás y hay un plan B.

---

## Decisiones del dueño (2026-10-27)

| ID    | Pregunta                                            | Decisión                                                                                                                                                                                                                                | Efecto en este ADR                                                                                                                                                                                                                               |
| ----- | --------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| DA-01 | P-01: ¿se incluyen `JWT_SECRET` y la clave Azul?    | **Sí.** Se incluyen `JWT_SECRET`, `AZUL_AUTH_KEY`, `AZUL_AUTH_KEY_TEST` y `AZUL_AUTH_KEY_PROD`. El dueño los rota después de QA.                                                                                                        | Salen de `CapaPresentacionTienda/Web.config` al archivo externo (T-08). La guía advierte que rotar `JWT_SECRET` obliga a todos los clientes a iniciar sesión otra vez (§8). El criterio de HU-10 "0 secretos en el árbol" pasa a ser alcanzable. |
| DA-02 | P-02: ¿se borran `EnvarCorreo` y `ConvertirSha512`? | **Sí**, se borran los dos métodos de `CN_Recursos`, que no tienen llamadores. La clase se conserva. La credencial Gmail de `EnvarCorreo` es de prueba y **no se rota**.                                                                 | T-06. No hay un 5.º secreto en la lista de rotación.                                                                                                                                                                                             |
| DA-03 | P-03: ¿dónde está el token de purga del frontend?   | El dueño no lo sabe. La implementación lo localiza (código del frontend, sus `.env*`, sus workflows y los nombres de los secretos de GitHub, solo por nombre). La guía dice dónde está o que no existe.                                 | Nueva tarea T-17. §8 queda pendiente del resultado de T-17.                                                                                                                                                                                      |
| DA-04 | P-04: ¿qué catálogo es cada uno?                    | La BD de desarrollo es `db_aa1fe7_kelordevelopment`. Los demás catálogos (H-09) se clasifican en la guía.                                                                                                                               | La guía tiene una tabla de catálogos (T-16).                                                                                                                                                                                                     |
| DA-05 | P-05: usuarios de BD                                | Ya están ocupados 5 de los 5 usuarios SQL; el dueño liberará 2 unificando los de prueba. **Un usuario limitado por entorno** (desarrollo y producción), **compartido por Tienda y Admin**. Separar por aplicación queda para el futuro. | §4.5: script 1 (desarrollo) y script 2 (producción, fase 2), en lugar de un script por aplicación.                                                                                                                                               |
| DA-06 | P-06: permisos de la iteración 1                    | **Se aceptan** `db_datareader`, `db_datawriter` y `GRANT EXECUTE ON SCHEMA::dbo`. La reducción por objeto (T-12) queda para la iteración 2.                                                                                             | T-12 sale de esta feature.                                                                                                                                                                                                                       |
| DA-07 | P-07: spike y workflow                              | **Autorizados** el spike T-01 en staging (`development`) y el cambio del workflow.                                                                                                                                                      | T-01 y T-13 pueden empezar. T-13 solo cambia la parte de `development` y staging (DA-08).                                                                                                                                                        |
| DA-08 | P-08: flujo de producción                           | **No se tocan `master` ni el despliegue a producción.** Solo la rama `development` y su entorno.                                                                                                                                        | §6.3: fase 1 (`development`) se ejecuta; fase 2 (producción) queda documentada y **no se ejecuta** sin otra autorización. El job `deploy_production` del workflow no se modifica. Ver el riesgo R-PROD en §7.                                    |

---

## 0. Hallazgos nuevos respecto a la spec

Encontrados al revisar el código el 2026-10-27. Cada uno indica cómo queda tras las decisiones del dueño.

| ID | Hallazgo | Evidencia (archivo y línea, sin valores) | Certeza | Resolución |
|---|---|---|---|---|
| H-01 | Hay más secretos versionados que los 3 de la spec: `JWT_SECRET` y `AZUL_AUTH_KEY`, `AZUL_AUTH_KEY_TEST` y `AZUL_AUTH_KEY_PROD` tienen valor real. | `CapaPresentacionTienda/Web.config` L29, L46, L53 y L65 | `[Seguro]` | Incluidos (DA-01). |
| H-02 | La clave Azul de producción está escrita en el código como clave HMAC. | `CapaNegocio/CN_Recursos.cs` L46 (`ConvertirSha512`, sin llamadores) | `[Seguro]` | Se borra el método (DA-02). |
| H-03 | `CN_Recursos.EnvarCorreo` usa otra cuenta Gmail con su clave escrita en el código. | `CapaNegocio/CN_Recursos.cs` L63 y L70 (sin llamadores) | `[Seguro]` | Se borra el método. La credencial es de prueba y no se rota (DA-02). |
| H-04 | `ClienteController` envía correo desde **11 puntos**, no 4. Todos usan `fromPassword` de L3159. | `ClienteController.cs` L1062, L2668, L2895, L3068, L3892, L4158, L4256, L4411, L4542 y L4623 | `[Seguro]` | Los cubre T-06. |
| H-05 | Los `.pubxml` **no están versionados** (`.gitignore` L187 `*.pubxml`; no aparecen en el índice de git), pero tienen credenciales en disco. | `CapaClienteTienda/.../IISProfile.pubxml` L26 y L30. Los `... - Web Deploy.pubxml` de Admin y de Tienda (2 apariciones cada uno) | `[Seguro]` | Los limpia el dueño en su disco (guía). |
| H-06 | `Settings.settings` y `Settings.Designer.cs` de `CapaPresentacionAdmin` también llevan la cadena. | Admin: `Settings.settings` (2 apariciones) y `Settings.Designer.cs` (1) | `[Seguro]` | Incluidos en T-08. |
| H-07 | `CapaClienteTienda` es la plantilla vacía de MVC: no tiene acceso a datos, no está en `KelorMVC.sln` y el CI no la publica. | `CapaClienteTienda.csproj` L120-L128. `KelorMVC.sln` L6-L18 | `[Seguro]` | No necesita usuario de BD. Solo se le quita la cadena. |
| H-08 | El token de purga no aparece en el frontend: ni en `frontend/app`, `frontend/lib` o `frontend/.github`, ni entre los nombres de clave de `frontend/.env*`. El emisor es el Admin y el receptor, la Tienda. | Búsqueda del 2026-10-27 | `[Seguro]` en el árbol leído | T-17 lo confirma o lo localiza (DA-03). |
| H-09 | Las cadenas apuntan a 3 catálogos: `Web.config` de Tienda y Admin → `db_aa1fe7_kelordevelopment` (desarrollo, DA-04). `Web.Debug.config`, `Web.Staging.config` y `Settings.settings` → `db_aa1fe7_kelor02`. `IISProfile.pubxml` de CapaClienteTienda → un tercer catálogo de pruebas. | `Initial Catalog` de los archivos citados | `[Seguro]` | Se clasifican en la guía (DA-04, T-16). |
| H-10 | El CI compila siempre con `Configuration=Release` (L85 y L152 de `backend-iis-deploy.yml`) y despliega con `msdeploy -verb:sync` sin `DoNotDeleteRule` (L294-L303). | workflow | `[Seguro]` | Justifica que la ruta vaya en el parámetro `SecretosArchivo` y que el archivo esté fuera de `wwwroot`. |

---

## 1. Contexto

| HU | Cobertura en este ADR |
|---|---|
| HU-01, HU-02 | Las ejecuta el dueño después de QA. Lista de rotación (§8) y orden (§6.3). Las credenciales de producción y la contraseña de Gmail se rotan en la fase 2 (ver §6.3). |
| HU-03 | Inventario de DDL y SQL dinámico (§4.4). Un usuario limitado por entorno (DA-05), con el script de desarrollo en la fase 1 y el de producción en la fase 2. |
| HU-04, HU-05, HU-07 | Componente SMTP único (§2.3) y lector de secretos con fallo claro (§2.2). |
| HU-06 | La cadena sale de `Web.config`, `Web.*.config`, `Settings.*` y `.pubxml` (§2.4). |
| HU-08, HU-09 | Archivo externo con `appSettings file=` (§2.1). HU-09 se valida en staging en la fase 1 y en producción en la fase 2. |
| HU-10 | Hooks `.githooks`, escáner propio y target de MSBuild (§2.5). |
| HU-12 | Causa de la recursión de `_staging` y cómo evitarla sin borrar nada (§2.6). |
| HU-13 | Estructura de la guía (§8). |
| HU-14 | El token se lee del lector único en el emisor y el receptor, sin valor por defecto (§2.2). Frontend: T-17. |
| HU-11 | Won't (D-05). |

Restricciones: no hay variables de entorno en site4now (D-01); hay acceso FTP fuera de `wwwroot` (D-01); no se purga la historia de git (D-05); no se modifica el frontend (D-14); el dueño ejecuta el T-SQL (D-16); no se tocan `master` ni producción (DA-08).

---

## 2. Decisión

### 2.1 Mecanismo de configuración: `appSettings file=` con un archivo externo por sitio

**Decisión.** El `<appSettings>` de `CapaPresentacionTienda/Web.config` y de `CapaPresentacionAdmin/Web.config` lleva `file="<ruta>"`. Ese archivo contiene **solo** las claves secretas (§4.2). Las claves no secretas siguen en el `Web.config` versionado.

- `[Seguro]` `file` de `<appSettings>` fusiona las claves del archivo externo con las del `Web.config`; si se repite una clave, gana la del archivo externo. Si el archivo no existe, se ignora sin error. Por eso hace falta el fallo claro de §2.2.
- `[Probable]` A diferencia de `configSource`, `file` admite rutas relativas con `..\` y rutas absolutas fuera de la carpeta de la aplicación. **Sin verificar en site4now**: con confianza parcial (medium trust) podría fallar. Lo comprueba T-01.
- `[Seguro]` IIS solo sirve lo que está bajo la ruta física del sitio. Además, `.config` está en las `hiddenFileExtensions` por defecto de `requestFiltering`, así que nunca se sirve.
- `[Seguro]` Cambiar el archivo externo **no** reinicia la aplicación. Tras subir uno nuevo, el dueño recicla el pool desde el panel.

**Rutas.**

| Entorno | Archivo de secretos | Cómo se fija la ruta |
|---|---|---|
| Local | `D:\GeboArt.Dev\kelororiginalclothing.com\_secretos\backend-tienda.config` y `backend-admin.config`. Ruta general: `<carpeta padre del clon de backend>\_secretos\`. | Valor por defecto versionado en `Web.config`: `file="..\..\_secretos\backend-tienda.config"` (o `backend-admin.config`). `[Seguro]` La carpeta padre no es un repo git. |
| Staging (`development`, BD `db_aa1fe7_kelordevelopment`): **fase 1** | `<raíz FTP de la cuenta>\_secretos\tienda-staging.config` y `admin-staging.config` | Parámetro de Web Deploy `SecretosArchivo` con la ruta absoluta que dé T-01. Variables del environment `staging` de GitHub. |
| Producción: **fase 2, sin ejecutar** | `<raíz FTP>\_secretos\tienda-produccion.config` y `admin-produccion.config` | Igual, con las variables del environment `production`. Se configura solo con la autorización de la fase 2. |

**Parámetro de Web Deploy.** `[Seguro]` El CI usa `Release` en los dos entornos (H-10), así que una transformación no los distinguiría. Se añade un `parameters.xml` en Tienda y Admin con el parámetro `SecretosArchivo` (tipo `XmlFile`, XPath `/configuration/appSettings/@file`). El workflow pasa `-setParam:name='SecretosArchivo',value='<ruta>'` desde las variables de GitHub (no son secretos) `SECRETOS_ARCHIVO_TIENDA` y `SECRETOS_ARCHIVO_ADMIN`. Los perfiles de VS, que no están versionados, usan `MSDeployParameterValue`.

Fragmento ilustrativo:

```xml
<!-- Web.config versionado (Tienda) -->
<appSettings file="..\..\_secretos\backend-tienda.config">
  <add key="ECOMMERCE_ENVIRONMENT" value="LOCAL" />
  <!-- claves no secretas, sin cambios -->
</appSettings>

<!-- parameters.xml (Tienda y Admin) -->
<parameters>
  <parameter name="SecretosArchivo" defaultValue="..\..\_secretos\backend-tienda.config">
    <parameterEntry kind="XmlFile" scope="\\web\.config$" match="/configuration/appSettings/@file" />
  </parameter>
</parameters>
```

**Para que publicar no pise ni borre el archivo.**
- `[Seguro]` Ni `msdeploy -verb:sync` ni la publicación de VS llegan fuera de la ruta física del sitio.
- En local, `_secretos\` está fuera del proyecto.
- `.gitignore` añade `_secretos/`, `*.secrets.config` y `secretos-*.config`, con la excepción `!*.example.config`.

**Plan B** (si T-01 demuestra que `file=` no lee fuera de la aplicación): `App_Data\secretos.config` dentro del sitio. Ni `App_Data` ni `.config` se sirven por HTTP. Exige `-skip:objectName=filePath,absolutePath=App_Data\\secretos\.config` en `msdeploy` y en el rollback, y excluir `App_Data` en los perfiles de VS. `[Probable]` Es más frágil: si falta el `-skip`, el archivo se borra y la aplicación falla de forma controlada (§2.2).

### 2.2 Lector único de secretos (`CapaDatos`)

- Archivo nuevo: `CapaDatos/Configuracion/SecretosConfig.cs` (namespace `CapaDatos.Configuracion`). `CapaDatos` ya referencia `System.Configuration` (`CapaDatos.csproj` L41) y es la capa más baja común.
- Contrato:

```csharp
public static class SecretosConfig
{
    // Devuelve el valor o lanza ConfiguracionFaltanteException(nombreClave).
    // Registra Trace.TraceError una vez por clave: "[Config] Falta la clave {nombre} en appSettings (archivo externo)."
    // Nunca registra el valor, ni su longitud, prefijo o hash.
    public static string Obligatorio(string nombreClave);
    public static bool TryObtener(string nombreClave, out string valor);
    internal static Func<string, string> Fuente { get; set; }   // seam para tests
}
public sealed class ConfiguracionFaltanteException : ConfigurationErrorsException { public string Clave { get; } }
```

- `CapaDatos/Conexion.cs`: `cn` pasa de campo estático a **propiedad estática** que devuelve `SecretosConfig.Obligatorio("DB_CONEXION")` y la guarda en caché. Se elimina la lectura de `connectionStrings["CapaPresentacionAdmin.Properties.Settings.Conexion"]`.
- Errores de BD (HU-07): `[Probable]` `SqlException.Message` no incluye la contraseña. T-04 revisa que ningún `catch` registre `ConnectionString`.
- Token de purga (HU-14):
  - Emisor, `TiendaCacheNotificador.cs` L32: `SecretosConfig.TryObtener("CACHE_PURGE_TOKEN", ...)`, sin literal por defecto. Si falta, `Trace.TraceError` con el nombre de la clave y no se envía la petición.
  - Receptor, `TiendaController.cs` L1247: ya responde 403 si falta. Pasa a leer con `SecretosConfig.TryObtener`.
- `JWT_SECRET` y `AZUL_AUTH_KEY*` (DA-01): el código que las lee con `ConfigurationManager.AppSettings[...]` **no cambia**, porque `file=` las fusiona. T-08 comprueba que su ausencia produzca un fallo controlado (el emisor del JWT y la pasarela Azul ya validan que la clave no esté vacía o, si no lo hacen, se pasa a `SecretosConfig.Obligatorio`).

### 2.3 Componente SMTP único (`CapaNegocio`)

- Archivos nuevos: `CapaNegocio/Correo/SmtpOpciones.cs` (inmutable; `ToString()` omite la clave) y `CapaNegocio/Correo/CN_Correo.cs`.
- Por qué en `CapaNegocio`: la referencian Tienda (`CapaPresentacionTienda.csproj` L1033), Admin (`CapaPresentacionAdmin.csproj` L1606) y el proyecto de tests (`KelorMVC.Tests.csproj` L19). El proyecto de tests no referencia Admin.
- Contrato:

```csharp
public static class CN_Correo
{
    // Obligatorias: SMTP_FROM_EMAIL y SMTP_FROM_PASSWORD.
    // Opcionales: SMTP_HOST, SMTP_PORT, SMTP_ENABLE_SSL (smtp.gmail.com / 587 / true).
    public static SmtpOpciones ObtenerOpciones();                 // lanza ConfiguracionFaltanteException
    public static SmtpClient CrearCliente(SmtpOpciones opciones);
    public static MailAddress Remitente(SmtpOpciones opciones, string nombreVisible = "kelor Original Clothing");
    public static ResultadoEnvio Enviar(MailMessage mensaje);     // Exito / FaltaConfiguracion(clave) / FalloAutenticacion / FalloEnvio
}
```

| Archivo | Cambio |
|---|---|
| `CapaPresentacionTienda/Controllers/AccesoController.cs` | Borrar `DefaultOtpFromEmail` y `DefaultOtpFromPassword` (L37-L38) y `ResolveOtpSenderEmail` y `ResolveOtpSenderPassword` (L154-L164). `TrySendLoginOtpEmail` (L166-L212) usa `CN_Correo`. En el `catch` (L205-L210), mensaje genérico en lugar de `ex.Message`. |
| `CapaPresentacionTienda/Controllers/ClienteController.cs` | Borrar `CORREO` y `fromPassword` (L3158-L3159). Los 11 `SmtpClient` (H-04) usan `CN_Correo`. Borrar los comentarios de L4398 y L4610. |
| `CapaPresentacionAdmin/Controllers/Enviar_CorreoController.cs` | Borrar `CORREO` y `fromPassword` (L35-L36). El envío de ~L804-L814 usa `CN_Correo`. |
| `CapaNegocio/CN_Recursos.cs` | **Borrar** `ConvertirSha512` (L42-L53) y `EnvarCorreo` (L56-L86). La clase se conserva con `GenerarClave`, `ConvertirSha256` y `ConvertirBase64` (DA-02). Comprobar que no quedan `using` sin uso. |

- `[Probable]` Medida de HU-05: `SMTP_FROM_PASSWORD` aparece en un solo `*.cs` (`CN_Correo.cs`).

### 2.4 Secretos fuera de los archivos versionados (HU-06, HU-14 y DA-01)

| Archivo | Cambio |
|---|---|
| `CapaPresentacionTienda/Web.config` L12-L14 | Borrar la entrada de `connectionStrings` con credenciales. |
| `CapaPresentacionTienda/Web.config` L26, L29, L46, L53 y L65 | Borrar `CACHE_PURGE_TOKEN`, `JWT_SECRET`, `AZUL_AUTH_KEY`, `AZUL_AUTH_KEY_TEST` y `AZUL_AUTH_KEY_PROD`; pasan al archivo externo. |
| `CapaPresentacionAdmin/Web.config` L3-L6 y L13 | Borrar `DefaultConnection` (no se usa en ningún `.cs`), `Conexion` y `CACHE_PURGE_TOKEN`. |
| `CapaClienteTienda/Web.config` L10 | Borrar la entrada con credenciales. |
| `Web.Debug.config` de Tienda (L2-L4) y de Admin (L2-L5), `Web.Staging.config` de Tienda (L2-L4 y L19-L20) | Borrar los bloques `connectionStrings` y `CACHE_PURGE_TOKEN`. `Web.Release.config` (los 3 proyectos): borrar la plantilla `MyDB`. |
| `Settings.settings` y `Settings.Designer.cs` de `CapaClienteTienda` y de `CapaPresentacionAdmin` | Borrar el ajuste `Conexion` para que el valor no quede compilado en la DLL. |
| `.pubxml` locales (H-05) | Los limpia el dueño (guía): quitar `PublishDatabaseSettings` y el `MSDeployParameterValue` de la cadena, y añadir `SecretosArchivo`. |
| `tests/KelorMVC.Tests/App.config` L5 | Se mantiene el `JWT_SECRET` de prueba si es solo de test, con excepción en `.secretscan-allow`. backend-dev confirma que no coincide con el valor real. |

### 2.5 Control local de secretos (HU-10)

**Herramienta: escáner propio en PowerShell 5.1, sin dependencias** (`tools/secretos/escanear-secretos.ps1`).
- `[Seguro]` gitleaks es un binario externo de unos 20 MB que no viene con Git for Windows ni con VS. `[Probable]` Sus reglas genéricas no cubren `Password=` de SQL Server ni `NetworkCredential("...","...")` sin escribir reglas a medida.
- gitleaks queda como mejora opcional futura.

**Hooks y modos.**
- `.githooks/pre-commit` → `-Modo staged`: analiza `git diff --cached -U0 --diff-filter=ACMR`.
- `.githooks/pre-push` → `-Modo push`: analiza `git diff -U0 <remote_sha>..<local_sha>`. En una rama nueva, `git log -p --format= <local_sha> --not --remotes`.
- `-Modo arbol`: analiza `git ls-files` completo.
- Los dos hooks son `sh` que ejecuta Git Bash y llaman a `powershell.exe -NoProfile -ExecutionPolicy Bypass -File ...`.
- Salida `archivo:línea: regla`, con el valor enmascarado.
- `[Probable]` Un diff se analiza en menos de 2 s y el árbol en menos de 15 s. Límite: 30 s.

**Reglas** (`tools/secretos/reglas.psd1`):

| ID | Detecta |
|---|---|
| S01 | `(?i)(password\|pwd)\s*=\s*[^;"'\s<$]` |
| S02 | `NetworkCredential\(\s*"[^"]+"\s*,\s*"[^"]+"` |
| S03 | `(?i)const\s+string\s+\w*(password\|passwd\|clave\|secret\|token\|apikey)\w*\s*=\s*"[^"]{4,}"` |
| S04 | `<add key="(SMTP_FROM_PASSWORD\|DB_CONEXION\|CACHE_PURGE_TOKEN\|JWT_SECRET\|AZUL_AUTH_KEY\w*\|AZUL_DATA_VAULT_TOKEN)"\s+value="[^"]+"` |
| S05 | Literal de 16 letras minúsculas entre comillas en un archivo que contiene `smtp` |
| S06 | `-----BEGIN .*PRIVATE KEY-----` |
| S07 | Que se añada `*.secrets.config`, `secretos-*.config` (salvo `*.example.config`), `.env` o `.env.*` (salvo `.env.example`) |
| S08 | `?? "<literal de 12 o más caracteres>"` en una línea con `TOKEN`, `SECRET`, `PASSWORD` o `CLAVE` |
| S09 | Literal Base64 de 40 caracteres o más en una línea con `HMAC`, `Hmac`, `Key` o `Secret` (como el caso de H-02) |

**Archivos `*.example` y excepciones.**
- En `*.example.config` y `*.example`, las reglas S01-S04 se dan por buenas solo si el valor está vacío o es un marcador `__[A-Z0-9_]+__`.
- Plantillas: `config/secretos-tienda.example.config` y `config/secretos-admin.example.config`.
- Excepciones: `.secretscan-allow`, con el formato `ruta|regla|sha256 de la línea|justificación`.

**Activación al compilar (D-13).**
- Target `ActivarHooksGit` en el `Directory.Build.targets` que ya existe. Se ejecuta `BeforeTargets="Build"`, con las condiciones `DesignTimeBuild != true`, `CI != true`, `GITHUB_ACTIONS != true` y que exista `.git`.
- Lee `git config --local --get core.hooksPath` y solo escribe `.githooks` si el valor es otro (idempotente).
- Usa `ContinueOnError="true"`: si falta git, emite un aviso y no falla la compilación.
- `[Seguro]` Lo importan los proyectos de estilo antiguo (vía `Microsoft.Common.targets`) y el SDK. El `BuildDependsOn` actual no se toca.
- Respaldo: `tools/secretos/instalar-hooks.ps1` y `.sh`.
- Límite: `--no-verify` salta el control y no hay control en el servidor de GitHub.

### 2.6 `CapaPresentacionAdmin/deploy/_staging` (HU-12)

| Pregunta | Respuesta | Certeza |
|---|---|---|
| ¿Lo ignora git? | Sí, `.gitignore` L373. | `[Seguro]` |
| ¿Contiene secretos? | Según la spec, sí. Las herramientas de lectura agotan el tiempo por el volumen anidado. | `[Probable]` |
| ¿Cuántos niveles hay? | Lo mide T-10 (solo lectura). | — |
| ¿Lo incluye el CI? | No: no está versionado. | `[Seguro]` |
| Causa | El perfil de VS publica dentro de la carpeta del proyecto (`deploy\_staging`), y cada publicación anida el resultado anterior (`AllFilesInProjectFolder` o una copia de la carpeta). Los `.pubxml` de Admin no se pudieron leer con `Grep` (`[Probable]` están en UTF-16). T-10 lo confirma en VS. | `[Probable]` |
| ¿Se sirve en el sitio? | Solo si una publicación desde VS lo subió. T-10 lo comprueba por HTTP. | `[Especulando]` |

**Corrección sin borrar nada:**
1. Destino del perfil en `D:\GeboArt.Dev\kelororiginalclothing.com\_publish\admin\` (lo cambia el dueño en su perfil).
2. `ExcludeFoldersFromDeployment=deploy` y `FilesToIncludeForPublish=OnlyFilesToRunTheApp` en `CapaPresentacionAdmin.csproj`.
3. `hiddenSegments` `deploy` en `CapaPresentacionAdmin/Web.config`.
4. Borrar los niveles existentes: lo decide el dueño aparte (D-17).

---

## 3. Alternativas descartadas

| Alternativa | Motivo técnico |
|---|---|
| `connectionStrings configSource=` | `[Seguro]` Exige una ruta dentro de la aplicación, y el `msdeploy sync` del CI lo borraría. Además solo cubre la cadena. |
| `aspnet_regiis -pef` | `[Probable]` No hay shell en site4now y las claves RSA o DPAPI son de máquina. El `Web.config` cifrado seguiría versionado o habría que cifrarlo a mano en cada despliegue. |
| Archivo propio (JSON o XML) leído por código | Exige un analizador, una caché y sustituir todas las lecturas de `AppSettings`. Es el plan C. |
| Variables de entorno | No disponibles en site4now (D-01). |
| Transformación `Web.Release.config` con la ruta | `[Seguro]` El CI usa Release en los 2 entornos. |
| gitleaks, Husky o pre-commit (Python) | Dependencias externas o pesadas (§2.5). |
| Un usuario por aplicación | Técnicamente mejor (rotación independiente y trazabilidad), pero **site4now limita a 5 usuarios SQL y están todos ocupados**. El dueño decide un usuario por entorno (DA-05). Queda como mejora futura. |

---

## 4. Contratos

### 4.1 No hay endpoints HTTP nuevos

`POST /Tienda/CACHE_PURGAR_WEB` no cambia (`TiendaController.cs` L1226-L1259): `token` (formulario o cabecera `X-Cache-Purge-Token`), `clave` ∈ {`catalogo`, `recientes`, `todo`}; respuestas 403, 401 y 200.

### 4.2 Claves de configuración (solo nombres)

| Clave | Tienda | Admin | Obligatoria | Uso |
|---|---|---|---|---|
| `DB_CONEXION` | Sí | Sí | Sí | `CapaDatos.Conexion.cn`. El mismo usuario limitado del entorno en las 2 aplicaciones (DA-05). |
| `SMTP_FROM_EMAIL` | Sí | Sí | Sí | `CN_Correo` |
| `SMTP_FROM_PASSWORD` | Sí | Sí | Sí | `CN_Correo` |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENABLE_SSL` | Opcional | Opcional | No | `CN_Correo` |
| `CACHE_PURGE_TOKEN` | Sí (receptor) | Sí (emisor) | Sí | El mismo valor en las 2 aplicaciones de un entorno. |
| `JWT_SECRET` | Sí | No | Sí | Firma de los JWT de clientes (DA-01) |
| `AZUL_AUTH_KEY`, `AZUL_AUTH_KEY_TEST`, `AZUL_AUTH_KEY_PROD` | Sí | No | Según `AZUL_PAYMENT_MODE` | Pasarela Azul (DA-01) |

- Parámetro de Web Deploy: `SecretosArchivo`.
- Variables de GitHub (no son secretos): `SECRETOS_ARCHIVO_TIENDA` y `SECRETOS_ARCHIVO_ADMIN`, en el environment `staging` (fase 1) y en `production` (fase 2).

### 4.3 Esquema de datos

No hay migraciones de esquema. Los cambios de BD son de seguridad (usuario y permisos) y los ejecuta el dueño (§4.5).

### 4.4 Inventario de DDL y SQL dinámico (HU-03)

| Archivo y línea | Sentencia | Tipo | Condición | Necesita `db_ddladmin` |
|---|---|---|---|---|
| `CD_Catalogo.cs` L247-L254 | `DROP TABLE #TIENDA_CARRITO_WEB_SNAPSHOT` y `SELECT ... INTO #...` | Temporal | — | No `[Seguro]` |
| `CD_Clientes.cs` L375-L386 | `CREATE TABLE dbo.APP_SECUENCIA_ANUAL` | Permanente | Solo si no existe | Solo si falta la tabla |
| `CD_Pago_Intent_Web.cs` L268-L289 | `CREATE TABLE dbo.APP_PAGO_INTENT_ITEMS` y su índice | Permanente | `IF OBJECT_ID(...) IS NULL` | Solo si falta la tabla |

- `[Probable]` Si las 2 tablas ya existen, no hace falta `db_ddladmin`. Lo comprueba el script 0. Si falta alguna, el dueño la crea con su usuario `db_owner` antes de cambiar la aplicación.
- SQL dinámico en `CapaDatos`: `sp_executesql` en `CD_Catalogo.cs` L333 y en `CD_Pedidos.cs` L5242, L5293, L5458, L5531, L5574, L6094 y L7554. Son lotes de texto parametrizados que cubren `db_datareader` y `db_datawriter` `[Seguro]`.
- Dentro de los procedimientos: lo localiza el script 0. `[Probable]` `TRUNCATE`, `ALTER` o `IDENTITY_INSERT` exigen `ALTER` sobre la tabla.
- `[Seguro]` Hay 505 llamadas `CommandType.StoredProcedure` en 58 archivos `CD_*.cs`. Tienda y Admin comparten `CapaDatos`. El reparto por aplicación (T-12) queda para la iteración 2 (DA-06); con un usuario compartido por entorno (DA-05) no hace falta para esta feature.

### 4.5 Usuario de BD por entorno y scripts T-SQL (los ejecuta el dueño)

**Decisión (DA-05, DA-06).** Un usuario limitado por entorno, compartido por Tienda y Admin:

| Entorno | BD | Usuario (nombre propuesto, lo fija el dueño) | Cuándo |
|---|---|---|---|
| Desarrollo | `db_aa1fe7_kelordevelopment` | `kelor_app_dev` | Fase 1 |
| Producción | La que clasifique la guía (DA-04) | `kelor_app_prod` | Fase 2 (autorización aparte) |

- Roles: `db_datareader`, `db_datawriter` y `GRANT EXECUTE ON SCHEMA::dbo`. Sin `db_owner`, `db_ddladmin`, `db_securityadmin` ni `db_accessadmin`.
- `CapaClienteTienda` no usa ningún usuario.
- Cupo: el plan ocupa 2 de los 5 usuarios SQL; el dueño los libera unificando los de prueba (DA-05).
- `[Seguro]` `CREATE LOGIN` exige `ALTER ANY LOGIN` a nivel de servidor, que `db_owner` no tiene. Por eso el dueño crea el usuario y su contraseña en el **Database Manager de site4now**. Los scripts no llevan contraseña ni marcador. `[Probable]` El panel asigna `db_owner` al usuario nuevo y el script se lo quita.

**Script 0: comprobaciones previas (solo `SELECT`, en cada BD antes de su script).**

```sql
-- Script 0: precondiciones. Solo lectura.
SELECT 'APP_SECUENCIA_ANUAL' AS tabla, OBJECT_ID('dbo.APP_SECUENCIA_ANUAL', 'U') AS object_id
UNION ALL
SELECT 'APP_PAGO_INTENT_ITEMS', OBJECT_ID('dbo.APP_PAGO_INTENT_ITEMS', 'U');
-- Si algún object_id es NULL: crear la tabla con el usuario db_owner ANTES de cambiar la aplicación.

SELECT s.name AS esquema, o.name AS objeto, o.type_desc,
       CASE WHEN m.definition LIKE '%TRUNCATE TABLE%'    THEN 1 ELSE 0 END AS usa_truncate,
       CASE WHEN m.definition LIKE '%CREATE TABLE%'      THEN 1 ELSE 0 END AS usa_create_table,
       CASE WHEN m.definition LIKE '%ALTER TABLE%'       THEN 1 ELSE 0 END AS usa_alter_table,
       CASE WHEN m.definition LIKE '%DROP TABLE%'        THEN 1 ELSE 0 END AS usa_drop_table,
       CASE WHEN m.definition LIKE '%IDENTITY_INSERT%'   THEN 1 ELSE 0 END AS usa_identity_insert,
       CASE WHEN m.definition LIKE '%sp_executesql%' OR m.definition LIKE '%EXEC(%' OR m.definition LIKE '%EXEC (%'
            THEN 1 ELSE 0 END AS usa_sql_dinamico,
       CASE WHEN m.definition LIKE '%EXECUTE AS%'        THEN 1 ELSE 0 END AS usa_execute_as
FROM sys.sql_modules m
JOIN sys.objects o ON o.object_id = m.object_id
JOIN sys.schemas s ON s.schema_id = o.schema_id
WHERE m.definition LIKE '%TRUNCATE TABLE%' OR m.definition LIKE '%CREATE TABLE%'
   OR m.definition LIKE '%ALTER TABLE%'    OR m.definition LIKE '%DROP TABLE%'
   OR m.definition LIKE '%IDENTITY_INSERT%' OR m.definition LIKE '%sp_executesql%'
   OR m.definition LIKE '%EXEC(%' OR m.definition LIKE '%EXEC (%' OR m.definition LIKE '%EXECUTE AS%'
ORDER BY s.name, o.name;
-- Lo que afecte solo a #temporales no necesita permisos extra.
-- TRUNCATE, ALTER, CREATE o DROP sobre tablas permanentes: anotar la tabla para el GRANT ALTER opcional.

SELECT DISTINCT s.name FROM sys.objects o JOIN sys.schemas s ON s.schema_id = o.schema_id
WHERE o.is_ms_shipped = 0;   -- si hay más esquemas que dbo, repetir el GRANT EXECUTE por esquema
```

**Script 1: entorno de DESARROLLO (fase 1, en `db_aa1fe7_kelordevelopment`).**

```sql
-- Script 1: usuario limitado del entorno de desarrollo, compartido por Tienda y Admin.
-- Ejecutar en modo SQLCMD. Sin contraseña: se fija en el Database Manager de site4now.
:setvar USUARIO_APP "kelor_app_dev"   -- sustituir por el nombre real creado en el panel

SET XACT_ABORT ON;
BEGIN TRAN;
IF DB_NAME() <> N'db_aa1fe7_kelordevelopment'
    THROW 50000, 'Este script es solo para la BD de desarrollo.', 1;
IF DATABASE_PRINCIPAL_ID('$(USUARIO_APP)') IS NULL
    THROW 50001, 'El usuario no existe en esta BD. Crearlo antes en el Database Manager.', 1;

IF IS_ROLEMEMBER('db_owner', '$(USUARIO_APP)') = 1          ALTER ROLE db_owner         DROP MEMBER [$(USUARIO_APP)];
IF IS_ROLEMEMBER('db_ddladmin', '$(USUARIO_APP)') = 1       ALTER ROLE db_ddladmin      DROP MEMBER [$(USUARIO_APP)];
IF IS_ROLEMEMBER('db_securityadmin', '$(USUARIO_APP)') = 1  ALTER ROLE db_securityadmin DROP MEMBER [$(USUARIO_APP)];
IF IS_ROLEMEMBER('db_accessadmin', '$(USUARIO_APP)') = 1    ALTER ROLE db_accessadmin   DROP MEMBER [$(USUARIO_APP)];

ALTER ROLE db_datareader ADD MEMBER [$(USUARIO_APP)];
ALTER ROLE db_datawriter ADD MEMBER [$(USUARIO_APP)];
GRANT EXECUTE ON SCHEMA::dbo TO [$(USUARIO_APP)];
-- Solo si el script 0 encontró TRUNCATE/ALTER sobre tablas permanentes en procedimientos:
-- GRANT ALTER ON OBJECT::dbo.<TABLA> TO [$(USUARIO_APP)];   -- una línea por tabla, justificada en QA
COMMIT;

-- Verificación (lectura)
SELECT r.name AS rol FROM sys.database_role_members m
JOIN sys.database_principals r ON r.principal_id = m.role_principal_id
JOIN sys.database_principals u ON u.principal_id = m.member_principal_id
WHERE u.name = '$(USUARIO_APP)';
SELECT permission_name, state_desc, class_desc, SCHEMA_NAME(major_id) AS esquema
FROM sys.database_permissions WHERE grantee_principal_id = DATABASE_PRINCIPAL_ID('$(USUARIO_APP)');
```

**Script 2: entorno de PRODUCCIÓN (fase 2, NO se ejecuta sin autorización aparte).** Es idéntico al script 1, salvo:
- `:setvar USUARIO_APP "kelor_app_prod"`;
- la guarda `IF DB_NAME() <> N'<BD de producción según la guía>' THROW ...`.

Se entrega como archivo aparte.

**Prueba negativa (HU-03).** Conectado con el usuario nuevo, `CREATE TABLE dbo.zz_prueba_permisos (id INT);` debe fallar con el error 262. Un `ALTER PROCEDURE` de prueba también debe fallar.

**Usuario `db_owner` actual.** Se conserva para administrar. El dueño le cambia la contraseña en la rotación de cada entorno, después de que la batería pase con el usuario nuevo.

---

## 5. Seguridad

- **Autenticación y autorización:** no cambian para los usuarios finales. Sin `db_owner` en las aplicaciones.
- **Validación de entradas:** no hay entradas nuevas. `SecretosArchivo` lo fija el operador.
- **Gestión de secretos:**
  - Ningún secreto en archivos versionados ni en la DLL, incluidos `JWT_SECRET` y la clave Azul (DA-01).
  - Sin valores de respaldo en el código (S08).
  - Se borran los métodos con secretos en el código (DA-02).
  - Archivos fuera de `wwwroot` (pendiente de T-01) y fuera de los repos.
- **Logs (HU-07):** solo el nombre de la clave y el tipo de fallo; nunca `ex.Message` de `SmtpException`; `AccesoController` deja de devolver `ex.Message`. `[Probable]` `Trace.TraceError` necesita un *listener*; la guía incluye comprobarlo.
- **Control local:** hooks y escaneo en el CI de `development` (T-13).
- **Historia de git:** conserva los valores (D-05). Por eso la rotación del dueño es obligatoria para cerrar.
- **Superficie HTTP:** `hiddenSegments` `deploy` en Admin. `.config` ya está bloqueado.

---

## 6. Plan de implementación

### 6.1 Tests

- `[Seguro]` `tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: SDK, `net472`, MSTest. Referencia `CapaDatos`, `CapaEntidad`, `CapaNegocio` y `CapaPresentacionTienda`, no Admin.
- Comando, desde `backend/`: `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`.
- La lógica de Admin que haya que probar se extrae a `CapaNegocio` o `CapaDatos`.

### 6.2 Tareas (en orden)

Asignación:
- `backend-dev`: código, CI y scripts.
- `qa-engineer`: aceptación, README y documentación de las funciones nuevas.
- `frontend-dev`: sin tareas (D-14).

| # | Tarea | Responsable | Tests o verificación |
|---|---|---|---|
| T-01 | **Spike en staging, autorizado (DA-07).** El dueño sube por FTP `_secretos\prueba.config` (clave inocua `PRUEBA_SECRETOS=ok`) fuera de `wwwroot`. Rama temporal desde `development` con `appSettings file="<ruta absoluta>"` y un endpoint de diagnóstico temporal que devuelve solo `true` o `false`. Se despliega en staging, se comprueba y se retira. Sale la ruta absoluta definitiva. Si falla, plan B. | backend-dev y dueño | Registro en QA (sin valores). |
| T-02 | `SecretosConfig` y `ConfiguracionFaltanteException`. | backend-dev | `SecretosConfigTests`: devuelve el valor; vacío o con espacios cuenta como faltante; excepción con `Clave`; el centinela `VALOR_CENTINELA_123` no aparece en `Message` ni en un `TraceListener` de prueba; se registra una sola vez por clave. |
| T-03 | `Conexion.cn` como propiedad sobre `DB_CONEXION`. | backend-dev | `ConexionTests`: sin clave → excepción con `DB_CONEXION`; con clave → la devuelve; no lee `connectionStrings`. |
| T-04 | Revisar los `catch` que registren `ConnectionString` o `ex.ToString()` de la conexión. | backend-dev | Búsqueda documentada en el PR. |
| T-05 | `SmtpOpciones` y `CN_Correo`. | backend-dev | `CN_CorreoTests`: claves que faltan → `FaltaConfiguracion` con el nombre; valores por defecto; `ToString()` sin clave; `SmtpException` simulado → `FalloAutenticacion` sin valor en el log (fábrica sustituible o `SpecifiedPickupDirectory`). |
| T-06 | Sustituir los envíos (AccesoController, los 11 puntos de ClienteController, Enviar_CorreoController). **Borrar `CN_Recursos.EnvarCorreo` y `CN_Recursos.ConvertirSha512`**, conservando la clase (DA-02). | backend-dev | Test de contrato: 0 apariciones de `fromPassword`, `DefaultOtpFromPassword`, `NetworkCredential("`, `EnvarCorreo` y `ConvertirSha512` en `*.cs`; `SMTP_FROM_PASSWORD` solo en `CN_Correo.cs`; la solución compila. Test de AccesoController: sin configuración, mensaje genérico. |
| T-07 | Token de purga en el emisor y el receptor, sin valor por defecto. | backend-dev | Tienda: 403, 401 y 200 con fuente sustituida. Admin: decisión "¿enviar?" extraída a `CapaNegocio` (por ejemplo `CN_CachePurga.ResolverToken`), con un test de que no envía si falta. |
| T-08 | Limpiar la configuración versionada (§2.4), **incluidos `JWT_SECRET` y `AZUL_AUTH_KEY*` (DA-01)**. `appSettings file=` en Tienda y Admin y `parameters.xml` con `SecretosArchivo`. Comprobar que la falta de `JWT_SECRET` o de la clave Azul produce un fallo controlado y no un respaldo. | backend-dev | Compilación Release. Test de contrato: ningún `Web*.config` ni `Settings.*` versionado tiene `Password=`/`Pwd=` ni las claves de S04 con valor. Test: sin `JWT_SECRET` no se emite el JWT (error controlado). La comprobación de la DLL de HU-06 la hace el dueño en local. |
| T-09 | Plantillas `.example.config` con todas las claves de §4.2 y `.gitignore`. | backend-dev | Reglas S07 y `.example` (T-11). |
| T-10 | HU-12: medir `_staging` (solo lectura), documentar el perfil, `ExcludeFoldersFromDeployment`, `FilesToIncludeForPublish` y `hiddenSegments`. No se borra nada. | backend-dev y dueño | QA: 2 publicaciones sin niveles nuevos; `GET /deploy/_staging/` → 404 en staging. |
| T-11 | Escáner, reglas S01-S09, `.secretscan-allow`, hooks, target `ActivarHooksGit` y scripts de instalación. `-Modo arbol` hasta 0 hallazgos. | backend-dev | `tools/secretos/probar-escaner.ps1` con casos sintéticos en un repo temporal de `%TEMP%`: cada regla detecta su caso; `.example` con marcador pasa y con valor falla; salida enmascarada; menos de 30 s. Target: 2 compilaciones, `core.hooksPath` = `.githooks` y la 2.ª no escribe. |
| T-12 | Inventario de procedimientos por aplicación. **Iteración 2, fuera de esta feature (DA-06).** | — | — |
| T-13 | Workflow, **solo la parte de `development` y staging (DA-07, DA-08)**: `-setParam SecretosArchivo` en el `msdeploy` del job `deploy_staging` (y en su rollback), con fallo claro si la variable está vacía. Paso de escaneo `-Modo arbol` en el job `build` y en el build de `deploy_staging`. **El job `deploy_production` no se modifica**: su cambio queda descrito en §6.3, fase 2. | backend-dev | Push a `development` (con autorización del dueño) y comprobación una sola vez del resultado. |
| T-14 | Aceptación de HU-03 (desarrollo), HU-04 a HU-10, HU-12 y HU-14 con las credenciales actuales en staging y en local. | qa-engineer | Nota `QA - externalizar-secretos-backend`: forzar la falta de cada clave y buscar el centinela en los logs. |
| T-15 | README del backend (configuración de secretos, hooks, `--no-verify`, enlace a la guía y versión **menor**) y documentación XML de `SecretosConfig`, `CN_Correo` y `SmtpOpciones`. | qa-engineer | Code review. |
| T-16 | Guía HU-13 en el vault (§8), con la tabla de catálogos (DA-04) y el resultado de T-17. Sin valores. | qa-engineer y orquestador | Revisión: 0 valores. |
| T-17 | **Localizar el token de purga del frontend (DA-03)**, solo lectura y solo nombres: código del frontend (incluido `next.config.*` y `middleware`), sus `.env*`, sus `.github/workflows/*.yml` y los **nombres** de secretos y variables del repo frontend en GitHub (`gh secret list` y `gh variable list`, si el dueño lo autoriza). Resultado: ruta del archivo y nombre de la clave, o "no existe". Sin modificar el frontend. | backend-dev | Nota en la guía. |

Orden: T-01 → (T-02 → T-03; T-05 → T-06; T-07) → T-04 → T-08 → T-09 → T-10 → T-11 → T-13 → T-17 → T-14 → T-15 → T-16. T-11 tiene que estar en la rama antes del primer push.

Checks locales antes del push:
- `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`;
- `msbuild KelorMVC.sln /p:Configuration=Release`;
- `tools/secretos/escanear-secretos.ps1 -Modo arbol`;
- los patrones de CodeQL.

### 6.3 Despliegue

**Fase 1: `development` y staging (autorizada, se ejecuta)**

`[Seguro]` Un merge en `development` despliega solo a staging con `db_aa1fe7_kelordevelopment`. Los archivos externos tienen que estar antes del merge.

1. Implementación (T-02 a T-13) en una rama de `development`, con el control local activo desde el primer push.
2. Guía en el vault (T-16, con T-17).
3. Configuración de staging:
   - el dueño sube `admin-staging.config` y `tienda-staging.config` con las credenciales **actuales** (ruta de T-01);
   - crea las variables `SECRETOS_ARCHIVO_TIENDA` y `SECRETOS_ARCHIVO_ADMIN` en el environment `staging`;
   - actualiza sus `.pubxml` locales.
4. Merge en `development` (con autorización del dueño). Batería de humo en los primeros 15 minutos:
   - catálogo;
   - pedido de prueba;
   - login de cliente (procedimientos y JWT);
   - OTP, registro y restablecimiento;
   - correo del admin;
   - purga desde el admin;
   - página de pago Azul en modo de prueba.
   - Comprobar 404 o 403 en la ruta del archivo y en `/deploy/_staging/`.
5. HU-03 en desarrollo:
   - el dueño crea `kelor_app_dev` en el Database Manager;
   - ejecuta los scripts 0 y 1;
   - cambia `DB_CONEXION` en los 2 archivos de staging y en sus archivos locales;
   - recicla los pools;
   - repite la batería y la prueba negativa.
6. QA (T-14) y code review.
7. Rotación de lo que **solo afecta a desarrollo**, la hace el dueño después de QA:
   - contraseña del usuario de desarrollo (y la del `db_owner` de desarrollo);
   - `CACHE_PURGE_TOKEN` de staging, con un valor nuevo propio de staging y el mismo en Admin y Tienda;
   - `JWT_SECRET` de staging (obliga a iniciar sesión otra vez en staging);
   - `AZUL_AUTH_KEY_TEST`, si el proveedor permite regenerarla.
   - Reciclar los pools y repetir la batería.

**Fase 2: producción (documentada, NO se ejecuta sin autorización aparte, DA-08)**

8. Cambio del job `deploy_production` del workflow: `-setParam SecretosArchivo` en el `msdeploy` y en el rollback, con las variables del environment `production`.
9. El dueño:
   - sube `admin-produccion.config` y `tienda-produccion.config`;
   - crea `kelor_app_prod` y ejecuta los scripts 0 y 2 en la BD de producción;
   - despliega a producción con el flujo que decida;
   - pasa la batería de humo.
10. Rotación de lo que afecta a producción:
    - contraseña de aplicación de Gmail (se comparte entre entornos, ver R-GMAIL);
    - contraseña de BD de producción;
    - `CACHE_PURGE_TOKEN` de producción (backend y, según T-17, frontend);
    - `JWT_SECRET` de producción: **todos los clientes tendrán que iniciar sesión otra vez**;
    - `AZUL_AUTH_KEY_PROD` y `AZUL_AUTH_KEY` con el proveedor.
11. **Cierre:** el dueño confirma la rotación de los secretos de los 2 entornos y queda registrada con fecha en la nota de QA. `[Seguro]` Según el criterio de cierre de la spec (4 secretos rotados, incluidos Gmail y la BD de producción), la feature queda en "pendiente de rotación por el dueño" hasta terminar la fase 2. QA puede aprobar al final de la fase 1.

---

## 7. Riesgos y consecuencias

| ID | Tipo | Riesgo o consecuencia | Certeza | Mitigación |
|---|---|---|---|---|
| R-PROD | Negativo | Hasta la fase 2, **producción sigue con el código y el `Web.config` antiguos**, que tienen los secretos. Si alguien despliega a producción código de `development` antes de la fase 2, producción arranca sin `DB_CONEXION`, SMTP, JWT ni la clave Azul y falla en la primera petición. | `[Seguro]` | El job `deploy_production` no se toca y la guía prohíbe desplegar a producción hasta la fase 2. La fase 2 empieza por subir los archivos. |
| R-GMAIL | Negativo | La contraseña de aplicación de Gmail se comparte entre staging y producción. Rotarla en la fase 1 cortaría los correos de producción, que la llevan en el código. | `[Seguro]` | Se rota solo en la fase 2 (paso 10). Alternativa: una 2.ª contraseña de aplicación para staging desde la fase 1 (la cuenta personal con 2FA lo permite, D-02); la expuesta solo se revoca en la fase 2. |
| R-01 | Negativo | Confianza parcial en site4now. | `[Especulando]` | T-01 y el plan B. |
| R-02 | Negativo | Desplegar sin el archivo externo hace fallar la aplicación. | `[Seguro]` | Fallo claro en el log; orden de §6.3; T-13 falla si falta la variable. |
| R-03 | Negativo | Cambiar el archivo no reinicia la aplicación. | `[Seguro]` | Reciclar el pool (guía). |
| R-04 | Negativo | Un procedimiento con `TRUNCATE`, `ALTER` o `IDENTITY_INSERT` no detectado falla con los permisos limitados. | `[Probable]` | Script 0; batería en desarrollo antes que en producción; vuelta atrás cambiando `DB_CONEXION` y reciclando el pool. |
| R-05 | Negativo | El usuario limitado lee y escribe todas las tablas y lo comparten Tienda y Admin: una cadena filtrada de una aplicación da el mismo acceso a datos que la otra. | `[Seguro]` | Aceptado (DA-05, DA-06). Iteración 2 y separación futura. |
| R-06 | Negativo | Rotar el token en un solo lado deja la purga en 401. | `[Seguro]` | Rotación coordinada en Admin y Tienda (y el frontend según T-17). |
| R-07 | Negativo | `--no-verify`, o que git no esté en el `PATH` de VS. | `[Seguro]` | El pre-push revisa todos los commits; escaneo en el CI de `development`; script de respaldo. |
| R-08 | Negativo | Falsos positivos del escáner (S05, S09). | `[Probable]` | `.secretscan-allow` con hash y code review. |
| R-09 | Negativo | `_staging` conserva copias de la cadena antigua. | `[Probable]` | Dejan de valer tras la rotación; `hiddenSegments`; el borrado lo decide el dueño (D-17). |
| R-10 | Negativo | Rotar `JWT_SECRET` cierra todas las sesiones de clientes del entorno. | `[Seguro]` | Avisado en la guía (DA-01); rotar en un horario de poco tráfico. |
| R-11 | Positivo | Una sola fuente SMTP y un solo lector de secretos; rotar ya no exige recompilar. | `[Seguro]` | — |
| R-12 | Positivo | Ningún secreto en archivos versionados ni en la DLL, incluidos el JWT y Azul. | `[Seguro]` (si T-01 sale bien) | — |
| R-13 | Positivo | Sin `db_owner` en las aplicaciones. | `[Seguro]` | — |

---

## 8. Guía HU-13: estructura (la redacta qa-engineer en el vault, sin valores)

Nota propuesta: `Proyectos/Kelor Original Clothing/Operaciones/Guía - configuración y rotación de secretos.md`.

1. **Resumen y límites:**
   - la historia de git no se purga;
   - `--no-verify` salta el control y no hay control en el servidor de GitHub;
   - **no desplegar a producción hasta la fase 2** (R-PROD).
2. **Configuración local (HU-08):** copiar `backend/config/secretos-*.example.config` a `<carpeta padre del clon>\_secretos\backend-tienda.config` y `backend-admin.config`; rellenarlos con las credenciales de desarrollo; comprobar que `git status` está limpio.
3. **Control local (HU-10):** se activa al compilar; si no, `tools/secretos/instalar-hooks.ps1`. Comprobación: `git config core.hooksPath`. Excepciones: `.secretscan-allow`.
4. **Staging (fase 1) y producción (fase 2):** rutas FTP, variables de GitHub, perfiles de VS, reciclar el pool, comprobar HTTP 404/403 y que existe un *trace listener*.
5. **Clasificación de catálogos (DA-04):**
   - `db_aa1fe7_kelordevelopment` = desarrollo;
   - `db_aa1fe7_kelor02` y el catálogo del `IISProfile.pubxml` los clasifica el dueño (producción, prueba o en desuso), solo por nombre.
6. **Lista de rotación** (solo nombres):

| Secreto | Backend local | Backend staging (fase 1) | Backend producción (fase 2) | Frontend | Otros sitios | Cuándo |
|---|---|---|---|---|---|---|
| Contraseña de aplicación de Gmail | `_secretos\backend-tienda.config` y `backend-admin.config` → `SMTP_FROM_PASSWORD` | `<FTP>\_secretos\tienda-staging.config` y `admin-staging.config` → `SMTP_FROM_PASSWORD` | `tienda-produccion.config` y `admin-produccion.config` → `SMTP_FROM_PASSWORD` | No aplica | Cuenta de Google: revocar la contraseña de aplicación expuesta | La revocación, en la fase 2 (R-GMAIL) |
| Credencial de BD de desarrollo | `backend-*.config` → `DB_CONEXION` | `*-staging.config` → `DB_CONEXION` | — | No aplica (el frontend no conecta a la BD) | Database Manager (usuario `kelor_app_dev` y `db_owner` de desarrollo); `.pubxml` locales | Fase 1, después de QA |
| Credencial de BD de producción | — | — | `*-produccion.config` → `DB_CONEXION` | No aplica | Database Manager (`kelor_app_prod` y `db_owner` de producción) | Fase 2 |
| Token de purga | `backend-tienda.config` y `backend-admin.config` → `CACHE_PURGE_TOKEN` (el mismo valor) | `tienda-staging.config` y `admin-staging.config` → `CACHE_PURGE_TOKEN` | `tienda-produccion.config` y `admin-produccion.config` → `CACHE_PURGE_TOKEN` | **Según T-17**: archivo y clave, o "no existe" | Secreto de GitHub del frontend, si T-17 lo encuentra | Staging en la fase 1; producción en la fase 2 |
| `JWT_SECRET` | `backend-tienda.config` → `JWT_SECRET` | `tienda-staging.config` → `JWT_SECRET` | `tienda-produccion.config` → `JWT_SECRET` | No aplica | **Rotarlo obliga a todos los clientes a iniciar sesión otra vez** | Staging en la fase 1; producción en la fase 2 |
| Clave Azul | `backend-tienda.config` → `AZUL_AUTH_KEY_TEST` | `tienda-staging.config` → `AZUL_AUTH_KEY_TEST` | `tienda-produccion.config` → `AZUL_AUTH_KEY_PROD` y `AZUL_AUTH_KEY` | No aplica | Portal o soporte del proveedor Azul | Prueba en la fase 1; producción en la fase 2 |

No se rota: la credencial Gmail de prueba del método borrado `CN_Recursos.EnvarCorreo` (DA-02).

7. **Batería de humo:** casos de §6.3, paso 4.
8. **Registro:** confirmación de la rotación con fecha en la nota de QA, sin valores.

---

## 9. Preguntas para el dueño

Las preguntas P-01 a P-08 están resueltas (DA-01 a DA-08). Quedan abiertas, sin bloquear la fase 1:

| ID | Pregunta | Cuándo |
|---|---|---|
| Q-F2 | Autorización de la fase 2 (producción): flujo de despliegue, cambio de `deploy_production` y script 2. | Al terminar la fase 1 |
| Q-T17 | ¿Autoriza listar los **nombres** de secretos y variables del repo frontend en GitHub (`gh secret list` y `gh variable list`) para T-17? | Antes de T-17 |
| Q-GMAIL | ¿Prefiere crear ya una 2.ª contraseña de aplicación para staging (R-GMAIL) o esperar a la fase 2? | Antes del paso 3 de la fase 1 |

ADR aprobado por el dueño el 2026-10-27.

Proyecto: [[KOC]]

## Decisión posterior del dueño (2026-10-27)

- DA-09: no se crea una segunda contraseña de aplicación de Gmail para staging. Staging y producción siguen con la misma credencial; su revocación y rotación van en la fase 2 (R-GMAIL).
- DA-10 (H-11): la `machineKey` de Admin se incluye en la feature. Implementada con `configSource="machineKey.secrets.config"` (archivo ignorado dentro de la app) y `-skip` de Delete en msdeploy solo para staging.

## Corrección tras el primer despliegue (2026-10-29)

- DA-11: T-01 dio **NO** en la práctica. site4now no da a la app lectura fuera de la carpeta del sitio, así que la ubicación de staging pasa de `<raíz FTP>\_secretos\` a **la carpeta de cada sitio**, junto al `Web.config` (`tienda-staging.config` y `admin-staging.config`). Las variables `SECRETOS_ARCHIVO_*` llevan solo el nombre del archivo y el sync y el rollback de staging agregan un `-skip` de Delete para ese archivo (mismo patrón que DA-10). Se descarta `App_Data` porque el sync lo borra entero. Detalle: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - secretos-dentro-del-sitio|Fix - secretos-dentro-del-sitio]].
