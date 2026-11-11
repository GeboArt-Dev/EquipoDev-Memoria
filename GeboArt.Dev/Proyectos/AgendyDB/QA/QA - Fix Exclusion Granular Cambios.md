---
tags: [agendydb, qa]
---
# QA - Fix Exclusión Granular de Cambios (v0.1.3, /devfix)
Índice: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]] · Fix: [[Proyectos/AgendyDB/Fixes/Fix - Exclusion Granular Cambios|Fix - Exclusion Granular Cambios]]

Alcance: cambios sin commitear sobre HEAD 2d7acad (App.tsx, buildSyncPayload.ts, test, versión). Sin modificar código de producción ni el árbol/índice git.

## Suites
| Suite | Resultado |
|---|---|
| `npm run lint` (apps/web) | 0 errores, 1 warning previo (DirectSyncModal.tsx:118) |
| `npx tsc --noEmit -p tsconfig.app.json` | OK |
| `npm run build` | OK |
| `npm run test:migrations` | 14/14 (incluye 7 de build-sync-payload) |
| `go test -count=1 ./...` (packages/core) | OK |

## Verificación (criterio -> test -> resultado)
| Criterio | Test asociado | Resultado |
|---|---|---|
| Hijo desmarcado (col/FK/índice/default/trigger, 12 tipos) no viaja en el payload | build-sync-payload.test.mjs casos 2-4; barrido propio en scratchpad con clave generada por `tableChildKey` | OK |
| Claves de checkbox == claves del payload en los 12 tipos | Revisión de diff: los 12 checkboxes usan `tableChildKey` con el mismo prefijo que `CHILD_FIELDS`; FK vía `addedFKs/deletedFKs` coincide con `getForeignKeyChanges` | OK |
| Nombres con puntos/espacios/esquema no dbo | Barrido propio: tabla `my sch.ema`.`Ord.er s`, columna `Skip.Col`; generada la misma clave en ambos lados | OK |
| Sin desmarcados, payload idéntico al previo | caso 1 (deepEqual con lógica legada) | OK |
| Todos los hijos desmarcados excluye la tabla; PK/renombres la conservan | casos 5 y 6 | OK |
| Estado indeterminado/marcado del padre | Revisión: `childrenKeys` = `getTableChildKeys(t)` (mismo orden/conjunto que antes); `toggleSelection` y `isIndeterminate` sin cambios | OK |
| Round-trip backend con subarrays parciales/vacíos (SQL Server) | Go temporal en scratchpad con payload real del builder (JSON -> `domain.SchemaDiff` -> `NewScriptGenerator`): el script parcial omite DROP COLUMN DropMe, DROP FK/IX/DF/TRIGGER desmarcados (DROP 10 -> 1) y solo emite lo marcado; SourceTable preservado | OK |
| Round-trip PostgreSQL (`pg_generator`) | Mismo payload parcial: solo KeepMe/Keep Col/Mod/DF_a/IX_a/FK_a | OK |
| Payload con tabla excluida por completo | Script solo con cabecera, sin errores | OK |
| T-SQL válido | `sqlcmd -S GeboArtDev -E -C -b` con `SET PARSEONLY ON` sobre 4 scripts (full, partial, onlyMod, all): 0 errores | OK |
| "Seleccionar todo / deseleccionar todo" y botón Generar con hijos desmarcados | Revisión App.tsx:852-853, 1242 | FALLA (ver B1) |

## Bugs
### B1 (Media) Contador `deselectedItems.size` mezcla claves hijas con claves de nivel superior
- Archivos: `apps/web/src/App.tsx:852-853` (`allSelected`/`someSelected`) y `:1242` (`disabled={... deselectedItems.size === allKeys.length}`). `allKeys` solo contiene claves de nivel superior (`getAllKeys`, :828-843), pero `deselectedItems` ahora incluye claves hijas que ya afectan al payload.
- Pasos: comparar con un diff de 1 sola tabla modificada (allKeys.length = 1) con 2 columnas añadidas; desmarcar solo 1 columna (size = 1).
- Esperado: botón "Generar Script" habilitado (queda 1 columna marcada) y casilla maestra indeterminada.
- Obtenido: botón DESHABILITADO (1 === 1). Inversa: desmarcar un padre añade padre + hijos (size > allKeys.length), el botón no se deshabilita aunque no quede nada y la casilla maestra no queda indeterminada con muchos hijos desmarcados.
- Origen previo (el conteo ya existía), pero antes los hijos no afectaban al resultado; con el parche pasan a ser el flujo principal del fix. Corrección sugerida: derivar habilitado/estado maestro de `buildSyncPayload(diff, deselectedItems)` (vacío = deshabilitado) y de claves top-level únicamente.

### B2 (Baja) Padre marcado cuando todos los hijos están desmarcados
- Al desmarcar manualmente todos los hijos, el padre sigue "marcado" (indeterminado solo si algunos pero no todos) aunque el payload excluye la tabla. Inconsistencia visual; sin riesgo de datos.

### B3 (Baja/teórico) Colisión de formato de clave
- `Prefix_schema.tabla.hijo` con puntos en identificadores: (schema dbo, tabla `a.b`, columna `c`) vs (dbo, `a`, columna `b.c`) generan la misma clave. Extremadamente improbable; mismo patrón ya existía para tablas (`schema.name`). Sugerido: separador no válido en identificadores (p.ej. `\u0000` o JSON.stringify de tupla). Los prefijos distintos evitan colisión entre tipos de hijo.

## Pendiente declarado: default/FK/índice dependiente de columna añadida desmarcada
- Confirmado por lectura del generador: se emiten fases separadas (defaults/índices/FKs) sin comprobar la columna. Desmarcar columna añadida y mantener su default/índice/FK produce `ADD CONSTRAINT/CREATE INDEX` sobre columna inexistente: falla en ejecución. Recíproco: DROP COLUMN seleccionado con su índice/FK/default eliminado desmarcado también falla en el motor.
- Clasificación: riesgo MEDIO-BAJO, fallo ruidoso (no pérdida silenciosa de datos), pero `XACT_ABORT ON` sin `BEGIN TRAN` y lotes `GO` => los lotes previos ya aplicados quedan confirmados (aplicación parcial). Recomendación: bloquear/avisar en UI (auto-desmarcar o advertir dependientes por `columnName`/`columns`) en un fix posterior; no bloquea esta entrega.

## Veredicto iteración 1: **RECHAZADO**
Motivo único: B1 (UI deshabilita Generar en un caso común tras la exclusión granular, ya que el conteo mezcla claves). El parche central (`buildSyncPayload`, claves, round-trip SQL Server/PG, parse T-SQL) es correcto. Tras corregir B1 (cambio de una línea) basta re-QA corto.

Artefactos temporales: scratchpad `qa-granular` (fuera del repo).

---
# Iteración 2 (re-validación de B1, B2, B3)

## Suites
lint 0 errores/1 warning previo; `tsc --noEmit -p tsconfig.app.json` OK; build OK; `test:migrations` 18/18; `go test -count=1 ./...` OK.

## Verificación
| Criterio | Test / evidencia | Resultado |
|---|---|---|
| B1: 1 tabla, 2 columnas, desmarcar 1 -> Generar habilitado, maestra indeterminada | `getSelectionState`: hasSelectedChanges=true, someSelected=true, payload con 1 tabla (scratchpad it2.mjs + tests nuevos) | OK |
| B1: padre desmarcado -> maestra vacía y botón deshabilitado según payload | has=false, all=false, some=false; botón `!hasSelectedChanges` (App.tsx:1217) | OK |
| B1: toggleAll marca/desmarca padres e hijos | `setDeselectedItems(allSelected ? new Set(allKeys) : new Set())`, allKeys incluye hijos; tras deseleccionar todo: has=false | OK |
| B2: todos los hijos desmarcados -> padre desmarcado | `isParentDeselected` en renderCheckbox y toggleSelection; true y payload vacío | OK |
| B3: colisión (dbo,`a.b`,c) vs (dbo,`a`,`b.c`) | separador `␟`: claves distintas | OK |
| Otras secciones (tablas nuevas/eliminadas, procs, vistas, funciones) | Todas las claves vía `topLevelKey` (checkbox, contadores, getKeysForGroup, payload); sin restos de plantillas `_${` salvo `diff_${key}` (expand) | OK |
| `keyOverride` no rompe rutinas no-trigger | ModifiedFunction/Proc/View usan `topLevelKey` por defecto; solo ModifiedTrigger pasa `tableChildKey` (igual al del payload) | OK |
| Round-trip Go + PARSEONLY | Payloads regenerados con el nuevo builder: SQL Server y PG byte a byte idénticos a la iteración 1 (cmp) -> PARSEONLY previo sigue válido | OK |

## Observaciones menores (no bloquean)
- M1: padre con PK/renombres sin checkbox y todos los hijos desmarcados aparece desmarcado pero el payload conserva la tabla por la PK. Inconsistencia visual poco probable.
- M2: padre desmarcado y luego un hijo marcado: el hijo se muestra marcado pero la tabla sigue excluida (el padre manda; semántica previa).
- Pendiente de dependencias (columna añadida desmarcada con default/FK/índice marcado) sin cambios: riesgo medio-bajo, fix posterior.

## Veredicto iteración 2: **APROBADO**
