---
tipo: aprendizaje
proyecto: "Equipo-Dev"
fecha: 2026-12-05
tags: [equipo-dev, aprendizaje, ci]
---

# Aprendizaje - Jobs sin checkout y gh CLI

[[Proyectos/Equipo-Dev/Inicio]] · Origen: [[Proyectos/Equipo-Dev/Fixes/Fix - GH_REPO en job publish|Fix GH_REPO]]

- Un job de GitHub Actions que no hace checkout necesita `GH_REPO` (o `-R`) para usar `gh`.
- Los tests estáticos del workflow no sustituyen a una ejecución real.
- Separar la firma en un job sin permisos de escritura ni código del repo.
