---
tags: [Municipalidad, QA, rendimiento]
fecha: 2026-11-04
estado: aprobado-alcance-estatico-aislado
---
# QA - Rendimiento de recursos frontend
[[Municipalidad En Tus Manos 1]]

## Veredicto
APROBADO para el parche local y commit, limitado a inspeccion, compilacion y pruebas aisladas. No certifica funcionamiento WordPress en navegador ni mejora de tiempos reales; metm.local no responde y no hubo despliegue.

## Ejecucion independiente
- PHP 8.1.29: tests/assets-regression.php PASS sobre parche, ambas ramas del flag de Charts.
- Mismo harness contra functions.php y enqueue-scripts.php extraidos de HEAD en directorio temporal: exit 1, cinco expectativas fallidas. Confirma regresion detectada en baseline y corregida.
- npm run build:js: webpack 5.112.2 compila correctamente; main.bundle.js 401 bytes. Baseline informado 78935 bytes; diferencia es tamano sin comprimir de un recurso, no porcentaje de velocidad.
- php -l: functions.php, assets/function/enqueue-scripts.php y tests/assets-regression.php sin errores.
- git diff --check de archivos del parche sin errores de espacios; advertencias normales LF/CRLF.
- Node VM del bundle compilado con DOM/Bootstrap simulados: inicializa Popover usando global bootstrap y conserva prevenir formulario de busqueda vacio y foco de input.

## Revision de contratos
- parent-style es alias sin URL dependiente de style: una fuente style.css y compatibilidad del handle.
- Bootstrap CDN 5.1.3 se conserva; bundle usa externo global y mainjs, app-scripts y resultados filtros declaran dependencia.
- Charts se registra en get_footer, antes de wp_footer, con mismo flag que consumidor de footer.php. Setters de fichas, page y page-top-menu preservados; no se restringe erradamente solo a CPT.
- Plantillas revisadas llaman get_footer; no se hallo consumidor adicional google.charts fuera del footer.
- No se modificaron consultas, datos, API ni produccion. .gitignore previo fuera alcance.

## Pendiente de validacion integrada
En entorno WordPress disponible: mapa y filtros, fichas, charts, menus/tooltips/popovers, consola y red; comparar frio/caliente con iguales condiciones. No hay CWV ni p95 del parche medidos. QA funcional integrada sigue pendiente y no debe presentarse como realizada.

## Comprobacion adicional final
- node tests/main-bundle-regression.cjs: PASS; prueba persistida ejecutada por QA, cubre Popover global, busqueda vacia y envio de busqueda no vacia.
