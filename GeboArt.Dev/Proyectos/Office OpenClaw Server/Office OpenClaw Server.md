---
tipo: proyecto
ambito: infraestructura
estado: activo
fecha: 2026-11-05
tags: [office-openclaw-server, raspberry-pi, docker, openclaw, infraestructura]
---

# Office OpenClaw Server (Raspberry Pi 3 B+)

## Resumen Ejecutivo
Servidor local de oficina montado sobre hardware Raspberry Pi 3 B+ dedicado a la orquestación e instancias operativas de **OpenClaw** (`openclaw_ventas` y `openclaw_admin`) bajo Docker Compose, optimizado para operar con alta disponibilidad sobre almacenamiento de estado sólido (1TB SSD).

## Enlaces Rápidos
- [[Auditoria-Tecnica-Servidor|Auditoría Técnica de Hardware, SSH y OpenClaw]]
- [[Plan-Remediacion-OpenClaw|Plan de Remediación Técnica, Swap y Healthchecks]]
- [[GeboArt.Dev/Proyectos|Índice de Proyectos]]

## Ficha Resumen de Infraestructura
- **Hardware**: Raspberry Pi 3 Model B+ (4x Cortex-A53, aarch64, 905 MiB RAM).
- **Almacenamiento**: 1TB SSD (`/dev/sda2`) con 874 GB disponibles.
- **Acceso Remoto**: SSH Ed25519 (`startling0018@10.0.9.56` / `office-admin-server.local`).
- **Servicios Activos**:
  - `openclaw_ventas`: Puerto `8000`
  - `openclaw_admin`: Puerto `8001`
- **Ruta de Despliegue**: `/home/startling0018/office-admin-server/`
