---
tags: [AgendyDB, fix]
---
# Fix - funcion-reaparece-tras-sync (v0.1.6)

Proyecto: [[Proyectos/AgendyDB/Inicio]] (índice real: [[Proyectos/AgendyDB/AgendyDB]])

## Síntoma
SQL Server Development -> Test_Production: `[dbo].[fn_diagramobjects]` (y sp_*diagram*, sp_helpdiagrams, etc.) siguen como modificados tras aplicar el script de sincronización.

## RCA
- `packages/core/engine/differ.go` `normalizeRoutineDefinition` (antes líneas 9-33) solo quitaba `CREATE/ALTER` y comentarios, y minusculizaba por líneas; no quitaba corchetes de identificadores (`[dbo].[fn]` vs `dbo.fn`) ni espacios internos/tabs.
- Usada por `compareProcedures/Views/Functions` y triggers (`differ.go` ~líneas 369, 433, 467, 501); además cortaba en `--` y minusculizaba dentro de literales (enmascaraba cambios reales).
- `generator.go:384 normalizeRoutineHeader` reescribe la cabecera a `[schema].[name]`, por lo que el texto del destino tras el ALTER nunca igualaba al texto original comparado. PG usa `pgReplaceCreate`, el diff es el mismo `Compare` (misma ruta).

## Parche
`normalizeRoutineDefinition` reescrito como tokenizador: ignora cabecera CREATE/ALTER/CREATE OR ALTER + PROC/PROCEDURE/VIEW/FUNCTION/TRIGGER (anclada al inicio), corchetes de identificadores simples, comentarios `--` y `/* */` (anidados) fuera de literales, mayúsculas y whitespace/CRLF fuera de literales; literales `'..'` y `".."` se preservan íntegros.

## Tests
`packages/core/engine/differ_routine_test.go` (4 tests; fallaban antes del parche): cabecera/corchetes/ALTER/whitespace/CRLF no modifican; diferencias reales de cuerpo sí; literales preservados; triggers.

## Resultado
gofmt limpio, go vet OK, go test ./... OK (core, sqlserver, engine, migrations). CLI reconstruido. Versión 0.1.6.

## Riesgos
- Cambios solo en comentarios o solo en mayúsculas de código ya no se detectan (comportamiento previo, ahora documentado).
- Cambio de CRLF a LF dentro de un literal multilínea no se detecta.
- Sin verificar contra una BD real (no se ejecutó DDL).
