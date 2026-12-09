---
tipo: adr
proyecto: GeboArtDev
numero: 003
estado: propuesto-pendiente-aprobacion-del-dueno
fecha: 2026-12-08
autor: architect
complementa: ADR 002
version_tema: 1.1.0
tags: [GeboArtDev, adr]
---

# ADR 003 - Rediseño visual del tema FDE ("Evidencia a la vista"), versión 1.1.0

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]]
Insumos: [[UX - rediseno visual tema FDE]] (§0, §3, §13, §14, §20, §21 y §23) · [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] v1.1 · [[Direccion de arte - rediseno visual tema FDE]] · [[Copy - sitio FDE v3 condensado]] · [[Decision - rediseno visual tema 2026-12-08]] (VINCULANTE) · [[ADR 002 - tema WordPress FDE]] (arquitectura vigente) · [[Implementacion - tema WordPress FDE]] (G1b, borradores 8144-8151)

**Diagnóstico.** El rediseño se resuelve **dentro de la arquitectura del ADR 002, sin cambiarla**: `theme.json` sigue siendo la única fuente de tokens, todo es bloque núcleo más estilos `is-style-*`, y se añade **un solo bloque dinámico** (`geboartdev/icono`), **un filtro de render** con `WP_HTML_Tag_Processor` y unas 40 líneas de JS. El revelado progresivo usa **`core/details` en todos los casos** (sin `core/accordion` ni Interactivity API), porque el acordeón del núcleo marca los paneles cerrados con `inert` desde el servidor y sin JS su contenido no es accesible. El tema pasa a **1.1.0** (cambio menor: los estilos retirados se conservan como alias CSS). Los 8 borradores de vista previa se reescriben con un modo nuevo de `drafts.mjs` (`--actualizar`) con precondiciones estrictas, respaldo previo, dry-run por defecto y la compuerta **G1c** del dueño.

Convenciones de rutas (iguales que en ADR 002): `<repo>`, `<tema>` = `<repo>/wp-content/themes/geboartdev/`, `<tools>` = `<repo>/tools/theme/`, `<workspace>` (carpeta padre de `<repo>`) y `<vault>`.

---

## 0. Pre-flight, grounding y hallazgos

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001** (primitivas nativas Baseline antes que JS; LCP < 2,5 s e INP < 150 ms). Este ADR la aplica en tres decisiones: `<details>` en lugar del acordeón con Interactivity API, animaciones ligadas al scroll en CSS (`animation-timeline` dentro de `@supports`) y carruseles con `scroll-snap` sin librería.
- [Grounding Memoria]: Se descarta la alternativa **`core/accordion` (Interactivity API) para FAQ y checklist** debido al aprendizaje histórico HV-FE-001 registrado en `Aprendizajes/Hipotesis-Validadas.md` (primitiva nativa `<details>` disponible con el mismo resultado, sin JS y operable sin script).
- [Seguro] La consulta al grafo (`graph_query_related`) no está disponible en esta sesión. La memoria se consultó leyendo el índice [[Proyectos/GeboArtDev/GeboArtDev]] y las notas enlazadas.
- [Seguro] El repositorio no tiene `CLAUDE.md` de proyecto con stack declarado; el stack lo fija ADR 002 (block theme sin build, Node ≥ 20 para herramientas, PHP ≥ 8.2.35).
- [Seguro] El rol no tiene terminal en esta sesión: no se midieron tamaños gzip ni se ejecutaron pruebas. Los presupuestos de §7 son metas de diseño y las verifica `budget.test.mjs`.

### 0.1 Hallazgos verificados en el código (solo lectura)

| # | Hallazgo | Evidencia | Certeza |
|---|---|---|---|
| H1 | El tema declara `Version: 1.0.0` y `Requires at least: 6.8` en `style.css`, `Stable tag: 1.0.0` y `Requires at least: 6.8` en `readme.txt`, y `GAD_VERSION = '1.0.0'` en `functions.php` | Lectura de los 3 archivos | [Seguro] |
| H2 | Los estilos de bloque se registran en `inc/setup.php` con un arreglo `$estilos` y las hojas por bloque con `wp_enqueue_block_style` (11 hojas: group, columns, paragraph, button, list, quote, details, table, post-content, query y post-template → query) | `inc/setup.php`, líneas 41-95 | [Seguro] |
| H3 | Los "patrones sincronizados" del ADR 002 se implementaron como **partes de plantilla**: `aviso-emergencias`, `secundarios`, `banda-cta` y `canal-directo`. El patrón `aviso-emergencias.php` solo contiene `<!-- wp:template-part {"slug":"aviso-emergencias"} /-->` | `patterns/aviso-emergencias.php`; desviación 1 de [[Implementacion - tema WordPress FDE]] | [Seguro]. Responde §21.10: **una sola fuente**, la parte `parts/aviso-emergencias.html` |
| H4 | `drafts.mjs` omite los borradores existentes: si `GET /wp/v2/pages?slug=tema-borrador-<slug>&status=any` devuelve algo, registra "omitido (ya existe)" y sigue | `<tools>/ops/drafts.mjs`, línea 21 | [Seguro] |
| H5 | Los borradores 8144-8151 existen en producción como `draft`, con slug `tema-borrador-*` y sin `template`; el tema activo es `hello-elementor` y `geboartdev` 1.0.0 está subido e inactivo | [[Implementacion - tema WordPress FDE]], sección G1b | [Seguro] |
| H6 | `theme.js` ya incluye `iniciarRegiones()` (añade `tabindex`, `role` y `aria-label` a tablas desbordadas); `topologia.js` es el canvas del hero; `mode-head.js` es el script en línea | `<tema>/assets/js/` | [Seguro] |
| H7 | No existe `assets/icons/sprite.svg`. `assets/icons/LICENSE` contiene el texto ISC de Lucide con una línea propia en español | Glob y lectura | [Seguro] |
| H8 | `budget.test.mjs` suma **todas** las hojas de `assets/css` (base, modes y `blocks/*`) y exige ≤ 18 KB gzip; `theme.js` ≤ 6 KB y `topologia.js` ≤ 3 KB gzip | `<tools>/tests/unit/budget.test.mjs` | [Seguro] |
| H9 | `theme.json` no habilita `spacing.padding` (con `appearanceTools: false`), así que el dueño hoy no puede elegir el padding de un Grupo en el editor | `<tema>/theme.json` | [Seguro] |
| H10 | La CSS del hero usa SVG del tema como `mask` (`red-topologia.svg`, `red-acento.svg`) porque el contenido guardado sin `unfiltered_html` elimina `<svg>` | `base.css` línea 183; desviación 7 de la implementación | [Seguro]. Por eso los iconos van en un bloque dinámico (se renderizan en el servidor) o en máscaras CSS, nunca como `<svg>` en el contenido |
| H11 | `tools/theme/package.json` fija versiones exactas de dependencias de desarrollo (`@playwright/test` 1.65.1, `@axe-core/playwright` 4.14.1, `@wp-playground/cli` 3.1.67, `svgo` 3.3.2) | Lectura | [Seguro] |

### 0.2 Verificaciones externas

| Tema | Resultado | Certeza |
|---|---|---|
| **Acordeón del núcleo (WP 6.9)** | `core/accordion-item` se renderiza en el servidor (`block_core_accordion_item_render`, desde 6.9.0) con directivas de la Interactivity API: `aria-expanded` del botón ligado a `state.isOpen` y el panel con `inert` ligado a `!state.isOpen`. Las directivas `data-wp-bind` se procesan en el servidor, así que el panel cerrado sale con `inert` en el HTML. La PR #71866 de Gutenberg oculta con `display:none` los paneles `inert`. Sin JS no hay nada que quite `inert`: el contenido queda oculto e inoperable | [Probable] alto. La documentación no describe el caso sin JS de forma explícita; la tarea **T0-b** lo confirma en Playground con `javaScriptEnabled: false` y su resultado no cambia la decisión (§2.2) |
| **Simple Icons: licencia** | Los SVG se publican con **CC0 1.0**, que **no** cede derechos de marca ("no trademark or patent rights … are waived"). El aviso legal del proyecto pide a cada usuario leer la guía de marca de cada logo y revisarla de forma periódica, y declara que la responsabilidad es del usuario | [Seguro] sobre CC0 y el aviso; el texto completo del `DISCLAIMER.md` se lee al fijar la versión (F14) |
| **Simple Icons: AWS** | El icono `amazonaws` ("Amazon AWS") fue **retirado** de Simple Icons en una versión mayor reciente (diff de la tabla de slugs en un espejo del repositorio) | [Probable]. Consecuencia: AWS se muestra **solo con texto** |
| **Lucide** | Licencia ISC (con la parte heredada de Feather bajo MIT); los nombres cambian entre versiones (`file-question` → `file-question-mark`, `alert-triangle` → `triangle-alert`) | [Seguro] por MASTER §10 y UX §14; la versión se fija en F14 |

Fuentes: [Styling accordions in WordPress 6.9](https://developer.wordpress.org/news/2025/10/styling-accordions-in-wordpress-6-9/) · [block_core_accordion_item_render](https://wpseek.com/function/block_core_accordion_item_render/) · [Accordion Panel (referencia de bloque)](https://developer.wordpress.org/block-editor/reference-guides/core-blocks/core-blocks-design/core-block-accordion-panel/) · [Gutenberg PR #71866](https://github.com/WordPress/gutenberg/pull/71866) · [Trac #65900](https://core.trac.wordpress.org/ticket/65900) · [Simple Icons CONTRIBUTING (aviso legal)](https://cdn.jsdelivr.net/gh/simple-icons/simple-icons@16.23.0/CONTRIBUTING.md) · [Retirada de `amazonaws` (espejo)](https://git.mibew.org/Mibew/simple-icons/commit/72a037bf9e37bcc07269f3cb96c2ff4de4ce20c2) · [Releases de Simple Icons](https://www.github.com/simple-icons/simple-icons/releases)

---

## 1. Contexto

Historias y entradas cubiertas:

| Origen | Qué cubre este ADR |
|---|---|
| [[Spec - tema WordPress FDE]] H-01, H-02, H-03, H-09, H-10, H-11, H-15, H-17 | Patrones editables, tokens únicos, AA en 3 modos, responsive, rendimiento y bloques núcleo |
| [[UX - rediseno visual tema FDE]] §0 | Portada ≤ 7.000 px (1440×900) y ≤ 12.000 px (390×844) en 10 bandas con techo por banda |
| UX §3-§13 | Sistema de bandas, componentes, estados, diagramas D1-D9 y páginas (Servicios, Cómo trabajo, FDE, Sobre mí, Contratar, Para agencias, Proyectos, cabecera, pie, blog y 404) |
| UX §14 y §20 | Unos 55 iconos Lucide y 9 logos de stack; datos de `icono` y del CPT |
| **UX §21 (1-10)** | Resueltos en §2.1-§2.10 |
| UX §23 | P-1 a P-4 ya resueltos por la decisión del 2026-12-08 (puntos 9-12); P-5 (capturas) queda como dato pendiente del dueño, con el isotipo de reserva |
| [[Decision - rediseno visual tema 2026-12-08]] 1-12 | Vinculante: WP 6.9, Lucide, Simple Icons verificado, restricciones de contenido del 2026-11-30, sin CDN y AA en 3 modos |

Qué **no** cambia del ADR 002: tokens en `theme.json`, modos por `data-theme`, Plus Jakarta Sans autoalojada, Block Bindings, CPT `gad_proyecto`, plantillas, menús, operaciones (`swap`, `rollback`, `backup`, `smoke`), compuertas G1-G4, vuelta atrás y retirada de Elementor.

---

## 2. Decisión

### 2.1 Punto 1 de §21: `Requires at least: 6.9`

- Se cambia a **6.9** en `style.css` y `readme.txt` (decisión 4, vinculante). `Tested up to: 7.1` y `Requires PHP: 8.2.35` no cambian.
- [Seguro] Producción usa 7.1.5 (ADR 002, H1): el cambio no afecta al sitio.
- Con la decisión de §2.2 ningún bloque del tema depende de 6.9. El mínimo se mantiene por la decisión y porque las pruebas solo cubren 6.9 y 7.1. **La suite de integración se ejecuta también con WordPress 6.9** en Playground (matriz de §8.2) para que el mínimo declarado sea verdad.

### 2.2 Punto 2 de §21: `core/details` en todos los casos; no se usa `core/accordion` ni `core/tabs`

| Criterio | `core/details` (elegido) | `core/accordion` (6.9) |
|---|---|---|
| Sin JS | `<details>/<summary>` nativo: abre y cierra con teclado y ratón | Paneles cerrados con `inert` desde el servidor: contenido oculto e inoperable [Probable] |
| JS que carga | 0 | Módulo de la Interactivity API + `view` del bloque |
| Lector de pantalla | Rol de botón y estado expandido nativos | Botón con `aria-expanded` (correcto con JS) |
| Encabezado H3 en el disparador | No (el `summary` no conserva bien la semántica de un encabezado anidado) | Sí |
| Abierto por defecto | Atributo `showContent` del bloque | Atributo `openByDefault` |
| Animación | `::details-content` + `interpolate-size` dentro de `@supports`; si no hay soporte, apertura instantánea | Propia del bloque |

**Decisión:** `core/details` con dos estilos: `is-style-ver-mas` ("Ver más" suelto) e `is-style-faq` (grupos de FAQ y checklist). [Probable] Es la única opción que cumple a la vez "sin JS: details operables" (ADR 002 §8.3), HV-FE-001 y el presupuesto de JS.

- **Encabezados:** la UX (§4 B9) admite "un `button` con `aria-expanded` **o un `summary` nativo**". Se usa el `summary`; la estructura de encabezados la dan el H2 de la sección y los H3 de las tarjetas. No se anidan encabezados dentro de `summary`.
- **FAQ en 2 columnas** (B9): `core/columns` 6/6 con `core/details is-style-faq` en cada columna; cada columna es su propio flujo y abrir una no mueve la otra. Sin atributo `name` (no hay cierre automático).
- **Checklist de Cómo trabajo:** 5 `core/details is-style-faq`; "Secretos y accesos" con `showContent: true` (abierto por defecto, UX §6).
- **`core/tabs`: no se usa** (decisión 4 y UX §2).
- **T0-b** (Playground, WP 6.9 y 7.1): se inserta un `core/accordion` de prueba y se registra su HTML sin JS. Si contradice el hallazgo de §0.2, se anota en la implementación; la decisión **no cambia** en 1.1.0 por el coste de JS y por coherencia (un único componente de revelado).

### 2.3 Punto 3 de §21: bloque `geboartdev/icono` y sprites autoalojados

#### 2.3.1 Origen de los SVG (herramientas, no tema)

- Se añaden como **dependencias de desarrollo** de `<tools>` (versiones exactas, como H11): **`lucide-static`** (SVG sueltos de Lucide, ISC) y **`simple-icons`** (SVG de marcas, CC0 1.0). La versión de cada una es la última estable en npm el día de F14; se fija exacta en `package.json` y se anota en `readme.txt`. No se publican en el tema ni hay `node_modules` en `<tema>` (`budget.test`, "sin dependencias de tiempo de ejecución").
- Script nuevo **`<tools>/scripts/build-icons.mjs`** (Node, sin red; se ejecuta a mano y su salida se versiona en el tema):
  1. Lee la lista cerrada `<tools>/fixtures/iconos.json` (los unos 55 nombres de UX §14, más `contrast` para el modo medio). **Falla** si un nombre no existe en la versión fijada de Lucide (detecta renombres).
  2. Genera `<tema>/assets/icons/sprite.svg`: un `<symbol id="i-<nombre>" viewBox="0 0 24 24">` por icono, con `fill="none"`, `stroke="currentColor"`, **`stroke-width="1.5"`**, `stroke-linecap="round"` y `stroke-linejoin="round"`, optimizado con `svgo` (ya en desarrollo).
  3. Genera `<tema>/assets/icons/mascaras/<nombre>.svg` para los iconos que se pintan con CSS (lista cerrada en §2.4.3), con trazo negro y sin color literal de marca.
  4. Genera `<tema>/assets/icons/stack.svg` **solo** con los logos cuyo registro de verificación (§2.3.3) sea `permitido`, con `fill="currentColor"`.
  5. Escribe el manifiesto `<tema>/assets/icons/iconos.json` (`{ "lucide": { "version": "…", "nombres": [...] }, "stack": { "version": "…", "nombres": [...] } }`), que leen `render.php`, el editor y las pruebas.
  6. Copia los textos de licencia: `assets/icons/LICENSE` (ISC oficial de Lucide, sin la línea propia actual) y `assets/icons/LICENSE-simple-icons.md` (CC0 1.0 con la nota de marcas).

#### 2.3.2 Bloque dinámico `geboartdev/icono` (5.º bloque del tema, sin build)

- Carpeta `<tema>/blocks/icono/`: `block.json` (`apiVersion: 3`, `render: file:./render.php`, `style: file:./style.css`, `editorScript` plano sin JSX), `render.php`, `editor.js`, `editor.asset.php` y `style.css`. Se registra en el bucle de `inc/setup.php` junto a los otros 4.
- Salida: `<span class="gad-icono gad-icono--<tamaño>[ gad-icono--circulo][ gad-icono--stack]"><svg width="<t>" height="<t>" aria-hidden="true" focusable="false"><use href="<GAD_URI>/assets/icons/<sprite>.svg?ver=<GAD_VERSION>#i-<nombre>"></use></svg></span>`.
- Con `etiqueta` no vacía: el `svg` lleva `role="img"` y `aria-label`; sin ella, `aria-hidden="true"` (caso normal: el texto acompaña siempre).
- [Seguro] El sprite es del mismo origen, así que `<use href>` externo funciona y se cachea una sola vez para todo el sitio.
- Editor: `ComboboxControl` con la lista del manifiesto (pasada con `wp_add_inline_script`), `SelectControl` de tamaño y set, y `ToggleControl` de círculo. La vista previa del editor pinta el mismo `<svg><use>`.
- Contrato en §5.1.

#### 2.3.3 Logos de stack: condiciones de marca

- Uso **nominativo**: monocromo en `text-muted`, 20 px, `aria-hidden` y **siempre** con el nombre en texto al lado; sin enlace a la marca y sin texto que sugiera patrocinio o alianza.
- Registro de verificación `<tools>/fixtures/stack-marcas.json`, una entrada por tecnología: `slug`, `nombre`, `version_simple_icons`, `url_guia` (guía de marca o política de marcas del titular), `fecha_verificacion`, `resultado` (`permitido` | `solo-texto`) y `motivo`. `build-icons.mjs` solo incluye las `permitido`.
- Valores iniciales:

| Tecnología | Valor inicial | Motivo |
|---|---|---|
| WordPress, PHP, Python, JavaScript, TypeScript, Docker, Linux | `pendiente` → se verifica en F14 | Se lee la política de marcas de cada titular. Si exige permiso para el logo o prohíbe el uso en sitios comerciales de terceros, pasa a `solo-texto` |
| Amazon Web Services | **`solo-texto`** | El icono ya no está en Simple Icons [Probable] (§0.2) |
| Cloudflare | `pendiente`; **`solo-texto` si la guía exige permiso escrito** | [Especulando] su guía de marca restringe el uso del logo |
| LLMs y RAG | Icono Lucide `brain-circuit` | Sin logo de proveedor (UX B1) |

- Regla de duda: **si hay duda, solo texto** (decisión 5). No requiere decisión del dueño.

### 2.4 Punto 4 de §21: catálogo de estilos de bloque y CSS por archivo

#### 2.4.1 Mecánica

- Se registran en `inc/setup.php` (arreglo `$estilos`), con la etiqueta en español legible para el editor (no `ucfirst` del slug: se añade un mapa `slug → etiqueta`).
- Cada archivo CSS se carga con **`wp_enqueue_block_style`** para su bloque, en el front y en el editor, y **solo** si el bloque aparece en la página. [Probable] Las variaciones de un mismo bloque no se pueden cargar por separado (el núcleo condiciona por bloque, no por variación), así que el presupuesto de §7 cuenta todas las hojas.
- Solo `var()` de tokens; 0 colores, familias o tamaños de letra literales (`no-hardcoded.test`).
- **Alias de compatibilidad (por qué 1.1.0 es menor):** los estilos retirados dejan de estar registrados (no salen en el editor), pero sus reglas CSS se conservan como alias hasta 2.0.0, para que el contenido ya guardado (borradores, partes editadas en el Editor del sitio) no se rompa.

#### 2.4.2 Catálogo

| Bloque | Archivo (`assets/css/blocks/`) | Estilos registrados (nuevos en **negrita**) | Alias CSS sin registrar | Dónde se usan |
|---|---|---|---|---|
| `core/group` | `group.css` | `hero` (redefinido: banda base + retícula D9 + brillo), `tarjeta`, `aviso`, `aviso-emergencia`, **`banda-base`**, **`banda-superficie`**, **`banda-marca`**, **`bento`**, **`celda`**, **`celda-marca`**, **`celda-quiebre`**, **`tarjeta-destacada`**, **`tarjeta-compacta`**, **`tarjeta-si`**, **`icono-titulo`**, **`carrusel-movil`**, **`stack-fila`** | `banda` → `banda-marca`; `franja` → `tarjeta` | Todas las bandas y componentes de UX §3.2 |
| `core/group` | `group-diagramas.css` | `terminal` (redefinido, D2), **`panel-plano`** (D9), **`navegador`** (marco de proyecto), **`documento`** (mockup de Cómo trabajo), **`diagrama-capas`** (D3) | — | B1, B3, B4, B7a, Proyectos, Cómo trabajo |
| `core/group` | `group-indice.css` | **`indice`** (convertido en `nav` por el filtro, §2.6) | — | Servicios y FDE |
| `core/columns` | `columns.css` | **`sticky-split`**, **`escalera`** (D4), **`con-indice`** (3/9 en ≥ 1280) | `franja` | Fichas de Servicios, B5a, páginas con índice |
| `core/paragraph` | `paragraph.css` | `eyebrow`, **`chip-prueba`**, **`chip-inicio`** | `gad-lead` → tamaño `lead` | Hero, B5a, cabeceras de página |
| `core/list` | `list.css` | `chips`, `check`, `cruz`, `numerada`, **`timeline`**, **`flujo`** (D6b), **`alcance`** (D1), **`stack`**, **`severidad`** (D8), **`marca-blanca`** (D7), **`casillas`** | `cinta` → `stack`; `franja-pasos` → `timeline` | B1, B3, B6, B7b, B8b, Cómo trabajo, Servicios, Para agencias |
| `core/table` | `table.css` | `scroll`, **`semaforo`** (D5), **`destacada`** | — | SLA, comparativa FDE, informe de ejemplo |
| `core/details` | `details.css` | `faq` (redefinido), **`ver-mas`** | — | Todo el revelado |
| `core/separator` | **`separator.css`** (nuevo) | **`barra`** | — | B10 |
| `core/button` | `button.css` | `primario`, `secundario`, `marca`, `enlace` (**cambia**: texto `text` + "→" y subrayado; deja de ser naranja) | — | Todos |
| `core/quote` | `quote.css` | `destacada` (pasa al tamaño `statement` con comillas en `accent-text`) | — | Entradas |
| `core/query`, `core/post-template` | `query.css` | (sin estilos nuevos; rejilla de marcos y carrusel de B7a) | — | B7a, Proyectos, blog |
| `geboartdev/icono` | `blocks/icono/style.css` (vía `block.json`) | — | — | Iconos |

- **No se registran** (cambios frente a la lista de UX §21.4): `core/table` `flujo` (los escenarios usan una sola estructura de lista, §2.7). Se añade `core/columns` `con-indice` (necesario para el índice lateral, §2.7).
- Clases utilitarias sin registrar (se escriben en "Clase CSS adicional" de los patrones), en `base.css`: `gad-rotulo`, `gad-nota`, `gad-microcopy`, `gad-precio-texto`, `gad-numero` (decorativo, el filtro le añade `aria-hidden`), `gad-eje` (eje de D1, el filtro le añade `aria-hidden`) y `gad-reticula`.
- **Tamaños nuevos:** la tipografía de `statement`, `lead` y `cifra` (peso, interlínea, tracking y `tabular-nums`) se aplica en `base.css` sobre las clases de preset `has-statement-font-size`, `has-lead-font-size` y `has-cifra-font-size`, con los valores de `custom.gad.type.*`.
- **Hero (B1):** el primer tramo del H1 se marca con `<mark>` **sin** estilo en línea (el formato "Resaltado" del editor añade `rgba` en línea, que `no-hardcoded` rechaza); el color sale de `.is-style-hero h1 mark`. `strong` y `strong em` toman `text` y `accent-text` por CSS.

#### 2.4.3 Iconos pintados con CSS (máscaras)

Para los iconos que no pueden ser un bloque (dentro de un párrafo, en `summary`, en viñetas o en nodos de lista): `mask-image: url("../../icons/mascaras/<nombre>.svg")` con `background-color: currentColor` o un token. Lista cerrada: `plus`, `check`, `x`, `arrow-right`, `arrow-up-right`, `badge-check`, `file-text`, `shield-check`, `stethoscope`, `list-ordered`, `git-branch`, `check-check` y `handshake`. Cada archivo ≤ 1 KB, del mismo origen y en caché.

### 2.5 Punto 5 de §21: presets de `theme.json`

| Ruta | Cambio | Valores |
|---|---|---|
| `settings.typography.fontSizes` | +6 (de 15 a 21) siguiendo la convención actual (preset fluido + preset `-mobile` fijo) | `statement`: `size 3rem`, `fluid {min 1.75rem, max 3rem}` · `statement-mobile`: `1.75rem`, `fluid:false` · `lead`: `1.25rem`, `fluid {min 1.125rem, max 1.25rem}` · `lead-mobile`: `1.125rem`, `fluid:false` · `cifra`: `4rem`, `fluid {min 2.75rem, max 4rem}` · `cifra-mobile`: `2.75rem`, `fluid:false` |
| `settings.spacing.spacingSizes` | +3 (de 8 a 11), fluidos con `clamp()` entre 360 y 1280 px | `seccion-aire`: `clamp(3.5rem, 2.5217rem + 4.3478vw, 6rem)` (56 → 96 px) · `seccion-modular`: `clamp(3rem, 2.4130rem + 2.6087vw, 4.5rem)` (48 → 72) · `seccion-detalle`: `clamp(2.5rem, 2.1087rem + 1.7391vw, 3.5rem)` (40 → 56). `section-pad-y` se conserva como alias (MASTER §4) |
| `settings.spacing` | Habilitar el padding con presets | `padding: true`, `customSpacingSize: false` (el dueño elige la densidad sin valores libres; H9) |
| `settings.custom.gad.type` | +6 entradas | `statement` 600 / −0.02em / 1.125 · `statement-mobile` 600 / −0.02em / 1.214 · `lead` 400 / 0 / 1.5 · `lead-mobile` 400 / 0 / 1.556 · `cifra` 700 / −0.02em / 1 · `cifra-mobile` 700 / −0.02em / 1 |
| `settings.custom.gad.mode.<modo>` | +1 por modo | `reticula`: oscuro y medio = `var(…border-subtle)`; claro = `rgba(0,104,132,.10)` (MASTER §2.4, regla 3) |
| `settings.custom.gad.common` | +1 | `brillo`: `rgba(0,104,132,.16)` (Orient al 16 %) |
| `settings.custom.gad.layout` | +4 | `indice-movil: 44px` · `scroll-padding-indice: 140px` (96 + 44) · `icono-circulo: 48px` · `icono-circulo-lg: 56px` |
| `settings.custom.gad.motion` | +1 | `entrada`: `duration 500ms`, `distance 16px`, `curve cubic-bezier(0.16, 1, 0.3, 1)` (UX §3.3). `fade-in-up` no se toca |

- `modes.css` añade el mapeo, solo con `var()`, de `--gad-banda-base`, `--gad-banda-superficie`, `--gad-banda-marca`, `--gad-color-reticula` y `--gad-color-panel` (contextual: el panel lee una variable que fija cada banda, MASTER §2.4).
- [Seguro] `tokens-master.test` compara `theme.json` con el fixture extraído de MASTER. Las claves `reticula`, `brillo`, `layout.*` nuevas y `motion.entrada` no están en la tabla normativa de MASTER v1.1 (§11). **Tarea UX-1:** el diseño UX añade esas filas a MASTER §11.2 (errata v1.1.1, sin cambios de valor) antes de F13; si no llega, el fixture las admite como `[Derivado]` con referencia a este ADR.

### 2.6 Punto 6 de §21: filtro de render y JS mínimo

#### 2.6.1 Filtro `render_block` (módulo nuevo `inc/render.php`)

Un único filtro con `WP_HTML_Tag_Processor` [Seguro, núcleo ≥ 6.2]. Solo actúa sobre bloques con una clase de la tabla; el resto sale sin tocar. Es idempotente: no duplica un atributo que ya exista. El nombre accesible sale del **nombre del bloque en la Vista de lista** (`attrs.metadata.name`), que el dueño puede editar sin código. Si falta, se usa el valor por defecto.

| Selector (bloque + clase) | Cambio en el HTML | Nombre por defecto |
|---|---|---|
| `core/group` + `is-style-carrusel-movil` (y `core/post-template` con esa clase) | `role="region"`, `tabindex="0"` y `aria-label` | "Contenido desplazable" (las pruebas exigen `metadata.name` en todos los carruseles de los patrones) |
| `core/group` + `is-style-indice` | La etiqueta exterior pasa de `div` a **`nav`** (solo la primera etiqueta de apertura y la última de cierre, tras comprobar que el HTML empieza por `<div` y termina en `</div>`) y se añade `aria-label` | "En esta página" |
| `core/list` + `is-style-alcance`, `marca-blanca`, `severidad` o `flujo` | `aria-label` en la lista | D1: "Hasta dónde llega cada modelo de trabajo" · D7: "Tu cliente te conoce a ti. Solo me comunico a través de ti." · D8: "Primera respuesta por severidad" · D6b: "Problema, intervención y resultado esperado" |
| Cualquier bloque con la clase `gad-eje` o `gad-numero`, o `core/group` + `is-style-diagrama-capas` | `aria-hidden="true"` | — |

- [Probable] `core/group` no admite `nav` en `tagName`, por eso el filtro la sustituye. Alternativas descartadas en §4.
- El filtro no imprime texto nuevo, no lee la petición y no usa datos del usuario: no amplía la superficie de ataque.

#### 2.6.2 JS: solo lo que el CSS y el HTML no resuelven (dentro de `theme.js`)

| Función | Qué hace | Sin JS |
|---|---|---|
| `iniciarIndice()` | `IntersectionObserver` sobre las secciones que enlaza el `nav.is-style-indice`; pone `aria-current="true"` en el enlace de la sección visible | Enlaces de ancla normales, sin estado activo |
| `iniciarRegiones()` (ampliada) | Además de las tablas, recorre los carruseles: quita `tabindex` cuando el contenedor no desborda (≥ 768 px, donde es rejilla) y lo repone al volver a desbordar (`matchMedia('(min-width: 768px)')` con su evento `change`) | Todos los carruseles enfocables (solo una parada de Tab de más en escritorio) |

Todo lo demás es CSS sin JS:
- terminal D2: secuencia de 3 líneas con `animation-delay` dentro de `html.js` y `prefers-reduced-motion: no-preference`;
- entrada de bandas B2-B9, barras de D1, capa activa de D3, línea de tiempo de B6 y barra de progreso de FDE: `animation-timeline: view()` o `scroll()` dentro de `@supports`;
- carruseles: `scroll-snap` (las flechas desplazan de forma nativa con el contenedor enfocado);
- apertura de `details`: `::details-content` dentro de `@supports`.

**Se retiran:**
- `topologia.js` y su botón de pausa: el hero nuevo es la retícula D9 con el brillo (UX B1), y la animación del hero es la terminal. Se borran `topologia.js`, su encolado en `inc/assets.php` y la clase `gad-hero__red`. Los SVG `red-*.svg` se borran si no quedan referencias. [Probable] Es coherente con la UX (B1 no menciona el canvas) y con "1-2 animaciones por pantalla". Es reversible.
- La cinta animada y su pausa (ya era estática; `cinta` queda como alias).

Presupuesto en §7.

### 2.7 Punto 7 de §21: demás puntos

| # §21 | Decisión |
|---|---|
| **7. Escenarios (B7b)** | **Una sola estructura**: `core/group is-style-carrusel-movil` con 3 `core/group is-style-tarjeta`, cada una con rótulo, H3, `core/list is-style-flujo` y su `core/details is-style-ver-mas`. En ≥ 1280, el contenedor pasa a `display: grid` de 4 columnas y cada tarjeta usa `grid-template-columns: subgrid` para alinear "Escenario · Problema → Intervención → Esperado" como filas de tabla. Sin texto duplicado; la semántica sigue siendo de lista. [Seguro] `subgrid` es Baseline desde 2023 |
| **8. `core/post-content` dentro de `core/details`** | Vía principal: `core/details is-style-ver-mas` › `core/post-content` dentro de `core/post-template`. [Probable] funciona (el bloque toma `postId` del contexto del bucle). **T0-c** lo confirma en Playground. **Plan B** si falla: un párrafo dentro del `details` vinculado con `core/post-meta` a la meta `gad_detalle` (contrato en §5.4) |
| Datos del CPT para B7a | `supports` añade `excerpt` (extracto = "Qué me enseñó"). Meta nueva `gad_url` (URL del sitio) vinculada con `core/post-meta` al botón "Ver el sitio ↗". El chip "Sitio web" es `core/post-terms` de `gad_tipo_proyecto` con la clase `gad-chip`. Sin imagen: isotipo del tema sobre `panel-plano` con `alt=""` (MASTER §9.2) |
| **9. Medición de altura** | Prueba nueva `altura.spec.mjs` (§8.2). Contrato de ids de banda en §5.5 |
| **10. Aviso de emergencias** | [Seguro] Una sola fuente: la parte `parts/aviso-emergencias.html` (H3). Se reescribe con el texto fijo de copy v3 §1.2 y el diseño de UX §3.2. El patrón `aviso-emergencias` sigue siendo solo la referencia a la parte. Igual para `secundarios` (B5b) y `banda-cta` (B10) |
| Índice de anclas (Servicios y FDE) | `core/columns is-style-con-indice` (3/9) en ≥ 1280: la columna 3 lleva el `core/group is-style-indice` con `position: sticky` (top 96 px) y la columna 9, las secciones. Por debajo de 1280: las columnas se apilan y el índice pasa a barra horizontal fija bajo la cabecera, de 44 px, con scroll propio. `scroll-padding-top` de 140 px con `html:has(.is-style-indice)`. **Consecuencia visual:** dentro de la columna de 9 las bandas alternas no llegan al borde; se presentan como paneles con radio `lg` y los fondos alternos. [Probable] aceptable; la QA visual de G1b lo confirma |
| Bento (B2) | `core/group` con layout `grid` (`columnCount: 4`) y `columnSpan`/`rowSpan` en las celdas [Probable, núcleo ≥ 6.6]. `is-style-bento` reescribe la rejilla a 2 columnas en 768 y a lista de filas en 360 con selectores `.is-style-bento.is-layout-grid` (más específicos que la clase de contenedor que genera el núcleo). El orden del DOM no se altera |
| Cabeceras de página (base + D9) | `core/group is-style-hero` (estilo redefinido) |
| Patrones de la portada | Los 13 patrones actuales se reagrupan en **10 patrones de banda** (`portada-hero`, `portada-problema`, `portada-fde`, `portada-pilares`, `portada-oferta` = servicios + secundarios, `portada-proceso`, `portada-prueba` = proyectos + escenarios, `portada-encaje` = compromisos + para-ti, `faq-portada` y `banda-cta`). Se actualiza la receta `168-inicio.json`. Los patrones antiguos que ya no use ninguna receta se borran |

---

## 3. Stack visual y UI

| Eje | Decisión | Justificación |
|---|---|---|
| **Librería de componentes UI** | **Ninguna** (igual que ADR 002). Bloques núcleo + el catálogo de §2.4 + 5 bloques dinámicos propios. Se descartan FlyonUI, DaisyUI, Shadcn, Mantine, Ant Design y Tremor | Sitio B2B de contenido; una librería rompería H-02 (tokens únicos) y el presupuesto |
| **Primitivas Baseline (HV-FE-001)** | `<details>` (revelado), `scroll-snap` (carruseles), `position: sticky` (índice y sticky-split), `subgrid` (escenarios), `:has()` (scroll-padding), `animation-timeline` y `::details-content` solo dentro de `@supports` | Sin JS de terceros |
| **Iconografía vectorial** | **Lucide** (ISC), sprite autoalojado con trazo de 1,5 px + máscaras CSS; **Simple Icons** (CC0) solo para logos de stack verificados | Decisión 5; sin CDN |
| **Visualización de datos** | **Ninguna** (no hay métricas publicables). Los "diagramas" D1-D9 son HTML semántico con CSS | UX §2 y §13 |
| **Layout shell** | Sin cambios: cabecera fija (80/64 px) con logo, menú, GTranslate, selector de 3 modos y CTA; pie de 4 columnas (2 compactas en móvil, palanca L4). Contenedor de 1280 px. **No aplican** la barra lateral fija ni el Bento Grid de panel; el bento se usa solo como composición editorial en B2 y en Para agencias | Sitio de marketing |
| **Autorización explícita de dependencias** | **En el tema:** solo archivos estáticos con licencia (Plus Jakarta Sans OFL, sprite Lucide ISC, sprite de stack CC0 con verificación de marca). 0 paquetes de tiempo de ejecución, 0 plugins y 0 CDN. **En desarrollo (`<tools>/package.json`, versiones exactas):** se autoriza a frontend-dev a añadir `lucide-static` y `simple-icons`. Coste: $0 | Requiere la aprobación del ADR |

---

## 4. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| `core/accordion` para FAQ y checklist | Panel cerrado con `inert` desde el servidor: sin JS no es operable [Probable]; carga la Interactivity API; HV-FE-001 (§0) |
| Mezclar `core/accordion` (grupos) y `core/details` (sueltos), como proponía la UX | Dos componentes con el mismo fin, dos hojas, JS solo para una parte y una prueba sin JS que falla en los grupos |
| `core/tabs` | Excluido por la decisión 4 y la UX; el diseño no lo necesita |
| Iconos como `<svg>` en el contenido de los patrones | El contenido guardado sin `unfiltered_html` elimina `<svg>` (H10); no editable |
| Iconos solo con `mask-image` y una clase CSS por icono | El dueño no podría elegir el icono desde el editor sin escribir clases; 55 reglas CSS más. Se usa solo para los 13 iconos fijos de §2.4.3 |
| Sprite en línea en cada página (`<svg>` oculto en el `<body>`) | Unos 20 KB más de HTML en cada página y sin caché entre páginas |
| Librería de iconos en JS (`lucide` con `createIcons`) o CDN | JS en tiempo de ejecución, parpadeo de iconos y CDN prohibido |
| Variaciones de estilo en `theme.json` (`styles.blocks.*.variations`) en lugar de CSS | No expresan pseudoelementos, contadores, `@supports`, `subgrid` ni `scroll-snap`; los diagramas los necesitan |
| Carga condicional por variación (encolar la hoja desde el filtro de render al ver la clase) | Más complejo y fuera del contrato pedido (`wp_enqueue_block_style`). Queda como **palanca P-CSS** si se supera el presupuesto de §7 |
| `aside` o `section` con `role="navigation"` para el índice | `role="navigation"` no está permitido en `aside`; `section` con ese rol duplica landmarks. Se sustituye la etiqueta en el filtro |
| `core/navigation` para el índice | Carga su JS (Interactivity API) y está pensado para menús del sitio, no anclas |
| Dos variantes de escenarios (tabla + tarjetas) | Duplica el texto y obliga a editarlo dos veces (UX §B7b) |
| Mantener `topologia.js` | 3 KB de JS y una animación continua más en el primer viewport; el hero nuevo no lo usa |
| Logos de AWS y Cloudflare sin verificar | Riesgo de marca; la decisión 5 exige verificar antes y la regla de duda es "solo texto" |
| Reescribir los borradores borrando y creando de nuevo (`drafts.mjs` tal cual) | Cambian los ids y las URL de vista previa ya entregadas al dueño; se pierden las revisiones |
| Actualizar los borradores por la interfaz (copiar y pegar) | No reproducible, sin respaldo ni verificación; 8 páginas |

---

## 5. Contratos

JSON Schema draft-07. Errores de la REST nativa: `{ "code": string, "message": string, "data": { "status": int } }`.

### 5.1 Bloque `geboartdev/icono` (atributos de `block.json`)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/icono-attrs.v1",
  "type": "object",
  "additionalProperties": false,
  "required": ["nombre"],
  "properties": {
    "nombre":   { "type": "string", "pattern": "^[a-z0-9-]{1,40}$", "default": "check" },
    "set":      { "type": "string", "enum": ["lucide", "stack"], "default": "lucide" },
    "tamano":   { "type": "integer", "enum": [16, 20, 24, 32, 40], "default": 24 },
    "circulo":  { "type": "boolean", "default": false },
    "etiqueta": { "type": "string", "maxLength": 60, "default": "" }
  }
}
```

- `supports`: `html: false`, `className: true`, `color: false`, `typography: false` (el color se hereda de `currentColor`).
- `render.php` valida de nuevo cada atributo: `nombre` debe existir en el manifiesto para el `set` indicado; `tamano` en el enum; `etiqueta` con `esc_attr`; URL con `esc_url`.
- **Nombre desconocido, set sin sprite o manifiesto ilegible:** devuelve una cadena vacía (no se pinta) y, con `WP_DEBUG`, registra un aviso. En el editor se muestra un marcador "Icono no disponible".
- No llama a la red ni a la base de datos (solo lee el manifiesto local, cacheado en una variable estática por petición).

### 5.2 Filtro de render (`inc/render.php`)

Contrato de comportamiento (lo verifica `render-filter.test.mjs` con el WordPress simulado de `tests/unit/fake-wp.mjs`):

| Entrada | Salida esperada |
|---|---|
| `core/group` con `is-style-carrusel-movil` y `metadata.name = "Tres pilares"` | La primera etiqueta lleva `role="region" tabindex="0" aria-label="Tres pilares"` |
| El mismo bloque con `aria-label` ya presente | Sin duplicados (idempotente) |
| `core/group` con `is-style-indice` | `<nav … aria-label="En esta página">…</nav>`; el resto del HTML es idéntico byte a byte |
| `core/group` con `is-style-indice` cuyo HTML no empieza por `<div` | Sin cambios (y aviso con `WP_DEBUG`) |
| `core/list` con `is-style-severidad` sin `metadata.name` | `aria-label="Primera respuesta por severidad"` |
| Elemento con la clase `gad-eje` o `gad-numero` | `aria-hidden="true"` |
| Cualquier otro bloque | Sin cambios |

### 5.3 `drafts.mjs --actualizar` (operaciones; responsable: backend-dev)

Uso:

```
node ops/drafts.mjs --actualizar --backup <AAAA-MM-DD> [--solo <slug>] [--incluir-editados] [--confirm]
```

Sin `--actualizar`, el comportamiento actual no cambia (crea y omite los existentes).

**Precondiciones** (se comprueban todas **antes** de la primera escritura; si una falla en cualquier borrador, termina con código 1 sin escribir nada):

1. Existe `<tools>/migrate/borradores.json`, la lista blanca de ids esperados: `{ "inicio": 8144, "portafolio": 8145, "contratar": 8146, "sobre-mi": 8147, "servicios": 8148, "como-trabajo": 8149, "forward-deployed-engineer": 8150, "para-agencias": 8151 }`.
2. `GET /wp/v2/pages?slug=tema-borrador-<slug>&status=any&context=edit` devuelve **exactamente 1** página.
3. Su `id` coincide con la lista blanca y **no** está en `PAGINAS_PUBLICADAS` ni en `BORRADORES` (8104-8110) de `lib.mjs`.
4. `status === "draft"` y `slug` empieza por `tema-borrador-` (comprobación literal, no por prefijo de búsqueda).
5. `build-pages.mjs` construye la receta sin errores (bloques balanceados, 1 H1, anclas y cadenas prohibidas).
6. **Borrador editado a mano:** si `modified_gmt` es más de 120 s posterior a `date_gmt`, se marca como "editado tras crearse" y el script aborta, salvo con `--incluir-editados` (el respaldo de cada borrador se guarda en todos los casos).
7. `--backup <fecha>` es obligatorio con `--confirm`. La carpeta `<workspace>/backups/geboartdev/<fecha>/borradores/` no debe contener ya un `<id>.json` (no se sobrescriben respaldos).

**Dry-run (por defecto):** por borrador, imprime `id`, slug, `status`, `modified_gmt`, la marca "editado tras crearse", la longitud y el SHA-256 del contenido actual y del nuevo, y "sin cambios" si coinciden. No escribe nada, ni siquiera respaldos.

**Con `--confirm`:**
1. Escribe `<workspace>/backups/geboartdev/<fecha>/borradores/<id>.json` con la respuesta completa de `context=edit` (incluye `content.raw`, `title.raw`, `modified_gmt` y `meta`) y su SHA-256 en `manifest.json`.
2. `POST /wp/v2/pages/<id>` con la carga de §5.3.1, **una página cada vez**.
3. Relee con `context=edit` y comprueba: `status` sigue en `draft`, `slug` sin cambios y SHA-256 de `content.raw` igual al del marcado nuevo.
4. Se salta los borradores "sin cambios".

**Salida distinta de 0 si:** falla cualquier precondición; `401` (parada inmediata, como `lib.mjs`); `4xx` o `5xx` en la escritura (aborta sin reintentar, los borradores ya escritos quedan escritos y respaldados); la verificación posterior no coincide.

**Vuelta atrás de los borradores:** `drafts.mjs --restaurar --backup <fecha> [--confirm]` reescribe `content` desde `borradores/<id>.json` con las mismas precondiciones 2-4. WordPress guarda además una revisión por actualización [Probable, si `WP_POST_REVISIONS` no está desactivado].

#### 5.3.1 Carga de la actualización (lista blanca)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/draft-update.v1",
  "type": "object",
  "required": ["content"],
  "additionalProperties": false,
  "properties": {
    "content": { "type": "string", "minLength": 20, "description": "marcado de bloques de build-pages.mjs" }
  }
}
```

No se envían `status`, `slug`, `title`, `template`, `parent`, `date` ni `meta`. Respuestas: `200` (página actualizada), `400 rest_invalid_param`, `401 rest_not_logged_in`, `403 rest_cannot_edit`, `404 rest_post_invalid_id`, `403/406` del WAF y `5xx`.

### 5.4 Metas del CPT `gad_proyecto` (responsable: backend-dev)

`register_post_meta('gad_proyecto', <clave>, { single: true, type: 'string', show_in_rest: true, sanitize_callback, auth_callback: current_user_can('edit_post', $id) })`.

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/proyecto-meta.v1",
  "type": "object",
  "additionalProperties": false,
  "properties": {
    "gad_url":     { "type": "string", "format": "uri", "pattern": "^https://", "maxLength": 200 },
    "gad_detalle": { "type": "string", "maxLength": 2000, "description": "solo si falla T0-c (plan B de §2.7)" }
  }
}
```

- Saneado: `esc_url_raw` con solo `https` para `gad_url`; `sanitize_textarea_field` para `gad_detalle`. La salida por binding pasa por el escape del núcleo (`esc_url` en `url` y `esc_html` en `content`).
- `supports` del CPT: se añade `excerpt` y `custom-fields` (necesario para editar metas en el panel y para los bindings).
- `seed-projects.mjs`: el esquema `geboartdev/proyecto-create.v1` del ADR 002 admite además `excerpt` (string ≤ 160) y `meta.gad_url`.
- Errores: `400 rest_invalid_param` (URL no `https`), `401`, `403 rest_cannot_edit`.

### 5.5 Ids de banda de la portada (contrato con las pruebas)

| Banda | `id` (ancla del grupo exterior) | Secciones dentro (`<section>` con su H2) | Techo escritorio / móvil (px) |
|---|---|---|---|
| Cabecera | `.gad-header` (selector) | — | 80 / 64 |
| B1 | `inicio` | (el propio grupo es `section`, con el H1) | 680 / 1.050 |
| B2 | `problema` | 1 | 700 / 1.350 |
| B3 | `fde` | 1 | 620 / 1.200 |
| B4 | `pilares` | 1 | 480 / 700 |
| B5 | `banda-oferta` (`div`) | `servicios`, `presencia-digital` | 980 / 2.150 |
| B6 | `proceso` | 1 | 360 / 650 |
| B7 | `banda-prueba` (`div`) | `proyectos`, `escenarios` | 1.050 / 1.500 |
| B8 | `banda-encaje` (`div`) | `compromisos`, `para-ti` | 720 / 1.350 |
| B9 | `preguntas` | 1 | 460 / 720 |
| B10 | `contacto-final` | 1 | 400 / 560 |
| Pie | `footer` (selector) | — | 300 / 620 |
| **Página completa** | `document.documentElement.scrollHeight` | — | **≤ 7.000 / ≤ 12.000** |

Las anclas que enlazan otras páginas (`#servicios`, `#presencia-digital`, `#proyectos`, `#escenarios`, `#compromisos`, `#para-ti`) se conservan en las secciones interiores.

---

## 6. Seguridad

- **Escape:** `render.php` del bloque `icono` usa `esc_attr` (clases y etiqueta) y `esc_url` (URL del sprite); el filtro de render solo añade atributos con `WP_HTML_Tag_Processor::set_attribute` (que escapa) y valores procedentes de `metadata.name` o de constantes; el cambio `div` → `nav` es una sustitución de etiqueta sin contenido nuevo.
- **Validación de entradas:** atributos del bloque validados por `block.json` y de nuevo en el servidor contra el manifiesto (lista cerrada); metas del CPT con `sanitize_callback` y `auth_callback`; ningún dato de `$_GET` o `$_POST` nuevo.
- **Autorización:** sin endpoints REST propios. Las metas solo las escribe quien puede editar el proyecto (`capability_type: page`).
- **Sin dependencias externas:** 0 peticiones a terceros iniciadas por el tema; sprites, máscaras y fuentes son del mismo origen; los SVG no contienen `http` salvo el `xmlns`; prueba estática y de integración (§8).
- **SVG de terceros:** se generan con un script propio desde paquetes fijados y se optimizan con `svgo` (sin `<script>`, sin `on*`, sin `<foreignObject>` ni referencias externas); `iconos.test` lo comprueba.
- **Operaciones:** `drafts.mjs --actualizar` hereda de `lib.mjs` el User-Agent `gad-theme-ops/1.0`, `redact()`, la parada en el primer 401 y el dry-run por defecto; lista blanca de ids y de campos; respaldo antes de escribir; verificación después. Las credenciales siguen en `<repo>/.env` (ignorado).
- **Marcas:** uso nominativo de logos de stack solo tras verificar la guía de cada titular (§2.3.3); por defecto, texto.
- **Gobernanza nivel 3 (compuertas humanas):**
  - **G0-003:** aprobación de este ADR y de las 2 dependencias de desarrollo ($0).
  - **G1 (1.1.0):** subir el zip `geboartdev-1.1.0.zip` sustituyendo el tema inactivo (sin activar).
  - **G1c (nueva):** autorizar `drafts.mjs --actualizar --backup <fecha> --confirm` sobre 8144-8151 tras revisar el dry-run.
  - **G1b':** el dueño revisa la vista previa rediseñada.
  - G2-G4 sin cambios (ADR 002). Gasto: $0.

---

## 7. Presupuestos de rendimiento

Los mide `budget.test.mjs` (gzip nivel 9) y, en navegador, `rendimiento.spec.mjs`.

| Recurso | 1.0.0 | **1.1.0** | Motivo |
|---|---|---|---|
| CSS propio del tema (todas las hojas de `assets/css` + `blocks/icono/style.css`, concatenadas) | ≤ 18 KB gzip | **≤ 26 KB gzip** | +40 estilos y 9 diagramas. [Probable] Estimación de 20-24 KB. Si se supera: palanca P-CSS (§4) antes de subir el límite |
| CSS del tema que llega a la portada (medido en navegador) | — | **≤ 24 KB gzip** | Lo que paga el visitante |
| Script en línea del `<head>` | ≤ 1 KB | **≤ 1 KB** (sin cambios) | — |
| `theme.js` | ≤ 6 KB gzip | **≤ 6 KB gzip** | Entran `iniciarIndice()` y la ampliación de `iniciarRegiones()` (unos 0,6 KB) |
| `topologia.js` | ≤ 3 KB gzip | **0 (se borra)** | §2.6.2 |
| **JS propio total por página** | ≤ 10 KB | **≤ 7 KB gzip** | — |
| Módulos de la Interactivity API cargados por el tema | — | **0** en las 11 URL de prueba | Sin `core/accordion` ni `core/navigation` |
| jQuery | 0 | **0** | — |
| `sprite.svg` (Lucide) | — | **≤ 24 KB sin comprimir y ≤ 7 KB gzip** | Unos 56 símbolos |
| `stack.svg` | — | **≤ 12 KB sin comprimir** | Hasta 8 logos |
| `mascaras/*.svg` | — | **≤ 13 archivos de ≤ 1 KB cada uno** | §2.4.3 |
| Fuentes | ≤ 2 WOFF2, ≤ 130 KB | **Sin cambios** | No hay pesos nuevos (700 ya está en la variable) |
| Peso total del tema en la portada (sin imágenes de contenido ni plugins) | ≤ 200 KB | **≤ 200 KB** (sin cambios) | — |
| HTML de la portada | — | **Solo registro** (gzip) en la nota de QA | Los acordeones añaden el texto de la v2.3 al HTML; sin línea base, no es una meta todavía |
| Lighthouse móvil, LCP, INP y CLS | ADR 002 §7.2 | **Sin cambios** (Rendimiento ≥ 90; LCP < 2,5 s; INP < 150 ms como objetivo; CLS < 0,1) | El H1 sigue siendo el LCP y no se anima |

- Reglas de movimiento: solo `transform` y `opacity`; 1-2 animaciones activas por pantalla; todo con `prefers-reduced-motion: reduce` queda en el estado final.

---

## 8. Pruebas

### 8.1 Unitarias (`node --test`, sin red)

| Archivo | Cambio | Comprueba |
|---|---|---|
| `theme-json.test.mjs` | Actualizar | 21 tamaños (6 nuevos con la convención fluido + `-mobile`), 11 espaciados (los 3 `seccion-*` con `clamp()`), `spacing.padding: true` y `customSpacingSize: false`, `custom.gad.type` con las 6 entradas nuevas, `reticula` en los 3 modos, `brillo`, `layout.*` y `motion.entrada` |
| `tokens-master.test.mjs` | Actualizar el fixture | Con MASTER v1.1(.1) |
| `contrast.test.mjs` | Ampliar | Todos los pares de MASTER §2.6 en los 3 modos, calculados desde `theme.json`, incluidos los dos extremos del degradado de marca con `white`, `paper` y el hover (#1F7A93). Los 3 pares prohibidos de §2.5 deben **fallar** el umbral (prueba de que la regla está bien escrita) |
| `no-hardcoded.test.mjs` | Ampliar el alcance | Incluye `blocks/icono/*` y los SVG de `assets/icons` (solo `currentColor` o negro de máscara; 0 hex) |
| `budget.test.mjs` | Actualizar límites | §7: CSS ≤ 26 KB, `topologia.js` inexistente, sprites y máscaras, 0 `jquery` |
| **`iconos.test.mjs`** (nuevo) | — | El manifiesto existe y coincide con los `<symbol>`; cada `geboartdev/icono` de patrones y partes usa un nombre del manifiesto; `stroke-width="1.5"` en todos; 0 `<script>`, `on*`, `foreignObject` o `href` externo; existen `LICENSE` y `LICENSE-simple-icons.md`; `stack.svg` solo contiene entradas `permitido` de `stack-marcas.json` |
| **`estilos-bloque.test.mjs`** (nuevo) | — | Cada `is-style-*` usado en patrones, partes y plantillas está registrado para ese bloque en `setup.php` (o es un alias de §2.4.2); cada estilo registrado tiene al menos una regla en su hoja; los alias tienen regla; ningún patrón usa un alias |
| **`render-filter.test.mjs`** (nuevo) | — | Contrato de §5.2 |
| `patterns.test.mjs` | Ampliar | 0 `wp:accordion` y 0 `wp:tabs`; cada carrusel con `metadata.name`; la portada tiene los ids de §5.5; 0 `<svg>` y 0 `style="` en los patrones; `<mark>` sin estilo en línea |
| `recipes.test.mjs` | Actualizar | Receta nueva de la 168 (10 bandas); anclas requeridas de ADR 002 más las de §5.5 |
| **`copy-v3.test.mjs`** (nuevo) | — | Fixture `<tools>/fixtures/copy-v3.json` con los H1, H2, precios, SLA, teléfono, CTA y textos de aviso de copy v3: deben aparecer literales en el marcado construido de cada página. Precio, SLA, teléfono y CTA **nunca** dentro de un `wp:details` |
| `forbidden-strings.test.mjs` | Sin cambios | 0 coincidencias de las listas de ADR 002 §8.4 |
| `ops.test.mjs` / `ops-flujos.test.mjs` | Ampliar | `drafts --actualizar` con `fetch` simulado: dry-run sin POST ni respaldo; aborta sin escribir si un borrador es `publish`, tiene otro slug, otro id, 0 o 2 resultados, está en 8104-8110 o en las publicadas, o fue editado (sin `--incluir-editados`); carga solo con `content`; respaldo antes del POST; verificación posterior; 401 detiene; `--restaurar` |
| `php-escape.test.mjs` y `lint-php.mjs` | Sin cambios de regla | Cubren `inc/render.php` y `blocks/icono/render.php` |
| Cabecera del tema | Ampliar `templates.test` o `revision.test` | `style.css` y `readme.txt` con `Requires at least: 6.9`, `Version`/`Stable tag` 1.1.0 iguales a `GAD_VERSION` |

### 8.2 Integración (Playwright contra Playground)

**Matriz:** WordPress **7.1** (completa) y **6.9** (estado HTTP, sin JS, axe en el modo oscuro y altura de la portada).

| Prueba (archivo) | Qué comprueba |
|---|---|
| **`altura.spec.mjs`** (nuevo) | Portada en 1440×900 y 390×844, en los **3 modos** (por `localStorage` con `addInitScript`), con `reducedMotion: 'reduce'`, `document.fonts.ready`, todos los `details` cerrados y sin widgets de terceros: **`scrollHeight` ≤ 7.000 (escritorio) y ≤ 12.000 (móvil)**; la altura de cada banda de §5.5 (`getBoundingClientRect().height`) ≤ su techo; diferencia entre modos ≤ 2 %. Escribe la tabla de alturas en `test-results/altura.json` para la nota de QA |
| `axe.spec.mjs` | 0 violaciones (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`) en las 11 URL de ADR 002 **más /forward-deployed-engineer/, /para-agencias/ y /sobre-mi/**, en los 3 modos, con los `details` cerrados **y** abiertos (se abren todos por script antes de un segundo análisis) |
| **`contraste.spec.mjs`** (nuevo) | axe marca como "incompleto" el texto sobre degradados: para cada elemento de texto dentro de `.is-style-banda-marca` y `.is-style-celda-marca` se calcula el contraste contra los **dos** extremos del degradado (≥ 4,5:1, o ≥ 3:1 si es texto grande); ningún texto ni trazo con el color de `accent`/`accent-text` dentro de esas bandas (salvo el fondo del botón primario); `accent-text` no aparece sobre `control` en el modo medio |
| **`movimiento.spec.mjs`** (nuevo) | Con `reducedMotion: 'reduce'`: `document.getAnimations()` sin animaciones en curso de más de 0,01 ms; las 3 líneas de la terminal visibles desde el inicio; barras de D1 y línea de tiempo de B6 en su estado final; bandas con opacidad 1 y sin transformación. Con `no-preference`: el H1 no se anima (LCP) |
| `estado-y-estructura.spec.mjs` | Ampliar: 1 H1; un H2 por `<section>`; el índice es un `nav` con nombre en Servicios y FDE; `aria-current` cambia al desplazarse; cada carrusel es una región con nombre, enfocable en 390 px y sin `tabindex` en 1440 px |
| **Sin JS** (`javaScriptEnabled: false`) | Todo el texto visible; cada `summary` abre y cierra su `details` con clic y con Enter; carruseles con scroll nativo; enlaces del índice operables; ningún `inert` en la página |
| **Peticiones** | En Playground (sin plugins de terceros), 0 peticiones a hosts distintos de `127.0.0.1:9400` en todas las URL y modos; 0 peticiones a `interactivity` o a `view` de bloques del núcleo en la portada; el sprite se pide una sola vez por navegación |
| `modos-y-responsive.spec.mjs` | Sin scroll horizontal de página a 320, 360, 390, 768, 1024, 1280 y 1440 px (los carruseles desbordan dentro de su región) |
| Precios (ADR 002) | Sin cambios: el importe de cada "Cotizar" coincide con el de la tarjeta |
| **Proyectos (T0-c)** | La ficha de B7a muestra extracto, botón "Ver el sitio" con `gad_url` y, dentro de "Ver más", el contenido del proyecto (o la meta `gad_detalle` en el plan B) |

---

## 9. Versionado y borradores

### 9.1 Versión 1.1.0 (SemVer menor)

- Es menor porque añade funciones (bloque `icono`, estilos, presets) y **no rompe** el contenido existente: los estilos retirados siguen como alias CSS (§2.4.1).
- Archivos: `style.css` (`Version: 1.1.0`, `Requires at least: 6.9`), `readme.txt` (`Stable tag: 1.1.0`, `Requires at least: 6.9`, changelog 1.1.0 y licencias de Lucide con su versión y de Simple Icons con la nota de marcas), `functions.php` (`GAD_VERSION`, que también versiona la URL del sprite) y `screenshot.png` regenerada.
- README del repositorio: entrada 1.1.0 (tarea de qa-engineer, Definition of Done).
- `build:zip` → `<repo>/dist/geboartdev-1.1.0.zip`. Subida en **G1** con "Reemplazar el actual por el subido" (el tema sigue inactivo).

### 9.2 Impacto en los borradores 8144-8151

| Hecho | Consecuencia |
|---|---|
| [Seguro] Los 8 borradores contienen el marcado de 1.0.0 (patrones con copy v2.2/v2.3 y estilos antiguos) | Con el zip 1.1.0 subido se verían con estilos nuevos sobre estructura vieja (los alias evitan roturas, pero no es el diseño aprobado). Hay que reescribir su `content` |
| [Seguro] `drafts.mjs` actual los omite (H4) | Se añade `--actualizar` (§5.3) |
| [Probable] Con Hello activo, el editor de bloques no conoce `geboartdev/icono` ni los estilos nuevos | **No se editan los borradores en el editor mientras Hello esté activo**; solo se revisan con `wp_theme_preview`. Se anota en el runbook |
| [Seguro] Las URL de vista previa (`?page_id=<id>&preview=true&wp_theme_preview=geboartdev`) no cambian | El dueño reutiliza la lista de [[Implementacion - tema WordPress FDE]] |
| Las 3 nuevas (8149-8151) y Sobre mí (8147) cambian de estructura | Recetas actualizadas en F20 |

Secuencia: F11-F21 y Q5 en verde → **G1** (subir 1.1.0) → `drafts.mjs --actualizar --backup <fecha>` (dry-run, salida en la nota de implementación) → **G1c** (OK del dueño sobre ese dry-run) → `--confirm` → verificación → Q6 → **G1b'**.

---

## 10. Plan de implementación

Orden estricto; cada tarea cierra con evidencia en la nota de implementación o de QA.

| # | Tarea | Responsable | Depende de | Hecho cuando |
|---|---|---|---|---|
| G0-003 | Aprobación de este ADR y de las 2 dependencias de desarrollo | Dueño | — | OK en `Decisiones/` |
| UX-1 | Errata de MASTER (v1.1.1): filas de §11.2 para `reticula`, `brillo`, `layout.*` y `motion.entrada`; confirmar 500 ms / 16 px | Diseño UX | G0-003 | MASTER actualizado |
| T0-bis | En Playground con WP 6.9 y 7.1: **T0-a** `wp_enqueue_block_style` carga en el editor (iframe); **T0-b** HTML de `core/accordion` sin JS (registro); **T0-c** `core/post-content` dentro de `core/details` dentro de `core/post-template`; **T0-d** `columnSpan`/`rowSpan` del Grupo en rejilla; **T0-e** el filtro `div` → `nav` con el editor y el front | backend-dev y frontend-dev | G0-003 | Tabla de resultados en la nota de implementación |
| **F11** | `npx modern-web-guidance@latest search` para `details` y `::details-content`, `scroll-snap`, `animation-timeline`, `subgrid`, `:has()` e `interpolate-size` | frontend-dev | G0-003 | Notas registradas |
| **F12** | Versión 1.1.0 y `Requires at least: 6.9` en `style.css`, `readme.txt` y `functions.php` | frontend-dev | G0-003 | Prueba de cabecera en verde |
| **F13** | `theme.json` (§2.5) y mapeos de banda y panel en `modes.css`; tipografía de `statement`, `lead` y `cifra` en `base.css` | frontend-dev | UX-1 | `theme-json`, `tokens-master`, `contrast` y `no-hardcoded` en verde |
| **F14** | Iconos: dependencias `lucide-static` y `simple-icons` (versión exacta), `fixtures/iconos.json`, `fixtures/stack-marcas.json` con la verificación de cada guía de marca, `scripts/build-icons.mjs`, sprites, máscaras, manifiesto y licencias | frontend-dev | F12 | `iconos.test` en verde; registro de marcas completo |
| **F15** | Bloque `geboartdev/icono` (§2.3.2 y §5.1) y su registro en `setup.php` | frontend-dev | F14 | Unitarias del bloque, `php-escape` y `lint-php` en verde |
| **F16** | `inc/render.php` (§2.6.1 y §5.2), cargado desde `functions.php` | frontend-dev | T0-e | `render-filter.test` en verde |
| **F17** | CSS por archivo según el catálogo (§2.4.2): `group.css`, `group-diagramas.css`, `group-indice.css`, `columns.css`, `paragraph.css`, `list.css`, `table.css`, `details.css`, `separator.css`, `button.css`, `quote.css` y `query.css`; registro de estilos con etiquetas en español y alias; `editor.css` con la misma apariencia | frontend-dev | F13, F15 | `estilos-bloque`, `budget` (CSS) y `no-hardcoded` en verde |
| **F18** | `theme.js`: `iniciarIndice()` y ampliación de `iniciarRegiones()`; borrar `topologia.js`, su encolado, `gad-hero__red` y los SVG que queden sin uso | frontend-dev | F16 | `budget` (JS) en verde; prueba sin JS |
| **F19** | Patrones de la portada en 10 bandas (§2.7 y §5.5) con el texto literal de copy v3 y el detalle de la v2.3 en `details`; partes `aviso-emergencias`, `secundarios` y `banda-cta` rediseñadas; receta `168-inicio.json` | frontend-dev | F17, F18 | `patterns`, `recipes`, `copy-v3` y `forbidden-strings` en verde; `altura.spec` en verde en local |
| **F20** | Resto de páginas (UX §5-§12): Servicios y FDE con `con-indice`, Cómo trabajo, Sobre mí, Contratar, Para agencias, Proyectos (marcos de navegador), cabecera y pie (palanca L4), blog, entrada y 404; recetas | frontend-dev | F19, B4 | Las mismas pruebas para todas las recetas |
| **F21** | Si `altura.spec` falla: palancas L1 → L4 de UX §0, en ese orden, y registro de cada medida | frontend-dev | F19-F20 | `altura.spec` en verde en los 3 modos |
| B3 | `drafts.mjs --actualizar` y `--restaurar` (§5.3) + `migrate/borradores.json` | backend-dev | G0-003 | `ops` en verde |
| B4 | CPT: `excerpt`, `custom-fields`, metas `gad_url` (y `gad_detalle` solo si T0-c falla); `seed-projects.mjs` ampliado | backend-dev | T0-c | `php-escape`, `lint-php` y prueba de Proyectos en verde |
| Q5 | Pruebas de §8 (nuevas y actualizadas), matriz WP 6.9 / 7.1, fixture `copy-v3.json`; README del repositorio con la versión 1.1.0; DocBlocks del bloque y del filtro | qa-engineer | F21, B3, B4 | `npm --prefix tools/theme run test:all` en verde |
| G1 | Subir `geboartdev-1.1.0.zip` (reemplaza al inactivo, sin activar) | Dueño | Q5 | OK registrado |
| T2 | `drafts.mjs --actualizar --backup <fecha>` en dry-run; resultado en la nota de implementación | backend-dev | G1 | Dry-run limpio: 8 borradores, ninguno "editado tras crearse" (o la lista de los editados) |
| G1c | Autorizar la escritura sobre 8144-8151 | Dueño | T2 | OK registrado |
| T3 | `--confirm`, verificación posterior y lista de URL de vista previa | backend-dev | G1c | 8 borradores verificados por SHA |
| Q6 | QA sobre la vista previa en producción (criterios §11 que dependen del servidor: Yoast, GTranslate, Chatway, caché) y medida de altura en la vista previa | qa-engineer | T3 | Nota de QA APROBADO |
| G1b' | El dueño revisa la vista previa rediseñada | Dueño | Q6 | OK registrado; después sigue G2 del ADR 002 |

---

## 11. Criterios de aceptación para QA

**A. Versión y compatibilidad**
- `style.css`, `readme.txt` y `GAD_VERSION` en 1.1.0; `Requires at least: 6.9` en los dos primeros.
- La suite de integración pasa en WordPress 6.9 (subconjunto de §8.2) y 7.1 (completa).
- El contenido guardado con estilos retirados (`banda`, `cinta`, `franja`, `franja-pasos` y `gad-lead`) se sigue viendo correctamente.

**B. Altura de la portada (UX §0)**
- 1440×900: ≤ 7.000 px; 390×844: ≤ 12.000 px; en los 3 modos y con una diferencia entre modos ≤ 2 %.
- Cada banda de §5.5 dentro de su techo; tabla de alturas adjunta en la nota de QA.
- Ninguna sección ni ningún H2 de la copy v3 se perdió.

**C. Revelado**
- 0 `core/accordion` y 0 `core/tabs` en el tema y en las recetas.
- Todo `details` cerrado al cargar, salvo "Secretos y accesos" en Cómo trabajo.
- Sin JS: cada `details` se abre y se cierra con el ratón y con Enter.
- Precio, SLA, teléfono y CTA nunca dentro de un `details`.

**D. Iconos y marcas**
- Todos los iconos salen del sprite autoalojado; trazo de 1,5 px; decorativos con `aria-hidden`.
- Versión de Lucide fijada y anotada en `readme.txt`.
- Logos de stack: solo los `permitido` en `stack-marcas.json`, cada uno con URL de guía y fecha; AWS solo texto; siempre con el nombre visible.
- Licencias ISC y CC0 presentes.

**E. Estilos y tokens**
- Cada estilo del catálogo está registrado, tiene CSS y se ve igual en el editor y en el front.
- 0 valores literales fuera de `theme.json`.
- El dueño puede elegir `seccion-aire`, `seccion-modular` y `seccion-detalle` en el padding del Grupo, sin valores libres.

**F. Accesibilidad (3 modos)**
- axe: 0 violaciones en las 14 URL × 3 modos, con `details` cerrados y abiertos.
- Contraste sobre degradados verificado en los dos extremos; 0 naranja como texto o trazo sobre la banda de marca; 0 `accent-text` sobre `control` en el modo medio.
- Un H1 y un H2 por sección; el índice es un `nav` con nombre y marca `aria-current`.
- Carruseles: regiones con nombre, operables con el teclado en móvil y sin parada de Tab en escritorio.
- Foco visible (en la banda de marca, anillo `paper`); destinos táctiles ≥ 44×44.
- Revisión manual con NVDA en la portada, Servicios y Cómo trabajo.

**G. Movimiento**
- Con reduced motion: ninguna animación en curso; terminal, D1, D3 y la línea de tiempo en su estado final.
- El H1 no se anima; `topologia.js` ya no existe.

**H. Rendimiento**
- Presupuestos de §7 en verde.
- 0 peticiones externas del tema; 0 módulos de la Interactivity API en la portada; 0 jQuery.
- Lighthouse móvil con los objetivos de ADR 002 (registro hasta G3).

**I. Contenido**
- Texto visible literal de copy v3 (`copy-v3.test`) y detalle literal de la v2.3.
- 0 cadenas prohibidas (listas de ADR 002 §8.4).
- Precios 700/600/650 iguales en el texto y en los enlaces de WhatsApp.
- Aviso de emergencias idéntico en todas sus apariciones (una sola parte).

**J. Operación**
- `drafts.mjs --actualizar`: el dry-run no escribe nada; con `--confirm` solo cambia `content` de 8144-8151; los 8 siguen en `draft` con su slug; respaldo en `<workspace>/backups/geboartdev/<fecha>/borradores/`; SHA verificado.
- Páginas publicadas, 8104-8110, menús, `page_for_posts` y tema activo sin cambios (comparación con el respaldo).
- `--restaurar` probado en Playground.

**K. Documentación**
- README del repositorio y `readme.txt` con 1.1.0; DocBlocks en `inc/render.php` y en el bloque `icono`.
- Nota de QA en `<vault>/GeboArt.Dev/Proyectos/GeboArtDev/QA/QA - rediseno visual tema FDE.md`.

---

## 12. Riesgos y consecuencias

### 12.1 Riesgos

| # | Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|---|
| R1 | La portada supera 7.000 / 12.000 px | Media [Probable] | Alto (objetivo del encargo) | Techos por banda medidos en cada ejecución; palancas L1-L4 (F21) |
| R2 | El CSS supera 26 KB gzip | Media | Medio | Palanca P-CSS (carga por variación desde el filtro de render) antes de subir el límite |
| R3 | `core/post-content` no se renderiza dentro de `details` en el bucle | Baja [Probable] | Medio | T0-c; plan B con la meta `gad_detalle` |
| R4 | El filtro `div` → `nav` rompe con un HTML de grupo inesperado | Baja | Bajo | Comprobación de inicio y fin; si no cuadra, no toca nada; prueba unitaria |
| R5 | Una guía de marca prohíbe el logo después de publicarlo | Baja | Medio (marca) | Registro con fecha y URL; revisión en cada versión del tema; cambiar a `solo-texto` es un cambio de datos |
| R6 | Renombres de Lucide al actualizar la versión | Media | Bajo | Versión exacta; `build-icons.mjs` falla si falta un nombre |
| R7 | El dueño editó algún borrador durante G1b y `--actualizar` lo sobrescribe | Baja | Medio | Detección "editado tras crearse", aborto por defecto, respaldo y `--restaurar` |
| R8 | Editar los borradores con Hello activo deja bloques "no admitidos" | Media | Bajo | Regla del runbook: solo vista previa hasta G2 |
| R9 | `animation-timeline` o `::details-content` sin soporte en un navegador | Alta en algunos navegadores | Bajo | Todo dentro de `@supports`: estado final sin animación |
| R10 | Las bandas de Servicios y FDE dentro de la columna de 9 no llegan al borde | Seguro (consecuencia) | Bajo | Paneles con fondos alternos; validación visual en G1b' |
| R11 | MASTER sin la errata UX-1 hace fallar `tokens-master` | Media | Bajo | UX-1 antes de F13; fallback documentado en §2.5 |
| R12 | Contraste sobre el degradado mal evaluado por axe ("incompleto") | Alta | Medio | `contraste.spec.mjs` con los dos extremos |

### 12.2 Consecuencias

**Positivas:**
- La portada se lee por capítulos con un ancla visual por banda y sin perder copy.
- 0 JS nuevo de terceros: el JS propio baja de unos 10 KB a ≤ 7 KB por página.
- Todo sigue editable con bloques núcleo; los iconos se eligen desde el editor.
- Las mismas compuertas, la misma vuelta atrás y el mismo despliegue del ADR 002.

**Negativas:**
- 5 bloques dinámicos y un filtro de render que mantener.
- El CSS crece hasta unos 24 KB gzip, y las variaciones no se cargan por separado.
- Las preguntas frecuentes no llevan H3 en el disparador (es un `summary`).
- Alias CSS que hay que retirar en 2.0.0.
- 2 dependencias de desarrollo más y un registro de marcas que mantener.

### 12.3 Decisiones del dueño

| # | Decisión | Recomendación |
|---|---|---|
| A16 | Aprobar el ADR 003 y las dependencias de desarrollo `lucide-static` y `simple-icons` ($0) | Sí |
| A17 | **G1:** subir `geboartdev-1.1.0.zip` sustituyendo al 1.0.0 inactivo | Sí, después de Q5 |
| A18 | **G1c:** autorizar `drafts.mjs --actualizar --confirm` sobre 8144-8151, a la vista del dry-run | Sí, si el dry-run no marca borradores editados |
| A19 | Retirar el canvas `topologia.js` del hero (reversible) | Sí |
| — | Capturas de los 3 proyectos (P-5): dato pendiente, no bloquea; mientras tanto, el isotipo | — |

Nada más queda abierto para el dueño: el acordeón, el mínimo de WordPress, los logos dudosos (solo texto), los escenarios y el índice quedan resueltos aquí o por la decisión del 2026-12-08.

---

ADR listo para aprobación del dueño.

[[Proyectos/GeboArtDev/GeboArtDev]]


## Enmienda 1 (2026-12-09): tope de altura en escritorio
Se sustituye en §5.5, §8.2 (altura.spec), §11 (criterio B) y R1 el límite de portada de escritorio **≤ 7.000 px por ≤ 7.500 px**, medido a 1440×900 y a 1280×800 en los 3 modos. Móvil (≤ 12.000 px) no cambia. Razón: la decisión 15 de [[Decision - rediseno visual tema 2026-12-08]] (7.000 exigía comprimir la tipografía por debajo de MASTER). Palanca aplicada: L1 al 60 % de los tokens de padding de sección, sin tocar tamaños de letra. Los techos por banda siguen siendo orientativos.
