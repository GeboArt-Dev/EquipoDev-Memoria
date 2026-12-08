---
tipo: integracion-ramas
proyecto: Smart Logic Solutions (SLS)
empresa: Kelor Original Clothing / GeboArt.Dev
estado: completado
fecha: 2026-12-02
rama_origen: production
commit_origen: 6fa7f8d
rama_destino: development
commit_merge: 85ff464
tags: [geboart-dev, sls, git, merge, production, development, qa, migraciones, ci-cd]
---

# Integración `production` → `development` (Paso 3) — SLS

Proyecto: [[SLS|Smart Logic Solutions (SLS)]] · [[Sistema-Migraciones-SQL|Sistema de Migraciones SQL (`DbMigrator`)]] · [[Integracion-Funcional-KELVIN-SLS|Integración Funcional KELVIN-SLS]]

> **Estado operativo:** Merge completado localmente en `development` (`85ff464`) sin `git push`, sin modificaciones sobre `production` (`6fa7f8d`) y sin ejecución de migraciones contra base de datos.

---

## 1. Resumen del Merge (`production` → `development`)

| Concepto | Valor |
| :--- | :--- |
| **Repositorio local** | `D:\GeboArt.Dev\Smart Logic Soluctions (SLS)` |
| **Rama origen** | `production` (`6fa7f8d` — `chore(db): agregar objetos SQL en mssql_database y actualizar guía por ambiente`) |
| **Rama destino** | `development` (`1473e7e` como padre base → merge commit `85ff464` — `Merge branch 'production' into development`) |
| **Estado del working tree** | Limpio (`## development...origin/development [ahead 8]`, `MERGE_HEAD` inexistente) |
| **Restricciones respetadas** | Sin `git push`, sin cambios en `production`, sin ejecución de scripts SQL contra BD |

El merge unifica en `development` la base funcional de `production` (módulos de KELVIN-SLS, `DbMigrator`, objetos SQL y migraciones `001`–`005`) con el trabajo previo de `development` (externalización de secretos en `_secrets`, integración WhatsApp Cloud API con `appsecret_proof`, validación HMAC sobre bytes crudos y supresión de redirección `302`).

---

## 2. Resolución de los 7 Conflictos del Merge

| # | Archivo / Grupo | Resolución aplicada |
| :---: | :--- | :--- |
| **1** | `CapaPresentacionAdmin/connections.config` | **Eliminado** del repositorio (alineado con higiene de secretos en `development` y `backend-iis-deploy.yml`). |
| **2** | `CapaPresentacionAdmin/Web.config` y `CapaPresentacionAdmin/Web.Release.config` | **Combinados**: se preservó `appSettings/@file="..\_secrets\appSettings.secrets.config"` (y transformación `_secrets\appSettings.secrets.config` en Release) junto con `<hiddenSegments><add segment="_secrets" /></hiddenSegments>`, las claves `WhatsApp_ApiVersion="v20.0"` y `WhatsApp_EnableTestEndpoint="false"`, la actualización `AppVersion="2.0.0"`, y las claves `DbMigrator:AutoMigrarAlIniciar` (`"auto"` en `Web.config`, `"false"` en `Web.Release.config` vía XDT) y `DbMigrator:RutaMigraciones="..\mssql_database\Migrations"`. |
| **3** | `CapaNegocio/CN_Recursos.cs` | **Limpio**: conservada la versión libre de secretos/credenciales hardcodeadas. |
| **4** | `CapaEntidad/CapaEntidad.csproj` y `CapaDatos/CapaDatos.csproj` | **Combinados sin duplicados**: incorporados tanto los módulos de `production` (incluyendo `CapaDatos/Migraciones/*`) como los archivos WhatsApp (`WhatsApp_DTOs.cs`, `CD_WhatsApp.cs`) y referencia `Newtonsoft.Json` sin entradas repetidas. |
| **5** | `CapaNegocio/CapaNegocio.csproj` | **Combinado sin duplicados**: integradas las clases de negocio de `production` junto con `CN_WhatsApp.cs`, `WhatsAppClientService.cs`, `Newtonsoft.Json` y `System.Configuration`. |
| **6** | `CapaPresentacionAdmin/CapaPresentacionAdmin.csproj` | **Combinado sin duplicados + fix `MSB4018`**: integrados `WhatsAppWebhookController.cs`, controladores/filtros/vistas/assets de `production`, eliminado `<Content Include="connections.config" />`, ajustados archivos estáticos/auxiliares (`.map`, `.less`, `.scss`, `bundleconfig.json`) a `<None>` y añadidas propiedades de publicación (`FilesToIncludeForPublish=OnlyFilesToRunTheApp`, `ExcludeGeneratedDebugSymbol=true`, `IncludeSetACLProviderOnDestination=False`) evitando el fallo `MSB4018` en empaquetado. |
| **7** | `CapaPresentacionAdmin/Js/Home/Home_Empresas.js` | **Combinado**: integrados los cambios funcionales de `production` manteniendo compatibilidad con `development`. |

---

## 3. Unificación de Solución, Migraciones SQL y Pipeline CI/CD

### 3.1 Unificación de solución en `SLS_MVC.sln`
- Se eliminó `KelorMVC.sln` del repositorio (`43` líneas removidas en `85ff464`).
- `SLS_MVC.sln` queda como única solución canónica (incluyendo `CapaEntidad`, `CapaDatos`, `CapaNegocio`, `CapaPresentacionAdmin` y `DbMigrator`).

### 3.2 Consolidación de `mssql_database/Migrations/` (`001`–`006`)
Se unificaron las migraciones SQL versionadas bajo `mssql_database/Migrations/` (12 scripts `.sql` + `README.md`):
- `001_cambios_core.{up,down}.sql`
- `002_entrenamiento.{up,down}.sql`
- `003_dashboard.{up,down}.sql`
- `004_despacho_recepcion.{up,down}.sql`
- `005_recogida.{up,down}.sql`
- `006_whatsapp.{up,down}.sql` (tablas `dbo.SLS_WhatsApp_Idempotencia`, `dbo.SLS_WhatsApp_Mensajes`, `dbo.SLS_WhatsApp_Logs` y procedimientos `sp_SLS_WhatsApp_*`).

### 3.3 Actualización de `.github/workflows/backend-iis-deploy.yml`
- **Restauración y compilación**: `nuget restore SLS_MVC.sln` y `msbuild SLS_MVC.sln /p:Configuration=Release /m /nologo /v:minimal` (reemplazando `KelorMVC.sln`).
- **Validación offline de migraciones**: ejecución de `.\DbMigrator\bin\Release\DbMigrator.exe validate --dir mssql_database\Migrations`.
- **Artefacto de scripts SQL**: `whatsapp-sql-scripts` actualizado para publicar `mssql_database/Migrations/*.sql`.

---

## 4. Resultados de QA

| Validación | Resultado |
| :--- | :--- |
| Compilación `SLS_MVC.sln` (`Release` + `MvcBuildViews=true`) | `EXIT_CODE=0` |
| Empaquetado Web Deploy (`admin.zip`) | `0` errores |
| Suite de pruebas unitarias WhatsApp | `35/35` aprobadas |
| `DbMigrator.exe validate --dir mssql_database\Migrations` | `6` migraciones validadas (`001`–`006`) |
| Gate de higiene de secretos (`Verify repository secrets hygiene`) | `0` fallos |

---

## 5. Verificación Git Final

Salidas verificadas tras el merge `85ff464`:

```text
> git -C "D:\GeboArt.Dev\Smart Logic Soluctions (SLS)" status -sb
## development...origin/development [ahead 8]

> git -C "D:\GeboArt.Dev\Smart Logic Soluctions (SLS)" log --oneline --graph -n 6
*   85ff464 Merge branch 'production' into development
|\  
| * 6fa7f8d chore(db): agregar objetos SQL en mssql_database y actualizar guía por ambiente
| *   2f51c6a merge: integrar DbMigrator genérico desde refactor/db-migrator-generico
| |\  
| | * aebfcd7 refactor: renombrar y desacoplar SLS.Migrador a DbMigrator genérico
| |/  
| *   d3608be merge: integrar sistema de migraciones SQL desde feat/migraciones-sql
| |\  
| | * ea4ce77 feat: agregar motor de migraciones SQL, CLI SLS.Migrador y auto-migración local
| |/  

> git -C "D:\GeboArt.Dev\Smart Logic Soluctions (SLS)" rev-parse --short production
6fa7f8d
```

- `MERGE_HEAD`: inexistente (`False`).
- Working tree limpio; no se requirieron commits adicionales sobre `85ff464`.
- Pendiente de autorización explícita del dueño antes de ejecutar `git push` o aplicar migraciones en ambientes remotos.
