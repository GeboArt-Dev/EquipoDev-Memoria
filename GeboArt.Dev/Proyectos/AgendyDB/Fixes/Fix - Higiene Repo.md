---
tags: [agendydb, fix]
---
# Fix - Higiene Repo (v0.1.1)

Inicio: [[AgendyDB]]

## 1. .vscode sin ignorar
- RCA: `.vscode/` no figuraba en `.gitignore` y aparecía como no rastreado.
- Fix: añadido `.vscode/` al `.gitignore` (UTF-8, LF).
- Verificación: `git check-ignore -v .vscode/settings.json` -> `.gitignore:66:.vscode/`.

## 2. Artefactos de bin rastreados
- RCA: 5 archivos de `apps/api/bin/Debug/net10.0/` (deps.json, runtimeconfig.json, staticwebassets.endpoints.json, appsettings.json, appsettings.Development.json) se añadieron al índice antes de que `[Bb]in/` los ignorara.
- Fix: `git rm --cached` (archivos conservados en disco).
- Verificación: `git ls-files apps/api/bin apps/api/obj` vacío; `git ls-files -ci --exclude-standard` vacío.

## 3. Deuda gofmt
- RCA: 11 archivos Go sin formatear (cmd/cli/main.go, connectors/interfaces.go, postgres_connector.go, sqlserver_connector.go, domain/schema.go, engine/data_sync, differ, direct_sync, generator, pg_generator, topo_sort).
- Fix: solo `gofmt -w`, sin cambios de lógica.
- Verificación: `gofmt -l .` vacío; `go vet ./...` OK; `go test -count=1 ./...` OK; `go build ./cmd/cli` OK.

## Versión
0.1.0 -> 0.1.1 (parche): `VERSION`, README raíz, CLAUDE.md (nota gofmt retirada). `apps/web/package.json`/lock a 0.1.1 lo hace frontend-dev.

## Cierre
QA APROBADO y code-reviewer APROBADO (2026-11-10). Observaciones menores aplicadas (README, CLAUDE.md, bloque muerto en App.tsx, salto de línea de VERSION). Commit `c63743f` "chore: higiene del repo y lint web sin errores (v0.1.1)", sin push.
