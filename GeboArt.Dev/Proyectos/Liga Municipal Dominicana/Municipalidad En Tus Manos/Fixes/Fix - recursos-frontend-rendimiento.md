---
tags: [Municipalidad, fix, rendimiento]
fecha: 2026-11-04
version: 4.3.30
---
# Fix - recursos frontend rendimiento
[[Municipalidad En Tus Manos 1]]

## RCA
El tema solicitaba style.css con dos handles y versiones distintas. Bootstrap se inclu?a en main.bundle.js adem?s del CDN 5.1.3, duplicando código e inicializadores. Google Charts se descargaba incluso sin activar el consumidor del footer. Los consumidores del global bootstrap carec?an de dependencias expl?citas.

## Parche
- parent-style conserva compatibilidad como alias dependiente de style.
- Webpack trata Bootstrap como externo global; se conserva el CDN 5.1.3 y se declaran dependencias de mainjs, app-scripts y filtros de resultados.
- Google Charts se encola en get_footer usando exactamente el flag single_display_all_details del consumidor; incluye páginas gen?ricas y contexto asignado durante render, no solo CPT.
- Bundle y source map regenerados; tama?o main.bundle.js: 78935 a 401 bytes en disco, sin compresión. No equivale a reducci?n porcentual de carga total ni CWV.
- Build JS de una ejecuci?n mediante npm run build:js y package-lock.json para npm ci --ignore-scripts.
- Versi?n del proyecto y tema 4.3.30 documentada en README; package.json alineado desde versión heredada starter 3.0.0.

## Validación desarrollador
- Harness PHP tests/assets-regression.php fall? antes del parche en cinco expectativas y pas? despu?s.
- PHP 8.1.29: lint functions.php, enqueue-scripts.php y harness; sin errores.
- Build webpack de producción correcto.
- tests/main-bundle-regression.cjs ejecuta artefacto con global Bootstrap/DOM controlados: un popover, b?squeda vac?a enfocada y bloqueada, b?squeda no vac?a permitida.
- git diff --check correcto.
- QA y reviewer independientes ejecutaron rebuild/checks; ver sus informes.

## Alcance y l?mites
Sin cambios en datos, consultas, API, jQuery, cach?s ni producción. Sin smoke WordPress/navegador disponible; metm.local no responde seg?n diagn?stico anal?tico. No se certifican Core Web Vitals ni tiempos reales del parche. La modificaci?n previa de .gitignore se excluye. Dependencias npm generadas se limpian tras QA preservando el único archivo rastreado en node_modules. El archivo LICENSE hist?rico del bundle queda intacto por preservaci?n de atribuci?n, aunque Bootstrap ya no se incluye en ?l.

## Siguientes candidatos
Medir mapa/filtros y fichas en entorno ejecutable; despu?s evaluar Maps, ApexCharts, consultas y cach? seg?n evidencia. No aplicar carga condicional de otras bibliotecas sin inventario de consumidores.
