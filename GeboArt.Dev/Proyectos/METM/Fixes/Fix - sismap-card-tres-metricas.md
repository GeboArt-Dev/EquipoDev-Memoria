---
tags: [METM, fix]
---
# Fix - sismap-card-tres-metricas
Proyecto: [[Proyectos/METM/Inicio]]

Tarjeta `parts/shared/card-sismap-ranking.php` rediseñada: Promedio General (destacada, numero grande, badge y barra) + Gestion Interna y Servicios (secundarias, valor % y mini barra). Si el valor es null se muestra "—" y la barra vacia con aria-valuetext, sin romper el layout.

- Estilos nuevos en `assets/css/victor.css` (global, la tarjeta se usa en single-ayuntamiento y single-junta-municipal).
- A11y: role=progressbar con aria-label y valores, botones min-height 44px, focus-visible.
- Layout: apilado < 992px; secundarias 1 col (<576px) y 2 cols desde sm.
- Tests: `tests/test-sismap-card.php` (registrado en run-tests.php).
- Servicio sin cambios.
