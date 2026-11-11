---
tags: [agendydb, fix]
---
# Fix - Contrato FK Diff (v0.1.2)

Proyecto: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]]. Estado: implementado, pendiente QA y review (sin commit).

## RCA
- El core emite `addedFKs`/`deletedFKs` (`packages/core/domain/schema.go:145-146`, poblados en `engine/differ.go:400-401`); la API no los renombra.
- La UI (`App.tsx`) leía `addedForeignKeys`/`deletedForeignKeys`, siempre `undefined`: los cambios de FK de tablas modificadas no se mostraban, no contaban en `totalChanges` y una tabla solo con cambios de FK se filtraba fuera.
- `TableDiff` en `apiTypes.ts` declaraba ambos juegos de nombres, lo que ocultó el error de tipos.

## Parche
- Nuevo `apps/web/src/foreignKeyChanges.ts` (`getForeignKeyChanges`: lista y cuenta usando `addedFKs`/`deletedFKs`); `App.tsx` lo usa en filtro, conteo, claves de selección y listados.
- `TableDiff` conserva solo `addedFKs`/`deletedFKs`. Core y API sin cambios. Grep en `apps/web` y `apps/api`: sin más usos de los nombres erróneos.

## Test
- `apps/web/tests/foreign-key-changes.test.mjs` (añadido a `npm run test:migrations`, runner `node --test`). Con la lectura de nombres erróneos: 1 fail; con el parche: 2/2 pass.

## Verificación
Lint 0 errores / 1 warning previo; `tsc --noEmit -p tsconfig.app.json` limpio; `npm run build` OK; tests node 5/5. Versión 0.1.1 -> 0.1.2 (VERSION, README, package.json y lock).

## Cierre
Commit `2d7acad` en rama Development (2026-11-10), `fix(web): leer addedFKs/deletedFKs del diff del core (v0.1.2)`. QA y code-reviewer APROBADOS; sin push.
