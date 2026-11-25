---
tags: [AgendyDB, fix]
---
# Fix - sync-datos-cadena-conexion (v0.1.7)

Proyecto: [[AgendyDB]]

## Síntoma
Sincronización de Datos SQL Server -> SQL Server: `Error truncating table dbo.USUARIO: missing "=" after "Data" in connection info string`, luego `Error syncing table ...` y `sync completed with errors`.

## RCA
- `packages/core/engine/direct_sync.go:87` (antes del parche): el destino se abría siempre con `sql.Open("postgres", targetConnStr)`; la cadena ADO de SQL Server la rechaza el parser de lib/pq (mensaje reproducido con evidencia).
- Mismo supuesto "destino siempre PostgreSQL" en `direct_sync.go` (quoting y TRUNCATE ... RESTART IDENTITY CASCADE, líneas 116-119, 231, 274), `topo_sort.go:15-30` (information_schema PG) y `cmd/cli/main.go:713` (solo pasaba el motor del origen). La API (`ProjectController.cs:129`) no enviaba el motor del destino.
- Descartado: el swap/RoleMatches no interviene (SyncDataDirect lee Source/Origen y Target/Destino correctamente).

## Parche
- Go: `DirectDataSync(..., sourceEngine, targetEngine)`; driver, quoting, TRUNCATE (SQL Server: TRUNCATE y fallback DELETE si hay FKs), orden topológico (sys.foreign_keys), PK y upsert según el motor del destino; temporal sin IDENTITY + SET IDENTITY_INSERT en destino SQL Server.
- CLI: payload `targetEngine` (vacío = motor del origen). API: envía `targetEngine = targetConn.ConnectionType`.
- Tests: `packages/core/engine/direct_sync_test.go` (el de regresión reproduce el error con la lógica anterior).

## Verificación
gofmt/vet/go test en verde, suite API (45 aserciones), web test:migrations/build/lint (0 errores, 1 warning exhaustive-deps ya existente).

## Riesgos
- Camino SQL Server->SQL Server (MERGE, IDENTITY_INSERT, TRUNCATE/DELETE) no probado contra una base real (prohibido): validar en un entorno de prueba.
- `go build` regenera `packages/core/agendydb-core.exe`; reiniciar la API para que lo use.
- Pendiente QA y code-review.

## Vuelta 1 de code-review (CAMBIOS REQUERIDOS) - corregido
Bloqueantes: (1) IDENTITY_INSERT ON/OFF en la misma sesion (`sql.Conn`; el OFF corre tras cerrar la tx, con context.Background); (2) `quoteIdent` SQL Server escapa `]` y la API valida Schema/TableName/RenameCols (`DataSyncIdentifierValidator`, letras Unicode, digitos, espacio, `_ $ # @ -`, max 128, esquema vacio permitido); (3) PK/unique con parametros (@p1/@p2, $1/$2); (4) INSERT con lista explicita de columnas; (5) MERGE sin WHEN MATCHED si no hay columnas no-PK, y VALUES con `Source.col`.
Menores: triggers reactivados con context.Background y aviso JSON si falla; nombre de temporal saneado; errores del pipeline con mutex + errors.Join; errors.Join en TRUNCATE/DELETE; error SignalR serializado con JsonSerializer.
Tests: `direct_sync_test.go` (escape, inyeccion, ON/OFF, INSERT, MERGE, PK parametrizadas, saneo) y 5 aserciones nuevas en la suite API (50 en total).

## Vuelta 2 de code-review - corregido
- Bloqueante: `identityInsertSQL` ya no usa `@p1`; el nombre va como literal `N'...'` con comillas escapadas y `setIdentityInsert` ejecuta ON/OFF sin argumentos (con args go-mssqldb usa sp_executesql, que restaura las opciones SET). Es la unica sentencia SET de sesion del flujo. Tests: `TestIdentityInsertSQL` (literal, comilla simple) y `TestSetIdentityInsertExecutesWithoutArgs`.
- Menor: validador de la API con `\z` (rechaza salto de linea final) y `\p{M}` (acepta NFD); aserciones nuevas (suite API: 53).
- Menor: el error de lectura de FKs en `topo_sort.go` se emite como JSON `type:"warning"` por stdout (stderr lo trata la API como error).
