---
tags: [kelor, decision]
tipo: decision
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Decisión: deploy y checks de PR del frontend separados

- **Fecha**: 2026-10-26
- **Estado**: Aprobada por el dueño. Implementada en el PR frontend #229.

## Contexto
El deploy (`.github/workflows/deploy.yml`) ejecutaba `npm run lint` sobre todo el repositorio, tests incluidos. Unos errores de eslint en archivos de `__tests__/` bloquearon la publicación desde el 2026-10-22 (merges #224, #225, #226 y #227), aunque los tests no forman parte del sitio publicado.

## Decisión
- Los tests **se quedan en el repositorio** (versionados junto al código), y **nunca se publican** en el servidor: el build de Next.js no los incluye.
- El **deploy** solo revisa el código publicado (`npm run lint:prod`, que excluye `__tests__/`, `*.test.*` y `*.spec.*`) y compila.
- **`pr-checks.yml`** se ejecuta en cada PR hacia `development` o `master`, antes del merge, con lint completo, `typecheck` y `test:ci`.
- Antes de cada push se ejecutan en local `npm run lint`, `npm run typecheck`, `npm run test:ci` y `npm run build`.

## Check obligatorio
El ruleset de GitHub que hacía obligatorio `PR checks frontend` (creado el 2026-10-26) lo **eliminó el dueño**. No hay check obligatorio: `pr-checks.yml` se ejecuta en cada PR como aviso. No volver a crear rulesets ni protecciones de rama sin que el dueño lo pida.

Proyecto: [[KOC]]
