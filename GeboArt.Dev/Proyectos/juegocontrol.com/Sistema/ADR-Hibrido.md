---
tipo: adr-hibrido
proyecto: juegocontrol.com
marca: JuegoControl
etapa_respira: Sistema
estado: borrador-consenso
fecha: 2026-12-14
seguridad_pii: SHA-256
gobernanza_nivel: 3
referencia_ux: "[[Estructura/Narrativa-y-UX]]"
tags:
  - juegocontrol-com
  - adr-hibrido
  - sistema
  - respira
  - capi
  - crm
  - rbac
  - multi-juego
  - sha-256
---

# ADR Híbrido — Sistema Integral de Ingeniería, Seguridad, Multi-Juego y Tracking Server-Side (`juegocontrol.com`)

> **Proyecto:** [[juegocontrol.com]] (`JuegoControl`)  
> **Etapa RESPIRA®:** S — Sistema  
> **Referencia UX y Narrativa:** [[Estructura/Narrativa-y-UX]] · [[UX/UX - Plataforma Integral Admin Seguridad Cliente]]  
> **Copy y Gobernanza Pública:** [[Estructura/Copy-Seguridad-y-Confianza]] · [[Historial-Decisiones]]  
> **ADR Detallado de Implementación:** [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]]

---

## 1. Contexto y Objetivos del Sistema Híbrido

### 1.1 Pre-flight Check en Memoria Institucional
- `[Seguro]` **Validación contra `Aprendizajes/Hipotesis-Validadas.md` (`HV-FE-001`):** La evolución de la interfaz pública (`LandingPortalView` + Centro de Confianza), el espacio cliente (`Mi Cuenta`) y la consola administrativa (`/admin`) prioriza primitivas web nativas **Baseline (Widely Available)** (`<dialog>`, Popover API, History API nativa, CSS Custom Properties) sobre librerías JavaScript pesadas, manteniendo latencias de interacción locales $< 16\text{ ms}$ y evitando bloat en el bundle de React 19 + Tailwind CSS + Apache ECharts + Lucide React.
- `[Seguro]` **Restricciones Vinculantes (`Historial-Decisiones.md`):**
  - `DEC-20261104-01`: Marca única canónica **`JuegoControl`** (`juegocontrol.com`), erradicando cualquier referencia residual a `"Lotto Analyzer"`.
  - `DEC-20261104-02`: Modelo comercial Freemium (**Plan Básico Gratis `$0.00/mes`**) vs **Plan Analista Pro (`$3.99 USD/mes`**, con ciclo anual opcional `$39.90 USD/año`), eliminando planes desalineados (`$9.99`/`$19.99`) del catálogo activo.
  - `DEC-20261104-03`: Exención ante el Ministerio de Hacienda (cero captación/intermediación de apuestas, cero promesas de ganancia) y cumplimiento integral de la **Ley No. 172-13** de Protección de Datos Personales (RD).
  - `DEC-20261104-04`: Arquitectura extensible multi-juego (**15+ loterías** en 3 fases con **Power Lotto Loteka 6+2** como Flagship MVP).
  - `DEC-20261104-05`: Prohibición absoluta de jerga criptográfica (`PBKDF2`, `HMAC`, `SHA256`, `JWT`, `Zero-IDOR`, `HS256`) en la UI pública y endpoints públicos; sustitución por lenguaje humano *Quiet Luxury Fintech*.

### 1.2 Diagnóstico Epistémico del Sistema
- `[Seguro]` El sistema actual (`backend/app/*` en FastAPI + SQLAlchemy Asyncio y `frontend/src/*` en React 19 + Vite) carece de segregación RBAC (`role`), deja expuestos endpoints operativos (`/api/v1/sync/*`, `/api/v1/config*`, `PUT /api/v1/backtest/prizes`, `/api/v1/payments/paypal/mock-trigger`), ejecuta `DROP TABLE IF EXISTS` automáticos en `_migrate_sqlite_schema_if_needed`, mantiene fallbacks de secretos en código y permite bypass de cuotas y suscripción falsa en `localStorage`.
- `[Probable]` Unificar el **Trinomio Estratégico** (Sitio Seguro + Espacio Cliente con `Mi Cuenta` + Consola Administrativa RBAC) bajo contratos OpenAPI estrictos y migraciones SQLite no destructivas permitirá habilitar el despliegue multiusuario controlado sin regresiones en la suite existente (214 pruebas `pytest` y `SmartPlatform.test.tsx`).
- `[Especulando]` La preparación de la arquitectura de tracking server-side (Meta CAPI / Google) y webhooks CRM (HubSpot / Klaviyo) en estado borrador `$0.00 USD` permitirá activar campañas de adquisición en la Etapa P/I inmediatamente tras aprobar la compuerta de Gobernanza Nivel 3, con supresión ética automática para usuarios en *Pausa Consciente*.

### 1.3 Objetivos de Negocio e Ingeniería
1. **Blindaje de Seguridad y Confianza:** RBAC estricto (`user` vs `admin`), cabeceras OWASP, rate limiting `429`, bloqueo por fuerza bruta (`5` fallos / `15` min), revocación global de sesiones (`token_version`), migraciones no destructivas y Centro de Confianza humano (`DEC-20261104-05`).
2. **Autogestión del Cliente y Coherencia Comercial:** Vista `/mi-cuenta` con edición de perfil, cambio de contraseña, cierre remoto de sesiones, derechos ARCO Ley 172-13 (exportación JSON y baja definitiva), contexto multi-juego y suscripción real `$3.99 USD/mes`.
3. **Observabilidad y Operación Admin:** Consola `/admin/*` con KPIs y gráficos Apache ECharts, gestión de usuarios con protección del último administrador, monitor `SyncLog`, catálogo `LotteryMatrixConfig` (15+ juegos) y bitácora inmutable `AdminAuditLog`.
4. **Atribución y CRM Ético (Borrador `$0`):** Contratos server-side con normalización y hashing **SHA-256** de PII y sincronización CRM con respeto irrestricto a la *Pausa Consciente* y Ley No. 172-13.

---

## 2. Arquitectura de Software y Modelado de Datos

### 2.1 Diagrama de Arquitectura Híbrida

```mermaid
flowchart TB
    subgraph Client ["Capa Presentación — SPA React 19 (juegocontrol.com)"]
        PUB["Portal Público & Trust Center (/)"]
        CLI["Workspace Cliente (/dashboard, /mi-cuenta)"]
        ADM["Consola Admin RBAC (/admin/* + ECharts)"]
    end

    subgraph Edge ["Middleware & Seguridad FastAPI"]
        SEC["OWASP Headers + CORS Estricto"]
        RL["Sliding-Window Rate Limiter (HTTP 429)"]
        AUTH["JWT Bearer + token_version + Lockout"]
        RBAC["Guardia require_admin_user (401 / 403)"]
    end

    subgraph Core ["Servicios de Dominio"]
        DOM_ACC["Auth & Account Service (ARCO Ley 172-13)"]
        DOM_ADM["Admin & Audit Service (AdminAuditLog)"]
        DOM_GAME["LotteryMatrixConfig & Quant Engine"]
        DOM_SUB["Subscription & PayPal v2 Service ($3.99)"]
    end

    subgraph Data ["Persistencia Relacional"]
        SQLITE["SQLite WAL (PRAGMA + ALTER TABLE idempotente)"]
        PG["Ruta Escala: PostgreSQL + Alembic Async"]
    end

    subgraph Growth ["Capa Híbrida Draft $0 (Gated Nivel 3)"]
        HASH["Normalizador + Hasher SHA-256 en Memoria"]
        CAPI["Meta CAPI / Google Server-Side (OFF por defecto)"]
        CRM["Webhooks CRM HubSpot / Klaviyo (OFF por defecto)"]
    end

    PUB & CLI & ADM --> SEC --> RL --> AUTH
    CLI --> DOM_ACC & DOM_GAME & DOM_SUB
    ADM --> RBAC --> DOM_ADM & DOM_GAME & DOM_SUB
    DOM_ACC & DOM_ADM & DOM_GAME & DOM_SUB --> SQLITE
    SQLITE -.->|"Migración Pre-Escala"| PG
    DOM_ACC & DOM_SUB -.->|"Eventos Internos"| HASH
    HASH -.->|"Solo si FEATURE_CAPI_ENABLED=true"| CAPI
    DOM_ACC & DOM_SUB -.->|"Solo si FEATURE_CRM_SYNC_ENABLED=true"| CRM
```

### 2.2 Extensiones de Esquema Relacional

#### A. Extensión de `users` (`backend/app/models.py`)
| Columna | Tipo SQL / ORM | Restricción / Default | Propósito |
|---|---|---|---|
| `role` | `String(20)` | `NOT NULL`, default `'user'`, `CHECK IN ('user', 'admin')` | Segregación RBAC binaria extensible a sub-roles futuros |
| `is_active` | `Boolean` | `NOT NULL`, default `True` | Suspensión operativa inmediata por administración |
| `last_login_at` | `String(32)` | `NULL` | Marca temporal ISO-8601 UTC del último acceso exitoso |
| `failed_login_attempts` | `Integer` | `NOT NULL`, default `0` | Contador de intentos consecutivos fallidos |
| `locked_until` | `String(32)` | `NULL` | Marca temporal ISO-8601 UTC hasta la cual la cuenta está bloqueada |
| `token_version` | `Integer` | `NOT NULL`, default `1` | Invalidación instantánea de tokens previos al cambiar clave o cerrar sesiones |

#### B. Nueva Tabla `admin_audit_logs` (`AdminAuditLog`)
Bitácora **append-only** (sin endpoints `PUT`, `PATCH` ni `DELETE`).

| Columna | Tipo SQL / ORM | Restricción | Propósito |
|---|---|---|---|
| `id` | `Integer` | PK autoincrement | Identificador secuencial |
| `admin_user_id` | `Integer` | FK `users.id` (`ON DELETE SET NULL`), `NULL`, indexado | Actor administrador que ejecutó la acción |
| `admin_email` | `String(255)` | `NOT NULL` | Snapshot del correo del actor para trazabilidad histórica |
| `action` | `String(64)` | `NOT NULL`, indexado | Ej. `USER_ROLE_UPDATED`, `USER_STATUS_UPDATED`, `USER_UNLOCKED`, `SYNC_TRIGGERED`, `CONFIG_UPDATED`, `PRIZES_UPDATED` |
| `target_type` | `String(40)` | `NOT NULL` | `user`, `sync`, `config`, `prizes`, `game`, `subscription` |
| `target_id` | `String(64)` | `NULL` | Identificador de la entidad afectada |
| `metadata_json` | `Text` | `NULL` | JSON serializado con resumen `before`/`after` (cero secretos ni hashes) |
| `ip_address` | `String(64)` | `NULL` | IP origen extraída de conexión o proxy confiable |
| `created_at` | `String(32)` | `NOT NULL`, indexado | Timestamp UTC ISO-8601 |

#### C. Nueva Tabla `lottery_matrix_configs` (`LotteryMatrixConfig` — Extensible a 15+ Juegos)
Desacopla la matriz numérica del núcleo fijo `6/38 + 2` para soportar los consorcios de Fase 1, Fase 2 y Fase 3 (`DEC-20261104-04`).

| Columna | Tipo SQL / ORM | Restricción / Default | Propósito |
|---|---|---|---|
| `id` | `Integer` | PK autoincrement | Identificador interno |
| `slug` | `String(64)` | `UNIQUE`, `NOT NULL`, indexado | Ej. `power-lotto-loteka`, `leidsa-loto`, `powerball-us` |
| `name` | `String(120)` | `NOT NULL` | Nombre comercial visible (`Power Lotto`) |
| `consortium` | `String(64)` | `NOT NULL`, indexado | `Loteka`, `Leidsa`, `Lotería Nacional`, `Lotería Real`, `La Primera`, `La Suerte`, `Multi-State USA` |
| `phase` | `Integer` | `NOT NULL`, default `1` (`1`, `2`, `3`) | Fase del roadmap multi-juego |
| `status` | `String(24)` | `NOT NULL`, default `'coming_soon'` (`active`, `coming_soon`, `maintenance`) | Disponibilidad en plataforma |
| `regular_count` | `Integer` | `NOT NULL` | Cantidad de bolos/dígitos principales (ej. `6`, `5`, `3`) |
| `regular_min` | `Integer` | `NOT NULL` | Límite inferior regular (ej. `1` o `0`) |
| `regular_max` | `Integer` | `NOT NULL` | Límite superior regular (ej. `38`, `69`, `99`, `9`) |
| `allow_repetition` | `Boolean` | `NOT NULL`, default `False` | `True` para terminales/quinielas/Pick 3, `False` para loto |
| `bonus_count` | `Integer` | `NOT NULL`, default `0` | Cantidad de bolos adicionales (`2` en Power Lotto, `1` en Powerball, `0` en Loto) |
| `bonus_min` | `Integer` | `NULL` | Límite inferior bolo especial |
| `bonus_max` | `Integer` | `NULL` | Límite superior bolo especial (o matriz JSON en `matrix_rules_json` para 2 tambores distintos `10`/`12`) |
| `matrix_rules_json` | `Text` | `NULL` | JSON extensible para tambores heterogéneos (`[{"name":"Extra","min":1,"max":10},{"name":"Power","min":1,"max":12}]`), días de sorteo y costo de jugada |
| `draw_schedule` | `String(120)` | `NOT NULL` | Horario legible (ej. `Lunes y Jueves · 20:00 AST`) |
| `timezone` | `String(64)` | `NOT NULL`, default `'America/Santo_Domingo'` | Zona horaria oficial del sorteo |
| `sort_order` | `Integer` | `NOT NULL`, default `100` | Orden de presentación en selector |
| `is_active` | `Boolean` | `NOT NULL`, default `True` | Visibilidad en catálogo |
| `created_at` | `String(32)` | `NOT NULL` | Timestamp UTC |

#### D. Estrategia de Persistencia y Migración Segura
- `[Seguro]` **Corto plazo (SQLite WAL actual):** Se prohíbe cualquier `DROP TABLE IF EXISTS` en `backend/app/database.py`. `_migrate_sqlite_schema_if_needed` se sustituye por inspección idempotente `PRAGMA table_info(<table>)` + `ALTER TABLE <table> ADD COLUMN ...` y `Base.metadata.create_all`.
- `[Probable]` **Mediano plazo (Escala multi-nodo):** Antes de habilitar workers múltiples o ingesta simultánea de 15+ juegos, se migrará el motor de persistencia a **PostgreSQL 16 + `asyncpg` + Alembic Async** manteniendo compatibilidad total con los modelos SQLAlchemy 2.0 y añadiendo particionado lógico por `game_slug` en `draws` y `user_tickets`.

---

## 3. Contratos de API y Endpoints de Integración

Todos los endpoints siguen el envoltorio REST existente de FastAPI (`/api/v1/*`) con respuestas tipadas Pydantic v2 y errores sanitizados:

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "StandardApiError",
  "type": "object",
  "required": ["detail"],
  "properties": {
    "detail": { "type": "string" },
    "error_code": { "type": "string" },
    "correlation_id": { "type": "string" }
  }
}
```

### 3.1 Resumen de Superficie de Integración REST
| Dominio | Método y Ruta | Autorización | Propósito |
|---|---|---|---|
| **Público / Confianza** | `GET /api/v1/public/portal-summary` | Pública (Rate-limited) | Resumen estadístico y sellos humanos (`DEC-20261104-05`, cero siglas criptográficas) |
| **Público / Catálogo** | `GET /api/v1/games` | Pública (Rate-limited) | Catálogo `LotteryMatrixConfig` (Power Lotto `active` + 15+ `coming_soon`) |
| **Cliente / Perfil** | `GET /api/v1/auth/me`, `PATCH /api/v1/auth/profile` | Bearer (`is_active=True`, `token_version` válido) | Lectura con `role` y edición de `display_name` |
| **Cliente / Seguridad** | `POST /api/v1/auth/change-password`, `POST /api/v1/auth/logout-all` | Bearer | Cambio de clave e invalidación global vía `token_version` |
| **Cliente / ARCO Ley 172-13** | `GET /api/v1/auth/export-data`, `DELETE /api/v1/auth/account` | Bearer (+ contraseña actual en DELETE) | Portabilidad JSON y eliminación definitiva con baja de suscripción |
| **Admin / Ejecutivo** | `GET /api/v1/admin/overview` | `require_admin_user` (`401`/`403`) | KPIs + series temporales para Apache ECharts |
| **Admin / Usuarios** | `GET /api/v1/admin/users`, `PATCH /api/v1/admin/users/{id}` | `require_admin_user` | Gestión de rol/estado/desbloqueo con protección último admin (`409`) |
| **Admin / Operación** | `GET /api/v1/admin/sync-status`, `POST /api/v1/admin/sync/trigger`, `GET /api/v1/admin/games` | `require_admin_user` | Monitor `SyncLog`, disparo controlado y catálogo `LotteryMatrixConfig` |
| **Admin / Comercial y Auditoría** | `GET /api/v1/admin/subscriptions`, `GET /api/v1/admin/audit-logs` | `require_admin_user` | Conciliación `$3.99 USD/mes` y bitácora inmutable `AdminAuditLog` |
| **Tracking Híbrido (Draft `$0`)** | `POST /api/v1/telemetry/conversion-event` (interno/opcional) | Bearer / Sesión + Consentimiento | Receptor de deduplicación hacia CAPI cuando se autorice Nivel 3 |

*(Los esquemas JSON-Schema completos de Request, Response 200/201 y Error 400/401/403/409/429/500 para cada endpoint se detallan en [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]]).*

---

## 4. Especificación Server-Side CAPI (Meta / Google) con Hashing SHA-256

> **Compuerta de Gobernanza Nivel 3 (`$0.00 USD`):** Esta integración se diseña e implementa únicamente como **especificación arquitectónica en borrador (`$0`)** con bandera `FEATURE_CAPI_ENABLED=false` y **sin credenciales reales**. Su activación o asignación de presupuesto publicitario requiere autorización expresa de la CEO/Dueño.

### 4.1 Flujo de Normalización, Hashing SHA-256 y Deduplicación

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario / Visitante
    participant FE as Frontend SPA
    participant API as FastAPI Backend
    participant GUARD as Guardia Ley 172-13 & Pausa Consciente
    participant HASH as Normalizador SHA-256
    participant CAPI as Meta CAPI / Google Measurement (Draft $0)

    U->>FE: Completa Registro o Suscripción Pro ($3.99)
    FE->>API: Petición con event_id (UUID v4) + cookies _fbp/_fbc (si consentidas)
    API->>GUARD: Verifica FEATURE_CAPI_ENABLED, consentimiento y ausencia de Pausa Consciente
    alt Flag OFF o Pausa Consciente activa
        GUARD-->>API: Omitir envío externo (0 datos transmitidos)
    else Flag ON y usuario elegible
        GUARD->>HASH: Pasa email / phone / external_id en memoria volátil
        HASH->>HASH: trim + lowercase + SHA-256 hex digest (irreversible)
        HASH->>CAPI: POST graph.facebook.com/{api_ver}/{pixel_id}/events (solo hashes SHA-256)
    end
```

### 4.2 Reglas Estrictas de Normalización y Hashing PII (`seguridad_pii: SHA-256`)
1. **Correo electrónico (`em`):** `email.strip().lower()` (sin espacios, ASCII/UTF-8 minúsculas) ➔ `hashlib.sha256(val.encode("utf-8")).hexdigest()`.
2. **Teléfono (`ph`, si existiera):** Conservar únicamente dígitos con código de país (sin `+`, guiones ni espacios, ej. `18095550199`) ➔ `SHA-256` hex minúsculas.
3. **Identificador externo (`external_id`):** `str(user.id).strip()` ➔ `SHA-256` hex minúsculas (nunca enviar `user.id` crudo ni correo en texto claro).
4. **Nombre visible (`fn`):** `display_name.strip().lower()` ➔ `SHA-256` (opcional, solo si hay consentimiento explícito).
5. **Deduplicación obligatoria:** Cada evento genera un `event_id` UUID v4 compartido entre el evento de servidor y cualquier futuro píxel autorizado, evitando doble conteo de conversiones.
6. **Guardarraíl Ético y Legal (Ley No. 172-13 & `DEC-20261104-03`):**
   - **Prohibición de tracking durante Pausa Consciente:** Si `user_budgets.mindful_pause_until` está vigente, el despachador server-side suprime todo evento de remarketing o conversión.
   - **Prohibición de fuga de jugadas:** Nunca se envían combinaciones numéricas, montos jugados en loterías ni historial de boletos en `custom_data`; únicamente eventos SaaS genéricos (`Lead`, `CompleteRegistration`, `Subscribe`) con moneda `USD` y valor del plan (`0.00` o `3.99`).

### 4.3 Contrato Borrador CAPI (`CAPIOutboundPayload` — Draft `$0`)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "MetaCAPIDraftPayload",
  "type": "object",
  "required": ["data"],
  "properties": {
    "data": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["event_name", "event_time", "event_id", "action_source", "user_data"],
        "properties": {
          "event_name": { "type": "string", "enum": ["Lead", "CompleteRegistration", "InitiateCheckout", "Subscribe"] },
          "event_time": { "type": "integer" },
          "event_id": { "type": "string", "format": "uuid" },
          "action_source": { "type": "string", "const": "website" },
          "user_data": {
            "type": "object",
            "required": ["em", "external_id"],
            "properties": {
              "em": { "type": "array", "items": { "type": "string", "pattern": "^[a-f0-9]{64}$" } },
              "external_id": { "type": "array", "items": { "type": "string", "pattern": "^[a-f0-9]{64}$" } },
              "client_ip_address": { "type": "string" },
              "client_user_agent": { "type": "string" },
              "fbp": { "type": "string" },
              "fbc": { "type": "string" }
            }
          },
          "custom_data": {
            "type": "object",
            "properties": {
              "currency": { "type": "string", "const": "USD" },
              "value": { "type": "number", "enum": [0.0, 3.99, 39.9] },
              "content_name": { "type": "string", "enum": ["plan_basico_gratis", "plan_analista_pro_mensual", "plan_analista_pro_anual"] }
            }
          }
        }
      }
    }
  }
}
```

---

## 5. Mapeo de Eventos y Webhooks hacia CRM (HubSpot / Klaviyo — Borrador `$0`)

> **Compuerta de Gobernanza Nivel 3 (`$0.00 USD`):** Integración diseñada sin credenciales reales ni contratos activos (`FEATURE_CRM_SYNC_ENABLED=false`). No se realizan llamadas salientes a HubSpot/Klaviyo hasta aprobación explícita de presupuesto e infraestructura.

### 5.1 Matriz de Mapeo de Eventos SaaS ➔ CRM

| Evento Origen en `juegocontrol.com` | Trigger Backend | Propiedades Transmitidas (Mínimo Privilegio) | Acción en HubSpot (Borrador) | Acción en Klaviyo (Borrador) |
|---|---|---|---|---|
| `user.registered` | `POST /api/v1/auth/register` | `email_sha256`, `user_ref`, `plan_tier="FREE"`, `preferred_game="power-lotto-loteka"`, `locale="es-DO"` | Upsert Contact (`lifecycle_stage=lead`) | Track `Signed Up` + Profile `Free` |
| `checkout.initiated` | `POST /api/v1/subscriptions/checkout-paypal` | `user_ref`, `plan_id`, `amount_usd=3.99` | Update Deal `Checkout Started` | Track `Started Checkout` |
| `subscription.activated` | Webhook PayPal `BILLING.SUBSCRIPTION.ACTIVATED` | `user_ref`, `plan_id="pro_monthly"`, `mrr_usd=3.99`, `status="ACTIVE"` | Update Contact `customer` + Deal `Closed Won` | Track `Subscribed Pro` + Move to `Pro_Active` |
| `subscription.cancelled` | `POST /api/v1/subscriptions/cancel` o Webhook | `user_ref`, `cancel_at_period_end`, `effective_until` | Update Property `churn_risk=true` | Track `Cancelled Subscription` (solo encuesta empática, cero spam) |
| `mindful_pause.activated` | `POST /api/playbook/mindful-pause` | `user_ref`, `mindful_pause_until` | Set `marketing_suppressed_until` | Suppress ALL promotional flows (`Suppress Profile` temporal) |
| `account.deleted` | `DELETE /api/v1/auth/account` (Ley 172-13) | `user_ref`, `deleted_at` | Solicitar GDPR/Ley 172-13 Delete API | Solicitar Profile Deletion API |

### 5.2 Contrato de Webhook Saliente CRM (Draft `$0`)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CRMOutboundEventEnvelope",
  "type": "object",
  "required": ["event_id", "event_type", "occurred_at", "subject", "payload"],
  "properties": {
    "event_id": { "type": "string", "format": "uuid" },
    "event_type": {
      "type": "string",
      "enum": [
        "user.registered",
        "checkout.initiated",
        "subscription.activated",
        "subscription.cancelled",
        "mindful_pause.activated",
        "account.deleted"
      ]
    },
    "occurred_at": { "type": "string", "format": "date-time" },
    "subject": {
      "type": "object",
      "required": ["user_ref"],
      "properties": {
        "user_ref": { "type": "string", "pattern": "^[a-f0-9]{64}$" },
        "marketing_consent": { "type": "boolean" },
        "mindful_pause_active": { "type": "boolean" }
      }
    },
    "payload": {
      "type": "object",
      "additionalProperties": true
    }
  }
}
```

- **Seguridad del Webhook Saliente:** Firma HMAC-SHA256 en cabecera `X-JuegoControl-Signature` usando secreto rotatorio de entorno (`CRM_WEBHOOK_SIGNING_SECRET`), timeout de `3000 ms`, reintento con backoff exponencial máximo de 3 intentos y nunca bloqueo del flujo síncrono del usuario.
- **Zero-Exposure en CRM:** Prohibido enviar contraseñas, tokens, combinaciones de números jugados, montos de boletos ni saldos bancarios hacia herramientas CRM externas.

---

## 6. Gobernanza Nivel 3, Seguridad y Riesgos

| Riesgo / Decisión | Severidad | Certeza | Mitigación y Compuerta |
|---|---|---|---|
| Activación prematura de CAPI o CRM con gasto > `$0` o fuga de PII | Alta | `[Seguro]` | Banderas `FEATURE_CAPI_ENABLED=false` y `FEATURE_CRM_SYNC_ENABLED=false` por defecto; solo el Dueño autoriza activación tras aprobar Gobernanza Nivel 3. |
| Pérdida de datos de usuarios ante evolución de esquema en SQLite | Crítica | `[Seguro]` | Eliminación total de `DROP TABLE` en `database.py`; adopción inmediata de `PRAGMA table_info` + `ALTER TABLE` idempotente y hoja de ruta a PostgreSQL + Alembic. |
| Ruptura de la suite de 214 tests existentes al cerrar rutas abiertas | Alta | `[Seguro]` | Plan explícito en [[ADR/ADR 010 - Plataforma Integral Admin Seguridad Cliente]] para autenticar pruebas de rutas administrativas manteniendo 100% de tests de dominio en verde. |
| Envío de campañas a usuarios en *Pausa Consciente* | Alta | `[Probable]` | Regla dura de supresión en `mindful_pause_until` verificada antes de emitir eventos CAPI o webhooks CRM. |
