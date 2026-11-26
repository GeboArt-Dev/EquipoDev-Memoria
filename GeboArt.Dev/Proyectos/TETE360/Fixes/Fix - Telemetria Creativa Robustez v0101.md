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
- **Efecto observado**: la bóveda real contiene `Proyectos/Liga Municipal Dominicana/Portal Institucional/Inicio.md` (nivel cuenta/proyecto), ahora detectado como colisión por el test de bóveda real. **Decisión tomada**: el dueño eligió renombrar `Portal Institucional/Inicio.md` a `Portal Institucional.md` (hecho, 83 enlaces actualizados).

## Vuelta 2 (review: CAMBIOS REQUERIDOS)
### 1. [Bloqueante] I-1b: umbrales del usuario ignorados en candidatos
- **RCA**: `buildHypothesisCandidates` no recibía `config`; `aggregateByKey(group, 'pair_key')` usaba DEFAULT_CONFIG para pares con varios creativos. Con `minImpressions: 10000` y 2x3000 imp, las filas eran MUESTRA_INSUFICIENTE pero el candidato salía ESCALAR [Seguro] promotable (rompe HU-05).
- **Parche**: firma `buildHypothesisCandidates(evaluatedRows, byAngle = [], config = DEFAULT_CONFIG)`, `aggregateByKey(..., config)` y la llamada en `analyzeCreativeTelemetry` pasa `config`. No quedan otras llamadas sin config.
- **Test**: `I-1b` (minImpressions 10000 -> MUESTRA_INSUFICIENTE, [Especulando], no promotable; control con umbral por defecto; targetRoas 10 no escala).
### 2. [Importante] I-3b: punto de miles con `;`/tab
- **RCA**: `"1.200"` se leía 1.2 y `"600.000"` 600 (falso ESCALAR por gasto 1.2).
- **Parche**: en `parseCsv`, delimitador no-coma: `^[-+]?\$?\d{1,3}(\.\d{3})+(,\d+)?%?$` quita puntos y coma->punto; `^[-+]?\$?\d+,\d+%?$` coma->punto. Delimitador `,` sin cambios.
- **Test**: `I-3b` (1.500.000, 1.200, 1.500,00, 600.000; fila c2 del escenario no es ESCALAR; tab; control con coma).
### 3. [Menor] I-3c: filas con campos de más
- **Parche**: `parseCsv` lanza `PARSE_ERROR` "Fila #N tiene X campos y la cabecera Y." Ningún fixture existente tenía campos de más.
- **Test**: `I-3c`.
### 4. [Menor] I-5b: Inicio.md raíz y mayúsculas
- **Parche**: filtro por `path.resolve(p) !== path.resolve(rootInicio)`; la insensibilidad a mayúsculas queda sólo en el nombre base de `findFilesRecursive`.
- **Test**: `I-5b` (directorio temporal; condicional según FS sensible a mayúsculas).
- O-2 (negativos a 0) aceptado sin cambios.
- **Resultado**: npm test 175/175 en verde, security:scan sin hallazgos (exit 0).

## Archivos
`scripts/creative-telemetry.mjs`, `scripts/deconstruct-ad.mjs`, `scripts/memoria-accessibility.mjs`, `tests/creative-factory-phase2.test.mjs`, `package.json`, `README.md`, `CHANGELOG.md`.
