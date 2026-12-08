---
tipo: pendientes
proyecto: Equipo-Dev
estado: vigente
fecha: 2026-10-29
tags: [geboart-dev, pendientes]
adaptado: 2026-10-29
---

# Pendientes — Equipo-Dev

## Decisiones Estratégicas y de Propiedad Intelectual
- [x] **Decisión de Publicación vs Privacidad de Tête Team (IP & Open Source)**:
  - **Resolución**: Se implementó la arquitectura modular por repositorio. Se creó el repositorio privado `TETE360` (`D:\GeboArt.Dev\TETE360`) con los 9 agentes y 4 skills de la Metodología Oficial RESPIRA®, y se integró `Equipo-Dev` como submódulo público (`packages/equipo-dev`).
  - **Resultado**: Propiedad intelectual de marketing 100% resguardada en privado; `Equipo-Dev` se mantiene como estándar open-source público para ingeniería de software.

## Tareas Técnicas
- [x] Resolver conflicto de instalación y origen de plugins en Claude Code (`origin-conflict: equipo-dev@synced`). (Completado: plugin sincronizado deshabilitado y compilación local activa vía marketplace).
- [x] Resolver error de validación de ruta en Codex (`CODEX_PATH_UNSAFE: equipo-dev-team-report/SKILL.md`). (Completado: normalización de nombres heredados y actualización limpia con 12 skills en `.agents/skills`).
- [x] Corregir carpetas de override de plataforma (`dev-report`) y suite completa de tests automatizados (80/80 superados).

[[Proyectos/Equipo-Dev/Inicio|Inicio del proyecto]]
