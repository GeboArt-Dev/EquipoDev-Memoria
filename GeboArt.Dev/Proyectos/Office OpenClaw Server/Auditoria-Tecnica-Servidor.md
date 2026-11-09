---
tipo: auditoria-tecnica
ambito: infraestructura
estado: remediado-en-pausa
fecha: 2026-11-05
actualizado: 2026-11-06
tags: [office-openclaw-server, auditoria, hardware, ssh, docker, remediacion]
---

# Auditoría Técnica de Servidor: Office OpenClaw Server

## 1. Especificaciones de Hardware y SO

| Parámetro | Valor Verificado |
| :--- | :--- |
| **Dispositivo** | Raspberry Pi 3 Model B+ |
| **Arquitectura** | aarch64 (ARM 64-bit) |
| **Procesador** | Broadcom BCM2837B0, 4 núcleos ARM Cortex-A53 @ 1.2 GHz |
| **Memoria RAM** | 905 MiB física utilizable |
| **Memoria Swap** | 4.9 GiB Total: 904 MiB ZRAM (pri=100) + 4096 MiB SSD (pri=10) |
| **Almacenamiento Primario** | 1 TB SSD en `/dev/sda2` (~874 GB libres) |
| **Sistema Operativo** | Linux Debian / Raspberry Pi OS aarch64 (Linux 6.12.47+rpt-rpi-v8) |
| **Kernel Parameters** | `cgroup_enable=memory cgroup_memory=1` en `/boot/firmware/cmdline.txt` |

## 2. Configuración de Conectividad y Acceso

- **Hostname / mDNS**: `office-admin-server.local`
- **Dirección IPv4**: `10.0.9.56`
- **Usuario Operativo**: `startling0018` (con privilegios de sudo sin contraseña en `/etc/sudoers.d/startling0018`)
- **Autenticación Criptográfica**: Ed25519 (`~/.ssh/id_ed25519_rpiclw`)
- **Configuración SSH Host**:
  ```ssh-config
  Host office-admin-server
      HostName 10.0.9.56
      User startling0018
      IdentityFile ~/.ssh/id_ed25519_rpiclw
      IdentitiesOnly yes
  ```

## 3. Topología de Red y Servicios

- **Directorio Raíz**: `/home/startling0018/office-admin-server/`
- **Orquestador**: Docker Compose v2.40.3
- **Módulos**:
  1. **`openclaw_ventas`**:
     - Puerto Host: `8000` -> Puerto Contenedor: `18789`
     - Health Endpoint: `http://10.0.9.56:8000/healthz`
     - Asignación de Recursos: `mem_limit: 512m`, `mem_reservation: 256m`, `max-old-space-size: 384m`
  2. **`openclaw_admin`**:
     - Puerto Host: `8001` -> Puerto Contenedor: `18789`
     - Health Endpoint: `http://10.0.9.56:8001/healthz`
     - Asignación de Recursos: `mem_limit: 512m`, `mem_reservation: 256m`, `max-old-space-size: 384m`
     - Dependencia: `depends_on: openclaw-ventas (service_healthy)`

## 4. Estado de Remediación de Problemas Históricos

| Hallazgo Inicial | Causa Raíz Identificada | Solución Aplicada & Validada |
| :--- | :--- | :--- |
| **Agotamiento de RAM / OOM** | 905 MiB insuficientes para dos runtimes Node.js | Swap escalable de 4 GB en SSD con jerarquía ZRAM (pri 100) > SSD (pri 10) y swappiness=20. |
| **Thrashing de I/O por USB** | Swap de SSD con prioridad mayor que ZRAM | Se invirtió la prioridad en `/etc/fstab` a `pri=10`, eliminando esperas del kernel (`folio_wait_bit_common`). |
| **Alerta "Memory Pressure Critical"** | RSS de OpenClaw superaba el umbral de `384m` | Límite incrementado a `512m`, reduciendo el uso porcentual a niveles nominales. |
| **Fallo en Healthcheck durante arranque** | Período de gracia insuficiente para CPU ARM lenta | `start_period` extendido a `300s` con retries de 5 intervalos. |
| **Fallo de arranque concurrente** | Contención de CPU (10 hilos vs 4 cores Cortex-A53) causaba timeout de 60s en worker pool | Orquestación secuencial en Docker Compose (`depends_on: openclaw-ventas (service_healthy)`). |

## 5. Estado Actual del Sistema

- **Servidor**: Apagado ordenadamente (`shutdown -h now`) a petición del usuario para pausar la jornada.
- **Persistencia**: Todos los cambios de configuración y escrituras pendientes fueron vaciados a disco (`sync`) antes del apagado.
- **Preparado para Reanudación**: El stack iniciará de forma secuencial y controlada con `docker compose up -d` al reconectar la Raspberry Pi.
