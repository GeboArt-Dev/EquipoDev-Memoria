---
tipo: design-system
proyecto: GeboArtDev
estado: borrador-para-aprobacion
fecha: 2026-11-30
autor: ux-designer
tags: [GeboArtDev, design-system]
---

# Design system MASTER: GeboArt.Dev (tema WordPress FDE)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · UX: [[UX - tema WordPress FDE]] · Spec: [[Spec - tema WordPress FDE]] · Decisión: [[Decision - tema WordPress Stitch 2026-11-30]]

Fuente única de tokens del tema (atributo `data-theme`, decisión 6 del 2026-11-30; sustituye a `data-mode`). Orden de autoridad: **1) Manual de Marca GeboArt.Dev®** (`Logo GeboArt.Dev/Manual de Marca/Manual de Marca GeboArt.Dev.pdf`, 18 páginas), **2) `gebaortdev_design_system.md`** (Stitch), **3) los colores de los 3 modos del HTML de Stitch**, formalizados por la decisión del 2026-11-30. Cada token indica su origen: `[Manual]`, `[DS]` (design system de Stitch), `[Stitch-modo]` (HTML de Stitch, aprobado como token por la decisión) o `[Derivado]` (calculado a partir del manual, con su justificación).

Regla de uso: el tema solo consume variables semánticas (`--gad-color-bg`, `--gad-color-text`…). Los valores de primitivas solo aparecen en este documento y en el bloque central de tokens (`theme.json` + `tokens.css`). 0 colores, familias o tamaños escritos fuera de ese bloque (H-02).

---

## 1. Lo que dice el manual (literal)

| Elemento | Manual | Página |
|---|---|---|
| Color primario | **Orient** `#006884` · RGB 0/104/132 · CMYK 91/50/34/10 · Pantone P 114-14 C | 1.2 Colores corporativos |
| Color secundario | **Blue Stone** `#005468` · RGB 0/84/104 · CMYK 94/58/43/24 · Pantone P 111-15 C | 1.2 |
| Color secundario | **Flush Orange** `#FF7B00` · RGB 255/123/0 · CMYK 0/64/100/0 · Pantone P 27-8 C | 1.2 |
| Tipografía | "La tipografía corporativa es la familia tipográfica **Gilroy**" | 1.3 |
| Versiones | Logotipo (wordmark "GeboArt.Dev"), Isotipo ("G/<>®"), Miniatura ("G" con punto). Versión principal a color; si no es posible por razones técnicas, blanco y negro | 1.1 y 2.1 |
| Aplicaciones correctas | Sobre fondos no corporativos o fotografías: logo en **blanco o negro** según la luminosidad del fondo. Asegurar máxima visibilidad, legibilidad y contraste | 2.2 |
| Aplicaciones incorrectas | Recolorear (todo naranja), opacidades, deformar, cambiar el espaciado entre letras, recortar u ocultar el logo, cambiar la tipografía del logotipo | 2.3 |
| Áreas de respeto y tamaño mínimo | **No las define** | — |
| Fondos de portada del manual | Degradado Orient → Blue Stone con logo en blanco y punto naranja | Portada, p. 3 y contraportada |

---

## 2. Color

### 2.1 Primitivas

| Token | Valor | Origen | Justificación |
|---|---|---|---|
| `orient` | `#006884` | [Manual] | Primario |
| `blue-stone` | `#005468` | [Manual] | Secundario |
| `flush-orange` | `#FF7B00` | [Manual] | Secundario, acento y CTA |
| `white` | `#FFFFFF` | [Manual] | Versión blanca del logo (2.1, 2.2) |
| `ink` | `#031217` | [Stitch-modo] | Sombra de Orient (tono 195°, mismo matiz que Orient 193°). Fondo del modo oscuro y texto del modo claro |
| `orient-900` | `#07242E` | [Stitch-modo] | Sombra de Orient (tono 195°). Superficie del modo oscuro (en Stitch `rgba(7,36,46,.94)`, se fija opaco para poder medir contraste) |
| `orient-850` | `#0C3340` | [Stitch-modo] | Sombra de Orient (tono 195°). Control del modo oscuro |
| `orient-800` | `#003B4A` | [Stitch-modo] | Sombra de Blue Stone (tono 192°). Fondo del modo medio |
| `orient-400` | `#3D8BA3` | [Derivado] | Tinte de Orient (tono 194°). Nuevo: borde de inputs del modo oscuro, porque Orient puro sobre `ink` da 3,00:1 (en el límite) |
| `orient-200` | `#CBE0E8` | [Stitch-modo] | Tinte de Orient (tono 196°). Texto secundario en los modos oscuro y medio |
| `orient-100` | `#E5F0F4` | [Stitch-modo] | Tinte de Orient. Control del modo claro |
| `orient-50` | `#F3F8FA` | [Stitch-modo] | Tinte de Orient. Fondo del modo claro |
| `slate-ink` | `#2B5968` | [Stitch-modo] | Blue Stone desaturado (tono 195°). Texto secundario del modo claro |
| `paper` | `#F8FAFC` | [Stitch-modo] | Blanco roto. Texto principal de los modos oscuro y medio (evita el brillo del blanco puro en textos largos) |
| `flush-orange-hover` | `#FF9433` | [Stitch-modo] | Tinte de Flush Orange (tono 29°). Hover del CTA |
| `flush-orange-300` | `#FFB066` | [Derivado] | Tinte de Flush Orange (tono 29°, igual al del manual). Nuevo: texto de acento del modo medio, donde `#FF7B00` sobre Blue Stone da 3,28:1 |
| `flush-orange-ink` | `#A84F00` | [Derivado] | Sombra de Flush Orange (tono 28°). Nuevo: texto de acento del modo claro, donde `#FF7B00` sobre `#F3F8FA` da 2,43:1 |

**Colores de Stitch que se retiran** (no salen del manual ni son necesarios): `#000000` y `#111C24` (degradados del hero y del pie), `#141416`, `#1F1F22`, `#2A2A2D`, `#27272A`, `#9CA3AF`, `#6B7280`, `#D1D5DB` (grises neutros de Tailwind), `#0088AD`/`rgba(0,136,173,…)` (bordes), `#38BDF8`, `#00A3CC`, sky-400, purple-400, amber-400 `#FBBF24`/`#B45309`, emerald-400 `#34D399`/`#047857`, `#091218`, `#E6F2F5` (sustituido por `orient-200`, diferencia imperceptible). El ámbar de los eyebrows de casos pasa a `accent-text`; el verde de "estado" desaparece con la bitácora.

**Estados semánticos sin colores fuera del manual.** Éxito y error no usan verde ni rojo: se distinguen por **icono + texto + borde** (WCAG 1.4.1, el color nunca es la única señal). Éxito usa Orient/texto principal; error usa el acento naranja de cada modo. [Pregunta abierta P-3: si el dueño prefiere un rojo de error convencional, se añade como token funcional con su medición.]

### 2.2 Tokens semánticos por modo

Selector: `html[data-theme="oscuro|medio|claro"]`. Modo por defecto: el que configure el dueño (propuesta: `oscuro`, que es el de Stitch).

| Token semántico | Oscuro | Medio | Claro | Uso |
|---|---|---|---|---|
| `--gad-color-bg` | `ink` #031217 | `orient-800` #003B4A | `orient-50` #F3F8FA | Fondo de página |
| `--gad-color-surface` | `orient-900` #07242E | `blue-stone` #005468 | `white` #FFFFFF | Tarjetas, modales, acordeón |
| `--gad-color-control` | `orient-850` #0C3340 | `orient` #006884 | `orient-100` #E5F0F4 | Botón secundario, chips, selector de modo, inputs |
| `--gad-color-text` | `paper` #F8FAFC | `paper` #F8FAFC | `ink` #031217 | Texto principal y títulos |
| `--gad-color-text-muted` | `orient-200` #CBE0E8 | `orient-200` #CBE0E8 | `slate-ink` #2B5968 | Texto secundario, metadatos, placeholders, eyebrows |
| `--gad-color-accent` | `flush-orange` #FF7B00 | `flush-orange` #FF7B00 | `flush-orange` #FF7B00 | Relleno del CTA principal, punto del eyebrow, detalles decorativos |
| `--gad-color-on-accent` | `ink` #031217 | `ink` #031217 | `ink` #031217 | Texto sobre el CTA naranja |
| `--gad-color-accent-hover` | #FF9433 | #FF9433 | #FF9433 | Hover del CTA |
| `--gad-color-accent-text` | `flush-orange` #FF7B00 | `flush-orange-300` #FFB066 | `flush-orange-ink` #A84F00 | Texto naranja: eyebrows de casos, numeración de pasos, enlaces, mensajes de error |
| `--gad-color-brand` | `orient` #006884 | `orient` #006884 | `orient` #006884 | Relleno de marca (botón de marca, banda CTA) |
| `--gad-color-on-brand` | `white` | `white` | `white` | Texto sobre Orient o Blue Stone |
| `--gad-color-border-subtle` | `rgba(61,139,163,.28)` (orient-400) | `rgba(255,255,255,.18)` | `rgba(0,104,132,.18)` (orient) | Líneas decorativas, divisores, borde de tarjetas (no exige 3:1) |
| `--gad-color-border-strong` | `orient-400` #3D8BA3 | `orient-200` #CBE0E8 | `slate-ink` #2B5968 | Borde de inputs, checkboxes y controles que dependen del borde (exige 3:1) |
| `--gad-color-focus` | `flush-orange` #FF7B00 | `paper` #F8FAFC | `blue-stone` #005468 | Anillo de foco |
| `--gad-color-selected-bg` | `flush-orange` #FF7B00 | `paper` #F8FAFC | `orient` #006884 | Opción activa del selector de modo, chip de filtro activo |
| `--gad-color-selected-text` | `ink` #031217 | `orient-800` #003B4A | `white` | Texto de la opción activa |
| `--gad-color-scrim` | `rgba(3,18,23,.72)` | `rgba(3,18,23,.72)` | `rgba(3,18,23,.72)` | Fondo detrás de modales y menú móvil |
| `--gad-color-header` | `rgba(3,18,23,.90)` | `rgba(0,59,74,.90)` | `rgba(243,248,250,.92)` | Cabecera fija con scroll (con `backdrop-filter: blur(12px)`) |
| `--gad-gradient-brand` | `linear-gradient(135deg, #006884, #005468)` | igual | igual | Banda CTA final y pie (degradado de la portada del manual) |
| `--gad-color-success-border` | `orient-400` | `orient-200` | `orient` | Borde del mensaje de éxito (con icono ✓ y texto) |
| `--gad-color-error` | = `accent-text` | = `accent-text` | = `accent-text` | Texto y borde de error (con icono y prefijo "Error:") |

### 2.3 Contraste WCAG 2.1 AA (razones calculadas)

Fórmula WCAG 2.x: luminancia relativa sRGB y razón (L1 + 0,05) / (L2 + 0,05). Luminancias usadas: #031217 0,0051 · #07242E 0,0150 · #0C3340 0,0282 · #003B4A 0,0362 · #005468 0,0734 · #006884 0,1157 · #3D8BA3 0,2210 · #2B5968 0,0866 · #A84F00 0,1392 · #FF7B00 0,3543 · #FF9433 0,4268 · #FFB066 0,5327 · #CBE0E8 0,7184 · #E5F0F4 0,8551 · #F3F8FA 0,9309 · #F8FAFC 0,9536 · #FFFFFF 1. Umbrales: texto normal ≥ 4,5:1; texto grande (≥ 24 px, o ≥ 18,66 px en negrita) y componentes/foco ≥ 3:1.

**Modo oscuro**

| Par (primer plano / fondo) | Razón | Resultado |
|---|---|---|
| text #F8FAFC / bg #031217 | 18,20 | AA y AAA |
| text / surface #07242E | 15,43 | AA |
| text / control #0C3340 | 12,84 | AA |
| text-muted #CBE0E8 / bg | 13,94 | AA |
| text-muted / surface | 11,81 | AA |
| text-muted / control | 9,83 | AA |
| accent-text #FF7B00 / bg | 7,33 | AA |
| accent-text / surface | 6,22 | AA |
| accent-text / control | 5,17 | AA |
| on-accent #031217 / CTA #FF7B00 | 7,33 | AA |
| on-accent / CTA hover #FF9433 | 8,65 | AA |
| white / brand #006884 | 6,34 | AA |
| white / blue-stone #005468 (fin del degradado) | 8,51 | AA |
| border-strong #3D8BA3 / bg · surface · control | 4,92 · 4,17 · 3,47 | ≥ 3 (componente) |
| focus #FF7B00 / bg · surface · control | 7,33 · 6,22 · 5,17 | ≥ 3 |
| selected-bg #FF7B00 / control (contenedor del selector) | 5,17 | ≥ 3 (estado) |
| selected-text #031217 / selected-bg | 7,33 | AA |
| Orient #006884 / bg (solo referencia) | 3,00 | Por eso no se usa Orient como borde ni como texto en oscuro |

**Modo medio**

| Par | Razón | Resultado |
|---|---|---|
| text #F8FAFC / bg #003B4A | 11,64 | AA |
| text / surface #005468 | 8,13 | AA |
| text / control #006884 | 6,06 | AA |
| text-muted #CBE0E8 / bg | 8,91 | AA |
| text-muted / surface | 6,23 | AA |
| text-muted / control | 4,64 | AA |
| accent-text #FFB066 / bg | 6,76 | AA |
| accent-text #FFB066 / surface | 4,72 | AA |
| accent-text #FFB066 / control | 3,52 | Solo texto grande o decorativo. **Regla: no poner texto naranja sobre `control` en modo medio** |
| on-accent #031217 / CTA #FF7B00 | 7,33 | AA |
| CTA #FF7B00 / bg (borde del botón) | 4,69 | ≥ 3 |
| white / brand #006884 | 6,34 | AA |
| border-strong #CBE0E8 / bg · surface · control | 8,91 · 6,23 · 4,64 | ≥ 3 |
| focus #F8FAFC / bg · surface · control | 11,64 · 8,13 · 6,06 | ≥ 3 |
| selected-bg #F8FAFC / control #006884 | 6,06 | ≥ 3 (estado) |
| selected-text #003B4A / #F8FAFC | 11,64 | AA |
| Referencia: #FF7B00 / surface #005468 | 3,28 | Falla como texto normal; por eso existe `flush-orange-300` |

**Modo claro**

| Par | Razón | Resultado |
|---|---|---|
| text #031217 / bg #F3F8FA | 17,79 | AA |
| text / surface #FFFFFF | 19,04 | AA |
| text / control #E5F0F4 | 16,41 | AA |
| text-muted #2B5968 / bg | 7,18 | AA |
| text-muted / surface | 7,69 | AA |
| text-muted / control | 6,63 | AA |
| accent-text #A84F00 / bg | 5,19 | AA |
| accent-text / surface | 5,55 | AA |
| accent-text / control | 4,78 | AA |
| Orient #006884 como texto o enlace / bg · surface · control | 5,92 · 6,34 · 5,46 | AA |
| Blue Stone #005468 / bg · control | 7,95 · 7,33 | AA |
| on-accent #031217 / CTA #FF7B00 | 7,33 | AA (el botón se identifica por su texto; 1.4.11 no exige 3:1 al relleno) |
| white / brand #006884 | 6,34 | AA |
| border-strong #2B5968 / bg · surface · control | 7,18 · 7,69 · 6,63 | ≥ 3 |
| focus #005468 / bg · surface · control | 7,95 · 8,51 · 7,33 | ≥ 3 |
| selected-bg #006884 / control #E5F0F4 | 5,46 | ≥ 3 (estado) |
| selected-text white / #006884 | 6,34 | AA |
| Referencia Stitch: #FF7B00 / #F3F8FA | 2,43 | Falla (detectado en la spec, H-09). Corregido con `flush-orange-ink` |

Estados deshabilitados: exentos de contraste (WCAG 1.4.3), pero se marcan con `aria-disabled`/`disabled`, opacidad 0,5 y cursor `not-allowed`; nunca se usa solo el color.

---

## 3. Tipografía

### 3.1 Familias

| Token | Valor | Origen |
|---|---|---|
| `--gad-font-sans` | `"Gilroy", "Plus Jakarta Sans", ui-sans-serif, system-ui, "Segoe UI", Roboto, Arial, sans-serif` | [Manual] Gilroy. Plus Jakarta Sans es el sustituto que fija el DS de Stitch |
| `--gad-font-mono` | `ui-monospace, "SFMono-Regular", Menlo, Consolas, "Liberation Mono", monospace` | [Derivado] Fuente del sistema (0 KB). Solo para eyebrows técnicos, etiquetas y `code`/`pre` del blog |

**Se retiran del DS de Stitch:** Instrument Serif (las palabras en cursiva serif como "producción real.") y JetBrains Mono. El manual define una sola familia. El énfasis editorial pasa a **Gilroy Medium Italic** + `--gad-color-accent-text` (en títulos grandes, donde el acento cumple también como texto grande). [Pregunta abierta P-2 si el dueño quiere conservar Instrument Serif como excepción].

**Licencia de Gilroy.** La carpeta `Font/` trae los archivos (`Gilroy Font/*.ttf, *.woff, *.eot`, más `Gilroy-Font.zip`) pero **ningún archivo de licencia** (sin .txt, .pdf ni .html; el contenido del zip no se inspeccionó). Hay duplicados con sufijo "- Copy". Gilroy es una fuente comercial (Radomir Tinkov); el uso web exige licencia web. [Seguro: no hay licencia en la carpeta.] [Probable: los archivos proceden de una descarga sin licencia web.] Hasta que el dueño confirme la licencia web:
- **Con licencia:** autoalojar Gilroy en WOFF2 (convertir desde los WOFF/TTF, si la licencia lo permite) con 5 archivos: Regular 400, Medium 500, SemiBold 600, Bold 700 y MediumItalic 500. `font-display: swap`, `preload` solo de Medium y Regular.
- **Sin licencia (por defecto en desarrollo):** autoalojar **Plus Jakarta Sans** (licencia OFL) con los mismos pesos. Nada de Google Fonts por CDN (H-11).
- Nunca incrustar fuentes en base64 en el HTML (lo que hace Stitch, ~270 KB por página).

Nota: el texto corrido del propio manual parece estar compuesto en Poppins y los títulos en Gilroy [Probable, por la forma de las letras]. El manual solo nombra Gilroy, y esa es la regla.

### 3.2 Escala (15 estilos del DS, con familia del manual)

| Token | Tamaño / interlínea | Peso | Tracking | Uso |
|---|---|---|---|---|
| `display-lg` | 72 / 78 px | 500 | -1.5 px | H1 de portada (≥ 768 px) |
| `display-lg-mobile` | 32 / 36 px | 500 | -0.75 px | H1 de portada (< 768 px) |
| `display-md` | 60 / 66 px | 500 | -1.2 px | H2 del CTA final |
| `display-md-mobile` | 30 / 34 px | 500 | -0.6 px | idem móvil |
| `headline-lg` | 48 / 54 px | 600 | -0.8 px | H1 de páginas interiores y H2 de secciones |
| `headline-lg-mobile` | 28 / 34 px | 600 | -0.5 px | idem móvil |
| `headline-md` | 36 / 42 px | 600 | -0.5 px | H2 de páginas y de la entrada |
| `headline-md-mobile` | 24 / 30 px | 600 | -0.3 px | idem móvil, H3 de tarjetas |
| `emphasis` (antes `editorial-serif`) | 72 / 78 px | 500 italic | -1.0 px | Palabra destacada dentro de un H1/H2 (hereda tamaño del título) |
| `emphasis-mobile` | 32 / 36 px | 500 italic | -0.5 px | idem móvil |
| `body-lg` | 16 / 26 px | 400 | 0 | Cuerpo general y contenido del blog |
| `body-md` | 14 / 22 px | 400 | 0 | Texto de tarjetas, pie, metadatos |
| `label-md` | 14 / 20 px | 500 | 0 | Botones, enlaces del menú, etiquetas de formulario |
| `mono-sm` | 12 / 16 px | 500 | 0.5 px, mayúsculas | Eyebrows técnicos, chips de stack. **Nunca para información esencial larga** |
| `mono-md` | 14 / 20 px | 400 | 0 | `code` y `pre` del blog |

Extras propuestos (requieren aprobación del dueño, H-02): `prose-lg` 18/30 px peso 400 para el cuerpo de las entradas del blog en ≥ 1024 px (lectura larga) y `label-sm` 12/16 px peso 500 sin mayúsculas para microcopy bajo botones. Si no se aprueban, se usa `body-lg` y `body-md`.

Reglas: un solo H1 por página; tamaño mínimo de texto 12 px y solo en `mono-sm`; texto de párrafo ≥ 14 px; ancho de lectura máximo 72ch; cambio a tokens `-mobile` por debajo de 768 px (H-10). En CSS se recomienda `clamp()` entre el token móvil y el de escritorio para evitar saltos (ej.: H1 `clamp(2rem, 1.2rem + 4vw, 4.5rem)`), manteniendo los valores extremos del token.

---

## 4. Espaciado y layout [DS]

| Token | Valor | Uso |
|---|---|---|
| `gutter-xs` | 4 px | Separación icono-texto mínima |
| `gutter-sm` | 8 px | Chips, separación entre botones apilados |
| `gutter-md` | 16 px | Padding de inputs, separación de párrafos |
| `gutter-lg` | 24 px | Padding de tarjetas, gap de rejillas |
| `gutter-xl` | 32 px | Padding de tarjetas grandes |
| `section-gap` | 64 px | Gap entre columnas de casos |
| `section-pad-y` | 96 px (móvil 64 px) | Padding vertical de sección |
| `page-margin` | 24 px (móvil 16 px en < 390 px opcional) | Margen lateral |

Constantes de layout: contenedor `1280px` · prosa `72ch` (≈ 720 px) · cabecera `80px` (móvil `64px`) · `scroll-padding-top: 96px` para que las anclas y el foco no queden bajo la cabecera fija. Breakpoints: `sm 640` · `md 768` · `lg 1024` · `xl 1280`. Rejilla: 1 columna móvil → 2 columnas en `md` → 12 columnas en `lg` (casos 6/6, contratar 5/7, pie 4 columnas).

## 5. Radios [DS]

| Token | Valor | Uso |
|---|---|---|
| `sm` | 6 px | Chips de stack, `code` en línea |
| `DEFAULT` | 12 px | Acordeón FAQ, inputs, botones de opción |
| `md` | 16 px | Tarjetas de datos, tabla |
| `lg` | 24 px | Tarjetas de casos, paneles, modal |
| `full` | 9999 px | Botones CTA, pills, selector de modo |

## 6. Sombras y elevación

En los modos oscuro y medio la profundidad se marca con superficies y bordes finos, sin sombras [DS]. En el modo claro las tarjetas blancas sobre `#F3F8FA` necesitan sombra para separarse [Derivado].

| Token | Oscuro / Medio | Claro |
|---|---|---|
| `--gad-shadow-sm` | `none` | `0 1px 2px rgba(3,18,23,.06)` |
| `--gad-shadow-md` | `none` | `0 8px 24px rgba(3,18,23,.08)` |
| `--gad-shadow-lg` (modal) | `0 24px 64px rgba(0,0,0,.45)` | `0 24px 64px rgba(3,18,23,.20)` |

## 7. Z-index [Derivado]

| Token | Valor | Uso |
|---|---|---|
| `--gad-z-base` | 0 | Contenido |
| `--gad-z-decor` | -1 | Canvas de topología y degradados |
| `--gad-z-raised` | 10 | Tarjetas con hover |
| `--gad-z-header` | 40 | Cabecera fija |
| `--gad-z-mobile-nav` | 45 | Panel del menú móvil |
| `--gad-z-overlay` | 90 | Scrim |
| `--gad-z-modal` | 100 | Modal |
| `--gad-z-skip` | 200 | Enlace "Saltar al contenido" al recibir foco |

Valores bajos a propósito: los widgets de terceros (Chatway, Pojo Accessibility, GTranslate flotante) usan z-index muy altos y deben quedar por encima del tema, no competir con él (H-08).

## 8. Movimiento [DS]

| Token | Duración | Curva | Uso |
|---|---|---|---|
| `fade-in-up` | 1000 ms, delay 0 | `cubic-bezier(0.16, 1, 0.3, 1)` | Entrada de secciones bajo el primer viewport (desplazamiento 40 px) |
| `accordion-toggle` | 300 ms | `cubic-bezier(0.2, 0, 0, 1)` | FAQ (`grid-template-rows 0fr→1fr`, icono + gira 45°) |
| `state-change` | 150 ms | `ease-out` | Hover, foco, cambio de modo, chips |

Reglas: el contenido es visible por defecto y la animación de entrada solo se activa si hay JS (clase `js` en `<html>`) y no hay `prefers-reduced-motion: reduce`; el hero no se anima (LCP). La cinta de tecnologías y el canvas tienen botón de pausa y se detienen con reduced motion, al perder el foco de la pestaña y fuera de pantalla. Con `prefers-reduced-motion: reduce`: todas las duraciones a 0,01 ms, cinta estática (lista en línea con wrap), canvas sustituido por un fondo estático, `scroll-behavior: auto`.

---

## 9. Logo

### 9.1 Archivos disponibles (`Logo GeboArt.Dev/`)

| Carpeta | Versión | Archivos (numeración) |
|---|---|---|
| Horizontal | Logotipo "GeboArt.Dev" | 03 blanco sobre degradado Orient · 07 color (Orient, punto naranja) sobre blanco · 11 gris oscuro #282828 con punto naranja · 15 blanco con punto naranja, fondo transparente |
| Original | Isotipo + logotipo apilados | 02 / 06 / 10 / 14 (misma serie de colores) [06 verificado: color sobre blanco] |
| Isotipo | "G/<>®" | 01 / 05 / 09 / 13 |
| Mínima expresión | "G" con punto (miniatura) | 04 / 08 / 12 / 16 [16 verificado: blanco con punto naranja, cuadrado] |
| Editable y PDF | `GeboArt.Dev Logo.ai` y `.pdf` | Vectoriales: fuente para exportar SVG |

[Probable: la serie 01-04 es sobre degradado Orient, 05-08 color, 09-12 oscuro y 13-16 blanco; verificado en Horizontal y en 06 y 16.] Los PNG miden 4722×2886 px con mucho margen transparente: no se usan tal cual en la web (Stitch los recorta con un `overflow` y un ancho forzado de 256-298 px).

### 9.2 Uso en el tema

| Contexto | Oscuro | Medio | Claro |
|---|---|---|---|
| Cabecera y pie | Horizontal blanco con punto naranja (serie 15) | Horizontal blanco (15) | Horizontal color (07) |
| Sobre `--gad-gradient-brand` | Horizontal blanco (15) | idem | idem |
| Favicon / icono del sitio | Mínima expresión color (08) sobre fondo Orient o blanco, 512×512 | — | — |
| Imagen Open Graph por defecto | Original blanco sobre degradado (serie 02) | — | — |

- Entrega: **SVG recortado al contenido**, exportado del `.ai`/`.pdf`, subido a la Biblioteca de medios (variante fondo oscuro y variante fondo claro, H-02). PNG de respaldo solo para OG y favicon.
- `alt="GeboArt.Dev"` y enlace a la portada (no a `#about` como en Stitch).
- **Área de respeto (propuesta, el manual no la define):** alrededor del logotipo, un espacio libre igual al diámetro del punto naranja × 2 (≈ la altura de la "e"). **Tamaño mínimo (propuesta):** logotipo horizontal 120 px de ancho en pantalla; isotipo 32 px de alto; miniatura 16 px (favicon). En cabecera: 28 px de alto en escritorio y 24 px en móvil (≈ 186-216 px de ancho, igual que Stitch).
- Prohibido (manual 2.3): recolorear, aplicar opacidad (incluido el `group-hover:scale` y transparencias de Stitch sobre el logo: se retira el escalado), deformar, alterar el espaciado, recortar, cambiar la tipografía del logotipo. El punto naranja siempre `#FF7B00`, también en el modo claro (es gráfico, no texto: no aplica 1.4.3).
- Sobre fotografía: blanco o negro según la luminosidad del fondo (manual 2.2).

## 10. Iconografía

- Estilo: trazo lineal (outline), `stroke-width` 1.6-1.75, extremos redondeados, 24×24 de caja, el mismo que dibuja Stitch a mano. Recomendación para el arquitecto: **Lucide** (licencia ISC) como fuente de los SVG, servidos como sprite o en línea, sin librería en tiempo de ejecución.
- Tamaños: 16 px en chips y cinta, 20 px en botones, 24 px en navegación y modales. Color `currentColor`.
- Iconos decorativos con `aria-hidden="true"`; botones solo de icono con `aria-label` en español (menú, cerrar, pausar cinta).
- Prohibidos los emojis como iconos y el carácter "●" como único indicador (se sustituye por un círculo SVG decorativo junto al texto).
- Las "lógicas" del isotipo (punto, slash, `<>`) pueden usarse como motivos gráficos decorativos (eyebrow con "/" o "<>"), nunca deformando el logo.

---

## 11. Formato trasladable

### 11.1 CSS custom properties (extracto normativo)

```css
:root {
  /* primitivas (manual + derivadas) */
  --gad-orient:#006884; --gad-blue-stone:#005468; --gad-flush-orange:#FF7B00;
  --gad-white:#FFFFFF; --gad-ink:#031217; --gad-paper:#F8FAFC;
  --gad-orient-900:#07242E; --gad-orient-850:#0C3340; --gad-orient-800:#003B4A;
  --gad-orient-400:#3D8BA3; --gad-orient-200:#CBE0E8; --gad-orient-100:#E5F0F4; --gad-orient-50:#F3F8FA;
  --gad-slate-ink:#2B5968; --gad-flush-orange-hover:#FF9433;
  --gad-flush-orange-300:#FFB066; --gad-flush-orange-ink:#A84F00;
}
html[data-theme="oscuro"] {
  --gad-color-bg:var(--gad-ink); --gad-color-surface:var(--gad-orient-900); --gad-color-control:var(--gad-orient-850);
  --gad-color-text:var(--gad-paper); --gad-color-text-muted:var(--gad-orient-200);
  --gad-color-accent-text:var(--gad-flush-orange); --gad-color-border-strong:var(--gad-orient-400);
  --gad-color-border-subtle:rgba(61,139,163,.28); --gad-color-focus:var(--gad-flush-orange);
  --gad-color-selected-bg:var(--gad-flush-orange); --gad-color-selected-text:var(--gad-ink);
  --gad-color-header:rgba(3,18,23,.90);
}
html[data-theme="medio"] {
  --gad-color-bg:var(--gad-orient-800); --gad-color-surface:var(--gad-blue-stone); --gad-color-control:var(--gad-orient);
  --gad-color-text:var(--gad-paper); --gad-color-text-muted:var(--gad-orient-200);
  --gad-color-accent-text:var(--gad-flush-orange-300); --gad-color-border-strong:var(--gad-orient-200);
  --gad-color-border-subtle:rgba(255,255,255,.18); --gad-color-focus:var(--gad-paper);
  --gad-color-selected-bg:var(--gad-paper); --gad-color-selected-text:var(--gad-orient-800);
  --gad-color-header:rgba(0,59,74,.90);
}
html[data-theme="claro"] {
  --gad-color-bg:var(--gad-orient-50); --gad-color-surface:var(--gad-white); --gad-color-control:var(--gad-orient-100);
  --gad-color-text:var(--gad-ink); --gad-color-text-muted:var(--gad-slate-ink);
  --gad-color-accent-text:var(--gad-flush-orange-ink); --gad-color-border-strong:var(--gad-slate-ink);
  --gad-color-border-subtle:rgba(0,104,132,.18); --gad-color-focus:var(--gad-blue-stone);
  --gad-color-selected-bg:var(--gad-orient); --gad-color-selected-text:var(--gad-white);
  --gad-color-header:rgba(243,248,250,.92);
}
/* comunes a los 3 modos */
:root {
  --gad-color-accent:var(--gad-flush-orange); --gad-color-on-accent:var(--gad-ink);
  --gad-color-accent-hover:var(--gad-flush-orange-hover);
  --gad-color-brand:var(--gad-orient); --gad-color-on-brand:var(--gad-white);
  --gad-gradient-brand:linear-gradient(135deg,var(--gad-orient),var(--gad-blue-stone));
  --gad-color-scrim:rgba(3,18,23,.72);
}
```

### 11.2 theme.json (correspondencia)

- `settings.color.palette`: una entrada por token semántico, con `color: "var(--gad-color-…)"`, para que los bloques del editor cambien con el modo. Slugs: `bg`, `surface`, `control`, `text`, `text-muted`, `accent`, `on-accent`, `accent-text`, `brand`, `on-brand`, `border-subtle`, `border-strong`. Desactivar `custom`, `customGradient` y `defaultPalette` para que el editor no permita colores fuera del sistema.
- `settings.color.gradients`: `brand` → `var(--gad-gradient-brand)`.
- `settings.typography.fontFamilies`: `sans` (Gilroy o Plus Jakarta Sans con `fontFace` de archivos locales `file:./assets/fonts/…woff2`) y `mono` (pila del sistema). `fontSizes`: los 15 estilos como presets con `fluid` min/max = token móvil / escritorio. Desactivar `customFontSize`.
- `settings.spacing.spacingSizes`: los 8 tokens de la sección 4. `settings.layout`: `contentSize: 72ch`, `wideSize: 1280px`.
- `settings.custom`: `radius` (sm, default, md, lg, full), `shadow` (sm, md, lg; en `styles` por modo vía CSS), `z` y `motion` (duraciones y curvas) → se publican como `--wp--custom--…`.
- Los 3 modos no existen en theme.json: se resuelven con el bloque CSS de 11.1 sobre `html[data-theme]`.

---

## 12. Trazabilidad

Comandos `search.py` (ui-ux-pro-max) de esta sesión, sin datos privados en las consultas:
- `search.py "B2B engineering consultant portfolio dark technical" --design-system -p "FDE portfolio"` → patrón "Trust & Authority + Conversion", estilo "Accessible & Ethical", Plus Jakarta Sans. **Uso:** se toman las reglas de accesibilidad (foco 3-4 px, enlace de salto, 44×44, reduced motion, pausa de carruseles) y la confirmación de Plus Jakarta Sans como sustituto. Su paleta (navy/azul) **se descarta**: manda el manual.
- `--domain color "teal orange dark"` → sin paleta aplicable (todas genéricas); se descarta.
- `--domain typography "geometric sans editorial serif"` → Outfit / Playfair; se descarta: manda Gilroy.
- `--domain ux "reduced motion marquee animation"`, `"modal focus trap keyboard"`, `"dark mode color scheme"` → reglas de reduced motion, máximo 1-2 animaciones por vista, foco visible, foco no oculto bajo elementos fijos (`scroll-padding-top`), color nunca como única señal.
- Fallback sin coincidencia (tras reintento): selector de modo/tema (`"theme switcher dark light toggle"`, `"dark mode preference"`), iconos (`"outline icon set"`), acordeón (`"accordion faq"`). Se aplica el criterio WAI-ARIA estándar documentado en el UX.
- `--stack wordpress` no existe en el buscador; no hay guía de stack WordPress.

[[Proyectos/GeboArtDev/GeboArtDev]]
