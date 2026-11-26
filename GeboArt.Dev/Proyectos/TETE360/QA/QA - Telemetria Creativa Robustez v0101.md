---
tags: [TETE360, qa]
tipo: qa
proyecto: TETE360
version: "0.10.1"
fecha: 2026-11-26
veredicto: APROBADO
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
