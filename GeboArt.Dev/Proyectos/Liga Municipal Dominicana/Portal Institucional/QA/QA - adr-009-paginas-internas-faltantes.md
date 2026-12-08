---
tags: [portal-institucional-lmd, qa]
fecha: 2026-12-07
rol: qa-engineer
rama: Development
version: 2.3.0-dev
veredicto: APROBADO
---
# QA - adr-009-paginas-internas-faltantes

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - paginas-internas-faltantes]] · UX: [[UX - paginas-internas-faltantes]] · ADR: [[ADR 009 - paginas-internas-faltantes]] · Decisiones: [[Decision - Paginas Internas Faltantes 2026-12-07]] · Implementación: [[ADR 009 - Registro de Implementacion]]

Entorno: rama `Development` (cambios sin commit sobre `2.3.0-dev`, `LMD_DB_VERSION = '3'`), WordPress local (`http://lmd.local` / `http://localhost:10011`, servicios ya encendidos), PHP CLI `8.4.28` de Local con el `php.ini` del sitio, Node `v26.13.0` y Google Chrome headless por CDP. No se levantó ni detuvo ningún servicio de Local WP, no se modificó código de producción y se restauró la base de datos local al estado inicial.

---

## Evidencia ejecutada

- **Sintaxis PHP (`php -l` con PHP 8.4.28 + `php.ini` local):** **60** archivos PHP nuevos y modificados de `liga-municipal-dominicana/` y `liga-municipal-dominicana-child/` + `tests/php/cases/qa-adr-009-regresiones.php` sin errores de sintaxis (`0` errores).
- **Suite PHP (`tests/php/run.php`):**
  - Estado previo de la entrega (antes de añadir regresión QA): **125 casos, 2495 aserciones, 1 fallo** (`catalogo: migas y barra son envoltorios vacios` en `tests/php/cases/plantillas-catalogo.php:49`, ver B-1).
  - Caso de regresión QA añadido (`tests/php/cases/qa-adr-009-regresiones.php`, `--grep="qa adr009"`): **2 casos, 5 aserciones, 4 fallos** (reproduce B-2 y B-3).
  - Suite completa tras añadir regresión QA: **127 casos, 2500 aserciones, 5 fallos** (`exit 1`).
- **Verificación independiente de casos límite (script QA externo en memoria temporal, BD restaurada):** **41/41 PASS** (`0` fallos):
  - `lmd_internal_settings` y `lmd_organigrama_pdf_meta`: `autoload = off` verificado directamente en `wp_options` tras `add_option` y 2–3 `update_option(..., true)`; escrituras (`add_option` y `update_option`) bloqueadas sin `manage_options` (usuario `editor` / capacidad retirada).
  - Validación de fechas `AAAA-MM-DD` (29 feb no bisiesto rechazado, bisiesto aceptado, `2099-01-01` rechazada), URLs `https` sin credenciales (`http`, `whttps://`, `javascript:`, `data:`, `#`, `user:pass@`, `user@`, `//host` rechazados) y eliminación de `U+200B`/`U+FEFF` al guardar títulos y slugs.
  - Completitud de los 15 campos A5 en `service`: ficha incompleta excluida de `WP_Query` de catálogo y `lmd_get_services_grouped()`, `"No aplica porque ..."` aceptado.
  - `Marco legal` (`lmd_norma`): agrupado por `lmd_norma_tipo` y ordenado descendente por `_lmd_norma_fecha`.
  - `Reportes` (`lmd_get_reportes_carta_clean()`): deduplicación por URL PDF principal y eliminación de anexos duplicados o `whttps://`.
  - `Noticias` históricas: omiten `lugar` y `fuente` vacíos sin inventar valores; `lmd_news_missing_a2_fields()` detecta los campos faltantes en nuevas entradas.
  - `Cómo publicamos los datos` (`plantilla-como-publicamos.php`): **0 peticiones HTTP remotas** (`pre_http_request` interceptado), consume `lmd_datos_registro()` / `lmd_dato()` y omite SLA y `Registro de correcciones` cuando están vacíos.
  - `Power BI`: `powerbi_tiene_cookies = false` por defecto; lista blanca cerrada `app.powerbi.com` rechaza hosts ajenos, `http` y credenciales.
- **Suites Node (7 suites existentes):**
  - `test-frontera-padre-hijo.js`: **92/92** en verde (`exit 0`).
  - `test-plantillas-y-terceros.js`: **474/474** en verde (`exit 0`).
  - `test-paginas-internas.js`: **154/154** en verde (`exit 0`).
  - `test-qa-directory-reactive.js`: **23/23** PASS (`exit 0`).
  - `test-qa-directory-cache.js`: **27/27** PASS (`exit 0`).
  - `test-directory-province-reset.js`: **6/6** escenarios PASS (`exit 0`).
  - `test-aviso-provincias.js`: **9/9** en verde (`exit 0`).
- **Inspección HTTP y navegador Chrome CDP (320 / 768 / 1280 px, tema hijo activo y tema padre):**
  - Portada, `/quienes-somos/`, `/servicios/`, `/?s=municipal` y 18 páginas sembradas temporalmente para todas las familias (`page.php` estándar, `1A`, `1B`, `1C`, `1D`, `2B`, `2C`, `3A` Marco legal, `3A` Reportes, `3B` Datos abiertos, `3B` Cómo publicamos, `5` Legal, y las 5 plantillas alineadas Contacto, Transparencia, Carta Compromiso, FAQ y Mapa del sitio): HTTP `200`, `0` errores/warnings PHP, `0` peticiones a terceros no autorizados, `0` `href="#"`, `0` `document.cookie` de `toolbar.js`, `0` desborde horizontal a `320 / 768 / 1280 px` y en escala `A++` (`125 %` / `20px`), Alto contraste (`rgb(0, 0, 0)` / `rgb(255, 255, 255)`), `@media print` ocultando `.lmd-toolbar`, `header` y `.footer-top`.
  - Pantallas de estado (`503`, `403`, `410`, `Gracias`): devuelven respectivamente HTTP `503`, `403`, `410` y `200`, con cabecera `X-Robots-Tag: noindex, nofollow`, `<meta name="robots" content="noindex, nofollow">` y sin `toolbar.php`.
  - **Fallo en Familia 4 (Noticias):** `/noticias/` (`home.php`), `/category/noticias/` (`archive.php`) y entrada individual (`single.php` / `child/single.php` → `news-single.php`) presentan **desborde horizontal** (`scrollWidth > clientWidth`) en `320 px` (`335 > 320`), `768 px` (`768 > 753`) y `1280 px` (`1280 > 1265`) tanto con tema hijo como con tema padre (ver B-2).

---

## Tabla de verificación (44 criterios de aceptación)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| CA-01 Anatomía base en orden secuencial (skip-link, cabecera, migas con `aria-current="page"`, toolbar fuera de cabecera, 1 `<main id="contenido">`, 1 `<h1>`) | `test-frontera-padre-hijo.js`, `test-paginas-internas.js`, CDP en 18 rutas | OK |
| CA-02 Barra de herramientas (5 utilidades `>=44x44px`, `A/A+/A++` con `aria-pressed`, alto contraste, `localStorage['lmd.pref.v1']`, 0 cookies, sin FOUC, `@media print`) | `test-paginas-internas.js`, `adr-009-paginas-internas.php`, CDP (`cookieAdded=false`, `a2Size=20px`, `print=none`) | OK |
| CA-03 Resumen <= 40 palabras, `<time datetime="AAAA-MM-DD">` y fuente bajo `<h1>` | `page-header.php`, `page-meta.php`, `lmd_internal_summary()`, CDP | OK |
| CA-04 Bloque "Documentos para descargar" con tipo, peso y fecha; omitido si vacío | `downloads.php`, `adr-009-paginas-internas.php`, CDP en `qa-pagina-estandar` | OK |
| CA-05 "Páginas relacionadas" (2–4 enlaces descriptivos, omitido si `<2`) y canal de corrección editable (`Contacto` / `mailto:info@lmd.gob.do`) sin SLA | `related-pages.php`, `correction-banner.php`, `lmd_get_correction_channel()` | OK |
| CA-06 5 plantillas temáticas existentes + `search.php` con `toolbar.php`, 1 `<main>`, 1 `<h1>`, 0 desborde 320/768/1280 px | `test-plantillas-y-terceros.js`, CDP en las 5 plantillas y `/?s=municipal` | OK |
| CA-07 `plantilla-contacto.php` con campos A2 4.02.e (apartado postal, línea de atención, alternativa textual al mapa), omitiendo vacíos | `plantilla-contacto.php`, CDP en `qa-contacto` | OK |
| CA-08 5 pantallas de estado (`404`, `503`, `403`, `410`, `Gracias`) compactas sin toolbar/descargas/relacionadas y con códigos HTTP + `noindex, nofollow` | `test-plantillas-y-terceros.js`, HTTP en `qa-503`/`qa-403`/`qa-410`/`qa-gracias` | OK |
| CA-09 `Sobre nosotros` (`1A`) lista subpáginas publicadas omitiendo borradores | `plantilla-sobre-nosotros.php`, CDP (`qa-borrador-inst` omitido) | OK |
| CA-10 `¿Quiénes somos?` editable desde WP sin texto fijo en código y transición de `page-quienes-somos.php` | `test-paginas-internas.js`, CDP en `http://lmd.local/quienes-somos/` | OK |
| CA-11 `Historia`, `Subsecretarías` e `Himno` desde WP (`<ol>` cronología, `<audio controls>` sin `autoplay`), 0 placeholders | `institutional-body.php`, `test-paginas-internas.js`, CDP en `qa-historia` | OK |
| CA-12 `Dependencias` omitida de menú/índice actual; soporte reutilizable conservado en `1B` | `institutional-body.php`, `plantilla-sobre-nosotros.php` | OK |
| CA-13 Bloque "Quién mantiene esta página" con área responsable y fecha en Familia 1; sin contenido confirmado queda en borrador | `maintainer-box.php`, `institutional-body.php`, `plantilla-autoridad.php`, `plantilla-organigrama.php` | OK |
| CA-14 `plantilla-autoridad.php` (`1C`) con cargo configurable (`Secretario General` por defecto) y `<h1>Conoce al Secretario General</h1>` | `plantilla-autoridad.php`, CDP en `qa-autoridad` | OK |
| CA-15 Foto oficial con `alt`/pie, `Mensaje del Secretario General`, `Semblanza` H3 ordenados, fecha y fuente | `plantilla-autoridad.php`, CDP en `qa-autoridad` | OK |
| CA-16 Consolidación 301 en 1 salto de `/secretario-general/` y `/despacho-del-presidente/` en producción (Nivel 3) | Fuera de alcance de código local (runbook Nivel 3; ver `No probado`) | OK (diferido N3) |
| CA-17 `Organigrama` (`1D`) con jerarquía textual `<ul>` hasta 3 niveles desde `lmd_organigrama` | `lmd_get_organigrama_tree()`, `plantilla-organigrama.php`, CDP | OK |
| CA-18 Descarga PDF oficial del organigrama con tamaño, fecha de aprobación e instancia aprobadora; omitido si no hay PDF | `lmd_get_organigrama_pdf_meta()`, `plantilla-organigrama.php`, CDP | OK |
| CA-19 Visor D3 (`[lmd_organigrama]`) en `.lmd-js-only` como mejora progresiva, `alt` y botones `>=44x44px` | `plantilla-organigrama.php`, `inc/shortcodes.php`, `assets/js/organigrama.js`, `test-paginas-internas.js` | OK |
| CA-20 Catálogo `/servicios/` (`archive-service.php`) agrupado por categoría con enlaces a Directorio, Datos abiertos, Visor SIG y Carta | `archive-service.php`, `lmd_get_services_grouped()`, CDP | OK |
| CA-21 Ficha `single-service.php` (`2B`) con los 15 campos NORTIC A5 + Base legal + Fecha + Fuente | `single-service.php`, CDP en `/servicios/qa-icam/` | OK |
| CA-22 Ficha incompleta oculta en `/servicios/` y `lmd_home_query('service')`; `"No aplica porque ..."` aceptado; aviso en admin | `adr-009-paginas-internas.php`, QA CLI (`qa-edge-cases.php`), `inc/meta-boxes/servicios.php` | OK |
| CA-23 Ficha de servicio sin desborde 320–1280 px y orden DOM natural (`<dl>`, `<ul>`, `<ol>`) | CDP en `/servicios/qa-icam/` (`0` desborde en 320/768/1280/A++) | OK |
| CA-24 Página dedicada `Directorio` (`2C`) reutiliza `lmd/v1/directorio` y `directory-search.js` sin duplicar endpoints | `plantilla-directorio.php`, `test-paginas-internas.js`, CDP | OK |
| CA-25 Bloque instructivo A2 2.01.i.i encima + atribución METM y canal de reporte debajo | `plantilla-directorio.php`, `test-paginas-internas.js`, CDP | OK |
| CA-26 Comportamiento resiliente ante fallo/latencia de METM (503, `stale-cache`, reintento) | `directory-search.js`, `test-qa-directory-reactive.js` (23/23), `test-qa-directory-cache.js` (27/27) | OK |
| CA-27 `Marco legal` (`lmd_norma`) agrupado por tipo, descendente por fecha, tabla semántica y descarga completa | `adr-009-paginas-internas.php`, QA CLI, CDP en `qa-marco-legal` | OK |
| CA-28 Enlace complementario en pestaña nueva hacia `/transparencia/index.php/base-legal` sin mutar Joomla | `plantilla-marco-legal.php` | OK |
| CA-29 `Reportes de Carta Compromiso` (`lmd_carta_reporte`) sin filas duplicadas ni URLs `whttps://` | `adr-009-paginas-internas.php`, `inc/shortcodes.php`, QA CLI, CDP en `qa-reportes-carta` | OK |
| CA-30 Filtros por año o tipo mediante enlaces `<a>` (`?tipo=`, `?anio=`) con `aria-current="page"` sin cambio automático de contexto | `plantilla-marco-legal.php`, `plantilla-reportes-carta.php` | OK |
| CA-31 `Datos abiertos` (`3B`) con catálogo `datos.gob.do`, guía de cita y enlace a organización (sin alterar `/transparencia/`) | `plantilla-datos-abiertos.php`, CDP | OK |
| CA-32 Visor Power BI con `title`, `loading="lazy"`, `referrerpolicy="no-referrer"`, más resumen textual, tabla HTML y CSV debajo | `plantilla-datos-abiertos.php`, `test-paginas-internas.js`, CDP | OK |
| CA-33 Aviso condicional de cookies en Power BI (`powerbi_tiene_cookies = false` por defecto) y filtro `lmd_powerbi_consent_granted` | `adr-009-paginas-internas.php`, `plantilla-datos-abiertos.php`, QA CLI | OK |
| CA-34 `Cómo publicamos los datos` integrado con `lmd_dato()`/`lmd_datos_registro()`, 0 HTTP remotas, SLA opcional y tabla condicional de correcciones | `adr-009-paginas-internas.php`, QA CLI (`0` HTTP remotas), CDP | OK |
| CA-35 Listado `/noticias/` (`home.php`) con `<h1>Noticias</h1>` y `archive.php` con `<h1>{Categoría}</h1>`, categorías limpias y **sin desborde** | **CDP en `/noticias/` y `/category/noticias/`** + `qa adr009: home.php, archive.php y news-single.php envuelven contenido en .container` | **FALLA** (B-2; cerrado en Tercera ronda) |
| CA-36 Tarjetas de noticias (`news-card.php`) con `<time>` absoluta y enlace descriptivo `"Leer noticia completa"` + título enlazado | `template-parts/internal/news-card.php` | OK |
| CA-37 Entrada individual (`single.php` / `child/single.php` → `news-single.php`) con migas, toolbar, 5 requisitos A2 4.02.d, prensa y 3 relacionadas **sin desborde** | **CDP en entrada real (padre e hijo)** + `qa adr009: home.php, archive.php y news-single.php envuelven contenido en .container` | **FALLA** (B-2; cerrado en Tercera ronda) |
| CA-38 Entradas históricas omiten `lugar`/`fuente` sin inventar valores; nuevas entradas advierten en editor | `adr-009-paginas-internas.php`, `inc/meta-boxes/noticias.php`, QA CLI | OK |
| CA-39 Páginas legales (`plantilla-legal.php`) con bloque versión/vigencia/aprobación, TOC anclado y canales Ley 172-13 / B2 | `plantilla-legal.php`, `legal-meta-box.php`, `lmd_parse_legal_toc()`, CDP | OK |
| CA-40 Columna `INFÓRMESE` (`child/footer.php` y pies padre) con 7 enlaces en orden exacto vía `lmd_get_footer_legal_links()`, omitiendo borradores (`0` `href="#"`) + `Preferencias de privacidad` condicional + Mapa del sitio | `adr-009-paginas-internas.php`, `test-paginas-internas.js`, `test-frontera-padre-hijo.js` | OK |
| CA-41 `Declaración de accesibilidad` en borrador omitida automáticamente en `INFÓRMESE` y Mapa del sitio | `adr-009-paginas-internas.php`, `plantilla-mapa-del-sitio.php` | OK |
| CA-42 Limpieza automática de `U+200B` en títulos/slugs al guardar (`wp_insert_post_data`) y lectura | `adr-009-paginas-internas.php`, QA CLI | OK |
| CA-43 Retiro de `/extensiones/` y permanencia de `/foro/` en transición Nivel 3 | Fuera de alcance de código local (runbook Nivel 3; ver `No probado`) | OK (diferido N3) |
| CA-44 Redirecciones 301 en 1 salto para URLs heredadas en producción (Nivel 3) | Fuera de alcance de código local (runbook Nivel 3; ver `No probado`) | OK (diferido N3) |

---

## Bugs encontrados

### B-1 (Media) Suite PHP principal rota: `catalogo: migas y barra son envoltorios vacios` falla tras implementar `toolbar.php`
- **Pasos para reproducir:** Ejecutar `php -c <php.ini> liga-municipal-dominicana/tests/php/run.php`.
- **Esperado:** Suite PHP `100 %` en verde (`0` fallos).
- **Obtenido:** `127 casos, 2500 aserciones, 5 fallos` (previamente `125 casos, 2495 aserciones, 1 fallo`). En `liga-municipal-dominicana/tests/php/cases/plantillas-catalogo.php:47-50`, la aserción `lmd_assert_same( '', trim( lmd_capture( 'lmd_toolbar' ) ), 'barra vacía' )` falla porque `template-parts/components/toolbar.php` ya imprime el HTML de la barra en contexto CLI (`! is_front_page()`).
- **Causa:** `backend-dev` ejecutó `run.php` antes de que `frontend-dev` poblara `toolbar.php`, y `frontend-dev` no volvió a ejecutar `tests/php/run.php` al cerrar los Lotes 1–5.
- **Vuelve a:** `frontend-dev` / `backend-dev` (actualizar el contrato del caso en `plantillas-catalogo.php` o la guarda de contexto de `toolbar.php` y validar `run.php` en verde).

### B-2 (Alta) Desborde horizontal a 320, 768 y 1280 px en todas las vistas de Noticias (`CA-35`, `CA-37`)
- **Pasos para reproducir:** Abrir en Chrome a `320 px`, `768 px` o `1280 px` las rutas `http://lmd.local/noticias/` (`home.php`), `http://lmd.local/category/noticias/` (`archive.php`) o cualquier entrada individual (`single.php` y `liga-municipal-dominicana-child/single.php` vía `template-parts/internal/news-single.php`). También reproducible con `php -c <php.ini> liga-municipal-dominicana/tests/php/run.php --grep="qa adr009"`.
- **Esperado:** `scrollWidth === clientWidth` (`0 px` de desborde horizontal), contenido alineado dentro de `.container` (y columna de lectura `<= 780px` / `lmd-reading-measure` en entrada individual según UX §6.2).
- **Obtenido:** En las 3 rutas medidas por CDP (con tema hijo y tema padre), `scrollWidth > clientWidth` (`335 > 320` en `320 px`, `768 > 753` en `768 px`, `1280 > 1265` en `1280 px`, y desborde también en `A++` 125 %) y el `<h1>` inicia pegado al borde izquierdo (`left = 0 px`).
- **Causa:** `home.php`, `archive.php` y `template-parts/internal/news-single.php` abren `<main id="contenido" ...>` con `lmd_main_open()` pero omiten `<div class="container">`, por lo que las rejillas `.row` de Bootstrap (con márgenes negativos `-0.75rem`) sobresalen del viewport y dejan el contenido sin relleno lateral.
- **Vuelve a:** `frontend-dev`.

### B-3 (Media) Eliminar un servicio (`wp_delete_post`) deja 2 filas huérfanas permanentes en `wp_postmeta`
- **Pasos para reproducir:** Crear un `service` con al menos 2 metas `_lmd_svc_*` (p. ej. `_lmd_svc_area` y `_lmd_svc_costo`) y eliminarlo permanentemente con `wp_delete_post( $id, true )`. Reproducible con `php -c <php.ini> liga-municipal-dominicana/tests/php/run.php --grep="qa adr009"`.
- **Esperado:** `0` filas en `wp_postmeta` para ese `post_id`.
- **Obtenido:** Permanecen **2 filas huérfanas** (`_lmd_service_completo` y `_lmd_service_faltantes`) en `wp_postmeta` cuyo `post_id` ya no existe en `wp_posts`.
- **Causa:** `lmd_on_service_meta_change()` (`inc/internal-pages.php:857-870`) escucha `deleted_post_meta`. Durante `wp_delete_post()`, WordPress borra los metas uno a uno antes de eliminar la fila de `wp_posts`, por lo que `get_post_type( $post_id )` sigue devolviendo `'service'` y `lmd_sync_service_completeness()` vuelve a insertar `_lmd_service_completo` y `_lmd_service_faltantes` con nuevos `meta_id` que ya no están en la lista de borrado.
- **Vuelve a:** `backend-dev` (ignorar `deleted_post_meta` cuando el post esté en proceso de borrado vía `before_delete_post` o validar que la sincronización no re-inserte metas durante eliminación).

### B-4 (Baja) Inexactitudes técnicas y versión desfasada al pie en `liga-municipal-dominicana/README.md`
- **Detalle:**
  1. Línea 477 mantiene `*Versión del tema: 2.2.0-dev — PHP 8.2+ requerido*` (el tema y la línea 360 indican `2.3.0-dev`).
  2. Línea 332 documenta el menú como `Apariencia → Páginas internas` (real en `inc/internal-settings.php:300`: `Theme LMD → Páginas internas`) y lista claves inexistentes (`servicios_directorio_url`, `servicios_visor_sig_url`, `servicios_carta_url`, `datos_gob_org_url`, `powerbi_csv_url`, `copyright_texto`) en lugar del esquema real (`correccion_page_id`, `correccion_email`, `correccion_texto`, `mapa_sitio_page_id`, `prensa_*`, `datos_abiertos_conjuntos`, `powerbi_*`, `como_publicamos_*`).
  3. Líneas 278 y 281 referencian `_lmd_page_*` y `_lmd_auth_cargo` (claves reales: `_lmd_*`, `_lmd_1b_*` y `_lmd_1c_cargo`).
- **Vuelve a:** `frontend-dev` / `backend-dev` (a corregir antes de la segunda ronda QA, donde QA verificará y cerrará `README.md`).

### Observaciones menores (no bloqueantes)
- `archive-service.php:43-46` muestra `<h1>Servicios</h1>` y resumen `.lead`, sin `.lmd-page-meta` (razonable por ser archivo de CPT sin `post_id`).
- `template-parts/internal/news-card.php:42-52` usa `aria-hidden="true"` + `alt=""` en el enlace de imagen para evitar enlaces duplicados adyacentes al titular `<h2>`; funcionalmente accesible, aunque CA-36 mencionaba `alt` descriptivo.
- `.vscode/settings.json` figura modificado en el árbol de trabajo previo al inicio de QA (no fue tocado por QA).

---

## Estado de la BD tras QA

Restaurado al estado base previo a QA: `posts = 4811`, `postmeta = 33041`, `terms = 544`, `users = 31`, `stylesheet = liga-municipal-dominicana-child`, `template = liga-municipal-dominicana`, sin `lmd_internal_settings` ni `lmd_organigrama_pdf_meta` residuales (limpiadas también las filas huérfanas generadas durante la ejecución de la suite `adr-009-paginas-internas.php` y `qa-adr-009-regresiones.php` por B-3).

---

## No probado

- **`modern-web-guidance`:** no está instalado ni en caché local de `npx` (`npx --no-install` cancelado); no se descargaron paquetes externos para preservar el entorno sin dependencias nuevas.
- **Reglas Nivel 3 de producción (CA-16, CA-43, CA-44):** creación/publicación de páginas reales en `lmd.gob.do`, cambio de menús, retiro de `/extensiones/` y redirecciones HTTP 301 en vivo (`/secretario-general/`, `/despacho-del-presidente/`, `/Comunidad/Foro/` → `/foro/`), excluidas de esta iteración hasta aprobación expresa del dueño.
- **Prueba moderada con usuarios reales (CA-23):** tasa de éxito >= 80 % en `<= 3 clics` sobre las fichas de servicio en producción.
- **Auditoría automatizada axe-core / lectores de pantalla (NVDA/JAWS) y otros navegadores (Firefox, Safari):** el contraste y accesibilidad estructural se validaron por inspección de tokens/DOM/CDP en Chrome headless (`WP_DEBUG` en `false` en `wp-config.php`; advertencias PHP vigiladas en salidas HTTP y CLI).

---

## Veredicto: **RECHAZADO** (Primera ronda)

Motivos bloqueantes: **B-1** (suite PHP principal rota con 1 fallo heredado + 4 fallos de regresión QA = **5 fallos**), **B-2** (desborde horizontal real en `home.php`, `archive.php` y `news-single.php` a 320/768/1280 px, incumpliendo CA-35, CA-37 y métrica `0 px` de desborde) y **B-3** (filas huérfanas permanentes en `wp_postmeta` al borrar servicios). Corregir B-1 a B-4 y devolver a QA para segunda ronda con `liga-municipal-dominicana/tests/php/cases/qa-adr-009-regresiones.php` en verde.


---

## Segunda ronda

Fecha: 2026-12-08 (UTC) · Entorno: rama `Development` (`2.3.0-dev`), Local WP encendido (`mysqld`, `nginx`, `http://lmd.local/` HTTP `200`), PHP CLI `8.4.28` con `php.ini` del sitio, Node `v26.13.0` y Google Chrome headless por CDP. No se levantó ni detuvo ningún servicio de Local WP, no se modificó código de producción y la BD local quedó en el estado base (`posts = 4811`, `postmeta = 33041`, `terms = 544`, `users = 31`, `stylesheet = liga-municipal-dominicana-child`, `template = liga-municipal-dominicana`).

### Estado de bugs previos (B-1 a B-4)

| Bug | Estado | Evidencia verificada |
|---|---|---|
| **B-1** (`plantillas-catalogo.php`) | **CERRADO** | `php -l` sin errores; `catalogo: migas y barra son envoltorios vacios` → `catalogo: migas vacias sin ruta y barra segun portada` en verde. |
| **B-2** (`.container` en Noticias) | **PARCIALMENTE CERRADO / REEMPLAZADO POR B-5 y B-6** | `home.php`, `archive.php` y `template-parts/internal/news-single.php` ya envuelven en `<div class="container py-4">`, el caso `qa adr009` pasa (`0` fallos), `<main id="contenido">` tiene `0 px` de desborde y medida editorial `723 px <= 780 px` en `1280 px` (`default`). Sin embargo, la inspección CDP en vivo detectó **B-5** (rejilla `row-cols-*` colapsada) y **B-6** (desborde `+10 px` a `320 px` `A++` en tema padre). |
| **B-3** (huérfanas `wp_postmeta`) | **CERRADO** | `inc/internal-pages.php:856-900` (`lmd_service_deleting_state`, `before_delete_post` / `deleted_post` / `after_delete_post`); `qa adr009: eliminar un servicio no deja filas huerfanas en wp_postmeta` pasa con `0` filas huérfanas tras `wp_delete_post( $svc_id, true )`. *(Nota: la BD base ya contenía 32 filas `_lmd_service_*` huérfanas de `post_id` `18367–18446` previas a esta ronda; esta ejecución no añadió ninguna fila residual).* |
| **B-4** (`README.md`) | **CERRADO** | Línea 477 dice `*Versión del tema: 2.3.0-dev — PHP 8.2+ requerido*`; línea 332 dice `Theme LMD → Páginas internas` y lista exactamente las 17 claves de `lmd_internal_settings` definidas en `inc/internal-settings.php:31-49`; líneas 278–288 coinciden con `_lmd_*`, `_lmd_1b_*`, `_lmd_1c_*`, `_lmd_org_*` y `_lmd_legal_*` de `inc/meta-boxes/paginas-internas.php`. |

### Evidencia ejecutada (Segunda ronda)

- **Lint PHP (`php -l`):** `inc/internal-pages.php`, `home.php`, `archive.php`, `template-parts/internal/news-single.php`, `tests/php/cases/plantillas-catalogo.php` y `tests/php/cases/qa-adr-009-regresiones.php` → **6/6** sin errores de sintaxis.
- **Suite PHP completa (`tests/php/run.php`):** **127 casos, 2503 aserciones, 0 fallos** (`exit 0`).
- **Regresiones QA (`tests/php/run.php --grep="qa adr009"`):** **2 casos, 5 aserciones, 0 fallos** (`exit 0`).
- **Suites Node (7/7 en verde):**
  - `tests/js/test-frontera-padre-hijo.js`: **92/92** (`exit 0`).
  - `tests/js/test-plantillas-y-terceros.js`: **474/474** (`exit 0`).
  - `tests/js/test-paginas-internas.js`: **154/154** (`exit 0`).
  - `tests/test-qa-directory-reactive.js`: **23/23** (`exit 0`).
  - `tests/test-qa-directory-cache.js`: **27/27** (`exit 0`).
  - `tests/test-directory-province-reset.js`: **6/6** escenarios (`exit 0`).
  - `tests/js/test-aviso-provincias.js`: **9/9** (`exit 0`).
- **Verificación HTTP y Chrome CDP en Noticias (`/noticias/`, `/category/noticias/`, y entrada individual `/liga-municipal-dominicana-da-seguimiento-nuevo-criterio-tc-sobre-uso-de-suelo/`):**
  - HTTP `200`, `0` advertencias/errores PHP, `1` `<main id="contenido">`, `1` `<h1>`, `.container` presente en todas las rutas.
  - Medida editorial en entrada individual (`1280 px`, escala `default`): `.lmd-content-body.lmd-reading-measure` = **`723 px`** (`<= 780 px`, `max-width: 72ch = 723.456px`; en `A++` 125 % escala proporcionalmente a `904 px`).
  - **Tema hijo (`liga-municipal-dominicana-child`):** `scrollWidth === clientWidth` (`0 px` desborde) en `320 px`, `768 px` y `1280 px`, tanto en `default` como en `A++` (125 % / `20 px`) y Alto contraste (`rgb(0, 0, 0)` / `rgb(255, 255, 255)`).
  - **Tema padre (`liga-municipal-dominicana`):** `0 px` desborde en `default` (`320 / 768 / 1280 px`) y en `768 / 1280 px` con `A++` + Alto contraste, pero **`scrollWidth = 330 > clientWidth = 320` (`+10 px`)** a `320 px` con `A++` (ver **B-6**).
  - **Rejilla visual de Noticias (tema hijo y tema padre):** **FALLA crítica** en las 3 vistas (`home.php`, `archive.php`, `news-single.php`) por conflicto CSS con `ssd-lib` (ver **B-5**).

### Nuevos bugs encontrados en Segunda ronda

#### B-5 (Alta) Rejilla de Noticias colapsada en columnas de 6–111 px en todas las resoluciones (`CA-35`, `CA-37`)
- **Pasos para reproducir:** Abrir en Chrome `http://lmd.local/noticias/` (`home.php`), `http://lmd.local/category/noticias/` (`archive.php`) o la sección `Otras noticias recientes` de una entrada individual (`template-parts/internal/news-single.php`) a `320 px`, `768 px` o `1280 px` (reproducible tanto en tema hijo como en tema padre).
- **Esperado:** 1 columna por fila en móvil (`320 px`), 2 columnas en tableta (`768 px`) y 3 columnas en escritorio (`1280 px`) según `row-cols-1 row-cols-md-2 row-cols-lg-3` (y 1/3 en `news-single.php`).
- **Obtenido:** En `/noticias/` y `/category/noticias/`, las **9 tarjetas** se comprimen en **1 sola fila horizontal** (`firstColTop === secondColTop`) con columnas de `36 px` (`320 px`, tarjeta de **`6 px`** de ancho), `80 px` (`768 px`, tarjeta de **`50 px`**) y `141 px` (`1280 px`, tarjeta de **`111 px`**), dejando las tarjetas ilegibles. En `news-single.php` (`Otras noticias recientes`) a `320 px`, las **3 tarjetas** quedan en 1 sola fila (`107 px` col / **`77 px`** tarjeta).
- **Causa:** `home.php:56,61`, `archive.php:68,73` y `template-parts/internal/news-single.php:189,197` combinan `.row-cols-*` (Bootstrap 5) con hijos `<div class="col">`. Como `ssd-lib@68e9a100cc28dd05b8fbead0391a57fd1f0b8aee/styles.min.css` (Bootstrap 4) se encola después de `bootstrap@5.2.1`, su regla `.col { flex-basis: 0; flex-grow: 1; }` (`flex: 1 0 0px`) sobrescribe `.row-cols-* > *` y fuerza a todos los hijos `.col` a repartirse en una única fila.
- **Vuelve a:** `frontend-dev` (usar columnas explícitas `col-12 col-md-6 col-lg-4` en `home.php`/`archive.php` y `col-12 col-md-4` en `news-single.php`, o añadir reglas equivalentes de mayor especificidad en `internal.css`).

#### B-6 (Media) Desborde horizontal de `+10 px` en `320 px` con `A++` (125 %) en tema padre (`footer-light.php`)
- **Pasos para reproducir:** Activar el tema padre (`liga-municipal-dominicana`), abrir `http://lmd.local/noticias/`, `/category/noticias/` o una entrada individual a `320 px` y pulsar `A++` (`125 %`).
- **Esperado:** `scrollWidth === clientWidth` (`0 px` desborde) en tema padre e hijo.
- **Obtenido:** `document.documentElement.scrollWidth === 330` vs `clientWidth === 320` (`overflow: +10 px`) en las 3 rutas (`<main>` mide `320 px`, pero `.footer-bottom-right` / `.follow-icons` de `template-parts/footer/footer-light.php` sobresale hasta `right = 330 px`). En el tema hijo (`child/footer.php`) no ocurre (`0 px`).
- **Vuelve a:** `frontend-dev`.

### Tabla de verificación — Criterios impactados en Segunda ronda

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| CA-35 Listado `/noticias/` (`home.php`) y `archive.php` con `.container`, `0` desborde y rejilla responsiva legible | `qa adr009`, Chrome CDP (`320/768/1280`, `A++`, HC, padre/hijo) | **FALLA** (B-5, B-6) |
| CA-37 Entrada individual (`news-single.php`) con `.container`, medida `<= 780px`, relacionadas en rejilla responsiva y `0` desborde | `qa adr009`, Chrome CDP (`320/768/1280`, `A++`, HC, padre/hijo) | **FALLA** (B-5, B-6) |

### Veredicto Segunda ronda: **RECHAZADO**

Los bugs originales **B-1**, **B-3** y **B-4** quedan cerrados (y las suites PHP `127/127` / `2503` aserciones y Node `7/7` están al 100 % en verde). Sin embargo, la verificación visual/DOM en Chrome CDP sobre Noticias reveló **B-5 (Alta)** —la rejilla `row-cols-*` con `.col` colapsa las tarjetas a `6–111 px` por colisión con `ssd-lib` (Bootstrap 4)— y **B-6 (Media)** —desborde `+10 px` en `.footer-bottom-right` del tema padre a `320 px` con `A++`—. Corregir B-5 y B-6 y devolver a QA para tercera ronda.


---

## Tercera ronda

Fecha: 2026-12-08 (UTC) · Entorno: rama `Development` (`2.3.0-dev`), Local WP encendido (`http://lmd.local/` HTTP `200`), PHP CLI `8.4.28` con `php.ini` del sitio, Node `v26.13.0` y Google Chrome headless por CDP. No se levantó ni detuvo ningún servicio de Local WP, no se modificó código de producción y la BD local quedó restaurada al estado base (`posts = 4811`, `postmeta = 33041`, `terms = 544`, `users = 31`, `stylesheet = liga-municipal-dominicana-child`, `template = liga-municipal-dominicana`).

### Estado consolidado de bugs (B-1 a B-6)

| Bug | Estado | Evidencia verificada en Tercera ronda |
|---|---|---|
| **B-1** (`plantillas-catalogo.php`) | **CERRADO** | Validado en Segunda ronda y sostenido en Tercera ronda (`128 casos, 2583 aserciones, 0 fallos`). |
| **B-2** (`.container` en Noticias) | **CERRADO** | `.container py-4` activo en `home.php`, `archive.php` y `news-single.php`; `--grep="qa adr009"` en verde (`2/2`) y `0 px` desborde verificado en CDP. |
| **B-3** (huérfanas `wp_postmeta`) | **CERRADO** | Validado en Segunda ronda y sostenido en Tercera ronda (`qa adr009` `0` fallos). |
| **B-4** (`README.md`) | **CERRADO** | Validado en Segunda ronda; documentación alineada con `2.3.0-dev`, esquema `lmd_internal_settings` y meta-keys reales. |
| **B-5** (Rejilla Noticias colapsada por `ssd-lib`) | **CERRADO** | `home.php:61` y `archive.php` reemplazan `.row-cols-*` + `.col` por `col-12 col-md-6 col-lg-4`; `news-single.php:197` usa `col-12 col-md-4`. Nuevo caso PHP `adr009: rejillas internas sin .row-cols-* ni .col generico y footer.css responsivo` y sección 9 de `test-paginas-internas.js` en verde. Chrome CDP confirma tarjetas legibles y grilla 1/2/3 columnas en tema hijo y padre (`320 px`: 1 col / `290 px` >= `280 px`; `768 px`: 2 cols / `330 px` en listados y 3 cols / `210 px` en relacionadas; `1280 px`: 3 cols / `392 px` >= `280 px`). |
| **B-6** (Desborde `+10 px` a `320 px` `A++` en tema padre) | **CERRADO** | `assets/css/footer.css:121-210` añade `max-width: 100%`, `min-width: 0`, `flex-wrap: wrap` y objetivos táctiles `44x44px` en `.footer-bottom-right` y `.follow-icons`. Chrome CDP en **tema padre** (`stylesheet = liga-municipal-dominicana`) mide `scrollWidth = 320 === clientWidth = 320` (`overflow = 0`), `footerRightMaxX = 305` y `followIconsMaxX = 305` en `320 px` (`default`, `A++` y `A++` + Alto contraste). |

### Evidencia ejecutada (Tercera ronda)

- **Lint PHP (`php -l`):** `home.php`, `archive.php`, `template-parts/internal/news-single.php`, `tests/php/cases/adr-009-paginas-internas.php` y `tests/php/cases/qa-adr-009-regresiones.php` → **5/5** sin errores de sintaxis (`0` errores).
- **Suite PHP completa (`tests/php/run.php`):** **128 casos, 2583 aserciones, 0 fallos** (`exit 0`).
- **Regresiones QA (`tests/php/run.php --grep="qa adr009"`):** **2 casos, 5 aserciones, 0 fallos** (`exit 0`).
- **Suites Node (7/7 en verde):**
  - `tests/js/test-frontera-padre-hijo.js`: **92/92** (`exit 0`).
  - `tests/js/test-plantillas-y-terceros.js`: **474/474** (`exit 0`).
  - `tests/js/test-paginas-internas.js`: **240/240** (`exit 0`).
  - `tests/test-qa-directory-reactive.js`: **23/23** (`exit 0`).
  - `tests/test-qa-directory-cache.js`: **27/27** (`exit 0`).
  - `tests/test-directory-province-reset.js`: **6/6** escenarios (`exit 0`).
  - `tests/js/test-aviso-provincias.js`: **9/9** (`exit 0`).
- **Verificación independiente en Chrome CDP (`http://lmd.local`, 54 mediciones: 3 rutas × 3 viewports × 3 modos × 2 temas):**
  - Rutas medidas: `/noticias/` (`home.php`), `/category/noticias/` (`archive.php`) y `/liga-municipal-dominicana-da-seguimiento-nuevo-criterio-tc-sobre-uso-de-suelo/` (`single.php` padre y `child/single.php` → `news-single.php`).
  - Viewports y modos: `320 px`, `768 px` y `1280 px` en `default`, `A++` (`125 %`) y `A++` + Alto contraste (`rgb(0, 0, 0)` / `rgb(255, 255, 255)`).
  - **Desborde horizontal (`scrollWidth - clientWidth`):** **`0 px`** en las **54/54** mediciones (27 en tema hijo + 27 en tema padre; `320 === 320`, `753 === 753`, `1265 === 1265`).
  - **Rejilla de tarjetas (`/noticias/` y `/category/noticias/`, 9 tarjetas):**
    - `320 px`: **9 filas de 1 columna** (`rowCounts = [1×9]`), ancho **`290 px`** (`>= 280 px`).
    - `768 px`: **2 columnas** (`rowCounts = [2,2,2,2,1]`), ancho **`330 px`**.
    - `1280 px`: **3 columnas** (`rowCounts = [3,3,3]`), ancho **`392 px`** (`>= 280 px`).
  - **Entrada individual (`news-single.php`, 3 tarjetas relacionadas):**
    - `320 px`: **3 filas apiladas** (`rowCounts = [1,1,1]`), ancho **`290 px`** (`>= 280 px`).
    - `768 px`: **3 columnas** (`rowCounts = [3]`), ancho **`210 px`**.
    - `1280 px`: **3 columnas** (`rowCounts = [3]`), ancho **`392 px`** (`>= 280 px`); medida editorial `.lmd-content-body.lmd-reading-measure` = **`723 px`** (`<= 780 px` en `default`).
  - **Pie en tema padre a `320 px` (`A++` y `A++` + Alto contraste):** `.footer-bottom-right` y `.follow-icons` acotados a `right = 305 px <= 320 px`.
  - **Salud de ejecución:** `0` advertencias/errores PHP, `1` `<main id="contenido">` y `1` `<h1>` en todas las rutas y ambos temas. BD restaurada a `stylesheet = liga-municipal-dominicana-child`.

### Tabla de verificación — Criterios impactados en Tercera ronda

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| CA-35 Listado `/noticias/` (`home.php`) y `archive.php` con `.container`, `0` desborde y rejilla responsiva legible | `qa adr009`, `test-paginas-internas.js` (240/240), Chrome CDP (`320/768/1280`, `A++`, HC, padre/hijo) | **OK** |
| CA-37 Entrada individual (`news-single.php`) con `.container`, medida `<= 780px`, relacionadas en rejilla responsiva y `0` desborde | `qa adr009`, `test-paginas-internas.js` (240/240), Chrome CDP (`320/768/1280`, `A++`, HC, padre/hijo) | **OK** |

### Veredicto Tercera ronda: **APROBADO**

Todos los criterios aplicables en entorno local (**44/44 CA**, con CA-16, CA-43 y CA-44 documentados para ejecución Nivel 3 en producción) y los bugs **B-1 a B-6** quedan **CERRADOS**. Suite PHP (`128 casos, 2583 aserciones, 0 fallos`), regresiones (`2 casos, 5 aserciones, 0 fallos`), suites Node (`7/7` al `100 %`) y verificación CDP (`54/54` mediciones en tema hijo y tema padre con `0 px` de desborde y rejillas responsivas válidas) en verde.



---

## Cuarta ronda (cierre I-1 y M-1 a M-5)

Fecha: 2026-12-08 (UTC) · Entorno: rama `Development` (`2.3.0-dev`), Local WP encendido (`http://lmd.local/` HTTP `200`), PHP CLI `8.4.28` con `php.ini` del sitio y Node `v26.13.0`. No se levantó ni detuvo ningún servicio de Local WP, no se modificó código de producción ni `.vscode/settings.json`, no se realizaron commits/push y la BD local quedó restaurada al estado base (`posts = 4811`, `postmeta = 33041`, `terms = 544`, `users = 31`, `stylesheet = liga-municipal-dominicana-child`, `template = liga-municipal-dominicana`).

### Verificación de hallazgos (I-1 y M-1 a M-5)

| Ítem | Archivo / Cobertura | Estado | Evidencia verificada |
|---|---|---|---|
| **I-1** (Controles Contacto y Carta Compromiso) | `inc/meta-boxes/paginas-internas.php`, `plantilla-contacto.php`, `plantilla-carta-compromiso.php`, `tests/php/cases/adr-009-paginas-internas.php` | **CERRADO** | Sección colapsable `<details>` con `<label for="...">` para `_lmd_contacto_apartado_postal`, `_lmd_contacto_linea_atencion`, `_lmd_contacto_mapa_url`, `_lmd_contacto_mapa_referencias` y `_lmd_carta_resumen_compromisos`; limpieza `U+200B`, saneamiento `https`/local y `wp_kses_post`, borrado con `delete_post_meta()` cuando queda vacío o inválido (`javascript:`, `#`). Validado en test PHP `adr009: I-1 controles de Contacto y Carta Compromiso, saneamiento y borrado si queda vacío` y en renderizado HTTP en vivo sobre `http://lmd.local` (`9/9` comprobaciones PASS). |
| **M-1** (Teléfono prensa sin dígitos) | `template-parts/internal/news-single.php:168-179` | **CERRADO** | `preg_replace( '/[^\d+]/', '', $prensa_tel )` valida `$tel_href !== ''` antes de emitir `<a href="tel:...">`, degradando a `<span>` si no hay dígitos marcables. |
| **M-2** (Validación `attachment` en IDs) | `inc/meta-boxes/paginas-internas.php:81-87, 104, 704, 707, 781`, `tests/php/cases/adr-009-paginas-internas.php` | **CERRADO** | `lmd_meta_sanitize_attachment_id()` exige `get_post_type( $att_id ) === 'attachment'` para `sede_foto_id`, `himno_audio_id`, `_lmd_1c_foto_id` y descargas. Validado por test PHP `adr009: M-2 validación de tipo attachment en sede_foto_id, himno_audio_id y _lmd_1c_foto_id`. |
| **M-3** (`untrashed_post` invalida transients) | `inc/hooks.php:65`, `tests/php/cases/adr-009-paginas-internas.php` | **CERRADO** | `add_action( 'untrashed_post', 'lmd_clear_home_transients_on_save' )` invalida `lmd_organigrama_tree_v1` y transients asociados al restaurar desde papelera. Validado por test PHP `adr009: M-3 untrashed_post invalida transient lmd_organigrama_tree_v1`. |
| **M-4** (Completitud `service` sin nonce de meta-box) | `inc/internal-pages.php:922-942`, `tests/php/cases/adr-009-paginas-internas.php` | **CERRADO** | `lmd_on_service_save_sync_completeness()` en `save_post_service` (prioridad `20`) recalcula `_lmd_service_completo` y `_lmd_service_faltantes` e invalida transients en `wp_update_post()` / Edición Rápida / REST. Validado por test PHP `adr009: M-4 wp_update_post sobre service recalcula _lmd_service_completo sin nonce de meta-box`. |
| **M-5** (Paginación segura en Directorio JS) | `assets/js/directory-search.js:450-465` | **CERRADO** | `parsedTotalItems` y `remaining` acotados con `Math.max(0, parseInt(..., 10) || 0)` evitando `NaN` o negativos en el pie del listbox; `node --check` y suites de directorio en verde. |

### Evidencia ejecutada (Cuarta ronda)

- **Lint PHP (`php -l`) y JS (`node --check`):**
  - PHP (`5/5`, `0` errores): `inc/meta-boxes/paginas-internas.php`, `inc/hooks.php`, `inc/internal-pages.php`, `template-parts/internal/news-single.php`, `tests/php/cases/adr-009-paginas-internas.php`.
  - JS (`1/1`, `0` errores): `assets/js/directory-search.js`.
- **Suite PHP completa (`tests/php/run.php`):** **132 casos, 2618 aserciones, 0 fallos** (`exit 0`, incluye los 4 casos nuevos de I-1, M-2, M-3 y M-4).
- **Regresiones QA (`tests/php/run.php --grep="qa adr009"`):** **2 casos, 5 aserciones, 0 fallos** (`exit 0`).
- **Suites Node (7/7 en verde):**
  - `tests/js/test-frontera-padre-hijo.js`: **92/92** (`exit 0`).
  - `tests/js/test-plantillas-y-terceros.js`: **474/474** (`exit 0`).
  - `tests/js/test-paginas-internas.js`: **240/240** (`exit 0`).
  - `tests/test-qa-directory-reactive.js`: **23/23** (`exit 0`).
  - `tests/test-qa-directory-cache.js`: **27/27** (`exit 0`).
  - `tests/test-directory-province-reset.js`: **6/6** escenarios (`exit 0`).
  - `tests/js/test-aviso-provincias.js`: **9/9** (`exit 0`).
- **Verificación funcional HTTP/WP de I-1 (`http://lmd.local`):**
  - Páginas temporales `qa-i1-contacto-temporal` (`page-templates/plantilla-contacto.php`) y `qa-i1-carta-temporal` (`page-templates/plantilla-carta-compromiso.php`) guardadas vía `lmd_save_internal_page_meta()`: HTTP `200`, `0` errores PHP, `_lmd_contacto_apartado_postal` sin `U+200B` y con `<script>` escapado, `_lmd_contacto_linea_atencion` enlazado con `tel:8095550199`, `_lmd_contacto_mapa_url` con `esc_url()`, `_lmd_contacto_mapa_referencias` escapado sin `<img onerror=...>` ejecutable, y `_lmd_carta_resumen_compromisos` saneado con `wp_kses_post` (`<strong>5 días</strong>` preservado y `<script>` eliminado). Páginas temporales eliminadas con `wp_delete_post(..., true)` al cerrar.

### Veredicto Cuarta ronda: **APROBADO**

Cierre verificado al 100 % para **I-1** y **M-1 a M-5** sin bugs bloqueantes ni regresiones (`132/132` casos PHP / `2618` aserciones, `2/2` regresiones `qa adr009`, `7/7` suites Node, `9/9` checks HTTP/WP de I-1 y BD local restaurada).
