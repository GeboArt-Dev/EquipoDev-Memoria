---
tags: [agendydb, fix]
---
# Fix - Lint Web (apps/web, v0.1.1)

Proyecto: [[AgendyDB]]. Estado: CERRADO (commit c63743f).

## RCA
`npm run lint` acumulaba 170 errores preexistentes: ~150 `no-explicit-any` (respuestas de API y callbacks sin tipar en `App.tsx`, `VisualBuilder.tsx`, hook y componentes del analizador), 2 `no-useless-escape`, 6 `react-hooks/set-state-in-effect`, 3 `react-hooks/purity`, 3 `no-unused-vars`, 1 `no-useless-assignment`, 4 `prefer-const`. Origen: tipado omitido por comodidad y reglas nuevas de react-hooks 7 nunca saneadas.

## Enfoque de tipado
- Nuevo `apps/web/src/apiTypes.ts` derivado de `packages/core/domain/schema.go`: `DbColumn`, `DbNamedItem`, `DbTable`, `DbRoutine`, `RoutineDiff`, `RenamedColumn`, `ModifiedColumn`, `TableDiff`, `SchemaDiff`, `DbConnection`, `DiffOptions`, `DbSchema`, `MissingColumn`.
- `useQuery<T>` tipado; callbacks sin anotacion (inferencia); `catch` con `unknown` + `instanceof Error`; `onError: (err: Error)`.
- `DirectSyncModal`: `SyncMessage` y `SyncReport` para el payload SignalR.
- Guardas `if (!diff|selectedTable)` en mutaciones y handlers donde antes `any` ocultaba el null (antes TypeError, ahora Error/early return).
- `no-useless-escape`: `/[\[\]]/g` -> `/[[\]]/g` (misma clase de caracteres).

## Fixes de reglas react-hooks (sin cambio funcional)
- `ConnectionsForm`: efecto de sincronizacion de conexiones -> ajuste de estado durante render con marca `syncedConnections`.
- Timer de aplicacion: el reset a 0 pasa al cleanup del efecto.
- `DirectSyncModal`: reset de status/messages pasa al cleanup.
- `DatabaseSyncAnimation`: bloques y particulas aleatorios generados una vez con `useState(() => ...)`. Cambio menor: las particulas ya no se re-randomizan en cada render (antes `Math.random()` en render).
- Codigo muerto eliminado: totales `totalModifiedTable*` (solo referenciados en un bloque comentado).

## eslint-disable (1)
- `VisualBuilder.tsx` efecto de `initialMissingColumn`: `react-hooks/set-state-in-effect`. Prop tipo evento consumida una vez y limpiada por el padre (`onClearMissingColumn`); no derivable en render sin rediseñar el flujo.

## Hallazgos fuera de alcance (reportar)
- Desajuste de contrato: la UI lee `t.addedForeignKeys/deletedForeignKeys` en `modifiedTables`, pero el core emite `addedFKs/deletedFKs`; las secciones de FKs de tablas modificadas probablemente nunca se muestran. Se tipo ambos nombres sin alterar comportamiento. Requiere fix aparte.
- Warning restante: `react-hooks/exhaustive-deps` en `DirectSyncModal` (falta `onSuggestDelete`); agregarlo reconectaria SignalR en cada render del padre, se dejo.
- Aviso de build rolldown sobre comentario `/*#__PURE__*/` preexistente.

## Verificacion
- Lint: 170 errores / 1 warning -> 0 errores / 1 warning.
- `tsc --noEmit -p tsconfig.app.json` limpio; `npm run build` OK.
- `npm run test:migrations`: 3/3 unitarios + prueba de navegador PASS.
- Version `apps/web` 0.1.0 -> 0.1.1 (package.json y package-lock.json).

## Cierre
QA APROBADO y code-reviewer APROBADO (2026-11-10). Observaciones menores aplicadas (README, CLAUDE.md, bloque muerto en App.tsx, salto de línea de VERSION). Commit `c63743f` "chore: higiene del repo y lint web sin errores (v0.1.1)", sin push.
