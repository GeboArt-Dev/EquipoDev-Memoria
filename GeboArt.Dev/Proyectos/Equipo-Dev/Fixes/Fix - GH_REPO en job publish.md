---
tipo: fix
proyecto: "Equipo-Dev"
estado: resuelto
fecha: 2026-12-05
tags: [equipo-dev, fix, ci]
---

# Fix - GH_REPO en job publish

[[Proyectos/Equipo-Dev/Inicio]] · [[Proyectos/Equipo-Dev/ADR/ADR 010 - Firma Authenticode y atestacion de releases|ADR 010]] · [[Proyectos/Equipo-Dev/Aprendizaje/Aprendizaje - Jobs sin checkout y gh CLI|Aprendizaje]]

## Síntoma
El primer run `47516611902` falló en `publish` con `fatal: not a git repository`.

## Causa raíz
El job `publish` no hace checkout y `gh release` necesita un repositorio. Los tests estáticos del workflow no podían detectarlo.

## Parche
`GH_REPO: ${{ github.repository }}` en el `env` del job, más un test de regresión que QA comprobó que falla si se quita.

## Notas
- El tag v0.9.1 se movió con aprobación del dueño, porque no existía ningún release.
- Commits en Equipo-Dev: `a40db96` (feature) y `424adfe` (fix). Puntero en TETE360: `55ea012`.
- Verificación: [[Proyectos/Equipo-Dev/QA/QA - Firma del instalador v0-9-1|QA]].
