---
tags: [sls, qa]
proyecto: SLS
feature: Externalizar-Secretos-SQL-SMTP
rama: development
veredicto: APROBADO
---

# QA - Externalizar-Secretos-SQL-SMTP

Proyecto: [[SLS]]

## Tabla de Verificación

| Criterio / Control | Verificación Ejecutada | Resultado |
| :--- | :--- | :--- |
| Eliminación total de claves secretas/IDs en `CapaPresentacionAdmin/Web.config` | Inspección XML de `CapaPresentacionAdmin/Web.config`: **0 de 10** claves (`DB_CONEXION`, `DB_CONEXION_KELOR`, `DB_CONEXION_MAYA`, `Correo`, `Clave`, `WhatsApp_VerifyToken`, `WhatsApp_AppSecret`, `WhatsApp_AccessToken`, `WhatsApp_PhoneNumberId`, `WhatsApp_WabaId`), `appSettings/@file="..\_secrets\appSettings.secrets.config"`, `WhatsApp_EnableTestEndpoint="false"`, sin `connectionStrings` | OK |
| Inspección de paquete Web Deploy (`Publish-Test\msdeploy\admin.zip`) | 578 archivos empaquetados (timestamp posterior a `Web.config`): 0 `connections.config`, 0 entradas en `_secrets`, 0 archivos prohibidos, 0 `<setAcl` en `archive.xml`; `PackageTmp/Web.config` con `appSettings/@file="_secrets\appSettings.secrets.config"`, **0 de 10** claves secretas/IDs, `WhatsApp_EnableTestEndpoint="false"`, sin `debug="true"`, sin `connectionStrings` | OK |
| Integridad e ignore en Git de `_secrets/appSettings.secrets.config` | XML válido (`appSettings` parseado); las 10 claves presentes con `Length > 0` (`placeholder=False` en SQL, SMTP, VerifyToken, AccessToken, PhoneNumberId y WabaId; `WhatsApp_AppSecret` en placeholder local); `git check-ignore -v` coincide con `.gitignore:367:_secrets/*.config` y ausente en `git status --short` | OK |
| Resolución real en `AppDomain` `.NET Framework 4.7.2` contra `CapaPresentacionAdmin/Web.config` | `AppDomain` apuntando a `CapaPresentacionAdmin` resolviendo `..\_secrets\appSettings.secrets.config` real en disco: `CapaDatos.Conexion.cn`, `cn1` y `cn2` resuelven sin `ConfigurationErrorsException` (`nonEmpty=True`, `len_gt_0=True`, `placeholder=False`) | OK |
| Prueba empírica .NET Framework 4.7.2 en entorno aislado (sin archivo / dummy) | Sin `_secrets\appSettings.secrets.config`: `cn`, `cn1` y `cn2` lanzan `ConfigurationErrorsException` seguro sin exponer valores; con archivo dummy: resuelven las 3 cadenas | OK |
| Sintaxis YAML y `Verify repository secrets hygiene` | `yaml.safe_load` sobre `.github/workflows/backend-iis-deploy.yml` (`build`, `deploy_staging`, `deploy_production`); escaneo de higiene sobre **117 archivos** (`*.cs`, `*.config`, `*.settings`): **0 hallazgos** (0 tokens `EAA...`, 0 `Password=` reales, 0 `NetworkCredential` con literal) | OK |
| Eliminación de settings y archivos heredados | Confirmada inexistencia de `CapaPresentacionAdmin/Properties/Settings.settings`, `CapaPresentacionAdmin/Properties/Settings.Designer.cs` y `CapaPresentacionAdmin/connections.config` | OK |
| Suite unitaria completa (`Tests\bin\WhatsAppUnitTests.exe`) | Compilación posterior a cambios (`WhatsAppUnitTests.exe` > `WhatsAppUnitTests.cs` > `CapaDatos.dll` > `Conexion.cs`); ejecución completa: **29 APROBADOS, 0 FALLIDOS** (exit code `0`) | OK |

## Detalle de Evidencias (Sin Secretos)

1. **`CapaPresentacionAdmin/Web.config` y `Publish-Test\msdeploy\admin.zip`:**
   - `CapaPresentacionAdmin/Web.config`: `appSettings/@file="..\_secrets\appSettings.secrets.config"`, `0` de las `10` claves secretas/IDs presentes, `WhatsApp_EnableTestEndpoint="false"`, `connectionStrings` ausente (`False`).
   - `Publish-Test\msdeploy\admin.zip` (`578` archivos, generado el `2026-12-01T18:49:46` tras modificar `Web.config` a las `18:48:34`): `0` entradas en `_secrets`, `0` `connections.config`, `0` archivos prohibidos (`.cs`, `.csproj`, `.pdb`, `.scss`, `.less`, `.map`, `.sql`, `.bindings`, `bundleconfig.json`), `0` nodos `<setAcl` en `archive.xml`.
   - `PackageTmp/Web.config` dentro del ZIP: `appSettings/@file="_secrets\appSettings.secrets.config"`, `0` de las `10` claves secretas/IDs presentes, `WhatsApp_EnableTestEndpoint="false"`, `debug="true"` ausente (`False`), `connectionStrings` ausente (`False`).

2. **`_secrets/appSettings.secrets.config` y lectura real en `.NET Framework 4.7.2`:**
   - Archivo existente (`SECRETS_EXISTS=True`) y XML válido (`SECRETS_VALID_XML=True`).
   - Verificación booleana de claves (sin imprimir valores): las 10 claves están presentes con `len_gt_0=True`; `DB_CONEXION`, `DB_CONEXION_KELOR`, `DB_CONEXION_MAYA`, `Correo`, `Clave`, `WhatsApp_VerifyToken`, `WhatsApp_AccessToken`, `WhatsApp_PhoneNumberId` y `WhatsApp_WabaId` tienen `placeholder=False` (`WhatsApp_AppSecret` mantiene `placeholder=True` en local).
   - `git check-ignore -v _secrets/appSettings.secrets.config` ➔ `.gitignore:367:_secrets/*.config` y completamente ausente de `git status --short`.
   - Prueba empírica en `AppDomain` `.NET Framework 4.7.2` (`RUNTIME_VERSION=4.0.30319.42000`) con `ApplicationBase` en `CapaPresentacionAdmin` y `ConfigurationFile` en `CapaPresentacionAdmin\Web.config`: `CapaDatos.Conexion.cn`, `cn1` y `cn2` resolvieron sin `ConfigurationErrorsException`, cumpliendo `nonEmpty=True`, `len_gt_0=True` y `placeholder=False`. Directorio temporal eliminado al finalizar (`TEMP_DIR_EXISTS=False`).

3. **Validación YAML + `Verify repository secrets hygiene`:**
   - `yaml.safe_load` validó `.github/workflows/backend-iis-deploy.yml` con exit code `0` (`jobs`: `build`, `deploy_staging`, `deploy_production`).
   - Lógica exacta de `Verify repository secrets hygiene`: `Web.config` limpio (0 claves secretas, `appSettings/@file` externo, `WhatsApp_EnableTestEndpoint='false'`, sin `connections.config`) y escaneo sobre `117` archivos con **0 hallazgos** (`token=0`, `password=0`, `networkCredential=0`).

4. **Suite Unitaria (`Tests\bin\WhatsAppUnitTests.exe`):**
   - Timestamps verificados: `CapaDatos\Conexion.cs` (`18:34:13`) ➔ `Tests\bin\CapaDatos.dll` (`18:35:48`) ➔ `Tests\WhatsAppUnitTests.cs` (`18:49:06`) ➔ `Tests\bin\WhatsAppUnitTests.exe` (`18:49:33`).
   - Resultado de ejecución: **29 APROBADOS, 0 FALLIDOS** (exit code `0`).

## Bugs Encontrados

Ninguno.

## Veredicto Final

**APROBADO**
