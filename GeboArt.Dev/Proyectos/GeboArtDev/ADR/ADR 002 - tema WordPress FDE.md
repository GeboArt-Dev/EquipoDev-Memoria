---
tipo: adr
proyecto: GeboArtDev
numero: 002
estado: propuesto-pendiente-aprobacion-del-dueno
fecha: 2026-11-30
enmiendas: [2026-12-01]
autor: architect
reemplaza: ADR 001
tags: [GeboArtDev, adr]
---

# ADR 002 - Tema WordPress FDE (block theme `geboartdev` desde la plantilla Stitch)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]]
Insumos: [[Spec - tema WordPress FDE]] · [[Decision - tema WordPress Stitch 2026-11-30]] (VINCULANTE) · [[UX - tema WordPress FDE]] · [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] · [[Copy - sitio FDE]] (v2.2) · [[Contexto - 2026-11-28 - inventario sitio para reposicionamiento FDE]] · [[ADR 001 - implementacion reposicionamiento FDE]] (cancelado, solo como referencia de hallazgos) · [[Implementacion - borradores FDE]]

**Diagnóstico.** La plantilla Stitch se convierte en un **block theme (FSE) propio, `geboartdev`**, con `theme.json` como única fuente de tokens, plantillas HTML, patrones por sección con el copy v2.2, estilos de bloque y 4 bloques dinámicos pequeños en PHP, sin paso de compilación. El contenido de las páginas pasa de Elementor a bloques nativos **en los mismos ids** (se conservan URL, metas de Yoast y señales SEO). El blog se renderiza con plantillas propias sin tocar sus 2.712 entradas. La activación se hace en una ventana con vuelta atrás a Hello Elementor en 10 minutos o menos, porque `_elementor_data` no se borra hasta retirar Elementor.

Convenciones de rutas (sin letras de unidad):
- `<repo>`: raíz del repositorio local del sitio (carpeta `GeboArtDev.com`, que es también la raíz web).
- `<tema>`: `<repo>/wp-content/themes/geboartdev/`.
- `<stitch>`: `<repo>/wp-content/themes/stitch_forward_deployed_engineer_portfolio/` (fuente; no se publica).
- `<tools>`: `<repo>/tools/theme/` (pruebas y operaciones).
- `<workspace>`: carpeta padre de `<repo>`; los respaldos van en `<workspace>/backups/geboartdev/<fecha>/`.
- `<vault>`: `$OBSIDIAN_VAULT_PATH`.

---

## 0. Pre-flight, grounding y hallazgos

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001**: primitivas nativas Baseline antes que JS de terceros, con LCP < 2,5 s e INP < 150 ms. Este ADR la aplica: `<details>` para FAQ, `<dialog>` para el menú móvil, radios nativos para el selector de modo y cero librerías de interfaz. Ninguna alternativa elegida coincide con un patrón invalidado.
- [Seguro] El repo no tiene un `CLAUDE.md` de proyecto con stack declarado. El stack lo fijan la decisión del 2026-11-30 (tema propio, se retira Elementor) y el código.
- [Seguro] No se ejecutó `npx modern-web-guidance@latest search` en esta sesión, porque el rol no tiene terminal. Queda como tarea F0 de frontend-dev, y el `legacy-scan` queda como criterio de QA.
- [Seguro] La consulta al grafo (`graph_query_related`) no está disponible en esta sesión. La memoria se consultó leyendo el índice [[Proyectos/GeboArtDev/GeboArtDev]] y las notas enlazadas.

### 0.1 Hallazgos verificados

| # | Hallazgo | Evidencia | Certeza |
|---|---|---|---|
| H1 | Producción usa **WordPress 7.1.5**. Están disponibles block themes maduros, Block Bindings, Live Preview de block themes, `<dialog>` y la Interactivity API | `<meta name="generator">` en el HTML anónimo de /blog/ del respaldo del 2026-11-29 | [Seguro] |
| H2 | **Elementor 4.4.2** en producción. `_elementor_data` y `_elementor_edit_mode` se escriben por REST sin mu-plugin (prueba de ida y vuelta en borrador desechable) | [[Implementacion - borradores FDE]] (T0 y T4) | [Seguro] |
| H3 | La caché de páginas de atec **solo se purga** con hooks de wp-admin (`after_switch_theme`, `activated_plugin`, `deactivated_plugin`, `wp_update_nav_menu`). **No se purga al guardar entradas, páginas, plantillas ni estilos globales**, porque el editor de bloques guarda por REST | `wp-content/plugins/atec-cache-apcu/atec-cache-apcu.php`, líneas 30-113 | [Seguro] |
| H4 | Los usuarios con sesión saltan la caché atec (`X-Cache: SKIP:LOGGED_IN`), así que la vista previa del dueño siempre está fresca | ADR 001 H4 | [Seguro] |
| H5 | Servidor LiteSpeed (bloque `LSCACHE` en `.htaccess`) sin el plugin LiteSpeed Cache | ADR 001 H5 | [Seguro] el bloque existe; [Probable] que no cachee HTML |
| H6 | `.htaccess` redirige a `http://no.access/` cualquier User-Agent con `python-requests`, `extract`, `grab`, `harvest` o `miner`. Las herramientas usan Node con el User-Agent `gad-theme-ops/1.0` | ADR 001 H6 | [Seguro] |
| H7 | Chatway se inyecta con `wp_enqueue_scripts`, así que funciona con cualquier tema que llame a `wp_head` y `wp_footer` | `chatway-live-chat/app/Assets.php`, línea 18 | [Seguro] |
| H8 | GTranslate 3.0.8 (gratuito) dibuja el selector con JS desde su CDN y lo inserta en el menú Main mediante el elemento `[gtranslate]` | `gtranslate/readme.txt` y `gtranslate.net/widgets/latest/lc.js` en el HTML del blog | [Seguro] |
| H9 | `<repo>/wp-content/themes/hello-elementor/header.php` lleva el script de Marker.io en la rama Production (commits `412d1384` y `634941ac`), pero **el HTML anónimo del sitio del 2026-11-29 no contiene `marker.io`** | grep en el respaldo HTML | [Seguro] el dato. [Probable] que Production **no se despliegue de forma automática**, o que el HTML estuviera en caché. Se verifica en T0 (sección 9.1) |
| H10 | La carpeta Stitch está **sin seguimiento** (`??` en git status) dentro de `wp-content/themes/`. Incluye **Gilroy sin licencia** (unos 90 archivos `.ttf`, `.woff` y `.eot`) y no tiene `style.css` | git status y Glob | [Seguro]. Un `git add .` la publicaría si hubiera despliegue automático |
| H11 | No hay Docker en la ruta por defecto (`Program Files/Docker`), ni Inkscape. Node sí está instalado (las herramientas de ADR 001 corren con `node --test`). PHP 8.1.29 se usó para `php -l` en [[Review - codigo FDE]]. **Enmienda 2026-12-01:** el lint del tema corre con PHP 8.2.x (8.2.36 en la revisión 3) y el mínimo del servidor es 8.2.35 (sección 13) | Glob y vault | [Seguro] Node; [Probable] sin Docker; [Probable] PHP en el PATH (no localizado por Glob) |
| H12 | El logo vectorial existe en `<stitch>/Logo GeboArt.Dev/Editable y PDF/` (`.ai` y `.pdf`). La primera página del PDF es el isotipo blanco con punto naranja sobre degradado Orient | Lectura del PDF | [Seguro] |
| H13 | El copy v2.2 aún dice "13 sitios publicados" (§1.7), una cifra que QA M1 retiró en el borrador 8104. Además, el microcopy "Formulario de 2 minutos" promete un formulario que no se publica en esta iteración | Copy §1.7, §1.1 y §4; [[QA - borradores FDE]] | [Seguro] |
| H14 | MASTER usa `html[data-mode]`; Stitch y este encargo usan `data-theme` | MASTER §2.2 y §11.1; `code.html` líneas 182-251 | [Seguro]. Se unifica en `data-theme` (sección 2.3) |

---

## 1. Contexto

Historias de [[Spec - tema WordPress FDE]] cubiertas: H-01 a H-15 (Must y Should), H-17 (Could, con más de 6 patrones). **H-16** (formulario de 16 campos) queda preparado pero **no se publica** sin decisión del dueño (sección 12.2, A8).

| Página o pieza | Id | Origen actual | Destino |
|---|---|---|---|
| Portada | 168 | Elementor | Bloques, con la plantilla `front-page` |
| Servicios | 560 | Elementor | Bloques, con `page` |
| Sobre mí | 420 | Elementor | Bloques, con `page` (la línea de tiempo se conserva por decisión del dueño, QA B2) |
| Contratar | 254 | Elementor | Bloques, con `page-contratar` |
| Proyectos | 2063 | Elementor | Bloques más un Query Loop del tipo `gad_proyecto`, con `page-portafolio` |
| Legales | 801, 820, 1129 | Elementor | Bloques, con `page-legal` |
| Páginas nuevas | `/forward-deployed-engineer/`, `/como-trabajo/`, `/para-agencias/` | Borradores Elementor 8108-8110 | Páginas nuevas en bloques. Los borradores van a la papelera |
| Blog | 5730 y 2.712 entradas | Página Elementor con widget de entradas; `page_for_posts=0` | 5730 pasa a ser la **página de entradas** (`page_for_posts=5730`) con la plantilla `home`. Las entradas no se tocan |
| Borradores | 8104-8110 | Elementor | Papelera tras el respaldo (decisión 4) |
| mu-plugin `gad-fde-bridge` | — | Nunca se subió | Cancelado. No se sube |

---

## 2. Decisión

### 2.1 Tipo de tema: **block theme (FSE) con 4 bloques dinámicos PHP sin build**

| Criterio | Block theme (elegido) | Tema clásico híbrido |
|---|---|---|
| El dueño edita el contenido sin código | Página por página con bloques y patrones; cabecera, pie, 404 y plantillas del blog en el Editor del sitio; tokens visibles en Estilos | Contenido con bloques igual, pero cabecera, pie, blog y 404 están en PHP: cada cambio pasa por desarrollo |
| Fidelidad al diseño | Igual: el CSS de los tokens es el mismo. Los patrones reproducen las secciones de Stitch | Igual |
| Tokens en un solo lugar | `theme.json` alimenta el editor y el front (H-02) y bloquea colores y tamaños libres | `theme.json` también sirve, pero las plantillas PHP tienden a llevar clases y estilos propios |
| Rendimiento | WordPress solo carga el CSS de los bloques usados (`should_load_separate_core_block_assets`) | Hay que cargar un CSS global o gestionar los recursos a mano |
| Vista previa sin activar | Live Preview nativa de block themes (Editor del sitio) y el parámetro `wp_theme_preview` | Customizer (en desuso) |
| Menús de Apariencia > Menús y `[gtranslate]` | Hace falta un bloque dinámico `geboartdev/menu` que llame a `wp_nav_menu()`. Con él funcionan las ubicaciones clásicas y los filtros de GTranslate | Nativo |
| Riesgo propio | Lo editado en el Editor del sitio se guarda en la base de datos y prevalece sobre los archivos (deriva) | Más código PHP de plantillas que mantener |

**Elección: block theme.** [Probable] Maximiza la productividad del dueño (H-03, H-04, H-17) y el rendimiento (H-11) con la misma fidelidad. El único hueco del block theme (menús clásicos y `[gtranslate]`) se cubre con un bloque dinámico de unas 40 líneas, y la deriva se controla con la sección 2.8.

- Slug y carpeta: **`geboartdev`**. Dominio de texto `geboartdev`. Prefijos: PHP `gad_`, CSS `--gad-`, bloques `geboartdev/`, opción `gad_ajustes`.
- Cabecera de `style.css`: `Theme Name: GeboArt.Dev`, `Requires at least: 6.8`, `Tested up to: 7.1`, `Requires PHP: 8.2.35` (**enmienda 2026-12-01**: antes decía 8.1; decisión del dueño que cierra M8, sección 13), `Version: 1.0.0`, `License: GPL-2.0-or-later`.
- **La carpeta Stitch se queda como fuente y no se publica:** se ignora en git y se recomienda moverla a `<workspace>/design-source/stitch/` (A3). Nunca se sube al servidor.

### 2.2 Diagrama del ciclo

```mermaid
flowchart TD
  A[T0 Pre-checks solo lectura<br/>versión PHP, despliegue, wp_theme_preview] --> B{G0 Dueño aprueba ADR 002<br/>y dependencias de desarrollo}
  B --> C[F1-F10 Tema en local<br/>tokens, modos, plantillas, patrones]
  B --> D[B1-B2 Ajustes, bindings, CPT, caché<br/>y herramientas ops]
  C --> E[Q1-Q2 Pruebas unitarias + integración<br/>Playground + Playwright + axe]
  D --> E
  E --> F[E1 Simulacro en Playground<br/>activación + rollback cronometrado]
  F --> G{G1 Subir zip sin activar<br/>OK del dueño}
  G --> H[Vista previa: Live Preview + wp_theme_preview<br/>borradores en bloques]
  H --> I{G1b Dueño aprueba la vista previa}
  I -->|Cambios| C
  I -->|OK| J{G2 Ventana de activación<br/>respaldo de hosting}
  J --> K[Desactivar HFE → activar tema → swap de páginas<br/>→ publicar 3 nuevas → página de entradas → menús → purga]
  K --> L[QA post-activación + smoke]
  L -->|Falla| R[Rollback ≤ 10 min a Hello Elementor]
  L -->|OK| M[Papelera 8104-8110 tras verificar respaldo]
  M --> N{G3 ≥ 14 días estable + escaneo 0<br/>desactivar addons y Elementor}
  N --> O{G4 ≥ 30 días: borrar plugins<br/>y Hello Elementor}
```

### 2.3 Tokens: `theme.json` como única fuente de valores

Todos los valores literales de MASTER (17 primitivas, los semánticos de los 3 modos, 15 estilos tipográficos, 8 espaciados, 5 radios, sombras por modo, 8 niveles de z-index, 3 movimientos y las constantes de layout) viven **solo** en `<tema>/theme.json`. Ningún otro archivo contiene un color, una familia o un tamaño literal (H-02).

| Bloque de `theme.json` | Contenido |
|---|---|
| `settings.color` | `custom:false`, `customGradient:false`, `defaultPalette:false`, `defaultGradients:false`, `defaultDuotone:false`. `palette`: una entrada por token semántico con `color: "var(--gad-color-<slug>)"` (slugs de MASTER §11.2: `bg`, `surface`, `control`, `text`, `text-muted`, `accent`, `on-accent`, `accent-text`, `brand`, `on-brand`, `border-subtle`, `border-strong`). `gradients`: `brand` → `var(--gad-gradient-brand)` |
| `settings.typography` | `customFontSize:false`, `defaultFontSizes:false`, `fluid:true`. `fontFamilies`: `plus-jakarta-sans` (con `fontFace` local), `gilroy` (vacío hasta tener licencia, sección 2.4) y `mono` (pila del sistema). `fontSizes`: los 15 estilos con `fluid.min` igual al token `-mobile` y `fluid.max` igual al de escritorio |
| `settings.spacing` | `defaultSpacingSizes:false`. `spacingSizes`: los 8 tokens de MASTER §4 |
| `settings.layout` | `contentSize: "72ch"`, `wideSize: "1280px"` |
| `settings.custom.gad` | `primitive.*` (17), `mode.oscuro.*`, `mode.medio.*`, `mode.claro.*` (todos los semánticos de MASTER §2.2, incluidos `border-subtle`, `header`, `scrim` y `shadow-sm/md/lg`), `radius.*` (5), `z.*` (8), `motion.*` (3: duración y curva), `layout.*` (cabecera 80/64, `scroll-padding` 96, `chat-safe-area` 96), `breakpoint.*` (640, 768, 1024, 1280). WordPress lo publica como `--wp--custom--gad--…` |
| `styles` | Raíz: `color.background` = `var(--gad-color-bg)`, `color.text` = `var(--gad-color-text)`, `typography.fontFamily` = **token de fuente** (sección 2.4). Elementos (h1-h6, enlace, botón) y bloques usan solo presets |
| `customTemplates` | `portada` (para previsualizar el borrador de la portada), `legal` (sin banda CTA) y `ancha` (sin cabecera de página) |
| `templateParts` | `header` (área header) y `footer` (área footer) |

**Modos (no existen en `theme.json`).** `<tema>/assets/css/modes.css` solo **mapea** referencias y no contiene ni un valor literal:

```css
/* Contrato ilustrativo: solo var(), nunca valores. */
html[data-theme="oscuro"] body { --gad-color-bg: var(--wp--custom--gad--mode--oscuro--bg); /* … un mapeo por token semántico */ }
html[data-theme="medio"]  body { --gad-color-bg: var(--wp--custom--gad--mode--medio--bg);  /* … */ }
html[data-theme="claro"]  body { --gad-color-bg: var(--wp--custom--gad--mode--claro--bg);  /* … */ }
@media (prefers-color-scheme: dark)  { html:not([data-theme]) body { /* mismo mapeo que oscuro */ } }
@media (prefers-color-scheme: light) { html:not([data-theme]) body { /* mismo mapeo que claro */ } }
```

- [Seguro] El selector `html[data-theme] body` funciona tanto si WordPress publica `--wp--custom--*` en `:root` como si lo hace en `body`: en el primer caso `body` las hereda y en el segundo están en el mismo elemento.
- **Atributo:** `data-theme` con los valores `oscuro`, `medio` y `claro` (H14). MASTER §2.2 y §11.1 deben cambiar `data-mode` por `data-theme`: es un cambio de nombre, no de valores (A1).
- Las sombras del modo claro y el `color-scheme` por modo también salen del mapeo.

### 2.4 Tipografía: un solo token

- **Por defecto: Plus Jakarta Sans autoalojada** (licencia OFL), en 2 archivos WOFF2 variables con subconjunto latino: `assets/fonts/plus-jakarta-sans/PlusJakartaSans-Variable.woff2` (pesos 400-700) y `PlusJakartaSans-Italic-Variable.woff2` (cursiva para `emphasis`), más `OFL.txt`. Se obtienen **una sola vez** del repositorio oficial de la fuente y se guardan en el tema. Nunca se piden a Google Fonts.
- `font-display: swap` en `fontFace`. **Preload solo de la redonda** (`<link rel="preload" as="font" type="font/woff2" crossorigin>`), impreso por `inc/assets.php` a partir de la familia que esté activa.
- **El token es `styles.typography.fontFamily`** de la raíz de `theme.json`, con el valor `var:preset|font-family|plus-jakarta-sans`. Todo el tema hereda de él: títulos, botones y bloques no declaran familia.
- **Cambio a Gilroy (solo con licencia web, A4):**
  1. Se copian 5 WOFF2 (400, 500, 600, 700 y 500 cursiva) a `assets/fonts/gilroy/` y se rellena el `fontFace` de la familia `gilroy`, que ya está declarada.
  2. Se cambia **ese único valor** a `var:preset|font-family|gilroy`, en `theme.json` o sin código desde Apariencia > Editor > Estilos > Tipografía.
  3. El preload sigue al token automáticamente.
- Mono: pila del sistema, 0 KB (MASTER §3.1). Se retiran Instrument Serif y JetBrains Mono (MASTER, pendiente de P-2).

### 2.5 Estructura de archivos

```
<tema>/
  style.css                 cabecera del tema; sin reglas
  theme.json                ÚNICA fuente de tokens
  functions.php             solo require de inc/*
  readme.txt                licencias (OFL, ISC), changelog y versión
  screenshot.png            1200×900, captura de la portada
  inc/
    setup.php               soportes, ubicaciones de menú, estilos de bloque, categorías de patrones, editor-style
    assets.php              encolado, preload de fuente, script de modo en el <head>, presupuestos
    modes.php               filtro language_attributes (data-theme por defecto), meta color-scheme
    settings.php            Ajustes > GeboArt.Dev (opción gad_ajustes)            [backend-dev]
    bindings.php            fuente Block Bindings geboartdev/ajustes               [backend-dev]
    cpt-proyecto.php        CPT gad_proyecto + taxonomía gad_tipo_proyecto         [backend-dev]
    query-filters.php       filtro ?tipo= del Query Loop de proyectos              [backend-dev]
    cache.php               purga atec/LiteSpeed al guardar contenido del tema     [backend-dev]
    integrations.php        Yoast (migas), GTranslate, Pojo, Marker.io opcional    [backend-dev]
  templates/
    front-page.html         portada (página 168)
    page.html               página genérica (Servicios, Sobre mí y las 3 nuevas)
    page-portafolio.html    Proyectos (/portafolio/, jerarquía por slug)
    page-contratar.html     Contratar (/contratar/, sin banda CTA)
    page-legal.html         legales (plantilla personalizada "Legal")
    page-portada.html       igual que front-page; solo para previsualizar el borrador de la portada
    page-ancha.html         página sin cabecera de página (landings futuras)
    index.html              respaldo universal
    home.html               /blog/ (página de entradas 5730)
    single.html             entrada
    archive.html            categoría, etiqueta, autor y fecha
    search.html             resultados y sin resultados
    404.html
  parts/
    header.html             logo + menú + GTranslate + selector + CTA + menú móvil (<dialog>)
    footer.html             4 columnas + legales + firma
    post-meta.html          categoría · fecha · autor (reutilizada en home, archive, single y search)
  patterns/                 un archivo por sección; solo marcado de bloques (sección 2.6 y prueba en 8.2)
  blocks/                   bloques dinámicos sin build: block.json + render.php + editor.js (JS plano, sin JSX)
    menu/                   wp_nav_menu() por ubicación
    selector-modo/          fieldset con 3 radios nativos
    logo/                   SVG del tema según el modo
    proyectos-filtro/       enlaces ?tipo= (solo si hay 2 o más tipos con casos)
  assets/
    css/base.css            reset, layout, tipografía, foco y utilidades (solo var())
    css/modes.css           mapeo data-theme → tokens (solo var())
    css/blocks/*.css        estilos por bloque (wp_enqueue_block_style, se cargan solo si el bloque aparece)
    css/editor.css          ajustes del editor
    js/mode-head.js         fuente del script en línea del <head> (≤ 1 KB)
    js/theme.js             menú <dialog>, pausa de la cinta, cabecera al hacer scroll, filtro de proyectos (defer)
    js/topologia.js         canvas decorativo (Should; solo ≥ 768 px, tras load, sin reduced motion)
    fonts/plus-jakarta-sans/ y fonts/gilroy/ (vacía con LEEME.txt hasta tener licencia)
    brand/                  logo-horizontal-blanco.svg, logo-horizontal-color.svg, isotipo-color.svg, site-icon-512.png, og-default.png
    icons/sprite.svg        subconjunto de Lucide (ISC) + LICENSE
```

**Logo en SVG (H12, A5).**
1. **Vía preferida, la del dueño:** en Illustrator, con el `.ai`, Archivo > Exportar > Exportar para pantallas > SVG, por mesa de trabajo (Horizontal 07 color y 15 blanco, Isotipo 05, Mínima 08). Ajustes: "Estilo: atributos de presentación", **texto convertido a contornos**, "Reducir tamaño" activado y recortado al contenido.
2. **Vía sin Illustrator:** Inkscape portable (descomprimir, sin instalar) desde la línea de comandos, por página del PDF:
   `inkscape "GeboArt.Dev Logo.pdf" --pdf-page=<n> --pdf-poppler --export-type=svg --export-plain-svg --export-text-to-path --export-area-drawing -o logo-<variante>.svg`
3. Optimización: `npx svgo@3 --multipass logo-*.svg` (caché de npx, no global).
4. Verificación: comparación visual con los PNG de `Horizontal/` al 100 % y al 400 %. Cada SVG debe pesar ≤ 8 KB, sin `<image>` embebido ni `<text>`, y el punto naranja debe ser `#FF7B00`, el único color literal permitido fuera de `theme.json`, porque es gráfico de marca (MASTER §9.2).
5. Mientras tanto: WebP recortado desde el PNG de 4722 px (Horizontal 15 y 07). Nunca las URL de Google que usa Stitch.

**Desviación de H-02 (A6):** el logo se sirve desde el tema y no desde la Biblioteca de medios. WordPress bloquea la subida de SVG y habilitarla exige un plugin de saneado, que ADR 001 ya descartó. La Biblioteca de medios sí se usa para el icono del sitio (PNG de 512 px) y la imagen OG por defecto (Yoast).

### 2.6 Contenido: copy v2.2 → patrones y bloques editables

**Regla.** Los patrones son la **plantilla de partida**: al insertarlos, el contenido se copia a la página y el dueño lo edita como bloques normales. Lo que se repite en varias páginas va en **patrones sincronizados** (`wp_block`), que se editan una vez y cambian en todas partes. Los datos de contacto, los precios y los enlaces de WhatsApp salen de **Ajustes > GeboArt.Dev** mediante Block Bindings, así que se cambian en un solo lugar (H-03, H-06).

#### 2.6.1 Mapa de secciones (portada, página 168, copy §1)

| Copy | Patrón (`geboartdev/…`) | Bloques | Datos vinculados |
|---|---|---|---|
| §1.1 Hero | `portada-hero` | grupo `is-style-hero` › párrafo `is-style-eyebrow` · H1 (énfasis con `<em>`) · subtítulo · apoyo · botones (`is-style-primario` → /contratar/, `is-style-secundario` → /como-trabajo/) · microcopy · microprueba · grupo `is-style-terminal` con el rótulo "Ejemplo ilustrativo" · lista `is-style-cinta` (tecnologías) | — |
| §1.2 Problema | `portada-problema` | H2 · párrafos · rejilla de 5 grupos `is-style-tarjeta` · dato de Veracode con enlace · cierre | — |
| §1.3 Qué es un FDE | `portada-fde` | columnas 2 · lista numerada `is-style-numerada` (4 rasgos) · cita `is-style-destacada` · botón · nota pequeña | — |
| §1.4 Pilares | `portada-pilares` | columnas 3 `is-style-franja` (con divisores) · H3, promesa, qué hago y lista "Cómo lo compruebas" | — |
| §1.5 Servicios FDE | `portada-servicios` | rejilla de 4 tarjetas · H3, resultado, entregable, precio y botón · "No sé por dónde empezar" · botón | — |
| §1.5 Secundarios | `secundarios` (**sincronizado**) | 3 tarjetas · precio · botón "Cotizar …" · grupo `is-style-aviso-emergencia` con el enlace `tel:` · nota | `precio_seo`, `precio_sem`, `precio_websafe`, `wa_cotizar_seo`, `wa_cotizar_sem`, `wa_cotizar_websafe`, `telefono_tel`, `telefono_texto` |
| §1.6 Proceso | `portada-proceso` | lista numerada `is-style-franja-pasos` (5) · botón | — |
| §1.7 Proyectos | `portada-proyectos` | H2 · párrafo · Query Loop `gad_proyecto` (3, por `menu_order`, alternando lados por CSS) · botón · lista en línea de 11 proyectos + aviso de no respaldo | — |
| §1.7 Escenarios | `portada-escenarios` | 3 tarjetas, cada una con el rótulo visible "Ejemplo ilustrativo" | — |
| §1.7 Compromisos | `portada-compromisos` | H2 · 6 tarjetas (2×3) · botón · trayectoria **sin "13 sitios"** (H13, A7) | — |
| §1.8 Para quién | `portada-para-ti` | columnas 2 · listas `is-style-check` y `is-style-cruz` · botón de agencias | — |
| §1.9 FAQ | `faq-portada` | H2 · 9 `core/details` `is-style-faq` (la primera abierta) | — |
| §1.10 CTA final | `banda-cta` (**sincronizado**) | grupo `is-style-banda` (degradado de marca) · H2 · texto · botones (primario y WhatsApp) · microcopy · bloque de agencias | `wa_enlace` |

#### 2.6.2 Resto de páginas

| Página | Patrones en orden | Notas |
|---|---|---|
| Servicios 560 (§2) | `pagina-cabecera` · `servicios-paquete` ×4 (anclas `auditoria-de-produccion`, `blindaje`, `despliegue-embebido`, `operacion-responsable`; tabla de severidades `is-style-scroll`) · `secundarios` (sincronizado) · `servicios-cierre` · `banda-cta` | Precios por binding (H-06: 0 discrepancias) |
| Sobre mí 420 (§3) | `pagina-cabecera` · prosa · lista "Lo que hago" · herramientas `is-style-chips` · trayectoria (línea de tiempo del borrador 8106 convertida a lista o tabla, sin CSS global) · `contacto-global` · `banda-cta` | Sin nombre propio ni foto |
| Contratar 254 (§4) | `pagina-cabecera` · columnas 5/7: `canal-directo` (sincronizado) + `contratar-elige` (3 botones: agenda, WhatsApp, llamada) · `contratar-pasos` · `aviso-emergencias` (sincronizado) · notas de plazo y NDA | Sin formulario por defecto. Sin "Este formulario toma unos 2 minutos" (A7) |
| Proyectos 2063 | `pagina-cabecera` · bloque `geboartdev/proyectos-filtro` · Query Loop `gad_proyecto` (clase `gad-proyectos`) · otros proyectos + aviso · `canal-directo` | Sin KPI, bitácora ni cupos |
| /forward-deployed-engineer/ (§5) | `pagina-cabecera` · prosa · tabla comparativa `is-style-scroll` (fila FDE con `is-style-destacada`) · cita · `portada-pilares` · `faq` (4) · `banda-cta` | — |
| /como-trabajo/ (§5B) | `pagina-cabecera` · tabla de fases · listas · `aviso-emergencias` · checklist (`#checklist`) · tarjetas "Ejemplo ilustrativo. Datos ficticios." (`#ejemplo-informe`, `#ejemplo-adr`) · `#alcance-y-limites` · `#sla` (tabla) · NDA · `faq` (5) · `banda-cta` | Las anclas son el atributo `anchor` del H2 |
| /para-agencias/ (§5C) | `pagina-cabecera` · rejillas de tarjetas · `franja-pasos` · tabla de paquetes · `faq` (4) · `banda-cta` con CTA "Hablar de mi agencia" | — |
| Legales 801, 820, 1129 | Texto actual de los widgets Text Editor de Elementor, escrito como HTML (bloque Clásico) → "Convertir en bloques" en el editor (1 clic por página) | Índice de anclas si tienen más de 4 H2 |

Patrones genéricos para H-17 (al menos 6): `pagina-cabecera`, `franja-pasos`, `rejilla-tarjetas`, `faq`, `banda-cta`, `aviso`, `tabla-precios`, `ficha-proyecto`. También se registran como **patrones de creación de página** (`blockTypes: core/post-content`) para que aparezcan al crear una página nueva.

#### 2.6.3 Proyectos (CPT `gad_proyecto`)

- `public:false`, `show_ui:true`, `show_in_rest:true` y `supports: title, editor, thumbnail, page-attributes`. No crea URL nuevas, no entra en los sitemaps de Yoast y no compite con /portafolio/.
- Plantilla de bloques del editor: H3 "Qué hice", "Qué puedes verificar" y "Qué me enseñó", con un párrafo cada uno, y botón "Ver el sitio" (enlace externo con el aviso "se abre en una pestaña nueva"). La imagen destacada es la captura (con `alt` obligatorio en QA). La taxonomía `gad_tipo_proyecto` alimenta los filtros, y el orden sale de `menu_order`.
- Se cargan 11 proyectos (lista del copy §1.7, sin personas), 3 de ellos con ficha completa. Las URL salen del respaldo de la 2063, **sin el U+200B**.
- Las métricas y el "inspector de arquitectura" quedan **fuera de esta iteración** (UX §4.1: sin datos reales no se muestran). El modal se podrá añadir con `<dialog>` si el dueño carga datos verificados.

#### 2.6.4 Blog (2.712 entradas, sin cambiar su contenido)

- `home.html` (/blog/), `archive.html`, `single.html` y `search.html` usan `core/query`, `core/post-template`, `core/post-content` y la parte `post-meta`. Paginación con `core/query-pagination`, que respeta "Entradas por página".
- `single.html` incluye las migas `yoast-seo/breadcrumbs` (si Yoast no está, no pinta nada), etiquetas, `core/post-navigation-link` en los dos sentidos, `core/comments` (respeta si los comentarios están abiertos) y el CTA suave como patrón `cta-blog` desactivable.
- CSS de prosa en `css/blocks/post-content.css`: 72ch, `overflow-wrap:anywhere`, `img,video,iframe{max-width:100%;height:auto}`, tablas y `pre` con scroll propio, y el H1 dentro del contenido de WP Automatic degradado visualmente a H2 (UX §4.5). **El HTML de las entradas no se toca.**
- Sin imagen destacada: tarjeta con el isotipo decorativo (`alt=""`).

#### 2.6.5 Migración de páginas (sin cambiar id, slug ni metas de Yoast)

1. **Recetas:** `<tools>/migrate/recipes/<id>-<slug>.json` lista los patrones en orden. `build-pages.mjs` lee `<tema>/patterns/*.php`, quita la cabecera del patrón (los patrones son marcado puro, sección 8.2), concatena y valida (bloques balanceados, 1 H1, sin saltos de nivel, anclas requeridas, cadenas prohibidas). No escribe nada.
2. **Borradores en bloques:** `drafts.mjs --confirm` crea un borrador nuevo por página, con el título `[Tema] <título>`, el slug `tema-borrador-<slug>` y la plantilla equivalente (`portada` para la 168). Se revisan con la vista previa (sección 9.2).
3. **Swap en la ventana G2:** `swap.mjs --page <id> --confirm` escribe en el **id original** solo `content`, `template` y `meta._elementor_edit_mode = ""`. Así Elementor deja de sustituir el contenido. **No envía** `slug`, `status`, `parent`, `date` ni `_elementor_data`, que se queda intacto para la vuelta atrás.
4. **Páginas nuevas:** `swap.mjs --publish-new <draftId> --slug <slug> --title <título> --backup <fecha> --confirm` publica las 3 nuevas, quitando el prefijo `[Tema]` del título, y anota cada id en `<respaldo>/nuevas.json` (enmienda 2026-12-01; lo usa la vuelta atrás, 9.4).
5. **Blog:** `page_for_posts=5730` en Ajustes > Lectura (o por REST). Se escribe también `_elementor_edit_mode=""` en la 5730 para que quede coherente.
6. **Metas de Yoast** (copy §6) de las 7 páginas: el dueño las fija en la barra lateral de Yoast del editor después del swap. No hace falta mu-plugin. Antes se guardan los valores actuales de `yoast_head_json` en el respaldo para poder restaurarlos.
7. **Borradores 8104-8110:** papelera **después** de verificar el respaldo (`<workspace>/backups/geboartdev/2026-11-29/drafts-post-qa-fix/` + respaldo nuevo de G2) y de que la QA post-activación esté en verde.

#### 2.6.6 Menús (no se modifican Main id 5 ni Footer id 6)

Se crean **menús nuevos** y se asignan a las ubicaciones del tema. Main (5) y Footer (6) siguen siendo los de Hello/HFE, y así la vuelta atrás no tiene que restaurar menús (A2, desviación del criterio 2 de H-04). Las ubicaciones de menú se guardan por tema (`theme_mods_<tema>`), así que al volver a Hello reaparecen las suyas. [Seguro]

| Ubicación | Menú nuevo | Elementos |
|---|---|---|
| `cabecera` | Cabecera | Servicios (560) · Cómo trabajo · Proyectos (2063) · Blog (5730) · Sobre mí (420) · `[gtranslate]` (enlace personalizado). El CTA "Solicitar Auditoría" está en la parte `header`, no en el menú |
| `pie-navegacion` | Pie - navegación | Inicio · Qué es un FDE · Cómo trabajo · Proyectos · Blog · Sobre mí · Contratar |
| `pie-servicios` | Pie - servicios | Los 4 paquetes → `/servicios/#<ancla>` |
| `legales` | Legales | 801 · 820 · 1129 |

Se crean antes de activar (no tienen efecto mientras nadie los use). [Seguro] Un menú sin ubicación asignada no se pinta.

### 2.7 Compatibilidad con plugins y retirada de Elementor

| Plugin | Tratamiento | Verificación |
|---|---|---|
| **Yoast SEO** | El tema no imprime `<title>`, meta description, canonical, OG ni JSON-LD (los block themes declaran `title-tag` automáticamente). Migas con `yoast-seo/breadcrumbs` en single, legales y páginas nuevas | Integración: exactamente 1 de cada en la portada, una página, una entrada y una categoría |
| **GTranslate** | El elemento `[gtranslate]` del menú Cabecera lo procesa `wp_nav_menu()` dentro de `geboartdev/menu`, con los mismos filtros que en Hello. Estilos del contenedor `.gtranslate_wrapper` con tokens, foco visible y 44×44 | T0 en Playground con GTranslate; QA con teclado |
| **Chatway** | Sin cambios (H7). Token `layout.chat-safe-area` (96 px) libre en la esquina inferior derecha del hero móvil; z-index del tema bajo (MASTER §7) | QA a 360 px |
| **atec-cache** | `after_switch_theme`, la (des)activación de plugins y los cambios de menús ya purgan (H3). `inc/cache.php` añade una purga total, **una vez por petición**, al publicar o actualizar `page`, `gad_proyecto`, `wp_template`, `wp_template_part`, `wp_global_styles`, `wp_block` o `wp_navigation`, o al cambiar `gad_ajustes`. **Las entradas (`post`) quedan fuera**, para que WP Automatic no vacíe la caché a cada publicación (comportamiento actual) | Prueba unitaria del filtro de tipos; QA anónimo con `X-Cache` |
| **Jetpack** (Search, Social, Stats) | Sin cambios: se inyecta por hooks. Jetpack Search sustituye el buscador si está en modo instantáneo; `search.html` sirve de respaldo | QA: búsqueda con y sin resultados |
| **Site Kit, Akismet, Loginizer, BetterDocs, WP Automatic** | Sin cambios. BetterDocs: T0 comprueba si hay documentos publicados; si los hay, usa sus plantillas de bloques | Smoke |
| **Pojo Accessibility** | El tema pone el único "Saltar al contenido". Si Pojo añade otro, se desactiva esa opción en Pojo | Integración: 1 enlace de salto |
| **Marker.io** | Hoy solo está en `header.php` de Hello y [Probable] no se ve en producción (H9). Pasa a `inc/integrations.php` con el campo `marker_io_proyecto` en los ajustes, vacío por defecto, y **solo se carga con sesión iniciada y `edit_posts`** (A9) | Unitaria: no se imprime para anónimos |
| **Header-Footer Elementor (HFE)** | **Se desactiva en la ventana G2, antes de activar el tema.** Con un tema no compatible podría inyectar su cabecera además de la del tema | Smoke: 1 `<header>` |

**Retirada de Elementor y sus complementos (G3, 14 días o más después de activar):**
1. `scan-elementor.mjs` (solo lectura) recorre por REST con `context=edit` todas las páginas, las 2.712 entradas (28 peticiones de 100), `wp_block` y `elementor_library`, y debe dar **0** en:
   - publicados con `_elementor_edit_mode=builder`;
   - shortcodes `[elementor-template`, `[hfe_template`, `[ekit`, `[eael` y `[ea_`;
   - bloques `wp:essential-blocks/` y `wp:elementor`.
2. Se desactivan en este orden, con smoke después de cada uno: ElementsKit Lite → Essential Addons → Essential Blocks (solo si el escaneo da 0 bloques EB) → Elementor. La purga de atec es automática (`deactivated_plugin`).
3. Plugins y Hello Elementor **se quedan instalados (desactivados) 30 días** como red de vuelta atrás. En G4, con un respaldo nuevo y el OK del dueño, se borran. Las metas `_elementor_*` no se limpian (son inertes).

### 2.8 Control de deriva del Editor del sitio

- `theme.json` bloquea los colores, degradados y tamaños libres. El dueño solo elige tokens.
- Lo que el dueño edite en el Editor del sitio se guarda en la base de datos. QA ejecuta `drift-check.mjs`, que lista `wp_template`, `wp_template_part` y `wp_global_styles` personalizados por REST, antes de cada nueva versión del tema. Si alguno existe, se decide si se exporta al tema o se restablece ("Restablecer" en el Editor del sitio).
- Las partes `header` y `footer` usan `templateLock: "contentOnly"` en los grupos estructurales: el dueño cambia textos y enlaces sin romper la maqueta.

---

## 3. Stack visual y UI

| Eje | Decisión | Justificación |
|---|---|---|
| **Librería de componentes UI** | **Ninguna.** Bloques core más estilos de bloque del tema (`is-style-*`) y 4 bloques dinámicos propios. Se descartan FlyonUI, DaisyUI, Shadcn, Mantine y Tremor | Sitio B2B de contenido y blog, no una app. Una librería añadiría CSS o JS y rompería H-02 (tokens únicos) y H-11 |
| **Primitivas Baseline (HV-FE-001)** | FAQ con `<details>/<summary>` (`core/details`). Menú móvil con `<dialog>` modal (trampa de foco y Escape nativos, devolución del foco por JS de 10 líneas). Selector de modo con `<fieldset>` y 3 `<input type="radio">`. Tablas con `overflow:auto`, `tabindex="0"` y `role="region"`. Cabecera con `position:sticky`. Animación de entrada con `@media (prefers-reduced-motion: no-preference)` y la clase `js` | Teclado y lector de pantalla nativos, cero dependencias |
| **Iconografía** | **Lucide** (ISC), subconjunto en `assets/icons/sprite.svg`. Iconos de estilo de bloque con `mask-image` CSS; `currentColor`; decorativos con `aria-hidden` | Mismo trazo que Stitch; 0 JS |
| **Gráficos** | Ninguno | No se publican métricas |
| **Layout shell** | Cabecera fija (80/64 px) con logo, menú, GTranslate, selector de 3 modos y CTA. Pie de 4 columnas. Contenedor de 1280 px. **No aplican** la barra lateral fija ni el Bento Grid del perfil por defecto: es un sitio de marketing, no un panel | UX §3 y §6 |
| **Selector de modo** | Sección 2.3 + contratos 5.4 (bloque) y 5.5 (script) | H-15, MASTER §2 |
| **Autorización de dependencias** | **En el tema:** solo archivos estáticos con licencia (Plus Jakarta Sans OFL y Lucide ISC). Cero paquetes npm en tiempo de ejecución, cero plugins nuevos y cero CDN. **En desarrollo (`<tools>/package.json`, local y fijado a versiones exactas):** `@playwright/test`, `@axe-core/playwright` y `@wp-playground/cli`, más la descarga de Chromium de Playwright en la caché del usuario. Requiere G0 (A10). `svgo` e Inkscape portable, solo para exportar el logo | $0 |

---

## 4. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| **Tema clásico híbrido** (PHP + `theme.json`) | Cabecera, pie, blog y 404 en PHP: cada cambio del dueño pasa por desarrollo (contra H-03). Sin carga selectiva del CSS de bloques. Su ventaja (menús clásicos nativos) se cubre con `geboartdev/menu` |
| **Mantener Hello Elementor + Elementor** con la estética de Stitch | Lo prohíbe la decisión 4 del 2026-11-30 ("se retira todo") |
| **Tailwind** (CDN o compilado) como en Stitch | CDN prohibido (H-11, sin CDN). Compilado: añade una cadena de compilación y clases utilitarias fuera de los tokens de `theme.json` (contra H-02) |
| **React/Babel en el navegador** (Stitch) | El HTML del servidor quedaría sin texto (contra H-11 y el SEO) y con unos 300 KB por página |
| **Variaciones de estilo de `theme.json` para los 3 modos** | Una variación es global para todo el sitio (la elige el administrador), no por visitante. No sirve como selector |
| **Persistir el modo en una cookie y pintarlo en el servidor** | Cada visitante tendría un HTML distinto: rompe la caché atec y obliga a variar por cookie. Con `localStorage` + script en el `<head>` el HTML es idéntico para todos |
| **ACF u otro plugin de campos** para los proyectos y los ajustes | Dependencia nueva. Un CPT nativo, el editor de bloques, la Settings API y Block Bindings lo cubren |
| **Habilitar la subida de SVG** (Safe SVG o un filtro `upload_mimes`) | Superficie XSS. Ya descartado en ADR 001 |
| **Editar los menús Main (5) y Footer (6)** | Complica la vuelta atrás, porque HFE los usa. Se crean menús nuevos |
| **Cambiar `page_on_front` a páginas nuevas** | Cambia los ids: se pierden las metas de Yoast, los enlaces de menú y las señales SEO (ADR 001 §4) |
| **`wp-env`** | Requiere Docker, que [Probable] no está instalado (H11). Se usa WordPress Playground CLI (Node + PHP WASM, sin Docker) |
| **Theme Switcha como vía principal de vista previa** | Es un plugin nuevo en producción. La vía nativa no instala nada. Queda como plan B (A11) |
| **Python para las operaciones** | User-Agent `python-requests` bloqueado (H6). Se usa Node 20+ |
| **mu-plugin `gad-fde-bridge`** | Ya no hace falta: Yoast se edita en el editor y `refresh` no aplica a contenido en bloques. Cancelado (decisión 4) |

---

## 5. Contratos

Todos los esquemas siguen JSON Schema draft-07. Los errores de la REST nativa tienen la forma `{ "code": string, "message": string, "data": { "status": int } }`.

### 5.1 Ajustes del tema: opción `gad_ajustes` (REST `GET` y `POST /wp/v2/settings`)

`register_setting('gad_ajustes_grupo', 'gad_ajustes', { type: object, show_in_rest: { schema }, sanitize_callback })`. Pantalla: Ajustes > GeboArt.Dev (`manage_options`). Responsable: backend-dev.

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/ajustes.v1",
  "type": "object",
  "additionalProperties": false,
  "properties": {
    "telefono_e164":      { "type": "string", "pattern": "^\\+[1-9][0-9]{7,14}$", "default": "+18492019391" },
    "telefono_texto":     { "type": "string", "maxLength": 32, "default": "+1 (849) 201-9391" },
    "whatsapp_numero":    { "type": "string", "pattern": "^[1-9][0-9]{7,14}$" },
    "whatsapp_enlace":    { "type": "string", "format": "uri", "pattern": "^https://(wa\\.me|api\\.whatsapp\\.com)/" },
    "email_1":            { "type": "string", "format": "email" },
    "email_2":            { "type": "string", "format": "email" },
    "agenda_url":         { "type": "string", "format": "uri", "pattern": "^https://" },
    "redes":              { "type": "object", "additionalProperties": false,
                            "properties": { "github": { "type": "string", "format": "uri", "pattern": "^https://github\\.com/" },
                                            "linkedin": { "type": "string", "format": "uri", "pattern": "^https://(www\\.)?linkedin\\.com/(company|in)/" },
                                            "x": { "type": "string", "format": "uri", "pattern": "^https://(x|twitter)\\.com/" } } },
    "precio_seo":         { "type": "integer", "minimum": 0, "default": 700 },
    "precio_sem":         { "type": "integer", "minimum": 0, "default": 600 },
    "pauta_sem":          { "type": "integer", "minimum": 0, "default": 150 },
    "precio_websafe":     { "type": "integer", "minimum": 0, "default": 650 },
    "modo_por_defecto":   { "type": "string", "enum": ["sistema", "oscuro", "medio", "claro"], "default": "sistema" },
    "zona_horaria_texto": { "type": "string", "maxLength": 60 },
    "modalidad_texto":    { "type": "string", "maxLength": 80 },
    "respuesta_texto":    { "type": "string", "maxLength": 120 },
    "marker_io_proyecto": { "type": "string", "pattern": "^([a-f0-9]{24})?$", "default": "" }
  }
}
```

- Respuesta `200`: el objeto completo saneado.
- Errores: `400 rest_invalid_param` (el campo incumple el esquema; se indica en `data.params`), `401 rest_not_logged_in`, `403 rest_forbidden` (sin `manage_options`).
- Saneado en el servidor: `sanitize_email` + `is_email`, `esc_url_raw` solo con `https`, expresión regular para el teléfono y `absint` para los precios. Un campo inválido conserva el valor anterior y muestra `add_settings_error`.
- No se guardan secretos. El correo y el teléfono ya son públicos en el sitio.

### 5.2 Fuente Block Bindings `geboartdev/ajustes`

`register_block_bindings_source('geboartdev/ajustes', { label, get_value_callback, uses_context: [] })`, más `registerBlockBindingsSource` en `editor.js` para que el editor muestre el valor.

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/binding-args.v1",
  "type": "object",
  "required": ["key"],
  "additionalProperties": false,
  "properties": {
    "key": { "type": "string", "enum": [
      "telefono_texto", "telefono_tel", "whatsapp_enlace", "email_1", "email_1_mailto", "email_2", "email_2_mailto",
      "agenda_url", "precio_seo", "precio_sem", "precio_websafe", "wa_cotizar_seo", "wa_cotizar_sem", "wa_cotizar_websafe",
      "zona_horaria_texto", "modalidad_texto", "respuesta_texto", "anio" ] }
  }
}
```

- Valor devuelto: `string`. Si se vincula a `content`, pasa por `esc_html`; si se vincula a `url`, por `esc_url` (protocolos `https`, `tel` y `mailto`). Una clave desconocida o vacía devuelve `null` y el bloque muestra su texto por defecto. El patrón oculta el elemento con la clase `gad-si-vacio` cuando no hay valor (UX §7: un canal vacío no se pinta).
- Precio: `"US$" . precio . "/mes"` (SEM: `"US$600/mes, incluye US$150 de pauta"`).
- `wa_cotizar_*`: `https://wa.me/<whatsapp_numero>?text=` + `rawurlencode("Hola, quiero cotizar <Servicio> (US$<precio>/mes).")`. **El importe sale del mismo campo que el precio visible** (H-06). El nombre de WEBSAFE incluye "Alerta y solución inmediata" (copy errata 16).
- Bloques admitidos: `core/paragraph` (`content`), `core/button` (`text` y `url`) y `core/heading` (`content`).

### 5.3 Proyectos: REST `/wp/v2/gad-proyectos` y `/wp/v2/gad-tipos-proyecto`

`register_post_type('gad_proyecto', { public:false, show_ui:true, show_in_rest:true, rest_base:'gad-proyectos', capability_type:'page', supports:[title, editor, thumbnail, page-attributes], template })`, más `register_taxonomy('gad_tipo_proyecto', … { show_in_rest:true, rest_base:'gad-tipos-proyecto', public:false, show_ui:true })`.

Creación (`POST /wp/v2/gad-proyectos`, que usa `seed-projects.mjs`):

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/proyecto-create.v1",
  "type": "object",
  "required": ["title", "status", "content", "menu_order"],
  "additionalProperties": false,
  "properties": {
    "title": { "type": "string", "minLength": 2, "maxLength": 80 },
    "status": { "enum": ["draft", "publish"] },
    "content": { "type": "string", "description": "marcado de bloques del patrón ficha-proyecto" },
    "menu_order": { "type": "integer", "minimum": 0 },
    "featured_media": { "type": "integer", "minimum": 0 },
    "gad-tipos-proyecto": { "type": "array", "items": { "type": "integer" } }
  }
}
```

- Respuesta `201`: el objeto `wp/v2` estándar (`id`, `status`, `title.rendered`…).
- Errores: `400 rest_invalid_param`, `401 rest_not_logged_in`, `403 rest_cannot_create`.

Filtro público `?tipo=<slug>` en /portafolio/: `query_loop_block_query_vars` solo actúa si el bloque tiene la clase `gad-proyectos`. El slug se sanea con `sanitize_key`, debe existir en `gad_tipo_proyecto` y, si no existe, se ignora (sin 404 y sin consulta). Con JS se filtra sin recargar y se anuncia "N proyectos" en `aria-live="polite"`.

### 5.4 Bloques dinámicos (`block.json`, `apiVersion: 3`, `render: file:./render.php`)

| Bloque | Atributos (JSON Schema resumido) | Salida | Vacío o error |
|---|---|---|---|
| `geboartdev/menu` | `location` enum [`cabecera`, `pie-navegacion`, `pie-servicios`, `legales`] (obligatorio); `ariaLabel` string ≤ 40; `variante` enum [`horizontal`, `vertical`] | `wp_nav_menu(['theme_location'=>…, 'container'=>'nav', 'container_aria_label'=>…, 'fallback_cb'=>false, 'depth'=>1, 'echo'=>false])`. `aria-current="page"` lo añade el núcleo | Ubicación sin menú: cadena vacía (no se pinta) |
| `geboartdev/selector-modo` | `instancia` string `^[a-z0-9-]{1,20}$` | `<fieldset class="gad-modo"><legend class="screen-reader-text">Modo de color</legend>` + 3 radios (`oscuro`, `medio`, `claro`) con icono y texto. `hidden` hasta que corre el JS | Sin JS: oculto (el sitio queda en el modo por defecto) |
| `geboartdev/logo` | `variante` enum [`horizontal`, `isotipo`]; `alto` enum [24, 28, 32] | `<a href="home_url('/')" rel="home">` con 2 `<img>` del tema (blanca y color, `width` y `height`, `alt="GeboArt.Dev"`); CSS muestra la del modo | — |
| `geboartdev/proyectos-filtro` | ninguno | `<nav aria-label="Filtrar proyectos">` con enlaces `?tipo=` y `aria-current` | Menos de 2 tipos con proyectos: no se pinta |

### 5.5 Script de modo (contrato de comportamiento)

- Clave en `localStorage`: `gad-theme`. Valores válidos: `oscuro`, `medio` y `claro`. Cualquier otro valor se ignora y se borra.
- `<head>`, impreso en línea con `wp_print_inline_script_tag` en `wp_head` con prioridad 1, antes de las hojas de estilo, en ≤ 1 KB:
  1. Si hay un valor válido guardado, `document.documentElement.dataset.theme = valor`.
  2. Si no, se respeta el atributo que puso el servidor (`modo_por_defecto` distinto de `sistema`) o, si no hay atributo, deciden los `@media (prefers-color-scheme)` de `modes.css` sin JS.
  3. Añade la clase `js` a `<html>`.
  4. Todo va dentro de `try/catch`: sin `localStorage` funciona solo en la página actual (UX §7).
- El servidor (`language_attributes`) añade `data-theme="<modo>"` solo si `modo_por_defecto` es distinto de `sistema`. **El HTML es idéntico para todos los visitantes** (compatible con la caché).
- Al cambiar de radio: se guarda el valor, se cambia `data-theme`, se actualiza `<meta name="theme-color">` con `getComputedStyle(body).getPropertyValue('--gad-color-bg')` (sin valores duplicados) y se sincronizan las demás instancias del selector. Transición `state-change` salvo con reduced motion.
- `<meta name="color-scheme" content="dark light">` para controles nativos coherentes.

### 5.6 Operaciones (Node ≥ 20, sin dependencias, `<tools>/ops/`)

Reutilizan el diseño probado de `tools/fde/lib.mjs`:
- `.env` con `WP_URL`, `WP_USER` y `WP_APP_PASSWORD` (contraseña de aplicación nueva `tema-adr-002`);
- User-Agent `gad-theme-ops/1.0`;
- `redact()` de credenciales;
- parada en el primer 401;
- *dry-run* por defecto y `--confirm` para escribir.

| Script | Endpoints | Escribe | Salida distinta de 0 si |
|---|---|---|---|
| `backup.mjs --date` | `GET /wp/v2/pages/<id>?context=edit` (9 publicadas + 7 borradores), `GET /wp/v2/settings`, `GET /wp/v2/menus` y `/wp/v2/menu-items`, `GET /wp/v2/gad-proyectos` | `<workspace>/backups/geboartdev/<fecha>/` con `manifest.json` y SHA-256 | Ya existe la fecha; falta alguna página |
| `build-pages.mjs` | — | `<tools>/migrate/out/<id>.html` | Patrón inexistente, bloques desbalanceados, H1 ≠ 1, salto de nivel, ancla requerida ausente, cadena prohibida |
| `drafts.mjs --confirm` | `POST /wp/v2/pages` | Borradores `tema-borrador-*` | `4xx` o `5xx` |
| `swap.mjs --page <id> --backup <fecha> --confirm` · `--blog` · `--publish-new <id> --slug <s> --title <t>` | `POST /wp/v2/pages/<id>` | Página original (lista blanca). `--publish-new` añade además el id a `<respaldo>/nuevas.json` | Deriva de `modified_gmt` frente al respaldo; la verificación posterior falla |
| `rollback.mjs --date [--sin-nuevas] --confirm` | `POST /wp/v2/pages/<id>`, `POST /wp/v2/settings` | Restaura `content.raw`, `template` y `_elementor_edit_mode` del respaldo; `page_for_posts=0` **antes** de la meta de 5730; pasa a `draft` los ids de `nuevas.json` | Falta `nuevas.json` sin `--sin-nuevas`; respaldo inválido; lectura posterior distinta del respaldo; `page_for_posts` no vuelve a 0; una nueva no vuelve a borrador |
| `smoke.mjs --expect geboartdev\|hello` | `GET` anónimo de las 9 URL + /blog/ + 3 categorías + 20 entradas + 1 búsqueda + 1 URL inexistente | — | Estado ≠ esperado (200, o 404 para la inexistente) o falta el marcador del tema |
| `seed-projects.mjs --confirm` | `POST /wp/v2/gad-proyectos`, `/wp/v2/gad-tipos-proyecto` | 11 proyectos | Duplicado por título |
| `scan-elementor.mjs` | `GET` paginado con `context=edit` | — | Cualquier hallazgo de la sección 2.7 |
| `drift-check.mjs` | `GET /wp/v2/templates`, `/wp/v2/template-parts` y `/wp/v2/global-styles/themes/geboartdev` | — | Personalizaciones en la base de datos sin decisión |

Payload de `swap` (lista blanca):

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/page-swap.v1",
  "type": "object",
  "required": ["content", "template", "meta"],
  "additionalProperties": false,
  "properties": {
    "content":  { "type": "string", "minLength": 20, "description": "marcado de bloques generado por build-pages.mjs" },
    "template": { "type": "string", "enum": ["", "page-portafolio", "page-contratar", "page-legal", "page-ancha"] },
    "meta": { "type": "object", "required": ["_elementor_edit_mode"], "additionalProperties": false,
              "properties": { "_elementor_edit_mode": { "type": "string", "enum": ["", "builder"] } } }
  }
}
```

Respuestas y errores (REST nativa):
- `200`: la página actualizada.
- `400 rest_invalid_param`: plantilla inexistente en el tema activo. **Por eso el swap se ejecuta después de activar el tema.**
- `401 rest_not_logged_in`, `403 rest_cannot_edit`, `404 rest_post_invalid_id`.
- `403` o `406` del WAF (en ADR 001 T4 no hubo bloqueo).
- `5xx`: aborta sin reintentar las escrituras.

Ajustes de lectura: `POST /wp/v2/settings {"page_for_posts": 5730}` → `200`; rollback `{"page_for_posts": 0}`. [Probable] `page_for_posts` está expuesto en la REST de ajustes; T0 lo confirma con un `GET`. Si no lo está, se cambia a mano en Ajustes > Lectura.

---

## 6. Seguridad

- **Escape de toda salida:** `esc_html`, `esc_attr`, `esc_url` y `wp_kses_post` en `render.php` e `inc/*`; `wp_json_encode` para los datos en JS. Los patrones y las plantillas son marcado estático sin datos del usuario. El enlace `tel:` se construye desde `telefono_e164` validado.
- **Validación de entradas:** Settings API con nonce y `manage_options`; el esquema 5.1 en `sanitize_callback`; `?tipo=` con `sanitize_key` + lista blanca de términos; atributos de bloque validados por `block.json` y otra vez en `render.php` (enums).
- **Autorización:** la opción solo con `manage_options`; el CPT con `capability_type: page` (Editor o superior). No hay endpoints REST propios: el tema no amplía la superficie de la API.
- **Sin dependencias externas en el tema:** 0 peticiones a terceros iniciadas por el tema; ni Google Fonts, ni `lh3.googleusercontent.com`, ni Tailwind, unpkg o jsdelivr; sin `wp_remote_*`. Fuentes, iconos y logo son locales. Los plugins (GTranslate, Chatway, Jetpack, Site Kit) quedan fuera del presupuesto del tema (H-11).
- **Marker.io:** script externo opcional, solo para usuarios con sesión y `edit_posts` (A9). Nunca para visitantes.
- **Secretos:** ninguno en el tema. Las herramientas leen `<repo>/.env` (ignorado), redactan los logs y no pasan credenciales como argumentos. Se revoca `tema-adr-002` al cerrar G3. Siguen pendientes de ADR 001: commitear la regla `.env` de `.gitignore` y denegar `^\.env` en el `.htaccess` del servidor (A12).
- **Carpeta Stitch:** ignorada en git y fuera del servidor. Evita publicar Gilroy sin licencia y un tema roto sin `style.css` (H10).
- **`<tools>`** está bajo la raíz web: se añade `<tools>/.htaccess` con `Require all denied` y `node_modules/`, `test-results/` y `migrate/out/` van a `.gitignore`. Los tests no contienen PHP ejecutable.
- **Gobernanza nivel 3 (compuertas humanas):** G0 (ADR y dependencias de desarrollo), G1 (subir el tema sin activar), G1b (vista previa), G2 (activación, swap, ajustes de lectura, HFE y papelera de 8104-8110), G3 (desactivar Elementor y complementos) y G4 (borrar plugins y Hello). Gasto: $0.

---

## 7. Calidad: accesibilidad, rendimiento y presupuestos

### 7.1 Accesibilidad WCAG 2.1 AA en los 3 modos

- Contraste: los pares de MASTER §2.3, calculados desde `theme.json` en una prueba unitaria y medidos con axe en el navegador en cada modo.
- Reglas fijas:
  - sin texto `accent-text` sobre `control` en modo medio (3,52:1), comprobado con axe;
  - foco `outline: 3px solid var(--gad-color-focus)` con `outline-offset: 3px` y nunca `outline:none` sin sustituto;
  - `scroll-padding-top` con el token de 96 px;
  - destino táctil de 44×44 px;
  - 1 H1 por página, sin saltos de nivel, `lang="es"` y 1 enlace de salto a `<main id="contenido">`;
  - cinta y canvas con botón de pausa (`aria-pressed`) y parados con reduced motion;
  - contenido visible sin JS.

### 7.2 Presupuestos (los mide `budget.test.mjs`, en gzip)

| Recurso | Presupuesto |
|---|---|
| CSS propio del tema en la portada (base + modes + bloques usados) | ≤ 18 KB gzip |
| JS propio (en línea + `theme.js`; `topologia.js` aparte y diferido) | ≤ 1 KB en línea + ≤ 6 KB gzip `theme.js` + ≤ 3 KB gzip `topologia.js` |
| jQuery | **0 dependencias**: ningún `wp_enqueue_script` del tema declara `jquery` |
| Fuentes | ≤ 2 archivos WOFF2, ≤ 130 KB en total; 1 preload; `font-display: swap` |
| Logo | ≤ 8 KB por SVG |
| Peso total del tema en la portada (sin imágenes de contenido ni plugins) | ≤ 200 KB (la spec permite 500 KB) |
| Lighthouse móvil (portada, /portafolio/, /contratar/, 1 entrada, /blog/) | Rendimiento ≥ 90 · Accesibilidad ≥ 95 · Buenas prácticas ≥ 95 · SEO ≥ 95; LCP < 2,5 s, INP < 200 ms (HV-FE-001: < 150 ms como objetivo) y CLS < 0,1 |

- [Probable] Mientras Elementor siga activo (hasta G3), su CSS de Kit puede cargarse en todas las páginas y bajar el Rendimiento. La medición de referencia de H-11 se hace después de G3, y antes solo se registra.
- No hay compilación: el CSS y el JS se escriben a mano y LiteSpeed los sirve comprimidos.

---

## 8. Herramientas y pruebas

### 8.1 Entorno local

- **Node ≥ 20** [Seguro]. **PHP CLI** para `php -l`: **8.2.x** (enmienda 2026-12-01; antes decía "8.1.29 en el PATH"). `lint-php.mjs` busca PHP 8.2.x y avisa si solo encuentra otra versión; si falta PHP, falla con instrucciones, sin omitirse en silencio.
- **Servidor WordPress local sin Docker: WordPress Playground CLI** (`@wp-playground/cli`, dependencia de desarrollo de `<tools>`):
  - monta `<tema>`;
  - ejecuta `<tools>/playground/blueprint.json` (WordPress 7.1 y PHP 8.2, la rama mínima del servidor; instala Yoast, GTranslate, Jetpack en modo offline, Elementor, Header-Footer Elementor y Hello Elementor desde wordpress.org para el simulacro; crea las 8 categorías, 25 entradas de prueba con HTML difícil —tablas, `pre`, incrustados, imágenes alineadas, H1 dentro del contenido—, las páginas a partir de las recetas, los menús y los ajustes);
  - se arranca por programa (`runCLI`) desde `scripts/playground.mjs`, en el puerto 9400 y con `login: true`.
  - [Probable] En Windows, la opción `--mount` con el formato `origen:destino` da problemas. Por eso se usa la API programática (o `--mount-dir`).
- **wp-env: descartado** (requiere Docker, H11). T0 confirma con `docker --version`.
- **Navegador:** Playwright con Chromium, descargado en la caché del usuario (`playwright install chromium`), no global.

### 8.2 Pruebas unitarias (`node --test`, sin red, en menos de 10 s)

| Archivo | Comprueba |
|---|---|
| `theme-json.test.mjs` | JSON válido, `version: 3`, `$schema` presente, `custom`/`customGradient`/`defaultPalette`/`customFontSize` desactivados, 12 slugs de paleta, 15 tamaños con `fluid`, 8 espaciados, 5 radios, 3 movimientos, `contentSize` y `wideSize` |
| `tokens-master.test.mjs` | Los valores de `theme.json` coinciden en nombre y valor con `<tools>/fixtures/master-tokens.json`. Ese archivo lo extrae `scripts/extract-master.mjs` de MASTER.md (`$OBSIDIAN_VAULT_PATH/GeboArt.Dev/Proyectos/GeboArtDev/design-system/MASTER.md`). Si MASTER está accesible, el fixture también debe coincidir con MASTER (detecta cambios de marca) |
| `contrast.test.mjs` | Razón WCAG de cada par de MASTER §2.3 en los 3 modos, calculada desde `theme.json`: texto ≥ 4,5 y componentes y foco ≥ 3, sin bajar del valor de MASTER |
| `no-hardcoded.test.mjs` | 0 colores (`#hex`, `rgb()`, `hsl()`), 0 `font-family` y 0 `font-size` en px o rem fuera de `theme.json`, en CSS, HTML, patrones, PHP y JS. Excepciones: el `#FF7B00` dentro de los SVG de marca y los valores de `@media` que coincidan con `custom.gad.breakpoint.*` |
| `forbidden-strings.test.mjs` | En todo `<tema>` y en las recetas, normalizado (NFD, sin tildes, sin distinguir mayúsculas), debe haber 0 coincidencias de las listas de la sección 8.4 |
| `patterns.test.mjs` | Cabecera válida (`Title`, `Slug: geboartdev/…`, `Categories`); **sin PHP fuera de la cabecera**; comentarios de bloque balanceados; sin `style="color` ni `font-size` en línea; `<img>` con `alt`; solo bloques permitidos |
| `templates.test.mjs` | Existen las 13 plantillas y las 3 partes; cada plantilla incluye `header`, `footer` y `<main id="contenido">` (excepto partes); `404.html` y `search.html` con buscador |
| `recipes.test.mjs` | `build-pages.mjs` produce el marcado de las 10 páginas: 1 H1, sin saltos, anclas requeridas (`checklist`, `ejemplo-informe`, `ejemplo-adr`, `alcance-y-limites`, `sla` y las 4 de servicios) |
| `mode-script.test.mjs` | El script del `<head>` en `node:vm` con `localStorage` y `matchMedia` falsos: valor guardado → se aplica; inválido → se ignora y se borra; sin valor → respeta el atributo del servidor; `localStorage` que lanza una excepción → no rompe; tamaño ≤ 1 KB |
| `php-escape.test.mjs` | Heurística: cada `echo` o `<?=` de `<tema>` pasa por `esc_*`, `wp_kses*` u otra función de la lista blanca; 0 `$_GET` o `$_POST` sin sanear; 0 `wp_remote_`; 0 `eval` |
| `budget.test.mjs` | Tamaños gzip de la sección 7.2; 0 `'jquery'` en las dependencias; 0 URL externas en `wp_enqueue_*` y `fontFace` |
| `ops.test.mjs` | Listas blancas de `swap` y `rollback`, deriva, `redact()` y `fetch` simulado (patrón de `tools/fde/tests`) |
| `lint-php.mjs` | `php -l` sobre cada `.php` de `<tema>` |

### 8.3 Pruebas de integración (Playwright contra Playground)

- **Estado HTTP:** las 13 plantillas responden 200, salvo la URL inexistente, que responde 404 con su plantilla.
- **Accesibilidad:** axe (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`) con **0 violaciones** en la portada, /portafolio/, /contratar/, /servicios/, /como-trabajo/, /blog/, una categoría, una entrada, una búsqueda con resultados, otra sin resultados y la 404, **en los 3 modos** (vía `localStorage` con `addInitScript`).
- **Modo de color:**
  - **sin parpadeo:** el atributo `data-theme` existe en `DOMContentLoaded`, y el script en línea aparece en el HTML **antes** del primer `<link rel="stylesheet">`;
  - `colorScheme: 'light'` lleva a claro y `'dark'` a oscuro cuando no hay preferencia guardada;
  - el selector funciona con Tab y las flechas y la preferencia persiste al navegar.
- **Responsive:** sin scroll horizontal a 360, 390, 768, 1024, 1280 y 1440 px.
- **Yoast:** 1 `<title>`, 1 meta description y 1 canonical.
- **Estructura:** 1 H1 y 1 enlace de salto.
- **Peticiones externas:** registro de peticiones de red; las iniciadas por recursos de `<tema>` a hosts externos deben ser **0**.
- **Cadenas prohibidas en el HTML renderizado:** en las páginas completas y, en las URL del blog, solo fuera de `.wp-block-post-content`.
- **Precios:** en / y /servicios/, el texto decodificado de cada enlace "Cotizar" contiene el mismo importe que la tarjeta.
- **Sin JS:** todo el texto visible y `<details>` operable.
- **Reduced motion:** la cinta queda estática.
- **Menú móvil (`<dialog>`):** Escape cierra el menú y devuelve el foco; `aria-expanded` correcto.
- **Simulacro de vuelta atrás** (`rollback.spec.mjs`, en un perfil de Playground con Hello, Elementor y HFE):
  1. activar el tema;
  2. hacer el swap;
  3. comprobar el smoke;
  4. ejecutar el rollback;
  5. comprobar que Hello renderiza las páginas con `_elementor_data`.

  Se cronometra (objetivo: ≤ 10 min sumando los pasos manuales).

### 8.4 Cadenas prohibidas (`<tools>/fixtures/forbidden.json`)

| Grupo | Patrones (expresión regular sobre texto normalizado) |
|---|---|
| Agentes de IA | `\bagent(e|es|ic|ica|ico)?s?\b`, `agentic`, `multi-?agentes?`, `\bagentico\b` |
| Erratas y marca | `gebaort`, `\barturo\b`, `lorem`, `\[pendiente`, `​`, `iso 27001` (solo se admite dentro de la frase de exclusión literal de /como-trabajo/, con una lista blanca de contexto como en `tools/fde/validators.mjs`) |
| Clientes y personas ficticios | `grupo caribeno de carga`, `red clinica metropol`, `carlos mendez`, `logistica rd`, `aduana`, `aduana-rag` |
| Cifras y datos ficticios de Stitch | `-65 ?%`, `42 ?ms`, `\+?3[.,]2x`, `99[.,]98`, `99[.,]96`, `1,420 ?ms`, `-58 ?%`, `-74 ?%`, `99[.,]2 ?%`, `48 ?ms`, `12,000`, `98[.,]4`, `14 sistemas`, `downtime`, `uptime`, `cupos? (de sprint )?abiertos?`, `13 sitios`, `< ?24 horas`, `100 ?%`, `mar 1 dic`, `vie 4 dic` |
| Confirmaciones falsas | `reserva tecnica confirmada`, `llamada tecnica confirmada`, `invitacion de calendario`, `auditoria asincrona`, `registro inmutable de auditoria` |
| Dependencias externas | `fonts\.googleapis`, `fonts\.gstatic`, `cdn\.tailwindcss`, `unpkg\.com`, `jsdelivr`, `lh3\.googleusercontent`, `babel`, `react(-dom)?\.` |

"Auditoría", "Auditoría de Producción", "Solicitar Auditoría", "IA", "LLMs" y "RAG" **están permitidas** (decisión, punto 1).

### 8.5 Comandos exactos

Desde `<repo>` en PowerShell (también valen en bash):

```
npm --prefix tools/theme ci
npm --prefix tools/theme exec -- playwright install chromium
npm --prefix tools/theme test
npm --prefix tools/theme run test:all
```

Scripts de `<tools>/package.json` (contrato):

| Script | Comando |
|---|---|
| `test` | `node --test tests/unit/` |
| `lint:php` | `node scripts/lint-php.mjs` |
| `playground` | `node scripts/playground.mjs` (servidor en `http://127.0.0.1:9400`, `--login`) |
| `test:integration` | `playwright test -c playwright.config.mjs` (`webServer` arranca `playground` y lo reutiliza si ya corre) |
| `test:all` | `npm run lint:php && npm test && npm run test:integration` |
| `build:zip` | `node scripts/build-zip.mjs` → `<repo>/dist/geboartdev-<versión>.zip`, con `tar -a -c` (bsdtar de Windows 10+: separador `/` dentro del zip, compatible con el `ZipArchive` de Linux). Excluye tests, `LEEME` y archivos de desarrollo |
| `lighthouse` (opcional) | `npx lighthouse@12 <url> --only-categories=performance,accessibility,best-practices,seo --form-factor=mobile --output=json` con `CHROME_PATH` de Playwright. Solo es representativo **en producción**; en Playground solo sirve como aviso |

`legacy-scan` (HV-FE-001): `npx modern-web-guidance@latest legacy-scan wp-content/themes/geboartdev`.

---

## 9. Despliegue seguro

### 9.1 Cómo se sube el tema y cómo se verifica si Production despliega solo

1. **Rama:** `feature/tema-geboartdev`. **No se fusiona en Production hasta después de la activación con éxito.** Antes del primer commit:
   - se añade a `.gitignore` `/wp-content/themes/stitch_forward_deployed_engineer_portfolio/`, `/tools/theme/node_modules/`, `/tools/theme/test-results/`, `/tools/theme/migrate/out/` y `/dist/`;
   - se commitea la regla `.env` pendiente (A12).
2. **Verificar el despliegue automático (T0, solo lectura):**
   - **GitHub:** en el repositorio, Settings > Webhooks, Deploy keys, Environments y la pestaña Actions. No hay `.github/` en el repo local [Seguro].
   - **Hosting:** cPanel > "Git Version Control" y Softaculous, para ver si hay un repositorio enlazado a Production.
   - **Prueba empírica con el canario existente (H9):** `curl.exe -s -A "gad-check/1.0" "https://geboartdev.com/?gadcheck=<número>"`, filtrando `marker.io` (`| Select-String marker.io`). El parámetro de consulta evita la página cacheada.
     - **Si falta:** los commits de Production con Marker.io no llegaron al servidor, así que no hay despliegue automático del tema activo [Probable].
     - **Si aparece:** hay despliegue automático, y la fusión en Production debe ocurrir **solo** después de G2.
3. **Subida (G1):** Apariencia > Temas > Añadir nuevo > Subir tema, con `dist/geboartdev-1.0.0.zip`. **No se activa.** Así se crea `wp-content/themes/geboartdev/` sin tocar el sitio. Si el hosting limita el tamaño de subida, se usa el gestor de archivos para subir y descomprimir el zip en `wp-content/themes/`.
4. Actualizaciones del tema antes de activarlo: se vuelve a subir el zip ("Reemplazar el actual por el subido").

### 9.2 Vista previa sin activar

| Vía | Qué permite | Requisitos | Recomendación |
|---|---|---|---|
| **Live Preview nativa** (Apariencia > Temas > GeboArt.Dev > "Vista previa en vivo") | Abre el Editor del sitio con el tema aplicado: plantillas, partes, estilos y contenido real, solo para el administrador | Ninguno (WordPress 7.1, H1) | **Principal** para plantillas, cabecera, pie, blog y 404 |
| **Parámetro `wp_theme_preview`** en el front: `https://geboartdev.com/<ruta>?wp_theme_preview=geboartdev` y, para los borradores, `?page_id=<borrador>&preview=true&wp_theme_preview=geboartdev` | Ver el front con el tema, solo con sesión y el permiso `switch_themes` | Ninguno. [Probable] el núcleo aplica el filtro también en el front; **T0 lo confirma en Playground** | **Principal** para los borradores en bloques. `smoke.mjs --preview` genera la lista de URL |
| **Theme Switcha** (plugin) | Navegar todo el front con el tema nuevo sin parámetros | Plugin nuevo y temporal | **Plan B** si falla la anterior (A11). Se desinstala en G2 |
| Staging del hosting (clon con Softaculous) | Ensayo completo con datos reales | Depende del plan del hosting | Opcional si es gratis |

La caché atec no afecta a la vista previa porque los usuarios con sesión la saltan (H4). Los visitantes no ven nada.

### 9.3 Plan de activación (G2; ventana de 60 min con poco tráfico)

Requisito previo (enmienda 2026-12-01): Salud del sitio confirma **PHP ≥ 8.2.35** en el servidor; si no, el tema no se sube ni se activa.

| Paso | Acción | Quién | Tiempo |
|---|---|---|---|
| 0 | Respaldo completo del hosting (archivos + base de datos) **y** `backup.mjs --date <G2>`, que crea la carpeta de respaldo `<workspace>/backups/geboartdev/<G2>/`. Congelar ediciones | Dueño y backend-dev | 15 min |
| 1 | Comprobar que el swap usará los borradores aprobados (SHA del contenido igual al aprobado en G1b) | backend-dev | 2 min |
| 2 | Plugins > desactivar **Header-Footer Elementor** | Dueño | 1 min |
| 3 | Apariencia > Temas > **activar GeboArt.Dev** (atec purga sola) | Dueño | 1 min |
| 4 | `swap.mjs --page <id> --backup <G2> --confirm` para 168, 560, 420, 254, 2063, 801, 820 y 1129, y `swap.mjs --blog --backup <G2> --confirm` (`_elementor_edit_mode=""` en 5730) | backend-dev | 3 min |
| 5 | `swap.mjs --publish-new <borrador> --slug <slug> --title <título> --backup <G2> --confirm` de las 3 páginas nuevas. **Cada ejecución añade el id publicado a `<workspace>/backups/geboartdev/<G2>/nuevas.json`**: comprobar que al terminar contiene los 3 ids. Ese archivo es la única fuente que usa la vuelta atrás (9.4) para devolverlas a borrador; la carpeta de respaldo **no se mueve, renombra ni borra** hasta cerrar G3 | backend-dev | 1 min |
| 6 | `page_for_posts=5730` (Ajustes > Lectura o REST) | backend-dev | 1 min |
| 7 | Apariencia > Menús > Gestionar ubicaciones: asignar los 4 menús nuevos | Dueño | 2 min |
| 8 | Purga de atec (barra de administración) y de LiteSpeed si responde la cabecera | Dueño | 1 min |
| 9 | `smoke.mjs --expect geboartdev` + QA rápida (portada, blog, entrada, 404, Chatway y GTranslate) | qa-engineer | 10 min |
| 10 | Si todo está en verde: papelera de 8104-8110; metas de Yoast del copy §6 en las 7 páginas | Dueño | 15 min |
| 11 | Fusionar `feature/tema-geboartdev` en Production; actualizar el README con la versión 1.0.0 | backend-dev y qa-engineer | — |

Entre los pasos 3 y 4 [Seguro], durante unos 3 minutos, las páginas muestran el contenido de Elementor dentro de la cabecera nueva (Elementor sigue activo). La purga del paso 8 elimina de la caché cualquier página mixta.

### 9.4 Vuelta atrás en 10 minutos o menos

| Minuto | Acción |
|---|---|
| 0-1 | Apariencia > Temas > **activar Hello Elementor** (atec purga sola; las ubicaciones de menú de Hello vuelven con sus `theme_mods`) |
| 1-2 | Plugins > **activar Header-Footer Elementor** |
| 2-5 | `node tools/theme/ops/rollback.mjs --date <G2> --confirm` (antes, sin `--confirm`, el *dry-run* lista lo que hará y los ids de `nuevas.json`). **Requisito:** la carpeta `<workspace>/backups/geboartdev/<G2>/` intacta, con los `page-<id>.json` y `nuevas.json` (lo escribió el paso 5 de 9.3). [Seguro] Si falta `nuevas.json`, el script **aborta sin escribir nada**; solo se añade `--sin-nuevas` si el paso 5 no llegó a publicar ninguna página (si publicó alguna, se reconstruye `nuevas.json` con sus ids antes de seguir). Orden que ejecuta el script, **que no se reproduce ni se invierte a mano**: 1) restaura `content.raw`, `template` y `_elementor_edit_mode` de las 8 páginas (168, 560, 420, 254, 2063, 801, 820 y 1129) y relee cada una; 2) pone `page_for_posts=0` y comprueba que quedó en 0; 3) **después** restaura `_elementor_edit_mode` de la 5730 desde su respaldo (`builder`); con `page_for_posts=5730` Elementor responde 403 `rest_cannot_update` (hallazgo del simulacro E1); 4) pasa a `draft` los ids de `nuevas.json` y comprueba cada uno. [Seguro] `page_for_posts` **no se reasigna** después: queda en 0, que es el valor previo a G2 (sección 1). `_elementor_data` nunca se tocó. Si el script falla a mitad, se corrige la causa y se vuelve a ejecutar completo (es idempotente); no se completan los pasos por la interfaz |
| 5-6 | Purga de atec desde la barra de administración |
| 6-9 | `smoke.mjs --expect hello` (9 páginas, /blog/, 3 categorías y 20 entradas; las 3 nuevas deben dar 404) |

- **Si wp-admin no responde** (error fatal del tema): el correo del modo de recuperación de WordPress permite entrar con el tema pausado y activar Hello. Como último recurso, se renombra la carpeta `geboartdev` desde el gestor de archivos.
- Los respaldos de los borradores 8104-8110 se conservan, aunque ya estén en la papelera.
- La carpeta de respaldo de G2 (con `nuevas.json`) se conserva al menos hasta G3; sin ella la vuelta atrás automática no es posible.
- La vuelta atrás solo cubre a Hello mientras Elementor y HFE sigan instalados (hasta G4).
- **El simulacro cronometrado en Playground (E1) es requisito de G2.** [Seguro] Resultado en la revisión 3 de [[Implementacion - tema WordPress FDE]]: activación 234,5 s + vuelta atrás 182,2 s = **416,7 s (6,9 min)** en Playground con WordPress 7.1.5 y PHP 8.2 (ejecuciones anteriores: 6,2 y 6,0 min). No incluye el respaldo de hosting, los menús, la purga de caché ni Chatway/GTranslate. [Probable] Un hosting real es más rápido que Playground en WASM; queda repetir el simulacro en el servidor real antes de G2.
- [Seguro] El script no relee la 5730 tras restaurar su meta (N3 del re-review, menor). Hasta que se corrija, el smoke del minuto 6-9 debe confirmar que /blog/ vuelve a renderizar con Elementor.

---

## 10. Plan de implementación

Orden estricto. Cada tarea termina con evidencia en la nota de QA.

| # | Tarea | Responsable | Depende de | Hecho cuando |
|---|---|---|---|---|
| T0 | Pre-checks de solo lectura:<br>- `php -v` local y versión de PHP del servidor (Salud del sitio);<br>- `docker --version`;<br>- despliegue automático (9.1);<br>- cabeceras `X-Cache` y `x-litespeed-cache`;<br>- `GET /wp/v2/settings` expone `page_for_posts`;<br>- BetterDocs con documentos;<br>- Essential Blocks en entradas (muestra);<br>- en Playground: `wp_theme_preview` en el front, `--wp--custom--*` en `:root` o en `body`, `_elementor_edit_mode=""` escribible y `[gtranslate]` dentro de `geboartdev/menu` | backend-dev | G0 | Tabla de resultados en QA |
| F0 | `npx modern-web-guidance@latest search` para `dialog`, `details`, radios segmentados, marquee pausable y `prefers-color-scheme` | frontend-dev | G0 | Notas en la nota de implementación |
| F1 | Andamiaje de `<tema>`: `style.css`, `functions.php`, `readme.txt` y **`theme.json` con todos los tokens de MASTER**. `.gitignore` y `<tools>/.htaccess` | frontend-dev (+ backend-dev en `.gitignore`) | T0 | `theme-json`, `tokens-master` y `contrast` en verde |
| Q1 | Andamiaje de `<tools>`: `package.json` con versiones exactas, `fixtures/master-tokens.json`, `forbidden.json` y pruebas unitarias de la sección 8.2 (en rojo donde falte la implementación) | qa-engineer | F1 | `npm --prefix tools/theme test` se ejecuta |
| F2 | Modos: `modes.css` (solo `var()`), script del `<head>`, bloque `selector-modo`, `language_attributes` y `color-scheme` | frontend-dev | F1 | `mode-script` y `no-hardcoded` en verde |
| F3 | Tipografía: WOFF2 de Plus Jakarta Sans + `OFL.txt`, `fontFace`, token raíz, preload dinámico y la ranura de Gilroy con `LEEME.txt` | frontend-dev | F1 | `budget` (fuentes) en verde |
| F4 | Logo: export SVG (2.5) o WebP provisional; bloque `logo`; icono del sitio e imagen OG en Medios | frontend-dev (export: dueño si es con Illustrator) | A5 | SVG ≤ 8 KB, revisión visual |
| F5 | `base.css`, estilos de bloque (`is-style-*`), CSS por bloque con `wp_enqueue_block_style` y `editor.css` | frontend-dev | F2, F3, F0 | `no-hardcoded` y `budget` (CSS) en verde |
| B1 | `settings.php` (5.1), `bindings.php` (5.2), `cpt-proyecto.php` y `query-filters.php` (5.3), `cache.php` (2.7) e `integrations.php` | backend-dev | F1 | `php-escape` y `lint-php` en verde; prueba unitaria del filtro de tipos de la purga |
| F6 | Partes `header` y `footer`: bloque `menu`, menú móvil `<dialog>`, CTA, GTranslate, selector y `post-meta` | frontend-dev | F5, B1 | axe sin errores en la cabecera en los 3 modos |
| F7 | Las 13 plantillas, incluidas las del blog (2.6.4), con CSS de prosa y reglas contra el desbordamiento | frontend-dev | F6 | `templates` en verde; las 25 entradas de prueba sin scroll horizontal a 360 px |
| F8 | Patrones por sección (2.6.1 y 2.6.2) con el texto del copy v2.2 (sin lo señalado en H13 hasta A7), patrones sincronizados, patrones de creación de página y plantilla del CPT (2.6.3) | frontend-dev | F5, B1 | `patterns`, `forbidden-strings` y `recipes` en verde |
| F9 | `theme.js`: `<dialog>`, pausa de la cinta, cabecera al hacer scroll y filtro de proyectos con `aria-live`. `topologia.js` (Should) | frontend-dev | F6 | `budget` (JS) en verde; prueba sin JS |
| F10 | Menús nuevos (2.6.6) en Playground y recetas de las 10 páginas (`<tools>/migrate/recipes/*`) | frontend-dev | F8 | `recipes` en verde |
| B2 | `<tools>/ops/*` (5.6) | backend-dev | F8 | `ops` en verde |
| Q2 | Playground (`blueprint.json`, `playground.mjs`) + Playwright + axe (8.3) | qa-engineer | F7-F10, B2 | `npm --prefix tools/theme run test:all` en verde |
| E1 | Simulacro en Playground: activación y vuelta atrás cronometradas (≤ 10 min) | backend-dev y qa-engineer | Q2 | Tiempo registrado en QA |
| G1 | Dueño: autoriza subir el zip (sin activar) | Dueño | E1 | OK en `Decisiones/` |
| T1 | `build:zip` y subida; `backup.mjs`; `drafts.mjs --confirm` (10 borradores en bloques); `seed-projects.mjs --confirm` (en borrador); menús nuevos sin asignar | backend-dev | G1 | Lista de URL de vista previa en QA |
| Q3 | QA sobre la vista previa (sección 11) + `legacy-scan` | qa-engineer | T1 | Nota de QA APROBADO |
| G1b | Dueño revisa la vista previa y aprueba | Dueño | Q3 | OK registrado |
| G2 | Ventana de activación (9.3) | Dueño, backend-dev y qa-engineer | G1b | Smoke y QA post-activación en verde, o vuelta atrás |
| Q4 | QA post-activación completa + Lighthouse móvil (5 URL) + README del repo (versión 1.0.0) y del tema | qa-engineer | G2 | Definition of Done |
| G3 | A los 14 días o más: `scan-elementor.mjs` = 0 → desactivar complementos y Elementor (2.7); revocar `tema-adr-002` | backend-dev con el OK del dueño | Q4 | Smoke en verde tras cada desactivación; Lighthouse de referencia de H-11 |
| G4 | A los 30 días o más: borrar plugins de Elementor y Hello Elementor, con un respaldo previo | Dueño | G3 | — |

---

## 11. Criterios de aceptación para qa-engineer

**A. Tokens y marca**
- `theme.json` coincide al 100 % con MASTER: 17 primitivas, los semánticos de los 3 modos, 15 estilos tipográficos, 8 espaciados, 5 radios y 3 movimientos.
- 0 valores literales fuera de `theme.json`.
- Al cambiar `flush-orange` en `theme.json`, cambian todas las plantillas.
- Al cambiar el token de fuente a `gilroy` (con archivos de prueba), cambia todo el texto y el preload.

**B. Modos**
- 3 modos con 0 violaciones de axe.
- Sin parpadeo: `data-theme` presente antes del primer pintado.
- `prefers-color-scheme` respetado sin preferencia guardada.
- La preferencia persiste.
- Selector operable con el teclado, a 44×44, con el estado anunciado.

**C. Contenido editable**
- Cada texto de la portada, /portafolio/ y /contratar/ se edita en el editor sin HTML.
- Teléfono, WhatsApp, correos, agenda y precios cambian en todas sus apariciones al editar Ajustes > GeboArt.Dev.
- Un canal vacío no se pinta.
- Los proyectos se crean, reordenan y despublican desde wp-admin.
- Editar `banda-cta` cambia todas las páginas.

**D. Menús**
- 4 ubicaciones disponibles en Apariencia > Menús.
- `[gtranslate]` funciona en la cabecera.
- Main (5) y Footer (6) sin cambios (comparación con el respaldo).
- Menú móvil `<dialog>` operable con el teclado y el lector de pantalla.

**E. Blog**
- 50 entradas al azar + las 10 más visitadas: 200, con título, fecha, categoría, imagen (si existe), contenido y navegación.
- /blog/ y las 8 categorías paginan hasta la última página.
- Búsqueda con y sin resultados.
- 404 real.
- 0 cambios de enlaces permanentes (comparación de los sitemaps de Yoast antes y después).
- Sin desbordamiento a 360 px.
- El contenido de las entradas no cambia: el SHA de `content.raw` de una muestra de 20 es igual antes y después.

**F. Plugins**
- Yoast: 1 `title`, 1 description, 1 canonical, OG y JSON-LD en 4 tipos de URL.
- Chatway visible y sin tapar el CTA del hero a 360 px.
- GTranslate con teclado.
- Jetpack, Site Kit y Akismet sin errores de consola atribuibles al tema.
- 1 solo enlace de salto (Pojo).
- Marker.io ausente para los anónimos.

**G. Accesibilidad y rendimiento**
- axe con 0 violaciones en las 11 URL × 3 modos.
- Revisión manual con teclado y lector de pantalla (NVDA) en la portada, /contratar/ y una entrada.
- Presupuestos de la sección 7.2 en verde.
- 0 jQuery del tema.
- 0 peticiones externas del tema.
- Lighthouse móvil en las 5 URL (registro después de G2 y meta exigible después de G3).
- `legacy-scan` limpio o con justificación.

**H. Integridad**
- 0 cadenas prohibidas (8.4) en el tema y en el HTML renderizado (en el blog, fuera del contenido de las entradas).
- Precios 700/600/650 iguales en el texto y en los WhatsApp.
- Sin "13 sitios" ni "Formulario de 2 minutos" mientras no exista el formulario.

**I. Operación**
- Simulacro de vuelta atrás ≤ 10 min (E1) y smoke en verde después.
- `_elementor_data` de las 9 páginas con el mismo SHA que antes de G2.
- Respaldo de hosting confirmado por el dueño.
- 8104-8110 en la papelera solo después del QA post-activación.

**J. Documentación**
- README del repo y `readme.txt` del tema con el cambio y la versión 1.0.0 (cambio mayor del sitio; el tema nace en 1.0.0).
- Funciones y bloques documentados con DocBlocks.
- Nota de QA en `<vault>/GeboArt.Dev/Proyectos/GeboArtDev/QA/QA - tema WordPress FDE.md`.

---

## 12. Riesgos, consecuencias y aprobaciones

### 12.1 Riesgos

| # | Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|---|
| R1 | `wp_theme_preview` no se aplica en el front | Media [Especulando] | Medio | T0 en Playground; plan B: Theme Switcha (A11) o staging |
| R2 | GTranslate no procesa `[gtranslate]` dentro del bloque de menú | Baja [Probable] | Medio | T0 en Playground; alternativa: el bloque Shortcode `[gtranslate]` en la parte `header` |
| R3 | HFE inyecta su cabecera con el tema nuevo | Media | Medio | Se desactiva en el paso 2 de G2 |
| R4 | Elementor sigue sustituyendo el contenido si `_elementor_edit_mode` no se vacía por REST | Baja [Probable] (H2) | Alto | T0 con un borrador desechable; plan B: vaciarlo desde el editor con "Volver al editor de WordPress" |
| R5 | La caché atec sirve páginas viejas tras editar en el editor de bloques (H3) | Alta sin mitigación | Medio | `inc/cache.php` + purga manual en el runbook |
| R6 | Deriva del Editor del sitio (cambios en la base de datos que prevalecen sobre el tema) | Media | Medio | `drift-check.mjs` + `contentOnly` + paleta cerrada (2.8) |
| R7 | Cambia la paginación de /blog/ al pasar a página de entradas (URL de paginación del widget de Elementor frente a `/blog/page/N/`) | Media [Probable] | Bajo | QA compara las URL paginadas indexadas en Search Console; `redirect_canonical` o una regla 301 si hace falta (A13) |
| R8 | Kit de Elementor cargado en todo el sitio hasta G3 | Media [Probable] | Bajo | La meta de Lighthouse se exige después de G3 |
| R9 | Essential Blocks usado dentro de las entradas | Baja | Medio | `scan-elementor.mjs` antes de desactivarlo |
| R10 | Gilroy sin licencia publicado por accidente | Media sin `.gitignore` | Alto (legal) | `.gitignore` antes del primer commit; mover la carpeta fuera de `<repo>` (A3) |
| R11 | La versión de PHP del servidor es menor que 8.2.35 (enmienda 2026-12-01; antes 8.1) | Baja (el dueño confirma ≥ 8.2.35, M8) | Alto | Salud del sitio antes de G1 y G2; si es menor, no se sube el tema |
| R12 | Despliegue automático desconocido de Production | Media | Medio | Verificación 9.1; la fusión solo después de G2 |
| R13 | El contraste en el navegador difiere del calculado (transparencias, degradados) | Media | Medio | axe en los 3 modos; la banda CTA con texto blanco sobre el degradado medida en los dos extremos (6,34 y 8,51) |
| R14 | El copy v2.2 contiene "13 sitios" y "Formulario de 2 minutos" | Seguro (H13) | Medio | A7; las cadenas prohibidas lo bloquean |
| R15 | El simulacro de la vuelta atrás en Playground no replica la caché ni LiteSpeed | Alta | Bajo | La vuelta atrás real incluye la purga y el smoke anónimo |
| R16 | Opciones de la CLI de Playground distintas en Windows | Media [Probable] | Bajo | Uso programático con `runCLI` y versión fijada |
| R17 | Se pierde o se mueve la carpeta de respaldo de G2 (con `nuevas.json`) antes de una vuelta atrás | Baja | Alto | 9.3 paso 5 y 9.4: conservarla hasta G3; el rollback aborta sin ella salvo `--sin-nuevas` |

**Consecuencias positivas:**
- El dueño edita contenido, cabecera, pie y blog sin desarrollo.
- Los tokens viven en un solo lugar y se comprueban con pruebas.
- Sin jQuery, sin CDN y sin Elementor tras G3.
- Se conservan los ids, slugs, metas de Yoast y URL.
- La vuelta atrás es barata mientras Elementor siga instalado.

**Consecuencias negativas:**
- Hay que mantener 4 bloques dinámicos y un harness de pruebas con 3 dependencias de desarrollo.
- El logo no sale de la Biblioteca de medios.
- La deriva del Editor del sitio exige disciplina.
- Hay unos 3 minutos de aspecto mixto durante la activación.
- La paleta cerrada impide colores libres en el editor (es intencionado).

### 12.2 Aprobaciones que requiere el dueño

| # | Decisión | Recomendación |
|---|---|---|
| A0 | Aprobar el ADR 002: block theme `geboartdev` | Sí |
| A1 | `data-theme` (y no `data-mode`) con los valores `oscuro`, `medio` y `claro`; se actualiza MASTER | Sí |
| A2 | Menús nuevos en lugar de modificar Main (5) y Footer (6) (desviación de H-04, criterio 2) | Sí |
| A3 | Ignorar la carpeta Stitch en git y moverla a `<workspace>/design-source/` | Sí |
| A4 | Licencia web de Gilroy (P-1): sin ella, Plus Jakarta Sans | Plus Jakarta Sans hasta que haya licencia |
| A5 | Exportar el SVG del logo (Illustrator del dueño o Inkscape portable) | Illustrator |
| A6 | Logo servido desde el tema y no desde la Biblioteca de medios (desviación de H-02, criterio 4) | Sí |
| A7 | Quitar "13 sitios" y el microcopy "Formulario de 2 minutos" / "Este formulario toma unos 2 minutos" mientras no haya formulario (vuelve al copywriter) | Sí |
| A8 | Formulario H-16 con Jetpack Forms (ya instalado): sí o no, y cuándo | No en esta iteración |
| A9 | Marker.io solo para usuarios con sesión | Sí |
| A10 | Dependencias de desarrollo locales (`@playwright/test`, `@axe-core/playwright` y `@wp-playground/cli`) y descarga de Chromium (unos 150 MB) | Sí ($0) |
| A11 | Theme Switcha solo si falla la vista previa nativa | Solo si R1 ocurre |
| A12 | Commitear la regla `.env` y denegar `.env` en el `.htaccess` del servidor (pendiente de ADR 001) | Sí |
| A13 | `page_for_posts=5730` (/blog/ como página de entradas) | Sí |
| A14 | Modo por defecto: `sistema` (respeta el sistema operativo; si no hay preferencia del sistema, oscuro) frente a fijo oscuro o medio (P-5) | `sistema` |
| A15 | Pendientes de la UX: P-2 (serif), P-3 (color de error), P-4 (área de respeto del logo), P-6 (correos y redes) y P-7 (capturas) | Los valores por defecto de MASTER |
| G1, G1b, G2, G3, G4 | Subir el zip, aprobar la vista previa, la ventana de activación (con respaldo de hosting), desactivar Elementor y borrar plugins | — |

---

## 13. Enmiendas

### Enmienda 2026-12-01 (architect): runbook de vuelta atrás y PHP mínimo

Origen: hallazgo **N1** de [[Review - tema WordPress FDE]] (re-review del 2026-12-01) y la revisión 3 de [[Implementacion - tema WordPress FDE]]. Contrastado con `<tools>/ops/rollback.mjs` y `<tools>/ops/swap.mjs` (solo lectura; no se tocó código).

1. **`nuevas.json`** [Seguro]: `swap --publish-new` añade el id publicado a `<workspace>/backups/geboartdev/<fecha>/nuevas.json` (`swap.mjs:28-30`). `rollback` lo lee para pasar las nuevas a `draft`; si falta, aborta antes de escribir, salvo `--sin-nuevas` (`rollback.mjs:19-20`). Cambian 2.6.5 (paso 4), 5.6 (filas de `swap` y `rollback`), 9.3 (paso 5) y 9.4. Se añade R17.
2. **Orden `page_for_posts` / meta de 5730** [Seguro]: el script restaura las 8 páginas, pone `page_for_posts=0` y comprueba el valor, y **después** restaura `_elementor_edit_mode` de la 5730 (`rollback.mjs:40-46`). Con `page_for_posts=5730`, Elementor responde 403 `rest_cannot_update` (hallazgo del simulacro E1). El script **no reasigna** `page_for_posts`: queda en 0, que era el valor previo a G2. El orden no se invierte ni se reproduce a mano.
3. **Simulacro E1** [Seguro]: 416,7 s (6,9 min) de activación + vuelta atrás en Playground con WordPress 7.1.5 y PHP 8.2. Queda repetirlo en el servidor real antes de G2.
4. **PHP mínimo 8.2.35** (decisión del dueño que cierra M8): sustituye a "8.1" en 2.1 (`Requires PHP`), H11, 8.1 (entorno local y blueprint) y R11. Se añade el requisito previo de 9.3.
5. Siguen abiertos y fuera de esta enmienda: N2-N5 (menores; N3 se mitiga en 9.4 con el smoke de /blog/).

[[Proyectos/GeboArtDev/GeboArtDev]]
