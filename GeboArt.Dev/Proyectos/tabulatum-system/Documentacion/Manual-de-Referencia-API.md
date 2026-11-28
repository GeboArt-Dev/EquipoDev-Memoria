---
tags: [tabulatum-system, api, documentacion, contratos, endpoints, curl]
tipo: documentacion
proyecto: tabulatum-system
estado: vigente
version: 1.0.0
fecha: 2026-11-28
actualizado: 2026-11-28
referencia: "[[tabulatum-system]]"
arquitectura_referencia: "[[GeboArt.Dev/Proyectos/tabulatum-system/Arquitectura/Arquitectura-del-Sistema|Arquitectura del Sistema]]"
adr_referencia: "[[GeboArt.Dev/Proyectos/tabulatum-system/ADR/ADR 001 - Blindaje-Seguridad-y-Sesiones|ADR 001 - Blindaje de Seguridad, RBAC y Sesiones]]"
---

# Manual Técnico de Referencia de API y Endpoints: Tabulatum System

- **Proyecto**: [[tabulatum-system]]
- **Base URL Predeterminada**: `http://localhost:8080` (Configurable vía `SERVER_PORT`)
- **Protocolo y Formato**: HTTP/1.1 y HTTP/2 sobre TCP, cuerpos JSON (`application/json`)
- **Arquitectura de Respaldo**: [[GeboArt.Dev/Proyectos/tabulatum-system/Arquitectura/Arquitectura-del-Sistema|Documento Maestro de Arquitectura]]

---

## 1. Diagnóstico Epistémico y Convenciones Generales de la API

- `[Seguro]`: Todos los endpoints reciben y emiten datos exclusivamente en formato `application/json`.
- `[Seguro]`: Las respuestas de error siguen una estructura JSON canónica predecible con las claves `error` (código en mayúsculas de la condición) y `message` (descripción humana diagnóstica).
- `[Seguro]`: Las políticas de limitación de tasa (Rate Limiting) adjuntan en cada respuesta exitosa las cabeceras `X-RateLimit-Limit` y `X-RateLimit-Remaining`. Cuando una cuota es excedida, la API emite el código `HTTP 429 Too Many Requests` acompañado de la cabecera `Retry-After: <segundos>` y el campo `retry_after_seconds` en el cuerpo JSON.
- `[Seguro]`: Los endpoints del subenrutador `/api/v1/admin/*` exigen autenticación administrativa mediante el header `Authorization: Bearer <token>` (usuario con `role: "superadmin"`) o `X-Admin-Key: <ADMIN_MASTER_KEY>` (clave de automatización). Cualquier omisión resulta en rechazo inmediato `HTTP 401` o `HTTP 403`.
- `[Probable]`: El consumo continuo de los endpoints de telemetría requiere que las aplicaciones cliente almacenen de manera persistente su respectiva `api_key` (`X-API-Key`) generada durante el aprovisionamiento.

### Estructura Universal de Error JSON:
```json
{
  "error": "STRING_ERROR_CODE",
  "message": "Descripción detallada del motivo de rechazo"
}
```

---

## 2. Catálogo General de Rutas

| Método | Endpoint | Nivel de Acceso / Autenticación | Límite de Tasa (Rate Limit) | Propósito |
| :---: | :--- | :--- | :---: | :--- |
| `GET` | `/health` | Público | Sin límite | Diagnóstico de salud y disponibilidad del proceso. |
| `POST` | `/api/v1/auth/login` | Público | **5 req / 60s por IP** | Inicio de sesión, verificación Argon2id y emisión dual de tokens. |
| `POST` | `/api/v1/auth/refresh` | Público | **10 req / 60s por IP** | Rotación criptográfica de sesión y detección de reuso de tokens. |
| `POST` | `/api/v1/auth/logout` | Público | Sin límite | Cierre de sesión y revocación en cascada de la familia de tokens. |
| `POST` | `/api/v1/auth/verify` | Público | Sin límite | Verificación criptográfica de JWT y vigencia de membresía. |
| `POST` | `/api/v1/telemetry/logs` | `X-API-Key` (Aplicación) | **60 req / 60s por Key** | Ingesta asíncrona masiva de eventos de log en canal Tokio. |
| `POST` | `/api/v1/telemetry/heartbeat` | `X-API-Key` (Aplicación) | Sin límite | Registro de métricas de salud (CPU, RAM, usuarios activos). |
| `POST` | `/api/v1/admin/applications` | `Bearer Superadmin` / `X-Admin-Key` | Sin límite | Aprovisionamiento de nuevas aplicaciones y generación de API Key. |
| `POST` | `/api/v1/admin/users` | `Bearer Superadmin` / `X-Admin-Key` | Sin límite | Creación de usuarios con asignación de rol (`user`, `admin`, `superadmin`). |
| `POST` | `/api/v1/admin/plans` | `Bearer Superadmin` / `X-Admin-Key` | Sin límite | Definición de planes y esquemas de features JSONB por aplicación. |
| `POST` | `/api/v1/admin/subscriptions` | `Bearer Superadmin` / `X-Admin-Key` | Sin límite | Asignación y renovación de membresías activas a usuarios. |

---

## 3. Especificación Detallada de Endpoints

### 3.1. Rutas Públicas y de Diagnóstico

#### `GET /health`
Verifica la disponibilidad básica del servidor Axum y el bucle de eventos Tokio.

- **Headers Requeridos**: Ninguno.
- **Códigos de Respuesta**:
  - `200 OK`: Servidor operativo y respondiendo solicitudes.

##### Respuesta Exitosa (200 OK):
```json
{
  "system": "Tabulatum System",
  "status": "running"
}
```

##### Ejemplo cURL:
```bash
curl -X GET http://localhost:8080/health
```

---

### 3.2. Módulo de Autenticación y Sesiones (`/api/v1/auth`)

#### `POST /api/v1/auth/login`
Autentica a un usuario global mediante credenciales y verifica que posea una suscripción activa y vigente para el `app_slug` solicitado. Emite un par de tokens: Access Token (JWT de 15 minutos) y Refresh Token criptográfico (7 días).

- **Rate Limit**: **5 solicitudes por ventana de 60 segundos por IP**.
- **Headers Requeridos**: `Content-Type: application/json`.
- **Request Body (JSON Schema)**:
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "required": ["email", "password", "app_slug"],
  "properties": {
    "email": { "type": "string", "format": "email" },
    "password": { "type": "string" },
    "app_slug": { "type": "string", "description": "Identificador de la app solicitada" }
  }
}
```

##### Respuesta Exitosa (200 OK):
```json
{
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "access_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "refresh_token": "4a7f9b8c2d1e0f3a5b6c7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a",
  "token_type": "Bearer",
  "expires_in_seconds": 900,
  "user": {
    "id": "e4b3c2a1-0000-4000-8000-000000000001",
    "email": "usuario@ejemplo.com",
    "full_name": "Nombre Usuario",
    "role": "user"
  },
  "membership": {
    "app_slug": "agendydb",
    "plan_slug": "pro",
    "features": { "max_contacts": 5000, "ai_sync": true },
    "subscription_expires_at": 1798765432
  }
}
```

##### Errores Posibles:
- `401 Unauthorized`: `"Credenciales inválidas"` (correo no encontrado o contraseña errónea).
- `403 Forbidden`: `"La cuenta de usuario está suspendida en Tabulatum System"` o `"No tienes una membresía activa o vigente para acceder a este sistema"`.
- `429 Too Many Requests`: `"Demasiadas solicitudes. Intente más tarde."` (Límite de 5 intentos por IP superado).

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@geboart.dev",
    "password": "SuperSecretPassword2026!",
    "app_slug": "agendydb"
  }'
```

---

#### `POST /api/v1/auth/refresh`
Permite a una aplicación cliente rotar un refresh token vencido o próximo a expirar para obtener un nuevo Access Token (15 minutos) y un nuevo Refresh Token (7 días). Implementa **Detección Activa de Reuso de Tokens**: si se presenta un token ya revocado, se asume un compromiso de credenciales y se anula inmediatamente toda la familia de tokens activa.

- **Rate Limit**: **10 solicitudes por ventana de 60 segundos por IP**.
- **Headers Requeridos**: `Content-Type: application/json`.
- **Request Body (JSON Schema)**:
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "required": ["refresh_token", "app_slug"],
  "properties": {
    "refresh_token": { "type": "string", "minLength": 32 },
    "app_slug": { "type": "string", "minLength": 2 }
  }
}
```

##### Respuesta Exitosa (200 OK):
```json
{
  "access_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "refresh_token": "b9c8d7e6f5a4b3c2d1e0f9a8b7c6d5e4f3a2b1c0d9e8f7a6b5c4d3e2f1a0b9c8",
  "expires_in_seconds": 900,
  "token_type": "Bearer"
}
```

##### Errores Posibles:
- `400 Bad Request`: `"Parámetros de refresco inválidos"`.
- `401 Unauthorized`: `"Token de refresco inválido o expirado"` o `"Alerta de seguridad: reuso de token detectado. Todas las sesiones han sido revocadas."`.
- `403 Forbidden`: `"La membresía asociada ha expirado o el usuario está inactivo"`.
- `429 Too Many Requests`: `"Demasiadas solicitudes de refresco. Intente más tarde."`.

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/auth/refresh \
  -H "Content-Type: application/json" \
  -d '{
    "refresh_token": "4a7f9b8c2d1e0f3a5b6c7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a",
    "app_slug": "agendydb"
  }'
```

---

#### `POST /api/v1/auth/logout`
Revoca inmediatamente el Refresh Token especificado y anula en cascada todos los tokens vinculados a la misma familia de sesión (`family_id`).

- **Headers Requeridos**: `Content-Type: application/json`.
- **Request Body**:
```json
{
  "refresh_token": "4a7f9b8c2d1e0f3a5b6c7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a"
}
```

##### Respuesta Exitosa (200 OK):
```json
{
  "status": "revoked",
  "message": "Sesión cerrada correctamente y token invalidado"
}
```

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/auth/logout \
  -H "Content-Type: application/json" \
  -d '{
    "refresh_token": "4a7f9b8c2d1e0f3a5b6c7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a"
  }'
```

---

#### `POST /api/v1/auth/verify`
Valida criptográficamente un Access Token JWT, verificando su firma HMAC-SHA256, vigencia temporal, pertenencia al `app_slug` provisto y vigencia de la suscripción reportada en los claims.

- **Headers Requeridos**: `Content-Type: application/json`.
- **Request Body**:
```json
{
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "app_slug": "agendydb"
}
```

##### Respuesta Exitosa (200 OK — Token Válido):
```json
{
  "valid": true,
  "claims": {
    "sub": "e4b3c2a1-0000-4000-8000-000000000001",
    "email": "usuario@ejemplo.com",
    "role": "user",
    "token_type": "Bearer",
    "membership": {
      "app_slug": "agendydb",
      "plan_slug": "pro",
      "features": { "max_contacts": 5000 },
      "subscription_expires_at": 1798765432
    },
    "exp": 1732791800,
    "iat": 1732790900
  },
  "reason": null
}
```

##### Respuesta (200 OK — Token Inválido o Rechazado):
```json
{
  "valid": false,
  "claims": null,
  "reason": "El token no pertenece a esta aplicación"
}
```

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/auth/verify \
  -H "Content-Type: application/json" \
  -d '{
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "app_slug": "agendydb"
  }'
```

---

### 3.3. Módulo de Telemetría e Ingesta (`/api/v1/telemetry`)

#### `POST /api/v1/telemetry/logs`
Permite a las aplicaciones integradas enviar lotes de eventos y registros de depuración o auditoría. Los logs son encolados de forma asíncrona en un canal en memoria (`tokio::sync::mpsc`) y persistidos en micro-lotes de 500 elementos o cada 5 segundos por el worker en background.

- **Autenticación**: Cabecera `X-API-Key: <api_key_de_la_aplicacion>`.
- **Rate Limit**: **60 peticiones por ventana de 60 segundos por API Key**.
- **Headers Requeridos**: `Content-Type: application/json`, `X-API-Key: <key>`.
- **Request Body (Arreglo JSON)**:
```json
[
  {
    "level": "INFO",
    "message": "Usuario completó proceso de sincronización",
    "metadata": { "sync_duration_ms": 342, "records_processed": 58 },
    "user_email": "usuario@ejemplo.com",
    "logged_at": "2026-11-28T12:00:00Z"
  },
  {
    "level": "ERROR",
    "message": "Fallo al conectar con webhook externo",
    "metadata": { "status_code": 502, "url": "https://api.crm.example/hook" },
    "user_email": null,
    "logged_at": "2026-11-28T12:00:05Z"
  }
]
```

##### Respuesta Exitosa (202 Accepted):
```json
{
  "status": "queued",
  "received": 2
}
```

##### Errores Posibles:
- `401 Unauthorized`: `"Falta cabecera X-API-Key"` o `"API Key inválida o aplicación no registrada"`.
- `429 Too Many Requests`: `"Demasiadas solicitudes. Intente más tarde."`.
- `503 Service Unavailable`: `"Buffer de logs saturado"` (Canal Tokio de 10,000 elementos lleno).

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/telemetry/logs \
  -H "Content-Type: application/json" \
  -H "X-API-Key: tab_live_a1b2c3d4e5f67890123456789abcdef0" \
  -d '[
    {
      "level": "INFO",
      "message": "Proceso de conciliación bancaria finalizado con éxito",
      "metadata": { "total_transactions": 1420 },
      "user_email": "finanzas@cliente.com"
    }
  ]'
```

---

#### `POST /api/v1/telemetry/heartbeat`
Recibe el latido periódico de una aplicación cliente, actualizando su estado a `status = 'online'` y su `last_heartbeat = NOW()`, e insertando una instantánea de telemetría de recursos en la tabla `heartbeats`.

- **Autenticación**: Cabecera `X-API-Key: <api_key_de_la_aplicacion>`.
- **Headers Requeridos**: `Content-Type: application/json`, `X-API-Key: <key>`.
- **Request Body**:
```json
{
  "cpu_usage": 14.5,
  "memory_mb": 256.8,
  "active_users": 42
}
```

##### Respuesta Exitosa (200 OK):
```json
{
  "status": "ok",
  "timestamp": "2026-11-28T14:30:00.123456Z"
}
```

##### Errores Posibles:
- `401 Unauthorized`: `"Falta cabecera X-API-Key"` o `"API Key inválida o aplicación no registrada"`.

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/telemetry/heartbeat \
  -H "Content-Type: application/json" \
  -H "X-API-Key: tab_live_a1b2c3d4e5f67890123456789abcdef0" \
  -d '{
    "cpu_usage": 8.2,
    "memory_mb": 184.0,
    "active_users": 15
  }'
```

---

### 3.4. Módulo de Administración y Aprovisionamiento (`/api/v1/admin`)

> [!IMPORTANT]
> Todos los endpoints de administración requieren **obligatoriamente** una de las dos siguientes cabeceras de autorización:
> 1. `Authorization: Bearer <token_jwt>` (Usuario activo con claim `role: "superadmin"` verificado en base de datos).
> 2. `X-Admin-Key: <ADMIN_MASTER_KEY>` (Clave de automatización DevOps / Bootstrapping).

#### `POST /api/v1/admin/applications`
Registra un nuevo sistema cliente en el catálogo de Tabulatum System y genera una clave de acceso (`api_key`) prefijada con `tab_live_`.

- **Headers Requeridos**: `Content-Type: application/json`, más cabecera administrativa (`X-Admin-Key` o `Authorization: Bearer <superadmin>`).
- **Request Body**:
```json
{
  "slug": "agendydb",
  "name": "AgendyDB Suite"
}
```

##### Respuesta Exitosa (201 Created):
```json
{
  "id": "c1a2b3d4-e5f6-7890-abcd-ef1234567890",
  "slug": "agendydb",
  "api_key": "tab_live_123456789abcdef0123456789abcdef0"
}
```

##### Errores Posibles:
- `400 Bad Request`: Error por slug duplicado (`applications_slug_key`).
- `401 Unauthorized`: `"Falta cabecera de autenticación administrativa válida"`.
- `403 Forbidden`: `"Se requiere rol superadmin para acceder a este recurso administrativo"`.

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/admin/applications \
  -H "Content-Type: application/json" \
  -H "X-Admin-Key: admin_master_super_secret_key_tabulatum_2026" \
  -d '{
    "slug": "koc",
    "name": "Kelor Original Clothing"
  }'
```

---

#### `POST /api/v1/admin/users`
Crea un usuario global en la plataforma con contraseña encriptada mediante Argon2id. Permite asignar roles (`user`, `admin`, `superadmin`).

- **Headers Requeridos**: `Content-Type: application/json`, cabecera administrativa.
- **Request Body**:
```json
{
  "email": "soporte@geboart.dev",
  "password": "PasswordSegura2026!",
  "full_name": "Ingeniero de Soporte",
  "role": "admin"
}
```

##### Respuesta Exitosa (201 Created):
```json
{
  "id": "d2b3c4d5-e6f7-8901-bcde-f23456789012",
  "email": "soporte@geboart.dev",
  "role": "admin"
}
```

##### Errores Posibles:
- `400 Bad Request`: `"Rol inválido. Debe ser 'user', 'admin' o 'superadmin'"` o correo duplicado.
- `401 Unauthorized` / `403 Forbidden`.

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/admin/users \
  -H "Content-Type: application/json" \
  -H "X-Admin-Key: admin_master_super_secret_key_tabulatum_2026" \
  -d '{
    "email": "ceo@geboart.dev",
    "password": "SuperSecureCeoPass2026#",
    "full_name": "Dueño de Plataforma",
    "role": "superadmin"
  }'
```

---

#### `POST /api/v1/admin/plans`
Crea un plan de suscripción vinculado a una aplicación específica, definiendo un conjunto de capacidades y módulos dinámicos en formato JSONB.

- **Headers Requeridos**: `Content-Type: application/json`, cabecera administrativa.
- **Request Body**:
```json
{
  "application_id": "c1a2b3d4-e5f6-7890-abcd-ef1234567890",
  "slug": "enterprise",
  "name": "Enterprise 360",
  "features": {
    "max_contacts": 50000,
    "api_access": true,
    "sla_hours": 2,
    "custom_domain": true
  }
}
```

##### Respuesta Exitosa (201 Created):
```json
{
  "id": "f3c4d5e6-f7a8-9012-cdef-345678901234"
}
```

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/admin/plans \
  -H "Content-Type: application/json" \
  -H "X-Admin-Key: admin_master_super_secret_key_tabulatum_2026" \
  -d '{
    "application_id": "c1a2b3d4-e5f6-7890-abcd-ef1234567890",
    "slug": "starter",
    "name": "Starter Plan",
    "features": { "max_contacts": 500, "api_access": false }
  }'
```

---

#### `POST /api/v1/admin/subscriptions`
Asigna o renueva una membresía de usuario para una aplicación. Si el usuario ya posee un registro para dicha aplicación, ejecuta un `UPSERT` (`ON CONFLICT DO UPDATE`), actualizando el `plan_id`, restableciendo `status = 'active'` y extendiendo la fecha de expiración `expires_at`.

- **Headers Requeridos**: `Content-Type: application/json`, cabecera administrativa.
- **Request Body**:
```json
{
  "user_id": "d2b3c4d5-e6f7-8901-bcde-f23456789012",
  "application_id": "c1a2b3d4-e5f6-7890-abcd-ef1234567890",
  "plan_id": "f3c4d5e6-f7a8-9012-cdef-345678901234",
  "expires_at": "2027-12-31T23:59:59Z"
}
```

##### Respuesta Exitosa (200 OK):
```json
{
  "subscription_id": "a4b5c6d7-e8f9-0123-defa-456789012345",
  "status": "active"
}
```

##### Ejemplo cURL:
```bash
curl -X POST http://localhost:8080/api/v1/admin/subscriptions \
  -H "Content-Type: application/json" \
  -H "X-Admin-Key: admin_master_super_secret_key_tabulatum_2026" \
  -d '{
    "user_id": "d2b3c4d5-e6f7-8901-bcde-f23456789012",
    "application_id": "c1a2b3d4-e5f6-7890-abcd-ef1234567890",
    "plan_id": "f3c4d5e6-f7a8-9012-cdef-345678901234",
    "expires_at": "2027-11-28T00:00:00Z"
  }'
```

---

## 4. Referencias y Enlaces Cruzados
- [[tabulatum-system|Índice Central del Proyecto Tabulatum System]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/Arquitectura/Arquitectura-del-Sistema|Documento Maestro de Arquitectura y Diseño del Sistema]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/ADR/ADR 001 - Blindaje-Seguridad-y-Sesiones|ADR 001 — Blindaje de Seguridad, RBAC y Sesiones]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/Specs/Spec - Mejoras-del-Sistema|Spec — Mejoras del Sistema]]
