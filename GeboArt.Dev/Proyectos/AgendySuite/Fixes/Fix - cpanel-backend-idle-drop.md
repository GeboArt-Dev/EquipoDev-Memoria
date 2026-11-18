---
tags: [AgendySuite, fix, devfix, code-review]
tipo: reporte-fix
fecha: 2026-11-18
estado: APROBADO
revisor: code-reviewer
qa_referencia: "[[QA - devfix-cpanel-backend-idle-drop]]"
---

# Reporte de Cierre Técnico — Fix: Resiliencia del Backend en cPanel ante Inactividad, Caídas de Sockets TCP y Recuperación Automática (Watchdog)

Enlace al proyecto: [[AgendySuite]]  
Enlace a QA: [[QA - devfix-cpanel-backend-idle-drop]]

> [FIX: devfix-cpanel-backend-idle-drop]

---

## 1. Resumen de la Intervención y Causa Raíz (RCA)

- **Incidente**: En el entorno de hosting compartido / CloudLinux (cPanel), el proceso del backend caía de forma recurrente tras periodos prolongados de inactividad o desconexiones de red, retornando respuestas HTTP 500 ("Internal Server Error") a las peticiones del frontend. La única vía de recuperación requería el reinicio manual por parte del operador ejecutando `sh cPanel_restart_backend.sh` (o el alias frecuente `sh cPanel_restart_bakcend.sh`).
- **Causas Raíz Identificadas**:
  1. *Desconexión silenciosa de sockets TCP en reposo*: Dispositivos intermedios de red, firewalls y CloudLinux cerraban silenciosamente los sockets TCP inactivos hacia PostgreSQL, dejando conexiones huérfanas en el pool sin validación proactiva previa a su uso.
  2. *Falta de sondeo activo (Keep-Alive) y parámetros del pool*: Ausencia de un latido regular entre el backend y la base de datos, sumado a tiempos de expiración y comprobación de salud laxos en `pgxpool`.
  3. *Terminación por cierre de sesión SSH/terminal (`SIGHUP`)*: Al cerrarse la consola de cPanel o sesión SSH tras tareas de mantenimiento, el proceso recibía `SIGHUP` y se detenía de forma no intencionada.
  4. *Falta de supervisor de salud HTTP y cron desacoplado*: No existía supervisión orientada a la disponibilidad del protocolo HTTP (`/api/health`) ni un mecanismo de auto-curación local que relanzara el servicio si el socket dejaba de responder.
  5. *Rutas relativas y dependencia del directorio de invocación*: Los scripts dependían de ser ejecutados en rutas fijas y no contemplaban el typo frecuente en el nombre del script de reinicio en `$HOME`.

---

## 2. Parche Auditado y Archivos Modificados

| Archivo | Intervención Realizada |
|---|---|
| `backend/config/db.go` | - Implementación de `StartKeepAlive(ctx, interval)` con sondeo ping periódico cada 2 minutos hacia la BD con timeout defensivo de 3s y captura de pánicos con `recover()`.<br>- Función `configurePoolLimits(cfg)` fijando `MaxConns=15`, `MinConns=2`, `MaxConnIdleTime=3m`, `HealthCheckPeriod=30s` y `ConnectTimeout=5s`.<br>- Tolerancia a fallos en `ensureDatabaseExists()` en entornos cPanel sin permisos de superusuario. |
| `backend/config/db_test.go` | - Tests unitarios: verificación de límites del pool (`TestConfigurePoolLimits`), manejo de configuración nula, ciclo de vida del ticker keep-alive (`TestStartKeepAlive`), intervalos negativos/cero y detección de entorno remoto (`TestShouldEnsureDatabaseExists`). |
| `backend/cmd/api/main.go` | - Inmunidad ante cierre de terminal mediante `signal.Ignore(syscall.SIGHUP)`.<br>- Inicialización limpia de `StartKeepAlive` con cancelación atada al ciclo de vida del proceso.<br>- Configuración de timeouts HTTP defensivos (`ReadHeaderTimeout: 5s`, `ReadTimeout: 15s`, `WriteTimeout: 60s`, `IdleTimeout: 120s`).<br>- Servidor HTTP desacoplado con soporte de *Graceful Shutdown* (`os.Interrupt`, `syscall.SIGTERM`) con periodo de gracia de 15s y cierre ordenado del pool de PostgreSQL.<br>- Restricción de escucha en `127.0.0.1` en entornos remotos vía `isRemoteEnv()`.<br>- Captura y recuperación de pánico con `recover()` en rutinas secundarias (sincronización DGII). |
| `backend/internal/handlers/health_handler.go` | - Endpoint `GET /api/health` con comprobación de estado de BD vía `Ping` con timeout de 3s, retornando HTTP 200 con payload estructurado o HTTP 503 si la BD no está disponible. |
| `backend/internal/handlers/health_handler_test.go` | - Tests unitarios para el endpoint de salud: formato de respuesta JSON, Content-Type, status 200 y manejo defensivo de contextos cancelados sin pánico. |
| `Script/deployment/cpanel-backend-watchdog.sh` | - Supervisor autónomo en Bash con `set -u` y rutas dinámicas absolutas (`$APP_DIR`).<br>- Verificación activa de disponibilidad HTTP con `curl -m 4` o `wget -T 4` contra `http://127.0.0.1:8089/api/health`.<br>- Si falla, eliminación de procesos colgados (SIGTERM -> SIGKILL) y reinicio desacoplado mediante `nohup` y `disown -h`. |
| `Script/deployment/cpanel-backend-restart.sh` | - Apagado limpio en cascada (SIGTERM seguido de SIGKILL si persiste).<br>- Registro idempotente en `crontab` sin duplicaciones usando rutas absolutas.<br>- Creación y sincronización automática de alias (`cPanel_restart_backend.sh` y `cPanel_restart_bakcend.sh`) en `$APP_DIR` y en `$HOME`.<br>- Validación post-reinicio contra el endpoint `/api/health`. |
| `Script/deployment/deploy-cpanel.ps1` | - Compilación estática Linux/amd64 (`CGO_ENABLED=0`, `ldflags="-s -w"`).<br>- Despliegue de binarios y scripts en subdirectorio `agendysuite_backend` y alias en `$HOME`. |
| `README.md` | - Documentación de la arquitectura de resiliencia, tareas cron de supervisión y comandos de reinicio. |

---

## 3. Auditoría de Seguridad, Concurrencia y Estándares

- **Concurrencia en Go**:
  - `recover()` en goroutines críticas (`StartKeepAlive`, DGII sync) para aislar posibles pánicos y evitar caídas totales del runtime.
  - Canales sincronizados (`serverErrors`, `shutdownSig`) con buffer unitario previniendo bloqueos de goroutines (*goroutine leaks*).
  - Gestión explícita de `time.Ticker` con `defer ticker.Stop()` evitando consumo acumulativo de timers.
  - Contextos con timeout estricto en I/O de red (`3s` en ping y salud, `15s` en apagado de servidor).
- **Seguridad en Scripts & Shell**:
  - `set -u` previene desvíos o ejecuciones inesperadas por variables vacías.
  - Saneamiento y parametrización de tareas en `crontab` evitando inyección de comandos o líneas duplicadas.
  - Rutas absolutas canónicas basadas en `dirname "$0"` desacopladas del `$PWD` desde donde el usuario invoque el script.
- **Aislamiento de Red**:
  - En entornos remotos (`STARTUP_ENVIRONMENT=remoto|production`), el backend se enlaza exclusivamente a `127.0.0.1`, impidiendo la exposición del puerto 8089 hacia la red pública de cPanel sin mediación de Apache/Nginx.

---

## 4. Evidencia de Verificación Técnica

- **Pruebas Automatizadas Go**:
  - `go test -v ./config ./internal/handlers ./internal/middleware`:
    - `TestConfigurePoolLimits`: **PASS**
    - `TestStartKeepAlive`: **PASS**
    - `TestShouldEnsureDatabaseExists`: **PASS**
    - `TestHealthCheck`: **PASS**
    - `TestInitJwtSecret`: **PASS**
    - **100% de tests unitarios pasando en verde**.
- **Validación de Scripts**:
  - `bash -n Script/deployment/cpanel-backend-watchdog.sh`: **Sintaxis Correcta (0 advertencias)**.
  - `bash -n Script/deployment/cpanel-backend-restart.sh`: **Sintaxis Correcta (0 advertencias)**.
- **Validación QA Previa**:
  - Certificación formal emitida como **APROBADO** por `qa-engineer` en `[[QA - devfix-cpanel-backend-idle-drop]]`.

---

## 5. Veredicto Final

# **LISTO PARA MERGE (APROBADO)**
