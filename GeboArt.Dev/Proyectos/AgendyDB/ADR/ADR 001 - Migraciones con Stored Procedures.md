---
tags: [agendydb, adr]
tipo: adr
proyecto: AgendyDB
numero: "001"
estado: PROPUESTO
fecha: 2026-11-10
spec_origen: "[[Proyectos/AgendyDB/Specs/Spec - Migraciones con Stored Procedures|Spec - Migraciones con Stored Procedures]]"
versiones: "core 0.4.0 / proyecto 0.2.0"
---

# ADR 001 - Migraciones con Stored Procedures

- **Estado**: PROPUESTO (pendiente de aprobación del dueño; ver sección 9)
- **Fecha**: 2026-11-10
- **Proyecto**: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]]
- **Spec**: [[Proyectos/AgendyDB/Specs/Spec - Migraciones con Stored Procedures|Spec - Migraciones con Stored Procedures]] (APROBADA 2026-11-10, P1-P20, HU1-HU14; este ADR propone respuesta a la abierta P21, ver A13)
- **Antecedentes**: [[Proyectos/AgendyDB/Arquitectura/ADR-motor-renderizado-sql|ADR motor renderizado SQL]], [[Proyectos/AgendyDB/Fixes/Fix - Version Ejecucion SP y Gitignore|Fix - Version Ejecucion SP y Gitignore]] (punto 2 DETENIDO), [[Proyectos/AgendyDB/Review/Review - Motor SQL Stored Procedures|Review - Motor SQL Stored Procedures]]
- **Dominio**: core Go (`packages/core`, `packages/core/migrations`), API .NET (`apps/api`), web (`apps/web`)

---

## 1. Contexto y diagnóstico epistémico

### 1.1 Grounding en memoria (paso 0)
- No existe `Aprendizajes/Hipotesis-Validadas.md` en GeboArt.Dev ni en el proyecto: ninguna alternativa se descarta por aprendizaje histórico registrado.
- [Seguro] Decisión del dueño (Spec P2): `CREATE OR ALTER` da error en su entorno y queda prohibido en toda ruta. [Probable] Causa: `CREATE OR ALTER` exige SQL Server 2016 SP1+, y `Arquitectura/Datos/sqlserver-support-matrix.md` declara soporte desde SQL Server 2012. Consecuencia de diseño: **todo el SQL de control (sondas, registro, DROP) debe ser compatible con SQL Server 2012**: ni `DROP ... IF EXISTS` (2016), ni `STRING_AGG`, ni funciones JSON, ni `HASHBYTES` sobre más de 8000 bytes (los hashes se calculan en Go).
- [Seguro] Review del motor: la validación T-SQL se hace con `SET PARSEONLY ON` en el servidor local `GeboArtDev` (`MSYS_NO_PATHCONV=1 sqlcmd -S GeboArtDev -E -C` en Git Bash). PL/pgSQL nunca se ha validado contra un servidor real.

### 1.2 Hechos del código (verificados)
- [Seguro] `migrations.BuildPlan(engine, scripts, state)` clasifica cada script solo con `ValidateSQL` (whitelist gramatical) y `State` (SchemaVersions); no consulta el catálogo de rutinas. `Execute` vuelve a planificar bajo el bloqueo de sesión (`sp_getapplock` `AgendyDB.SchemaVersions.v1` / `pg_try_advisory_lock(4703808338751086641)`) y aplica una transacción por script (`Exec` por lote + `Record`).
- [Seguro] `Transaction.Exec(ctx, string)` no admite parámetros ni lecturas; `Store` no tiene sondas de catálogo.
- [Seguro] `SQLStore.State` verifica SchemaVersions de forma estricta (exactamente 6 columnas con tipo y nulabilidad, índice único en `Version`). Añadir columnas a SchemaVersions haría que las instalaciones actuales devuelvan `tracking_incompatible`.
- [Seguro] `Ensure` crea SchemaVersions fuera de la transacción del script y deja `SET XACT_ABORT ON` en la sesión SQL Server.
- [Seguro] `forbiddenIdentifier` bloquea `SchemaVersions` sin distinguir mayúsculas y, en SQL Server, cualquier identificador no ASCII (alias por intercalación).
- [Seguro] `core.GenerateSQL` emite `CREATE PROCEDURE [..]` (T-SQL) y `CREATE OR REPLACE FUNCTION ... LANGUAGE plpgsql` (PG). `validName` admite nombres de 1 o 2 partes. Los fragmentos (`expression`, `query`, `set`, `where`, `values`) son SQL nativo sin sanear; solo se prohíbe `$$` y NUL.
- [Seguro] `core.ApplyProcedure(ctx, ScriptExecutor, connString, ast)` solo se usa en tests; la CLI no lo expone. La ruta heredada `create-sp` (`POST /api/projects/{id}/stored-procedures`) arma T-SQL a mano (incluido `CUSTOM` con SQL libre) y no pasa por el runner.
- [Seguro] La API calcula en C# el checksum de cada intento (`ScriptMigrationService.ExecuteAsync`) y `MigrationErrors.Normalize` degrada cualquier código no listado a `connection_unavailable`. `GoCoreProxy.RunAsync` limita la salida de la CLI a 4 MiB y admite solo `migration-state|plan|execute`.
- [Seguro] La web (`ScriptMigrationsView.tsx`, `scriptMigrations.ts`) envía `confirmed: true` y scripts `{version,name,sql}`; no hay editor de AST.

### 1.3 Historias cubiertas
HU1 (opt-in), HU2 (crear), HU3 (redefinir), HU4 (eliminar), HU5 (solo el rechazo `procedural_mixed_script`), HU6 (política R1-R10), HU7 (origen generador), HU8 (plan y confirmación), HU9 (auditoría), HU10 (códigos), HU11 (orden), HU12 (regresión cero), HU13 (adopción), HU14 (copia de la definición original, consulta y restauración) y las decisiones P15-P20.

---

## 2. Decisión arquitectónica

### 2.1 Resumen
1. **Script procedural = sobre JSON versionado, no SQL.** Un script del runner puede llevar `routine` (objeto `agendydb.routine/v1`) en lugar de `sql`. El runner **nunca ejecuta DDL procedural aportado por el usuario**: lo regenera siempre desde el AST con el verbo que decide en tiempo de ejecución. Así queda resuelto el origen "generador" (HU7, P1).
2. **Identidad (checksum) = forma canónica del sobre**, independiente del verbo (CREATE/ALTER/REPLACE), de la adopción y del texto que renderice cada versión del generador (RA3, HU7).
3. **Decisión CREATE vs ALTER en tiempo de ejecución**, dentro de la transacción del script y bajo el bloqueo del runner: sonda de catálogo + registro, después DDL en su **propio lote** (primera sentencia), verificación posterior y registro, todo antes de `COMMIT`.
4. **Registro de rutinas gestionadas y copias en la base del usuario** (P16, P17): tablas `SchemaVersionsRoutines` y `SchemaVersionsRoutineBackups`, separadas de SchemaVersions (que no cambia), creadas de forma idempotente solo cuando se ejecuta un script procedural.
5. **Política de cuerpos por fragmento** con un lexer tolerante de dos dialectos, cerrado ante cualquier duda, sin parser completo.
6. **Restauración (HU14) = versión del runner** (`action: "restore"`) que vuelve a aplicar una copia capturada por AgendyDB. Es la única excepción a P1 que admite la spec.
7. **Códigos de error con lista cerrada compartida** (`testdata/error-codes.json`) por core, API y web; un código desconocido ya nunca se convierte en `connection_unavailable`.

### 2.2 Árbol de decisión en tiempo de ejecución (acción `define`)

```mermaid
flowchart TD
    A["Script procedural pendiente\n(bajo lock + BEGIN TRAN)"] --> B{"¿Opt-in del proyecto?"}
    B -- no --> X1["invalid: procedural_disabled"]
    B -- sí --> C["Sonda de catálogo en la tx\n(esquema, objeto, tipo, firma)\n+ fila del registro"]
    C --> D{"¿Existe el esquema?"}
    D -- no --> X2["procedural_schema_not_found"]
    D -- sí --> E{"¿Existe un objeto con\nesquema.nombre?"}
    E -- no --> CR["SQL Server: CREATE PROCEDURE\nPG: CREATE FUNCTION"]
    E -- "sí, otro tipo (P19)" --> X3["procedural_object_type_conflict"]
    E -- "PG: mismo nombre,\nninguna firma exacta (P13/P20)" --> X4["procedural_signature_change"]
    E -- "sí, rutina compatible" --> F{"¿Gestionada?\nregistro.State = managed\ny mismo object_id/oid"}
    F -- sí --> AL["SQL Server: ALTER PROCEDURE\nPG: CREATE OR REPLACE FUNCTION"]
    F -- "no (ajena)" --> G{"¿Reconocimiento de adopción\ndel lote?"}
    G -- no --> X5["procedural_adoption_unconfirmed\n(lote rechazado o ítem failed)"]
    G -- sí --> H["Copia de la definición original\n(P17/HU14) en la misma tx"]
    H --> AL
    CR --> V["Verificación posterior\n+ upsert del registro\n+ INSERT SchemaVersions"]
    AL --> V
    V --> CM["COMMIT"]
```

### 2.3 Secuencia de un script procedural (SQL Server; PG es análogo en un único envío por sentencia)

```mermaid
sequenceDiagram
    participant API as apps/api
    participant CLI as CLI Go (migration-execute)
    participant R as migrations.ExecuteWith
    participant DB as Base del usuario
    API->>CLI: scripts + proceduralEnabled + acknowledgements + osUser
    CLI->>R: ExecuteWith(store, engine, scripts, id, opts)
    R->>DB: sp_getapplock (sesión)
    R->>DB: State() + ProbeRoutines() [lectura]
    R->>R: BuildPlanWith -> verificar ACKs del lote (procedural, adopción, restore)
    R->>DB: Ensure SchemaVersions + EnsureRoutineRegistry (idempotente)
    loop por script pendiente, en orden de versión
        R->>DB: BEGIN TRAN
        R->>DB: lote 1: sonda de catálogo + registro (parametrizada)
        R->>R: decidir create / alter / drop / restore / adopción
        opt adopción
            R->>DB: lote 2: INSERT SchemaVersionsRoutineBackups
        end
        R->>DB: lote 3: SET ANSI_NULLS ON; SET QUOTED_IDENTIFIER ON
        R->>DB: lote 4: CREATE|ALTER PROCEDURE ... (primera sentencia del lote)
        R->>DB: lote 5: verificación posterior (object_id, tipo)
        R->>DB: lote 6: UPDATE/INSERT SchemaVersionsRoutines
        R->>DB: lote 7: INSERT SchemaVersions
        R->>DB: COMMIT (o ROLLBACK ante cualquier error)
    end
    R->>DB: sp_releaseapplock
    CLI-->>API: Result (operation real, adoption, backupId por ítem)
```

### 2.4 CREATE vs ALTER sin `CREATE OR ALTER` y sin carreras
- [Seguro] En T-SQL, `CREATE/ALTER PROCEDURE` debe ser la primera sentencia de su lote. Por eso la decisión **no** se toma en el mismo lote que el DDL: se toma en Go con el resultado de una sonda que corre **dentro de la misma transacción y en la misma conexión**. El DDL se envía como un `ExecContext` independiente (cada llamada es un lote para el servidor; no se usa `GO`).
- Bloqueo: el applock de sesión del runner excluye a otras ejecuciones de AgendyDB (runner y `ApplyProcedure` usan el mismo recurso) sobre esa base.
- Carreras con sesiones ajenas a AgendyDB (DDL manual simultáneo) no se pueden bloquear sin SQL dinámico ni bloqueos de catálogo. El diseño las hace **seguras, no imposibles**:
  - Rutina nueva: se emite `CREATE PROCEDURE` / `CREATE FUNCTION` (PG **sin** `OR REPLACE`). Si otra sesión la creó entre la sonda y el DDL, el DDL falla, se hace ROLLBACK y el ítem queda `failed` (`execution_failed`): nunca se sobrescribe código ajeno sin copia.
  - Rutina existente: `ALTER PROCEDURE` conserva el `object_id` [Seguro]. La verificación posterior comprueba que el `object_id` (PG: `oid`) sea el de la sonda; si no coincide, ROLLBACK con `procedural_concurrent_change`.
  - Riesgo residual [Probable, ventana de microsegundos]: un `ALTER` ajeno confirmado entre la lectura de la copia y nuestro `ALTER` dejaría una copia de la penúltima definición. Queda documentado (sección 8).
- Antes de cada script el runner **vuelve a sondear** dentro de la transacción, aunque el plan ya lo hiciera (RA2): el plan es informativo y el historial registra la operación realmente ejecutada.

### 2.5 Verbos por motor y API del generador
| Operación decidida | SQL Server | PostgreSQL |
|---|---|---|
| `create` (no existe) | `CREATE PROCEDURE [s].[n]` | `CREATE FUNCTION s.n(...)` (sin OR REPLACE) |
| `alter` / `replace` (existe, misma firma) | `ALTER PROCEDURE [s].[n]` | `CREATE OR REPLACE FUNCTION s.n(...)` |
| `drop` | `DROP PROCEDURE [s].[n]` (sintaxis 2012, sin IF EXISTS; la condición la evalúa Go) | `DROP FUNCTION` armado **en el servidor** con `format('%I.%I(%s)', nspname, proname, pg_get_function_identity_arguments(oid))` |
| `noop` (drop con `ifExists` de rutina inexistente) | sin DDL; se registra la versión | ídem |
| `restore` | cabecera reescrita por AgendyDB a `ALTER PROCEDURE [s].[n]` (existe) o `CREATE PROCEDURE [s].[n]` (eliminada) + resto del texto capturado. Un `CREATE OR ALTER` original se reescribe siempre, nunca se envía | texto de `pg_get_functiondef` (ya es `CREATE OR REPLACE`) |

- `GenerateSQL(ast)` **conserva exactamente su salida actual** (T-SQL `CREATE PROCEDURE`, PG `CREATE OR REPLACE FUNCTION`): los golden existentes no cambian. La nueva `GenerateRoutineSQL(ast, verb)` emite el verbo pedido y es la única que usan el runner y `ApplyProcedure`. Ninguna ruta emite `CREATE OR ALTER` (tampoco la restauración); un test lo verifica sobre todas las salidas.
- Para no romper `SQLDialect` (interfaz pública con `RegisterDialect`), el verbo llega por una interfaz opcional `RoutineHeaderBuilder`; un dialecto que no la implemente devuelve error con verbos distintos del heredado.
- **Nombre cualificado obligatorio** en scripts procedurales y en `ApplyProcedure` (`invalid_definition` si `sp_name` no tiene esquema). Un nombre sin esquema se resuelve con el esquema por defecto del usuario que ejecuta, que puede ser distinto en Source y en Target: rompería la identidad del registro y RA3 (aprobación A4).
- Sesión SQL Server: antes del DDL generado se envían `SET ANSI_NULLS ON; SET QUOTED_IDENTIFIER ON;` en un lote previo, porque el módulo guarda esos valores al crearse [Seguro]. Para `restore` se usan los valores capturados en la copia y después se restablecen a ON.

### 2.6 Formato del sobre `agendydb.routine/v1` (origen "generador")
```json
{ "format": "agendydb.routine/v1", "action": "define", "definition": { "target_engine": "sql_server", "sp_name": "dbo.usp_alta", "parameters": [], "variables": [], "steps": [] } }
{ "format": "agendydb.routine/v1", "action": "drop", "engine": "postgres", "name": "public.fn_x", "ifExists": false, "identityArgs": "integer, text" }
{ "format": "agendydb.routine/v1", "action": "restore", "engine": "sql_server", "name": "dbo.usp_legacy", "backupId": "6f1c...-uuid" }
```
- Se decodifica con `DisallowUnknownFields`, rechazando datos sobrantes, con un máximo de 256 KiB del JSON y 256 KiB del DDL renderizado (`payload_too_large`).
- `identityArgs` (solo PG, opcional en `drop`) se **compara** con `pg_get_function_identity_arguments(oid)`; nunca se concatena en SQL.
- Reglas de clasificación en `BuildPlanWith` (orden de evaluación):
  1. `routine` ausente: el script es SQL. `ValidateSQL` acepta: comportamiento actual intacto. `ValidateSQL` rechaza: si el opt-in está activo y un sniffer léxico detecta una cabecera procedural (`CREATE|ALTER [OR ALTER|OR REPLACE] PROC|PROCEDURE|FUNCTION ... plpgsql`), se marca `procedural_origin_invalid` (si además hay otras sentencias DDL admitidas, `procedural_mixed_script`). En cualquier otro caso, `unsupported_sql` (sin cambios con el opt-in desactivado: HU12).
  2. `routine` presente y `sql` no vacío: si `sql` es DDL admitido por `ValidateSQL`, `procedural_mixed_script` (HU11); si no, `procedural_origin_invalid` (HU7 "texto alterado": nunca se acepta DDL de rutina aportado como texto).
  3. Opt-in desactivado: `procedural_disabled` (también para `drop` y `restore`).
  4. Formato desconocido o JSON inválido: `procedural_origin_invalid`. AST que el generador rechaza o nombre sin esquema: `invalid_definition`.
  5. Motor del sobre distinto al de la conexión: `procedural_engine_mismatch`.
  6. Nombre protegido (`SchemaVersions*`): `unsupported_sql` (HU4).
  7. Política de cuerpos (2.8): `procedural_forbidden_construct`.
  8. DDL renderizado > 256 KiB: `payload_too_large`.
  9. Después, las reglas actuales de versión (`skipped`, `checksum_conflict`, `out_of_order`) y las de catálogo (2.2).
- Un sobre afecta exactamente a una rutina por construcción; drop + create en un script es imposible de expresar y el SQL que lo intente cae en la regla 1 (`procedural_mixed_script`).

### 2.7 Checksum estable (forma canónica v1)
- `checksum = hex(SHA-256("agendydb.routine/v1\n" + canonicalJSON))`.
- `canonicalJSON`: el sobre re-serializado con `encoding/json` desde structs Go (orden de campos fijo), `SetEscapeHTML(false)`, sin espacios, omitiendo vacíos; `direction` normalizada con `normDir`, `type` en mayúsculas y recortado; fragmentos con saltos de línea normalizados (`CRLF/CR -> LF`) y el resto byte a byte; UTF-8 inválido rechazado (`invalid_script`). No incluye verbo, adopción, versión del generador ni texto renderizado.
- [Seguro] El prefijo de dominio impide colisiones con checksums de scripts SQL (`sha256(Normalize(sql))`): ningún texto que acepte `ValidateSQL` empieza por `agendydb.routine/v1`.
- **Invariante**: la forma canónica v1 está congelada. Un cambio futuro del AST exige `agendydb.routine/v2`, conservando la canonicalización v1 para las versiones ya aplicadas. Tests con vectores hexadecimales fijos lo protegen.
- La API deja de calcular checksums en C#: el nuevo comando sin conexión `migration-describe` devuelve checksum, tipo y rutina de cada script antes de `BeginAsync` (una única fuente de verdad en Go).

### 2.8 Política de cuerpos R1-R10 sin parser completo
**Unidad de evaluación**: cada fragmento libre del AST por separado (`expression`, `query`, `set`, `where`, cada `values[i]`, recursivo en `then_steps`/`else_steps`). Las partes estructurales (cabecera, `DECLARE`, `SET @v =`, `IF/BEGIN/END`, `INSERT INTO [t] (...)`, `UPDATE [t] SET`, `SELECT ... INTO`, `PERFORM`, `SET NOCOUNT ON`, `NULL;`) las emite el generador con identificadores validados por regex y tipos de un mapa fijo, así que R8 se cumple por construcción. No se evalúan ni el cuerpo de una rutina ajena que se adopta ni la restauración de una copia (spec, nota de HU6).

**Lexer de política** (nuevo, en `core`, por dialecto, cerrado ante dudas: cualquier ambigüedad devuelve `procedural_forbidden_construct`):
- Cada fragmento debe ser léxicamente autocontenido: cadena, comentario de bloque (anidable en ambos motores), identificador `[..]`/`".."` o dollar-quote `$tag$` sin cerrar implica rechazo. Así se impide que un fragmento abra una cadena que se cierre en otro y esconda sentencias.
- Literales: T-SQL `'..'` con `''` y prefijo `N`; PG `'..'`, `E'..'` y `$tag$..$tag$`. En PG se rechaza cualquier barra invertida dentro de un literal: su significado depende de `standard_conforming_strings`, y aceptarla permitiría ocultar texto.
- Tokens de palabra: `[A-Za-z0-9_@#$]` más letras Unicode; la comparación de palabras clave no distingue mayúsculas y solo se aplica a palabras sin comillas (R9).

| Regla | Detección (palabra sin comillas, fuera de literales y comentarios) |
|---|---|
| R1 | Cualquier identificador, con o sin comillas, que empiece por `SchemaVersions` (sin distinguir mayúsculas). En T-SQL, además, cualquier identificador no ASCII (misma defensa por intercalación que `forbiddenIdentifier`). |
| R2 | `COMMIT`, `ROLLBACK`, `SAVEPOINT`, `RELEASE`, `SAVE` + `TRAN/TRANSACTION`, `BEGIN` + `TRAN/TRANSACTION/DISTRIBUTED`, `START` + `TRANSACTION`, `IMPLICIT_TRANSACTIONS`, `XACT_ABORT`. **Ampliación A2**: un `SET` solo se admite seguido de variable `@x`, de `NOCOUNT`, o precedido en el mismo fragmento por `UPDATE <nombre>[.<nombre>]` / `DO UPDATE`; también se prohíben `RESET` y `set_config`. |
| R3 | `EXEC`, `EXECUTE`, `SP_EXECUTESQL`, `CALL`. **A2**: funciones que ejecutan SQL en texto: `QUERY_TO_XML*`, `CURSOR_TO_XML*`, prefijo `DBLINK`. |
| R4 | `CREATE`, `ALTER`, `DROP`, `TRUNCATE`, `GRANT`, `REVOKE`, `DENY`. **A2**: `DBCC`, `KILL`, `SHUTDOWN`, `RECONFIGURE`, `BACKUP`, `RESTORE`, `CHECKPOINT`, `USE`, `VACUUM`; en T-SQL, `INTO` solo justo después de `INSERT` (impide `SELECT ... INTO tabla_nueva`, que crea una tabla). En PG, `SELECT INTO` asigna variables y se admite (R8). |
| R5 | `OPENROWSET`, `OPENQUERY`, `OPENDATASOURCE`, `BULK`, `COPY`; prefijos `XP_`, `SP_OA`, `DBLINK`, `PG_READ_`, `PG_LS_`, `PG_FILE_`, `LO_IMPORT`, `LO_EXPORT`. |
| R6 | Línea (fuera de literales) cuyo contenido recortado empiece por `:` (SQLCMD) o token `$(`; línea `GO` aislada; cadenas de identificadores con más de dos partes unidas por `.` (incluido `a..b`). |
| R7 | `DELETE`, `MERGE`. |
| R9 | Las palabras dentro de literales y comentarios se ignoran; los identificadores entre comillas solo se evalúan para R1. |
| R10 | Sin cambios: funciones existentes de la base invocadas desde expresiones quedan fuera del perímetro; README mantiene "not a sandbox". |

- Resultado: `*PolicyViolation{Rule:"R3", Path:"steps[2].then_steps[0].query"}`. El ítem muestra solo el código y un diagnóstico genérico con la regla y la ruta del fragmento, nunca el texto del fragmento.
- Falsos rechazos aceptados [Probable, bajo impacto]: columnas sin comillas llamadas como una palabra prohibida (solución: citarlas), referencias de 3 partes `dbo.t.col` (R6 de la spec), barras invertidas en literales PG.
- Criterio de aceptación: 100 % de los golden actuales del generador (ambos motores) pasan la política; corpus de rechazo con al menos un caso por regla y motor.

### 2.9 Registro de rutinas gestionadas y copias (P16, P17, HU14)
- **Nombres**: `dbo.SchemaVersionsRoutines` y `dbo.SchemaVersionsRoutineBackups` (SQL Server); `public."SchemaVersionsRoutines"` y `public."SchemaVersionsRoutineBackups"` (PG), con la misma convención que SchemaVersions.
- **Protección**: `forbiddenIdentifier` pasa de igualdad a **prefijo** `SchemaVersions` (sin distinguir mayúsculas) en `ValidateSQL` y en la política. Ningún script de usuario puede leer ni alterar las tablas de control (aprobación A5).
- **Compatibilidad**: SchemaVersions no cambia (sus 6 columnas se siguen verificando de forma estricta). Las tablas nuevas se crean solo en la primera ejecución que tenga un script procedural pendiente (`EnsureRoutineRegistry`, bajo el lock y fuera de la transacción del script, igual que `Ensure`). Los planes y las ejecuciones no procedurales nunca las crean (HU12). Si no existen, el plan considera que no hay rutinas gestionadas.
- **Verificación estructural** idéntica a la de SchemaVersions (columnas, tipos, nulabilidad, PK). Si falla: `procedural_registry_incompatible`; si faltan permisos INSERT/UPDATE: `procedural_registry_unavailable`.
- **Semántica**: `State = managed` = gestionada (P11). `dropped` = gestionada y eliminada (HU4). `released` = devuelta a ajena tras restaurar una copia (A13). "Ajena" = existe en la base y no hay fila `managed` con el mismo `ObjectId` (A3).
- **Retención de copias** (A13): indefinida en esta iteración, sin purga automática; las copias viven en la base, así que cualquier instalación conectada las ve (P16).

Esquema (SQL Server; DDL compatible con 2012):
```sql
IF OBJECT_ID(N'dbo.SchemaVersionsRoutines', N'U') IS NULL
CREATE TABLE dbo.SchemaVersionsRoutines (
  SchemaName nvarchar(128) NOT NULL, RoutineName nvarchar(128) NOT NULL,
  State varchar(16) NOT NULL,            -- managed | dropped | released
  ObjectId int NULL,                     -- object_id tras la última operación (NULL si dropped)
  LastOperation varchar(16) NOT NULL,    -- create | alter | drop | restore
  LastAdoption bit NOT NULL, LastOrigin varchar(16) NOT NULL, -- runner | apply_procedure
  LastVersion bigint NULL,               -- NULL con apply_procedure
  LastChecksum char(64) NOT NULL, LastExecutionId uniqueidentifier NOT NULL,
  GeneratorVersion varchar(32) NOT NULL, ChangedAt datetime2 NOT NULL,
  CONSTRAINT PK_SchemaVersionsRoutines PRIMARY KEY (SchemaName, RoutineName));

IF OBJECT_ID(N'dbo.SchemaVersionsRoutineBackups', N'U') IS NULL
CREATE TABLE dbo.SchemaVersionsRoutineBackups (
  BackupId uniqueidentifier NOT NULL CONSTRAINT PK_SchemaVersionsRoutineBackups PRIMARY KEY,
  SchemaName nvarchar(128) NOT NULL, RoutineName nvarchar(128) NOT NULL,
  ObjectType varchar(4) NOT NULL,        -- 'P'
  Definition nvarchar(max) NOT NULL,     -- sys.sql_modules.definition, sin modificar
  DefinitionSha256 char(64) NOT NULL,    -- SHA-256 (Go) de los bytes UTF-8 exactos
  DefinitionBytes int NOT NULL,
  UsesAnsiNulls bit NOT NULL, UsesQuotedIdentifier bit NOT NULL,
  Restorable bit NOT NULL, Warnings varchar(256) NOT NULL, -- csv: execute_as,signed
  Reason varchar(16) NOT NULL,           -- alter | drop | restore
  Origin varchar(16) NOT NULL, Version bigint NULL, ExecutionId uniqueidentifier NOT NULL,
  CapturedBy nvarchar(256) NOT NULL,     -- usuario del SO que adoptó (HU14)
  CapturedAt datetime2 NOT NULL);
-- y, en un lote aparte: IF NOT EXISTS (índice) CREATE INDEX IX_SchemaVersionsRoutineBackups_Routine ON dbo.SchemaVersionsRoutineBackups (SchemaName, RoutineName, CapturedAt);
```
PostgreSQL: mismas columnas con `varchar(63)` para nombres (NAMEDATALEN), `"IdentityArgs" text NOT NULL` (salida de `pg_get_function_identity_arguments`) añadida a ambas tablas y a la PK `("SchemaName","RoutineName","IdentityArgs")`, `"ObjectId" bigint` (oid), `boolean`, `uuid`, `timestamptz`, `text` para `Definition`, sin las columnas `UsesAnsiNulls/UsesQuotedIdentifier`. Se crea con `CREATE TABLE IF NOT EXISTS` e índice `CREATE INDEX IF NOT EXISTS`.

- Upsert sin `MERGE`: `UPDATE ... WHERE PK`; si afecta 0 filas, `INSERT`. Es seguro porque corre bajo el applock.
- El registro de gestión no guarda el usuario del SO (solo `LastExecutionId`, que enlaza con el historial local). La copia sí lo guarda (`CapturedBy`), porque HU14 lo exige (A12).
- Copia: límite de 2 MiB (UTF-8). Una definición nula (`WITH ENCRYPTION` o sin `VIEW DEFINITION`) o mayor que el límite produce `procedural_backup_unavailable` y la adopción no se ejecuta: el ítem queda `failed` en la ejecución y, si ya se detecta al planificar, `invalid` de antemano (HU14 "sin copia no hay adopción", A8).
- `Restorable` (SQL Server): al capturar, el lexer T-SQL localiza la cabecera `CREATE [OR ALTER] PROC[EDURE] <nombre>[;n]`. Si no la reconoce, la copia se guarda igualmente (consultable) con `Restorable = 0`. `sp_rename` no actualiza `definition` [Seguro], por eso la restauración reescribe la cabecera completa con el nombre actual `[s].[n]`. PG: siempre restaurable (`pg_get_functiondef` usa el nombre vigente).
- Texto de la copia = D0 byte a byte, tal como lo devuelve el catálogo. La comparación de HU14 ("igual salvo saltos de línea") se hace con `Normalize`.

### 2.10 Sondas de catálogo (dentro de la transacción, parametrizadas)
- **SQL Server**: `SCHEMA_ID(@s)`. `sys.objects` por `schema_id` + `name` (intercalación de la base) con `object_id`, `type`. Tipos: `P` es adoptable; `PC`, `X`, `FN/IF/TF/FS/FT`, `V`, `U`, `SN`, `PK/F/UQ/D/C` y cualquier otro devuelven `procedural_object_type_conflict` (P19). La existencia de filas en `sys.numbered_procedures` también da conflicto. `sys.sql_modules` aporta `definition`, `uses_ansi_nulls`, `uses_quoted_identifier` y `execute_as_principal_id`; `sys.crypt_properties` indica si está firmado. Permisos: `HAS_PERMS_BY_NAME` (`ALTER` sobre el objeto o el esquema, `CREATE PROCEDURE` en la base); si faltan, `procedural_permission_denied`. [Seguro] La visibilidad de metadatos oculta los objetos sin permiso: si existen pero no son visibles, el `CREATE` falla y se revierte (`execution_failed`). README: conceder `VIEW DEFINITION` sobre el esquema.
- **PostgreSQL**: `pg_namespace` + `pg_proc` por `nspname/proname` (exactos) con `oid`, `prokind`, `prolang`, `proargmodes`, `proargnames`, `proallargtypes/proargtypes`, `prorettype`, `prosecdef`, `proconfig`, `pg_get_function_identity_arguments(oid)` y el `DROP` preformateado. Firma esperada del AST: identidad = tipos IN en orden (`integer`, `text`, `numeric`, `boolean`); firma completa = modos, nombres, tipos de todos los parámetros y tipo de retorno (`void` o derivado de OUT). Reglas: identidad exacta con `prokind <> 'f'`: `procedural_object_type_conflict`. Identidad exacta con firma completa distinta (cambia OUT, nombre de parámetro o retorno): `procedural_signature_change`. Sin identidad exacta pero con el nombre presente (cualquier sobrecarga): `procedural_signature_change` (P13); con varias sobrecargas ajenas se adopta solo la de firma exacta y las demás no se tocan (P20). Permisos: dueño (`pg_has_role(proowner,'USAGE')`) y `CREATE` en el esquema; si faltan, `procedural_permission_denied`. Requiere PostgreSQL 11+ por `prokind` [Seguro] (README).
- **Avisos de adopción** (no bloquean; se muestran en el plan y se guardan en `Warnings`): SQL Server `execute_as`, `signed` (`ALTER` reemplaza las cláusulas `WITH` y elimina las firmas [Seguro]); PG `security_definer`, `proconfig`, `language:<x>` (`CREATE OR REPLACE` restablece estos atributos a los del DDL generado [Seguro]).

### 2.11 Flujo de adopción, reconocimiento y restauración
- **Plan**: cada ítem procedural trae `operation` prevista, `adoption`, `warnings`. El plan expone `requiresProceduralAck` (hay al menos un procedural `pending`), `adoptions[]` (rutinas `esquema.nombre[(identityArgs)]`; la UI muestra "Este lote modifica N rutinas existentes" con N = longitud, P15) y `requiresRestoreAck`.
- **Ejecución, comprobación previa bajo lock** (antes de ejecutar nada): sin `acknowledgements.procedural` y con procedurales pendientes, el lote se rechaza con `confirmation_required` (HU8). Si hay adopciones previstas y `acknowledgements.adoption.confirmed` es falso, el lote se rechaza con `procedural_adoption_unconfirmed` (P15: un único reconocimiento por lote, sin confirmar rutina a rutina). El cliente envía además la lista que se le mostró; si las adopciones recalculadas bajo lock no están todas en esa lista, se rechaza con el mismo código para evitar un reconocimiento obsoleto (A9). Si hay `restore` sin `acknowledgements.restore`: `confirmation_required`.
- **Adopción detectada solo al llegar al script** (rutina creada por un tercero durante el lote): si no está en la lista reconocida, el ítem queda `failed` con `procedural_adoption_unconfirmed`, ROLLBACK, la rutina no cambia y la ejecución se detiene (HU13).
- **Copia (P17, HU14)**: toda modificación o eliminación de una rutina ajena inserta antes una fila en `SchemaVersionsRoutineBackups` **en la misma transacción**, con `CapturedBy` y versión o vía. Si la operación falla, la copia también se revierte: no queda copia registrada como adopción y la rutina sigue ajena sin cambios (RA6, HU14).
- **Restauración (HU14)**: versión del runner con `action: "restore"` y `backupId`; exige el opt-in del proyecto (A13). Comprueba que la copia existe y corresponde a la rutina (`procedural_backup_not_found`), recalcula el SHA-256 y lo compara con `DefinitionSha256` y, si existe, con el hash guardado en el historial local al capturar (`procedural_backup_integrity`). Comprueba `Restorable` (`procedural_backup_not_restorable`). En PG exige además una única sentencia de nivel superior según el lexer PG (rechaza texto alterado que añada sentencias). Si la rutina existe y vuelve a ser ajena (alguien la cambió fuera tras la adopción), primero se copia su definición actual (`Reason = restore`) y se exige el reconocimiento de adopción. Ejecuta la definición con la cabecera elegida en 2.5 y deja la rutina en `State = released` (A13). [Seguro] Ejecutar `CREATE/ALTER` de un módulo no ejecuta su cuerpo; en T-SQL todo el lote forma parte del cuerpo y el servidor no interpreta `GO`. Por eso restaurar no ejecuta lógica ajena: solo vuelve a definirla. Su checksum (canónico con `backupId`) es propio de cada base: en la otra conexión el mismo script da `procedural_backup_not_found`.

### 2.12 Transaccionalidad y rollback por motor
| Aspecto | SQL Server | PostgreSQL |
|---|---|---|
| Transacción | Una por script: sonda, copia, SET, DDL, verificación, registro y SchemaVersions; `XACT_ABORT ON` en la sesión (ya lo fija `Ensure`) | Una por script; el DDL es transaccional [Seguro] |
| DDL de rutina en transacción | Transaccional; ROLLBACK restaura la definición previa y los permisos [Probable, validar en servidor real V3] | [Seguro] |
| Envío | Lotes separados por `ExecContext`; el DDL siempre es el primer y único elemento de su lote | `ExecContext` por sentencia; el DDL generado es una sentencia por construcción (`$$` vetado en fragmentos) |
| Permisos al redefinir/restaurar | `ALTER` los conserva [Seguro] | `CREATE OR REPLACE` conserva dueño y ACL [Seguro, documentación] |
| Fallo | ROLLBACK, `failed/execution_failed` (o el código específico), versión sin registrar, ejecución detenida, resultado `partial` si ya hubo aplicados | Igual |
| Commit ambiguo | `unknown/commit_unknown` (actual): la copia, el registro y la versión van juntos en la misma transacción, por lo que siguen siendo coherentes | Igual |
| Cambio de firma PG | No aplica | Solo en dos versiones (drop N, create N+1); limitación L1 documentada |

### 2.13 `ApplyProcedure` (P11, P18)
- Pasa por el mismo motor que el runner: lock, sonda, decisión, copia, registro (`Origin = apply_procedure`, `LastVersion = NULL`). Exige `ProceduralEnabled` (`procedural_disabled`) y, ante una rutina ajena, `AdoptionAcknowledged` (un reconocimiento por invocación, P15; si falta, `procedural_adoption_unconfirmed`). No toca SchemaVersions.
- Sigue siendo una API de biblioteca; esta iteración no la expone por CLI, API ni UI (A7). Devuelve `ApplyOutcome` con los campos de auditoría para que quien la invoque los registre.

### 2.14 Auditoría (HU9, HU14) sin secretos
- Historial local SQLite (`ScriptExecutionAttempts`, columnas nuevas): `Kind`, `RoutineSchema`, `RoutineName`, `RoutineSignature`, `Operation` (ejecutada), `Adoption`, `Origin`, `GeneratorVersion`, `ProceduralEnabled`, `OsUser`, `BackupId` (copia creada o restaurada), `BackupSha256`, `Warnings`. Además, los campos actuales: executionId, proyecto, conexión/rol, motor, versión, checksum, estado, código, inicio y fin UTC.
- `OsUser` = `Environment.UserDomainName\Environment.UserName` del proceso de la API, saneado (máximo 128, sin caracteres de control). La API lo pasa al core (`osUser`) solo para `CapturedBy`. [Probable] Si la API corre como servicio, se registra la cuenta del servicio (README).
- Activar o desactivar el opt-in: tabla `ProjectSettingChanges` (proyecto, ajuste, valor anterior, valor nuevo, OsUser, fecha UTC).
- Nunca se guardan cadenas de conexión, texto de error del proveedor ni texto de fragmentos. La definición copiada vive solo en la base del usuario (no en SQLite) y solo se devuelve en el endpoint de consulta de la copia.

---

## 3. Decisión de stack visual y UI
- [Seguro] La web usa React 19 + `@tanstack/react-query` + CSS propio (`ScriptMigrationsView.css`), sin librería de componentes ni de iconos ni de gráficos.
- **Librería de componentes**: ninguna nueva. Se amplía `ScriptMigrationsView` con los patrones existentes (`btn`, `migration-*`, `role="alert"/"status"`). Justificación: la superficie nueva son formularios, checkboxes y listas; meter una librería por esta feature fragmentaría el estilo y aumentaría la superficie de dependencias de una herramienta local.
- **Iconografía y gráficos**: no se necesitan (no hay métricas ni KPIs).
- **Layout shell**: sin cambios (se integra en la vista actual de scripts versionados).
- **Dependencias autorizadas para `frontend-dev`**: ninguna nueva. `react-diff-viewer-continued` (ya instalada) se puede usar en modo solo lectura para comparar la copia con la definición nueva (opcional, Could).
- **Cambios de UI**:
  1. *Ajustes del proyecto*: interruptor "Scripts procedurales" (desactivado por defecto) con diálogo de confirmación que explica la superficie de ejecución; muestra la última modificación (fecha, usuario).
  2. *Fila de script*: selector de tipo "SQL" / "Rutina (definición del generador)". En el tipo rutina, un área JSON que valida en cliente el parseo, `format` y 256 KiB; muestra la acción y la rutina detectadas.
  3. *Plan*: por ítem procedural, insignia "Procedural", `esquema.nombre`, operación prevista (`Crear`, `Modificar (ALTER)`, `Reemplazar`, `Eliminar`, `Restaurar`, `Sin cambios`), insignia "Adopción" y avisos. Checkboxes obligatorios: "Entiendo que este lote ejecuta scripts procedurales" (si `requiresProceduralAck`); "Este lote modifica N rutinas existentes no gestionadas por AgendyDB. Se guardará una copia de su definición actual" con la lista desplegable (si `adoptions.length`); "Restaurar definiciones guardadas" (si `requiresRestoreAck`). El botón de ejecutar queda deshabilitado hasta marcarlos; cualquier edición invalida el plan (comportamiento actual).
  4. *Copias*: panel por rol con la lista paginada (rutina, fecha UTC, versión o vía, usuario, motivo, restaurable, avisos, integridad); "Ver" abre el texto íntegro en `<pre>` de solo lectura con botón copiar; "Preparar restauración" añade una fila de script `restore` con el `backupId` y la versión siguiente libre.
  5. *Historial*: columnas rutina, operación, adopción, copia y usuario.
- Accesibilidad WCAG 2.1 AA: `label` asociado a cada control, foco al encabezado de revisión (actual), `aria-describedby` en checkboxes de reconocimiento, contraste de insignias igual o mayor que 4.5:1, navegable con teclado.
- [Probable] No existe `UX/UX - Migraciones con Stored Procedures.md`: estos puntos son los mínimos derivados de HU8/HU13/HU14. Se recomienda una pasada de `ux-designer` antes de F2-F5.

---

## 4. Alternativas descartadas
1. **`CREATE OR ALTER PROCEDURE`**: vetado por el dueño (P2); además no existe en SQL Server 2012-2016 RTM, dentro de la matriz soportada [Probable causa del error del dueño].
2. **Un solo lote con SQL dinámico** (`IF OBJECT_ID(...) IS NULL EXEC sp_executesql N'CREATE ...' ELSE EXEC sp_executesql N'ALTER ...'`): obliga a escapar el cuerpo dentro de un literal `N''`, impide validar el DDL interno con PARSEONLY, contradice la regla R3 aplicada a la propia herramienta y no aporta atomicidad adicional: la transacción multi-lote ya la da.
3. **"Stub + ALTER"** (`EXEC('CREATE PROCEDURE x AS RETURN')` y después `ALTER`): mismos problemas que la anterior, y además deja un stub visible si se interrumpe fuera de transacción.
4. **DROP + CREATE para redefinir**: pierde permisos y `object_id` (incumple P2) y abre una ventana sin rutina.
5. **Registro o copias solo en SQLite local**: descartado por P16 (otra instalación vería como ajenas rutinas gestionadas y no podría consultar ni restaurar copias; P21).
6. **Columnas nuevas en SchemaVersions**: la verificación estricta de 6 columnas devolvería `tracking_incompatible` en instalaciones que no estén actualizadas y en las bases ya rastreadas.
7. **Marcas en metadatos** (`sys.extended_properties` / `COMMENT ON FUNCTION`): cualquier usuario las puede editar, se pierden con DROP, no tienen historial y no resuelven las copias (P17).
8. **Parser SQL completo** (gramática ANTLR T-SQL, `pg_query_go`): `pg_query_go` exige cgo (complica la compilación Windows del CLI) y las gramáticas T-SQL completas son pesadas. Con origen restringido al AST (P1), el análisis léxico por fragmento, cerrado ante dudas, cubre R1-R9.
9. **Aceptar el DDL renderizado como texto y verificar el origen re-renderizando**: el checksum dependería del texto (rompe HU7 "estabilidad" y RA3) y la comparación de textos es frágil con cambios del generador.
10. **Firma HMAC del DDL generado**: introduce un secreto local que hay que gestionar, sin ventaja frente a regenerar desde el AST.
11. **Cambiar la salida por defecto de `GenerateSQL`**: rompería los golden sin necesidad; se prefiere una API nueva con verbo explícito (A6).
12. **Restaurar fuera del runner (endpoint directo)**: quedaría fuera del lock, del orden de versiones, de SchemaVersions y del historial uniforme; se prefiere que restaurar sea una versión más (forward-only).

---

## 5. Contratos

### 5.1 API pública Go (firmas; sin implementación)
```go
// package core (agendydb/core)
const GeneratorVersion = "0.4.0"
type RoutineVerb string // "create" | "replace"
type RoutineHeaderBuilder interface { BuildRoutineHeader(name string, params []Parameter, verb RoutineVerb) (string, error) }
func GenerateSQL(ast StoredProcedureAST) (string, error)                         // salida idéntica a v0.3.0
func GenerateRoutineSQL(ast StoredProcedureAST, verb RoutineVerb) (string, error) // usado por runner/ApplyProcedure
type RoutineChange struct { Format, Action string; Definition *StoredProcedureAST; Engine EngineType; Name string; IfExists bool; IdentityArgs *string; BackupID string }
func ParseRoutineChange(raw []byte) (RoutineChange, error)   // DisallowUnknownFields, ≤ 256 KiB
func (c RoutineChange) Canonical() ([]byte, error)
func (c RoutineChange) Checksum() (string, error)            // hex SHA-256 con prefijo de dominio
func CheckBodyPolicy(ast StoredProcedureAST) error           // *PolicyViolation{Rule, Path}
type RoutineApplier interface { ApplyRoutine(ctx context.Context, c RoutineChange, o ApplyOptions) (ApplyOutcome, error) }
type ApplyOptions struct { ProceduralEnabled, AdoptionAcknowledged bool; ExecutionID, OSUser string }
type ApplyOutcome struct { Schema, Name, IdentityArgs, Operation string; Adoption bool; BackupID, BackupSha256, Checksum, GeneratorVersion string; Warnings []string }
// CAMBIO INCOMPATIBLE (0.x, solo lo usaban tests): antes (ctx, ScriptExecutor, connString, ast) error
func ApplyProcedure(ctx context.Context, a RoutineApplier, ast StoredProcedureAST, o ApplyOptions) (ApplyOutcome, error)

// package migrations
type Script struct { Version, Name, SQL string; Routine json.RawMessage `json:"routine,omitempty"` }
type Item struct { /* campos actuales */ Kind string; Routine *RoutineRef; Operation string; Adoption bool; BackupID string; Warnings []string; GeneratorVersion string }
type Plan struct { /* campos actuales */ RequiresProceduralAck bool; Adoptions []string; RequiresRestoreAck bool }
type State struct { /* campos actuales */ Routines map[string]RoutineProbe `json:"-"` }
type PlanOptions struct { ProceduralEnabled bool }
type Acknowledgements struct { Procedural bool; Adoption AdoptionAck; Restore bool; LocalBackupHashes map[string]string }
type AdoptionAck struct { Confirmed bool; Routines []string }
type ExecuteOptions struct { PlanOptions; Acks Acknowledgements; OSUser string }
func BuildPlan(engine string, scripts []Script, state State) (Plan, error)                  // = BuildPlanWith(..., PlanOptions{})
func BuildPlanWith(engine string, scripts []Script, state State, o PlanOptions) (Plan, error)
func Execute(ctx context.Context, s Store, engine string, scripts []Script, id string) (Result, error) // = ExecuteWith(..., ExecuteOptions{})
func ExecuteWith(ctx context.Context, s Store, engine string, scripts []Script, id string, o ExecuteOptions) (Result, error)
type RoutineStore interface { // opcional; SQLStore la implementa; si falta y hay procedurales: procedural_registry_unavailable
  ProbeRoutines(ctx context.Context, refs []RoutineRef) (map[string]RoutineProbe, error)
  EnsureRoutineRegistry(ctx context.Context) error
  BeginRoutine(ctx context.Context) (RoutineTransaction, error)
  ListBackups(ctx context.Context, limit, offset int) ([]BackupSummary, bool, error)
  GetBackup(ctx context.Context, id string) (Backup, error)
}
type RoutineTransaction interface {
  Transaction
  Probe(ctx context.Context, ref RoutineRef) (RoutineProbe, error)
  SaveBackup(ctx context.Context, b Backup) error
  LoadBackup(ctx context.Context, id string) (Backup, error)
  ExecDDL(ctx context.Context, ddl string, s SessionSettings) error
  VerifyPost(ctx context.Context, ref RoutineRef, want PostCondition) error
  Register(ctx context.Context, e RegistryEvent) error
}
func ErrorCodes() []string // fuente de testdata/error-codes.json
```
`Store` y `Transaction` no cambian: los fakes y tests actuales siguen compilando (HU12).

### 5.2 CLI (stdin JSON)
- `migration-plan` / `migration-execute`: payload actual + `proceduralEnabled: bool` + (execute) `acknowledgements`, `osUser` + `scripts[].routine`.
- Nuevos: `migration-describe` (sin conexión: `{scripts}` -> `[{version, checksum, kind, routine, code?}]`), `routine-backups-list` (`{connectionString, limit, offset, schema?, name?}`), `routine-backup-get` (`{connectionString, backupId}`; definición ≤ 2 MiB, dentro del límite de 4 MiB de `GoCoreProxy`). `GoCoreProxy.RunAsync` amplía su lista blanca a estos 3 comandos.

### 5.3 Endpoints `apps/api` (todos bajo `api/projects/{projectId}/script-migrations`, filtro de acceso local actual)

**Script (request de plan/execute)**:
```json
{ "$schema": "http://json-schema.org/draft-07/schema#", "title": "MigrationScript", "type": "object",
  "required": ["version", "name"], "additionalProperties": false,
  "properties": {
    "version": { "type": "string", "pattern": "^[1-9][0-9]{0,14}$" },
    "name": { "type": "string", "minLength": 1, "maxLength": 160 },
    "sql": { "type": "string", "maxLength": 262144 },
    "routine": { "type": "object", "required": ["format", "action"],
      "properties": { "format": { "const": "agendydb.routine/v1" }, "action": { "enum": ["define", "drop", "restore"] } } } },
  "oneOf": [ { "required": ["sql"] }, { "required": ["routine"] } ] }
```
La validación de la API exige `sql` no vacío **o** `routine` presente (no los dos vacíos). Mantiene 256 KiB por script (bytes UTF-8 de `sql` + JSON de `routine`) y 2 MiB por lote. El contenido de `routine` lo valida el core.

**`POST plan`**: request `{ connectionRole, scripts[] }` (la API añade `proceduralEnabled` desde el proyecto). Response 200:
```json
{ "connection": {"id":"...","role":"Target","engine":"SqlServer","label":"..."},
  "trackingExists": true, "canExecute": true,
  "requiresProceduralAck": true, "requiresRestoreAck": false,
  "adoptions": ["dbo.usp_legacy"],
  "items": [ { "version": "20", "name": "adopt legacy", "checksum": "<64 hex>", "status": "pending",
    "kind": "procedural", "routine": { "schema": "dbo", "name": "usp_legacy", "identityArgs": null },
    "operation": "alter", "adoption": true, "warnings": ["execute_as"], "generatorVersion": "0.4.0",
    "errorCode": null, "diagnostic": null } ] }
```
`operation`: `create | alter | replace | drop | restore | noop | unknown`.

**`POST execute`**: request
```json
{ "title": "MigrationExecuteRequest", "type": "object", "required": ["connectionRole", "confirmed", "scripts"],
  "properties": {
    "connectionRole": { "enum": ["Source", "Target"] }, "confirmed": { "const": true },
    "scripts": { "type": "array", "minItems": 1, "maxItems": 50 },
    "acknowledgements": { "type": "object", "additionalProperties": false, "properties": {
      "procedural": { "type": "boolean" },
      "adoption": { "type": "object", "properties": { "confirmed": { "type": "boolean" },
        "routines": { "type": "array", "maxItems": 50, "items": { "type": "string", "maxLength": 1200 } } } },
      "restore": { "type": "boolean" } } } } }
```
Response 200 = resultado actual + campos por ítem del plan, con `operation` **ejecutada** y `backupId` si hubo copia o restauración.

**`GET settings`** -> 200 `{ "proceduralScriptsEnabled": false, "changedAt": null, "changedBy": null }`.
**`PUT settings`**: request `{ "proceduralScriptsEnabled": true, "confirmed": true }` -> 200 (mismo cuerpo que GET); sin `confirmed`: 400 `confirmation_required`.
**`GET routine-backups?connectionRole=Target&limit=50&offset=0[&schema=&name=]`** -> 200 `{ "items": [ { "backupId", "schema", "name", "identityArgs", "capturedAt", "capturedBy", "reason", "version", "origin", "restorable", "warnings", "definitionBytes", "integrity": "verified|unverified" } ], "hasMore": false }`.
**`GET routine-backups/{backupId}?connectionRole=Target`** -> 200 resumen + `definition` (texto íntegro) + `definitionSha256`; 404 `procedural_backup_not_found`.

**Error (todas las rutas)**, ProblemDetails actual:
```json
{ "status": 400, "title": "El lote modifica o elimina rutinas existentes no gestionadas por AgendyDB; confirme la adopción.", "code": "procedural_adoption_unconfirmed" }
```

### 5.4 Códigos de error (lista completa y mapeo sin degradación)
`MigrationErrors` pasa a un diccionario cerrado `código -> mensaje` generado a partir de `packages/core/migrations/testdata/error-codes.json`, que comparten los tests Go, .NET y web. Se mantienen los alias actuales (`commit_unknown`/`rollback_unknown` -> `execution_unknown`, `script_failed` -> `execution_failed`, `invalid_*` -> `invalid_request`). **Un código desconocido se convierte en `core_code_unknown` (HTTP 502) y se registra en el log (solo el código), nunca en `connection_unavailable`.**

| Código | Nivel | HTTP (si es de lote) | Mensaje (es) |
|---|---|---|---|
| procedural_disabled | ítem invalid | - | Los scripts procedurales no están habilitados en este proyecto. |
| procedural_origin_invalid | ítem invalid | - | El procedimiento debe proceder del generador de AgendyDB sin modificaciones. |
| invalid_definition | ítem invalid | - | La definición del procedimiento no es válida. |
| procedural_engine_mismatch | ítem invalid | - | El procedimiento está generado para otro motor. |
| procedural_forbidden_construct | ítem invalid | - | El cuerpo contiene construcciones no permitidas por la política (transacciones, SQL dinámico o llamadas, DDL, DELETE/MERGE, accesos externos o SchemaVersions). |
| procedural_mixed_script | ítem invalid | - | Un script procedural solo puede afectar a una rutina y no puede mezclarse con otro DDL. |
| procedural_signature_change | ítem invalid/failed | - | Ya existe una función con ese nombre y otra firma; elimínela en una versión y créela en otra. |
| procedural_adoption_unconfirmed | lote o ítem failed | 400 | El lote modifica o elimina rutinas existentes no gestionadas por AgendyDB; confirme la adopción. |
| procedural_object_type_conflict | ítem invalid/failed | - | Ya existe otro tipo de objeto con ese esquema y nombre. |
| procedural_schema_not_found | ítem invalid/failed | - | El esquema de la rutina no existe en la base. |
| procedural_routine_not_found | ítem invalid/failed | - | La rutina que se quiere eliminar no existe; use la forma condicional si procede. |
| procedural_ambiguous_routine | ítem invalid/failed | - | Hay varias funciones con ese nombre; indique la firma a eliminar. |
| procedural_permission_denied | ítem invalid/failed | - | La conexión no tiene permisos para crear, modificar o eliminar esta rutina. |
| procedural_backup_unavailable | ítem invalid/failed | - | No se puede guardar una copia de la definición actual (cifrada, sin permiso de lectura o demasiado grande). |
| procedural_backup_not_found | ítem invalid/failed | 404 (endpoint de consulta) | La copia indicada no existe en esta base. |
| procedural_backup_integrity | ítem failed | - | La copia no supera la verificación de integridad. |
| procedural_backup_not_restorable | ítem invalid | - | Esta copia solo se puede consultar; no se puede restaurar automáticamente. |
| procedural_concurrent_change | ítem failed | - | La rutina cambió durante la ejecución; se revirtió el script. |
| procedural_registry_incompatible | lote | 409 | El registro de rutinas de AgendyDB en esta base no tiene una estructura compatible. |
| procedural_registry_unavailable | lote | 503 | No se pudo crear o escribir el registro de rutinas de AgendyDB en esta base. |
| core_code_unknown | lote | 502 | El motor devolvió un código no reconocido; actualice la aplicación. |
| payload_too_large, confirmation_required, unsupported_sql, checksum_conflict, out_of_order, execution_failed, execution_unknown, invalid_request, timeout, execution_busy, tracking_incompatible, history_unavailable, local_access_required, project_not_found, connection_not_found, connection_unavailable | actuales | actuales | actuales |

`procedural_unmanaged_routine` no existe en ninguna lista (test que busca el literal, HU10).

### 5.5 Esquema SQLite (API)
- `Projects.ProceduralScriptsEnabled INTEGER NOT NULL DEFAULT 0`.
- `ProjectSettingChanges(Id TEXT PK, ProjectId TEXT NOT NULL, Setting TEXT NOT NULL, OldValue TEXT NOT NULL, NewValue TEXT NOT NULL, OsUser TEXT NOT NULL, ChangedAt TEXT NOT NULL)`.
- `ScriptExecutionAttempts` + columnas de 2.14 (nulables; `Kind` con DEFAULT `'sql'`).
- Migración idempotente **por columna** consultando `pragma_table_info`. [Seguro] El patrón actual (`try { ALTER; ALTER } catch {}` en `DatabaseInitializer`) se salta la segunda columna si la primera ya existe; no reutilizarlo.

---

## 6. Seguridad y gobernanza
- **Autenticación/autorización**: sin cambios de modelo. Todas las rutas nuevas heredan el filtro `IsAllowed` (loopback + origen permitido), incluidos `PUT settings` (HU1, P6) y la consulta de copias (HU14 "desde la aplicación local").
- **Validación de entrada**: sobre JSON estricto (`DisallowUnknownFields`, límites de tamaño, UTF-8 válido), nombres por regex del generador, `identityArgs` y `backupId` (UUID) solo como parámetros o comparaciones, nunca concatenados. Todas las sondas y escrituras de control van parametrizadas (`@p1`/`$1`). El `DROP` de PG lo arma el servidor con `format('%I')`.
- **Inyección por fragmentos**: R1-R9 por fragmento, lexer cerrado ante dudas, sin cadenas ni comentarios abiertos entre fragmentos; nombres de las tablas de control protegidos por prefijo.
- **Restauración**: solo texto capturado por AgendyDB, hash verificado (base + historial local), una sentencia (PG), cabecera reescrita por AgendyDB (nunca `CREATE OR ALTER`), opt-in y reconocimiento explícito. Es la excepción a P1/R1-R7 que la spec acepta (HU14).
- **Secretos**: ninguna cadena de conexión ni texto de error del proveedor en respuestas, historial, registro ni logs (regla actual). Sin secretos nuevos.
- **Gobernanza nivel 3**: mutaciones destructivas (DROP de rutinas ajenas, redefinición de ajenas, restauración) siempre detrás de opt-in del proyecto, confirmación, reconocimiento procedural y reconocimiento de adopción del lote; copia obligatoria. Coste en dinero: $0 (sin dependencias ni infraestructura nueva). **Las pruebas contra bases reales requieren autorización explícita del dueño** (CLAUDE.md del repo).

---

## 7. Plan de implementación

Orden obligatorio B1 -> B11; F1 empieza cuando B9 publique los DTO; QA al final. Cada tarea incluye sus tests y deja en verde `gofmt -l . && go vet ./... && go test -count=1 ./...` (core), `dotnet run --project tests/AgendyDB.Api.Tests -c Release` (API) y `npm run test:migrations && npm run build && npm run lint` (web).

### `backend-dev`
- [ ] **B1 Verbos del generador**: `RoutineHeaderBuilder`, `GenerateRoutineSQL`, `GeneratorVersion`, separación cabecera/cuerpo/pie. Tests: golden nuevos `ALTER PROCEDURE` (T-SQL) y `CREATE FUNCTION` sin OR REPLACE (PG); los golden actuales sin tocar; test "ninguna salida contiene `CREATE OR ALTER`" (todas las rutas y muestras); dialecto de prueba sin la interfaz devuelve error.
- [ ] **B2 Sobre y canonicalización**: `ParseRoutineChange`, `Canonical`, `Checksum`; nombre cualificado obligatorio. Tests: vectores de checksum fijos (hex), CRLF/LF iguales, campos desconocidos y datos sobrantes rechazados, mismo checksum para create/alter/adopción (RA3), checksum independiente del texto renderizado (HU7).
- [ ] **B3 Política de cuerpos**: lexer por dialecto y reglas de 2.8. Tests: corpus de rechazo con al menos un caso por regla y motor (incluidos `DELETE`/`MERGE` en `query`, `BEGIN TRAN` tras `BEGIN`, `SELECT INTO` T-SQL, `$(`, `:r`, 3 partes, alias no ASCII de SchemaVersions, cadena abierta entre fragmentos, barra invertida en PG); corpus de aceptación = todos los golden actuales; literal `'COMMIT pendiente'` aceptado; la ruta del fragmento aparece en `PolicyViolation`.
- [ ] **B4 Clasificación en el plan**: `Script.Routine`, `BuildPlanWith`, `PlanOptions`, sniffer procedural, prefijo protegido `SchemaVersions*`, `ErrorCodes()` + `testdata/error-codes.json`. Tests: toda la suite actual sin cambios de expectativas (HU12); `procedural_disabled` / pending según el opt-in (HU1); `origin_invalid` (SQL a mano, `sql`+`routine`), `mixed_script`, `engine_mismatch`, `invalid_definition`, `payload_too_large`, `unsupported_sql` por nombre protegido; "desactivar no altera lo aplicado" (`skipped`).
- [ ] **B5 Store de rutinas**: `RoutineStore`/`RoutineTransaction` en `SQLStore` para ambos motores (sondas 2.10, `EnsureRoutineRegistry` con verificación estructural, copias, upsert, `ListBackups`/`GetBackup`), consultas compatibles con SQL Server 2012 y PG 11+. Tests: unitarios de mapeo (tipos `sys.objects`, firmas PG, avisos, reescritura de cabecera para restaurar incluido `CREATE OR ALTER` original y nombre tras `sp_rename`); tests de integración con build tag `integration`, omitidos sin `AGENDY_MSSQL_TEST_DSN` / `AGENDY_PG_TEST_DSN`.
- [ ] **B6 Runner procedural**: `ExecuteWith`, comprobación previa de reconocimientos, nueva sonda en la transacción, árbol 2.2, copia, DDL en lote propio, `SET` de sesión, verificación posterior, registro, `restore`, `noop`. Tests con fakes por escenario: HU2 (create, ApplyProcedure previo -> alter sin adopción), HU3 (alter, gestionada ausente -> create, eliminada y recreada -> adopción, fallo conserva la definición, firma PG), HU4 (drop gestionada/ajena, inexistente con y sin `ifExists`, ambigua PG), HU11 (orden mixto, fallo intermedio -> `partial`), HU13 (sin reconocimiento -> lote rechazado sin ejecutar; adopción que aparece a mitad de lote -> failed y parada; versión posterior sin adopción), HU14 (copia igual a D0 con usuario y versión; sin copia no hay adopción; adopción fallida no deja copia; restaurar tras redefinir -> ALTER; restaurar tras eliminar -> CREATE; `released`), P19, P20, `concurrent_change`.
- [ ] **B7 `ApplyProcedure`**: nueva firma sobre `RoutineApplier` implementado por `migrations.SQLStore`. Tests: exige el opt-in, registra `apply_procedure`, adopta solo con reconocimiento y copia, nunca emite `CREATE OR ALTER`; adaptar `apply_test.go`.
- [ ] **B8 CLI**: payloads ampliados, `migration-describe`, `routine-backups-list`, `routine-backup-get`; códigos `migrations.Error` sin texto del proveedor. Tests de `handleMigration` (JSON de entrada y salida, límites).
- [ ] **B9 API**: SQLite (5.5), `GET/PUT settings` + auditoría, DTO (`MigrationScript.Routine` como `JsonElement?`, campos de ítem/plan, `acknowledgements`), `Validate` (`sql` o `routine`), `migration-describe` antes de `BeginAsync` (se quita el SHA-256 en C#), `CompleteAsync` con campos de auditoría, `osUser` y hash local de la copia hacia `acknowledgements.localBackupHashes`, endpoints de copias, `GoCoreProxy` (lista blanca + DTO), `MigrationErrors` cerrado + `core_code_unknown` + mapa HTTP (5.4). Tests en `tests/AgendyDB.Api.Tests`: contrato que lee `error-codes.json` (cada código tiene mensaje y no se degrada; `procedural_unmanaged_routine` ausente), código desconocido -> `core_code_unknown`, opt-in local y auditado, reconocimientos propagados, ausencia de secretos en el historial, historial de restauración con copia y usuario.
- [ ] **B10 Validación en servidor real**: script PARSEONLY de todo el DDL de control y de los golden ALTER; suite `integration` (ver 8.2). Solo con autorización del dueño.
- [ ] **B11 Documentación del core**: `packages/core/migrations/README.md` (sección procedural, sobre v1, política, registro y copias, permisos `VIEW DEFINITION`, PG 11+, "not a sandbox" se mantiene) y changelog 0.4.0 en `packages/core/README.md`.

### `frontend-dev`
- [ ] **F1 Cliente y tipos** (`scriptMigrations.ts`): tipos de 5.3, `acknowledgements`, settings, copias, mensajes de todos los códigos de lote; `validateScripts` admite `routine` (JSON válido, `format`, 256 KiB combinados). Tests en `tests/script-migrations.test.mjs` (validación, cuerpo de la petición con reconocimientos, mapeo de códigos frente a `error-codes.json`).
- [ ] **F2 Ajuste opt-in** con confirmación y última modificación. Test de navegador: desactivado por defecto; activar exige confirmación.
- [ ] **F3 Fila de script tipo rutina** (selector + área JSON + resumen de acción/rutina). Tests de validación.
- [ ] **F4 Plan y reconocimientos** (insignias, operación, adopción con texto "Este lote modifica N rutinas existentes", avisos, checkboxes que deshabilitan el botón, la edición invalida el plan). Tests: el botón queda deshabilitado sin cada reconocimiento; se envía la lista `adoptions`.
- [ ] **F5 Panel de copias** (lista, ver texto íntegro, copiar, preparar restauración con la siguiente versión libre). Tests: la fila `restore` generada es correcta.
- [ ] **F6 Historial** con rutina, operación, adopción, copia y usuario. `npm run lint` con 0 errores.

### `qa-engineer`
- [ ] **Q1** Corpus R1-R7 (100 % rechazado con el código correcto) y corpus de aceptación (100 % pending); `grep` de `CREATE OR ALTER` en salidas, envíos y restauraciones y de `procedural_unmanaged_routine` = 0.
- [ ] **Q2** Escenarios reales 9/9 por motor (sección 8.2) con evidencia en `<vault>/GeboArt.Dev/Proyectos/AgendyDB/QA/QA - Migraciones con Stored Procedures.md`.
- [ ] **Q3** Versionado: `VERSION`, README raíz (versión del proyecto + changelog) y `apps/web/package.json`/lock a **0.2.0**; core 0.4.0 en `packages/core/README.md`. Documentar en README las funciones nuevas (`GenerateRoutineSQL`, `ParseRoutineChange`, `CheckBodyPolicy`, `ApplyProcedure` nueva firma) y el flujo de UI.

---

## 8. Riesgos y consecuencias

### 8.1 Riesgos
| Riesgo | Certeza | Impacto | Mitigación |
|---|---|---|---|
| DDL ajeno simultáneo entre la sonda/copia y el `ALTER` deja una copia de la penúltima definición | [Probable] ventana mínima | Medio | Verificación posterior de `object_id`/`oid`; documentado; recomendar ventana de mantenimiento al adoptar |
| Falta de `VIEW DEFINITION`: el objeto no es visible, el runner decide CREATE y falla | [Seguro] mecanismo | Bajo (fallo seguro con ROLLBACK) | README de permisos; `procedural_permission_denied` en el plan cuando sea detectable |
| `ALTER`/`CREATE OR REPLACE` de una rutina ajena pierde `EXECUTE AS`, firmas, `SECURITY DEFINER`, `SET` de la función | [Seguro] | Alto funcional | Avisos visibles en el plan y en la copia; reconocimiento de adopción; restauración |
| La rutina restaurada tras un DROP no recupera GRANTs | [Seguro] | Medio | Documentado; gestión de permisos fuera de alcance (la spec solo exige conservarlos al redefinir/adoptar/restaurar una rutina existente) |
| Copias sin purga: crecimiento de `SchemaVersionsRoutineBackups` | [Probable] bajo volumen | Bajo | Límite de 2 MiB por copia; política de retención en una iteración futura (A13) |
| Falsos rechazos de la política (palabras clave sin comillas, 3 partes, barra invertida PG) | [Probable] | Bajo | Mensaje con la regla y la ruta del fragmento; citar identificadores |
| Prefijo `SchemaVersions*` rechaza identificadores de usuario que empiecen así | [Probable] raro | Bajo | Aprobación A5; nota en el changelog |
| El SQL de control usa algo posterior a 2012 sin darse cuenta | [Probable] | Alto en clientes 2012-2014 | Revisión explícita en B5; PARSEONLY; compatibilidad 110 si se puede emular en local |
| `prokind` exige PG 11+ | [Seguro] | Bajo | Documentado; PG < 11 da `procedural_registry_unavailable` |
| La ruta heredada `create-sp` / `POST stored-procedures` sigue creando rutinas fuera del registro (también SQL libre `CUSTOM`) | [Seguro] | Medio | Quedan como ajenas (adopción con copia); proponer su retirada en otra iteración (A7) |
| La CLI se invoca un proceso más por ejecución (`migration-describe`) | [Seguro] | Bajo | Coste de decenas de ms [Probable] |
| Sin UX formal para la UI nueva | [Seguro] | Medio | Pasada de `ux-designer` antes de F2-F5 |
| Forma canónica v1 congelada; un error en ella es permanente | [Seguro] | Alto | Vectores fijos en B2 y revisión específica del reviewer |
| Ventana sin rutina al cambiar firma en PG (L1) | [Seguro] | Medio | Sin cambios respecto a la spec; HU5 en la siguiente iteración |

### 8.2 Validación obligatoria en servidor real (no la cubren los fakes)
Escenarios de la spec (9/9 por motor): crear, redefinir, eliminar, fallo que conserva la definición previa, adoptar rutina ajena, eliminar rutina ajena, restaurar copia, permisos conservados (SQL Server) / cambio de firma rechazado (PG), conflicto de tipo de objeto (SQL Server) / sobrecarga coincidente (PG).
- **SQL Server local `GeboArtDev`**: (V1) `SET PARSEONLY ON` de: golden `ALTER PROCEDURE`, DDL de las tablas de control, sondas, `DROP PROCEDURE` y cabeceras de restauración. Solo sintaxis; no ejecuta nada. (V2) Consulta de solo lectura `SERVERPROPERTY('ProductVersion')` y `compatibility_level` para confirmar la causa del veto a `CREATE OR ALTER`. (V3) **Con autorización del dueño, en una base desechable**: los 9 escenarios, más ROLLBACK de `ALTER` que restaura la definición, `object_id` estable, applock exclusivo y visibilidad sin `VIEW DEFINITION`.
- **PostgreSQL `agendy_test`** vía `AGENDY_PG_TEST_DSN` (**pendiente de que el dueño la configure**): los 9 escenarios, más ACL conservada con `CREATE OR REPLACE`, drop ambiguo, restauración con `pg_get_functiondef` y primera validación real del PL/pgSQL generado.
- Hasta completar V3 y PG, las afirmaciones [Probable] de 2.12 siguen sin verificar y QA no puede marcar los 9/9 escenarios reales.

### 8.3 Consecuencias
- Positivas: rutinas versionadas con checksum estable entre bases, adopción reversible con copia consultable y restaurable, registro compartido entre instalaciones, cero regresión en SQL y en los golden, errores sin degradar y con lista contractual.
- Negativas: dos tablas nuevas en las bases que usen la feature, una superficie de catálogo específica por motor que hay que mantener, una política léxica con falsos rechazos conocidos, la firma de `ApplyProcedure` cambia y la restauración es una excepción controlada a P1.

---

## 9. Decisiones que requieren aprobación explícita del dueño
- **A1** Restaurar (HU14) se implementa como una versión del runner (`action: "restore"`), no como un endpoint directo, con el checksum propio de cada base.
- **A2** Ampliar la política más allá de R1-R9: `SET` de sesión, `RESET`/`set_config`, comandos administrativos (DBCC, KILL, SHUTDOWN, RECONFIGURE, BACKUP, RESTORE, CHECKPOINT, USE, VACUUM), funciones que ejecutan SQL en texto (`query_to_xml`...), `SELECT ... INTO` en T-SQL, barra invertida en literales PG, identificadores no ASCII en T-SQL.
- **A3** Una rutina gestionada cuyo `object_id`/`oid` cambió (recreada fuera de AgendyDB) se trata como ajena (adopción + copia).
- **A4** Nombre con esquema obligatorio en scripts procedurales y en `ApplyProcedure`.
- **A5** Nombres `SchemaVersionsRoutines` / `SchemaVersionsRoutineBackups` y protección por prefijo `SchemaVersions*`.
- **A6** `GenerateSQL` conserva su salida (sin cambios golden); el verbo va en la API nueva.
- **A7** `ApplyProcedure` cambia de firma y no se expone en CLI/API/UI; la ruta heredada `create-sp` queda fuera del registro (propuesta de retirada futura).
- **A8** Copia de 2 MiB como máximo; una rutina cifrada o ilegible no se puede adoptar.
- **A9** El reconocimiento único por lote (P15) va acompañado de la lista de rutinas mostrada; si bajo lock aparecen adopciones que no estaban en ella, se rechaza.
- **A10** Lista de códigos nuevos de 5.4 (amplía los 8 de la spec, uno por causa) y `core_code_unknown`.
- **A11** La UI acepta el sobre JSON pegado (no hay editor de AST en esta iteración).
- **A12** El registro de gestión en la base no guarda el usuario del SO (sí la copia, `CapturedBy`, por HU14).
- **A13** Respuesta propuesta a P21: las copias se guardan en la propia base (junto al registro), con retención indefinida y sin purga en esta iteración. Tras restaurar, la rutina vuelve a ser ajena (`released`). La restauración exige el opt-in procedural del proyecto.
