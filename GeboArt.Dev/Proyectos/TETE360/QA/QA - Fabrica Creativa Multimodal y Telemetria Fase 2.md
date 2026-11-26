---
tipo: qa
proyecto: TETE360
feature: fabrica-creativa-multimodal-telemetria-fase-2
version: "0.10.0"
adr: "[[ADR 011 - Fabrica Creativa Multimodal y Telemetria Fase 2]]"
spec: "[[Spec - Fabrica Creativa Multimodal y Telemetria Fase 2]]"
veredicto: APROBADO
fecha: 2026-11-26
tags: [TETE360, qa]
---

# QA — Fábrica Creativa Multimodal de Video y Telemetría Creativa (Fase 2, `v0.10.0`)

**Proyecto**: [[TETE360]]  
**Spec**: [[Spec - Fabrica Creativa Multimodal y Telemetria Fase 2]]  
**ADR**: [[ADR 011 - Fabrica Creativa Multimodal y Telemetria Fase 2]]  
**Veredicto Final**: **APROBADO**

---

## 1. Matriz de Verificación de Criterios Gherkin (HU-01 a HU-06)

| Criterio Gherkin | Test Asociado / Verificación | Resultado |
|---|---|---|
| **HU-01 (C1)**: Video MP4 local válido (`--video <ruta>`), extracción de duración, conteo real de cortes de escena y ritmo promedio por plano (ASL) por bloques canónicos (`0-3s`, `3-15s`, `15-45s`, `45s+`), y emisión de JSON válido conforme al contrato `AdDeconstructionV1`. | `tests/creative-factory-phase2.test.mjs` (`HU-01: Detección de cortes de escena y cálculo de pacing por bloques canónicos...` + `HU-01 / HU-02: Pipeline completo de deconstructAd y contrato AdDeconstructionV1...`) | **OK** |
| **HU-01 (C2)**: Salida estructurada `AdDeconstructionV1` alimenta Ficha Forense de 6 ejes en `Cuentas/<cliente>/Desarme-<slug>.md` incorporando fuente (`ffmpeg_local`, `gemini_multimodal` o `fallback_manual`) con etiqueta `[Seguro]`. | `tests/creative-factory-phase2.test.mjs` (`HU-03: Plantillas canónicas 06, 07 y 09 actualizadas y conformes con handoff-validator...`) + `tests/respira-handoffs.test.mjs` | **OK** |
| **HU-01 (C3)**: Ruta inexistente, extensión inválida (`.exe`, `.txt`) o tamaño superior a 100 MB en `--video <ruta>` retorna error estructurado y salida tipada (`exit 1`) con códigos tipados (`FILE_NOT_FOUND`, `UNSUPPORTED_EXTENSION`, `FILE_TOO_LARGE`) y blindaje anti-command injection (`spawnSync` con `shell: false`). | `tests/creative-factory-phase2.test.mjs` (`HU-01 / HU-02: Validación estricta de ruta de video local y protección anti-inyección...`) | **OK** |
| **HU-02 (C1)**: Invocación de análisis multimodal sin `--confirm-cost` opera en modo `--dry-run` por defecto ($0), realiza `0` llamadas de red a APIs de pago y reporta el plan de ejecución y el requisito de Gobernanza Nivel 3. | `tests/creative-factory-phase2.test.mjs` (`HU-02: Gobernanza Nivel 3 (--dry-run por defecto, compuerta --confirm-cost y Zero-Secrets)...`) | **OK** |
| **HU-02 (C2)**: Invocación con `--confirm-cost` cuando `GEMINI_API_KEY` no está definida degrada con elegancia emitiendo diagnóstico claro sin exponer secretos ni colapsar el proceso (`exit 0` con aviso estructurado). | `tests/creative-factory-phase2.test.mjs` (`HU-02: Gobernanza Nivel 3 (--dry-run por defecto, compuerta --confirm-cost y Zero-Secrets)...`) | **OK** |
| **HU-02 (C3)**: Entorno sin `ffmpeg`/`ffprobe` en `PATH` detecta la ausencia, emite guía de instalación externa (sin empaquetar binarios pesados en el repo) y devuelve estado `degraded_fallback` permitiendo continuar el desarme manual. | `tests/creative-factory-phase2.test.mjs` (`HU-01: Detección segura de herramientas ffmpeg/ffprobe...` + `pipeline degraded_fallback`) | **OK** |
| **HU-03 (C1)**: Definición estandarizada de las 5 métricas creativas (`Hook Rate 3s`, `Hold Rate 15s / ThruPlay`, `CTR`, `CPA`, `ROAS`) trazadas por `angle_id` y `hook_id` en `data-analyst.md` y `performance-buyer.md`, preservando anti-patrones bloqueantes ($p < 0.05$, muestra mínima, Nivel 3). | `tests/creative-factory-phase2.test.mjs` (`HU-03: Agentes data-analyst, performance-buyer y content-creator actualizados...`) + auditoría directa de definiciones en `src/marketing/agents/` | **OK** |
| **HU-03 (C2)**: Skills `/resultados` y `/alineacion` y plantillas `06-resultados-reporte-telemetria-dual.md` y `07-alineacion-hipotesis-validadas.md` integran telemetría creativa y exigen referenciar `angle_id`/`hook_id` en decisiones estratégicas. | `tests/creative-factory-phase2.test.mjs` (`HU-03: Skill /trend-hunter, /resultados, /alineacion y /comandos actualizados...` + `HU-03: Plantillas canónicas 06, 07 y 09...`) | **OK** |
| **HU-04 (C1)**: Calculador determinista offline `scripts/creative-telemetry.mjs` ($0) procesa JSON y CSV con alias normalizados (Meta Ads, TikTok Ads, GA4), calcula las 5 métricas con `safeDiv` (0 ante división por cero, nunca `NaN`/`Infinity`) y ejecuta en `< 2 segundos` para datasets de 1 000 filas (medido: `10.5 ms`). | `tests/creative-factory-phase2.test.mjs` (`HU-04: safeDiv...` + `HU-04: Parser seguro de CSV con alias normalizados...` + `HU-04: Rendimiento determinista offline...`) | **OK** |
| **HU-04 (C2)**: Clasificación determinista en los 5 estados canónicos con precedencia estricta (`MUESTRA_INSUFICIENTE` $\rightarrow$ `FATIGA` $\rightarrow$ `ESCALAR` $\rightarrow$ `DESCARTAR` $\rightarrow$ `ITERAR`) con razón explícita y certeza epistémica. | `tests/creative-factory-phase2.test.mjs` (`HU-04: Clasificación determinista en los 5 estados canónicos con precedencia estricta...`) | **OK** |
| **HU-04 (C3)**: Salida dual (`markdown` y `json`): genera bloque Markdown listo para `Resultados/Reporte-Telemetria-Dual.md` y objeto JSON `CreativeTelemetryReportV1`. | `tests/creative-factory-phase2.test.mjs` (`HU-04: Clasificación determinista...` + `HU-04: Rendimiento determinista...`) | **OK** |
| **HU-05 (C1)**: Generación de candidatos de hipótesis creativas para `/alineacion` con `angle_id`, `hook_id`, métricas observadas, certeza epistémica (`[Seguro]`) y decisión estratégica (`Escalar`, `Iterar`, `Descartar`). | `tests/creative-factory-phase2.test.mjs` (`HU-05: Guardarraíl epistémico en hipótesis candidatas...`) | **OK** |
| **HU-05 (C2)**: Creativo en estado `MUESTRA_INSUFICIENTE` bloqueado de ser promovido como `[Seguro]`; marcado como `[Especulando]`, decisión `Pendiente` y `promotable_as_validated: false`. | `tests/creative-factory-phase2.test.mjs` (`HU-05: Guardarraíl epistémico en hipótesis candidatas (bloqueo de [Seguro] en MUESTRA_INSUFICIENTE)...`) | **OK** |
| **HU-06 (C1)**: Suite de pruebas deterministas offline: 100% de tests en verde en `npm test` (19 suites, 166 pruebas) sin requerir conexión a internet, ni `ffmpeg` instalado, ni `GEMINI_API_KEY` activa. | `npm test` (19/19 suites, 166/166 pruebas pasadas, 0 fallos, 0 regresiones) | **OK** |
| **HU-06 (C2)**: Empaquetador `scripts/package-tete360.mjs` incluye `deconstruct-ad.mjs` y `creative-telemetry.mjs` en los 3 paquetes (.zip), contiene `0` binarios pesados (`ffmpeg`, ejecutables), `package.json`, `README.md` y `CHANGELOG.md` en `0.10.0`, y `npm run security:scan` = `0` hallazgos. | `tests/creative-factory-phase2.test.mjs` (`HU-06: package.json, README.md y CHANGELOG.md sincronizados en v0.10.0` + `HU-06: Verificación de lista blanca en scripts/package-tete360.mjs...`) + `npm run package` + `npm run security:scan` | **OK** |

---

## 2. Verificación de Calidad Visual y Accesibilidad (Visual DoD)

- **Arquitectura de Interfaz**: La feature es 100% CLI en Node.js ESM nativo y Markdown estructurado en Obsidian. No introduce interfaces web ni bundles frontend (en estricto cumplimiento de la hipótesis `[HV-FE-001]`).
- **Accesibilidad WCAG 2.1 AA**:
  - Salidas de consola y Markdown utilizan etiquetas semafóricas textuales accesibles independientes del color: `[VERDE] ESCALAR`, `[AMARILLO] ITERAR`, `[ROJO] FATIGA`, `[ROJO] DESCARTAR`, `[GRIS] MUESTRA_INSUFICIENTE`.
  - Las tablas generadas por `scripts/creative-telemetry.mjs` y `scripts/deconstruct-ad.mjs` incluyen cabeceras completas y alineación formateada compatible con lectores de pantalla.
  - Validación de handoffs y plantillas (`06-resultados-reporte-telemetria-dual.md`, `07-alineacion-hipotesis-validadas.md`, `09-desarme-creativo.md`) aprobada por `scripts/handoff-validator.mjs` y `tests/respira-handoffs.test.mjs`.

---

## 3. Resultados de Suites de Pruebas y Seguridad

1. **`npm test`**:
   - Total suites ejecutadas: **19 suites**
   - Total pruebas ejecutadas: **166 pruebas**
   - Aprobadas: **166** (100% pass)
   - Falladas: **0**
   - Canceladas: **0**
   - Omitidas: **0**
   - Duración total: **10.5 s**
2. **`npm run security:scan`**:
   - Exit code: `0`
   - Hallazgos de secretos o credenciales expuestas: **0 hallazgos**.
   - Verificada la sanitización de `GEMINI_API_KEY` y Zero-Secrets en consola y artefactos.
3. **`npm run package`**:
   - Paquetes generados:
     - `dist/tete360.zip` (1010.5 KB)
     - `dist/tete360-claude.zip` (1008.4 KB)
     - `dist/tete360-codex.zip` (1011.6 KB)
   - Binarios pesados empaquetados (`ffmpeg`, `ffprobe`, `.exe`, `.dll`): **0**.
   - Scripts incluidos en lista blanca: `deconstruct-ad.mjs` y `creative-telemetry.mjs`.

---

## 4. Auditoría de Documentación (`README.md` y `CHANGELOG.md`)

- `README.md` actualizado con:
  - `### 🏭 Nuevas Capacidades y Cambios (Fábrica Creativa Multimodal y Telemetría Fase 2 - ADR 011)`: descripción de capacidades de desarme forense local, telemetría offline y cierre del ciclo RESPIRA®.
  - `### 🔧 Referencia Técnica de Funciones y Hooks`: tabla completa con los 20 identificadores técnicos exportados (`validateVideoPath`, `detectFfmpegTools`, `extractVideoMetadata`, `detectSceneCuts`, `computePacingBlocks`, `analyzeWithGemini`, `deconstructAd`, `formatDeconstructionMarkdown`, `DeconstructAdError`, `safeDiv`, `parseCsv`, `normalizeRow`, `parseInputDataset`, `computeRowMetrics`, `classifyCreativeRow`, `aggregateByKey`, `buildHypothesisCandidates`, `analyzeCreativeTelemetry`, `formatTelemetryMarkdown`, `CreativeTelemetryError`) documentados en 1 frase concisa cada uno.
- `CHANGELOG.md` actualizado con entrada `[v0.10.0] - 2026-11-26`.
- `package.json` actualizado a `"0.10.0"` con scripts `"ad:deconstruct"` y `"telemetry:creative"`.

---

## 5. Bugs Encontrados

| ID | Descripción / Pasos para Reproducir | Esperado | Obtenido | Severidad | Estado |
|---|---|---|---|---|---|
| - | Ningún bug detectado. | N/A | N/A | Ninguna | Resuelto |

---

## 6. Veredicto Final

# **APROBADO**

La implementación de **Fase 2 — Fábrica Creativa Multimodal y Telemetría (`v0.10.0` / ADR 011)** cumple al 100% todos los criterios de aceptación `HU-01` a `HU-06`, los contratos `AdDeconstructionV1` y `CreativeTelemetryReportV1`, las directivas de seguridad anti-command injection (`shell: false`), la Gobernanza Nivel 3 (`--dry-run` por defecto / `--confirm-cost`), la degradación elegante (*graceful fallback*) y la promoción estructurada de hipótesis creativas con guardarraíl epistémico.
