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
  - [ ] 2. **Spec MVP y preguntas abiertas (Q1–Q8):** validar [[Specs/Spec - mvp-gestion-financiera]] y resolver los puntos pendientes restantes (cierre de Q7 sobre ajustes/colisiones del catálogo piloto y ubicación de Exportación CSV (`HU-20`: Fase 2 vs. Fase 3), validación fiscal Fase 3 ITBIS/NCF/e-CF, modelo de monetización y cohorte piloto `n >= 30` / `>= 7 d`).
    - [x] **D-01 (2026-12-19) — Moneda base / país piloto:** `[Seguro]` `DOP` (`RD$`, ISO 4217, escala 2) base, `USD` (`US$`, escala 2) secundaria, regla `RA-01` (subtotales nativos separados + conversión consolidada opcional vía tasa explícita `DOP <-> USD` en `fx_rates`, sin APIs FX pagas); `[Probable]` República Dominicana y zona horaria `America/Santo_Domingo` (`UTC-4`, sin DST). *(Referencia fiscal futura Fase 3: ITBIS 18% y NCF/e-CF `[Probable]`, pendiente de validar antes de Fase 3).*
    - [ ] **D-02 (2026-12-19) — Catálogo piloto y reglas deterministas (Q7 parcial):** `[Seguro]` Catálogo piloto recibido (`43` filas brutas) y auditado sin PII en [[Datos/Catalogo-Categorias-y-Reglas-Piloto]] (Capa 1 `system` RD vs. Capa 2 `user_custom` privada). **Pendiente confirmar:** (1) los ajustes/colisiones detectados (`Inversion`/`Inversión` + `FACEBK`, `Innovacentro`, `Smartcraft`/`Smartcraft LP`, reglas neutras `TRANSFER_INTERNAL`/`Ahorros` y tasa DGII `0.15%`/`0.20%`, además de tamaño de semilla `11` vs. ampliado y keywords faltantes de Capa 2) y (2) si **Exportación CSV (`HU-20`)** entra en **Fase 2 (MVP)** o **Fase 3**.
    - [x] **D-03 (2026-12-19) — Política híbrida de retención y custodia (Q2):** `[Seguro]` **OCR Fase 3:** `confirmed` permanente (hasta borrado por usuario; **WebP `<= 200 KB`, máx. `1200 px`, strip EXIF/GPS**, alerta de cuota `80%`; `[Probable]` `~5,000` en Supabase Free `1 GB` / `~50,000` en R2 `10 GB`), `discarded`/`failed` con **TTL `24 h`**. **`audit_events`:** permanente en PG activo (`[Probable]` `~10 MB/año` ≈ `1%` Neon Free `1 GB`) con gatillo de archivado frío cifrado (`JSONL.zst`) solo si supera **`200 MB` (`20%`)**. **Backups `pg_dump`:** **`30 d` rotativos** en GitHub Actions Artifacts (límite Free `~500 MB` / techo `90 d`) con **cifrado asimétrico `age`** (solo llave pública en GitHub Secrets; **nota:** el dueño aún debe generar y resguardar offline su llave privada `age` al iniciar Fase 2/6).
    - [x] **D-04 (2026-12-19) — Visibilidad de módulos futuros en el MVP (Q6):** `[Seguro]` En el **MVP (Fase 2)**, **`OCR / Escanear factura`**, **`Familia`**, **`Presupuestos avanzados`**, **`Analítica/Proyecciones`** y **`Metas de ahorro`** permanecen **ocultos** de la navegación principal y del Quick Add mediante *feature flags* server-driven (`false` por defecto: `ocr_enabled`, `family_enabled`, `budgets_enabled`, `analytics_enabled`, `goals_enabled`), **sin** badges ni enlaces `"Próximamente"`, priorizando la simplicidad visual máxima.
  - [ ] 3. **Autorización de código en `<workspace>` (Fase 2):** aprobar inicio de escritura comenzando por **`OP-00`** (crear `.tete360-init.json` y blindar `.gitignore`), estructura monorepo y CI en GitHub.
  - [ ] 4. **Stack gratuito definitivo sin tarjeta:** confirmar **Cloudflare Pages + Render Free + Neon Free + Cloudflare Zero Trust Free + GitHub Actions Free**, o autorizar tarjeta explícitamente para **Google Cloud Run** / **Cloudflare R2** (Fase 3).
  - [ ] 5. **Correo transaccional gratuito:** seleccionar proveedor `$0` para verificación de correo y recuperación de contraseña reales antes de la apertura pública.
  - [x] 6. **Política de retención y privacidad (`D-03`, 2026-12-19):** `[Seguro]` Aprobada política híbrida — OCR Fase 3 `confirmed` permanente (`WebP <= 200 KB`, `1200 px`, strip EXIF/GPS, alerta `80%`) / `discarded` y `failed` TTL `24 h`; `audit_events` permanente con archivado frío cifrado (`JSONL.zst`) al superar `200 MB` (`20%`); backups `pg_dump` `30 d` rotativos en GitHub Actions Artifacts con cifrado asimétrico `age` (llave pública en GitHub Secrets; **acción pendiente del dueño al iniciar Fase 2/6:** generar y resguardar offline el par de llaves `age`).
  - [ ] 7. **Numeración canónica de 6 fases y armonización de `savings_goals`:** ratificar **Fase 1** (Arquitectura/diseño, completada en Obsidian), **Fase 2** (MVP), **Fase 3** (Automatización), **Fase 4** (Inteligencia financiera, incluyendo `savings_goals` / `HU-19`), **Fase 5** (Finanzas familiares, 2 roles exactos) y **Fase 6** (Calidad y despliegue).
  - [ ] 8. **Presupuesto `$0.00 USD` y compuerta de producción:** ratificar marketing pagado en `NO-GO` (cero CAPI/GA4/CRM/trackers en app autenticada), los 6 gatillos de gasto `> $0.00 USD` / tarjeta y el bloqueo del deploy productivo mediante GitHub Environment `production` con *Required reviewers*.

## Artefactos Vinculados
- [[Planificacion/Backlog-y-Presupuesto]] — Backlog consolidado (6 fases), cronograma por evidencia, riesgos R-01 a R-08, presupuesto `$0.00 USD/mes` y checklist Nivel 3.
- [[Datos/Catalogo-Categorias-y-Reglas-Piloto]] — Catálogo piloto auditado sin PII (`D-02`): Capa 1 `system` RD, Capa 2 `user_custom` privada y auditoría de colisiones/reglas neutras.
- [[Sistema/ADR-Hibrido]] — Arquitectura modular Go + React/TS/Tailwind (`HV-FE-001`), ledger `NUMERIC(19,4)`, `FORCE RLS`, hosting gratuito 2026 y CI/CD 11 etapas.
- [[Specs/Spec - mvp-gestion-financiera]] — Historias `HU-01` a `HU-22`, criterios Gherkin `CA-01` a `CA-15`, MoSCoW y preguntas abiertas Q1–Q8.
- [[MoneyLive]] — Índice maestro del proyecto.

> `[Seguro]` **Regla síncrona:** El flujo no avanza a `/implementacion MoneyLive` (Fase 2) hasta marcar `- [x]` en la compuerta superior o recibir `"APROBADO"` explícito de la CEO en chat.
