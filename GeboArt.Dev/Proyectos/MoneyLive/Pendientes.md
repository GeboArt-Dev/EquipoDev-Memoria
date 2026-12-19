---
tipo: pendientes-gobernanza
proyecto: "MoneyLive"
etapa_respira: "Planificacion"
estado: "esperando_aprobacion_ceo"
fecha: "2026-12-19"
tags: ["MoneyLive", "pendientes", "gobernanza-n3"]
---

# Pendientes y Compuertas de Gobernanza — MoneyLive

- [ ] ⏸️ **Compuerta Nivel 3 [BLK-RESPIRA-MoneyLive-20261219]** (2026-12-19) | Etapa: **PLANIFICACIÓN** | Cuenta: **MoneyLive**
  - [ ] 1. **ADR Híbrido aprobado:** confirmar paso de `estado_adr: "propuesto"` a `"aprobado"` en [[Sistema/ADR-Hibrido]].
  - [ ] 2. **Spec MVP y preguntas abiertas (Q1–Q8):** validar [[Specs/Spec - mvp-gestion-financiera]] y resolver los puntos pendientes restantes (catálogo exacto de 11 categorías iniciales, ubicación de Exportación CSV (`HU-20`: Fase 2 vs. Fase 3), visibilidad oculta de `OCR`/`Familia` en MVP, validación fiscal Fase 3 ITBIS/NCF/e-CF, modelo de monetización y cohorte piloto `n >= 30` / `>= 7 d`).
    - [x] **D-01 (2026-12-19) — Moneda base / país piloto:** `[Seguro]` `DOP` (`RD$`, ISO 4217, escala 2) base, `USD` (`US$`, escala 2) secundaria, regla `RA-01` (subtotales nativos separados + conversión consolidada opcional vía tasa explícita `DOP <-> USD` en `fx_rates`, sin APIs FX pagas); `[Probable]` República Dominicana y zona horaria `America/Santo_Domingo` (`UTC-4`, sin DST). *(Referencia fiscal futura Fase 3: ITBIS 18% y NCF/e-CF `[Probable]`, pendiente de validar antes de Fase 3).*
  - [ ] 3. **Autorización de código en `<workspace>` (Fase 2):** aprobar inicio de escritura comenzando por **`OP-00`** (crear `.tete360-init.json` y blindar `.gitignore`), estructura monorepo y CI en GitHub.
  - [ ] 4. **Stack gratuito definitivo sin tarjeta:** confirmar **Cloudflare Pages + Render Free + Neon Free + Cloudflare Zero Trust Free + GitHub Actions Free**, o autorizar tarjeta explícitamente para **Google Cloud Run** / **Cloudflare R2** (Fase 3).
  - [ ] 5. **Correo transaccional gratuito:** seleccionar proveedor `$0` para verificación de correo y recuperación de contraseña reales antes de la apertura pública.
  - [ ] 6. **Política de retención y privacidad:** aprobar ventana de conservación para `audit_events` (sugerido `12–24 meses`) y comprobantes OCR de Fase 3 (sugerido `24 h` descartados / `30–90 d` confirmados o borrado inmediato).
  - [ ] 7. **Numeración canónica de 6 fases y armonización de `savings_goals`:** ratificar **Fase 1** (Arquitectura/diseño, completada en Obsidian), **Fase 2** (MVP), **Fase 3** (Automatización), **Fase 4** (Inteligencia financiera, incluyendo `savings_goals` / `HU-19`), **Fase 5** (Finanzas familiares, 2 roles exactos) y **Fase 6** (Calidad y despliegue).
  - [ ] 8. **Presupuesto `$0.00 USD` y compuerta de producción:** ratificar marketing pagado en `NO-GO` (cero CAPI/GA4/CRM/trackers en app autenticada), los 6 gatillos de gasto `> $0.00 USD` / tarjeta y el bloqueo del deploy productivo mediante GitHub Environment `production` con *Required reviewers*.

## Artefactos Vinculados
- [[Planificacion/Backlog-y-Presupuesto]] — Backlog consolidado (6 fases), cronograma por evidencia, riesgos R-01 a R-08, presupuesto `$0.00 USD/mes` y checklist Nivel 3.
- [[Sistema/ADR-Hibrido]] — Arquitectura modular Go + React/TS/Tailwind (`HV-FE-001`), ledger `NUMERIC(19,4)`, `FORCE RLS`, hosting gratuito 2026 y CI/CD 11 etapas.
- [[Specs/Spec - mvp-gestion-financiera]] — Historias `HU-01` a `HU-22`, criterios Gherkin `CA-01` a `CA-15`, MoSCoW y preguntas abiertas Q1–Q8.
- [[MoneyLive]] — Índice maestro del proyecto.

> `[Seguro]` **Regla síncrona:** El flujo no avanza a `/implementacion MoneyLive` (Fase 2) hasta marcar `- [x]` en la compuerta superior o recibir `"APROBADO"` explícito de la CEO en chat.