---
tags: [AgendyDB, adr]
tipo: adr
proyecto: AgendyDB
numero: "002"
estado: PROPUESTO - APROBADO PARCIALMENTE (pendientes D-4, D-15 y D-16)
fecha: 2026-11-19
revision: 2 (2026-11-19, decisiones del dueño + P3 revisada)
versiones: "proyecto 0.3.0 / core 0.5.0"
depende_de: "ADR 001 - Migraciones con Stored Procedures (proyecto 0.2.0 / core 0.4.0)"
---

# ADR 002 - constructor-visual-sp-por-pasos

- **Estado**: PROPUESTO, aprobado parcialmente por el dueño el 2026-11-19 (decisiones comunicadas por el orquestador). **Pendientes de aprobación final: D-4 (consultas en PostgreSQL, sección 2.10), D-15 (aplicar en Origen o Destino, P3 revisada, sección 2.9) y D-16 (prerrequisito ligado a D-15).** Ver la sección 9.
- **Fecha**: 2026-11-19 (revisión 2)
- **Proyecto**: [[AgendyDB]] (índice: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]])
- **Spec**: [[Proyectos/AgendyDB/Specs/Spec - constructor-visual-sp-por-pasos|Spec - constructor-visual-sp-por-pasos]] (APROBADA 2026-11-19; **requiere enmiendas por PA-1, D-4 y P3 revisada, ver la sección 10**)
- **UX**: [[Proyectos/AgendyDB/UX/UX - constructor-visual-sp-por-pasos|UX - constructor-visual-sp-por-pasos]] (P11-P13 y PA-1..PA-9 aprobados; **requiere cambios por P3 revisada, ver la sección 10**)
- **Dependencia dura**: [[Proyectos/AgendyDB/ADR/ADR 001 - Migraciones con Stored Procedures|ADR 001]] (PROPUESTO, sin implementar) y [[Proyectos/AgendyDB/Specs/Spec - Migraciones con Stored Procedures|Spec - Migraciones con Stored Procedures]]. La implementación empieza cuando 0.2.0 esté publicada (P2).
- **Antecedente**: [[Proyectos/AgendyDB/Specs/Spec - Motor SQL Stored Procedures|Spec - Motor SQL Stored Procedures]]
- **Dominio**: `packages/core` (nuevo paquete `builder` y comandos CLI), `apps/api` (nuevo `BuilderController`), `apps/web` (nueva carpeta `src/builder/`)

---

## 0. Registro de decisiones del dueño (2026-11-19)
| Decisión | Estado | Efecto en este ADR |
|---|---|---|
| D-1, D-2, D-3, D-8, D-9, D-11 | Sin objeción registrada; se mantienen | D-3 y D-9 se ajustan a la conexión elegida (2.9) |
| D-5, D-6, D-7, D-10, D-12, D-13, D-14 | **APROBADAS** | Sin cambios |
| PA-1 | **APROBADA: 4 opciones de tipo** | 2.8: NUMBER se oculta al crear; enmienda de HU1 (sección 10) |
| P11, P12, P13, PA-2..PA-9 | **APROBADAS** | Sin cambios |
| D-4 (PG sin "Consultar datos") | **NO APROBADA** | Se sustituye por el análisis de opciones de 2.10; **PENDIENTE** con recomendación |
| P3 ("siempre Target") | **REVOCADA por el dueño**: el usuario elige Origen o Destino | Nueva D-15 (2.9), **PENDIENTE** de aprobación final con este análisis |
| PA-10 | **RETIRADA** (resuelta por la P3 revisada) | 2.9.6 |

Nota: el orquestador transmitió el cambio como "P3/P10". Se interpreta como P3 (conexión) y PA-10 (Origen/Destino en las subpestañas). P10 (versión 0.3.0) no cambia.

---

## 1. Contexto y diagnóstico

### 1.1 Grounding en memoria (paso 0)
- `Aprendizajes/Hipotesis-Validadas.md` contiene solo **HV-FE-001** (primitivas web Baseline nativas). Se aplica en la sección 3. Ningún aprendizaje invalida las alternativas evaluadas.
- [Seguro] Se heredan sin cambios el veto a `CREATE OR ALTER` (Spec Migraciones P2) y la compatibilidad con SQL Server 2012 (ADR 001, 1.1).

### 1.2 Hechos del código (verificados en solo lectura)
- [Seguro] `core.StoredProcedureAST` (`packages/core/ast.go`) admite 5 tipos de paso y 5 tipos de dato. Los fragmentos `expression`, `query`, `set`, `where` y `values[i]` son SQL nativo que el motor no sanea (`generate.go:113-114`). El motor solo rechaza fragmentos con `$$`, NUL, solo espacios o de más de 1 MiB (`generate.go:213-225`).
- [Seguro] Nombres en el motor: `^[A-Za-z_][A-Za-z0-9_]*$`, máximo 63 caracteres por parte y 2 partes en rutina y tabla (`generate.go:22-35`). Parámetros y variables comparten un espacio de nombres sin distinguir mayúsculas (`generate.go:145-160`).
- [Seguro] Límites del motor: 64 niveles y 10 000 pasos (`generate.go:15-16`). Los de la spec (100 pasos y 5 niveles) se aplican antes.
- [Seguro] **NUMBER ≡ INT**: `sqlserver.go:15` lo traduce a `INT` y `postgres.go:56` a `INTEGER`.
- [Seguro] **Discrepancia de `ApplyProcedure`** (`apply.go:14-23`): ejecuta `GenerateSQL` tal cual. En SQL Server emite `CREATE PROCEDURE` (`sqlserver.go:49`) y falla si la rutina existe. En PostgreSQL emite `CREATE OR REPLACE FUNCTION` (`postgres.go:77`) y sustituye sin aviso. Solo la usan los tests. ADR 001 (2.5, 2.13, B1, B7) la sustituye.
- [Seguro] **PostgreSQL y "Consultar datos"**: `QUERY_SELECT` sin variable se renderiza como `PERFORM ... FROM` (`postgres.go:171-172`), que descarta las filas. La cabecera solo produce `RETURNS void` o parámetros OUT (`postgres.go:77-81`). Con variable se renderiza `SELECT col INTO var FROM ...` (`postgres.go:169-170`), que exige exactamente un campo (`generate.go:269-271`).
- [Seguro] Ramas vacías: T-SQL emite `SET NOCOUNT ON;` (`sqlserver.go:79-81`) y PG emite `NULL;` (`postgres.go:130-132`).
- [Seguro] CLI (`cmd/cli/main.go`): no expone el motor AST. `create-sp` (CRUD y Raw) arma T-SQL a mano y lo ejecuta contra **Source** (`ProjectController.cs:604`). `extract-schema` no marca las columnas calculadas (`domain/schema.go:4-12`).
- [Seguro] **Las tablas de control `SchemaVersions*` no se excluyen del diff**: la extracción de esquema solo filtra `is_ms_shipped` (SQL Server) y esquemas de sistema (PG) (`connectors/sqlserver/sqlserver_connector.go:104`, `connectors/postgres/postgres_connector.go:51,136`). Solo `packages/core/migrations` conoce el nombre `SchemaVersions`. Esto pesa en D-15 (2.9.4).
- [Seguro] `GoCoreProxy.RunAsync` tiene lista blanca, límite de 4 MiB, timeout y códigos cerrados. `ExecuteCommandAsync` (la ruta heredada) no tiene límites y sus llamadores devuelven `ex.Message` (`ProjectController.cs:432,482`). Esta feature no la usa.
- [Seguro] `ScriptMigrationsController.IsAllowed` restringe el acceso a loopback y a orígenes permitidos. `ProjectController.RoleMatches` (líneas 937-943) normaliza `Origen/Source` y `Destino/Target`.
- [Seguro] La web importa `.ts` directamente desde `node --test` y tiene pruebas de navegador con Puppeteer. Los módulos puros nuevos deben usar TypeScript borrable.

### 1.3 Historias cubiertas
HU1-HU18 de la spec. HU9, HU12 y HU13 dependen de ADR 001 implementado (fase 0). HU1, HU5, HU9 y HU15 cambian por PA-1, D-4 y P3 revisada (sección 10).

---

## 2. Decisión arquitectónica

### 2.1 Resumen
1. **Definición guiada sin SQL (`agendydb.builder/v1`)**: es el único formato que viaja entre web, API y core. Es independiente de la conexión: la misma definición puede aplicarse en Origen o en Destino.
2. **Compilador en Go (`packages/core/builder`)**: genera el AST y todos los fragmentos con reglas cerradas. La API lo invoca por CLI.
3. **Vista previa = `GenerateRoutineSQL(ast, "create")`** (ADR 001, B1), nunca `GenerateSQL`.
4. **Aplicar = `core.ApplyProcedure` nueva (ADR 001, B7) contra la conexión que el usuario elige explícitamente (Origen o Destino, D-15)**. Antes se hace una comprobación de solo lectura sobre esa conexión, que devuelve un `checkToken` ligado a la definición y a la conexión.
5. **Política R1-R7 sobre el AST compilado** (P4).
6. **Frases en lenguaje llano en la web** (`explain()`).
7. **Persistencia en el SQLite local** con la conexión preferida y las instantáneas aplicadas por conexión.
8. **Esquema de solo lectura de la conexión elegida** para el selector de tablas y columnas.

### 2.2 Componentes

```mermaid
flowchart LR
  subgraph web["apps/web/src/builder"]
    UI["Componentes UX\n(lista, editor, selector de conexión,\nvista previa, diálogo)"]
    RED["reducer.ts"]
    EXP["explain.ts"]
    CLI_W["api.ts + catalog.ts"]
  end
  subgraph api["apps/api"]
    BC["BuilderController\n(filtro IsAllowed)"]
    BS["BuilderService\n(resuelve Source|Target)"]
    REPO["BuilderDefinitions +\nBuilderAppliedSnapshots (SQLite)"]
    AUD["ScriptExecutionAttempts"]
    GP["GoCoreProxy.RunBuilderAsync"]
  end
  subgraph core["packages/core"]
    CMD["cmd/cli builder-*"]
    BLD["builder"]
    GEN["GenerateRoutineSQL"]
    POL["CheckBodyPolicy"]
    APP["ApplyProcedure"]
    MIG["migrations.SQLStore"]
  end
  SRC[("Base Origen")]
  TGT[("Base Destino")]
  UI --> RED --> CLI_W --> BC --> BS
  UI --> EXP
  BS --> REPO
  BS --> AUD
  BS --> GP --> CMD --> BLD
  BLD --> GEN
  BLD --> POL
  BLD --> APP --> MIG
  MIG -- "conexión elegida" --> SRC
  MIG -- "conexión elegida" --> TGT
```

### 2.3 Secuencia: vista previa, comprobación y aplicación

```mermaid
sequenceDiagram
  participant W as Web
  participant A as API
  participant C as CLI Go
  participant D as Base elegida (Origen o Destino)
  W->>A: GET builder/connections
  A-->>W: Origen y Destino: label, base, motor, compatible con la definición
  W->>A: POST builder/preview {definition, connectionRole, catalog}
  A->>C: builder-compile (sin cadena de conexión)
  C-->>A: {valid, sql, issues, definitionHash}
  A-->>W: 200 (no contacta ninguna base)
  W->>A: POST builder/apply-check {definition, connectionRole}
  A->>A: resolver la conexión del rol (RoleMatches), motor, opción procedural
  A->>C: builder-apply-check
  C->>D: catálogo de las tablas usadas + ProbeRoutines (solo lectura)
  C-->>A: {state, operation, adoption, checkToken}
  A-->>W: 200 -> diálogo con conexión, rol y estado
  W->>A: POST builder/apply {definition, connectionRole, checkToken, confirmed, acknowledgements.connection}
  A->>A: validar rol, confirmación y reconocimiento de conexión (400/422 sin contactar)
  A->>C: builder-apply (connectionId, rol, osUser, executionId)
  C->>C: recalcular el token (409 builder_connection_changed / builder_definition_changed)
  C->>D: catálogo en vivo + ApplyProcedure (applock, sonda, copia, DDL, registro)
  C-->>A: ApplyOutcome
  A->>A: auditoría (ConnectionRole) + instantánea aplicada
  A-->>W: 200 {status, operation, adoption, backupId, connection}
```

### 2.4 Reglas de compilación (definición guiada a fragmentos)
| Elemento | SQL Server | PostgreSQL |
|---|---|---|
| Rutina | `schema.name` siempre cualificado (ADR 001, A4); esquema por defecto `dbo` (P13) | ídem; `public` |
| Dato o valor intermedio | `SQLDialect.FormatVarName(name)` → `@name` | `FormatVarName(name)` |
| Tabla y columna en fragmentos | Siempre delimitadas: `[schema].[tabla]`, `[col]` | Siempre delimitadas: `"schema"."tabla"`, `"col"` |
| Literal Texto | `N'...'` con `'` duplicada | `'...'` con `'` duplicada; `\` → `' \|\| chr(92) \|\| '` |
| Literal que contiene `$$` | Concatenación `N'a$' + N'$b'` | `'a$' \|\| '$b'` |
| Número entero (INT y NUMBER) | `^-?[0-9]{1,10}$`, rango int32 | ídem |
| Número con decimales | `^-?[0-9]{1,14}([.,][0-9]{1,4})?$`, coma → punto (PA-2) | ídem |
| Sí/No | `1` / `0` | `TRUE` / `FALSE` |
| Restricciones de literal | Máximo 4000 caracteres; sin caracteres de control (E-31/E-32) | ídem |
| Comparación | 1 comparación sin paréntesis; 2 o más: `(c1) AND (c2)` u `OR`; `IS NULL` / `IS NOT NULL` | ídem |
| Aritmética | `(a + b)`, `-`, `*`; división `CAST(a AS DECIMAL(18,4)) / NULLIF(CAST(b AS DECIMAL(18,4)), 0)` (D-6) | `NUMERIC(18,4)` |
| Resumen de tabla | `SELECT SUM([c]) FROM [s].[t] [WHERE ...]`, `COUNT(*)`, `AVG(CAST(..))`, `MIN`, `MAX` | ídem |
| Guardar fila | `QUERY_INSERT` | ídem |
| Modificar filas | `QUERY_UPDATE` con `set` y `where` compilados | ídem |
| Consultar datos (devolver filas) | `QUERY_SELECT` con `fields` explícitos + `where` | **PENDIENTE D-4** (2.10) |
| Leer un dato de una fila (fuente `lookup`, si se aprueba D-4(a)) | `SET @v = (SELECT [col] FROM [s].[t] WHERE [pk] = op ...);` | `v := (SELECT "col" FROM "s"."t" WHERE "pk" = op ...);` |

- Tipos: familias entero (INT, NUMBER), decimal, texto y sí/no. Se permite ensanchar de entero a decimal. Los operadores de orden y la aritmética solo valen con números, y la división exige un destino decimal.
- Tipo llano de columna: Texto, Número entero (`bigint` con W-04), Número con decimales, Sí/No. Cualquier otro tipo se puede leer pero no rellenar (PA-4, E-34).
- E-19 (PG): un dato o valor no puede llamarse como una columna de las tablas referenciadas (D-7, aprobada).
- Las columnas de identidad o calculadas, las que tienen un nombre fuera de la regex y las que empiezan por `SchemaVersions` no se pueden rellenar (E-34).

### 2.5 Límites (P8)
| Límite | Valor | Código |
|---|---|---|
| Pasos totales | 100 | E-28 |
| Decisiones anidadas | 5 | E-29 |
| Datos de entrada y salida / valores intermedios | 50 / 50 | E-28 |
| Comparaciones por condición | 10 | E-38 |
| Columnas por paso | 100 | E-23 |
| Nombres | `^[A-Za-z][A-Za-z0-9_]{0,62}$` (D-14) | E-02/E-03 |
| Literal / fragmento libre | 4000 caracteres / 8 KiB | E-32 |
| JSON de la definición | 512 KiB | E-64 |
Fuente única: `packages/core/builder/limits.json`, publicada en `GET builder/connections` (`limits`) y comparada con las constantes de la web mediante una prueba.

### 2.6 Respuesta a los supuestos P4-P8
| Supuesto | Resolución |
|---|---|
| **P4** | Confirmado: `CheckBodyPolicy` sobre el AST compilado en la vista previa, la comprobación y la aplicación. Los literales no se rechazan (R9). |
| **P5** | Confirmado sin exigencia nueva para el usuario: filtro `IsAllowed` en todas las rutas `builder/*` (anti-CSRF), **para las dos conexiones**. |
| **P6** | Confirmado: SQLite local (5.6), más la conexión preferida y las instantáneas aplicadas por conexión. |
| **P7** | Confirmado y **ampliado por D-15**: selector con el esquema **de la conexión elegida** (Origen o Destino), solo `SELECT` de catálogo. |
| **P8** | Confirmado: 100 pasos y 5 niveles. |

### 2.7 Tratamiento de la discrepancia de `ApplyProcedure`
- El constructor nunca invoca la `ApplyProcedure` actual ni `GenerateSQL`.
- Con `GenerateRoutineSQL` y la `ApplyProcedure` nueva (fase 0): en SQL Server, `CREATE PROCEDURE` si no existe y `ALTER PROCEDURE` si está gestionada o adoptada. En PG, `CREATE FUNCTION` si no existe y `CREATE OR REPLACE FUNCTION` solo después de la sonda, el registro y, si hay adopción, el reconocimiento y la copia. Nunca `CREATE OR ALTER`.
- El comportamiento es idéntico en Origen y en Destino: el registro de rutinas y las copias viven en **cada base** (ADR 001, P16), por lo que el estado gestionada o ajena se evalúa por conexión.
- D-3: `ApplyProcedure` se expone solo a través de `builder-apply`, ahora contra el rol elegido (sustituye ADR 001 A7 para el origen constructor).

### 2.8 NUMBER ≡ INT (PA-1 aprobada: 4 opciones)
- El selector de tipo muestra 4 opciones: Texto, Número entero (`INT`), Número con decimales (`DECIMAL`), Sí/No (`BOOLEAN`). La web nunca crea `NUMBER`.
- El contrato y el core siguen aceptando `NUMBER` (importación, definiciones antiguas). Se muestra como "Número entero" y se conserva tal cual, sin convertirlo a `INT`. El SQL es idéntico, pero convertirlo cambiaría la huella y el checksum canónico de ADR 001.
- El core no cambia. Requiere enmendar HU1 (sección 10).

### 2.9 D-15: aplicar en Origen o Destino (P3 revisada) — PENDIENTE de aprobación final

#### 2.9.1 Modelo
- El rol de conexión (`Source` | `Target`, alias `Origen` | `Destino`, normalizado con `RoleMatches`) es un **parámetro explícito** de las operaciones que leen o escriben en una base: estado, tablas, columnas, comprobación y aplicación. Nunca lo deduce el servidor y no hay valor por defecto en la API.
- La definición no guarda el rol: la misma definición puede aplicarse en las dos bases. El registro SQLite guarda `PreferredRole` (última elección del usuario) solo para preseleccionar en la web.
- El motor está fijado en la definición (`engine`). Si Origen y Destino usan motores distintos, la conexión incompatible se muestra deshabilitada con el motivo W-10, y la API la rechaza con `procedural_engine_mismatch` (E-44) sin contactar ninguna base.

#### 2.9.2 Impacto en contratos (detalle en 5.3 y 5.4)
- `GET /target` pasa a `GET /connections`, que devuelve las dos conexiones (configurada, etiqueta, base, motor, compatible con el motor de la definición).
- `/target/status|tables|columns` pasan a `/connections/{role}/status|tables|columns`. Un `role` fuera de `Source|Target|Origen|Destino` da 400 `builder_connection_invalid` (E-65).
- `POST /preview` recibe `connectionRole` (opcional) solo para comprobar la compatibilidad de motor y el catálogo enviado. **Sigue sin contactar ninguna base.**
- `POST /apply-check` exige `connectionRole` y devuelve `checkToken`.
- `POST /apply` exige `connectionRole`, `checkToken` y `acknowledgements.connection = {role, confirmed: true}` con el mismo rol que `connectionRole`.
- **Huella ligada a la conexión (sustituye a `definitionHash` como vínculo de D-9)**: `checkToken = hex(SHA-256("agendydb.builder.check/v1\n" + definitionHash + "\n" + connectionId + "\n" + role))`, calculado por el core. En `apply` se recalcula con la definición recibida y la conexión que el servidor resuelve **en ese momento**. Si cambia la definición: 409 `builder_definition_changed` (E-49). Si cambia la conexión o el rol: 409 `builder_connection_changed` (E-67). Esto cubre el intercambio atómico Origen↔Destino de [[Proyectos/AgendyDB/Fixes/Fix - Swap Conexiones|Fix - Swap Conexiones]]: tras un intercambio, el `connectionId` del rol cambia y el token deja de valer.
- El reconocimiento de adopción sigue ligado a la rutina (`schema.name[(identityArgs)]`) y, ahora, también a la conexión, porque el token lo encapsula.
- Auditoría: `ScriptExecutionAttempts.ConnectionRole` y `ConnectionId` (columnas que ya existen) registran el rol real. La concurrencia es por proyecto y conexión (semáforo y applock de la base).

#### 2.9.3 Selector de tablas y columnas
- El catálogo se lee de la conexión elegida. Al cambiar de conexión en el editor, la web vacía su caché de catálogo, recarga las tablas usadas y vuelve a pedir la vista previa. Las tablas o columnas que no existen en la nueva base dan E-26/E-27 en sus pasos, y "Aplicar" queda deshabilitada (HU15 "objeto desaparecido", ahora por conexión).
- El rótulo del selector cambia de "Tablas de la base destino" a "Tablas de la base {Origen|Destino}".

#### 2.9.4 Riesgos de aplicar en Origen y mitigaciones
| Riesgo | Certeza | Mitigación |
|---|---|---|
| Aplicar por error en la base equivocada (el rol es una elección nueva) | [Probable] | No hay preselección en el diálogo si el rol difiere de `PreferredRole`. El bloque fijo muestra rol, etiqueta, base y motor. Hay una casilla obligatoria "Entiendo que se aplicará en {Origen\|Destino} («label» · base «db»)", y el botón principal lleva el rol en el verbo ("Crear en Origen"). El servidor exige `acknowledgements.connection.role` igual al rol aplicado. |
| Una rutina creada en Origen aparece en la siguiente comparación Origen→Destino y la sincronización heredada la lleva a Destino con su propio DDL, fuera del registro de rutinas | [Seguro] mecanismo (la sincronización compara rutinas, `sqlserver_connector.go:437`) | Aviso W-09 en el diálogo cuando el rol es Origen. En Destino la rutina queda "ajena": aplicar después desde el constructor exigirá adopción con copia (ADR 001). Documentado en el README. |
| **Las tablas de control `SchemaVersionsRoutines`/`SchemaVersionsRoutineBackups` (y `SchemaVersions`) creadas en Origen entran en el diff y la sincronización de datos hacia Destino**, lo que podría copiar registros y copias de definiciones entre bases | [Seguro] la extracción no las excluye (1.2) | **Prerrequisito D-16**: excluir `SchemaVersions*` de `ExtractSchema`, `Compare` y la sincronización de datos (fix separado, `backend-dev`). Hasta que esté publicado, `capabilities.applySource = false` y "Aplicar en Origen" se muestra deshabilitado con el motivo. El riesgo ya existe con el runner de ADR 001 sobre Origen. |
| Pérdida de la definición anterior al modificar una rutina gestionada (ADR 001 solo copia en adopciones) | [Seguro] | **Copia previa local**: cada aplicación con éxito guarda una instantánea en `BuilderAppliedSnapshots` (definición, rol, conexión, operación y ejecución; se conservan las 20 últimas por definición y rol). "Volver a la versión aplicada anterior" la abre como borrador. Las rutinas ajenas mantienen la copia en la base (ADR 001). |
| Origen suele ser la base de referencia del equipo y se modifica con más frecuencia | [Especulando] | Mismas compuertas que en Destino: opción procedural del proyecto, confirmación, reconocimientos y auditoría. No se añade ninguna compuerta exclusiva de Origen aparte de W-09 y de D-16. |

#### 2.9.5 Convivencia con CRUD y Raw (que ya usan Origen)
- [Seguro] CRUD y Raw (`create-sp`) crean rutinas en Origen fuera del registro. Si después el constructor aplica sobre una rutina con el mismo nombre en Origen, esta se trata como ajena: adopción con reconocimiento y copia. No hay conflicto silencioso.
- HU10 no cambia: CRUD y Raw conservan su endpoint, su conexión (Origen) y su comportamiento. El constructor no modifica `POST stored-procedures`.
- Con D-15, el constructor puede trabajar sobre la misma base que la subpestaña "Tablas" (Origen), lo que reduce la confusión que motivó PA-10.

#### 2.9.6 PA-10
**Retirada.** La desalineación (Tablas y Raw en Origen frente al constructor solo en Destino) desaparece porque el constructor permite las dos bases y siempre rotula la elegida. Lo único que queda (CRUD y Raw solo en Origen) es comportamiento intencionado de HU10 y no requiere otra feature.

### 2.10 D-4: "Consultar datos" en PostgreSQL — PENDIENTE de aprobación (sustituye a la D-4 rechazada)
Pregunta del dueño: ¿en PostgreSQL no se podrán crear procedimientos con consultas? Respuesta: **sí se podrá consultar**. Lo único que el motor actual no permite en PG es **devolver un conjunto de filas a quien llama**. Calcular resúmenes (suma, cuenta, mínimo, máximo, media) ya funciona en los dos motores (HU3).

| Opción | Qué ofrece en PG | Cambios | Coste estimado | Riesgo |
|---|---|---|---|---|
| **(a) Guardar el resultado en un valor**: nueva fuente "Leer un dato de una fila" (`lookup`) | Leer una columna de **una** fila elegida por su clave primaria y guardarla en un valor intermedio o en un dato de salida (que quien llama recibe). Disponible también en SQL Server. Además, los resúmenes ya existentes | Solo `builder` (fuente `lookup` compilada como `ASSIGN_VARIABLE` con subconsulta escalar, 2.4) y web (formulario). **Sin cambios en el core, los golden ni ADR 001** | Bajo: unos 2-3 días entre backend y frontend [Probable] | Bajo. Semántica idéntica en los dos motores [Seguro]: sin filas da "sin valor", y con más de una fila hay error al ejecutar. Para evitar el error, el filtro exige igualdad sobre **todas** las columnas de la clave primaria (catálogo `primaryKey`); las tablas sin clave primaria no se ofrecen (E-68) |
| **(b) Extender el core para devolver filas** (`RETURNS TABLE(...)` / `SETOF` + `RETURN QUERY`) | Paridad con "Consultar datos" de SQL Server | Motor AST (nuevo campo de retorno y tipos de columna fuera de los 5 tipos, como fechas), dialecto PG, golden, **sobre `agendydb.routine/v2`** (la forma canónica v1 está congelada, ADR 001 2.7), sonda de firma (`prorettype`/`proretset`) y conflicto con los parámetros OUT (en PG las columnas de `RETURNS TABLE` son OUT). Además, semántica distinta entre motores con varias consultas (T-SQL devuelve varios conjuntos y PG los concatena). Requiere enmendar la spec ("cambios en el motor" están fuera de alcance) | Alto: feature propia con spec, ADR, core 0.6.0 y cambios en ADR 001 [Probable: de 3 a 5 veces el trabajo del core de esta feature] | Alto: rompe la congelación v1 y cambia la firma de rutinas ya gestionadas (`procedural_signature_change`) |
| **(c) Solo omitir el paso** (D-4 original) | Nada nuevo; solo resúmenes | Ninguno | Nulo | Funcional: el dueño ya lo rechazó |

**Recomendación: (a) en 0.3.0, y (b) como feature posterior con su propia spec si el dueño necesita devolver listados en PG.**
- En PG, la opción "Consultar datos" del selector de tipo de paso abre el formulario "Leer un dato de una fila". El texto explica que en PostgreSQL el procedimiento devuelve datos sueltos (a través de datos de salida), no listados.
- En SQL Server se mantienen las dos opciones: "Consultar datos" (devuelve filas) y la fuente "Leer un dato de una fila".
- Estado: **PENDIENTE de aprobación del dueño**. Si se aprueba (b) en lugar de (a), la entrega de PG en 0.3.0 queda como en (c) hasta que llegue esa feature.

---

## 3. Decisión de stack visual y UI
- [Seguro] Stack: React 19, TypeScript, Vite, `@tanstack/react-query`, `react-hot-toast`, `react-hook-form`, `zod`, CSS propio con tokens y `design-system/agendydb/MASTER.md`.
- **Librería de componentes UI: ninguna nueva**, porque existe un design system propio. Una librería fragmentaría el estilo y la accesibilidad ya auditada.
- **Primitivas Baseline (HV-FE-001)**: `<dialog>` con `showModal()` para todos los diálogos. Selector de tipo de paso con `popover` [Probable: Baseline amplio a finales de 2026; si no, `<dialog>` no modal]. Combobox ARIA propio.
- **Selector de conexión (D-15)**: `radiogroup` nativo con dos tarjetas (Origen / Destino) en la cabecera del editor. Cada tarjeta muestra rol, etiqueta, base y motor. La no compatible está deshabilitada con su motivo visible. El rol nunca se distingue solo por color: siempre lleva texto.
- **Iconografía**: sin librería; texto y SVG en línea con `aria-hidden`.
- **Gráficos**: no aplica.
- **Layout shell**: el de `App.tsx` (barra lateral fija, barra superior con tema claro/oscuro); subpestañas "Tablas | Procedimientos por pasos"; editor en rejilla de 7 + 5 columnas en 1024 px o más. **Bento Grid no aplica** (formulario guiado, no panel de métricas).
- **Editor de SQL**: `<pre>` de solo lectura.
- **Estado**: `useReducer` para el árbol; `zod` para las respuestas y la importación.
- **Dependencias autorizadas**: ninguna nueva. `frontend-dev` usa solo las instaladas. Cualquier paquete nuevo requiere enmendar este ADR.
- Accesibilidad WCAG 2.1 AA: checklist de UX 8 completa, más `aria-describedby` en la casilla de reconocimiento de conexión.

---

## 4. Alternativas descartadas
1. **Compilar a SQL en la web**: duplica el renderizador y las reglas de escape fuera del core y abre la puerta a fragmentos manipulados.
2. **Compilador en C#**: tercera implementación de tipos e identificadores, separada de la política y del generador.
3. **Exponer el AST en la API**: el AST contiene SQL libre; la seguridad dependería solo de la política léxica.
4. **Ampliar `create-sp`**: arma texto a mano, devuelve `ex.Message` y queda fuera del registro de rutinas.
5. **Vista previa con `GenerateSQL`**: muestra `CREATE OR REPLACE` en PG.
6. **Frases llanas en el servidor**: obliga a una ida y vuelta por cada pulsación para la "frase en vivo".
7. **Leer el esquema en cada vista previa**: incumple HU7 (sin contacto con la base).
8. **Caché de esquema en la API**: añade estado sin ventaja, porque la revalidación en vivo es la autoridad.
9. **`ExtractSchema` para el selector**: coste alto y sin marca de columna calculada.
10. **Calificar las referencias PL/pgSQL con el nombre de la función**: no cubre las variables del bloque.
11. **Guardar el rol de conexión dentro de la definición canónica** (D-15): cambiaría la huella al cambiar de base y obligaría a duplicar definiciones. El rol es un parámetro de operación.
12. **Elegir la conexión solo en el diálogo de aplicar** (D-15): el selector de tablas necesita la conexión desde el principio (HU15); cambiarla al final invalidaría pasos sin aviso previo.
13. **Valor por defecto Destino en la API** (D-15): una llamada sin rol aplicaría en una base que el usuario no eligió. Se exige el rol explícito.
14. **D-4(b) en 0.3.0**: ver 2.10 (rompe la congelación v1 de ADR 001 y queda fuera del alcance de la spec).
15. **Persistir las definiciones en la base del usuario**: escribiría en Origen o Destino al guardar borradores.

---

## 5. Contratos

### 5.1 Definición `agendydb.builder/v1` (JSON Schema)
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "agendydb.builder/v1",
  "title": "BuilderDefinition",
  "type": "object",
  "additionalProperties": false,
  "required": ["format", "engine", "routine", "advancedMode", "fields", "variables", "steps"],
  "properties": {
    "format": { "const": "agendydb.builder/v1" },
    "engine": { "enum": ["sql_server", "postgres"] },
    "routine": { "type": "object", "additionalProperties": false, "required": ["schema", "name"],
      "properties": { "schema": { "type": "string", "maxLength": 63 }, "name": { "type": "string", "maxLength": 63 } } },
    "advancedMode": { "type": "boolean" },
    "fields": { "type": "array", "maxItems": 50, "items": { "$ref": "#/definitions/field" } },
    "variables": { "type": "array", "maxItems": 50, "items": { "$ref": "#/definitions/variable" } },
    "steps": { "type": "array", "items": { "$ref": "#/definitions/step" } }
  },
  "definitions": {
    "id": { "type": "string", "pattern": "^[a-z0-9-]{1,40}$" },
    "type": { "enum": ["STRING", "NUMBER", "INT", "DECIMAL", "BOOLEAN"] },
    "field": { "type": "object", "additionalProperties": false, "required": ["id", "name", "direction", "type"],
      "properties": { "id": { "$ref": "#/definitions/id" }, "name": { "type": "string", "maxLength": 63 },
        "direction": { "enum": ["in", "out"] }, "type": { "anyOf": [{ "$ref": "#/definitions/type" }, { "const": "" }] } } },
    "variable": { "type": "object", "additionalProperties": false, "required": ["id", "name", "type"],
      "properties": { "id": { "$ref": "#/definitions/id" }, "name": { "type": "string", "maxLength": 63 },
        "type": { "anyOf": [{ "$ref": "#/definitions/type" }, { "const": "" }] } } },
    "tableRef": { "type": "object", "additionalProperties": false, "required": ["schema", "name"],
      "properties": { "schema": { "type": "string", "maxLength": 128 }, "name": { "type": "string", "maxLength": 128 } } },
    "operand": { "oneOf": [
      { "type": "object", "additionalProperties": false, "required": ["kind", "value"],
        "properties": { "kind": { "const": "literal" }, "value": { "type": "string", "maxLength": 4000 } } },
      { "type": "object", "additionalProperties": false, "required": ["kind", "ref"],
        "properties": { "kind": { "const": "symbol" }, "ref": { "$ref": "#/definitions/id" } } },
      { "type": "object", "additionalProperties": false, "required": ["kind", "column"],
        "properties": { "kind": { "const": "column" }, "column": { "type": "string", "maxLength": 128 } } } ] },
    "comparison": { "type": "object", "additionalProperties": false, "required": ["left", "op"],
      "properties": { "left": { "$ref": "#/definitions/operand" },
        "op": { "enum": ["eq", "ne", "gt", "ge", "lt", "le", "isNull", "isNotNull"] },
        "right": { "$ref": "#/definitions/operand" } } },
    "condition": { "oneOf": [
      { "type": "object", "additionalProperties": false, "required": ["kind", "match", "comparisons"],
        "properties": { "kind": { "const": "guided" }, "match": { "enum": ["all", "any"] },
          "comparisons": { "type": "array", "maxItems": 10, "items": { "$ref": "#/definitions/comparison" } } } },
      { "type": "object", "additionalProperties": false, "required": ["kind", "sql"],
        "properties": { "kind": { "const": "sql" }, "sql": { "type": "string", "maxLength": 8192 } } } ] },
    "source": { "oneOf": [
      { "$ref": "#/definitions/operand" },
      { "type": "object", "additionalProperties": false, "required": ["kind", "op", "left", "right"],
        "properties": { "kind": { "const": "arithmetic" }, "op": { "enum": ["add", "subtract", "multiply", "divide"] },
          "left": { "$ref": "#/definitions/operand" }, "right": { "$ref": "#/definitions/operand" } } },
      { "type": "object", "additionalProperties": false, "required": ["kind", "fn", "table"],
        "properties": { "kind": { "const": "aggregate" }, "fn": { "enum": ["sum", "count", "min", "max", "avg"] },
          "table": { "$ref": "#/definitions/tableRef" }, "column": { "type": "string", "maxLength": 128 },
          "filter": { "$ref": "#/definitions/condition" } } },
      { "type": "object", "additionalProperties": false, "required": ["kind", "table", "column", "key"],
        "description": "Solo si se aprueba D-4(a). key: un valor por cada columna de la clave primaria",
        "properties": { "kind": { "const": "lookup" }, "table": { "$ref": "#/definitions/tableRef" },
          "column": { "type": "string", "maxLength": 128 },
          "key": { "type": "array", "maxItems": 16, "items": { "$ref": "#/definitions/columnValue" } } } },
      { "type": "object", "additionalProperties": false, "required": ["kind", "sql"],
        "properties": { "kind": { "const": "sql" }, "sql": { "type": "string", "maxLength": 8192 } } } ] },
    "columnValue": { "type": "object", "additionalProperties": false, "required": ["column"],
      "properties": { "column": { "type": "string", "maxLength": 128 }, "value": { "$ref": "#/definitions/operand" } } },
    "step": { "oneOf": [
      { "type": "object", "additionalProperties": false, "required": ["id", "kind"],
        "properties": { "id": { "$ref": "#/definitions/id" }, "kind": { "const": "calculate" },
          "target": { "$ref": "#/definitions/id" }, "source": { "$ref": "#/definitions/source" } } },
      { "type": "object", "additionalProperties": false, "required": ["id", "kind", "then", "else"],
        "properties": { "id": { "$ref": "#/definitions/id" }, "kind": { "const": "decide" },
          "condition": { "$ref": "#/definitions/condition" },
          "then": { "type": "array", "items": { "$ref": "#/definitions/step" } },
          "else": { "type": "array", "items": { "$ref": "#/definitions/step" } } } },
      { "type": "object", "additionalProperties": false, "required": ["id", "kind", "columns"],
        "properties": { "id": { "$ref": "#/definitions/id" }, "kind": { "const": "insertRow" },
          "table": { "$ref": "#/definitions/tableRef" },
          "columns": { "type": "array", "maxItems": 100, "items": { "$ref": "#/definitions/columnValue" } } } },
      { "type": "object", "additionalProperties": false, "required": ["id", "kind", "columns", "allRows"],
        "properties": { "id": { "$ref": "#/definitions/id" }, "kind": { "const": "updateRows" },
          "table": { "$ref": "#/definitions/tableRef" },
          "columns": { "type": "array", "maxItems": 100, "items": { "$ref": "#/definitions/columnValue" } },
          "filter": { "$ref": "#/definitions/condition" },
          "allRows": { "type": "object", "additionalProperties": false, "required": ["selected", "acknowledged"],
            "properties": { "selected": { "type": "boolean" }, "acknowledged": { "type": "boolean" } } } } },
      { "type": "object", "additionalProperties": false, "required": ["id", "kind", "columns"],
        "properties": { "id": { "$ref": "#/definitions/id" }, "kind": { "const": "queryRows" },
          "table": { "$ref": "#/definitions/tableRef" },
          "columns": { "type": "array", "maxItems": 100, "items": { "type": "string", "maxLength": 128 } },
          "filter": { "$ref": "#/definitions/condition" },
          "sql": { "type": "string", "maxLength": 8192 } } } ] }
  }
}
```
- Referencias por `id`. Se admiten borradores incompletos. Decodificación estricta (`DisallowUnknownFields`, UTF-8, 512 KiB).
- `kind: "sql"` solo con `advancedMode` (E-37). `queryRows` en PG: E-36 (pendiente de D-4; con (a), la web no lo ofrece en PG).
- `definitionHash = hex(SHA-256("agendydb.builder/v1\n" + JSON canónico))`. **La definición no contiene el rol de conexión** (2.9.1).

### 5.2 Incidencia de validación
```json
{ "title": "BuilderIssue", "type": "object", "additionalProperties": false,
  "required": ["code", "catalogId", "severity", "path"],
  "properties": {
    "code": { "type": "string", "pattern": "^[a-z_]+$" },
    "catalogId": { "type": "string", "pattern": "^[EW]-[0-9]{2}$" },
    "severity": { "enum": ["error", "warning"] },
    "path": { "type": "string", "maxLength": 512 },
    "elementId": { "type": ["string", "null"] },
    "params": { "type": "object", "additionalProperties": { "type": "string", "maxLength": 200 } },
    "detail": { "type": ["string", "null"], "maxLength": 200 } } }
```
`detail` solo contiene la regla y la ruta de una violación de política. Nunca contiene el texto del fragmento, del motor ni del proveedor.

### 5.3 Endpoints (`BuilderController`, base `api/projects/{projectId}/builder`)
Filtro `IsAllowed` (403 `local_access_required`), `[RequestSizeLimit(1 MiB)]` y DTO con `[JsonUnmappedMemberHandling(Disallow)]`. **Ninguna ruta acepta una cadena de conexión.** `{role}` y `connectionRole` ∈ `Source|Target|Origen|Destino` (normalizados con `RoleMatches`). Cualquier otro valor da 400 `builder_connection_invalid` sin contactar ninguna base.

| # | Método y ruta | Request | Response 200 | Errores | Contacta la base |
|---|---|---|---|---|---|
| 1 | `GET /connections` | - | `{connections:[{role, configured, connectionId, connectionLabel, databaseName, engine}], proceduralEnabled, proceduralSettingsLocation, capabilities:{apply, applySource, versionAsScript}, limits}` | 404 `project_not_found` | No |
| 2 | `GET /connections/{role}/status` | - | `{reachable}` | 400; 404 `connection_not_found` | Sí (lectura) |
| 3 | `GET /connections/{role}/tables?search=&limit=500&offset=0` | - | `{defaultSchema, schemas, tables:[{schema,name,supported,reason,hasPrimaryKey}], hasMore}` | 400; 404; 503; 504 | Sí (solo SELECT) |
| 4 | `GET /connections/{role}/tables/{schema}/{table}/columns` | - | `{table, primaryKey:[col], columns:[{name,nativeType,plainType,maxLength,precision,scale,isNullable,hasDefault,isIdentity,isComputed,required,fillable,reason}]}` | 400; 404 `builder_table_not_found`; 503; 504 | Sí (solo SELECT) |
| 5 | `POST /preview` | `{definition, connectionRole?, catalog:{tables:[...]}}` | `{valid, definitionHash, engine, sql, issues, stats, stepOrder, catalogChecked}` | 400; 413; 422 `procedural_engine_mismatch` (si el rol indicado tiene otro motor); 502; 504 | **No** |
| 6 | `POST /apply-check` | `{definition, connectionRole}` (rol **obligatorio**) | `{definitionHash, checkToken, connection:{role,connectionLabel,databaseName,engine}, proceduralEnabled, routine, state, operation, adoption, adoptionWarnings, allRowsSteps, warnings, canApply, blockingCode}` | 400 `builder_connection_invalid`; 404 `connection_not_found`; 422 `builder_definition_invalid`/`procedural_engine_mismatch` (sin contactar); 503; 504 | Sí (solo lectura) |
| 7 | `POST /apply` | ver 5.4 | ver 5.4 | 400 `confirmation_required`/`builder_connection_invalid`; 403 `builder_source_apply_unavailable` (si `applySource=false`); 409 `builder_definition_changed`/`builder_connection_changed`/`execution_busy`; 422 | Sí |
| 8 | `GET /definitions` | - | `{items:[{id,name,schema,engine,status,stepCount,preferredRole,updatedAt,lastAppliedAt,lastAppliedRole,lastApplyStatus,lastApplyOperation}]}` | 404 | No |
| 9 | `GET /definitions/{id}` | - | `{id,rowVersion,status,preferredRole,definition,...}` | 404 `builder_definition_not_found` | No |
| 10 | `POST /definitions` | `{definition, preferredRole?}` | 201 `{id,rowVersion,status,warnings}` | 400; 413 | No |
| 11 | `PUT /definitions/{id}` | `{rowVersion, definition, preferredRole?}` | `{rowVersion,status,warnings}` | 404; 409 `builder_definition_conflict` | No |
| 12 | `DELETE /definitions/{id}` | - | 204 | 404 | No |
| 13 | `POST /definitions/{id}/duplicate` | - | 201 `{id}` | 404 | No |
| 14 | `GET /definitions/{id}/applied?role=` | - | `{items:[{snapshotId, role, connectionLabel, operation, appliedAt, executionId}]}` | 404 | No |
| 15 | `GET /definitions/{id}/applied/{snapshotId}` | - | `{definition, role, appliedAt}` (se abre como borrador) | 404 | No |
| 16 | `POST /routine-script` (HU13) | `{definition}` | `{routine, suggestedName}` | 409 `builder_versioning_unavailable`; 422 | No |

- `state`: `absent | managed | foreign | object_type_conflict | signature_change | schema_not_found`, **evaluado en la base del rol pedido**.
- `capabilities.applySource` = falso hasta que se publique el prerrequisito D-16 (2.9.4).
- En HU13 el rol lo elige después el runner de Migraciones al planificar y ejecutar (su `connectionRole`), no este endpoint.
- Vista previa con debounce de 600 ms, `AbortController` y secuencia.

### 5.4 `POST /apply`
Request:
```json
{ "title": "BuilderApplyRequest", "type": "object", "additionalProperties": false,
  "required": ["definition", "connectionRole", "checkToken", "confirmed", "acknowledgements"],
  "properties": {
    "definitionId": { "type": ["string", "null"], "format": "uuid" },
    "connectionRole": { "enum": ["Source", "Target", "Origen", "Destino"] },
    "definition": { "$ref": "agendydb.builder/v1" },
    "checkToken": { "type": "string", "pattern": "^[0-9a-f]{64}$" },
    "confirmed": { "const": true },
    "acknowledgements": { "type": "object", "additionalProperties": false, "required": ["connection"],
      "properties": {
        "connection": { "type": "object", "additionalProperties": false, "required": ["role", "confirmed"],
          "properties": { "role": { "enum": ["Source", "Target", "Origen", "Destino"] }, "confirmed": { "const": true } } },
        "adoption": { "type": "object", "additionalProperties": false, "required": ["confirmed", "routine"],
          "properties": { "confirmed": { "type": "boolean" }, "routine": { "type": "string", "maxLength": 1200 } } },
        "allRowsSteps": { "type": "array", "maxItems": 100, "items": { "type": "string" } } } } } }
```
Response 200:
```json
{ "status": "applied", "operation": "alter", "adoption": true, "backupId": "6f1c2a9e-...", "snapshotId": "a2c4...",
  "routine": { "schema": "dbo", "name": "usp_alta", "identityArgs": null },
  "connection": { "role": "Source", "connectionLabel": "Dev-Origen", "databaseName": "ventas_dev", "engine": "SqlServer" },
  "executedAtUtc": "2026-11-19T14:03:11Z", "executionId": "b1d0...", "code": null, "warnings": ["builder_source_sync_notice"] }
```
Orden de comprobaciones **sin contactar la base**: proyecto → rol válido (E-65) → conexión del rol configurada (404) → `applySource` si el rol es Origen (403) → `confirmed` → `acknowledgements.connection.role` igual a `connectionRole` (si no, 400 `confirmation_required`) → decodificación y límites → compilación → política → `allRowsSteps` completos → motor (422 E-44). En el CLI: token recalculado (409 E-49/E-67), catálogo en vivo, `ApplyProcedure` (opción procedural, adopción ligada a la rutina). Los resultados `failed` (con su `code`) y `unknown` (`execution_unknown`, incluido el timeout tras el envío) son como en la revisión 1.

### 5.5 CLI (nuevos comandos)
| Comando | Payload | Conexión |
|---|---|---|
| `builder-compile` | `{definition, catalog?}` | No |
| `builder-tables` | `{connectionString, search, limit, offset}` | Solo lectura |
| `builder-columns` | `{connectionString, schema, table}` (incluye `primaryKey`) | Solo lectura |
| `builder-apply-check` | `{connectionString, connectionId, role, definition, proceduralEnabled}` → incluye `checkToken` | Solo lectura |
| `builder-apply` | `{connectionString, connectionId, role, definition, checkToken, proceduralEnabled, adoptionAcknowledged, adoptionRoutine, executionId, osUser}` | Escritura |
| `builder-routine-envelope` | `{definition}` | No |
La API resuelve la cadena de conexión a partir del rol. La web nunca la envía ni la recibe. Errores con el mismo patrón que `handleMigration`. `GoCoreProxy.RunBuilderAsync`: lista blanca de estos 6 comandos, 4 MiB, timeouts (10 s / 30 s / 2 min) y diccionario cerrado (código desconocido → `core_code_unknown`).

### 5.6 Esquema SQLite (API)
```sql
CREATE TABLE IF NOT EXISTS BuilderDefinitions (
  Id TEXT PRIMARY KEY, ProjectId TEXT NOT NULL, Name TEXT NOT NULL DEFAULT '', SchemaName TEXT NOT NULL DEFAULT '',
  Engine TEXT NOT NULL, FormatVersion TEXT NOT NULL, DefinitionJson TEXT NOT NULL, DefinitionHash TEXT NOT NULL,
  Status TEXT NOT NULL, StepCount INTEGER NOT NULL, MaxDecisionDepth INTEGER NOT NULL, RowVersion INTEGER NOT NULL,
  PreferredRole TEXT NULL,                 -- Source | Target (solo preselección)
  CreatedAt TEXT NOT NULL, UpdatedAt TEXT NOT NULL,
  LastAppliedAt TEXT NULL, LastAppliedRole TEXT NULL, LastApplyStatus TEXT NULL, LastApplyOperation TEXT NULL, LastExecutionId TEXT NULL,
  FOREIGN KEY(ProjectId) REFERENCES Projects(Id) ON DELETE CASCADE);
CREATE INDEX IF NOT EXISTS IX_BuilderDefinitions_Project ON BuilderDefinitions(ProjectId, UpdatedAt);

CREATE TABLE IF NOT EXISTS BuilderAppliedSnapshots (     -- copia previa local (2.9.4)
  Id TEXT PRIMARY KEY, DefinitionId TEXT NOT NULL, ProjectId TEXT NOT NULL,
  ConnectionRole TEXT NOT NULL, ConnectionId TEXT NOT NULL, DefinitionJson TEXT NOT NULL, DefinitionHash TEXT NOT NULL,
  Operation TEXT NOT NULL, ExecutionId TEXT NOT NULL, AppliedAt TEXT NOT NULL,
  FOREIGN KEY(DefinitionId) REFERENCES BuilderDefinitions(Id) ON DELETE CASCADE);
CREATE INDEX IF NOT EXISTS IX_BuilderSnapshots ON BuilderAppliedSnapshots(DefinitionId, ConnectionRole, AppliedAt);
```
- Se conservan las 20 instantáneas más recientes por definición y rol (purga en la misma transacción SQLite al insertar).
- `ScriptExecutionAttempts`: `Kind='builder'`, `Origin='apply_procedure'`, `ConnectionRole` y `ConnectionId` **reales**, más la columna nueva `BuilderDefinitionId`. Migración idempotente por columna (`pragma_table_info`).
- No se escribe en `SyncHistory`.

### 5.7 Catálogo de códigos (cerrado, en español)
Fuente compartida: `packages/core/builder/testdata/builder-error-codes.json` (paridad probada en Go, .NET y web). Se mantiene íntegro el catálogo de la revisión 1 (E-01..E-66, W-01..W-08; D-12 aprobada) con estos **cambios por D-15 y D-4**:

| Id | Código | Mensaje (es) |
|---|---|---|
| E-47 (texto) | `connection_unavailable` / `connection_not_found` | No se puede conectar con la base {Origen\|Destino}. Comprueba esa conexión en Conexiones. |
| E-65 (sustituye a `builder_target_only`) | `builder_connection_invalid` | Elige la base Origen o la base Destino del proyecto. |
| **E-67** | `builder_connection_changed` | La conexión {Origen\|Destino} cambió desde la comprobación. Vuelve a pulsar «Aplicar» para revisarla. |
| **E-68** (D-4a) | `builder_lookup_requires_key` | La tabla «{t}» no tiene clave principal, así que no se puede leer una fila concreta. Usa un resumen de la tabla. |
| **E-69** (D-4a) | `builder_lookup_key_incomplete` | Indica un valor para cada columna de la clave de «{t}»: falta «{col}». |
| **E-70** | `builder_source_apply_unavailable` | Aplicar en Origen aún no está disponible en esta versión. Aplica en Destino o actualiza AgendyDB. |
| **W-09** | `builder_source_sync_notice` | Vas a aplicar en Origen. La próxima comparación con Destino mostrará este procedimiento como diferencia. |
| **W-10** | `builder_connection_engine_mismatch` | La base {Origen\|Destino} usa {motor}; esta definición es para {motor}. No se puede aplicar en ella. |

HTTP: la tabla de la revisión 1, más 400 `builder_connection_invalid`, 403 `builder_source_apply_unavailable` y 409 `builder_connection_changed`.

### 5.8 API pública Go (firmas)
```go
// package builder
func Decode(raw []byte) (Definition, error)
func Compile(d Definition, cat *Catalog) CompileResult
func Preview(d Definition, cat *Catalog) (CompileResult, string, error)
func ReadTables(ctx context.Context, engine, conn string, q TableQuery) (TablePage, error)        // solo SELECT
func ReadColumns(ctx context.Context, engine, conn, schema, table string) (CatalogTable, error)  // incluye PrimaryKey
func CheckToken(definitionHash, connectionID, role string) string
func CheckApply(ctx context.Context, s migrations.RoutineStore, engine string, d Definition, o CheckOptions) (ApplyCheck, error) // o.ConnectionID, o.Role
func Apply(ctx context.Context, a core.RoutineApplier, cat CatalogReader, engine string, d Definition, o ApplyRequest) (ApplyResult, error) // o.CheckToken, o.ConnectionID, o.Role
func Envelope(d Definition) (json.RawMessage, error)
```
D-13 (aprobada): ADR 001 debe exponer `migrations.DecideRoutineOperation` pura y `ProbeRoutines` sin crear el registro.

---

## 6. Seguridad
- **Autenticación/autorización**: filtro `IsAllowed` en todas las rutas `builder/*` para los dos roles (P5, anti-CSRF).
- **Conexión explícita (D-15)**: sin rol por defecto en la API. El servicio resuelve la conexión con `RoleMatches` y no admite cadenas de conexión. El reconocimiento de conexión (`acknowledgements.connection.role`) debe coincidir con el rol aplicado. El `checkToken` liga definición, `connectionId` y rol, lo que también detecta el intercambio de conexiones.
- **Validación de entradas**: JSON estricto (API y Go), límites en las tres capas.
- **Anti-inyección en identificadores**: nombres con regex; tablas y columnas deben existir en el catálogo de la conexión elegida (revalidado en vivo), cumplir la regex del motor, no empezar por `SchemaVersions` y van siempre delimitadas.
- **Literales nunca SQL**: reglas de 2.4. En la fuente `lookup`, la clave usa los mismos operandos (literal escapado o símbolo).
- **Fragmentos libres**: solo en modo avanzado; R1-R7 + A2.
- **Gobernanza nivel 3**: vista previa válida, `apply-check` por conexión, `confirmed`, reconocimiento de conexión, `checkToken`, reconocimiento de "todas las filas" y de adopción, opción procedural, bloqueo, copia (ADR 001) e instantánea local. En Origen, además, W-09 y el prerrequisito D-16. Coste: $0.
- **Secretos**: ninguna respuesta, issue, log, historial ni instantánea contiene la cadena de conexión o texto del proveedor (prueba de escaneo sobre las dos conexiones).
- **Lecturas de catálogo**: SQL constante parametrizado; PG en `READ ONLY`.
- **Pruebas reales**: solo con autorización del dueño.

---

## 7. Plan de implementación
**Fase 0 (puerta)**: 0.2.0 publicada con los artefactos de ADR 001 (lista de la revisión 1) y `DecideRoutineOperation` (D-13). **Prerrequisito D-16** para habilitar Origen: fix separado que excluye `SchemaVersions*` de `ExtractSchema`, `Compare` y la sincronización de datos. Si no está, se entrega con `applySource=false`. HU13 solo si Migraciones HU2 está entregada.

Comandos verdes: core `gofmt -l . && go vet ./... && go test -count=1 ./...`; API `dotnet run --project tests/AgendyDB.Api.Tests -c Release`; web `npm run test:migrations && npm run test:builder && npm run build && npm run lint`.

### `backend-dev`
- [ ] **BB0 (fix aparte, D-16)**: excluir `SchemaVersions*` (sin distinguir mayúsculas) de la extracción de esquema, del diff y de la sincronización de datos en los dos conectores. Pruebas: el diff Origen→Destino con tablas de control en Origen no las lista; la sincronización de datos no las ofrece. Se versiona como `/fix` (parche) según el calendario del dueño.
- [ ] **BB1 Contrato y huellas**: `Decode`, canonicalización, `definitionHash`, `CheckToken`, `limits.json`, `builder-error-codes.json`. Pruebas: vectores hex fijos; el token cambia al cambiar definición, `connectionId` o rol.
- [ ] **BB2 Compilador y tipos**: reglas de 2.4 y 2.5 (las de la revisión 1) **más la fuente `lookup`** (si se aprueba D-4a): subconsulta escalar con igualdad sobre todas las columnas de la clave primaria; E-68/E-69; salida exacta por motor (`SET @v = (SELECT [c] FROM [s].[t] WHERE [id] = @id);` / `v := (SELECT "c" FROM "s"."t" WHERE "id" = id);`). Selector de tipo sin `NUMBER` (solo la web), y el core sigue aceptando `NUMBER`.
- [ ] **BB3 Vista previa**: fidelidad byte a byte, 0 `CREATE OR ALTER`/`CREATE OR REPLACE`, corpus R1-R7, benchmark.
- [ ] **BB4 Catálogo de solo lectura**: tablas y columnas con `primaryKey`, `hasPrimaryKey`, flags y tipos llanos; SQL que empieza por `SELECT` o `BEGIN READ ONLY`; integración con build tag.
- [ ] **BB5 Comprobación y aplicación por conexión**: `CheckApply`/`Apply` con `connectionId` y rol. Pruebas con fakes, **parametrizadas por rol (Source y Target)**: estados absent/managed/foreign, conflictos, `procedural_disabled`, definición inválida → 0 llamadas, token con otra definición → E-49, token con otro `connectionId` o rol → E-67, adopción ligada a la rutina, DDL que difiere de la vista previa solo en la cabecera.
- [ ] **BB6 CLI**: 6 comandos con rol y `connectionId`.
- [ ] **BB7 API**: `BuilderController` (16 rutas), `BuilderService` (resolución por rol, pre-chequeos, semáforo por conexión, `applySource`), `RunBuilderAsync`, `BuilderErrors`, repositorio con `BuilderDefinitions` y `BuilderAppliedSnapshots` (purga a 20), auditoría con el rol real. Pruebas: rol inválido → 400 sin llamar al proxy; con `role=Source` el proxy recibe solo la cadena de Origen, y con `Target` solo la de Destino; `acknowledgements.connection.role` distinto → 400; `applySource=false` → 403 sin contactar; motor incompatible → 422 sin contactar; intercambio de conexiones entre la comprobación y la aplicación → 409 E-67; ninguna respuesta ni fila de SQLite contiene cadenas de conexión; auditoría con `ConnectionRole` correcto; regresión HU10 de `POST stored-procedures`.
- [ ] **BB8 Validación real** (con autorización): PARSEONLY de todas las formas (incluida `lookup`); escenarios de integración por motor **en cada rol disponible** (3/3 en Destino; 3/3 en Origen si D-15 se aprueba).
- [ ] **BB9 Documentación del core**: README y changelog de core 0.5.0.

### `frontend-dev`
- [ ] **FB1 Módulos puros**: tipos con rol, cliente, catálogo con E-67..E-70 y W-09/W-10, límites. Pruebas de paridad.
- [ ] **FB2 Árbol y frases**: incluye la frase de `lookup` ("Lee «c» de la fila de «t» cuya clave es…") y el selector de tipos con 4 opciones (PA-1); `NUMBER` importado se muestra como "Número entero".
- [ ] **FB3 Entrada y lista**: subpestañas, `ModeSelector` (PA-9), lista con el chip "Última aplicación: {Origen|Destino}", estado "Sin conexiones".
- [ ] **FB4 Cabecera y secciones 1-2**: **`ConnectionSelector`** (radiogroup Origen/Destino, preselección = `PreferredRole` o ninguna; la conexión incompatible deshabilitada con W-10; al cambiar, se vacía la caché de catálogo y se revalida), `FieldRow`, `TypeSelect` (4 opciones), `SectionStepper`.
- [ ] **FB5 Pasos**: componentes de la revisión 1; en PG, "Consultar datos" abre "Leer un dato de una fila" (si D-4a); `KeyValueTable` para la clave primaria.
- [ ] **FB6 Vista previa**: debounce de 600 ms, frescura y copia.
- [ ] **FB7 Revisar y aplicar**: `ApplyDialog` con el bloque fijo de rol, etiqueta, base y motor, la casilla "Entiendo que se aplicará en {rol}…", el verbo con el rol, W-09 cuando es Origen, E-70 si no está disponible, adopción, todas las filas y resultado con el rol; enlace a "Versiones aplicadas" (endpoints 14-15).
- [ ] **FB8 Could/Should**: modo avanzado, importar y exportar, HU13.
- [ ] **FB9 Accesibilidad y responsive**: checklist de UX; prueba de navegador que incluye el selector de conexión por teclado y la casilla de conexión obligatoria.

### `qa-engineer`
- [ ] **Q1** Corpus R1-R7 y aceptación de los golden (D-5).
- [ ] **Q2** Fidelidad HU7; `CREATE OR ALTER` = 0.
- [ ] **Q3** Rendimiento: p95 de 2 s o menos.
- [ ] **Q4** Integración real por motor y rol, con evidencia en `QA/QA - constructor-visual-sp-por-pasos.md`.
- [ ] **Q5** Regresión HU10 y del diff tras BB0.
- [ ] **Q6** Versionado 0.3.0 (VERSION, README y package.json) y core 0.5.0; README con el flujo y el selector de conexión.

---

## 8. Riesgos y consecuencias
| Riesgo | Certeza | Impacto | Mitigación |
|---|---|---|---|
| ADR 001 cambia sus contratos (sigue PROPUESTO) | [Probable] | Alto | Fase 0; revisar este ADR |
| Aplicar en la base equivocada (D-15) | [Probable] | Alto | Selección explícita, casilla de conexión, verbo con el rol, token ligado a la conexión |
| Tablas de control de Origen en el diff y la sincronización de datos | [Seguro] | Alto | Prerrequisito D-16; `applySource=false` hasta entonces |
| Rutina creada en Origen que la sincronización heredada lleva a Destino fuera del registro | [Seguro] | Medio | W-09; en Destino queda ajena y se adopta con copia |
| Esquemas distintos entre Origen y Destino | [Seguro] | Bajo | Revalidación por conexión (E-26/E-27) |
| Motores distintos entre Origen y Destino | [Probable] raro | Bajo | W-10 y E-44 sin contacto |
| PG no devuelve listados (D-4 pendiente) | [Seguro] | Medio funcional | Opción (a) en 0.3.0; (b) como feature posterior |
| Subconsulta `lookup` con más de una fila | [Seguro] mecanismo | Bajo | Igualdad sobre toda la clave primaria (E-68/E-69) |
| Métrica de golden no literal | [Seguro] | Medio | D-5 aprobada |
| Choque de nombres PL/pgSQL | [Seguro] | Medio | E-19 (D-7 aprobada) |
| `N'..'` asignado a `VARCHAR(MAX)` pierde caracteres | [Probable] | Bajo | Documentado |
| `ALTER` de una rutina ajena pierde `EXECUTE AS` o firmas | [Seguro] | Alto funcional | W-07 y copia obligatoria |
| La ruta heredada devuelve `ex.Message` | [Seguro] | Medio | No se usa; fix aparte recomendado |
| Crecimiento de `BuilderAppliedSnapshots` | [Seguro] | Bajo | Purga a 20 por definición y rol |

**Positivas**: el constructor trabaja en las dos bases del proyecto con las mismas garantías; desaparece la desalineación de PA-10; hay copia previa local de lo aplicado; PG gana lectura de filas concretas sin tocar el core.
**Negativas**: más superficie (16 rutas, selector y token por conexión); dependencia de un fix previo (D-16) para habilitar Origen; PG sigue sin devolver listados hasta una posible feature (b).

---

## 9. Decisiones: estado de aprobación
| Id | Estado |
|---|---|
| D-1, D-2, D-3, D-8, D-9, D-11 | Propuestas sin objeción; D-3 y D-9 ajustadas a la conexión elegida |
| D-5, D-6, D-7, D-10, D-12, D-13, D-14 | APROBADAS (2026-11-19) |
| PA-1 (4 tipos), P11, P12, P13, PA-2..PA-9 | APROBADAS (2026-11-19) |
| PA-10 | RETIRADA (resuelta por D-15) |
| **D-4** | **PENDIENTE**. Recomendación: opción (a) "Leer un dato de una fila" en 0.3.0 (sin tocar el core); opción (b) `RETURNS TABLE` como feature posterior con spec propia |
| **D-15** (P3 revisada) | **PENDIENTE de aprobación final** del análisis 2.9: rol explícito sin valor por defecto, `checkToken` ligado a la conexión, casilla de conexión, W-09, instantáneas locales, catálogo por conexión |
| **D-16** (nueva, ligada a D-15) | **PENDIENTE**: fix previo que excluye `SchemaVersions*` del diff y la sincronización; hasta entonces, Origen deshabilitado (`applySource=false`) |
| P4-P8 | Confirmadas (2.6); P7 ampliada a la conexión elegida |

---

## 10. Cambios requeridos en la Spec y el UX (para `product-owner` y `ux-designer`)

### 10.1 Spec - constructor-visual-sp-por-pasos
- **0 Diagnóstico / 1 Objetivo**: "la aplique a la conexión destino (Target)" pasa a "la aplique a la conexión que elija (Origen o Destino)".
- **HU1**: "Solo tipos admitidos": exactamente **4** opciones (Texto, Número entero, Número con decimales, Sí/No), que corresponden a STRING, INT, DECIMAL y BOOLEAN; NUMBER solo se acepta al importar (PA-1). "Motor según el destino" pasa a "Motor según la definición; la conexión elegida debe tener el mismo motor".
- **HU5**: "Consultar datos" en PostgreSQL según D-4 (con (a): escenario nuevo "Leer un dato de una fila por su clave" en ambos motores, y en PG "Consultar datos" no devuelve listados).
- **HU9**: título "Aplicar el procedimiento a la conexión elegida". Reglas: P3 revisada (Origen o Destino, a elección del usuario). Escenarios que cambian: "Solo Target" pasa a "Conexión explícita" (el diálogo muestra rol, conexión y base; sin rol o con un rol inválido, la API rechaza sin contactar; con el rol de un motor distinto, rechazo). Nuevos: "Reconocimiento de conexión obligatorio", "Conexión cambiada entre comprobación y aplicación → rechazo", "Aplicar en Origen muestra el aviso de sincronización", "Aplicar en Origen deshabilitado sin el prerrequisito D-16". El resto de escenarios (inexistente, gestionada, ajena, conflictos, opción procedural, confirmación, inválida, nunca CREATE OR ALTER, fallo) se evalúan **en la conexión elegida**.
- **HU12**: la auditoría incluye el rol y la conexión realmente usados.
- **HU14**: la definición recuerda la última conexión elegida (preselección) y guarda las versiones aplicadas por conexión (copia previa local).
- **HU15**: "Listado del esquema destino" pasa a "Listado del esquema de la conexión elegida". Escenario nuevo: "Cambiar de conexión revalida los pasos (tablas o columnas inexistentes marcadas con error)".
- **4 Fuera de alcance**: eliminar "Aplicar a la conexión Source (P3)". Añadir "Devolver listados de filas en PostgreSQL" si se aprueba D-4(a).
- **5 Métricas**: "0 aplicaciones contra Source" pasa a "100 % de aplicaciones contra la conexión elegida y reconocida; 0 aplicaciones sin reconocimiento de conexión". La métrica de integración pasa a medirse por motor y por rol.
- **6.1**: P3 revisada (fecha y origen: dueño); PA-1 y D-4 registradas.

### 10.2 UX - constructor-visual-sp-por-pasos
- **Cabecera (4.2) y lista (4.1)**: el chip "Base destino: …" se sustituye por el **selector de conexión** (radiogroup Origen/Destino con etiqueta, base y motor; la no compatible deshabilitada con su motivo). En la lista, chip "Última aplicación: {rol}".
- **Selector de tabla (4.6)**: rótulo "Tablas de la base {Origen|Destino}"; estados de error con el nombre del rol; aviso al cambiar de conexión ("Se han revisado los pasos para la base {rol}: N por corregir").
- **Diálogo de aplicar (4.9)**: el bloque fijo pasa a "Se aplicará en: **{Origen|Destino}** · **<conexión>** · base **<base>** · <motor>", con un enlace "Cambiar conexión" que cierra el diálogo y lleva al selector. Casilla obligatoria "Entiendo que se aplicará en {rol} («conexión» · base «base»)". Verbo con el rol ("Crear en Origen", "Modificar en Destino", "Adoptar y modificar en Origen"). Panel W-09 si el rol es Origen. Estado E-70 si Origen no está disponible. El resultado muestra el rol y el enlace "Versiones aplicadas".
- **Catálogo (6)**: textos de E-47 (con rol), E-65, E-67..E-70, W-09 y W-10 para validar.
- **Tipos (12, P12)**: 4 opciones; se elimina la fila NUMBER del selector.
- **Formulario nuevo (si D-4a)**: "Leer un dato de una fila": tabla (solo con clave primaria), columna a leer, un valor por cada columna de la clave y destino (valor intermedio o dato de salida).
- **10 Decisiones para README**: "Destino explícito" pasa a "Conexión explícita (Origen o Destino) elegida por el usuario".
- **PA-10**: retirar de la lista de preguntas abiertas.

ADR revisado (revisión 2), a la espera de la aprobación final de D-4, D-15 y D-16.
