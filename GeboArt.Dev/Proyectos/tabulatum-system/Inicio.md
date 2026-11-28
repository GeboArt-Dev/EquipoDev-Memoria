---
tipo: indice
proyecto: tabulatum-system
estado: vigente
fecha: 2026-11-27
actualizado: 2026-11-28
tags: [tabulatum-system, indice]
---

# Tabulatum System — Inicio

Núcleo centralizado de autenticación unificada, gestión de planes y membresías por aplicación, e ingesta de telemetría (logs asíncronos y monitor de salud/heartbeats) para el ecosistema de productos de GeboArt.Dev.

> [!TIP]
> Consulta el nuevo **[[tabulatum-system|Índice Maestro Tabulatum System]]** para la navegación ejecutiva completa y actualizada.

## Repositorios y Contexto
- **Ruta local**: `d:\GeboArt.Dev\tabulatum-system\tabulatum-system`
- **Repositorio remoto**: `https://github.com/GeboArt-Dev/tabulatum-system.git` (rama `production`)
- **Arquitectura base**: Backend en Rust (Axum 0.7, Tokio 1.36, SQLx 0.8 / PostgreSQL, Argon2id, JWT/Refresh Criptográfico, workers en background Tokio).

## Documentación y Arquitectura
- **Índice Principal**: [[tabulatum-system|Tabulatum System — Índice Central]]
- **Documento Maestro de Arquitectura**: [[GeboArt.Dev/Proyectos/tabulatum-system/Arquitectura/Arquitectura-del-Sistema|Arquitectura del Sistema, Concurrencia y Datos]]
- **Manual de Referencia de API**: [[GeboArt.Dev/Proyectos/tabulatum-system/Documentacion/Manual-de-Referencia-API|Manual Técnico de Referencia de API y Endpoints]]

## Decisiones y Especificaciones
- **ADRs**: [[GeboArt.Dev/Proyectos/tabulatum-system/ADR/ADR 001 - Blindaje-Seguridad-y-Sesiones|ADR 001 — Blindaje de Seguridad, RBAC y Sesiones]]
- **Especificaciones (Specs)**: [[GeboArt.Dev/Proyectos/tabulatum-system/Specs/Spec - Mejoras-del-Sistema|Spec — Mejoras del Sistema]]

## Enlaces del Ecosistema
- [[GeboArt.Dev/Proyectos|GeboArt.Dev — Proyectos]]
