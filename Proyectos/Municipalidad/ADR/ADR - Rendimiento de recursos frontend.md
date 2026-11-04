---
tags: [Municipalidad, adr, rendimiento]
fecha: 2026-11-04
estado: propuesta-tecnica-para-parche-autorizado
---
# Rendimiento de recursos frontend
[[Municipalidad]]

## Evidencia actual
- .tete360-init.json existente permite filesystem dual en D:/EquipoDev-Memoria.
- Estado Git inicial: solo .gitignore modificado previamente; excluir del parche.
- functions.php:551 y assets/function/enqueue-scripts.php:7 registran style.css con handles distintos: carga duplicada verificable en registro, impacto HTTP pendiente.
- assets/main.js:2 importa Bootstrap; enqueue-scripts.php:27 agrega bundle CDN. app.js:147 y maps-result-search-filters.js:1141-1198 requieren bootstrap global, por lo que eliminar CDN sin exponer global romper?a tooltips.
- enqueue-scripts.php carga Maps, ApexCharts, Google Charts, Select2, Slick, Fancybox y filtros globalmente.
- Google Charts est? condicionado en footer.php:472 por how_i_am=single_display_all_details; ese flag tambi?n existe en page.php y page-top-menu.php. No limitar solo a singular municipal sin revisar estas p?ginas.
- main.bundle.js mide 78935 bytes; main.css 204146, victor.css 93071 y overall-menu.css 71047 bytes en disco, sin compresi?n. No equivalen a transferencia ni tiempo.
- Consultas completas en page-search-filter.php y varias plantillas; existen transients en functions.php. Evitar imponer paginaci?n a mapas sin contrato.

## Decisi?n y handoff frontend-dev
Parche acotado de recursos duplicados, preservando contratos globales y datos. Mantener handle parent-style como alias dependiente de style evita rotura de dependientes. Para Bootstrap elegir ?nico proveedor con global bootstrap disponible, orden expl?cito y artefacto compilado coherente; alternativamente conservar CDN y quitar Bootstrap del bundle propio usando externo expl?cito. No retirar jQuery CDN todav?a: c?digo depende de d?lar global. Condicionar librer?as solo con cobertura de consumidores y plantillas. No cambios a datos, APIs, producci?n ni ?ndices de BD.

## Validaci?n requerida
Test regresi?n de registros de assets: falla en baseline duplicada, pasa con parche. Comprobar orden/dependencias y global bootstrap, tooltips, men?s, mapas y filtros. Ejecutar lint PHP y build JS si cambia fuente. QA y reviewer separados antes commit autorizado. Actualizar versi?n de proyecto en README y coherencia del paquete, atendiendo diferencia actual tema 4.3.29 / paquete starter 3.0.0.

## L?mites
Diagn?stico est?tico; sin Core Web Vitals ni mejora porcentual demostrada. Data analyst informa que metm.local no responde en puerto80; ello es indisponibilidad local, no latencia aplicaci?n. Sin cambios de producto realizados por architect. No se usaron recuerdos de LMD como evidencia de METM.
