---
tags: [TETE360, adr]
tipo: adr
proyecto: TETE360
numero: "011"
estado: aprobado-modo-continuo
aprobado_por: "Auto-aprobado en /dev --no-pause (sujeto a revisión CEO)"
fecha: 2026-11-26
semver_objetivo: "0.10.0"
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Fabrica Creativa Multimodal y Telemetria Fase 2]]"
decisiones_clave:
  companion_video_cli: "scripts/deconstruct-ad.mjs en Node.js ESM puro (0 dependencias npm, 0 binarios en .zip), invocación segura de ffmpeg/ffprobe vía spawnSync con array de argumentos (shell: false), contrato AdDeconstructionV1 y graceful fallback"
  gobernanza_multimodal_n3: "Modo --dry-run activo por defecto (0 llamadas de red); análisis Gemini Video API exige --confirm-cost + GEMINI_API_KEY en entorno con política Zero-Secrets"
  telemetria_creativa_offline: "scripts/creative-telemetry.mjs determinista ($0, offline) con parser JSON/CSV, protección contra división por cero, clasificación en 5 estados (ESCALAR, ITERAR, FATIGA, DESCARTAR, MUESTRA_INSUFICIENTE) y agregación por angle_id y hook_id"
  cierre_ciclo_respira: "Integración nativa en /trend-hunter (--video), /resultados (Reporte-Telemetria-Dual.md), /alineacion (Hipotesis-Validadas.md con bloqueo de [Seguro] en MUESTRA_INSUFICIENTE), data-analyst, performance-buyer y content-creator"
  empaquetado_v0_10_0: "Registro de ambos scripts ligeros en scripts/package-tete360.mjs (3 ZIPs), scripts npm ad:deconstruct y telemetry:creative, suite offline tests/creative-factory-phase2.test.mjs y SemVer 0.10.0"
---

# ADR 011: Fábrica Creativa Multimodal de Video y Telemetría Creativa — Fase 2 (`v0.10.0`)

- **Estado**: Aprobado en Modo Continuo (`/dev --no-pause`, sujeto a revisión de la CEO)
- **Fecha**: 2026-11-26
- **Proyecto**: [[TETE360]]
- **Spec de Origen**: [[Spec - Fabrica Creativa Multimodal y Telemetria Fase 2]]
- **Versión Objetivo**: `v0.10.0` (SemVer MINOR; actual verificada en `package.json`: `0.9.0`)
- **Dominio**: Inteligencia Multimodal de Video (CLI Ligero), Telemetría Creativa Determinista (`$0`), Gobernanza Nivel 3, Seguridad Anti-Inyección y Cierre del Ciclo `RESPIRA®` (Etapas R y A)

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Pre-flight Check en Memoria (`Aprendizajes/Hipotesis-Validadas.md`)
[Seguro] Se ejecutó el Paso 0 consultando `Aprendizajes/Hipotesis-Validadas.md`. Los aprendizajes empíricos vigentes confirman: (1) los ganchos visuales en los primeros 3 segundos (`0-3s`) explican variaciones significativas de CTR en Meta Ads D2C (`+38%` con UGC nativo vs renders 3D), y (2) el patrón `[HV-FE-001]` demostró que mantener herramientas CLI modulares y livianas con `0` dependencias bloqueantes evita saturar prompts y paquetes distribuibles. No existen hipótesis invalidadas que bloqueen esta arquitectura.

### 1.2. Diagnóstico Técnico
[Seguro] En `v0.9.0` ([[ADR 010 - Fabrica Creativa Alto Volumen Fase 1|ADR 010]]), TÊTE 360 dispone de la biblioteca modular de `208` ángulos (`references/angles/*.json`), el selector determinista `scripts/angles-query.mjs` y el modo `/trend-hunter desarmar` (`templates/respira/09-desarme-creativo.md`), pero carece de: (a) extracción real de telemetría de cortes y pacing/ASL sobre archivos MP4 locales, (b) compuerta de Gobernanza Nivel 3 para análisis multimodal opcional con Gemini Video API, y (c) un calculador determinista offline que conecte `angle_id` y `hook_id` con `Hook Rate (3s)`, `Hold Rate (15s / ThruPlay)`, `CTR`, `CPA` y `ROAS` en las Etapas R (`/resultados`) y A (`/alineacion`) de `RESPIRA®`.  
[Seguro] La inspección del repositorio confirma que `scripts/package-tete360.mjs` empaqueta una lista blanca explícita de scripts en `scripts/` (líneas 210–226), que `templates/respira/06-resultados-reporte-telemetria-dual.md` y `templates/respira/07-alineacion-hipotesis-validadas.md` son las plantillas activas de Etapas R y A, y que `tests/trend-hunter.test.mjs` (línea 279) valida una expresión regular exacta sobre la sintaxis de `/trend-hunter` en `src/marketing/skills/trend-hunter/SKILL.md`.  
[Probable] Implementar ambos motores como scripts ESM puros sin dependencias npm externas y sin empaquetar binarios nativos (`ffmpeg`/`ffprobe`) mantendrá el tamaño de los 3 paquetes `.zip` estable y permitirá ejecutar el `100%` de las pruebas en `< 2 s` en cualquier runner CI/CD sin red ni binarios externos.  
[Especulando] Cerrar el bucle entre `angle_id`/`hook_id` de Fase 1 y la clasificación determinista de ganadores/fatiga de Fase 2 acelerará la rotación de ganchos en campañas piloto antes de que el CPA supere el umbral de rentabilidad.

### 1.3. Historias de Usuario Cubiertas
Este ADR cubre el `100%` de `HU-01` a `HU-06` de [[Spec - Fabrica Creativa Multimodal y Telemetria Fase 2]] y adopta los umbrales configurables documentados en la Sección 7 de la Spec.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura de **dos Companion CLIs ligeros en Node.js 22 LTS (ESM puro, `0` dependencias npm externas, `0` binarios empaquetados)** integrados con las skills y agentes oficiales de `RESPIRA®`:
1. **`scripts/deconstruct-ad.mjs`**: Extractor local seguro de metadatos y cortes de escena (`ffmpeg`/`ffprobe` vía `spawnSync` con `shell: false`), cálculo de pacing/ASL por bloques (`0-3s`, `3-15s`, `15-45s`, `45s+`), análisis multimodal opcional vía Gemini Video API protegido por `--dry-run` por defecto + `--confirm-cost` (Gobernanza Nivel 3) y degradación elegante (`degraded_fallback`) ante ausencia de `ffmpeg` o `GEMINI_API_KEY`.
2. **`scripts/creative-telemetry.mjs`**: Calculador determinista offline (`$0`) para datasets JSON o CSV que computa las 5 métricas creativas estándar, protege contra división por cero (`0`, nunca `NaN`/`Infinity`), clasifica cada creativo en 5 estados canónicos (`ESCALAR`, `ITERAR`, `FATIGA`, `DESCARTAR`, `MUESTRA_INSUFICIENTE`), agrega por `angle_id` y `hook_id`, y emite bloques Markdown listos para `Resultados/Reporte-Telemetria-Dual.md` más candidatos de promoción a `Aprendizajes/Hipotesis-Validadas.md`.

### 2.1. Diagrama de Arquitectura y Flujo de Datos (Fase 2)

```mermaid
flowchart TD
    subgraph Sub1 ["1. Inteligencia Multimodal de Video (HU-01 / HU-02)"]
        VID["Video local (.mp4/.mov/.webm <= 100MB)"] --> VAL["Validación estricta de ruta, extensión y tamaño"]
        VAL --> DEC["scripts/deconstruct-ad.mjs"]
        DEC -->|"spawnSync(['-v',...], shell:false)"| FFM["ffmpeg / ffprobe en PATH"]
        FFM -->|Disponible| PAC["Cálculo de cortes y ASL\n(0-3s, 3-15s, 15-45s, 45s+)"]
        FFM -->|Ausente| FBF["degraded_fallback\n(guía de instalación + plantilla manual)"]
        DEC -->|"--dry-run (default) = $0"| DRY["Plan sin llamadas de red"]
        DEC -->|"--confirm-cost + GEMINI_API_KEY"| GEM["Gemini Video API\n(Gobernanza Nivel 3)"]
        PAC & FBF & DRY & GEM --> ADV1["Contrato JSON AdDeconstructionV1\n-> Cuentas/<cliente>/Desarme-<slug>.md"]
    end

    subgraph Sub2 ["2. Telemetría Creativa Determinista Offline $0 (HU-03 / HU-04 / HU-05)"]
        DATA["Exportación de campaña\n(.json / .csv)"] --> TEL["scripts/creative-telemetry.mjs"]
        TEL --> PAR["Parser seguro JSON/CSV + alias Meta/TikTok/GA4"]
        PAR --> MET["Cálculo safeDiv:\nHook 3s, Hold 15s, CTR, CPA, ROAS"]
        MET --> CLS["Clasificador 5 estados:\nESCALAR | ITERAR | FATIGA | DESCARTAR | MUESTRA_INSUFICIENTE"]
        CLS --> AGG["Agregación por angle_id y hook_id"]
        AGG --> RPT["Bloque Markdown -> Resultados/Reporte-Telemetria-Dual.md"]
        AGG --> HYP["Candidatos Hipótesis -> Aprendizajes/Hipotesis-Validadas.md\n(Bloqueo [Seguro] si MUESTRA_INSUFICIENTE)"]
    end

    subgraph Sub3 ["3. Empaquetado Ligero y Pruebas Offline (HU-06)"]
        DEC & TEL --> PKG["scripts/package-tete360.mjs\n(0 binarios pesados)"]
        PKG --> ZIPS["tete360.zip | tete360-claude.zip | tete360-codex.zip"]
        TEST["tests/creative-factory-phase2.test.mjs\n(mocks offline, 0 red, $0)"] --> DEC & TEL & PKG
    end
```

### 2.2. Inventario Exacto de Archivos a CREAR (3 archivos)

| # | Ruta Relativa | Responsabilidad Exacta |
|---|---|---|
| 1 | `scripts/deconstruct-ad.mjs` | Companion CLI ESM puro para análisis de video local (`--video`, `--threshold`, `--dry-run`, `--confirm-cost`, `--json`, `--out`), detección de `ffmpeg`/`ffprobe` vía `spawnSync` (`shell: false`), cálculo de cortes/ASL por bloque (`0-3s`, `3-15s`, `15-45s`, `45s+`), compuerta Nivel 3 para Gemini API, *graceful fallback* y contrato `AdDeconstructionV1`. |
| 2 | `scripts/creative-telemetry.mjs` | Calculador CLI determinista offline (`$0`) para JSON/CSV (`--input`, `--format`, `--min-impressions`, `--hook-threshold`, `--hold-threshold`, `--target-roas`, `--breakeven-roas`, `--target-cpa`, `--out`), parser seguro con alias, protección anti-`NaN`/`Infinity`, clasificación en 5 estados, agregación por `angle_id`/`hook_id`, salida Markdown y candidatos para `/alineacion`. |
| 3 | `tests/creative-factory-phase2.test.mjs` | Suite determinista 100% offline (`0` red, `$0`) con fixtures y mocks: validación de rutas y command-injection safety, `AdDeconstructionV1`, `--dry-run` por defecto, compuerta `--confirm-cost`, *graceful fallback* sin `ffmpeg`/`GEMINI_API_KEY`, parser JSON/CSV, división por cero, clasificación de los 5 estados, bloqueo `[Seguro]` en `MUESTRA_INSUFICIENTE`, rendimiento `< 2 s` para `1 000` filas, contratos de skills/agentes/plantillas y auditoría de los 3 ZIPs (0 binarios pesados). |

### 2.3. Inventario Exacto de Archivos a MODIFICAR (15 archivos)

| # | Ruta Relativa | Modificación Requerida |
|---|---|---|
| 1 | `src/marketing/skills/trend-hunter/SKILL.md` | Ampliar sintaxis a `desarmar [--video <ruta>] [--timeline-json]`; documentar ejecución de `scripts/deconstruct-ad.mjs`, contrato `AdDeconstructionV1`, Gobernanza Nivel 3 (`--dry-run` por defecto / `--confirm-cost` para Gemini API) y *graceful fallback*. |
| 2 | `src/marketing/skills/resultados/SKILL.md` | Integrar la sección de **Telemetría Creativa por `angle_id` y `hook_id`** (5 métricas estándar + detección de ganadores vs fatiga) generada con `scripts/creative-telemetry.mjs` junto a la telemetría técnica (`p95`, `5xx`). |
| 3 | `src/marketing/skills/alineacion/SKILL.md` | Exigir referencia explícita a `angle_id` y `hook_id` validados al clasificar `Escalar`/`Iterar`/`Descartar` en `Aprendizajes/Hipotesis-Validadas.md`, y prohibir promover estado `MUESTRA_INSUFICIENTE` con etiqueta `[Seguro]`. |
| 4 | `src/marketing/skills/comandos/SKILL.md` | Actualizar filas de `/trend-hunter` (`desarmar [--video <ruta>]`), `/resultados` (telemetría dual + creativa) y `/alineacion` (capitalización de `angle_id`/`hook_id`). |
| 5 | `src/marketing/agents/data-analyst.md` | Estandarizar las 5 métricas creativas (`Hook Rate 3s`, `Hold Rate 15s / ThruPlay`, `CTR`, `CPA`, `ROAS`) trazadas por `angle_id`/`hook_id` y el uso de `scripts/creative-telemetry.mjs`, preservando intactos los 5 anti-patrones bloqueantes (`p < 0.05`, muestra mínima, telemetría dual). |
| 6 | `src/marketing/agents/performance-buyer.md` | Estandarizar las 5 métricas creativas trazadas por `angle_id`/`hook_id`, lectura determinista de estados (`ESCALAR`, `ITERAR`, `FATIGA`, `DESCARTAR`, `MUESTRA_INSUFICIENTE`) y consumo de `scripts/creative-telemetry.mjs` bajo Gobernanza Nivel 3. |
| 7 | `src/marketing/agents/content-creator.md` | Incorporar el soporte de `--video <ruta>` en `/trend-hunter desarmar` vía `scripts/deconstruct-ad.mjs`, citando fuente (`ffmpeg_local`, `gemini_multimodal` o `fallback_manual`) y respetando compuerta Nivel 3. |
| 8 | `templates/respira/06-resultados-reporte-telemetria-dual.md` | Añadir subsección `3.3. Telemetría Creativa por angle_id y hook_id (Ganadores vs Fatiga Creativa)` preservando intactas las 5 secciones validadas por `scripts/handoff-validator.mjs`. |
| 9 | `templates/respira/07-alineacion-hipotesis-validadas.md` | Añadir subsección `2.3. Trazabilidad Creativa por angle_id y hook_id` con matriz de candidatos y guardarraíl epistémico (`[Seguro]` bloqueado en `MUESTRA_INSUFICIENTE`). |
| 10 | `templates/respira/09-desarme-creativo.md` | Enriquecer el Eje 2 de la Ficha Forense con tabla de telemetría real de video (`AdDeconstructionV1`: fuente, duración, cortes y ASL por bloque `0-3s`, `3-15s`, `15-45s`, `45s+`), preservando 100% la validación de `handoff-validator.mjs`. |
| 11 | `scripts/package-tete360.mjs` | Agregar `'deconstruct-ad.mjs'` y `'creative-telemetry.mjs'` a la lista blanca de scripts empaquetados (líneas 210–226) para los 3 ZIPs oficiales. |
| 12 | `package.json` | Incrementar `version` a `"0.10.0"`, añadir scripts `"ad:deconstruct": "node scripts/deconstruct-ad.mjs"` y `"telemetry:creative": "node scripts/creative-telemetry.mjs"`, y registrar `tests/creative-factory-phase2.test.mjs` en `"test"`. |
| 13 | `tests/trend-hunter.test.mjs` | Actualizar la regex de línea 279 para validar la sintaxis ampliada con `desarmar [--video <ruta>]` conservando 100% de retrocompatibilidad. |
| 14 | `README.md` | Actualizar versión y enlaces de descarga a `v0.10.0`, y documentar Fábrica Creativa Fase 2 (`ad:deconstruct`, `telemetry:creative`, `AdDeconstructionV1`, telemetría creativa offline y Gobernanza Nivel 3). |
| 15 | `CHANGELOG.md` | Registrar entrada `[v0.10.0]` con el detalle comercial, metodológico y técnico de Fase 2. |

---

## 3. Decisión de Stack Visual y UI

[Seguro] **No aplica stack de interfaz web (UI) en esta iteración.** La Fase 2 (`v0.10.0`) se ejecuta 100% en Node.js 22 LTS (ESM nativo), CLI sin dependencias externas y Markdown estructurado en Obsidian.
- En cumplimiento de `[HV-FE-001]`, se mantienen `0` dependencias JavaScript externas y `0` bundles de interfaz web.
- Las salidas Markdown de ambos scripts y las plantillas actualizadas (`06-resultados-reporte-telemetria-dual.md`, `07-alineacion-hipotesis-validadas.md`, `09-desarme-creativo.md`) utilizan etiquetas semafóricas textuales accesibles bajo WCAG 2.1 AA (`[VERDE] ESCALAR`, `[AMARILLO] ITERAR`, `[ROJO] FATIGA`, `[ROJO] DESCARTAR`, `[GRIS] MUESTRA_INSUFICIENTE`).

---

## 4. Alternativas Descartadas

### 4.1. Empaquetar `ffmpeg-static` / `ffprobe-static` en `node_modules` y en los `.zip`
- **Motivo de Descarte**: [Seguro] Incrementaría el tamaño de cada paquete distribuible en `> 60 MB` por plataforma (Windows/macOS/Linux), rompería la arquitectura multi-OS y viola la exclusión explícita de Fase 2 (Sección 4 de la Spec).

### 4.2. Habilitar Llamadas a Gemini Video API por Defecto Cuando Exista `GEMINI_API_KEY`
- **Motivo de Descarte**: [Seguro] Viola la política de Gobernanza Nivel 3 (`AP-ARC-04`): cualquier operación con coste `> $0` debe permanecer bloqueada en `--dry-run` por defecto y requerir confirmación explícita (`--confirm-cost`).

### 4.3. Invocar `ffmpeg`/`ffprobe` Mediante `execSync` con Interpolación de Strings de Shell
- **Motivo de Descarte**: [Seguro] Introduce vulnerabilidad crítica de *Command Injection* (OWASP A03) ante nombres de archivo con metacaracteres (`;`, `&&`, `|`, `$()`, `` ` ``). Se impone exclusivamente `spawnSync(binary, argsArray, { shell: false })`.

### 4.4. Conectar en Vivo vía OAuth a Meta/TikTok Marketing API en Fase 2
- **Motivo de Descarte**: [Seguro] Excede el alcance offline (`$0`) definido en la Spec (Sección 4) y añade complejidad de rotación de tokens innecesaria frente a exportaciones locales JSON/CSV normalizadas.

---

## 5. Contratos Técnicos, Esquemas JSON y CLI

### 5.1. Script 1: `scripts/deconstruct-ad.mjs`

#### Invocación CLI:
```text
node scripts/deconstruct-ad.mjs --video <ruta> [--threshold <0.05..0.95>] [--dry-run] [--confirm-cost] [--json] [--out <ruta>] [--help]
```
- **Defaults**: `--threshold 0.3`, `--dry-run` activo por defecto (`true`) para cualquier llamada a Gemini API; pasar `--confirm-cost` desactiva el dry-run únicamente para la llamada autorizada a Gemini si `GEMINI_API_KEY` está presente en `process.env`.
- **Exports ESM (para inyección de dependencias y tests deterministas offline)**:
  `DeconstructAdError`, `ALLOWED_VIDEO_EXTENSIONS` (`['.mp4', '.mov', '.webm']`), `MAX_VIDEO_SIZE_BYTES` (`104857600`), `validateVideoPath(videoPath, opts)`, `detectFfmpegTools(runner)`, `extractVideoMetadata(videoPath, runner)`, `detectSceneCuts(videoPath, threshold, runner)`, `computePacingBlocks(durationSec, cutTimestamps)`, `analyzeWithGemini(videoPath, opts)`, `deconstructAd(options)`, `formatDeconstructionMarkdown(result)`, `parseCliArgs(argv)`.

#### Contrato JSON-Schema `AdDeconstructionV1` (Successful / Degraded Response, `exit 0`):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "AdDeconstructionV1",
  "type": "object",
  "required": [
    "schema_version",
    "status",
    "source",
    "epistemic_certainty",
    "governance",
    "video",
    "pacing",
    "multimodal",
    "warnings",
    "fallback_guidance"
  ],
  "properties": {
    "schema_version": { "type": "string", "const": "1.0.0" },
    "status": { "type": "string", "enum": ["ok", "degraded_fallback"] },
    "source": { "type": "string", "enum": ["ffmpeg_local", "gemini_multimodal", "fallback_manual"] },
    "epistemic_certainty": { "type": "string", "enum": ["[Seguro]", "[Probable]", "[Especulando]"] },
    "governance": {
      "type": "object",
      "required": ["dry_run", "confirm_cost", "estimated_cost_usd", "network_calls_executed"],
      "properties": {
        "dry_run": { "type": "boolean" },
        "confirm_cost": { "type": "boolean" },
        "estimated_cost_usd": { "type": "number", "minimum": 0 },
        "network_calls_executed": { "type": "integer", "minimum": 0 }
      }
    },
    "video": {
      "type": "object",
      "required": ["filename", "extension", "size_bytes", "duration_sec", "width", "height", "fps", "aspect_ratio"],
      "properties": {
        "filename": { "type": "string" },
        "extension": { "type": "string", "enum": [".mp4", ".mov", ".webm"] },
        "size_bytes": { "type": "integer", "minimum": 1, "maximum": 104857600 },
        "duration_sec": { "type": ["number", "null"], "minimum": 0 },
        "width": { "type": ["integer", "null"], "minimum": 0 },
        "height": { "type": ["integer", "null"], "minimum": 0 },
        "fps": { "type": ["number", "null"], "minimum": 0 },
        "aspect_ratio": { "type": ["string", "null"] }
      }
    },
    "pacing": {
      "type": "object",
      "required": ["threshold", "total_cuts", "avg_asl_sec", "cut_timestamps_sec", "blocks"],
      "properties": {
        "threshold": { "type": "number", "minimum": 0.05, "maximum": 0.95 },
        "total_cuts": { "type": ["integer", "null"], "minimum": 0 },
        "avg_asl_sec": { "type": ["number", "null"], "minimum": 0 },
        "cut_timestamps_sec": { "type": "array", "items": { "type": "number", "minimum": 0 } },
        "blocks": {
          "type": "object",
          "required": ["0-3s", "3-15s", "15-45s", "45s+"],
          "properties": {
            "0-3s": { "$ref": "#/definitions/PacingBlock" },
            "3-15s": { "$ref": "#/definitions/PacingBlock" },
            "15-45s": { "$ref": "#/definitions/PacingBlock" },
            "45s+": { "$ref": "#/definitions/PacingBlock" }
          }
        }
      }
    },
    "multimodal": {
      "type": "object",
      "required": ["enabled", "executed", "provider", "reason", "summary"],
      "properties": {
        "enabled": { "type": "boolean" },
        "executed": { "type": "boolean" },
        "provider": { "type": "string", "enum": ["none", "gemini"] },
        "reason": { "type": "string" },
        "summary": { "type": ["object", "null"] }
      }
    },
    "warnings": { "type": "array", "items": { "type": "string" } },
    "fallback_guidance": { "type": ["string", "null"] }
  },
  "definitions": {
    "PacingBlock": {
      "type": "object",
      "required": ["start_sec", "end_sec", "duration_sec", "cuts", "shots", "asl_sec"],
      "properties": {
        "start_sec": { "type": "number", "minimum": 0 },
        "end_sec": { "type": "number", "minimum": 0 },
        "duration_sec": { "type": "number", "minimum": 0 },
        "cuts": { "type": "integer", "minimum": 0 },
        "shots": { "type": "integer", "minimum": 0 },
        "asl_sec": { "type": ["number", "null"], "minimum": 0 }
      }
    }
  }
}
```
- **Fórmula de ASL por bloque**: Para cada bloque con `duration_sec > 0`, `shots = cuts + 1` y `asl_sec = round2(duration_sec / shots)`. Si el video no alcanza el bloque (`duration_sec === 0`), `cuts = 0`, `shots = 0`, `asl_sec = null`.

#### Error Response (`exit 1`, modo `--json` o mensaje estructurado en `stderr`):
```json
{
  "status": "error",
  "error": {
    "code": "UNSUPPORTED_EXTENSION",
    "message": "Extensión de archivo no permitida: '.exe'.",
    "field": "--video",
    "valid_values": [".mp4", ".mov", ".webm"]
  }
}
```
Códigos de error tipados obligatorios: `MISSING_VIDEO`, `FILE_NOT_FOUND`, `UNSUPPORTED_EXTENSION`, `FILE_TOO_LARGE`, `INVALID_THRESHOLD`, `INVALID_OUT_PATH`, `UNKNOWN_FLAG`.

---

### 5.2. Script 2: `scripts/creative-telemetry.mjs`

#### Invocación CLI:
```text
node scripts/creative-telemetry.mjs --input <ruta.json|.csv> [--format <json|markdown>] [--min-impressions <1000>] [--hook-threshold <0.30>] [--hold-threshold <0.40>] [--target-roas <2.5>] [--breakeven-roas <1.5>] [--target-cpa <0>] [--out <ruta>] [--help]
```
- **Defaults**: `--format markdown`, `--min-impressions 1000`, `--hook-threshold 0.30` (`30%`), `--hold-threshold 0.40` (`40%`), `--target-roas 2.5`, `--breakeven-roas 1.5`, `--target-cpa 0` (inactivo salvo que se indique `> 0`). Normalización inteligente de umbrales: valores `<= 1` se convierten a porcentaje (`0.30 -> 30.0`), valores `> 1` se usan como porcentaje directo (`30 -> 30.0`).
- **Exports ESM**: `CreativeTelemetryError`, `safeDiv(num, den, scale)`, `parseCsv(rawText)`, `normalizeRow(rawRow)`, `parseInputDataset(inputPath)`, `computeRowMetrics(row)`, `classifyCreativeRow(metrics, config)`, `aggregateByKey(evaluatedRows, key, config)`, `buildHypothesisCandidates(evaluatedRows, byAngle)`, `analyzeCreativeTelemetry(options)`, `formatTelemetryMarkdown(report)`, `parseCliArgs(argv)`.

#### Esquema Canónico de Entrada (`CreativeTelemetryInputRow`, JSON o CSV con alias):
| Campo Canónico | Alias Aceptados (CSV/JSON) | Tipo | Obligatorio |
|---|---|---|---|
| `creative_id` | `ad_id`, `id`, `ad_name` | `string` | Sí |
| `angle_id` | `angle`, `angulo_id` | `string` | Sí (default `"SIN_ANGULO"`) |
| `hook_id` | `hook`, `gancho_id` | `string` | Sí (default `"SIN_HOOK"`) |
| `impressions` | `impresiones` | `number >= 0` | Sí |
| `views_3s` | `video_views_3s`, `three_sec_views`, `reproducciones_3s` | `number >= 0` | Sí |
| `thruplays_15s` | `views_15s`, `thruplays`, `video_views_15s` | `number >= 0` | Sí |
| `clicks` | `link_clicks`, `clics` | `number >= 0` | Sí |
| `spend` | `gasto`, `cost`, `amount_spent` | `number >= 0` | Sí |
| `conversions` | `purchases`, `leads`, `conversiones` | `number >= 0` | Sí |
| `revenue` | `conversion_value`, `ingresos`, `purchase_value` | `number >= 0` | Sí |
| `frequency` | `frecuencia` | `number >= 0` | Opcional (default `0`) |
| `days` | `active_days`, `dias` | `number >= 0` | Opcional (default `0`) |
| `ctr_drop_pct` | `caida_ctr_pct` | `number` | Opcional (o calculado desde `prev_ctr_pct`) |
| `hook_drop_pct` | `caida_hook_pct` | `number` | Opcional (o calculado desde `prev_hook_rate_pct`) |

#### Fórmulas Deterministas (`safeDiv` — nunca `NaN` ni `Infinity`):
- `hook_rate_3s_pct = safeDiv(views_3s, impressions, 100)`
- `hold_rate_15s_pct = safeDiv(thruplays_15s, views_3s, 100)`
- `hold_rate_impressions_pct = safeDiv(thruplays_15s, impressions, 100)` *(indicador auxiliar)*
- `ctr_pct = safeDiv(clicks, impressions, 100)`
- `cpa = safeDiv(spend, conversions, 1)`
- `roas = safeDiv(revenue, spend, 1)`

#### Reglas Deterministas de Clasificación (Orden Estricto de Precedencia):
1. **`MUESTRA_INSUFICIENTE`** (`[Especulando]`): `impressions < minImpressions` Y NO cumple (`conversions >= 30 && days >= 7`).
2. **`FATIGA`** (`[Seguro]`): `frequency > 3.0` Y (`ctr_drop_pct >= 20` O `hook_drop_pct >= 15` O (`breakevenRoas > 0 && roas < breakevenRoas`) O (`targetCpa > 0 && cpa > 1.25 * targetCpa`)).
3. **`ESCALAR`** (`[Seguro]`): `hook_rate_3s_pct >= hookThresholdPct` Y `hold_rate_15s_pct >= holdThresholdPct` Y rentabilidad en objetivo (`(targetCpa > 0 ? (cpa > 0 && cpa <= targetCpa) : true) && roas >= targetRoas`).
4. **`DESCARTAR`** (`[Seguro]`): `hook_rate_3s_pct < 20` Y `hold_rate_15s_pct < 25` Y `roas < breakevenRoas`.
5. **`ITERAR`** (`[Probable]`): resto de casos con muestra suficiente (diagnóstico explícito: si `hook_rate_3s_pct >= hookThresholdPct` ➔ iterar cuerpo/oferta; si `hook_rate_3s_pct < 20` y `hold_rate_15s_pct >= holdThresholdPct` ➔ rotar hooks vía `/trend-hunter lote --hook-matrix`).

#### Contrato JSON-Schema `CreativeTelemetryReportV1` (Successful Response, `exit 0`):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CreativeTelemetryReportV1",
  "type": "object",
  "required": ["schema_version", "status", "config", "summary", "rows", "by_angle", "by_hook", "hypothesis_candidates"],
  "properties": {
    "schema_version": { "type": "string", "const": "1.0.0" },
    "status": { "type": "string", "const": "success" },
    "config": {
      "type": "object",
      "required": ["min_impressions", "hook_threshold_pct", "hold_threshold_pct", "target_roas", "breakeven_roas", "target_cpa"]
    },
    "summary": {
      "type": "object",
      "required": ["total_rows", "counts_by_status", "totals"],
      "properties": {
        "total_rows": { "type": "integer", "minimum": 1 },
        "counts_by_status": {
          "type": "object",
          "required": ["ESCALAR", "ITERAR", "FATIGA", "DESCARTAR", "MUESTRA_INSUFICIENTE"]
        },
        "totals": {
          "type": "object",
          "required": ["impressions", "views_3s", "thruplays_15s", "clicks", "spend", "conversions", "revenue", "hook_rate_3s_pct", "hold_rate_15s_pct", "ctr_pct", "cpa", "roas"]
        }
      }
    },
    "rows": { "type": "array", "minItems": 1 },
    "by_angle": { "type": "array" },
    "by_hook": { "type": "array" },
    "hypothesis_candidates": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["angle_id", "hook_id", "classification", "decision", "epistemic_certainty", "promotable_as_validated", "metrics", "rationale"],
        "properties": {
          "epistemic_certainty": { "type": "string", "enum": ["[Seguro]", "[Probable]", "[Especulando]"] },
          "decision": { "type": "string", "enum": ["Escalar", "Iterar", "Descartar", "Pendiente"] },
          "promotable_as_validated": { "type": "boolean" }
        }
      }
    }
  }
}
```
- **Guardarraíl Epistémico (HU-05)**: Todo candidato originado en `MUESTRA_INSUFICIENTE` lleva obligatoriamente `epistemic_certainty: "[Especulando]"`, `decision: "Pendiente"` y `promotable_as_validated: false`.

#### Error Response (`exit 1`):
```json
{
  "status": "error",
  "error": {
    "code": "UNSUPPORTED_INPUT_FORMAT",
    "message": "Formato de entrada no soportado: '.xlsx'.",
    "field": "--input",
    "valid_values": [".json", ".csv"]
  }
}
```
Códigos de error tipados obligatorios: `MISSING_INPUT`, `FILE_NOT_FOUND`, `UNSUPPORTED_INPUT_FORMAT`, `EMPTY_DATASET`, `INVALID_THRESHOLD`, `INVALID_FORMAT`, `PARSE_ERROR`, `UNKNOWN_FLAG`.

---

## 6. Seguridad, Blindaje Anti-Inyección y Gobernanza Nivel 3

1. **Anti-Command Injection (OWASP A03)**: `scripts/deconstruct-ad.mjs` invoca `ffmpeg` y `ffprobe` **únicamente** mediante `spawnSync(binary, argsArray, { shell: false, encoding: 'utf-8', timeout: 60000 })`. Queda terminantemente prohibido usar `exec`, `execSync` o `shell: true` con la ruta del video.
2. **Validación Estricta de Archivo Local**: Antes de ejecutar cualquier proceso hijo, se verifica existencia real (`fs.existsSync` + `fs.statSync().isFile()`), lista blanca de extensiones (`.mp4`, `.mov`, `.webm`) y límite de tamaño `<= 100 MB` (`104_857_600` bytes).
3. **Zero-Secrets (Cero Exposición de `GEMINI_API_KEY`)**: La clave `process.env.GEMINI_API_KEY` jamás se imprime en `stdout`, `stderr`, reportes JSON/Markdown ni logs de error; cualquier excepción de red sanitiza encabezados y query strings. Verificado por `npm run security:scan` (`0` hallazgos).
4. **Gobernanza Nivel 3 (`--dry-run` / `--confirm-cost`)**: Sin `--confirm-cost`, `deconstruct-ad.mjs` garantiza `network_calls_executed: 0` y `estimated_cost_usd: 0`, informando explícitamente que habilitar Gemini Video API requiere aprobación Nivel 3.
5. **Cero Rutas Absolutas Windows**: Todo script, plantilla, test y documento usa exclusivamente rutas relativas o tokens `<vault>/GeboArt.Dev/...`.

---

## 7. Plan de Implementación Atómico por Roles

### Tareas Asignadas a `backend-dev` (Orden Estricto de Ejecución)
- [ ] **Tarea 1 (`scripts/deconstruct-ad.mjs`)**: Implementar el Companion CLI de video local con validación estricta (`.mp4`/`.mov`/`.webm`, `<= 100 MB`), detección segura de `ffmpeg`/`ffprobe` vía `spawnSync(..., { shell: false })`, cálculo de cortes/ASL en bloques (`0-3s`, `3-15s`, `15-45s`, `45s+`), modo `--dry-run` por defecto, compuerta `--confirm-cost` + `GEMINI_API_KEY` (Zero-Secrets), *graceful fallback* y contrato JSON `AdDeconstructionV1` + salida Markdown.
- [ ] **Tarea 2 (`scripts/creative-telemetry.mjs`)**: Implementar el calculador determinista offline (`$0`) con parser JSON/CSV y alias normalizados, `safeDiv` sin `NaN`/`Infinity`, clasificación en 5 estados (`ESCALAR`, `ITERAR`, `FATIGA`, `DESCARTAR`, `MUESTRA_INSUFICIENTE`), agregación por `angle_id` y `hook_id`, bloque Markdown para `Resultados/Reporte-Telemetria-Dual.md` y candidatos de hipótesis con bloqueo `[Seguro]` en `MUESTRA_INSUFICIENTE`.
- [ ] **Tarea 3 (Skills `/trend-hunter`, `/resultados`, `/alineacion`, `/comandos`)**: Actualizar `src/marketing/skills/trend-hunter/SKILL.md` (`desarmar [--video <ruta>]`), `resultados/SKILL.md`, `alineacion/SKILL.md` y `comandos/SKILL.md`.
- [ ] **Tarea 4 (Agentes `data-analyst`, `performance-buyer`, `content-creator`)**: Incorporar las 5 métricas creativas estándar por `angle_id`/`hook_id`, consumo de `creative-telemetry.mjs` y `deconstruct-ad.mjs` preservando intactos los anti-patrones bloqueantes y Gobernanza Nivel 3.
- [ ] **Tarea 5 (Plantillas RESPIRA®)**: Actualizar `templates/respira/06-resultados-reporte-telemetria-dual.md`, `templates/respira/07-alineacion-hipotesis-validadas.md` y `templates/respira/09-desarme-creativo.md` preservando compatibilidad 100% con `scripts/handoff-validator.mjs`.
- [ ] **Tarea 6 (Empaquetado, `package.json` y Documentación `v0.10.0`)**: Registrar `'deconstruct-ad.mjs'` y `'creative-telemetry.mjs'` en `scripts/package-tete360.mjs`; actualizar `package.json` a `"0.10.0"` con `"ad:deconstruct"`, `"telemetry:creative"` y `tests/creative-factory-phase2.test.mjs`; actualizar `README.md` y `CHANGELOG.md`.
- [ ] **Tarea 7 (Suite de Pruebas Offline)**: Crear `tests/creative-factory-phase2.test.mjs` (100% offline con mocks/fixtures, command-injection safety, fallback sin `ffmpeg`/`GEMINI_API_KEY`, división por cero, 5 estados, bloqueo `[Seguro]`, rendimiento `< 2 s` en `1 000` filas, verificación de los 3 ZIPs sin binarios pesados) y actualizar la regex de sintaxis en `tests/trend-hunter.test.mjs` (línea 279).

### Tareas Asignadas a `frontend-dev`
- N/A (feature 100% CLI Node.js ESM, Markdown y plantillas Obsidian sin interfaz web).

### Tareas Asignadas a `qa-engineer`
- [ ] **Tarea 8 (Pruebas y Seguridad)**: Ejecutar `npm test` (19 suites, 100% en verde, 0 regresiones, 0 llamadas de red) y `npm run security:scan` (`0` hallazgos).
- [ ] **Tarea 9 (Auditoría de Empaquetado y Rendimiento)**: Ejecutar `npm run package` y verificar que `dist/tete360.zip`, `dist/tete360-claude.zip` y `dist/tete360-codex.zip` incluyen `scripts/deconstruct-ad.mjs` y `scripts/creative-telemetry.mjs` con `0` binarios pesados, y que `creative-telemetry.mjs` procesa `1 000` filas en `< 2 s`.
- [ ] **Tarea 10 (Higiene y Contratos)**: Verificar `0` rutas absolutas Windows en archivos modificados/creados y validez de plantillas contra `scripts/handoff-validator.mjs`.

### Tareas Asignadas a `code-reviewer`
- [ ] **Tarea 11 (Revisión Final)**: Auditar command-injection safety (`shell: false`), Gobernanza Nivel 3 (`--dry-run`/`--confirm-cost`), Zero-Secrets, fórmulas sin `NaN`/`Infinity`, bloqueo epistémico en `MUESTRA_INSUFICIENTE`, SemVer `0.10.0` y documentación actualizada.

---

## 8. Riesgos, Consecuencias y Mitigaciones

| Riesgo / Consecuencia | Certeza | Impacto | Mitigación Arquitectónica |
|---|---|---|---|
| **Ruptura de `tests/trend-hunter.test.mjs` (línea 279) por ampliación de sintaxis en `SKILL.md`** | `[Seguro]` | Alto | Actualizar la regex de línea 279 en `tests/trend-hunter.test.mjs` en la misma iteración preservando los 4 modos existentes. |
| **Ausencia de `ffmpeg`/`ffprobe` en el entorno del operador o CI/CD** | `[Probable]` | Medio | Detección vía `spawnSync` con retorno `degraded_fallback` + instrucciones de instalación externa y suite de tests 100% mockeada. |
| **Exposición accidental de `GEMINI_API_KEY` en errores HTTP o logs** | `[Probable]` | Crítico | Sanitización explícita de URLs/headers en bloques `catch`, nunca volcar `process.env` y verificación con `npm run security:scan`. |
| **Falsos positivos de fatiga o ganadores con muestra estadísticamente insuficiente** | `[Seguro]` | Alto | Precedencia absoluta de `MUESTRA_INSUFICIENTE` en el clasificador y bloqueo programático de `[Seguro]` en `hypothesis_candidates`. |
| **Consecuencia positiva: cierre completo del bucle creativo Ideación -> Medición -> Aprendizaje a coste `$0`** | `[Probable]` | Positivo | Conecta los `208` ángulos de Fase 1 con evidencia real de retención (`3s`/`15s`) y ROAS/CPA en `RESPIRA®`. |
