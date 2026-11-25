---
tags: [AgendyDB, qa]
---
# QA - funcion-reaparece-tras-sync (v0.1.6)
Proyecto: [[AgendyDB]]

## Evidencia
- `gofmt -l .` sin salida; `go vet ./...` limpio; `go test -count=1 ./...` OK (core, sqlserver, engine, migrations).
- VERSION, README ("Versión del proyecto"), apps/web/package.json y package-lock.json = 0.1.6.
- `npm run test:migrations` verde; `npm run build` OK.

## Verificación
| Criterio | Test | Resultado |
|---|---|---|
| Misma rutina con/sin corchetes, CREATE vs ALTER vs CREATE OR ALTER, tabs/CRLF, comentarios, mayúsculas no es modificada | TestCompareRoutineHeaderAndWhitespaceNotModified | OK |
| Cambio real de cuerpo/keyword/token se detecta | TestCompareRoutineRealBodyDifferenceDetected | OK |
| Literales preservados (case, espacios, `--` dentro) | TestNormalizeRoutineDefinitionPreservesLiterals | OK |
| Trigger con cabecera distinta | TestCompareTriggerHeaderNotModified | OK |
| Bordes: `--` en literal, comentarios anidados, `/* */` en literal, corchetes no simples/`]]`, `''`, literal/comentario/corchete sin cerrar, vacía | TestNormalizeRoutineEdgeCases (añadido QA) | OK |
| Definition vacía/NULL (iguales no fantasma; vacía vs cuerpo sí) | TestCompareEmptyDefinitionsNoPhantomModification (añadido QA) | OK |

## Bugs
Ninguno bloqueante. Observación menor (no regresión, severidad baja): operadores sin espacio (`a=1` vs `a = 1`) normalizan distinto, lo que podría dar un falso "modificado" (falso positivo conservador, no oculta cambios reales).

## Veredicto: **APROBADO**
