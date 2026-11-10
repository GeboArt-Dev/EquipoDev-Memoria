---
tags: [agendydb, qa]
---
# QA - Fix Version, Ejecucion SP y .gitignore

Indice: [[Proyectos/AgendyDB/Inicio]]. Fix: [[Fix - Version Ejecucion SP y Gitignore]]. Fecha: 2026-11-10. Alcance: cambios sin commitear sobre `cfae7ea`.

## Tabla de verificacion
| Criterio | Test / evidencia | Resultado |
|---|---|---|
| Version coherente en 4 sitios | VERSION=0.1.0; README raiz 0.1.0 (+changelog); apps/web package.json y lock (raiz y paquete) 0.1.0; core README 0.3.0 (componente, declarado asi) | OK |
| CLAUDE.md refleja stack real | go.mod `go 1.26.3` (CLAUDE: go 1.26); csproj net10.0; web React/TS/Vite; tests/AgendyDB.Api.Tests existe | OK |
| Comandos de CLAUDE.md funcionan | go vet/test OK; `go build ./cmd/cli` OK; `dotnet run --project tests/AgendyDB.Api.Tests -c Release` PASS 45 aserciones; `npm run test:migrations` OK; `npm run build` OK; `npm run lint` FALLA (D-1) | OK con D-1 |
| splitBatches: GO con espacios/tabs, minusculas | batches_edge_test: "go con tabs y espacios finales", "minusculas y mixto" | OK |
| splitBatches: `GO 5` | No se soporta: no se separa y llega al servidor (error de sintaxis de SQL Server). Igual que el regex previo | OK (D-2 informativo) |
| Comentarios anidados `/* /* */ */` | "comentario anidado" | OK |
| `--` final sin salto / GO final sin salto / CRLF y CR | tests de borde | OK |
| N'..' multilinea con GO | "literal unicode N" | OK |
| Literal, corchete y comentario sin cerrar | sin bucle infinito, sin perdida de texto (1 lote) | OK |
| Sin regresion vs regex previo | TestSplitBatchesMatchesLegacyOnPlainScripts (4 scripts planos, resultado identico) | OK |
| apply.go: ApplyProcedure / ScriptExecutor | apply_test.go (DDL ambos motores, AST invalido no ejecuta, error propagado) | OK |
| .gitignore UTF-8 sin BOM/LF | `file`: ASCII text; 0 bytes NUL; 0 CR; sin BOM | OK |
| .gitignore sin perdida de patrones | HEAD decodificado (UTF-8 + bloque UTF-16LE): 0 patrones faltantes; anadidos solo `.tete360-init.json` y `/apps/api/obj/Debug`, ya presentes como UTF-16 en HEAD (mal alineados) | OK |
| check-ignore | `[Bb]in/` (linea 56), `[Oo]bj/` (57), `*.db` (58), `*.db-wal` (60), `.tete360-init.json` (63), node_modules y dist via apps/web/.gitignore | OK |

## Comportamiento diferente al regex previo (intencional, mejora)
- GO con indentacion (`  GO`) ahora separa (como sqlcmd); antes no.
- CR suelto se normaliza a salto; antes solo CRLF.
- Comentario de bloque sin cerrar absorbe los `GO` posteriores (antes se separaban); el servidor rechazaria igualmente el lote.

## Tracked bajo apps/api/bin/Debug/net10.0/ (5 archivos)
deps.json, runtimeconfig.json, staticwebassets.endpoints.json, appsettings.json, appsettings.Development.json. Busqueda de pwd/password/user id/server/token/secret: 0 coincidencias. Unica clave sensible-tipo: `ConnectionStrings.DefaultConnection` en appsettings.json, con forma `Data Source=...` (SQLite local, sin credenciales). Sin secretos. Siguen rastreados pese a `[Bb]in/` (artefactos de build; recomendado `git rm --cached`, decision del dueno).

## Defectos
- D-1 (Baja, preexistente, no regresion): `npm run lint` en apps/web falla con 170 errores (no-explicit-any, no-useless-escape; src/App.tsx 110, VisualBuilder.tsx 31, etc.); ningun archivo de src fue modificado. CLAUDE.md lista el comando como valido: quitarlo o anotar que falla hasta limpiar lint.
- D-2 (Info): `GO 5` no se rechaza de forma explicita; falla en el servidor con error de sintaxis. Sin cambio respecto a antes.
- D-3 (Info): `gofmt -l .` (en CLAUDE.md) lista 11 archivos Go preexistentes sin formatear (cmd/cli/main.go, connectors/*, domain, engine/*); no es regresion, pero el comando no es "verde".

## Suites
- `go vet ./...` OK; `go test -count=1 ./...` OK (core, connectors/sqlserver, migrations; unico modulo Go: packages/core).
- Web: test:migrations 3/3 + prueba de navegador PASS; build OK (warnings de rolldown); node_modules presente.
- API: `dotnet build apps/api -c Release` 0 errores (4 warnings); tests PASS 45 aserciones.
- No se ejecuto SQL contra servidor (sin PARSEONLY; cubierto por tests unitarios del splitter).

## Tests anadidos
`packages/core/connectors/sqlserver/batches_edge_test.go` (12 casos de borde + comparacion con regex legacy). Sin cambios en codigo de produccion.

## Veredicto: **APROBADO**
Sin defectos bloqueantes ni regresiones; D-1/D-3 preexistentes, a criterio del dueno.
