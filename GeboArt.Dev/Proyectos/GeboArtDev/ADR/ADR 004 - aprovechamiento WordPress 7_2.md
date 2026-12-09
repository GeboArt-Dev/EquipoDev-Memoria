---
tipo: adr
proyecto: GeboArtDev
numero: 004
estado: APROBADO
fecha: 2026-12-09
fecha_aprobacion: 2026-12-09
revision: 3 (aprobado con la enmienda "Utilizaremos otros métodos internos. No quiero depender de Yoast.")
autor: architect
complementa: [ADR 002, ADR 003]
version_tema: 1.2.0
tags: [GeboArtDev, adr]
---

# ADR 004 - Aprovechamiento de WordPress 7.2 en el tema `geboartdev` (versión 1.2.0)

Proyecto: [[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev]]
Insumos: [[ADR 002 - tema WordPress FDE]] (arquitectura vigente) · [[ADR 003 - rediseno visual tema FDE]] (1.1.0 y su Enmienda 1) · [[QA - rediseno visual tema FDE]] (revisión 3 APROBADO) · [[Decision - rediseno visual tema 2026-12-08]] (enmiendas 16 y 17) · `Aprendizajes/Hipotesis-Validadas.md` (HV-FE-001) · encargo del dueño del 2026-12-09, sus respuestas a P1-P4 y su aprobación con enmienda (§10.3)

**Estado: APROBADO el 2026-12-09** con la enmienda del dueño: "Utilizaremos otros métodos internos. No quiero depender de Yoast." (enmienda 17 de la nota de decisiones).

**Diagnóstico.** [Seguro] Casi todo lo nuevo de WordPress 7.0, 7.1 y 7.2 para temas de bloques **no sustituye bien** lo que ya tiene `geboartdev`:

- El bloque de iconos del núcleo no admite iconos de trazo como los de Lucide [Probable].
- El acordeón y el overlay de navegación dependen de la Interactivity API.
- Los estilos responsive del núcleo tienen 2 puntos de corte y el tema usa 4.

Lo que sí aporta valor en 1.2.0:

1. **Control de tokens:** se bloquean la sombra de texto y las herramientas de diseño nuevas de 7.2.
2. **Estados de campos de texto en `theme.json`** (7.2).
3. **Carga especulativa** `prefetch` + `moderate`.
4. **Migas visibles con el bloque nativo `core/breadcrumbs`** (7.0). El tema genera el **`BreadcrumbList` JSON-LD** con la misma lista de elementos, sin depender de Yoast. Mientras Yoast esté activo, se quita su pieza de migas del grafo.
5. **Mínimo 7.2.**
6. **Piloto condicionado** de bloques registrados solo en PHP.

El tema pasa a **1.2.0** (versión menor). Las View Transitions van en un ADR aparte.

Convenciones de rutas (iguales que en ADR 002 y 003): `<repo>`, `<tema>` = `<repo>/wp-content/themes/geboartdev/`, `<tools>` = `<repo>/tools/theme/`, `<gen>` = `<tools>/gen/` (generador de patrones) y `<vault>`.

---

## 0. Pre-flight, grounding y hallazgos

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001**: primitivas nativas Baseline antes que JS (LCP < 2,5 s e INP < 150 ms).
- [Grounding Memoria]: Se descarta la alternativa **`core/accordion` (Interactivity API)** debido al aprendizaje histórico HV-FE-001 registrado el 2026-11-18 (la primitiva nativa `<details>` funciona sin JS). Ninguna fuente de 7.0-7.2 indica que el acordeón del núcleo funcione ya sin JS (§1.3).
- [Grounding Memoria]: Se descarta la alternativa **overlay de navegación del núcleo (`core/navigation`)** por HV-FE-001 (2026-11-18). El menú móvil ya usa `<dialog>` nativo, y ADR 003 §7 exige 0 módulos de la Interactivity API.
- [Seguro] El repositorio no tiene `CLAUDE.md` de proyecto con stack declarado. El stack lo fijan ADR 002 y 003: block theme sin build, PHP ≥ 8.2.35, Node ≥ 20 para las herramientas y sin CDN.
- [Seguro] Este rol no tiene terminal en esta sesión. No se ejecutó Playground ni se midieron tamaños. Lo que depende del comportamiento real de 7.2 queda en **T0-7.2** (§8), con criterio de salida.
- [Seguro] La consulta al grafo (`graph_query_related`) no está disponible en esta sesión. La memoria se consultó con el índice [[Proyectos/GeboArtDev/GeboArtDev]], los ADR 002 y 003 y la nota de decisiones.

### 0.1 Hallazgos en el código (solo lectura)

| # | Hallazgo | Evidencia | Certeza |
|---|---|---|---|
| H1 | `style.css` declara `Version: 1.1.0`, `Requires at least: 6.9`, `Tested up to: 7.1` y `Requires PHP: 8.2.35` | `<tema>/style.css` | [Seguro] |
| H2 | `theme.json`: `"version": 3`, `$schema` = `https://schemas.wp.org/trunk/theme.json`, `appearanceTools: false`, `border.*: false`, `shadow.defaultPresets: false`, `color.custom: false` y `typography.customFontSize: false`. No hay nada de `textShadow` ni de `elements.textInput` | `<tema>/theme.json`, líneas 1-5, 82-85 y 347-359 | [Seguro] |
| H3 | 5 bloques dinámicos (`menu`, `selector-modo`, `logo`, `proyectos-filtro` e `icono`), cada uno con `editor.js` y `editor.asset.php`. `logo` solo tiene 2 atributos `enum` | `<tema>/blocks/*/block.json`; `inc/setup.php`, líneas 108-127 | [Seguro] |
| H4 | `geboartdev/icono` usa `<svg><use href="sprite.svg#i-…">` con trazo de 1,5 px; aparece **47 veces** en 12 archivos | `blocks/icono/render.php`; Grep | [Seguro] |
| H5 | `inc/render.php` añade atributos ARIA y cambia `div` por `nav` en `is-style-indice`. Es idempotente: no sobrescribe un atributo que ya existe | `inc/render.php`, líneas 58-101 | [Seguro] |
| H6 | La cabecera usa `geboartdev/menu` (`wp_nav_menu()`, por `[gtranslate]`) y `<dialog>` | `parts/header.html` | [Seguro] |
| H7 | **Las migas solo están en `single.html`** y usan `yoast-seo/breadcrumbs`. Es la única dependencia de Yoast en el marcado del tema | `templates/single.html`, línea 5; Grep `yoast` en `<tema>` | [Seguro] |
| H8 | `base.css` estiliza `.wp-block-search__input` y el `:focus-visible` global. No hay reglas de `::placeholder` ni de validez | `assets/css/base.css`, líneas 30 y 268 | [Seguro] |
| H9 | Playground usa `wp: process.env.GAD_WP \|\| 'latest'` y PHP 8.2; `@wp-playground/cli` 3.1.67 | `<tools>/scripts/playground.mjs` | [Seguro] |
| H10 | `theme.json` registra `header`, `footer` y `post-meta`, sin área `navigation-overlay` | `theme.json`, líneas 736-752 | [Seguro] |
| H11 | Producción usa **WordPress 7.2**. El tema activo es Hello Elementor y `geboartdev` está subido inactivo | Encargo; ADR 003 H5 | [Seguro] el feed. [Probable] que siga inactivo hasta G2 |

---

## 1. Novedades verificadas (7.0, 7.1 y 7.2)

Criterios de certeza: **[Seguro]** = nota de desarrollo de make.wordpress.org/core, referencia de developer.wordpress.org, código del núcleo, Trac o documentación oficial del proveedor. **[Probable]** = fuente secundaria que cita la oficial. **No confirmado** = solo blogs de terceros. Nada no confirmado entra en un contrato sin pasar antes por T0-7.2.

### 1.1 WordPress 7.2 (Field Guide, 2026-11-20)

| Novedad | Qué es | Fuente | Certeza |
|---|---|---|---|
| **Sombra de texto (`textShadow`)** | Activada por defecto en Párrafo y Encabezado, con los presets "Light" y "Strong". Ajustes: `settings.typography.textShadow`, `textShadowPresets` y `defaultTextShadowPresets` | [Dev note text shadow](https://make.wordpress.org/core/2026/11/11/new-block-support-in-wordpress-7-2-text-shadow/) · [Trac #65869](https://core.trac.wordpress.org/ticket/65869) | [Seguro] la función y los ajustes. [Probable] que `textShadow: false` oculte el control |
| **Herramientas de diseño ampliadas** (unos 88 bloques) | Fondo, sombra, borde, dimensiones mínimas y colores de enlace, encabezado y botón | [Roster 7.2](https://make.wordpress.org/core/2026/12/07/roster-of-design-tools-per-block-wordpress-7-2/) · [Field Guide 7.2](https://make.wordpress.org/core/2026/11/20/wordpress-7-2-field-guide/) | [Seguro] la ampliación. **No confirmado** el detalle por bloque |
| **Estados de campos de texto en `theme.json`** | `:required`, `:user-valid`, `:user-invalid`, `:focus`, `:focus-visible` y `::placeholder` | [What's new for developers, noviembre 2026](https://developer.wordpress.org/news/2026/11/whats-new-for-developers-november-2026/) | [Seguro] los estados. [Probable] el nombre `textInput` |
| **`has-link-color` en Accordion, Tabs y Post Template** | Hay que revisar la especificidad del CSS propio | Kinsta (resumen del Field Guide) | [Probable] |
| CSS adicional en los bloques que renderiza su padre | Reglas antes ignoradas pueden aplicarse | [Miscellaneous Editor Changes 7.2](https://make.wordpress.org/core/2026/11/18/miscellaneous-editor-changes-in-wordpress-7-2/) | [Seguro]. Impacto nulo |
| Iconos en el menú y la barra de administración; Core abilities; Secrets API | API de administración, servidor e IA | [SVG icons admin](https://make.wordpress.org/core/2026/11/05/svg-icons-in-the-admin-bar-and-menu-in-wordpress-7-2/) · [Core abilities](https://make.wordpress.org/core/2026/11/24/core-abilities-for-content-users-and-settings-in-wordpress-7-2/) · [Secrets API](https://make.wordpress.org/core/2026/11/11/the-secrets-api-in-wordpress-7-2/) | [Seguro]. Fuera de alcance |
| View Transitions en el núcleo | — | [wpmet](https://wpmet.com/wordpress-7-2/) | **No confirmado**. Va en un ADR aparte (P4) |
| "Global Styles ignora tipos inesperados"; retirada de `load-scripts.php` | — | Terceros; [ahosting](https://www.ahosting.net/blog/wordpress-7-2-hosting-what-changes/) | **No confirmado** |

### 1.2 WordPress 7.1 (Field Guide, 2026-08-05)

| Novedad | Fuente | Certeza | Relevancia |
|---|---|---|---|
| **API de iconos SVG** (`wp_register_icon_collection()`, `wp_register_icon()`, `wp_get_icon()`) | [Dev note iconos 7.1](https://make.wordpress.org/core/2026/07/24/registering-and-rendering-svg-icons-in-wordpress-7-1/) · [Hands-on](https://developer.wordpress.org/news/2026/08/hands-on-with-the-wordpress-7-1-icon-registration-api/) · [wp_register_icon()](https://developer.wordpress.org/reference/functions/wp_register_icon/) | [Seguro] las funciones. [Probable] solo admite `svg`, `path` y `polygon` y elimina `stroke` | C1 |
| **Estilos responsive** `@mobile`/`@tablet` | [Dev note responsive 7.1](https://make.wordpress.org/core/2026/08/05/responsive-block-styles-and-configurable-viewports-in-wordpress-7-1/) | [Seguro] | C9 |

### 1.3 WordPress 7.0 (Field Guide, 2026-05-14)

| Novedad | Fuente | Certeza | Relevancia |
|---|---|---|---|
| **`core/icon`** | [register_block_core_icon()](https://developer.wordpress.org/reference/functions/register_block_core_icon/) | [Seguro] | C1 |
| **`core/breadcrumbs`** (desde **7.0.0**). Bloque dinámico (`render_block_core_breadcrumbs()`) con 2 filtros: `block_core_breadcrumbs_items` y `block_core_breadcrumbs_post_type_settings`. Por defecto: separador "/", Inicio, la página actual al final y nada en la portada. Pinta un `nav` con la etiqueta traducible "Breadcrumbs" y `aria-current="page"` en el último elemento | [Dev note Breadcrumb block filters](https://make.wordpress.org/core/2026/03/04/breadcrumb-block-filters/) · [register_block_core_breadcrumbs()](https://developer.wordpress.org/reference/functions/register_block_core_breadcrumbs/) · [render_block_core_breadcrumbs()](https://developer.wordpress.org/reference/functions/render_block_core_breadcrumbs/) · [breadcrumbs.php](https://github.com/WordPress/WordPress/blob/master/wp-includes/blocks/breadcrumbs.php) | [Seguro] el nombre, la versión y los 2 filtros. [Probable] el marcado (T0-7.2-h) | **C7** |
| **¿`core/breadcrumbs` emite schema?** | [sisudigital](https://sisudigital.fi/website-breadcrumbs/) · [hm-schema-block PR #20](https://github.com/humanmade/hm-schema-block/pull/20) (un plugin añade `BreadcrumbList` al bloque del núcleo) | [Probable] **no emite**. T0-7.2-h lo comprueba | C7 |
| Overlays de navegación (requieren `core/navigation`) | [Dev note overlays](https://make.wordpress.org/core/2026/03/04/customisable-navigation-overlays-in-wordpress-7-0/) · [Trac #64334](https://core.trac.wordpress.org/ticket/64334) | [Seguro] | C8 |
| Visibilidad por viewport (el bloque oculto sigue en el DOM) | [Dev note Block Visibility](https://make.wordpress.org/core/2026/03/15/block-visibility-in-wordpress-7-0/) | [Seguro] | C10 |
| CSS por instancia de bloque | [Dev note Custom CSS 7.0](https://make.wordpress.org/core/2026/03/15/custom-css-for-individual-block-instances-in-wordpress-7-0/) | [Seguro] | C6 |
| Pseudoclases de bloque en `theme.json` (solo `core/button` al principio) | [Dev note pseudoclases](https://make.wordpress.org/core/2026/03/09/pseudo-element-support-for-blocks-and-their-variations-in-theme-json/) · [Trac #64263](https://core.trac.wordpress.org/ticket/64263) | [Seguro] | C11 |
| Registro de bloques solo en PHP (`autoRegister`) | [Field Guide 7.0](https://make.wordpress.org/core/2026/05/14/wordpress-7-0-field-guide/) · [Ryan Welcher](https://ryanwelcher.com/2026/03/04/php-only-block-registration-in-wordpress-7-0/) | [Seguro] que existe. [Probable] la clave. [Especulando] qué controles genera | C5 |
| El acordeón sigue dependiendo de la Interactivity API | [Gutenberg #73443](https://github.com/wordpress/gutenberg/issues/73443) | [Seguro] | C2 |

### 1.4 Yoast SEO: cómo neutralizar su `BreadcrumbList` mientras siga activo

| Hecho | Fuente | Certeza |
|---|---|---|
| Yoast incluye la pieza de migas en su grafo **en todas las páginas**, aunque el tema no muestre sus migas (desde 15.8) | [Yoast #17006](https://github.com/Yoast/wordpress-seo/issues/17006) · [soporte 1](https://wordpress.org/support/topic/breadcrumblist-still-appears-evem-if-i-unmark-the-option/) · [soporte 2](https://wordpress.org/support/topic/removing-breadcrumb-schema-with-yoast-seo/) | [Probable] alto |
| **`wpseo_schema_graph_pieces`**: filtro documentado de la Schema API para **quitar piezas del grafo**. La de migas se identifica por ser instancia del generador `Breadcrumb` | [Yoast Schema API](https://developer.yoast.com/features/schema/api) · [Pieza Breadcrumb](https://developer.yoast.com/features/schema/pieces/breadcrumb/) | [Seguro] el filtro. [Probable] el nombre completo de la clase (`Yoast\WP\SEO\Generators\Schema\Breadcrumb`), que se confirma en T0-7.2-h |
| **`wpseo_schema_webpage`**: filtro documentado de los datos de `WebPage`. Permite quitar la clave `breadcrumb` (la referencia que queda al quitar la pieza) | [Yoast Schema API](https://developer.yoast.com/features/schema/api) | [Seguro] |
| `wpseo_schema_needs_breadcrumb` (devolver `false`) | Fragmento comunitario ([savvy](https://savvy.co.il/en/snippets/remove-yoast-breadcrumbs-schema/)) | **No confirmado** en la documentación oficial. **No se usa** salvo que T0-7.2-h lo encuentre en el código instalado; aun así, solo como refuerzo |
| La retirada de piezas falla si el `add_filter` se registra dentro de una condición tardía; funciona registrado a nivel de archivo, pero entonces `$post` aún no existe | [Yoast #16711](https://github.com/Yoast/wordpress-seo/issues/16711) | [Probable]. El filtro del tema se registra sin condición y decide dentro de la función (§6.5) |

### 1.5 Anteriores a 7.0 que conviene fijar

| Novedad | Fuente | Certeza |
|---|---|---|
| Carga especulativa (desde 6.8) y su filtro `wp_speculation_rules_configuration` | [Dev note 6.8](https://make.wordpress.org/core/2025/03/06/speculative-loading-in-6-8/) · [Hook](https://developer.wordpress.org/reference/hooks/wp_speculation_rules_configuration/) · [Trac #64066](https://core.trac.wordpress.org/ticket/64066) | [Seguro] |
| `theme.json` v3 sigue vigente | [Referencia v3](https://developer.wordpress.org/block-editor/reference-guides/theme-json-reference/theme-json-living/) | [Seguro] |

---

## 2. Contexto

El encargo es técnico y viene del dueño, sin spec de Product Owner. Historias afectadas de [[Spec - tema WordPress FDE]]:

- **H-02**: tokens únicos.
- **H-03**: el dueño edita sin código.
- Migas del blog (ADR 002 §2.6.4).
- **H-09**: AA en los 3 modos.
- **H-11**: JS ≤ 7 KB y CSS ≤ 26 KB gzip, sin CDN.

En SEO, el criterio de ADR 002 §2.7 ("exactamente 1 de cada salida SEO") se aplica al `BreadcrumbList`. A partir de la enmienda 17, el emisor es el tema y no Yoast.

No cambian:

- la arquitectura de ADR 002;
- el catálogo y los presupuestos de ADR 003;
- las compuertas G1-G4 y la vuelta atrás;
- los 3 modos;
- `core/details`, el bloque `icono` y el sprite.

---

## 3. Tabla de candidatos

Esfuerzo: S ≤ 0,5 día, M de 1 a 2 días y L más de 2 días.

| # | Candidato | Qué cambia | Beneficio | Riesgo | Esfuerzo | Veredicto |
|---|---|---|---|---|---|---|
| C1 | `core/icon` + colección propia | Migrar 47 usos | Un bloque propio menos | Alto: [Probable] se pierde el trazo y la caché del sprite | L | **Descartado en 1.2.0** (T0-7.2-a confirma) |
| C2 | `core/accordion` | — | — | Sin JS no funciona; Interactivity API | M | **Descartado** |
| **C3** | Bloquear la sombra de texto | `textShadow: false`, `defaultTextShadowPresets: false` | Protege H-02 y el contraste | Bajo | S | **Dentro** |
| **C4** | Estados de campos de texto en `theme.json` | `styles.elements.<campo>` solo con tokens; se retira la regla de `base.css` | Editor y front iguales, sin JS | Medio-bajo | S | **Dentro** |
| **C5** | Bloques solo en PHP (`logo`, `selector-modo`) | `autoRegister` | Menos JS de editor | Medio | M | **Piloto condicionado** |
| **C6** | `drift-check` v2 | Solo lectura | Detecta deriva | Bajo | S | **Dentro** |
| **C7** | **Migas: `core/breadcrumbs` (visible) + `BreadcrumbList` JSON-LD del tema** (decisiones del dueño P3 y enmienda 17) | Bloque en `single.html`, `archive.html` y `page-legal.html`; `breadcrumbs.css`; nombre accesible en español; módulo nuevo **`inc/migas.php`**: captura la lista final de `block_core_breadcrumbs_items` y emite el JSON-LD con esa misma lista; si Yoast está activo, quita su pieza de migas y la referencia `breadcrumb` de `WebPage` (§4.4 y §6.5) | Ruta visible y JSON-LD **idénticos por construcción**; 0 dependencia de Yoast; 1 solo `BreadcrumbList` con Yoast o sin él | Medio: formato de los elementos del filtro del núcleo (T0-7.2-h); cambios futuros de clases de Yoast o del núcleo (R11, R12) | M | **Dentro** |
| C8 | Overlay de `core/navigation` | — | — | Interactivity API; `[gtranslate]` | L | **Descartado** |
| C9 | Estilos responsive del núcleo | — | — | 2 puntos de corte frente a 4 | L | **Fuera** |
| **C10** | Visibilidad por viewport (solo control) | Avisos en `drift-check` y QA | — | Bajo | S | **Dentro** |
| C11 | Pseudoclases de botón en `theme.json` | — | — | Cascada y foco contextual | M | **Fuera** |
| **C12** | Carga especulativa `prefetch` + `moderate` (P2) | `inc/rendimiento.php` | Navegación más rápida, 0 JS | Bajo-medio | S | **Dentro** |
| **C13** | `has-link-color` en Post Template | Pruebas y, si hace falta, `query.css` | Colores estables | Bajo | S | **Dentro** |
| **C14** | `$schema` 7.2 y validación | `theme.json` + fixture | Detecta claves ignoradas | Bajo | S | **Dentro** |
| **C15** | Auditoría de herramientas 7.2 (incluye `core/breadcrumbs`) | Bloqueos explícitos | Mantiene H-02 | Bajo | S | **Dentro** |
| C16 | `inc/render.php` → atributos nativos | Solo comprobación | — | [Especulando] | S | **Se mantiene**; se amplía para las migas |
| C17 | View Transitions | — | — | No es de 7.2 | — | **Fuera** (P4, ADR aparte) |

---

## 4. Decisión

### 4.1 Alcance de 1.2.0

**Dentro, en este orden:** C14 → C3 → C15 → C4 → C13 → **C7** → C12 → C6 + C10 → C5 (si pasa T0-7.2-c).
**Fuera:** C1, C2, C8, C9, C11, C16 y C17.

### 4.2 `Requires at least: 7.2` (P1, aprobado)

`Requires at least: 7.2` y `Tested up to: 7.2`. `Requires PHP: 8.2.35` no cambia. El PHP nuevo que use funciones de 7.x se protege con `function_exists()`.

Esta decisión revoca:

- el punto 4 de [[Decision - rediseno visual tema 2026-12-08]] (enmienda 16);
- ADR 003 §2.1, punto 1.

| Opción | A favor | En contra |
|---|---|---|
| **A. 7.2** (elegida) | Producción ya usa 7.2; matriz de pruebas de una sola versión; sin ramas por versión | [Seguro] WordPress no activa el tema en un núcleo anterior; se pierde la verificación en 6.9 y 7.1 |
| B. 6.9 con detección de capacidades | Compatibilidad | 3 versiones que probar; las claves nuevas se ignoran sin aviso |
| C. 7.0 o 7.1 | Intermedia | Mismo coste que B |

### 4.3 Carga especulativa `prefetch` + `moderate` (P2, aprobado)

Contrato en §6.2. `prerender` está prohibido.

### 4.4 Migas: bloque nativo y `BreadcrumbList` del tema (P3 + enmienda 17, aprobado)

**Principio (enmienda 17):** el tema no depende de Yoast. El SEO estructural se resuelve con métodos internos. Ninguna función del tema requiere Yoast. Si Yoast está activo, el tema solo lo neutraliza donde habría duplicado.

| Capa | Quién la produce | Regla |
|---|---|---|
| Ruta **visible** | `core/breadcrumbs` | Única. 0 apariciones de `yoast-seo/breadcrumbs` en el tema |
| **Lista de elementos** (fuente única) | La que entrega `block_core_breadcrumbs_items` **después de todos los filtros**. El tema la lee en ese mismo filtro con prioridad `PHP_INT_MAX`, la guarda en memoria para la petición y la devuelve **sin modificarla** | El JSON-LD solo se construye a partir de esa lista capturada, así que la ruta visible y el JSON-LD coinciden siempre |
| **`BreadcrumbList` JSON-LD** | El tema (`inc/migas.php`), en `wp_footer` | Se emite **solo si el bloque se renderizó** en la petición y la lista tiene 2 o más elementos. En la portada y en las páginas sin migas no se emite nada |
| **Yoast activo** | `inc/migas.php`, rama condicionada a `defined('WPSEO_VERSION')` | `wpseo_schema_graph_pieces` quita la pieza `Breadcrumb`. `wpseo_schema_webpage` quita la clave `breadcrumb` de `WebPage`. Los dos filtros se registran a nivel de archivo, sin condición previa (Yoast #16711), y la función decide dentro. No se usa `wpseo_schema_needs_breadcrumb` mientras no esté confirmado (§1.4) |
| **Yoast ausente** | — | Ninguna rama de Yoast se ejecuta; el resultado es el mismo (1 `BreadcrumbList` del tema) |

- [Probable] El JSON-LD se emite en `wp_footer` porque en un block theme la plantilla se renderiza antes de cerrar la página, y `wp_footer` corre **siempre después** del render del bloque. Así la lista capturada ya existe. El JSON-LD dentro de `<body>` es válido para los buscadores.
- El tema **no** añade su `BreadcrumbList` al grafo de Yoast ni lo enlaza con `WebPage`. Es un nodo independiente con `@id` propio. Cuando se retire Yoast (§10.4), el grafo `WebPage` del tema podrá referenciarlo.
- **Si T0-7.2-h detecta que `core/breadcrumbs` ya emite schema**, F36 lo elimina del HTML del bloque y el emisor sigue siendo el tema.
- Se retira el ajuste de "categoría principal de Yoast" de la revisión 2. La taxonomía de las entradas es `category` (filtro del núcleo), sin lógica de Yoast.

**Plantillas:**

| Plantilla | Ubicación | Motivo |
|---|---|---|
| `single.html` | Sustituye a `yoast-seo/breadcrumbs` (antes del H1) | Entradas (Inicio / Blog / Categoría / Entrada) |
| `archive.html` | Antes de `core/query-title` | Categorías, etiquetas, autor y fecha |
| `page-legal.html` | Antes del H1 | ADR 002 §2.7 |
| No van en la portada, `page*.html` de marketing, `home.html`, `search.html` ni `404.html` | — | Las páginas de primer nivel no ganan nada con migas, y ahorran altura y una parada de Tab |

---

## 5. Decisión de stack visual y UI

| Eje | Decisión | Justificación |
|---|---|---|
| **Librería de componentes UI** | Ninguna. Bloques del núcleo (incluido `core/breadcrumbs`), catálogo `is-style-*` y 5 bloques propios | Tokens solo en `theme.json` |
| **Primitivas Baseline (HV-FE-001)** | `<details>`, `<dialog>`, radios, `scroll-snap`, `subgrid` y `:has()`; nuevos: `:user-invalid`, `:focus-visible` y `::placeholder` (C4), Speculation Rules (C12) y migas como `nav` renderizado en el servidor (C7). Se rechazan `core/accordion` y el overlay de `core/navigation` | 0 JS nuevo |
| **Iconografía vectorial** | Lucide con el sprite y `geboartdev/icono`, sin cambios. El separador de las migas es texto | — |
| **Visualización de datos** | Ninguna | — |
| **Layout shell** | Sin cambios. Las migas van dentro de `main` en 3 plantillas | Sitio de marketing |
| **Autorización de dependencias** | **Tema:** 0 paquetes, 0 plugins y 0 CDN. **Ninguna dependencia de Yoast.** **Desarrollo:** actualizar `@wp-playground/cli` solo si la 3.1.67 no arranca 7.2; esquema de 7.2 como fixture; una blueprint **adicional** con Yoast SEO (de wordpress.org, solo en pruebas) para verificar que no hay duplicado. Coste: $0 | Aprobado (G0-004) |

---

## 6. Contratos

JSON Schema draft-07. No hay endpoints REST nuevos.

### 6.1 Cambios en `theme.json`

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/theme-json-1.2.0-delta.v1",
  "type": "object",
  "required": ["$schema", "version", "settings"],
  "properties": {
    "$schema": { "enum": ["https://schemas.wp.org/wp/7.2/theme.json", "https://schemas.wp.org/trunk/theme.json"] },
    "version": { "const": 3 },
    "settings": {
      "type": "object",
      "properties": {
        "typography": {
          "type": "object",
          "required": ["textShadow", "defaultTextShadowPresets"],
          "properties": {
            "textShadow": { "const": false },
            "defaultTextShadowPresets": { "const": false },
            "textShadowPresets": { "type": "array", "maxItems": 0 }
          }
        }
      }
    },
    "styles": {
      "type": "object",
      "properties": {
        "elements": {
          "type": "object",
          "description": "Clave del elemento de campo de texto según el esquema de 7.2 (T0-7.2-b). Solo var() de tokens.",
          "additionalProperties": {
            "type": "object",
            "propertyNames": { "pattern": "^(color|border|typography|spacing|outline|:focus-visible|:focus|::placeholder|:user-invalid|:user-valid|:required)$" }
          }
        }
      }
    }
  }
}
```

- Los bloqueos de C15 salen de T0-7.2-g y se añaden como enmienda antes de F31.
- `no-hardcoded.test` se aplica a todos los valores nuevos.

### 6.2 Carga especulativa (`inc/rendimiento.php`; responsable: backend-dev)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/speculation-config.v1",
  "type": "object",
  "additionalProperties": false,
  "required": ["mode", "eagerness"],
  "properties": {
    "mode": { "const": "prefetch" },
    "eagerness": { "const": "moderate" }
  }
}
```

- `prerender` prohibido.
- Exclusiones con `wp_speculation_rules_href_exclude_paths` [Probable, T0-7.2-d]: `/*\\?s=*`, `/*\\?tipo=*` y `/wp-*`.
- Guardas con `function_exists`.

### 6.3 `drift-check.mjs` v2 (responsable: backend-dev)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/drift-item.v2",
  "type": "object",
  "required": ["tipo", "id", "motivo"],
  "additionalProperties": false,
  "properties": {
    "tipo": { "enum": ["page", "wp_template", "wp_template_part", "wp_global_styles", "wp_block", "gad_proyecto"] },
    "id": { "type": "integer" },
    "slug": { "type": "string" },
    "motivo": { "enum": ["personalizado", "css-por-bloque", "sombra-texto", "valor-literal", "encabezado-oculto-por-viewport", "migas-yoast-restantes"] },
    "bloque": { "type": "string" },
    "extracto": { "type": "string", "maxLength": 200 }
  }
}
```

- Solo lectura. Mismas garantías que `lib.mjs`: User-Agent `gad-theme-ops/1.0`, `redact()` y parada en el primer 401.
- Códigos de salida: 0, sin hallazgos; 2, con hallazgos; 1, error.
- `migas-yoast-restantes`: plantillas de la base de datos que aún tengan `yoast-seo/breadcrumbs`. Se resuelve con "Restablecer", con el OK del dueño.
- No escanea las 2.712 entradas.

### 6.4 Piloto de bloques solo en PHP (C5)

- Se aplica a `logo` y `selector-modo`: sin `editorScript`, con `supports.autoRegister: true` [Probable] y los mismos atributos.
- Pasa a 1.2.0 solo si T0-7.2-c cumple los 5 criterios:
  1. Aparece en el insertador con el título en español.
  2. Cada `enum` genera un selector.
  3. La vista previa del editor coincide con el front.
  4. Ningún bloque existente queda como no válido.
  5. 0 errores en la consola.

### 6.5 Migas (C7)

**Marcado** (frontend-dev):

```html
<!-- wp:breadcrumbs {"metadata":{"name":"Ruta de navegación"},"className":"gad-migas"} /-->
```

Se usan los atributos por defecto del bloque. Sus nombres reales se toman del `block.json` de 7.2 (T0-7.2-h); no se inventan.

**Accesibilidad del HTML final:**

| Requisito | Cómo se cumple |
|---|---|
| `nav` con nombre en español | `inc/render.php` fija `aria-label` desde `metadata.name` o, por defecto, "Ruta de navegación". **Sobrescribe** la etiqueta del núcleo ("Breadcrumbs"): es la única excepción a la idempotencia de ADR 003 §5.2, limitada a `core/breadcrumbs` |
| Lista ordenada | `ol` > `li` [Probable, salida del núcleo] |
| Elemento actual | `aria-current="page"` en el último elemento [Probable, núcleo] |
| Separador no anunciable | Con `aria-hidden` o generado por CSS (`li + li::before { content: "/" / ""; }`) si el núcleo lo imprime como texto |
| Foco y destino táctil | `:focus-visible` del tema; altura mínima de 24 px |
| Una sola ruta visible | 0 `yoast-seo/breadcrumbs` |

**Estilo** (`assets/css/blocks/breadcrumbs.css`, en `$hojas` de `inc/setup.php` con `wp_enqueue_block_style('core/breadcrumbs', …)`):

- `label-md`; `text-muted` para los ancestros y el separador; `text` para el elemento actual.
- `flex-wrap` y `overflow-wrap: anywhere`.
- ≤ 0,5 KB gzip y solo tokens.

**Módulo `inc/migas.php`** (backend-dev; cargado desde `functions.php`; todas las llamadas a 7.x con `function_exists`):

| Función | Contrato |
|---|---|
| Taxonomía de entradas | `block_core_breadcrumbs_post_type_settings` → `post` usa `category`. El formato exacto del valor se toma de la nota de desarrollo (T0-7.2-h) |
| Captura | `add_filter('block_core_breadcrumbs_items', …, PHP_INT_MAX)`: guarda la lista recibida en una variable estática de la petición y **la devuelve igual** |
| Emisión | `wp_footer`: si hay lista capturada con 2 o más elementos, construye el `BreadcrumbList` (§esquema siguiente) y lo imprime con `wp_print_inline_script_tag( $json, array( 'type' => 'application/ld+json' ) )`. `$json = wp_json_encode( $datos, JSON_UNESCAPED_SLASHES \| JSON_UNESCAPED_UNICODE \| JSON_HEX_TAG \| JSON_HEX_AMP \| JSON_HEX_APOS \| JSON_HEX_QUOT )`. `JSON_HEX_TAG` impide cerrar el `<script>` con `</script>` en un título. Si `wp_json_encode` devuelve `false`, no imprime nada (y deja aviso con `WP_DEBUG`) |
| Normalización | `name`: `wp_strip_all_tags` + `html_entity_decode` (UTF-8) + recorte a 200 caracteres. `item`: `esc_url_raw` y solo `http`/`https` del mismo host. El último elemento puede ir sin `item`, como admite schema.org |
| Yoast (opcional) | Solo si `defined('WPSEO_VERSION')`, evaluado dentro de la función. Se registran a nivel de archivo: `wpseo_schema_graph_pieces` (quita las piezas cuya clase termina en `\Breadcrumb`, nombre completo confirmado en T0-7.2-h) y `wpseo_schema_webpage` (quita `breadcrumb`). Sin Yoast, estos filtros nunca se disparan |

**Esquema del JSON-LD emitido:**

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/breadcrumblist-jsonld.v1",
  "type": "object",
  "required": ["@context", "@type", "@id", "itemListElement"],
  "additionalProperties": false,
  "properties": {
    "@context": { "const": "https://schema.org" },
    "@type": { "const": "BreadcrumbList" },
    "@id": { "type": "string", "format": "uri", "description": "URL canónica de la petición + '#migas'" },
    "itemListElement": {
      "type": "array",
      "minItems": 2,
      "items": {
        "type": "object",
        "required": ["@type", "position", "name"],
        "additionalProperties": false,
        "properties": {
          "@type": { "const": "ListItem" },
          "position": { "type": "integer", "minimum": 1 },
          "name": { "type": "string", "minLength": 1, "maxLength": 200 },
          "item": { "type": "string", "format": "uri", "pattern": "^https?://" }
        }
      }
    }
  }
}
```

**Contrato de salida por URL con migas** (con Yoast o sin él):

| Comprobación | Esperado |
|---|---|
| Nodos `BreadcrumbList` en todo el JSON-LD de la página | **Exactamente 1** (el del tema; `@id` termina en `#migas`) |
| Microdatos o RDFa de `BreadcrumbList` | 0 |
| Con Yoast activo: `WebPage.breadcrumb` en su grafo | **Ausente** |
| Ruta visible frente a `itemListElement` | Mismo número de niveles, mismo texto (normalizado) y mismas URL, en el mismo orden |
| URL sin migas (portada, Servicios, `/blog/`, `/?s=`, 404) | 0 `BreadcrumbList` |

---

## 7. Seguridad

- **Salida de JSON-LD:** los datos salen de la lista del núcleo (títulos y enlaces de WordPress), se normalizan (`wp_strip_all_tags`, `esc_url_raw`, solo el mismo host) y se codifican con `wp_json_encode` usando `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`. Un título con `</script>` no puede romper el bloque `<script>`. No se usa ningún dato de `$_GET`, `$_POST` ni de cookies.
- **Filtro de render:** el `aria-label` se escribe con `WP_HTML_Tag_Processor::set_attribute`, que escapa.
- **Carga especulativa:** solo `prefetch`, sin scripts de terceros en las páginas precargadas.
- **Yoast:** el tema solo **quita** piezas de su grafo; nunca escribe en él ni en sus opciones. Sin Yoast, ese código no se ejecuta.
- **Secretos:** ninguno.
- **Gobernanza nivel 3:** **G0-004 aprobada** el 2026-12-09 ($0). **G1 (1.2.0):** subir el zip con el tema inactivo, con el OK del dueño. Para restablecer plantillas de la base de datos en producción hace falta el OK del dueño.

---

## 8. Plan de implementación

| # | Tarea | Responsable | Depende de | Hecho cuando |
|---|---|---|---|---|
| G0-004 | Aprobación | Dueño | — | **Hecho el 2026-12-09** (con la enmienda 17) |
| **T0-7.2** | Playground con `GAD_WP=7.2` fijo, en **2 arranques: sin Yoast y con Yoast**. Datos: una entrada con 2 categorías, una categoría hija, una etiqueta y una legal. Puntos: **a)** `core/icon` con 3 iconos Lucide; **b)** campo de texto en el esquema de 7.2; **c)** piloto `autoRegister`; **d)** configuración especulativa y filtro de exclusiones; **e)** `tagName` y `ariaLabel` de `core/group`; **f)** diferencias de `global-styles-inline-css` entre 7.1 y 7.2; **g)** controles nuevos de C15; **h)** migas: HTML real de `core/breadcrumbs` (`nav`, etiqueta `es_ES`, `ol`/`li`, `aria-current`, separador, schema propio sí o no, scripts), `block.json`, firma y formato de los elementos de `block_core_breadcrumbs_items` y `…_post_type_settings`, orden real entre el render del bloque y `wp_footer`, clase del generador `Breadcrumb` de Yoast y existencia de `wpseo_schema_needs_breadcrumb` en la versión instalada | frontend-dev (a, b, c, e, f, g, h-marcado) y backend-dev (d, h-filtros, h-Yoast) | G0-004 | Tabla en `<vault>/GeboArt.Dev/Proyectos/GeboArtDev/Implementacion/Implementacion - WordPress 7_2.md` |
| F30 | 1.2.0, `Requires at least: 7.2` y `Tested up to: 7.2` en `style.css`, `readme.txt` y `GAD_VERSION`; `$schema`; fixture; `theme-json-schema` | frontend-dev | T0-7.2 | Pruebas en verde |
| F31 | Sombra de texto bloqueada (C3) y bloqueos de C15 | frontend-dev | F30 | `theme-json.test` en verde |
| F32 | Estados del campo de texto (C4) | frontend-dev | T0-7.2-b | `no-hardcoded`, `contrast` y `budget` en verde |
| F33 | `query.css` frente a `has-link-color` (C13) | frontend-dev | F30 | `contraste.spec` en verde |
| **F35** | **Migas visibles:** `core/breadcrumbs` en `single.html` (sustituye al de Yoast), `archive.html` y `page-legal.html`; `breadcrumbs.css` registrada; `editor.css` igual que el front | frontend-dev | T0-7.2-h, F30 | 0 `yoast` en el tema; `templates`, `no-hardcoded`, `budget` y `estilos-bloque` en verde |
| **F36** | **`inc/render.php`:** `aria-label` de las migas (sobrescribe la del núcleo); separador no anunciable si hace falta; **eliminar cualquier schema propio del bloque** si T0-7.2-h lo detecta (el emisor único es `inc/migas.php`) | frontend-dev | T0-7.2-h | `render-filter.test` ampliado en verde |
| F34 | Piloto C5 (condicional) | frontend-dev | T0-7.2-c | Pruebas de bloques en verde |
| B10 | `inc/rendimiento.php` (§6.2) | backend-dev | T0-7.2-d | `rendimiento.test` en verde |
| **B12** | **`inc/migas.php`** (§6.5): taxonomía de las entradas, captura de la lista en `block_core_breadcrumbs_items` (prioridad `PHP_INT_MAX`), emisión del JSON-LD en `wp_footer` con `wp_json_encode` y flags seguros, y **neutralización opcional de Yoast** (`wpseo_schema_graph_pieces` + `wpseo_schema_webpage`). Nada requiere Yoast | backend-dev | T0-7.2-h | `migas.test` en verde con y sin Yoast simulado; `php-escape` y `lint-php` en verde |
| B11 | `drift-check` v2 | backend-dev | G0-004 | `ops` en verde |
| **Q10** | Pruebas de §9; matriz 7.2 en **2 arranques** (sin Yoast y con Yoast); README con 1.2.0 y la versión en `<tools>/package.json`; DocBlocks de `inc/rendimiento.php`, `inc/migas.php` y de la regla de migas de `inc/render.php` | qa-engineer | F30-F36, B10-B12 | `test:all` en verde; nota `QA - aprovechamiento WordPress 7_2` |
| G1 | Subir `geboartdev-1.2.0.zip` (inactivo) | Dueño | Q10 + code-reviewer | OK registrado |

**Orden de trabajo de frontend-dev:**

1. T0-7.2: a, b, c, e, f, g y h (marcado).
2. F30.
3. F31.
4. F32.
5. F33.
6. F35.
7. F36.
8. F34 (si pasa el piloto).

Si se toca algún patrón, se cambia en `<gen>` y se regenera.

---

## 9. Criterios de prueba

### 9.1 Unitarias (`node --test`, sin red)

| Archivo | Comprueba |
|---|---|
| `revision.test` / `templates.test` | 1.2.0, `Requires at least: 7.2` y `Tested up to: 7.2`. `wp:breadcrumbs` aparece exactamente 1 vez en `single.html`, `archive.html` y `page-legal.html`, y 0 en el resto. **0 apariciones de `yoast` en plantillas, partes y patrones** |
| **`sin-yoast.test`** (nuevo) | Ningún `require`, `include` ni llamada directa a clases o funciones de Yoast fuera de la rama condicionada a `WPSEO_VERSION` de `inc/migas.php`. Ningún bloque `yoast-seo/*` en el tema |
| `theme-json.test` / **`theme-json-schema.test`** | Sombra de texto bloqueada, bloqueos de C15, estados con `var()` y `theme.json` válido según el esquema 7.2 |
| `estilos-bloque.test` | `breadcrumbs.css` registrada para `core/breadcrumbs` |
| `no-hardcoded`, `contrast`, `budget` | Placeholder y migas en los pares de contraste; CSS ≤ 26 KB y JS ≤ 7 KB |
| `render-filter.test` | `aria-label` de las migas: el de `metadata.name`, "Ruta de navegación" por defecto, y sobrescribe "Breadcrumbs". El resto de reglas sigue siendo idempotente |
| **`migas.test`** (fake-wp) | Captura con prioridad final y la lista sale **sin cambios**. JSON-LD válido según `geboartdev/breadcrumblist-jsonld.v1`. `position` consecutivas desde 1. Un título con `</script>` y `"` queda escapado (`<`). URL de otro host descartada. Sin lista o con menos de 2 elementos, no se emite nada. **Sin Yoast:** los filtros `wpseo_*` no tienen efecto y el resultado es el mismo. **Con Yoast simulado:** quita la pieza `Breadcrumb` y la clave `breadcrumb` de `WebPage`, y deja el resto del grafo intacto |
| `rendimiento.test` | `prefetch` + `moderate`; nunca `prerender` |
| `ops` | `drift-check` v2 |
| `bloques` (si F34) | `autoRegister` en `logo` y `selector-modo` |

### 9.2 Integración (Playwright contra Playground con WordPress 7.2)

- **Matriz:** `GAD_WP=7.2` fijo, en **2 arranques**. **A, sin Yoast:** toda la suite. **B, con Yoast SEO activo:** `migas.spec` y la comprobación de que solo hay 1 de cada salida SEO de ADR 002. Se retiran las ejecuciones con 6.9 y 7.1. La prueba de "0 hosts externos" se ejecuta en A.
- **Suite de ADR 003 §8.2 en verde con 7.2:** `axe`, `altura` (≤ 7.500 / ≤ 12.000 px), `movimiento`, `contraste`, sin JS, peticiones, `modos-y-responsive` y precios.
- **`migas.spec.mjs`, en los arranques A y B.** URL: una entrada, una entrada con 2 categorías, una categoría, una categoría hija, una etiqueta y una legal, en los 3 modos.
  - **Exactamente 1 nodo `BreadcrumbList`** en todos los `application/ld+json` de la página, incluido el grafo de Yoast en B. Su `@id` termina en `#migas`.
  - 0 microdatos o RDFa de `BreadcrumbList`.
  - En B: `WebPage.breadcrumb` ausente del grafo de Yoast, y el resto de su grafo presente (`WebPage`, `WebSite`).
  - **Ruta visible igual al JSON-LD:** los textos de los `li` (normalizados, sin el separador) coinciden con los `name` en el mismo orden, y los `href` con los `item`. El último elemento lleva `aria-current="page"`.
  - Un solo `nav` de migas, con `aria-label` en español. El separador no se anuncia. axe da 0 violaciones. Sin scroll horizontal a 320 px con un título de 200 caracteres.
  - En la portada, Servicios, `/blog/`, `/?s=` y la 404: ni migas ni `BreadcrumbList`.
  - El bloque no carga scripts ni módulos.
- **Editor 7.2:** sin "Sombra de texto" y sin controles de valor libre (C15, incluido `core/breadcrumbs`).
- **Campo de texto:** foco visible con contraste ≥ 3:1 y placeholder ≥ 4,5:1 en los 3 modos.
- **Tarjetas de proyectos y blog:** el color de los enlaces no cambia respecto de 1.1.0.
- **Carga especulativa:** `prefetch` + `moderate`, sin `prerender` y sin `?s=` ni `?tipo=`.
- **Global styles:** solo cambia lo que tocan F31 y F32.

### 9.3 Criterios de aceptación para QA

- **A.** Versión 1.2.0, mínimo 7.2.
- **B.** 0 controles de valor libre nuevos.
- **C.** Campo de texto AA en los 3 modos.
- **D.** Presupuestos de ADR 003 §7 en verde.
- **E.** Especulativa `prefetch` + `moderate`.
- **F.** `drift-check` v2 contra producción (solo lectura), con la salida adjunta.
- **G.** Todo lo de ADR 003 §11 en verde con 7.2.
- **H.** Sin menciones a IA ni cifras o testimonios nuevos.
- **I.** README y `readme.txt` en 1.2.0.
- **J. Migas:**
  - bloque nativo en las 3 plantillas;
  - `nav` en español con `aria-current`;
  - **exactamente 1 `BreadcrumbList` del tema, con Yoast y sin Yoast**;
  - ruta visible igual al JSON-LD;
  - 0 dependencias de Yoast en el tema;
  - revisión con NVDA;
  - prueba de resultados enriquecidos de Google sobre una entrada en G1b' (manual).

---

## 10. Riesgos y consecuencias

### 10.1 Riesgos

| # | Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|---|
| R1 | `textShadow: false` no oculta el control | Baja | Medio | `textShadowPresets: []` + `drift-check` |
| R2 | El campo de texto tiene otro nombre o estado en `theme.json` | Media | Bajo | T0-7.2-b |
| R3 | `Requires at least: 7.2` impide volver a un núcleo anterior | Muy baja | Medio | Bajar el mínimo es un cambio de una línea |
| R4 | `moderate` aumenta la carga del servidor | Baja | Bajo | Solo `prefetch`; si hace falta, pasar a `conservative` |
| R5 | `autoRegister` genera controles pobres | Media | Bajo | Piloto condicionado |
| R6 | 7.2 cambia la salida de bloques que ya usamos | Media | Medio | T0-7.2-f + pruebas |
| R7 | Playground CLI no soporta 7.2 | Media | Bajo | Actualización autorizada |
| R8 | Encabezados ocultos por viewport | Baja | Medio | `drift-check` y QA |
| **R9** (revisado) | Lo visible y el JSON-LD **ya no pueden divergir**: salen de la misma lista capturada. El riesgo pasa a ser que **el filtro del núcleo no sea el último paso** (por ejemplo, que el render cambie los textos después del filtro) o que **el bloque se renderice después de `wp_footer`**. En esos casos el JSON-LD saldría incompleto o no saldría | Baja | Medio (SEO) | T0-7.2-h comprueba el orden y el formato. `migas.spec` compara lo visible con el JSON-LD en cada URL. Plan B: emitir el JSON-LD desde el filtro `render_block` de `core/breadcrumbs` (mismo HTML, misma petición) |
| R10 | La etiqueta del núcleo sale en inglés | Media | Bajo | F36 la sobrescribe |
| **R11** (revisado) | **Yoast cambia el nombre de la clase de la pieza o del filtro** y vuelve a emitir su `BreadcrumbList`: habría duplicado mientras Yoast siga activo. Ya **no** hay pérdida de schema si Yoast se desactiva, porque el tema es el emisor | Baja-media (en cada actualización de Yoast) | Medio | `migas.spec` en el arranque B falla con 2 nodos. `drift-check` no aplica. Se revisa en cada actualización mayor de Yoast hasta retirarlo (§10.4) |
| **R12** (revisado) | **El núcleo empieza a emitir schema en `core/breadcrumbs`** en una versión futura y aparece un duplicado | Baja | Medio | `migas.spec` falla. F36 ya incluye quitar el schema del bloque. Alternativa: dejar de emitir el del tema si el del núcleo cumple el contrato (decisión del ADR que corresponda) |
| R13 | Plantillas en la base de datos con migas de Yoast | Baja | Medio | `drift-check` antes de G1 y G2 |
| R14 | Las migas añaden altura y una parada de Tab en las entradas | Seguro | Bajo | Solo en 3 plantillas |
| **R15** (nuevo) | Mientras Yoast esté activo, **otros plugins o temas hijos** que lean `WebPage.breadcrumb` del grafo de Yoast dejan de encontrarlo | Muy baja | Bajo | No hay ninguno instalado que lo use (inventario de ADR 002 §2.7) |

### 10.2 Consecuencias

**Positivas:**
- El tema queda alineado con producción.
- Los tokens quedan protegidos.
- Los formularios no necesitan JS.
- La navegación es más rápida.
- Las migas son nativas, con **una sola fuente de verdad** para lo visible y para los datos estructurados.
- Primer paso del principio "sin dependencia de Yoast": ninguna pieza del tema necesita Yoast para funcionar.

**Negativas:**
- Se pierde la compatibilidad con 6.9 y 7.1.
- El tema mantiene un módulo de schema (`inc/migas.php`).
- Mientras Yoast siga activo, hay que vigilar su API de schema (R11).
- La suite de integración necesita 2 arranques.
- El filtro de render gana una excepción a la idempotencia.

### 10.3 Respuestas y aprobación del dueño (2026-12-09)

| # | Pregunta | Respuesta | Dónde se aplica |
|---|---|---|---|
| P1 | ¿Mínimo 7.2? | **Sí** (enmienda 16) | §4.2, F30 |
| P2 | ¿Precarga? | **`prefetch` + `moderate`** | §4.3, §6.2, B10 |
| P3 | ¿Migas? | **Bloque nativo `core/breadcrumbs`** | C7, §4.4, F35 |
| P4 | ¿View Transitions? | **Más adelante, en un ADR aparte** | C17 |
| Aprobación | ADR 004 | **APROBADO con la enmienda: "Utilizaremos otros métodos internos. No quiero depender de Yoast."** El `BreadcrumbList` lo genera el tema; Yoast solo se neutraliza si está presente (enmienda 17) | §4.4, §6.5, F36, B12, `migas.spec` |

### 10.4 Trabajo futuro (fuera de 1.2.0): dependencias de Yoast que siguen vivas

Lo deja abierto la enmienda 17. Este inventario sirve para que el dueño decida el orden. Cada punto necesitará su propio ADR antes de retirar Yoast.

| # | Qué cubre hoy Yoast | Evidencia | Método interno posible | Riesgo al migrar |
|---|---|---|---|---|
| Y1 | **`<title>` y su plantilla** (`%%title%% %%sep%% %%sitename%%`) | ADR 002 §2.7 (el tema no imprime título; lo hace Yoast) | `title-tag` del núcleo + filtro `document_title_parts` o `pre_get_document_title`, que lee una meta propia | Hay que migrar `_yoast_wpseo_title` de las páginas, que el dueño fijó en la barra lateral (ADR 002 §2.6.5, punto 6) |
| Y2 | **Meta description** | Ídem; copy §6 | Meta propia (`gad_descripcion`), registrada con `register_post_meta`, con panel en el editor e impresa en `wp_head`. Para las entradas: extracto | Hay que migrar `_yoast_wpseo_metadesc` |
| Y3 | **Canonical, robots y `noindex` de archivos y paginación** | Ajustes de Yoast | El núcleo ya imprime `rel=canonical` en singulares y tiene `wp_robots`. Habría que añadir reglas para archivos y búsqueda | Cambios de indexación en 2.712 entradas: requiere medir con Search Console |
| Y4 | **Open Graph y Twitter Cards**, imagen OG por defecto | ADR 002 (imagen OG desde Yoast > Apariencia) | Etiquetas propias en `wp_head` a partir del título, la descripción y la imagen destacada o la OG por defecto de los Ajustes del tema | Cuidar la caché de redes sociales; validar con los depuradores |
| Y5 | **Sitemaps XML** (Yoast desactiva los nativos `wp-sitemap.xml`) | Comportamiento conocido de Yoast [Probable] | Sitemaps nativos del núcleo (desde 5.5) con los filtros `wp_sitemaps_*` (excluir `gad_proyecto`, que no es público) | Cambia la URL del sitemap: hay que reenviarlo en Search Console |
| Y6 | **Grafo `Organization`/`Person`, `WebSite` (con `SearchAction`), `WebPage` y `Article`** | Grafo de Yoast | JSON-LD propio en un módulo de schema del tema, ampliando `inc/migas.php` hacia un grafo con `@id` enlazados (`WebPage.breadcrumb` → `#migas`) | Paridad del grafo; validar con la prueba de resultados enriquecidos |
| Y7 | **Metas por página guardadas** (`_yoast_wpseo_*`: título, descripción, focus keyphrase, canonical manual, `noindex` por entrada) | Base de datos | Script de migración de solo lectura y escritura en metas propias, con respaldo (patrón de `tools/ops`) | Escritura masiva en producción: compuerta del dueño |
| Y8 | **Prueba de integración "1 de cada"** de ADR 002 §2.7, que hoy asume Yoast | `tools/theme/tests` | Reescribirla para que valga con el emisor que sea (tema o Yoast) | Bajo |
| Y9 | Redirecciones, categoría principal y análisis de legibilidad o SEO del editor | Funciones de Yoast | Categoría principal: meta propia si se quiere. Redirecciones: `.htaccess` o el núcleo. El análisis editorial no tiene equivalente nativo | Decisión editorial del dueño |

Recomendación de orden, si el dueño lo aprueba: Y6 y Y8 primero (se apoyan en `inc/migas.php`), después Y1, Y2 y Y7 juntos (metas), luego Y4 y por último Y3 y Y5 (indexación). Retirar Yoast sería un G aparte con respaldo y Search Console.

---

## 11. Fuentes

- **7.2:** [Field Guide 7.2](https://make.wordpress.org/core/2026/11/20/wordpress-7-2-field-guide/) · [Text shadow](https://make.wordpress.org/core/2026/11/11/new-block-support-in-wordpress-7-2-text-shadow/) · [Trac #65869](https://core.trac.wordpress.org/ticket/65869) · [Roster 7.2](https://make.wordpress.org/core/2026/12/07/roster-of-design-tools-per-block-wordpress-7-2/) · [Miscellaneous Editor Changes](https://make.wordpress.org/core/2026/11/18/miscellaneous-editor-changes-in-wordpress-7-2/) · [SVG icons admin](https://make.wordpress.org/core/2026/11/05/svg-icons-in-the-admin-bar-and-menu-in-wordpress-7-2/) · [What's new for developers, noviembre 2026](https://developer.wordpress.org/news/2026/11/whats-new-for-developers-november-2026/) · [Core abilities](https://make.wordpress.org/core/2026/11/24/core-abilities-for-content-users-and-settings-in-wordpress-7-2/) · [Secrets API](https://make.wordpress.org/core/2026/11/11/the-secrets-api-in-wordpress-7-2/) · [Kinsta](https://kinsta.com/blog/wordpress-7-2/) (secundaria)
- **7.1:** [Field Guide 7.1](https://make.wordpress.org/core/2026/08/05/wordpress-7-1-field-guide/) · [Iconos SVG](https://make.wordpress.org/core/2026/07/24/registering-and-rendering-svg-icons-in-wordpress-7-1/) · [Hands-on Icon API](https://developer.wordpress.org/news/2026/08/hands-on-with-the-wordpress-7-1-icon-registration-api/) · [wp_register_icon()](https://developer.wordpress.org/reference/functions/wp_register_icon/) · [Estilos responsive](https://make.wordpress.org/core/2026/08/05/responsive-block-styles-and-configurable-viewports-in-wordpress-7-1/)
- **7.0:** [Field Guide 7.0](https://make.wordpress.org/core/2026/05/14/wordpress-7-0-field-guide/) · [register_block_core_icon()](https://developer.wordpress.org/reference/functions/register_block_core_icon/) · [Breadcrumb block filters](https://make.wordpress.org/core/2026/03/04/breadcrumb-block-filters/) · [register_block_core_breadcrumbs()](https://developer.wordpress.org/reference/functions/register_block_core_breadcrumbs/) · [render_block_core_breadcrumbs()](https://developer.wordpress.org/reference/functions/render_block_core_breadcrumbs/) · [breadcrumbs.php](https://github.com/WordPress/WordPress/blob/master/wp-includes/blocks/breadcrumbs.php) · [Overlays](https://make.wordpress.org/core/2026/03/04/customisable-navigation-overlays-in-wordpress-7-0/) · [Block Visibility](https://make.wordpress.org/core/2026/03/15/block-visibility-in-wordpress-7-0/) · [Custom CSS por instancia](https://make.wordpress.org/core/2026/03/15/custom-css-for-individual-block-instances-in-wordpress-7-0/) · [Pseudoclases](https://make.wordpress.org/core/2026/03/09/pseudo-element-support-for-blocks-and-their-variations-in-theme-json/) · [PHP-only blocks](https://ryanwelcher.com/2026/03/04/php-only-block-registration-in-wordpress-7-0/) (secundaria)
- **Yoast:** [Schema API (wpseo_schema_graph_pieces, wpseo_schema_webpage)](https://developer.yoast.com/features/schema/api) · [Pieza Breadcrumb](https://developer.yoast.com/features/schema/pieces/breadcrumb/) · [Yoast #16711](https://github.com/Yoast/wordpress-seo/issues/16711) · [Yoast #17006](https://github.com/Yoast/wordpress-seo/issues/17006) · [savvy (wpseo_schema_needs_breadcrumb, no confirmado)](https://savvy.co.il/en/snippets/remove-yoast-breadcrumbs-schema/) · soporte de wordpress.org ([1](https://wordpress.org/support/topic/breadcrumblist-still-appears-evem-if-i-unmark-the-option/), [2](https://wordpress.org/support/topic/removing-breadcrumb-schema-with-yoast-seo/))
- **Migas (secundarias):** [hm-schema-block PR #20](https://github.com/humanmade/hm-schema-block/pull/20) · [sisudigital](https://sisudigital.fi/website-breadcrumbs/)
- **Otras:** [Speculative Loading 6.8](https://make.wordpress.org/core/2025/03/06/speculative-loading-in-6-8/) · [wp_speculation_rules_configuration](https://developer.wordpress.org/reference/hooks/wp_speculation_rules_configuration/) · [Trac #64066](https://core.trac.wordpress.org/ticket/64066) · [Gutenberg #73443](https://github.com/wordpress/gutenberg/issues/73443) · [theme.json v3](https://developer.wordpress.org/block-editor/reference-guides/theme-json-reference/theme-json-living/)
- **No confirmadas:** [wpmet](https://wpmet.com/wordpress-7-2/) · [ahosting](https://www.ahosting.net/blog/wordpress-7-2-hosting-what-changes/)

---

ADR APROBADO el 2026-12-09. Siguiente paso: T0-7.2 (frontend-dev y backend-dev).

[[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev]]
