---
tipo: review
proyecto: TETE360
feature: fabrica-creativa-multimodal-telemetria-fase-2
version: "0.10.0"
veredicto: APROBADO
fecha: 2026-11-26
spec: "[[Spec - Fabrica Creativa Multimodal y Telemetria Fase 2]]"
adr: "[[ADR 011 - Fabrica Creativa Multimodal y Telemetria Fase 2]]"
qa: "[[QA - Fabrica Creativa Multimodal y Telemetria Fase 2]]"
tags: [TETE360, review]
---

# Review — Fábrica Creativa Multimodal y Telemetría Fase 2 (`v0.10.0`)

**Proyecto**: [[Proyectos/TETE360/TETE360|TETE360]]
**Revisor**: `code-reviewer`
**Veredicto**: **APROBADO** — 0 bloqueantes · 5 importantes · 4 menores (recomendado parche `v0.10.1`).

## Verificaciones ejecutadas
- `npm test`: 166/166 pass, 0 fail (16,1 s).
- `npm run security:scan`: exit 0, 0 hallazgos.
- Los 3 ZIPs (`tete360`, `tete360-claude`, `tete360-codex`) contienen ambos scripts nuevos y ningún binario (`.exe/.dll/.so/.dylib/.bin`, ffmpeg/ffprobe).

## Cumplimiento
- **Seguridad**: `spawnSync(..., {shell:false})`, ruta de video resuelta y validada (sin `\0`, extensiones en lista blanca, archivo regular, límite de 100 MB), umbral numérico, `GEMINI_API_KEY` solo desde `process.env` y enviada en cabecera, errores saneados, `--dry-run` por defecto con 0 llamadas de red.
- **Correctitud**: `safeDiv` sin NaN/Infinity, precedencia de los 5 estados según el ADR, bloqueo de `[Seguro]` en `MUESTRA_INSUFICIENTE`, parser CSV con comillas, `""` y BOM.
- **ADR 011**: 0 dependencias npm, scripts `ad:deconstruct` y `telemetry:creative`, versión 0.10.0 coherente en `package.json`, README y CHANGELOG.

## Hallazgos importantes
| ID | Ubicación | Problema | Solución sugerida |
|---|---|---|---|
| I-1 | `scripts/creative-telemetry.mjs:605-607` | Los candidatos se deduplican por `angle_id::hook_id` quedándose con la primera fila: el resultado depende del orden (ESCALAR `[Seguro]` o MUESTRA_INSUFICIENTE según el orden). | Clasificar sobre el agregado del par o emitir un candidato por `creative_id`. |
| I-2 | `scripts/creative-telemetry.mjs:123` | `toNumber` borra las comas: `"3,2"` da 32 (falso FATIGA `[Seguro]`) y `"1.234,56"` da 1.23456. | Detectar la coma decimal o lanzar `PARSE_ERROR` si el formato es ambiguo. |
| I-3 | `scripts/creative-telemetry.mjs:176-181` | Un CSV separado por `;` (Excel en español) se lee como una sola columna; todo cae en MUESTRA_INSUFICIENTE y termina con exit 0. | Detectar el delimitador o lanzar `PARSE_ERROR` si ninguna cabecera coincide. |
| I-4 | `scripts/deconstruct-ad.mjs:351-353, 716-719` | Si ffmpeg falla o agota el tiempo, sale `status ok`, `total_cuts 0` y `[Seguro]`. | Devolver `ok:false`, añadir un aviso y bajar la certeza a `[Probable]`. |
| I-5 | `scripts/memoria-accessibility.mjs:129-136` | Cambio fuera del alcance del ADR, sin test ni entrada en el CHANGELOG; deja de detectar colisiones de `Inicio.md` en niveles más profundos de `Proyectos/`. | Documentarlo, mantener la recursión y añadir un test. |

## Hallazgos menores
- **M-1** `deconstruct-ad.mjs:535-546`: el video viaja en línea en base64 y Gemini limita esas peticiones a unos 20 MB → usar la File API para más de 15 MB o limitar `--confirm-cost` a ese tamaño.
- **M-2** `creative-telemetry.mjs:995-998`: `--out` puede sobrescribir `--input` y el error sale como `INTERNAL_ERROR` → rechazar esa combinación y usar `INVALID_OUT_PATH`.
- **M-3** `creative-telemetry.mjs:838,851,864`: un `|` sin escapar en un identificador o en `reason` rompe las tablas Markdown.
- **M-4** `tests/creative-factory-phase2.test.mjs`: HU-06 no inspecciona el contenido de los ZIPs, el test de dry-run no usa un `fetchImpl` espía y no hay tests de regresión para I-1 a I-4.

## Relacionado
- [[Spec - Fabrica Creativa Multimodal y Telemetria Fase 2]]
- [[ADR 011 - Fabrica Creativa Multimodal y Telemetria Fase 2]]
- [[QA - Fabrica Creativa Multimodal y Telemetria Fase 2]]
