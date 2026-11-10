---
tags: [agendydb, review]
fecha: 2026-11-10
estado: aprobado
---
# Review - Motor SQL Stored Procedures

Proyecto: [[Proyectos/AgendyDB/Inicio]] · Dev: [[Proyectos/AgendyDB/Dev - Motor SQL Stored Procedures]]

## Revisión 1 (2026-11-10): CAMBIOS REQUERIDOS

Estado tras corrección (iteración 2, v0.2.0): todos los hallazgos corregidos; pendiente re-revisión.

### BLOQUEANTE
1. sqlserver.go:~64: rama THEN (o ELSE) vacía genera `BEGIN ; END` inválido (Msg 156). Emitir una sentencia no-op válida (p.ej. `SET NOCOUNT ON;`) en la rama vacía; corregir comentario; añadir golden tests T-SQL (THEN vacío, THEN vacío + ELSE, anidado); validar con PARSEONLY.
   - Estado: CORREGIDO. Rama vacía emite `SET NOCOUNT ON;`. Goldens añadidos; PARSEONLY OK en SQL Server local (control negativo reproduce Msg 156).

### IMPORTANTES
2. Open/Closed: `RegisterDialect(e, f)` en generate.go; cada dialecto se registra en `init()`; `NewDialect` consulta el registro; proteger contra duplicado.
   - Estado: CORREGIDO (panic en duplicado o factory nil; mutex).
3. `GenerateSQLFromJSON`: `json.Decoder` con `DisallowUnknownFields()`, rechazar datos sobrantes (segundo Decode = io.EOF), límite de tamaño (8 MiB).
   - Estado: CORREGIDO (`maxPayloadBytes`), con tests.
4. `validateStep`: rechazar campos que no aplican al tipo de paso.
   - Estado: CORREGIDO (tabla `applicable` + `checkApplicable`; test table-driven por tipo x campo).
5. Fragmentos con comentario `--`: cerrar el fragmento en línea nueva en ambos dialectos (asignaciones, IF, WHERE/SET/values).
   - Estado: CORREGIDO (`eol`, `joinFrags`, `rawQuery`); test de salida y PARSEONLY T-SQL OK.
6. Métodos públicos de dialecto: `quoteName` escapa el delimitador de cierre (`]`→`]]`, `"`→`""`); documentar que esperan entrada validada; test de inyección directa.
   - Estado: CORREGIDO (godoc; T-SQL neutraliza nombres de variable a `[A-Za-z0-9_]` porque `@x` no admite delimitadores).
7. Postgres mixed-case: comillas SOLO si no cumple `^[a-z_][a-z0-9_]*$` o es reservada; actualizar goldens, convertir `TestQAPostgresMixedCaseConsistency` en aserción real; documentar en README.
   - Estado: CORREGIDO (`pgIdent` + lista de reservadas SQL/PL/pgSQL; goldens y test actualizados; README).

### MENORES
8. Dirección IN/OUT insensible a mayúsculas: helper `normDir`.
   - Estado: CORREGIDO.
9. Profundidad desfasada: `validateAST` arranca en 1; `TestQADepthBoundary` afirma que 65 niveles da error de validación.
   - Estado: CORREGIDO (64 niveles OK, 65 error).
10. Recursión con `*strings.Builder` en vez de `result +=`.
    - Estado: CORREGIDO (`writeStep`).
11. Quitar bloque `{}` redundante en renderCRUD; renombrar `payload`→`lowercaseType` y quitar `_ = payload`; comprobar error de GenerateSQL en generate_qa_test.go:56,61.
    - Estado: CORREGIDO.
12. Límite 63 chars también en T-SQL: mantener (portabilidad) y dejarlo explícito en README.
    - Estado: CORREGIDO (documentado).

## Revisión 2 (2026-11-10): CAMBIOS REQUERIDOS
Veredicto: CAMBIOS REQUERIDOS, 0 bloqueantes. Hallazgos 1-12 de Revisión 1 resueltos (el 7 quedó parcial: faltaban las `col_name_keyword`, ver I1). Estado tras iteración 3 (v0.2.1):

### IMPORTANTES
- I1. `pgReserved` omitía las `col_name_keyword` de PostgreSQL (`time`, `values`, `position`, `numeric`, `json_table`...), generando `CREATE OR REPLACE FUNCTION position(IN time INTEGER, OUT values INTEGER)` inválido.
  - Estado: CORREGIDO. Añadida la lista completa a `pgReserved`; tests `time`/`position`/`values` en `TestPostgresIdentifierQuotingRule` y golden de cabecera (`TestPostgresColNameKeywordHeaderGolden`); documentado en README.
- I2. `ASSIGN_VARIABLE` con `expression:"1"` y `query:"   "` pasaba la validación y renderizaba `SET @v = (   );`.
  - Estado: CORREGIDO. `validateStep` rechaza todo fragmento no vacío compuesto solo de espacios (`blank <campo> fragment`: expression, query, set, where, cada value). El render usa la misma condición con TrimSpace (`pick`). Tests por fragmento en ambos dialectos (`TestBlankFragmentsRejected`). PARSEONLY confirma que el SQL antiguo fallaba (Msg 102).

### MENORES
- M1. Saneado `_` de `tsqlVar` no inyectivo en helpers públicos.
  - Estado: CORREGIDO. Nuevo `ValidateName(name) error` público; godoc de FormatVarName/FormatParamName/BuildVariablesDeclaration advierte que nombres no validados colisionan y deben validarse antes.
- M2. `where` solo espacios -> `WHERE    ;`.
  - Estado: CORREGIDO (cubierto por I2; casos UPDATE y SELECT en test).
- M3. `RegisterDialect("custom_test_engine")` no idempotente (`-count=2` hacía panic).
  - Estado: CORREGIDO. Helper `unregisterDialect` (lock + delete) en `_test.go` usado con `t.Cleanup`; `go test -count=2` pasa.

## Revisión 3 (2026-11-10): APROBADO (LISTO PARA MERGE)

0 bloqueantes, 0 importantes. Verificado: `go vet` limpio; `go test -count=2 -cover` OK (core 94.3%, migrations 80.6%); PARSEONLY T-SQL (comments, empty_then, empty_then_else, nested_empty) rc=0; control negativo `SET @v = (   );` → Msg 102.

### Estado Revisión 2
- I1 RESUELTO: `pgReserved` (postgres.go:19-39) cubre reserved, type_func_name, col_name_keyword de PG17 y reservadas PL/pgSQL. Goldens `TestPostgresColNameKeywordHeaderGolden`, `TestQAIter3PostgresColNameKeywordsGolden`.
- I2 RESUELTO: generate.go:208-217 rechaza fragmentos en blanco; `TestBlankFragmentsRejected` (ambos dialectos).
- M1 RESUELTO: `ValidateName` público (generate.go:37-44) + godoc de saneado no inyectivo (sqlserver.go).
- M2 RESUELTO: cubierto por I2; render conserva guarda TrimSpace en WHERE.
- M3 RESUELTO: `unregisterDialect` + `t.Cleanup`; `-count=2` verde.

### Menores (no bloquean, pendientes opcionales)
- M4: generate.go:272-274 rama inalcanzable (`blank query cannot be combined with table`); eliminar.
- M5: generate.go:50-55 `pick` no recorta la expresión renderizada; cosmético, opcional `strings.TrimSpace`.

### Pendiente fuera de revisión
- Validación PL/pgSQL contra servidor PostgreSQL real (no disponible en el equipo).
- Nota de entorno: en Git Bash usar `MSYS_NO_PATHCONV=1 sqlcmd -S GeboArtDev -E -C`.
