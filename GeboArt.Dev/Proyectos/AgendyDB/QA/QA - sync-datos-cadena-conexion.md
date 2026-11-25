---
tags: [AgendyDB, qa]
---
# QA - sync-datos-cadena-conexion (v0.1.7)

Proyecto: [[AgendyDB]] | Índice: [[Proyectos/AgendyDB/Inicio]]

## Evidencia de ejecución
| Comando | Resultado |
|---|---|
| `go vet ./...` (core) | OK, sin hallazgos |
| `go test -count=1 ./...` (core) | OK (core, sqlserver, engine, migrations) |
| `gofmt -l .` | Lista `cmd/cli/main.go`, `engine/direct_sync.go`, `engine/topo_sort.go`; idéntico en baseline (git stash) → CRLF preexistente, no es regresión. Archivo de test nuevo limpio |
| `dotnet run --project tests/AgendyDB.Api.Tests -c Release` | PASS: 45 backend assertions |
| web `test:migrations` / `build` / `lint` | 24 pass, 0 fail / build OK / 0 errores, 1 warning conocido (exhaustive-deps en DirectSyncModal.tsx) |
| Versión | VERSION, README, package.json y package-lock = 0.1.7 |

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| SQL Server→SQL Server no abre destino con driver PG (bug original, cadenas URL y ADO) | `TestDirectDataSyncSqlServerTargetNoPgParser` | OK |
| Driver según motor | `TestDriverName`, `TestRutasMotorDriverQuotingTruncate` | OK |
| TRUNCATE sin sintaxis PG en SQL Server, con fallback a DELETE | `TestTruncateStatementsSqlServerNoPgSyntax`, `TestRutasMotorDriverQuotingTruncate` | OK |
| Ruta PG→PG (driver, quoting, TRUNCATE RESTART IDENTITY CASCADE) | `TestRutasMotorDriverQuotingTruncate`, `TestDirectDataSyncPostgresYDestinoVacio` (añadido por QA) | OK |
| Ruta SQL Server→PG | `TestRutasMotorDriverQuotingTruncate` (añadido por QA) | OK |
| targetEngine vacío hereda motor del origen | `TestDirectDataSyncPostgresYDestinoVacio` (añadido por QA) | OK |
| API envía targetEngine = targetConn.ConnectionType | Suite API (45 asserts) compila/pasa; sin aserción específica del payload al CLI | OK (cobertura indirecta) |

## Huecos / observaciones (no bloqueantes)
- topo_sort (sys.foreign_keys), IDENTITY_INSERT y la tabla temporal sin IDENTITY ejecutan SQL inline contra BD real; sin refactor no hay test de generación sin base real. Validar manualmente en un entorno de pruebas SQL Server→SQL Server (Severidad: baja/media, riesgo residual).
- Aserción del payload `targetEngine` en la API no cubierta directamente (baja).

## Bugs encontrados
Ninguno.

## Veredicto: **APROBADO**

## Ronda 2 (v0.1.7, tras code-review)

Enlace: [[AgendyDB]]

| Bloqueante corregido | Test que fallaría sin el parche | Resultado |
|---|---|---|
| IDENTITY_INSERT ON/OFF misma sesión | TestIdentityInsertSQL (guarda sys.identity_columns, sufijo ON/OFF) | OK |
| Escape de `]` en quoteIdent | TestQuoteIdentEscapesClosingBracket | OK |
| Validador de identificadores (400) | Program.cs: inyección en TableName/Schema/RenameCols rechazada; legítimos (espacio, acento, ñ/Ñ) aceptados | OK |
| PK parametrizadas | TestPKQueriesAreParameterized | OK |
| INSERT con columnas explícitas | TestMssqlInsertSQLExplicitColumns | OK |
| MERGE sin MATCHED si todo es PK / Source.col | TestMssqlMergeSQL, TestMssqlMergeSQLAllColumnsInPKOmitsMatched | OK |
| Saneo de tabla temporal | TestSanitizeTmpName | OK |
| Rutas PG→PG, SQL Server→PG, SQL Server→SQL Server | TestRutasMotorDriverQuotingTruncate, TestDirectDataSyncPostgresYDestinoVacio | OK |

Tests añadidos: `TestQuoteIdentNombresLegitimos` (Go, acento/ñ/espacio/#), aserción de `Año Fiscal_Ñandú` en `tests/AgendyDB.Api.Tests/Program.cs`.

Evidencia:
- `go vet ./...` limpio; `go test -count=1 ./...` ok (core, sqlserver, engine, migrations).
- `go test -race ./engine/...`: no ejecutable, entorno sin cgo (`-race requires cgo`).
- gofmt (comparando con CRLF eliminado): sin diferencias.
- API: PASS 51 assertions (50 esperadas + 1 añadida).
- Web: test:migrations OK, build OK, lint 0 errores (1 warning antiguo exhaustive-deps en DirectSyncModal.tsx).
- Versión 0.1.7 coherente en VERSION, README, package.json y package-lock.json.

Limitaciones: sin pruebas contra bases reales (por regla); el cableado 400 del controlador (líneas 77 y 119) se verifica por revisión de código y por el validador, no por prueba HTTP; ENABLE TRIGGER con contexto independiente y mutex/errors.Join sin test dedicado (sin cgo no se pudo correr -race).

Bugs nuevos: ninguno.

**Veredicto Ronda 2: APROBADO**


## Ronda 3 (v0.1.7, 2026-11-19)

| Verificación | Resultado |
|---|---|
| `go vet ./...` | OK, sin hallazgos |
| `go test -count=1 ./...` (core, sqlserver, engine, migrations) | OK |
| gofmt (comparando con `tr -d '\r'`) sobre archivos .go modificados/nuevos | OK, sin diferencias |
| API: `dotnet run --project tests/AgendyDB.Api.Tests -c Release` | OK, "PASS: 53 backend assertions" |
| Web `npm run test:migrations` | OK, 0 fallos |
| Web `npm run build` | OK (solo aviso de rolldown sobre pure annotations) |
| Web `npm run lint` | OK, 0 errores, 1 warning antiguo (exhaustive-deps DirectSyncModal.tsx) |
| Versión 0.1.7 | VERSION, README raíz, package.json y package-lock.json (2 entradas) coherentes |

Regresión de @p1 (razonado leyendo los tests; no se alteró producción):
- `TestIdentityInsertSQL` exige `OBJECT_ID(N'[dbo].[T]')` literal, escape de comilla (`O''Brien`) y `!strings.Contains(q, "@p")`. La versión anterior con `@p1` fallaría por contener `@p` y no tener el literal.
- `TestSetIdentityInsertExecutesWithoutArgs` exige `len(args)==0` y ausencia de `@p` con un execer grabador. Con `@p1` el driver pasaría argumentos (sp_executesql), por lo que fallaría. Además verifica 2 ejecuciones (ON y OFF).

Bugs: ninguno. Veredicto Ronda 3: **APROBADO**.
