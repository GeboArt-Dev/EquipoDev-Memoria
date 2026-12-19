---
tipo: adr-hibrido
proyecto: "MoneyLive"
etapa_respira: "Sistema"
estado: "completado"
estado_adr: "propuesto"
fecha: "2026-12-19"
referencia_estructura: "[[Estructura/Narrativa-y-UX]]"
seguridad_pii: "SHA-256"
tags: ["MoneyLive", "sistema", "adr-hibrido", "arquitectura"]
---

# ADR Híbrido: Sistema y Tracking — MoneyLive

> **Diagnóstico arquitectónico (`architect`)** — `[Seguro]` MoneyLive adopta un **monolito modular en Go** (`shopspring/decimal`) + **frontend SPA/PWA estático en React + TypeScript + Tailwind CSS (CSS-first `@theme`)** sobre primitivas web nativas **Baseline (`HV-FE-001`)** + **PostgreSQL ACID** con **ledger de doble entrada minimalista** (`NUMERIC(19,4)` + `ISO 4217`) y **RLS como defensa en profundidad**, bajo una arquitectura desplegable en planes gratuitos verificados en 2026 (`$0.00 USD/mes` para MVP sin pauta ni trackers publicitarios). `[Probable]` Los cuellos de botella del MVP serán exclusivamente *I/O-bound* y de *cold start* en tiers gratuitos, mitigados mediante comunicación asíncrona UX y *keep-alive* no intrusivo.

---

## 1. Contexto y Objetivos del Sistema Híbrido

### 1.1 Contexto y Principios Rectores

- **Trazabilidad**: `[Seguro]` Este ADR formaliza la Etapa S sobre la base de `[[Perfil-Cliente]]` (Etapa R), `[[Estructura/Narrativa-y-UX]]` (Etapa E) y el aprendizaje institucional **`HV-FE-001`** (`<vault>/GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md`).
- **Estado del repositorio (`<workspace>`)**: `[Seguro]` Greenfield absoluto; este artefacto no modifica ningún archivo en `<workspace>` (la escritura de código requiere aprobación de Gobernanza Nivel 3 en Etapa P).
- **Principios inviolables**:
  1. **Simplicidad máxima (KISS)**: `[Seguro]` Un único binario Go modular y una SPA estática; cero microservicios, cero colas externas complejas en MVP, cero Rust prematuro.
  2. **Consistencia financiera absoluta**: `[Seguro]` Prohibición total de punto flotante IEEE-754 (`float32`, `float64`, `number` JS) para dinero; exactitud decimal de extremo a extremo, idempotencia en escrituras críticas e inmutabilidad histórica mediante reversos trazados.
  3. **Costo `$0.00 USD` en MVP**: `[Seguro]` Infraestructura y pauta acotadas a planes gratuitos verificados en 2026, con advertencia explícita de que **ningún proveedor garantiza gratuidad permanente**.
  4. **Privacidad verificable por diseño**: `[Seguro]` Cero credenciales bancarias, cero rastreadores publicitarios dentro de la app autenticada (`CSP connect-src 'self'`), telemetría *first-party* con k-anonimato (`k >= 10`) y **Modo Discreto** (`CLS = 0`).

### 1.2 Diagrama de Arquitectura del Sistema

```mermaid
flowchart TB
    User["Usuario Web / PWA (App Shell sin datos privados)"]
    Admin["Operador / Admin (Staging & Panel interno)"]

    subgraph Edge["Perimetro Cloudflare (Free)"]
        CDN["Cloudflare Pages (React + TS + Tailwind SPA)"]
        WAF["Cloudflare DNS / TLS / WAF Basico"]
        ZT["Cloudflare Zero Trust Access (Admin / Staging <= 50 seats)"]
    end

    subgraph App["Backend MVP (Plan Gratuito Verificado)"]
        API["Monolito Modular Go (REST /api/v1, shopspring/decimal, pgx)"]
        OCRWorker["Worker Asincrono OCR (Fase 3 - Goroutines / Job Queue en DB)"]
    end

    subgraph Data["Persistencia ACID & Almacenamiento"]
        PG[("PostgreSQL Gestionado (NUMERIC(19,4) + RLS + Ledger)")]
        OBJ[("Object Storage Privado (Comprobantes OCR - Fase 3)")]
    end

    User -->|"HTTPS TLS 1.3"| CDN
    CDN -->|"Fetch /api/v1 (JSON string, Cookie HttpOnly, CSRF)"| WAF
    WAF -->|"HTTPS"| API
    Admin -->|"ZTNA (No reemplaza RBAC)"| ZT
    ZT -->|"Tunnel / Staging"| API

    API -->|"SQL parametrizado + SET LOCAL app.user_id"| PG
    API -.->|"Fase 3: 202 Accepted + metadata"| PG
    API -.->|"Fase 3: PutObject sin EXIF / URL prefirmada"| OBJ
    API -.->|"Fase 3: Encola job OCR"| OCRWorker
    OCRWorker -.->|"Fase 3: Actualiza ocr_status = needs_review"| PG
```

### 1.3 Arquitectura Modular (Backend Go y Frontend React/TS)

- **Backend Go (`<workspace>/backend/`)** — Monolito modular con fronteras limpias por dominio (sin sobre-ingeniería de microservicios):
  ```text
  backend/
  ├── cmd/api/main.go                    # Bootstrap, graceful shutdown, /healthz, /readyz
  ├── migrations/                        # SQL versionado up/down (goose o golang-migrate)
  └── internal/
      ├── shared/                        # money (decimal+ISO4217), clock (UTC+IANA), problem (RFC 7807), logger redactado
      ├── auth/                          # {domain, application, infrastructure, interfaces}
      ├── accounts/                      # {domain, application, infrastructure, interfaces}
      ├── ledger/                        # {domain, application, infrastructure, interfaces} (tx, transfer, reversal)
      ├── categorization/                # {domain, application, infrastructure, interfaces} (motor determinista)
      ├── dashboard/                     # {domain, application, infrastructure, interfaces} (read models Liquidez vs Patrimonio)
      ├── export/                        # {domain, application, infrastructure, interfaces} (CSV sanitizado)
      ├── audit/                         # {domain, application, infrastructure, interfaces} (append-only)
      ├── budgets/                       # Fase 3 (preparado detrás de feature flag)
      ├── goals/                         # Fase 3 (preparado detrás de feature flag)
      ├── ocr/                           # Fase 3 (asíncrono 202 Accepted, flaggeado)
      ├── analytics/                     # Fase 4 (Histórico / Supuestos / Estimado, flaggeado)
      └── family/                        # Fase 5 (estrictamente 2 roles: admin / member, flaggeado)
  ```
- **Regla de capas internas**: `[Seguro]` `domain` no importa SQL, HTTP ni drivers; `application` orquesta casos de uso, transacciones DB e idempotencia; `infrastructure` implementa repositorios `pgx`, storage y hashers; `interfaces` expone handlers HTTP, validación de DTOs y Problem Details.
- **Frontend React/TS (`<workspace>/frontend/`)**:
  - `[Seguro]` **Cero lógica financiera crítica en frontend**: el cliente **no** recalcula saldos agregados, patrimonio neto ni totales de presupuesto con `number`; consume importes exactos como `string` desde `/api/v1`, usa utilidades *string-to-string* estrictamente para formateo visual (`Intl.NumberFormat` con `tabular-nums lining-nums`) y validación sintáctica de entrada.
  - `[Seguro]` Tokens CSS únicos `--ml-*` heredados sin duplicación desde `[[Estructura/Narrativa-y-UX]]` (Sección 5.3).
  - `[Seguro]` PWA *App Shell only* con `Network-Only` (`Cache-Control: no-store`) para `/api/*` y purga total **`PURGE_PRIVATE_CACHES`** al ejecutar `logout` o recibir `HTTP 401`.

### 1.4 Entorno de Desarrollo Local (`Docker Compose`)

`[Seguro]` El archivo `<workspace>/docker-compose.yml` orquestará 4 servicios reproducibles y aislados (sin puertos de BD expuestos fuera de `127.0.0.1`):

| Servicio | Imagen / Base | Propósito | Puerto Local |
| :--- | :--- | :--- | :--- |
| `postgres` | `postgres:17-alpine` | BD ACID local con RLS y extensión `pgcrypto` | `127.0.0.1:5432` |
| `migrator` | `migrate/migrate` o `goose` | Ejecuta migraciones `up` y valida estado antes de `api` | *(one-shot)* |
| `api` | Go 1.24 + `air` (hot-reload) | Monolito modular `/api/v1` + `/healthz` + `/readyz` | `127.0.0.1:8080` |
| `web` | Node 22 + Vite (`React + TS`) | Dev server SPA con proxy `/api` same-origin (evita CORS complejo) | `127.0.0.1:5173` |

### 1.5 Decisión Explícita sobre Rust

- **Decisión**: `[Seguro]` **NO incorporar Rust en el MVP ni en Fases 2–3.**
- **Justificación técnica**:
  1. `[Seguro]` Las cargas del MVP (CRUD transaccional, agregación SQL, CSV, autenticación Argon2id ocasional) son predominantemente *I/O-bound*; Go compila a binario estático único con bajo consumo de RAM (`~15–40 MB` en reposo, holgado dentro de `512 MB` free tier).
  2. `[Seguro]` Introducir un segundo lenguaje compilado de sistemas duplicaría el toolchain de CI, el mantenimiento de contratos decimales y el riesgo de divergencia entre reglas de negocio en Go y Rust.
- **Criterios medibles para reconsiderar Rust post-MVP** (deben cumplirse al menos 2 + aprobación Nivel 3):
  - Profiling continuo en producción (`pprof`) demuestra un componente *CPU-bound* sostenido (`> 70%` CPU durante `> 5 min/día`) que no puede resolverse con índices SQL, vistas materializadas o optimización algorítmica en Go.
  - Latencia `p95 > 1,000ms` en procesamiento por lotes (ej. parsing masivo de comprobantes/PDF) imputable a GC/overhead de Go tras optimizar asignaciones.

### 1.6 Resolución de las 4 Preguntas Abiertas de UX (`[[Estructura/Narrativa-y-UX]]` §5.7)

| # | Pregunta Abierta UX | Decisión Arquitectónica Vinculante | Justificación Técnica y de Negocio |
| :---: | :--- | :--- | :--- |
| **1** | **Multimoneda en Dashboard (`RA-01`)** | **Subtotales nativos separados por `DOP` y `USD` (`ISO 4217`) por defecto** + conversión consolidada **opcional** únicamente con tasa explícita **`DOP <-> USD`** registrada en `fx_rates` por el usuario (con fecha y aviso *"referencial"*). *(Decisión `D-01`, 2026-12-19: `DOP`/`RD$` base escala 2; `USD`/`US$` secundaria escala 2).* | `[Seguro]` Evita inventar tasas FX silenciosas, mantiene `$0.00 USD` (sin APIs FX de pago) y cumple `RA-01` al impedir mezclar `DOP` + `USD` (u otras monedas) en una sola suma matemática. |
| **2** | **Chart.js tree-shaken vs. Recharts en `/analitica`** | **Chart.js v4 (`react-chartjs-2`) con importaciones explícitas *tree-shaken* bajo `React.lazy`** (reservado para Fase 4; en Inicio MVP se usan **sparklines SVG nativos**). | `[Seguro]` Datos verificados en 2026: Chart.js v4 *tree-shaken* pesa **~55–60 KB gzipped** (`~160 KB` min) frente a **~120–125 KB gzipped** (`~425 KB` min) de Recharts en una gráfica lineal típica. Además, `<canvas>` se acompaña obligatoriamente de la **`<table>` semántica accesible ("Ver como tabla")** y región `aria-live="polite"` exigidas en `[[Estructura/Narrativa-y-UX]]` §5.5. |
| **3** | **Visibilidad MVP de OCR y Familia en navegación** | **✅ CONFIRMADA — `D-04` (2026-12-19).** **Feature flags server-driven (`feature_flags` en `/api/v1/auth/me`)**. En el **MVP (Fase 2)**: **`ocr_enabled=false`**, **`family_enabled=false`**, **`budgets_enabled=false`**, **`analytics_enabled=false`** y **`goals_enabled=false`** (`Metas de ahorro`). Los módulos futuros (**`OCR / Escanear factura`**, **`Familia`**, **`Presupuestos avanzados`**, **`Analítica/Proyecciones`** y **`Metas de ahorro`**) permanecen **ocultos** de la navegación principal y del Quick Add, **sin** badges ni enlaces `"Próximamente"`. | `[Seguro]` Cumple la Big Idea *"menos complejidad visible"* y `[[Perfil-Cliente]]` §2.1, priorizando la simplicidad visual máxima y evitando botones muertos o rutas inaccesibles en MVP (Fase 2), mientras mantiene preparación técnica limpia para activar Fases 3–5. |
| **4** | **Soporte PDF multipágina en OCR (Fase 3)** | **Pospuesto.** En el lanzamiento inicial de Fase 3 se admiten únicamente imágenes **JPG, PNG y WebP** (máx. `5 MB`, 1 comprobante por carga). PDF multipágina (`<= 3` páginas, selector previo al `202 Accepted`) se evaluará tras medir uso real. | `[Seguro]` Procesar/rasterizar PDF en contenedores free-tier de `512 MB RAM` y `0.1 vCPU` dispara riesgo de OOM/timeout y superficie de ataque de parsers PDF (Ghostscript/Poppler). |

---

## 2. Arquitectura de Software y Modelado de Datos (Esquemas)

### 2.1 Modelo Financiero Inviolable

- **Almacenamiento**: `[Seguro]` `NUMERIC(19,4)` en PostgreSQL para todo importe monetario (permite hasta `999,999,999,999,999.9999` con 4 decimales exactos). Para tasas de cambio `fx_rates`, `NUMERIC(19,8)`.
- **Cálculo en Go**: `[Seguro]` Exclusivamente `github.com/shopspring/decimal`. Regla linter obligatoria (`golangci-lint` / test AST) que prohíbe `float32`/`float64` dentro de `internal/ledger`, `internal/accounts`, `internal/dashboard`, `internal/budgets` y `internal/goals`.
- **Transporte JSON**: `[Seguro]` Todo monto viaja como `string` decimal canónico (ej. `"1250.5000"` o normalizado a la escala de la moneda `"1250.50"`), siempre acompañado de `currency_code` (`ISO 4217`, 3 letras mayúsculas, p. ej. par inicial `D-01`: `DOP` base escala 2 y `USD` secundaria escala 2; extensible a `EUR`, `COP`, `CLP`, `JPY`) y `currency_scale` (`0`, `2`, `3` o `4` según tabla maestra ISO 4217). Prohibido `number` JSON para dinero.
- **Política única de redondeo y residuo**:
  - **Cálculo / agregación intermedia**: `ROUND_HALF_EVEN` (redondeo bancario) a 4 decimales internos (`NUMERIC(19,4)`).
  - **Presentación / cierre a escala de moneda** (p. ej. `USD` escala 2, `JPY` escala 0): `ROUND_HALF_UP` (consistente con expectativa de usuario final).
  - **Prorrateos / divisiones (presupuestos o metas)**: algoritmo ***Largest Remainder* (Hamilton)** garantizando que la suma de partes asignadas sea **exactamente igual** al total original (`0.0000` de residuo huérfano).
- **Idempotencia**: `[Seguro]` Todo endpoint de mutación financiera (`POST /transactions`, `POST /transfers`, `POST /transactions/{id}/reverse`, `POST /goals/{id}/contributions`, `POST /ocr/jobs/{id}/confirm`) exige cabecera **`Idempotency-Key`** (UUID v4/v7, persistida con `request_hash` SHA-256 por `user_id` durante 24–72 h; misma clave + mismo hash devuelve respuesta original cacheada, misma clave + distinto hash devuelve `409 Conflict`).
- **Inmutabilidad histórica**: `[Seguro]` Los importes y asientos contabilizados (`posted`) **nunca se eliminan físicamente ni se sobreescriben silenciosamente**. Toda corrección financiera genera una **transacción de reverso** (`reversal_of_id`) que compensa exactamente las patas originales y, si corresponde, un nuevo movimiento ajustado. La UI oculta esta mecánica tras acciones serenas (*"Editar movimiento"* / *"Deshacer"*) sin exponer jerga contable.

### 2.2 Evaluación: Ledger de Doble Entrada Minimalista vs. Tabla Simple de Gastos

| Criterio | Alternativa A: Tabla simple `transactions` (`amount`, `account_id`, `to_account_id`) | Alternativa B (Adoptada): **Ledger de Doble Entrada Minimalista** (`ledger_transactions` + `ledger_entries`) |
| :--- | :--- | :--- |
| **Integridad de saldos** | `[Seguro]` Riesgo alto de saldos desincronizados al editar/borrar transferencias o pagos de tarjeta de crédito. | `[Seguro]` Invariante fuerte: toda transacción balancea **`SUM(amount) = 0` por `(transaction_id, currency_code)`**. |
| **Transferencias internas neutras (`TRANSFER_INTERNAL`)** | `[Probable]` Requiere lógica especial en cada consulta SQL para no contar doble ni inflar ingresos/gastos. | `[Seguro]` Nativo: `SUM` sobre `accounts` de tipo `asset`/`liability` mueve liquidez entre dos cuentas con `category_kind = 'internal'` y efecto `0.00` en Patrimonio Neto e Ingresos/Gastos. |
| **Multimoneda (`RA-01`)** | `[Seguro]` Frágil: suele ocultar conversiones implícitas o perder el monto original. | `[Seguro]` Exacto: cada pata conserva su propia moneda `ISO 4217`; en transferencias cruzadas se registra par explícito origen/destino en cuenta puente técnica `fx_clearing` por moneda (`SUM = 0` por moneda) + `fx_rate_applied`. |
| **Reversos e inmutabilidad** | `[Probable]` Fomenta `UPDATE`/`DELETE` destructivos. | `[Seguro]` Nativo vía `reversal_of_id`, trazabilidad completa y auditoría limpia. |
| **Complejidad para el usuario** | Baja. | **Baja (igual)** — la complejidad contable queda encapsulada en Go/SQL; la UI solo muestra *Ingreso*, *Gasto* y *Transferencia entre cuentas*. |
| **Complejidad de implementación** | Mínima inicial, deuda alta desde Fase 3. | Moderada inicial (+1 tabla y +1 constraint SQL diferido); cero deuda en Fases 3–5. |

- **Recomendación adoptada**: `[Seguro]` **Alternativa B — Ledger de Doble Entrada Minimalista**, encapsulando cuentas técnicas del sistema (`system_income`, `system_expense`, `system_opening`, `fx_clearing`) con `is_system = true` para que toda transacción de ingreso, gasto, saldo inicial o ajuste balancee matemáticamente `SUM(amount) = 0` por moneda, mientras el usuario solo interactúa con sus cuentas reales y los 3 conceptos cotidianos (`Ingreso`, `Gasto`, `Transferencia`).

### 2.3 Esquema Relacional PostgreSQL Completo (DDL Conciso)

> `[Seguro]` **Campos obligatorios de auditoría en toda tabla de dominio**: `id UUID PRIMARY KEY` (UUID v4/v7 inmutable; **email nunca es PK**), `owner_id UUID NOT NULL`, `family_group_id UUID NULL` (donde aplique visibilidad compartida), `created_by UUID NOT NULL`, `created_at TIMESTAMPTZ NOT NULL DEFAULT now()` (UTC), `updated_by UUID NOT NULL`, `updated_at TIMESTAMPTZ NOT NULL DEFAULT now()` (UTC). En tablas append-only (`audit_events`, `ledger_entries`), `updated_*` no se mutan tras inserción.

```sql
-- Extensiones base
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- 1. Usuarios y sesiones
CREATE TABLE users (
  id UUID PRIMARY KEY,
  email TEXT NOT NULL UNIQUE,                                   -- normalizado lower(trim); NO es PK
  email_verified_at TIMESTAMPTZ,
  password_hash TEXT NOT NULL,                                  -- Argon2id (PHC string)
  mfa_secret_encrypted BYTEA,                                   -- AES-256-GCM; NULL si MFA inactivo
  mfa_enabled BOOLEAN NOT NULL DEFAULT FALSE,
  preferred_currency CHAR(3) NOT NULL DEFAULT 'DOP',            -- ISO 4217 (D-01: DOP/RD$ base escala 2; secundaria USD)
  timezone_iana TEXT NOT NULL DEFAULT 'America/Santo_Domingo',  -- UTC-4 sin DST (D-01 [Probable])
  theme TEXT NOT NULL DEFAULT 'system' CHECK (theme IN ('light','dark','system')),
  discrete_mode BOOLEAN NOT NULL DEFAULT FALSE,
  status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','locked','deleted')),
  owner_id UUID NOT NULL,                                       -- = id del propio usuario
  family_group_id UUID,                                         -- nullable (Fase 5)
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE sessions (
  id UUID PRIMARY KEY,
  user_id UUID NOT NULL REFERENCES users(id),
  token_hash BYTEA NOT NULL UNIQUE,           -- SHA-256 del token opaco HttpOnly
  csrf_secret_hash BYTEA NOT NULL,            -- SHA-256 del token CSRF asociado
  device_label TEXT,                          -- metadata mínima no PII sensible
  ip_prefix TEXT,                             -- truncada /24 o /48 por privacidad
  expires_at TIMESTAMPTZ NOT NULL,
  revoked_at TIMESTAMPTZ,
  last_seen_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  owner_id UUID NOT NULL,
  family_group_id UUID,
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE auth_tokens (                    -- verificación email / recovery (single-use)
  id UUID PRIMARY KEY,
  user_id UUID NOT NULL REFERENCES users(id),
  purpose TEXT NOT NULL CHECK (purpose IN ('email_verify','password_reset','family_invite')),
  token_hash BYTEA NOT NULL UNIQUE,           -- SHA-256
  expires_at TIMESTAMPTZ NOT NULL,
  consumed_at TIMESTAMPTZ,
  owner_id UUID NOT NULL,
  family_group_id UUID,
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- 2. Familia (Fase 5 preparada; ESTRICTAMENTE 2 ROLES)
CREATE TABLE family_groups (
  id UUID PRIMARY KEY,
  name TEXT NOT NULL,
  base_currency CHAR(3) NOT NULL DEFAULT 'DOP', -- ISO 4217 (D-01)
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID,                       -- self-ref conceptual nullable
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE family_memberships (
  id UUID PRIMARY KEY,
  family_group_id UUID NOT NULL REFERENCES family_groups(id),
  user_id UUID NOT NULL REFERENCES users(id),
  role TEXT NOT NULL CHECK (role IN ('admin','member')), -- Administrador familiar | Miembro
  status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('invited','active','revoked')),
  owner_id UUID NOT NULL,
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (family_group_id, user_id)
);

-- 3. Cuentas (reales y contrapartidas técnicas internas del ledger)
CREATE TABLE accounts (
  id UUID PRIMARY KEY,
  name TEXT NOT NULL,
  type TEXT NOT NULL CHECK (type IN (
    'checking','cash','wallet','credit_card','savings','loan',
    'system_income','system_expense','system_opening','fx_clearing'
  )),
  nature TEXT NOT NULL CHECK (nature IN ('asset','liability','income','expense','equity','clearing')),
  is_liquid BOOLEAN NOT NULL DEFAULT FALSE,   -- TRUE solo en cuentas líquidas para "Saldo disponible"
  is_system BOOLEAN NOT NULL DEFAULT FALSE,   -- TRUE oculta la cuenta en la UI
  currency_code CHAR(3) NOT NULL,             -- ISO 4217
  status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','archived')),
  visibility TEXT NOT NULL DEFAULT 'private' CHECK (visibility IN ('private','shared')),
  shared_consent_at TIMESTAMPTZ,              -- consentimiento explícito sin premarcar
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  CONSTRAINT chk_shared_requires_family CHECK (
    visibility = 'private' OR (family_group_id IS NOT NULL AND shared_consent_at IS NOT NULL)
  )
);

-- 4. Categorías y reglas deterministas (precedencia estricta)
CREATE TABLE categories (
  id UUID PRIMARY KEY,
  name TEXT NOT NULL,
  kind TEXT NOT NULL CHECK (kind IN ('income','expense','internal')),
  parent_id UUID REFERENCES categories(id),
  is_default BOOLEAN NOT NULL DEFAULT FALSE,
  status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','archived')),
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE categorization_rules (
  id UUID PRIMARY KEY,
  rule_type TEXT NOT NULL CHECK (rule_type IN ('rule_merchant','rule_keyword')),
  match_pattern TEXT NOT NULL,                -- normalizado lowercase
  match_mode TEXT NOT NULL DEFAULT 'contains' CHECK (match_mode IN ('exact','contains','prefix')),
  category_id UUID NOT NULL REFERENCES categories(id),
  priority INT NOT NULL DEFAULT 100,
  rule_version INT NOT NULL DEFAULT 1,
  active BOOLEAN NOT NULL DEFAULT TRUE,
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- 5. Comprobantes OCR (Fase 3; staging asíncrono con 0% auto-confirmación)
CREATE TABLE receipt_documents (
  id UUID PRIMARY KEY,
  sha256_hash CHAR(64) NOT NULL,
  storage_key TEXT NOT NULL UNIQUE,           -- clave opaca en Object Storage privado
  mime_type TEXT NOT NULL CHECK (mime_type IN ('image/jpeg','image/png','image/webp')),
  size_bytes INT NOT NULL CHECK (size_bytes > 0 AND size_bytes <= 5242880),
  ocr_status TEXT NOT NULL CHECK (ocr_status IN (
    'pending','processing','needs_review','confirmed','discarded','failed'
  )),
  extracted_jsonb JSONB,                      -- montos SIEMPRE como string + ISO 4217
  confidence_jsonb JSONB,                     -- confianza por campo para "Revisar dato"
  duplicate_candidate_id UUID,                -- referencia a posible transacción duplicada
  retention_expires_at TIMESTAMPTZ,           -- D-03: NULL = permanente para 'confirmed'; NOW() + 24 h para 'discarded'/'failed'
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
-- Política de retención y compresión OCR (D-03, 2026-12-19):
--   * Entrada admite JPG/PNG/WebP <= 5 MB; al persistir en Object Storage se convierte
--     obligatoriamente a WebP (<= 200 KB, máx. 1200 px, strip EXIF/GPS).
--   * 'confirmed': retention_expires_at = NULL (permanente hasta que el usuario elimine el adjunto o su cuenta).
--   * 'discarded' / 'failed': TTL automático de 24 h (purge job elimina objeto y limpia storage_key).
--   * Alerta de cuota al 80% del bucket (~5,000 facturas en Supabase Storage Free 1 GB / ~50,000 en R2 10 GB).

-- 6. Ledger de Doble Entrada Minimalista
CREATE TABLE ledger_transactions (
  id UUID PRIMARY KEY,
  type TEXT NOT NULL CHECK (type IN ('income','expense','transfer_internal','balance_adjustment')),
  status TEXT NOT NULL DEFAULT 'posted' CHECK (status IN ('posted','reversed')),
  description TEXT NOT NULL,
  merchant_normalized TEXT,
  category_id UUID REFERENCES categories(id),
  category_source TEXT NOT NULL DEFAULT 'uncategorized' CHECK (category_source IN (
    'user_custom','rule_merchant','history','rule_keyword','uncategorized','internal'
  )),
  rule_version_applied INT,
  effective_at_utc TIMESTAMPTZ NOT NULL,
  local_timezone_iana TEXT NOT NULL,
  origin TEXT NOT NULL DEFAULT 'manual' CHECK (origin IN ('manual','ocr_confirmed','opening','reversal')),
  idempotency_key TEXT NOT NULL,
  request_hash BYTEA NOT NULL,                -- SHA-256 payload para detectar 409
  document_id UUID REFERENCES receipt_documents(id),
  reversal_of_id UUID REFERENCES ledger_transactions(id),
  fx_rate_applied NUMERIC(19,8),              -- solo cuando involucra >1 moneda
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (owner_id, idempotency_key)
);

CREATE TABLE ledger_entries (
  id UUID PRIMARY KEY,
  transaction_id UUID NOT NULL REFERENCES ledger_transactions(id),
  account_id UUID NOT NULL REFERENCES accounts(id),
  currency_code CHAR(3) NOT NULL,             -- ISO 4217
  amount NUMERIC(19,4) NOT NULL CHECK (amount <> 0), -- signo contable; SUM = 0 por (tx, currency)
  entry_role TEXT NOT NULL CHECK (entry_role IN ('principal','counterpart','fx_leg')),
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Invariante diferido (CONSTRAINT TRIGGER al COMMIT):
-- Para cada (transaction_id, currency_code) en ledger_entries:
--   SUM(amount) = 0.0000

-- 7. Presupuestos, Metas y Tasas FX
CREATE TABLE budgets (
  id UUID PRIMARY KEY,
  scope TEXT NOT NULL CHECK (scope IN ('personal','family')),
  category_id UUID REFERENCES categories(id), -- NULL = presupuesto global
  period_month CHAR(7) NOT NULL,              -- 'YYYY-MM'
  currency_code CHAR(3) NOT NULL,
  limit_amount NUMERIC(19,4) NOT NULL CHECK (limit_amount > 0),
  alert_threshold_pct INT NOT NULL DEFAULT 80 CHECK (alert_threshold_pct BETWEEN 1 AND 100),
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE savings_goals (
  id UUID PRIMARY KEY,
  name TEXT NOT NULL,
  currency_code CHAR(3) NOT NULL,
  target_amount NUMERIC(19,4) NOT NULL CHECK (target_amount > 0),
  target_date DATE,
  linked_account_id UUID REFERENCES accounts(id),
  status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','completed','archived')),
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE goal_contributions (
  id UUID PRIMARY KEY,
  goal_id UUID NOT NULL REFERENCES savings_goals(id),
  transaction_id UUID REFERENCES ledger_transactions(id), -- NULL si aporte manual explícito
  contribution_mode TEXT NOT NULL CHECK (contribution_mode IN ('linked_tx','manual_note')),
  currency_code CHAR(3) NOT NULL,
  amount NUMERIC(19,4) NOT NULL CHECK (amount <> 0),
  occurred_at_utc TIMESTAMPTZ NOT NULL,
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE fx_rates (
  id UUID PRIMARY KEY,
  base_currency CHAR(3) NOT NULL,
  quote_currency CHAR(3) NOT NULL,
  rate NUMERIC(19,8) NOT NULL CHECK (rate > 0),
  rate_date DATE NOT NULL,
  source TEXT NOT NULL CHECK (source IN ('user_manual','reference_manual_admin')),
  owner_id UUID NOT NULL REFERENCES users(id),
  family_group_id UUID REFERENCES family_groups(id),
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (owner_id, base_currency, quote_currency, rate_date)
);
-- Par inicial D-01 bajo RA-01 (tasa explícita/manual, sin APIs FX pagas):
-- Ejemplo: base_currency = 'USD', quote_currency = 'DOP', source = 'user_manual'
-- Habilita conversión consolidada opcional DOP <-> USD en Dashboard con aviso "referencial".

-- 8. Auditoría independiente e inmutable (append-only)
CREATE TABLE audit_events (
  id UUID PRIMARY KEY,
  actor_id UUID NOT NULL,
  action TEXT NOT NULL,                       -- ej. 'tx.created','tx.reversed','account.shared','csv.exported'
  entity_type TEXT NOT NULL,
  entity_id UUID,
  occurred_at_utc TIMESTAMPTZ NOT NULL DEFAULT now(),
  result TEXT NOT NULL CHECK (result IN ('success','denied','failed')),
  reason TEXT,
  request_id TEXT NOT NULL,
  metadata_redacted_jsonb JSONB NOT NULL DEFAULT '{}'::jsonb, -- CERO importes, saldos, contraseñas ni tokens
  owner_id UUID NOT NULL,
  family_group_id UUID,
  created_by UUID NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by UUID NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
-- REVOKE UPDATE, DELETE ON audit_events, ledger_entries FROM app_role;
-- Retención (D-03, 2026-12-19):
--   * Permanente en PostgreSQL activo (~10 MB/año estimado para 10,000 eventos/hogar ≈ 1% de Neon Free 1 GB).
--   * Gatillo de archivado frío cifrado (JSONL.zst): únicamente si audit_events supera 200 MB (20% de cuota) en Neon Free.
```

- **Nota OCR Fase 3 — Referencia fiscal República Dominicana (`D-01`)**: `[Probable]` Al habilitar `receipt_documents` en Fase 3 para el país piloto República Dominicana (`DOP`/`RD$`), evaluar la incorporación opcional en `extracted_jsonb` (y `confidence_jsonb`) de campos de comprobantes fiscales dominicanos: **ITBIS (18%)** (`tax_itbis_amount` como `string` + `currency_code`, nunca `number`) y **NCF / e-CF** (`fiscal_receipt_number`). `[Seguro]` Esta referencia fiscal deberá **validarse explícitamente con el dueño antes de implementar Fase 3** y mantiene intacta la regla de **`0.00%` auto-confirmación**.
- **Precedencia determinista de categorización**: `[Seguro]` Ejecutada en `internal/categorization` en orden estricto e inalterable:
  1. `user_custom` (selección manual explícita del usuario — prioridad absoluta).
  2. `rule_merchant` (coincidencia exacta/patrón sobre `merchant_normalized`).
  3. `history` (mismo `merchant_normalized` con **`n >= 3`** ocurrencias previas y consenso **`>= 80%`**).
  4. `rule_keyword` (palabra clave en `description`).
  5. `uncategorized` (nunca adivinar silenciosamente).
  Toda transacción almacena `category_source` y `rule_version_applied` para evitar reclasificación retroactiva silenciosa (`RA-07`).

### 2.4 Índices Optimizados y Row-Level Security (RLS)

```sql
-- Índices clave para consultas p95 <= 300ms
CREATE INDEX idx_tx_owner_effective ON ledger_transactions (owner_id, effective_at_utc DESC);
CREATE INDEX idx_tx_family_effective ON ledger_transactions (family_group_id, effective_at_utc DESC) WHERE family_group_id IS NOT NULL;
CREATE INDEX idx_tx_owner_type_effective ON ledger_transactions (owner_id, type, effective_at_utc DESC);
CREATE INDEX idx_tx_merchant_hist ON ledger_transactions (owner_id, merchant_normalized, category_id) WHERE merchant_normalized IS NOT NULL;
CREATE INDEX idx_entries_account_curr ON ledger_entries (account_id, currency_code, created_at DESC);
CREATE INDEX idx_entries_tx ON ledger_entries (transaction_id);
CREATE INDEX idx_accounts_owner_status ON accounts (owner_id, status) WHERE is_system = FALSE;
CREATE INDEX idx_receipts_owner_hash ON receipt_documents (owner_id, sha256_hash);
CREATE INDEX idx_audit_owner_time ON audit_events (owner_id, occurred_at_utc DESC);
CREATE INDEX idx_sessions_user_active ON sessions (user_id) WHERE revoked_at IS NULL;

-- Defensa en profundidad: RLS habilitado + FORCE en tablas multi-tenant
ALTER TABLE accounts ENABLE ROW LEVEL SECURITY;
ALTER TABLE accounts FORCE ROW LEVEL SECURITY;
CREATE POLICY accounts_isolation ON accounts
  USING (
    owner_id = NULLIF(current_setting('app.current_user_id', true), '')::uuid
    OR (
      visibility = 'shared'
      AND family_group_id IS NOT NULL
      AND family_group_id IN (
        SELECT fm.family_group_id FROM family_memberships fm
        WHERE fm.user_id = NULLIF(current_setting('app.current_user_id', true), '')::uuid
          AND fm.status = 'active'
      )
    )
  );
-- Política análoga (owner_id = app.current_user_id OR membership activa en cuenta shared)
-- aplicada a ledger_transactions, ledger_entries, categories, categorization_rules,
-- receipt_documents, budgets, savings_goals, goal_contributions y fx_rates.
-- El rol de aplicación app_role NO es superusuario ni BYPASSRLS.
```

> **Restricción crítica de pooling (`PgBouncer` / Neon `-pooler`)**: `[Seguro]` El backend Go debe abrir cada transacción con `BEGIN` y ejecutar **`SET LOCAL app.current_user_id = '<uuid>'`** (nunca `SET` a nivel de sesión), garantizando que el contexto de aislamiento muera al `COMMIT`/`ROLLBACK` y jamás se filtre a otra petición que reutilice la conexión del pool.

### 2.5 Estrategia de Migraciones Versionadas

- **Herramienta**: `[Seguro]` `goose` o `golang-migrate` (archivos `NNNNNN_nombre.{up,down}.sql` ejecutados por el contenedor `migrator` o job de CI/CD antes del tráfico).
- **Disciplina *Expand / Contract***: `[Seguro]` Toda evolución de esquema sigue 3 pasos (`expand` columna nullable/tabla nueva -> backfill idempotente + código dual -> `contract` en release posterior).
- **Bloqueo Nivel 3**: `[Seguro]` Prohibido ejecutar `DROP TABLE`, `DROP COLUMN`, `TRUNCATE` o cambios de tipo destructivos en producción sin backup previo verificado y aprobación explícita Nivel 3.

---

## 3. Contratos de API y Endpoints de Integración

### 3.1 Convenciones REST y Errores Tipados (RFC 7807 Problem Details)

- **Prefijo**: `/api/v1` | **Formato**: `application/json; charset=utf-8` | **Fechas**: ISO 8601 UTC (`2026-12-19T16:00:00Z`) + `timezone_iana` | **Dinero**: siempre `string` + `currency_code` (`ISO 4217`).
- **Errores**: `application/problem+json` (**RFC 7807**) con `request_id` correlacionado (sin stack traces ni datos financieros):
  ```json
  {
    "type": "https://moneylive.app/problems/accounting-invariant",
    "title": "Invariante contable incumplido",
    "status": 422,
    "detail": "La suma de patas por moneda no equilibra cero.",
    "instance": "/api/v1/transfers",
    "request_id": "req_01JFZ8...",
    "code": "LEDGER_UNBALANCED",
    "errors": [{ "field": "destination_amount", "message": "Debe ser > 0" }]
  }
  ```
- **Mapa de códigos HTTP**: `400` (payload malformado), `401` (sesión ausente/expirada → dispara `PURGE_PRIVATE_CACHES` en PWA), `403` (RBAC/CSRF inválido), `404` (recurso inexistente o ajeno para evitar enumeración), `409` (`Idempotency-Key` reutilizada con payload distinto / duplicado), `422` (invariante financiero, moneda inválida, regla contable), `429` (rate limit con `Retry-After`), `500` (error interno opaco).

### 3.2 Catálogo de Endpoints y Contratos JSON-Schema Clave

| Dominio | Método y Ruta | Notas / Fase | Códigos |
| :--- | :--- | :--- | :--- |
| **Salud** | `GET /healthz`, `GET /readyz` | Liveness / Readiness DB (sin auth, sin detalles sensibles) | `200`, `503` |
| **Auth / Sesiones** | `POST /api/v1/auth/register`, `POST /login`, `POST /logout`, `GET /me` | Cookies `HttpOnly`, CSRF token, `feature_flags` en `/me` | `201`, `200`, `204`, `401`, `409`, `429` |
| **Verificación / Recovery** | `POST /api/v1/auth/verify-email`, `POST /forgot-password`, `POST /reset-password` | Tokens single-use SHA-256 (respuesta neutra anti-enumeración) | `200`, `202`, `400`, `429` |
| **MFA (opcional)** | `POST /api/v1/auth/mfa/enroll`, `POST /verify`, `DELETE /mfa` | TOTP; secreto cifrado AES-256-GCM en DB | `200`, `204`, `401`, `422` |
| **Cuentas** | `GET/POST /api/v1/accounts`, `PATCH /api/v1/accounts/{id}`, `POST /{id}/archive` | Activos/pasivos, `is_liquid`, `visibility` (`private`/`shared`) | `200`, `201`, `403`, `404`, `422` |
| **Movimientos** | `GET/POST /api/v1/transactions`, `POST /{id}/reverse`, `POST /api/v1/transfers` | `Idempotency-Key` obligatoria en `POST` | `200`, `201`, `409`, `422` |
| **Categorías / Reglas** | `GET/POST /api/v1/categories`, `GET/POST/PATCH/DELETE /api/v1/rules` | Precedencia determinista y `rule_version` | `200`, `201`, `204`, `422` |
| **Dashboard** | `GET /api/v1/dashboard?period=YYYY-MM&convert_to=optional` | `Saldo disponible` vs `Patrimonio neto` + `is_partial_month` (`RA-02`) + drill-down | `200`, `401`, `422` |
| **Exportación CSV** | `GET /api/v1/exports/transactions.csv?from=&to=&account_id=` | Streaming sanitizado contra CSV/formula injection (`=,+,-,@,\t,\r`) + `audit_events` | `200`, `401`, `429` |
| **OCR (Fase 3)** | `POST /api/v1/ocr/jobs`, `GET /ocr/jobs/{id}`, `POST /ocr/jobs/{id}/confirm`, `DELETE /ocr/jobs/{id}` | `202 Accepted`; confirmación humana obligatoria (`0%` auto) | `202`, `200`, `201`, `409`, `413`, `415` |
| **Presupuestos (Fase 3)** | `GET/POST/PATCH /api/v1/budgets` | Global o por categoría, umbral `%`, excluye `transfer_internal` | `200`, `201`, `422` |
| **Metas (Fase 3)** | `GET/POST /api/v1/goals`, `POST /api/v1/goals/{id}/contributions` | `linked_tx` o `manual_note` explícito (`Idempotency-Key`) | `200`, `201`, `409`, `422` |
| **Analítica (Fase 4)** | `GET /api/v1/analytics/projections?months=6` | Exige `>= 3` meses cerrados; separa `historical`, `assumptions`, `estimated` | `200`, `422` |
| **Familia (Fase 5)** | `POST /api/v1/family`, `POST /invitations`, `POST /invitations/accept`, `PATCH /members/{id}`, `DELETE /members/{id}` | Estrictamente 2 roles: `admin` / `member` | `200`, `201`, `204`, `403`, `409` |

#### Contratos JSON-Schema Representativos

- **1. `POST /api/v1/transfers` (Transferencia Interna Neutra, Header `Idempotency-Key: <uuid>`)**:
  ```json
  {
    "request_schema": {
      "type": "object",
      "required": ["source_account_id", "destination_account_id", "source_amount", "source_currency", "effective_at_utc", "local_timezone_iana"],
      "properties": {
        "source_account_id": { "type": "string", "format": "uuid" },
        "destination_account_id": { "type": "string", "format": "uuid" },
        "source_amount": { "type": "string", "pattern": "^[0-9]{1,15}(\\.[0-9]{1,4})?$" },
        "source_currency": { "type": "string", "pattern": "^[A-Z]{3}$" },
        "destination_amount": { "type": "string", "pattern": "^[0-9]{1,15}(\\.[0-9]{1,4})?$" },
        "destination_currency": { "type": "string", "pattern": "^[A-Z]{3}$" },
        "description": { "type": "string", "maxLength": 140 },
        "effective_at_utc": { "type": "string", "format": "date-time" },
        "local_timezone_iana": { "type": "string" }
      }
    },
    "response_201": {
      "id": "uuid",
      "type": "transfer_internal",
      "status": "posted",
      "source_amount": "500.00",
      "source_currency": "USD",
      "destination_amount": "500.00",
      "destination_currency": "USD",
      "fx_rate_applied": null,
      "impact_income_expense": "0.00",
      "impact_net_worth": "0.00",
      "effective_at_utc": "2026-12-19T16:00:00Z"
    }
  }
  ```
- **2. `GET /api/v1/dashboard` (Respuesta agrupada por `ISO 4217`, separación Liquidez vs Patrimonio)**:
  ```json
  {
    "period": "2026-12",
    "is_partial_month": true,
    "excluded_from_closed_averages": true,
    "currencies": [
      {
        "currency_code": "USD",
        "currency_scale": 2,
        "available_balance": "3240.50",
        "net_worth": "12450.00",
        "assets_total": "15200.00",
        "liabilities_total": "2750.00",
        "period_income": "2100.00",
        "period_expense": "1180.50",
        "period_transfers_neutral": "500.00",
        "available_breakdown": [
          { "account_id": "uuid", "name": "Débito", "type": "checking", "balance": "3240.50", "visibility": "private" }
        ]
      }
    ],
    "manual_fx_summary": null
  }
  ```
- **3. `POST /api/v1/ocr/jobs` (Fase 3 — `multipart/form-data`, `202 Accepted`)**:
  ```json
  {
    "response_202": {
      "job_id": "uuid",
      "ocr_status": "pending",
      "auto_confirm": false,
      "poll_after_ms": 1500
    },
    "get_job_needs_review_200": {
      "job_id": "uuid",
      "ocr_status": "needs_review",
      "preview_url": "https://<signed-short-lived-url>",
      "extracted": {
        "merchant": "Farmacia Central",
        "amount": "42.10",
        "currency_code": "USD",
        "date_iso": "2026-12-18"
      },
      "confidence": { "merchant": "0.94", "amount": "0.91", "date_iso": "0.62" },
      "uncertain_fields": ["date_iso"],
      "duplicate_candidate_id": null
    }
  }
  ```
  - **Confirmación humana (`POST /ocr/jobs/{id}/confirm`)**: requiere `account_id`, `category_id`, `amount` (string), `currency_code`, `effective_at_utc`, `duplicate_resolution` (`not_duplicate | force_save`) e `Idempotency-Key`.

### 3.3 Decisión UI Baseline (`HV-FE-001`)

- **Estándar vinculante**: `[Seguro]` En cumplimiento de **`HV-FE-001`** (`<vault>/GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md`), la interfaz React + TypeScript + Tailwind CSS (CSS-first `@theme`) se apoya en **primitivas web nativas Baseline (Widely Available)** en lugar de suites JS pesadas (sin Radix/Headless/jQuery/Material/AntD redundantes):
  - **`<dialog>` nativo** para *Quick Add*, drill-downs de *Saldo disponible / Patrimonio neto* y confirmaciones (focus trap, cierre con `Escape` y `::backdrop` nativos).
  - **Popover API (`popover="auto"`)** para ayudas pedagógicas `?` de 2 líneas y menú de acciones rápidas `+ Registrar`.
  - **CSS Anchor Positioning** para anclaje de popovers/tooltips (con fallback posicional limpio).
  - **CSS Subgrid** para alineación vertical exacta de tarjetas KPI y filas de movimientos (`tabular-nums lining-nums`).
  - **View Transitions API** (degradación progresiva y respeto estricto a `prefers-reduced-motion: reduce`) para transiciones fluidas `180–240ms`.
- **Iconografía**: `lucide-react` (*tree-shaken*). **Gráficos**: sparklines SVG nativos en Inicio + `Chart.js v4` (`react-chartjs-2`) *tree-shaken* bajo `React.lazy` únicamente en `/analitica` (Fase 4).
- **Verificación obligatoria en Doble QA (Etapa I)**: `[Seguro]` `npx modern-web-guidance@latest search "<componente>"` antes de maquetar interactividad compleja y ejecución limpia de **`npx modern-web-guidance@latest legacy-scan .`** certificada en `Implementacion/Certificado-Doble-QA.md`, manteniendo **`INP < 150ms`** y **`LCP < 2.5s`**.

### 3.4 Plan de Seguridad Zero Trust (Defensa en Profundidad)

| Capa | Control Técnico Obligatorio |
| :--- | :--- |
| **Perímetro (NO único control)** | `[Seguro]` **Cloudflare Zero Trust Access + Tunnel** protege exclusivamente consolas administrativas, métricas internas y entorno **staging**. **Nunca** reemplaza la autenticación ni el RBAC/RLS del backend Go sobre datos financieros de usuario final. |
| **Autenticación y Sesiones** | `[Seguro]` Contraseñas con **Argon2id** (memoria/iteraciones calibradas para `512 MB RAM` con semáforo de concurrencia evitando DoS por RAM); sesiones opacas aleatorias (hash SHA-256 en DB) en cookies **`HttpOnly; Secure; SameSite=Lax`** (`Strict` para acciones sensibles). Soporte `paste` / gestores (`WCAG SC 3.3.8`). |
| **CSRF y Origen** | `[Seguro]` Doble defensa en mutaciones: validación estricta de cabecera `Origin` contra allowlist + token CSRF por sesión (*double-submit / custom header `X-CSRF-Token`*). |
| **Autorización** | `[Seguro]` RBAC en backend Go (MVP: `owner_id`; Fase 5: **estrictamente `admin` y `member`**) + **PostgreSQL RLS** (`FORCE ROW LEVEL SECURITY` + `SET LOCAL app.current_user_id`). |
| **Inyección / Entradas / CSV** | `[Seguro]` SQL 100% parametrizado vía `pgx` (cero concatenación); validación estricta server-side (allowlists ISO 4217, rangos, regex decimal); exportación CSV neutraliza celdas que inicien con `=`, `+`, `-`, `@`, `\t`, `\r` prefijando `'`. |
| **Headers HTTP y CSP** | `[Seguro]` `Content-Security-Policy: default-src 'self'; connect-src 'self'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'`, `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer` en rutas autenticadas, `Cache-Control: no-store` en `/api/*`. |
| **Rate Limiting** | `[Seguro]` Por IP + `user_id` en login, register, forgot-password, CSV export y OCR upload (`429 Too Many Requests` + `Retry-After`). |
| **Secretos** | `[Seguro]` Variables de entorno cifradas / GitHub Environments / Secret stores del proveedor; cero secretos en Git, logs ni bundle frontend. Rotación trimestral o ante incidente. |
| **Comprobantes OCR (Fase 3)** | `[Seguro]` MIME allowlist (`image/jpeg`, `image/png`, `image/webp`), verificación de *magic bytes* en servidor, entrada `<= 5 MB` con **compresión obligatoria a WebP (`<= 200 KB`, máx. `1200 px`, strip de metadatos EXIF/GPS)** antes de persistir en bucket **privado** con URLs prefirmadas de corta duración (`<= 5 min`). Política híbrida **`D-03`**: `confirmed` **permanente** (`retention_expires_at IS NULL`, hasta eliminación por usuario/cuenta) con alerta de cuota al `80%` (`[Probable]` `~5,000` en Supabase Storage Free `1 GB` / `~50,000` en R2 `10 GB`); `discarded`/`failed` con **TTL automático `24 h`** y borrado efectivo. |
| **Credenciales bancarias** | `[Seguro]` **Prohibición arquitectónica absoluta** de solicitar, transmitir o almacenar usuarios, contraseñas o tokens bancarios en cualquier fase actual. |

### 3.5 Estrategia de Hosting Gratuito Verificada (Condiciones Reales 2026)

> **Advertencia de gobernanza**: `[Seguro]` **Ningún proveedor comercial garantiza un plan gratuito de forma permanente.** Las cuotas, políticas de suspensión y requisitos de tarjeta pueden cambiar sin previo aviso; la arquitectura se mantiene portable (Docker estándar, PostgreSQL estándar, S3-compatible) para migrar sin refactor si cambia un plan. La selección final de proveedor y cualquier alta con tarjeta requieren aprobación **Nivel 3**.

| Capa | Proveedor Evaluado | Límites Reales Verificados (2026) | Hibernación / Cold Start | Tarjeta | HTTPS | Decisión MVP (`$0`) |
| :--- | :--- | :--- | :--- | :---: | :---: | :--- |
| **Backend Go** | **Render Free** ([render.com](https://render.com/docs/free)) | `512 MB RAM`, `0.1 CPU`, `750 h/mes` (1 servicio 24/7), `5 GB` egress/mes, disco efímero | Duerme a los **15 min** inactivo; cold start **30–60 s** | **No** | Sí (SSL auto, hasta 2 dominios) | **Opción primaria sin tarjeta** (Go binario compila pequeño; UX ya contempla aviso *cold start*) |
| **Backend Go** | **Railway Free** ([railway.com](https://docs.railway.com/reference/pricing/free-trial)) | `$5/mes` crédito (1 proyecto, 3 servicios, `<= 1 vCPU` / `0.5 GB` RAM, `0.5 GB` vol) | Duerme a los 5–10 min sin egress; pausa al agotar crédito | **No** | Sí | **Opción B / Staging** |
| **Backend Go** | **Koyeb Free** ([koyeb.com](https://www.koyeb.com/docs/reference/pricing)) | `1` web service (`0.1 vCPU`, `512 MB RAM`, `2 GB` SSD) + BD micro (`5 h` activas) | Escala a cero tras **1 h** inactivo | **Sí** (hold temporal `$29`) | Sí | Descartada en MVP por hold `$29` |
| **Backend Go** | **Fly.io** ([fly.io](https://fly.io/docs/about/pricing/)) | Sin free tier tradicional; crédito mensual (`$5/mes`, hasta 3 VMs `256 MB`, `3 GB` vol) | Auto-stop opcional | **Sí** (sin tarjeta solo trial 2 h / 7 d) | Sí | Alternativa post-aprobación tarjeta |
| **Backend Go** | **Google Cloud Run** ([cloud.google.com](https://cloud.google.com/run/pricing)) | Always Free: `2M` req/mes, `180k` vCPU-s, `360k` GiB-s, `1 GB` egress NA | Scale-to-zero rápido (Go `< 1–2 s`) | **Sí** (`$300` trial 90 d + billing) | Sí | **Mejor migración técnica** si CEO aprueba tarjeta |
| **Frontend SPA** | **Cloudflare Pages** ([developers.cloudflare.com](https://developers.cloudflare.com/pages/platform/limits/)) | **Ancho de banda estático ilimitado**, `500` builds/mes, uso comercial **permitido** | Sin hibernación (CDN edge global) | **No** | Sí | **Recomendada (Principal)** |
| **Frontend SPA** | **Vercel Hobby** ([vercel.com](https://vercel.com/docs/plans/hobby)) | `100 GB`/mes, `1M` req; **prohibido uso comercial** (solo personal) | Sin hibernación | No | Sí | **No apta** si MoneyLive monetiza o es proyecto de negocio |
| **Frontend SPA** | **Netlify Free** ([netlify.com](https://www.netlify.com/pricing/)) | `300` créditos/mes (~`15 GB` BW o ~`20` deploys prod); comercial permitido | Pausa total al agotar créditos | No | Sí | Fallback secundario |
| **PostgreSQL** | **Neon Free** ([neon.com](https://neon.com/docs/introduction/plans)) | `1 GB`/proyecto (`20 GB` cuenta), `100 CU-hours`/mes, **6 h** restore history, PgBouncer (`10k` client conns; `~112` directas en `0.25 CU`) | Escala a cero a los **5 min**; despierta en siguiente query | **No** | Sí (TLS) | **Recomendada (Principal)** *(exige `SET LOCAL` con `-pooler`)* |
| **PostgreSQL** | **Supabase Free** ([supabase.com](https://supabase.com/pricing)) | `500 MB` DB, `1 GB` storage, `5 GB` egress, **0 backups automáticos**, máx. 2 proyectos | **Pausa total a los 7 días** de inactividad (reactivación manual) | **No** | Sí | Descartada para prod por pausa semanal y 0 backups |
| **PostgreSQL** | **Aiven Free PG** ([aiven.io](https://aiven.io/pricing)) | `1 GB` disco, `1 vCPU / 1 GB RAM` dedicado, **20 conexiones máx.**, backups auto | Apaga tras inactividad prolongada (aviso email) | **No** | Sí | Fallback viable para bajo tráfico |
| **Storage OCR (Fase 3)** | **Cloudflare R2** ([developers.cloudflare.com](https://developers.cloudflare.com/r2/pricing/)) | `10 GB`/mes, `1M` ops Clase A, `10M` ops Clase B, **`$0` egress** | Sin hibernación | **Sí** (requiere método de pago) | Sí | **Recomendada Fase 3** *(sujeta a Nivel 3 por tarjeta)* |
| **Storage OCR (Fase 3)** | **Supabase Storage** ([supabase.com](https://supabase.com/pricing)) | `1 GB` storage, `5 GB` egress/mes (+ `5 GB` cached) | Proyecto pausa tras 7 días inactivo | **No** | Sí | Alternativa Fase 3 si no se aprueba tarjeta |
| **Zero Trust** | **Cloudflare Zero Trust Free** ([cloudflare.com](https://www.cloudflare.com/plans/zero-trust-services/)) | **Hasta 50 usuarios/asientos** `$0`, hasta `1,000` Tunnels, Access + Gateway DNS, logs `24 h` | Bloquea usuario #51 (no cobra automático) | **No** | Sí | **Recomendada** para Admin/Staging |

### 3.6 Pipeline CI/CD en GitHub Actions (11 Etapas Obligatorias)

`[Seguro]` Todo PR y despliegue a producción ejecuta en secuencia estricta las **11 etapas**:

1. **Lint**: `gofmt`, `eslint`, formato CSS/Tailwind y verificación de no-`float` en paquetes monetarios.
2. **Análisis estático**: `golangci-lint`, `govulncheck`, `tsc --noEmit`, `npm audit --audit-level=high` y test de allowlist de telemetría (sin hosts de trackers).
3. **Unit tests**: invariantes `shopspring/decimal`, redondeo `HALF_EVEN`/`HALF_UP`, *largest remainder*, precedencia de categorización, sanitización CSV y reglas de `RA-01`/`RA-02`.
4. **Integration tests**: service container `postgres:17` real validando transacciones balanceadas `SUM(amount)=0`, idempotencia `409`, `FORCE RLS` (incluyendo acceso denegado entre `user_A` y `user_B`) y `SET LOCAL`.
5. **Build**: binario estático Go (imagen Docker distroless/alpine sin shell) + build estático Vite (`dist/`) verificando presupuesto de bundle.
6. **Validación de migraciones**: aplica todas las migraciones `up`, verifica esquema, ejecuta `down` y vuelve a aplicar `up` sobre BD limpia (cero error).
7. **Deploy staging**: despliegue automático a entorno staging protegido por **Cloudflare Zero Trust Access**.
8. **Pruebas E2E**: Playwright sobre staging (onboarding `<= 3` pasos, creación cuenta/movimiento/transferencia neutra, Modo Discreto `CLS = 0`, exportación CSV y `npx modern-web-guidance@latest legacy-scan .`).
9. **Aprobación administrativa (Nivel 3)**: GitHub Environment `production` con *Required reviewers* (CEO/Dueño) bloqueando el avance hasta firma manual.
10. **Deploy producción**: publicación frontend en Cloudflare Pages + contenedor Go en Render (o Cloud Run) + migraciones *expand* seguras.
11. **Health checks**: verificación automatizada de `GET /healthz`, `GET /readyz`, cabeceras CSP/HSTS y prueba sintética sin PII; fallo dispara rollback inmediato.

- **Rollback de aplicación**: `[Seguro]` Re-apuntar Cloudflare Pages al despliegue previo inmutable y hacer rollback de imagen/deploy en el host Go (las migraciones *expand/contract* garantizan compatibilidad N-1).
- **Backup y recuperación de BD (`$0` free tier — `D-03`)**: `[Probable]` Como Neon Free solo incluye `6 h` de restore history, un workflow programado en GitHub Actions ejecutará `pg_dump --format=custom` diario **rotativo de `30 días`** en **artifacts privados de GitHub Actions** (por límite de plataforma Free `~500 MB` / techo `90 d`; no pueden mantenerse permanentes ahí — o bucket R2 privado cuando sea aprobado), protegido con **cifrado asimétrico `age`** (solo la **llave pública** vive en **GitHub Secrets** para cifrar en CI; la **llave privada** se conserva **permanentemente offline** bajo custodia exclusiva del dueño), con prueba trimestral de restauración local.
  - **RPO estimado (free tier)**: `<= 6 h` (ventana Neon) / `<= 24 h` (backup externo cifrado).
  - **RTO estimado (free tier)**: `30–60 min` (aprovisionar nueva instancia PG + restaurar dump + redeploy).

---

## 4. Especificación Server-Side CAPI (Meta / Google) con Algoritmo SHA-256 para PII

### 4.1 Declaración Vinculante de Fase 1 / MVP

- **Estado**: `[Seguro]` **DESACTIVADO (`NO-GO` total en la aplicación autenticada).**
- En Fase 1 / MVP (`$0.00 USD` en pauta y privacidad financiera verificable), **NO se transmiten** eventos financieros, importes, saldos, comercios, categorías, metadatos OCR ni PII de usuarios autenticados hacia **Meta CAPI**, **Google Ads**, **GA4**, ni ningún píxel/SDK publicitario de terceros.
- La política **`CSP connect-src 'self'`** bloquea en navegador cualquier salida no autorizada y un test automático en CI valida la ausencia de dominios de tracking en el código fuente y bundle final.

### 4.2 Telemetría First-Party Permitida (Allowlist Anónima)

- `[Seguro]` Solo se permiten eventos operativos agregados en backend Go bajo allowlist estricta: `onboarding_step_completed`, `first_account_created`, `first_tx_created`, `transfer_completed`, `csv_exported`, `ocr_review_confirmed` (Fase 3), `api_error_code`, `web_vital_bucket` (`INP`, `LCP`).
- **Prohibiciones absolutas en logs/telemetría**: importes, saldos, nombres de cuenta, descripciones, comercios, `email`, `ip` completa, `user_id` directo en métricas agregadas.
- **K-anonimato**: `[Seguro]` Todo reporte analítico agregado exige **`k >= 10`** usuarios distintos por segmento antes de exponerse.

### 4.3 Estándar Reservado (Solo si CEO Aprueba Pauta Nivel 3 en el Futuro)

Si en una etapa posterior la CEO aprueba explícitamente campañas pagadas (**Gobernanza Nivel 3**), el tracking server-side quedará **aislado en un dominio/landing pública independiente** (p. ej. `www.`), **sin compartir cookies de sesión ni acceso a datos de la app autenticada (`app.`)**:

1. **Normalización obligatoria previa al hash**: `trim` de espacios extremos + conversión a minúsculas (`lowercase`); para teléfono, solo dígitos en formato E.164 sin `+`, espacios ni guiones.
2. **Hashing irreversible**: digest **SHA-256** hexadecimal en minúsculas aplicado en backend antes de emitir la petición HTTPS hacia Meta Conversions API o Google Enhanced Conversions.
3. **Deduplicación**: envío de `event_id` (UUID v4) idéntico entre el evento de adquisición y el callback server-side dentro de ventana de `48 h` (limitado estrictamente a eventos de landing pública como `Lead` o `CompleteRegistration` con consentimiento explícito, **nunca** eventos financieros internos).

---

## 5. Mapeo de Eventos y Webhooks hacia CRM (HubSpot / Klaviyo)

### 5.1 Declaración Vinculante de Fase 1 / MVP

- **Estado**: `[Seguro]` **SIN integración externa hacia HubSpot, Klaviyo u otro CRM en Fase 1 / MVP.**
- Cero webhooks salientes con datos de usuarios o movimientos financieros hacia terceros en MVP. La retención inicial se resuelve *in-product* mediante resumen semanal/mensual mínimo (`[[Perfil-Cliente]]` §2.4).

### 5.2 Eventos de Dominio Internos Preparados (Desacoplados)

`[Seguro]` El backend Go emite estos eventos internos únicamente hacia un despachador en memoria/tabla interna (`outbox` opcional en Fase 2+) para habilitar **correo transaccional propio** (p. ej. verificación de cuenta, recuperación de acceso o invitación familiar) **solo cuando la CEO apruebe un proveedor de correo transaccional Nivel 3**, garantizando **cero salida de datos financieros**:

| Evento Interno | Trigger | Payload Mínimo Permitido (SIN importes ni saldos) | Uso Futuro (Requiere Nivel 3) |
| :--- | :--- | :--- | :--- |
| `user.registered` | Alta de cuenta propia | `event_id`, `user_id_hash`, `occurred_at_utc`, `locale` | Email bienvenida / activación |
| `email.verification_requested` | Registro / reenvío | `event_id`, `email` (solo proveedor SMTP/transaccional), `verify_url` | Verificación de correo |
| `password.reset_requested` | Recuperación solicitada | `event_id`, `email` (solo proveedor SMTP/transaccional), `reset_url` | Restablecimiento seguro |
| `budget.threshold_reached` | Cruce umbral `80%` / `100%` (Fase 3) | `event_id`, `user_id_hash`, `threshold_pct` (`80`\|`100`), `period_month` | Notificación *"Cerca del límite"* sin revelar monto en email |
| `family.invitation_sent` | Invitación en espacio familiar (Fase 5) | `event_id`, `family_group_id`, `role` (`admin`\|`member`), `invite_url` | Invitación a segundo usuario |

### 5.3 Decisiones Pendientes para Firma de Gobernanza Nivel 3 en Etapa P

1. **Stack free-tier definitivo de producción**: confirmar combinación sin tarjeta (**Cloudflare Pages + Render Free + Neon Free**) vs. habilitar tarjeta para **Google Cloud Run** y **Cloudflare R2** (Fase 3).
2. **Proveedor futuro de correo transaccional** (para `email_verify` / `password_reset` real antes de apertura pública): validar cuota gratuita (`$0`) y aprobación Nivel 3.
3. ~~**Política de retención legal/privacidad:**~~ **✅ RESUELTA — `D-03` (2026-12-19):** `[Seguro]` OCR Fase 3 `confirmed` permanente (`WebP <= 200 KB`, máx. `1200 px`, strip EXIF/GPS, alerta `80%`) / `discarded` y `failed` TTL `24 h`; `audit_events` permanente con archivado frío cifrado (`JSONL.zst`) al superar `200 MB` (`20%`); backups `pg_dump` `30 d` rotativos en GitHub Actions Artifacts con cifrado asimétrico `age` (llave pública en GitHub Secrets; **el dueño debe generar y resguardar offline su par de llaves `age` al iniciar Fase 2/6**).
4. **Inicio de escritura de código en `<workspace>`** y creación de repositorio/CI en GitHub.
5. **Confirmación de `estado_adr`**: paso de `"propuesto"` a `"aprobado"` por el dueño antes de arrancar Etapa I.

---

ADR listo para aprobación del dueño.
