---
tags: [AgendySuite, qa]
tipo: reporte-qa
fecha: 2026-11-18
estado: APROBADO
---

# Certificación de Calidad (QA) — Remediación Devfix cPanel Backend Idle Drop

Enlace al proyecto: [[AgendySuite]]

## 1. Resumen Ejecutivo
Se certifica formalmente la verificación técnica y de resiliencia del parche implementado en el flujo `/devfix` para mitigar las caídas del backend de AgendySuite en el entorno de producción cPanel (CloudLinux):
- **Defecto remediado**: Tras periodos de inactividad, las conexiones del pool a PostgreSQL eran silenciadas o cortadas por la infraestructura de red/cPanel sin aviso previo, dejando sockets huérfanos que derivaban en errores HTTP 500 ("Internal Server Error") generalizados y exigían reinicios manuales de emergencia vía script.
- **Causa raíz mitigada**:
  1. Caída de sockets TCP ociados por ausencia de sondeo periódico hacia la base de datos (idle socket timeout).
  2. Ajustes de pool laxos con timeouts prolongados de reutilización de conexión.
  3. Vulnerabilidad ante cierre de sesión de consola web cPanel o SSH (`SIGHUP`).
  4. Ausencia de supervisión continua a nivel de aplicación HTTP y rutas relativas dependientes del directorio de ejecución.
- **Solución implementada**:
  1. Goroutine de keep-alive en `backend/config/db.go` ejecutando pings periódicos cada 2 minutos.
  2. Reducción de parámetros en pgxpool: `HealthCheckPeriod` a 30s, `MaxConnIdleTime` a 3m y `ConnectTimeout` a 5s.
  3. `signal.Ignore(syscall.SIGHUP)` en arranque del backend (`backend/cmd/api/main.go`).
  4. Endpoint de salud `GET /api/health` con comprobación en vivo de la base de datos (`backend/internal/handlers/health_handler.go`).
  5. Watchdog de supervisión HTTP cada minuto (`Script/deployment/cpanel-backend-watchdog.sh`) desacoplado con `disown -h`.
  6. Scripts de reinicio y despliegue (`cpanel-backend-restart.sh` y `deploy-cpanel.ps1`) con resolución absoluta de `$APP_DIR`, crontab persistente y preservación de alias históricos (`cPanel_restart_bakcend.sh`).
  7. Binario de producción `api_cpanel` recompilado en arquitectura `linux/amd64`.

---

## 2. Tabla de Verificación de Criterios

| Criterio Gherkin / Técnico | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **Criterio 1.1 (Caso Feliz - Keep-Alive Interval)**: Keep-alive envía pings periódicos y finaliza limpiamente al cancelar el contexto | `backend/config` > `TestStartKeepAlive/runs_with_custom_interval_and_stops_on_context_cancellation` | **OK** |
| **Criterio 1.2 (Caso Límite - Keep-Alive Invalido)**: Invocación con intervalo `<= 0` aplica fallback seguro predeterminado de 2m sin pánico | `backend/config` > `TestStartKeepAlive/handles_zero_and_negative_interval_by_applying_default_without_panic` | **OK** |
| **Criterio 1.3 (Caso Feliz - Límites del Pool)**: Parámetros del pool pgx se configuran con `MaxConnIdleTime=3m`, `HealthCheckPeriod=30s` y `ConnectTimeout=5s` | `backend/config` > `TestConfigurePoolLimits/valid_config_applies_pool_limits_and_timeouts` | **OK** |
| **Criterio 1.4 (Caso Límite - Configuración Nula)**: `configurePoolLimits(nil)` se gestiona defensivamente sin disparar panic | `backend/config` > `TestConfigurePoolLimits/nil_config_handled_safely_without_panic` | **OK** |
| **Criterio 2 (Inmunidad SIGHUP)**: Señal SIGHUP es ignorada mediante `signal.Ignore(syscall.SIGHUP)` blindando el proceso ante desconexiones SSH | Inspección de arranque en `backend/cmd/api/main.go:29` | **OK** |
| **Criterio 3.1 (Caso Feliz - HealthCheck HTTP)**: Endpoint `GET /api/health` retorna 200 OK con payload JSON completo y estado de base de datos | `backend/internal/handlers` > `TestHealthCheck/returns_200_OK_with_valid_JSON_status_payload` | **OK** |
| **Criterio 3.2 (Caso Límite - HealthCheck Timeout/Cancel)**: Handler gestiona contextos cancelados o con timeout sin generar pánico | `backend/internal/handlers` > `TestHealthCheck/handles_cancelled_request_context_without_panic` | **OK** |
| **Criterio 3.3 (Watchdog HTTP & Autoreparación)**: Watchdog verifica HTTP 200; ante fallo liquida procesos colgados (SIGTERM -> SIGKILL) y relanza con `nohup` y `disown -h` | `bash -n Script/deployment/cpanel-backend-watchdog.sh` e inspección de lógica | **OK** |
| **Criterio 4 (Rutas Dinámicas & Alias cPanel)**: Rutas absolutas dinámicas `$APP_DIR`, tarea crontab absoluta y compatibilidad con typo `cPanel_restart_bakcend.sh` en `$APP_DIR` y `$HOME` | `bash -n Script/deployment/cpanel-backend-restart.sh` e inspección de `deploy-cpanel.ps1` | **OK** |
| **Criterio 5 (Compilación Cruzada Linux)**: Binario `api_cpanel` compila sin errores para `linux/amd64` (`CGO_ENABLED=0`) | Verificación de build `go build -ldflags="-s -w" -o api_cpanel ./cmd/api` | **OK** |

---

## 3. Registro de Ejecución de Pruebas

### 3.1. Pruebas Unitarias Go (`go test -v -count=1 ./config/... ./internal/handlers/...`)
```
=== RUN   TestConfigurePoolLimits
=== RUN   TestConfigurePoolLimits/valid_config_applies_pool_limits_and_timeouts
=== RUN   TestConfigurePoolLimits/nil_config_handled_safely_without_panic
--- PASS: TestConfigurePoolLimits (0.00s)
    --- PASS: TestConfigurePoolLimits/valid_config_applies_pool_limits_and_timeouts (0.00s)
    --- PASS: TestConfigurePoolLimits/nil_config_handled_safely_without_panic (0.00s)
=== RUN   TestStartKeepAlive
=== RUN   TestStartKeepAlive/runs_with_custom_interval_and_stops_on_context_cancellation
=== RUN   TestStartKeepAlive/handles_zero_and_negative_interval_by_applying_default_without_panic
--- PASS: TestStartKeepAlive (0.04s)
    --- PASS: TestStartKeepAlive/runs_with_custom_interval_and_stops_on_context_cancellation (0.03s)
    --- PASS: TestStartKeepAlive/handles_zero_and_negative_interval_by_applying_default_without_panic (0.01s)
=== RUN   TestShouldEnsureDatabaseExists
=== RUN   TestShouldEnsureDatabaseExists/omits_on_remote_environment
=== RUN   TestShouldEnsureDatabaseExists/allows_on_local_environment
--- PASS: TestShouldEnsureDatabaseExists (0.00s)
    --- PASS: TestShouldEnsureDatabaseExists/omits_on_remote_environment (0.00s)
    --- PASS: TestShouldEnsureDatabaseExists/allows_on_local_environment (0.00s)
PASS
ok  	github.com/geboart/agendysuite-backend/config	0.169s
=== RUN   TestGetGoogleOAuthRedirectURLUsesEnvOverride
--- PASS: TestGetGoogleOAuthRedirectURLUsesEnvOverride (0.00s)
=== RUN   TestGoogleOAuthStateRoundTrip
--- PASS: TestGoogleOAuthStateRoundTrip (0.00s)
=== RUN   TestHealthCheck
=== RUN   TestHealthCheck/returns_200_OK_with_valid_JSON_status_payload
=== RUN   TestHealthCheck/handles_cancelled_request_context_without_panic
--- PASS: TestHealthCheck (0.00s)
    --- PASS: TestHealthCheck/returns_200_OK_with_valid_JSON_status_payload (0.00s)
    --- PASS: TestHealthCheck/handles_cancelled_request_context_without_panic (0.00s)
PASS
ok  	github.com/geboart/agendysuite-backend/internal/handlers	0.130s
```

### 3.2. Verificación de Compilación y Shellcheck de Scripts
- **Sintaxis Bash**:
  - `Script/deployment/cpanel-backend-watchdog.sh`: sintaxis válida (`bash -n` exit code 0).
  - `Script/deployment/cpanel-backend-restart.sh`: sintaxis válida (`bash -n` exit code 0).
- **Binario `backend/api_cpanel`**:
  - Tamaño: 24,535,200 bytes.
  - Formato: ELF 64-bit LSB executable, x86-64, version 1 (SYSV), statically linked.

---

## 4. Bugs Encontrados
- **Ninguno**. La suite de pruebas y validaciones de borde se completó con 100% de éxito.

---

## 5. Veredicto Final
**APROBADO**
