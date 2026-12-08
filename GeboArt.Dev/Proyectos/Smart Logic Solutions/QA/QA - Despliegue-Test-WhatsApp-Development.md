---
tags: [sls, qa, whatsapp, deploy-test, github-actions, msdeploy]
tipo: qa
proyecto: "Smart Logic Solutions"
rama: development
fecha: 2026-12-01
estado: aprobado
---

# QA - Despliegue Test WhatsApp (`webhook/whatsapp/test-send` + `hello_world`), Arquitectura Dual `_secrets` y Paquete Compilado Puro (`backend-iis-deploy`)

- **Proyecto**: [[SLS|Smart Logic Solutions (SLS)]]
- **Rama evaluada**: `development` (certificación de empaquetado compilado puro `OnlyFilesToRunTheApp`, exclusión de `<setAcl>`, sincronización real `msdeploy.exe`, arquitectura dual `_secrets` y remediación `MSB4018`)
- **Artefactos evaluados**: `Tests\bin\WhatsAppUnitTests.exe`, `_secrets\appSettings.secrets.example.config`, `.gitignore`, `CapaPresentacionAdmin\CapaPresentacionAdmin.csproj`, `CapaPresentacionAdmin\Web.config`, `CapaPresentacionAdmin\Web.Release.config`, `CapaPresentacionAdmin\connections.config`, `.github\workflows\backend-iis-deploy.yml`, `Publish-Test\msdeploy\admin.zip`, `README.md`
- **Veredicto Final**: **APROBADO** *(con advertencia heredada de credencial SMTP en `Web.config`)*

---

## 1. Suite de Pruebas Unitarias y de Integración (`WhatsAppUnitTests.exe`)

- **Binario ejecutado**: `Tests\bin\WhatsAppUnitTests.exe` (re-ejecutado tras el fix `MSB4018`)
- **Resultado**: **25 APROBADOS, 0 FALLIDOS** (código de salida `0`).

| Criterio / Historia | Test Asociado | Resultado |
|---|---|---|
| HU-01 Handshake GET exitoso | `HU-01 Caso Feliz: Handshake exitoso retorna HTTP 200 con challenge exacto` | OK |
| HU-01 Handshake GET verify_token inválido | `HU-01 Caso Límite: Handshake con verify_token erróneo retorna HTTP 403 Forbidden` | OK |
| HU-01 Handshake GET hub.mode inválido | `HU-01 Caso Límite: Handshake con hub.mode != 'subscribe' retorna HTTP 403 Forbidden` | OK |
| HU-02 Firma HMAC-SHA256 válida | `HU-02 Caso Feliz: Firma HMAC-SHA256 válida sobre payload es aceptada` | OK |
| HU-02 Firma alterada/falsificada | `HU-02 Caso Límite: Firma alterada/falsificada es rechazada (retornará 401)` | OK |
| HU-02 Headers vacíos o mal formados | `HU-02 Caso Límite: Headers vacíos o mal formados son rechazados tajantemente` | OK |
| HU-02 Comparación en tiempo constante | `HU-02 Seguridad: Comparación en tiempo constante previene timing attacks` | OK |
| HU-02 Idempotencia por `message_id` | `HU-02 Idempotencia: message_id se preserva y deserializa idénticamente en reintentos` | OK |
| HU-03 Mensaje de texto entrante | `HU-03 Caso Feliz: Mensaje de texto libre se procesa y asocia al remitente` | OK |
| HU-03 Respuesta de botón interactivo | `HU-03 Caso Feliz: Respuesta interactiva de botón se reconoce con su ID de confirmación` | OK |
| HU-03 Coordenadas >= 6 decimales | `HU-03 Caso Feliz: Extracción de coordenadas preservando precisión de >= 6 decimales` | OK |
| HU-03 Coordenadas fuera de rango | `HU-03 Caso Límite: Coordenadas geográficas fuera de rango (-90 a 90) son detectadas y filtradas` | OK |
| HU-04 Estados `delivered` y `read` | `HU-04 Caso Feliz: Registro de transiciones de estado 'delivered' y 'read' con timestamp` | OK |
| HU-04 Estado `failed` con detalle | `HU-04 Caso Límite: Estado 'failed' captura código de error de proveedor y descripción` | OK |
| HU-05 Plantilla `coordinacion_entrega` | `HU-05 Caso Feliz: Serialización de plantilla 'coordinacion_entrega' con parámetros requeridos` | OK |
| HU-05 Plantilla `encuesta_nps` | `HU-05 Caso Feliz: Serialización de plantilla 'encuesta_nps' para evaluación post-entrega` | OK |
| HU-05 Texto conversacional saliente | `HU-05 Caso Feliz: Serialización de mensaje conversacional saliente directo` | OK |
| HU-05 Respuesta exitosa Meta Graph API | `HU-05 Caso Feliz: Deserialización de respuesta exitosa de Meta Graph API con ID de mensaje` | OK |
| HU-05 Respuesta de error Meta Graph API | `HU-05 Caso Límite: Deserialización de respuesta de error de Meta Graph API (HTTP 400/401)` | OK |
| HU-06 Variables de configuración | `HU-06 Configuración: Validación de las 5 variables mandatorias de WhatsApp Cloud API` | OK |
| HU-07 Plantilla `hello_world` (`en_US`) | `HU-07 Caso Feliz: Serialización de 'hello_world' (en_US) omite propiedad 'components' cuando es null` | OK |
| HU-07 Normalización de teléfono | `HU-07 Normalización: NormalizarTelefono elimina '+', espacios, guiones y paréntesis` | OK |
| HU-07 Deshabilitación de endpoint test | `HU-07 Seguridad: TestSend responde 404 cuando WhatsApp_EnableTestEndpoint != 'true'` | OK |
| HU-07 Autenticación `X-SLS-Test-Token` | `HU-07 Seguridad: TestSend responde 401 cuando X-SLS-Test-Token es inválido/ausente y permite token válido` | OK |
| HU-07 Validación JSON / `to` y respuesta 200 | `HU-07 Integración Controller: TestSend valida 400 para JSON/'to' inválido y retorna payload JSON estructurado en éxito` | OK |

---

## 2. Validación de Workflow YAML, Remediación `MSB4018` (`ExcludeFilesFromDeployment` / `--%` Removidos) y Propiedades de Empaquetado

| Validación | Evidencia Verificada | Resultado |
|---|---|---|
| Sintaxis YAML (`yaml.safe_load`) | Parseado exitoso en Python (`jobs: ['build', 'deploy_staging', 'deploy_production']`, sin errores de sintaxis). | OK |
| Eliminación de `ExcludeFilesFromDeployment` y `--%` en `.github/workflows/backend-iis-deploy.yml` | **0** ocurrencias de `ExcludeFilesFromDeployment` y **0** ocurrencias de `--%`. En línea 123 (`Package Web Deploy (admin.zip)`), `msbuild` recibe únicamente propiedades escalares (`/p:Configuration=Release /p:DeployOnBuild=true /p:WebPublishMethod=Package /p:PackageAsSingleFile=true /p:PackageLocation="$packagePath" /p:SkipInvalidConfigurations=true /p:FilesToIncludeForPublish=OnlyFilesToRunTheApp /p:ExcludeGeneratedDebugSymbol=true /p:IncludeSetACLProviderOnDestination=False`), evitando el error `MSB4018` en `CollectFilesFromIntermediateAssembly` / `ExcludeFilesFromDeployment`. | OK |
| Eliminación de `ExcludeFilesFromDeployment` y `--%` en `CapaPresentacionAdmin.csproj` | **0** ocurrencias de `ExcludeFilesFromDeployment` y **0** ocurrencias de `--%`. Declara exactamente `<FilesToIncludeForPublish>OnlyFilesToRunTheApp</FilesToIncludeForPublish>`, `<ExcludeGeneratedDebugSymbol>true</ExcludeGeneratedDebugSymbol>` y `<IncludeSetACLProviderOnDestination>False</IncludeSetACLProviderOnDestination>`. | OK |
| Reclasificación `<Content>` ➔ `<None>` en `CapaPresentacionAdmin.csproj` | **0** entradas no-runtime en `<Content Include=...>`; exactamente **35** entradas no-runtime (`connections.config`, `bundleconfig.json`, `.bindings`, `.scss`, `.less`, `.map`) migradas a `<None Include=...>`. | OK |
| Integridad en disco de `CapaPresentacionAdmin/connections.config` | Confirmado intacto en disco (`Test-Path == True`). | OK |
| Reglas `-skip` en los 4 bloques `msdeploy` (Staging/Prod Deploy + Rollback) | **0** ocurrencias de `skipAction=Update`. Presentes **4/4** ocurrencias de `-skip:objectName=setAcl` y **4/4** reglas `skipAction=Delete` para `connections\.config$`, `machineKey\.secrets\.config$`, `\\_secrets(\\|$)` y `\\.well-known(\\|$)`. | OK |

---

## 3. Inspección de Paquete Compilado Puro (`Publish-Test\msdeploy\admin.zip`)

| Chequeo | Evidencia Verificada | Resultado |
|---|---|---|
| Conteo total de entradas | `578` archivos (`643` entradas totales incluyendo directorios en el ZIP). | OK |
| Ausencia de fuentes, símbolos y secretos (`0` entradas prohibidas) | **0** entradas `.cs`, `.csproj`, `.pdb`, `.scss`, `.less`, `.map`, `.sql`, `.bindings`, `bundleconfig.json`, `connections.config`, `appSettings.secrets.config`, `machineKey.secrets.config` ni carpeta `_secrets`. | OK |
| Ausencia de `<setAcl` en `archive.xml` | **0** nodos `<setAcl` en `archive.xml`. | OK |
| Artefactos compilados de runtime | Presentes `31` DLLs en `PackageTmp/bin/*.dll` (`47` DLLs totales bajo `bin/` incluyendo `bin/roslyn/`), `31` archivos en `PackageTmp/bin/roslyn/*`, `64` vistas `PackageTmp/Views/**/*.cshtml` y `PackageTmp/Global.asax`. | OK |
| `PackageTmp/Web.config` transformado (Release) | `<appSettings file="_secrets\appSettings.secrets.config">` (`True`), `<hiddenSegments><add segment="_secrets" /></hiddenSegments>` (`True`) y sin `debug="true"` (`{'targetFramework': '4.7.2'}`). | OK |

---

## 4. Prueba Local de Sincronización Real con `msdeploy.exe`

Se ejecutó `C:\Program Files\IIS\Microsoft Web Deploy V3\msdeploy.exe` sincronizando `Publish-Test\msdeploy\admin.zip` contra una carpeta temporal aislada (`-verb:sync -source:package="..." -dest:auto -setParam:name='IIS Web Application Name',value='<tempDest>'`) aplicando exactamente las mismas reglas `-skip` del workflow (`-skip:objectName=setAcl` y las 4 reglas `skipAction=Delete`), añadiendo únicamente `-skip:objectName=createApp` por tratarse de un directorio temporal en disco sin metabase IIS local:

| Verificación en Destino Temporal | Esperado | Obtenido | Resultado |
|---|---|---|---|
| Código de salida `msdeploy.exe` | `0` | `0` (`639 added, 1 deleted, 0 updated`) | OK |
| `connections.config` preexistente | Preservado intacto (`SENTINEL_CONNECTIONS`) | `SENTINEL_CONNECTIONS` | OK |
| `_secrets\appSettings.secrets.config` preexistente | Preservado intacto (`SENTINEL_SECRETS`) | `SENTINEL_SECRETS` | OK |
| `.well-known\test.txt` preexistente | Preservado intacto (`SENTINEL_WELL_KNOWN`) | `SENTINEL_WELL_KNOWN` | OK |
| `machineKey.secrets.config` preexistente | Preservado intacto (`SENTINEL_MACHINEKEY`) | `SENTINEL_MACHINEKEY` | OK |
| Archivo extra no protegido (`obsolete_extra.txt`) | Eliminado por `-verb:sync` | Eliminado (`Test-Path == False`) | OK |
| Binarios y vistas desplegados | `bin/*.dll` (4 capas + Roslyn), `64` `.cshtml`, `Global.asax`, `Web.config` transformado | Todos presentes e íntegros (`file="_secrets\appSettings.secrets.config"`) | OK |
| Limpieza de carpeta y logs temporales | Eliminados al finalizar | `Test-Path == False` | OK |

---

## 5. Prueba Empírica Previa en .NET Framework 4.7.2 (CLR `4.0.30319.42000`) — Arquitectura Dual `_secrets`

| Escenario Empírico | Condición | Comportamiento Observado | Resultado |
|---|---|---|---|
| **Escenario 1 (Local): `CapaPresentacionAdmin\Web.config`** (`file="..\_secrets\appSettings.secrets.config"`) | **Sin** `<temp>\Local\_secrets\` en disco | No lanza excepción al resolver la ruta relativa; retorna placeholders por defecto. | OK |
| **Escenario 1 (Local): `CapaPresentacionAdmin\Web.config`** (`file="..\_secrets\appSettings.secrets.config"`) | **Con** `<temp>\Local\_secrets\appSettings.secrets.config` | Sobrescribe correctamente las claves desde la raíz en `ConfigurationManager.AppSettings`. | OK |
| **Escenario 2 (Servidor): `PackageTmp/Web.config` de `admin.zip`** (`file="_secrets\appSettings.secrets.config"`) | **Sin** `<temp>\Server\site\_secrets\` en disco | No lanza `DirectoryNotFoundException` ni excepción alguna; retorna valores base. | OK |
| **Escenario 2 (Servidor): `PackageTmp/Web.config` de `admin.zip`** (`file="_secrets\appSettings.secrets.config"`) | **Con** `<temp>\Server\site\_secrets\appSettings.secrets.config` | Sobrescribe correctamente las claves dentro de la raíz del sitio IIS. | OK |

---

## 6. Hallazgos y Advertencias

1. **[ADVERTENCIA DE SEGURIDAD — Media/Alta (Heredada)]** Credencial SMTP heredada en `CapaPresentacionAdmin/Web.config`:
   - Las claves heredadas `Correo` y `Clave` en `<appSettings>` conservan valores en texto plano en `CapaPresentacionAdmin/Web.config`.
   - **Recomendación**: Externalizar `Clave` dentro de `_secrets/appSettings.secrets.config`, reemplazar su valor en `Web.config` por `CONFIGURAR_CLAVE_SMTP` y rotar la contraseña de aplicación SMTP.
2. **[VERIFICACIÓN DE ENTORNO GITHUB — Informativa]** Etiquetas de runner y acciones en `.github/workflows/backend-iis-deploy.yml`:
   - Confirmar en la primera ejecución de GitHub Actions la disponibilidad de `windows-2025-vs2026` y tags `@v3`/`@v5`, así como los 5 secrets (`IIS_SITE_ADMIN`, `APP_BASE_URL_ADMIN`, `MSDEPLOY_ENDPOINT_ADMIN`, `MSDEPLOY_USERNAME`, `MSDEPLOY_PASSWORD`) por environment (`staging` y `production`).

---

## 7. Veredicto Final

**APROBADO** — Validado el fix `MSB4018`: `.github/workflows/backend-iis-deploy.yml` (YAML válido con `yaml.safe_load`) y `CapaPresentacionAdmin\CapaPresentacionAdmin.csproj` eliminaron por completo `ExcludeFilesFromDeployment` y `--%`, manteniendo `OnlyFilesToRunTheApp`, `ExcludeGeneratedDebugSymbol=true`, `IncludeSetACLProviderOnDestination=False` y **35** entradas no-runtime migradas de `<Content>` a `<None>`. `Publish-Test\msdeploy\admin.zip` (`578` archivos / `643` entradas) contiene **0** entradas prohibidas y **0** nodos `<setAcl` en `archive.xml`, con runtime íntegro (`31` DLLs en `bin/`, `31` archivos en `bin/roslyn/`, `64` vistas `.cshtml`, `Global.asax` y `Web.config` transformado con `file="_secrets\appSettings.secrets.config"` y sin `debug="true"`). `CapaPresentacionAdmin\connections.config` sigue intacto en disco (`True`) y `Tests\bin\WhatsAppUnitTests.exe` aprobó **25 / 25 pruebas (0 fallidos)** sin modificar archivos ni stage del repositorio.
