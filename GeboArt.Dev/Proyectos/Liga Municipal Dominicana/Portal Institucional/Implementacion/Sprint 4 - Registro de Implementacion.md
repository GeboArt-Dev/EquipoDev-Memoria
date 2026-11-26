---
tags: [portal-institucional-lmd, implementacion]
sprint: S4
fecha: 2026-11-22
---
# Sprint 4 - Registro de Implementación

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · ADR: [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]]

Todo lo validado es comportamiento en WordPress local (lmd.local), **no** producción. Rama `Development`, sin push.

## Respaldo previo
BD local exportada con mysqldump de Local antes de tocar nada (109 MB, 121 tablas, verificado no vacío) en la carpeta temporal de la sesión (`scratchpad/backups/lmd-local-pre-sprint4.sql`). Sin credenciales en notas.

## Commits (locales)
| Hash | Historia | Contenido |
|---|---|---|
| af9a939 | HU-T7 | Fix de provincia (`home-portal.js` + test de node), aprobado antes por QA y reviewer |
| 138341b | HU-10.1 | `inc/template-tags.php`, un solo `<main id="contenido">`, `single.php` del padre, hooks `lmd_after_header`/`lmd_before_footer`, `front-page.php` sin dependencia del hijo, runner PHP mínimo (`tests/php/run.php`) |
| 475d728 | HU-10.3 | `inc/options.php`, panel "Portal LMD", retiro de controles legados; caso 12 |
| 7405ad9 | HU-10.4 | `inc/upgrade.php`, `inc/cli.php`, `migrar-local.php`; caso 13 |
| 98f463c | HU-10.2 | Hijo reescrito; el padre registra `lmd-base` y deja de encolar `get_stylesheet_uri()`; test de node de frontera |

## Pruebas ejecutadas (resultado real)
- `php -l` en todos los PHP modificados o nuevos: 0 errores.
- Runner PHP en lmd.local: **31 casos, 219 aserciones, 0 fallos** (catálogo, caso 12, caso 13).
- `test-frontera-padre-hijo.js`: **98/98**. Node previos (`test-directory-province-reset`, `test-qa-directory-cache` 27/27, `test-qa-directory-reactive` 23/23): en verde.
- CA-05 con `curl` (9 vistas: portada, 2 páginas, noticia, búsqueda, búsqueda vacía, 404, archivo, categoría) con el padre activo y con el hijo activo: 1 `<main id="contenido">`, 1 `<h1>` y 1 salto al contenido en cada una. 0 avisos PHP en el HTML.
- Hoja de estilos: con el hijo, `lmd-base` y `lmd-child` una vez cada una, 0 `lmd-style`.
- Migración sobre la BD local, origen `liga-municipal-dominicana-child` (los `theme_mods` reales están ahí; el padre no tiene claves): simulación = 0 escrituras y hash igual; ejecución 1 = 9 migradas, 17 descartadas, 1 escritura; ejecución 2 = 0 migradas, 9 conservadas, 0 escrituras, hash idéntico; simulación posterior idéntica. Opción autocargada.
- HU-10.3: 10 claves guardadas, cambio padre -> hijo -> padre -> hijo: 10/10 conservadas, hash idéntico.
- Capacidad: un usuario Autor simulado no tiene `edit_theme_options` (comprobado en el runner, no por la interfaz).
- Estado final local: hijo activo (reversible reactivando el padre: `switch_theme`).

## No validado
- WP-CLI no existe en Local: `inc/cli.php` solo pasó `php -l`; la misma lógica se ejecutó con `migrar-local.php`.
- Interfaz real del Customizer (guardado con nonce desde el navegador) y Tab/lector de pantalla.
- Validador HTML (vnu): no autorizado; "0 errores de anidamiento" queda sin verificar (solo conteo de `<main>`).
- Producción: nada ejecutado.

## Desviaciones del ADR
1. `lmd_host_matches()` vive en `template-tags.php` (no en options) para que HU-10.1 funcione sin HU-10.3.
2. `lmd_migrate_portal_options()` devuelve `WP_Error` si no hay origen (el CLI lo convierte en `WP_CLI::error`).
3. `lmd_time()` usa nombres de mes propios en español, no `wp_date`, para no depender del idioma del sitio.
4. Migas: siguen embebidas en el hero de `archive/home/index` (dentro de `<main>`) hasta el ADR 005; mover el nav rompía el diseño.
5. `lmd_get_indicadores_destacados`, `lmd_get_sellos_vigentes`, `lmd_home_sections` y `lmd_directory_upstream_failed` no se definen: pertenecen a ADR 002/003. Controles de `indicadores_destacados` y `medicion.*`: solo settings.
6. Parciales de pie/cabecera del padre y secciones de portada siguen leyendo `theme_mods` legados (sus controles ya no están en el Customizer); se resuelven en ADR 005/003.
7. `lmd-base` se crea ya en el padre (el ADR lo asigna al ADR 003) para que el `style.css` del hijo se encole.
8. Se añadió `h1` a `page-quienes-somos.php` y título dinámico a `index.php` (búsqueda) para cumplir 1 `<h1>`.
9. Entre 138341b y 98f463c el hijo (cabecera con `<main>`) no cumple CA-05; el estado final sí.

## Pendiente de S4
HU-11.1 y HU-13.1 pertenecen a ADR 002 y ADR 003 (no a ADR 001); no se implementaron. HU-18.5 (README de hooks) es S8. El README del padre no se actualizó.

## Ronda de review 1 (2026-11-22)
- 5c6b983: `.gitignore` pasa a `/index.php` y se versiona `liga-municipal-dominicana-child/index.php` (HU-10.2). Solo queda ignorado el `index.php` de la raíz.
- 088d106: se commitea `tests/php/cases/qa-sprint4-limites.php`.
- Commit `fix(tema)`: la CLI emite `WP_CLI::warning` si el origen no tiene ninguna clave del mapa (H-2; no ejecutable sin WP-CLI, solo `php -l`).
- Commit `docs(tema)`: README con las 7 secciones del panel Portal LMD, frontera padre/hijo, runbook con `--origen`, pruebas; versión del padre `2.0.0-dev` en `style.css` y `LMD_VERSION`.
- Resultados: `php -l` 0 errores; runner PHP 42 casos, 353 aserciones, 0 fallos; node 98/98, cache 27/27, reactive 23/23, province-reset exit 0.
- Sin cambios (a ADR 004/005): H-4, desviación 9, exclusión de `tests/` del release.

## Ronda S4b: HU-11.1 y HU-13.1 (2026-11-22)
Entorno: Local seguía arriba (MySQL 10010 y nginx 10011); no se abrieron procesos nuevos. Respaldo nuevo antes de empezar: `scratchpad/backups/lmd-local-pre-hu111-131.sql` (109 MB). Alcance confirmado en Estimación de Historias y ADR 002 §11 / ADR 003 §11: HU-11.1 = tareas 1 a 3 del ADR 002 (S4); HU-13.1 = tareas 1 y 2 del ADR 003 (S4).

| Hash | Historia | Contenido |
|---|---|---|
| 4dfacef | HU-11.1 | Sin fixtures ni filtros de simulación en `directory-api.php`; 503 `lmd_directorio_no_disponible` con `Retry-After: 30` (provincias y entidades); retiro de `banner-carrusel`, `section-stats`, `section-transparency`, `section-agenda-helpdesk`, `section-highlights` y de `lmd_home_stats/slides/agenda_events/helpdesk_data`; README sin "A+", sin mock y sin esas funciones |
| 16cd326 | HU-13.1 | Poppins latin 4 pesos (31 KB, OFL), Bootstrap 5.2.1 local (MIT), sprite de 19 iconos Remix Icon 4.6.0 (Apache-2.0), `tokens.css`, `base.css`, `inc/assets.php` (handles `lmd-vendor-bootstrap`, `lmd-tokens`, `lmd-base`; precarga 400; script `lmd-js`; editor sin CDN; sin highlight.js), `lmd_icon()` |
| 2c378ac | menores | Aviso de CLI (`lmd_migration_report_warning`) también cuando todas las claves son desconocidas o descartadas; README con `-c <php.ini del sitio>` |

### Pruebas (resultado real)
- `php -l` en todos los PHP versionados: 0 errores.
- Runner PHP: **55 casos, 1072 aserciones, 0 fallos** (nuevos: directorio-503, activos-base, avisos de caso 13).
- Node: frontera 98/98, integridad 14/14 (CA-01, CA-02), activos 53/53, cache 27/27, reactive 23/23, province-reset exit 0.
- lmd.local con hijo y con padre: 1 `<main id="contenido">` y 1 `<h1>` en 9 vistas; HTML con preload de Poppins, `lmd-js`, tokens y base; 0 peticiones a `cdn.jsdelivr.net/npm/bootstrap` y a `cdnjs`; activos nuevos responden 200; 0 avisos PHP.

### Alcance acotado de HU-13.1 y desviaciones
1. Siguen en CDN a propósito (tareas posteriores): Tailwind, DM Sans, Material Symbols y el `@import` de Poppins en `components.css` (HU-13.2, S5), `ssd-lib` y `official-header@latest` sin SRI (HU-13.3, S5), Remix Icon 2.5.0 como fuente (ADR de cabecera). Por eso CA-10 es solo parcial.
2. `lmd-base` ahora es `base.css` (según ADR 003). El `style.css` del padre se conserva como handle transitorio `lmd-legacy-style` (se absorbe en HU-13.2); esto reemplaza lo hecho en HU-10.2 (`lmd-base` = style.css). El hijo sigue dependiendo de `lmd-base`.
3. No se creó `print.css` ni se reescribió `components.css` (S5).
4. HU-11.1 deja fuera lo que el ADR asigna a S8: caché acotada, breaker, `X-LMD-Data-Source` (sigue enviado), catálogo ONE, `rest-errors.php`. El 503 usa un filtro `rest_post_dispatch` propio mínimo.
5. Con el relleno retirado, la portada queda temporalmente sin carrusel, cifras, transparencia ni agenda hasta HU-14.x (S6); `stamps` sigue en la portada hasta HU-11.2 (S5).

### No validado
- El 503 con `Retry-After` solo se probó en el runner (reproduciendo `rest_post_dispatch`); no por HTTP real, porque exigiría que METM falle y evitar llamar al METM de producción.
- `tests/test-live-metm-qa.php` (script antiguo, fuera de CA-01) todavía referencia las funciones de mock retiradas y ya no es ejecutable; queda para reubicar o retirar en ADR 004.
- Regresión visual a 320/768/1280 y Lighthouse: no ejecutados. Contraste y aspecto con Poppins local sin revisar en navegador.

## Ronda S4b-fix (2026-11-22)
| Hash | Hallazgo | Cambio |
|---|---|---|
| 28d04d2 | H-S4b-1 | `home-portal.js`: el catch interno ya no pisa el mensaje; cualquier fallo (503, 500, no JSON, red) muestra "No pudimos cargar el directorio en este momento. Intente de nuevo en unos minutos." con Reintentar y "Ir al portal oficial", sin exponer texto técnico. Mismo texto en `inc/assets.php`. Prueba `tests/js/test-directory-503.js`: contra el JS anterior falla ("Error HTTP 503"), con el arreglo pasa (4 escenarios) |
| 177d9af | H-S4b-3 | `directory-api.php`: `lmd_directory_upstream_looks_like_error()`; un 200 con forma de error (`code+message`, `success:false`, `status:error`, `data.status>=400`, `error`) es fallo: 503 neutral o copia guardada, sin cachear. Una lista vacía legítima sigue siendo éxito. Casos nuevos en el runner (sin el arreglo fallaban 8 aserciones) |
| adb6308 | menores | Se elimina `banner-default.php` (Lorem ipsum; grep: ninguna plantilla lo incluía). Customizer: el radio de estilo ofrece solo "Noticia destacada con lista" con la nota "El carrusel manual estará disponible en una próxima versión"; los controles de cantidad y avance automático del carrusel quedan ocultos (`active_callback` falso) y sus settings siguen registrados; la validación sigue aceptando `carrusel` (esquema del ADR). Se reactivan en HU-14.2 (S6). README ajustado |

H-S4b-2 (Spec): no se tocó, la aclara el coordinador.

Resultados reales: `php -l` 0 errores; runner PHP 57 casos, 1088 aserciones, 0 fallos; node frontera 98/98, integridad 14/14, activos 53/53, directory-503 4/4, cache 27/27, reactive 23/23, province-reset OK; lmd.local 9 vistas con 1 `<main>` y 1 `<h1>`.
Efecto colateral local: durante la demostración "sin arreglo" se cachearon respuestas de error como éxito; se borraron 36 transients de caché del directorio (`lmd_dir_q_*`/`lmd_dir_st_*`, regenerables) en lmd.local.
No validado: el mensaje neutral en navegador real (solo DOM simulado con vm).

## Ronda S4b-cierre (2026-11-22)
| Hash | Cambio |
|---|---|
| 8dae770 | Seguridad: `git rm tests/test-live-metm-qa.php` (ejecutable por web, leía y mostraba parte de `METM_API_DIRECTORIO_TOKEN`, llamaba funciones retiradas). Referencias actualizadas en `README.md` (raíz de themes) y `liga-municipal-dominicana/README.md` (ahora apuntan al runner PHP) |
| fe823e9 | Guardia `if ( 'cli' !== PHP_SAPI ) exit;` en los 6 casos de `tests/php/cases/` (`run.php` y `migrar-local.php` ya la tenían) |
| 7b8a8dc | `directory-api.php`: la lista `entidades`/`data` debe ser arreglo secuencial (`array_is_list`); si no, copia guardada o 503 neutral y sin cachear. Caso nuevo: sin el arreglo fallaba 8 aserciones, con él pasa; la lista vacía legítima sigue siendo éxito |

Auditoría de secretos: grep de echo/print/var_dump/error_log/fwrite/console.log con token/key/secret/password en todo lo versionado: 0 coincidencias salvo `console.log('tokens.css…')` (falso positivo); scripts de `release/` sin secretos; no hay otro PHP en `tests/` sin guardia. No se tocó producción.
Resultados: `php -l` 0 errores; runner PHP 58 casos, 1098 aserciones, 0 fallos; 7 suites node en verde.

## Sprint 5 - avance (2026-11-22)
Respaldo previo: `scratchpad/backups/lmd-local-pre-sprint5.sql`. Orden de trabajo: HU-16.1, HU-11.2, HU-11.3, HU-15.2, HU-13.3, HU-13.2 (la más grande, al final).

| Hash | Historia | Resultado |
|---|---|---|
| d0b3ea0 | HU-16.1 | `inc/secrets.php` (constante, entorno, heredadas con aviso; nunca `get_option`), `lmd_metm_base_url` (solo https, sin filtro), `lmd_metm_auth_headers` (una cabecera; ninguna sin token). Runner: 65 casos en verde. `test-seguridad.js` 8/8. Limitación: en lmd.local la constante heredada `METM_API_DIRECTORIO_TOKEN` está definida (no se imprime), por eso el caso 14 literal (sin ninguna constante) no es reproducible en este proceso: se verificó que el valor de la opción heredada no sale en ninguna cabecera y que hay exactamente 1 cabecera. El actualizador de GitHub (get_option del token) queda para HU-16.2 (S7) y está excluido a propósito de CA-09 estático |
| 6fef365 | HU-11.2 | CPT `certificacion` no público (REST y `/certificaciones/` dan 404 en lmd.local), metas y meta box saneado, `inc/sellos.php`, `stamps.php` sin WP_Query ni relleno, fuera de la portada, pies condicionados, aviso interno a 90 días, paso de esquema 3 (flush rewrite; `LMD_DB_VERSION` = 3). Runner 72 casos en verde. HTTP en lmd.local: sin sellos 0 bloque; con 1 vigente y 1 vencido solo sale el vigente con 2 `<time datetime>` (datos de prueba borrados). Los sellos antiguos de lmd.local quedan ocultos hasta cargarles norma, fechas y verificación (comportamiento previsto, RS-3). Estilo visual del sello (UX §4.5) pendiente del ADR de pie |
| c9ee407 | HU-11.3 | CPT `lmd_indicador` no público, metas tipadas, meta box que dice qué falta, traza en `post_content` + revisiones, `lmd_indicador_es_valido`, frescura y destacados (máx. 4). Runner: caso 10 y relacionados. Supuesto: sin umbral de frescura definido se usa 90 días (decisión pendiente de data-analyst). Los selectores del Customizer para destacados no se crearon (setting ya existe; llegan con HU-14.x). La instantánea no se guarda en la primera inserción (ID 0), solo en ediciones con nonce |
| 6d9fd76 | HU-15.2 | `inc/breadcrumbs.php`, `components/migas.php`, `migas.css`, `lmd_breadcrumbs()` en las plantillas del padre (se retira el nav embebido en el hero: cierra la desviación 4). Portada sin migas; BreadcrumbList emitido por la plantilla salvo que el filtro `lmd_breadcrumb_emit_jsonld` lo apague (ADR 006). Runner: 85 casos en verde; HTTP en lmd.local: 1 nav y 1 JSON-LD en página, búsqueda y 404; 0 en portada. El validador de schema.org no se ejecutó (sin herramienta autorizada) |
| 82ac2bd | HU-13.3 | `lmd_pinned_assets()` con ssd-lib (commit 68e9a10, 2023-03-27), official-header (commit 2f4bdcd, 2023-11-23) y d3 7.9.0 / d3-flextree 2.1.2 / d3-org-chart 3.1.1; SRI sha384 calculado sobre el archivo descargado (coincide con el contenido que se servía sin versión, así que no cambia el comportamiento). Sin `@latest`, sin d3js.org, sin `<script>` sueltos de Bootstrap. Runner 88 casos en verde; `test-terceros-fijados.js` 27/27; HTML en lmd.local con `integrity` y `crossorigin` en `sdd` y `official-header`. No verificado en navegador que el navegador acepte el SRI (sin navegador); el hash se comprobó con `openssl` contra la misma URL. "≤ 1 dominio de terceros" sigue pendiente de HU-13.2 (Tailwind, Google Fonts, Remix 2.5.0) |
| 872b044 | HU-13.2 | Tailwind, DM Sans, Material Symbols, `@import` de Poppins, imágenes googleusercontent y selector de idioma retirados. `section-directory-sig`, `section-services` y `section-news` reescritas con clases `lmd-` (`home.css`) e iconos del sprite (+8 símbolos; JS usa `spriteUrl`). Se eliminaron los servicios y noticias de relleno y las cifras inventadas del visor ("393 territorios", "capas en línea"): sin servicios/noticias la sección no existe; el visor SIG solo sale si `directorio.sig_url` está configurado (hoy no lo está en lmd.local, así que Territorio es solo el directorio). Colores retirados (#BB001E, #002D5D, #0A2540) pasan a tokens. Runner 93 casos en verde; node 10 suites en verde (`test-sin-terceros.js` 21/21); HTML: único dominio de recursos de terceros = `cdn.jsdelivr.net`, 0 Tailwind. |

### Regresión visual básica (Sprint 5)
Con Chrome headless local (sin instalar nada) se capturó la portada antes y después a 768 y 1280 px (`scratchpad/shots/`): la estructura se conserva (cabecera, directorio, noticias y pie); cambia por diseño que ya no hay tarjetas de servicios ni visor con imagen. **320 px no es verificable con esta herramienta**: Chrome no baja de ~500 px de ventana, y la captura a 320 sale recortada, así que no se afirma nada del reflujo a 320. Sin comparación píxel a píxel ni axe/NVDA.

### Pendiente tras S5
- Remix Icon 2.5.0 sigue como fuente desde jsDelivr hasta el ADR de cabecera (HU-20.x); `home-portal.css` (combobox) y los CSS heredados (header/layout/main/footer) siguen sin absorberse en `components.css` (parte de la tarea 4 de ADR 003).
- Selectores del Customizer para indicadores y estilo carrusel (HU-14.x, S6); estilo visual de sellos (ADR 005).
- Umbral de frescura de indicadores (decisión de data-analyst), `META` de ficha.
- Sin respaldo posterior a S5: el de partida es `lmd-local-pre-sprint5.sql`.

## Sprint 5 - fix CA-09 (2026-11-22)
| Hash | Cambio |
|---|---|
| 8b96dcb | `inc/theme-github-updater.php` reescrito: token solo con `lmd_get_secret('LMD_THEME_GITHUB_TOKEN')` (constante o entorno); se retiran `get_option('LMD_github_token')`, la constante `GITHUB_TOKEN`, el `register_setting` y el campo del formulario; la pantalla muestra solo "Activado/Desactivado" y "Configurada/No configurada" (sin valor ni prefijo). Apagado por defecto: sin `LMD_GITHUB_UPDATER_ENABLED` no se registra ningún filtro (0 peticiones). El token solo se adjunta a URL `https://api.github.com/repos/{owner}/{repo}/releases/...` (no a github.com, objects.githubusercontent ni otros hosts; se rechazan http, credenciales y hosts engañosos). README con la migración del secreto sin valores (definir la constante y borrar la opción antigua, Nivel 3 para TIC). Efecto: mientras TIC no active el interruptor, el tema no se auto-actualiza desde GitHub (se actualiza con el zip del release) |
| 3070361 | `test-seguridad.js` ya no excluye el actualizador y añade las 3 regex literales del ADR 004. No fue necesario ajustar la regex general: ninguna función legítima de `inc/secrets.php` usa `get_option` (solo constante, entorno y `SELECT 1`), así que no hay falsos positivos; la cadena `'LMD_github_token'` en `secrets.php` aparece solo en la lista de `lmd_legacy_option_exists` (sin `get_option`) y `LMD_THEME_GITHUB_TOKEN` no coincide con `\bGITHUB_TOKEN\b` |
| e9f7dd4 | JSON-LD de migas con `JSON_HEX_TAG`, `JSON_HEX_AMP`, `JSON_HEX_APOS` y `JSON_HEX_QUOT`; el caso nuevo falla sin las banderas (3 aserciones) y pasa con ellas |
| b1b386f | Se versionan los casos de QA `qa-sprint5.php` |

Resultados: `php -l` 0 errores; runner PHP 108 casos, 1453 aserciones, 0 fallos (incluye 6 casos del actualizador y 1 de JSON-LD); 10 suites node en verde (`test-seguridad.js` 13/13). Regex literal de CA-09 sobre todo el tema, tests incluidos: 0 coincidencias salvo la propia definición de la regex en `test-seguridad.js`. Los hallazgos visuales de QA (menú a 768, pie, columna CONÓCENOS, icono de Threads) no se tocaron: son de S6.
No validado: la pantalla del actualizador en navegador (el runner la renderiza como administrador); el flujo real de actualización contra GitHub (apagado y sin acceso).
- Corrección posterior: el README citaba la constante genérica por su nombre y daba 1 coincidencia de la regex literal; se reformuló (commit docs) y quedó en 0.

## Sprint 5 - cierre de menores del review (2026-11-22)
Respaldo previo a S6: `scratchpad/backups/lmd-local-pre-sprint6.sql`. Una prueba por corrección en `tests/php/cases/z-cierre-s5.php` (contra el código anterior fallan 17 aserciones; con los arreglos 0).
| Hash | Menor | Cambio |
|---|---|---|
| 0facc91 | METM | `'redirection' => 0` en la petición upstream |
| 8664985 | Actualizador | Authorization se retira en `requests-requests.before_redirect` si cambia el host; se rechazan `..` y `%2e` en la ruta; README corregido (los assets redirigen a objects.githubusercontent.com) |
| a77a9f1 | CPT | `certificacion` con `capability_type page` y `map_meta_cap`; un Autor no publica sellos. En lmd.local el rol Editor no tiene `publish_pages`, así que la prueba compara "el sello sigue la misma regla que las páginas" |
| d5cea6c | Sello | `sandbox="allow-scripts allow-same-origin"` + `referrerpolicy="no-referrer"` (permiso mínimo supuesto; **no verificado con el sello real de la OGTIC**, no hay URL real en lmd.local: si el sello necesitara otro permiso habría que ampliarlo); meta box con `is_scalar` |
| f97cb1c | SRI | d3-org-chart en `/build/d3-org-chart.min.js` (es el `main` del paquete); SRI recalculado con curl: idéntico |
| eb42fd7 | Indicadores | Traza también en la primera inserción (sin ID, exige `edit_pages` y nonce); la caché `lmd_cifras_v1` se invalida con `transition_post_status` (edición rápida y acciones en bloque). Se actualizó una aserción de `qa-sprint5.php` que fijaba el comportamiento anterior |
| 509f85c | Pruebas | `z-cierre-s5.php` |
Resultados: runner PHP 116 casos, 1487 aserciones, 0 fallos.

## Sprint 6 - avance (2026-11-22)
Respaldo previo: `scratchpad/backups/lmd-local-pre-sprint6.sql`.
| Hash | Historia | Resultado |
|---|---|---|
| fcb4d0a | HU-15.1 | `inc/seo.php`: description, canonical, Open Graph, Twitter Card, título (portada = "Liga Municipal Dominicana (LMD)"), robots (búsqueda y 404 noindex, follow), JSON-LD con un solo `@graph` (organización, WebSite, NewsArticle, BreadcrumbList); desactivado con plugin SEO; se retiran los meta de `header.php` (ahora también con el hijo); `og-default.png` 1200x630 generada con el logo existente (no hay `logo-lmd-512.png`, así que el logo no se imprime). No se validó con el validador de schema.org |
| 0d18e7a | HU-14.4 | `lmd_lugar` y `lmd_fuente_autor` con meta box; sin lugar la noticia no entra en la portada (en lmd.local ninguna noticia tiene lugar: la sección Actualidad no se ve hasta cargarlos) |
| 9dc2000 | HU-14.1/14.2 | Portada D4: hero (único H1), Territorio, Dato, Servicio, Rendición, Actualidad (destacada o carrusel manual), barra tras Territorio, `carousel.js` (sin bucle, autoplay opcional con Pausa, `aria-disabled`, `inert`), Customizer con "Carrusel manual" seleccionable. Runner 132 casos en verde, node en verde. Pendiente: selectores del Customizer para los 4 indicadores (el setting es una lista; se necesita un control propio) |
Pendiente de S6 (no hecho aún): HU-15.3 barra de herramientas, HU-20.2 cabecera y pie, HU-17.1 banner de consentimiento, hallazgos de QA a 768 y pie, Remix 2.5.0 local, H-1 (theme_mods legados en pies del padre).

## HU-16.2 - Actualizador completo desde releases (2026-11-22)
Decisión del dueño: [[Decision - Token METM y Actualizador 2026-11-22]]. Referencia leída en solo lectura: `municipalidad/inc/theme-github-updater.php` de METM (2333 líneas); no se modificó nada de METM ni se copiaron secretos.
| Hash | Cambio |
|---|---|
| d9cac13 | `inc/theme-github-updater.php` reescrito sobre la base segura de 8b96dcb |
**Se tomó de METM:** caché de la consulta (1 h) y espera ante errores (15 min) con estado de la última consulta; interpretación del límite de tasa (403/429 y cabeceras `x-ratelimit-*`); filtro `pre_set_site_transient_update_themes` con `response`/`no_update`; renombrado de la carpeta en `upgrader_source_selection`; pantalla de estado.
**Se cambió y por qué:** (1) el token ya no vive en la base de datos ni en un formulario (METM lo guarda en una opción; el dueño y el ADR 004 exigen constante); (2) se añadió verificación SHA-256 del zip (digest del asset o `SHA256SUMS`) antes de instalar, algo que METM no hace; (3) SemVer estricto y solo estables (METM solo mira `prerelease`/`draft`); (4) todas las URL se validan (host, prefijo del repositorio, https, sin `..`/`%2e`/credenciales) y la cabecera Authorization se retira al redirigir a otro host; (5) un salto de versión mayor no se auto-instala; (6) no se copió la ventana modal de notas ni el conversor Markdown (innecesarios); (7) apagado por defecto con `LMD_GITHUB_UPDATER_ENABLED` (en METM está activo).
**Pruebas (runner, API simulada, sin red ni token real):** 13 casos / 106 aserciones: release válido y cacheado, prerelease, draft y etiqueta rc, sin zip, versión menor, URL y repositorio hostiles (8 variantes), JSON malformado/cuerpo vacío/error de red con espera sin reintento, límite de tasa/404/401/500, el token solo a la API del repositorio, hash correcto/incorrecto/sin checksum/digest/checksum sin el zip, renombrado de carpeta, versión mayor sin auto-instalación y filtros sin registrar cuando está apagado. Runner total: 144 casos, 1746 aserciones, 0 fallos; `test-seguridad.js` verde.
**No validado:** una actualización real de extremo a extremo (WordPress descargando e instalando el zip) ni contra GitHub: sin red, sin token y sin release publicado. El release debe publicar `SHA256SUMS` junto al zip (ADR 004). **Activarlo en producción es Nivel 3: no se activó en ningún sitio.**

## Sprint 6 - avance final de esta sesión (2026-11-22)
| Hash | Historia | Resultado |
|---|---|---|
| 2271430 | H-1 | Pies del padre (`footer-light`, `footer-dark`) leen contacto, páginas legales y redes de `lmd_portal_options`; sin `href="#"`, sin teléfono ni redes escritos en el código, solo las 5 redes del esquema (Threads con nombre visible, no hay símbolo). Los ajustes de presentación (estilo, logos, portales de interés) siguen en `theme_mods` por ADR 001. Runner: 3 casos nuevos |
| 4b00bb7 | HU-15.3 | Barra de herramientas: imprimir, PDF (diálogo de impresión), correo (mailto con título y URL canónica), tamaño de texto A / A+ / A++ y alto contraste, con `aria-pressed`, región de estado, botones de 44 px, preferencias en `localStorage` (sin cookies) aplicadas antes del primer render desde el script del `<head>`; tras Territorio en la portada y en las plantillas internas (padre e hijo). Runner 4 casos y `test-barra-herramientas.js` (DOM simulado). No validado en navegador real (teclado, NVDA, zoom) |
Resultados finales: `php -l` 0 errores; runner PHP 151 casos, 1810 aserciones, 0 fallos; 11 suites node en verde; 9 vistas por curl con 1 `<main>` y 1 `<h1>`.

**Pendiente de S6 (no hecho):** HU-20.2 (cabecera y pie según SDD: menú cortado a 768 px, pie estrecho, columna CONÓCENOS vacía por falta de menú asignado, Threads sin icono), HU-17.1 (banner de consentimiento), Remix Icon 2.5.0 aún por CDN (sustituir `ri-*` por el sprite), absorber `header.css`/`footer.css`/`layout.css`/`main.css`/`home-portal.css` en `components.css`, selectores del Customizer para los 4 indicadores destacados, y la regresión visual a 320 px (la herramienta no lo permite). El último respaldo de BD es `lmd-local-pre-sprint6.sql`.

## Sprint 6 - cierre (2026-11-22)
| Hash | Historia | Resultado |
|---|---|---|
| 84f9404 | Remix | Remix Icon **2.5.0 autoalojado** (woff2 y woff, Apache-2.0) en lugar del CDN. **Desviación:** no se pasó a sprite porque el SDD y el CSS del tema usan los códigos de la fuente (`::after { content: "\ee58" }` en `components.css`); un sprite los rompería. CA-10: el único dominio de terceros que carga la página es `cdn.jsdelivr.net` (ssd-lib y official-header, con SRI) |
| ef564db | HU-20.2 / HU-13.2 | `header`, `banner`, `layout`, `main`, `footer` y `slideshow` absorbidos en `components.css` (se retiran los archivos y `slideshow.js`; el hijo se encola al final). Menú principal en varias filas por debajo de 1024 px (a 768 se cortaba "Comunidad de Ayuda"), pie en rejilla, columna CONÓCENOS solo si hay menú asignado (en lmd.local no lo hay: se omite, sin relleno), Threads con símbolo en los dos sprites, enlaces de Rendición, DM Sans fuera del CSS |
| 99fcefe | HU-17.1 / HU-17.2 | `inc/privacy.php`, banner (`role="region"` "Preferencias de privacidad", Aceptar/Rechazar idénticos, 180 días, cookie `lmd_consent`), `consent.js` en modo básico de Consent Mode v2 (0 peticiones y 0 cookies `_ga*` antes de decidir; revocación borra `_ga*`), botón del pie, `medicion.js` mínimo (solo `page_view` sin consulta), Salud del sitio. Interruptor doble: proveedor `ga4` y constante `LMD_GA4_MEASUREMENT_ID`; en lmd.local no hay constante → 0 banner y 0 JS (verificado por curl). **No se activó GA4 con ningún ID real**; las pruebas usan un ID falso por entorno. HU-17.3 (eventos del directorio) queda para S7 |
| cff3df1 | HU-14.3 (parte) | 4 selectores de indicador en el Customizer; los vacíos se descartan al validar |
Pruebas finales: runner PHP 157 casos, 1856 aserciones, 0 fallos; 12 suites node en verde (nuevas: `test-consentimiento.js` con DOM simulado, `test-barra-herramientas.js`).
**Datos de prueba en lmd.local:** se crearon 4 noticias y 2 indicadores etiquetados "[PRUEBA LOCAL]" para ver Actualidad y Dato, y se borraron al terminar; las opciones del portal se restauraron desde un respaldo. Quedan en las opciones locales valores de pruebas anteriores (`texto_hero` "Texto de prueba local", estilo carrusel), que no son entregable.

### Regresión visual (Chrome headless; 320 px dentro de un iframe de 320)
- 1280 y 768: cabecera, directorio, barra de herramientas, Dato, Rendición, Actualidad (carrusel manual con Anterior deshabilitado en la primera noticia y "Noticia 1 de 3") y pie se ven completos y sin cortes. El menú a 768 ahora pasa a dos filas.
- 320 (iframe): el menú se parte en 3 filas, el pie en una columna, la barra de herramientas en 3 filas; la franja oficial del Gobierno (componente de la OGTIC) corta el texto largo por el borde, y el texto "Todas las provincias (31 + D.N.)" del selector se recorta junto a la flecha. El enlace "Datos abiertos de la LMD en datos.gob.do (se abre en una pestaña nueva)" **sigue cortándose en el borde derecho a 320 px** (no logré hacerlo partir en varias líneas; queda como hallazgo abierto).
- **Hallazgo abierto:** a 1280 el contenido de la portada (hero, secciones y barra de herramientas) queda alineado a la izquierda y no centrado en el contenedor de 1200 px (≈24 px de margen izquierdo y ≈100 px derecho). No identifiqué todavía qué regla anula `margin: 0 auto`; no afecta a la lectura pero sí a la composición.
- No validado: teclado, lector de pantalla, zoom al 200 %, `prefers-reduced-motion`, banner de consentimiento visible (requiere la constante y el proveedor, no activados), pestaña real del pie con menú asignado.

## Sprint 6 - fix visual (2026-11-22)
Herramienta nueva: `tests/js/medir-reflujo.js` lanza Chrome headless (CDP, sin dependencias) contra lmd.local y mide `scrollWidth <= clientWidth` a 320, 768 y 1280 px y el centrado a 1280 (`--detalle` y `--eval=<js>` para depurar). Es una herramienta local, no de CI (necesita Chrome y el sitio arriba).
| Hash | Defecto | Causa y arreglo |
|---|---|---|
| 46e7f5c | Contenido pegado a la izquierda a 1280 | **Causa:** `home-portal.css` (CSS heredado) declaraba `.lmd-home-portal .lmd-home-section { margin: 0; padding-block… }`, con más especificidad que `home.css` y anulando `margin: 0 auto` (colisión de nombre de clase). Se retiran esas 3 reglas heredadas en el origen, sin `!important`. Medido: margen izquierdo 33 px, derecho 32 px (centrado en 1200 px) |
| 46e7f5c | Enlace "Datos abiertos… (se abre en una pestaña nueva)" cortado a 320 | **Causa:** otra colisión: `.lmd-home-portal .lmd-home-link { white-space: nowrap }` del CSS heredado. Se retira la regla heredada; el enlace parte línea (medido: sin desplazamiento horizontal a 320) |
| 46e7f5c | Selector de provincia recortado | Puntos suspensivos y menos relleno a ≤428 px; la etiqueta pasa de "Todas las provincias (31 + D.N.)" a "Todas las provincias" (36148ff). Captura a 320: se lee completa |
| 8c79d74 | Franja oficial de la OGTIC cortada y desbordes de la cabecera a 320 | La franja es un `<official-header>` con shadow DOM y `white-space: nowrap`: `main.js` le añade una hoja propia (envuelve sin cortar). Cabecera: el logo cede ancho, se ocultan 2 separadores decorativos y `.topbar { overflow-x: clip }` a ≤428 px (WCAG 1.4.10). Medido: scrollWidth 305 = clientWidth 305 a 320 |
| 36148ff | Verificación automática | `medir-reflujo.js` y el cambio de etiqueta |
Verificación: `medir-reflujo.js` en `/` da 4 de 4 en verde (320, 768, 1280 sin desplazamiento horizontal y centrado a 1280); en `/historia/`, `/?s=ley` y `/no-existe-xyz/` sin fallos de reflujo. Capturas antes y después revisadas a ojo (320 en iframe, 768, 1280): sin cortes. 768 no cambió (sigue sin desplazamiento horizontal ni cortes en menú o pie).
Resultados: runner PHP 157 casos, 1856 aserciones, 0 fallos; 12 suites node en verde.
**Incidencia de entorno:** durante la verificación final Local reinició el sitio con el MySQL en el puerto 10018 (su php.ini ya lo indica) mientras sigue vivo un MySQL anterior en 10010; el sitio web devuelve "Error establishing a database connection" (HTTP 500) y yo no abrí ni reinicié procesos. El runner PHP se ejecutó con `-d mysqli.default_port=10010`. Las medidas y capturas de este arreglo se hicieron antes del reinicio. QA debe comprobar que lmd.local responde antes de revisar (si no, reiniciar el sitio desde Local).
