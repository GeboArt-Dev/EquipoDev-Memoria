---
tipo: review
proyecto: TETE360
fix: telemetria-creativa-robustez-v0101
version: "0.10.1"
veredicto: APROBADO
fecha: 2026-11-26
tags: [TETE360, review]
---

# Review — Telemetría Creativa Robustez (`v0.10.1`)

**Proyecto**: [[Proyectos/TETE360/TETE360|TETE360]]
**Fix**: [[Fix - Telemetria Creativa Robustez v0101]] · **QA**: [[QA - Telemetria Creativa Robustez v0101]] · **Origen**: [[Review - Fabrica Creativa Multimodal y Telemetria Fase 2]]

## Vuelta 1 — CAMBIOS REQUERIDOS
- I-2, I-3, I-4 e I-5 resueltos.
- **[Bloqueante]** `buildHypothesisCandidates` no recibía `config`. Los pares con varios creativos se clasificaban con `DEFAULT_CONFIG`: con minImpressions 10000 y 2×3000 impresiones salía ESCALAR `[Seguro]` promovible, lo que rompía el guardarraíl HU-05.
- **[Importante]** En CSV con `;` o tabulador, "1.200" se leía 1.2 y producía un falso ESCALAR `[Seguro]`.
- **[Menor]** Las filas con campos de más se truncaban sin aviso.
- **[Menor]** El filtro del `Inicio.md` raíz no distinguía mayúsculas (Linux).

## Vuelta 2 — APROBADO
- Los 4 puntos están resueltos, con los tests I-1b, I-3b, I-3c e I-5b. Las reproducciones ya no dan falsos `[Seguro]`.
- `npm test`: 175/175 · `npm run security:scan`: exit 0 · versión 0.10.1 coherente en package.json, CHANGELOG y README.

### Pendiente menor (no bloquea)
- **D-1** `scripts/creative-telemetry.mjs:256`: con `;` o tabulador, "0.500" se lee como 500 en lugar de 0.5. Solución: cabeza del regex `[1-9]\d{0,2}` y caso de test `0.500`→0.5. Revisar el mismo patrón en `:133` (`groupedBy`).

### Observaciones aceptadas
- Par 2×6000 impresiones con mínimo de 10000: el candidato del par sale ESCALAR sobre el agregado de 12000. Es la semántica correcta según la Spec HU-05 y el ADR 011, porque la muestra que evalúa la hipótesis es el par. Mejora opcional: indicar `creatives_count` en `rationale`.
- Las filas con menos campos que la cabecera se rellenan con 0, lo que va hacia el lado seguro (MUESTRA_INSUFICIENTE). Mejora opcional: avisar por stderr.
