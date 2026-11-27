---
tags: [tabulatum-system, review]
tipo: code-review
proyecto: tabulatum-system
feature: Blindaje-Seguridad-y-Sesiones
fecha: 2026-11-27
referencia: "[[tabulatum-system]]"
spec_origen: "[[Spec - Mejoras-del-Sistema]]"
adr_origen: "[[ADR 001 - Blindaje-Seguridad-y-Sesiones]]"
qa_origen: "[[QA - Blindaje-Seguridad-y-Sesiones]]"
revisor: "Code Reviewer (code-reviewer)"
veredicto: "LISTO PARA MERGE"
---

# Code Review: Blindaje de Seguridad, Control de Acceso RBAC, Sesiones Seguras y Resiliencia de Telemetría

- **Proyecto**: [[tabulatum-system]]
- **Feature**: Blindaje-Seguridad-y-Sesiones
- **Revisor**: Code Reviewer (`code-reviewer`) - Equipo-Dev / TÊTE 360
- **Fecha**: 2026-11-27
- **Veredicto Definitivo**: **LISTO PARA MERGE** (Aprobado sin bloqueantes)

---

## 1. Resumen Ejecutivo de la Auditoría

Se auditó de forma exhaustiva la totalidad de los cambios introducidos en el repositorio `tabulatum-system` en relación con los contratos técnicos definidos en el `ADR 001 - Blindaje-Seguridad-y-Sesiones` y los resultados del informe de aseguramiento de calidad `QA - Blindaje-Seguridad-y-Sesiones`.

### Métricas de Verificación
- **Tests Automatizados**: 10 tests unitarios y de integración ejecutados con `cargo test`. Tasa de éxito: **100% (10 passed, 0 failed)** en 2.38s.
- **Linter & Análisis Estático**: `cargo clippy --all-targets` superado limpiamente con 0 errores.
- **Ausencia de `unwrap()` / `expect()`**: 0 incidencias en rutas de ejecución y handlers de producción (`src/handlers/`, `src/middleware/`, `src/workers.rs`). Únicamente presentes en inicialización del binario (`src/main.rs`, `src/config.rs`).
- **Alineación con DoD y ADR 001**: Cumplimiento del 100% en los 4 pilares arquitectónicos.

---

## 2. Auditoría Detallada por Pilar Técnico

### 2.1. Middleware de Autorización RBAC (`src/middleware/admin_auth.rs`)
- **Apego al ADR 001**: Implementado jerárquicamente sobre `/api/v1/admin/*`. Soporta autenticación dual:
  1. `Authorization: Bearer <jwt>`: Decodifica claims, verifica criptográficamente `role == "superadmin"` y valida en base de datos PostgreSQL que `users.is_active = true` y `users.role = 'superadmin'`.
  2. `X-Admin-Key`: Autenticación de emergencia y automatización validada contra `ADMIN_MASTER_KEY`.
- **Manejo de Errores Tipados**:
  - `401 UNAUTHORIZED` ante credencial ausente, token corrupto o expirado.
  - `403 FORBIDDEN` si el rol no es `superadmin` o si el usuario se encuentra inactivo.
- **Seguridad**: Previene Broken Object / Function Level Authorization (OWASP API1:2023 & API5:2023).

### 2.2. Gestión Criptográfica de Sesiones y Detección de Reuso (`src/handlers/auth.rs`)
- **Esquema Criptográfico**:
  - Generación de Refresh Tokens mediante CSPRNG del sistema operativo (`rand::rngs::OsRng.fill_bytes(&mut bytes)`). Cadena opaca de 256 bits (64 caracteres hex).
  - Almacenamiento exclusivo del digest criptográfico `SHA-256(raw_refresh_token)` con índice único en la tabla `refresh_tokens`. El token en claro jamás se almacena en base de datos.
- **Family Token Rotation & Reuso Malicioso**:
  - Cada llamada a `/api/v1/auth/refresh` revoca el token actual (`revoked_at = NOW()`) y emite un nuevo par preservando el mismo `family_id`.
  - Si un token revocado es presentado de nuevo, se activa la invalidación en cascada: `UPDATE refresh_tokens SET revoked_at = NOW() WHERE family_id = $1 AND revoked_at IS NULL`.
- **Ciclo de Vida y Logout**:
  - `/api/v1/auth/logout` invalida de inmediato la sesión y el linaje activo en base de datos.
  - Verificación activa en base de datos del estado del usuario (`is_active`) y de la suscripción (`status = 'active' AND expires_at > NOW()`) en cada refresco.

### 2.3. Robustez de Rate Limiting y Concurrencia (`src/middleware/rate_limit.rs`)
- **Algoritmo**: Limitador en memoria con Token Bucket desacoplado por IP (`/auth/login` a 5 req/min, `/auth/refresh` a 10 req/min) y por API Key (`/telemetry/logs` a 60 req/min).
- **Prevención de Fugas de Memoria (Memory Leaks)**:
  - Implementa un background task periódico con `tokio::spawn` e `interval(Duration::from_secs(60))` que purga atómicamente del `HashMap` cualquier entrada con inactividad superior a 300 segundos (`entry.last_seen < 5 min`).
- **Cabeceras Estándar**: Emite correctamente `X-RateLimit-Limit`, `X-RateLimit-Remaining` y `Retry-After: 60` junto con respuesta HTTP `429 Too Many Requests`.

### 2.4. Resiliencia Operativa y Graceful Shutdown (`src/main.rs`, `src/workers.rs`)
- **Captura de Señales**: Integración con `tokio::signal::ctrl_c` y `SIGTERM` (Unix).
- **Protocolo de Cierre Coordinado**:
  - El servidor Axum deja de aceptar nuevas conexiones HTTP (`with_graceful_shutdown`).
  - Activación de `cancel_token.cancel()` y cierre explícito del extremo emisor `drop(log_tx)`.
  - El worker `start_log_batch_worker` drena los logs pendientes mediante `try_recv()`, ejecuta un `flush_logs` final síncrono a PostgreSQL y confirma su salida.
  - Timeout de guarda de 10 segundos para prevenir deadlocks en el apagado.

---

## 3. Matriz de Hallazgos

| ID | Severidad | Ubicación | Descripción del Hallazgo | Impacto / Riesgo | Solución / Recomendación |
| :---: | :---: | :---: | :--- | :--- | :--- |
| **OBS-01** | Baja (No Bloqueante) | `src/middleware/admin_auth.rs:35` | Comparación de string directa `key_str == state.admin_master_key` | Ataque teórico de canal lateral por análisis de tiempos (timing attack) en microsegundos | En futuros sprints, adoptar comparación en tiempo constante (`subtle::ConstantTimeEq`) para la validación de `ADMIN_MASTER_KEY`. |
| **OBS-02** | Sugerencia (Clippy) | `src/workers.rs:68` | Uso de `buffer.drain(..).collect()` en lugar de `std::mem::take` | Asignación menor redundante de memoria en cada flush de logs | Adoptar `let batch = std::mem::take(buffer);` para reutilizar capacidad de vector prealocado. |

---

## 4. Conclusión y Veredicto Final

0 hallazgos bloqueantes detectados.

La implementación presenta un blindaje de seguridad riguroso, respeta estrictamente los contratos técnicos de base de datos y endpoints del `ADR 001`, y valida con tests verdes de integración la totalidad de los flujos críticos.

Veredicto Final: **LISTO PARA MERGE**
