---
proyecto: juegocontrol.com
etapa: R - Revelación
tipo: Auditoria-Tecnica
fecha: 2026-12-14
fecha_inicial: 2026-11-04
madurez_tecnica:
  stack_arquitectura: AMBAR
  ux_usabilidad: AMBAR
  calidad_seguridad: ROJO
  rendimiento_escalabilidad: AMBAR
tags:
  - juegocontrol.com
  - respira
  - revelacion
  - auditoria-tecnica
  - seguridad
  - rbac
  - multi-juego
---

# Auditoría Técnica e Infraestructura: juegocontrol.com (JuegoControl)

Referencia de proyecto: [[juegocontrol.com]] · [[Historial-Decisiones]] · [[Perfil-Cliente]]

## 1. Diagnóstico Ejecutivo de Arquitectura y Seguridad

`[Seguro]` El sistema `juegocontrol.com` (**JuegoControl**) presenta una base funcional desacoplada SPA (React 19 + TypeScript + Vite) + REST API (FastAPI + SQLAlchemy 2.0 Asyncio), pero **no es apto para despliegue productivo multiusuario** en su estado actual. La auditoría de código sobre `d:\GeboArt.Dev\juegocontrol.com` confirma brechas críticas bloqueantes en **seguridad y control de acceso** (endpoints administrativos y de configuración expuestos sin autenticación ni RBAC, `JWT_SECRET` hardcodeado con fallback público, `paypal_mock_mode=True` por defecto con disparador de webhooks sin auth, ausencia de rate limiting, headers HTTP y lockout de login, migraciones SQLite destructivas con `DROP TABLE IF EXISTS`, y bypass de cuotas desde el frontend), además de la ausencia total de un **Panel Administrativo** y de capacidades de **cuenta, seguridad visible y contexto multijuego** en la interfaz del cliente.

`[Seguro]` Adicionalmente persisten incumplimientos normativos y de gobernanza frente a decisiones vigentes: exposición de nomenclaturas criptográficas crudas en endpoint público y modal legal (`DEC-20261104-05`), referencias residuales a la marca anterior `"Lotto Analyzer"` (`DEC-20261104-01`), y desalineación entre el precio comercial aprobado (`$3.99 USD/mes`, `DEC-20261104-02`) y los planes sembrados en base de datos (`$9.99` / `$19.99 USD/mes`).

### Semáforos de Madurez Técnica (Etapa R — Actualización 2026-12-14)

| Eje de Evaluación | Nivel | Calificación | Justificación Principal |
|---|---|---|---|
| **1. Stack y Arquitectura** | 🟡 **ÁMBAR** | Acoplamiento y deuda estructural | FastAPI + React 19 modernos; DDL fijo a Power Lotto (`n1..n6`, `p1..p2`), SQLite sin Alembic y ausencia de separación de dominio admin vs cliente. |
| **2. UX y Usabilidad** | 🟡 **ÁMBAR** | Estética sólida / Brechas de App Shell | Diseño Bento *Obsidian Luxe* y WCAG 2.1 AA sólidos, pero sin router URL, sin vista de Perfil/Cambio de contraseña, `SettingsDrawer` técnico expuesto a clientes, tier Pro simulado en `localStorage` y cero selector multijuego. |
| **3. Calidad y Seguridad** | 🔴 **ROJO** | Bloqueante para producción | Endpoints `/sync/*`, `/config`, `/backtest/prizes` y `/payments/paypal/mock-trigger` sin auth ni RBAC; `JWT_SECRET` por defecto en código; sin rate limiting, sin headers HTTP de seguridad ni lockout; `DROP TABLE` destructivos en `database.py`; incumplimientos residuales de `DEC-20261104-05` y `DEC-20261104-01`. |
| **4. Rendimiento y Escalabilidad** | 🟡 **ÁMBAR** | Cuello de botella inminente | SQLite WAL bloquea en escrituras concurrentes; ingesta acoplada a Loteka; sin caché Redis para analítica/backtesting de >15 juegos. |

---

## 2. Radiografía del Stack Tecnológico Verificado

### Backend y Capa de API
- **Framework**: FastAPI (`>=0.110.0`) sobre Uvicorn (`uvicorn[standard]>=0.28.0`) (`backend/requirements.txt:1-2`) `[Seguro]`.
- **Motor Asíncrono / ORM**: SQLAlchemy 2.0 Asyncio (`sqlite+aiosqlite>=0.20.0`) con Greenlet (`>=3.0.0`) (`backend/requirements.txt:3-5`) `[Seguro]`.
- **Validación y Configuración**: Pydantic v2 (`>=2.6.4`) y Pydantic Settings (`>=2.2.1`) (`backend/requirements.txt:8-9`) `[Seguro]`.
- **Cálculo Numérico**: NumPy (`>=1.26.0`) (`backend/requirements.txt:7`) `[Seguro]`.
- **Seguridad y Criptografía**: PyJWT (`>=2.8.0`) HS256 (7 días expiración) y PBKDF2-HMAC-SHA256 con 100,000 iteraciones y sal de 16 bytes (`backend/app/services/auth_service.py:39-85`) `[Seguro]`.
- **Testing Backend**: Pytest (`>=8.1.1`) y Pytest-Asyncio (`>=0.23.6`), con suite en `backend/tests/test_api.py` (`173` líneas) que no cubre pruebas de seguridad, RBAC ni lockout `[Seguro]`.
- **Ausencias detectadas en `requirements.txt`**: Sin `alembic`, sin `slowapi` (rate limiting), sin `redis`, sin `asyncpg`/`psycopg` `[Seguro]`.

### Frontend y Experiencia de Usuario
- **Framework & Tooling**: React `19.0.0`, TypeScript `~5.7.2`, Vite `^6.0.7` (`frontend/package.json:17-29`) `[Seguro]`.
- **Estilos y UI**: Tailwind CSS `^3.4.17`, `clsx` (`^2.1.1`), `tailwind-merge` (`^2.6.0`) (`frontend/package.json:13,19,27`) `[Seguro]`.
- **Visualización de Datos**: Apache ECharts `^5.5.1` + `echarts-for-react` `^3.0.2` (`frontend/package.json:14-15`) `[Seguro]`.
- **Iconografía**: `lucide-react` `^0.475.0` (`frontend/package.json:16`) `[Seguro]`.
- **Enrutamiento**: Ausencia de librería de router (`react-router-dom` no está en `frontend/package.json`); la navegación opera por estado local `activeTab` en `frontend/src/App.tsx:89` `[Seguro]`.
- **Testing Frontend**: Runner `esbuild` en Node (`frontend/scripts/run-tests.mjs`) ejecutando únicamente `SmartPlatform.test.tsx` (`frontend/scripts/run-tests.mjs:7-14`) `[Seguro]`.

### Base de Datos y Persistencia
- **Motor Actual**: SQLite 3 vía `aiosqlite` (`backend/lotto.db`) con pragmas `WAL`, `NORMAL`, `foreign_keys=ON`, `temp_store=MEMORY` (`backend/app/database.py:21-35`) `[Seguro]`.
- **Modelos Relacionales Implementados (`backend/app/models.py`)**: `Draw` (`22-73`), `SyncConfig` (`75-82`), `SyncLog` (`85-99`), `User` (`102-191`), `UserTicket` (`193-264`), `UserBudget` (`266-289`), `UserNotificationPreference` (`292-315`), `NotificationLog` (`318-337`), `Plan` (`340-422`), `Subscription` (`424-476`), `PaymentTransaction` (`478-506`) `[Seguro]`.

---

## 3. Auditoría Detallada de Brechas en Tres Frentes

### Frente 1: Seguridad Actual (Severidad Crítica / Bloqueante)

| Hallazgo | Evidencia Exacta (`archivo:línea`) | Severidad | Certeza | Impacto / Vector de Ataque |
|---|---|---|---|---|
| **1.1 Ausencia de RBAC y endpoints administrativos expuestos sin autenticación** | `backend/app/models.py:102-113` (sin campo `role`/`is_admin`); `backend/app/routers/sync.py:19-72`; `backend/app/routers/config.py:24-111`; `backend/app/routers/backtest.py:47-61`; `backend/app/routers/payments.py:38-44` | **CRÍTICA** | `[Seguro]` | Cualquier usuario anónimo en Internet puede leer `security_nonce` (`GET /api/v1/config`), modificar `api_endpoint` (`PUT /api/v1/config`, habilitando SSRF vía `POST /api/v1/config/test-connection`), disparar ingestas masivas (`POST /api/v1/sync/range`), alterar premios oficiales (`PUT /api/v1/backtest/prizes`) o activar suscripciones gratis (`POST /api/v1/payments/paypal/mock-trigger`). |
| **1.2 Secretos y modo Mock por defecto en código** | `backend/app/config.py:42` (`jwt_secret_key` fallback conocido), `29` (`default_security_nonce`), `48-52` (`paypal_mock_mode: bool = True` y credenciales mock); `frontend/src/components/auth/AuthModalDrawer.tsx:161-162` (`DemoQuant2026`) | **CRÍTICA** | `[Seguro]` | Un atacante puede forjar tokens JWT válidos de cualquier `user.id` usando la clave pública del repositorio si `.env` no la sobrescribe. Con `paypal_mock_mode=True` por defecto, el checkout y los webhooks aceptan activaciones simuladas sin pago real (`paypal_service.py:181-182`). |
| **1.3 Migraciones SQLite destructivas en caliente (`DROP TABLE`)** | `backend/app/database.py:55-88` (`_migrate_sqlite_schema_if_needed`) | **CRÍTICA** | `[Seguro]` | Ejecuta `DROP TABLE IF EXISTS` sobre `user_tickets` (`L62`), `payment_transactions`/`subscriptions`/`plans` (`L67-69`), `user_budgets` (`L74`), `user_notification_preferences` (`L79`) y `notification_logs` (`L84`), silenciando errores con `except Exception: pass` (`L87-88`). Pérdida total de datos financieros/boletos ante cambios de DDL. |
| **1.4 Bypass de cuotas y suscripción falsa en cliente** | `frontend/src/services/api.ts:198-232, 259-266`; `backend/app/quotas.py:109,133,159,192`; `frontend/src/components/monetization/PricingPlansModal.tsx:15-39, 70-85` | **ALTA** | `[Seguro]` | `api.ts` omite `getAuthHeaders()` en `getTrendProjection`, `generateRecommendations`, `generateWheel` y `runBacktest`, por lo que `get_optional_user` recibe `None` y omite cuotas. Además, `PricingPlansModal` guarda el plan `PRO` en `localStorage` (`lotto_subscription_tier_v1`) sin consumir `/api/v1/subscriptions/checkout-paypal`. |
| **1.5 Ausencia total de Rate Limiting** | `backend/requirements.txt:1-12`; `backend/app/main.py:39-78`; `backend/app/routers/auth.py:29-58` | **ALTA** | `[Seguro]` | `/api/v1/auth/login`, `/register`, `/sync/range` y `/backtest/run` carecen de throttling por IP/cuenta, permitiendo ataques de fuerza bruta, enumeración/spam de cuentas y agotamiento de CPU. |
| **1.6 Ausencia de Lockout de Login y ciclo de vida de sesión** | `backend/app/models.py:102-113`; `backend/app/services/auth_service.py:171-184`; `backend/app/routers/auth.py:14-66` | **ALTA** | `[Seguro]` | No existen contadores de intentos fallidos (`failed_login_attempts`), bloqueo temporal (`locked_until`), revocación de JWT (`token_version`), refresh tokens, ni endpoint para cambio de contraseña. En frontend, el token vive en `localStorage` (`api.ts:70,76`) y el checkbox `rememberMe` (`AuthModalDrawer.tsx:43,513-525`) no tiene efecto real. |
| **1.7 Ausencia de Headers HTTP de Seguridad** | `backend/app/main.py:39-63`; `frontend/index.html:1-30` | **ALTA** | `[Seguro]` | No se emiten `Content-Security-Policy` (CSP), `Strict-Transport-Security` (HSTS), `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy` ni `Permissions-Policy`. Combinado con JWT en `localStorage`, cualquier XSS compromete sesiones. |
| **1.8 CORS restringido a localhost y wildcard de métodos/headers** | `backend/app/config.py:32-37`; `backend/app/main.py:56-62` | **MEDIA-ALTA** | `[Seguro]` | `cors_origins` solo permite `localhost`/`127.0.0.1`, bloqueando `https://juegocontrol.com` en producción, mientras `allow_methods=["*"]` y `allow_headers=["*"]` con `allow_credentials=True` son innecesariamente amplios. |
| **1.9 Exposición de errores/excepciones internas y pseudo-auth demo** | `backend/app/routers/config.py:110`; `backend/app/main.py:47-52`; `frontend/src/App.tsx:62-64`; `frontend/src/components/auth/AuthModalDrawer.tsx:181-192` | **MEDIA** | `[Seguro]` | `config.py:110` retorna `str(exc)` al cliente; `main.py` carece de handler global 500 sanitizado; `ErrorBoundary` muestra `error.message` crudo; `AuthModalDrawer` permite entrar al workspace protegido con `fallbackDemoUser` sin JWT si falla el backend. |
| **1.10 Incumplimiento de `DEC-20261104-05` y `DEC-20261104-01`** | `backend/app/routers/public.py:62`; `backend/app/schemas.py:1214`; `frontend/src/components/legal/LegalTermsModal.tsx:245,255`; `Header.tsx:94`; `LegalComplianceFooter.tsx:34,144`; `frontend/index.html:24`; `frontend/package.json:2`; `paypal_service.py:102`; `config.py:12` | **ALTA (Gobernanza)** | `[Seguro]` | `public.py:62`, `schemas.py:1214` y `LegalTermsModal.tsx:245,255` exponen siglas criptográficas prohibidas (`PBKDF2-HMAC-SHA256`, `Zero-IDOR`) en UI/API pública violando `DEC-20261104-05`. Múltiples vistas y metadatos mantienen el nombre legado `"Lotto Analyzer"` violando `DEC-20261104-01` (debe ser `"JuegoControl"` / `juegocontrol.com`). |

---

### Frente 2: Panel Administrativo Faltante (0% Implementado)

`[Seguro]` No existe ningún router `/api/v1/admin/*`, ninguna vista `/admin` en `frontend/src/views/`, ni separación de privilegios en el sistema actual. Las brechas exactas son:

1. **Gestión de Usuarios y Cuentas**:
   - `[Seguro]` No hay listado paginado, búsqueda por correo/alias, visualización de actividad, suspensión (`is_active`), desbloqueo manual por lockout ni soporte de derechos ARCO (exportación/eliminación bajo Ley No. 172-13, `DEC-20261104-03`).
2. **Roles y Control de Acceso (RBAC)**:
   - `[Seguro]` Carece de matriz de roles (`USER`, `ADMIN`, `SUPERADMIN` / `OPERATOR`) en `User`, sin guardas `require_role` en backend (`backend/app/security.py:1-45`) ni rutas protegidas en frontend.
3. **Gestión de Sorteos y Sincronización (`SyncLog` y `Draw`)**:
   - `[Seguro]` Aunque `SyncLog` existe en DDL (`backend/app/models.py:85-99`), ninguna ruta ni pantalla expone los registros de `sync_logs` para diagnosticar fallos HTTP/nonces de proveedores.
   - `[Seguro]` No existe CRUD administrativo para carga/corrección manual de sorteos oficiales (`Draw`) ante caídas de scrapers ni disparo protegido de sincronización. La configuración de scraping (`SettingsDrawer.tsx:12-345`) está mezclada dentro del App Shell del cliente (`Header.tsx:186-193`).
4. **Gestión de Suscripciones, Planes y Pagos**:
   - `[Seguro]` Faltan endpoints y vistas de consola para inspeccionar `Subscription` y `PaymentTransaction` globales, conciliar webhooks de PayPal, gestionar cancelaciones/reembolsos o activar cortesías, y administrar planes sin hardcodeo.
   - `[Seguro]` **Brecha de coherencia comercial**: `DEFAULT_PLANS` (`backend/app/models.py:509-590`) define `PRO` en `$9.99/mes` y `PREMIUM` en `$19.99/mes`, contradiciendo `DEC-20261104-02` y la UI comercial (`CommercialPricingSection.tsx:167`, `PricingPlansModal.tsx:288`) que fijan Analista Pro en `$3.99 USD/mes`.
5. **Bitácora de Auditoría Administrativa (`AdminAuditLog`)**:
   - `[Seguro]` No existe tabla ni registro inmutable de acciones administrativas (quién, qué, cuándo, IP, valor anterior/nuevo) sobre cambios de usuarios, planes, premios o sorteos.
6. **Catálogo y Orquestación Multi-Juego**:
   - `[Seguro]` No existe consola ni endpoints para administrar el catálogo de **15+ juegos** (`DEC-20261104-04`), configurar parámetros matriciales (`K`, `N`, `K_add`, `N_add`, reposición, orden, zona horaria, cron de sorteos), activar/desactivar juegos por fase ni monitorear estrategias de ingesta por consorcio.

---

### Frente 3: Interfaz del Usuario Cliente (Brechas UX y Funcionales)

1. **Navegación y App Shell (`frontend/src/App.tsx`, `Header.tsx`, `Navigation.tsx`)**:
   - `[Seguro]` Ausencia de enrutamiento URL (`activeTab` en `App.tsx:89`): impide deep-linking (`/app/jugadas`, `/app/analitica`, `/admin`), compartir enlaces y usar navegación nativa del navegador.
   - `[Seguro]` Exposición de controles administrativos al cliente final: `Header.tsx:165-193` muestra el botón `Settings` (`SettingsDrawer.tsx`, con `security_nonce` de Loteka e ingesta masiva) y disparo manual de sync a cualquier apostador autenticado.
   - `[Seguro]` Inconsistencia de branding en App Shell (`Header.tsx:94,101` muestra `"LOTTOANALYZER PRO"` y `"Terminal Cuantitativa Power Lotto 6+2"`; `frontend/index.html:24` muestra `"Lotto Analyzer | Power Lotto Analytics"`).
2. **Gestión de Perfil, Cambio de Contraseña y Suscripción Real**:
   - `[Seguro]` El menú de usuario (`Header.tsx:214-256`) carece de acceso a **Mi Perfil / Configuración de Cuenta**. El cliente no puede editar su `display_name`, cambiar su contraseña, visualizar su consumo real de cuotas (`/api/v1/subscriptions/current`) ni ver su historial de pagos reales (`/api/v1/subscriptions/transactions`).
   - `[Seguro]` `PricingPlansModal.tsx:70-85` simula el cambio de plan en `localStorage` en lugar de integrarse con PayPal/API backend.
3. **Visibilidad de Seguridad de Cuenta (cumpliendo `DEC-20261104-05`)**:
   - `[Seguro]` El usuario no cuenta con un panel de **"Seguridad y Privacidad de mi Cuenta"** que muestre último acceso, estado de protección de sesión, opción de cerrar sesión en otros dispositivos y ejercicio de derechos de privacidad Ley No. 172-13 (descarga/eliminación de datos), todo redactado en lenguaje humano *Quiet Luxury* sin tecnicismos criptográficos prohibidos.
4. **Contexto Multi-Juego (Power Lotto Activo + Roadmap 15+ Juegos)**:
   - `[Seguro]` Todas las vistas (`DashboardView.tsx`, `HistoryView.tsx`, `AnalyticsView.tsx`, `GeneratorView.tsx`, `BacktestingView.tsx`, `MyTicketsView.tsx`, `LiveStatisticalTicker.tsx`) operan rígidamente sobre Power Lotto 6+2.
   - `[Seguro]` Falta un **Selector Global de Juego** en el App Shell y un **Directorio / Roadmap Multi-Lotería** que muestre Power Lotto como activo (`Flagship MVP`) y permita explorar el catálogo de 15+ juegos planificados (Leidsa, Lotería Nacional, Loteka, Lotería Real, NY/FL, Powerball, Mega Millions) con etiquetas de disponibilidad y soporte futuro de billetera/presupuesto unificado por juego en `MyTicketsView`.

---

## 4. Cuellos de Botella Técnicos de Infraestructura (Persistentes de Línea Base)

1. **Acoplamiento de DDL a Monojuego**: `draws` (`models.py:22-73`) y `user_tickets` (`models.py:193-264`) usan columnas fijas `n1..n6` y `p1..p2` con `CheckConstraint` de rango `1..38` y `1..12`, bloqueando juegos de 3 bolos con reposición (Quiniela/Palé) o formatos 5/69 (`Powerball`) `[Seguro]`.
2. **Motor Algorítmico Hardcodeado**: Constantes `38`, `6`, `117.0` y `22.0` embebidas en `AnalyticsService`, `GeneratorService` y `draws.py:227-231` `[Seguro]`.
3. **Concurrencia SQLite**: Bloqueos de escritura a nivel de archivo en `lotto.db` ante concurrencia de usuarios, sync en background y webhooks (`sqlite3.OperationalError: database is locked`) `[Probable]`.
4. **Ingesta Monolítica**: `SyncService` y `LotekaExtractor` acoplados a Loteka sin patrón `Strategy` por consorcio `[Seguro]`.
5. **Falta de Caché en Memoria (Redis)**: Necesaria para cálculos de Gauss, timeline, backtesting y rate limiting distribuido al escalar a >15 juegos `[Probable]`.

---

## 5. Arquitectura Objetivo y Recomendaciones Concretas para Etapa S (Sistema)

La Etapa S (`Sistema/ADR-Hibrido.md`) debe formalizar un plan de remediación por prioridad ejecutiva antes de cualquier despliegue público:

### Prioridad P0 — Blindaje de Seguridad y Gobernanza (Bloqueante Pre-Producción)
1. **RBAC y Protección de Endpoints**:
   - Agregar `role` (`USER`, `ADMIN`, `SUPERADMIN`), `failed_login_attempts`, `locked_until`, `token_version` y `last_login_at` al modelo `User`.
   - Implementar dependencias `require_admin` / `require_roles` en `backend/app/security.py` y proteger `/api/v1/sync/*`, `/api/v1/config*`, `/api/v1/backtest/prizes` (`PUT`) y futuros endpoints `/api/v1/admin/*`.
   - Deshabilitar `/api/v1/payments/paypal/mock-trigger` salvo `DEBUG=True` + entorno `local`/`test` + rol `SUPERADMIN`.
   - Validar URLs en `api_endpoint` contra allowlist SSRF antes de ejecutar llamadas HTTP salientes.
2. **Gestión Estricta de Secretos y Sesiones**:
   - Eliminar el fallback de `jwt_secret_key` en `config.py` (fallar al arrancar si no existe en entorno y `debug=False`) y fijar `paypal_mock_mode: bool = False` por defecto fuera de desarrollo.
   - Migrar la sesión hacia cookies `HttpOnly; Secure; SameSite=Lax` (o token de acceso corto + refresh rotatorio con `token_version`), eliminando `fallbackDemoUser` (`AuthModalDrawer.tsx:181-192`) y credenciales demo en el bundle frontend.
   - Corregir `frontend/src/services/api.ts` para enviar `getAuthHeaders()` en **todas** las rutas protegidas/cuotificadas (`getTrendProjection`, `generateRecommendations`, `generateWheel`, `runBacktest`) y conectar `PricingPlansModal` con `/api/v1/subscriptions/*`.
3. **Middleware de Seguridad HTTP, CORS y Rate Limiting**:
   - Agregar middleware de headers (`CSP`, `HSTS`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`).
   - Parametrizar `CORS_ORIGINS` por `.env` admitiendo `https://juegocontrol.com` y restringiendo métodos/headers explícitos.
   - Integrar rate limiting (`slowapi` + Redis/memoria) en `/auth/login`, `/auth/register`, `/sync/*` y `/backtest/run`, más lockout de cuenta (ej. 5 fallos ➔ bloqueo progresivo 15 min).
   - Agregar manejador global de excepciones 500 con `correlation_id` (sin `str(exc)` en respuestas HTTP) y sanitizar `ErrorBoundary` en frontend.
4. **Erradicación de `DROP TABLE` y Adopción de Alembic + PostgreSQL**:
   - Eliminar `_migrate_sqlite_schema_if_needed` (`database.py:55-88`) y configurar Alembic async + migración hacia PostgreSQL.
5. **Saneamiento de Marca (`DEC-20261104-01`) y Copy (`DEC-20261104-05`)**:
   - Purgar `"PBKDF2-HMAC-SHA256"` y `"Zero-IDOR"` de `public.py:62`, `schemas.py:1214` y `LegalTermsModal.tsx:245,255`.
   - Reemplazar `"Lotto Analyzer"` por `"JuegoControl"` (`juegocontrol.com`) en `index.html`, `package.json`, `Header.tsx`, `LegalComplianceFooter.tsx`, `LegalTermsModal.tsx`, `PricingPlansModal.tsx`, `config.py` y `paypal_service.py`.

### Prioridad P1 — Panel Administrativo y Modelo Multi-Juego
6. **Módulo `/api/v1/admin/*` y Consola Admin (`/admin`)**:
   - Gestión de usuarios (búsqueda, rol, activación/suspensión, desbloqueo).
   - Monitor de `SyncLog`, CRUD de sorteos (`Draw`) y gestión de conectores/nonces (moviendo `SettingsDrawer` fuera del workspace cliente hacia `/admin/sync`).
   - Consola de suscripciones, transacciones y conciliación de precios (`$3.99 USD/mes` alineado con `DEC-20261104-02`).
   - Tabla inmutable `AdminAuditLog` para trazabilidad de cada mutación administrativa.
   - Catálogo de juegos (`Game`, `GameConfig`, `LotteryMatrixConfig`) y motor de ingesta modular (*Strategy Pattern*).

### Prioridad P2 — App Shell Cliente, Perfil/Seguridad y Contexto Multi-Juego
7. **Evolución del Workspace Cliente**:
   - `[Grounding Memoria - HV-FE-001]`: En el ADR de Etapa S, la refactorización del App Shell, modales de Perfil/Seguridad y popovers del Selector Multi-Juego debe priorizar primitivas web **Baseline (Widely Available)** (`<dialog>`, Popover API, CSS Anchor Positioning, View Transitions) sobre librerías UI JS pesadas, manteniendo `lucide-react` y ECharts ya aprobados.
   - Incorporar enrutamiento URL real (`/`, `/app/*`, `/admin/*`), vista de **Mi Perfil & Seguridad** (edición de alias, cambio de contraseña, cierre de sesiones, estado de suscripción real, descarga/eliminación de cuenta Ley 172-13) y **Selector Global Multi-Juego** con Power Lotto activo y roadmap visible de 15+ loterías (`DEC-20261104-04`).
