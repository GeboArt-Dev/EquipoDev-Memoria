---
tags: [portal-institucional-lmd, adr]
fecha: 2026-11-21
historia: HU-PR3
estado: "propuesto→aprobado por autonomía"
spec: "[[Spec - seo-busqueda-y-mapa-del-sitio]]"
ux: "[[UX - seo-busqueda-y-mapa-del-sitio]]"
historias: [HU-15.1, HU-15.4, HU-15.5]
criterios: [CA-14, CA-15, CA-16]
---
# ADR 006 - SEO, búsqueda con conteo, sitemap y mapa del sitio

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - seo-busqueda-y-mapa-del-sitio]] · UX: [[UX - seo-busqueda-y-mapa-del-sitio]] · Marco: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido]] (DS-01; §2.5 inventario de caché, §2.10, §2.14 casos 15-17) · Relacionado: [[ADR 005 - cabecera-pie-migas-y-herramientas]] (migas, formulario de cabecera) · [[ADR 007 - medicion-ga4-y-consentimiento]] (eventos de búsqueda) · Índice: [[Indice de ADR P1 - Parte 2]]

**Diagnóstico.** Con el hijo activo el `<head>` pierde description, Open Graph y canonical porque viven en `P/header.php:22-66` y `H/header.php` no los copia `[Seguro]`. No hay JSON-LD, `search.php`, `/mapa-del-sitio/` ni gestión del sitemap; además `inc/hooks.php:65-70` fuerza 9 resultados en la búsqueda y los CPT `certificacion` y `testimonial` son `public => true` (`inc/post-types.php:62,86`), así que hoy aparecen en la búsqueda y en `/wp-sitemap.xml` `[Seguro]`. La solución mueve todo el SEO a `wp_head` desde el padre, usa el sitemap del núcleo con exclusiones y una redirección 301 propia, y crea `search.php` con conteo por tipo sin consulta en el caso vacío.

Rutas relativas a `wp-content/themes/`. `P/` = padre, `H/` = hijo. Pre-flight de memoria: [HV-FE-001] aplica (filtros como enlaces, sin JS); sin coincidencias con hipótesis invalidadas.

---

## 1. Contexto

| Historia | Prioridad · Sprint | Resuelve |
|---|---|---|
| HU-15.1 Metadatos y datos estructurados | Must · S6 | `inc/seo.php`: description, canonical, OG/Twitter, `<title>`, `wp_robots`, `@graph` JSON-LD (**CA-16**) |
| HU-15.4 Búsqueda con conteo y estados | Must · S7 | `search.php`, `searchform.php`, `inc/search.php` (**CA-15**) |
| HU-15.5 Sitemap XML y mapa del sitio | Must · S7 | `inc/sitemap.php`, `page-mapa-del-sitio.php` (**CA-14**) |

**Hechos verificados del núcleo** que condicionan el diseño:
- `rel_canonical` se imprime en `wp_head` en vistas singulares `[Seguro]`: si no se retira, habría 2 canonicals.
- `wp_robots` (WP ≥ 5.7) y `wp_print_inline_script_tag()` (WP ≥ 5.7) están disponibles con el mínimo del proyecto (WP 6.4) `[Seguro]`.
- El núcleo redirigía `/sitemap.xml` con `wp_safe_redirect()` (302) desde `pre_handle_404` entre 5.5 y 6.6, y ese método está **deprecado desde 6.7** en favor de reglas de reescritura `[Seguro]` ([developer.wordpress.org](https://developer.wordpress.org/reference/classes/wp_sitemaps/redirect_sitemapxml/)). Ninguna de las dos garantiza un **301** (CA-14), por eso el tema lo fuerza.
- Con `blog_public = 0` (opción "Disuadir a los motores de búsqueda") el núcleo desactiva los sitemaps y la línea `Sitemap:` `[Probable]`; en `lmd.local` hay que comprobarla antes de probar CA-14.
- `posts_pre_query` permite cortocircuitar `WP_Query` sin SQL `[Seguro]` (núcleo ≥ 4.6).
- `?s=` vacío deja `is_search()` en verdadero y lista todo el contenido `[Probable]` (comportamiento conocido del núcleo): hay que cortarlo.

---

## 2. Decisión

### 2.1 Resumen
1. **`P/inc/seo.php`** genera en `wp_head` (prioridad 1) description, canonical, Open Graph y Twitter Card, y un único `<script type="application/ld+json">` con `@graph`. Se retira `rel_canonical` del núcleo y el bloque de `P/header.php:22-66`. Todo se desactiva si hay un plugin SEO activo (`lmd_seo_enabled()`).
2. **`<title>`** por `document_title_parts` y `document_title_separator` (`·`).
3. **Sitemap del núcleo** con exclusiones de CPT, taxonomías no públicas y del proveedor de usuarios; **301 propio** `/sitemap.xml` → `/wp-sitemap.xml` en `parse_request`; línea `Sitemap:` garantizada en `robots_txt`.
4. **Búsqueda**: `search.php` en el padre, 10 por página, alcance `page` + `post` + `service`, conteo total (`found_posts`) y por tipo (consultas de IDs), consulta vacía sin SQL, `noindex, follow`, estado de error con 503.
5. **Mapa del sitio**: `page-mapa-del-sitio.php` (jerarquía de plantillas por slug) con árbol cacheado en `lmd_mapa_sitio_v1` (clave ya inventariada en el marco §2.5).

### 2.2 Respuestas a preguntas abiertas
| Pregunta | Decisión |
|---|---|
| Spec P1: ¿hay plugin SEO o Site Kit en producción? | No bloquea: `lmd_seo_enabled()` lo detecta y Site Health lo informa (HU-01.1 lo confirma) |
| Spec P2: imagen OG por defecto sin logo oficial | `P/assets/img/og-default.png` 1200 × 630, logo provisional sobre blanco; se regenera en HU-20.4 |
| UX P1: destino de "Explorar los municipios por provincia" | `home_url( '/#territorio' )` (sin página `/directorio/` en P1); exige `id="territorio"` en la sección de portada (ADR 003) |
| UX P2: ¿"Política de cookies" en "Información del portal"? | Sí, vía `lmd_get_legal_page_url( 'cookies' )` (`paginas.cookies`) |
| Servicios en la búsqueda | **Incluidos** como tipo "Servicios" (CPT público con archivo); el filtro solo aparece si su conteo > 0 (regla UX: tipo con 0 no se lista) |
| Fechas en resultados | "21 de noviembre de 2026" con `<time datetime>` ISO (decisión de equipo); sustituye al formato corto del wireframe UX |

### 2.3 Archivos

| Archivo | Acción | Contenido |
|---|---|---|
| `P/inc/seo.php` | NUEVO | Funciones de §2.4 |
| `P/inc/search.php` | NUEVO | Funciones de §2.6 |
| `P/inc/sitemap.php` | NUEVO | Funciones de §2.5 |
| `P/inc/sitemap-tree.php` | NUEVO | `lmd_get_sitemap_tree()` e invalidación (§2.7) |
| `P/functions.php` | MODIFICAR | `require_once` de los 4 módulos |
| `P/inc/theme-setup.php` | MODIFICAR | `add_theme_support( 'automatic-feed-links' )` (no está hoy `[Seguro]`) |
| `P/inc/hooks.php` | MODIFICAR | `lmd_force_grid_posts_per_page()` deja de aplicar a `is_search()` (lo gestiona `inc/search.php`) |
| `P/header.php` | MODIFICAR | Se eliminan las líneas 22-66 (coordinado con ADR 005, que reescribe el archivo) |
| `P/search.php` | NUEVO | Plantilla de resultados (§2.6.3) |
| `P/searchform.php` | NUEVO | Formulario único (§2.6.4) |
| `P/page-mapa-del-sitio.php` | NUEVO | Plantilla del mapa (§2.7) |
| `P/template-parts/search/resultado.php` | NUEVO | Un resultado (`<article>`) |
| `P/template-parts/search/estado.php` | NUEVO | Estados vacío, sin resultados y error |
| `P/template-parts/search/paginacion.php` | NUEVO | "Anterior · Página x de y · Siguiente" |
| `P/assets/css/components/busqueda.css`, `mapa-sitio.css` | NUEVOS | Clases `lmd-`; regla de `<mark>` en alto contraste |
| `P/assets/img/og-default.png` | NUEVO | 1200 × 630 |
| `P/assets/img/logo-lmd-512.png` | NUEVO | 512 × 512 para `logo` del JSON-LD (los buscadores no aceptan SVG como logo `[Probable]`) |
| `H/searchform.php` | **ELIMINAR** | Sobrescribía el formulario sin `maxlength` ni etiqueta visible; el padre pasa a ser la única fuente |
| `H/` | Sin `search.php` ni `page-mapa-del-sitio.php` | El hijo hereda las del padre; si en el futuro las sobrescribe, debe llamar a las mismas funciones |

### 2.4 SEO en `wp_head` (HU-15.1, CA-16)

| Firma | Hook | Contrato |
|---|---|---|
| `lmd_seo_enabled(): bool` | — | `false` si `defined('WPSEO_VERSION')`, `defined('RANK_MATH_VERSION')`, `defined('AIOSEO_VERSION')`, `defined('SEOPRESS_VERSION')` o `defined('THE_SEO_FRAMEWORK_VERSION')`; pasa por el filtro `lmd_seo_enabled` |
| `lmd_seo_bootstrap(): void` | `wp` | Si `lmd_seo_enabled()`: `remove_action( 'wp_head', 'rel_canonical' )` y registra las salidas siguientes |
| `lmd_get_canonical_url(): string` | — | Singular: `wp_get_canonical_url()`; portada: `home_url( '/' )`; archivos y búsqueda: URL sin query salvo `s`, `post_type` (allowlist) y `paged` (`get_pagenum_link()`); 404: ruta pedida sin query. Siempre absoluta |
| `lmd_get_meta_description(): string` | — | Singular: extracto manual o primeras 155 letras del contenido (`excerpt_remove_blocks`, `strip_shortcodes`, `wp_strip_all_tags`, corte en palabra) → portada: `portada.texto_hero` → `get_bloginfo('description')`. Búsqueda: "Resultados de búsqueda en el portal de la Liga Municipal Dominicana." 404: "La página solicitada no existe en el portal de la Liga Municipal Dominicana." Nunca vacía; ≤ 155 caracteres |
| `lmd_get_og_image(): array` | — | `array{ url, width, height, alt }` de la imagen destacada (`large`) o `og-default.png` |
| `lmd_print_head_meta(): void` | `wp_head` prioridad 1 | 1 `<meta name="description">`, 1 `<link rel="canonical">`, `og:locale` (`es_DO`), `og:type` (`website`/`article`), `og:title`, `og:description`, `og:url`, `og:site_name`, `og:image` (+ `:width`, `:height`, `:alt`), `twitter:card = summary_large_image`, `article:published_time`/`modified_time` en noticias |
| `lmd_filter_document_title_parts( array $parts ): array` | `document_title_parts` | Portada: solo `title = "Liga Municipal Dominicana (LMD)"` (A2 7.01.m; se quita `tagline` y `site`). Búsqueda con término: `title = "{n} resultados para '{término}'"` (singular "1 resultado"), luego "Búsqueda", luego el sitio. Búsqueda vacía: "Búsqueda". Resto: `{Página}` + sitio. `site` = `institucional.nombre_legal` o `get_bloginfo('name')`. Se mantiene la parte "Página N" del núcleo en paginados. El término se pasa ya recortado a 100 caracteres |
| `lmd_filter_title_separator(): string` | `document_title_separator` | `·` |
| `lmd_filter_wp_robots( array $robots ): array` | `wp_robots` | Búsqueda (con o sin término) y 404: `noindex` + `follow`; resto sin cambios |
| `lmd_get_jsonld_graph(): array` | — | `@context` + `@graph` con los nodos de §2.4.1 |
| `lmd_print_jsonld(): void` | `wp_head` prioridad 5 | `wp_print_inline_script_tag( wp_json_encode( $graph, JSON_UNESCAPED_SLASHES \| JSON_UNESCAPED_UNICODE \| JSON_HEX_TAG \| JSON_HEX_AMP ), [ 'type' => 'application/ld+json' ] )`. Exactamente 1 bloque por página |

#### 2.4.1 Contrato del `@graph`
```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:jsonld-graph:1.0.0",
  "type": "object",
  "required": ["@context", "@graph"],
  "properties": {
    "@context": { "const": "https://schema.org" },
    "@graph": {
      "type": "array",
      "minItems": 1,
      "items": {
        "oneOf": [
          {
            "description": "GovernmentOrganization: en todas las páginas, una sola vez",
            "type": "object",
            "required": ["@type", "@id", "name", "url"],
            "properties": {
              "@type": { "const": "GovernmentOrganization" },
              "@id": { "const": "{home}/#organizacion" },
              "name": { "type": "string", "description": "institucional.nombre_legal" },
              "alternateName": { "type": "string", "description": "institucional.siglas; se omite si vacío" },
              "url": { "type": "string", "format": "uri" },
              "logo": { "type": "object", "properties": { "@type": { "const": "ImageObject" }, "url": { "type": "string" }, "width": { "type": "integer" }, "height": { "type": "integer" } } },
              "address": { "type": "object", "properties": { "@type": { "const": "PostalAddress" }, "streetAddress": { "type": "string", "description": "institucional.direccion" }, "addressCountry": { "const": "DO" } }, "description": "Se omite entero si direccion está vacía" },
              "telephone": { "type": "string", "pattern": "^\\+[0-9]{8,15}$", "description": "De lmd_tel_href() sin 'tel:'" },
              "email": { "type": "string", "format": "email" },
              "sameAs": { "type": "array", "items": { "type": "string", "format": "uri" }, "maxItems": 5, "description": "lmd_get_social_links(); se omite si vacío" }
            }
          },
          {
            "description": "WebSite con SearchAction: solo en portada",
            "type": "object",
            "required": ["@type", "@id", "url", "name", "publisher", "potentialAction"],
            "properties": {
              "@type": { "const": "WebSite" },
              "@id": { "const": "{home}/#sitio" },
              "inLanguage": { "const": "es-DO" },
              "publisher": { "type": "object", "properties": { "@id": { "const": "{home}/#organizacion" } } },
              "potentialAction": { "type": "object", "properties": { "@type": { "const": "SearchAction" }, "target": { "const": "{home}/?s={search_term_string}" }, "query-input": { "const": "required name=search_term_string" } } }
            }
          },
          {
            "description": "NewsArticle: solo en is_singular('post')",
            "type": "object",
            "required": ["@type", "headline", "datePublished", "dateModified", "author", "publisher", "mainEntityOfPage"],
            "properties": {
              "@type": { "const": "NewsArticle" },
              "headline": { "type": "string", "maxLength": 110 },
              "datePublished": { "type": "string", "format": "date-time" },
              "dateModified": { "type": "string", "format": "date-time" },
              "author": { "type": "object", "properties": { "@id": { "const": "{home}/#organizacion" } } },
              "publisher": { "type": "object", "properties": { "@id": { "const": "{home}/#organizacion" } } },
              "image": { "type": "object", "description": "ImageObject de la destacada; se omite si no hay" },
              "contentLocation": { "type": "object", "properties": { "@type": { "const": "Place" }, "name": { "type": "string", "maxLength": 80, "description": "meta lmd_lugar (ADR 002); se omite si vacío" } } },
              "mainEntityOfPage": { "type": "string", "format": "uri" }
            }
          },
          {
            "description": "BreadcrumbList: páginas internas, de lmd_get_breadcrumb_jsonld() (ADR 005)",
            "type": "object",
            "required": ["@type", "itemListElement"],
            "properties": { "@type": { "const": "BreadcrumbList" } }
          }
        ]
      }
    }
  }
}
```
Regla: **un dato vacío no se imprime** (la clave se omite, nunca `""` ni `null`). El autor es la organización `[Probable]` (las noticias son institucionales); `lmd_fuente_autor` se muestra en la ficha visible (ADR 002), no en el JSON-LD.

### 2.5 Sitemap XML y robots (HU-15.5, CA-14)
| Firma | Hook | Contrato |
|---|---|---|
| `lmd_sitemap_redirect( WP $wp ): void` | `parse_request` | Si `$wp->request === 'sitemap.xml'` y `wp_sitemaps_get_server()->sitemaps_enabled()`: `wp_safe_redirect( home_url( '/wp-sitemap.xml' ), 301, 'LMD' ); exit;`. Sin regla de reescritura propia (no exige `flush_rewrite_rules`) y funciona en 6.4-6.6 y ≥ 6.7. Si un plugin SEO gestiona el sitemap (núcleo desactivado), no actúa |
| `lmd_sitemap_post_types( array $types ): array` | `wp_sitemaps_post_types` | Quita `certificacion`, `testimonial`, `lmd_indicador` (y cualquier CPT con `public = false`). Quedan `post`, `page`, `service` |
| `lmd_sitemap_taxonomies( array $tax ): array` | `wp_sitemaps_taxonomies` | Solo `category`; quita `post_tag` si no se usa `[Probable]`, `post_format`, `lmd_reporte_year` |
| `lmd_sitemap_providers( $provider, string $name )` | `wp_sitemaps_add_provider` | Devuelve `false` para `users` (evita publicar los slugs de autor, que facilitan enumerar cuentas) |
| `lmd_sitemap_exclude_noindex( array $args, string $post_type ): array` | `wp_sitemaps_posts_query_args` | Excluye la página asignada a `paginas.cookies` solo si está en borrador (las publicadas se incluyen); sin otras exclusiones en P1 |
| `lmd_robots_txt( string $output, bool $public ): string` | `robots_txt` prioridad 20 | Si `$public` y no hay ninguna línea `Sitemap:` (el núcleo ya la añade cuando el sitemap está activo `[Probable]`), añade `Sitemap: {home}/wp-sitemap.xml`. Idempotente |

Limitación: si el servidor tiene un `robots.txt` físico o una regla nginx para `sitemap.xml`, el tema no participa `[Seguro]` (WordPress no recibe la petición). Site Health (`lmd_seo_site_health_test`) avisa si `blog_public = 0`, si hay plugin SEO activo o si `/robots.txt` no contiene `Sitemap:` (prueba asíncrona con `wp_remote_get` a `home_url('/robots.txt')`, timeout 4 s).

**Coordinación con ADR 002**: los singles públicos de `certificacion` y `testimonial` siguen accesibles por URL mientras sus CPT sean `public => true`. Este ADR los saca del sitemap y de la búsqueda; volverlos `publicly_queryable => false` corresponde a ADR 002.

### 2.6 Búsqueda (HU-15.4, CA-15)

#### 2.6.1 Contrato de la petición
```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:busqueda-consulta:1.0.0",
  "description": "GET / con query string. No es REST: es la consulta principal de WordPress",
  "type": "object",
  "properties": {
    "s": { "type": "string", "maxLength": 100, "description": "Se aplica wp_unslash, trim, sanitize_text_field y mb_substr(0,100). Vacío tras trim = estado 'vacia'" },
    "post_type": { "enum": ["page", "post", "service"], "description": "Filtro; ausente o fuera de la lista = 'todo'" },
    "paged": { "type": "integer", "minimum": 1, "maximum": 50 }
  }
}
```
Respuestas HTML:

| Estado | HTTP | Cabeceras | Contenido |
|---|---|---|---|
| `resultados` | 200 | `X-Robots-Tag` no (se usa `<meta name="robots" content="noindex, follow">`) | Conteo `role="status"`, filtros, lista, paginación |
| `sin_resultados` | 200 | ídem | Mensaje + 2 sugerencias + "Explorar los municipios por provincia" + "Ver el mapa del sitio" |
| `vacia` | 200 | ídem | "Escriba una palabra para buscar." asociado al campo (`aria-invalid`, `aria-describedby`); sin conteo, filtros ni lista; **0 consultas de contenido** |
| `error` | 503 | `Retry-After: 30`, `Cache-Control: no-store` | `role="alert"` "No pudimos completar la búsqueda." + "Intentar de nuevo" (enlace a la misma URL) |
| `paged` > páginas totales | 404 | — | Plantilla 404 (núcleo) |

#### 2.6.2 Funciones (`P/inc/search.php`)
| Firma | Hook | Contrato |
|---|---|---|
| `lmd_search_term(): string` | — | Término normalizado de §2.6.1 (memoizado por petición) |
| `lmd_search_post_types(): array` | — | `['page','post','service']`, filtrable con `lmd_search_post_types` |
| `lmd_search_pre_get_posts( WP_Query $q ): void` | `pre_get_posts` | Solo `! is_admin() && $q->is_main_query() && $q->is_search()`: fija `s` = `lmd_search_term()`, `post_type` = filtro válido o la lista completa, `posts_per_page = 10`, `post_status = publish`, `ignore_sticky_posts = true` |
| `lmd_search_short_circuit_empty( ?array $posts, WP_Query $q ): ?array` | `posts_pre_query` | Si es la consulta principal de búsqueda y `lmd_search_term() === ''`: fija `found_posts = 0`, `max_num_pages = 0` y devuelve `[]` (0 SQL de contenido; caso PHPUnit 16) |
| `lmd_search_state(): string` | — | `vacia` \| `error` \| `sin_resultados` \| `resultados` |
| `lmd_search_capture_error(): void` | `wp` prioridad 20 | Si búsqueda principal y `$wpdb->last_error !== ''`: marca `error`, `status_header( 503 )`, `header( 'Retry-After: 30' )`, `nocache_headers()`. El error de BD se registra con `lmd_log( 'error', 'busqueda_fallo', [ 'longitud' => mb_strlen( $termino ) ] )` sin el término |
| `lmd_get_search_counts( string $termino ): array` | — | `array{ total: int, page: int, post: int, service: int }`. Una `WP_Query` por tipo con `fields => 'ids'`, `posts_per_page => 1`, `no_found_rows => false`, `update_post_meta_cache => false`, `update_post_term_cache => false`, `ignore_sticky_posts => true`; `total` = suma. Caché `wp_cache_*` grupo `lmd_search`, clave `cnt_` + `md5( mb_strtolower( $termino ) )`, TTL 600 s, **solo si** `wp_using_ext_object_cache()` (sin object cache, sin persistencia; RS-8). No crea transients |
| `lmd_search_length_bucket( string $termino ): string` | — | `0` \| `1` \| `2-3` \| `4+` (palabras de ≥ 1 carácter); insumo de ADR 007 |
| `lmd_search_excerpt( WP_Post $post, string $termino ): string` | — | HTML seguro: texto plano (`wp_strip_all_tags`), ventana de ±80 caracteres alrededor de la primera coincidencia (`mb_stripos`), **primero `esc_html`**, después envoltura de las coincidencias del término escapado con `<mark>` mediante `preg_replace` con `preg_quote` y modificadores `iu`. Sin coincidencia: primeras 160 letras |
| `lmd_search_filter_links(): array` | — | `array{ clave, etiqueta, conteo, url, actual: bool }`; "Todo" siempre; los demás solo con conteo > 0. URL con `add_query_arg( [ 's' => …, 'post_type' => … ], home_url( '/' ) )` |
| `lmd_search_pagination_data(): array` | — | `array{ actual, total, anterior: ?string, siguiente: ?string }` |
| `lmd_search_result_meta( WP_Post $post ): array` | — | `array{ tipo_etiqueta, fecha_texto, fecha_iso, lugar? }`: página/servicio "Actualizado: {fecha de modificación}"; noticia "{fecha de publicación} · {lmd_lugar}". `fecha_texto` con `wp_date( 'j \d\e F \d\e Y' )` ("21 de noviembre de 2026", requiere idioma del sitio en español `[Probable]`); `fecha_iso` con formato `c` |

Coherencia del conteo: con filtro "Todo", `found_posts` de la consulta principal debe coincidir con `total`; si difieren (otro plugin altera la búsqueda), se muestra `found_posts` y se registra `lmd_log( 'notice', 'busqueda_conteo_divergente' )`.

#### 2.6.3 Plantilla `P/search.php`
`get_header()` → `lmd_main_open()` → `lmd_page_tools()` (migas "Inicio › Búsqueda" + barra, ADR 005) → `<h1>Resultados de búsqueda</h1>` → `get_search_form( [ 'lmd_contexto' => 'pagina' ] )` → según `lmd_search_state()`:
- `resultados`: `<p role="status" class="lmd-search-count">{n} resultados para "{término}"</p>`, `<nav aria-label="Filtrar resultados">` con `aria-current="page"` en el actual, lista de `template-parts/search/resultado.php` (`<article>`, `<h2><a>`, `<time datetime>`, extracto), `template-parts/search/paginacion.php` (`<nav aria-label="Paginación de resultados">`, extremos como texto).
- `sin_resultados`, `vacia`, `error`: `template-parts/search/estado.php` con el microcopy de la UX §7.
- Atributos para medición (los lee ADR 007 solo con consentimiento): `<main … data-lmd-pagina-tipo="busqueda" data-lmd-busqueda-conteo="{total}" data-lmd-busqueda-longitud="{bucket}" data-lmd-busqueda-filtro="{todo|paginas|noticias|servicios}">`. **El término nunca va en atributos de datos.**
→ `lmd_main_close()` → `get_footer()`.

Todo el texto del término se imprime con `esc_html` (pantalla) y llega al `<title>` por `document_title_parts` (el núcleo lo escapa con `esc_html` al imprimir `<title>` `[Seguro]`).

#### 2.6.4 Formulario `P/searchform.php`
- `get_search_form( array $args )` pasa `$args` a la plantilla (WP ≥ 5.5 `[Seguro]`). `lmd_contexto ∈ { cabecera, pagina, 404 }`.
- `<form role="search" aria-label="Buscar en el portal" method="get" action="{home}">`; `<label for="{id}">Buscar en el portal</label>` (oculto visualmente solo en `cabecera`); `<input type="search" name="s" id="{wp_unique_id('lmd-busqueda-')}" maxlength="100" required enterkeyhint="search" value="{esc_attr(término)}">`; botón "Buscar".
- En estado `vacia`: `aria-invalid="true"` y `aria-describedby` al mensaje; un script inline de una línea (`autofocus` no se usa por 2.4.3) mueve el foco al campo — se implementa como atributo `data-lmd-focus` que `header.js` atiende.
- `data-lmd-busqueda-origen="{contexto}"` en el `<form>` para ADR 007.

### 2.7 Mapa del sitio (HU-15.5, CA-14)
| Firma | Hook | Contrato |
|---|---|---|
| `lmd_get_sitemap_tree(): array` | — | `array{ menu: Nodo[], paginas: Nodo[], categorias: array{ nombre, url, conteo }[], informacion: array{ nombre, url }[] }`, `Nodo = array{ titulo, url, externo: bool, hijos: Nodo[] }`. Solo escalares (nunca objetos). Grupos vacíos → clave con `[]` |
| (caché) | — | Transient `lmd_mapa_sitio_v1`, 12 h (inventario del marco §2.5) |
| `lmd_flush_sitemap_tree(): void` | `save_post_page`, `save_post_post`, `deleted_post`, `trashed_post`, `wp_update_nav_menu`, `created_category`, `edited_category`, `delete_category`, `update_option_lmd_portal_options`, `permalink_structure_changed` | `delete_transient( 'lmd_mapa_sitio_v1' )` (ignora autoguardados y revisiones) |

Fuentes: menú `primary` (`wp_get_nav_menu_items()` → árbol por `menu_item_parent`, `externo` si el host difiere), `get_pages( [ 'post_status' => 'publish', 'sort_column' => 'menu_order,post_title' ] )` en árbol por `post_parent`, `get_categories( [ 'hide_empty' => true ] )` con `count`, `lmd_get_footer_legal_links()` (ADR 005). Límite defensivo: 500 páginas `[Probable]` holgado para el portal.

Plantilla `P/page-mapa-del-sitio.php` (WordPress la asigna a la página con slug `mapa-del-sitio` `[Seguro]` por jerarquía `page-{slug}.php`): migas + barra, `<h1>` con el título de la página, intro "Todas las secciones del portal en un solo lugar.", `<nav aria-label="Mapa del sitio">` con `<h2>` por grupo no vacío y `<ul>` anidadas reales; enlaces externos con aviso de pestaña nueva; categorías "{categoría} ({n} noticias)". Sin JS.

La página la crea el dueño en producción (Nivel 3); en `lmd.local` la crea QA.

---

## 3. Decisión de stack visual y UI
- Plantillas PHP con clases SDD y `lmd-`; **sin librería UI**, **sin JS** para filtros, paginación ni mapa ([HV-FE-001]: enlaces y listas nativas).
- `<form role="search">` en lugar del elemento `<search>`: semántica equivalente, compatible con el Kit SDD y sin riesgo en lectores antiguos `[Probable]`.
- Iconografía: sprite lineal de ADR 003 (lupa, flechas). Sin gráficos. Sin layout shell de panel; rejilla 12 col (filtros col 1-3, resultados 4-12 en ≥ 1024 px).
- Dependencias autorizadas: ninguna de ejecución. Herramientas de prueba de §7 solo en el entorno aislado.

---

## 4. Alternativas rechazadas
| Alternativa | Motivo |
|---|---|
| Plugin SEO (Yoast, Rank Math) como fuente de metadatos | Añade dependencia y un panel con decenas de opciones para 4 salidas; el tema ya debe funcionar sin él. Si se instala, el tema se aparta (`lmd_seo_enabled()`) `[Probable]` |
| Generar un sitemap XML propio | Duplica el del núcleo (WP ≥ 5.5), que ya pagina, cachea y es extensible `[Seguro]` |
| Confiar en la redirección del núcleo para `/sitemap.xml` | Es 302 en 5.5-6.6 y cambió en 6.7: no garantiza el 301 de CA-14 `[Seguro]` |
| Regla de reescritura propia para `sitemap.xml` | Exige `flush_rewrite_rules` en activación y migración; `parse_request` con `$wp->request` logra lo mismo sin estado |
| Conteo por tipo con `SQL_CALC_FOUND_ROWS` o SQL directo | Contra la preferencia de API de WordPress del proyecto; las consultas de IDs con `no_found_rows => false` bastan `[Probable]` |
| Conteo en transients | Cardinalidad no acotada por término (contradice DS-04) |
| Filtros con JS | Cambian contexto sin recarga y fallan sin JS (UX §2) |
| `noindex` por cabecera `X-Robots-Tag` | `wp_robots` es la vía del núcleo y no duplica la directiva |
| Mapa del sitio como shortcode o bloque | Depende de que el editor lo inserte; la plantilla por slug lo garantiza |

---

## 5. Contratos
- **Endpoints REST/AJAX**: ninguno nuevo. Las únicas superficies son la consulta principal `GET /?s=&post_type=&paged=` (§2.6.1), `GET /sitemap.xml` → **301** `Location: {home}/wp-sitemap.xml`, `GET /wp-sitemap.xml` → 200 (núcleo), `GET /robots.txt` → 200 con `Sitemap:`, y `GET /mapa-del-sitio/` → 200.
- **Errores tipados**: búsqueda `error` → 503 con `Retry-After: 30` y `no-store`; `paged` fuera de rango → 404; `/sitemap.xml` con sitemaps desactivados → 404 del núcleo (estado detectado por Site Health).
- **Datos**: sin migraciones. Lee `portada.texto_hero`, `institucional.*`, `enlaces_legales.*`, `paginas.cookies` (ADR 001) y `lmd_lugar` (ADR 002). Transient nuevo: ninguno fuera del inventario (`lmd_mapa_sitio_v1` ya estaba).

---

## 6. Seguridad
- **Entradas**: `s` con `wp_unslash` → `sanitize_text_field` → `trim` → `mb_substr( 0, 100 )`; `post_type` por allowlist estricta; `paged` entero acotado. Nada de `$_GET` sin pasar por `get_query_var()` o esas funciones.
- **Salidas**: `esc_html` del término en pantalla; `esc_attr` en `value`; `esc_url` en filtros, paginación y canónica; `<mark>` insertado **después** de escapar (no hay HTML de usuario en el extracto). JSON-LD con `wp_json_encode` + `JSON_HEX_TAG` (impide cerrar `</script>`).
- **Fuga de PII en la búsqueda**: el término no se registra en logs del tema, no va en atributos `data-*`, ni en JSON-LD; el `<title>` lo contiene (requisito de CA-15), por eso ADR 007 sobrescribe `page_title` y `page_location` antes de enviar nada a GA4.
- **Enumeración de usuarios**: proveedor `users` del sitemap desactivado.
- **Redirección**: `wp_safe_redirect` a `home_url()` (sin open redirect).
- **Sin escrituras privilegiadas**: no hay nonces que verificar; la invalidación de caché ocurre en hooks del núcleo que ya exigen capacidades.
- **Secretos**: ninguno.

---

## 7. Rendimiento
- Búsqueda: 1 consulta principal + 3 consultas de IDs (≤ 1 fila cada una) por vista; con object cache, 0 consultas de conteo repetidas durante 10 min `[Probable]`. Consulta vacía: 0 SQL de contenido.
- `wp_head`: 0 consultas adicionales en singulares (datos ya cargados); 1 lectura de `lmd_portal_options` (autoload).
- Mapa del sitio: 1 transient de < 50 KB `[Probable]`; sin caché, ≤ 4 consultas.
- Sitemap: el núcleo pagina a 2.000 URL por archivo `[Seguro]`.
- 0 JS nuevo en estas vistas; CSS ≤ 6 KB gzip.

---

## 8. Plan de pruebas
| # | Prueba | Herramienta | Criterio |
|---|---|---|---|
| T1 | Sintaxis | `<PHP_CLI_LOCAL> -l` en cada PHP nuevo o modificado | 0 errores |
| T2 | **CA-16** `<head>` en portada, página, noticia, índice, búsqueda y 404, con hijo y con padre | `curl -s http://localhost:10011/<ruta> \| rg -c '<meta name="description"\|rel="canonical"\|GovernmentOrganization'` | Exactamente 1 de cada; `og:*` presentes |
| T3 | `<title>` | `curl` | Portada "Liga Municipal Dominicana (LMD)"; página "{Página} · Liga Municipal Dominicana"; búsqueda "{n} resultados para 'agua' · Búsqueda · Liga Municipal Dominicana" |
| T4 | JSON-LD válido (caso PHPUnit 17) | `tests/php/integration/test-jsonld.php` con `wp eval-file` (decodifica y comprueba tipos) + Schema Markup Validator (HTML guardado) | 0 errores; vacíos omitidos |
| T5 | Plugin SEO simulado | Definir `WPSEO_VERSION` en un mu-plugin local temporal | 0 salidas del tema (0 descripciones dobles) |
| T6 | **CA-15** consulta "agua" | Navegador + `curl` | Conteo anunciado (`role="status"`), conteo por tipo, `<title>` con conteo, `noindex, follow` |
| T7 | **CA-15** consulta vacía (caso PHPUnit 16) | `tests/php/integration/test-search-empty.php`: cuenta consultas con `SAVEQUERIES` y el filtro `query` | 0 SQL sobre `wp_posts` del contenido; mensaje y `noindex` |
| T8 | Sin resultados, término de 150 caracteres, `post_type=certificacion` | `curl` | 2 sugerencias + mapa; término recortado a 100; filtro inválido = "Todo" |
| T9 | Formularios | `rg` + inspección | Todos con `maxlength="100"`, `required` y `<label>` |
| T10 | **CA-14** (caso PHPUnit 15) | `curl -sI http://localhost:10011/sitemap.xml` y `/wp-sitemap.xml` | 301 con `Location` a `/wp-sitemap.xml`; luego 200. Requisito previo: `blog_public = 1` en `lmd.local` |
| T11 | **CA-14** robots y exclusiones | `curl /robots.txt`; inspección de `/wp-sitemap.xml` | 1 línea `Sitemap:`; 0 `certificacion`, `testimonial`, `lmd_indicador`, `users` |
| T12 | **CA-14** mapa | `curl /mapa-del-sitio/` tras crear la página local | 200 con menú, árbol, categorías e información del portal |
| T13 | Accesibilidad de búsqueda y mapa | axe-core y Nu Html Checker (HU-18.3, ADR 005 T7) | 0 críticos, 0 errores |
| T14 | Caché del mapa | Editar una página o el menú | El cambio aparece en la siguiente petición |

Los casos PHPUnit 15-17 del marco se ejecutan como scripts `wp eval-file` mientras no exista el arnés PHPUnit de [[ADR 004 - seguridad-pruebas-y-artefacto-de-release]]; cuando exista, se portan sin cambiar el criterio. Validación solo local, no de producción.

---

## 9. Migración y reversa
**Migración (`lmd.local`)**: exportar BD → comprobar `blog_public = 1` → activar hijo → crear página `mapa-del-sitio` → borrar `H/searchform.php` → T1-T14.
**Producción** (Nivel 3, HU-T9): crear la página `mapa-del-sitio`; verificar que no haya `robots.txt` físico ni regla de servidor para `sitemap.xml`; confirmar plugin SEO (HU-01.1).
**Reversa**: revertir el commit; `P/header.php` recupera sus metadatos; sin datos que restaurar. El transient `lmd_mapa_sitio_v1` caduca solo.

---

## 10. Plan de implementación
| # | Tarea | Rol | HU | Sprint | Depende de |
|---|---|---|---|---|---|
| 1 | `P/inc/seo.php` (meta, canonical, OG, `<title>`, `wp_robots`, `lmd_seo_enabled()`), retirar `rel_canonical` y `P/header.php:22-66`, `automatic-feed-links` | backend-dev | HU-15.1 | S6 | ADR 001 (opciones), ADR 005 tarea 4 |
| 2 | `lmd_get_jsonld_graph()`/`lmd_print_jsonld()` con `GovernmentOrganization`, `WebSite`, `NewsArticle`, `BreadcrumbList` + T4 | backend-dev | HU-15.1 | S6 | 1, ADR 005 tarea 1, ADR 002 (`lmd_lugar`) |
| 3 | `og-default.png` y `logo-lmd-512.png` | frontend-dev | HU-15.1 | S6 | ADR 005 (logo provisional) |
| 4 | `P/inc/search.php` (pre_get_posts, cortocircuito, conteos, extracto, estados, error 503) y ajuste de `inc/hooks.php` + T7 | backend-dev | HU-15.4 | S7 | ADR 001 |
| 5 | `P/search.php`, `searchform.php`, `template-parts/search/*`, `busqueda.css`; eliminar `H/searchform.php` | frontend-dev | HU-15.4 | S7 | 4, ADR 005 (`lmd_page_tools()`) |
| 6 | `P/inc/sitemap.php` (301, exclusiones, `users`, `robots_txt`, Site Health) | backend-dev | HU-15.5 | S7 | — |
| 7 | `P/inc/sitemap-tree.php` + invalidación | backend-dev | HU-15.5 | S7 | ADR 005 (`lmd_get_footer_legal_links()`) |
| 8 | `P/page-mapa-del-sitio.php`, `mapa-sitio.css` | frontend-dev | HU-15.5 | S7 | 7 |
| 9 | T1-T14, `QA/QA - seo-busqueda-y-mapa-del-sitio.md`, README (SEO, búsqueda, sitemap; versión menor) y documentación de funciones | qa-engineer | HU-15.1, HU-15.4, HU-15.5 | S7 | 1-8 |

---

## 11. Riesgos y consecuencias
| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| R8 | Plugin SEO en producción duplica metadatos | `[Especulando]` · Bajo | `lmd_seo_enabled()` + Site Health |
| RS-8 | Conteo por tipo lento sin object cache | `[Probable]` · Bajo | Consultas de IDs, 1 fila; sin persistencia |
| R-06-1 | `blog_public = 0` en `lmd.local` o staging hace fallar CA-14 | `[Probable]` · Medio | Requisito previo de T10; aviso de Site Health |
| R-06-2 | Regla de servidor o `robots.txt` físico en producción | `[Especulando]` · Medio | Verificación en HU-T9 |
| R-06-3 | Idioma del sitio no español: fechas en inglés | `[Probable]` · Bajo | Verificar `WPLANG` (es_ES o es_DO) en `lmd.local` y producción |
| R-06-4 | El término en el `<title>` llega a GA4 | `[Seguro]` si no se mitiga · Alto | ADR 007 fija `page_title` y `page_location` saneados antes de cualquier evento |
| (+) | El hijo hereda SEO completo; 0 CPT internos en sitemap y búsqueda; búsqueda que informa | `[Probable]` | — |
| (−) | Servicios entra en la búsqueda (no estaba en el wireframe) | `[Seguro]` | Filtro oculto si conteo 0; QA lo valida con UX |

---

## 12. Criterios de aceptación trazados
| Criterio | Diseño | Prueba |
|---|---|---|
| **CA-16** 1 description, 1 canonical, OG, 1 `GovernmentOrganization`, 0 errores schema.org | §2.4, §2.4.1 | T2, T4, T5 |
| HU-15.1 `<title>` portada y resto | §2.4 `document_title_parts` | T3 |
| HU-15.1 `NewsArticle` con titular, fechas, autor, imagen, lugar | §2.4.1 | T4 |
| **CA-15** "{n} resultados para 'agua'" como estado, conteo por tipo, `<title>` | §2.6.2, §2.6.3 | T6 |
| **CA-15** consulta vacía sin consulta y `noindex` | `lmd_search_short_circuit_empty()`, `wp_robots` | T7 |
| HU-15.4 sin resultados, `maxlength`/`required`/etiqueta, `noindex`, 0 duplicados | §2.6 | T8, T9 |
| **CA-14** `/sitemap.xml` 301 → `/wp-sitemap.xml` 200 | §2.5 `lmd_sitemap_redirect()` | T10 |
| **CA-14** `/mapa-del-sitio/` 200 con 4 grupos | §2.7 | T12 |
| **CA-14** `robots.txt` con `Sitemap:`; sin CPT no públicos | §2.5 | T11 |

ADR listo para implementación (aprobado por autonomía, [[Decision - Autonomia de Ejecucion 2026-11-19]]).
