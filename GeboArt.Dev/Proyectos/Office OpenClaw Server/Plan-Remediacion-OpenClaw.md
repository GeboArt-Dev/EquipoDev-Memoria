---
tipo: plan-remediacion
ambito: infraestructura
estado: completado
fecha: 2026-11-05
actualizado: 2026-11-06
tags: [office-openclaw-server, remediacion, docker-compose, swap, zram, nodejs, sqlite, single-instance]
---

# Plan de Remediación Técnica: Office OpenClaw Server

## 1. Estado de Ejecución y Certificación Final (06 Nov 2026)

| Hito Técnico | Estado | Verificación / Métrica |
| :--- | :--- | :--- |
| **Swap Dual Escalable en SSD (4 GB) + ZRAM** | ✅ **Completado & Persistido** | `/swapfile_ssd` activo en `/etc/fstab` (`pri=10`), `/dev/zram0` activo (`pri=100`). Total swap disponible: ~4.9 GB. |
| **Tuning del Kernel Linux** | ✅ **Completado & Persistido** | `vm.swappiness=20` en `/etc/sysctl.d/99-swappiness.conf`. Cgroup v2 memoria activo en `/boot/firmware/cmdline.txt`. |
| **Arquitectura de Instancia Única (Opción A)** | ✅ **Completado & En Producción** | Simplificación a una sola instancia unificada (`openclaw_server`) en puerto 8000 para erradicar contención de CPU en Cortex-A53. |
| **Parche de Timeout de Tareas Worker** | ✅ **Completado & Montado** | `patches/src-NEpyeLp1.mjs` amplía el deadline de `armWorkerTaskTimeout` de 20s-60s a 600s (10 min) para tolerancia a I/O pesada de compilación/SQLite. |
| **Calibración de Memoria V8 / Docker** | ✅ **Completado** | `mem_limit: 1024m`, `mem_reservation: 384m`, `NODE_OPTIONS: "--max-old-space-size=512"`. Previene alertas de presión crítica (`level=critical`) de OpenClaw. |
| **Certificación de Salud HTTP** | ✅ **Verificado (200 OK)** | `http://10.0.9.56:8000/healthz` responde `{"ok":true,"status":"live"}` accesible en LAN (validado desde host Windows y RPi). |
| **Telemetría y Rendimiento en Reposo** | ✅ **Certificado** | Consumo RAM del contenedor: ~366 MiB (40.5% del límite), Swap utilizado: 595 MiB, CPU en reposo sin cuellos de botella. |

---

## 2. Decisiones Arquitectónicas Clave

### 2.1 Decisión Formal: Instancia Única (Opción A)
- **Motivación**: Los 4 núcleos ARM Cortex-A53 a 1.2 GHz con 1 GB de RAM física demostraron saturación extrema al ejecutar dos runtimes concurrentes de Node.js v22 con 7 worker threads cada uno.
- **Implementación**: Se consolidó toda la operación de oficina en un único contenedor canónico `openclaw_server`, eliminando dependencias circulares y liberando el 50% de los ciclos de CPU y memoria del sistema.

### 2.2 Jerarquía de Memoria y Paginación
- **Prioridad 100 (`/dev/zram0`, 904 MiB)**: Memoria ultrarrápida comprimida en RAM física.
- **Prioridad 10 (`/swapfile_ssd`, 4096 MiB)**: Swap persistente en SSD (`/swapfile_ssd none swap sw,pri=10 0 0`).
- **Límites Docker**: Asignación de `mem_limit: 1024m` contra el espacio virtual total de 5.9 GB (RAM + Swap), evitando que OpenClaw dispare su monitor de presión de memoria (>90% RSS).

### 2.3 Parche de Estabilidad en Arranque
- **Problema**: OpenClaw cancelaba forzosamente tareas de SQLite e indexación si excedían 20 a 60 segundos (`WorkerTaskError: worker task timed out`). En microprocesadores ARM lentos, la compilación de cache y migración de base de datos tarda ~90 segundos.
- **Solución**: Montaje de parche en volumen de solo lectura sobre `/app/dist/src-NEpyeLp1.mjs`, fijando el temporizador a 600,000 ms durante el arranque.

---

## 3. Configuración en Producción

### 3.1 `docker-compose.yml` (`/home/startling0018/office-admin-server/docker-compose.yml`)
```yaml
services:
  openclaw:
    image: openclaw/openclaw:latest
    container_name: openclaw_server
    restart: unless-stopped
    entrypoint: ["tini", "-s", "--", "node", "/app/openclaw.mjs", "gateway"]
    ports:
      - "8000:18789"
    mem_limit: 1024m
    mem_reservation: 384m
    env_file:
      - .env
    environment:
      - OPENCLAW_AGENT_NAME=Office
      - OPENCLAW_LLM_PROVIDER=google
      - OPENCLAW_LLM_MODEL=gemini-1.5-flash
      - OPENCLAW_OBSIDIAN_PATH=/workspace/obsidian
      - NODE_COMPILE_CACHE=/var/tmp/openclaw-compile-cache
      - OPENCLAW_NO_RESPAWN=1
      - NODE_OPTIONS=--max-old-space-size=512
      - OPENCLAW_GATEWAY_TOKEN=office_openclaw_token_2026
      - WORKER_HOST_CALLBACK_TIMEOUT=300000
    healthcheck:
      test: ["CMD", "curl", "-f", "-s", "http://127.0.0.1:18789/healthz"]
      interval: 15s
      timeout: 10s
      retries: 5
      start_period: 300s
    volumes:
      - ~/openclaw-data/obsidian:/workspace/obsidian
      - ./data/server:/home/node/.openclaw
      - ./cache/server:/var/tmp/openclaw-compile-cache
      - ./patches/src-NEpyeLp1.mjs:/app/dist/src-NEpyeLp1.mjs:ro
```

### 3.2 `openclaw.json` (`/home/startling0018/office-admin-server/data/server/openclaw.json`)
```json
{
  "gateway": {
    "port": 18789,
    "bind": "lan",
    "mode": "local",
    "auth": {
      "mode": "token",
      "token": "office_openclaw_token_2026"
    },
    "controlUi": {
      "enabled": true,
      "dangerouslyDisableDeviceAuth": true
    },
    "reload": {
      "mode": "off"
    }
  },
  "discovery": {
    "mdns": {
      "mode": "off"
    }
  },
  "plugins": {
    "enabled": false
  },
  "browser": {
    "enabled": false
  },
  "cron": {
    "enabled": false
  },
  "update": {
    "checkOnStart": false
  },
  "telemetry": {
    "enabled": false
  },
  "diagnostics": {
    "enabled": true
  },
  "logging": {
    "level": "info"
  }
}
```

---

## 4. Guía de Acceso y Operación para el Usuario

- **URL del Servicio OpenClaw**: `http://10.0.9.56:8000`
- **Endpoint de Salud**: `http://10.0.9.56:8000/healthz`
- **Token de Autenticación Gateway**: `office_openclaw_token_2026`
- **Configuración en iPhone / App móvil**:
  - Host: `10.0.9.56`
  - Puerto: `8000`
  - Auth Token: `office_openclaw_token_2026`

### Comandos de Operación Rápida
- **Verificar estado**:
  ```bash
  ssh -i ~/.ssh/id_ed25519_rpiclw startling0018@10.0.9.56 "docker ps"
  ```
- **Comprobar telemetría**:
  ```bash
  ssh -i ~/.ssh/id_ed25519_rpiclw startling0018@10.0.9.56 "docker stats --no-stream"
  ```
- **Reiniciar servicio (si fuese necesario)**:
  ```bash
  ssh -i ~/.ssh/id_ed25519_rpiclw startling0018@10.0.9.56 "cd ~/office-admin-server && docker compose restart"
  ```
