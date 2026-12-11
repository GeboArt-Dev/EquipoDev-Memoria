---
tipo: review
proyecto: GeboArtDev
fecha: 2026-12-01
autor: code-reviewer
tema: geboartdev 1.0.0
adr: ADR 002
compuerta: G1
tags: [GeboArtDev, review]
---

# Review - tema WordPress FDE (`geboartdev` 1.0.0)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · [[ADR 002 - tema WordPress FDE]] · [[Decision - tema WordPress Stitch 2026-11-30]] · [[Implementacion - tema WordPress FDE]] · [[QA - tema WordPress FDE]]

## Veredicto: **APROBADO para G1** (subir el zip sin activar)
- 0 Bloqueantes.
- Los Importantes I1-I7 se cierran antes de G1b o de G2, según se indica en cada uno.
- No se fusiona en `Production` hasta después de G2 (ADR 9.1).

## Ejecución
| Comando | Resultado |
|---|---|
| `lint:php` | 69 archivos, 0 errores |
| `npm test` (unit + qa) | 265/265 |
| Integración | Vale la de la Re-QA (110/110) |
| Zip frente al árbol del tema | Idéntico, salvo `gilroy/LEEME.txt`, que se excluye a propósito |

## Importantes
- **I1** `inc/cache.php:27`: la purga de atec no hace nada al guardar desde el editor de bloques o la REST, porque `\ATEC_WPCA\Tools` no está cargada fuera de wp-admin. Solución: si atec está activo, hacer `require_once` de `atec-wpca-pcache-tools.php` antes de llamarla. Prueba en G1b: guardar por REST y comprobar `X-Cache` en una petición anónima. *(antes de G2)*
- **I2** `parts/header.html:4` y `parts/footer.html:1`: falta `"templateLock":"contentOnly"`. El `<dialog>` repartido en bloques HTML es frágil. Añadir el bloqueo y un test. *(antes de G1b)*
- **I3** `ops/smoke.mjs:8`: comprueba las 3 páginas nuevas, que tras un rollback dan 404, y omite las legales, las categorías, 20 entradas y la búsqueda. Separar `RUTAS_BASE` de `RUTAS_NUEVAS`. *(antes de G2)*
- **I4** `ops/rollback.mjs:12,35`: las páginas nuevas solo vuelven a borrador si se pasa `--nuevas`. Tomar los ids de `nuevas.json` (lo escribe swap) o abortar sin ellos, y actualizar el runbook 9.4. *(antes de G2)*
- **I5** `ops/drafts.mjs:18`: envía `template` con Hello activo, lo que da 400, y no evita duplicados. Crear los borradores sin `template` y saltar los slugs `tema-borrador-*` que ya existan. *(antes de G1b)*
- **I6** `tests/unit/ops.test.mjs`: solo se prueban las funciones puras. Exportar `main(argv,{fetchImpl,env})` en cada script y probar los flujos (dry-run sin `fetch`, rollback con verificación, smoke). Faltan `rollback.spec.mjs` en Playground con Hello+Elementor+HFE y el simulacro E1 cronometrado (≤10 min). *(antes de G2)*
- **I7**: el trabajo está en la rama `Production`. El ADR 9.1 exige `feature/tema-geboartdev`. *(antes del primer commit)*

## Menores
- **M1** `ops/lib.mjs:79`: restaurar `_elementor_edit_mode` desde el respaldo y verificar `template` y `meta` en `rollback.mjs:30`.
- **M2** `ops/swap.mjs:35`: con `--blog`, enviar solo la meta, sin `'x'.repeat(20)`.
- **M3** `inc/bindings.php:86`: falta `registerBlockBindingsSource` en el editor (desviación no declarada).
- **M4** `inc/cpt-proyecto.php:58`: la taxonomía necesita `rewrite:false`, `query_var:false` y `publicly_queryable:false`.
- **M5** `inc/cache.php:37`: purgar también al despublicar (`transition_post_status`).
- **M6** `inc/assets.php:39`: `topologia.js` se carga en todas las URL. Cargarlo solo en la portada.
- **M7**: hay cadenas que no se pueden traducir (bindings, theme.js, editor.js, setup, menú, ajustes; "Pie navegacion" sin tilde). Envolverlas con `__()`/`wp.i18n` o quitar `translation-ready`.
- **M8** `style.css:10`: `Requires PHP: 8.1`. Verificar la versión de PHP del servidor (Salud del sitio) **antes de G1**.
- **M9**: `og-default.png` y `site-icon-512.png` no se usan en el tema. Sacarlos o documentarlos.
- **M10** `playground/seed.php:5`: añadir una guarda CLI. Confirmar que `/tools/theme/package.json` devuelve 403 en LiteSpeed.
- **M11**: excluir `tools/theme/screenshots/` (9,4 MB) del repo.
- **M12** `scripts/build-zip.mjs:17`: `'C:\\Windows'`.
- **M13** `assets/js/theme.js:122`: falta manejar `popstate` en el filtro de proyectos.

## Verificaciones conformes (resumen)
- **Escape completo:** bloques, bindings y `%telefono%`.
- **Ajustes:** `manage_options`, nonce, `sanitize_callback` estricto y REST con `additionalProperties:false`.
- **Entradas:** única entrada externa (`?tipo=`) saneada. Sin `eval` ni `include` dinámico. Comprobación de `ABSPATH`.
- **CPT:** no público y con 404.
- **Purga de caché:** solo con usuario autenticado.
- **ADR 002:** `theme.json` como fuente única, modo sin parpadeo (242 B), 0 CDN/jQuery y presupuestos cumplidos.
- **Scripts ops:** dry-run por defecto y `--confirm` para escribir. La contraseña se redacta y nunca se escribe `_elementor_data`.
- **Repo:** sin secretos ni Gilroy. README en 1.0.0.

## Desviaciones
Las 1, 2, 3, 5, 7 y 8 son razonables. La 4 solo es válida con I2. La 6 se acepta con la reserva M13. La no declarada es M3.

## Condiciones
- **G1:** se puede subir ya, una vez comprobado M8.
- **Antes de G1b:** I2 e I5.
- **Antes de G2:** I1, I3, I4, I6 (con E1 ≤10 min) e I7.
- Después se hace una nueva revisión solo de los cambios.

## Re-review (2026-12-01)

### Veredicto: **APROBADO** (0 Bloqueantes). Antes de G2 se cierra N1 (runbook 9.4).

### Ejecución
| Comando | Resultado |
|---|---|
| `npm --prefix tools/theme run lint:php` | 69 archivos, 0 errores (PHP 8.2.36) |
| `npm --prefix tools/theme test` (unit + qa) | 290/290 |
| Zip frente al tema (`diff -rq`) | Idéntico salvo `gilroy/LEEME.txt`. 150 entradas. Sin `tools/`, `mu-e1`, `seed*`, `screenshots/`, `.mjs`, `package*`, `.env` |
| `git check-ignore` | `tools/theme/{screenshots,dist,node_modules,test-results}` y `tools/fde/` ignorados |
| Integración | No se repitió; vale la de la revisión 3 (129/129, E1 de 6,9 min) |

### Estado I/M
- **Resueltos:** I1 (falta comprobar `X-Cache` en G1b), I2, I3, I5, I6, I7 y M1-M13.
- **M8:** el dueño confirma PHP ≥ 8.2.35 en el servidor. Coherente en `style.css:10`, `readme.txt:4` y `README.md:117`.
- **M10:** el dueño confirma el 403 en LiteSpeed.
- **I4 parcial:** el código está bien (`rollback.mjs:19-20,41-46`, `swap.mjs:28-30`); falta el runbook (N1).
- **Seguridad E1:** `mu-e1.php` solo existe en el sistema de archivos virtual de Playground (`scripts/playground.mjs:28`). Los `seed*.php` requieren `/wordpress/wp-load.php`, que solo existe en Playground. `tools/theme/.htaccess` tiene `Require all denied`.

### Hallazgos nuevos
- **N1 [Importante, antes de G2]** ADR 002 §9.4, fila 2-5: documentar que el rollback necesita `nuevas.json` (o `--sin-nuevas`) y que pone `page_for_posts=0` antes de restaurar la meta de 5730. Ese orden no se invierte a mano.
- **N2 [Menor]** `ops/rollback.mjs:20` y `swap.mjs:23`: validar los ids de `nuevas.json` (enteros > 0 y que no sean páginas publicadas) y `--date` con `^\d{4}-\d{2}-\d{2}$`.
- **N3 [Menor]** `ops/rollback.mjs:46`: releer la 5730 y comprobar `_elementor_edit_mode`.
- **N4 [Menor]** `playground/mu-e1.php`: añadir una guarda que compare el host exacto (127.0.0.1 o localhost).
- **N5 [Menor]** `playground/seed.php:8` y `seed-e1.php:8`: comparar el host exacto con `wp_parse_url` en vez de `strpos`.

### Condiciones
- **G1:** el dueño confirma PHP ≥ 8.2.35 (M8) y el 403 de `tools/` (M10).
- **G1b:** comprobar `X-Cache` (I1).
- **Antes de G2:** N1 obligatorio. N2-N5 recomendables.

## Review rediseño 1.1.0 (2026-12-08)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · [[ADR 003 - rediseno visual tema FDE]] (Enmienda 1) · [[Implementacion - rediseno visual tema FDE]] (rev. 2) · [[Implementacion - imagenes de proyectos]] · [[QA - rediseno visual tema FDE]]

### Veredicto: **APROBADO** (0 Bloqueantes)
- No se fusiona hasta que la re-QA esté APROBADA.
- I1 e I2 se cierran antes de G1c (escritura sobre 8144-8151). No condicionan G1.

### Ejecución
| Comando | Resultado |
|---|---|
| `lint:php` | 40 archivos, 0 errores (PHP 8.2.36) |
| `npm test` | 278/278 |
| Zip frente al tema | 135 entradas, idéntico salvo `gilroy/LEEME.txt`. Sin `tools/`, `mockups/`, `.mjs`, `package*`, `.env`, `seed*` ni secretos |
| Generador `gen/` | 17 patrones y 3 partes idénticos a su salida (solo `cta-blog.php` queda fuera) |
| Presupuestos (gzip) | CSS 14.492 B (límite 26 KB); `theme.js` 2.370 B; `<head>` 242 B; sprite 3.101 B |

### Importantes (antes de G1c)
- **I1** `ops/drafts.mjs:35`: la guarda "editado tras crearse" no detecta nada con borradores de fecha flotante, porque WordPress reinicia `post_date` al guardar. Solución: comprobar las revisiones (`/pages/<id>/revisions?per_page=1`) o comparar con el SHA del `content.raw` original guardado en `borradores.json`. Probar `--actualizar` y `--restaurar` en Playground con una edición real (criterio J).
- **I2** `ops/drafts.mjs:78`: `manifest.json` se sobrescribe con solo los ids de la ejecución actual, así que `--restaurar` aborta en `:108`. Solución: fusionar con el manifiesto anterior o abortar si la carpeta ya existe.

### Menores
- **m1** `inc/render.php:60-62`: el cambio de ul a div del carrusel usa regex sobre todos los `<li>`. Solución: `WP_HTML_Tag_Processor` solo en la etiqueta exterior y la profundidad 1, o mover el scroll al contenedor. Registrarlo como Enmienda 2.
- **m2** `inc/proyectos-imagenes.php:110-126,139`: el `postId` del botón depende del orden de los hermanos. Solución: `uses_context` en `core/buttons`.
- **m3** `ops/seed-projects.mjs:15-18`: crea términos antes de validar duplicados y no es idempotente; además `?search=` hace coincidencias difusas.
- **m4** `ops/drafts.mjs:101,108,119`: `--restaurar` sin manifiesto y sin verificar el slug.
- **m5** `ops/drafts.mjs:34`: `startsWith` en vez de comparación literal.
- **m6** El contrato del filtro de render solo se prueba por coincidencia de cadenas.
- **m7** La prueba de sincronía del generador solo cubre la portada.
- **m8** El presupuesto de CSS no suma `icono/style.css`.
- **m9** `README.md:84,127` desactualizado (patrones, bloques y WP 6.9).
- **m10** `screenshot.png` sin regenerar.
- **m11** `readme.txt:19`: falta mencionar MIT (Feather).
- **m12** Hay que borrar `tools/theme/_alt.mjs` y `_k.mjs` antes del primer commit.

### Verificaciones conformes
- Escape correcto en `icono`, `render.php`, `proyectos-imagenes.php` y los bindings nuevos.
- `gad_url` solo admite https, con noopener.
- `drafts.mjs` tiene dry-run, lista blanca, respaldo con SHA y verificación posterior.
- ADR 003 cumplido: WP 6.9, `wp_enqueue_block_style`, sin CDN y alias conservados.
- Licencias ISC/CC0 incluidas; los 9 logos van en solo texto.
- Repositorio limpio de secretos.

### Condiciones
- **G1:** sin condiciones nuevas.
- **Antes de G1c:** I1, I2 y el criterio J.
- **Antes del commit:** m12 y m9.
- El resto de menores, en esta rama o en la 1.1.1.

### Re-review 1.1.0 (2026-12-09)
Veredicto: **APROBADO** (0 Bloqueantes). Quedan cerrados I1, I2, m2-m5 y m7-m12. m1 y m6 pasan a la 1.1.1.

| Comando | Resultado |
|---|---|
| `lint:php` | 40 archivos, 0 errores (PHP 8.2.36) |
| `npm test` | 286/286 |
| Zip | 158 entradas, sin `mu-`, `playground`, `.mjs`, `package`, `.env`, `seed`, `tools/` |
| Integración `drafts-playground.spec.mjs` | No se volvió a ejecutar; vale el verde de la revisión 3 (166 casos) |

- I1: `drafts.mjs:30-38,50-53,83`, revisiones con fechas como respaldo. `mu-rest-local.php:7` tiene guarda de host exacta y `hash_equals`, y no va en el zip.
- `normaliza` (`drafts.mjs:16`): solo afecta a `"theme"` dentro de los atributos de `template-part` y no puede ocultar cambios.
- I2: `drafts.mjs:89-96,74`. m2: `proyectos-imagenes.php:109-114,133`. m3: `seed-projects.mjs:9-39`. m4: `drafts.mjs:119,127-129`. m5: `drafts.mjs:48`. m7-m12 verificados.
- Condiciones: G1c desbloqueado (dry-run y, después, decisión del dueño).

### Review 1.2.0 (2026-12-09)
Veredicto: **APROBADO** (0 Bloqueantes, 0 Importantes, 4 Menores). Base: [[ADR 004 - aprovechamiento WordPress 7_2]], [[Implementacion - tema 1_2_0 WordPress 7_2]] (incluida la corrección M-1) y [[QA - tema 1_2_0 WordPress 7_2]].

| Comando | Resultado |
|---|---|
| `lint:php` | 40 archivos, 0 errores (PHP 8.2.36) |
| `npm test` (unitarias y QA estático) | 337/337 |
| Integración (Playwright, arranques A y B) | No se volvió a ejecutar; vale el verde de QA y de la corrección M-1 (226 en A, `migas.spec` 29/29 en B) |

**Verificado sin hallazgos**
- `inc/migas.php`: `wp_json_encode` con `JSON_HEX_TAG|AMP|APOS|QUOT` (l. 159); si devuelve `false` no imprime nada (l. 160-165). `name` pasa por `wp_strip_all_tags`, `html_entity_decode` y se recorta a 200 caracteres (l. 65-70). `item` pasa por `esc_url_raw` con http/https y se compara el host (l. 78-92). No lee `$_GET`, `$_POST` ni cookies. Solo emite si `block_core_breadcrumbs_items` capturó 2 o más elementos válidos (l. 142, 155). La captura usa `PHP_INT_MAX` y devuelve la lista intacta (l. 51-57).
- Filtros de Yoast (l. 176-201): se registran a nivel de archivo y la decisión se toma dentro con `WPSEO_VERSION`; los tipos se validan con `is_array` y `is_object`. El sufijo `\Breadcrumb` es exacto y deja `NoBreadcrumb` como está. Sin Yoast no cambian nada.
- `inc/rendimiento.php`: `prefetch` + `moderate` con `PHP_INT_MAX`, respeta el `null` de WordPress y nunca usa `prerender`. Excluye `/*\?s=*`, `/*\?tipo=*` y `/wp-*`.
- F34: en `blocks/logo/render.php` y `blocks/selector-modo/render.php` los atributos van en lista blanca (enum o regex), las URL pasan por `esc_url`, los textos por `esc_html`/`esc_attr`, y el SVG es estático. `autoRegister: true` sin `editorScript`.
- `theme.json`: `$schema` 7.2. `textShadow`, `defaultTextShadowPresets` y `textIndent` quedan en `false` y `textShadowPresets` en `[]`. `elements.textInput` usa solo `var()`. El radio `base` es de 12 px y `--gad-r` apunta a `--radius--base` (`base.css:8`).
- `ops/drift-check.mjs`: solo hace GET, pasa por `lib.mjs` (`redact`, User-Agent y parada en el 401) y sale con 0, 2 o 1. Los extractos tienen 200 caracteres como máximo.
- Desviaciones 1 a 12 justificadas. La versión 1.2.0 coincide en `style.css`, `readme.txt`, `GAD_VERSION`, `tools/theme/package.json` y README. No hay menciones a agentes de IA (las apariciones de "IA" son texto comercial del sitio).

**Menores (no bloquean el G1)**
- m1 `tools/theme/tests/integration/qa-1-2-0.spec.mjs:52`: el selector `header svg` encuentra los iconos de la cabecera aunque el logo no se pinte, porque el logo es `img`. Cambiar a `header .gad-logo img`.
- m2 `tools/theme/tests/unit/php/migas-harness.php:55-57`: `is_singular()` siempre devuelve `false`, así que la rama canónica de `inc/migas.php:100-104` no tiene prueba unitaria (sí la cubre `migas.spec`). Añadir la entrada `singular` con un `wp_get_canonical_url` simulado.
- m3 `tools/theme/ops/drift-check.mjs:57-58,78,80`: `per_page=100` sin paginar. Con más de 100 plantillas, bloques o proyectos el resto no se revisa y no avisa. Leer `X-WP-TotalPages` o avisar si la respuesta trae 100 elementos.
- m4 `wp-content/themes/geboartdev/theme.json` (`settings.color`): no declara `customDuotone: false`, que en WordPress vale `true` por defecto. No es nuevo de la 1.2.0. Comprobar en `wp72.spec` que el editor no ofrece duotono libre en `core/image` y, si lo ofrece, cerrarlo.

**Condiciones:** el G1 (zip inactivo) queda desbloqueado con el OK del dueño. Siguen pendientes de QA y del dueño la revisión con NVDA, los resultados enriquecidos de Google y `drift-check` v2 contra producción.

### Review plugin geboartdev-core 1.0.0 y tema 1.2.1 (2026-12-11)
Veredicto: **APROBADO** (0 Bloqueantes, 1 Importante, 2 Menores). Base: [[ADR 005 - plugin geboartdev-core]] (rev. 2), [[Implementacion - plugin geboartdev-core y tema 1_2_1]] (desviaciones 1-6 y parche de purga) y [[QA - plugin geboartdev-core y tema 1_2_1]] (APROBADO).

| Comando | Resultado |
|---|---|
| `lint:php` | 43 archivos, 0 errores (PHP 8.2.36) |
| `npm test` (unitarias y QA estático) | 370/370 |
| Integración (`test:all`) | No se volvió a ejecutar; vale el verde de QA (251/251 y `migas.spec` con Yoast) |
| Zips | `geboartdev.zip` 157 entradas, raíz `geboartdev/`; `geboartdev-core.zip` 6 entradas, raíz `geboartdev-core/`. Sin `mu-`, `playground`, `.mjs`, `package`, `.env`, `seed`, `tools/`, `cpt-proyecto`. Contenido idéntico byte a byte a las fuentes |

**Verificado sin hallazgos**
- Plugin `geboartdev-core.php:1-38`: cabecera 1.0.0, 7.2, PHP 8.2.35, GPL-2.0-or-later, `Update URI: false`; guarda `ABSPATH`; espacio de nombres `GeboArtDev\Core` sin símbolos globales `gad_*`/`GAD_*`; sin `uninstall.php`; `flush_rewrite_rules( false )` solo al activar (tras registrar) y desactivar, nunca en `init`.
- `includes/proyectos.php`: argumentos del CPT y la taxonomía iguales al contrato 5.1; meta `gad_url` con `single`, `type`, `show_in_rest` (`maxLength 200`) y `auth_callback` `edit_post` por id (l. 62-79); 404 individual en `template_redirect` con `set_404`, `status_header` y `nocache_headers` (l. 102-109).
- `includes/ajustes.php`: `register_setting` con grupo, `default`, `sanitize_callback` y esquema REST `additionalProperties: false` (l. 196-271), por lo que la REST de ajustes queda en `manage_options` (núcleo); pantalla con `manage_options` en el menú y en el callback (l. 275, 295); `settings_fields` emite el nonce que verifica `options.php`; toda salida pasa por `esc_attr`/`esc_html`/`esc_url`/`selected` (l. 279-328). Saneado por campo que parte del valor vigente, conserva el anterior si es inválido, rechaza no escalares y es idempotente en la doble pasada de `add_option`; errores deduplicados por código (l. 57-65). Patrones de dominio anclados con `/` final (sin `github.com.evil`). Desviación 1 (sin `settings_errors()` propio) correcta: `options-head.php` ya los imprime.
- Tema: `inc/settings.php` solo lectura con `get_option( 'gad_ajustes', array() )` (el default pasado evita el `default` registrado) y valores por defecto idénticos a los del plugin; sin `register_*` ni `add_options_page` en el tema; guarda `taxonomy_exists` en `gad_tipo_solicitado()` (`query-filters.php:12`); aviso `inc/plugin-core.php:10-24` solo en `admin_notices`, con `manage_options` y texto escapado. `proyectos-imagenes.php:134-136` vuelve a exigir `https://` antes de pintar `gad_url`.
- `inc/cache.php:79-86`: `add_option_gad_ajustes` y `update_option_gad_ajustes` comparten la purga, limitada a una por petición por el `static $hecho` (l. 39-43).
- Ops: `verificaProyectosRest` (`lib.mjs:94-108`) solo GET y OPTIONS con los mensajes del contrato 5.2; `seed-projects.mjs:28-29` verifica antes del dry-run y no escribe; `backup.mjs:27-28` y `drift-check.mjs:87-90` avisan y siguen (D3); `getTodo` pagina por `X-WP-TotalPages` y drift avisa de truncado (m3). Errores con `redact()` y parada en 401; ningún secreto en logs.
- `playground/mu-rest-local.php:7` limita `/gad-test/purgas` y la cabecera de prueba a host `127.0.0.1`/`localhost`; no va en ningún zip.
- m1 (`qa-1-2-0.spec.mjs:52`), m2 (`migas-harness.php:56-59`), m3 y m4 (`theme.json:12`, `wp72.spec.mjs:114`) cerrados.
- Versiones coherentes: 1.2.1 en `style.css:7`, `readme.txt:5`, `GAD_VERSION` (`functions.php:10`), `tools/theme/package.json:3` y README; 1.0.0 en cabecera, `VERSION` y `readme.txt` del plugin.

**Importante (no bloquea; corregir antes del paso 2 del despliegue o en la 1.0.1)**
- I1 `wp-content/plugins/geboartdev-core/includes/proyectos.php:13-16` (`sanear_url_proyecto`): `esc_url_raw` devuelve tal cual las URL que empiezan por `/` y no rechaza `#…` ni `?…`, así que `//otro-dominio.com`, `/ruta`, `#x` o `?x` se guardan en `gad_url` y se exponen por REST, incumpliendo "solo https, vacío si no cumple" (ADR 005 §5.1). Sin impacto en el front porque el tema filtra en `proyectos-imagenes.php:135`. Solución: `return ( '' !== $url && 0 === strpos( $url, 'https://' ) && strlen( $url ) <= 200 ) ? $url : '';` y añadir `//x.com`, `/x` y `#x` al caso E1 de `gad_url`.

**Menores**
- m1 `tools/theme/ops/lib.mjs:85`: si una página posterior no devuelve un arreglo, `push(...json)` lanza un `TypeError` genérico. Comprobar `Array.isArray` y lanzar un error con la ruta.
- m2 `wp-content/plugins/geboartdev-core/includes/ajustes.php:180`: `absint()` de un arreglo enviado por `options.php` (`gad_ajustes[precio_seo][]=…`) guarda `1` en vez de conservar el anterior. Tratar los no escalares como inválidos, igual que el resto de campos (la REST ya lo impide por esquema).

**Condiciones:** sin bloqueos para el despliegue manual del dueño (ADR 005 §9). I1 recomendado antes de subir el plugin; m1-m2 en la siguiente versión. Sin commit.

### Re-review Fix gad_url (2026-12-11)
Veredicto: **APROBADO** (0 Bloqueantes). Base: [[Fix - gad_url solo https]]. 0 hallazgos bloqueantes detectados.

| Comando | Resultado |
|---|---|
| `npm test` | 373/373 |
| `lint:php` | 43 archivos, 0 errores (PHP 8.2.36) |
| Zip | `geboartdev-core.zip`: 4 archivos bajo `geboartdev-core/`, idénticos byte a byte a las fuentes (`cmp`) |
| E1 Playground | No se volvió a ejecutar; vale el verde de la nota del fix |

- I1 cerrado (`includes/proyectos.php:13-26`): no cadena, vacío, más de 200 bytes, sin esquema `https` o sin host dan `''`. Casos límite: `HTTPS://` lo normaliza `esc_url_raw` (wp_kses pasa el esquema a minúsculas) y la comparación es `strtolower`; `https://`, `https:///ruta`, `https:x.com` y `https://:80/` quedan vacíos; espacios: `trim` + `%20` del núcleo; IDN UTF-8 se conserva (límite en bytes, más estricto que `maxLength` en caracteres: aceptable). Datos válidos existentes no cambian (el saneado solo actúa al escribir).
- Pruebas: `plugin-ajustes.test.mjs:106-112` cubre `//otro.com`, `/ruta`, `#x`, `?x`, http, `javascript:`, sin host, sin esquema, ftp, largo y no cadena; con la función anterior (`esc_url_raw` solo) el arnés devuelve `//otro.com`, `/ruta`, `#x`, `?x` y la prueba falla. E1 (`plugin-core-e1.spec.mjs:60-66`) repite los casos por REST.
- m1 cerrado (`ops/lib.mjs:84,87`, error con ruta y `redact`; `ops-paginacion.test.mjs:32-34`). m2 cerrado (`includes/ajustes.php:182-187`, no escalar conserva el anterior; prueba en `plugin-ajustes.test.mjs`).
- Observación no bloqueante: `https://user:pass@x.com` y `https://geboart.dev@evil.com` se aceptan (cumplen el ADR §5.1; entrada solo de quien tiene `edit_post`). Si se quiere endurecer en 1.0.1: rechazar si `wp_parse_url` trae `user` o `pass`.

**Condiciones:** listo para el despliegue manual del dueño. Sin commit.

### Review 1.2.2 tecnologías (2026-12-11)
APROBADO (code-reviewer). 377/377 y lint:php OK; lo generado coincide con el generador; nombres oficiales y versión 1.2.2 coherentes. Menores: `tools/theme/gen/v23/sobre-detalle.php` no lo usa ningún generador (en Sobre mí las tecnologías solo están en los chips); README corregido por el orquestador (quitado "y detalle" y zip 1.2.2).

## Revisión 1.3.0 y plugin 1.1.0 (2026-12-11)

Veredicto: **APROBADO** (0 Bloqueantes, 1 Mayor, 3 Menores, 6 Sugerencias). Base: [[ADR 006 - sitio comercial y movimiento 1_3_0]] con enmiendas del dueño, [[Implementacion - sitio comercial y movimiento 1_3_0]] (vueltas 1 y 2) y [[QA - sitio comercial y movimiento 1_3_0]] (APROBADO en vuelta 3). Sección transcrita por el orquestador; el reviewer opera en solo lectura.

| Comando | Resultado |
|---|---|
| `npm run lint:php` | 45 archivos, 0 errores (PHP 8.2.36) |
| `npm test` | 415/415 |
| Zips `tools/theme/dist` | tema (174 entradas) y plugin (6) idénticos byte a byte a las fuentes; sin tests, `.env` ni Playground |

**Mayor**
- M1 `assets/js/theme.js:250-258` + `assets/css/base.css:262-263`: los `.gad-entra` ya visibles al iniciar reciben `is-visible` junto con `html.gad-mov` y se ocultan ~500 ms (`gad-aparece` from opacity 0). Incumple ADR §2.4 garantía 2. Solución: clase `gad-entra--inicial` con `animation: none` y aserción `getAnimations()` vacía en DOMContentLoaded.

**Menores**
- m1 `theme.js:237-249`: con salto brusco de scroll se superan 2 animaciones simultáneas (ADR §2.4 garantía 5). A partir de la 2.ª entrada en el mismo callback, aplicar `gad-entra--inicial`.
- m2 `theme.js:299-310`: botón de pausa sin icono `i-pause`/`i-play` (ADR §2.5.3). Crear `<svg><use>` con `createElementNS`.
- m3 `gen/home.mjs:17`: CTA primario con clase `gad-ev-whatsapp` y texto "WhatsApp" fijos aunque la cascada caiga en agenda o /contratar/. Hoy no se manifiesta (whatsapp_enlace relleno).

**Sugerencias**
- s1 `inc/query-filters.php:45-54`: `?tipo=` recorta también las rejillas de Inicio; aplicar `tax_query` solo con `$estado === ''`.
- s2 `inc/bindings.php:15-18`: marcadores aceptan `seo`/`sem` fuera del catálogo §2.2; `%plazo:seo%` devuelve el texto genérico.
- s3 `theme.js:320,339`: `gad-paq-websafe` se envía a GA4 como `operacion`; cambiar a `websafe`.
- s4 `theme.js:134`: `innerHTML` heredado en el filtro (mismo origen); usar `replaceChildren` + `importNode`.
- s5 `ops/verificar-enlaces.mjs:29`: limitar lectura del cuerpo a 512 KB.
- s6 `blocks/icono/block.json:11`, `render.php:30,53`, `editor.js:21`: quitar el conjunto `stack` vacío.

**Verificaciones conformes**: `gad_ajustes` v2 (rangos `^\d{1,6}$`, idempotencia, valor previo ante no escalar, REST con `additionalProperties:false`, `manage_options`); metas `gad_estado`/`gad_sector` con `auth_callback` `edit_post`; fallback `/contratar/` seguro (solo igualdad exacta con `home_url`); marcadores con regex cerrada y `esc_html`; `WP_HTML_Tag_Processor`; JS sin `innerHTML` nuevo con datos externos, reduced-motion global, popover con respaldo; sin secretos, CDN ni menciones a agentes de IA; versiones 1.3.0 / 1.1.0 coherentes; ops con dry-run por defecto, backup obligatorio con `--confirm` y sin DELETE.

**Condiciones**: merge permitido. Corregir M1 (y m1, m2, s3) antes de G1; m3 y s1-s6 pueden ir en 1.3.1.
