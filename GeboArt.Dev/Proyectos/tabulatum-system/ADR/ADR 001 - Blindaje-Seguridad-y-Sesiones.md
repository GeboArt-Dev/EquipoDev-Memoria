---
tags: [tabulatum-system, adr]
tipo: adr
proyecto: tabulatum-system
numero: "001"
estado: aprobado
aprobado_por: "Dueño / CEO (Gobernanza Nivel 3)"
fecha: 2026-11-27
referencia: "[[tabulatum-system]]"
spec_origen: "[[Spec - Mejoras-del-Sistema]]"
---

# ADR 001: Blindaje de Seguridad, Control de Acceso RBAC, Sesiones Seguras y Resiliencia de Telemetría

- **Estado**: Aprobado
- **Fecha**: 2026-11-27
- **Proyecto**: [[tabulatum-system]]
- **Dominio**: Backend en Rust (Axum, Tokio, SQLx, Argon2, JWT), Seguridad de APIs, Resiliencia Operativa

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]`: Los endpoints de la API administrativa (`/api/v1/admin/applications`, `/users`, `/plans`, `/subscriptions`) carecen de capas de autenticación y autorización en el enrutador de Axum, permitiendo el aprovisionamiento arbitrario de inquilinos, usuarios y licencias sin verificación de credenciales.
- `[Seguro]`: El mecanismo de autenticación emite un único JWT con validez estática de 8 horas sin persistencia de estado ni capacidad de revocación activa. Si un usuario o suscripción es suspendido o revocado en PostgreSQL, el token conserva validez criptográfica hasta su expiración temporal.
- `[Seguro]`: No existen límites de tasa (rate limiting) en `/api/v1/auth/login` ni en `/api/v1/telemetry/logs`, exponiendo el hash computacionalmente intensivo Argon2id a ataques de fuerza bruta y arriesgando la saturación del buffer en memoria (MPSC de capacidad fija 10,000) con errores HTTP 503 Service Unavailable.
- `[Seguro]`: El servidor Axum y los workers en background (`start_log_batch_worker`) no implementan un protocolo de apagado coordinado (graceful shutdown), provocando que al detener o reiniciar el servicio se descarten de forma irrecuperable los logs acumulados en el canal MPSC y en el buffer transitorio de hasta 500 registros.
- `[Probable]`: La adopción de un modelo de tokens dual (Access Token de 15 minutos + Refresh Token rotativo con familia de revocación de 7 días) reduce la ventana de exposición de credenciales robadas en más de un 96% sin degradar la experiencia de usuario.
- `[Especulando]`: La incorporación de rate limiting en memoria mediante token-bucket permitirá absorber picos de hasta 1,000 req/s distribuidas sin requerir infraestructura externa de Redis en la fase operativa actual.

---

## 2. Decisión Arquitectónica

Se aprueba la implementación de un paquete integral de blindaje de seguridad, control de acceso RBAC, gestión de sesiones con detección de reuso de tokens y ciclo de vida resiliente para telemetría:

1. **Middleware de Autorización RBAC (`AdminAuthMiddleware`)**:
   - Interceptor en Axum aplicado jerárquicamente sobre el subenrutador `/api/v1/admin/*`.
   - Requiere cabecera `Authorization: Bearer <token>` con claim `role: "superadmin"` verificado criptográficamente contra `JWT_SECRET`, complementado con verificación en base de datos (`users.is_active = true` AND `users.role = 'superadmin'`) o soporte alternativo para cabecera maestra `X-Admin-Key` sincronizada con variable de entorno `ADMIN_MASTER_KEY` para operaciones de aprovisionamiento automatizado (CI/CD / scripts de migración).

2. **Gestión de Sesiones con Rotación de Refresh Tokens y Detección de Reuso**:
   - **Access Token**: JWT firmado con HMAC-SHA256, expiración estricta de 15 minutos (`exp = now + 900s`), conteniendo claims de usuario, rol y membresía activa.
   - **Refresh Token**: Cadena criptográficamente aleatoria de 256 bits (64 caracteres hex generados con CSPRNG), con vida útil de 7 días, cuyo hash SHA-256 es persistido en la tabla `refresh_tokens`.
   - **Rotación y Familia de Tokens (Family Token Rotation)**: Cada rotación genera un nuevo par de tokens invalidando el anterior. Si se detecta un intento de reutilización de un refresh token previamente revocado, el sistema asume compromiso de sesión e invalida inmediatamente toda la familia de tokens asociada a ese linaje de autenticación.
   - **Endpoint `/api/v1/auth/logout`**: Revoca inmediatamente el token de refresco presentado y todos los tokens de la familia activa.

3. **Limitación de Tasa Multicapa (Rate Limiting en Memoria)**:
   - Capa basada en algoritmo Token Bucket / Leaky Bucket (mediante crate `governor` / middleware Axum desacoplado):
     - `/api/v1/auth/login`: Límite estricto de 5 intentos por ventana de 60 segundos por IP / cuenta objetivo. Headers estándar `Retry-After: 60`, `X-RateLimit-Limit`, `X-RateLimit-Remaining`.
     - `/api/v1/auth/refresh`: Límite de 10 peticiones por minuto por IP.
     - `/api/v1/telemetry/logs`: Límite de 60 peticiones de lote por minuto por `X-API-Key` de aplicación.

4. **Resiliencia de Telemetría y Graceful Shutdown Coordinado**:
   - Captura de señales del sistema operativo (`SIGINT`, `SIGTERM`, `Ctrl+C`).
   - El servidor Axum deja de aceptar nuevas conexiones HTTP (`with_graceful_shutdown`).
   - Cierre del extremo emisor del canal MPSC (`drop(log_tx)` tras esperar el drenaje de handlers activos) o señal mediante `tokio_util::sync::CancellationToken`.
   - El worker `start_log_batch_worker` procesa todos los mensajes remanentes en el receptor `log_rx`, ejecuta un último `flush_logs` síncrono a PostgreSQL y notifica a `main` antes de la finalización del proceso.

```mermaid
flowchart TD
    subgraph Cliente ["Cliente HTTP / Admin / App"]
        REQ["Petición HTTP Entrante"]
    end

    subgraph MiddlewareLayer ["Capa de Middleware Axum"]
        RL{"Rate Limiter\n(Governor Token Bucket)"}
        CORS["CORS & Tracing"]
        AUTH{"Tipo de Ruta"}
        RBAC["Admin RBAC Middleware\n(JWT superadmin o X-Admin-Key)"]
        PUBLIC["Ruta Pública\n(/health, /login, /refresh)"]
        APP_AUTH["API Key Auth\n(X-API-Key para Telemetría)"]
    end

    subgraph Handlers ["Handlers de Negocio"]
        H_ADMIN["Admin Handlers\n(/applications, /users, etc.)"]
        H_AUTH["Auth Handlers\n(/login, /refresh, /logout)"]
        H_TEL["Telemetry Handlers\n(/logs, /heartbeat)"]
    end

    subgraph StateAndDB ["Estado y Persistencia"]
        DB[(PostgreSQL)]
        MPSC[("Tokio MPSC Channel\nBuffer 10,000")]
        WORKER["Log Batch Worker\n(Batch 500 o 5s)"]
    end

    REQ --> RL
    RL -->|Cuota Excedida| E429["429 Too Many Requests\nRetry-After: 60s"]
    RL -->|Dentro de Cuota| CORS
    CORS --> AUTH
    AUTH -->|/api/v1/admin/*| RBAC
    AUTH -->|/api/v1/auth/*| PUBLIC
    AUTH -->|/api/v1/telemetry/*| APP_AUTH

    RBAC -->|No Superadmin / No Key| E403["401 Unauthorized / 403 Forbidden"]
    RBAC -->|Válido| H_ADMIN
    PUBLIC --> H_AUTH
    APP_AUTH --> H_TEL

    H_ADMIN --> DB
    H_AUTH --> DB
    H_TEL -->|Push Log| MPSC
    MPSC --> WORKER
    WORKER -->|Flush Batch| DB
```

```mermaid
sequenceDiagram
    autonumber
    actor C as Cliente / Frontend
    participant A as Axum Router & Handlers
    participant DB as PostgreSQL
    participant W as Telemetry Worker

    Note over C,DB: Flujo de Rotación Segura de Sesión
    C->>A: POST /api/v1/auth/refresh { refresh_token, app_slug }
    A->>A: Calcular SHA-256(refresh_token)
    A->>DB: SELECT * FROM refresh_tokens WHERE token_hash = $1
    alt Token no existe o expirado
        A-->>C: 401 Unauthorized (Token inválido o expirado)
    else Token con revoked_at NOT NULL (Intento de Reuso Detectado)
        A->>DB: UPDATE refresh_tokens SET revoked_at = NOW() WHERE family_id = $family_id
        A-->>C: 401 Unauthorized (Alerta de seguridad: reuso detectado, sesiones revocadas)
    else Token Válido y Activo
        A->>DB: Verificar usuario activo y suscripción vigente
        alt Suscripción expirada o usuario suspendido
            A->>DB: UPDATE refresh_tokens SET revoked_at = NOW() WHERE id = $id
            A-->>C: 403 Forbidden (Membresía suspendida o expirada)
        else Suscripción Válida
            A->>DB: UPDATE refresh_tokens SET revoked_at = NOW() WHERE id = $id
            A->>DB: INSERT INTO refresh_tokens (nuevo_hash, family_id, expires_at 7d)
            A->>A: Generar Access Token (15 min)
            A-->>C: 200 OK { access_token (15m), refresh_token (7d) }
        end
    end

    Note over A,W: Flujo de Graceful Shutdown
    Note over A: Señal SIGTERM / SIGINT detectada
    A->>A: Detener recepción de nuevas conexiones HTTP
    A->>W: Señal de cierre de canal MPSC
    W->>W: Drenar logs remanentes en buffer
    W->>DB: flush_logs() final a PostgreSQL
    W-->>A: Worker finalizado sin pérdidas
    Note over A: Proceso finaliza con código 0
```

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

- **Estado**: **No Aplica (Backend-Only REST API)**.
- **Justificación**: Esta funcionalidad corresponde estrictamente a la capa de núcleo backend en Rust (Axum / Tokio / SQLx / PostgreSQL). No introduce componentes web de frontend ni maquetación gráfica.
- **Cumplimiento de `[HV-FE-001]`**: Se ratifica el aprendizaje histórico validado `[HV-FE-001]`, garantizando que ningún paquete frontend o dependencia pesada de Node.js sea incorporada al repositorio de Tabulatum System. Cuando se desarrolle el backoffice administrativo en sprints posteriores, se evaluará la biblioteca UI acorde a las necesidades del proyecto.

---

## 4. Alternativas Descartadas

### 4.1. Tokens de Refresco Almacenados en Texto Claro en Base de Datos
- **Motivo de Descarte**: En caso de una fuga o volcado no autorizado de la base de datos (SQL injection en lectura o backup expuesto), los tokens de refresco en texto plano permitirían suplantar a cualquier usuario activo de la plataforma de manera irrestricta. Se adopta el almacenamiento exclusivo del hash criptográfico `SHA-256(raw_refresh_token)` con índice único.

### 4.2. Rate Limiting Basado en Redis Centralizado
- **Motivo de Descarte**: Introducir una instancia obligatoria de Redis en la etapa actual añade complejidad operativa, dependencia de infraestructura externa y costo de mantenimiento no justificado para la escala presente del sistema. Se adopta un limitador de tasa in-process token-bucket en Rust (memoria atómica con limpieza periódica / `governor`), manteniendo cero dependencias externas fuera de PostgreSQL.

### 4.3. Clave Administrativa Única en Variable de Entorno sin RBAC en Base de Datos
- **Motivo de Descarte**: Aunque una clave estática (`ADMIN_API_KEY`) es sencilla, carece de trazabilidad de auditoría (no se sabe qué persona ejecutó qué acción) y no permite degradar permisos ni desactivar administradores individuales sin reiniciar todos los servicios. Se diseña un modelo híbrido: RBAC formal en base de datos (`users.role = 'superadmin'`) como estándar primario, manteniendo `X-Admin-Master-Key` únicamente como mecanismo de bootstrapping y contingencia controlada.

---

## 5. Contratos Técnicos de API y Esquemas de Base de Datos

### 5.1. Esquema de Base de Datos (Migración SQLx)

Archivo de migración a crear: `<project-root>/migrations/20261127000001_security_hardening.sql`:

```sql
-- 1. Modificar tabla users para incorporar roles y soporte RBAC
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS role VARCHAR(32) NOT NULL DEFAULT 'user';

ALTER TABLE users 
ADD CONSTRAINT chk_user_role CHECK (role IN ('user', 'admin', 'superadmin'));

CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);

-- 2. Crear tabla de tokens de refresco con familia de linaje y revocación
CREATE TABLE IF NOT EXISTS refresh_tokens (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    application_id UUID NOT NULL REFERENCES applications(id) ON DELETE CASCADE,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    family_id UUID NOT NULL,
    expires_at TIMESTAMPTZ NOT NULL,
    revoked_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_refresh_tokens_hash ON refresh_tokens(token_hash);
CREATE INDEX IF NOT EXISTS idx_refresh_tokens_user_app ON refresh_tokens(user_id, application_id);
CREATE INDEX IF NOT EXISTS idx_refresh_tokens_family ON refresh_tokens(family_id);
```

### 5.2. Contrato: Renovación de Acceso `POST /api/v1/auth/refresh`

#### Headers:
- `Content-Type: application/json`

#### Request Body (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "RefreshTokenRequest",
  "type": "object",
  "required": ["refresh_token", "app_slug"],
  "properties": {
    "refresh_token": {
      "type": "string",
      "minLength": 32,
      "description": "Token de refresco opaco emitido previamente al usuario"
    },
    "app_slug": {
      "type": "string",
      "minLength": 2,
      "maxLength": 64,
      "description": "Identificador de la aplicación a la que se renueva el acceso"
    }
  },
  "additionalProperties": false
}
```

#### Response 200 OK (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "RefreshTokenResponse",
  "type": "object",
  "required": ["access_token", "refresh_token", "expires_in_seconds", "token_type"],
  "properties": {
    "access_token": {
      "type": "string",
      "description": "JWT de acceso válido por 15 minutos (900s)"
    },
    "refresh_token": {
      "type": "string",
      "description": "Nuevo token de refresco rotado válido por 7 días"
    },
    "expires_in_seconds": {
      "type": "integer",
      "enum": [900]
    },
    "token_type": {
      "type": "string",
      "enum": ["Bearer"]
    }
  },
  "additionalProperties": false
}
```

#### Respuestas de Error Tipadas:
- `401 Unauthorized`: Token de refresco inexistente, expirado o reutilizado (detección de robo).
  ```json
  {
    "error": "UNAUTHORIZED",
    "message": "Token de refresco inválido o expirado"
  }
  ```
- `403 Forbidden`: Usuario inactivo o suscripción expirada para el `app_slug` solicitado.
  ```json
  {
    "error": "FORBIDDEN",
    "message": "La membresía asociada ha expirado o el usuario está inactivo"
  }
  ```
- `429 Too Many Requests`: Tasa de refresco excedida.
  ```json
  {
    "error": "RATE_LIMIT_EXCEEDED",
    "message": "Demasiadas solicitudes de refresco. Intente más tarde.",
    "retry_after_seconds": 60
  }
  ```

### 5.3. Contrato: Cierre de Sesión `POST /api/v1/auth/logout`

#### Headers:
- `Content-Type: application/json`
- `Authorization: Bearer <access_token>` (Opcional si se envía refresh_token)

#### Request Body (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "LogoutRequest",
  "type": "object",
  "required": ["refresh_token"],
  "properties": {
    "refresh_token": {
      "type": "string",
      "description": "Token de refresco que se desea revocar"
    }
  },
  "additionalProperties": false
}
```

#### Response 200 OK:
```json
{
  "status": "revoked",
  "message": "Sesión cerrada correctamente y token invalidado"
}
```

### 5.4. Contrato: Endpoints de Administración `/api/v1/admin/*`

Todos los endpoints administrativos existentes (`/applications`, `/users`, `/plans`, `/subscriptions`) quedan sujetos a las siguientes cabeceras y validaciones:

#### Headers Requeridos (cualquiera de las dos alternativas):
- Alternativa A (Usuario Administrador): `Authorization: Bearer <jwt_superadmin>`
- Alternativa B (Clave Maestra de Automatización): `X-Admin-Key: <ADMIN_MASTER_KEY>`

#### Respuestas de Error para Rutas Administrativas:
- `401 Unauthorized` (Credencial ausente o malformada):
  ```json
  {
    "error": "UNAUTHORIZED",
    "message": "Falta cabecera de autenticación administrativa válida"
  }
  ```
- `403 Forbidden` (Token válido pero sin permisos de superadministrador):
  ```json
  {
    "error": "FORBIDDEN",
    "message": "Se requiere rol superadmin para acceder a este recurso administrativo"
  }
  ```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Alineación OWASP API Security Top 10**:
   - **API1:2023 Broken Object Level Authorization & API5:2023 Broken Function Level Authorization**: Neutralizadas mediante middleware declarativo que intercepta cualquier verbo HTTP hacia `/api/v1/admin/*` antes de invocar los handlers.
   - **API2:2023 Broken Authentication**: Mitigado reduciendo la vigencia del Access Token de 8 horas a 15 minutos, combinando rotación obligatoria de Refresh Tokens con detección activa de reuso.
   - **API4:2023 Unrestricted Resource Consumption**: Mitigado con Rate Limiting en login (5 req/min) e ingesta de telemetría (60 req/min).

2. **Gestión Criptográfica y Secretos**:
   - Los refresh tokens nunca se almacenan en texto plano en la base de datos; se utiliza la función `SHA-256` calculada sobre los bytes en bruto generados con `rand::RngCore`.
   - Variables de entorno obligatorias añadidas a `.env`:
     - `ADMIN_MASTER_KEY`: Clave de aprovisionamiento de emergencia (mínimo 32 caracteres alfanuméricos).
     - `ACCESS_TOKEN_EXPIRATION_SECONDS`: Valor predeterminado `900` (15 min).
     - `REFRESH_TOKEN_EXPIRATION_DAYS`: Valor predeterminado `7`.

3. **Gobernanza Nivel 3 (Dueño / CEO)**:
   - Presupuesto económico: **$0 USD adicionales** (aprovecha la infraestructura local existente de PostgreSQL y Tokio runtime).
   - Acciones de modificación en producción: No destructivas. La migración SQL es puramente aditiva (`ALTER TABLE ... ADD COLUMN IF NOT EXISTS`, `CREATE TABLE IF NOT EXISTS`).

---

## 7. Plan de Implementación Desacoplado por Roles

### 7.1. Tareas de Backend y Persistencia (`backend-dev`)

1. **Migración SQLx de Hardening (`migrations/20261127000001_security_hardening.sql`)**:
   - Crear script SQL para añadir columna `role` a `users` con default `'user'` y crear tabla `refresh_tokens` con índices.
2. **Modelos y DTOs (`src/models.rs`)**:
   - Actualizar struct `User` para incluir campo `role: String`.
   - Actualizar `JwtClaims` para incluir campo `role: String` y `token_type: String`.
   - Crear struct `RefreshToken` y DTOs: `RefreshTokenRequest`, `RefreshTokenResponse`, `LogoutRequest`.
   - Actualizar `LoginResponse` para emitir `access_token`, `refresh_token` y `expires_in_seconds = 900`.
3. **Módulo de Rate Limiting (`src/middleware/rate_limit.rs`)**:
   - Implementar capa de rate limit basada en Token Bucket o integración ligera con crate `governor` / DashMap para control de IP en `/login` (5 req/min) y API Key en `/logs` (60 req/min).
4. **Middleware RBAC Administrativo (`src/middleware/admin_auth.rs`)**:
   - Implementar extractor/middleware para verificar `Authorization: Bearer <token>` (claims `role == "superadmin"` validado en BD) o cabecera `X-Admin-Key == cfg.admin_master_key`.
5. **Refactorización de Auth Handlers (`src/handlers/auth.rs`)**:
   - En `login`: reducir duración del JWT a 15 minutos; generar Refresh Token criptográfico, guardar hash en `refresh_tokens` y retornar ambos tokens.
   - Implementar handler `refresh_token`: validar token no revocado, detectar reuso (revocando familia si aplica), verificar usuario activo y suscripción vigente en BD, rotar token y responder.
   - Implementar handler `logout`: marcar `revoked_at = NOW()` para el token presentado.
6. **Protección de Rutas en `src/main.rs`**:
   - Aplicar el middleware RBAC sobre `admin_routes`.
   - Añadir rutas `/refresh` y `/logout` a `auth_routes`.
   - Añadir middleware de rate limiting a las rutas correspondientes.
7. **Implementación de Graceful Shutdown Coordinado (`src/main.rs` y `src/workers.rs`)**:
   - Implementar función auxiliar `shutdown_signal()` con soporte para `ctrl_c` y `SIGTERM`.
   - Conectar `axum::serve(listener, app).with_graceful_shutdown(shutdown_signal())`.
   - Integrar `CancellationToken` o señalización para que el worker `start_log_batch_worker` drene `log_rx`, ejecute un `flush_logs` final y confirme el apagado limpio.

### 7.2. Tareas de Calidad y Pruebas (`qa-engineer`)

1. **Pruebas de Blindaje RBAC (`tests/admin_auth_test.rs`)**:
   - Verificar rechazo HTTP 401 en `/api/v1/admin/applications` sin cabeceras.
   - Verificar rechazo HTTP 403 con usuario que tenga `role = 'user'`.
   - Verificar aceptación HTTP 201 con token de `role = 'superadmin'` y con `X-Admin-Key`.
2. **Pruebas de Ciclo de Vida de Tokens (`tests/token_lifecycle_test.rs`)**:
   - Verificar emisión dual de `access_token` (15m) y `refresh_token` (7d) en login exitoso.
   - Verificar rotación exitosa en `/api/v1/auth/refresh`.
   - Verificar detección de reuso: presentar un token ya rotado y constatar la invalidación de toda la familia.
   - Verificar logout en `/api/v1/auth/logout` y constatar rechazo posterior en refresh.
3. **Pruebas de Rate Limiting (`tests/rate_limiting_test.rs`)**:
   - Ejecutar 6 intentos fallidos rápidos de login desde la misma IP y verificar HTTP 429 en el 6to intento con cabecera `Retry-After`.
4. **Pruebas de Apagado Resiliente (Graceful Shutdown)**:
   - Inyectar 100 logs en `/api/v1/telemetry/logs` y emitir señal de interrupción inmediata; comprobar en base de datos que los 100 registros fueron persistidos en `system_logs`.

---

## 8. Riesgos, Consecuencias y Mitigaciones

| Riesgo / Impacto | Nivel | Mitigación Arquitectónica |
| :--- | :---: | :--- |
| **Pérdida de sesión por expiración agresiva (15m)** | Medio | Las aplicaciones cliente deben implementar interceptores HTTP de auto-refresco transparente al recibir error 401 o cuando reste < 2 minutos de vigencia en el access token. |
| **Saturación de memoria por Rate Limiting in-process** | Bajo | La estructura en memoria de rate limiting purga periódicamente las claves inactivas (> 5 minutos sin peticiones) mediante tarea de mantenimiento atómica en Tokio. |
| **Bloqueo de apagado del servicio por transacciones lentas** | Medio | Se establece un timeout máximo de drenaje de 10 segundos en el graceful shutdown; si PostgreSQL no responde tras 10s, se fuerza el término registrando alerta crítica de error en logs del sistema. |
| **Falsos positivos de reuso de tokens por condiciones de carrera en clientes** | Bajo | Se admite una ventana de tolerancia de gracia configurable de 5 segundos donde un refresh token recién rotado puede ser aceptado si proviene del mismo hilo de red, evitando bloqueos por peticiones simultáneas del navegador. |

---
*ADR emitido y registrado en la Memoria Empresarial Dual de GeboArt.Dev.*
