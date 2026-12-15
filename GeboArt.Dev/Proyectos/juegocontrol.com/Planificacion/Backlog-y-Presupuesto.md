---
tipo: planificacion
proyecto: juegocontrol.com
marca: JuegoControl
etapa_respira: Planificacion
estado: aprobado_consenso_n1_pendiente_n3
bloqueo_id: "BLK-RESPIRA-juegocontrol-20261214"
fecha: "2026-12-14"
presupuesto_total_usd: 0.00
tags:
  - juegocontrol-com
  - planificacion
  - respira
  - gobernanza-n3
  - trinomio-estrategico
---

# Planificación Estratégica y Backlog: juegocontrol.com

> **Proyecto:** [[juegocontrol.com]] (`JuegoControl`)  
> **Etapa RESPIRA®:** P — Planificación (Modo `--total` / Consenso Nivel 1 aprobado; Compuertas Nivel 3 bloqueantes)  
> **Custodios:** `operations-director` (AI COO) · `account-lead` · `product-owner`  
> **Fecha:** 2026-12-14  
> **Entradas Vinculantes:** [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]] · [[UX/UX - Plataforma Integral Admin Seguridad Cliente]] · [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]] · [[Sistema/ADR-Hibrido]] · [[Estructura/Copy-Seguridad-y-Confianza]] · [[Decisiones/Acta de Consenso - plataforma-integral-admin-seguridad-cliente]]

---

## Diagnóstico Operativo Inicial

`[Seguro]` La Etapa P consolida el **Trinomio Estratégico** de `juegocontrol.com` (**Portal Web Seguro/Trust Center**, **Interfaz Cliente con `Mi Cuenta` y contexto multi-juego**, y **Panel Administrativo RBAC**) en un backlog ejecutable de costo **$0.00 USD** en entorno local/pruebas, preservando la integridad de datos (cero `DROP TABLE`), el blindaje de endpoints administrativos y la suite existente (`214+` pruebas backend y `SmartPlatform.test.tsx`). Toda acción de gasto (`> $0`), `git commit`/`push`, provisión de secretos productivos y despliegue queda estrictamente retenida bajo compuertas Nivel 3 en [[Pendientes]].

---

## 1. Backlog Consolidado de Entregables (Software + Marketing/Copy + Doble QA)

### 1.1 Ingeniería Backend (`backend-dev` — FastAPI / SQLAlchemy Async / SQLite WAL)

| ID | Tarea | Historias / Decisiones | Dependencias | Prioridad |
|---|---|---|---|---|
| **BE-01** | **Configuración y Guardias Productivas (`backend/app/config.py`):** `app_name="JuegoControl API"`, `environment`, validación `validate_production_secrets()` (`jwt_secret_key >= 32 chars` en prod), `cors_origins` por entorno, `rate_limit_enabled`, `admin_bootstrap_email/password`, `allowed_extractor_hosts`. | `HU-SEG-02`, `HU-SEG-03`, `DEC-20261104-01`, `D-5` | Ninguna | Must |
| **BE-02** | **Modelos y Migración SQLite No Destructiva (`models.py`, `database.py`):** Extender `User` (`role`, `last_login_at`, `failed_login_attempts`, `locked_until`, `token_version`); crear `AdminAuditLog` y `LotteryMatrixConfig`; erradicar todo `DROP TABLE IF EXISTS` reemplazándolo por `PRAGMA table_info` + `ALTER TABLE ADD COLUMN` idempotente; alinear `DEFAULT_PLANS` (`$0` y `$3.99 USD/mes` / `$39.90/año`); implementar `seed_default_games` (Power Lotto activo + 15+ juegos `coming_soon`) y `ensure_bootstrap_admin`. | `HU-SEG-04`, `HU-ADM-03`, `HU-ADM-04`, `DEC-20261104-02`, `DEC-20261104-04`, `D-1`, `D-4` | BE-01 | Must |
| **BE-03** | **Middleware OWASP, Rate Limit `429` y Handler 500 (`middleware/security.py`, `main.py`):** Implementar `SecurityHeadersMiddleware` (`CSP`, `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `HSTS` condicionado a HTTPS/prod), `SlidingWindowRateLimitMiddleware` (`Retry-After` + `reset()` para tests), CORS estricto y handler global HTTP 500 sanitizado con `correlation_id`. | `HU-SEG-03`, `D-2` | BE-01 | Must |
| **BE-04** | **Auth Endurecido, Lockout 5/15 min y Derechos ARCO Ley 172-13 (`security.py`, `auth_service.py`, `routers/auth.py`):** Guardia `require_admin_user` (`401`/`403`), validación `is_active` y `token_version` (`tv`), lockout tras 5 fallos por 15 min, complejidad de contraseña, `PATCH /auth/profile`, `POST /auth/change-password`, `POST /auth/logout-all`, `GET /auth/export-data` y `DELETE /auth/account` (cancelación previa Pro y bloqueo último `admin` `409`). | `HU-SEG-03`, `HU-CLI-02`, `HU-CLI-06`, `DEC-20261104-03`, `D-2` | BE-02 | Must |
| **BE-05** | **Cierre RBAC de Rutas Sensibles, Anti-SSRF y Purga Pública (`sync.py`, `config.py`, `backtest.py`, `payments.py`, `public.py`, `quotas.py`, `paypal_service.py`):** Exigir `require_admin_user` en `/sync/*`, `/config*` y `PUT /backtest/prizes`; deshabilitar `/payments/paypal/mock-trigger` (`404` si prod o `PAYPAL_MOCK_MODE=false` + `require_admin_user`); validación anti-SSRF en URLs salientes; `quotas.py` a `$3.99`; purgar `PBKDF2-HMAC-SHA256` / `JWT` / `Zero-IDOR` en `public.py` y `schemas.py` añadiendo `GET /public/trust-summary`. | `HU-SEG-01`, `HU-SEG-04`, `HU-ADM-01`, `DEC-20261104-05`, `D-3`, `D-4` | BE-03, BE-04 | Must |
| **BE-06** | **Módulos Admin y Catálogo Multi-Juego (`services/admin_service.py`, `routers/admin.py`, `routers/games.py`):** Endpoints `/admin/overview` (KPIs + series 30d/planes/sync), `/admin/users` y `PATCH /admin/users/{id}` (con protección último `admin` `409` e inserción en `AdminAuditLog`), `/admin/subscriptions`, `/admin/sync-status`, `/admin/sync/trigger` (con lock asyncio), `/admin/audit-logs` (inmutable), `/admin/games` y `GET /api/v1/games`. | `HU-ADM-01..06`, `HU-CLI-04`, `DEC-20261104-04` | BE-02, BE-04 | Must |
| **BE-07** | **Stubs Draft `$0` CAPI/CRM (`FEATURE_*=false`):** Estructura opcional de normalización SHA-256 y supresión por *Pausa Consciente* desactivada por defecto (`$0.00`, sin credenciales ni llamadas salientes). | `Sistema/ADR-Hibrido`, `D-5` | BE-06 | Could |

### 1.2 Ingeniería Frontend (`frontend-dev` — React 19 / TypeScript / Tailwind CSS / Apache ECharts)

| ID | Tarea | Historias / Decisiones | Dependencias | Prioridad |
|---|---|---|---|---|
| **FE-01** | **Unificación de Marca, Purga de Copy y Cliente API (`index.html`, `package.json`, `api.ts`, `types/api.ts`, `LegalTermsModal`, `LegalComplianceFooter`, `SecurityAndFaqSection`):** Reemplazar `Lotto Analyzer` por `JuegoControl` (`DEC-20261104-01`), purgar `PBKDF2`/`HMAC`/`SHA256`/`JWT`/`Zero-IDOR` (`DEC-20261104-05`), implementar Trust Center con estado operativo en vivo (`TrustCenterSection`) y adjuntar `getAuthHeaders()` en `getTrendProjection`, `generateRecommendations`, `generateWheel`, `runBacktest` y `getSyncStatus` (`D-4`). | `HU-SEG-01`, `HU-SEG-02`, `HU-SEG-04`, `D-4` | BE-05 | Must |
| **FE-02** | **Erradicación de Demo Auth y Checkout Real (`AuthModalDrawer.tsx`, `PricingPlansModal.tsx`, `AuthorizedB2BRedirectCard.tsx`):** Eliminar `handleQuickDemoAccess`, `DemoQuant2026`, `fallbackDemoUser` y fake Pro en `localStorage`; mostrar avisos humanos de lockout (15 min) y `429` (`Retry-After`); alinear precios a `$0` y `$3.99 USD/mes` (`$39.90/año`) conectados a `/subscriptions/checkout-paypal`. | `HU-SEG-03`, `HU-SEG-04`, `HU-CLI-03`, `D-4` | FE-01, BE-04 | Must |
| **FE-03** | **Router Nativo, App Shell Limpio y Contexto Multi-Juego (`useAppRouter.ts`, `App.tsx`, `Header.tsx`, `Navigation.tsx`, `GameContextSwitcher.tsx`, `GameCatalogModal.tsx`):** Sincronización History API sin librerías externas (`HV-FE-001`), ocultamiento total de `SettingsDrawer` y trigger sync para `role !== 'admin'`, conmutador `Vista Cliente ↔ Panel Admin` exclusivo de `admin`, guardia `AccessRestrictedView` en `/admin*` y selector multi-juego (`<dialog>` nativo) con Power Lotto activo y 15+ juegos `Próximamente`. | `HU-CLI-01`, `HU-CLI-04`, `HU-CLI-05`, `HU-ADM-01` | FE-01, BE-06 | Must |
| **FE-04** | **Centro de Cuenta y Seguridad (`ClientAccountView.tsx` en `/mi-cuenta`):** Perfil (`display_name`), protección/actividad (`last_login_at`), cambio seguro de contraseña con invalidación remota, cierre global de sesiones (`logout-all`), plan y pagos reales (`$0`/`$3.99`), Pausa Consciente y derechos ARCO Ley 172-13 (descarga JSON y `<dialog>` de baja con texto `"ELIMINAR"`). | `HU-CLI-02`, `HU-CLI-03`, `HU-CLI-06` | FE-02, FE-03, BE-04 | Must |
| **FE-05** | **Panel Administrativo RBAC con Apache ECharts (`AdminConsoleView.tsx` en `/admin/*`):** Sidebar `256px` / Topbar `64px` / Bento Grid `grid-cols-12` (y card lists móviles `< 768px`, targets `>= 44px`, WCAG 2.1 AA); `AdminOverviewView` (4 KPIs + 3 gráficos ECharts: tendencia 30d, donut planes, salud sync), `AdminUsersView` (con `<dialog>` confirmación y bloqueo último admin), `AdminDrawsSyncView` (`SyncLog`, `SettingsDrawer` aislado y catálogo), `AdminSubscriptionsView` y `AdminAuditLogView` inmutable. | `HU-ADM-01..06`, `DEC-20261104-02` | FE-03, BE-06 | Must |

### 1.3 Copywriting, Brand Safety y Cumplimiento Editorial (`copywriter` & `qa-director`)

| ID | Tarea | Artefacto Fuente | Dependencias | Prioridad |
|---|---|---|---|---|
| **MK-01** | **Integración de Microcopy *Quiet Luxury Fintech*:** Verificar fidelidad literal en componentes públicos (`TrustCenterSection`, `LegalTermsModal`, `AuthModalDrawer`, `ClientAccountView`, `AdminConsoleView`) conforme a [[Estructura/Copy-Seguridad-y-Confianza]]. | [[Estructura/Copy-Seguridad-y-Confianza]] | FE-01..FE-05 | Must |
| **MK-02** | **Auditoría Brand Safety (`qa-director`):** Certificar `0` ocurrencias de `Lotto Analyzer`, `PBKDF2`, `HMAC`, `SHA256`, `JWT`, `Zero-IDOR`, `DemoQuant2026`, `fallbackDemoUser` o promesas mágicas de ganancia (`DEC-20261104-01/03/05`) en UI pública y `/api/v1/public/*`. | [[Implementacion/Certificado-Doble-QA]] | FE-01..FE-05 | Must |

### 1.4 Doble QA, Revisión de Código y Documentación (`qa-engineer` & `code-reviewer`)

| ID | Tarea | Alcance de Verificación | Dependencias | Prioridad |
|---|---|---|---|---|
| **QA-01** | **Suite Backend y Actualización Controlada de Legacy (`D-3`):** Actualizar las 4 pruebas administrativas en `test_api.py` (`test_sync_status_endpoint`, `test_config_endpoints`, `test_historical_sync_endpoint`) y `test_backtest.py` (`test_rest_prizes_endpoints`) usando `admin_headers` + validando `401`/`403`; crear `test_security_rbac_admin.py` (RBAC, `409` último admin, `429`, lockout 5 intentos, anti-SSRF, migración sin `DROP TABLE`, ARCO Ley 172-13); ejecutar `pytest` completo (`100%` verde). | `backend/tests/*` | BE-01..BE-06 | Must |
| **QA-02** | **Suite Frontend, Build y Baseline Web Guidance (`HV-FE-001`):** Actualizar aserciones legadas en `SmartPlatform.test.tsx` (Tests 9, 12, 13, 14, 16) + añadir tests para `ClientAccountView`, `AdminConsoleView`, `GameCatalogModal` y guardia RBAC; ejecutar `npm test`, `npm run build` y `npx modern-web-guidance@latest legacy-scan .`. | `frontend/src/**` | FE-01..FE-05 | Must |
| **QA-03** | **Certificado Doble QA & `README.md`:** Documentar arquitectura del Trinomio y variables de entorno (`JWT_SECRET_KEY`, `CORS_ORIGINS`, `ADMIN_BOOTSTRAP_*`) en `README.md` y emitir `Implementacion/Certificado-Doble-QA.md` (Técnico + Brand Safety). | `README.md` + Vault | QA-01, QA-02, MK-02 | Must |
| **CR-01** | **Revisión Senior de Código (`code-reviewer`):** Revisión integral de seguridad OWASP, Zero-Secrets, no duplicación y cumplimiento estricto de `ADR 010` y `Spec`. | Repo completo | QA-01, QA-02 | Must |

---

## 2. Cronograma de Sprints y Secuencia de Ejecución

> Al operar bajo modo `--total` (`ejecucion-total`) con presupuesto de ingeniería local `$0.00 USD`, la ejecución de la **Etapa I (Implementación + Doble QA)** procede de forma continua en entorno local tras la validación Paso 3 de este plan, deteniéndose únicamente ante las compuertas Nivel 3 de despliegue, `git commit`/`push` y pauta.

| Fase / Sprint | Ventana Operativa | Entregables Clave | Criterio de Salida (DoD) |
|---|---|---|---|
| **Sprint 1 — Cimientos de Seguridad, BD y RBAC** | Días 1–2 (Secuencia Inmediata `BE-01..BE-06`) | Config productiva, migración SQLite sin `DROP TABLE`, middleware OWASP/429, lockout 5/15 min, `token_version`, ARCO Ley 172-13, endpoints `/admin/*` y `/games`, cierre RBAC de rutas abiertas. | `pytest` completo en verde + `test_security_rbac_admin.py` pasando (`0` brechas RBAC/SSRF). |
| **Sprint 2 — Portal Seguro, `Mi Cuenta` y Consola Admin** | Días 3–5 (Secuencia `FE-01..FE-05` + `MK-01`) | Unificación `JuegoControl`, Trust Center humano, eliminación de `DemoQuant2026` y fake Pro `localStorage`, `getAuthHeaders()` en `api.ts`, `useAppRouter`, `GameCatalogModal`, `ClientAccountView`, `AdminConsoleView` + Apache ECharts. | `npm test` y `npm run build` sin errores + `0` ocurrencias de copy prohibido. |
| **Sprint 3 — Doble QA, Code Review y Cierre Local** | Día 6 (`QA-01..QA-03`, `MK-02`, `CR-01`) | Certificado Doble QA (`Implementacion/Certificado-Doble-QA.md`), `legacy-scan`, aprobación de `code-reviewer` y actualización de `README.md`. | **Etapa I completa localmente a $0.00 USD**. |
| **Post-Compuerta Nivel 3 — Release, Producción, Etapas R y A** | Sujeto a firma del Dueño (`BLK-*-GIT`, `BLK-*-PROD`, `BLK-*-PAUTA`) | `git commit`/`push`, cutover PostgreSQL/Alembic + cookie `HttpOnly` + secretos reales en producción, activación CAPI/CRM y medición de CAC/ROAS real (Etapas R y A). | Autorización explícita `- [x]` del Dueño en [[Pendientes]]. |

---

## 3. Desglose Presupuestario y Asignación de Recursos

| Concepto / Partida | Alcance | Costo Asignado (USD) | Nivel de Gobernanza | Estado |
|---|---|---|---|---|
| **Desarrollo Backend & Seguridad RBAC** | `BE-01..BE-07` en entorno local (`sqlite+aiosqlite`) | **$0.00 USD** | Nivel 1 / Consenso `--total` | Autorizado |
| **Desarrollo Frontend Trinomio + Apache ECharts** | `FE-01..FE-05` usando dependencias ya instaladas | **$0.00 USD** | Nivel 1 / Consenso `--total` | Autorizado |
| **Doble QA, Brand Safety & Code Review** | `pytest`, `npm test`, `build`, `legacy-scan`, `qa-director` | **$0.00 USD** | Nivel 1 / Consenso `--total` | Autorizado |
| **Tracking Server-Side CAPI / CRM (Borrador)** | Flags `FEATURE_CAPI_ENABLED=false` y `FEATURE_CRM_SYNC_ENABLED=false` | **$0.00 USD** | Nivel 1 (Solo diseño/código inactivo) | Autorizado |
| **Infraestructura Producción (PostgreSQL, Hosting, Dominio, Secretos)** | Provisionamiento live y cutover productivo | **Pendiente de cotización/firma** | **Nivel 3 (Bloqueante)** | **Pausado (`BLK-*-PROD`)** |
| **Pauta Publicitaria (Meta Ads / Google Search)** | Adquisición de tráfico y activación CAPI/CRM live | **$0.00 USD (Bloqueado `> $0`)** | **Nivel 3 (Bloqueante)** | **Pausado (`BLK-*-PAUTA`)** |
| **TOTAL PRESUPUESTO ACTIVO ETAPA P / I** | **Ejecución local completa hasta Doble QA** | **$0.00 USD** | **Gobernanza Estricta `$0`** | **Aprobado por Consenso** |

---

## 4. Compuertas de Aprobación de la CEO / Dueño (Gobernanza Nivel 3)

En estricto cumplimiento de las salvaguardas inviolables de TÊTE 360, **ninguna de las siguientes acciones se ejecutará sin autorización expresa del dueño en [[Pendientes]]**:

1. **`BLK-RESPIRA-juegocontrol-20261214-GIT`**: Autorización expresa para ejecutar `git commit` y `git push` sobre el repositorio `d:\GeboArt.Dev\juegocontrol.com`.
2. **`BLK-RESPIRA-juegocontrol-20261214-PROD`**: Autorización para despliegue a producción, corte de base de datos a PostgreSQL + Alembic + cookie `HttpOnly`/CSRF HTTPS, y provisión de secretos reales (`JWT_SECRET_KEY`, `ADMIN_BOOTSTRAP_EMAIL`, `ADMIN_BOOTSTRAP_PASSWORD`, `CORS_ORIGINS`, credenciales PayPal live, CAPI/CRM).
3. **`BLK-RESPIRA-juegocontrol-20261214-PAUTA`**: Asignación de presupuesto publicitario real (`> $0 USD`), activación de `FEATURE_CAPI_ENABLED=true` / `FEATURE_CRM_SYNC_ENABLED=true` y ejecución post-lanzamiento de las Etapas **R (Resultados en producción)** y **A (Alineación)**.

---

[[juegocontrol.com|Volver al MOC]] · [[Pendientes|Ir a Compuertas Nivel 3]] · [[Decisiones/Acta de Consenso - plataforma-integral-admin-seguridad-cliente|Ver Acta de Consenso]]
