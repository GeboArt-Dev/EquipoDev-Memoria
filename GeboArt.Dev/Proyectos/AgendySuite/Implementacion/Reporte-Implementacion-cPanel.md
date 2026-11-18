---
title: "Reporte de Implementación Técnica: Estabilización, Rendimiento y Seguridad cPanel"
proyecto: AgendySuite
fase: Implementación
rol: Backend Developer
fecha: 2026-11-18
estado: Completado
tags:
  - backend
  - cpanel
  - cloudlinux
  - postgresql
  - graceful-shutdown
  - jwt
---

# 🛡️ Reporte de Implementación Técnica: Backend Go en cPanel / CloudLinux

## 1. Resumen Ejecutivo

En cumplimiento de las directrices de arquitectura y estabilización para el despliegue del backend de **AgendySuite** bajo el entorno de hosting compartido **cPanel / CloudLinux**, se ha completado la implementación de los cinco pilares de seguridad, rendimiento y resiliencia en el backend Go (`github.com/geboart/agendysuite-backend`).

Todas las modificaciones fueron validadas localmente con pruebas unitarias en verde (`100% pass`) y compilación cruzada para Linux amd64 (`CGO_ENABLED=0`).

---

## 2. Detalle de Cambios por Componente

### 2.1. Optimización del Pool de Conexiones PostgreSQL (`backend/config/db.go`)
- **Límites de Conexión en `pgxpool.Config`**:
  * `MaxConns`: **15** (previene saturación de límites de procesos y conexiones concurrentes de PostgreSQL en cPanel).
  * `MinConns`: **2** (mantiene conexiones calientes para reducir latencia p95 en cold-starts).
  * `MaxConnLifetime`: **30m** (evita conexiones rancias).
  * `MaxConnIdleTime`: **5m** (libera descriptores de archivos inactivos).
  * `HealthCheckPeriod`: **1m** (mantiene vivos los sockets ante firewalls o límites LVE de CloudLinux).
- **Protección de Permisos y Entorno Remoto en `ensureDatabaseExists()`**:
  * Se omite de forma determinista si `STARTUP_ENVIRONMENT` es `"REMOTO"` o `"Production"`.
  * Si falla por ausencia de permisos de superusuario (común en PostgreSQL multi-tenant cPanel), se captura la excepción, se emite un log informativo no bloqueante y el backend continúa de inmediato a conectarse a la base de datos operativa de la aplicación.
- **Pruebas Automatizadas**: Añadido `backend/config/db_test.go` verificando límites de pool y omisión en remoto.

### 2.2. Estabilización de Sesiones y Secreto JWT (`backend/internal/middleware/jwt.go`)
- **Problema Corregido**: El backend generaba un secreto aleatorio con `crypto/rand` en cada arranque, lo que causaba la destrucción de todas las sesiones activas cada vez que el cron o watchdog reiniciaba el proceso.
- **Implementación**:
  * Se implementó `InitJwtSecret()` con jerarquía determinista:
    1. Variable de entorno `JWT_SECRET` (prioridad 1).
    2. Derivación criptográfica SHA-256 a partir de `ENCRYPTION_KEY` (prioridad 2, determinista y consistente entre reinicios).
    3. Clave estable por defecto para desarrollo (prioridad 3).
  * Eliminada la llamada a `rand.Read` en memoria.
  * Invocación automática en `init()` y re-sincronización explícita en `main.go` tras la carga del entorno.
- **Pruebas Automatizadas**: Añadido `backend/internal/middleware/jwt_test.go` cubriendo los 3 niveles de fallback y la firma/verificación de tokens JWT.

### 2.3. Configuración de Servidor HTTP y Timeouts de Seguridad (`backend/cmd/api/main.go`)
- **Reemplazo de `http.ListenAndServe` por `&http.Server{}`**:
  * `Addr`: Enlace a `127.0.0.1:puerto` (loopback cPanel seguro). En entorno `REMOTO`, si la dirección viene configurada como `0.0.0.0`, se reescribe forzosamente a loopback para no exponer puertos directamente sin pasar por Apache.
  * `ReadHeaderTimeout`: **5s** (mitigación contra ataques Slowloris).
  * `ReadTimeout`: **15s**.
  * `WriteTimeout`: **60s** (permite descargas de PDFs y sincronización DGII sin cortes prematuros).
  * `IdleTimeout`: **120s** (Keep-Alive optimizado).
- **Header de IP Real (`middleware.RealIP`)**:
  * Incorporado en el pipeline del enrutador Chi antes de la auditoría y logging para obtener la IP pública del cliente remitida por el reverse proxy Apache (`X-Forwarded-For` / `X-Real-IP`).
- **Tolerancia a Fallos en Goroutines en Segundo Plano**:
  * Protegida la goroutine de sincronización DGII y sus ciclos `runSync` con bloques `defer func() { if r := recover(); r != nil { ... } }()`. Un pánico transitorio en scraping/descarga DGII ya no derriba el servidor principal.

### 2.4. Apagado Limpio (Graceful Shutdown) (`backend/cmd/api/main.go`)
- Captura de señales del sistema operativo: `os.Interrupt` (SIGINT) y `syscall.SIGTERM`.
- Ventana de gracia de **15 segundos** para completar solicitudes HTTP en curso vía `srv.Shutdown(ctx)`.
- Cierre ordenado del pool de PostgreSQL vía `config.DB.Close()` liberando recursos del servidor de forma controlada.

### 2.5. Optimización de Compilación y Scripts de Despliegue
- **`Script/deployment/deploy-cpanel.ps1`**:
  * Configurado `$env:CGO_ENABLED = "0"` para garantizar un binario completamente estático sin dependencias de glibc del host de compilación.
  * Añadida bandera de optimización `-ldflags="-s -w"` para remover tablas de símbolos DWARF y debugging, reduciendo sustancialmente el peso del binario `api_cpanel`.
- **`Script/deployment/cpanel-backend-restart.sh`**:
  * Reemplazado `pkill -9` inicial por `pkill -15` (SIGTERM), otorgando una ventana de 2 segundos para apagado limpio y cierre de conexiones PostgreSQL antes de forzar el desalojo si hubiera procesos zombi.
- **`backend/.env.cpanel`**:
  * Actualizado `LISTEN_ADDR=127.0.0.1:8089` para consistencia loopback.

---

## 3. Matriz de Pruebas Unitarias Ejecutadas

| Módulo | Pruebas | Resultado |
| :--- | :--- | :--- |
| `backend/config` | `TestConfigurePoolLimits`, `TestShouldEnsureDatabaseExists` | **PASS (100%)** |
| `backend/internal/middleware` | `TestInitJwtSecret` (explicit, derived, default, signature/verify) | **PASS (100%)** |
| `backend/internal/dgii` | Certificados, ONAPI, e-CF mapping, RNC parser | **PASS (100%)** |
| `backend/internal/handlers` | OAuth redirect, OAuth state roundtrip | **PASS (100%)** |
| `backend/internal/services` | Calendario fiscal RST, e-CF mapping, Drive extraction, email parsing | **PASS (100%)** |
| `backend/pkg/cache` | Cache LRU concurrente | **PASS (100%)** |
| `backend/pkg/crypto` | Cifrado y descifrado AES | **PASS (100%)** |

---

## 4. Archivos Modificados y Añadidos

1. `backend/config/db.go` (Modificado)
2. `backend/config/db_test.go` (Nuevo)
3. `backend/internal/middleware/jwt.go` (Modificado)
4. `backend/internal/middleware/jwt_test.go` (Nuevo)
5. `backend/cmd/api/main.go` (Modificado)
6. `backend/.env.cpanel` (Modificado)
7. `Script/deployment/deploy-cpanel.ps1` (Modificado)
8. `Script/deployment/cpanel-backend-restart.sh` (Modificado)
9. `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/AgendySuite/Implementacion/Reporte-Implementacion-cPanel.md` (Nuevo)
