---
tags: [METM, indice]
fecha: 2026-11-26
---

# Proyecto: Municipalidad En Tus Manos (METM)

Portal institucional y plataforma de transparencia territorial y fiscal para los gobiernos locales y municipios de la República Dominicana.

## Especificaciones y Backlog
- [[Spec - remediacion-funcional]]
- [[Proyectos/METM/Fixes/Fix - sismap-tres-metricas]]
- [[Proyectos/METM/Fixes/Fix - sismap-ranking-tabla-fase1]] (fases 0 y 1 del ADR 001, 2026-11-26)

## Arquitectura (ADR)
- [[Proyectos/METM/ADR/ADR 001 - sismap-sync-mensual-y-tabla-ranking]] (aprobado, 2026-11-26; objetivo v4.5.0)

## Pendientes
Detalle y contratos en la sección 13 del [[Proyectos/METM/ADR/ADR 001 - sismap-sync-mensual-y-tabla-ranking]].
- **PEND-01** Filtro de ranking SISMAP en la búsqueda avanzada. Contrato ya definido: `METM_Sismap_Repository::query_post_ids(array $criteria): int[]` (ADR 001, 4.1 y 5.3). Requiere spec del product-owner.
- **PEND-02** Campo ACF `sismap_excluir` para forzar "sin datos SISMAP" en una entidad.
- **PEND-03** Clave territorial estable independiente del `post_id` (candidatos: `codigo_municipal`, `rnc_gobierno` y código ONE) para el vínculo con SISMAP. Hay que validar la unicidad.
- **PEND-04** Migrar a "Ajustes del Sitio" los ajustes de frontend dispersos: clave de Google Maps (`enqueue-scripts.php`), `colorForCharts` y theme mods de navbar y búsqueda.
- **PEND-05** Política editorial del repeater `sostenibilidad_sismap`: congelarlo tras el primer trimestre sincronizado y decidir cómo tratar los valores `0.00`.
