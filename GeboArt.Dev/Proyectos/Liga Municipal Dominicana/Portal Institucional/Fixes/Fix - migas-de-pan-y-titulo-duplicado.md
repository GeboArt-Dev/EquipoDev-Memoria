---
tags: [portal-institucional-lmd, fix]
fecha: 2026-12-08
rama: Development
version_tema: 2.3.0-dev
---

# Fix - Diseño de migas de pan y eliminación de título duplicado en páginas internas

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional|Portal Institucional]] · Cuenta: [[LMD]]

## Problemas reportados
1. **Diseño y alineación de migas de pan:** El enlace `"Inicio"` en `.lmd-migas` aparecía desalineado a la izquierda respecto al logotipo del encabezado y mostraba la barra `/` básica de Bootstrap sin icono ni jerarquía visual.
2. **Título duplicado y caja sombreada:** En `/quienes-somos/` (y páginas migradas como `/historia/`, `/subsecretarias/` y `/contacto/`), el encabezado interno mostraba `<header class="page-header">` dentro de una caja sombreada vacía e inmediatamente debajo repetía el título dentro de `the_content()`.

## RCA
1. **Desalineación de `.lmd-migas` (`main.css`, `header.css`, `internal.css`):** `header.header-light .topbar .container` usa `max-width: 1280px` y `padding-inline: 1.5rem` (`24 px`), mientras `.lmd-migas .container` y `.lmd-page > .container` heredaban `1330 px` y `15 px` de relleno de `main.css` (`-9 px` en `1280 px` y `-34 px` en `1440 px`).
2. **Caja sombreada alrededor de `<h1>` (`header.css:29-31`):** La regla global `header { box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.07); }` aplicaba sombra también a `<header class="page-header">` y `<header class="lmd-page-header">` dentro de `<main class="lmd-page">`.
3. **Título duplicado en `the_content()` (contenido migrado en BD):** El cuerpo de `/quienes-somos/`, `/historia/`, `/subsecretarias/` y `/contacto/` iniciaba con un `<h1>` o `<h2>` equivalente al título (con variantes de tildes, mayúsculas, espacios y `U+200B`, envuelto o no en comentarios HTML y `<section>`).

## Parche
- `liga-municipal-dominicana/template-parts/components/migas.php`: añade `<i class="ri-home-4-line" aria-hidden="true"></i>` junto a `<span>Inicio</span>` manteniendo el enlace accesible `"Inicio"` y retira `py-2` del `<ol>`.
- `liga-municipal-dominicana/assets/css/internal.css` y `assets/css/print.css`:
  - Alinea `.lmd-migas .container` y `.lmd-page > .container` a `max-width: 1280px; margin-inline: auto; padding-inline: 1.5rem;` en `>= 768 px` (y `0.9375rem` en `<= 767 px`).
  - Estiliza `.lmd-migas` (`background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 0.65rem 0;`), separador chevron CSS en `#94a3b8` (`--bs-breadcrumb-divider: "";`), enlaces `#002d5d` con hover `#eef5ff`, pastilla `[aria-current="page"]` (`background: #e8eef5; color: #0f172a; font-weight: 600; border-radius: 999px; padding: 0.2rem 0.7rem;`), `min-width: 0; overflow-wrap: anywhere;`, `:focus-visible` `3 px`, alto contraste (`#000000` / `#ffba00` / `#ffffff`, `transition: none`) e impresión limpia.
  - Anula `box-shadow: none; background: transparent;` en `.lmd-page header`, `.lmd-page .page-header` y `.lmd-page .lmd-page-header` y compacta el margen de `h1` cuando no tiene subtítulo ni metadatos.
- `liga-municipal-dominicana/inc/internal-pages.php`: añade `lmd_normalize_heading_text()` y `lmd_strip_duplicate_leading_heading()` con `DOMDocument` (`libxml_use_internal_errors` + `LIBXML_NONET`) y el filtro `lmd_filter_strip_duplicate_leading_heading()` sobre `the_content` (prioridad `20`) en páginas internas principales.
- `liga-municipal-dominicana/README.md`: registrada la decisión de diseño en 2 oraciones.

## Regresión y validación automatizada
- `liga-municipal-dominicana/tests/php/cases/adr-009-paginas-internas.php`: caso unitario para `lmd_strip_duplicate_leading_heading()` (eliminación de `<h1>`/`<h2>` inicial coincidente y preservación de encabezados distintos, `<h3>` o contenido previo).
- `liga-municipal-dominicana/tests/js/test-paginas-internas.js` (sección 14): cobertura estática de `migas.php`, `internal.css`, `print.css` e `inc/internal-pages.php`.
- `php -l` (`migas.php`, `inc/internal-pages.php`, `adr-009-paginas-internas.php`) y `node --check` (`test-paginas-internas.js`): `0` errores de sintaxis.
- **Suite PHP (`tests/php/run.php`):** `134 casos, 2643 aserciones, 0 fallos`.
- **7 suites Node (`7/7` en verde):**
  - `test-frontera-padre-hijo.js`: `92/92`
  - `test-plantillas-y-terceros.js`: `474/474`
  - `test-paginas-internas.js`: `265 OK, 0 FAIL`
  - `test-aviso-provincias.js`: `9/9`
  - `test-directory-province-reset.js`: `6/6` escenarios PASS
  - `test-qa-directory-cache.js`: `27/27 PASS`
  - `test-qa-directory-reactive.js`: `23/23 PASS`

## Mediciones Chrome CDP (`http://lmd.local`)
Verificado en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`) sobre `/quienes-somos/`, `/historia/`, `/carta-compromiso-al-ciudadano/`, `/contacto/` y `/noticias/` en `1440 / 1280 / 768 / 320 px`, normal, `A++` y Alto contraste (`614 PASS, 0 FAIL`; restaurado `stylesheet = liga-municipal-dominicana-child`):
- **Alineación exacta (`1280 px` y `1440 px`):** `1280 px` `logoLeft = 24`, `migasFirstItemLeft = 24`, `diff = 0`; `1440 px` `logoLeft = 96.5`, `migasFirstItemLeft = 96.5`, `diff = 0` en todas las rutas y ambos temas.
- **Migas de pan:** icono `ri-home-4-line` presente, texto del enlace `"Inicio"`, banda `#f8fafc`, pastilla `[aria-current="page"]` (`rgb(232, 238, 245)`, `999px`), chevron `#94a3b8`, alto contraste (`#000000` / `#ffba00` / `#ffffff`).
- **Título único y cabecera limpia:** `1` `<main>`, `1` `<h1>`, `0` encabezados duplicados en `.page-content` (`/quienes-somos/`, `/historia/`, `/contacto/`) y `.page-header` / `.lmd-page-header` con `box-shadow: none`.
- **Desborde horizontal:** `0 px` en `1440 / 1280 / 768 / 320 px` (normal, `A++` + Alto contraste, incluyendo título largo de 90 caracteres en `320 px`).


## Validación QA

**Veredicto:** **RECHAZADO** (1 defecto funcional en `/carta-compromiso-al-ciudadano/`).

### 1. Sintaxis y suites automatizadas
- **`php -l` (`0` errores):** `template-parts/components/migas.php`, `inc/internal-pages.php`, `tests/php/cases/adr-009-paginas-internas.php`.
- **Suite PHP (`tests/php/run.php`):** `134 casos, 2643 aserciones, 0 fallos`.
- **7 suites Node (`7/7` OK):**
  - `test-frontera-padre-hijo.js`: `92/92`
  - `test-plantillas-y-terceros.js`: `474/474`
  - `test-paginas-internas.js` (incluye sección 14): `265 OK, 0 FAIL`
  - `test-qa-directory-reactive.js`: `23/23 PASS`
  - `test-qa-directory-cache.js`: `27/27 PASS`
  - `test-directory-province-reset.js`: `6/6` escenarios PASS (`4 escenarios OK` + escenarios 5 y 6)
  - `test-aviso-provincias.js`: `9/9`

### 2. Verificación Chrome CDP (`http://lmd.local`)
Ejecutada de forma independiente sobre tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`) en `/quienes-somos/`, `/historia/`, `/carta-compromiso-al-ciudadano/`, `/contacto/` y `/noticias/`: **`298 PASS, 2 FAIL`** (`300` aserciones).

| Criterio | Resultado | Mediciones CDP observadas |
|---|---|---|
| Alineación (`1440 px` y `1280 px`) | OK | `1440 px`: `logoLeft = 96.5`, `migasFirstItemLeft = 96.5` (`diff = 0`). `1280 px`: `logoLeft = 24`, `migasFirstItemLeft = 24` (`diff = 0`) en todas las rutas y ambos temas. |
| Migas de pan (`#f8fafc`, icono, chevron, pastilla, contraste) | OK | Banda `rgb(248, 250, 252)` (`#f8fafc`), `<i class="ri-home-4-line" aria-hidden="true"></i>`, separador chevron CSS (`content: ""`, `#94a3b8`, sin `/`), pastilla `[aria-current="page"]` (`rgb(232, 238, 245)` / `rgb(15, 23, 42)`, `999px`, contraste `15.28:1`), enlaces `>= 10.16:1`. |
| `:focus-visible` y Alto contraste | OK | Normal: `outline: 3px solid rgb(0, 45, 93)`. Alto contraste (`html[data-lmd-contrast="alto"]`): banda `#000000`, enlace `#ffba00` (`transitionDuration: 0s`), pastilla `#000000` / `#ffffff` con borde `#ffffff`, `:focus-visible` `3px solid rgb(255, 186, 0)`. |
| Reflujo (`1440 / 1280 / 768 / 320 px`) | OK | `0 px` de desborde horizontal (`scrollWidth <= innerWidth`) en normal, `A++` + Alto contraste y prueba de título largo de 94 caracteres en `320 px`. |
| Cabecera limpia (`.page-header` / `<main>` / `<h1>`) | OK | `1` `<main>`, `1` `<h1>` y `box-shadow: none` en `.page-header` / `.lmd-page-header` en todas las rutas y ambos temas. |
| **0 encabezados duplicados en el cuerpo** | **FALLA** | `/quienes-somos/` (`0`), `/historia/` (`0`), `/contacto/` (`0`) y `/noticias/` (`0`) pasan conservando subsecciones (`<h4>MISIÓN</h4>`, `<h3>Horario</h3>`, etc.). **`/carta-compromiso-al-ciudadano/` mantiene `1` encabezado duplicado (`<h2>Carta compromiso al ciudadano</h2>`)** en `.page-content` bajo ambos temas. |

### 3. Bug encontrado (bloqueante)
- **Severidad:** Media-Alta (incumple el criterio de `0` encabezados duplicados del título en `/carta-compromiso-al-ciudadano/`).
- **Pasos para reproducir:**
  1. Abrir `http://lmd.local/carta-compromiso-al-ciudadano/` en tema hijo o tema padre.
  2. Inspeccionar `<header class="page-header">` y `<div class="page-content lmd-reading-measure">`.
- **Esperado:** `0` encabezados duplicados del título `"Carta compromiso al ciudadano"` dentro del cuerpo de la página.
- **Obtenido:** Tras `<header class="page-header"><h1>Carta compromiso al ciudadano</h1></header>`, `.page-content` renderiza `<p><img ... logo-carta-compromiso-1.jpg ...></p>`, `<h2>Temas</h2>` y **`<h2>Carta compromiso al ciudadano</h2>`** antes del primer párrafo.
- **Causa en código:** `lmd_strip_duplicate_leading_heading()` (`inc/internal-pages.php:1563-1606`) detiene el recorrido al encontrar `<img>` (en `$substantive`) y solo elimina el primer `<h1>`/`<h2>` inicial; además, `tests/php/cases/adr-009-paginas-internas.php:993-994` fija explícitamente como esperado conservar `<h2>Carta compromiso al ciudadano</h2>` tras `<p><img ...></p><h2>Temas</h2>`.

### 4. Restauración y estado del entorno
- Tema restaurado y verificado en BD: `template = liga-municipal-dominicana`, `stylesheet = liga-municipal-dominicana-child`, `current_theme = Liga Municipal Dominicana Child`.
- Base de datos intacta: no se crearon borradores ni páginas temporales.

## Remediación del bug en `/carta-compromiso-al-ciudadano/`
- **RCA:** En ID `7241` (`/carta-compromiso-al-ciudadano/`), `the_content()` inicia con `<p><img ... logo-carta-compromiso-1.jpg ...></p><h2>Temas</h2><h2>Carta compromiso al ciudadano</h2>` antes del primer párrafo real (`<p>El programa Carta Compromiso al Ciudadano...</p>`). `lmd_strip_duplicate_leading_heading()` cortaba la inspección al encontrar `<img>` (listada en `$substantive`) y al encontrar `<h2>Temas</h2>` (primer `h2` no coincidente con `$title`).
- **Parche (`liga-municipal-dominicana/inc/internal-pages.php`):**
  - `lmd_strip_duplicate_leading_heading()` ahora omite medios iniciales sin prosa (`img`, `picture`, `svg`, enlaces `<a>` solo con imagen y `<figure>` con `<= 40` caracteres sin descendientes sustantivos) y tolera hasta `2` encabezados cortos previos (`<= 80` caracteres) que no coincidan con `$title` antes del primer texto sustantivo o bloque estructural (`table`, `ul`, `ol`, `pre`, `blockquote`, `form`, `button`, etc.).
  - Conserva intactos `<h2>Temas</h2>`, la imagen `logo-carta-compromiso-1.jpg`, cualquier encabezado distinto al título y todo encabezado coincidente que aparezca tras un `<p>` con texto real o en secciones profundas.
- **Tests (`liga-municipal-dominicana/tests/php/cases/adr-009-paginas-internas.php`):** Actualizado el caso unitario para validar la eliminación del `<h2>Carta compromiso al ciudadano</h2>` tras imagen/`<figure>` y `<h2>Temas</h2>`, conservando ambos y preservando encabezados coincidentes posteriores a `<p>` real o a más de dos encabezados.
- **README (`liga-municipal-dominicana/README.md`):** Actualizada la decisión de diseño en 2 oraciones.
- **Validación ejecutada tras el parche:**
  - `php -l` (`inc/internal-pages.php`, `tests/php/cases/adr-009-paginas-internas.php`): `0` errores.
  - `tests/php/run.php`: `134 casos, 2648 aserciones, 0 fallos`.
  - **7 suites Node (`7/7` en verde):** `test-frontera-padre-hijo.js` (`92/92`), `test-plantillas-y-terceros.js` (`474/474`), `test-paginas-internas.js` (`265 OK, 0 FAIL`), `test-aviso-provincias.js` (`9/9`), `test-directory-province-reset.js` (`6/6`), `test-qa-directory-cache.js` (`27/27`), `test-qa-directory-reactive.js` (`23/23`).
  - **Chrome CDP (`http://lmd.local`):** `162 PASS, 0 FAIL` en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`) sobre `/carta-compromiso-al-ciudadano/`, `/quienes-somos/`, `/historia/`, `/contacto/` y `/noticias/` (`1440 / 1280 / 320 px`): `0` encabezados duplicados, `<h2>Temas</h2>` y `logo-carta-compromiso-1.jpg` preservados, `diff = 0 px` de alineación, `box-shadow: none` en `.page-header`, `0 px` desborde horizontal; restaurado `stylesheet = liga-municipal-dominicana-child`.


## Validación QA — Segunda ronda

**Veredicto:** **APROBADO**

### 1. Sintaxis y suites automatizadas
- **`php -l` (`0` errores):** `liga-municipal-dominicana/inc/internal-pages.php` y `liga-municipal-dominicana/tests/php/cases/adr-009-paginas-internas.php`.
- **Nota de estado inicial de BD local:** Al iniciar la segunda ronda, `wp_options.stylesheet` contenía el prefijo `Warning: PHP Startup: Unable to load dynamic library 'php_imagick.dll' ...` antes de `liga-municipal-dominicana-child` (residuo del comando de restauración previo), provocando que `qa-sprint4-limites.php` propagara ese valor en `switch_theme($orig)` y fallaran los 2 casos en proceso hijo de `token-actualizador-solo-constante.php` (`134 casos, 2645 aserciones, 8 fallos`). Tras restaurar limpiamente el tema activo mediante `switch_theme('liga-municipal-dominicana-child')` (sin modificar código de producción), la suite PHP completa ejecutó limpia:
  - **Suite PHP (`tests/php/run.php`):** **`134 casos, 2648 aserciones, 0 fallos`**.
- **7 suites Node (`7/7` en verde):**
  - `tests/js/test-frontera-padre-hijo.js`: `92/92`
  - `tests/js/test-plantillas-y-terceros.js`: `474/474`
  - `tests/js/test-paginas-internas.js`: `265 OK, 0 FAIL`
  - `tests/js/test-aviso-provincias.js`: `9/9`
  - `tests/test-directory-province-reset.js`: `6/6` escenarios PASS
  - `tests/test-qa-directory-cache.js`: `27/27 PASS`
  - `tests/test-qa-directory-reactive.js`: `23/23 PASS`

### 2. Verificación Chrome CDP (`http://lmd.local`)
Ejecutada en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`) sobre `/carta-compromiso-al-ciudadano/`, `/quienes-somos/`, `/historia/`, `/contacto/` y `/noticias/`: **`204 PASS, 0 FAIL`**.

| Criterio | Resultado | Mediciones CDP observadas |
|---|---|---|
| Caso previo fallido: `/carta-compromiso-al-ciudadano/` | OK | **`0` encabezados duplicados** en `.page-content` (ausente `h1/h2` con `"Carta compromiso al ciudadano"`), conservando `logo-carta-compromiso-1.jpg`, `<h2>Temas</h2>` y el párrafo inicial (`El programa Carta Compromiso al Ciudadano es una estrategia...`) en ambos temas. |
| `0` duplicados en el resto de rutas | OK | `/quienes-somos/` (`0`, conserva `MISIÓN`, `VISIÓN`, `Ejes Estratégicos`, `VALORES`), `/historia/` (`0`), `/contacto/` (`0`, conserva `<h3>Horario</h3>`) y `/noticias/` (`0`) en ambos temas. |
| Estructura y cabecera limpia | OK | `1` `<main>`, `1` `<h1>` y `box-shadow: none` en `.page-header` en las 5 rutas y ambos temas. |
| Alineación migas/logo (`1440` y `1280 px`) | OK | `1440 px`: `logoLeft = 96.5`, `crumbLeft = 96.5`, **`diff = 0 px`**. `1280 px`: `logoLeft = 24`, `crumbLeft = 24`, **`diff = 0 px`** (`<= 2 px` en todas las rutas y ambos temas). |
| Migas de pan y Alto contraste | OK | Banda `rgb(248, 250, 252)` (`#f8fafc`), `<i class="ri-home-4-line">` + `"Inicio"`, separador chevron CSS (`content: ""`), pastilla `[aria-current="page"]` (`rgb(232, 238, 245)`, `999px`). Con `A++` + Alto contraste (`data-lmd-contrast="alto"`): banda `rgb(0, 0, 0)` y enlace `rgb(255, 186, 0)`. |
| Reflujo (`1440 / 1280 / 768 / 320 px`) | OK | **`0 px` de desborde horizontal** (`scrollWidth <= innerWidth`) en normal y en `A++` + Alto contraste en todas las rutas y ambos temas. |

### 3. Restauración y estado del entorno
- Tema activo restaurado y verificado en BD: `template = liga-municipal-dominicana`, `stylesheet = liga-municipal-dominicana-child`, `current_theme = Liga Municipal Dominicana Child`.
- Base de datos intacta: `25` páginas y `237` entradas publicadas antes y después de la validación.
- Sin cambios de QA en archivos de producción ni en `.vscode/settings.json`.

## Revisión de código

- **Veredicto:** **APROBADO** (`LISTO PARA MERGE`, `0 Bloqueantes · 0 Importantes · 0 Menores`).
- **Pre-flight de memoria (`Aprendizajes/Hipotesis-Validadas.md`, `ADR 001`, `ADR 005`, `ADR 009`):** Cumple `[HV-FE-001]` (sin dependencias JS ni librerías externas; solo `DOMDocument` nativo y CSS/HTML estándar) y respeta estrictamente la frontera padre/hijo (`ADR 001`: 0 referencias al hijo en el padre, 0 cambios en `liga-municipal-dominicana-child/`).
- **Seguridad y robustez (`liga-municipal-dominicana/inc/internal-pages.php`):**
  - `lmd_normalize_heading_text()` (ll. 1504-1529): decodifica entidades UTF-8, elimina invisibles (`U+200B`–`U+200D`, `U+FEFF`, `U+00A0`), normaliza Unicode (`Normalizer::FORM_D`) y usa únicamente clases de caracteres simples sin cuantificadores anidados (sin riesgo de ReDoS).
  - `lmd_strip_duplicate_leading_heading()` (ll. 1540-1655): salida rápida sin instanciar `DOMDocument` si faltan `<h1`/`<h2` o título vacío; aísla errores con `libxml_use_internal_errors( true )` y restaura siempre en `finally` (`libxml_clear_errors()` + `libxml_use_internal_errors( $prev_errors )`); usa `LIBXML_NONET` y envoltura UTF-8 sin `LIBXML_NOENT` (sin XXE); devuelve `$content` intacto si `! $removed`. Verificado en PHP `8.2.36` sobre UTF-8, `<script>`, `<style>`, Elementor anidado, `<a><img></a>`, `<svg>`, título vacío e intento XXE (`0` corrupciones).
  - `lmd_filter_strip_duplicate_leading_heading()` (ll. 1663-1675): enganchado en `the_content` (prioridad `20`) con guardias `is_admin() || ! is_page() || is_front_page() || ! in_the_loop() || ! is_main_query()` y `$post_id < 1 || $post_id !== get_queried_object_id()`.
- **Escape, WCAG 2.1 AA y CSS (`migas.php`, `internal.css`, `print.css`):**
  - `migas.php`: `esc_attr_e()`, `esc_url()`, `esc_html()`, `<i class="ri-home-4-line" aria-hidden="true"></i>` junto a `<span>Inicio</span>`, `aria-current="page"`.
  - `internal.css` y `print.css`: `.lmd-migas .container` y `.lmd-page > .container` a `1280px` + `1.5rem` en `>= 768px` (`0.9375rem` en `<= 767px`); contraste verificado en normal (`#002d5d`/`#f8fafc` ~`13.4:1`, pastilla `#0f172a`/`#e8eef5` ~`15.3:1`) y alto contraste (`#000000`/`#ffba00`/`#ffffff`), `:focus-visible` `3 px`, `box-shadow: none` acotado estrictamente a `.lmd-page header` / `.page-header` / `.lmd-page-header` y `@media print` limpio.
- **Higiene y reproducibilidad:** `0` menciones a herramientas de IA en el `git diff` y `README.md`; `php -l` limpio en `migas.php`, `inc/internal-pages.php` y `tests/php/cases/adr-009-paginas-internas.php`; `7/7` suites Node en verde (`9/9`, `92/92`, `265/265`, `474/474`, `6/6`, `27/27`, `23/23`).
