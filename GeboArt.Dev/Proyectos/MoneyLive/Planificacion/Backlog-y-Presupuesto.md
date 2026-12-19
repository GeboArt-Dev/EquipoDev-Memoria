---
tipo: planificacion
proyecto: "MoneyLive"
etapa_respira: "Planificacion"
estado: "esperando_aprobacion_ceo"
bloqueo_id: "BLK-RESPIRA-MoneyLive-20261219"
fecha: "2026-12-19"
presupuesto_total_usd: 0.00
tags: ["MoneyLive", "planificacion", "gobernanza-n3"]
---

# Planificación Estratégica y Backlog: MoneyLive

**Diagnóstico operativo (`operations-director`):** `[Seguro]` MoneyLive completa en Obsidian la **Fase 1 (Arquitectura y diseño — Etapas R, E, S y P)** con cero escritura de código en `<workspace>` y presupuesto bloqueado en **`$0.00 USD/mes`** (infraestructura y marketing pagado). `[Seguro]` La ejecución queda **detenida síncronamente** bajo la compuerta de Gobernanza Nivel 3 **`BLK-RESPIRA-MoneyLive-20261219`** hasta recibir firma explícita de la CEO antes de iniciar la **Fase 2 (MVP funcional)**. `[Probable]` El principal riesgo operativo es adelantar alcance de Fases 3–5 o asumir desempeño continuo en tiers gratuitos con hibernación; por ello, el avance se gobierna por **Compuertas de Paso Basadas en Evidencia**, no por calendario fijo.

> **Armonizaciones vinculantes aplicadas (Ola 4A):**
> 1. **`savings_goals` (Metas de ahorro — `HU-19`):** `[Seguro]` Se entrega al usuario final en **Fase 4 (Inteligencia financiera)** conforme al brief del usuario. Aunque el DDL base figura en `[[Sistema/ADR-Hibrido]]`, su tabla puede desplegarse bajo patrón *expand* detrás de `feature_flags` (`goals_enabled=false`) sin exposición prematura en Fases 2–3. *(Nota de trazabilidad: `[[Specs/Spec - mvp-gestion-financiera]]` y `[[Sistema/ADR-Hibrido]]` listaban `HU-19`/`goals` en Fase 3; esta planificación armoniza y fija su liberación funcional en **Fase 4**).*
> 2. **Numeración canónica de 6 fases:** `[Seguro]` Se unifica formalmente la nomenclatura entre `[[Perfil-Cliente]]`, `[[Sistema/ADR-Hibrido]]`, `[[Specs/Spec - mvp-gestion-financiera]]` y este documento: **Fase 1** = Arquitectura y diseño (Etapas R/E/S/P, completada en Obsidian) | **Fase 2** = MVP funcional | **Fase 3** = Automatización | **Fase 4** = Inteligencia financiera | **Fase 5** = Finanzas familiares | **Fase 6** = Calidad y despliegue.
> 3. **Higiene operativa inicial de Fase 2:** `[Seguro]` La primera tarea tras la aprobación Nivel 3 será crear `.tete360-init.json` y blindar `.gitignore` en `<workspace>` antes de generar código fuente o configuraciones de entorno.

Referencias: [[MoneyLive]] | [[Perfil-Cliente]] | [[Estructura/Narrativa-y-UX]] | [[Sistema/ADR-Hibrido]] | [[Specs/Spec - mvp-gestion-financiera]] | [[Pendientes]]

---

## 1. Backlog Consolidado de Entregables (Marketing + Software)

### 1.1 Mapa Canónico de Fases de Construcción (Software + Seguridad + Infraestructura)

#### Fase 1 — Arquitectura y diseño (Etapas R / E / S / P) · **COMPLETADA EN OBSIDIAN**
- `[Seguro]` **Etapa R (Revelación):** `[[Perfil-Cliente]]` — diagnóstico 360°, recorte de MVP, Rust descartado, privacidad verificable.
- `[Seguro]` **Etapa E (Estructura):** `[[Estructura/Narrativa-y-UX]]` — UVP sin claims absolutos, Big Idea, tokens canónicos `--ml-*`, 7 secciones mobile-first, Modo Discreto (`CLS = 0`), PWA *shell-only*.
- `[Seguro]` **Etapa S (Sistema):** `[[Sistema/ADR-Hibrido]]` — monolito modular Go (`shopspring/decimal`) + React/TS/Tailwind (`HV-FE-001`) + PostgreSQL (`NUMERIC(19,4)`, ledger de doble entrada, `FORCE RLS` + `SET LOCAL`), contratos `/api/v1`, hosting gratuito 2026 y CI/CD 11 etapas (`estado_adr: "propuesto"`).
- `[Seguro]` **Etapa P (Planificación):** `[[Specs/Spec - mvp-gestion-financiera]]`, `[[Planificacion/Backlog-y-Presupuesto]]` y `[[Pendientes]]` (compuerta **`BLK-RESPIRA-MoneyLive-20261219`**).

#### Fase 2 — MVP funcional (`HU-01` a `HU-15` + Higiene Inicial) · **BLOQUEADA POR NIVEL 3**
| ID | Entregable / Historia | Responsable | Dependencias | Prioridad |
| :--- | :--- | :--- | :--- | :---: |
| **OP-00** | **Inicialización operativa en `<workspace>`**: crear `.tete360-init.json` y blindar `.gitignore` (secretos, `.env*`, dumps, claves privadas, builds, artefactos locales) + estructura monorepo (`backend/`, `frontend/`, `docker-compose.yml`). | `operations-director` / `backend-dev` | Firma `BLK-RESPIRA-MoneyLive-20261219` | **Must (Bloq.)** |
| **HU-01** | **Acceso seguro y sesiones**: registro, verificación de correo, login/logout, revocación de sesiones, recuperación neutra anti-enumeración, MFA TOTP opcional (AES-256-GCM), Argon2id calibrado a `512 MB`, cookies `HttpOnly; Secure; SameSite=Lax`, CSRF + `Origin`, rate limiting `429`. | `backend-dev` / `frontend-dev` | OP-00, proveedor email free o stub staging | **Must** |
| **HU-02** | **Aislamiento estricto multi-tenant**: RBAC por `owner_id` en Go + PostgreSQL `FORCE RLS` con `SET LOCAL app.current_user_id` dentro de transacción (compatible con PgBouncer / Neon `-pooler`). | `backend-dev` / `architect` | OP-00 | **Must** |
| **HU-03** | **Múltiples cuentas (6 tipos)**: bancaria, efectivo, wallet, tarjeta de crédito, ahorro y préstamo; naturaleza activo/pasivo, `is_liquid`, `ISO 4217`, estado activa/archivada y propietario. | `backend-dev` / `frontend-dev` | HU-02 | **Must** |
| **HU-04** | **Saldos exactos con precisión decimal**: `NUMERIC(19,4)`, `shopspring/decimal`, prohibición AST/lint de `float32`/`float64` en dominios financieros, `Idempotency-Key` + `request_hash` (`409`). | `backend-dev` | HU-03 | **Must** |
| **HU-05** | **Transferencias internas neutras**: ledger de doble entrada (`SUM(amount) = 0` por `(tx, currency)`), impacto `0.00` en ingresos/gastos y patrimonio neto; transferencias multimoneda con `fx_clearing` y monto destino explícito (sin FX oculto). | `backend-dev` / `frontend-dev` | HU-04 | **Must** |
| **HU-06** | **Trazabilidad de movimientos**: almacenamiento UTC + `timezone_iana`, autor, correcciones sin pérdida de historial mediante reversos inmutables (`reversal_of_id`). | `backend-dev` / `frontend-dev` | HU-04 | **Must** |
| **HU-07** | **11 categorías iniciales y reglas básicas**: catálogo editable (activo/archivado) + reglas deterministas básicas (`user_custom > rule_merchant > rule_keyword > uncategorized`, sin reclasificación retroactiva silenciosa). *(Catálogo exacto pendiente en Q7 de Spec).* | `backend-dev` / `frontend-dev` | HU-02 | **Must** |
| **HU-08** | **Dashboard Liquidez vs. Patrimonio Neto**: subtotales nativos por moneda (`RA-01`), separación visual **Saldo disponible** vs. **Patrimonio neto**, etiqueta `"Mes parcial en curso"` (`RA-02`), drill-downs y sparklines SVG nativos. | `backend-dev` / `frontend-dev` | HU-05, HU-07 | **Must** |
| **HU-09** | **Persistencia entre sesiones y dispositivos**: preferencias (`theme`, `discrete_mode`, `timezone_iana`, `preferred_currency`) y datos íntegros persistidos en PostgreSQL; PWA *shell-only* con `PURGE_PRIVATE_CACHES` en logout / `401`. | `backend-dev` / `frontend-dev` | HU-01, HU-08 | **Must** |
| **HU-10** | **Moneda explícita y política de redondeo**: `ISO 4217` obligatorio (`0.00%` sin moneda), `ROUND_HALF_EVEN` interno (4 dec.), `ROUND_HALF_UP` presentación y *Largest Remainder* (Hamilton) en prorrateos. | `backend-dev` / `frontend-dev` | HU-04 | **Must** |
| **HU-11** | **Auditoría inmutable (`audit_events`)**: tabla *append-only* (`REVOKE UPDATE, DELETE`) sin contraseñas, tokens, importes ni saldos; cubre auth, MFA, mutaciones, reversos, archivo, exportación y denegados. | `backend-dev` | HU-01, HU-02 | **Must** |
| **HU-12** | **Experiencia móvil, claro/oscuro y WCAG 2.2 AA**: bottom bar 5 posiciones, sidebar desktop `248px`/`72px`, primitivas nativas Baseline (`HV-FE-001`: `<dialog>`, Popover, CSS Anchor, Subgrid, View Transitions), Modo Discreto `CLS = 0`, áreas táctiles `>= 44×44px`, aviso de *cold start*. | `frontend-dev` / `ux-designer` | HU-08, tokens `--ml-*` | **Must** |
| **HU-13** | **Pruebas críticas automatizadas**: unitarias decimales, integración `postgres:17` (`SUM=0`, RLS cross-tenant, `Idempotency-Key`, `SET LOCAL`) y E2E Playwright base. | `qa-engineer` / `backend-dev` | HU-01 a HU-12 | **Must** |
| **HU-14** | **Despliegue reproducible a staging/prod (base)**: Dockerfiles estáticos, migraciones `up`/`down`/`up` *expand/contract*, staging tras Cloudflare Zero Trust Access, GitHub Environment `production` con *Required reviewers*. | `backend-dev` / `operations-director` | OP-00, HU-13 | **Must** |
| **HU-15** | **Respaldo y recuperación probados (base)**: workflow `pg_dump --format=custom` diario cifrado con `age`/GPG (artifact privado retención 30 d) + 1 simulacro documentado de restauración con `100%` de cuadre. | `backend-dev` / `qa-engineer` | HU-14 | **Must** |
| **HU-20\*** | **Exportación CSV autorizada y sanitizada** *(Decisión pendiente Q7 en Spec)*: streaming autorizado, neutralización de fórmulas (`=,+,-,@,\t,\r`), aviso de copia sin cifrar y `audit_events`. Ubicación sujeta a firma CEO (**Fase 2** vs. **Fase 3**). | `backend-dev` / `frontend-dev` | HU-06, HU-11 | **Should** |

#### Fase 3 — Automatización (detrás de `feature_flags` server-driven)
| ID | Entregable / Historia | Responsable | Dependencias | Notas Clave |
| :--- | :--- | :--- | :--- | :--- |
| **HU-16** | **OCR asíncrono con confirmación humana (`202 Accepted`)**: JPG/PNG/WebP `<= 5 MB`, validación *magic bytes*, strip EXIF/GPS, bucket privado (URLs `<= 5 min`), detección de duplicados, alerta `"Revisar dato"`, **`0.00%` auto-confirmación**. *(PDF multipágina pospuesto).* | `backend-dev` / `frontend-dev` | Fase 2 cerrada + Storage Nivel 3 (Supabase vs. R2) + Q2 retención | Worker Goroutines / Job queue en DB |
| **HU-17** | **Categorización determinista avanzada**: regla `history` (`n >= 3` ocurrencias previas y consenso `>= 80%`) integrada en precedencia `user_custom > rule_merchant > history > rule_keyword > uncategorized`; trazabilidad `rule_version_applied`. | `backend-dev` / `frontend-dev` | HU-07 | Sin reclasificación retroactiva silenciosa |
| **HU-18** | **Presupuestos mensuales y alertas serenas**: alcance global o por categoría, exclusión estricta de `transfer_internal`, umbrales **`80%`** (*"Cerca del límite"*) y **`100%`** (*"Límite superado"*). Notificación externa solo si CEO aprueba email transaccional. | `backend-dev` / `frontend-dev` | Fase 2 cerrada | `budgets_enabled` flag |
| **HU-20\*** | **Exportación CSV autorizada** *(si la CEO la asigna a Fase 3 en Q7)*. | `backend-dev` / `frontend-dev` | HU-06, HU-11 | Ver Q7 de `Spec` |

#### Fase 4 — Inteligencia financiera (detrás de `feature_flags` server-driven)
| ID | Entregable / Historia | Responsable | Dependencias | Notas Clave |
| :--- | :--- | :--- | :--- | :--- |
| **HU-21** | **Analítica y proyecciones transparentes (`/analitica`)**: `Chart.js v4` (`react-chartjs-2`) *tree-shaken* (`~55–60 KB` gz) bajo `React.lazy` + `<table>` semántica accesible (*"Ver como tabla"*). Exige **`>= 3` meses cerrados** (excluye meses parciales); separa `Histórico real`, `Supuestos` y `Estimado`. | `frontend-dev` / `backend-dev` / `data-analyst` | Fase 3 cerrada | `analytics_enabled` flag; sin IA opaca |
| **HU-19** | **Metas de ahorro (`savings_goals` + `goal_contributions`)**: *(Armonización Ola 4A — liberada al usuario en Fase 4).* Metas con monto/fecha objetivo, aportes `linked_tx` o `manual_note` explícito (`Idempotency-Key`), avance decimal exacto sin duplicar ingresos ni gastos. Tabla DDL puede pre-crearse en *expand* detrás de `goals_enabled=false`. | `backend-dev` / `frontend-dev` | Fase 3 cerrada | Sin exposición prematura en Fases 2–3 |

#### Fase 5 — Finanzas familiares (detrás de `feature_flags` server-driven)
| ID | Entregable / Historia | Responsable | Dependencias | Notas Clave |
| :--- | :--- | :--- | :--- | :--- |
| **HU-22** | **Espacio familiar con exactamente 2 roles**: `Administrador familiar` (`admin`) y `Miembro` (`member`). Toda cuenta nace `private`; compartir exige consentimiento explícito sin premarcar (`shared_consent_at`). Invitaciones single-use SHA-256. Políticas RLS extendidas para membresía activa. | `backend-dev` / `frontend-dev` / `qa-engineer` | Fase 4 cerrada + proveedor email transaccional Nivel 3 | `family_enabled` flag; cero roles adicionales |

#### Fase 6 — Calidad, endurecimiento y despliegue productivo
| ID | Entregable | Responsable | Dependencias | Criterio de Salida |
| :--- | :--- | :--- | :--- | :--- |
| **QA-01** | **Hardening y auditoría `HV-FE-001`**: `npx modern-web-guidance@latest legacy-scan .` limpio en `Implementacion/Certificado-Doble-QA.md`, verificación `CSP connect-src 'self'`, HSTS, `govulncheck`, `npm audit --audit-level=high`, cero hosts de tracking en bundle. | `qa-engineer` / `code-reviewer` | Fases 2–5 (o release MVP Fase 2) | `0` hallazgos críticos/altos |
| **QA-02** | **Accesibilidad y rendimiento móvil**: auditoría **WCAG 2.2 AA** (claro/oscuro, `320px`/`360px`, teclado, foco, contraste `>= 4.5:1` / `>= 3.0:1`, `CLS = 0` en Modo Discreto, `>= 44×44px`), `INP < 150 ms`, `LCP < 2.5 s`. | `qa-engineer` / `ux-designer` | UI estable | `100%` checks en verde |
| **OPS-01** | **Backups y DR verificados**: restauración aislada desde `pg_dump` cifrado externo (`RPO <= 24 h` / `<= 6 h` Neon, `RTO <= 60 min`) con `100%` de cuadre contable y runbook de rollback N-1. | `backend-dev` / `operations-director` | HU-15 | Acta de prueba archivada |
| **OPS-02** | **Pipeline CI/CD completo (11 etapas)**: Lint → Análisis estático → Unit → Integration (`postgres:17`) → Build → Migraciones (`up`/`down`/`up`) → Deploy staging (ZT) → E2E Playwright → **Aprobación Nivel 3** → Deploy producción → Health checks/rollback automático. | `backend-dev` / `operations-director` | QA-01, QA-02, OPS-01 | 11/11 etapas verdes + firma CEO |

> `[Probable]` *Nota operativa:* Una versión MVP publicable para piloto orgánico (`n >= 30` / `>= 7 d`) ejecuta un **corte Fase 6-MVP** sobre la Fase 2 antes de avanzar a Fases 3, 4 y 5, asegurando calidad productiva desde el primer usuario real.

### 1.2 Frente de Marketing y Crecimiento (`NO-GO` / `$0.00 USD`)

| Área | Estado | Alcance Permitido en MVP (`$0.00 USD`) | Prohibiciones Vinculantes |
| :--- | :---: | :--- | :--- |
| **Pauta digital (Meta/Google Ads)** | **NO-GO** | `$0.00 USD` — Sin campañas pagadas ni presupuestos de medios. | Cero gasto, cero Meta CAPI, cero Google Enhanced Conversions. |
| **Tracking / Analítica externa** | **NO-GO** | Solo **telemetría *first-party* privacy-first** bajo allowlist en backend Go (`onboarding_step_completed`, `first_account_created`, `first_tx_created`, `transfer_completed`, `csv_exported`, `api_error_code`, `web_vital_bucket`) con **k-anonimato (`k >= 10`)**. | Cero GA4, cero píxeles/SDKs publicitarios, cero importes, saldos, comercios, `email` o `ip` completa en analítica/logs (`CSP connect-src 'self'`). |
| **CRM / Automatización externa** | **NO-GO** | Retención inicial *in-product* (resumen mínimo dentro de la app). | Cero webhooks a HubSpot, Klaviyo u otro CRM externo. |
| **Activación piloto orgánico** | **Asistido (N2)** | Reclutamiento orgánico directo de cohorte piloto (`n >= 30` usuarios / `>= 7 días` continuos) una vez definida Q8 y superado corte Fase 6-MVP. | Cero claims absolutos (*"privacidad total"* prohibido; usar mecanismos verificables). |

---

## 2. Cronograma de Sprints y Fechas Clave

### 2.1 Secuencia Orientativa (Sprints de 2 Semanas + Compuertas por Evidencia)

`[Probable]` Al ser un proyecto greenfield ejecutado con gobernanza estricta y presupuesto `$0`, el cronograma es **referencial**: ninguna fase avanza por fecha de calendario, sino únicamente al cumplir su **Compuerta de Paso Basada en Evidencia**.

| Sprint (Orientativo) | Fase Canónica | Foco de Entrega | Compuerta de Paso Basada en Evidencia (Sin Evidencia = No Avanza) |
| :---: | :--- | :--- | :--- |
| **S0 (Completado)** | **Fase 1** — Arquitectura y diseño | Etapas R, E, S y P consolidadas en Obsidian (`Perfil-Cliente`, `Narrativa-y-UX`, `ADR-Hibrido`, `Spec`, `Backlog`, `Pendientes`). | **Firma CEO `BLK-RESPIRA-MoneyLive-20261219`** + resolución de Q1–Q8 + `estado_adr: "aprobado"`. |
| **S1** | **Fase 2 (Parte A)** — MVP Núcleo | `OP-00` (`.tete360-init.json` + `.gitignore` + monorepo + `docker-compose.yml`), `HU-01` (auth/sesiones/MFA), `HU-02` (`FORCE RLS` + `SET LOCAL`), `HU-11` (`audit_events`), CI etapas 1–4. | `postgres:17` CI verde validando aislamiento cross-tenant (`user_A` vs `user_B`), Argon2id/CSRF/rate-limit probados y 0 `float` en paquetes monetarios. |
| **S2** | **Fase 2 (Parte B)** — MVP Contable | `HU-03` (6 tipos cuenta), `HU-04` (decimal exacto + idempotencia), `HU-05` (transferencias neutras / `fx_clearing`), `HU-06` (UTC/IANA + reversos), `HU-07` (11 categorías + reglas básicas), `HU-10` (ISO 4217 + redondeo). | `100%` tests unitarios/integración verdes: `SUM(amount)=0`, error decimal `0.00%`, `0.00%` sin moneda, *Largest Remainder* sin residuo y `409` en idempotencia conflictiva. |
| **S3** | **Fase 2 (Parte C)** — MVP UI + Operación | `HU-08` (Dashboard Liquidez vs. Patrimonio), `HU-09` (persistencia + PWA `PURGE_PRIVATE_CACHES`), `HU-12` (mobile-first, claro/oscuro, `HV-FE-001`, Modo Discreto `CLS=0`), `HU-13`–`HU-15` (E2E, deploy staging ZT, backup cifrado). *(+ `HU-20` si CEO asigna a Fase 2).* | Staging desplegado tras Cloudflare Zero Trust; Playwright verde; 1 restauración de `pg_dump` cifrado en entorno aislado con `100%` de cuadre. |
| **S4** | **Fase 6 (Corte MVP)** — Calidad y Go-Live Piloto | `QA-01` (`legacy-scan`, CSP, `govulncheck`), `QA-02` (WCAG 2.2 AA, `INP < 150ms`, `LCP < 2.5s`), `OPS-01`–`OPS-02` (CI/CD 11/11), firma producción CEO e inicio piloto orgánico. | Certificado Doble QA en verde, 0 trackers en bundle, firma Nivel 3 en GitHub Environment `production`, `/healthz` + `/readyz` verdes + inicio cohorte piloto (`n >= 30`, `>= 7 d`). |
| **S5–S6** | **Fase 3** — Automatización | `HU-16` (OCR asíncrono `202`, `0%` auto-confirmación), `HU-17` (categorización `n>=3`, `>=80%`), `HU-18` (presupuestos/alertas `80%`/`100%`), *(y `HU-20` si aplica)*. | Decisión Storage Nivel 3 (Supabase vs. R2) y retención Q2 resuelta; pruebas `magic bytes`/EXIF/duplicados verdes; `0.00%` auto-confirmación OCR; línea base MVP recolectada. |
| **S7–S8** | **Fase 4** — Inteligencia financiera | `HU-21` (analítica `Chart.js v4` *tree-shaken* + `<table>` + proyecciones `>= 3` meses cerrados) y **`HU-19` (`savings_goals` / `goal_contributions`)**. | Bundle budget verificado (`~55–60 KB` gz lazy), separación visual/tabla `Histórico`/`Supuestos`/`Estimado`, metas exactas sin doble conteo y tests WCAG/E2E verdes. |
| **S9–S10** | **Fase 5** — Finanzas familiares | `HU-22` (2 roles exactos: `Administrador familiar` / `Miembro`, cuentas privadas por defecto, consentimiento explícito sin premarcar, RLS compartida). | Pruebas cross-family negativas verdes (cero fugas de cuentas privadas), invitaciones single-use SHA-256 verificadas y proveedor email Nivel 3 autorizado (si aplica). |
| **S11** | **Fase 6 (Cierre Integral)** — Release Consolidado | Re-auditoría completa de seguridad, `legacy-scan`, DR actualizado post-Fases 3–5, CI/CD 11 etapas y evaluación empírica para Etapa R (Resultados) y A (Alineación). | `100%` pruebas críticas verdes, `0` hallazgos altos/críticos, informe de telemetría privacy-first (`k >= 10`) y aprobación CEO. |

### 2.2 Matriz de Riesgos Operativos y Presupuestarios (`R-01` a `R-08`)

| ID | Riesgo | Prob. | Impacto | Mitigación Concreta | Gatillo de Escalamiento |
| :---: | :--- | :---: | :---: | :--- | :--- |
| **R-01** | **Cold starts / hibernación en free tier** (Render `15 min` → `30–60 s`; Neon `5 min` scale-to-zero). | Alta | Medio | UX asíncrona con aviso honesto de encendido en primer contacto; binario Go liviano (`~15–40 MB` RAM); mantener Docker portable. | Latencia real inaceptable en piloto (`n >= 30`) → presentar propuesta Nivel 3 (Cloud Run / plan pago). |
| **R-02** | **Pérdida de datos por ventana corta de restore en Neon Free (`6 h`)**. | Media | Crítico | Workflow diario GitHub Actions con `pg_dump --format=custom` cifrado (`age`/GPG) en artifact privado (30 d) + prueba de restauración en Fase 2 y trimestral (`RPO <= 24 h`). | Fallo consecutivo en `2` runs de backup → alerta inmediata y bloqueo de migraciones. |
| **R-03** | **Fuga cross-tenant vía connection pooling (`PgBouncer` / Neon `-pooler`)**. | Baja | Crítico | Obligatorio `BEGIN` + `SET LOCAL app.current_user_id` por transacción (nunca `SET` de sesión) + tests de integración negativos en CI etapa 4 (`user_A` vs `user_B`). | Cualquier test RLS en rojo → bloqueo total de merge y deploy. |
| **R-04** | **Falta de proveedor gratuito real para verificación de correo / recovery (`HU-01`)**. | Alta | Alto | Definir proveedor free-tier aprobado antes de apertura pública (Q3 de Spec); en staging local usar Mailpit/stub sin envío real. | Apertura a usuarios externos sin SMTP/API transaccional autorizado → bloqueo de lanzamiento piloto. |
| **R-05** | **Cambio unilateral de condiciones gratuitas** (ningún proveedor garantiza `$0` permanente). | Media | Alto | Portabilidad total: Docker estándar, PostgreSQL estándar, API S3-compatible y SPA estática sin lock-in propietario. | Cambio de cuotas/precio que impida `$0` → decisión CEO Nivel 3 (migración free alternativa o presupuesto). |
| **R-06** | **Requerimiento de tarjeta para almacenamiento OCR en Fase 3 (`Cloudflare R2`)** o pausa de `7 d` en `Supabase Storage`. | Alta | Medio | Resolver explícitamente antes de iniciar S5: aprobar tarjeta para R2 (`$0` dentro de `10 GB`, `$0` egress) o aceptar Supabase Storage con monitoreo de actividad. | Inicio de Fase 3 sin decisión de Storage firmada → pausa de `HU-16`. |
| **R-07** | **Scope creep** (exponer `OCR`, `savings_goals` o `Familia` antes de estabilizar el MVP). | Media | Alto | Feature flags server-driven (`ocr/budgets/goals/analytics/family = false` en Fase 2) ocultos de la navegación principal + armonización explícita de `savings_goals` en Fase 4. | Solicitud de exponer módulos futuros en Fase 2 → escalar a `operations-director`/CEO con impacto en S1–S4. |
| **R-08** | **Restricciones de uso comercial en hostings gratuitos** (p. ej. Vercel Hobby prohíbe uso comercial). | Media | Medio | Selección de **Cloudflare Pages** (uso comercial permitido y ancho de banda ilimitado). Revisar términos si Q4 define monetización futura. | Cambio en modelo de monetización (Q4) → revalidación legal de ToS antes de cobrar. |

---

## 3. Desglose Presupuestario y Asignación de Recursos

### 3.1 Presupuesto Verificado del MVP (`$0.00 USD/mes` sin Tarjeta)

> **Advertencia de gobernanza:** `[Seguro]` **Ningún proveedor comercial garantiza un plan gratuito de forma permanente.** Todas las cifras reflejan límites verificados en 2026 según `[[Sistema/ADR-Hibrido]]` §3.5. La arquitectura se mantiene portable para migrar sin refactor si cambian cuotas o políticas.

| Capa | Proveedor Seleccionado (`$0` sin tarjeta) | Límites Reales Verificados (2026) | Limitaciones Operativas y Mitigación | Costo Mensual |
| :--- | :--- | :--- | :--- | :---: |
| **Frontend SPA / PWA** | **Cloudflare Pages** | Ancho de banda estático ilimitado, `500` builds/mes, HTTPS auto, uso comercial **permitido**. | Sin hibernación (CDN edge global). | **$0.00 USD** |
| **Backend Go (Monolito)** | **Render Free** | `512 MB RAM`, `0.1 CPU`, `750 h/mes`, `5 GB` egress/mes, disco efímero, SSL auto. | **Hiberna a los `15 min`** inactivo; **cold start de `30–60 s`**. Mitigado con aviso UX honesto y binario Go liviano (`~15–40 MB`). *(Opción B: Railway Free `$5/mes` crédito sin tarjeta para staging).* | **$0.00 USD** |
| **Base de Datos ACID** | **Neon Free** (PostgreSQL) | `1 GB`/proyecto (`20 GB` cuenta), `100 CU-hours`/mes, **restore history de solo `6 h`**, PgBouncer incluido (`-pooler`). | **Escala a cero a los `5 min`**; `6 h` de restore mitigado con **`pg_dump` cifrado diario** en GitHub Actions (`RPO <= 24 h`). Exige **`SET LOCAL`** por transacción. | **$0.00 USD** |
| **Perímetro Admin / Staging** | **Cloudflare Zero Trust Free** | **Hasta `50` usuarios/asientos** `$0`, hasta `1,000` Tunnels, Access + Gateway DNS, logs `24 h`. | Bloquea al usuario #51 (no cobra automático). **No reemplaza** auth/RBAC/RLS del backend Go. | **$0.00 USD** |
| **CI/CD y Backups Cifrados** | **GitHub Actions Free** | Repositorio público ilimitado / cuota gratuita en privado; artifacts privados con retención `30 d` para `pg_dump` cifrado (`age`/GPG). | Si el repo es privado, vigilar minutos/mes y retención de artifacts para no superar cuota gratuita. | **$0.00 USD** |
| **Marketing / Pauta / CRM / Trackers** | **NO-GO** | Telemetría *first-party* anónima en backend Go (`k >= 10`). | Cero Meta CAPI, Google Ads, GA4, HubSpot o Klaviyo en app autenticada. | **$0.00 USD** |
| **TOTAL MVP (Fases 1, 2 y 6-MVP)** | | **Estabilidad sin tarjeta registrada** | | **$0.00 USD/mes** |

### 3.2 Decisión Diferida de Almacenamiento OCR (Fase 3)

| Opción | Límites Reales (2026) | Requiere Tarjeta | Riesgos / Condiciones | Costo Base |
| :--- | :--- | :---: | :--- | :---: |
| **Supabase Storage (Free)** | `1 GB` storage, `5 GB` egress/mes (+ `5 GB` cached). | **No** | Proyecto **pausa a los `7 días` de inactividad** (reactivación manual). Viable si CEO mantiene regla *"cero tarjeta"*. | **$0.00 USD** |
| **Cloudflare R2** | `10 GB`/mes, `1M` ops Clase A, `10M` ops Clase B, **`$0` egress**. | **Sí** | Sin hibernación y mejor perfil técnico/privacidad para OCR. **Exige aprobación Nivel 3 por método de pago**. | **$0.00 USD** *(dentro de cuota)* |

### 3.3 Asignación de Capacidad (Agentes Especializados)
- **Fase 2 (MVP):** `operations-director` (orquestación/higiene), `architect` (revisiones de fronteras/RLS), `backend-dev` (Go/SQL/migraciones/CI/backups), `frontend-dev` (React/TS/Tailwind/`HV-FE-001`/PWA), `ux-designer` (validación WCAG/tokens `--ml-*`), `qa-engineer` (tests críticos + E2E + DR), `code-reviewer` (auditoría de PRs/seguridad).
- **Fases 3–5:** mismos roles técnicos + `data-analyst` en Fase 4 (métrica privacy-first, `k >= 10` y consistencia de proyecciones).
- **Marketing (`copywriter`, `content-creator`, `performance-lead`, `seo-specialist`):** en pausa operativa hasta que la CEO autorice salida comercial o campañas externas (**Nivel 3**).

### 3.4 Los 6 Gatillos Exactos que Activan Gobernanza Nivel 3 (`> $0.00 USD` o Tarjeta)

Ningún agente ni proceso puede ejecutar cualquiera de las siguientes acciones sin autorización explícita previa de la CEO:
1. **Registro de tarjeta / método de pago en cualquier proveedor cloud** (p. ej. **Google Cloud Run**, **Cloudflare R2**, **Fly.io** o **Koyeb** con hold temporal `$29`).
2. **Escalado a plan de pago de hosting o base de datos** (eliminación de hibernación/cold starts en Render, ampliación de Neon > `1 GB` / `100 CU-h` o backups gestionados pagos).
3. **Alta o consumo en proveedor de correo transaccional de pago** (o cualquier cuota facturable para verificación de correo, recuperación de contraseña o invitaciones familiares).
4. **Compra de dominio personalizado, certificados pagos, herramientas SaaS o monitoreo de pago.**
5. **Activación de OCR gestionado de pago, APIs FX de pago o servicios IA/LLM de pago** *(estos últimos sujetos además a la compuerta técnica `>= 1,000` tx/mes, cobertura determinista `< 80%` o corrección `> 15%`, y mejora offline `>= +10 pp`)*.
6. **Activación de pauta digital, campañas pagadas, Meta CAPI/Google Ads/GA4 o CRM externo** *(siempre fuera de la app autenticada, aislados en landing pública `www.`)*.

---

## 4. Compuerta de Aprobación de la CEO (Gobernanza Nivel 3)

- **ID de Bloqueo Único:** **`BLK-RESPIRA-MoneyLive-20261219`**
- **Estado:** `⏸️ esperando_aprobacion_ceo`
- **Naturaleza de la parada:** `[Seguro]` **El pipeline se detiene síncronamente en Etapa P.** Ningún agente puede crear archivos en `<workspace>`, inicializar Git/CI, provisionar proveedores cloud ni avanzar a `/implementacion MoneyLive` hasta recibir **`"APROBADO"`** explícito en el chat o marcar **`- [x]`** en `[[Pendientes]]`.

### 4.1 Checklist de los 8 Requisitos de Aprobación Nivel 3

- [ ] **1. Aprobación formal del ADR Híbrido:** autorizar cambio de `estado_adr: "propuesto"` → `"aprobado"` en `[[Sistema/ADR-Hibrido]]`.
- [ ] **2. Aprobación de Spec MVP y resolución de preguntas abiertas (Q1–Q8):** validar `[[Specs/Spec - mvp-gestion-financiera]]` y responder las definiciones pendientes de §4.2 *(Q1 resuelta y Q5 resuelta parcialmente vía **`D-01`**, 2026-12-19)*.
- [ ] **3. Autorización de escritura en `<workspace>` y arranque de Fase 2:** habilitar la tarea operativa **`OP-00`** (`.tete360-init.json` + `.gitignore` blindado), estructura del monorepo y configuración inicial de repositorio/CI en GitHub.
- [ ] **4. Confirmación del stack gratuito definitivo (`$0.00 USD` sin tarjeta):** confirmar **Cloudflare Pages + Render Free + Neon Free + Cloudflare Zero Trust Free + GitHub Actions Free**, o autorizar explícitamente método de pago para **Google Cloud Run** / **Cloudflare R2** (Fase 3).
- [ ] **5. Proveedor de correo transaccional gratuito:** definir qué servicio `$0` se autoriza para `email_verify`, `password_reset` y futuras invitaciones familiares antes de la apertura pública.
- [ ] **6. Política de retención y privacidad:** fijar la ventana definitiva para `audit_events` (sugerido `12–24 meses`) y para imágenes OCR de Fase 3 (sugerido `24 h` descartadas / `30–90 d` confirmadas o borrado inmediato a solicitud).
- [ ] **7. Ratificación de la numeración canónica de 6 fases y armonización de `savings_goals`:** confirmar **Fase 1** = Arquitectura/diseño (Obsidian), **Fase 2** = MVP, **Fase 3** = Automatización, **Fase 4** = Inteligencia financiera *(incluyendo `savings_goals` / `HU-19`)*, **Fase 5** = Finanzas familiares (2 roles exactos) y **Fase 6** = Calidad y despliegue.
- [ ] **8. Ratificación del presupuesto `$0.00 USD` y bloqueo productivo:** confirmar `NO-GO` de pauta/CAPI/GA4/CRM en la app autenticada, los 6 gatillos de §3.4 y la protección del despliegue final vía GitHub Environment `production` con *Required reviewers*.

### 4.2 Preguntas Abiertas Clave de `[[Specs/Spec - mvp-gestion-financiera]]` a Resolver antes de Fase 2

| # | Tema (ref. Spec §7) | Decisión Necesaria del Dueño |
| :---: | :--- | :--- |
| **Q1** | **Moneda base y multimoneda** | **✅ RESUELTA — `D-01` (2026-12-19):** `[Seguro]` Moneda base **`DOP`** (`RD$`, ISO 4217, escala 2) y secundaria **`USD`** (`US$`, escala 2). Regla `RA-01`: subtotales nativos separados por `DOP` y `USD`; conversión consolidada opcional únicamente con tasa explícita `DOP <-> USD` en `fx_rates` (sin APIs FX pagas). |
| **Q2** | **Retención OCR y auditoría** | Días exactos de conservación de imágenes OCR descartadas (`24 h` propuesto), confirmadas (`30–90 d` o borrado inmediato) y `audit_events` (`12–24 meses` propuesto). |
| **Q3** | **Proveedores free y correo transaccional** | Confirmar arranque sin tarjeta (cold starts `30–60 s`) o tarjeta; indicar proveedor de correo transaccional gratuito real para apertura pública. |
| **Q4** | **Modelo de monetización futuro** | ¿Producto gratuito, *freemium*/suscripción o comercial? Impacta términos de uso de hosting y prioridades de Fases 4–5. |
| **Q5** | **País e impuestos prioritarios** | **✅ PARCIAL — `D-01` (2026-12-19):** `[Probable]` País piloto **República Dominicana** (`America/Santo_Domingo`, `UTC-4` sin DST). Referencia fiscal futura Fase 3 (OCR): **ITBIS (18%)** y comprobantes **NCF / e-CF** `[Probable]`, pendiente de validar antes de implementar Fase 3. |
| **Q6** | **Visibilidad de `OCR` y `Familia` en MVP** | ¿Ocultar completamente en barra principal (`feature_flags=false`, propuesta ADR) o mostrar deshabilitados con `"Próximamente"`? |
| **Q7** | **11 categorías iniciales y ubicación de CSV (`HU-20`)** | Proveer los 11 nombres canónicos y tipo (`income`/`expense`/`internal`); confirmar si Exportación CSV (`HU-20`) va en **Fase 2 (MVP)** o **Fase 3**. |
| **Q8** | **Numeración unificada y cohorte piloto** | Confirmar **MVP = Fase 2** y definir canal/cohorte del piloto orgánico (`n >= 30` registros/usuarios durante `>= 7 días` continuos). |

#### Decisiones Cerradas Registradas en Compuerta
- **`D-01` (2026-12-19) — Moneda base, par secundario, país piloto y regla FX (`RA-01`):**
  - `[Seguro]` Moneda base por defecto: **`DOP`** (`RD$`, ISO 4217, escala `2` decimales).
  - `[Seguro]` Moneda secundaria: **`USD`** (`US$`, ISO 4217, escala `2` decimales).
  - `[Probable]` País piloto: **República Dominicana** (derivado de `DOP`/`RD$`), zona horaria IANA por defecto **`America/Santo_Domingo`** (`UTC-4`, sin DST).
  - `[Probable]` Referencia fiscal futura Fase 3 (OCR): **ITBIS (18%)** y comprobantes fiscales dominicanos (**NCF / e-CF**), a validar antes de implementar Fase 3.
  - `[Seguro]` Regla multimoneda (`RA-01`): subtotales nativos separados por `DOP` y `USD` por defecto; conversión consolidada opcional únicamente con tasa explícita `DOP <-> USD` registrada en `fx_rates` (sin APIs FX pagas).
  - `[Seguro]` *Estado de la compuerta:* **`BLK-RESPIRA-MoneyLive-20261219` permanece ABIERTA** (restan requisitos 1–8 y preguntas Q2, Q3, Q4, Q6, Q7, Q8).

### 4.3 Siguiente Paso Autorizado tras Firma
- Con `"APROBADO"` en el chat (o `- [x]` en `[[Pendientes]]`), el flujo avanza a **`/implementacion MoneyLive`**, iniciando obligatoriamente por **`OP-00` (`.tete360-init.json` + `.gitignore`)** y la **Fase 2 (MVP funcional)**.