---
tags: [tabulatum-system, arquitectura, diseno-sistema, rust, axum, tokio]
tipo: arquitectura
proyecto: tabulatum-system
estado: vigente
version: 1.0.0
fecha: 2026-11-28
actualizado: 2026-11-28
referencia: "[[tabulatum-system]]"
adr_relacionado: "[[GeboArt.Dev/Proyectos/tabulatum-system/ADR/ADR 001 - Blindaje-Seguridad-y-Sesiones|ADR 001 - Blindaje de Seguridad, RBAC y Sesiones]]"
spec_relacionada: "[[GeboArt.Dev/Proyectos/tabulatum-system/Specs/Spec - Mejoras-del-Sistema|Spec - Mejoras del Sistema]]"
---

# Documento Maestro de Arquitectura y Diseño del Sistema: Tabulatum System

- **Proyecto**: [[tabulatum-system]]
- **Dominio**: Backend de Servicios Centrales, Identidad Unificada, Control de Acceso (RBAC), Telemetría de Alto Rendimiento
- **Ecosistema**: GeboArt.Dev / TÊTE 360
- **Versión de Arquitectura**: 1.0.0
- **Lenguaje / Runtime**: Rust 1.75+ (Edición 2021) / Tokio 1.36 / Axum 0.7

---

## 1. Diagnóstico y Calibración Epistémica de la Arquitectura

- `[Seguro]`: Tabulatum System opera sobre una arquitectura monolítica modular construida en Rust compilado a código nativo, lo que elimina pausas por recolección de basura (Garbage Collector) y proporciona tiempos de respuesta deterministas (p99 < 5ms en endpoints no bloqueantes).
- `[Seguro]`: La separación entre la recepción de eventos HTTP y su persistencia en PostgreSQL se encuentra completamente desacoplada mediante canales concurrentes `tokio::sync::mpsc` con una capacidad acotada en memoria de 10,000 elementos, aislando a los clientes de las latencias de I/O de base de datos.
- `[Seguro]`: La seguridad en los endpoints administrativos (`/api/v1/admin/*`) implementa una compuerta estricta de doble vía: autenticación basada en claims JWT con validación sincrónica en base de datos (`users.is_active = true` AND `users.role = 'superadmin'`) o autenticación automatizada de aprovisionamiento mediante la cabecera `X-Admin-Key` sincronizada con `ADMIN_MASTER_KEY`.
- `[Seguro]`: El mecanismo de rotación criptográfica de tokens implementa detección activa de reutilización (Token Reuse Detection) vinculada a identificadores de familia (`family_id`). Si un refresh token revocado es presentado nuevamente, se desencadena una invalidación en cascada de todas las sesiones asociadas a ese linaje.
- `[Probable]`: El limitador de tasa in-process basado en Token Bucket en memoria reduce el riesgo de ataques de denegación de servicio (DoS) y fuerza bruta en `/api/v1/auth/login` y saturación en `/api/v1/telemetry/logs` sin introducir dependencias de infraestructura como Redis.
- `[Probable]`: La rutina coordinada de apagado controlado (`graceful shutdown`) con timeout de 10 segundos garantiza la persistencia del 100% de los logs acumulados en el canal MPSC y en el buffer del worker antes de cerrar el proceso del servidor.
- `[Especulando]`: Para un tráfico continuo superior a 5,000 req/s distribuidas en múltiples instancias de contenedor, el almacenamiento de rate limiting y sesiones requerirá una capa distribuida compartida (e.g. Redis Cluster o KeyDB).

---

## 2. Visión y Topología General del Sistema

Tabulatum System sigue una arquitectura desacoplada por eventos con procesamiento en segundo plano (Background Worker Pattern), coordinada a través del runtime asíncrono Tokio.

### 2.1. Diagrama de Componentes del Sistema (Mermaid C4)

```mermaid
flowchart TB
    subgraph CLIENTES["Capa de Clientes del Ecosistema"]
        APP_EXT["Aplicaciones Web Externas<br/>(AgendyDB, SLS, KOC)"]
        ADMIN_CLI["Herramientas Admin / DevOps<br/>(CI/CD, Scripts de Provisioning)"]
        END_USER["Usuarios Finales<br/>(Navegadores / SPAs)"]
    end

    subgraph AXUM_CORE["Tabulatum System (Núcleo Rust Axum 0.7)"]
        TCP_LST["TCP Listener (0.0.0.0:8080)<br/>tabulatum_system::bind_listener"]
        
        subgraph MIDDLEWARES["Capa de Middlewares Axum / Tower"]
            CORS_MW["CorsLayer (Permissive)"]
            RL_LOGIN["RateLimiter IP (5 req / 60s)"]
            RL_REFRESH["RateLimiter IP (10 req / 60s)"]
            RL_LOGS["RateLimiter API-Key (60 req / 60s)"]
            ADMIN_AUTH["AdminAuthMiddleware<br/>(JWT Superadmin o X-Admin-Key)"]
        end

        subgraph ROUTERS["Enrutadores HTTP (API v1)"]
            H_ROUTER["Health Router<br/>GET /health"]
            A_ROUTER["Auth Router<br/>POST /login, /refresh, /logout, /verify"]
            T_ROUTER["Telemetry Router<br/>POST /logs, /heartbeat"]
            ADM_ROUTER["Admin Router<br/>POST /applications, /users, /plans, /subscriptions"]
        end

        subgraph ASYNC_CORE["Concurrencia Tokio y Canales Asíncronos"]
            MPSC_CH[("Canal MPSC Tokio<br/>Capacidad: 10,000 QueuedLog")]
            LOG_WORKER["Log Batch Worker<br/>(Micro-lotes: 500 logs / 5s)"]
            HLT_WORKER["Health Monitor Worker<br/>(Intervalo: 60s)"]
            CANCEL_TK["CancellationToken<br/>(Coordinación de Graceful Shutdown)"]
        end
    end

    subgraph STORAGE["Capa de Persistencia (PostgreSQL)"]
        PG_POOL[("sqlx::PgPool<br/>Max Connections: 20")]
        TBL_APPS["applications"]
        TBL_USERS["users (RBAC)"]
        TBL_PLANS["plans"]
        TBL_SUBS["subscriptions"]
        TBL_TOKENS["refresh_tokens"]
        TBL_LOGS["system_logs"]
        TBL_HB["heartbeats"]
    end

    %% Relaciones de Clientes
    END_USER -->|Credenciales Login| RL_LOGIN --> A_ROUTER
    END_USER -->|Renovación Token| RL_REFRESH --> A_ROUTER
    APP_EXT -->|X-API-Key + Telemetría| RL_LOGS --> T_ROUTER
    APP_EXT -->|X-API-Key + Heartbeat| T_ROUTER
    ADMIN_CLI -->|X-Admin-Key o Bearer Superadmin| ADMIN_AUTH --> ADM_ROUTER

    %% Flujos Internos de Axum
    TCP_LST --> CORS_MW
    CORS_MW --> ROUTERS
    H_ROUTER --> TCP_LST

    %% Conexiones con Almacenamiento y Concurrencia
    A_ROUTER -->|Validación / Emisión| PG_POOL
    ADM_ROUTER -->|Aprovisionamiento| PG_POOL
    T_ROUTER -->|Encolar log| MPSC_CH
    T_ROUTER -->|Heartbeat directo| PG_POOL
    MPSC_CH --> LOG_WORKER
    LOG_WORKER -->|QueryBuilder Multi-Insert| PG_POOL
    HLT_WORKER -->|Update status & expire| PG_POOL

    %% Graceful Shutdown
    CANCEL_TK -.-> LOG_WORKER
    CANCEL_TK -.-> HLT_WORKER

    %% Persistencia a Tablas
    PG_POOL --> TBL_APPS
    PG_POOL --> TBL_USERS
    PG_POOL --> TBL_PLANS
    PG_POOL --> TBL_SUBS
    PG_POOL --> TBL_TOKENS
    PG_POOL --> TBL_LOGS
    PG_POOL --> TBL_HB
```

---

## 3. Capa de Concurrencia Tokio y Workers Asíncronos

El sistema aprovecha al máximo el modelo multi-hilo de trabajo cooperativo de Tokio (`runtime-tokio-rustls`).

### 3.1. Ingesta Asíncrona de Telemetría (`Log Batch Worker`)
- **Problema que resuelve**: La inserción individual de registros de logs en base de datos genera una degradación severa en el rendimiento y satura el pool de conexiones.
- **Mecanismo**:
  1. El endpoint `POST /api/v1/telemetry/logs` valida la cabecera `X-API-Key` y envía de manera no bloqueante cada registro al canal `tokio::sync::mpsc::channel(10_000)`.
  2. Si el canal alcanza su límite de 10,000 elementos (caso de saturación extrema), el endpoint responde inmediatamente con `HTTP 503 Service Unavailable`, protegiendo la memoria del proceso contra desbordamiento (OOM).
  3. El worker (`workers::start_log_batch_worker`) mantiene un buffer local en memoria (`Vec<QueuedLog>`) con capacidad pre-asignada de 500 elementos.
  4. La persistencia hacia PostgreSQL se dispara bajo una de dos condiciones deterministas mediante `tokio::select!`:
     - **Por volumen**: El buffer acumula `>= 500` logs.
     - **Por tiempo (flush tick)**: Transcurren `5 segundos` de inactividad o bajo volumen.
  5. La inserción se ejecuta en una única sentencia SQL atómica multi-fila mediante `sqlx::QueryBuilder`:
     ```sql
     INSERT INTO system_logs (application_id, level, message, metadata, user_email, logged_at) 
     VALUES ($1, $2, $3, $4, $5, $6), ($7, $8, $9, $10, $11, $12)...
     ```

### 3.2. Monitor de Salud y Expiración (`Health Monitor Worker`)
- **Periodicidad**: Se ejecuta cada 60 segundos mediante `tokio::time::interval`.
- **Acciones Atómicas**:
  1. **Detección de aplicaciones Offline**: Actualiza a `status = 'offline'` todas las aplicaciones cuyo `last_heartbeat` sea anterior a `NOW() - INTERVAL '2 minutes'`.
  2. **Expiración de Membresías**: Marca como `status = 'expired'` todas las suscripciones activas cuya fecha `expires_at <= NOW()`.

---

## 4. Arquitectura de Seguridad, Autenticación y Sesiones

### 4.1. Modelo de Autorización RBAC (Role-Based Access Control)
La base de datos restringe los roles de usuario a tres niveles estrictos mediante el check constraint `chk_user_role`:
1. `user`: Usuario final estándar de las aplicaciones clientes. No tiene privilegios de aprovisionamiento en la API administrativa.
2. `admin`: Operador administrativo con acceso analítico o de soporte.
3. `superadmin`: Rol con privilegios absolutos para registrar aplicaciones, usuarios, planes y suscripciones.

### 4.2. Protección de Rutas Administrativas (`AdminAuthMiddleware`)
Cualquier solicitud a `/api/v1/admin/*` debe superar obligatoriamente una de las siguientes dos compuertas:
- **Vía A — Automatización / DevOps (`X-Admin-Key`)**:
  - Se valida contra la variable de entorno `ADMIN_MASTER_KEY`.
  - Diseñada para tareas de despliegue continuo, pipelines CI/CD y scripts de migración.
- **Vía B — Usuario Superadministrador (`Authorization: Bearer <JWT>`)**:
  - Se decodifica la firma HMAC-SHA256 del token contra `JWT_SECRET`.
  - Se verifica que el claim `role` sea idéntico a `"superadmin"`.
  - **Verificación Sincrónica en Base de Datos**: Se consulta `SELECT is_active, role FROM users WHERE id = $1`. Si el usuario fue suspendido (`is_active = false`) o degradado de rol, la solicitud es rechazada inmediatamente con `HTTP 403 Forbidden`, mitigando el riesgo de tokens huérfanos.

### 4.3. Ciclo de Vida de Tokens y Detección de Reuso (Family Token Rotation)

```mermaid
sequenceDiagram
    autonumber
    actor Cliente as Aplicación Cliente
    participant Axum as Axum (/api/v1/auth)
    participant DB as PostgreSQL

    Note over Cliente,DB: 1. Inicio de Sesión Inicial (Login)
    Cliente->>Axum: POST /login (email, password, app_slug)
    Axum->>DB: Verificar usuario (Argon2id) y suscripción activa
    DB-->>Axum: Usuario válido + Membresía Pro
    Axum->>DB: INSERT INTO refresh_tokens (token_hash, family_id, expires_at)
    DB-->>Axum: OK
    Axum-->>Cliente: 200 OK (access_token [15m], refresh_token [7d])

    Note over Cliente,DB: 2. Rotación Normal de Sesión (Refresh)
    Cliente->>Axum: POST /refresh (refresh_token_1, app_slug)
    Axum->>DB: SELECT * FROM refresh_tokens WHERE token_hash = H(refresh_token_1)
    DB-->>Axum: Token válido (revoked_at IS NULL, vigente)
    Axum->>DB: UPDATE refresh_tokens SET revoked_at = NOW() WHERE id = token_1.id
    Axum->>DB: INSERT INTO refresh_tokens (new_hash, family_id [mismo], expires_at)
    DB-->>Axum: OK
    Axum-->>Cliente: 200 OK (new_access_token, refresh_token_2)

    Note over Cliente,DB: 3. Ataque o Intento de Reuso (Token Reuse Detection)
    actor Atacante as Atacante / Token Robado
    Atacante->>Axum: POST /refresh (refresh_token_1 [ya revocado], app_slug)
    Axum->>DB: SELECT * FROM refresh_tokens WHERE token_hash = H(refresh_token_1)
    DB-->>Axum: Token encontrado PERO revoked_at IS NOT NULL!
    Note over Axum,DB: ¡ALERTA DE SEGURIDAD! Reuso detectado
    Axum->>DB: UPDATE refresh_tokens SET revoked_at = NOW() WHERE family_id = token.family_id
    DB-->>Axum: Todas las sesiones de la familia revocadas en cascada
    Axum-->>Atacante: 401 Unauthorized ("Alerta de seguridad: reuso de token detectado")
```

---

## 5. Resiliencia Operativa: Rate Limiting y Graceful Shutdown

### 5.1. Limitación de Tasa Multicapa en Memoria (`RateLimiter`)
El sistema implementa limitadores independientes basados en el algoritmo Token Bucket / Ventana Deslizante con estado compartido en `Arc<Mutex<HashMap<String, BucketEntry>>>`:
- **Ruta `/api/v1/auth/login`**: Límite estricto de **5 peticiones por minuto por dirección IP**. Evita ataques de fuerza bruta contra el algoritmo Argon2id.
- **Ruta `/api/v1/auth/refresh`**: Límite de **10 peticiones por minuto por dirección IP**. Evita bombardeo en la rotación de sesiones.
- **Ruta `/api/v1/telemetry/logs`**: Límite de **60 peticiones por minuto por clave de aplicación (`X-API-Key`)** con fallback a IP.
- **Auto-purgado de Memoria (Garbage Collection)**: Una tarea en segundo plano se activa cada 60 segundos y remueve del mapa todas las entradas cuya inactividad supere los 300 segundos (5 minutos), evitando fugas de memoria por acumulación de IPs efímeras.
- **Cabeceras Estándar Emitidas**:
  - `X-RateLimit-Limit`: Cuota máxima de la ventana.
  - `X-RateLimit-Remaining`: Solicitudes remanentes disponibles.
  - `Retry-After`: Segundos restantes para el restablecimiento de cuota (emitido ante HTTP 429).

### 5.2. Protocolo de Apagado Coordinado (Graceful Shutdown)

```mermaid
sequenceDiagram
    autonumber
    actor OS as Sistema Operativo / Docker
    participant Main as src/main.rs (Axum Serve)
    participant MPSC as tokio::sync::mpsc
    participant Worker as Log Batch Worker
    participant DB as PostgreSQL

    OS->>Main: Señal SIGINT (Ctrl+C) o SIGTERM
    Note over Main: shutdown_signal() activado
    Main->>Main: axum::serve deja de aceptar nuevas conexiones HTTP
    Main->>Main: cancel_token.cancel()
    Main->>MPSC: drop(log_tx) (Cierra extremo emisor del canal)
    Worker->>Worker: cancel_token.cancelled() detectado en select!
    Worker->>MPSC: Drenar mensajes remanentes con try_recv()
    Worker->>DB: flush_logs(&db, &mut buffer) (Flush final masivo)
    DB-->>Worker: Commit exitoso
    Worker-->>Main: log_worker_handle finaliza limpiamente
    Main->>OS: Proceso finalizado sin pérdida de datos (Exit 0)
```

- **Garantía de Tiempo Máximo**: Se implementa una compuerta `tokio::time::timeout(10s)` para la unión de workers (`tokio::join!`). Si la base de datos se encuentra congelada y no responde tras 10 segundos, el proceso aborta forzosamente para no impedir el reciclaje de pods o contenedores.

---

## 6. Modelo Relacional de Base de Datos y Diccionario de Datos

El motor de persistencia es PostgreSQL 15+, gestionado exclusivamente mediante migraciones idempotentes de SQLx (`migrations/`).

### 6.1. Diagrama Entidad-Relación (Mermaid ERD)

```mermaid
erDiagram
    applications ||--o{ plans : "define"
    applications ||--o{ subscriptions : "posee"
    applications ||--o{ system_logs : "emite"
    applications ||--o{ heartbeats : "reporta"
    applications ||--o{ refresh_tokens : "asocia"

    users ||--o{ subscriptions : "contrata"
    users ||--o{ refresh_tokens : "inicia"

    plans ||--o{ subscriptions : "asigna"

    applications {
        uuid id PK
        varchar slug UK
        varchar name
        varchar api_key UK
        varchar status
        timestamptz last_heartbeat
        timestamptz created_at
    }

    users {
        uuid id PK
        varchar email UK
        varchar password_hash
        varchar full_name
        varchar role "user | admin | superadmin"
        boolean is_active
        timestamptz created_at
    }

    plans {
        uuid id PK
        uuid application_id FK
        varchar slug
        varchar name
        jsonb features
    }

    subscriptions {
        uuid id PK
        uuid user_id FK
        uuid application_id FK
        uuid plan_id FK
        varchar status "active | expired | suspended"
        timestamptz expires_at
        timestamptz created_at
    }

    refresh_tokens {
        uuid id PK
        uuid user_id FK
        uuid application_id FK
        varchar token_hash UK
        uuid family_id
        timestamptz expires_at
        timestamptz revoked_at
        timestamptz created_at
    }

    system_logs {
        bigserial id PK
        uuid application_id FK
        varchar level
        text message
        jsonb metadata
        varchar user_email
        timestamptz logged_at
    }

    heartbeats {
        bigserial id PK
        uuid application_id FK
        real cpu_usage
        real memory_mb
        integer active_users
        timestamptz recorded_at
    }
```

### 6.2. Diccionario de Tablas e Índices de Rendimiento

1. **`applications`**:
   - `slug`: Identificador único legible de la aplicación cliente (e.g. `"agendydb"`, `"koc"`).
   - `api_key`: Token secreto prefijado (`tab_live_<uuid>`) utilizado por las aplicaciones para autenticar la ingesta de telemetría y latidos.
   - `status`: Estado operativo (`'online'`, `'offline'`).

2. **`users`**:
   - `email`: Correo único de usuario indexado.
   - `password_hash`: Hash generado mediante Argon2id con salt aleatorio.
   - `role`: Rol del usuario sujeto a constraint `chk_user_role` (`'user'`, `'admin'`, `'superadmin'`). Indexado en `idx_users_role`.
   - `is_active`: Booleano para suspensión inmediata de acceso en todo el ecosistema.

3. **`plans`**:
   - `features`: Configuración dinámica de módulos y cuotas en formato JSONB.
   - `UNIQUE(application_id, slug)`: Garantiza que un slug de plan no colisione dentro de una misma aplicación.

4. **`subscriptions`**:
   - `UNIQUE(user_id, application_id)`: Un usuario posee exactamente una suscripción por aplicación (soporta `ON CONFLICT DO UPDATE` para renovaciones y cambios de plan).
   - `status`: `'active'`, `'expired'`, `'suspended'`.

5. **`refresh_tokens`**:
   - `token_hash`: Hash SHA-256 (64 hex) del token en bruto. Índice único `idx_refresh_tokens_hash`.
   - `family_id`: Identificador UUID del linaje de la sesión para invalidación en cascada ante robo. Índice `idx_refresh_tokens_family`.
   - `revoked_at`: Marca de tiempo de anulación. Si contiene un valor y el token es presentado, activa la alarma de seguridad.

6. **`system_logs`**:
   - `logged_at`: Marca de tiempo original del evento en el cliente.
   - Índices compuestos: `idx_system_logs_app_time (application_id, logged_at DESC)` e `idx_system_logs_level (level)`.

7. **`heartbeats`**:
   - Registro histórico de uso de CPU, memoria en megabytes y usuarios activos concurrentes de cada aplicación.

---

## 7. Gestión de Configuración y Variables de Entorno

Toda la parametrización se gestiona mediante el módulo `crate::config::Config`, cargando variables desde el entorno o archivo `.env`:

| Variable | Tipo | Valor Predeterminado | Descripción |
| :--- | :---: | :---: | :--- |
| `DATABASE_URL` | String | *Obligatoria* | Cadena de conexión PostgreSQL (`postgres://user:pass@host:5432/db`). |
| `JWT_SECRET` | String | *Obligatoria* | Clave criptográfica para firma de Access Tokens HMAC-SHA256. |
| `SERVER_PORT` | u16 | `8080` | Puerto TCP de enlace en `0.0.0.0`. |
| `ADMIN_MASTER_KEY` | String | `admin_master_super_secret_key_tabulatum_2026` | Clave maestra para invocaciones administrativas vía `X-Admin-Key`. |
| `ACCESS_TOKEN_EXPIRATION_SECONDS` | usize | `900` (15 min) | Tiempo de validez del Access Token emitido en login y refresh. |
| `REFRESH_TOKEN_EXPIRATION_DAYS` | i64 | `7` (7 días) | Tiempo de validez del Refresh Token rotativo. |

---

## 8. Referencias Cruzadas y Enlaces en Memoria
- [[tabulatum-system|Índice Central del Proyecto Tabulatum System]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/Documentacion/Manual-de-Referencia-API|Manual Técnico de Referencia de API y Endpoints]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/ADR/ADR 001 - Blindaje-Seguridad-y-Sesiones|ADR 001 — Blindaje de Seguridad, RBAC y Sesiones]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/Specs/Spec - Mejoras-del-Sistema|Spec — Mejoras del Sistema]]
