---
tags: [portal-institucional-lmd, adr]
fecha: 2026-11-21
historia: HU-PR3
estado: "propuesto→aprobado por autonomía"
spec: "[[Spec - cabecera-pie-migas-y-herramientas]]"
ux: "[[UX - cabecera-pie-migas-y-herramientas]]"
historias: [HU-20.2, HU-20.3, HU-20.4, HU-15.2, HU-15.3, HU-18.3]
criterios: [CA-17, CA-05]
---
# ADR 005 - Cabecera, pie, migas y barra de herramientas

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - cabecera-pie-migas-y-herramientas]] · UX: [[UX - cabecera-pie-migas-y-herramientas]] · Marco: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido]] (DS-01, DS-10, DS-15; §2.2, §2.3, §2.10) · Índice: [[Indice de ADR P1 - Parte 2]] · Autonomía: [[Decision - Autonomia de Ejecucion 2026-11-19]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]]

**Diagnóstico.** La cabecera y el pie actuales no se pueden reutilizar: dependen de Bootstrap JS (`data-bs-toggle`), contienen selector de idioma con `flagcdn.com`, `href="#"`, "Desarrollado por OGTIC" y "No hay certificaciones registradas", y el padre no tiene migas ni barra de herramientas `[Seguro]`. La solución es un juego único de template parts en el padre, consumidos por plantillas delgadas en el hijo, con JS propio mínimo y preferencias en `localStorage` aplicadas antes del primer pintado.

Rutas relativas a `wp-content/themes/`. `P/` = `liga-municipal-dominicana/` (padre) · `H/` = `liga-municipal-dominicana-child/` (hijo).

Pre-flight de memoria: se consultó `Aprendizajes/Hipotesis-Validadas.md`. Aplica **[HV-FE-001]** (primitivas Baseline antes que JS de terceros): se retira Bootstrap JS de la cabecera y el pie. Ninguna alternativa elegida coincide con una hipótesis invalidada.

---

## 1. Contexto

### 1.1 Historias cubiertas
| Historia | Prioridad · Sprint | Qué resuelve este ADR |
|---|---|---|
| HU-15.2 Migas de pan | Must · S5 | `lmd_breadcrumbs()` + datos `BreadcrumbList` |
| HU-20.2 Cabecera y pie Kit SDD | Must · S6 | `site-header.php`, `site-footer.php`, `header.js`, walker propio |
| HU-15.3 Barra de herramientas | Must · S6 | `lmd_toolbar()`, `toolbar.js`, script de preferencias en `<head>`, `print.css` (**CA-17**) |
| HU-20.3 Enlaces de interés y redes | Must · S7 | Panel de 3 secciones, 8 portales, redes desde opciones |
| HU-18.3 Accesibilidad y E2E | Must · S7 | Plan de auditoría axe, validador, NVDA, 200 %, 320 px (**CA-05**, parte axe) |
| HU-20.4 Logo oficial | Should · S9 | Sustitución por archivo en las mismas cajas |

### 1.2 Hallazgos en el código (rama `Development`)
- `H/header.php:17` el skip-link apunta a `#content` y `:188` abre `<main id="content">` dentro de la cabecera: incumple DS-01 (`<main id="contenido">` lo abren las plantillas con `lmd_main_open()`) `[Seguro]`.
- `H/header.php:74-147` y `P/template-parts/header/header-light.php:122,174-183`: panel de interés con `href="#"` y Bootstrap dropdown, selector de idioma con `flagcdn.com` `[Seguro]`. El panel solo tiene 3 portales y usa imágenes con espacios en el nombre (`Logo 311.png`, `Logo 911.png`, `Logo BECAS.png`, `Logo observatorio.png`, `Dominicana GOB.png`) `[Seguro]`.
- `H/footer.php:86-98` enlaces legales con `#` por defecto; `:122-131` "Desarrollado por OGTIC"; `:135` el sprite de redes vive en el hijo (`get_stylesheet_directory_uri()`), así que el padre solo no tiene iconos; `:138-179` incluye 8 redes, 4 no oficiales (LinkedIn, TikTok, WhatsApp, Foro) y no incluye Threads `[Seguro]`.
- `P/template-parts/footer/footer-light.php:66-68` `href="#"` fijos; `P/template-parts/certifications/stamps.php:30` imprime "No hay certificaciones registradas." `[Seguro]`.
- `P/header.php:80-85` el Identificador Oficial se puede desactivar con `lmd_official_header_enabled`; el esquema `visibilidad` lo declara no desactivable `[Seguro]`.
- `P/assets/js/main.js:14-67` controla hamburguesa y panel por selectores del markup actual `[Seguro]`; se sustituye.
- No existe ninguna función de migas, barra, impresión ni preferencias en el padre (0 coincidencias de `localStorage`, `window.print`, `aria-pressed`) `[Seguro]`.

### 1.3 Decisiones previas que se aplican
- Barra fuera de la cabecera, bajo las migas; en portada tras Territorio (D6, restricción 5 del marco).
- PDF por diálogo de impresión, sin servidor (DS-15).
- Logo provisional hasta HU-20.4 (regla de [[Decision - Aprobacion Estructura 2026-11-19]]).
- Nueva opción `paginas.cookies` (decisión de equipo de esta tanda) para enlazar la política de cookies.
- Fecha visible "21 de noviembre de 2026" + `datetime` ISO (decisión de equipo); aplica a cualquier fecha que imprima este ADR.

---

## 2. Decisión

### 2.1 Resumen
1. **Un solo origen de cabecera y pie en el padre**: `P/template-parts/header/site-header.php` y `P/template-parts/footer/site-footer.php`. `P/header.php`, `P/footer.php`, `H/header.php` y `H/footer.php` solo abren y cierran el documento y llaman a esas piezas y a los hooks del catálogo. Se retiran las variantes `header-dark.php`, `footer-dark.php` y los `theme_mods` de estilo de cabecera y pie (el Kit SDD es claro, opción A).
2. **Migas y barra como template tags** del catálogo (`lmd_breadcrumbs()`, `lmd_toolbar()`), con una función de datos pura (`lmd_get_breadcrumb_items()`) que también alimenta el `BreadcrumbList` del grafo JSON-LD de [[ADR 006 - seo-busqueda-y-mapa-del-sitio]] (un solo bloque JSON-LD por página).
3. **Preferencias sin parpadeo**: script inline mínimo en `<head>` (prioridad 0 de `wp_head`, antes de las hojas) que lee `localStorage['lmd.pref.v1']`, aplica `html[data-lmd-text-size]`, `html[data-lmd-contrast]` y la clase `html.lmd-js`. Sin cookies y sin eventos de medición.
4. **JS propio sin Bootstrap**: `header.js` (menú móvil, panel de interés, buscador móvil, Escape y retorno de foco, `scroll-padding-top` medido) y `toolbar.js`. Walker propio `LMD_Menu_Walker` con botón de submenú `aria-expanded`.
5. **Pie con datos de `lmd_portal_options`**: contacto, redes (5 oficiales) y enlaces legales por ID de página; lo vacío no se renderiza. Acordeones móviles por mejora progresiva (abiertos sin JS).
6. **Enlaces de interés**: Portales (8, lista fija del Kit en el padre) + Ventanillas e Instituciones como **ubicaciones de menú** nuevas, editables sin código; sección vacía, sección ausente.

### 2.2 Respuestas a preguntas abiertas (resueltas por autonomía)
| Pregunta | Decisión | Motivo |
|---|---|---|
| Spec P2 / UX P1: ¿4 o 5 redes en móvil? | **5 en todos los anchos** | Caben (5 × 44 = 220 px en 360 px) y [[Narrativa-y-UX]] §5.9 prohíbe ocultar datos en móvil `[Seguro]` |
| UX P2: placa blanca tras el logo provisional en el pie | **Aceptada** hasta HU-20.4 | El SVG provisional es negro y no se recolorea `[Seguro]` |
| UX P3 / P-UX7: nombres del menú | **No bloquea el código**: los textos son contenido del menú de WordPress | Se validan contra A2 4.01.a antes de cargarlos (RS-6) |
| UX P4: "Preferencias de privacidad" o "de cookies" | **"Preferencias de privacidad"** | Decisión de equipo y Spec de medición |
| UX P5: `*_page_id` de la política de cookies | **`paginas.cookies`** (decisión de equipo) | Ver §5.2 |
| UX P6 / Spec P3: quién entrega Ventanillas e Instituciones | Comunicaciones; mientras no llegue, **la sección no aparece** | Ubicaciones de menú vacías (sin relleno, restricción 8) |

### 2.3 Componentes y archivos

**Padre (lógica, piezas y activos)**

| Archivo | Acción | Contenido |
|---|---|---|
| `P/inc/template-tags.php` | MODIFICAR (lo crea [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]]) | Añade las funciones de §2.4 |
| `P/inc/breadcrumbs.php` | NUEVO | `lmd_get_breadcrumb_items()`, `lmd_get_breadcrumb_jsonld()`, `lmd_breadcrumb_short_title()` |
| `P/inc/navigation.php` | NUEVO | Registro de ubicaciones de menú, `lmd_get_enlaces_interes()`, `lmd_get_social_links()`, `lmd_get_footer_legal_links()`, `lmd_get_legal_page_url()`, `lmd_tel_href()` |
| `P/inc/class-lmd-menu-walker.php` | NUEVO | `LMD_Menu_Walker extends Walker_Nav_Menu` |
| `P/inc/theme-setup.php` | MODIFICAR | Ubicaciones `enlaces_ventanillas`, `enlaces_instituciones`; `custom-logo` deja de ser 213 × 150 fijo (`flex-height`/`flex-width` = true) |
| `P/inc/assets.php` | MODIFICAR (lo reescribe ADR 003) | Encola `header.js`, `toolbar.js`, CSS de componentes y `print.css`; imprime el script de preferencias; retira `main.js`/`main-2.js` de la cabecera si solo servían al markup antiguo |
| `P/header.php` | REESCRIBIR | Documento + `wp_head()` + `wp_body_open()` + `lmd_skip_link()` + `get_template_part( 'template-parts/header/site-header' )` + `do_action( 'lmd_after_header' )`. **Se eliminan las líneas 22-66** (metadatos: pasan a `inc/seo.php`, ADR 006) y el interruptor del Identificador |
| `P/footer.php` | REESCRIBIR | `do_action( 'lmd_before_footer' )` + `get_template_part( 'template-parts/footer/site-footer' )` + `wp_footer()` |
| `P/template-parts/header/site-header.php` | NUEVO | `<official-header>` (versión fija y SRI de ADR 003, `theme="light"`), logo + nombre (1 enlace), buscador (`get_search_form()` con contexto `cabecera`, ADR 006), botón ▦ y panel, botón ⌕ móvil, hamburguesa, `<nav aria-label="Menú principal">` |
| `P/template-parts/header/enlaces-interes.php` | NUEVO | Panel de 3 secciones (`<h2>` + `<ul>`); reutilizado dentro del menú móvil |
| `P/template-parts/footer/site-footer.php` | NUEVO | Isotipo en placa, logo del Gobierno, 4 secciones, redes, ranura de sellos, línea de impresión, copyright |
| `P/template-parts/components/migas.php` | NUEVO | Marcado de migas (§2.5) |
| `P/template-parts/components/toolbar.php` | NUEVO | Marcado de la barra (§2.6) |
| `P/template-parts/components/page-tools.php` | NUEVO | Fila migas + barra (escritorio en línea, móvil apilado) |
| `P/template-parts/header/header-light.php`, `header-dark.php`, `P/template-parts/footer/footer-light.php`, `footer-dark.php` | ELIMINAR | Sustituidos (contienen `href="#"`, idioma y "Desarrollado por") |
| `P/template-parts/certifications/stamps.php` | Sin cambio aquí | Lo reescribe [[ADR 002 - integridad-de-datos-sellos-y-directorio]] (solo vigentes, sin mensaje vacío). El pie solo llama `if ( lmd_get_sellos_vigentes() )` |
| `P/assets/js/header.js` | NUEVO | Ver §2.7 |
| `P/assets/js/toolbar.js` | NUEVO | Ver §2.6 |
| `P/assets/css/components/header.css`, `footer.css`, `migas.css`, `toolbar.css` | NUEVOS | Clases `lmd-` sobre clases SDD conservadas (`header-light`, `topbar`, `menu-grid`, `search-bar`, `footer-light`, `footer-menu-list`, `nortic-seals`) |
| `P/assets/css/print.css` | NUEVO | `media="print"` (§2.6.4) |
| `P/assets/css/tokens.css` | MODIFICAR (lo crea ADR 003) | Bloques `html[data-lmd-text-size="grande"]` (112,5 %), `"muy-grande"` (125 %) y `html[data-lmd-contrast="alto"]` (sobrescribe solo `--lmd-*`) |
| `P/assets/icons/redes.svg` | NUEVO (mueve el sprite del hijo) | 5 logotipos oficiales: facebook, instagram, x, youtube, threads; licencia/uso de marca anotado en `P/assets/icons/LICENSE` |
| `P/assets/img/portales/{dominicana-gob,gob-do,311,911,observatorio,beca-tu-futuro,iwf,cncs}.png` | RENOMBRAR/AÑADIR | Sin espacios, con `width`/`height` reales |
| `P/assets/img/logo-lmd.svg`, `P/assets/img/isotipo-lmd.svg` | NUEVOS (provisional = copia de `Logo_LMD_Light.svg`) | HU-20.4 solo sustituye estos dos archivos |

**Hijo (solo plantillas y estilos)**

| Archivo | Acción |
|---|---|
| `H/header.php` | REESCRIBIR como envoltorio delgado idéntico en llamadas a `P/header.php` (sin `<main>`, sin `get_theme_mod`) |
| `H/footer.php` | REESCRIBIR como envoltorio delgado (sin `</main>`) |
| `H/page.php`, `H/single.php`, `H/index.php`, `H/404.php` | MODIFICAR: tras `lmd_main_open()` llaman `lmd_page_tools()` antes del `<h1>` |
| `H/assets/svg/social-sprite.svg` | ELIMINAR (pasa al padre; regla 1 de frontera) |
| `H/style.css` | Solo overrides `--lmd-*` si hacen falta |

`H/functions.php` no cambia en este ADR (lo deja limpio ADR 001; CA-04).

### 2.4 Firmas (catálogo ampliado, prefijo `lmd_`)

| Firma | Tipo | Contrato |
|---|---|---|
| `lmd_get_breadcrumb_items(): array` | función pura | Lista ordenada de `array{ label: string, url: ?string }`; `[]` en portada. Último elemento con `url = null` (actual) |
| `lmd_breadcrumb_short_title( string $title, int $max = 40 ): string` | función pura | Corta en palabra, añade "…"; multibyte (`mb_*`) |
| `lmd_get_breadcrumb_jsonld(): ?array` | función | Nodo `BreadcrumbList` (o `null` en portada) para el `@graph` de ADR 006 |
| `lmd_breadcrumbs( array $args = [] ): void` | template tag | Renderiza `components/migas.php`; nada si no hay ítems |
| `lmd_toolbar( string $contexto = 'interna' ): void` | template tag | `contexto ∈ { interna, portada }`; renderiza `components/toolbar.php` |
| `lmd_page_tools(): void` | template tag | Fila migas + barra para plantillas internas |
| `lmd_get_share_mailto(): string` | función | `mailto:?subject=<título>&body=<título>: <canónica>` codificado con `rawurlencode`; usa `lmd_get_current_title()` y `lmd_get_canonical_url()` de ADR 006 |
| `lmd_get_current_title(): string` | función | Título de la vista sin sufijo del sitio (singular: título; búsqueda: "Búsqueda"; 404: "Página no encontrada"; archivo: nombre del término; portada: nombre legal) |
| `lmd_get_social_links(): array` | función | Solo redes con URL válida en `institucional.redes.*`, orden fijo facebook, instagram, x, youtube, threads: `array{ clave, nombre, url }` |
| `lmd_get_legal_page_url( string $clave ): ?string` | función | Única función que conoce las rutas de opción: `terminos`, `privacidad`, `faq`, `accesibilidad`, `como_publicamos` → `enlaces_legales.<clave>_page_id`; `cookies` → `paginas.cookies`; `mapa` → página con slug `mapa-del-sitio`. Devuelve `null` si el ID es 0, la página no existe o no está publicada |
| `lmd_get_footer_legal_links(): array` | función | Orden: Términos, Privacidad, Política de cookies, Preguntas frecuentes, Mapa del sitio, Accesibilidad; omite los `null` |
| `lmd_get_enlaces_interes(): array` | función | `array{ ventanillas: array, portales: array, instituciones: array }`; cada ítem `array{ nombre, url, logo?: array{src,width,height} }`; secciones vacías se omiten |
| `lmd_tel_href( string $telefono ): string` | función pura | `tel:+1XXXXXXXXXX` (solo dígitos y `+`); `''` si no valida |
| `lmd_get_logo( string $variante = 'cabecera' ): array` | función | `variante ∈ { cabecera, movil, pie }` → `array{ src, width, height }`; prioriza `custom_logo` si está asignado; si no, `assets/img/logo-lmd.svg` o `isotipo-lmd.svg` |
| `lmd_print_preferences_bootstrap(): void` | acción `wp_head` prioridad 0 | Imprime el script de preferencias con `wp_print_inline_script_tag()` (compatible con nonce/hash de CSP vía `wp_inline_script_attributes`) |
| `lmd_privacy_preferences_button(): void` | template tag (lo implementa ADR 007) | El pie lo llama en "Infórmate"; no imprime nada si la medición está desactivada |
| `LMD_Menu_Walker` | clase | `start_el` emite `<a>` (con `aria-current="page"` del núcleo) y, si el ítem tiene hijos, `<button type="button" class="lmd-submenu-toggle" aria-expanded="false" aria-controls="lmd-sub-{ID}">` con nombre "Submenú de {título}"; `start_lvl` emite `<ul id="lmd-sub-{ID}" hidden>`. Ítems con `target="_blank"` añaden texto oculto "(se abre en una pestaña nueva)" y `rel="noopener"` |

Hooks del catálogo usados: `lmd_after_header` (banner de consentimiento, ADR 007), `lmd_before_footer`, `lmd_home_sections` (la portada inserta `toolbar` tras `territorio`, coordinado con [[ADR 003 - activos-base-y-portada-d4]]).

### 2.5 Migas (HU-15.2)

Reglas de `lmd_get_breadcrumb_items()`:

| Vista | Ítems |
|---|---|
| Portada (`is_front_page()`) | `[]` → no hay migas ni `BreadcrumbList` |
| Página | Inicio › ancestros (`get_post_ancestors()` invertido) › actual |
| Noticia (`is_singular('post')`) | Inicio › Noticias › `lmd_breadcrumb_short_title( título )`. "Noticias" enlaza a `page_for_posts`; si es 0, se imprime como texto sin enlace |
| Servicio (`is_singular('service')`) | Inicio › Servicios (`get_post_type_archive_link('service')`) › título corto |
| Índice de noticias (`is_home()` no portada) | Inicio › Noticias |
| Categoría | Inicio › Noticias › {categoría} |
| Búsqueda | Inicio › Búsqueda |
| 404 | Inicio › Página no encontrada |
| Mapa del sitio | Regla de página: Inicio › Mapa del sitio |

Marcado (`components/migas.php`): `<nav aria-label="Migas de pan" class="lmd-migas"><ol>`; separador `›` en `<span aria-hidden="true">`; actual `<span aria-current="page">`; todo texto con `esc_html`, URL con `esc_url`. El título completo sigue en el `<h1>`.

`BreadcrumbList`: `itemListElement[]` con `position` (1..n), `name` y `item` (URL absoluta; el actual usa `lmd_get_canonical_url()`). Lo emite ADR 006 dentro del `@graph` único; si `lmd_seo_enabled()` es `false` (plugin SEO activo), no se emite.

### 2.6 Barra de herramientas (HU-15.3, CA-17)

#### 2.6.1 Marcado
`<div role="group" aria-label="Herramientas de la página" class="lmd-toolbar">` con:
- `<button type="button" data-lmd-tool="imprimir">Imprimir</button>`
- `<button type="button" data-lmd-tool="pdf" aria-label="Guardar como PDF">PDF</button>`
- `<button type="button" data-lmd-tool="correo" aria-label="Enviar por correo" data-lmd-mailto="<esc_url( lmd_get_share_mailto(), ['mailto'] )>">Correo</button>`
- `<div role="group" aria-label="Tamaño del texto">` con 3 botones `data-lmd-text-size="normal|grande|muy-grande"`, `aria-pressed`, nombres "Texto normal", "Texto grande", "Texto muy grande" y texto visible A / A+ / A++.
- `<button type="button" data-lmd-contrast-toggle aria-pressed="false">Alto contraste</button>`
- `<p role="status" class="lmd-visually-hidden" data-lmd-toolbar-status></p>`

Iconos del sprite con `aria-hidden="true"`. Botones ≥ 44 × 44 (`--lmd-target-min`). Estado pulsado con icono ✓ visible además del color.

**Sin JS**: la barra no se ve. CSS `.lmd-toolbar { display: none }` y `.lmd-js .lmd-toolbar { display: flex }`; la clase `lmd-js` la pone el script de `<head>` antes del primer pintado, por lo que no hay salto de diseño (CLS 0 por la barra) `[Probable]`.

#### 2.6.2 Contrato de preferencias (`localStorage`)
```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:preferencias-lectura:1.0.0",
  "description": "Valor de localStorage['lmd.pref.v1']. Nunca cookie, nunca enviado a la red ni a la medición",
  "type": "object",
  "additionalProperties": false,
  "required": ["v", "texto", "contraste"],
  "properties": {
    "v": { "const": 1 },
    "texto": { "enum": ["normal", "grande", "muy-grande"], "default": "normal" },
    "contraste": { "enum": ["normal", "alto"], "default": "normal" }
  }
}
```
- Lectura: `JSON.parse` en `try/catch`; cualquier valor fuera de la lista blanca se ignora (vale `normal`). `localStorage` bloqueado → los botones funcionan en la página actual sin conservar y sin mensaje (UX §3).
- Aplicación: `document.documentElement.dataset.lmdTextSize` / `lmdContrast`. `normal` elimina el atributo.
- CSS: `html[data-lmd-text-size="grande"] { font-size: 112.5% }`, `"muy-grande"` 125 %; exige tamaños en `rem` en todo el CSS nuevo (ADR 003). Alto contraste sobrescribe solo `--lmd-*` (paleta de UX §9: `#000`, `#FFF`, `#FFBA00`, `#D6E3FF`) y la regla de `<mark>` de [[UX - seo-busqueda-y-mapa-del-sitio]] §9.

#### 2.6.3 Comportamiento (`toolbar.js`)
- Imprimir y PDF → `window.print()` (DS-15).
- Correo → `window.location.href = boton.dataset.lmdMailto` (valor ya escapado en servidor; el JS no compone URL).
- Tamaño y contraste → actualizan `aria-pressed`, el atributo de `<html>`, `localStorage` y el anuncio ("Tamaño de texto: grande." / "Alto contraste activado.").
- **Prohibido** en este archivo: `document.cookie`, `gtag`, `dataLayer`, `fetch`. Para HU-17.4 (S9), Imprimir, PDF y Correo emiten un `CustomEvent('lmd:medicion', …)` que solo escucha `medicion.js` tras consentimiento (ADR 007). Tamaño y contraste **no emiten nada** (decisión del dueño).
- Script de `<head>` (`lmd_print_preferences_bootstrap()`): ≤ 600 bytes, sin dependencias, sin acceso a red; solo lee la clave, valida y pone atributos y `lmd-js`.

#### 2.6.4 Impresión (`print.css`)
- Oculta: `official-header`, menú, buscador, panel de interés, botones de la cabecera, barra, acordeones y redes del pie, sellos, banner de consentimiento, `.lmd-carousel-controls`.
- Muestra: logo + nombre, migas, `<h1>`, contenido y la línea `.lmd-print-only` del pie ("Liga Municipal Dominicana · {correo} · {teléfono} · {URL canónica}", con datos de opciones; lo vacío no se imprime).
- Enlaces del contenido: `main a[href^="http"]::after { content: " (" attr(href) ")" }`; excluye anclas internas y `tel:`/`mailto:`.
- Sin `position: sticky` ni fondos oscuros; texto negro sobre blanco.

### 2.7 Cabecera (HU-20.2, HU-20.3)
- **Orden de foco**: skip-link (`lmd_skip_link()`, `href="#contenido"`) → `<official-header>` → logo+nombre (`<a>` con nombre "Liga Municipal Dominicana (LMD), inicio" e `<img alt="">` con `width`/`height`) → buscador → ▦ → menú.
- **Medidas** (tokens de ADR 003): logo ≤ 40 px escritorio / ≤ 44 px móvil; menú 56 px; buscador 246 × 40; ▦ 32 × 32; ≡ 42 × 44; ⌕ 44 × 44.
- **Sin selector de idioma**, sin `flagcdn.com`, sin `href="#"`: todos los disparadores son `<button type="button" aria-expanded aria-controls>`.
- **`header.js`** (≤ 4 KB gzip `[Probable]`, `strategy => defer`):
  - Menú móvil: abre el panel, foco al primer ítem; Tab circula entre barra y panel; Escape o ≡ cierran y devuelven el foco a ≡.
  - Panel ▦: Escape, clic fuera o el mismo botón cierran; foco vuelve a ▦.
  - Buscador móvil ⌕: despliega y enfoca el campo; Escape cierra y devuelve el foco.
  - Submenús: botón `aria-expanded`; ↓/↑ dentro del submenú; Escape cierra.
  - Cabecera fija: `ResizeObserver` sobre la cabecera visible → `--lmd-header-sticky-h` en `<html>`; CSS `html { scroll-padding-top: var(--lmd-header-sticky-h, 7rem) }` (WCAG 2.4.11).
  - Identificador Oficial se oculta al bajar con `--lmd-motion-duration-slow` (0,01 ms con `prefers-reduced-motion`).
- **Sin JS**: el menú se ve como lista bajo la barra; el panel de interés se lista al final del menú; ⌕ oculto y campo visible (UX §3).
- **Popover API** para el panel: no se adopta en P1 (marco §2.3: pendiente de confirmación Baseline); se mantiene `button[aria-expanded]`. Revisión en EP-35.
- **Portales** (lista fija en `lmd_get_enlaces_interes()`, filtro `lmd_enlaces_interes_portales` para el padre): dominicana.gob.do, gob.do, 311, 911, Observatorio, Beca tu Futuro, IWF, CNCS ([[Narrativa-y-UX]] §4.2). Las URL `https` exactas las confirma frontend-dev contra el Kit SDD antes de fijarlas `[Probable]`. Cada enlace con `target="_blank"`, `rel="noopener"` y texto oculto "(se abre en una pestaña nueva)".

### 2.8 Pie (HU-20.2, HU-20.3, HU-20.4)
- **Secciones**: Conócenos (menú `footer_conocenos` + "Liga Municipal Dominicana (LMD)"), Contáctanos (`institucional.telefono` como `tel:` vía `lmd_tel_href()`, `institucional.correo` como `mailto:`, `institucional.horario`), Búscanos (`institucional.direccion`), Infórmate (`lmd_get_footer_legal_links()` + `lmd_privacy_preferences_button()`).
- Cada sección es `<h2>`; un dato vacío no se imprime; una sección sin datos no se imprime.
- **Acordeones móviles por mejora progresiva**: el servidor emite las secciones abiertas con `<h2>` simple; `header.js` (≤ 1023 px) envuelve el texto del `<h2>` en `<button aria-expanded="false" aria-controls>` y oculta el contenido; ≥ 1024 px sin botón y siempre abierto (`matchMedia` con escucha de cambio).
- **Redes**: `lmd_get_social_links()`; icono ≤ 16 px dentro de área 44 × 44; nombre "LMD en {red} (se abre en una pestaña nueva)". 5 redes en todos los anchos.
- **Sellos**: `if ( lmd_get_sellos_vigentes() ) get_template_part( 'template-parts/certifications/stamps' )`; sin vigentes, el bloque no existe (ADR 002).
- **Isotipo** ≤ 56 px sobre placa blanca (margen 8, radio 4), `alt=""`; logo del Gobierno ≤ 75 px con `alt="Gobierno de la República Dominicana"`.
- **Copyright**: "© {año} Liga Municipal Dominicana. Todos los derechos reservados." con `wp_date( 'Y' )` (zona del sitio).
- **Se retiran**: "Desarrollado por OGTIC", `ogtic-logo-white.svg` del pie, `info@ogtic.gob.do`, LinkedIn/TikTok/WhatsApp/Foro, todo `href="#"`.

### 2.9 Sustitución del logo (HU-20.4, S9)
Al recibir el paquete (HU-T6): se reemplazan `P/assets/img/logo-lmd.svg` e `isotipo-lmd.svg` con las mismas cajas (`lmd_get_logo()` devuelve `width`/`height` del archivo nuevo); se retira la placa blanca si el isotipo oficial tiene versión en negativo; se regenera `og-default.png` (ADR 006). Sin paquete al 2027-01-29, se mantiene el provisional.

---

## 3. Decisión de stack visual y UI
- **Componentes**: Kit SDD (clases conservadas) + capa `--lmd-*` y clases `lmd-`. **Sin librería UI adicional** (marco §1.6). Sin librería de menús ni de acordeones.
- **Primitivas nativas [HV-FE-001]**: `button[aria-expanded]`, `hidden`, `ResizeObserver`, `matchMedia`, `localStorage`, `window.print()`, `@media print`, `scroll-padding-top`. Bootstrap JS deja de usarse en cabecera y pie (su retiro global es EP-35).
- **Iconografía**: sprite lineal de ADR 003 (Remix Icon fijado, licencia verificada) para herramientas y controles; logotipos oficiales de redes a color ≤ 16 px en `P/assets/icons/redes.svg`.
- **Gráficos**: ninguno.
- **Layout shell**: portal público, no panel: sin sidebar, sin bento y **sin selector dark/light** (el SDD no tiene modo oscuro; el alto contraste de la barra cubre A2 7.01.v). Rejilla 4/8/12, contenedor 1200 px, cabecera fija.
- **Dependencias autorizadas** para `frontend-dev`: ninguna nueva de ejecución. Archivos estáticos: logotipos oficiales de las 5 redes y de los 8 portales (uso institucional), copias del logo provisional. Herramientas de prueba de §6 solo en el entorno aislado local.

---

## 4. Alternativas rechazadas
| Alternativa | Motivo |
|---|---|
| `<details>/<summary>` para los acordeones del pie (marco §2.3) | **Desviación justificada del marco**: la UX exige secciones siempre abiertas y sin control en ≥ 1024 px y abiertas sin JS; `<details>` cerrado por defecto las ocultaría sin JS y no se puede forzar abierto por ancho solo con CSS Baseline; además un `<h2>` dentro de `<summary>` tiene soporte desigual en lectores `[Probable]` |
| Mantener Bootstrap dropdown/collapse | Requiere `href="#"` o `data-bs-*`, no devuelve el foco con Escape de forma consistente y bloquea EP-35 `[Seguro]` en el markup actual |
| Guardar tamaño y contraste en cookie | Crea una cookie (prohibido por HU-15.3) y la enviaría al servidor en cada petición |
| Aplicar preferencias en `DOMContentLoaded` | Parpadeo visible (incumple CA-17) `[Seguro]` |
| Generar PDF en el servidor | Rechazado por DS-15 |
| Ventanillas e Instituciones como campos nuevos de `lmd_portal_options` | Obliga a ampliar el esquema y el Customizer para listas editoriales; las ubicaciones de menú del núcleo ya dan edición, orden y capacidades `[Probable]` |
| Portales del Kit como menú editable | Son normativos (A2 4.01.c) y no deben poder borrarse por error |
| Emitir el `BreadcrumbList` en su propio bloque JSON-LD | Dos bloques por página duplican `@context`; un `@graph` único simplifica la validación de CA-16 |

---

## 5. Contratos

### 5.1 Endpoints
**Ninguno.** Esta feature no crea ni modifica rutas REST ni AJAX. Todo se renderiza en el servidor; el JS no hace peticiones de red.

### 5.2 Datos que consume (de `lmd_portal_options`, ADR 001)
| Ruta | Uso | Vacío |
|---|---|---|
| `institucional.nombre_legal`, `siglas` | Nombre del logo, pie, línea de impresión | Se usa `get_bloginfo('name')` solo para el nombre; siglas se omiten |
| `institucional.telefono`, `correo`, `direccion`, `horario` | Pie y línea de impresión | Ítem ausente |
| `institucional.redes.{facebook,instagram,x,youtube,threads}` | Redes | Icono ausente |
| `enlaces_legales.{terminos,privacidad,faq,accesibilidad,como_publicamos}_page_id` | Infórmate | Enlace ausente |
| `paginas.cookies` (integer ≥ 0, ID de página) | "Política de cookies" en Infórmate y en el banner (ADR 007) | Enlace ausente |

**Nota de integración** `[Probable]`: si ADR 001 ubica la política de cookies como `enlaces_legales.cookies_page_id` en lugar de `paginas.cookies`, solo cambia el mapa interno de `lmd_get_legal_page_url()`; ninguna plantilla lee rutas de opción directamente.

Ubicaciones de menú nuevas: `enlaces_ventanillas` ("Enlaces de interés – Ventanillas"), `enlaces_instituciones` ("Enlaces de interés – Instituciones"). Se conservan `primary` y `footer_conocenos`.

### 5.3 Esquema y migraciones de datos
- **Sin cambios de base de datos** propios. Los `theme_mods` `lmd_header_style`, `lmd_footer_style`, `lmd_logo_light`, `lmd_logo_white`, `lmd_logo_color`, `lmd_footer_logo_light`, `lmd_official_header_enabled`, `lmd_official_header_theme`, `lmd_social_{linkedin,tiktok,whatsapp,forum}` y `lmd_link_{terms,privacy,faq}` **dejan de leerse**; no se borran (la reversa es inmediata). La migración de contacto y redes es de ADR 001 (`wp lmd migrar-opciones`).

---

## 6. Seguridad
- **Autenticación/autorización**: sin escrituras. La edición de menús requiere `edit_theme_options` (núcleo); las opciones, la capacidad de ADR 001.
- **Validación de entradas**: las URL de redes y páginas llegan ya validadas por `lmd_sanitize_portal_options()` (allowlist de host, ADR 001); `lmd_get_legal_page_url()` vuelve a comprobar `get_post_status() === 'publish'` y `post_type === 'page'`. `lmd_tel_href()` solo admite `[0-9+]`. Los portales fijos solo `https`.
- **Escape**: `esc_html` en textos, `esc_attr` en atributos, `esc_url` en `href`/`src` (y `esc_url( $mailto, [ 'mailto' ] )` en el correo), `wp_kses_post` en ningún caso (no hay HTML de usuario en estas piezas).
- **JS**: sin `innerHTML` con datos; solo `textContent` y atributos. `localStorage` validado por lista blanca. Ningún `eval`/`new Function`.
- **Enlaces externos**: `rel="noopener"` siempre (el `noreferrer` se mantiene solo en redes sociales).
- **CSP**: el script de `<head>` usa `wp_print_inline_script_tag()` para admitir nonce o hash cuando TIC active CSP (primero `Report-Only`, marco §2.12).
- **Secretos**: ninguno.

---

## 7. Rendimiento
- JS propio de cabecera + barra ≤ 7 KB gzip; script de `<head>` ≤ 600 B inline (cabe en el presupuesto de ≤ 40 KB de §2.11 del marco) `[Probable]`.
- CSS de componentes ≤ 12 KB gzip en total; `print.css` con `media="print"` (no bloquea el render en pantalla) `[Seguro]` según el comportamiento del navegador.
- 0 dominios nuevos: se retira `flagcdn.com`. Imágenes de portales con `loading="lazy"` y `width`/`height`; logo de cabecera sin `lazy`.
- 0 consultas extra por vista: menús con la caché del núcleo; `lmd_get_legal_page_url()` usa `get_post()` (caché de objetos por petición).

---

## 8. Plan de pruebas
| # | Prueba | Herramienta | Criterio |
|---|---|---|---|
| T1 | Sintaxis de cada PHP modificado | `<PHP_CLI_LOCAL> -l <archivo>` (`<PHP_CLI_LOCAL>` = PHP CLI de Local definido en [[Decision - Entorno Aislado Local 2026-11-21]]) | 0 errores |
| T2 | `tests/js/test-toolbar-preferencias.js` (vm + DOM stub, patrón de `tests/test-directory-province-reset.js`) | `node` | Lista blanca de `lmd.pref.v1`; `aria-pressed` correcto; 0 escrituras en `document.cookie`; 0 `dataLayer`/`gtag`; `CustomEvent` solo para imprimir/pdf/correo; `localStorage` que lanza excepción no rompe |
| T3 | `tests/js/test-header-escape.js` | `node` | Escape cierra menú, panel y buscador y devuelve el foco al disparador |
| T4 | `tests/php/integration/test-breadcrumbs.php` | `wp eval-file` en `lmd.local` | Ítems de las 9 vistas de §2.5; título corto ≤ 40 + "…"; portada `[]` |
| T5 | Barrido de cadenas | `rg` en `P/` y `H/` | 0 `href="#"`, 0 `ogtic.gob.do` en plantillas, 0 "Desarrollado por", 0 `lang-select`, 0 `flagcdn`, 0 `liga-municipal-dominicana-child` en `P/` (CA-03) |
| T6 | **CA-17** manual en `http://localhost:10011/` | Navegador | Imprimir y PDF abren el diálogo; Correo abre `mailto:` con asunto = título y cuerpo con la canónica; A+/A++ y contraste persisten entre páginas sin parpadeo (grabación a 60 fps o inspección del primer pintado) |
| T7 | **HU-18.3 / CA-05** | axe-core (`npx @axe-core/cli` contra `lmd.local`) y Nu Html Checker (archivo HTML guardado) | 0 errores críticos y 0 de validación en portada (2 estilos), noticia, búsqueda, 404, barra y banner |
| T8 | Manual HU-18.3 | NVDA + Firefox/Chrome; zoom 200 %; reflujo 320 px | 0 pérdidas; resultado en `QA/QA - cabecera-pie-migas-y-herramientas.md` |
| T9 | Medidas A2 3.02.b/3.04.a | DevTools | Logo ≤ 40/44, menú 56, buscador 246 × 40, ≡ 42 × 44, objetivos ≥ 44 (excepciones ▦ y ≡ ≥ 24) |
| T10 | Padre solo activo | Cambiar a padre en `lmd.local` | Mismas comprobaciones T5-T7 (RS-1) |

`npx` solo dentro del entorno aislado local autorizado; sin `package.json` en el repositorio. Lo validado en `lmd.local` es comportamiento local, no de producción (regla del entorno).

---

## 9. Migración y reversa
**Migración (Development / `lmd.local`)**
1. Exportar la BD local (regla del entorno).
2. Activar el hijo; ejecutar `wp lmd migrar-opciones --dry-run` y luego real (ADR 001).
3. Crear en Apariencia › Menús los menús de Ventanillas e Instituciones si hay listado; si no, dejar vacíos.
4. Crear páginas legales de prueba y asignar sus IDs (incluida `paginas.cookies`) en "Portal LMD".
5. Verificar T5-T10.

**Producción**: fuera de este ADR (HU-T9, Nivel 3). Hoy producción usa el padre; estos cambios llegan solo con el artefacto aprobado.

**Reversa**: revertir el commit local de la historia (`git revert`); los `theme_mods` antiguos siguen en la BD y las plantillas anteriores vuelven a leerlos. Sin datos que restaurar.

---

## 10. Plan de implementación (tareas atómicas)
| # | Tarea | Rol | HU | Sprint | Depende de |
|---|---|---|---|---|---|
| 1 | `P/inc/breadcrumbs.php`: `lmd_get_breadcrumb_items()`, `lmd_breadcrumb_short_title()`, `lmd_get_breadcrumb_jsonld()` + T4 | backend-dev | HU-15.2 | S5 | ADR 001 (`template-tags.php`) |
| 2 | `components/migas.php`, `migas.css`, `lmd_breadcrumbs()`, llamada en plantillas internas de padre e hijo | frontend-dev | HU-15.2 | S5 | 1 |
| 3 | `P/inc/navigation.php` (ubicaciones, legales, redes, `lmd_tel_href()`, `lmd_get_logo()`), `class-lmd-menu-walker.php`, `theme-setup.php` | backend-dev | HU-20.2 | S6 | ADR 001 (opciones) |
| 4 | `site-header.php`, `header.js`, `header.css`; reescritura de `P/header.php` y `H/header.php`; retirar variantes dark/light antiguas | frontend-dev | HU-20.2 | S6 | 3, ADR 003 (tokens, SRI) |
| 5 | `site-footer.php`, `footer.css`, acordeones progresivos; reescritura de `P/footer.php` y `H/footer.php`; mover sprite de redes al padre | frontend-dev | HU-20.2 | S6 | 3, ADR 002 (sellos) |
| 6 | Script de `<head>` (`lmd_print_preferences_bootstrap()`) y encolado en `assets.php` | backend-dev | HU-15.3 | S6 | ADR 003 (`assets.php`) |
| 7 | `components/toolbar.php`, `page-tools.php`, `toolbar.js`, `toolbar.css`, `print.css`, reglas de tamaño y contraste en `tokens.css` + T2 | frontend-dev | HU-15.3 | S6 | 6 |
| 8 | Inserción de `toolbar` tras `territorio` en `lmd_home_sections` | frontend-dev | HU-15.3 | S6 | ADR 003 (portada) |
| 9 | Panel de interés completo (8 portales, ubicaciones de menú, logos renombrados), redes oficiales ≤ 16 px + T3 | frontend-dev | HU-20.3 | S7 | 4 |
| 10 | Pruebas T1, T5-T10, informe `QA/QA - cabecera-pie-migas-y-herramientas.md`, README (sección "Cabecera, pie y herramientas", versión menor) y documentación de las funciones de §2.4 (insumo de HU-18.5) | qa-engineer | HU-18.3 | S7 | 1-9 |
| 11 | Sustitución del logo oficial y de `og-default.png` | frontend-dev | HU-20.4 | S9 | HU-T6 |

---

## 11. Riesgos y consecuencias
| # | Riesgo / consecuencia | Certeza · Impacto | Mitigación |
|---|---|---|---|
| RC-10 | El logo oficial no llega | `[Probable]` · Bajo | Provisional en las mismas cajas; HU-20.4 en S9 |
| RS-6 | Nombres del menú distintos de A2 4.01.a | `[Probable]` · Medio | Contenido editable; validar antes de cargar |
| RS-7 | Páginas legales inexistentes al cerrar S6 | `[Probable]` · Medio | Enlaces ausentes; la solicitud A2 queda condicionada |
| R-05-1 | Desviación del marco en los acordeones (`<details>`) | `[Seguro]` · Bajo | Justificada en §4; code-reviewer la acepta por esta referencia |
| R-05-2 | El CSS heredado usa `px` y no escala con A+/A++ | `[Probable]` · Medio | ADR 003 migra a `rem`; T6 y T8 lo detectan |
| R-05-3 | URL exactas de los 8 portales no verificadas | `[Probable]` · Bajo | Confirmación contra el Kit antes de fijarlas (tarea 9) |
| R-05-4 | Plugins de caché de página sirven HTML con atributos de preferencias de otra persona | `[Especulando]` · Bajo | Imposible por diseño: el servidor nunca imprime preferencias; las aplica el cliente |
| (+) | 0 `href="#"`, sin Bootstrap JS en cabecera y pie, migas y barra conformes A2/B2, padre e hijo comparten una sola implementación | `[Probable]` | — |
| (−) | Se reescriben 4 plantillas de padre e hijo y se retiran 4 template parts; QA debe repetir con padre solo | `[Seguro]` | T10 |

---

## 12. Criterios de aceptación trazados
| Criterio | Diseño | Prueba |
|---|---|---|
| **CA-17** Imprimir/PDF abren diálogo; Correo con asunto y canónica | §2.6.1, §2.6.3, `lmd_get_share_mailto()` | T2, T6 |
| **CA-17** Tamaño y contraste persisten sin parpadeo | §2.6.2, script de `<head>` | T2, T6 |
| **CA-05** (parte axe) 0 críticos en 6 vistas | §2.7, §2.8, §2.6 | T7, T8 |
| HU-20.2 Identificador primero, 1 enlace logo+nombre, 0 idioma, medidas | §2.7 | T5, T9 |
| HU-20.2 Pie con 4 secciones, 0 `href="#"`, legales ausentes | §2.8, §5.2 | T5 |
| HU-20.2 Escape y foco no tapado | §2.7 `header.js` | T3, T8 |
| HU-20.3 3 secciones, 8 portales, pestaña nueva, redes ≤ 16 px en 44 × 44 | §2.7, §2.8 | T9, T8 |
| HU-15.2 `nav`, `aria-current`, `BreadcrumbList`, textos, sin migas en portada | §2.5 | T4, T7, validador schema.org (ADR 006) |
| HU-15.3 ubicación, `aria-pressed`, impresión, 0 cookies, 0 eventos | §2.6 | T2, T6 |
| HU-20.4 logo oficial en mismas cajas | §2.9 | Revisión visual S9 |

ADR listo para implementación (aprobado por autonomía, [[Decision - Autonomia de Ejecucion 2026-11-19]]).
