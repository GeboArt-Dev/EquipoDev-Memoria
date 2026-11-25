---
tags: [agendydb, fix]
---
# Fix - Rutinas e Idempotencia en Procedimientos SQL Server (v0.1.5)
Índice: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]]

## RCA
- `packages/core/engine/generator.go:187`: Para rutinas nuevas (`AddedProcs`), el generador emitía `CREATE PROCEDURE` en crudo. Si el objeto ya existía en la base de datos destino (por ejemplo, omitido en el escaneo inicial por permisos o creado externamente), SQL Server arrojaba el error 2714: `mssql: There is already an object named '...' in the database`.
- Incompatibilidad de `CREATE OR ALTER`: En versiones de SQL Server anteriores a 2016 SP1 o bases de datos con niveles de compatibilidad legacy, la sintaxis `CREATE OR ALTER` no está soportada y produce error de sintaxis en SQL Server Management Studio (SSMS).
- `packages/core/connectors/sqlserver/sqlserver_connector.go:436`: La extracción de stored procedures, views y functions utilizaba `INNER JOIN sys.sql_modules`. Si el usuario no tenía permiso de `VIEW DEFINITION` sobre un procedimiento o este estaba cifrado (`WITH ENCRYPTION`), el objeto se omitía de la lista del destino, haciendo que el differ lo clasificara erróneamente como nuevo (`AddedProcs`).

## Parche Mínimo
- `packages/core/engine/generator.go`:
  - En `AddedProcs`: Emisión previa de la guarda universal de eliminación:
    `IF OBJECT_ID(N'[%s].[%s]', N'P') IS NOT NULL DROP PROCEDURE [%s].[%s]; GO`
    antes de `CREATE PROCEDURE`. Compatible con SQL Server 2008 hasta 2022 sin depender de `CREATE OR ALTER`.
  - En `AddedViews` y `AddedFunctions`: Guarda análoga de eliminación defensiva (`OBJECT_ID(..., 'V')` y `OBJECT_ID(...)`).
  - En `ModifiedProcs` y `ModifiedViews`: Stub de creación condicional (`IF OBJECT_ID IS NULL EXEC('CREATE PROCEDURE...')`) previo a `ALTER PROCEDURE` para evitar fallos si el objeto no estuviera presente.
- `packages/core/engine/pg_generator.go`:
  - `AddedProcs`, `AddedViews` y `AddedFunctions` normalizados con `pgReplaceCreate` para emitir `CREATE OR REPLACE`.
- `packages/core/connectors/sqlserver/sqlserver_connector.go`:
  - Cambiado `INNER JOIN sys.sql_modules` a `LEFT JOIN sys.sql_modules` con `COALESCE(m.definition, '') AS Definition` en `extractStoredProcedures`, `extractViews` y `extractFunctions`.

## Tests
- `packages/core/engine/generator_test.go`:
  1. `TestGeneratorRoutinesIdempotency`: Verifica guardas `IF OBJECT_ID ... DROP PROCEDURE` en `AddedProcs`, stubs en `ModifiedProcs` y guardas en vistas/funciones (PASS).
  2. `TestPgGeneratorRoutinesIdempotency`: Verifica normalización a `CREATE OR REPLACE` en PostgreSQL (PASS).
- Suite Go completa: PASS en `agendydb/core`, `connectors/sqlserver`, `engine` y `migrations`.
- Suite Web completa: 21/21 PASS (`npm test`).
- Versión elevada a `0.1.5` en `VERSION`, `README.md` y `apps/web/package.json`.
