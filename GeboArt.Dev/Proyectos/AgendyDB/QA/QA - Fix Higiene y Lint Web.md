---
tags: [agendydb, qa]
---
# QA - Fix Higiene y Lint Web (v0.1.1)

Proyecto: [[AgendyDB]] | Fixes: [[Proyectos/AgendyDB/Fixes/Fix - Higiene Repo|Fix - Higiene Repo]], [[Proyectos/AgendyDB/Fixes/Fix - Lint Web|Fix - Lint Web]]
Fecha: 2026-11-10. Rama Development, HEAD 6c519d6, cambios sin commitear.

## Veredicto
- **Fix A (Higiene): APROBADO**
- **Fix B (Lint Web): APROBADO** (1 hallazgo menor sin bloqueo, 1 hallazgo fuera de alcance confirmado)

## Verificación Fix A
| Criterio | Test asociado | Resultado |
|---|---|---|
| 11 Go solo cambian formato | `gofmt` de cada archivo de HEAD comparado byte a byte (`cmp`) con el árbol de trabajo: 11/11 idénticos | OK |
| `gofmt -l .` vacío | `gofmt -l .` en packages/core | OK |
| `git ls-files -ci --exclude-standard` vacío | ejecutado | OK |
| 5 archivos bin/Debug fuera del índice y en disco | `git status` (5 `D ` staged) + `ls apps/api/bin/Debug/net10.0` | OK |
| `.vscode/` ignorado | diff `.gitignore` | OK |
| `dotnet build` sin esos archivos | `dotnet build apps/api -c Release`: 0 errores, 4 warnings | OK |
| VERSION / README / package.json / lock en 0.1.1 | VERSION=0.1.1, README, package.json y package-lock.json (líneas 3 y 9) | OK |
| CLAUDE.md sin nota gofmt | diff CLAUDE.md | OK |

Nota: `git diff -w --stat` muestra 51 inserciones en generator.go (gofmt reajusta indentación/continuaciones); `cmp` contra `gofmt(HEAD)` confirma que no es lógica.

## Verificación Fix B
| Criterio | Test asociado | Resultado |
|---|---|---|
| ESLint 0 errores | `npm run lint`: 0 errores, 1 warning (DirectSyncModal.tsx:118, exhaustive-deps `onSuggestDelete`, justificado) | OK |
| Tipos | `npx tsc --noEmit -p tsconfig.app.json` exit 0 | OK |
| Build | `npm run build` OK (avisos de rolldown sobre `/*#__PURE__*/` en dependencias, no del código) | OK |
| Tests web | `npm run test:migrations`: fail 0, PASS todos los escenarios | OK |
| ConnectionsForm sincroniza en render | Humo UI: al abrir Conexiones los inputs se rellenan (Orig/dbS/S1, Dest/dbT/T1), sin bucle ni warning de React. Solo llama setState locales (no `onOptionsChange`), la marca `syncedConnections` evita bucle. Equivalente al efecto previo (React Query mantiene referencia estable con datos iguales) | OK |
| Reset de temporizador de aplicar en cleanup (App.tsx:798-811) | Revisión: cleanup corre en cada cambio de `isPending`, deja `applyDurationMs=0` igual que el else previo | OK |
| DirectSyncModal reset en cleanup (DirectSyncModal.tsx:~108-110) | Revisión: reset al cerrar/cambiar jobId/apiBase; arranque inicial ya en 'connecting'/[]; `isMounted` y `connection.stop()` intactos, sin reconexiones nuevas (deps sin cambios). Mismo alcance de reset que antes (status y messages) | OK |
| DatabaseSyncAnimation partículas una vez | Revisión: initializer perezoso; antes se re-randomizaban en cada render (parpadeo con `timeMs`), ahora estables. Mejora | OK |
| Guardas `if (!diff)` / `if (!selectedTable)` | Revisión: solo añaden throw/return en estados que antes habrían lanzado TypeError | OK |
| Regex `/[[\]]/g` vs `/[\[\]]/g` | `source` distinto, mismo resultado en prueba (`'[dbo].[a]x['`); sin flag u/v, clase equivalente `[` y `]` (ScriptAnalyzerPanel y useScriptAnalyzer) | OK |
| apiTypes.ts vs core/DTO | Column, PrimaryKey, ForeignKey, Index, DefaultConstraint, Trigger, Table, SchemaDiff, TableDiff, RoutineDiff, RenamedColumn, ModifiedColumn concuerdan con `domain/schema.go` (campos y nombres JSON); DbConnection concuerda con `ProjectConnection` salvo que la API expone `connectionString` descifrada (no hay DTO tipado). `DbNamedItem` es una unión laxa con todo opcional | OK |
| Humo UI (Vite dev + Puppeteer, API mockeada) | Dashboard, Conexiones, Constructor Visual, Comparación (diff con +2/-1/~1, secciones), Historial cargan sin errores de consola de las pantallas tocadas | OK |

### Humo UI: alcance
Vite en :5199, API en :5055 interceptada con respuestas simuladas (no se levantó API/SQL reales). Un `PAGEERROR ... reading 'label'` apareció al abrir "Scripts versionados": ScriptMigrationsView.tsx no está en el diff y mi mock devolvía `[]` donde espera otra forma; es artefacto del mock, no defecto.

## Hallazgo fuera de alcance: claves FK (CONFIRMADO, no corregido)
- Core emite `addedFKs` / `deletedFKs`: `packages/core/domain/schema.go:145-146` (`json:"addedFKs"`, `json:"deletedFKs"`); poblados en `packages/core/engine/differ.go:400-401`. La API no renombra (sin referencias FK en apps/api).
- La UI lee `addedForeignKeys` / `deletedForeignKeys`: `apps/web/src/App.tsx:1105, 1513, 1520-1521, 1595, 1599, 1611, 1615`.
- Consecuencia: los cambios de FK no se listan ni se cuentan en la tabla modificada de la comparación (el contador y las secciones de FK quedan en 0). Preexistente (HEAD ya leía esos nombres); `apiTypes.ts:78-82` lo documenta con ambos campos. Severidad: Alta funcional, fuera de alcance de este fix. Reproducción: comparar dos esquemas cuya única diferencia es una FK; la UI muestra la tabla sin la FK (el humo con `addedFKs:[{name:'FK1'}]` no la mostró).

## Bugs / observaciones
| # | Ubicación | Descripción | Severidad |
|---|---|---|---|
| 1 | apps/web/src/App.tsx:1171-1179 | Bloque comentado `/* modifiedTablesDetailsNode */` referencia `totalModifiedTableAdds/Dels/Mods`, cuyas declaraciones se eliminaron. Código muerto: si se descomenta no compila. | Baja, no bloqueante |
| 2 | README.md | La entrada 0.1.1 solo describe la higiene; no menciona Fix B (lint web 170 -> 0, apiTypes.ts). | Baja, documental |

Sin defectos bloqueantes.

## Resultados de suites
| Suite | Resultado |
|---|---|
| `npm run lint` (apps/web) | 0 errores, 1 warning |
| `npx tsc --noEmit -p tsconfig.app.json` | OK |
| `npm run build` | OK |
| `npm run test:migrations` | OK, fail 0 |
| `go vet ./...` | limpio |
| `go test -count=1 ./...` | ok (core, connectors/sqlserver, migrations) |
| `go build ./cmd/cli` | OK |
| `dotnet build apps/api -c Release` | 0 errores, 4 warnings |
| `dotnet run --project tests/AgendyDB.Api.Tests -c Release` | PASS: 45 backend assertions |
| `gofmt -l .` / `git ls-files -ci --exclude-standard` | vacíos |

No se modificó código de producción ni README (no se actualiza: el fix no añade funciones/hooks nuevos públicos; sugerencia del bug 2 queda para el dev).
