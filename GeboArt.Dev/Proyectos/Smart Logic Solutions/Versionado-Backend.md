---
tipo: arquitectura-operativa
proyecto: Smart Logic Solutions (SLS)
rama: development
version_actual: 2.0.0
estado: implementado
fecha: 2026-12-02
tags: [geboart-dev, sls, versionado, semver, msbuild, ci-cd, backend, csharp]
---

# Versionado Centralizado del Backend (`2.0.0`) — SLS

Proyecto: [[SLS|Smart Logic Solutions (SLS)]]

Arquitectura de versionado centralizado para los 5 proyectos .NET Framework 4.7.2 de `SLS_MVC.sln` (`CapaEntidad`, `CapaDatos`, `CapaNegocio`, `CapaPresentacionAdmin` y `DbMigrator`), con sellado automático en tiempo de compilación, endpoint anónimo de verificación y validación post-deploy en GitHub Actions.

---

## 1. Fuente Única (`VERSION`) y Justificación SemVer `2.0.0`

- **Archivo raíz:** `VERSION` (contenido actual: `2.0.0`).
- **Validación estricta:** debe cumplir el formato SemVer `X.Y.Z` (`^\d+\.\d+\.\d+$`), validado tanto en MSBuild (`Directory.Build.targets`) como en CI (`.github/workflows/backend-iis-deploy.yml`).
- **Justificación de `2.0.0` frente a `1.0.1` anterior:**
  - La versión previa `1.0.1` correspondía al esquema anterior dependiente de `AppSettings["AppVersion"]` en `Web.config` y valores estáticos `1.0.0.0` en cada `AssemblyInfo.cs`.
  - El salto **MAJOR a `2.0.0`** marca el cambio de arquitectura del backend e infraestructura operativa en `development`: integración de **DbMigrator** genérico con migraciones SQL versionadas (`dbo.Migraciones_Historial`), endurecimiento del pipeline CI/CD hacia IIS con rollback automático, remediación de seguridad y contratos de webhooks/WhatsApp, y adopción de este mecanismo unificado de identidad de build en todos los ensamblados.

---

## 2. Inyección en Compilación (`Directory.Build.targets`)

`Directory.Build.targets` en la raíz de la solución se ejecuta automáticamente en cada proyecto `.csproj` durante el target `GenerateBackendVersionInfo` (`BeforeTargets="CoreCompile"`, excluyendo builds de diseño `DesignTimeBuild=true`):

1. Lee y recorta `$(MSBuildThisFileDirectory)VERSION` en `$(AppVersion)` y valida `^\d+\.\d+\.\d+$` (emitiendo `<Error>` si el archivo falta o es inválido).
2. Calcula `$(AppAssemblyVersion)` = `$(AppVersion).0` (ej. `2.0.0.0`).
3. Toma `$(BuildCommit)` (por defecto `local` si no se pasa por MSBuild) y `$(BuildUtc)` (vacío en compilación local si no se pasa por MSBuild).
4. Genera el archivo `$(IntermediateOutputPath)GeneratedVersionInfo.cs` (con `WriteOnlyWhenDifferent="true"` para preservar builds incrementales) e inyecta los atributos de ensamblado:
   - `[assembly: AssemblyVersion("$(AppAssemblyVersion)")]`
   - `[assembly: AssemblyFileVersion("$(AppAssemblyVersion)")]`
   - `[assembly: AssemblyInformationalVersion("$(AppVersion)+$(BuildCommit)")]`
   - `[assembly: AssemblyMetadata("AppVersion", "$(AppVersion)")]`
   - `[assembly: AssemblyMetadata("BuildCommit", "$(BuildCommit)")]`
   - `[assembly: AssemblyMetadata("BuildUtc", "$(BuildUtc)")]`
5. Incorpora `GeneratedVersionInfo.cs` en `<Compile>` y `<FileWrites>` sobre los **5 proyectos** de la solución:
   - `CapaEntidad`
   - `CapaDatos`
   - `CapaNegocio`
   - `CapaPresentacionAdmin`
   - `DbMigrator`
6. En los 4 `Properties/AssemblyInfo.cs` de las capas (`CapaEntidad`, `CapaDatos`, `CapaNegocio`, `CapaPresentacionAdmin`), los atributos manuales `AssemblyVersion` y `AssemblyFileVersion` quedaron comentados para evitar conflictos `CS0579` con el archivo generado en `obj/`.

---

## 3. Implementación en Backend (`VersionArchivosFilter.cs` y `AppController.cs`)

### `CapaPresentacionAdmin/Filters/VersionArchivosFilter.cs`
Lee los metadatos directamente desde el ensamblado compilado (`typeof(VersionArchivosFilter).Assembly`) mediante `Lazy<string>`:
- `AppVersion`: lee `AssemblyMetadata("AppVersion")`; si no existe, hace fallback a `ConfigurationManager.AppSettings["AppVersion"]` (y `"1.0.0"` si estuviera vacío).
- `Commit`: lee `AssemblyMetadata("BuildCommit")` (fallback `"local"`).
- `BuildUtc`: lee `AssemblyMetadata("BuildUtc")`; si está vacío (p. ej. build local), usa la fecha UTC de última escritura de `CapaPresentacionAdmin.dll` en formato `yyyy-MM-ddTHH:mm:ssZ`.
- `InformationalVersion`: lee `AssemblyInformationalVersionAttribute` (fallback `AppVersion`).
- `Version` (propiedad heredada/retrocompatible): concatena `AppVersion` + `.` + sello `yyMMddHHmm` de modificación del ensamblado, usado en `?v=...` para busting de caché de estáticos y en `ViewBag.AppVersion` dentro de `OnResultExecuting`.

### `CapaPresentacionAdmin/Controllers/AppController.cs`
- Decorado con `[AllowAnonymous]` y `[SessionState(SessionStateBehavior.Disabled)]` para no requerir autenticación ni bloquear sesión.
- `GET /App/Version`: deshabilita caché HTTP (`NoCache` + `SetNoStore()`) y devuelve JSON (`JsonRequestBehavior.AllowGet`):
  ```json
  {
    "version": "2.0.0.2612022350",
    "appVersion": "2.0.0",
    "commit": "a1b2c3d",
    "buildUtc": "2026-12-02T23:50:00Z"
  }
  ```
- **Compatibilidad con `CapaPresentacionAdmin/Js/Actualizar.js`:** `Actualizar.js` consulta `App/Version` cada 3 minutos (y al recuperar visibilidad/conexión) comparando `d.version !== window.SLS_VERSION`. Al conservar la clave `version` con el formato `AppVersion + "." + Sello`, el mecanismo de recarga automática de pantallas abiertas sigue operando sin cambios en el frontend.

---

## 4. Etiqueta UI Discreta (`_Layout.cshtml` y `_Menu.cshtml`)

- **`CapaPresentacionAdmin/Views/Shared/_Layout.cshtml`** (pie de página): muestra discretamente `v@CapaPresentacionAdmin.VersionArchivosFilter.AppVersion` (`class="ms-2 font-monospace opacity-75"`) junto a la ubicación, con tooltip (`title`) que expone `Versión · Commit · Build`.
- **`CapaPresentacionAdmin/Views/Shared/_Menu.cshtml`** (footer del menú lateral): reemplaza `SLS @ViewBag.AppVersion` por `SLS v@CapaPresentacionAdmin.VersionArchivosFilter.AppVersion`, incluyendo también el `title` con versión, commit y timestamp UTC del build.

---

## 5. Integración en CI/CD (`.github/workflows/backend-iis-deploy.yml`)

1. **Lectura y validación de metadatos (`build` / step `Read version metadata`):**
   - Lee `VERSION` y valida `^\d+\.\d+\.\d+$`.
   - Expone outputs del job `build`: `app_version`, `short_sha` (primeros 7 caracteres de `GITHUB_SHA`) y `build_utc` (`yyyy-MM-ddTHH:mm:ssZ`).
2. **Sellado en compilación y empaquetado:**
   - En `Build solution and run WhatsApp unit tests`: `msbuild SLS_MVC.sln /p:Configuration=Release /p:BuildCommit=$shortSha /p:BuildUtc=$buildUtc ...`
   - En la generación del paquete Web Deploy (`artifacts/admin.zip`): `msbuild CapaPresentacionAdmin/CapaPresentacionAdmin.csproj /p:Configuration=Release /p:BuildCommit=$shortSha /p:BuildUtc=$buildUtc /p:DeployOnBuild=true ...`
3. **Verificación post-deploy con rollback automático (`staging` y `production`):**
   - Ambos jobs (`deploy_staging` y `deploy_production`) reciben `EXPECTED_VERSION` y `EXPECTED_COMMIT` desde `needs.build.outputs`.
   - El step de smoke test consulta `GET $baseUrl/App/Version` (hasta 3 intentos con espera de 5 s) y verifica estrictamente:
     - `resp.appVersion == EXPECTED_VERSION`
     - `resp.commit == EXPECTED_COMMIT`
   - Si no coincide o no responde JSON válido, lanza excepción en el step `smoke`, activando automáticamente el step `Rollback on smoke failure` (`staging`) / `Rollback on smoke failure (production)` para restaurar la publicación anterior en IIS.

---

## 6. Cómo Hacer un Bump de Versión en el Futuro

Para publicar una nueva versión del backend:

1. Editar **únicamente** el archivo `VERSION` en la raíz del repositorio con el nuevo número SemVer `X.Y.Z` (sin prefijo `v`, sin líneas adicionales), por ejemplo:
   - Patch (corrección): `2.0.1`
   - Minor (nueva funcionalidad retrocompatible): `2.1.0`
   - Major (cambio estructural o incompatible): `3.0.0`
2. Opcionalmente mantener sincronizado `<add key="AppVersion" value="..." />` en `CapaPresentacionAdmin/Web.config` únicamente como respaldo histórico, aunque en tiempo de ejecución siempre prevalece el metadato compilado desde `VERSION`.
3. No se requiere editar `AssemblyInfo.cs`, `Directory.Build.targets`, vistas ni el workflow YAML; al compilar en local o en GitHub Actions se actualizarán automáticamente los 5 ensamblados, `/App/Version`, la UI y la verificación de CI.

---

## 7. Evidencia QA Verificada

- **Tests unitarios (`Tests/WhatsAppUnitTests.cs`):** `37/37` pruebas aprobadas (incluyendo `Test_Versionado_VersionArchivosFilter_MetadatosEnsamblado` y `Test_Versionado_AppController_Version_AllowAnonymous_Y_JsonRetrocompatible`).
- **Inspección por reflexión de ensamblados:** Los 5 ensamblados (`CapaEntidad.dll`, `CapaDatos.dll`, `CapaNegocio.dll`, `CapaPresentacionAdmin.dll`, `DbMigrator.exe`) verificados con `AssemblyVersion = 2.0.0.0`, `AssemblyFileVersion = 2.0.0.0`, `AssemblyInformationalVersion = 2.0.0+<commit>` y metadatos `AppVersion`, `BuildCommit`, `BuildUtc`.
- **Compilación completa de vistas Razor:** `MvcBuildViews=true` ejecutado con `0` errores.
- **Paquete Web Deploy:** `729` entradas empaquetadas con `0` archivos prohibidos (`connections.config`, secretos o artefactos indebidos).
- **Gate de higiene de secretos:** `0` faltas detectadas.

---

## 8. Auto-Bump por Conventional Commits (Opción 1B)

Automatización del incremento SemVer (`VERSION` + `AppVersion` en `CapaPresentacionAdmin/Web.config`) y creación de tags Git anotados `vX.Y.Z` mediante `scripts/bump-version.ps1`, integrada al pipeline de CI/CD en `.github/workflows/backend-iis-deploy.yml`.

### Reglas de Incremento
Al evaluar el rango de commits `<último_tag>..HEAD` (tomando el nivel máximo encontrado):
- **MAJOR (`+1.0.0`):** commits con `!:` en el encabezado (p. ej. `feat!:` o `fix(scope)!:`) o pie `BREAKING CHANGE:` / `BREAKING-CHANGE:` en el cuerpo del commit.
- **MINOR (`+0.1.0`):** commits con tipo `feat` (`feat:` o `feat(scope):`).
- **PATCH (`+0.0.1`):** commits con tipo `fix`, `perf`, `refactor`, `revert` o `security` (con o sin `(scope)`).
- **Sin cambio (`bump_type=none`):** commits de tipo `chore`, `docs`, `ci`, `test`, `style` (u otros tipos no listados arriba), así como cuando no existen commits nuevos desde el último tag SemVer.

### Bootstrap Inicial y Override Manual
- **Bootstrap (`bump_type=bootstrap`):** cuando no existe ningún tag `vX.Y.Z` previo en el historial (`git describe --tags --abbrev=0 --match "v[0-9]*.[0-9]*.[0-9]*"`), el script adopta el valor actual de `VERSION` (p. ej. `2.0.0`) y, con `-Apply`, crea únicamente el tag anotado `v2.0.0` sin modificar `VERSION` ni generar un commit adicional.
- **Override manual (`bump_type=manual`):** si `VERSION` se incrementa manualmente por encima del último tag SemVer (`[version]$currentVersion > [version]$lastVersion`), el script respeta esa versión explícita y, con `-Apply`, crea únicamente el tag `vX.Y.Z` correspondiente sin ejecutar un doble bump ni un commit de release.

### Protección Anti-Bucle
- Cuando `scripts/bump-version.ps1` aplica un incremento automático (`major`, `minor` o `patch`), actualiza `VERSION` y `CapaPresentacionAdmin/Web.config` y crea el commit con mensaje `chore(release): vX.Y.Z [skip ci]` junto al tag anotado `vX.Y.Z`.
- Adicionalmente, el propio script ignora commits que inicien con `chore(release):` o contengan `[skip ci]`, y si `HEAD` corresponde a uno de esos commits ya etiquetado con un tag SemVer, fuerza `bump_type=none` y `bumped=false` para impedir bucles recursivos en CI.

### Uso Local en Dry-Run
- Por defecto, `scripts/bump-version.ps1` se ejecuta en modo **Dry-Run** (sin escribir archivos, commits, tags ni pushes):
  ```powershell
  .\scripts\bump-version.ps1
  ```
- Reporta en consola `last_tag`, `current_version`, `bump_type`, `bumped`, `app_version`, `tag`, `short_sha` y `build_utc`. Si se pasa `-Push` sin `-Apply`, emite advertencia y mantiene el modo Dry-Run.

### Integración en `.github/workflows/backend-iis-deploy.yml`
- **Permisos del job `build`:** `contents: write` (y `actions: read`) para permitir el push del commit de release y del tag `vX.Y.Z` hacia `origin`.
- **Checkout completo:** `actions/checkout@v5` configurado con `fetch-depth: 0` para disponer de todo el historial de tags y commits en el cálculo de `<último_tag>..HEAD`.
- **Step `Bump version and read metadata` (`id: version_meta`):** ejecuta `.\scripts\bump-version.ps1 -RepoRoot "." -Apply -Push -Branch "${{ github.ref_name }}"` y exporta los outputs `app_version`, `short_sha` y `build_utc` hacia `GITHUB_OUTPUT` antes de la compilación con MSBuild y los smoke tests.
- **Nota operativa de GitHub:** si la rama `development` tiene reglas de protección (*Branch protection rules* o *Rulesets*), asegurarse de que permitan el push del `GITHUB_TOKEN` / `github-actions[bot]` y que en *Settings → Actions → General → Workflow permissions* esté habilitado el permiso de lectura y escritura (*Read and write permissions*).

### Evidencia QA Verificada
- **Simulación aislada (`9/9` casos):** validados en repositorio temporal aislado (bootstrap `v2.0.0`, override manual sin doble bump, `fix`/`perf`/`refactor`/`revert`/`security` → PATCH, `feat` → MINOR, `feat!:` y `BREAKING CHANGE:` → MAJOR, `chore`/`docs`/`ci`/`test`/`style` → sin cambio, anti-bucle `chore(release): ... [skip ci]`).
- **Dry-Run local en el repositorio:** ejecutado `.\scripts\bump-version.ps1` con `EXIT_CODE=0`.
- **Sintaxis YAML del workflow:** `.github/workflows/backend-iis-deploy.yml` validado sin errores.
- **Tests unitarios (`Tests/WhatsAppUnitTests.cs`):** `37/37` pruebas aprobadas.
- **Gate de higiene de secretos:** `0` faltas detectadas.
