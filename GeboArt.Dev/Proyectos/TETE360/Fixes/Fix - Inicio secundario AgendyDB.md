---
tags: [TETE360, fix]
---
# Fix - Inicio.md secundario en AgendyDB (Graph View)

Índice: [[TETE360]]

## Problema
El test "Graph View Obsidian: Bóveda real" fallaba porque `GeboArt.Dev/Proyectos/AgendyDB/Inicio.md` era un `Inicio.md` secundario que colisiona en el grafo.

## Acción (solo vault, sin cambios en el repo)
- No existía `AgendyDB.md`: se renombró `Inicio.md` a `AgendyDB.md` (contenido íntegro; título ajustado a "AgendyDB - Índice del proyecto").
- Respaldo previo del original en el scratchpad de la sesión (`AgendyDB-Inicio-backup.md`).
- Wikilinks `[[Proyectos/AgendyDB/Inicio]]` y `[[GeboArt.Dev/Proyectos/AgendyDB/Inicio|...]]` redirigidos a `[[AgendyDB]]` en las notas de AgendyDB y en `Proyectos.md`.
- No se tocaron los `[[Inicio]]` de otros proyectos (CheckIn, juegocontrol.com) ni los de la bóveda.

## Verificación
`npm test`: 139 pasan, 0 fallan.
