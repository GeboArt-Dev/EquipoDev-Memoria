---
tipo: adr
proyecto: GeboArtDev
numero: 005
estado: APROBADO
fecha: 2026-12-09
fecha_aprobacion: 2026-12-09
revision: 2 (enmienda 1 - D1 los ajustes pasan al plugin; D2 y D3 según la recomendación)
autor: architect
complementa: [ADR 002, ADR 004]
version_tema: 1.2.1
version_plugin: 1.0.0
tags: [GeboArtDev, adr]
---

# ADR 005 - Plugin `geboartdev-core`: los datos del sitio dejan de depender del tema

Proyecto: [[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev]]
Insumos: [[ADR 002 - tema WordPress FDE]] (contratos 5.1 de ajustes, 5.2 de bindings y 5.3 del CPT) · [[ADR 004 - aprovechamiento WordPress 7_2]] (1.2.0, drift-check v2) · [[Implementacion - imagenes de proyectos]] · [[Review - tema WordPress FDE]] (sección "Review 1.2.0", m1-m4) · incidente de producción del 2026-12-09 · decisiones del dueño D1-D3 del 2026-12-09.

**Estado: APROBADO el 2026-12-09.** El dueño aprobó el enfoque ("los proyectos no deben depender del tema") y después resolvió los puntos abiertos (enmienda 1):
- **D1:** los ajustes `gad_ajustes` (contacto, agenda y precios) pasan **al plugin** en la 1.0.0, para poder rellenarlos antes de activar el tema.
- **D2:** el tema no registra nada como respaldo.
- **D3:** `backup` y `drift-check` avisan y siguen si falta el plugin.

Convenciones de rutas: `<repo>`, `<tema>` = `<repo>/wp-content/themes/geboartdev/`, `<plugin>` = `<repo>/wp-content/plugins/geboartdev-core/`, `<tools>` = `<repo>/tools/theme/`.

---

## Enmienda 1 (2026-12-09): ajustes en el plugin

| Antes (revisión 1) | Ahora |
|---|---|
| `gad_ajustes` seguía en el tema (D1 abierto) | El plugin registra la opción, su esquema, el saneado por campo, la REST y la pantalla Ajustes > GeboArt.Dev (§2.3, §5.3) |
| El tema registraba `register_setting` y `add_options_page` | El tema **solo lee**: `get_option` con sus valores por defecto. No registra la opción ni la pantalla (§2.6) |
| Pruebas solo de proyectos | Se añaden pruebas de la pantalla, el guardado, los nonces, la capacidad y la lectura desde el tema (§7) |

Misma clave de opción (`gad_ajustes`), mismo grupo (`gad_ajustes_grupo`), mismo slug de pantalla (`gad-ajustes`) y mismos nombres de campo. **No hay migración de datos**: la fila de `wp_options` sigue igual.

---

## 0. Diagnóstico del incidente

- [Seguro] `node ops/seed-projects.mjs --confirm` falló en producción (WordPress 7.2, Hello Elementor activo, `geboartdev` 1.2.0 inactivo) con `HTTP 404 en GET /wp/v2/gad-proyectos?...: rest_no_route`.
- [Seguro] Causa: `gad_proyecto`, `gad_tipo_proyecto` y la meta `gad_url` se registran en `<tema>/inc/cpt-proyecto.php`. El `functions.php` de un tema inactivo no se carga, así que la ruta REST no existe. Lo mismo pasa con la pantalla y la REST de `gad_ajustes` (`inc/settings.php`): con el tema inactivo no se pueden editar.
- [Seguro] El dry-run de `seed-projects.mjs` (l. 27) solo imprime la lista y no consulta WordPress, por eso no lo detectó. La prueba `ops-flujos.test.mjs:178` exige "dry-run sin fetch", lo que fija ese hueco.
- [Seguro] No hubo escrituras parciales: el script falló en la primera llamada (GET de existentes, l. 29).
- [Seguro] Mismo fallo latente en `ops/backup.mjs:26` (GET `/wp/v2/gad-proyectos`) y `ops/drift-check.mjs:80`: con el tema inactivo, ambos fallan hoy en producción.
- [Probable] Hueco de privacidad: el 404 de la URL individual del proyecto (`query-filters.php:46-56`) vive en el tema. Si el plugin registra el CPT con Hello activo y ese 404 se queda en el tema, `?post_type=gad_proyecto&p=<id>` sería visible con la plantilla de Hello.
- [Grounding Memoria] `Aprendizajes/Hipotesis-Validadas.md` solo contiene HV-FE-001 (primitivas Baseline sobre JS). No se aplica a este cambio, que es de servidor. No hay patrones invalidados que coincidan.

## 1. Contexto

El portafolio (CPT y taxonomía) y los ajustes del sitio (contacto, agenda y precios) son **datos**. Deben existir y poder editarse y sembrarse por wp-admin o REST con cualquier tema activo. El tema solo debe **presentarlos**. El ADR cubre los contratos 5.1 y 5.3 de ADR 002 sin cambiar su forma, más los cuatro menores m1-m4 de la review 1.2.0.

## 2. Decisión

### 2.1 Inventario de `<tema>/inc/` y destino

| Archivo / pieza | Qué registra | Destino | Motivo |
|---|---|---|---|
| `cpt-proyecto.php`: `register_post_type('gad_proyecto')` | CPT, `rest_base` `gad-proyectos`, `capability_type` page, `template` de bloques | **Plugin** | Datos |
| `cpt-proyecto.php`: `register_post_meta('gad_proyecto','gad_url')` con saneado y `auth_callback` | Meta REST | **Plugin** | Datos |
| `cpt-proyecto.php`: `register_taxonomy('gad_tipo_proyecto')` | Taxonomía, `rest_base` `gad-tipos-proyecto` | **Plugin** | Datos |
| `query-filters.php:46-56`: 404 de `is_singular('gad_proyecto')` | Regla "sin URL pública propia" | **Plugin** | Debe valer con cualquier tema |
| `settings.php`: `register_setting('gad_ajustes_grupo','gad_ajustes')`, esquema REST, `gad_sanear_ajustes`, `add_options_page('gad-ajustes')` y `gad_pantalla_ajustes` | Opción, REST `/wp/v2/settings`, pantalla Ajustes > GeboArt.Dev | **Plugin (D1)** | Datos editables antes de activar el tema |
| `settings.php`: `gad_ajustes_defaults()`, `gad_ajustes()` y `gad_ajuste()` | Lectura | **Tema (solo lectura)** | Los consumen bindings, integraciones y el `%telefono%` |
| `query-filters.php:10-43`: filtro `?tipo=` del Query Loop | Presentación | Tema | Solo afecta al bloque del tema |
| `bindings.php`, `render.php`, `modes.php`, `assets.php`, `rendimiento.php`, `migas.php`, `integrations.php` | Bindings, render, modos, CSS/JS, carga especulativa, JSON-LD, Marker.io | Tema | Presentación |
| `setup.php` | Soportes, `register_nav_menus`, estilos y bloques del tema | Tema | Presentación |
| `cache.php` (purga al guardar `gad_proyecto` y en `update_option_gad_ajustes`) | Purga de la caché de páginas | Tema | Solo hace falta cuando el tema pinta las páginas; el gancho de la opción se dispara aunque la registre el plugin [Seguro] |
| `proyectos-imagenes.php` | Render (manifest, alias, botón "Ver el sitio") | Tema | Lee `gad_url` con `get_post_meta`, que no requiere registro |
| Roles, capacidades, rewrite, cron, endpoints REST propios | — | — | [Seguro] No existen en `inc/` |

### 2.2 Plugin `geboartdev-core` 1.0.0

- **Formato: plugin normal**, no mu-plugin. [Seguro] Un mu-plugin no se puede subir por el panel, no tiene ganchos de activación y no se puede activar ni desactivar desde Plugins. Se sube como zip desde Plugins > Añadir > Subir plugin.
- **Ubicación y archivos** en `<plugin>` (la carpeta `wp-content/plugins/` no está en `.gitignore`):
  - `geboartdev-core.php`: cabecera, guarda `ABSPATH`, carga de `includes/` y ganchos de activación y desactivación.
  - `includes/proyectos.php`: CPT, taxonomía, meta y 404 individual.
  - `includes/ajustes.php`: valores por defecto, saneado, `register_setting` y pantalla.
  - `readme.txt`.
  - **Sin `uninstall.php`**: desinstalar nunca borra proyectos, términos ni `gad_ajustes`.
- **Cabecera:** `Plugin Name: GeboArt.Dev Core`, `Version: 1.0.0`, `Requires at least: 7.2`, `Requires PHP: 8.2.35`, `Author: GeboArt.Dev`, `License: GPL-2.0-or-later`, `Text Domain: geboartdev-core` y `Update URI: false` (WordPress nunca lo "actualiza" con un plugin homónimo de wordpress.org).
- **Espacio de nombres `GeboArtDev\Core`** para funciones y constantes (`const VERSION`). **Prohibido** declarar símbolos globales `gad_*` o `GAD_*`: el tema declara `gad_ajustes`, `gad_ajuste`, `gad_ajustes_defaults`, `gad_sanear_url` y `GAD_VERSION`, y la 1.2.0 además `gad_sanear_ajustes`, `gad_campo`, `gad_pantalla_ajustes` y `gad_sanear_url_proyecto`. Repetir un nombre sería un fatal "Cannot redeclare".
- **Registro** en `init`, prioridad 5, con argumentos idénticos a los de 1.2.0. **Activación:** registra y ejecuta `flush_rewrite_rules( false )`. **Desactivación:** `flush_rewrite_rules( false )`. [Seguro] Con `rewrite => false` no se generan reglas; el flush es defensivo y nunca se ejecuta en `init`.

### 2.3 Ajustes en el plugin (D1)

- **Settings API.** `register_setting( 'gad_ajustes_grupo', 'gad_ajustes', … )` en `admin_init` y `rest_api_init` (o en `init`, como la 1.2.0, para que REST y `options.php` lo vean). Lleva `type: object`, `default` = valores por defecto del plugin, el esquema `show_in_rest` del contrato 5.1 y `sanitize_callback` por campo (§5.3).
- **Pantalla** `add_options_page( 'GeboArt.Dev', 'GeboArt.Dev', 'manage_options', 'gad-ajustes', … )`, con la misma URL `options-general.php?page=gad-ajustes`:
  - El callback vuelve a comprobar `current_user_can( 'manage_options' )`.
  - El formulario envía a `options.php` con `settings_fields( 'gad_ajustes_grupo' )`. Eso emite el nonce `_wpnonce` de la acción `gad_ajustes_grupo-options`, el `option_page` y el `_wp_http_referer`; `options.php` los verifica con `check_admin_referer`.
  - La capacidad de guardado es `manage_options` (filtro `option_page_capability_gad_ajustes_grupo` sin cambios).
  - Todo valor impreso pasa por `esc_attr` o `esc_html`, y los errores salen con `settings_errors( 'gad_ajustes' )`.
  - Mismos campos, etiquetas y orden que la 1.2.0.
- **Saneado idempotente.** [Seguro] Cuando la fila no existe, `update_option` llama a `add_option` y el `sanitize_callback` se ejecuta dos veces. La función debe dar el mismo resultado en las dos pasadas y no duplicar los mensajes de `add_settings_error` (deduplicar por código).
- **Valores por defecto** (contrato 5.1, sin cambios): teléfono `+18492019391` / `+1 (849) 201-9391`, WhatsApp, precios 700/600/150/650, modo `sistema` y textos de zona, modalidad y respuesta.

### 2.4 Compatibilidad y doble registro

- **Slugs y claves idénticos:** `gad_proyecto`, `gad_tipo_proyecto`, `gad_url`, `gad-proyectos`, `gad-tipos-proyecto`, `gad_ajustes`, `gad_ajustes_grupo` y `gad-ajustes`, con los mismos nombres de campo. Patrones, bindings, `seed.php` y los scripts de `ops/` no cambian de ruta ni de clave. No hay migración.
- **Sin respaldo en el tema (D2):** el tema 1.2.1 no registra CPT, taxonomía, meta, opción ni pantalla, ni siquiera con `post_type_exists`. Eso evita volver a tener dos fuentes de verdad.
- **Tema 1.2.0 + plugin a la vez** (solo si alguien activa la 1.2.0): [Probable] sin fatales gracias al espacio de nombres. Los registros repetidos se sobrescriben, pero `add_options_page` con el mismo slug muestra el menú dos veces (molestia visual, sin efecto en los datos). En producción no ocurre: la 1.2.0 está inactiva y se reemplaza por la 1.2.1 sin activarla.
- **Degradación limpia del tema sin plugin:**
  - `blocks/proyectos-filtro/render.php` ya sale si `! taxonomy_exists()` [Seguro]. `gad_tipo_solicitado()` gana la misma guarda.
  - `core/post-terms` con una taxonomía sin registrar no pinta nada [Probable].
  - El Query Loop de `gad_proyecto` no da fatal. [Especulando] Puede salir vacío o mostrar filas publicadas; lo comprueba la prueba C.
  - `gad_ajustes()` lee `get_option( 'gad_ajustes', array() )` y lo combina con los valores por defecto del tema. Los bindings funcionan con lo guardado o con esos valores. No aparece el menú Ajustes > GeboArt.Dev.
  - Aviso en wp-admin (`admin_notices`, solo para `manage_options`) cuando `! post_type_exists( 'gad_proyecto' )`: "Activa el plugin GeboArt.Dev Core para gestionar los proyectos y los ajustes de contacto y precios." No se muestra en el front.

### 2.5 Scripts (`<tools>`)

- `ops/lib.mjs`:
  - `Api` gana `options(ruta)` (solo lectura) y `getTodo(ruta)`. `getTodo` pagina con `page=` hasta `X-WP-TotalPages`; si falta la cabecera (p. ej. `/wp/v2/templates`), trata la respuesta como una sola página.
  - Nueva función `verificaProyectosRest(api)` con el contrato de §5.2.
- `ops/seed-projects.mjs`: el **dry-run carga `.env` y ejecuta `verificaProyectosRest`** (solo GET y OPTIONS) y luego imprime la lista y `[dry-run] REST de proyectos OK (geboartdev-core)`. `--confirm` hace la misma verificación antes de escribir. Si falla, sale con 1 y el mensaje de §5.2.
- `ops/backup.mjs` y `ops/drift-check.mjs` (D3): si falta el plugin, registran `proyectos: omitido (geboartdev-core inactivo)` y siguen. Con el plugin activo usan `getTodo`. `settings.json` de backup ya incluye `gad_ajustes` cuando el plugin está activo, porque la expone en `/wp/v2/settings`.
- `ops/drift-check.mjs` (m3): plantillas, partes, bloques y proyectos se leen con `getTodo`. Si una lista sin cabecera trae exactamente 100 elementos, se registra `posible truncado en <ruta>`.
- `scripts/build-zip.mjs`: genera `dist/geboartdev.zip` y `dist/geboartdev-core.zip`, con la carpeta `geboartdev-core/` en la raíz del zip. Lee la versión de la cabecera del plugin.
- `scripts/lint-php.mjs` y las pruebas `forbidden-strings`, `no-hardcoded` y `php-escape` incluyen `<plugin>`. `qa-estatico.test.mjs:148-155` (precios y teléfono) comprueba los valores por defecto **en el plugin y en el tema**.
- `scripts/playground.mjs`:
  - Monta `<plugin>` en `/wordpress/wp-content/plugins/geboartdev-core` y lo activa con `activatePlugin` antes de `activateTheme` y de `seed.php` en los arranques A y E1.
  - `GAD_PLUGIN=0` es el arranque C (tema sin plugin). Ahí, `wp_set_object_terms` de `seed.php` devuelve `WP_Error` sin fatal; el paso debe tolerarlo.

### 2.6 Tema 1.2.1 (parche)

- Elimina `inc/cpt-proyecto.php` y el 404 de `query-filters.php`.
- `inc/settings.php` queda en solo lectura: `gad_ajustes_defaults()`, `gad_ajustes()` y `gad_ajuste()`. Se eliminan `gad_sanear_url`, `gad_sanear_ajustes`, `register_setting`, `add_options_page`, `gad_campo` y `gad_pantalla_ajustes`.
  - [Seguro] `gad_sanear_url` solo lo usa el saneado de ajustes, así que debe confirmarse con Grep antes de quitarlo.
  - Los valores por defecto del tema son una copia de respaldo de los del plugin, y una prueba exige que sean iguales.
- Añade la guarda `taxonomy_exists` y el aviso de wp-admin.
- Menores de la review 1.2.0:
  - **m1:** `qa-1-2-0.spec.mjs:52` pasa de `header svg` a `header .gad-logo img`.
  - **m2:** `migas-harness.php` añade el caso `singular` con `wp_get_canonical_url` simulado.
  - **m3:** paginación de drift-check (§2.5).
  - **m4:** `wp72.spec` comprueba si el editor ofrece duotono libre en `core/image`; si lo ofrece, `settings.color.customDuotone: false`.
- La versión 1.2.1 se actualiza en `style.css`, `readme.txt`, `GAD_VERSION`, `<tools>/package.json` y README. El tema no declara dependencia formal del plugin [Probable: los temas no tienen `Requires Plugins`]; el README y el aviso lo documentan.

## 3. Decisión de stack visual y UI

No hay interfaz de cara al público. La pantalla de ajustes reutiliza el marcado nativo de wp-admin (`wrap`, `form-table`, `submit_button`, `notice`) igual que la 1.2.0. No se autoriza ninguna dependencia de UI, iconos ni gráficos.

## 4. Alternativas descartadas

1. **Mu-plugin:** no se puede subir por el panel, no tiene activación y queda invisible para el dueño.
2. **Registro de respaldo en el tema con `post_type_exists`:** mantiene dos fuentes de verdad y obliga a sincronizar argumentos entre dos paquetes; gana el último que registra (D2).
3. **Activar el tema solo para sembrar o editar ajustes y volver a Hello:** cambia el front en producción y no resuelve backup ni drift-check.
4. **Dejar `gad_ajustes` en el tema** (recomendación de la revisión 1): descartada por D1, porque el dueño necesita rellenar contacto, agenda y precios antes de activar el tema.
5. **Clave de opción nueva propia del plugin (`geboartdev_core_ajustes`) con migración:** obliga a migrar y a una vuelta atrás. Descartada por el requisito "sin migración".

## 5. Contratos

### 5.1 Proyectos (sin cambios de forma respecto a ADR 002 §5.3)

| Recurso | Clave | Argumentos obligatorios |
|---|---|---|
| CPT | `gad_proyecto` | `public: false`, `publicly_queryable: true`, `rewrite: false`, `query_var: false`, `exclude_from_search: true`, `has_archive: false`, `show_ui/show_in_menu/show_in_rest: true`, `rest_base: gad-proyectos`, `capability_type: page`, `supports` [title, editor, excerpt, thumbnail, page-attributes, custom-fields], `taxonomies` [gad_tipo_proyecto], `menu_icon: dashicons-portfolio`, mismo `template` |
| Taxonomía | `gad_tipo_proyecto` | `public/publicly_queryable: false`, `rewrite/query_var: false`, `show_ui/show_in_rest: true`, `rest_base: gad-tipos-proyecto`, `hierarchical: false` |
| Meta | `gad_url` en `gad_proyecto` | `single: true`, `type: string`, `show_in_rest` con `schema {type: string, maxLength: 200}`, saneado solo `https` y como máximo 200 caracteres (vacío si no cumple), `auth_callback` `current_user_can( 'edit_post', $id )` |
| Exposición | `template_redirect` | `is_singular( 'gad_proyecto' )` → 404 + `nocache_headers()` con cualquier tema |

REST sin cambios: `GET|POST /wp/v2/gad-proyectos`, `GET|POST|DELETE /wp/v2/gad-proyectos/<id>`, `GET|POST /wp/v2/gad-tipos-proyecto`. Errores del núcleo: `401 rest_not_logged_in`, `403 rest_cannot_create`, `400 rest_invalid_param`, `404 rest_no_route` (plugin inactivo).

### 5.2 `verificaProyectosRest(api)` (solo lectura)

| Paso | Petición | Condición de éxito | Si falla (StopError, salida 1) |
|---|---|---|---|
| 1 | `GET /wp/v2/types/gad_proyecto?context=edit` | 200 y `rest_base === "gad-proyectos"` | 404: "WordPress no expone el tipo gad_proyecto. Sube y activa el plugin GeboArt.Dev Core (geboartdev-core 1.0.0) en Plugins > Añadir > Subir plugin y repite." |
| 2 | `GET /wp/v2/taxonomies/gad_tipo_proyecto?context=edit` | 200 y `rest_base === "gad-tipos-proyecto"` | El mismo mensaje con "taxonomía gad_tipo_proyecto" |
| 3 | `OPTIONS /wp/v2/gad-proyectos` | `schema.properties.meta.properties.gad_url.type === "string"` | "La meta gad_url no está registrada en REST: revisa la versión de geboartdev-core." |
| — | 401 | — | Se conserva la parada de `lib.mjs` |
| — | 403 en el paso 1 | — | "El usuario de .env no puede editar proyectos (se necesita un rol con edit_pages)." |

Ningún POST, PUT ni DELETE: la prueba unitaria lo comprueba con `fake-wp`.

### 5.3 Ajustes `gad_ajustes` (contrato 5.1 de ADR 002, esquema `geboartdev/ajustes.v1`, sin cambios)

Formulario: `POST /wp-admin/options.php` con `option_page=gad_ajustes_grupo`, `action=update`, `_wpnonce` (acción `gad_ajustes_grupo-options`), `_wp_http_referer` y `gad_ajustes[<campo>]`. REST: `GET|POST /wp/v2/settings` → propiedad `gad_ajustes` (requiere `manage_options`).

| Campo | Tipo | Regla de saneado (un valor inválido conserva el anterior y añade un error de ajustes) |
|---|---|---|
| `telefono_e164` | string | `^\+[1-9][0-9]{7,14}$` |
| `telefono_texto` | string | `sanitize_text_field`, máximo 32 |
| `whatsapp_numero` | string | vacío o `^[1-9][0-9]{7,14}$` |
| `whatsapp_enlace` | string | vacío o https de `wa.me` o `api.whatsapp.com` |
| `email_1`, `email_2` | string | vacío o `is_email( sanitize_email() )` |
| `agenda_url` | string | vacío o `https://` |
| `redes.github` / `redes.linkedin` / `redes.x` | string | vacío o https de `github.com` / `linkedin.com/(company|in)/` / `x.com` o `twitter.com` |
| `precio_seo`, `precio_sem`, `pauta_sem`, `precio_websafe` | integer | `absint` (≥ 0) |
| `modo_por_defecto` | enum | `sistema`, `oscuro`, `medio` o `claro` |
| `zona_horaria_texto` / `modalidad_texto` / `respuesta_texto` | string | `sanitize_text_field`, máximo 60 / 80 / 120 |
| `marker_io_proyecto` | string | vacío o `^[a-f0-9]{24}$` |

REST: esquema `additionalProperties: false` (igual que el de la 1.2.0); una clave desconocida → `400 rest_invalid_param`. Errores: `401`/`403 rest_forbidden` sin `manage_options`. En `options.php`, un nonce inválido o ausente da "El enlace que has seguido ha caducado" (HTTP 403) y no guarda nada.

Lectura en el tema (contrato interno): `gad_ajustes(): array` devuelve lo guardado combinado con los valores por defecto (con `redes` combinado aparte) y `gad_ajuste( string $clave ): mixed` devuelve `''` si la clave no existe. Sin dependencias del plugin.

## 6. Seguridad

- **Proyectos:** `capability_type: page` y `auth_callback` por entrada en `gad_url`; saneado en el servidor.
- **Ajustes:**
  - Pantalla y guardado con `manage_options`: la pantalla lo comprueba en el callback y `options.php` en el guardado.
  - Nonce de la Settings API verificado por el núcleo y lista blanca de opciones por `register_setting`.
  - Saneado por campo en el servidor, que es la única fuente de validación (el `type` del input HTML no cuenta), y salida escapada.
  - REST de ajustes solo para `manage_options`.
- El 404 individual pasa al plugin, así que el CPT no queda expuesto con Hello.
- La verificación del dry-run usa la Application Password de `.env` con `redact()`; no se registra ningún secreto. El plugin no contiene secretos (el id de Marker.io es un dato de configuración público, no una credencial).
- Desinstalar o desactivar el plugin no borra datos.
- Gobernanza: la subida y activación del plugin, la edición de ajustes y el `seed --confirm` en producción los ejecuta el dueño.

## 7. Plan de implementación

| # | Tarea | Responsable |
|---|---|---|
| 1 | `<plugin>`: cabecera, espacio de nombres, `includes/proyectos.php` (§5.1 y 404), activación y desactivación con flush suave, `readme.txt` | backend-dev |
| 2 | `<plugin>/includes/ajustes.php`: valores por defecto, saneado por campo idempotente (§5.3), `register_setting` con esquema REST, pantalla `gad-ajustes` con `manage_options` y `settings_fields` | backend-dev |
| 3 | Tema 1.2.1: quitar `cpt-proyecto.php` y el 404; `settings.php` en solo lectura; guarda `taxonomy_exists`; aviso de wp-admin; versiones 1.2.1 | backend-dev |
| 4 | `lib.mjs` (`options`, `getTodo`, `verificaProyectosRest`); `seed-projects`, `backup` y `drift-check` (m3, D3) | backend-dev |
| 5 | `build-zip` doble, `lint-php`, `playground.mjs` (plugin en A y E1, `GAD_PLUGIN=0` para C) y tolerancia de `seed.php` en C | backend-dev |
| 6 | m4: duotono en el editor de 7.2 → `customDuotone: false` si se ofrece | frontend-dev |
| 7 | Pruebas unitarias y estáticas (lista debajo de la tabla) | qa-engineer |
| 8 | Integración en Playground 7.2: arranques E1, A y C (lista debajo de la tabla) | qa-engineer |
| 9 | README (1.2.1, plugin, ajustes en el plugin, orden de despliegue), `npm run test:all` y nota de QA en el vault | qa-engineer |

**Pruebas unitarias y estáticas (tarea 7):**
- El dry-run de seed solo hace GET y OPTIONS, con 0 escrituras (sustituye "sin fetch" en `ops-flujos.test.mjs:178`).
- Un 404 en `types` da salida 1 con un mensaje que contiene `geboartdev-core`.
- `getTodo` funciona con 1 y 3 páginas y sin cabecera.
- El plugin no declara símbolos globales `gad_` ni `GAD_`.
- La cabecera del plugin tiene 1.0.0, 7.2, 8.2.35 y `Update URI: false`.
- El tema ya no contiene `register_post_type`, `register_taxonomy`, `register_post_meta`, `register_setting` ni `add_options_page`.
- Los valores por defecto del plugin y del tema son iguales (precios 700/600/150/650 y teléfono; amplía `qa-estatico:148`).
- Un arnés PHP del saneado prueba campo válido, campo inválido que conserva el anterior, doble pasada idempotente y redes.
- El zip del plugin tiene la raíz `geboartdev-core/`.
- m2.

**Integración en Playground 7.2 (tarea 8):**
- **E1** (Hello + plugin, tema inactivo):
  - Proyectos: REST 200, `rest_base` correcto, `OPTIONS` con `gad_url`, `gad_url` http → `""` y https → se conserva, URL individual → 404 y dry-run de seed → 0.
  - **Ajustes:** Ajustes > GeboArt.Dev existe para el administrador y deniega a un editor. Guardar valores válidos (teléfono, agenda https, precios) persiste y `/wp/v2/settings` los devuelve. Un valor inválido conserva el anterior y muestra el error. Un POST a `options.php` sin nonce no guarda.
- **A** (tema 1.2.1 + plugin):
  - Suite completa en verde.
  - Tras cambiar los ajustes con el plugin, el front muestra los valores nuevos en los bindings (teléfono, precio, enlace `wa.me` de cotizar y agenda), y la purga por `update_option_gad_ajustes` sigue disparándose.
- **C** (tema sin plugin):
  - Portada, `/portafolio/`, `/blog/` y wp-admin con 200, sin `Fatal error` ni `Warning`.
  - No hay menú Ajustes > GeboArt.Dev y sí aparece el aviso.
  - Los bindings muestran lo guardado o los valores por defecto.
  - REST de proyectos 404 y dry-run → 1.
- m1 y m4.

## 8. Riesgos y consecuencias

- (+) [Seguro] Proyectos y ajustes se pueden editar, sembrar, respaldar y revisar con cualquier tema. Se corrige el fallo latente de `backup` y `drift-check`.
- (+) El dueño puede rellenar contacto, agenda y precios antes de activar el tema.
- (−) [Seguro] Hay dos paquetes que desplegar. Si se desactiva el plugin, desaparecen la gestión de proyectos y la pantalla de ajustes (los datos siguen en la BD y el tema sigue leyéndolos).
- (−) [Seguro] Los valores por defecto quedan duplicados (plugin y respaldo del tema). Mitigación: prueba de igualdad.
- (−) [Probable] El servidor debe cumplir PHP ≥ 8.2.35; si no, WordPress no permite activar el plugin.
- (−) [Especulando] Con el tema activo y sin el plugin, el Query Loop puede pintar proyectos publicados sin chips de tipo; es aceptable y lo documenta la prueba C.
- (−) El dry-run de `seed-projects` necesita `.env` y red. Es un cambio intencionado.

## 9. Decisiones del dueño (resueltas el 2026-12-09)

- **D1:** `gad_ajustes` pasa al plugin 1.0.0 con la misma clave y los mismos campos; el tema solo lee.
- **D2:** el tema no registra nada como respaldo; degrada y muestra el aviso.
- **D3:** `backup` y `drift-check` avisan y siguen si falta el plugin.

### Orden de despliegue (lo ejecuta el dueño)

1. Comprobar que el servidor tiene PHP ≥ 8.2.35 (Herramientas > Salud del sitio > Información).
2. Plugins > Añadir > Subir plugin → `tools/theme/dist/geboartdev-core.zip` → **Activar**. Deben aparecer el menú "Proyectos" y Ajustes > GeboArt.Dev.
3. Revisar o rellenar Ajustes > GeboArt.Dev (contacto, agenda y precios) y guardar.
4. `node ops/seed-projects.mjs` (dry-run): debe imprimir `REST de proyectos OK`.
5. `node ops/seed-projects.mjs --confirm`: crea los proyectos en borrador.
6. Apariencia > Temas > Añadir > Subir → `tools/theme/dist/geboartdev.zip` 1.2.1 → "Reemplazar el actual por el subido" → **no activar**.
7. Opcional: `node ops/backup.mjs --date AAAA-MM-DD --confirm` y `node ops/drift-check.mjs`.
