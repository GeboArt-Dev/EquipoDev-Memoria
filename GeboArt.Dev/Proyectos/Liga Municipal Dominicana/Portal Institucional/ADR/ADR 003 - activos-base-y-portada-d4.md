---
tags: [portal-institucional-lmd, adr]
fecha: 2026-11-21
historia: HU-PR3
estado: "propuesto→aprobado por autonomía"
spec: "[[Spec - activos-base-y-portada-d4]]"
ux: "[[UX - activos-base-y-portada-d4]]"
historias: [HU-13.1, HU-13.2, HU-13.3, HU-14.1, HU-14.2, HU-14.3, HU-14.4, HU-18.4]
criterios: [CA-10, CA-11, CA-18]
sprint: S4 a S6 (HU-14.3 y HU-18.4 en S8)
---
# ADR 003 - Activos base (tokens, Poppins, sin Tailwind) y portada D4 con estilos de Actualidad

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - activos-base-y-portada-d4]] · UX: [[UX - activos-base-y-portada-d4]] · Marco: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-07, DS-08, DS-10; §2.3, §2.9, §2.11, §3.6) · Arte: [[Direccion de Arte - Big Idea]] §2-3 · Depende de: [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]], [[ADR 002 - integridad-de-datos-sellos-y-directorio]] · Índice: [[Indice de ADR P1 - Parte 1]]

**Diagnóstico.** La portada depende de Tailwind Play CDN, que se carga bloqueante en el `<head>` y del que depende `home-portal.js`. Además usa tres familias por Google Fonts más Remix Icon como fuente y unos 8 dominios de terceros, y abre con un carrusel de relleno. Este ADR reconstruye la carga de CSS sobre handles propios y tokens, autoaloja Poppins y un sprite SVG, fija las dependencias de la OGTIC con SRI y rehace la portada en el orden D4. El bloque Actualidad se puede conmutar entre "destacada" y "carrusel" sin código.

Pre-flight de memoria: aplica **[HV-FE-001]**. El carrusel usa CSS scroll-snap, botones nativos e `inert`, sin librería JS de terceros. Ninguna alternativa coincide con un patrón invalidado. Tokens de entorno: ver [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]] §0.

## 1. Contexto

| Historia | Alcance | CA | Sprint |
|---|---|---|---|
| HU-13.1 | `tokens.css`, Poppins woff2 autoalojada, sprite SVG con licencia | CA-10 (parcial) | S4 |
| HU-13.2 | Retiro de Tailwind y reescritura de las piezas de portada a `lmd-` | CA-10 | S5 |
| HU-13.3 | `ssd-lib` y `official-header` fijados con SRI; ≤ 1 dominio de terceros | CA-10 | S5 |
| HU-14.1 | Portada D4, 1 H1, secciones vacías ausentes, 0 sellos y 0 cifras sin fuente | — | S6 |
| HU-14.2 | Actualidad `destacada` / `carrusel` desde el Customizer | CA-11 | S6 |
| HU-14.3 | Sección Dato y `GET /lmd/v1/cifras` | — | S8 |
| HU-14.4 | Lugar y fuente en las noticias de portada | — | S6 |
| HU-18.4 | Presupuestos de rendimiento en lmd.local | CA-18 | S8 |

Inventario de terceros verificado por grep (`liga-municipal-dominicana/` y el hijo):

| Origen | Dónde | Decisión |
|---|---|---|
| `cdn.tailwindcss.com` | `inc/assets.php:191-197`, con configuración inline en `:199-307` | Se retira |
| `fonts.googleapis.com` (DM Sans, Material Symbols, Poppins) | `inc/assets.php:177-188`; `assets/css/components.css:1` (`@import`) | Se retira; Poppins local |
| Remix Icon 2.5.0 como fuente | `inc/assets.php:40-45`, `:365-370` | Se retira **junto con el ADR de cabecera** (Parte 2), que sustituye las clases `ri-*` de la cabecera |
| `cdnjs.cloudflare.com` (highlight.js) | `inc/assets.php:51-62` | Se retira |
| `flagcdn.com` (selector de idioma) | `child/header.php:140-145`, `template-parts/header/header-{light,dark}.php`, `template-parts/cards/card-simple.php:16-26` | Se retira el selector (U11) |
| `lh3.googleusercontent.com` | `template-parts/home/section-news.php`, `section-directory-sig.php:135`, `banners/banner-carrusel.php` | Se retira (las piezas se reescriben o se eliminan) |
| Bootstrap 5.2.1 CSS y JS en jsDelivr | `inc/assets.php:25-30, 99-105, 357-362`; `<script>` sueltos en `card-simple.php:331`, `banner-default.php:237` y `carousel-testimonials.php:98` | Se **vendoriza** en `assets/vendor/bootstrap/5.2.1/`. Los `<script>` sueltos se eliminan |
| `opticrd/ssd-lib` sin versión, `official-header@latest` | `inc/assets.php:33-38, 107-113` | Se fijan a commit SHA con SRI |
| `d3js.org` y `d3-flextree`/`d3-org-chart` sin SRI | `inc/shortcodes.php:52-54` (solo en el organigrama) | Se fijan en jsDelivr con versión y SRI (un dominio menos) |

Otros hallazgos `[Seguro]`:
- `inc/assets.php:66-71` encola `get_stylesheet_uri()`.
- `:317` hace depender `home-portal.js` de `lmd-tailwind-cdn`.
- `inc/home.php:44-67` cachea **objetos `WP_Query`**.

Decisiones de equipo del ciclo que aplican:
- **Carrusel sin autoplay por defecto, con Pausa obligatoria si se activa.** Esto resuelve la pregunta 1 de la UX: si `carrusel_autoplay = false`, no hay botón Pausa porque no hay nada que pausar. Si se activa, Pausa es obligatoria.
- **Fecha** "21 de noviembre de 2026" con `datetime` ISO, mediante `lmd_time()`.

## 2. Decisión
1. **Cascada propia sin Tailwind ni build:**
   - **Terceros** (2 hojas): `lmd-vendor-bootstrap` (local) → `sdd` (fijada con SRI).
   - **Hojas propias** (5 + 1 del hijo, cumple "≤ 6 hojas"): `lmd-tokens` → `lmd-base` → `lmd-components` → `lmd-home` (solo portada) → `lmd-print` (`media="print"`, no bloqueante) → `lmd-child` (hijo).
   - **Versión** con `filemtime`.
2. **Sin `@layer` en P1.** Es un ajuste a §2.9 del ADR-Hibrido. Las hojas externas (SDD, Bootstrap) no se pueden meter en una capa sin `@import … layer()`, que rompe SRI y encadena peticiones. Además, en CSS Cascade 5 las declaraciones normales **sin capa ganan a las que están en capa**. Si `lmd-` fuera en `@layer` y el SDD no, nuestros overrides perderían siempre `[Seguro]`. Se usa orden de carga y especificidad baja (una clase).
3. **Poppins** autoalojada en 4 pesos (400/500/600/700), **subconjunto `latin`** (U+0000-00FF, que incluye á é í ó ú ñ ü ¿ ¡) `[Seguro]`, con `font-display: swap` y precarga solo del 400. Es un ajuste: se descarta `latin-ext`, porque el español no lo necesita y sumaría 4 archivos.
4. **Iconos:** sprite SVG en `assets/icons/sprite.svg` con `<symbol id="lmd-i-{nombre}">`, servido por el template tag `lmd_icon()`. Base: Remix Icon en una **versión fijada cuyo `LICENSE` sea Apache-2.0** (R9). Si la versión elegida no la tiene, se usa Tabler Icons (MIT) `[Especulando]` sobre el cambio de licencia de Remix.
5. **Portada D4:** `front-page.php` recorre `lmd_home_sections()` (`territorio`, `dato`, `servicio`, `rendicion`, `actualidad`) y cada template part decide si existe. La barra de herramientas va **después de Territorio** (`lmd_toolbar()`, ADR 001). No hay carrusel antes de Territorio.
6. **Actualidad:** una sola fuente de datos (`lmd_home_get_noticias()`) y dos vistas.
   - **Carrusel:** manual, sin bucle, sin JS se ve como lista. Autoplay solo si la opción está activa, con Pausa y respetando `prefers-reduced-motion`.
7. **Noticias citables:** metadatos `lmd_lugar` y `lmd_fuente_autor`. **Sin lugar, la noticia no entra en la portada.** La regla queda revisable por el filtro `lmd_home_requiere_lugar`, pendiente de Comunicaciones.
8. **`GET /lmd/v1/cifras`** con la regla de validez del ADR 002. La portada renderiza las cifras en el servidor con la misma función.

## 3. Decisión de stack visual y UI
- **Librería de componentes:** **Kit SDD de la OGTIC** (`ssd-lib`) más la capa `--lmd-*` y clases `lmd-`. Se descartan FlyonUI, DaisyUI, Shadcn, Mantine, Ant Design y Tremor: la norma impone el SDD, otra librería añadiría un cuarto sistema visual (A2 1.05, 2.01.f) y ninguna aporta un componente que falte (ADR-Hibrido §1.6) `[Probable]`.
- **Iconografía:** sprite SVG lineal autoalojado (Remix Icon fijado con licencia verificada, o Tabler como alternativa). Los logotipos de redes van a color, ≤ 16 px (ADR de pie).
- **Gráficos:** **ninguno en P1**. La tarjeta de dato comunica en texto. No se autoriza ApexCharts, Recharts ni Chart.js.
- **Layout shell:** **no aplica el shell de panel** (sidebar fija, topbar con dark/light, Bento). Es un portal público con rejilla mobile-first de 4/8/12 columnas y contenedor de 1200 px (`--lmd-container-max`). El SDD no tiene modo oscuro, así que no hay selector; el alto contraste lo da la barra de herramientas (A2 7.01.v).
- **Dependencias autorizadas para `frontend-dev` y `backend-dev`** (archivos estáticos, sin npm):
  1. Poppins woff2 400/500/600/700, subconjunto latin, con `OFL.txt` (SIL OFL 1.1), en `assets/fonts/poppins/`.
  2. Sprite de Remix Icon en versión fijada con `LICENSE` Apache-2.0, o Tabler Icons (MIT), en `assets/icons/` con su `LICENSE`.
  3. Bootstrap 5.2.1 `bootstrap.min.css` y, de forma temporal, `bootstrap.bundle.min.js` (MIT), en `assets/vendor/bootstrap/5.2.1/` con `LICENSE`.
  4. `ssd-lib` y `official-header` en jsDelivr fijados a commit SHA, con `integrity` sha384 y `crossorigin="anonymous"`.
  5. `d3@7` y `d3-flextree`/`d3-org-chart` en jsDelivr con versión exacta y SRI (solo en el organigrama).

  Descargar estos archivos estáticos para vendorizarlos o calcular su hash **no** es instalar dependencias de desarrollo. PHPUnit, Playwright, axe-core y Lighthouse CI siguen condicionados (ADR 004).

## 4. Alternativas rechazadas
| Alternativa | Motivo |
|---|---|
| Compilar Tailwind en un build | Sería un cuarto sistema visual y un toolchain Node que el proyecto no tiene (ADR-Hibrido §1.6) `[Probable]` |
| Librería de carrusel (Swiper, Splide, Glide) | JS y terceros añadidos, con riesgo B2. Scroll-snap y botones cubren el caso ([HV-FE-001]) `[Probable]` |
| `@layer` para toda la CSS propia | Las capas pierden frente al SDD y Bootstrap sin capa (§2, punto 2) `[Seguro]` |
| Poppins con `latin-ext` | 4 archivos más sin glifos necesarios para el español `[Seguro]` |
| Seguir cacheando `WP_Query` serializado | Frágil y pesado. Se cachean arrays de IDs (ADR-Hibrido §2.5) `[Probable]` |
| Autoplay por defecto con Pausa | Contradice CA-11 y la decisión de equipo `[Seguro]` |
| URL de Transparencia como opción nueva | `/transparencia/` es una ruta del mismo sitio (Joomla), no un dato editorial. Se usa `home_url( '/transparencia/' )` sin ampliar el esquema `[Probable]` |
| Tamaño de imagen nuevo `16:9` con `add_image_size` | Obliga a regenerar miniaturas de todo el histórico sin herramienta instalada. `aspect-ratio: 16 / 9` con `object-fit: cover` sobre `medium_large` evita el CLS sin regenerar `[Probable]` |

## 5. Diseño concreto

### 5.1 Carga de activos (`liga-municipal-dominicana/inc/assets.php`, reescrito)

| Firma | Contrato |
|---|---|
| `lmd_pinned_assets(): array<string, array{url: string, integrity: string}>` | Fuente única de las URL fijadas y sus hashes: `sdd`, `official-header`, `d3`, `d3-flextree` y `d3-org-chart`. Formato de URL: `https://cdn.jsdelivr.net/gh/opticrd/ssd-lib@<SHA40>/styles.min.css` y `…/official-header@<SHA40>/main.js`. backend-dev calcula los valores sobre el archivo descargado con `openssl dgst -sha384 -binary <archivo> \| openssl base64 -A` y los anota con su fecha en el docblock. Revisión trimestral a cargo de TIC (R4) |
| `lmd_enqueue_assets(): void` | En `wp_enqueue_scripts`. Estilos: `lmd-vendor-bootstrap`, `sdd`, `lmd-tokens` (`assets/css/tokens.css`), `lmd-base` (`assets/css/base.css`), `lmd-components` (`assets/css/components.css`, **reescrito sin `@import`**, que absorbe `header.css`, `footer.css`, `layout.css` y `main.css`) y `lmd-print` (`assets/css/print.css`, `media` = `print`). Scripts: `official-header` (fijado, `array( 'strategy' => 'defer', 'in_footer' => true )`), `lmd-vendor-bootstrap` JS (local, `defer`, **temporal** hasta que el ADR de cabecera retire dropdown y collapse) y `lmd-main` (`defer`). **No** se encola `get_stylesheet_uri()` |
| `lmd_enqueue_home_assets(): void` | Solo con `is_front_page()`: `lmd-home` (`assets/css/home.css`, que sustituye a `home-portal.css`, `slideshow.css` y `banner.css`), `lmd-home-portal` (`assets/js/home-portal.js`, **sin dependencia de Tailwind**, `defer`) y `lmd-carousel` (`assets/js/carousel.js`, `defer`, solo si `portada.noticias.estilo = carrusel`). Localización única `lmdDirectorio` (ADR 002) |
| `lmd_asset_integrity_attrs( string $tag, string $handle ): string` | Filtros `style_loader_tag` y `script_loader_tag` (sustituye a `lmd_add_style_sri` y `lmd_add_asset_attributes`). Añade `integrity` y `crossorigin="anonymous"` a los handles de `lmd_pinned_assets()`, y el atributo `theme` a `official-header` |
| `lmd_print_head_bootstrap(): void` | En `wp_head`, prioridad 0: `wp_print_inline_script_tag( "document.documentElement.classList.add('lmd-js');" )`. El ADR de barra de herramientas (Parte 2) **extiende** este mismo script para aplicar `data-lmd-text-size`/`data-lmd-contrast` sin parpadeo. Al usar `wp_print_inline_script_tag`, se le podrá añadir nonce de CSP |
| `lmd_preload_fonts(): void` | En `wp_head`, prioridad 1: `<link rel="preload" href="…/assets/fonts/poppins/poppins-400-latin.woff2" as="font" type="font/woff2" crossorigin>` |
| `lmd_enqueue_editor_assets(): void` | En `enqueue_block_editor_assets`: Bootstrap local, `tokens.css` y `base.css`. Sin CDN |
| `lmd_dequeue_legacy_assets(): void` | Transitorio, prioridad 100: `wp_dequeue_style( 'remixicon' )` en cuanto el ADR de cabecera (Parte 2) retire las clases `ri-*`. Se borra después |

**Se eliminan** de `inc/assets.php`: Tailwind y su configuración inline, DM Sans, Material Symbols, highlight.js, `lmd-slideshow` (CSS y JS) y la doble localización. En `inc/shortcodes.php:52-54`, los tres `wp_enqueue_script` pasan a tomar URL e integridad de `lmd_pinned_assets()`.

**Clases de mejora progresiva** (en `base.css`): `.lmd-js .lmd-no-js-only { display: none; }` y `html:not(.lmd-js) .lmd-js-only { display: none; }`.

### 5.2 Tokens, tipografía e iconos
- `assets/css/tokens.css`: declara en `:root` **solo** las propiedades `--lmd-*` de [[Direccion de Arte - Big Idea]] §3, copiadas literalmente, más `--lmd-font-family: "Poppins", system-ui, sans-serif`. Las primitivas SDD no se redefinen. Los colores retirados en D2 (`#BB001E`, `#002D5D`, `#0A2540`) no aparecen en ningún CSS propio.
  > **Enmienda 2026-11-23** (ver §Enmiendas al final): `#BB001E` y `#002D5D` (y los colores de icono de la portada) se permiten **solo** como propiedades `--lmd-orig-*` en `tokens.css`; `#0A2540` sigue retirado. Texto original sin cambios.
- `assets/css/base.css`: 4 `@font-face` (`font-display: swap`, `unicode-range: U+0000-00FF`), tipografía base 16 px, foco `outline: var(--lmd-focus-width) solid var(--lmd-focus-color)`, `.lmd-skip-link`, `.lmd-visually-hidden`, `@media (prefers-reduced-motion: reduce) { * { scroll-behavior: auto !important; transition: none !important; animation: none !important; } }` y las clases de mejora progresiva.
- `assets/fonts/poppins/poppins-{400,500,600,700}-latin.woff2` y `OFL.txt`. Presupuesto: ≤ 100 KB entre las cuatro; se esperan alrededor de 8 a 10 KB cada una `[Probable]`.
- `assets/icons/sprite.svg` y `assets/icons/LICENSE`. Símbolos de P1: `buscar`, `cerrar`, `flecha-izquierda`, `flecha-derecha`, `flecha-abajo`, `externo`, `reloj`, `alerta`, `ubicacion`, `imprimir`, `pdf`, `correo`, `contraste`, `texto`, `menu`, `inicio`, `telefono` y `pausa`/`reproducir`.
- `lmd_icon( string $name, array $args = array() ): string` en `inc/template-tags.php`, que amplía el catálogo del ADR 001:
  - el nombre se valida contra `lmd_icon_names()`; un nombre desconocido devuelve `''`;
  - devuelve `<svg class="lmd-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="{uri}/assets/icons/sprite.svg#lmd-i-{name}"></use></svg>`;
  - con `$args['label']`, devuelve `role="img"` y `aria-label`.

### 5.3 Portada D4 (plantillas y datos)

**`liga-municipal-dominicana/front-page.php` (reescrito):**
```php
get_header();
lmd_main_open( array( 'class' => 'lmd-home' ) );
get_template_part( 'template-parts/home/hero' );
foreach ( lmd_home_sections() as $lmd_section ) {
    get_template_part( 'template-parts/home/section', $lmd_section );
    if ( 'territorio' === $lmd_section ) { lmd_toolbar( array( 'contexto' => 'portada' ) ); }
}
lmd_main_close();
get_footer();
```

**Datos (`liga-municipal-dominicana/inc/home.php`, refactor):**

| Firma | Contrato |
|---|---|
| `lmd_home_sections(): array` | `apply_filters( 'lmd_home_sections', array( 'territorio', 'dato', 'servicio', 'rendicion', 'actualidad' ) )` intersecado con esa misma allowlist: el filtro puede reordenar o quitar, nunca inyectar nombres de plantilla |
| `lmd_home_get_ids( string $type, array $query_args, int $limit ): int[]` | Transient `lmd_home_ids_{service\|post}` = `array( 'firma' => md5( wp_json_encode( $query_args ) . $limit ), 'ids' => int[] )`, 12 h. Si la firma no coincide (cambió la configuración), recalcula. `WP_Query` con `fields => 'ids'`, `no_found_rows => true` e `ignore_sticky_posts => true`. **Sustituye a** `lmd_home_query()`. La invalidación sigue en `lmd_home_clear_cache()` con las claves nuevas |
| `lmd_home_get_noticias( int $limit ): array<int, array{id: int, titulo: string, url: string, fecha: string, lugar: string, fuente: string, extracto: string, imagen_id: int}>` | `post_type => post`, `cat` = `portada.noticias.categoria_id` (si > 0) y, si `apply_filters( 'lmd_home_requiere_lugar', true )`, `meta_query` `lmd_lugar` `!=` `''` y `EXISTS`. `fecha` es `Y-m-d`; `fuente` = `lmd_fuente_autor` o el `display_name` del autor; `extracto` con `wp_trim_words( get_the_excerpt(), 30 )`. Ceba la caché de posts con `_prime_post_caches` |
| `lmd_home_actualidad_config(): array{estilo: string, cantidad: int, lista: int, autoplay: bool}` | Destacada: `cantidad = 1 + lista_cantidad`. Carrusel: `cantidad = carrusel_cantidad`. `autoplay` solo cuenta con el carrusel |
| `lmd_home_get_servicios( int $limit ): array` | CPT `service`: título, enlace y extracto. `limit = portada.servicios_cantidad`; con 0, la sección no existe |
| `lmd_home_get_rendicion(): array<int, array{url: string, label: string, externo: bool}>` | "Portal de Transparencia" → `home_url( '/transparencia/' )` (externo: sí, porque es otro sistema); "Datos abiertos de la LMD en datos.gob.do" → `directorio.datos_abiertos_org_url`; "Cómo publicamos los datos" → `lmd_get_page_link( 'enlaces_legales.como_publicamos_page_id' )`. Los ítems sin URL se omiten |

**Template parts (`liga-municipal-dominicana/template-parts/home/`):**

| Archivo | Contenido | Vacío |
|---|---|---|
| `hero.php` (nuevo) | `<h1>` con `lmd_get_option( 'institucional.nombre_legal' ) ?? get_bloginfo( 'name' )` y `<p class="lmd-hero__frase">` con `portada.texto_hero` | Sin frase, solo el H1. **Único H1** de la portada (se retira el `lmd-home-sr-only`) |
| `section-territorio.php` (renombrado desde `section-directory-sig.php` y reescrito sin Tailwind) | Banda con H2 "Encuentre su municipio", directorio (ADR 002, UX de integridad) y enlace al visor SIG con `lmd_external_link( directorio.sig_url, 'Abrir el visor SIG' )`. Miniatura propia opcional en `assets/img/sig-vista.webp` con `alt`; sin `googleusercontent` | Siempre existe: el directorio es la tarea principal |
| `section-dato.php` (nuevo) + `template-parts/components/tarjeta-dato.php` | H2 "Datos municipales". Cada tarjeta: `<article>`, H3 con la etiqueta, valor `tabular-nums` sin animación, chip "Último dato disponible: {lmd_fecha_texto}" si está desactualizado, "Fuente: " + `lmd_external_link( fuente_url, fuente_nombre )`, "Actualizado: " + `lmd_time( fecha_corte )` y "Ver datos y metodología: {etiqueta}" si hay `metodologia_url` | Si `lmd_get_indicadores_destacados()` está vacío, no se imprime nada |
| `section-servicio.php` (reescrito desde `section-services.php`) | H2 "Servicios a los gobiernos locales", tarjetas con H3 enlazado y "Ver todos los servicios" (`get_post_type_archive_link( 'service' )` si existe) | Sin servicios, no se imprime nada |
| `section-rendicion.php` (sustituye a `section-transparency.php`) | H2 "Transparencia y datos abiertos" y enlaces de 44 px. Sin "CUMPLIMIENTO 100%", sin "A+" y sin sellos | 0 enlaces, no se imprime nada |
| `section-actualidad.php` (sustituye a `section-news.php`) | H2 "Noticias". Según `estilo`, carga `actualidad-destacada.php` o `actualidad-carrusel.php` con `get_template_part( …, null, array( 'noticias' => $n, 'config' => $c ) )`, y "Ver todas las noticias" (`get_permalink( get_option( 'page_for_posts' ) )` o el archivo de la categoría) | 0 noticias, no se imprime nada |
| `actualidad-destacada.php` (nuevo) | La primera noticia como destacada y las siguientes en lista (H3 + meta) | Con lista 0, la destacada ocupa 12 columnas |
| `actualidad-carrusel.php` (nuevo) | `<div class="lmd-carrusel" data-lmd-carrusel data-autoplay="0\|1" data-intervalo="8">` con `<ol class="lmd-carrusel__pista">` y un `<li>` por noticia (misma tarjeta). Sin JS se ve como lista vertical | 1 noticia: delega en `actualidad-destacada.php`, sin controles |
| `template-parts/components/tarjeta-noticia.php` (nuevo) | `<article>`; imagen `wp_get_attachment_image( $id, 'medium_large', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) )` **dentro del mismo enlace que el titular** (1 parada de tabulación); H3 con el enlace; meta "{lmd_time} · {lugar} · Fuente: {fuente}" | Sin imagen, tarjeta sin imagen, sin marcador gris |

**Se eliminan** (si el grep confirma que no hay más referencias): `template-parts/home/section-{stats,news,transparency,agenda-helpdesk,highlights,map,contact,testimonial,services,directory-sig}.php`, `template-parts/banners/banner-carrusel.php`, `assets/js/slideshow.js`, `assets/css/slideshow.css`, `assets/css/banner.css` y `assets/css/home-portal.css`. Los `<script>` sueltos de Bootstrap en `card-simple.php`, `banner-default.php` y `carousel-testimonials.php` también se eliminan.

### 5.4 Carrusel (`liga-municipal-dominicana/assets/js/carousel.js`, nuevo, vanilla, ≤ 4 KB gzip)
- `lmdCarrusel.init( root: HTMLElement ): void` para cada `[data-lmd-carrusel]`. Si falta `IntersectionObserver`, no hace nada y la vista sigue siendo una lista.
- **Atributos que añade el JS:**
  - `root`: `role="region"`, `aria-roledescription="carrusel"` y `aria-labelledby` (H2 de la sección).
  - Cada `<li>`: `role="group"`, `aria-roledescription="diapositiva"` y `aria-label="{i} de {n}"`.
  - Diapositivas fuera de vista: `inert`.
  - Pista: clase `lmd-carrusel--activo` (scroll-snap `x mandatory`).
- **Controles** insertados después de la pista, en este orden:
  1. Solo con autoplay: `<button type="button" class="lmd-carrusel__pausa">` "Pausar" / "Reanudar", nombres accesibles "Pausar el carrusel" / "Reanudar el carrusel".
  2. `<button>` "Anterior" (nombre accesible "Noticia anterior").
  3. `<span class="lmd-carrusel__posicion">` "Noticia {i} de {n}".
  4. `<button>` "Siguiente" (nombre accesible "Noticia siguiente").

  Los botones miden 44 × 44 como mínimo.
- **Sin bucle:** en la primera diapositiva, Anterior lleva `aria-disabled="true"`; en la última, Siguiente. Se usa `aria-disabled` y no `disabled` para que el foco no se pierda. Los clics se ignoran en los extremos.
- **Movimiento:** `pista.scrollTo( { left, behavior: reduced ? 'auto' : 'smooth' } )` con `reduced = matchMedia( '(prefers-reduced-motion: reduce)' ).matches`. La posición se actualiza también al deslizar (`IntersectionObserver` sobre las diapositivas, umbral 0,6).
- **Región viva:** `aria-live="polite"` sobre la posición cuando no hay rotación. **Mientras rota, `aria-live="off"`**, como recomienda el patrón de carrusel del APG.
- **Autoplay** (solo `data-autoplay="1"` y sin movimiento reducido; con `reduce` no rota ni aparece Pausa):
  - avanza cada `data-intervalo` segundos (8 s);
  - **se detiene en la última diapositiva** (sin bucle);
  - se pausa con `mouseenter` y `focusin` dentro del carrusel;
  - se detiene de forma permanente cuando la persona pulsa cualquier control;
  - Pausa es el primer control en el orden del DOM.
- CA-11 por defecto: con `carrusel_autoplay = false`, tras 30 s sin interacción la diapositiva activa sigue siendo la 1.

### 5.5 Metadatos de noticias (HU-14.4) (`inc/post-meta.php`, meta box en `inc/meta-boxes/noticia-portada.php`, nuevo)
- `register_post_meta( 'post', 'lmd_lugar', array( 'single' => true, 'type' => 'string', 'sanitize_callback' => 'lmd_sanitize_lugar', 'auth_callback' => 'lmd_meta_auth_edit_post', 'show_in_rest' => false ) )`. Lo mismo para `lmd_fuente_autor`.
- `lmd_sanitize_lugar( mixed $v ): string` hace `sanitize_text_field` y recorta a 80 caracteres (`mb_substr`). `lmd_fuente_autor` se recorta a 120.
- Meta box lateral "Datos para la portada", campos "Lugar" y "Fuente o autor":
  - texto de ayuda: "Solo aparecen en la portada las noticias con lugar indicado.";
  - nonce `lmd_noticia_portada_guardar`;
  - al guardar: `current_user_can( 'edit_post', $id )`, se ignora el autoguardado y se hace `wp_unslash`.
- En el editor de bloques, el meta box clásico se muestra en el área de metaboxes y guarda con el formulario de compatibilidad `[Seguro]`.

### 5.6 Customizer (sobre el ADR 001)
- Sección "Portada: noticias":
  - radio "Estilo del bloque de noticias": "Noticia destacada con lista" (por defecto) / "Carrusel manual";
  - descripción: "El carrusel no avanza solo; las personas lo mueven con los botones Anterior y Siguiente.";
  - `number` "Noticias en el carrusel (de 2 a 5)" y "Noticias en la lista (de 0 a 3)";
  - `dropdown-categories` "Categoría de las noticias";
  - casilla "Avanzar solo (añade un botón Pausa)";
  - ayuda "Solo aparecen noticias con lugar indicado.".
- Sección "Portada: texto y cifras": `texto_hero` (máximo 160) y 4 `select` de indicador con las opciones `lmd_indicador` publicadas. `transport => refresh` en todos.

### 5.7 `GET /lmd/v1/cifras` (`liga-municipal-dominicana/inc/rest-cifras.php`, nuevo)
- `lmd_rest_register_cifras(): void` en `rest_api_init`: `register_rest_route( 'lmd/v1', '/cifras', array( 'methods' => WP_REST_Server::READABLE, 'callback' => 'lmd_rest_get_cifras', 'permission_callback' => 'lmd_rest_permiso_lectura_publica', 'args' => array( 'destacados' => array( 'type' => 'boolean', 'default' => true ) ), 'schema' => 'lmd_rest_cifras_schema' ) )`.
- `lmd_rest_get_cifras( WP_REST_Request $r ): WP_REST_Response`:
  - con `destacados` = `true`, usa `lmd_get_indicadores_destacados()`; si no, `lmd_get_indicadores_validos( 50 )`;
  - responde `{ meta: { generado_en: ISO 8601, total }, items: [...] }` con `Cache-Control: public, max-age=300`;
  - lista vacía: 200 con `items: []`.
- `lmd_rest_cifras_schema(): array` es el esquema de §3.6 del ADR-Hibrido.

## 6. Contratos

`GET https://lmd.gob.do/wp-json/lmd/v1/cifras?destacados=true`

Request:
```json
{ "$id": "urn:lmd:schema:cifras-consulta:1.0.0", "type": "object", "additionalProperties": false,
  "properties": { "destacados": { "type": "boolean", "default": true } } }
```
Response 200: el esquema `urn:lmd:schema:cifras-respuesta:1.0.0` del ADR-Hibrido §3.6, sin cambios. Ejemplo vacío:
```json
{ "meta": { "generado_en": "2026-11-21T10:00:00-04:00", "total": 0 }, "items": [] }
```
Errores (formato de error uniforme del ADR 002): 400 `lmd_parametro_invalido` (`{ "campo": "destacados", "motivo": "Debe ser verdadero o falso." }`) y 500 `lmd_error_interno`.

**Datos:**
- Metadatos nuevos de `post`: `lmd_lugar` (string ≤ 80) y `lmd_fuente_autor` (string ≤ 120).
- Transients: `lmd_home_ids_service` y `lmd_home_ids_post` con el valor `{firma, ids}`. Sustituyen a `lmd_home_portal_services_v2`, `lmd_home_portal_news_v2` y `lmd_home_testimonial`, que se borran **por nombre** en el paso de upgrade `lmd_upgrade_v2_home_cache()`.
- Sin SQL directo.

## 7. Seguridad
- **Salidas:** `esc_html` en títulos, lugar y fuente; `esc_url` en enlaces; `wp_get_attachment_image` para imágenes (escapa por sí mismo); `lmd_time()`, `lmd_icon()` y `lmd_external_link()` devuelven HTML ya escapado.
- **Entradas:** meta boxes con nonce, capacidad y `wp_unslash`. Opciones con las reglas del ADR 001. El argumento REST `destacados` se tipa como boolean.
- **Cadena de suministro:** SRI sha384 y `crossorigin` en todo recurso de terceros; versiones inmutables (commit SHA); 0 `@latest`.
- **JS:** `carousel.js` no usa `innerHTML` con datos del servidor; crea los controles con `createElement` y `textContent`.
- **CSP futura:** el script inline del `<head>` sale por `wp_print_inline_script_tag`, así que admite nonce.

## 8. Rendimiento (CA-18)
| Presupuesto (móvil) | Diseño que lo protege |
|---|---|
| LCP ≤ 2,5 s | En móvil, el LCP es el texto del H1 y de Territorio. Poppins 400 precargada con `swap`. 0 hojas de terceros bloqueantes salvo `sdd` (fijada, HTTP/2 desde jsDelivr) |
| CLS ≤ 0,1 | `width`/`height` en todas las imágenes; `aspect-ratio: 16 / 9`; controles del carrusel en un contenedor con alto reservado (`min-block-size: 44px`); sin fuentes que cambien de métrica tras cargar, gracias a `size-adjust` en el fallback `[Probable]` |
| CSS propio ≤ 60 KB gzip | 5 hojas propias. Sin Tailwind (hoy genera las utilidades en el navegador) |
| JS propio ≤ 40 KB gzip | `home-portal.js` + `carousel.js` + `main.js`. Sin Tailwind (≈ 100 KB de JS de terceros menos `[Probable]`) |
| ≤ 1 dominio de terceros sin consentimiento | Solo `cdn.jsdelivr.net` |
| 0 llamadas a METM en el render del servidor | El directorio se hidrata en el cliente |

## 9. Plan de pruebas

| Capa | Comando | Qué verifica |
|---|---|---|
| Sintaxis | `"<LOCAL_PHP>" -l` en `inc/assets.php`, `inc/home.php`, `inc/rest-cifras.php`, `inc/post-meta.php`, `inc/meta-boxes/noticia-portada.php`, `inc/shortcodes.php`, `inc/template-tags.php`, `front-page.php` y todos los `template-parts/home/*.php` y `template-parts/components/*.php` nuevos | 0 errores |
| Estático (node), nuevo | `node liga-municipal-dominicana/tests/js/test-activos-portada.js` | CA-10: 0 `cdn.tailwindcss.com\|fonts.googleapis\|fonts.gstatic\|cdnjs.cloudflare\|flagcdn\|googleusercontent\|@latest` en padre e hijo (sin `tests/`). 0 `#BB001E\|#002D5D\|#0A2540` en `assets/css/` (sin `vendor/`). Cada handle de `lmd_pinned_assets()` con `integrity` `sha384-`. `assets/fonts/poppins/OFL.txt` y `assets/icons/LICENSE` presentes. Suma de los 4 woff2 ≤ 100 KB (`fs.statSync`). El hijo solo redefine `--lmd-*` (regex sobre `child/style.css`). `front-page.php` contiene el orden D4. `carousel.js` sin `setInterval` fuera de la rama de autoplay |
| Estático (node), existentes | Los 3 de `tests/js/` | Siguen en verde con `home-portal.js` sin Tailwind |
| Integración HTTP en lmd.local | `curl -s http://localhost:10011/ > portada.html`, revisada con `grep` | 1 `<h1`; orden de `aria-labelledby` de las secciones = D4; 0 `stamp`; 0 `98.4%`/"A+"; 0 dominios de terceros salvo `cdn.jsdelivr.net` |
| Integración en lmd.local | Customizer: cambiar `destacada` ↔ `carrusel`, publicar y recargar | CA-11 en ambos sentidos, sin desplegar código |
| Integración en lmd.local | Runner del ADR 004, `--grep=portada\|cifras` | Noticia sin `lmd_lugar` fuera de la portada; con 2 noticias y `carrusel_cantidad=5`, 2 diapositivas (sin relleno); `/cifras` sin indicadores → 200 `items: []`; `destacados=quizas` → 400 tipificado |
| Manual en navegador (lmd.local) | Teclado, 30 s sin interacción, `prefers-reduced-motion` (DevTools), JS desactivado; anchos 320, 768 y 1280 | CA-11 (sin avance, sin bucle, lista sin JS, sin animación); maquetación sin JS frente a las capturas aprobadas por QA |
| Contraste | Medición con las DevTools sobre los pares de la UX §9 | ≥ 4,5:1 y ≥ 3:1 |
| Rendimiento (CA-18) | Lighthouse de Chrome DevTools en modo móvil sobre `http://localhost:10011/` y una noticia (sin instalar nada). Lighthouse CI queda condicionado a la autorización del ADR 004 | LCP, CLS y pesos gzip (panel Red). **Se declara como medición local sin CDN ni caché de producción**; si no se ejecuta, CA-18 queda como no verificado |

## 10. Migración y reversa
- **Sin migración de datos obligatoria.**
  - Las noticias existentes **no tienen `lmd_lugar`**: tras el despliegue, Actualidad no aparece hasta que Comunicaciones cargue el lugar en las noticias recientes. Es el comportamiento deseado (sin relleno), y se avisa en la guía de despliegue (ADR 004).
  - Paso de upgrade no destructivo: `lmd_upgrade_v2_home_cache()` borra los 3 transients viejos por nombre.
- **Reversa:**
  - Volver al commit anterior. Los metadatos nuevos y `lmd_portal_options` no afectan al código anterior.
  - Los archivos eliminados se recuperan del historial de git.
  - Los hashes SRI no requieren reversa.

## 11. Tareas de implementación

| # | Tarea | Rol | HU | Sprint |
|---|---|---|---|---|
| 1 | Descargar y vendorizar Poppins (latin), Bootstrap 5.2.1 CSS/JS y el sprite de iconos con verificación de licencia; crear `tokens.css` y `base.css` | frontend-dev | HU-13.1 | S4 |
| 2 | Reescribir `inc/assets.php` (handles, sin `get_stylesheet_uri`, preload, script inline del `<head>`, editor sin CDN) y `lmd_icon()` | backend-dev | HU-13.1 | S4 |
| 3 | Fijar `ssd-lib`, `official-header` y d3 con SRI en `lmd_pinned_assets()`; eliminar los `<script>` sueltos de Bootstrap | backend-dev | HU-13.3 | S5 |
| 4 | Reescribir `components.css` (sin `@import`) absorbiendo `header.css`, `footer.css`, `layout.css` y `main.css`; retirar el selector de idioma (`flagcdn`) | frontend-dev | HU-13.2 | S5 |
| 5 | Retirar Tailwind: reescribir las piezas de portada con clases `lmd-` en `home.css`; mejora progresiva `lmd-js` | frontend-dev | HU-13.2 | S5 |
| 6 | `inc/home.php`: `lmd_home_sections`, `lmd_home_get_ids`, noticias, servicios, rendición y configuración de Actualidad; limpieza de transients viejos | backend-dev | HU-14.1, HU-14.2 | S6 |
| 7 | `front-page.php` D4, `hero.php` y las 5 secciones con sus estados vacíos | frontend-dev | HU-14.1 | S6 |
| 8 | Vistas destacada y carrusel, `tarjeta-noticia.php`, `carousel.js` (manual, autoplay opcional con Pausa) | frontend-dev | HU-14.2 | S6 |
| 9 | Metadatos `lmd_lugar` y `lmd_fuente_autor` con meta box | backend-dev | HU-14.4 | S6 |
| 10 | Controles del Customizer de §5.6 | backend-dev | HU-14.2 | S6 |
| 11 | `section-dato.php`, `tarjeta-dato.php` y `GET /cifras` | backend-dev (REST, datos) + frontend-dev (tarjeta) | HU-14.3 | S8 |
| 12 | `test-activos-portada.js`, casos del runner, regresión visual a 3 anchos | qa-engineer | HU-13.x, HU-14.x | S5 a S6 |
| 13 | Medición de rendimiento local e informe (CA-18) | qa-engineer | HU-18.4 | S8 |
| 14 | README: decisiones visuales de la UX §12 y versión | qa-engineer | — | S6 |

Orden: 1 → 2 → 3 → 4 → 5 (la regresión visual va antes de tocar la portada, por R5) → 6 → 7 → 8 → 9 → 10 → 11.

## 12. Riesgos y consecuencias
| Riesgo o consecuencia | Certeza | Mitigación |
|---|---|---|
| (+) ≤ 1 dominio de terceros, 0 render bloqueante de Tailwind, portada legible sin JS y estilo de noticias sin código | `[Probable]` | — |
| Romper el aspecto al retirar Tailwind (R5) | `[Probable]` | HU-13.x antes de HU-14.x; capturas a 320, 768 y 1280 aprobadas por QA |
| Fijar `official-header` impide recibir correcciones de la OGTIC (R4) | `[Probable]` | Revisión trimestral a cargo de TIC, con la fecha del hash en el docblock |
| Licencia de Remix Icon incompatible (R9) | `[Especulando]` | Verificar `LICENSE`; alternativa Tabler (MIT) |
| Actualidad vacía tras el despliegue por falta de `lmd_lugar` | `[Seguro]` | Guía de despliegue; Comunicaciones carga el lugar antes de HU-T9; filtro `lmd_home_requiere_lugar` |
| Remix Icon como fuente sigue cargándose hasta el ADR de cabecera | `[Seguro]` | Mismo dominio (jsDelivr), así que no rompe CA-10; `lmd_dequeue_legacy_assets()` lo retira |
| S6 sin holgura (RS-5) | `[Probable]` | HU-14.3 ya está en S8; HU-14.4 pasa a S7 si S5 se retrasa |
| `wp-accessibility` (instalado en lmd.local) inyecta su propia barra y estilos | `[Seguro]` en local | Desactivarlo en lmd.local para medir CA-18; la decisión de fondo es del ADR de barra de herramientas |

## 13. Criterios de aceptación trazados
| CA | Diseño | Prueba |
|---|---|---|
| CA-10 | §5.1, §5.2, inventario de §1 | `test-activos-portada.js` + red en lmd.local |
| CA-11 | §5.3, §5.4, §5.6 | Customizer y navegador en lmd.local |
| CA-18 | §8 | Lighthouse local (o declarado como no verificado) |
| HU-14.1 | §5.3 | `curl` + `grep` en lmd.local |
| HU-14.3 | §5.3 (Dato), §5.7 | Runner + `curl /cifras` |
| HU-14.4 | §5.3, §5.5 | Runner (noticia sin lugar fuera de la portada) |

## Enmiendas
### Enmienda 2026-11-23 - paleta original de la portada (§5.1 y CA-10)
Por decisión de la CEO de restaurar el diseño "Stitch" de la portada (rango 7460d82..82ac2bd; ver [[Decision - Restaurar diseno original portada 2026-11-23]] y [[Fix - restaurar-diseno-original-portada]]), la regla de §5.1 ("los colores retirados en D2 no aparecen en ningún CSS propio") y su verificación en CA-10 se modifican así:
- `#BB001E` y `#002D5D` se permiten exclusivamente como propiedades `--lmd-orig-*` declaradas en `assets/css/tokens.css`; también se permiten allí los colores de icono `#0284c7`, `#059669` y el ajustado `#d07005` (el original `#d97706` daba 2,86:1).
- Ningún otro CSS propio puede contener esos valores: se consumen por `var(--lmd-orig-*)`. `#0A2540` sigue retirado y no puede aparecer en ningún CSS.
- En alto contraste (A2 7.01.v) los `--lmd-orig-*` se redefinen en `tokens.css` y prevalecen los tokens de accesibilidad.
- Verificación (CA-10): `test-activos-portada.js` y `test-sin-terceros.js` comprueban "0 `#0A2540` y `#BB001E`/`#002D5D` solo en `tokens.css`"; `test-alto-contraste.js` comprueba que la paleta cede ante el alto contraste.
El resto del ADR (tokens `--lmd-*` de la Dirección de Arte, 0 Tailwind y 0 terceros salvo `cdn.jsdelivr.net` con SRI) no cambia. Enmienda autorizada por la CEO; registrada por el frontend-dev.
