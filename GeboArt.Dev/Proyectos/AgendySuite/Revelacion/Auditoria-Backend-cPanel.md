---
tags: [agendysuite, backend, go, cpanel, revelacion, auditoria-tecnica]
tipo: auditoria-backend
proyecto: AgendySuite
fase: revelacion
fecha: 2026-11-18
referencia: "[[Auditoria-Arquitectura-cPanel]]"
autor: "Backend Developer"
---

# Auditoría Técnica del Backend en Go: Estabilidad, Rendimiento y Seguridad para cPanel

- **Proyecto**: [[AgendySuite]]
- **Componente**: Backend en Go (`backend/cmd/api`, `backend/config`, `backend/internal`)
- **Fase**: Metodología RESPIRA® - Etapa R (Revelación / Diagnóstico Backend)
- **Estado**: Dictamen Técnico y Plan de Remediación

---

## 1. Diagnóstico de Causa Raíz: Error de Conexión a PostgreSQL (Puerto 5433)

### 1.1. Trazabilidad del Fallo
El error observado durante la inicialización del backend:
```text
Error preparando la base de datos para Development: no se pudo asegurar la existencia de la base de datos agendysuite_dev: failed to connect to user=postgres database=postgres: [::1]:5433 (localhost): dial error: dial tcp [::1]:5433: connectex: No connection could be made because the target machine actively refused it.
```

### 1.2. Análisis Forense de Causa Raíz (RCA)
1. **Discrepancia de Puertos y Archivos de Configuración (`.env.others` vs `.env`)**:
   - En el archivo `backend/.env.others`, las URLs de conexión local quedaron configuradas históricamente hacia el puerto `5433`:
     ```properties
     LOCAL_DATABASE_URL_PRODUCCION=host=localhost port=5433 user=postgres ... dbname=agendysuite
     LOCAL_DATABASE_URL_CERTIFICACION=host=localhost port=5433 user=postgres ... dbname=agendysuite_cert
     ```
   - Sin embargo, la instancia local de PostgreSQL en el entorno Windows del desarrollador está escuchando en el puerto estándar `5432` (`0.0.0.0:5432` y `[::]:5432`). En el puerto `5433` no hay ningún proceso o contenedor en escucha.
   - En Go (`pgxpool` / `net.Dial`), cuando se especifica `localhost`, el resolver resuelve prioritariamente la dirección IPv6 de loopback `[::1]`. Al no haber demonio escuchando en `[::1]:5433`, el sistema operativo emite el error Winsock `10061 (WSAECONNREFUSED / connectex: No connection could be made because the target machine actively refused it)`.

2. **Acoplamiento de `ensureDatabaseExists()` en Arranque Local**:
   - En `backend/config/db.go`, la función `ConnectDB()` ejecuta:
     ```go
     if shouldEnsureDatabaseExists(startupEnv) {
         if err := ensureDatabaseExists(activeDSN); err != nil {
             log.Fatalf("Error preparando la base de datos para %s: %v", activeProfile, err)
         }
     }
     ```
   - `shouldEnsureDatabaseExists()` retorna `true` cuando `STARTUP_ENVIRONMENT=LOCAL`.
   - `ensureDatabaseExists()` intenta conectarse a la base de mantenimiento `database=postgres` como usuario administrativo para ejecutar `SELECT EXISTS (SELECT 1 FROM pg_database WHERE datname = $1)` y `CREATE DATABASE`.

3. **Incompatibilidad Crítica con cPanel / Hosting Compartido**:
   - **Ausencia de Superusuario**: En cPanel, los usuarios de hosting no tienen privilegios de superusuario (`postgres`) ni acceso a la base de datos `postgres`.
   - **Prefijos Obligatorios**: Las bases de datos en cPanel exigen el prefijo de la cuenta (e.g. `buysnmsw_agendysuite`) y deben crearse mediante la interfaz de cPanel o cPanel UAPI/cPanel CLI, nunca mediante DDL arbitrario desde la conexión de la app.
   - **Gestión por Socket Unix o Loopback 5432**: En servidores cPanel donde PostgreSQL está habilitado, el servicio corre en `127.0.0.1:5432` o a través del socket Unix `/var/run/postgresql/.s.PGSQL.5432` (o `/tmp/.s.PGSQL.5432`).
   - **Mecanismo de Desactivación**: Si en cPanel no se define explícitamente `STARTUP_ENVIRONMENT=REMOTO`, el backend asume por defecto `LOCAL` e intenta conectarse a `postgres:5432`, provocando un fallo catastrófico en el arranque (`FATAL: database "postgres" does not exist` o `permission denied`).

---

## 2. Auditoría de Estabilidad del Backend en Go

### 2.1. Gestión del Pool de Conexiones SQL (`pgxpool`)
**Diagnóstico**:
- En `backend/config/db.go`, la inicialización del pool utiliza la configuración mínima devuelta por `pgxpool.ParseConfig(activeDSN)` sin parametrizar límites:
  ```go
  config, err := pgxpool.ParseConfig(activeDSN)
  // ... NO se configuran MaxConns, MinConns, MaxConnLifetime, MaxConnIdleTime ...
  pool, err := pgxpool.NewWithConfig(context.Background(), config)
  ```
- Por defecto, `pgxpool` establece un `MaxConns` de `max(4, runtime.NumCPU())`, sin límite de tiempo de vida (`MaxConnLifetime = 0`), sin descarte de conexiones ociosas (`MaxConnIdleTime = 0`) ni chequeo periódico de salud (`HealthCheckPeriod = 0`).

**Impacto en cPanel / CloudLinux**:
- En hosting compartido, el servidor PostgreSQL suele tener un `max_connections` global restringido (e.g. 50-100 conexiones compartidas entre todas las cuentas del servidor).
- Si el backend reinicia repetidamente por watchdog o recibe picos de carga, conexiones huérfanas o no reutilizadas agotarán la cuota de conexiones permitida por el hosting (`FATAL: sorry, too many clients already`).
- Los cortafuegos y el kernel de CloudLinux cierran silenciosamente sockets TCP inactivos tras periodos de inactividad, lo que causa errores `connection reset by peer` o `broken pipe` en peticiones entrantes si no existe un `HealthCheckPeriod` activo.

**Recomendación de Código**:
Configurar explícitamente el pool en `backend/config/db.go`:
```go
config.MaxConns = 15                  // Máximo de conexiones para respetar límites de cPanel
config.MinConns = 2                   // Conexiones mínimas en caliente
config.MaxConnLifetime = 30 * time.Minute // Reciclar conexiones para evitar fugas en el servidor
config.MaxConnIdleTime = 5 * time.Minute  // Cerrar conexiones ociosas
config.HealthCheckPeriod = 1 * time.Minute // Ping preventivo para evitar sockets rotos
```

---

### 2.2. Servidor HTTP: Timeouts y Prevención de DoS / Slowloris
**Diagnóstico**:
- En `backend/cmd/api/main.go` (líneas 229-238), el servidor HTTP se levanta directamente con:
  ```go
  if err := http.ListenAndServe(listenAddr, r); err != nil {
      // ...
  }
  ```
- `http.ListenAndServe` utiliza la estructura `http.Server` por defecto con **todos los timeouts en 0 (infinitos)**:
  - `ReadTimeout = 0`
  - `ReadHeaderTimeout = 0`
  - `WriteTimeout = 0`
  - `IdleTimeout = 0`

**Impacto en cPanel / CloudLinux**:
- **Vulnerabilidad Slowloris**: Clientes que abran conexiones TCP y transmitan bytes de cabecera a velocidad extremadamente lenta mantendrán sockets abiertos indefinidamente.
- **Agotamiento de Entry Processes (EP)**: CloudLinux impone un límite de Entry Processes concurrentes (generalmente 20 a 40). Las conexiones colgadas sin timeout consumen este límite en minutos, provocando el error `503 Service Temporarily Unavailable` para todos los usuarios del sitio.
- **Excepción para Streaming SSE**: El backend expone rutas de Server-Sent Events (`/api/notificaciones/stream` y `/api/auditoria/stream`). Un `WriteTimeout` global agresivo cortaría arbitrariamente estas conexiones de streaming. Por ende, debe implementarse `http.Server` con `ReadHeaderTimeout`, `ReadTimeout` e `IdleTimeout`, permitiendo el streaming continuo en SSE mediante el uso de `http.ResponseController` o deshabilitando el deadline de escritura para dichos endpoints específicos.

**Recomendación de Código**:
```go
srv := &http.Server{
    Addr:              listenAddr,
    Handler:           r,
    ReadHeaderTimeout: 5 * time.Second,  // Protección contra Slowloris
    ReadTimeout:       15 * time.Second, // Tiempo límite para lectura completa del payload
    WriteTimeout:      60 * time.Second, // Timeout estándar (SSE gestionará su propio deadline)
    IdleTimeout:       120 * time.Second,
    MaxHeaderBytes:    1 << 20,          // 1 MB máximo en cabeceras
}
```

---

### 2.3. Graceful Shutdown (Apagado Seguro del Proceso)
**Diagnóstico**:
- En `backend/cmd/api/main.go`, el proceso no captura señales del sistema operativo (`SIGINT`, `SIGTERM`).
- En el script de despliegue y watchdog de cPanel (`cpanel-backend-restart.sh` y `cpanel-backend-watchdog.sh`), los procesos previos se detienen con:
  ```bash
  pkill -9 -f "api_cpanel" 2>/dev/null || true
  ```
- La señal `SIGKILL (-9)` termina inmediatamente el proceso sin dar oportunidad a cerrar transacciones abiertas, vaciar buffers de logs ni liberar pools de conexiones.

**Impacto**:
- Si el reinicio ocurre mientras se está emitiendo una factura electrónica hacia la DGII o firmando un XML, la base de datos puede quedar en estado inconsistente o con bloqueos de tabla pendientes.
- Las tareas en segundo plano (como la sincronización del catálogo RNC) se interrumpen de forma abrupta, dejando ficheros temporales o registros parciales.

**Recomendación de Código**:
Implementar captura de señales con `signal.Notify`:
```go
stopChan := make(chan os.Signal, 1)
signal.Notify(stopChan, os.Interrupt, syscall.SIGTERM)

go func() {
    if err := srv.ListenAndServe(); err != nil && !errors.Is(err, http.ErrServerClosed) {
        log.Fatalf("Error en servidor HTTP: %v", err)
    }
}()

<-stopChan
log.Println("Señal de apagado recibida. Iniciando Graceful Shutdown...")

shutdownCtx, cancelShutdown := context.WithTimeout(context.Background(), 15*time.Second)
defer cancelShutdown()

// Detener recepción de peticiones y drenar activas
if err := srv.Shutdown(shutdownCtx); err != nil {
    log.Printf("Error durante Shutdown del servidor HTTP: %v", err)
}

// Cancelar contextos de fondo (DGII sync, etc.)
cancelDGII()

// Cerrar pools de base de datos
config.DB.Close()
log.Println("Servidor cerrado ordenadamente.")
```

---

### 2.4. Manejo de Pánicos y Middleware de Recuperación
**Diagnóstico**:
- **Enrutador HTTP**: Chi incluye `middleware.Recoverer` en la raíz (línea 44 de `main.go`), lo cual protege adecuadamente las rutas HTTP convencionales devolviendo un error 500 en lugar de abortar el proceso.
- **Goroutines Huérfanas**: En `cmd/api/main.go:192`, la sincronización automática del catálogo RNC corre en una goroutine desprotegida:
  ```go
  go func() {
      // Si ocurre un panic aquí dentro, TODO el proceso de la API crashea inmediatamente.
      runSync := func() { ... }
  }()
  ```
- **Falta de `middleware.RealIP`**: Chi no tiene activado `middleware.RealIP`. En cPanel, dado que todo el tráfico pasa por el Reverse Proxy de Apache (`mod_proxy`), `r.RemoteAddr` registra siempre `127.0.0.1`. Esto distorsiona la auditoría de seguridad y anula cualquier capacidad de rate limiting por IP de cliente.

---

### 2.5. Autenticación JWT: Invalidación Masiva por Clave Efímera en Memoria
**Diagnóstico**:
- En `backend/internal/middleware/jwt.go` (líneas 15-20):
  ```go
  var JwtSecret []byte

  func init() {
      JwtSecret = make([]byte, 32)
      _, _ = rand.Read(JwtSecret)
  }
  ```
- Cada vez que el binario de Go arranca, se genera una clave secreta aleatoria en memoria RAM.

**Impacto Crítico en cPanel**:
- En cPanel, el cron ejecuta `cPanel_backend_watchdog.sh` cada minuto. Si la memoria LVE supera el límite o el proceso es reciclado, el backend se reinicia automáticamente.
- Al reiniciar, la clave en memoria se destruye y se genera una nueva.
- **Consecuencia**: Todos los usuarios conectados sufren un cierre de sesión forzado inmediato (`401 Unauthorized - Invalid token`). Esto degrada severamente la experiencia de usuario en producción.

**Recomendación de Código**:
Leer una variable persistente `JWT_SECRET` (o derivarla de `ENCRYPTION_KEY`) desde las variables de entorno, y usar la generación aleatoria únicamente como fallback de desarrollo.

---

### 2.6. Proceso de Compilación Cruzada para Linux (cPanel / CloudLinux)
**Diagnóstico**:
- En `Script/deployment/deploy-cpanel.ps1` (líneas 186-188):
  ```powershell
  $env:GOOS = "linux"
  $env:GOARCH = "amd64"
  go build -o api_cpanel ./cmd/api
  ```
- No se establece `$env:CGO_ENABLED = "0"`.
- No se pasan flags de optimización de binario (`-ldflags="-s -w"`).

**Riesgos y Oportunidades**:
- **GLIBC Mismatch**: Si la máquina local del desarrollador tiene instalado GCC/MinGW, Go intentará vincular dinámicamente bibliotecas del sistema operativo anfitrión. Si la versión de GLIBC del host de compilación es superior a la de CloudLinux/CentOS en cPanel, el binario fallará en el servidor con:
  `/lib64/libc.so.6: version 'GLIBC_2.34' not found`.
- **Tamaño del Binario**:
  - Compilación estándar: **32.07 MB**.
  - Compilación estática con `-ldflags="-s -w"`: **24.50 MB** (Ahorro de ~24% de espacio en disco, arranque más veloz en entornos con I/O restringido por CloudLinux LVE).

---

### 2.7. Estado de la Suite de Pruebas y Deuda Técnica en `backend/`
**Diagnóstico**:
1. Al ejecutar `go test ./...` en el backend, la ejecución general falla debido a archivos script sueltos en el paquete raíz:
   - `backend/script.go`, `backend/script2.go`, `backend/script3.go`, `backend/test_db_conf.go` tienen `package main` en el directorio raíz de backend, colisionando entre sí.
   - En `backend/cmd/`, existen archivos dispersos (`migrate_factura_validez.go`, `test.go`, `test2.go`, etc.) que también redeclaran `main`.
   - `backend/cmd/dgii-e-cf-generator/main.go` presenta errores de compilación por inconsistencia de tipos `*int` vs `int`.
2. Los paquetes modulares del núcleo sí compilan y pasan pruebas exitosamente:
   - `internal/dgii`: **PASS (0.902s)**
   - `internal/handlers`: **PASS (0.155s)**
   - `internal/services`: **PASS (0.132s)**
   - `pkg/cache`: **PASS (0.381s)**
   - `pkg/crypto`: **PASS (0.340s)**

---

## 3. Matriz de Hallazgos y Severidad

| ID | Componente | Hallazgo Técnico | Severidad | Impacto |
|---|---|---|---|---|
| **BK-01** | `config/db.go` | Error de conexión a puerto `5433` por desalineación con `.env.others` y fallback IPv6 en `ensureDatabaseExists()`. | **Bloqueante** | Falla el arranque en local si Postgres no corre en 5433; colapso en cPanel si `STARTUP_ENVIRONMENT` no es `REMOTO`. |
| **BK-02** | `middleware/jwt.go` | `JwtSecret` generado con `crypto/rand` en cada arranque sin persistencia en `.env`. | **Alta** | Cierre masivo de sesiones de usuarios en cada reinicio del watchdog en cPanel. |
| **BK-03** | `cmd/api/main.go` | Servidor HTTP con `http.ListenAndServe` sin timeouts (`ReadTimeout`, `WriteTimeout`, `IdleTimeout`). | **Alta** | Vulnerabilidad DoS/Slowloris y consumo de Entry Processes (EP) en CloudLinux. |
| **BK-04** | `cmd/api/main.go` | Ausencia de Graceful Shutdown (`SIGINT`, `SIGTERM`) y uso de `pkill -9` en scripts. | **Alta** | Corrupción potencial de transacciones y terminación abrupta de llamadas DGII. |
| **BK-05** | `config/db.go` | Pool de conexiones `pgxpool` sin límites (`MaxConns`, `MaxConnLifetime`, `HealthCheckPeriod`). | **Media** | Agotamiento del pool compartido de cPanel y errores de socket roto por inactividad. |
| **BK-06** | `deploy-cpanel.ps1` | Falta de `CGO_ENABLED=0` y `-ldflags="-s -w"` en el script de compilación para cPanel. | **Media** | Riesgo de incompatibilidad GLIBC en Linux y binario un 24% más pesado de lo necesario. |
| **BK-07** | `cmd/api/main.go` | Goroutines de fondo (sincronización RNC) sin protección contra panics; falta de `middleware.RealIP`. | **Media** | Caída del daemon por panic no atrapado y registro de `127.0.0.1` en auditorías. |
| **BK-08** | Raíz `backend/` | Scripts sueltos con `package main` impidiendo la ejecución limpia de `go test ./...`. | **Baja** | Deuda técnica e imposibilidad de correr CI automatizado con `go test ./...`. |

---

## 4. Plan de Acción de Código (Backend Remediation Roadmap)

### Fase 1: Estabilización de Configuración y Base de Datos (Inmediato)
1. **Saneamiento de Variables `.env`**:
   - Estandarizar `.env.others` y `.env.example` al puerto `5432` por defecto.
   - Garantizar que en `.env.cpanel` se mantenga `STARTUP_ENVIRONMENT=REMOTO` y `DATABASE_PROFILE=Production`.
2. **Hardening de `config/db.go`**:
   - Aplicar límites de conexiones al pool de `pgxpool`:
     `MaxConns = 15`, `MinConns = 2`, `MaxConnLifetime = 30m`, `MaxConnIdleTime = 5m`, `HealthCheckPeriod = 1m`.
   - Si `startupEnv == StartupEnvironmentRemote`, asegurar que jamás se invoque lógica administrativa de bases de datos.

### Fase 2: Robustecimiento del Servidor HTTP y Sesiones
1. **Persistencia de `JWT_SECRET`**:
   - Modificar `backend/internal/middleware/jwt.go` para cargar `JWT_SECRET` desde el entorno o derivarlo de `ENCRYPTION_KEY`.
2. **Servidor HTTP con Timeouts y Graceful Shutdown**:
   - Reemplazar `http.ListenAndServe` en `cmd/api/main.go` por una instancia `&http.Server{}` con timeouts de seguridad.
   - Incorporar canal de señales (`os.Interrupt`, `syscall.SIGTERM`) con ventana de drenado de 15 segundos antes de `config.DB.Close()`.
   - Incorporar `middleware.RealIP` en el router Chi.
   - Envolver las goroutines en segundo plano (sincronización DGII) en bloques con `defer func() { if r := recover(); r != nil { ... } }()`.

### Fase 3: Optimización del Pipeline de Despliegue a cPanel
1. **Compilación Estática y Limpia**:
   - Actualizar `Script/deployment/deploy-cpanel.ps1` para forzar `$env:CGO_ENABLED = "0"` y compilar con `-ldflags="-s -w"`.
2. **Reinicio Seguro en Watchdog**:
   - Modificar `cpanel-backend-restart.sh` para enviar primero `SIGTERM` (`kill -15`), esperar 3 segundos para el graceful shutdown, y solo usar `SIGKILL` como último recurso si el proceso no finalizó.

### Fase 4: Limpieza de Deuda Técnica y Pruebas Unitarias
1. Mover scripts temporales (`script.go`, `script2.go`, etc.) a un directorio aislado `backend/tools/` o `backend/cmd/tools/`.
2. Añadir tests unitarios ejecutables para:
   - Carga y normalización de perfiles de base de datos (`config/db_test.go`).
   - Generación y validación de tokens JWT persistentes (`internal/middleware/jwt_test.go`).
   - Timeouts y graceful shutdown del servidor.
