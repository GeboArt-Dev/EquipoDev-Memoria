---
tags: [agendydb, dev]
---
# Dev - Motor SQL Stored Procedures

Proyecto: [[Proyectos/AgendyDB/Inicio]] · Spec: [[Specs/Spec - Motor SQL Stored Procedures]] · Fecha: 2026-11-10 · Versión paquete: 0.2.0

## Archivos (packages/core)
ast.go (tipos e interfaz), generate.go (GenerateSQL, GenerateSQLFromJSON, NewDialect, validación), sqlserver.go, postgres.go, generate_test.go, README.md.

## Continuación de la sesión previa
Existente: tipos, dialectos, validación y tests golden. Completado: fábrica `NewDialect`, `GenerateSQLFromJSON`, tipos case-insensitive, DECIMAL a (18,4), QUERY_SELECT con `query` crudo (exclusivo con table/fields/where/variable), tests nuevos.

## Decisiones
- Postgres cita identificadores ("nombre") para preservar mayúsculas; sin OUT usa RETURNS void, con OUT se omite RETURNS (void sería inválido).
- Tipo, motor, paso o dirección desconocidos devuelven error y SQL vacío.
- Fragmentos SQL libres no se sanitizan; solo se rechazan NUL, >1 MiB y `$$`. Límites: 10.000 pasos, profundidad 64.
- INSERT/UPDATE no admiten `query`.

## Verificación
gofmt, go vet y go test en verde. No se validó contra servidores reales. Sin commit.

## Iteración 2 (v0.2.0) - corrección tras [[Proyectos/AgendyDB/Review/Review - Motor SQL Stored Procedures|Review 1]]
- Archivos: generate.go, sqlserver.go, postgres.go, generate_test.go, generate_qa_test.go, generate_review_test.go (nuevo), README.md.
- T-SQL: rama vacía emite `SET NOCOUNT ON;` (antes `BEGIN ; END` inválido); verificado con SET PARSEONLY ON.
- `RegisterDialect` + registro en `init()` por dialecto (panic en duplicado/nil).
- JSON estricto: DisallowUnknownFields, sin datos sobrantes, tope 8 MiB.
- Aplicabilidad de campos por tipo de paso (`checkApplicable`).
- Fragmentos con `--` cierran en línea nueva (`eol`/`joinFrags`/`rawQuery`).
- `quoteName` duplica el delimitador de cierre; variables T-SQL neutralizadas a `[A-Za-z0-9_]`.
- Postgres cita solo si no cumple `^[a-z_][a-z0-9_]*$` o es reservada (goldens actualizados; las mayúsculas se citan y deben citarse igual en fragmentos).
- `normDir` (IN/OUT insensible), profundidad desde 1 (64 OK, 65 error), recursión con strings.Builder, limpieza de tests, límite 63 chars mantenido en T-SQL por portabilidad.
- Verificación: gofmt, go vet y go test -count=1 en verde; PARSEONLY OK en 4 scripts T-SQL. Sin commit.

## Iteración 3 (v0.2.1) - corrección tras Review 2
- Archivos: generate.go, postgres.go, sqlserver.go, generate_review_test.go, README.md (v0.2.1 + changelog).
- I1: `pgReserved` incluye las `col_name_keyword` de PostgreSQL (se citan como nombre de función/parámetro).
- I2: fragmentos solo-espacios rechazados en `validateStep` (`blank <campo> fragment`); render con la misma condición (TrimSpace, helper `pick`).
- M1: `ValidateName` público + godoc sobre saneado no inyectivo de T-SQL.
- M2: `where` en blanco cubierto por I2 (tests UPDATE/SELECT).
- M3: `unregisterDialect` + `t.Cleanup`; `go test -count=2` pasa.
- Verificación: gofmt limpio, go vet OK, `go test -count=2 ./...` verde; PARSEONLY OK en 4 scripts T-SQL; el SQL antiguo con fragmentos en blanco falla en parse (Msg 102). Sin commit.
