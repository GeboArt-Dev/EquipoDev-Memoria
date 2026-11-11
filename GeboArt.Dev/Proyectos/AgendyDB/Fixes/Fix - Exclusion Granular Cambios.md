---
tags: [agendydb, fix]
---
# Fix - Exclusión granular de cambios en tabla modificada (v0.1.3)
Índice: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]]

## RCA
- `generateMutation` (apps/web/src/App.tsx) solo filtraba por claves de nivel superior (`ModifiedTable_*`, etc.).
- Las claves hijas (`AddedColumn_`, `DeletedColumn_`, `ModifiedColumn_`, `AddedForeignKey_`, `DeletedForeignKey_`, `AddedIndex_`, `DeletedIndex_`, `AddedDefault_`, `DeletedDefault_`, `AddedTrigger_`, `DeletedTrigger_`, `ModifiedTrigger_`) se registraban en `deselectedItems` pero nunca se aplicaban al payload de `/sync-preview`.
- Efecto: un elemento desmarcado (p.ej. DROP de columna o FK) seguía en el script generado. Riesgo ALTO (pérdida de datos no deseada).

## Parche
- Nuevo `apps/web/src/buildSyncPayload.ts`: función pura `buildSyncPayload(diff, deselected)`, helpers de clave compartidos (`topLevelKey`, `tableChildKey`, `getTableChildKeys`) y tabla única de subarrays/prefijos.
- Cada tabla modificada filtra sus subarrays por clave hija; si el filtrado quitó algo y no queda ningún cambio (subarrays vacíos, sin PK ni renombres, que no tienen checkbox), la tabla se excluye. Tabla sin deselecciones: mismo objeto que antes.
- `App.tsx` usa el builder, `getTableChildKeys` para el estado indeterminado y `tableChildKey` en los checkboxes (un solo formato de clave).
- Otras secciones: tablas nuevas/eliminadas, procs, vistas y funciones no tienen hijos seleccionables; sin el defecto.
- Backend verificado: `generator.go` y `pg_generator.go` iteran cada subarray de `ModifiedTables` de forma independiente (vacíos o parciales OK); el guard de ALTER solo cubre columnas/PK/renombres, y FKs, índices, defaults y triggers se emiten en sus fases aparte. `ProjectController.SyncPreview` reenvía el diff sin transformarlo.
- Nota: defaults/FKs/índices son seleccionables independientemente de su columna; desmarcar una columna añadida pero mantener su default generaría un ADD CONSTRAINT sobre columna inexistente (decisión del usuario, fuera de alcance).

## Tests
`apps/web/tests/build-sync-payload.test.mjs` (en `npm run test:migrations`, sin dependencias nuevas). Con la lógica previa (sin filtrado de hijos): 4 fail (columna eliminada, FK, índice/default/triggers, todos los hijos) y 3 pass; con el parche: 7/7. Suite total 14/14 + prueba de navegador PASS.

## Verificación
Lint 0 errores / 1 warning previo; `tsc -b` limpio; build OK; versión 0.1.2 -> 0.1.3 (VERSION, README, package.json y lock).

## Iteración 2 (QA RECHAZADO -> correcciones)
- B1: `allSelected`/`someSelected`/botón "Generar" comparaban `deselectedItems.size` con las claves de nivel superior, pero el set ahora guarda también claves hijas. Nuevo `getSelectionState(diff, deselected)` (puro): el botón se habilita si el payload no queda vacío (`hasSelectedChanges`); la maestra es `allSelected` si ninguna clave (padres e hijos) está desmarcada, indeterminada si hay cambios y no todo está marcado. `toggleAll` marca/desmarca padres e hijos.
- B2: `isParentDeselected(key, hijos, set)`: el padre se muestra y alterna como desmarcado cuando su clave o todos sus hijos lo están (indeterminado intacto cuando solo algunos).
- B3: `KEY_SEP = U+241F` en `topLevelKey`/`tableChildKey`; todas las claves de App.tsx (checkboxes, grupos, contadores, triggers vía `keyOverride` en `renderRoutineDiff`) usan los helpers.
- Tests nuevos (4) en `build-sync-payload.test.mjs`; con la lógica de la iteración 1 fallan 4/4 (B1 x2, B2, B3); con el parche 18/18 en la suite. Lint 0 errores, tsc y build OK, `git diff --check` limpio.
- Siguiente paso (fuera de alcance): default/FK/índice que depende de una columna añadida desmarcada (o DROP COLUMN con dependientes desmarcados) genera SQL que falla; requiere validación de dependencias.
