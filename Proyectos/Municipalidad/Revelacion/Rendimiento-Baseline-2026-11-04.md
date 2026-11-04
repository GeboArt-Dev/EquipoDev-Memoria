---
tipo: diagnostico-rendimiento
proyecto: Municipalidad
etapa_respira: Revelacion
fecha: 2026-11-04
rol: data-analyst
estado: baseline-parcial
---
# Rendimiento: baseline y analitica

## Evidencia HTTP real
URL publica declarada en manifest.json y consultada: https://municipalidadentusmanos.gob.do/.
Tres GET secuenciales con curl desde este equipo, sin throttling, sin autenticacion, siguiendo redirects; no prueba de carga.

| Muestra | HTTP | TTFB s | Total s | HTML bytes |
|---|---:|---:|---:|---:|
|1|200|10.039458|10.579363|281416|
|2|200|15.100840|21.215597|281416|
|3|200|9.096066|9.570136|281416|

Mediana TTFB 10.039458 s; rango 9.096066-15.100840 s. No equivale a p95 ni a tiempo PHP: incluye conectividad, TLS y servidor. No se ha aislado infraestructura/CDN/cache/base de datos. Produccion puede diferir del checkout.
Comando reproducible: `curl.exe -sS -L --max-time 30 -o NUL -w "http=%{http_code} ttfb=%{time_starttransfer} total=%{time_total} bytes=%{size_download}" https://municipalidadentusmanos.gob.do/`.

Host local metm.local identificado en hosts Windows; HTTP puerto 80 y HTTPS puerto 443 rechazaron conexion (HTTP000, 0 bytes). Duraciones de fallo ~2.27/~2.25 s no son latencias del producto.

## Recursos confirmados en HTML publico
63 etiquetas script (incluye inline; no equivale a requests), 18 links stylesheet. Referencias Google Maps, ApexCharts, Google Charts y Bootstrap CDN presentes en home. style.css aparece dos veces y filters.search-values.js dos veces. Estas duplicaciones tambien existen en codigo local.

## Evidencia estatica y recomendaciones
- assets/function/enqueue-scripts.php: funcion global con 23 llamadas wp_enqueue_script y 14 wp_enqueue_style. Separar carga por funcionalidades solo tras verificar dependencias y consumidores.
- functions.php:551 y enqueue-scripts.php:7 cargan style.css bajo handles diferentes. Archivo 21284 bytes sin comprimir. Unificar handle; ahorro de transferencia depende de cache/URL y no se ha medido.
- functions.php:660 y enqueue-scripts.php:53 cargan filters.search-values.js bajo handles diferentes; ambos localizan filterNonceData. Evitar doble ejecucion preservando dependencias y datos localizados.
- assets/main.js:2 importa Bootstrap; main.bundle.js 78935 bytes. Existe tambien Bootstrap CDN global. Verificar componentes/modales antes de retirar una copia.
- Maps y charts globales requieren matriz por plantilla: footer.php contiene consumidores en varias ramas; no retirar indiscriminadamente.
- page-el-home.php:959 video modal sin preload none. Recomendada carga al abrir/reproducir; bytes reales de video no medidos.
- CSS local: assets/css/main.css 204146 bytes; victor.css 93071 bytes. No afirmar CSS no usado sin coverage.
- header.php:53-63 configura GA4. Busqueda en PHP/JS no encontro web-vitals/PerformanceObserver ni eventos gtag adicionales. No demuestra ausencia de eventos inyectados por plugins/GTM o configurados en GA4.

## Validacion requerida y objetivos
Chrome DevTools MCP no esta disponible; no se ejecuto traza ni Lighthouse. No hay valores medidos de LCP, INP, CLS, p95, consultas SQL o tasa de error.
Registrar antes/despues en mismo entorno: home, mapa/filtros, ficha ayuntamiento, ficha junta, panel datos; cache fria y caliente; 3-5 corridas de laboratorio; verificar consola, red, mapa, filtros, exportacion y graficos. No comparar parche local con produccion para afirmar mejora.
Prioridad: diagnosticar latencia documento, eliminar duplicados verificados, segmentar librerias por uso, y luego imagenes/CSS/fonts segun traza. Eliminar JS duplicado no resuelve por si mismo el TTFB observado.
Objetivos de campo p75 separados movil/escritorio: LCP <=2.5s, INP <=200ms, CLS <=0.1. Referencia oficial consultada: [Web Vitals](https://web.dev/articles/vitals). Laboratorio no sustituye medicion de usuarios; Lighthouse TBT no es INP.

## Limites
Diagnostico de tracking y rendimiento parcial. No acceso a GA4/Search Console/CrUX ni logs/APM. No despliegue ni modificaciones de producto por este rol. Validacion posterior del parche pendiente de QA y disponibilidad local.
