---
tags: [TETE360, qa]
tipo: qa
proyecto: TETE360
version: "0.10.1"
fecha: 2026-11-26
veredicto: APROBADO (vuelta 2)
---

# QA - Telemetría Creativa Robustez (v0.10.1)

Proyecto: [[Proyectos/TETE360/TETE360]] · Fix: [[Fix - Telemetria Creativa Robustez v0101]] · Origen: [[Review - Fabrica Creativa Multimodal y Telemetria Fase 2]]

## Veredicto: **APROBADO**

## Verificación por hallazgo
| Hallazgo | Test asociado | Resultado |
|---|---|---|
| I-1 candidatos por par independientes del orden | `I-1` (c1/c2 ambos órdenes, deepEqual, impresiones 5100) + exploratoria 3 creativos x 4 permutaciones | OK |
| I-2 `toNumber` coma decimal / miles / ambiguos | `I-2` + exploratoria (25 formatos) | OK |
| I-3 delimitadores `,` `;` tab y PARSE_ERROR sin columnas de métricas | `I-3` + exploratoria | OK |
| I-4 fallo/timeout ffmpeg baja a [Probable] con advertencia | `I-4` (timeout, exit 1, control sin fallo) + exploratoria | OK |
| I-5 recursión en Proyectos, solo `Proyectos/<P>/Inicio.md` permitido, case-insensitive | `I-5` (tmp vault) + test "Bóveda real" | OK |

Los tests nuevos fallarían sin el parche: I-1 compara orden directo/inverso (el código viejo conservaba la primera fila); I-2 afirma `'3,2'`→3.2 (antes 32) y PARSE_ERROR; I-3 exige 1 fila con columnas (antes una sola columna) y PARSE_ERROR; I-4 exige [Probable] ante runner fallido (antes [Seguro]); I-5 exige detectar `Sub/Inicio.md` y `Proyectos/inicio.md` (antes sin recursión).

## Comandos
- `npm run package`: OK (139 archivos, 18 roles, 23 skills).
- `npm test`: tests 171, pass 171, fail 0, cancelled 0, skipped 0.
- `npm run security:scan`: exit 0.
- "Graph View Obsidian: Bóveda real": pasa tras el renombrado a `Portal Institucional.md`.
- Versión 0.10.1 coherente: `package.json` (0.10.1), README (enlaces `v0.10.1` de zips y sha256, sin referencias a 0.10.0), CHANGELOG (`## [v0.10.1] - 2026-11-26`).

## Pruebas exploratorias (script en scratchpad, fuera del repo)
- toNumber (vía `normalizeRow`): `3,2`→3.2; `1.234,56`→1234.56; `1,234.56`→1234.56; `1,234`→1234; `-3,2`→-3.2; `-1,234`→-1234; `0,500`→0.5; `12,345,678`→12345678; `$1,234.50`→1234.5; `3,20%`→3.2; vacío/espacios→null (sin valor); `1,2,3`, `1.2.3`... `1,234,56`, `12,34.5`→PARSE_ERROR; `1.234.567`→1234567.
- CSV `;` con coma decimal mezclada (`12,50`, `3,2`, `"1,5"`) se normaliza correctamente; `"1.234"` con `;` → 1.234 (decimal).
- Cabecera entre comillas: `"creative_id","impressions","spend, usd"` y `"creative;id";...` se detectan sin confundir delimitadores internos.
- Sin columnas conocidas (`foo|bar`) → PARSE_ERROR; cabecera comillada `"impressions";"clicks"` se lee bien.
- I-1: 3 creativos en el mismo par, 4 órdenes distintos → salida idéntica (ITERAR sobre 5600 impresiones); dos pares distintos se mantienen separados.
- I-4: 0 cortes reales con exit 0 → [Seguro] sin advertencia; exit 1, timeout ETIMEDOUT y runner `undefined` → [Probable] + 1 advertencia; 2 cortes → total_cuts 2 [Seguro]. `detectSceneCuts` conserva su API (`[]`).

## Defectos
Ninguno bloqueante ni importante. Observaciones menores (no bloquean):
- O-1 (Baja): `"1.234"` con delimitador `;` o tab se interpreta como 1.234, no 1234 (locale es-ES de miles con punto). Ambigüedad inherente; el mensaje de PARSE_ERROR ya recomienda punto decimal. `scripts/creative-telemetry.mjs` (`toNumber`, rama sin coma).
- O-2 (Baja, preexistente): filas CSV con más campos que cabeceras se truncan en silencio y negativos se recortan a 0 con `Math.max(0, ...)` en `normalizeRow`.

---

## Vuelta 2 (2026-11-26)

### Veredicto Vuelta 2: **APROBADO** (1 observación Menor no bloqueante)

### Verificación por punto
| Punto | Test / evidencia | Resultado |
|---|---|---|
| 1 Bloqueante: `buildHypothesisCandidates` recibe `config` (creative-telemetry.mjs:677, 690, 877) | `I-1b` + `pair.json` del revisor (2x3000 imp, minImpressions 10000): filas y candidato `MUESTRA_INSUFICIENTE [Especulando]` promotable=false | OK |
| 2 Importante: miles con punto bajo `;`/tab (:254-259) | `I-3b` + `es2.csv` (1.500.000, 600.000, "1.500,00" -> ITERAR [Probable], ROAS 1.2/1.25, sin ESCALAR [Seguro]) + tab "1.200"->1200, "600.000"->600000 | OK |
| 3 Menor: fila con más campos que cabecera -> PARSE_ERROR (:246-248) | `I-3c` + exploratoria (11 campos vs 10) | OK |
| 4 Menor: filtro Inicio.md raíz por path.resolve (memoria-accessibility.mjs:166) | `I-5b` (en Windows solo rama case-insensitive) | OK (rama sensible a mayúsculas no verificable en Windows) |

Regresión de I-1b: llamando `buildHypothesisCandidates(rows, byAngle)` SIN config (código anterior) sobre `pair.json` con minImpressions 10000 da `ESCALAR [Seguro] promotable=true`; con config da `MUESTRA_INSUFICIENTE [Especulando] promotable=false`. El test detecta la regresión.

### Exploratorio
- Umbrales personalizados (`targetRoas` 5/1/4, `breakevenRoas` 0.5/2, `hookThreshold` 0.5/0.2, `holdThreshold` 0.2/0.1, `targetCpa` 1) sobre 3 filas/2 ángulos/3 hooks: filas, `by_angle`, `by_hook` y candidatos coherentes en las 6 configuraciones (misma clasificación por entidad; con hook 0.5 todo pasa a ITERAR en las 4 vistas).
- Par de 2 creativos x 6000 imp: minImpressions 10000 -> filas MUESTRA_INSUFICIENTE, candidato ESCALAR [Seguro] (el agregado 12000 imp supera el mínimo; diseño I-1, observación: fila y candidato difieren por construcción); minImpressions 1000 -> ESCALAR/ESCALAR; con targetRoas 20 -> ITERAR [Probable] en ambos (config propagada).
- Formato regional con `;`: "-1.200,50" -> 0 (clamp de negativos previo); "1.200%" -> 1200; "$1.200" -> 1200; "12.34" -> 12.34; "1.2" -> 1.2; "1.234.56" -> PARSE_ERROR; "1.200,50" entre comillas -> 1200.5; "3,2" -> 3.2; "12,5%" -> 12.5; celdas vacías -> 0; delimitador dentro de comillas ("c;1") preservado; tab "1.200"->1200.
- Fila con menos campos que la cabecera: se rellena con 0 sin error (asimetría con el caso "más campos"; aceptable, solo informativo).
- Delimitador `,` (I-2 intacto): "1,234" entre comillas -> 1234; "3.2" -> 3.2; "1.234,56" -> 1234.56; "1,234.56" -> 1234.56; "3,2" -> 3.2.

### Defectos
- **D-1 (Menor, no bloqueante)**: con `;`/tab, "0.500" -> 500 en lugar de 0.5 (creative-telemetry.mjs:254-259; el regex `\d{1,3}(\.\d{3})+` acepta cabeza "0"). Repro: `parseCsv('creative_id;angle_id;hook_id;impressions;spend;revenue\nc;A;H;1000;0.500;500')` y `normalizeRow` -> spend 500. `toNumber` ya excluye cabeza 0 para la coma (`parts[0]` = 0); sugerencia: excluir `^[-+]?\$?0\.` en el regex de miles. Impacto bajo: un gasto "0.500" es raro en exports es-ES.

### Comandos
- `npm run package`: OK (139 archivos, 18 roles, 23 skills).
- `npm test`: tests 175, pass 175, fail 0, skipped 0.
- `npm run security:scan`: exit 0.
- Scripts en scratchpad: `run.mjs`, `run2.mjs`, `qa2.mjs`, `qa3.mjs`.
- CHANGELOG [v0.10.1]: recoge I-1b, I-3b, I-3c e I-5b con lectura comercial/metodológica/técnica; coherente con el código.
