---
tags: [tabulatum-system, implementacion, backend]
tipo: entrega-implementacion
proyecto: tabulatum-system
fecha: 2026-11-27
autor: "backend-dev"
adr_referencia: "[[ADR 001 - Blindaje-Seguridad-y-Sesiones]]"
estado: completado
---

# Entrega de Implementación: Blindaje de Seguridad, RBAC, Sesiones Duales y Resiliencia

## Resumen Ejecutivo

Se completó al 100% la implementación técnica backend estipulada en el ADR 001 para `tabulatum-system`, ejecutando las 5 tareas arquitectónicas con pruebas automatizadas integrales en verde.

## Tareas Implementadas

1. **Migración SQLx y Modelos de Datos (`migrations/20261127000001_security_hardening.sql`, `src/models.rs`)**:
   - Adición de columna `role` a `users` con restricción de chequeo (`'user'`, `'admin'`, `'superadmin'`) e índice optimizado.
   - Creación de tabla `refresh_tokens` con hash criptográfico SHA-256 único, linaje de familia (`family_id`), fecha de expiración e invalidación (`revoked_at`).
   - Actualización de entidades en `src/models.rs`: `User` con `role`, `JwtClaims` con `role` y `token_type`, entidad `RefreshToken` y DTOs tipados (`RefreshTokenRequest`, `RefreshTokenResponse`, `LogoutRequest`).

2. **Middleware RBAC Administrativo (`src/middleware/admin_auth.rs`)**:
   - Interceptor en Axum aplicado jerárquicamente a todas las rutas bajo `/api/v1/admin/*`.
   - Soporte dual: validación de `Authorization: Bearer <jwt>` requiriendo rol `superadmin` verificado criptográficamente y contrastado contra PostgreSQL (`is_active = true` AND `role = 'superadmin'`), o bypass de clave maestra con header `X-Admin-Key` sincronizado con `ADMIN_MASTER_KEY`.
   - Respuestas de error HTTP 401 Unauthorized y HTTP 403 Forbidden estructuradas según especificación.

3. **Flujo de Autenticación Dual y Rotación de Sesiones (`src/handlers/auth.rs`)**:
   - `POST /api/v1/auth/login`: Emisión dual de Access Token JWT (15 minutos / 900s) y Refresh Token criptográfico de 256 bits (64 caracteres hex generados con CSPRNG), persistiendo su hash SHA-256 en base de datos.
   - `POST /api/v1/auth/refresh`: Rotación de refresh token manteniendo el linaje `family_id`. Incorpora **detección activa de reuso**: si se presenta un token ya revocado, se invalida toda la familia de sesiones inmediatamente.
   - `POST /api/v1/auth/logout`: Revocación del token de refresco y su familia asociada.

4. **Limitador de Tasa Multicapa en Memoria (`src/middleware/rate_limit.rs`)**:
   - Implementación token-bucket/ventana deslizante con purga periódica automática de claves inactivas (> 5 min).
   - Rate limit en `/api/v1/auth/login` (5 req/min por IP) y `/api/v1/auth/refresh` (10 req/min por IP).
   - Rate limit en `/api/v1/telemetry/logs` (60 req/min por `X-API-Key`).
   - Inyección de cabeceras estándar `X-RateLimit-Limit`, `X-RateLimit-Remaining` y `Retry-After: 60` ante HTTP 429.

5. **Graceful Shutdown Coordinado y Resiliencia de Telemetría (`src/workers.rs`, `src/main.rs`)**:
   - Captura de señales del sistema operativo (`SIGINT`, `SIGTERM`, `Ctrl+C`).
   - `axum::serve(listener, app).with_graceful_shutdown(shutdown_signal())`.
   - Coordinación mediante `CancellationToken`: al apagarse el servidor HTTP, se cierra el canal MPSC y el worker de logs drena la totalidad de los mensajes encolados, ejecutando un `flush_logs` final a PostgreSQL sin descartar registros.

## Matriz de Pruebas Automatizadas

| Archivo de Prueba | Escenarios Validados | Resultado |
| :--- | :--- | :---: |
| `tests/admin_auth_test.rs` | Rechazo 401 sin cabeceras, rechazo 403 con usuario regular, aceptación 201 con `superadmin` y con `X-Admin-Key` | **4/4 PASS** |
| `tests/token_lifecycle_test.rs` | Emisión dual (15m/7d), rotación exitosa, detección de reuso e invalidación de familia, revocación por logout | **2/2 PASS** |
| `tests/rate_limiting_test.rs` | Intentos 1..5 permitidos, 6to intento bloqueado con 429 y `Retry-After`, aislamiento de IP | **1/1 PASS** |
| `tests/graceful_shutdown_test.rs` | Ingesta de 100 logs remanentes en canal MPSC, interrupción y verificación de persistencia completa en BD | **1/1 PASS** |
| **Total** | **8 pruebas de integración automatizadas** | **100% PASS** |

## Archivos Modificados y Creados

- `Cargo.toml` / `Cargo.lock`: Actualización a `sqlx 0.8`, adición de `sha2`, `hex`, `tokio-util`, `tower` y dependencias de test.
- `.env`: Variables `ADMIN_MASTER_KEY`, `ACCESS_TOKEN_EXPIRATION_SECONDS`, `REFRESH_TOKEN_EXPIRATION_DAYS`.
- `migrations/20261127000001_security_hardening.sql`: Migración de hardening RBAC y tabla `refresh_tokens`.
- `src/config.rs`: Lectura de parámetros de seguridad y expiración de tokens.
- `src/models.rs`: Modelos `RefreshToken`, `User` con rol, DTOs de refresh/logout y `JwtClaims` expandido.
- `src/middleware/admin_auth.rs`: Middleware RBAC con doble vía (`Bearer superadmin` y `X-Admin-Key`).
- `src/middleware/rate_limit.rs`: Limitador de tasa en memoria por IP y API Key.
- `src/middleware/mod.rs`: Módulo de exportación de middlewares.
- `src/handlers/auth.rs`: Handlers de login, refresh, logout y verify con rotación y detección de reuso.
- `src/handlers/admin.rs`: Creación de usuarios con validación de roles (`user`, `admin`, `superadmin`).
- `src/workers.rs`: Worker resiliente con drenaje final garantizado vía `CancellationToken`.
- `src/lib.rs` / `src/main.rs`: Ensamblado de rutas, capas de middleware y graceful shutdown.
- `tests/common/mod.rs`, `tests/admin_auth_test.rs`, `tests/token_lifecycle_test.rs`, `tests/rate_limiting_test.rs`, `tests/graceful_shutdown_test.rs`: Batería de pruebas de regresión e integración.
