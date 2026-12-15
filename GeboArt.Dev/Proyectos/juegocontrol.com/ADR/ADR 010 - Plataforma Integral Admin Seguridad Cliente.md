---
tags:
  - juegocontrol.com
  - adr
  - seguridad
  - rbac
  - admin
  - cliente
  - multi-juego
tipo: adr
proyecto: juegocontrol.com
marca: JuegoControl
numero: "010"
estado: propuesta-consenso
fecha: 2026-12-14
referencia: "[[juegocontrol.com]]"
spec_origen: "[[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]]"
ux_origen: "[[UX/UX - Plataforma Integral Admin Seguridad Cliente]]"
adr_hibrido: "[[Sistema/ADR-Hibrido]]"
---

# ADR 010 - Plataforma Integral: Sitio Seguro, Interfaz Cliente y Panel Administrativo

- **Estado:** Propuesta para Consenso
- **Fecha:** 2026-12-14
- **Proyecto:** [[juegocontrol.com]] (`JuegoControl`)
- **Dominio:** Backend (FastAPI / SQLAlchemy Async), Seguridad (OWASP / RBAC), Frontend (React 19 / Tailwind / Apache ECharts)

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1 Pre-flight Check en Memoria Institucional
- `[Seguro]` **Consulta a `Aprendizajes/Hipotesis-Validadas.md` (`HV-FE-001`):** Para la evolución del App Shell cliente, modales destructivos (`<dialog>`), menú contextual de juegos y sincronización de rutas URL, se adopta el estándar **Baseline (Widely Available)** nativo del navegador sin añadir librerías JavaScript de UI o enrutamiento pesadas. `qa-engineer` deberá certificar la ausencia de patrones obsoletos mediante `npx modern-web-guidance@latest legacy-scan .`.
- `[Seguro]` **Decisiones Vinculantes (`Historial-Decisiones.md`):**
  - `DEC-20261104-01`: Marca única **`JuegoControl`** (`juegocontrol.com`), eliminando `"Lotto Analyzer"` y `"LOTTOANALYZER PRO"`.
  - `DEC-20261104-02`: Catálogo comercial unificado en **Plan Básico Gratis (`$0.00/mes`)** y **Plan Analista Pro (`$3.99 USD/mes`**, con opción anual `$39.90 USD/año`).
  - `DEC-20261104-03`: Exención ante el Ministerio de Hacienda y cumplimiento integral de la **Ley No. 172-13** (portabilidad ARCO y baja definitiva).
  - `DEC-20261104-04`: Plataforma multi-juego extensible (**15+ loterías** en `LotteryMatrixConfig`, con Power Lotto 6+2 activo como Flagship MVP).
  - `DEC-20261104-05`: Erradicación total de jerga criptográfica (`PBKDF2`, `HMAC`, `SHA256`, `JWT`, `Zero-IDOR`, `HS256`) en UI pública y endpoints `/api/v1/public/*`.

### 1.2 Historias Cubiertas de la Spec
Este ADR cubre la totalidad de las 16 historias especificadas en [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]]:
- **Pilar 1 (Seguridad y Trust Center):** `HU-SEG-01`, `HU-SEG-02`, `HU-SEG-03`, `HU-SEG-04`.
- **Pilar 2 (Interfaz Cliente y `Mi Cuenta`):** `HU-CLI-01`, `HU-CLI-02`, `HU-CLI-03`, `HU-CLI-04`, `HU-CLI-05`, `HU-CLI-06`.
- **Pilar 3 (Panel Administrativo RBAC):** `HU-ADM-01`, `HU-ADM-02`, `HU-ADM-03`, `HU-ADM-04`, `HU-ADM-05`, `HU-ADM-06`.

### 1.3 Diagnóstico Técnico Base
- `[Seguro]` La inspección del repositorio actual (`backend/app/*` y `frontend/src/*`) confirma 7 brechas críticas: (1) ausencia de columna `role` y guardia RBAC en `/sync/*`, `/config*`, `PUT /backtest/prizes` y `/payments/paypal/mock-trigger`; (2) sentencias `DROP TABLE IF EXISTS` en `_migrate_sqlite_schema_if_needed` (`backend/app/database.py`); (3) fallback público de `jwt_secret_key` y `paypal_mock_mode=True` por defecto en `backend/app/config.py`; (4) ausencia de cabeceras OWASP, rate limiting `429` y lockout por fuerza bruta; (5) exposición de `PBKDF2-HMAC-SHA256` / `Zero-IDOR` en `public.py`, `schemas.py` y `LegalTermsModal.tsx`; (6) bypass de cuotas en `frontend/src/services/api.ts` + simulación de Pro en `localStorage` (`PricingPlansModal.tsx`) + acceso demo simulado `fallbackDemoUser` (`AuthModalDrawer.tsx`); y (7) exposición de `SettingsDrawer` técnico al cliente final sin vista `/mi-cuenta` ni consola `/admin`.
- `[Probable]` Mantener el token JWT Bearer endurecido con `token_version`, lockout y cabeceras OWASP en esta iteración —diferiendo el corte a cookies `HttpOnly` a producción HTTPS— preserva compatibilidad con la suite existente de `pytest` (`ASGITransport`) y `SmartPlatform.test.tsx`, cerrando los vectores críticos sin regresiones en los 214 tests existentes.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura modular monolítica endurecida sobre **FastAPI + SQLAlchemy 2.0 Async** en backend y **React 19 + TypeScript + Tailwind CSS + Apache ECharts** en frontend, con separación estricta de dominios **Público (`public`)**, **Cliente (`auth` / `tickets` / `games`)** y **Administrativo (`admin` bajo `require_admin_user`)**.

```mermaid
flowchart LR
    subgraph Browser ["SPA React 19 (juegocontrol.com)"]
        ROUTER["useAppRouter (History API nativa)"]
        PORTAL["LandingPortalView + TrustCenterSection"]
        CLIENT["Client Shell + GameContextBar + ClientAccountView (/mi-cuenta)"]
        ADMIN["Admin Shell + ECharts + Users/Sync/Subs/Audit (/admin/*)"]
    end

    subgraph FastAPI ["Backend FastAPI (/api/v1)"]
        MW["SecurityHeadersMiddleware + RateLimitMiddleware (429) + CORSMiddleware"]
        AUTH_R["/auth/* (me, profile, change-password, logout-all, export-data, account)"]
        PUB_R["/public/portal-summary + /public/trust-summary + /games"]
        ADM_R["/admin/* + /sync/* + /config* + PUT /backtest/prizes (require_admin_user)"]
        SVC["Services: AuthService, AdminService, LotteryCatalogService, SyncService, SubscriptionService"]
    end

    subgraph DB ["Persistencia"]
        SQL["SQLite WAL (PRAGMA table_info + ALTER TABLE idempotente)"]
    end

    ROUTER --> PORTAL & CLIENT & ADMIN
    PORTAL & CLIENT & ADMIN --> MW
    MW --> PUB_R & AUTH_R & ADM_R
    PUB_R & AUTH_R & ADM_R --> SVC --> SQL
```

### 2.1 Inventario de Archivos a Crear / Modificar

#### Backend (`backend/`)
- **Modificar:**
  - `backend/app/config.py`: `app_name="JuegoControl API"`, `environment` (`development | test | production`), `jwt_secret_key` con validación productiva, `cors_origins` parametrizable vía env, `paypal_mock_mode` controlado, `rate_limit_enabled`, `admin_bootstrap_email` / `admin_bootstrap_password`, `allowed_extractor_hosts`.
  - `backend/app/database.py`: Reemplazar **todos** los `DROP TABLE IF EXISTS` en `_migrate_sqlite_schema_if_needed` por inspección `PRAGMA table_info` + `ALTER TABLE ... ADD COLUMN`; actualizar `seed_default_plans` para alinear precios (`$0` y `$3.99 USD/mes`); añadir `seed_default_games` (`LotteryMatrixConfig`) y `ensure_bootstrap_admin`.
  - `backend/app/models.py`: Extender `User` (`role`, `last_login_at`, `failed_login_attempts`, `locked_until`, `token_version`); añadir modelos `AdminAuditLog` y `LotteryMatrixConfig`; actualizar `DEFAULT_PLANS` conforme a `DEC-20261104-02`.
  - `backend/app/schemas.py`: Actualizar `PublicPortalSummaryResponse` (purgar `PBKDF2-HMAC-SHA256`), `UserProfileResponse` (`role`, `last_login_at`, `tier`, `subscription_status`), añadir esquemas de perfil, cambio de contraseña, exportación ARCO, baja de cuenta, catálogo multi-juego y consola `/api/v1/admin/*`.
  - `backend/app/security.py`: Verificación de `is_active` y `token_version` en `get_current_user` y `get_optional_user`; implementar `require_admin_user` (`401`/`403`).
  - `backend/app/services/auth_service.py`: Lockout por 5 fallos (`15 min`), `last_login_at`, validación de complejidad de contraseña, `token_version` en claim JWT (`tv`), `update_profile`, `change_password`, `logout_all`, `export_user_data`, `delete_account` (con cancelación previa de suscripción activa).
  - `backend/app/services/paypal_service.py` y `backend/app/services/subscription_service.py`: `brand_name="JuegoControl"`, precios `$3.99`/`$39.90`, bloqueo de `trigger_mock_webhook` fuera de `development`/`test` o cuando `PAYPAL_MOCK_MODE=false`.
  - `backend/app/quotas.py`: Alinear `build_upgrade_options()` a `$3.99 USD/mes` (`Analista Pro`).
  - `backend/app/routers/auth.py`, `public.py`, `sync.py`, `config.py`, `backtest.py`, `payments.py`: Aplicar `require_admin_user`, validación anti-SSRF en `config.py`, purga de jerga en `public.py`, nuevos endpoints de cuenta en `auth.py`.
  - `backend/app/main.py`: Middleware de cabeceras OWASP, middleware Rate Limiter, handler global HTTP 500 con `correlation_id`, CORS restringido, inclusión de `admin.router` y `games.router`, bootstrap de admin y juegos en `lifespan`.
- **Crear:**
  - `backend/app/middleware/security.py`: `SecurityHeadersMiddleware` y `SlidingWindowRateLimitMiddleware` (con método `reset()` para fixtures de test).
  - `backend/app/services/admin_service.py`: Lógica de KPIs/series ECharts, gestión de usuarios con protección del último admin activo, lectura paginada de `SyncLog` y `Subscription`/`PaymentTransaction`, y escritura inmutable en `AdminAuditLog`.
  - `backend/app/routers/admin.py`: Endpoints `/api/v1/admin/*` protegidos por `require_admin_user`.
  - `backend/app/routers/games.py`: Endpoint público/cliente `GET /api/v1/games`.
  - `backend/tests/test_security_rbac_admin.py`: Suite exhaustiva de RBAC, cabeceras OWASP, HTTP 429, lockout 5 intentos, migración no destructiva, ARCO Ley 172-13 y protección del último admin.

#### Frontend (`frontend/`)
- **Modificar:**
  - `frontend/index.html` y `frontend/package.json`: Identidad canónica `JuegoControl` (`juegocontrol.com`).
  - `frontend/src/types/api.ts`: Extender `UserProfileResponse` (`role`, `last_login_at`, `tier`, `subscription_status`), añadir tipos `LotteryGameItem`, `AdminOverviewResponse`, `AdminUserItem`, `AdminAuditLogItem`, `AccountExportResponse`.
  - `frontend/src/services/api.ts`: Corregir omisión de `getAuthHeaders()` en `getTrendProjection`, `generateRecommendations`, `generateWheel`, `runBacktest`, `getSyncStatus`; añadir métodos de cuenta (`/auth/profile`, `/auth/change-password`, `/auth/logout-all`, `/auth/export-data`, `/auth/account`), `/games` y `/api/v1/admin/*`; actualizar `FALLBACK_PUBLIC_PORTAL_SUMMARY` sin jerga prohibida.
  - `frontend/src/App.tsx`: Sincronización de rutas URL con `useAppRouter` (History API segura ante SSR/Node), aislamiento de `SettingsDrawer` solo para `admin`, conmutador `Vista Cliente` ↔ `Panel Admin`, ruta `/mi-cuenta` y guardia `AccessRestrictedView` en `/admin*`.
  - `frontend/src/components/layout/Header.tsx` y `Navigation.tsx`: Branding `JuegoControl`, eliminación de engranaje `Settings` y trigger sync para clientes, indicador pasivo de actualización, `GameContextSwitcher` visible, acceso a `Mi Cuenta` y botón `Panel Admin` condicional a `user.role === 'admin'`.
  - `frontend/src/components/auth/AuthModalDrawer.tsx`: Eliminar `handleQuickDemoAccess`, `DemoQuant2026` y `fallbackDemoUser`; añadir manejo humano de bloqueo temporal (15 min) y HTTP `429` con cuenta regresiva `Retry-After`.
  - `frontend/src/components/monetization/PricingPlansModal.tsx` y `AuthorizedB2BRedirectCard.tsx`: Eliminar conmutador falso en `localStorage`, conectar con backend real `/api/v1/subscriptions/checkout-paypal` (o Auth Gate si anónimo), unificar marca `JuegoControl`.
  - `frontend/src/components/legal/LegalTermsModal.tsx`, `LegalComplianceFooter.tsx` y `SecurityAndFaqSection.tsx`: Purgar `PBKDF2-HMAC-SHA256`, `JWT`, `Zero-IDOR` y `Lotto Analyzer` (`DEC-20261104-01` y `DEC-20261104-05`).
  - `frontend/src/components/landing/TrustCenterSection.tsx` (integrado o refactorizado desde `SecurityAndFaqSection` + widget en vivo): Estado operativo en vivo y 4 sellos humanos.
  - `frontend/src/components/playbook/__tests__/SmartPlatform.test.tsx`: Actualizar aserciones legadas que validaban `"Lotto Analyzer"`, `"PBKDF2-HMAC-SHA256"` o `"Probar Acceso Demo Rápido"`, y añadir pruebas unitarias/SSR para `ClientAccountView`, `AdminConsoleView`, `GameCatalogModal` y guardia RBAC.
- **Crear:**
  - `frontend/src/hooks/useAppRouter.ts`: Sincronizador liviano con `window.history.pushState` y `popstate` (compatible con Node `renderToStaticMarkup` cuando `window` es undefined).
  - `frontend/src/components/games/GameContextSwitcher.tsx` y `GameCatalogModal.tsx`: Conmutador activo de Power Lotto + explorador del roadmap de 15+ juegos (`<dialog>` nativo).
  - `frontend/src/views/ClientAccountView.tsx`: Centro de `Mi Cuenta` (Perfil, Seguridad + cambio de clave + cierre remoto, Plan `$0`/`$3.99` real, Derechos ARCO Ley 172-13).
  - `frontend/src/views/admin/AdminConsoleView.tsx` (con sub-vistas `AdminOverviewView`, `AdminUsersView`, `AdminDrawsSyncView`, `AdminSubscriptionsView`, `AdminAuditLogView`, `AccessRestrictedView` y gráficos Apache ECharts).

---

## 3. Decisión de Stack Visual y UI

En cumplimiento de [[UX/UX - Plataforma Integral Admin Seguridad Cliente]] y `[HV-FE-001]`:

| Capa | Selección Arquitectónica | Justificación |
|---|---|---|
| **Librería de Componentes UI** | **Tailwind CSS v3.4** + Primitivas Web **Baseline (`<dialog>`, Popover API)** + Tokens CSS Claro/Oscuro (`frontend/src/index.css`) | Preserva la estética *Quiet Luxury Fintech* (`Obsidian Dark Luxe` / Claro institucional), evita instalar suites pesadas (MUI, Ant Design, Mantine, Shadcn/Radix) innecesarias en React 19 y garantiza atrapado de foco nativo y cierre con `Escape`. |
| **Iconografía Vectorial** | **Lucide React** (`lucide-react ^0.475.0`, ya instalada) | Consistencia total en sellos Trust Center (`ShieldCheck`, `Lock`, `Scale`, `KeyRound`), navegación cliente/admin y tarjetas KPI. |
| **Visualización de Datos** | **Apache ECharts** (`echarts ^5.5.1` + `echarts-for-react ^3.0.2`, ya instalada) | Implementa los 3 gráficos ejecutivos del Panel Admin (`AdminUsersTrendChart`, `AdminPlansDonutChart`, `AdminSyncHealthChart`) leyendo dinámicamente variables CSS del tema Claro/Oscuro y respetando `prefers-reduced-motion`. |
| **Layout Shell** | **Dual Shell Segregado:** App Shell Cliente (Header limpio + `GameContextSwitcher` + Tab Nav desktop / Bottom Bar táctil `>= 44px`) y App Shell Admin (`256px` Sidebar fija + `64px` Topbar con `ThemeToggle` y Conmutador de Rol + Bento Grid `grid-cols-12`) | Aísla completamente controles técnicos de operador (`SettingsDrawer`) fuera del flujo del cliente y optimiza densidad de información administrativa en desktop con adaptación a Card Lists en móvil (`< 768px`). |
| **Enrutamiento SPA** | **Native History API (`useAppRouter.ts`)** | Evita añadir `react-router-dom` y mantiene compatibilidad inmediata con `esbuild` + `renderToStaticMarkup` en `SmartPlatform.test.tsx`. |

> **Autorización Explícita de Dependencias:** Se autoriza expresamente a `frontend-dev` el uso de las dependencias ya instaladas (`react`, `tailwindcss`, `lucide-react`, `echarts`, `echarts-for-react`, `clsx`, `tailwind-merge`). **No se autoriza instalar paquetes UI o de enrutamiento externos adicionales** salvo justificación expresa aprobada en revisión.

---

## 4. Alternativas Descartadas

1. **Alternativa A — Migrar inmediatamente a sesiones por Cookie `HttpOnly` en lugar de JWT Bearer en `Authorization`:**
   - **Motivo de Descarte:** Requeriría reescribir el esquema de autenticación de las 214 pruebas `pytest` existentes (`headers={"Authorization": f"Bearer {token}"}`), añadir protección CSRF doble (`Double Submit Cookie`) y cambiar el contrato móvil/PWA actual en una sola iteración. Se conserva JWT Bearer endurecido con `token_version`, lockout y cabeceras OWASP (`CSP`/`X-Frame-Options`), dejando el cutover a `HttpOnly` Cookie documentado para el despliegue HTTPS productivo final.
2. **Alternativa B — Mantener `DROP TABLE IF EXISTS` en SQLite o bloquear el arranque esperando infraestructura PostgreSQL externa:**
   - **Motivo de Descarte:** `DROP TABLE` destruye boletos y presupuestos de usuarios en cada cambio de DDL (`HU-SEG-04`), mientras que exigir PostgreSQL externo rompería el entorno de pruebas local actual (`sqlite+aiosqlite`). La inspección no destructiva `PRAGMA table_info` + `ALTER TABLE ADD COLUMN` resuelve la seguridad de datos hoy y deja limpia la transición a **Alembic + PostgreSQL** antes de escalar multi-nodo.
3. **Alternativa C — Instalar `react-router-dom` + librería UI externa (`MUI` / `Ant Design`):**
   - **Motivo de Descarte:** Contradice `[HV-FE-001]` (*Modern Web Guidance Baseline*), incrementa innecesariamente el tamaño del bundle JS y rompe la homogeneidad visual *Quiet Luxury Fintech* ya consolidada en Tailwind CSS + Apache ECharts.

---

## 5. Contratos de API y Esquemas de Datos

### 5.1 Esquema de Datos y Migración SQLite No Destructiva (`backend/app/database.py`)

#### A. Reglas de Migración Segura
1. **Cero `DROP TABLE`:** Eliminar por completo los bloques `DROP TABLE IF EXISTS` en `_migrate_sqlite_schema_if_needed`.
2. **Inspección `PRAGMA table_info` + `ALTER TABLE ADD COLUMN` Idempotente:**
   - En `users`, verificar columnas existentes vía `PRAGMA table_info(users)` y agregar solo las ausentes:
     - `role VARCHAR(20) NOT NULL DEFAULT 'user'`
     - `last_login_at VARCHAR(32)`
     - `failed_login_attempts INTEGER NOT NULL DEFAULT 0`
     - `locked_until VARCHAR(32)`
     - `token_version INTEGER NOT NULL DEFAULT 1`
   - Si en entornos heredados existiera una tabla legacy incompatible (ej. `user_tickets` sin columnas nuevas o `plans` sin `billing_interval`), se aplican exclusivamente `ALTER TABLE ... ADD COLUMN` seguros con defaults válidos (nunca `DROP TABLE`).
   - Tablas nuevas (`admin_audit_logs`, `lottery_matrix_configs`) se crean mediante `Base.metadata.create_all`.
3. **Bootstrap Seguro de Administrador (Zero-Secrets):**
   - En `lifespan`, `ensure_bootstrap_admin(session)` lee `settings.admin_bootstrap_email` y `settings.admin_bootstrap_password` (opcionales desde variables de entorno).
   - Solo si ambos valores están presentes y no vacíos, verifica si existe un usuario con ese correo: si no existe, lo inserta con `role="admin"`, `is_active=True`, `token_version=1` y hash PBKDF2; si existe, **no sobrescribe su contraseña** (solo promueve a `admin` si `ADMIN_BOOTSTRAP_FORCE_PROMOTE=true` o si no hay otro admin). Nunca se hardcodean credenciales en código ni se imprimen en logs.
4. **Alineación `DEFAULT_PLANS` (`DEC-20261104-02`):**
   - `free`: `code="FREE"`, `name="Plan Básico Gratis"`, `price_usd=0.0`, `max_combinations_per_draw=5`, `max_tickets_history=10`, `max_wheel_pool_size=8`, `max_backtest_draws=15`, `has_trend_projection=False`, `has_unrestricted_financials=False`, `is_active=True`.
   - `pro_monthly`: `code="PRO"`, `name="Plan Analista Pro Mensual"`, `billing_interval="MONTH"`, `price_usd=3.99`, `max_combinations_per_draw=None`, `max_tickets_history=None`, `max_wheel_pool_size=14`, `max_backtest_draws=200`, `has_trend_projection=True`, `has_unrestricted_financials=True`, `is_active=True`.
   - `pro_yearly`: `code="PRO"`, `name="Plan Analista Pro Anual"`, `billing_interval="YEAR"`, `price_usd=39.90`, mismos límites ilimitados que `pro_monthly`, `is_active=True`.
   - Planes heredados (`premium_monthly`, `premium_yearly`): se marcan `is_active=False` en `seed_default_plans` (preservando integridad referencial si existen suscripciones históricas en pruebas o BD) para que `GET /api/v1/subscriptions/plans` exponga exclusivamente el catálogo vigente (`$0` y `$3.99/mes` o `$39.90/año`).
5. **Hoja de Ruta PostgreSQL + Alembic:** Previo a despliegue multi-worker en producción, inicializar `alembic init -t async`, generar revisión inicial baseline equivalente al DDL actual + `game_slug` en `draws`/`user_tickets`, y conmutar `DATABASE_URL=postgresql+asyncpg://...`.

---

### 5.2 Contratos REST API — Cliente, Seguridad y Público

#### 1. `GET /api/v1/auth/me`
- **Response `200 OK`:**
```json
{
  "id": 12,
  "email": "usuario@juegocontrol.com",
  "display_name": "Rafael M.",
  "role": "user",
  "is_active": true,
  "last_login_at": "2026-12-14T18:00:00+00:00",
  "created_at": "2026-11-04T12:00:00+00:00",
  "tier": "FREE",
  "subscription_status": "ACTIVE"
}
```
- **Errors:** `401 Unauthorized` (token ausente, expirado, `token_version` desfasado o usuario inactivo).

#### 2. `PATCH /api/v1/auth/profile`
- **Request JSON-Schema:**
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "required": ["display_name"],
  "properties": {
    "display_name": { "type": "string", "minLength": 2, "maxLength": 60 }
  },
  "additionalProperties": false
}
```
- **Response `200 OK`:** Retorna `UserProfileResponse` actualizado.
- **Errors:** `401 Unauthorized`, `422 Unprocessable Entity` (longitud fuera de `2..60`).

#### 3. `POST /api/v1/auth/change-password`
- **Request JSON-Schema:**
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "required": ["current_password", "new_password"],
  "properties": {
    "current_password": { "type": "string", "minLength": 1 },
    "new_password": {
      "type": "string",
      "minLength": 8,
      "maxLength": 128,
      "description": "Mínimo 8 caracteres, al menos 1 mayúscula, 1 minúscula y 1 número o símbolo"
    }
  }
}
```
- **Comportamiento:** Verifica `current_password`; valida complejidad de `new_password`; rechaza si `new_password == current_password` (`400`); actualiza hash; incrementa `token_version += 1`; emite nuevo `access_token` para el dispositivo actual invalidando todos los demás.
- **Response `200 OK`:**
```json
{
  "status": "PASSWORD_UPDATED",
  "message": "Tu contraseña se actualizó con éxito. Por tu seguridad, cerramos cualquier otra sesión abierta.",
  "access_token": "<nuevo-jwt-con-tv-incrementado>",
  "token_type": "bearer"
}
```
- **Errors:** `400 Bad Request` (`INVALID_CURRENT_PASSWORD` / `SAME_PASSWORD` / `WEAK_PASSWORD`), `401 Unauthorized`, `429 Too Many Requests`.

#### 4. `POST /api/v1/auth/logout-all`
- **Request:** `{}` (vacío opcional).
- **Comportamiento:** Incrementa `user.token_version += 1`, revocando todo token previo; retorna nuevo `access_token` para mantener vigente únicamente la sesión desde la que el cliente ejecutó la acción.
- **Response `200 OK`:**
```json
{
  "status": "SESSIONS_REVOKED",
  "message": "Todas tus demás sesiones activas han sido cerradas.",
  "access_token": "<nuevo-jwt>",
  "token_type": "bearer"
}
```
- **Errors:** `401 Unauthorized`.

#### 5. `GET /api/v1/auth/export-data` (Portabilidad ARCO — Ley No. 172-13)
- **Response `200 OK`:**
```json
{
  "exported_at": "2026-12-14T18:20:00+00:00",
  "legal_basis": "Ley No. 172-13 de Protección de Datos Personales (RD)",
  "profile": {
    "id": 12,
    "email": "usuario@juegocontrol.com",
    "display_name": "Rafael M.",
    "role": "user",
    "created_at": "2026-11-04T12:00:00+00:00",
    "last_login_at": "2026-12-14T18:00:00+00:00"
  },
  "subscription": { "tier": "FREE", "status": "ACTIVE" },
  "budget": { "periodicity": "MONTHLY", "limit_amount": 4000.0, "currency": "DOP" },
  "tickets": [],
  "notifications": [],
  "payment_transactions": []
}
```
*(Nunca incluye `password_hash`, `token_version` ni secretos internos).*
- **Errors:** `401 Unauthorized`.

#### 6. `DELETE /api/v1/auth/account` (Eliminación Definitiva — Ley No. 172-13)
- **Request JSON-Schema:**
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "required": ["current_password", "confirmation_text"],
  "properties": {
    "current_password": { "type": "string", "minLength": 1 },
    "confirmation_text": { "type": "string", "const": "ELIMINAR" }
  }
}
```
- **Comportamiento:** Valida `current_password` y `"ELIMINAR"`; bloquea con `409 Conflict` si es el último administrador activo; si tiene suscripción Pro activa en PayPal, invoca cancelación previa antes de eliminar en cascada `User` y toda su bóveda personal (`tickets`, `budget`, `notifications`, `subscription`, `payment_transactions`).
- **Response `200 OK`:**
```json
{
  "status": "ACCOUNT_DELETED",
  "message": "Tu cuenta y tu bóveda personal han sido eliminadas conforme a la Ley No. 172-13."
}
```
- **Errors:** `400 Bad Request`, `401 Unauthorized`, `409 Conflict` (`LAST_ADMIN_PROTECTED`).

#### 7. `GET /api/v1/public/portal-summary` y `GET /api/v1/public/trust-summary` (`DEC-20261104-05`)
- **Cumplimiento Obligatorio:** Purgar cualquier ocurrencia de `"PBKDF2-HMAC-SHA256"`, `"JWT"`, `"Zero-IDOR"` o `"HS256"`.
- **Response `200 OK` (`portal-summary`):** Mantiene compatibilidad de campos existentes sustituyendo `encryption_standard` por `"Cifrado de Grado Bancario"` y agregando `brand_name: "JuegoControl"`, `last_sync_at`, `active_games_count`, `plans_summary`:
```json
{
  "brand_name": "JuegoControl",
  "total_draws_analyzed": 401,
  "total_draws": 401,
  "last_draw_date": "2026-10-15",
  "last_draw_code": 897,
  "last_draw_number": 897,
  "last_winning_numbers": [1, 11, 19, 26, 30, 34],
  "last_power_numbers": [8, 9],
  "gauss_mean": 117.0,
  "gaussian_mean": 117.0,
  "gauss_std": 20.6,
  "optimal_sum_min": 95,
  "optimal_sum_max": 135,
  "optimal_range": [95, 135],
  "encryption_standard": "Cifrado de Grado Bancario",
  "compliance_law": "Ley No. 172-13",
  "service_status": "OPERATIONAL",
  "status": "OPERATIONAL",
  "last_sync_at": "2026-12-14T18:00:00+00:00",
  "active_games_count": 1,
  "roadmap_games_count": 16,
  "plans_summary": [
    { "id": "free", "name": "Plan Básico Gratis", "price_usd": 0.0, "billing_interval": null },
    { "id": "pro_monthly", "name": "Plan Analista Pro", "price_usd": 3.99, "billing_interval": "MONTH" }
  ],
  "disclaimer": "Software estadístico independiente exento de licencias de banca ante el Ministerio de Hacienda (no vende boletos ni intermedia apuestas)."
}
```

#### 8. `GET /api/v1/games`
- **Response `200 OK`:** Lista ordenada de `LotteryMatrixConfig` (`power-lotto-loteka` con `status="active"` y los 15+ juegos de Fase 2 y Fase 3 con `status="coming_soon"`).

---

### 5.3 Contratos REST API — Panel Administrativo (`/api/v1/admin/*`)

> Todos los endpoints bajo `/api/v1/admin/*` requieren `Depends(require_admin_user)`. Cualquier fallo de sesión retorna `401 Unauthorized`; cualquier usuario autenticado con `role != "admin"` retorna `403 Forbidden`.

#### 1. `GET /api/v1/admin/overview`
- **Response `200 OK`:**
```json
{
  "kpis": {
    "total_users": 1248,
    "active_users": 1240,
    "pro_subscribers": 184,
    "mrr_usd": 734.16,
    "total_draws": 412,
    "last_sync_status": "SUCCESS",
    "last_sync_at": "2026-12-14T18:00:00+00:00",
    "locked_users_count": 3,
    "suspended_users_count": 8
  },
  "charts": {
    "users_trend_30d": [
      { "date": "2026-12-14", "new_users": 14, "active_users": 420 }
    ],
    "plans_distribution": [
      { "plan": "Plan Básico Gratis ($0)", "count": 1064 },
      { "plan": "Plan Analista Pro ($3.99)", "count": 184 }
    ],
    "sync_health_recent": [
      { "date": "2026-12-14", "success_count": 2, "error_count": 0 }
    ]
  }
}
```

#### 2. `GET /api/v1/admin/users`
- **Query Params:** `page` (`>=1`), `page_size` (`1..100`, default `20`), `q` (búsqueda en `email` o `display_name`), `role` (`user | admin`), `status` (`active | suspended | locked`).
- **Response `200 OK`:** `{ "items": [...], "total": 1248, "page": 1, "page_size": 20, "total_pages": 63 }`. Cada ítem expone `id`, `email`, `display_name`, `role`, `is_active`, `is_locked`, `locked_until`, `failed_login_attempts`, `tier`, `last_login_at`, `created_at` (jamás `password_hash`).

#### 3. `PATCH /api/v1/admin/users/{user_id}`
- **Request JSON-Schema:**
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "properties": {
    "role": { "type": "string", "enum": ["user", "admin"] },
    "is_active": { "type": "boolean" },
    "unlock_account": { "type": "boolean" }
  },
  "additionalProperties": false
}
```
- **Reglas de Integridad:**
  - Si `user_id == current_admin.id` e intenta `is_active=false` o `role="user"`, rechazar con `409 Conflict` (`SELF_ADMIN_LOCKOUT`).
  - Si el usuario objetivo es el último `admin` activo (`COUNT(role='admin' AND is_active=True) <= 1`) e intenta degradarlo o suspenderlo, rechazar con `409 Conflict` (`LAST_ADMIN_PROTECTED`).
  - Al suspender (`is_active=false`), incrementar `token_version += 1` para invalidar sesiones vigentes inmediatamente.
  - Si `unlock_account=true`, resetear `failed_login_attempts=0` y `locked_until=None`.
  - Registrar obligatoriamente en `admin_audit_logs` con `before`/`after` e IP origen.
- **Response `200 OK`:** Usuario actualizado (`AdminUserItem`).
- **Errors:** `400 Bad Request`, `401 Unauthorized`, `403 Forbidden`, `404 Not Found`, `409 Conflict`.

#### 4. `GET /api/v1/admin/subscriptions`
- **Query Params:** `page`, `page_size`, `status` (`ACTIVE | CANCELLED | APPROVAL_PENDING | EXPIRED | SUSPENDED`).
- **Response `200 OK`:** Incluye `plans_catalog` (verificando `$0.00` y `$3.99`), `summary` (`active_pro_count`, `mrr_usd`, `total_revenue_usd`), `subscriptions` paginadas y `recent_transactions` paginadas.

#### 5. `GET /api/v1/admin/sync-status` y `POST /api/v1/admin/sync/trigger`
- `GET /api/v1/admin/sync-status`: Retorna estado del conector + `logs` paginados de `SyncLog` (`id`, `target_date`, `status`, `http_status`, `message` sanitizado, `created_at`).
- `POST /api/v1/admin/sync/trigger`: Protegido por lock asyncio en memoria para prevenir ejecuciones concurrentes duplicadas (`409 Conflict` si ya hay sync en curso), ejecuta `sync_service.sync_delta` y escribe evento `SYNC_TRIGGERED` en `admin_audit_logs`.

#### 6. `GET /api/v1/admin/audit-logs`
- **Query Params:** `page`, `page_size`, `action`, `admin_user_id`, `date_from`, `date_to`.
- **Response `200 OK`:** Listado descendente paginado de `AdminAuditLog` (solo lectura).

#### 7. `GET /api/v1/admin/games`
- **Response `200 OK`:** Catálogo administrativo completo de `LotteryMatrixConfig` (Power Lotto activo + roadmap 15+ juegos con fases, matrices, horarios y estado).

---

## 6. Seguridad, Hardening y Compatibilidad de Pruebas

### 6.1 Matriz de Controles OWASP & Auth
1. **Cabeceras OWASP (`SecurityHeadersMiddleware`):**
   - `X-Content-Type-Options: nosniff`
   - `X-Frame-Options: DENY`
   - `Referrer-Policy: strict-origin-when-cross-origin`
   - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
   - `Content-Security-Policy`: `"default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: https:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'"`
   - `Strict-Transport-Security`: `"max-age=31536000; includeSubDomains"` emitido cuando `ENVIRONMENT=production` o `x-forwarded-proto == https`.
2. **CORS Estricto:** Orígenes desde `CORS_ORIGINS` (`https://juegocontrol.com`, `https://www.juegocontrol.com` en producción; `localhost` en dev), `allow_methods=["GET", "POST", "PUT", "PATCH", "DELETE", "OPTIONS"]`, `allow_headers=["Authorization", "Content-Type", "X-Requested-With"]`.
3. **Rate Limiting Deslizante en Memoria (`SlidingWindowRateLimitMiddleware`):**
   - Umbrales por defecto por IP/ruta:
     - `/api/v1/auth/login`, `/api/v1/auth/register`, `/api/v1/auth/change-password`: `10 req / 60s`
     - `/api/v1/public/*`: `60 req / 60s`
     - `/api/v1/admin/*`, `/api/v1/sync/*`, `/api/v1/backtest/run`: `30 req / 60s`
   - Al exceder, responde **HTTP `429`** con cabecera `Retry-After` (segundos enteros) y payload `{"detail": "Demasiadas solicitudes. Intenta de nuevo en unos segundos.", "error_code": "RATE_LIMIT_EXCEEDED"}`.
   - Configurable vía `RATE_LIMIT_ENABLED` (bool) y reseteable mediante método `rate_limiter.reset()` en tests unitarios para evitar interferencia entre pruebas de la suite `pytest`.
4. **Lockout y Complejidad de Contraseña:**
   - Tras `5` fallos consecutivos de contraseña, `locked_until = now + 15 minutos`. Mientras esté bloqueada, el login responde `401` (o `423`/`429` genérico sin confirmar si el correo existe; en `AuthModalDrawer` se comunica el aviso neutro *Quiet Luxury* sin enumeración). Un login exitoso antes del 5.º fallo resetea `failed_login_attempts = 0` y `locked_until = None`, actualizando `last_login_at`.
   - Complejidad en registro y cambio de contraseña: mínimo 8 caracteres, al menos 1 mayúscula, 1 minúscula y 1 dígito o símbolo.
5. **Guard de `JWT_SECRET_KEY` y Handler Global 500:**
   - Si `ENVIRONMENT=production` y `jwt_secret_key` coincide con el valor por defecto o tiene `< 32` caracteres, `validate_production_secrets()` aborta el arranque (`RuntimeError`).
   - Handler global de excepciones no capturadas retorna HTTP `500` con `correlation_id` UUID y mensaje sanitizado sin stacktraces ni `str(exc)` (incluyendo limpieza de `config.py:110`).
6. **Validación Anti-SSRF en `config.py`:**
   - `PUT /api/v1/config` y `POST /api/v1/config/test-connection` validan que `api_endpoint` use estrictamente esquema `https`, resuelva fuera de rangos loopback/privados/link-local (`127.0.0.0/8`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `169.254.0.0/16`, `::1`) y pertenezca al allowlist de dominios configurados (`settings.allowed_extractor_hosts`, por defecto `loteka.com.do`, `lottoloteka.do`).
7. **Deshabilitación de `mock-trigger`:**
   - `/api/v1/payments/paypal/mock-trigger` exige `require_admin_user` **y** retorna `404 Not Found` cuando `ENVIRONMENT=production` o `PAYPAL_MOCK_MODE=false`.

### 6.2 Impacto y Plan de Cero Regresiones sobre Suites Existentes (`backend/tests/*` y `SmartPlatform.test.tsx`)

| Archivo y Test Existente | Motivo de Impacto por Hardening / Gobernanza | Acción Exacta de Actualización (Sin Pérdida de Cobertura) |
|---|---|---|
| `backend/tests/test_api.py` (`test_sync_status_endpoint`, `test_config_endpoints`, `test_historical_sync_endpoint`) | Cierre RBAC de `/api/v1/sync/*` y `/api/v1/config*` (`require_admin_user`) | Crear helper `admin_headers` en test/conftest usando usuario con `role="admin"` y enviar `Authorization: Bearer ...`; añadir aserción de `401`/`403` sin rol admin. |
| `backend/tests/test_backtest.py` (`test_rest_prizes_endpoints`) | Cierre RBAC en `PUT /api/v1/backtest/prizes` (`require_admin_user`) | `GET /api/v1/backtest/prizes` permanece accesible para la vista `BacktestingView`; `PUT /api/v1/backtest/prizes` envía `admin_headers` y se valida rechazo `401`/`403` para no-admin. |
| `backend/tests/test_smart_platform.py` / otros tests legacy | Si existen aserciones sobre precios antiguos (`9.99`/`19.99`) o `mock-trigger` sin auth | Actualizar aserciones de precio del catálogo activo al mandato vigente `$3.99 USD/mes` (`DEC-20261104-02`) y autenticar `mock-trigger` como `admin` en entorno `test`. Los demás tests (~210) permanecen 100% intactos. |
| `frontend/src/components/playbook/__tests__/SmartPlatform.test.tsx` (Tests 9, 12, 13, 14, 16) | Erradicación obligatoria de `"PBKDF2-HMAC-SHA256"`, `"Lotto Analyzer"` y `"Probar Acceso Demo Rápido"` (`DEC-20261104-01`, `DEC-20261104-05`, `HU-SEG-03`) | Actualizar las 5 aserciones legadas para verificar `"Cifrado de Grado Bancario"`, `"JuegoControl"`, ausencia de `"Probar Acceso Demo Rápido"` / `"PBKDF2"`, y añadir pruebas de `ClientAccountView` y `AdminConsoleView`. |

---

## 7. Plan de Implementación Atómico

### Tareas Asignadas a `backend-dev`:
- [ ] **BE-01 (Configuración y Guardias):** Actualizar `backend/app/config.py` (variables `environment`, `cors_origins`, `rate_limit_enabled`, `admin_bootstrap_email`, `admin_bootstrap_password`, `allowed_extractor_hosts`, `app_name="JuegoControl API"`) y añadir validación de `jwt_secret_key` en producción.
- [ ] **BE-02 (Modelos y Migración Segura):** Extender `User` (`role`, `last_login_at`, `failed_login_attempts`, `locked_until`, `token_version`), crear `AdminAuditLog` y `LotteryMatrixConfig` en `backend/app/models.py`; reemplazar `DROP TABLE` en `backend/app/database.py` por `PRAGMA table_info` + `ALTER TABLE ADD COLUMN` idempotente; alinear `DEFAULT_PLANS` (`$0` y `$3.99 USD/mes` + `$39.90/año`) y crear `seed_default_games` + `ensure_bootstrap_admin`.
- [ ] **BE-03 (Middleware OWASP, Rate Limit y Handler 500):** Implementar `backend/app/middleware/security.py` (`SecurityHeadersMiddleware`, `SlidingWindowRateLimitMiddleware`) e integrarlo en `backend/app/main.py` junto con CORS restringido y handler global 500 con `correlation_id`.
- [ ] **BE-04 (Seguridad Auth, Lockout y Cuenta ARCO):** Actualizar `backend/app/services/auth_service.py`, `backend/app/security.py` y `backend/app/routers/auth.py` con `require_admin_user`, lockout 5 intentos / 15 min, complejidad de contraseña, `token_version`, `PATCH /profile`, `POST /change-password`, `POST /logout-all`, `GET /export-data` y `DELETE /account`.
- [ ] **BE-05 (Hardening de Rutas Existentes y Trust Público):** Proteger `/api/v1/sync/*`, `/api/v1/config*` (con validación anti-SSRF), `PUT /api/v1/backtest/prizes`, deshabilitar `/payments/paypal/mock-trigger` en prod/`mock=false`, actualizar `quotas.py` (`$3.99`) y purgar jerga criptográfica en `public.py` y `schemas.py` (`DEC-20261104-05`).
- [ ] **BE-06 (Módulos Admin y Catálogo Multi-Juego):** Crear `backend/app/services/admin_service.py`, `backend/app/routers/admin.py` (`/overview`, `/users`, `PATCH /users/{id}` con protección último admin + `AdminAuditLog`, `/subscriptions`, `/sync-status`, `/sync/trigger`, `/audit-logs`, `/games`) y `backend/app/routers/games.py`.

### Tareas Asignadas a `frontend-dev`:
- [ ] **FE-01 (Branding, Copy Humano y API Client):** Unificar marca `JuegoControl` (`DEC-20261104-01`) y purgar jerga prohibida (`DEC-20261104-05`) en `index.html`, `package.json`, `Header.tsx`, `LegalTermsModal.tsx`, `LegalComplianceFooter.tsx`, `SecurityAndFaqSection.tsx`, `PricingPlansModal.tsx`, `AuthorizedB2BRedirectCard.tsx`; corregir `frontend/src/services/api.ts` para enviar `getAuthHeaders()` en analítica, generador, ruedas y backtest, y tipar métodos de cuenta, juegos y admin.
- [ ] **FE-02 (Eliminación Demo Auth y Checkout Real):** Eliminar `handleQuickDemoAccess` / `DemoQuant2026` / `fallbackDemoUser` en `AuthModalDrawer.tsx` con manejo de lockout y HTTP `429` (`Retry-After`); eliminar fake Pro en `localStorage` de `PricingPlansModal.tsx` conectándolo al estado real del servidor y flujo PayPal.
- [ ] **FE-03 (Router Nativo, App Shell Limpio y Contexto Multi-Juego):** Crear `useAppRouter.ts` (History API segura sin dependencias externas), actualizar `App.tsx`, `Header.tsx` y `Navigation.tsx` ocultando `SettingsDrawer` a clientes, añadiendo `GameContextSwitcher` + `GameCatalogModal` (`<dialog>` nativo Baseline) y conmutador `Vista Cliente` ↔ `Panel Admin` exclusivo de `admin`.
- [ ] **FE-04 (Vista `Mi Cuenta`):** Implementar `frontend/src/views/ClientAccountView.tsx` (`/mi-cuenta`) con bloques responsivos de Perfil, Seguridad (cambio de clave y cierre de otras sesiones), Plan y Pagos (`$0` vs `$3.99`) y Derechos ARCO Ley 172-13 (descarga JSON y `<dialog>` de baja definitiva).
- [ ] **FE-05 (Panel Administrativo con Apache ECharts y WCAG 2.1 AA):** Implementar `AdminConsoleView.tsx` (`/admin/*`) con Sidebar fija `256px` / Topbar `64px` / Bento Grid `grid-cols-12`, 3 gráficos reales en Apache ECharts (`AdminUsersTrendChart`, `AdminPlansDonutChart`, `AdminSyncHealthChart`), gestión de usuarios con `<dialog>` de confirmación y bloqueo del último admin, monitor `SyncLog` + `SettingsDrawer`, consola de suscripciones y bitácora `AdminAuditLog` de solo lectura.

### Tareas Asignadas a `qa-engineer`:
- [ ] **QA-01 (Regresión y Nuevos Tests Backend):** Actualizar las 4 pruebas administrativas en `test_api.py` / `test_backtest.py` con autenticación `admin`, ejecutar la suite completa de `pytest` (`214+` tests en verde) y añadir `backend/tests/test_security_rbac_admin.py` cubriendo `401`/`403`, `409` último admin, `429` rate limit, lockout 5 intentos, SSRF, migración sin `DROP TABLE` y ARCO Ley 172-13.
- [ ] **QA-02 (Tests Frontend, Brand Safety y Modern Web Guidance):** Actualizar aserciones heredadas en `SmartPlatform.test.tsx`, añadir pruebas de `ClientAccountView` y `AdminConsoleView`, verificar `0` ocurrencias de `Lotto Analyzer` / `PBKDF2` / `Zero-IDOR` / `DemoQuant2026` en código público, ejecutar `npm run build`, `npm test` y `npx modern-web-guidance@latest legacy-scan .`.
- [ ] **QA-03 (Documentación y README):** Actualizar el `README.md` del repositorio con la arquitectura del Trinomio, variables de entorno requeridas (`JWT_SECRET_KEY`, `CORS_ORIGINS`, `ADMIN_BOOTSTRAP_*`) y guía de operación del Panel Admin.

---

## 8. Riesgos y Consecuencias

| Consecuencia / Riesgo | Tipo | Certeza | Mitigación Arquitectónica |
|---|---|---|---|
| **Inyección de credenciales Admin sin hardcodeo** | Positiva (Seguridad) | `[Seguro]` | Bootstrap estrictamente mediante variables de entorno (`ADMIN_BOOTSTRAP_EMAIL` / `ADMIN_BOOTSTRAP_PASSWORD`); nunca en código fuente ni logs. |
| **Fallo de arranque si falta `JWT_SECRET_KEY` en prod** | Positiva (Fail-Fast) | `[Seguro]` | `validate_production_secrets()` exige secreto >= 32 caracteres en `ENVIRONMENT=production`; documentado en `.env.example` y `README.md`. |
| **Desfase temporal si SQLite recibe alta concurrencia de escritura** | Riesgo Operativo | `[Probable]` | SQLite WAL con timeout de busy-wait mitigado en Fase 1; hoja de ruta obligatoria hacia **PostgreSQL + Alembic** previa a escala multi-worker o activación de +15 loterías. |
| **Ruptura de tests existentes que asumían endpoints abiertos o `Lotto Analyzer`** | Riesgo de Regresión | `[Seguro]` | Matriz explícita de actualización acotada en Sección 6.2 preservando intacta toda la lógica estadística, combinatoria y de playbook. |
| **Tokens JWT activos en `localStorage` ante XSS hipotético** | Trade-off | `[Probable]` | Mitigado en esta fase mediante `Content-Security-Policy` estricta, cabeceras OWASP, revocación por `token_version` y eliminación de `str(exc)`; migración a Cookie `HttpOnly` planificada para corte final HTTPS. |

---

ADR listo para aprobación del dueño


## Decisiones por consenso
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-1|D-1: Estrategia de Persistencia y Migración de Base de Datos]] — Migración SQLite no destructiva (`PRAGMA table_info` + `ALTER TABLE ADD COLUMN`, cero `DROP TABLE`) ahora + roadmap PostgreSQL/Alembic en Fase 2.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-2|D-2: Estrategia de Sesión y Autenticación]] — JWT Bearer endurecido con `token_version` + lockout 5/15 min + cabeceras OWASP ahora; diferir cookie `HttpOnly`+CSRF al corte productivo HTTPS.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-3|D-3: Protección RBAC y Pruebas Legacy]] — Cierre RBAC (`require_admin_user`) en `/sync/*`, `/config*`, `PUT /backtest/prizes` y `mock-trigger` (`404` en prod/`mock=false`) + actualización controlada de las 4 pruebas legacy afectadas.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-4|D-4: Coherencia Comercial y Seguridad Cliente]] — `DEFAULT_PLANS` a `$0` y `$3.99 USD/mes` (`$39.90/año`), erradicación de `DemoQuant2026`/`fallbackDemoUser`/fake Pro en `localStorage` y adjunto obligatorio de `getAuthHeaders()` en `api.ts`.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-5|D-5: Aprobación Etapa P ($0.00) y Compuertas Nivel 3]] — Etapa P aprobada por consenso a `$0.00 USD` para ejecución local; `git commit`/`push`, producción/secretos reales y pauta `> $0` retenidos bajo Nivel 3.
