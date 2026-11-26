---
tags: [portal-institucional-lmd, decision, gobernanza]
fecha: 2026-11-19
---
# Decisión - Compuerta Nivel 3 firmada y autonomía de ejecución

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Plan: [[Backlog-y-Presupuesto]] · Bloqueo: BLK-RESPIRA-PortalInstitucionalLMD-20261119

**Firmado por el dueño (2026-11-19):** compuerta de Planificación APROBADA y autonomía "Autónomo en Development".

## Autorizado de forma duradera (en Development)
- Ejecutar sprints, código, pruebas, documentación y decisiones de diseño dentro del plan y de lo ya aprobado, sin consultar al dueño.
- Commits **locales** en la rama Development, uno por historia aprobada por QA y code-reviewer. Sin push, sin merge a Production y sin despliegue. `.vscode/settings.json` se excluye.
- Flujo por historia: dev → QA → code-reviewer, con reintentos máximos 3.

## Sigue requiriendo al dueño (solo si es crítico)
- Cualquier acción sobre **producción** (desplegar, activar GA4 real con su ID, desactivar el actualizador en prod, migrar opciones, mover/rotar secretos).
- Gasto o compromisos externos; push a remoto; merge a Production; instalar dependencias en entornos no aislados.
- Decisiones **fuera del plan** o que cambien alcance, marca o fechas firmes (p. ej. D1 despliegue P1).
- Bloqueos que el equipo no pueda resolver tras 3 reintentos.
Todo lo demás se decide por criterio del equipo y se documenta en el vault.
