---
tags: [TETE360, fix]
tipo: fix
proyecto: TETE360
version: "0.10.1"
fecha: 2026-11-26
---

# Fix - Telemetría Creativa Robustez (v0.10.1)

Proyecto: [[Proyectos/TETE360/TETE360]] · Origen: [[Review - Fabrica Creativa Multimodal y Telemetria Fase 2]] · ADR: [[ADR 011 - Fabrica Creativa Multimodal y Telemetria Fase 2]]

Parche SemVer 0.10.0 → 0.10.1. Alcance: 5 hallazgos importantes (I-1 a I-5). M-1..M-4 fuera de alcance.

## I-1 Candidatos de hipótesis dependientes del orden
- **RCA**: `buildHypothesisCandidates` deduplicaba por `angle_id::hook_id` conservando la primera fila; la clasificación variaba según el orden del dataset.
- **Parche**: agrupa por par y, si hay más de un creativo, clasifica sobre el agregado vía `aggregateByKey` con clave compuesta (par de un solo creativo sin cambios).
- **Test**: `I-1` (c1 100 imp + c2 5000 imp da el mismo candidato en ambos órdenes).

## I-2 `toNumber` borraba las comas
- **RCA**: `replace(/,/g,'')` convertía `"3,2"` en 32 (falso FATIGA `[Seguro]`).
- **Parche**: detecta separador decimal por el último separador; soporta `3,2`, `1.234,56`, `1,234.56`, `1,234` (miles); formatos ambiguos (`1,2,3`, `1.2.3`) lanzan `PARSE_ERROR`.
- **Test**: `I-2`.

## I-3 CSV con `;` leído como una columna
- **RCA**: `parseCsvLine` sólo separaba por coma y no validaba las cabeceras.
- **Parche**: `detectCsvDelimiter` (`,` `;` tab) por cabecera; con `;`/tab la coma decimal se normaliza; `parseInputDataset` lanza `PARSE_ERROR` si ninguna columna de métricas conocida coincide.
- **Test**: `I-3`.

## I-4 ffmpeg caído reportado como 0 cortes `[Seguro]`
- **RCA**: `detectSceneCuts` devolvía `[]` ante error/timeout/exit != 0.
- **Parche**: nuevo `detectSceneCutsDetailed` ({cuts, failed, failure_reason}); `detectSceneCuts` conserva su API. `deconstructAd` añade advertencia y baja la certeza a `[Probable]`; contrato `AdDeconstructionV1` intacto.
- **Test**: `I-4` (mock de spawn con timeout y exit 1; control sin fallo sigue `[Seguro]`).

## I-5 `memoria-accessibility.mjs` dejó de detectar colisiones profundas
- **RCA**: cambio no documentado cortaba la recursión en carpetas `Proyectos`, sólo revisando `Proyectos/Inicio.md`; además comparación de mayúsculas inconsistente en el filtro del Inicio raíz.
- **Parche**: recursión restaurada; se permite sólo `Proyectos/<P>/Inicio.md` (opción `allowProjectIndex`), se detectan `Proyectos/Inicio.md` y niveles más profundos; comparación case-insensitive unificada.
- **Test**: `I-5` (directorio temporal).
- **Efecto observado**: la bóveda real contiene `Proyectos/Liga Municipal Dominicana/Portal Institucional/Inicio.md` (nivel cuenta/proyecto), ahora detectado como colisión por el test de bóveda real. Decisión pendiente del dueño: renombrar ese índice o ampliar la excepción a `Proyectos/<Cuenta>/<P>/Inicio.md`.

## Archivos
`scripts/creative-telemetry.mjs`, `scripts/deconstruct-ad.mjs`, `scripts/memoria-accessibility.mjs`, `tests/creative-factory-phase2.test.mjs`, `package.json`, `README.md`, `CHANGELOG.md`.
