---
tags: [agendydb, fix]
---
# Fix - Version, ejecucion de SP y .gitignore

Indice: [[Proyectos/AgendyDB/Inicio]]. Fecha: 2026-11-10. Commit 1 (motor SP v0.2.1): `cfae7ea`. Estado global: pendiente de QA y review.

## 1. Version del proyecto (hecho)
- RCA: sin CLAUDE.md ni fuente unica; la version del proyecto solo estaba en el README raiz (0.0.1) y `apps/web/package.json` (0.0.1); el repo no tiene tags git. El README de core lleva su propio changelog (componente).
- Parche: `VERSION` = 0.1.0 (fuente unica), README raiz (0.1.0 + changelog; corregido ".NET 8" a ".NET 10" segun csproj), `apps/web/package.json` y lock a 0.1.0 (existe frontend JS, por eso package.json es valido), `CLAUDE.md` raiz con stack real, comandos y las lineas de memoria. Feature nueva => minor: 0.0.1 -> 0.1.0. Core queda en 0.3.0 como componente.

## 2. Ejecucion de procedimientos (parcial; parte detenida)
- RCA: no hay splitter por `;`. (a) `connectors/sqlserver ExecuteScript` cortaba lotes con `(?im)^GO\s*$`, que tambien corta una linea `GO` dentro de comentario de bloque, literal multilinea o `[identificador]`, corrompiendo cuerpos de SP. (b) PostgreSQL envia el script completo (protocolo simple, sin args): `$$...$$`, `;` y `--` ya funcionaban, sin cambio. (c) `migrations.ValidateSQL` rechaza procedimientos/PL-pgSQL por diseno (whitelist; lexer ni siquiera admite `@`).
- Parche: `connectors/sqlserver/batches.go` (`splitBatches`, lexico) usado por `ExecuteScript`; `core.ApplyProcedure` + `ScriptExecutor` (`apply.go`) conectan `GenerateSQL` con `ExecuteScript`.
- Tests: `batches_test.go` (9 casos: SP con `;` y `--`, GO entre lotes, GO en comentario/cadena/corchetes, comilla escapada, vacio; los casos de comentario y cadena dan 2 lotes con el regex previo) y `apply_test.go` (DDL de ambos motores llega intacto, AST invalido no llega al ejecutor, error propagado). `go vet` y `go test -count=1 ./...` en verde.
- DETENIDO: abrir el runner de scripts versionados (`migrations`) a procedimientos exige ampliar gramatica y politica de seguridad (se declara "no sandbox", lista de rechazados). Requiere decision/ADR del dueño.

## 3. .gitignore (hecho)
- RCA: el archivo mezclaba UTF-8 con un bloque final en UTF-16LE (`[Bb]in/`, `[Oo]bj/`, `*.db`, `*.db-shm`, `*.db-wal`) duplicado de lineas UTF-8 ya presentes (lineas 56-60); los patrones UTF-16 no tenian efecto pero los UTF-8 equivalentes si.
- Parche: reescrito en UTF-8 sin BOM, LF, sin duplicados, todos los patrones conservados. `git check-ignore -v` confirma `*.db`, `*.db-wal`, `*.db-shm`, `bin/`, `obj/`, `*.exe`, `.tete360-init.json`.
- Aviso: 5 archivos rastreados bajo `apps/api/bin/Debug/net10.0/` coinciden con `[Bb]in/` (ya ocurria antes); no se tocaron.

## Cierre
- QA: APROBADO.
- Code Review: APROBADO (0 bloqueantes). Obs 1 (CR suelto conservado, solo `\r\n`->`\n`) y obs 2 (nota de deuda gofmt/lint en CLAUDE.md) aplicadas; obs 3 (`.vscode/` y `apps/api/bin/`) pendiente del dueño.
- Punto detenido: whitelist de `migrations.ValidateSQL` (rechaza procedimientos con cuerpo procedural); requiere /dev + ADR.
- Commit 2: `6c519d63f810c3704d40d6c0029a8fbd9c189a1e` (sin push).
