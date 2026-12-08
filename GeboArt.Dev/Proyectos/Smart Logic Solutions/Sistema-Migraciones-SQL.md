---
tipo: arquitectura-operativa
proyecto: Smart Logic Solutions (SLS)
rama: production
rama_refactor: refactor/db-migrator-generico
estado: aprobado
fecha: 2026-12-02
veredicto_reviewer: APPROVED
tags: [geboart-dev, sls, sql-server, migraciones, db-migrator, csharp, dotnet, seguridad]
---

# Sistema de Migraciones SQL Versionadas (`DbMigrator`) — SLS

Proyecto: [[SLS|Smart Logic Solutions (SLS)]]

Sistema de migraciones SQL versionadas, idempotentes y genéricas para Microsoft SQL Server implementado en `.NET Framework 4.7.2`, refactorizado en `refactor/db-migrator-generico` e integrado en `production`.

---

## 1. Arquitectura Genérica (`DbMigrator` / `DbMigrator.Core`)

| Componente | Ruta en Repositorio | Responsabilidad |
| :--- | :--- | :--- |
| **Motor de migraciones (`DbMigrator.Core`)** | `CapaDatos/Migraciones/MigradorSql.cs` | Orquestación de `validate`, `status`, `up`, `down` y `baseline`; tabla de historial configurable (por defecto `dbo.Migraciones_Historial`); lock exclusivo `sp_getapplock`/`sp_releaseapplock` (`DB_MIGRACIONES_LOCK`); validación SHA-256 y transacciones por migración. |
| **Lexer / Parser T-SQL y utilidades (`DbMigrator.Core`)** | `CapaDatos/Migraciones/LectorBatchesSql.cs` | Normalización BOM/CRLF, cálculo `SHA-256`, división segura de batches por `GO` (respetando strings, comentarios `--` / `/* */` anidados e identificadores `[...]` / `"..."`), detección de `USE` en top-level y `EnmascararCadenaConexion`. |
| **Modelos de contrato (`DbMigrator.Core`)** | `CapaDatos/Migraciones/MigracionModelos.cs` | DTOs `MigracionArchivo`, `MigracionOpciones` (`TablaHistorial = "dbo.Migraciones_Historial"`), `MigracionEstadoItem` y `MigracionReporte`. |
| **CLI operativo autocontenido (`DbMigrator`)** | `DbMigrator/Program.cs`, `DbMigrator/DbMigrator.csproj`, `DbMigrator/App.config` (`DbMigrator.exe`) | Ejecutable independiente sin dependencias de `CapaDatos.dll` ni `Dapper.dll` (compila los 3 archivos de `CapaDatos/Migraciones/` vía `<Link>Core\...</Link>` usando solo BCL `.NET 4.7.2` + `System.Data.SqlClient`). Soporta `validate`, `status`, `up`, `down`, `baseline`, variable por defecto `DB_MIGRACION_CONN` y opciones `--conn`, `--conn-env`, `--config`, `--conn-name`, `--table`. |
| **Scripts versionados** | `mssql_database/Migrations/` | 8 pares `.up.sql` / `.down.sql` (`001`..`008`, 16 archivos `.sql`) + guía operativa `README.md`. |
| **Arranque web local + bloqueo Release** | `CapaPresentacionAdmin/Global.asax.cs`, `Web.config`, `Web.Release.config` | Importa `DbMigrator.Core` y ejecuta `MigradorSql.EjecutarPendientes` en `Application_Start` exclusivamente en local (`Debug`), bloqueado en `Release` por doble seguro. |

### Controles de Seguridad Implementados
- **Protección contra SQL injection en `--table` / `TablaHistorial`**: `MigradorSql.ResolverTablaHistorial` valida todo nombre de tabla con el patrón estricto `^(\[?[A-Za-z_][A-Za-z0-9_]*\]?\.)?\[?[A-Za-z_][A-Za-z0-9_]*\]?$`, rechazando cualquier identificador malformado con `ArgumentException` antes de construir consultas con delimitadores `[esquema].[tabla]`.
- **Queries parametrizadas**: Todas las operaciones sobre la tabla de historial, `sp_getapplock` y `sp_releaseapplock` usan `SqlParameter` tipados.
- **Concurrencia garantizada**: `AdquirirLock` (`sp_getapplock` sobre `DB_MIGRACIONES_LOCK`, `Exclusive`, `Session`, timeout 30 s) y `LiberarLock` (`sp_releaseapplock`) ejecutado siempre en bloque `finally` (`EjecutarPendientes`, `Revertir` y `MarcarBaseline`).
- **Integridad inmutable**: Antes de ejecutar pendientes, `EjecutarPendientes` verifica el `ChecksumSha256` de todas las migraciones ya `Aplicada`s; si hay discrepancia (`ChecksumModificado`), aborta sin aplicar cambios.
- **Bloqueo de `USE`**: `ContieneSentenciaUse` bloquea cualquier `USE <bd>` ejecutable cuando `!PermitirUse` (por defecto `false`), tanto en `validate`/`up`/`baseline` como en la pre-validación de `.down.sql` en `Revertir`.
- **Cero exposición de secretos**: `EnmascararCadenaConexion` expone únicamente `Server=...; Database=...` vía `SqlConnectionStringBuilder` (y retorna `"(cadena de conexión inválida)"` ante errores de formato); `DbMigrator.exe` nunca imprime credenciales ni cadenas crudas en consola.

---

## 2. Flujo Local vs. Deploy (Producción)

### Entorno Local (`Debug`)
1. `CapaPresentacionAdmin/Web.config` configura bajo `<appSettings>`:
   - `DbMigrator:AutoMigrarAlIniciar = "auto"`
   - `DbMigrator:RutaMigraciones = "..\mssql_database\Migrations"`
2. Al iniciar la aplicación web (`Application_Start`), `Global.asax.cs` (`EjecutarMigracionesLocales`) lee `DbMigrator:AutoMigrarAlIniciar` y `DbMigrator:RutaMigraciones`, verifica el modo `"auto"` dentro de `#if DEBUG` y ejecuta `MigradorSql.EjecutarPendientes` (`DbMigrator.Core`) con `Entorno = "local"` sobre `CapaDatos.Conexion.cn`.
3. Si falla la validación o algún script, detiene el arranque lanzando `InvalidOperationException`.

### Entorno Deploy / Producción (`Release`)
1. **Doble seguro anti auto-migración en `Application_Start`**:
   - **Seguro 1 (Compilación)**: En `Release` no está definido `DEBUG`; el bloque `#if DEBUG` en `Global.asax.cs` excluye la activación por modo `"auto"`.
   - **Seguro 2 (Transformación XDT)**: `CapaPresentacionAdmin/Web.Release.config` transforma `<add key="DbMigrator:AutoMigrarAlIniciar" value="false" xdt:Transform="SetAttributes" xdt:Locator="Match(key)" />` en el `Web.config` publicado.
2. **Ejecución explícita vía CLI (`DbMigrator.exe`)**:
   ```powershell
   # 1. Validar sintaxis de batches y ausencia de USE (offline)
   DbMigrator.exe validate --dir ..\mssql_database\Migrations

   # 2. Consultar estado contra la BD destino (usando DB_MIGRACION_CONN o --config + --conn-name)
   DbMigrator.exe status --conn-env DB_MIGRACION_CONN --dir ..\mssql_database\Migrations
   DbMigrator.exe status --config .\Web.config --conn-name DefaultConnection --table dbo.Migraciones_Historial

   # 3. Aplicar migraciones pendientes
   DbMigrator.exe up --conn-env DB_MIGRACION_CONN --dir ..\mssql_database\Migrations --env production
   ```

### Opciones CLI de Conexión y Tabla (`DbMigrator.exe`)
1. `--conn "<connectionString>"`: cadena explícita directa.
2. `--conn-env <NOMBRE_VARIABLE>`: lee la variable de entorno indicada (si no se especifica `--conn`, `--conn-env` ni `--config`, usa por defecto `DB_MIGRACION_CONN`).
3. `--config <ruta>` (admite `Web.config`, `App.config` o `connections.config` externo vía `configSource`):
   - `--conn-name <nombre>`: selecciona exactamente la entrada `<add name="<nombre>" ... />` dentro de `<connectionStrings>`.
   - Sin `--conn-name`: prioriza nombres terminados en `.Conexion`, `Conexion` o `DefaultConnection`, o la primera cadena válida no vacía ignorando `LocalSqlServer` / `LocalMySqlServer`.
4. `--table <esquema.tabla>`: personaliza la tabla de historial (por defecto `dbo.Migraciones_Historial`).

### Comando `baseline` para Bases Existentes
Si la base de datos de producción o staging ya tiene aplicados manualmente los scripts originales (`SQL_01` a `SQL_10`), **debe ejecutarse `baseline` antes de ejecutar `up`**:
```powershell
DbMigrator.exe baseline --conn-env DB_MIGRACION_CONN --dir ..\mssql_database\Migrations --env production
```
- Crea `dbo.Migraciones_Historial` (o la indicada con `--table`) si no existe y registra los 5 pares (`001`..`005`, o hasta `--to <VersionId>`) en estado `Aplicada` con su `ChecksumSha256` y `AplicadaPor = "baseline"` **sin re-ejecutar los `.up.sql`**.

### Aviso de Precaución para `down`
- La reversión requiere confirmación explícita (`--confirmar` / `confirmar == true`) y exactamente `--steps <N>` (`> 0`) o `--to <VersionId>`.
- `MigradorSql.Revertir` pre-valida antes de iniciar que **todas** las versiones objetivo cuenten con su archivo `.down.sql` existente, batches ejecutables y sin `USE` prohibido.
- **Precaución operativa**:
  - Algunos `.down.sql` (como `004_despacho_recepcion.down.sql` y `005_recogida.down.sql`) ejecutan `DROP TABLE` / `DROP COLUMN`, lo que implica **pérdida irreversible de datos** de esas columnas/tablas.
  - `001_cambios_core.down.sql` y `002_entrenamiento.down.sql` dejan el borrado de tablas/columnas comentado por seguridad; revertirlos restaura los procedimientos almacenados previos.
  - Antes de ejecutar `down` en producción, realizar respaldo completo de la base de datos y sincronizar/publicar la versión anterior del sitio web para evitar errores por procedimientos o columnas faltantes.

---

## 3. Resumen de los 8 Pares de Migraciones (`001`..`008`)

| Orden / `VersionId` | Script Up | Script Down | Checksum SHA-256 (`.up.sql`) | Alcance Funcional |
| :--- | :--- | :--- | :--- | :--- |
| `001_cambios_core` | `001_cambios_core.up.sql` | `001_cambios_core.down.sql` | `12ac407bd728d31934a7c3a885bab009c00203a09ee85b81286297580db32394` | Columnas de etiqueta, invitación de usuarios/mensajeros, piloto móvil (`DELIVERY_DEVOLUCION`) y SPs core (`sp_Factura_Delivery_*`, `sp_Mensajero_*`, invitaciones). |
| `002_entrenamiento` | `002_entrenamiento.up.sql` | `002_entrenamiento.down.sql` | `8ad3cbe9640c18dbdcccaec145c1c8bdad6fc0c6fa86a498befef7f30c0d5b01` | Módulo de entrenamiento ("Cómo usarme"): tablas `TUTORIAL`, `RECORRIDO_PROGRESO`, guías iniciales y SPs `sp_Tutoriales_Consultar`, `sp_Recorrido_*`. |
| `003_dashboard` | `003_dashboard.up.sql` | `003_dashboard.down.sql` | `44859e335527c9eea938b770c4e4fc099bf10bbda4de72837c2f48b3276583a7` | Dashboard administrativo ("Torre de control"): SPs de solo lectura `sp_Dashboard_Administrativo` y `sp_Dashboard_Sin_Recoger`. |
| `004_despacho_recepcion` | `004_despacho_recepcion.up.sql` | `004_despacho_recepcion.down.sql` | `d47c26f416cb8067fd8af93e7f531f6597954f21f7d1e904f05d946b10e55062` | Flujo de despacho y recepción: tabla `DESPACHO`, columnas `DESPACHO_ID`/`RECIBIDA_*` en facturas, vista `vw_Despacho_Facturas` y SPs `sp_Despacho_*` / `sp_Recepcion_*`. |
| `005_recogida` | `005_recogida.up.sql` | `005_recogida.down.sql` | `5505b72cfaa0700bc1efdc6c6e55d0b6cc207adb9bcbe6543e2298d28b1fb43c` | Mensajeros de recogida: columna `DELIVERY.RECOGIDA`, tabla `DELIVERY_RECOGIDA`, columnas `RECOGIDA_*` en facturas, actualización de `vw_Despacho_Facturas` y SPs `sp_Recogida_*`. |
| `006_whatsapp` | `006_whatsapp.up.sql` | `006_whatsapp.down.sql` | `5e77df2cb2aff944330859bdfe115b8570bdaa9141bf609a7b1d0c97224e1490` | Tablas y SPs de la integración WhatsApp Cloud API. |
| `007_liquidacion_montos` | `007_liquidacion_montos.up.sql` | `007_liquidacion_montos.down.sql` | `4e24cb27bae343727f4ab3a7d6aed02a5c700218f7d08f2d47f962deab5d886c` | Fix liquidación a empresas: `sp_Entrega_Liquidacion_Insertar` compara el neto con signo; `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista` reserva nacionales con `REDUCIR_ENVIO=0` y `FACTURA_ENVIOS=1`. Ver [[GeboArt.Dev/Proyectos/SLS/Fixes/Fix - liquidacion-montos-neto-negativo|Fix]]. |
| `008_recepcion_asignada` | `008_recepcion_asignada.up.sql` | `008_recepcion_asignada.down.sql` | `851cc51b16465453e2d9103d9341fdc0b5a8609c6d917ac5656525b2c8c29e7a` | **Temporal:** la recepción de domicilio acepta `ASIGNADA` y `E. CLIENTE` (5 SP). Se revertirá con una 009. Ver [[GeboArt.Dev/Proyectos/SLS/Fixes/Fix - recepcion-asignada-temporal|Fix]]. |

---

## 4. Portabilidad a Otros Proyectos `.NET Framework 4.7.2` + SQL Server

`DbMigrator` y `DbMigrator.Core` no tienen dependencias de negocio ni paquetes NuGet externos (solo BCL `.NET Framework 4.7.2` y `System.Data.SqlClient`). Pueden reutilizarse en cualquier proyecto bajo dos modalidades:

### Modalidad A: CLI Portable (`DbMigrator.exe`)
1. Copiar `DbMigrator.exe` (y `DbMigrator.exe.config`) a la carpeta de herramientas o pipeline CI/CD del proyecto destino.
2. Crear la carpeta de scripts SQL (ej. `database\Migrations\`) con pares `<NNN>_<nombre>.up.sql` y `<NNN>_<nombre>.down.sql`.
3. Ejecutar indicando la configuración o variable de entorno del proyecto destino y, si se requiere aislar el historial, `--table`:
   ```powershell
   DbMigrator.exe validate --dir .\database\Migrations
   DbMigrator.exe up --dir .\database\Migrations --config .\Web.config --conn-name DefaultConnection --table audit.MiApp_Migraciones --env production
   ```

### Modalidad B: Integración en Código (`DbMigrator.Core` + `Global.asax.cs`)
1. Copiar los 3 archivos puros de `CapaDatos/Migraciones/` (`MigracionModelos.cs`, `LectorBatchesSql.cs`, `MigradorSql.cs`) al proyecto de infraestructura/datos destino.
2. Añadir en `Web.config` bajo `<appSettings>`:
   ```xml
   <add key="DbMigrator:AutoMigrarAlIniciar" value="auto" />
   <add key="DbMigrator:RutaMigraciones" value="..\mssql_database\Migrations" />
   ```
   Y en `Web.Release.config` agregar la transformación XDT:
   ```xml
   <add key="DbMigrator:AutoMigrarAlIniciar" value="false" xdt:Transform="SetAttributes" xdt:Locator="Match(key)" />
   ```
3. Importar `using DbMigrator.Core;` en `Global.asax.cs` e invocar `MigradorSql.EjecutarPendientes(new MigracionOpciones { ... })` en `Application_Start()` únicamente cuando `DbMigrator:AutoMigrarAlIniciar` sea `"true"` o `"auto"` dentro de `#if DEBUG`.

---

## 5. Resultados Verificados de QA Offline y Revisión (`refactor/db-migrator-generico`)

Validaciones ejecutadas sin conexión a base de datos tras el refactor genérico:

1. **Suite de pruebas en memoria (`22/22` en verde)**:
   - Validación completa de `LectorBatchesSql`, `MigradorSql`, `ResolverTablaHistorial` (protección regex contra SQL injection), resolución de conexiones (`--conn`, `--conn-env`, `DB_MIGRACION_CONN`, `--config`, `--conn-name`), `validate`, parseo de argumentos CLI (`--table`, `--conn-name`, `down`, `baseline`) y enmascaramiento de secretos: **22/22 pruebas aprobadas**.
2. **Compilación MSBuild Release + vistas MVC**:
   - `MSBuild KelorMVC.sln /p:Configuration=Release /p:MvcBuildViews=true`: **EXIT_CODE=0** (`0` errores; compila `DbMigrator.exe` autocontenido sin `CapaDatos.dll` ni `Dapper.dll` y valida las vistas Razor de `CapaPresentacionAdmin`).
3. **Desacoplamiento verificado**:
   - Escaneo de referencias residuales a `SLS` dentro de `DbMigrator/` y `CapaDatos/Migraciones/`: **0 menciones a `SLS`**.
4. **Higiene SQL (`mssql_database/Migrations/`)**:
   - 10 archivos `.sql` (5 pares `001`..`005`) + `README.md`, con **0 sentencias `USE` ejecutables**.
