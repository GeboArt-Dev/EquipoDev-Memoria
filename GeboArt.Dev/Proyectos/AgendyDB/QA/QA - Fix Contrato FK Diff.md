---
tags: [agendydb, qa]
---
# QA - Fix Contrato FK Diff (v0.1.2)
Proyecto: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]] | Fix: [[Proyectos/AgendyDB/Fixes/Fix - Contrato FK Diff|Fix - Contrato FK Diff]]

| Criterio | Test asociado | Resultado |
|---|---|---|
| UI lee addedFKs/deletedFKs y cuenta | foreign-key-changes.test.mjs (caso 1) | OK |
| Sin FKs: listas vacías, count 0 | caso 2 | OK |
| Tabla con solo FKs no se filtra (count>0) | caso 3 (añadido por QA) | OK |
| Nombres legados addedForeignKeys/deletedForeignKeys ya no se leen (regresión) | caso 4 (añadido por QA) | OK |
| Todos los usos de FK de tablas modificadas en App.tsx pasan por el helper (filtro L1106, conteo L1505, claves L1513-1514, 2 listados L1587-1607) | revisión estática + grep: 0 restos de addedForeignKeys/deletedForeignKeys en apps/ y packages/ | OK |
| Round-trip a generate-script | revisión: sync-preview reenvía el diff sin DTO tipado (ProjectController.cs:42-58); generator.go:65-74 y pg_generator.go:57-63 leen DeletedFKs/AddedFKs; la UI envía la tabla modificada completa con esos nombres | OK |

Resultados: lint 0 errores (1 warning preexistente en DirectSyncModal.tsx:118); tsc OK; build OK; test:migrations 7/7 + browser OK; go test core OK.
Humo de UI con diff simulado: no ejecutado (sin harness de mock para ComparisonView); cubierto por tests del helper y revisión estática.

## Bugs / observaciones
- Sin defectos bloqueantes.
- Obs. (preexistente, no regresión, baja): la selección granular de FKs (claves AddedForeignKey_/DeletedForeignKey_) solo afecta casillas; el payload filtra por ModifiedTable_ completo (App.tsx:561), así que desmarcar una FK individual no la excluye del script.
- Obs. menor: `getForeignKeyChanges(t)` se invoca varias veces por render (App.tsx:1513-1514, 1587-1607); sin impacto funcional.
- Incidente QA: un `git stash` accidental durante la revisión fue revertido con `stash pop` inmediato; árbol de trabajo verificado idéntico (6 modificados + 2 nuevos).

Archivos de test modificados por QA: apps/web/tests/foreign-key-changes.test.mjs (+2 casos).

## Veredicto: **APROBADO**
