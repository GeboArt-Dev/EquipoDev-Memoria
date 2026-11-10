---
tags: [agendydb, qa]
---
# QA - Motor SQL Stored Procedures

Proyecto: [[Proyectos/AgendyDB/Inicio]] · Spec: [[Specs/Spec - Motor SQL Stored Procedures]] · Dev: [[Dev - Motor SQL Stored Procedures]] · Fecha: 2026-11-10

## Ejecución
- `go vet ./...` (packages/core): limpio.
- `go test -count=1 ./...`: OK (agendydb/core cobertura 91.2%, migrations OK). Tests añadidos: `packages/core/generate_qa_test.go`.
- Sintaxis real T-SQL: validada con `sqlcmd` contra SQL Server 2025 local usando `SET PARSEONLY ON` (sin ejecutar ni crear objetos): script con params IN/OUT, DECLARE de INT/DECIMAL/BIT, IF anidado x3 con ELSE, INSERT/UPDATE/SELECT-into-var/SET (SELECT) => 0 errores.
- PL/pgSQL: no validado (no hay psql ni docker). Pendiente de verificación manual.

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| Interfaz SQLDialect con 7 métodos; un dialecto por archivo; registro sin switch disperso | aserciones de compilación `var _ SQLDialect` en generate_qa_test.go; `TestDecimalMappingAndFactory` (mapa `dialects` en generate.go:37) | OK |
| T-SQL: @, CREATE PROCEDURE, OUTPUT, AS BEGIN + NOCOUNT, END;, IF BEGIN/END/ELSE, SET @v=(...) | `TestGenerateSQLGolden/sql_server`, `TestQAIndentation3Levels`, `TestQAHeadersAndFormats`, PARSEONLY | OK |
| PL/pgSQL: IN/OUT, CREATE OR REPLACE FUNCTION, RETURNS void, DECLARE condicional, $$ LANGUAGE plpgsql, IF..END IF, := | `TestGenerateSQLGolden/postgres`, `TestQAHeadersAndFormats` (sin DECLARE si no hay variables), `TestJSONAndNestedEmptyBranches` | OK (sintaxis no validada en servidor) |
| Mapeo de tipos x2 dialectos, case-insensitive | `TestQATypeMappingCaseInsensitive`, `TestGenerateSQLFromJSON` | OK |
| Recursión con indentación creciente (3 niveles) | `TestQAIndentation3Levels`, `TestQADepthBoundary` (63/64 OK, 65 error limpio) | OK |
| INSERT/UPDATE (WHERE opcional)/SELECT | Golden, `TestQAStepsAndErrors` | OK |
| Errores: motor, tipo, step, fields/values, identificadores/inyección | `TestInvalidAST`, `TestQAStepsAndErrors`, `TestGenerateSQLFromJSON` | OK |
| GenerateSQL y GenerateSQLFromJSON | `TestGenerateSQLFromJSON`, golden | OK |

## Decisiones del dev
- PostgreSQL cita identificadores: ACEPTABLE con observación. La spec solo dice "sin prefijo" y no prohíbe comillas. Efecto: un nombre con mayúsculas (`MyVar`) se declara como `"MyVar"` (sensible a mayúsculas) pero los fragmentos de expresión sin comillas se pliegan a minúsculas y fallarían en ejecución (demostrado en `TestQAPostgresMixedCaseConsistency`, registrado como observación). Mitigación: documentar en README que en PG los fragmentos deben citar nombres con mayúsculas o usar nombres en minúscula.
- Omitir `RETURNS void` con parámetros OUT: ACEPTABLE y correcto. PG rechaza `RETURNS void` junto con OUT; la spec ("RETURNS void") se entiende para el caso sin OUT.

## Bugs / observaciones
| # | Sev. | Detalle | Reproducción |
|---|---|---|---|
| 1 | Baja (no bloqueante) | Inconsistencia mayúsculas PG descrita arriba. | `TestQAPostgresMixedCaseConsistency` imprime el SQL generado: `"MyVar" INTEGER;` vs `IF MyVar > 0`. |
| 2 | Baja | Límite de nombres 63 chars (regla PG) aplicado también a T-SQL (128). | Nombre de 64+ chars en sql_server => error. |
| 3 | Baja | Dirección de parámetro sensible a mayúsculas ("in" rechazado) mientras los tipos no lo son. Inconsistencia de API. | JSON con `"direction":"in"` => error en validate (generate.go:110). |
| 4 | Cosmética | `renderCRUD` con bloque `{}` redundante (postgres.go:89, sqlserver.go:90); `TestGenerateSQLFromJSON` con variable `payload` confusa (generate_test.go:121). | Lectura de código. |

Sin defectos bloqueantes. Sin criterios sin cobertura.

## Veredicto: **APROBADO**
Condición recomendada (no bloqueante): validar la salida PL/pgSQL en un PostgreSQL real y documentar la observación 1 en README.

## Iteración 2 (v0.2.0) - 2026-11-10

### Ejecución
- `go vet ./...`: limpio. `go test -count=1 -cover ./...`: OK (core 94.1%, migrations 80.6%).
- Tests QA nuevos en `generate_qa_test.go`: `TestQAIntegralBothEngines` (IF anidado 3 niveles, rama vacía, los 5 steps, comentarios `--`, ambos motores), `TestQAPayloadSizeBoundary` (8 MiB exacto OK, +1 error), `TestQAReservedAndRegression`.
- T-SQL: volcado con `AGENDY_DUMP_TSQL` (scratchpad `qa2`) y `SET PARSEONLY ON` en GeboArtDev (`sqlcmd -C -b`): empty_then, empty_then_else, nested_empty, comments y qa_integral => 0 errores. Control negativo (`BEGIN ; END`) reproduce Msg 156, así que la validación detecta el fallo.
- PL/pgSQL: sigue sin validarse en servidor (no hay psql ni docker). Salida revisada manualmente; sin DECLARE superfluo, `NULL;` en rama vacía, `$$ LANGUAGE plpgsql`.

### Verificación de hallazgos de Review
| # | Hallazgo | Evidencia | Resultado |
|---|---|---|---|
| 1 | Rama vacía T-SQL | `TestTSQLEmptyBranchGoldens` x3 + PARSEONLY x5 + integral | OK |
| 2 | RegisterDialect vía init() | postgres.go:15, sqlserver.go:12; `TestRegisterDialect` (duplicado y nil = panic) | OK |
| 3 | JSON estricto | generate.go:82,87; `TestGenerateSQLFromJSONStrict` + `TestQAPayloadSizeBoundary` | OK |
| 4 | Campos no aplicables | `TestStepFieldApplicability` (tipo x campo) | OK |
| 5 | Fragmentos con `--` | `TestCommentFragmentsCloseOnNewLine`, PARSEONLY comments/integral | OK |
| 6 | Escape quoteName / saneado @vars | `TestDialectNameHelpersEscapeInjection` | OK |
| 7 | PG cita solo si hace falta | `TestPostgresIdentifierQuotingRule`, `TestQAPostgresMixedCaseConsistency`, `TestQAReservedAndRegression` (`order` citado, `cnt` bare) | OK |
| 8 | normDir | generate.go:286; `TestDirectionCaseInsensitive` | OK |
| 9 | Profundidad 64/65 | `TestQADepthBoundary` (63/64 OK, 65 error "nesting") | OK |
| 10 | strings.Builder | `writeStep/writeSteps` en ambos dialectos; sin `result +=` | OK |
| 11 | Limpieza | sin `_ = payload`; errores comprobados en generate_qa_test.go | OK |
| 12 | README v0.2.0 | changelog 0.2.0, límite 63 documentado, regla PG, campos por step | OK |

### Regresión de criterios originales
Todos los criterios de la tabla de la iteración 1 siguen en OK (goldens, indentación 3 niveles, mapeo de tipos, steps, errores, JSON, interfaz/registro).

### Observaciones (no bloqueantes)
- En T-SQL los fragmentos son SQL nativo: referencias a variables deben escribirse con `@` (p. ej. `@p_in > 0`); el integral usa nombres sin `@` solo porque PARSEONLY no resuelve identificadores. Está documentado como "trusted native SQL".
- PL/pgSQL sin validación en servidor real (pendiente manual).

### Bugs
Ninguno.

## Veredicto iteración 2: **APROBADO**

## Iteración 3 (v0.2.1) - 2026-11-10

| Punto | Test | Resultado |
|---|---|---|
| I1 col_name keywords citadas en PG (row, time, values, position) | `TestQAIter3PostgresColNameKeywordsGolden` (DECLARE, asignación y SELECT INTO con `"row"`, `"time"`, `"values"`, `"position"`) | OK |
| I2 fragmentos solo-espacios rechazados (`blank <campo> fragment`) en ambos motores | `TestQAIter3BlankFragmentsRejected` (8 casos x 2 motores: expression ASSIGN, expression+query en blanco, IF, SET, WHERE UPDATE, WHERE SELECT, query SELECT, 1 value INSERT en blanco) | OK |
| M1 `ValidateName` público | `TestQAIter3ValidateNamePublic` (válidos; vacío, espacio, punto, `;`, `--`, NUL rechazados) | OK |
| M2 where en blanco | cubierto en el test I2 | OK |
| M3 registro idempotente | `-count=2` pasa (`unregisterDialect` + `t.Cleanup`) | OK |
| Regresión de spec | suite completa previa | OK |

Ejecución: `go vet ./...` limpio; `go test -count=2 -cover ./...` pasa dos veces (core 94.3%, migrations 80.6%). PARSEONLY T-SQL (`SET PARSEONLY ON`, sin DDL) del caso integral vía `AGENDY_DUMP_TSQL`: rc=0, sin errores. PL/pgSQL: sigue sin servidor PostgreSQL (sin psql/pg_ctl); validado solo por goldens.

Observación (Menor, no bloqueante): `pick` en `generate.go:50` usa TrimSpace solo para elegir entre expression y query; la expresión se renderiza sin recortar (`(  1  )`). Es semánticamente inocuo. `ValidateName` valida identificadores simples (rechaza `dbo.users`), coherente con su godoc. `gofmt -l` marca otros archivos preexistentes fuera del alcance.

## Veredicto iteración 3: **APROBADO**
