---
tipo: contexto
proyecto: "Municipalidad En Tus Manos"
estado: vigente
fecha: 2026-11-06
tags: [municipalidad-en-tus-manos, contexto, cuenta-lmd, api-directorio]
---

# Contexto — 2026-11-06 — Incidencia Activación API Directorio (LMD)

## Diagnóstico del Estado de Cuenta
[Seguro] La cuenta institucional LMD se encuentra a la espera de la activación del plugin `metm-api-directorio` en producción tras detectar que las rutas acordadas devuelven HTTP 404 (`rest_no_route`).

## Hechos Verificados
- **Reporte del cliente:** El equipo de desarrollo de la Liga Municipal Dominicana (LMD) ejecutó pruebas hacia producción en:
  - `GET /wp-json/municipalidades/v1/provincias`
  - `GET /wp-json/municipalidades/v1/entidades`
- **Resultado:** HTTP 404 `rest_no_route`.
- **Telemetría del cliente:** Tiempo de respuesta medido por LMD: 412 ms.
- **Acción inmediata:** Activación del componente `metm-api-directorio` en producción por el equipo de operaciones/desarrollo y re-notificación al cliente para reejecución de suite.

Nota de cuenta asociada: [[Incidencia-2026-11-06-Activacion-Plugin-Directorio|Incidencia Activación API Directorio LMD]].
