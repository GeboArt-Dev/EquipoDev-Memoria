---
tipo: ux
proyecto: GeboArtDev
estado: listo-para-arquitecto
fecha: 2026-12-08
autor: ux-designer
version: 1.0
sustituye_en_lo_visual: "UX - tema WordPress FDE §4 (wireframes de portada y páginas)"
tags: [GeboArtDev, ux]
---

# UX - rediseño visual del tema FDE ("Evidencia a la vista")

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · Dirección de arte: [[Direccion de arte - rediseno visual tema FDE]] · Copy: [[Copy - sitio FDE v3 condensado]] · Decisiones: [[Decision - rediseno visual tema 2026-12-08]] y [[Decision - tema WordPress Stitch 2026-11-30]] · UX base: [[UX - tema WordPress FDE]] · Design system: [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] (v1.1)

Esta nota **sustituye los wireframes de §4** de [[UX - tema WordPress FDE]]. Siguen vigentes de esa nota la cabecera, el pie, el selector de modo (§3), los estados de formulario, el blog (§4.5, con los ajustes de §12 de esta nota) y la accesibilidad base (§8).

El problema no es la cantidad de texto, sino que todo tiene el mismo peso. La solución es de presentación: cada banda tiene un **ancla visual** (diagrama, cifra, terminal, icono o documento), el detalle va a un clic en acordeón y las secciones alternan fondo y densidad. El texto visible sale **literal** de la copy v3. Lo que pasa a acordeón es el texto **literal** de la v2.3 (ya está en los patrones actuales del tema).

---

## 0. Objetivo medible y presupuesto de altura

**Meta:** portada ≤ 7.000 px en escritorio (1440×900) y ≤ 12.000 px en móvil (390×844). Hoy mide 12.189 px y 22.797 px. Se mide igual que las capturas de `tools/theme/screenshots/`: página completa, modo oscuro, acordeones cerrados y sin widgets de terceros. Se comprueba además en los modos medio y claro, con una diferencia máxima de ±2 %.

Para llegar a la meta, las 14 secciones de la v3 se agrupan en **10 bandas** sin perder ninguna sección ni ningún H2. Cuando dos secciones comparten banda, cada una sigue siendo un `<section>` con su propio H2.

| Banda | Secciones de la copy v3 | Fondo | Densidad | Techo escritorio | Techo móvil |
|---|---|---|---|---|---|
| Cabecera | — | `header` | — | 80 | 64 |
| B1 Hero | 2.1 | base + retícula D9 | aire | 680 | 1.050 |
| B2 Problema | 2.2 (con su cierre) | superficie | modular | 700 | 1.350 |
| B3 FDE | 2.3 | base | modular | 620 | 1.200 |
| B4 Pilares | 2.4 | superficie | modular | 480 | 700 |
| B5 Oferta | 2.5 + 2.6 | base | modular | 980 | 2.150 |
| B6 Proceso | 2.7 | marca | aire | 360 | 650 |
| B7 Prueba | 2.8 A + 2.8 B | base | modular | 1.050 | 1.500 |
| B8 Encaje | 2.8 C + 2.9 | superficie | detalle | 720 | 1.350 |
| B9 Preguntas | 2.10 | base | detalle | 460 | 720 |
| B10 CTA final | 2.11 | marca | aire | 400 | 560 |
| Pie | — | `bg` | — | 300 | 620 |
| **Total** | | | | **6.830** | **11.914** |

Los techos son **restricciones de diseño**: QA mide cada banda con su `id` y, si alguna supera su techo, el desarrollo aplica estas palancas en este orden.

| # | Palanca | Ahorro estimado (escritorio / móvil) |
|---|---|---|
| L1 | Bajar un escalón los tokens de padding de sección (`seccion-*`, MASTER §4.1) | −250 / −220 |
| L2 | Chips de los pilares y de los paquetes en una sola fila con scroll horizontal | −40 / −120 |
| L3 | Marco de proyecto con proporción 3:1 en lugar de 2:1 | −60 / −40 |
| L4 | En el pie móvil, los menús "Navegación" y "Servicios" en 2 columnas compactas (48 px por enlace) | — / −150 |

Las estimaciones de techo salen de calcular líneas por ancho de columna con la escala de MASTER v1.1. Son [Probable] y se confirman al medir.

**Ancla visual por banda (requisito):** cada banda tiene al menos un elemento no textual o tipográfico de escala `cifra` o `statement`. Ver la columna "Ancla" de §4.

---

## 1. Historias cubiertas

| Origen | Qué cubre esta nota |
|---|---|
| [[Spec - tema WordPress FDE]] H-01, H-03, H-09, H-10, H-15, H-17 | Patrones editables, AA en 3 modos, responsive, bloques núcleo |
| [[Direccion de arte - rediseno visual tema FDE]] §3-§6 | Concepto, bandas, escala, iconos y diagramas D1-D9 |
| [[Copy - sitio FDE v3 condensado]] §2-§8 | Texto visible exacto por sección y qué pasa a acordeón |
| [[Decision - rediseno visual tema 2026-12-08]] 1-8 | Tokens `statement`, `lead` y `cifra`; WP 6.9; Lucide; índice de anclas solo en Servicios y FDE; escenarios y proyectos con el detalle cerrado |

---

## 2. Recomendación y justificación del stack visual

Stack detectado: **block theme de WordPress** (`style.css` con `Requires at least: 6.8`, `Tested up to: 7.1`, `theme.json`, 51 patrones y 4 bloques propios: `logo`, `menu`, `proyectos-filtro` y `selector-modo`). No hay `package.json` de front. Es un sitio B2B de contenido, no un dashboard: **no aplican** FlyonUI, DaisyUI, Shadcn ni las librerías de gráficos.

| Capa | Recomendación | Motivo |
|---|---|---|
| Componentes | Bloques núcleo y estilos de bloque `is-style-*` (ya es el sistema del tema) | Todo sigue siendo editable en el editor |
| Revelado | `core/details` para "Ver más" sueltos; `core/accordion` (WP ≥ 6.9) solo para grupos (FAQ y checklist), si pasa la prueba sin JS (§21) | HV-FE-001: primitivas nativas |
| Pestañas | **No se usan.** Ningún patrón depende de `core/tabs` | No está confirmado en el núcleo de 7.1 y el diseño no lo necesita |
| Iconos | Lucide (ISC) en un sprite SVG autoalojado, más un bloque dinámico `geboartdev/icono` | Decisión 5; sin CDN |
| Logos de stack | Simple Icons (CC0), monocromos y siempre con el nombre en texto | Decisión 5; uso nominativo |
| Diagramas | HTML semántico (listas y tablas núcleo) con CSS; SVG solo decorativo | Editable, traducible por GTranslate, legible por lector de pantalla y con los 3 modos por tokens |
| Gráficos de datos | Ninguno | No hay métricas publicables |
| Movimiento | CSS (`position: sticky`, `scroll-snap`, `animation-timeline` dentro de `@supports`) | Sin librería JS |

---

## 3. Sistema transversal

### 3.1 Bandas y densidad

Cada banda es un `core/group` con `tagName: "section"` (o `div` si contiene dos secciones), `align: "full"`, un estilo de banda y un padding vertical por preset de densidad (MASTER §2.4 y §4.1).

| Estilo | Oscuro | Medio | Claro |
|---|---|---|---|
| `is-style-banda-base` | `bg` #031217 | `bg` #003B4A | `bg` #F3F8FA |
| `is-style-banda-superficie` | `surface` #07242E | `surface` #005468 | `surface` #FFFFFF (más un borde superior e inferior `border-subtle`) |
| `is-style-banda-marca` | degradado #006884 → #005468 | igual | igual |

| Densidad (preset de padding) | Escritorio | Móvil | Uso |
|---|---|---|---|
| `seccion-aire` | 96 px | 56 px | Hero, Proceso y CTA |
| `seccion-modular` | 72 px | 48 px | Bento, rejillas y oferta |
| `seccion-detalle` | 56 px | 40 px | Acordeones y listas |

Regla: nunca dos bandas seguidas con el mismo fondo. Como máximo 3 momentos de marca por página (bandas `marca` o celdas `celda-marca`).

### 3.2 Componentes comunes

| Componente | Bloque y estilo | Especificación |
|---|---|---|
| Cabecera de sección | `core/group` (constrained, 72ch) › `core/heading` H2 + `core/paragraph` con tamaño `lead` | H2 `headline-lg` (48/54 → 28/34) y como máximo 20ch. Apoyo en `lead` (20/30 → 18/28) con color `text`, no `text-muted` |
| Tarjeta | `core/group` `is-style-tarjeta` (existe) | Padding 32 px (móvil 24), radio `lg` 24 px, borde `border-subtle` y `shadow-sm` en claro |
| Celda de bento | `core/group` `is-style-celda` | Igual que la tarjeta, con radio 24 y gap 16. Hijo de un grupo con layout `grid` |
| Celda de marca | `core/group` `is-style-celda-marca` | Degradado de marca, solo texto blanco o `paper`, sin naranja como texto ni trazo |
| Icono + título | `core/group` `is-style-icono-titulo` › `geboartdev/icono` + `core/heading` H3 + `core/paragraph` | Icono de 24 px en un círculo `control` de 48 px (56 en escritorio). Título `label` 18/24, peso 600. Línea en `body-lg` 16/26 |
| Chips | `core/list` `is-style-chips` (existe) | `control` + `text-muted`, radio `full`, 32 px de alto. No son interactivos (no llevan foco) |
| Cifra | `core/paragraph` con tamaño `cifra` y color `accent-text` | 64/64 → 44/44, peso 700, cifras tabulares |
| Statement | `core/paragraph` con tamaño `statement` | 48/54 → 28/34, peso 600 y como máximo 28ch |
| "Ver más" | `core/details` `is-style-ver-mas` | Resumen en `label-md` con el icono `plus` a la derecha. Contenido con el texto literal de la v2.3 |
| Acordeón de grupo | `core/accordion` › `core/accordion-item` › `core/accordion-heading` + `core/accordion-panel` (o `core/details` `is-style-faq` si no pasa la prueba sin JS) | Encabezado H3, todos cerrados al cargar y sin cierre automático |
| Aviso de emergencias | patrón sincronizado `aviso-emergencias` (`core/group` `is-style-aviso-emergencia`, existe) | Icono `phone` de 32 px, borde izquierdo de 4 px en `accent-text` y teléfono como enlace `tel:` en `label` 20 px peso 700. Texto fijo de la copy §1.2 |
| Carrusel móvil | `core/group` `is-style-carrusel-movil` | Solo por debajo de 768 px: `overflow-x: auto`, `scroll-snap-type: x mandatory`, tarjetas al 85 % del ancho (la siguiente asoma el 15 %), `role="region"`, `aria-label` y `tabindex="0"` (filtro PHP, §21). A partir de 768 px pasa a rejilla |
| Botón primario | `core/button` `is-style-primario` (existe) | **Uno por pantalla.** Relleno `accent` y texto `on-accent` (7,33:1). 48 px de alto |
| Botón secundario | `core/button` `is-style-secundario` (existe) | `control` + `text` + `border-subtle`. Sobre la banda marca: borde blanco de 2 px y texto blanco (6,34:1) |
| Enlace con flecha | `core/button` `is-style-enlace` (existe) | Texto `text` + "→" y subrayado al pasar el puntero o con foco. **Ya no es naranja** |
| Rótulo ilustrativo | `core/paragraph` `gad-rotulo` (existe) | `mono-sm` en mayúsculas, `text-muted` y un chip con borde `border-strong` |

### 3.3 Estados comunes

| Elemento | Reposo | Hover | Foco (`:focus-visible`) | Abierto / activo | `prefers-reduced-motion: reduce` |
|---|---|---|---|---|---|
| Tarjeta o celda con enlace | borde `border-subtle` | borde `border-strong` y −2 px en Y (en claro, `shadow-md`) en 150 ms | anillo de 3 px `focus` con offset de 3 px en el enlace; la tarjeta toma el borde `border-strong` con `:focus-within` | — | solo cambia el borde, sin desplazamiento |
| `details` y acordeón | `+` a la derecha; resumen en `text` | fondo `control` en el resumen | anillo de 3 px en el `summary` o el botón | `+` gira 45° (forma una ×); borde izquierdo de 2 px en `border-strong`; panel con `grid-template-rows 0fr→1fr` en 300 ms | apertura instantánea y el icono cambia sin giro |
| Botón primario | `accent` | `accent-hover` (8,65:1) | anillo `focus` (en claro Blue Stone 8,51:1; en medio `paper`; en oscuro naranja) | — | sin transición |
| Enlace con flecha | flecha en reposo | la flecha avanza 4 px y aparece el subrayado | anillo + subrayado | — | solo subrayado |
| Carrusel móvil | la siguiente tarjeta asoma un 15 % | — | anillo en el contenedor (`tabindex=0`); las flechas ← → desplazan | — | `scroll-behavior: auto` |
| Entrada de banda (B2-B9) | visible por defecto | — | — | con JS y sin `reduce`: fundido de 16 px en 500 ms, una vez | sin animación |

### 3.4 Breakpoints de referencia

| Ancho | Regla general |
|---|---|
| **360** | 1 columna con margen de 16 px. Tipos `-mobile`. Grupos homogéneos de 3 o más en carrusel. Botones a ancho completo y apilados |
| **768** | 2 columnas. Tipos fluidos a mitad de escala. Los carruseles pasan a rejilla de 2 (el tercero ocupa el ancho completo o queda solo) |
| **1280** | 12 columnas en un contenedor de 1280 px con margen de 24 px. Tipos de escritorio |
| **1440** | Como 1280, con el contenedor centrado. Las bandas, la retícula D9 y los brillos llegan al borde; el texto no supera los 1280 px |

Los tamaños son fluidos con `clamp()` entre 360 y 1280 px (`fluid` de theme.json, con los valores mínimo y máximo de cada token).

---

## 4. Portada (página 168)

Plantilla `page-portada` sin cambios de estructura: cada banda es un patrón de la categoría `gad-portada`. Índice de anclas: **no** (decisión 7.4: solo en Servicios y FDE).

### B1 · Hero `#inicio`

- **Banda / densidad:** base con la retícula D9 y un brillo Orient del 16 % en la esquina superior derecha · aire (padding superior de 64 bajo la cabecera e inferior de 48).
- **Patrón:** H1 a todo el ancho del contenedor (hasta 26ch), con contraste interno. Debajo, una fila partida 7/5: a la izquierda, el subtítulo, el apoyo, los CTA y el microcopy con el chip; a la derecha, la terminal D2. Al final, una fila estática con el stack.
- **Ancla:** D2 (terminal) y el contraste de peso y color dentro del H1.
- **Bloques:**
```
core/group {tagName:section, align:full, anchor:inicio, style:banda-base, padding:seccion-aire, className:gad-hero}
├─ core/paragraph  is-style-eyebrow                       (punto naranja decorativo + texto)
├─ core/heading    H1, tamaño display-lg, peso 500        (3 tramos con formato en línea, ver texto)
├─ core/columns    7/5, verticalAlignment:center
│  ├─ core/column
│  │  ├─ core/paragraph  tamaño lead                      (subtítulo)
│  │  ├─ core/paragraph  body-lg                          (apoyo)
│  │  ├─ core/buttons    › core/button is-style-primario · core/button is-style-secundario
│  │  └─ core/group flex (wrap) › core/paragraph gad-microcopy · core/paragraph is-style-chip-prueba (con geboartdev/icono "badge-check")
│  └─ core/column
│     └─ core/group is-style-terminal  (D2)
└─ core/group is-style-stack-fila › core/paragraph gad-rotulo · core/list is-style-stack (geboartdev/icono del set de stack + nombre)
```
- **Texto exacto:**
  - Eyebrow: "Forward Deployed Engineer · ingeniero responsable de producción"
  - H1: "Cualquiera puede generar código con IA." (`mark` con color `text-muted`, peso 500) "Pocos pueden convertirlo en una plataforma estable, segura y" (`strong`, peso 700, color `text`) "preparada para crecer." (`strong` + `em`, color `accent-text`). Es un único H1 con el texto intacto.
  - Subtítulo: "No me pagas por programar. Me pagas por asumir la responsabilidad de que funcione de forma segura para todos."
  - Apoyo: "Convierto prototipos y sistemas hechos con IA en plataformas estables, seguras y listas para crecer."
  - CTA: "Solicitar Auditoría" → /contratar/ · secundario "Ver cómo trabajo" → /como-trabajo/
  - Microcopy: "Respuesta el mismo día hábil."
  - Chip: "Más de 10 años llevando tecnología a producción."
  - Terminal: rótulo "Ejemplo ilustrativo"; líneas `tests: passed`, `security: 0 critical` y `deploy: ok` (el texto de la copy en 3 líneas; los separadores "·" se sustituyen por saltos de línea).
  - Stack: rótulo "Tecnologías con las que trabajo"; lista "WordPress · PHP · JavaScript · TypeScript · Python · Docker · Linux · AWS · Cloudflare · LLMs y RAG" (LLMs y RAG con el icono `brain-circuit`, sin logo de proveedor).
  - Sale de lo visible: "Me integro a tu equipo como ingeniero responsable de producción." (pasa al acordeón de B3) y "Cuéntame qué construiste y dónde falla." (ya está en B10).
- **Responsive:**
  - 360: H1 32/36 en unas 7 líneas; subtítulo y apoyo apilados; botones a ancho completo; chip debajo del microcopy; terminal a ancho completo con 3 líneas (unos 140 px); stack en una sola fila con scroll horizontal (carrusel). **El CTA primario cae dentro de los primeros 844 px**, por encima del 20 % inferior y lejos de la esquina de 96 px del widget de chat.
  - 768: H1 fluido (unos 52 px); columnas apiladas con la terminal al 80 % del ancho y centrada; stack con wrap.
  - 1280: H1 72/78 en 4 líneas; fila 7/5.
  - 1440: igual que 1280; la retícula y el brillo llegan al borde.
- **Estados:** las 3 líneas de la terminal aparecen en secuencia (60 ms entre líneas) una vez tras `load`; con `reduce`, visibles desde el inicio. Sin animación de entrada en el H1 (LCP). Se retira la cinta animada y su botón de pausa. Hover y foco según §3.3.
- **Accesibilidad:** un solo H1. El color del primer tramo es `text-muted` sobre `bg` (13,94 / 8,91 / 7,18), que cumple incluso como texto normal. El tramo naranja usa `accent-text` (7,33 / 6,76 / 5,19). La terminal es texto real dentro de un `figure` con `figcaption` "Ejemplo ilustrativo". Los logos del stack llevan `aria-hidden` y el nombre va en texto. El stack es una `ul` con `aria-label` "Tecnologías con las que trabajo".

### B2 · Problema `#problema`

- **Banda / densidad:** superficie · modular.
- **Patrón:** cabecera partida (H2 y apoyo a la izquierda en 7 columnas; los chips "Hecho con" y "Qué significa cada síntoma" a la derecha en 5) y un **bento de 4×3**:
  - fila 1-2: la celda grande (columnas 1-2, filas 1-2) con el síntoma 1 y D6a; 4 celdas pequeñas con los síntomas 2-5;
  - fila 3: la celda de la cifra 45 % (columnas 1-2) y la celda de marca con el cierre (columnas 3-4).
  - El cierre absorbe la sección S2b de la dirección de arte (ahorra una banda).
- **Ancla:** cifra "45 %", D6a e iconos de síntoma.
- **Bloques:**
```
core/group {tagName:section, align:full, anchor:problema, style:banda-superficie, padding:seccion-modular}
├─ core/columns 7/5
│  ├─ core/column › core/heading H2 · core/paragraph lead
│  └─ core/column › core/paragraph gad-rotulo ("Hecho con") · core/list is-style-chips · core/details is-style-ver-mas
└─ core/group {layout:{type:grid, columnCount:4}, style:bento}
   ├─ core/group is-style-celda-quiebre {columnSpan:2,rowSpan:2} › geboartdev/icono server-crash · core/heading H3 · (D6a como fondo decorativo)
   ├─ core/group is-style-celda › geboartdev/icono · core/heading H3        ×4
   ├─ core/group is-style-celda {columnSpan:2} › core/paragraph cifra · core/paragraph body-lg · core/paragraph gad-nota · core/details is-style-ver-mas
   └─ core/group is-style-celda-marca {columnSpan:2} › core/paragraph statement · core/paragraph lead
```
- **Texto exacto:**
  - H2: "El prototipo funcionó. ¿Y ahora?"
  - Apoyo: "Generar la primera versión con IA es rápido. Mantenerla viva con usuarios reales es otro trabajo."
  - Rótulo y chips: "Hecho con" · "Cursor" · "Lovable" · "Bolt" · "v0" · "Replit" · "n8n" · "desarrollador junior"
  - Síntomas (H3): "Se rompe con usuarios reales" (`server-crash`) · "Nadie entiende el código" (`file-question-mark`) · "No sabes qué tan expuesto estás" (`key-round`) · "Te enteras de las caídas por un cliente" (`bell-off`) · "La factura de nube o de IA sube sin explicación" (`receipt`)
  - "Ver más": resumen "Qué significa cada síntoma"; contenido con las frases de apoyo de la v2.3 §1.2, literales.
  - Cifra: "45 %" + "de las tareas de programación generadas por más de 100 modelos de lenguaje incluyó fallos de seguridad. Veracode, 2025." (con "Veracode, 2025" como enlace externo a la fuente)
  - Límite visible: "Medición de un proveedor de seguridad sobre tareas de prueba, no sobre sistemas reales."
  - "Ver más": resumen "Cómo leer esta cifra"; contenido con el texto completo de la v2.3 y el enlace a la fuente.
  - Cierre (statement): "La IA no es el problema. Usarla sin quien responda por producción, sí." + lead "Yo me ocupo de esa parte."
- **Responsive:**
  - 360: los 5 síntomas pasan a una **lista de filas** (icono de 24 px a la izquierda y etiqueta), con D6a como franja de 64 px encima de la lista; la cifra y el cierre van a ancho completo; los chips en una fila con scroll horizontal.
  - 768: bento de 2 columnas (la celda grande ocupa 2 columnas en una fila, 4 pequeñas en 2×2, y la cifra y el cierre a ancho completo).
  - 1280: bento de 4×3 con filas de unos 170 + 170 + 200 px.
  - 1440: igual.
- **Estados:** los 2 `details` están cerrados. La celda de cifra no es clicable (solo el enlace de la fuente). Las celdas no tienen hover porque no son enlaces.
- **Accesibilidad:** las H3 de síntoma siguen el orden de lectura del DOM (en la rejilla no se reordena con `order`). El enlace a Veracode lleva el icono ↗ y el texto oculto "(se abre en una pestaña nueva)". En la celda de marca, `white` sobre el degradado da 6,34-8,51:1. La cifra cumple como texto grande en los 3 modos (6,22 / 4,72 / 5,55 sobre superficie).

### B3 · Qué es un FDE `#fde`

- **Banda / densidad:** base · modular.
- **Patrón:** cabecera partida (H2 y apoyo en 7 columnas; el enlace "Leer la guía completa" alineado abajo a la derecha). Debajo, una fila 7/5: a la izquierda, **D1 "Hasta dónde llega cada uno"** sobre el panel plano, que **es** la frase destacada (aparece una sola vez); a la derecha, los 4 rasgos en una rejilla 2×2 de icono + título. Al pie, la línea de límites y "Definición completa".
- **Ancla:** D1 e iconos de rasgo.
- **Bloques:**
```
core/group {tagName:section, anchor:fde, style:banda-base, padding:seccion-modular}
├─ core/columns 7/5 › [core/heading H2 · core/paragraph lead] | [core/buttons › core/button is-style-enlace]
├─ core/columns 7/5
│  ├─ core/column › core/group is-style-panel-plano › core/list is-style-alcance (D1)
│  └─ core/column › core/group {layout:grid, columnCount:2} › core/group is-style-icono-titulo ×4
└─ core/group flex › core/paragraph gad-nota (límites + enlace) · core/details is-style-ver-mas
```
- **Texto exacto:**
  - H2: "¿Qué es un Forward Deployed Engineer?"
  - Apoyo: "Un ingeniero senior que se integra a tu operación y responde por llevar tu software a producción."
  - D1 (4 filas): "Un freelance entrega código." · "Una agencia entrega un proyecto." · "Un consultor entrega una recomendación." · "Yo me quedo hasta que funciona." (la última fila en `statement`, con el punto naranja al final de la barra)
  - Rasgos: "**Desplegado:** trabajo en tu repositorio, tu nube y tus herramientas." (`map-pin`) · "**Dueño del resultado:** entrego un sistema funcionando, medido y documentado." (`badge-check`) · "**Puente con el negocio:** traduzco decisiones técnicas a lenguaje de negocio." (`arrow-left-right`) · "**Criterio sobre la IA:** la acelero y la gobierno con pruebas y revisión." (`scale`)
  - Límites: "Asumir la responsabilidad tiene límites escritos." + enlace "Ver alcance y límites" → /como-trabajo/#alcance-y-limites
  - "Ver más": resumen "Definición completa"; contenido que empieza con "Me integro a tu equipo como ingeniero responsable de producción." (movido del hero, decisión 3) y sigue con el texto de la v2.3 §1.3, incluido "En español lo llamo ingeniero responsable de producción".
  - Enlace: "Leer la guía completa" → /forward-deployed-engineer/
- **Responsive:**
  - 360: apilado (cabecera, D1 a ancho completo con las etapas del eje ocultas visualmente y las barras debajo de cada frase, rasgos como lista de filas con el icono a la izquierda, y límites).
  - 768: D1 a ancho completo y rasgos en 2×2.
  - 1280: fila 7/5.
  - 1440: igual.
- **Estados:** "Definición completa" está cerrado. Las barras de D1 se dibujan con `animation-timeline: view()` dentro de `@supports`; con `reduce` o sin soporte, se muestran completas.
- **Accesibilidad:** D1 es una `ul` con texto real y un `figcaption` oculto visualmente (§13). El eje de etapas lleva `aria-hidden`. Los rasgos son H3. El enlace a la guía tiene un texto que se entiende fuera de contexto.

### B4 · Tres pilares `#pilares`

- **Banda / densidad:** superficie · modular.
- **Patrón:** cabecera con H2 y apoyo a la izquierda y D3 (tres capas) pequeño a la derecha (160 px de alto). Debajo, 3 tarjetas iguales: icono, número, título, promesa en `lead`, chips "Hago", una línea "Cómo lo compruebas" con enlaces y el "Ver más". **No se usa sticky scroll** en la portada (más altura). El sticky queda para la página FDE.
- **Ancla:** D3 e iconos `gauge`, `shield-check` y `layers`.
- **Bloques:**
```
core/group {tagName:section, anchor:pilares, style:banda-superficie, padding:seccion-modular}
├─ core/columns 8/4 › [core/heading H2 · core/paragraph lead] | [core/group is-style-diagrama-capas (D3)]
└─ core/group {layout:grid, columnCount:3} style:carrusel-movil
   └─ core/group is-style-tarjeta ×3
      ├─ core/group flex › geboartdev/icono · core/paragraph gad-numero ("01")
      ├─ core/heading H3 · core/paragraph lead (promesa)
      ├─ core/paragraph gad-rotulo ("Hago") · core/list is-style-chips
      ├─ core/paragraph body-md ("Cómo lo compruebas: " + enlaces)
      └─ core/details is-style-ver-mas
```
- **Texto exacto:**
  - H2: "Tres cosas que tu plataforma tiene que cumplir" · Apoyo: "Lo que hago y cómo lo puedes comprobar."
  - 01 **Estable** · "Funciona igual el día 1 y el día 300." · Hago: "Pruebas automatizadas" · "CI/CD" · "Monitoreo" · Cómo lo compruebas: "Evidencia al cerrar cada fase"
  - 02 **Segura** · "Datos y accesos protegidos desde el diseño." · Hago: "Revisión del código con IA" · "Secretos" · "OWASP" · Cómo lo compruebas: "Checklist pública" (→ /como-trabajo/#checklist) · "Informe de ejemplo" (→ /como-trabajo/#ejemplo-informe)
  - 03 **Preparada para crecer** · "Escala sin reescribir ni disparar costos." · Hago: "ADR" · "Observabilidad" · "Control de costos" · Cómo lo compruebas: "ADR de ejemplo" (→ /como-trabajo/#ejemplo-adr)
  - "Ver más" por tarjeta: resumen "Qué hago exactamente"; contenido con las listas de la v2.3 §1.4, incluida la experiencia declarada.
- **Responsive:**
  - 360: carrusel de 3 tarjetas (85 % de ancho) con `aria-label` "Tres pilares". D3 a 96 px a la derecha del H2 (en una fila) o oculto si el H2 ocupa más de 2 líneas.
  - 768: rejilla de 2 + 1 (la tercera a ancho completo).
  - 1280: 3 columnas.
  - 1440: igual.
- **Estados:** "Ver más" cerrado. Si hay `animation-timeline`, se ilumina en D3 la capa de la tarjeta enfocada o visible; si no, las 3 capas iguales.
- **Accesibilidad:** el número "01" es decorativo (`aria-hidden`), porque el orden lo da el DOM. D3 lleva `aria-hidden` (las capas repiten los títulos de las tarjetas). Los chips no son enlaces.

### B5 · Oferta (`#servicios` y `#presencia-digital`)

- **Banda / densidad:** base · modular. La banda contiene 2 `<section>`.
- **Ancla:** D4 (escalera 1 → 4), la tarjeta destacada en la celda de marca y los precios en `cifra`.

**B5a · Cuatro paquetes `#servicios`**
- **Patrón:** "escalera con la primera destacada". Fila 5/7: a la izquierda, la Auditoría en una tarjeta `tarjeta-destacada` (celda de marca), con el chip "Empieza aquí" y el **único botón primario de la pantalla**, y la nota debajo; a la derecha, 3 filas compactas con conector D4 vertical numerado del 2 al 4.
- **Bloques:**
```
core/group {tagName:section, anchor:servicios}
├─ core/group (cabecera) › core/heading H2 · core/paragraph lead
└─ core/columns 5/7 style:escalera (D4)
   ├─ core/column
   │  ├─ core/group is-style-tarjeta-destacada › core/paragraph is-style-chip-inicio · geboartdev/icono scan-search · core/heading H3 · core/paragraph lead · core/paragraph gad-precio-texto · core/buttons › is-style-primario
   │  └─ core/paragraph gad-nota · core/buttons › is-style-enlace
   └─ core/column › core/group is-style-tarjeta-compacta ×3 › geboartdev/icono · core/heading H3 · core/paragraph · core/group flex [core/paragraph gad-precio-texto · core/button is-style-enlace]
```
- **Texto exacto:**
  - H2: "Cuatro formas de trabajar conmigo" · Apoyo: "Empiezas por saber dónde estás. Después decides qué sigue."
  - Destacada: chip "Empieza aquí" · H3 "Auditoría de Producción" · "Sabes qué riesgos tienes y qué hacer primero." · "Precio fijo tras una llamada inicial" · botón "Solicitar Auditoría"
  - Compacta 2: "Blindaje" (`shield`) · "Sin riesgos críticos conocidos, lista para clientes o una revisión." · "Precio fijo tras diagnóstico" · "Pedir Blindaje →"
  - Compacta 3: "Despliegue Embebido" (`server-cog`) · "Tu piloto de IA funcionando en producción, medido y transferible." · "A consultar" · "Hablar del despliegue →"
  - Compacta 4: "Operación Responsable" (`life-buoy`) · "Alguien responde cuando algo falla, de día o de noche." · "A consultar (mensualidad)" · "Consultar Operación →"
  - Nota: "¿No sabes por dónde empezar? Empieza por la Auditoría. El informe es tuyo, aunque no sigas conmigo." + "Ver todos los servicios" → /servicios/
- **Responsive:**
  - 360: la destacada a ancho completo y debajo las 3 compactas apiladas (sin carrusel: el orden y el precio son decisivos). D4 como línea vertical a la izquierda de las compactas.
  - 768: la destacada a ancho completo y las compactas en una columna.
  - 1280: 5/7 con D4 vertical en el canal entre columnas.
  - 1440: igual.

**B5b · Presencia digital `#presencia-digital`**
- **Patrón:** 3 tarjetas de precio (el precio en `cifra`) con el botón secundario. Debajo, el **aviso de emergencias** en horizontal y la línea de límite con su "Ver más".
- **Bloques:**
```
core/group {tagName:section, anchor:presencia-digital}
├─ core/group (cabecera) › core/heading H2 · core/paragraph lead
├─ core/group {layout:grid, columnCount:3} style:carrusel-movil
│  └─ core/group is-style-tarjeta ×3 › geboartdev/icono · core/heading H3 · core/paragraph cifra ("US$700") + core/paragraph gad-precio-texto ("/mes") · core/list is-style-chips · [WEBSAFE: core/details is-style-ver-mas] · core/buttons › is-style-secundario
├─ core/pattern (sincronizado) aviso-emergencias
└─ core/group flex › core/paragraph gad-nota · core/details is-style-ver-mas
```
- **Texto exacto:**
  - H2: "Presencia digital: tres servicios mensuales" · Apoyo: "Que te encuentren, que tu publicidad rinda, que tu sitio esté protegido. También me encargo."
  - **SEO** (`search`) · "US$700" "/mes" · chips "Auditoría" · "palabras clave" · "contenido" · "enlaces" · "informes" · botón "Cotizar SEO"
  - **SEM** (`megaphone`) · "US$600" "/mes" · "Campañas de pago; incluye US$150 de pauta." · botón "Cotizar SEM"
  - **WEBSAFE** (`shield-alert`) · "US$650" "/mes" · "Alerta y solución inmediata." · chips "Alerta 24/7" · "Primera respuesta en 1 hora o menos en críticos" · "Contención y restauración prioritaria" · "Ver más" "Qué más incluye" (mantenimiento, respaldos, hasta 40 cambios al mes, WAF, CDN y protección DDoS) · botón "Cotizar WEBSAFE"
  - Aviso (patrón único): "Emergencias en fin de semana: llámame directamente." / "**+1 (849) 201-9391**" / "Sábados, domingos y feriados, solo por llamada. No por formulario, correo ni WhatsApp de texto." / "La primera respuesta en 1 hora o menos cuenta desde la llamada. Es inicio de atención, no resolución."
  - Límite: "Es primera respuesta, no resolución. Ver SLA." ("Ver SLA" → /como-trabajo/#sla) · "Ver más" "Qué significa atención inmediata" (nota completa de la v2.3 §1.5, literal)
- **Responsive:**
  - 360: las 3 tarjetas en carrusel con `aria-label` "Servicios mensuales"; el precio va en la cabecera de cada tarjeta. El aviso, apilado: icono y titular, teléfono en 20 px como botón `tel:` de ancho completo y 48 px de alto, y las 2 líneas.
  - 768: tarjetas en 2 + 1 y el aviso en 2 columnas (icono y titular | teléfono y líneas).
  - 1280: 3 columnas y el aviso en una sola fila (icono · titular y teléfono · líneas 2 y 3).
  - 1440: igual.
- **Estados (B5):** los `details` cerrados; el precio y el teléfono nunca quedan dentro de un acordeón. Las tarjetas compactas toman el borde `border-strong` con hover o `:focus-within`. En la destacada no hay elevación (ya está en la celda de marca).
- **Accesibilidad (B5):** dentro de la celda de marca, el chip "Empieza aquí" va en texto blanco con borde blanco (6,34:1) y un punto naranja decorativo `aria-hidden`; el botón naranja se identifica por su texto (`ink` sobre naranja 7,33:1). La numeración de D4 usa `content: counter() / ""` para que el lector no la anuncie. Los botones "Cotizar…" abren WhatsApp con el aviso de pestaña nueva. El teléfono va en un enlace `tel:` con el nombre accesible "Llamar al +1 (849) 201-9391".

### B6 · Proceso `#proceso`

- **Banda / densidad:** marca · aire.
- **Patrón:** cabecera partida (H2 y apoyo a la izquierda; el botón secundario de borde blanco "Ver cómo trabajo" a la derecha). Debajo, una **línea de tiempo horizontal de 5 nodos**: círculo de 48 px con el icono, número en `mono-sm`, título en negrita y una línea de descripción.
- **Ancla:** la línea de tiempo con los iconos `stethoscope`, `list-ordered`, `git-branch`, `check-check` y `handshake`.
- **Bloques:**
```
core/group {tagName:section, anchor:proceso, style:banda-marca, padding:seccion-aire}
├─ core/columns 8/4 › [core/heading H2 · core/paragraph lead] | [core/buttons › is-style-secundario]
└─ core/list {ordered:true} is-style-timeline › core/list-item ×5 ("<strong>Título:</strong> descripción")
```
- **Texto exacto:**
  - H2: "Cómo trabajo, paso a paso" · Apoyo: "Quien diagnostica es quien ejecuta. Sin traspasos entre equipos."
  - 1 "**Diagnóstico:** reviso código, infraestructura y operación." · 2 "**Plan priorizado:** lista ordenada por riesgo e impacto." · 3 "**Despliegue:** cambios pequeños y revisables en tu entorno." · 4 "**Verificación:** pruebas, seguridad y métricas antes de cerrar." · 5 "**Traspaso u operación:** documentación, o me quedo operándolo."
  - Botón: "Ver cómo trabajo" → /como-trabajo/
- **Responsive:**
  - 360: línea vertical a la izquierda con nodos de 40 px y título y descripción en un solo párrafo; el botón a ancho completo bajo la lista.
  - 768: vertical en una sola columna, para no romper la secuencia.
  - 1280: horizontal con 5 columnas iguales.
  - 1440: igual.
- **Estados:** la línea se dibuja con el scroll (`animation-timeline: view()` en `@supports`); con `reduce`, se muestra completa. No es interactiva.
- **Accesibilidad:** es una `ol` real (el lector anuncia "lista de 5 elementos"). Los iconos de nodo son `aria-hidden` (se pintan con CSS desde el sprite, sin texto añadido). Todo el texto va en blanco o `paper` (6,06-8,51:1). **Nada naranja** sobre la banda (2,44:1).

### B7 · Prueba (`#proyectos` y `#escenarios`)

- **Banda / densidad:** base · modular. La banda contiene 2 `<section>`.
- **Ancla:** los marcos de navegador con la captura o el isotipo, y D6b (mini flujo).

**B7a · Proyectos reales `#proyectos`**
- **Patrón:** cabecera partida (H2 y apoyo | "Ver todos los proyectos"). Debajo, 3 marcos de navegador (proporción 2:1) desde la consulta del CPT `proyecto`. Debajo, una fila 7/5: a la izquierda queda B7b; a la derecha, los chips de los 11 sitios con la línea obligatoria.
- **Bloques:**
```
core/group {tagName:section, anchor:proyectos}
├─ core/columns 8/4 › [core/heading H2 · core/paragraph lead] | [core/buttons › is-style-enlace]
└─ core/query (proyecto, 3, orden del dueño) › core/post-template {layout:grid, columnCount:3} style:carrusel-movil
   └─ core/group is-style-navegador
      ├─ core/post-featured-image (aspectRatio 2/1, alt de la imagen)  — sin imagen: isotipo centrado sobre panel plano
      ├─ core/paragraph is-style-chip ("Sitio web") · core/post-title H3
      ├─ core/post-excerpt (= "Qué me enseñó")
      ├─ core/buttons › is-style-enlace ("Ver el sitio ↗", URL del proyecto)
      └─ core/details is-style-ver-mas › core/post-content
   core/query-no-results › core/paragraph ("Pronto publicaré más proyectos.")
```
- **Texto exacto:**
  - H2: "Proyectos que puedo mostrar" · Apoyo: "Sitios publicados en mi portafolio. No publico métricas de ellos."
  - Fichas (en el CPT): "PwnedDRSecurity" · "un sitio de seguridad debe predicar con el ejemplo." / "OftalmologiaRD" · "en salud importan la disponibilidad y el cuidado de los datos." / "Andamios Dominicanos" · "para un negocio local, el sitio es un canal que no puede fallar."
  - "Ver más" por ficha: "Qué hice y qué puedes verificar" (texto de la v2.3 por proyecto)
  - Chips: "Andamios Dominicanos · KOMFORK RD · TeteCreativa.com · RogalConstruction · PwnedDRSecurity · Gilc.do · Llanesarias · Payportinc · OftalmologiaRD · ContactAmerica · ConstruccionesFF"
  - Línea obligatoria: "Trabajos publicados en mi portafolio. No implica respaldo ni que sean clientes actuales."
  - Enlace: "Ver todos los proyectos" → /portafolio/

**B7b · Escenarios típicos `#escenarios`**
- **Patrón:** en escritorio, una **tabla de flujo** D6b de 3 filas (Escenario | Problema → Intervención → Esperado) con flechas entre columnas. En móvil, un carrusel de 3 tarjetas con el flujo vertical. Debajo, un "Ver más" por escenario dentro de la celda del título (en escritorio) o al pie de la tarjeta (en móvil).
- **Bloques:**
```
core/group {tagName:section, anchor:escenarios}
├─ core/heading H2 · core/paragraph lead · core/paragraph gad-rotulo ("Ejemplo ilustrativo")
├─ (≥ 768) core/table is-style-flujo (D6b) con thead y caption
└─ (< 768) core/group style:carrusel-movil › core/group is-style-tarjeta ×3 › gad-rotulo · core/heading H3 · core/list is-style-flujo · core/details is-style-ver-mas
```
Nota para el arquitecto: dos variantes en el mismo patrón obligan a duplicar texto. Alternativa preferida: **una sola** estructura (`core/group` de 3 tarjetas con `core/list is-style-flujo`) que en ≥ 1280 se presenta como filas de tabla por CSS (`display: grid` con `subgrid`, 4 columnas). Así no se duplica el texto y la semántica sigue siendo de lista. Decide el arquitecto (§21).
- **Texto exacto:**
  - H2: "Escenarios típicos de producción" · Apoyo: "Ejemplos ilustrativos, no clientes reales. El resultado es esperado, no medido."
  - 1 **MVP que expone claves.** Problema: "claves de API dentro del repositorio." · Intervención: "auditoría, rotación y gestor de secretos." · Esperado: "sin secretos en el código ni en el historial."
  - 2 **App que se cae en hora pico.** Problema: "lenta o caída con picos de uso." · Intervención: "medir el cuello de botella, monitoreo y pruebas de carga." · Esperado: "aguanta el uso habitual y avisa antes que un cliente."
  - 3 **Piloto de IA que no sale del chat.** Problema: "funciona en la demo, sin integración ni responsable." · Intervención: "Despliegue Embebido con permisos mínimos y control de costo." · Esperado: "opera en producción, medido y mantenible por tu equipo."
  - "Ver más" por escenario: "Ver el escenario completo" (v2.3 §1.7, literal)
- **Responsive (B7):**
  - 360: proyectos en carrusel (`aria-label` "Proyectos"); chips en 2 filas con scroll horizontal y la línea obligatoria debajo; escenarios en carrusel (`aria-label` "Escenarios típicos") con el rótulo "Ejemplo ilustrativo" en cada tarjeta.
  - 768: proyectos en 2 + 1; escenarios como tarjetas en una columna con el flujo en horizontal.
  - 1280: proyectos en 3 columnas; fila 7/5 con los escenarios (7) y los chips (5).
  - 1440: igual.
- **Estados (B7):** "Ver más" cerrado (decisión 7). El marco sin imagen muestra el isotipo de color (oscuro y medio: versión blanca; claro: versión a color) sin opacidad. Hover del marco: borde `border-strong`; **toda la tarjeta no es enlace** (hay 2 controles: "Ver el sitio" y "Ver más").
- **Accesibilidad (B7):** captura con `alt` "Página de inicio del sitio de {nombre}" (del medio). El isotipo de reserva con `alt=""`. Los 3 puntos del marco van en CSS. En la tabla de escenarios, `caption` "Escenarios típicos de producción, ejemplos ilustrativos" y `th scope="col"`. Las flechas son CSS.

### B8 · Encaje (`#compromisos` y `#para-ti`)

- **Banda / densidad:** superficie · detalle. La banda contiene 2 `<section>` en una fila 6/6.
- **Ancla:** la rejilla de iconos, la cifra "+10 años" y los iconos ✓ / ✕ de peso distinto.

**B8a · Compromisos `#compromisos`** (columna izquierda)
- **Patrón:** cabecera con el H2, el apoyo y la cifra "+10 años" a la derecha del H2. Rejilla de icono + título en 2×3, sin bordes de tarjeta. Al pie, 2 enlaces con flecha.
- **Bloques:** `core/group section` › `core/columns 8/4` [H2 · lead] | [`core/paragraph` cifra + `body-md`] · `core/group grid 2` `style:carrusel-movil` › `core/group is-style-icono-titulo ×6` · `core/buttons` › 2 × `is-style-enlace`.
- **Texto exacto:**
  - H2: "Lo que puedes exigirme" · Apoyo: "Aún no muestro testimonios. Prefiero comprometerme por escrito."
  - "**Alcance por escrito:** qué incluye, qué no y qué entrego." (`file-pen-line`) · "**Entregables verificables:** cada fase cierra con algo revisable." (`clipboard-check`) · "**Franqueza:** si algo no conviene, te lo digo." (`message-square-warning`) · "**Confidencialidad:** puedo firmar un NDA antes de ver tu código." (`lock-keyhole`) · "**Tu información es tuya:** informe y documentación, aunque no sigamos." (`folder-lock`) · "**Cambios reversibles:** empiezo en modo lectura; no toco producción sin tu acuerdo." (`undo-2`)
  - Cifra: "+10 años" + "en gestión de TI y de proyectos de TI."
  - Enlaces: "Ver proyectos" → /portafolio/ · "Ver alcance y límites completos" → /como-trabajo/#alcance-y-limites

**B8b · ¿Es para ti? `#para-ti`** (columna derecha)
- **Patrón:** comparativa de peso distinto. "Es para ti si" en una tarjeta `surface` interior (en claro, `bg`) con un borde superior de 3 px en `accent-text` e iconos `check` en `text`. "No es para ti si" sin tarjeta, con texto `text-muted` e iconos `x` en `border-strong`. Al pie, un botón secundario.
- **Bloques:** `core/group section` › `core/heading H2` · `core/group is-style-tarjeta-si` › [`core/heading H3` · `core/list is-style-check`] · `core/group` › [`core/heading H3` · `core/list is-style-cruz`] · `core/buttons` › `is-style-secundario`.
- **Texto exacto:**
  - H2: "¿Es para ti?"
  - H3 "Es para ti si": "Hiciste un producto con IA o no-code y ya tiene usuarios." · "Quieres conectar IA a tu ERP, CRM o WordPress sin arriesgar datos." · "Eres agencia y necesitas un responsable técnico en marca blanca." · "Quieres a una sola persona responsable."
  - H3 "No es para ti si": "Buscas la web más barata o una tarea por hora." · "Solo quieres código, sin desplegar ni operar." · "Esperas garantía absoluta. Me comprometo con proceso y acuerdos por escrito." · "Quieres un equipo grande con gerente de cuenta."
  - Botón: "Ver oferta para agencias" → /para-agencias/
- **Responsive (B8):**
  - 360: apilado; compromisos en carrusel (`aria-label` "Compromisos") y la cifra como chip junto al H2 (`cifra` a 44 px); las 2 listas apiladas.
  - 768: compromisos en 2×3; las listas lado a lado.
  - 1280: fila 6/6.
  - 1440: igual.
- **Estados (B8):** sin acordeones; los enlaces siguen §3.3.
- **Accesibilidad (B8):** los iconos ✓ / ✕ son `aria-hidden`; el significado lo dan las H3 (el color nunca es la única señal). `text-muted` sobre `surface`: 11,81 / 6,23 / 7,69.

### B9 · Preguntas frecuentes `#preguntas`

- **Banda / densidad:** base · detalle.
- **Patrón:** H2 a todo el ancho y el acordeón de 9 preguntas en **2 columnas** (5 + 4) en escritorio, con unos 600 px de medida cada una. La pregunta de emergencias lleva el icono `phone`. El orden es por prioridad de decisión.
- **Ancla:** los iconos `+` y `phone` y el ritmo de 2 columnas.
- **Bloques:**
```
core/group {tagName:section, anchor:preguntas, style:banda-base, padding:seccion-detalle}
├─ core/heading H2
└─ core/columns 6/6
   ├─ core/accordion › core/accordion-item ×5 › core/accordion-heading (H3) + core/accordion-panel › core/paragraph
   └─ core/accordion › core/accordion-item ×4 …
   (alternativa sin JS: core/details is-style-faq ×9)
```
- **Texto exacto:** H2 "Preguntas frecuentes". Las preguntas y respuestas son las de la tabla de la copy v3 §2.10, literales y en este orden:
  - columna 1: ¿Cuánto cuesta? · ¿Cómo reporto una emergencia en fin de semana? · ¿Me vas a decir que reescriba todo? · ¿Qué significa "asumir la responsabilidad"? · ¿Trabajas con mi stack y mi herramienta de IA?
  - columna 2: ¿Y si ya está en producción con clientes? · ¿Firmas un NDA? · ¿Trabajas remoto o presencial? · ¿Usas IA para trabajar?
- **Responsive:**
  - 360 y 768: una columna con las 9 en orden.
  - 1280: 2 columnas.
  - 1440: igual.
- **Estados:** todas cerradas al cargar y sin cierre automático. Abrir una en una columna no mueve la otra (cada columna es su propio flujo).
- **Accesibilidad:** el encabezado de cada ítem es H3 con un `button` y `aria-expanded` (o un `summary` nativo). Orden de foco: columna 1 de arriba abajo y luego columna 2. El teléfono dentro de la respuesta va como enlace `tel:`.

### B10 · CTA final `#contacto-final`

- **Banda / densidad:** marca · aire. Brillo radial y el motivo "<>" en trazo fino (1,5 px, blanco al 100 % sobre la banda, solo como gráfico decorativo, no el logo).
- **Patrón:** centrado, con el titular en `display-md`, el apoyo en `lead`, 2 botones, el microcopy y la línea de agencias separada por un divisor "/".
- **Ancla:** escala tipográfica y el motivo "<>".
- **Bloques:** parte de plantilla `banda-cta` (existe) › `core/heading H2` (display-md) · `core/paragraph lead` · `core/buttons` [primario · secundario] · `core/paragraph gad-microcopy` · `core/separator is-style-barra` · `core/paragraph` + `core/button is-style-enlace`.
- **Texto exacto:** H2 "Tu prototipo ya funciona. Hagamos que aguante." · Apoyo "Cuéntame qué construiste y dónde sientes el riesgo. Te respondo con el siguiente paso." · Botones "Solicitar Auditoría" (→ /contratar/) · "Escribirme por WhatsApp" (→ wa.me/message/CLY74P3LTSI7B1) · Microcopy "Respuesta el mismo día hábil." · Agencias "¿Eres agencia creativa o de marketing?" + "Ver oferta para agencias".
- **Responsive:**
  - 360: H2 en 3 líneas (30/34) y botones apilados a ancho completo.
  - 768: botones en línea.
  - 1280: H2 en 2 líneas como máximo, con 18ch.
  - 1440: igual.
- **Estados:** el botón secundario en hover toma un fondo blanco al 12 % con el texto blanco (4,92:1 sobre el tono resultante, #1F7A93 calculado; cumple AA). Foco con el anillo `paper` de 3 px en los 3 modos, porque en la banda marca el anillo naranja daría 2,44:1.
- **Accesibilidad:** el texto es blanco sobre el degradado (6,34-8,51:1). El motivo "<>" es `aria-hidden`. El enlace de WhatsApp lleva el aviso de pestaña nueva.

---

## 5. Servicios (página 560)

Plantilla `page-ancha`. **Lleva índice de anclas** (decisión 7.4).

| Sección | Banda | Patrón y ancla | Bloques |
|---|---|---|---|
| S1 Cabecera | base + D9 | H1, apoyo `lead` y chip de alcance con el icono `file-text` | `core/group` › H1 · `lead` · `core/paragraph is-style-chip-prueba` |
| S2 Índice | — (fijo) | ≥ 1280: columna lateral de 3/12, `position: sticky` (top 96 px), con el elemento activo marcado; < 1280: barra horizontal fija bajo la cabecera con scroll | `core/group is-style-indice` (tag `nav`, §21) › `core/list` de enlaces de ancla |
| S3 4 fichas | alternas superficie / base | Ficha 4/8: a la izquierda (fija en ≥ 1280), icono de 40 px, H2, resultado en `statement` (32 px por el ancho; usa `lead` peso 600 a 24/32), precio en `cifra` o `meta` y botón; a la derecha, la rejilla de definición de 4 filas con los chips. Ancla: icono grande y D4 (número 1-4 en el eyebrow) | `core/group section` › `core/columns 4/8 is-style-sticky-split` › [icono · H2 · párrafo · precio · `core/buttons`] \| [`core/group grid 2 (rótulo | valor)` · `core/list is-style-chips` · `core/details is-style-ver-mas`] |
| S4 SLA (dentro de Operación Responsable) | superficie | **Visible y sin acordeón:** D8 (escala de severidad) y la tabla de 4 filas con la fila Crítica resaltada; debajo, el aviso de emergencias y la línea de horario | `core/list is-style-severidad` (D8) · `core/table is-style-destacada` · patrón `aviso-emergencias` · `core/paragraph gad-nota` |
| S5 Presencia digital | base | El mismo componente de B5b de la portada | patrón `secundarios` (rediseñado) |
| S6 Cierre | marca | Statement + CTA | `core/group is-style-banda-marca` |

**Texto exacto (copy v3 §3):**
- H1 "Servicios de ingeniería de producción" · Apoyo "Cuatro paquetes, en el orden en que suelen contratarse. Alcance, entregables y límites por escrito. No vendo horas sueltas."
- Índice: "Auditoría de Producción" · "Blindaje" · "Despliegue Embebido" · "Operación Responsable" · "Presencia digital" (rótulo del `nav`: "En esta página").
- Fichas: las filas **Para quién / Resultado / Incluye / Entregable / Precio** y los botones, con el texto literal de las dos tablas de la copy v3 §3. Iconos: `scan-search`, `shield`, `server-cog` y `life-buoy`. "Ver más" por ficha: "Qué incluye con detalle" (v2.3 §2.1-2.4).
- SLA: tabla Severidad | Cobertura | Primera respuesta con "Crítica (caída o brecha) · 24/7 · 1 hora o menos" / "Alta · Horario extendido · 4 horas" / "Media · Horario extendido · El mismo día hábil" / "Baja · Horario extendido · 1 día hábil". Debajo: "Tiempos de inicio de atención, no de resolución. Horario extendido: lunes a viernes de 8:00 a 20:00 y sábados de 9:00 a 13:00, hora de República Dominicana. Ver SLA."
- Presencia digital: como en B5b, con el texto de SEM "Campañas de pago en buscadores y redes; incluye US$150 de pauta." y la línea "Si tu sitio ya está en producción y necesitas más que mantenimiento, el siguiente paso es Operación Responsable."
- Cierre: "**¿No sabes cuál necesitas?** Empieza por la Auditoría de Producción. Te dirá qué sigue, con datos." + "Solicitar Auditoría".

**Responsive:**
- 360: barra de anclas horizontal con scroll (44 px de alto y elementos de 44 px como mínimo); fichas apiladas (la cabecera de la ficha y luego las filas de definición como pares rótulo/valor); tabla SLA como 4 tarjetas apiladas.
- 768: ficha apilada; definición en 2 columnas.
- 1280: índice lateral más la ficha 4/8 con la columna izquierda fija.
- 1440: igual.

**Estados:** elemento activo del índice con `aria-current="true"`, subrayado de 2 px en `accent-text` y peso 600 (con JS; sin JS, enlaces normales). "Ver más" cerrados. El SLA nunca va plegado.

**Accesibilidad:** `nav` con `aria-label` "En esta página". `scroll-padding-top` de 96 px (más 44 en móvil por la barra de anclas). La tabla lleva `caption` "Tiempos de primera respuesta por severidad". La fila Crítica se resalta con fondo `control`, un borde izquierdo de 4 px y el texto en negrita (no solo color).

---

## 6. Cómo trabajo (/como-trabajo/)

Plantilla `page-ancha`. **Sin índice de anclas** (decisión 7.4; ver la pregunta abierta P-1). Las anclas `#checklist`, `#ejemplo-informe`, `#ejemplo-adr`, `#alcance-y-limites` y `#sla` se mantienen porque las enlaza la portada.

| Sección | Banda | Patrón y ancla | Bloques |
|---|---|---|---|
| Cabecera | base + D9 | H1 + `lead` | `pagina-cabecera` |
| 7.1 Proceso | marca | Línea de tiempo vertical con 2 bloques por fase ("Hago" / "Recibes") | `core/list ordered is-style-timeline` con ítems de 2 líneas |
| 7.2 Terminado | superficie | Checklist visual de 5 `check-check` grandes | `core/list is-style-check` (variante grande) |
| 7.3 Estándares | base | 5 chips con una línea en `title` y en "Ver más" | `core/list is-style-chips` + `core/details` |
| 7.4 Comunicación | base (sigue a 7.3 sin cambio de banda; separador "/") | 4 icono + título y el aviso de emergencias | `is-style-icono-titulo ×4` · patrón `aviso-emergencias` |
| 7.5 Checklist `#checklist` | superficie | 5 acordeones por grupo, con el contador "(4)" en el título; casillas visuales no interactivas | `core/accordion` ×5 ítems › `core/list is-style-casillas` |
| 7.6 Ejemplos `#ejemplo-informe` `#ejemplo-adr` | base | **Mockup de documento**: D5 semáforo visible; ADR plegado con el título y el estado visibles | `core/group is-style-documento` › `core/table is-style-semaforo` (D5) · `core/details` |
| 7.7 Alcance `#alcance-y-limites` | superficie | 5 tarjetas con 2 líneas visibles y "Leer completo" | `is-style-tarjeta ×5` + `core/details` |
| 7.8 SLA `#sla` | base | D8 + tabla de 4 filas + chip de horario + aviso con 4 viñetas + "Ver más" | igual que Servicios S4 |
| 7.9 Confidencialidad | superficie | 3 icono + título (`lock-keyhole`, `folder-lock` y `eye-off`) | `is-style-icono-titulo ×3` |
| 7.10 Preguntas | base | Acordeón de 5 | `core/accordion` |
| CTA | marca | `banda-cta` | parte de plantilla |

**Texto exacto (copy v3 §7):** H1 "Cómo trabajo" · Apoyo "Proceso con entregables en cada fase, estándares conocidos y límites escritos." Tabla 7.1 literal (Fase · Hago · Recibes) convertida en ítems "**1. Diagnóstico** — Hago: Reviso en modo lectura · Recibes: Mapa del sistema y riesgos iniciales", y así hasta la fase 5. 7.2 a 7.10 con el texto literal de la copy v3 §7.2-§7.10. La etiqueta fija del documento es "Ejemplo ilustrativo. Datos ficticios. No corresponde a ningún cliente.". El ADR visible: "ADR-003: cola de tareas para procesar documentos con IA · Aceptada". CTA "Solicitar Auditoría".

**Responsive:**
- 360: línea de tiempo vertical; documento a ancho completo con la tabla del semáforo como lista de 4 filas (pilar · forma + estado · comentario); alcance en carrusel (`aria-label` "Alcance y límites"); tabla SLA como tarjetas.
- 768: alcance en 2 columnas.
- 1280: proceso con el número de fase fijo a la izquierda (sticky dentro de la banda) y alcance en 3 + 2.
- 1440: igual.

**Estados:** checklist con "Secretos y accesos" **abierto** por defecto (es el ejemplo de uso) y el resto cerrado. El ADR, cerrado. Las casillas son `☐` visuales con `aria-hidden` y el texto de la lista legible; no son controles.

**Accesibilidad:** el documento es un `article` con `aria-label` "Ejemplo ilustrativo de informe de auditoría". D5 se lee como tabla con `caption`. Las casillas no son focusables. El aviso de emergencias muestra el teléfono como enlace `tel:`.

---

## 7. Forward Deployed Engineer (/forward-deployed-engineer/)

Plantilla `page-ancha`. **Lleva índice de anclas** y una barra de progreso de lectura de 2 px en `accent` (con `reduce`, oculta).

| Sección | Banda | Patrón y ancla | Bloques |
|---|---|---|---|
| Cabecera | base + D9 | H1, apoyo `lead` e intro; a la derecha, D1 versión de 5 modelos | `fde-cabecera` + `core/list is-style-alcance` |
| Índice | fijo | Igual que Servicios | `is-style-indice` |
| De dónde viene `#origen` | superficie | Mini línea de tiempo de 2 hitos (sin logos) + fuente + "Ver más" | `core/list is-style-timeline` (2) · `core/details` |
| Qué hace `#que-hace` | base | 4 icono + título | `is-style-icono-titulo ×4` |
| Comparativa `#comparativa` | superficie | Tabla de 3 columnas con la fila FDE resaltada y el encabezado fijo | `core/table is-style-destacada` |
| Por qué importa con la IA `#por-que-importa` | marca (celda) | Cifra 45 % + límite + "Ver más" + cierre | `is-style-celda-marca` con la cifra en blanco |
| Responsabilidad `#responsabilidad` | base | Párrafo + enlace | `core/paragraph lead` |
| Cómo trabajo | superficie | 4 chips de paquete + "Ver servicios" | `core/list is-style-chips` |
| Preguntas `#preguntas` | base | Acordeón de 4 | `core/accordion` |
| CTA | marca | `banda-cta` | — |

**Texto exacto (copy v3 §6):** H1 "¿Qué es un Forward Deployed Engineer?" · Apoyo "El ingeniero responsable de producción: se integra a tu equipo y responde por que tu software funcione." · Intro "Hoy cualquiera genera código con IA. Lo difícil viene después." · Hitos "**Década de 2010 · Palantir:** ingenieros dentro de los entornos de sus clientes, sobre sus sistemas reales." / "**Hoy · empresas de IA:** perfiles similares para llevar aplicaciones del prototipo a producción." + enlace "The Pragmatic Engineer" + "Ver más" "Más contexto" · Qué hace: "Se integra en tu operación" (`map-pin`) · "Entiende tu negocio y tus sistemas" (`building-2`) · "Construye, integra y opera" (`server-cog`) · "Es dueño del resultado" (`badge-check`) · Tabla de 5 filas literal (Modelo · Qué entrega · Hasta dónde llega) · Cifra "45 %" con la misma línea de límite y "Cómo leer esta cifra"; cierre "Eso no significa evitar la IA. Significa usarla con quien responda por producción." · Responsabilidad: "Es un compromiso de proceso, estándares y servicio, definido por escrito. No es una garantía absoluta." + "Ver alcance y límites" · Chips "Auditoría de Producción · Blindaje · Despliegue Embebido · Operación Responsable" + "Ver servicios" · 4 preguntas de la v2.3 · CTA "Solicitar Auditoría".

D1 en la cabecera usa las 5 filas de la columna "Qué entrega" de la tabla ("Código o tareas", "Un proyecto cerrado", "Una recomendación", "Un prototipo rápido" y "Un sistema funcionando"), con el modelo como rótulo. **No** repite la frase de contraste de la portada (la copy v3 la elimina de esta página).

**Responsive:**
- 360: D1 debajo del H1; tabla como tarjetas (una por modelo, la FDE con borde `accent-text` y la etiqueta en texto "Forward Deployed Engineer"); barra de anclas horizontal.
- 768: la tabla se mantiene, con scroll propio si hace falta.
- 1280: índice lateral, prosa de 68ch y D1 en la columna derecha de la cabecera.
- 1440: igual.

**Estados:** el `thead` de la tabla es sticky (top 96 px) dentro de su contenedor. La barra de progreso sigue el scroll solo con `@supports (animation-timeline: scroll())`.

**Accesibilidad:** la tabla lleva `caption` "Comparación entre modelos de trabajo". La fila FDE va resaltada con un borde de 4 px, fondo `control` y negrita. La barra de progreso es `aria-hidden` (decorativa).

---

## 8. Sobre mí (página 420)

| Sección | Banda | Patrón y ancla | Bloques |
|---|---|---|---|
| Cabecera | base + D9 | Partida 7/5: H1 y apoyo; a la derecha, la **cifra "+10 años"** sobre el panel plano con la retícula | `sobre-cabecera` › `core/columns` · `core/group is-style-panel-plano` › `core/paragraph cifra` + `body-md` |
| Bio | superficie | 3 tarjetas (Quién soy / Cómo empecé / Hoy) + "Leer mi historia completa" | `core/group grid 3` › `is-style-tarjeta ×3` · `core/details` |
| Frase | marca (celda) | Statement | `is-style-celda-marca` › `core/paragraph statement` |
| Lo que hago | base | 4 icono + título (`kanban`, `code-xml`, `server`, `coins`) | `is-style-icono-titulo ×4` |
| Herramientas | superficie | 3 grupos de chips con rótulo (con logo monocromo donde exista) | `core/paragraph gad-rotulo` + `core/list is-style-chips` ×3 |
| Contacto y CTA | base → marca | Chips de contacto con icono + botones | `core/list is-style-chips` · `core/buttons` |

**Texto exacto (copy v3 §4):** H1 "Soy GeboArt.Dev, ingeniero responsable de producción" · Apoyo "Más de 10 años haciendo que la tecnología funcione para quienes dependen de ella." · Tarjetas "**Quién soy:** dominicano, con más de diez años en TI: gestión de TI y de proyectos, asesoría y asistencia al usuario." / "**Cómo empecé:** de niño, con computadoras Pentium 4. Me volví autodidacta y desde entonces aprendo y enseño." / "**Hoy:** como Forward Deployed Engineer me integro en tu equipo y me hago cargo de que tu software funcione, incluido el hecho con IA." · "Ver más" "Leer mi historia completa" · Frase "Uso IA para acelerar, siempre con revisión, pruebas y controles. Lo que ves aquí es lo que puedo respaldar." · Cifra "+10 años" "en TI." · Lo que hago: "Gestión de TI y proyectos · Sitios y aplicaciones web · Infraestructura y seguridad · Interés en Web 3.0 y Fintech" · Herramientas: los 3 grupos literales de la copy v3 §4 · Contacto: "Teléfono y WhatsApp +1 (849) 201-9391" · "Agendar una llamada" · "Contratar" · CTA "Solicitar Auditoría" + "Ver proyectos".

**Responsive:**
- 360: la cifra bajo el H1 a ancho completo (44 px); tarjetas de bio en carrusel (`aria-label` "Mi historia en tres partes"); chips con wrap.
- 768: bio en 3 columnas estrechas → **2 + 1**.
- 1280: 3 columnas.
- 1440: igual.

**Estados:** "Leer mi historia completa" cerrado. Sin foto ni nombre propio.

**Accesibilidad:** la cifra no es un encabezado. Los chips de contacto con enlace (`tel:`, agenda) tienen al menos 44 px de alto.

---

## 9. Contratar (página 254)

Plantilla `page-contratar`. Página de decisión: menos lectura y acciones grandes.

| Sección | Banda | Patrón y ancla | Bloques |
|---|---|---|---|
| Cabecera | base + D9 | H1, apoyo y chip de tranquilidad con el icono `shield-check` | `contratar-cabecera` |
| Canales | superficie | **4 tarjetas de canal grandes** con un icono de 32 px, título, dato y botón a ancho de tarjeta. Solo "Agendar una llamada" es primario | `contratar-elige` › `core/group grid 4` › `is-style-tarjeta ×4` |
| Qué pasa después | base | Línea de tiempo horizontal de 3 pasos (componente de B6 sobre `bg`, con los números en `accent-text`) | `contratar-pasos` › `core/list ordered is-style-timeline` |
| Plazo, emergencias y NDA | base | Nota `meta` + aviso de emergencias + línea de NDA con `lock-keyhole` | `gad-nota` · patrón `aviso-emergencias` · `core/paragraph` |

**Texto exacto (copy v3 §5):** H1 "Solicitar una Auditoría de Producción" · Apoyo "Cuéntame qué construiste y dónde sientes el riesgo. Te digo el siguiente paso." · Chip "Sin acceso a tu código. Sin compromiso." · Canales "Agendar una llamada" (`calendar`) · "Escribirme por WhatsApp" (`message-circle`) · "Teléfono" +1 (849) 201-9391 (`phone`) · "Correo" con los 2 correos de Ajustes (`mail`) · Pasos "**Respuesta:** te contesto el mismo día hábil, normalmente en menos de 2 horas." / "**Llamada corta:** entiendo tu caso." / "**Propuesta:** si encaja, alcance y precio fijo. Si no, te lo digo." · Plazo "Aplica a solicitudes recibidas de lunes a viernes de 8:00 a 20:00 (hora de República Dominicana); las demás, al inicio del siguiente día hábil. Es primera respuesta, no resolución." · Aviso de emergencias (patrón único) + "Para emergencias de clientes con servicio de operación, usa la llamada." · NDA "Firmo un NDA antes de ver tu código."

**Responsive:**
- 360: canales apilados en 1 columna (son las acciones; nada de carrusel) con los botones de 48 px; pasos verticales.
- 768: canales en 2×2.
- 1280: 4 columnas.
- 1440: igual.

**Estados:** el canal sin dato no se pinta (estados de la UX base §7). Los botones externos llevan el aviso de pestaña nueva.

**Accesibilidad:** el título de cada canal es un H2 (es la estructura de la página). El teléfono y el correo son enlaces `tel:` y `mailto:`.

---

## 10. Para agencias (/para-agencias/)

| Sección | Banda | Patrón y ancla | Bloques |
|---|---|---|---|
| Cabecera | base + D9 | Partida 6/6: eyebrow, H1 y apoyo; a la derecha, **D7 marca blanca** | `agencias-cabecera` › `core/columns` · `core/list is-style-marca-blanca` |
| El problema | superficie | 3 tarjetas de icono + título (`calendar-clock`, `shield-question` y `file-warning`) | `is-style-icono-titulo ×3` |
| Qué hago | base | Bento 2×2 con "Atención de incidentes" a 2 columnas de ancho | `core/group grid` › `is-style-celda ×4` |
| Marca blanca | superficie | Checklist de 4 con el icono `shield-check` | `core/list is-style-check` |
| Cómo empezamos | marca | Línea de tiempo de 3 pasos | `core/list ordered is-style-timeline` |
| Paquetes aplicables | base | Tabla de 2 columnas con el icono del paquete + línea + aviso de emergencias | `core/table` · `gad-nota` · patrón `aviso-emergencias` |
| Preguntas | superficie | Acordeón de 4 | `core/accordion` |
| CTA | marca | "Hablar de mi agencia" + microcopy | `agencias-cierre` |

Iconos del problema: `calendar-clock` (algo se rompe semanas después), `shield-question` (seguridad y respaldos) y `file-warning` (código con IA sin revisar).

**Texto exacto (copy v3 §8):** Eyebrow "Para agencias creativas y de marketing" · H1 "Responsable técnico para agencias, en marca blanca" · Apoyo "Tú te quedas con la relación con tu cliente. Yo me encargo de que lo que entregas funcione." · Problema "Algo se rompe semanas después de entregar · Tu cliente pregunta por seguridad y respaldos · Hay código hecho con IA sin revisar." · Qué hago (4 literales de la copy, incluida "**Atención de incidentes:** una persona; críticos 24/7, primera respuesta en 1 hora o menos. Fin de semana: llámame directamente.") · Marca blanca "Tu cliente te conoce a ti · Solo me comunico a través de ti · NDA contigo y, si hace falta, con tu cliente final · No compito contigo por tus clientes" · Pasos "Conversación inicial." / "Auditoría de un proyecto, con entregable y precio fijo." / "Acuerdo de continuidad: Operación Responsable con cobertura definida." · Tabla de 4 filas literal · Línea "Volumen, cobertura y precios se acuerdan por escrito. Aplican los mismos límites y SLA." · CTA "Hablar de mi agencia" · Microcopy "Cuéntame qué proyectos entregas. Respuesta el mismo día hábil."

D7 usa como rótulos "Tu cliente", "Tu agencia" y "GeboArt.Dev" (tomados de la copy de la página) y su texto alternativo es la frase de la copy "Tu cliente te conoce a ti. Solo me comunico a través de ti."

**Responsive:**
- 360: D7 bajo el apoyo a 240 px; problema en carrusel (`aria-label` "El problema"); bento en 1 columna.
- 768: bento 2×2.
- 1280: cabecera 6/6.
- 1440: igual.

**Estados y accesibilidad:** como en los componentes de §3.3. D7 es una `ol` (de dentro hacia fuera) con un `figcaption` oculto visualmente.

---

## 11. Proyectos (/portafolio/)

La copy v3 no cambia esta página: el texto es el de los patrones actuales (v2.3).

| Sección | Banda | Patrón y ancla | Bloques |
|---|---|---|---|
| Cabecera | base + D9 | H1 + intro, sin KPI | `portafolio-cabecera` |
| Filtros | base | Chips (bloque `proyectos-filtro`, existe) | sin cambios |
| Rejilla | superficie | Marcos de navegador a 2 columnas (patrón B7a, con captura 16:10) | `portafolio-lista` › `core/query` |
| Otros proyectos | base | Chips + línea de no respaldo | `portafolio-otros` › `core/list is-style-chips` |
| Canal directo | superficie | Lista de definición | parte `canal-directo` |

**Texto exacto:** H1 "Proyectos que puedo mostrar públicamente" · Intro "Sitios que entregué y que ya están publicados. No publico métricas de negocio ni de tráfico: no tengo autorización para hacerlo." · H2 "Proyectos en los que he trabajado" · los 11 nombres · "Es una lista de trabajos publicados en mi portafolio. No implica que estas organizaciones respalden mi marca ni que sean clientes actuales." · vacío "Pronto publicaré más proyectos."

**Responsive:** 360 en 1 columna (sin carrusel: es la página de destino) · 768 en 2 columnas · 1280 en 2 columnas · 1440 igual.

---

## 12. Cabecera, pie, blog, entrada y 404

- **Cabecera:** sin cambios de estructura (UX base §3.1). El CTA "Solicitar Auditoría" de la cabecera **cuenta** como CTA naranja de la pantalla: en el hero hay 2 naranjas visibles (cabecera y hero). Se acepta en el primer viewport porque apuntan al mismo destino. En las demás bandas, el de la cabecera es el único (las bandas no añaden otro, salvo B5a y B10, que quedan fuera del primer viewport).
- **Pie:** fondo `bg` y logo con su área de respeto. En móvil, 2 columnas compactas para Navegación y Servicios (palanca L4).
- **Blog (índice y archivos):** sin cambios de contenido. La categoría va como eyebrow con "/"; las tarjetas sin imagen muestran el motivo "/<>" sobre el panel plano (no el logo); la rejilla es de 3 columnas sobre la banda base. Sin texto nuevo.
- **Entrada:** sin cambios, salvo que la cita (`core/quote is-style-destacada`) usa el tamaño `statement` con comillas en `accent-text`.
- **404:** cabecera sobre base + D9 con el icono `compass` de 48 px como ancla; el texto y los enlaces no cambian (UX base §4.5).

---

## 13. Diagramas D1-D9 (HTML semántico y texto alternativo)

Principio: el texto va en HTML real (editable como lista o tabla núcleo) y el dibujo, en CSS o en un SVG decorativo con `aria-hidden`. Todos usan tokens: los trazos en `border-strong` (≥ 3:1 en los 3 modos, MASTER §2.6) y el punto de "resultado" en `accent-text` (en el modo claro, #A84F00; nunca naranja sobre la banda marca). La estructura es orientativa para el desarrollo; las clases las fija el arquitecto.

### D1 · Hasta dónde llega cada uno (portada B3 y FDE)

```html
<figure class="gad-d1">
  <figcaption class="screen-reader-text">Hasta dónde llega cada modelo de trabajo, de la entrega de código a la producción.</figcaption>
  <ol class="gad-d1__eje" aria-hidden="true">
    <li>Código</li><li>Proyecto</li><li>Recomendación</li><li>Producción</li>
  </ol>
  <ul class="wp-block-list is-style-alcance">
    <li>Un freelance entrega código.</li>
    <li>Una agencia entrega un proyecto.</li>
    <li>Un consultor entrega una recomendación.</li>
    <li class="es-propio">Yo me quedo hasta que funciona.</li>
  </ul>
</figure>
```
- CSS: rejilla de 4 columnas para el eje. Cada `li` lleva una barra `::before` cuyo ancho sale de `nth-child` (25 / 50 / 75 / 100 %). La última barra termina en un círculo de 12 px en `accent-text`. Las barras en `border-strong` con un grosor de 6 px y radio `full`.
- En el editor: el eje es parte del estilo (no editable) y las frases son la lista. En la página FDE, la lista tiene 5 ítems con el texto de "Qué entrega" y la barra de la fila FDE llega al 100 %.

### D2 · Terminal (hero)

```html
<figure class="wp-block-group is-style-terminal">
  <figcaption class="gad-rotulo">Ejemplo ilustrativo</figcaption>
  <pre><code><span class="ok" aria-hidden="true"></span>tests: passed
<span class="ok" aria-hidden="true"></span>security: 0 critical
<span class="ok" aria-hidden="true"></span>deploy: ok</code></pre>
</figure>
```
- Panel plano con la retícula D9, `mono-md` (14/20) y 3 puntos de ventana en CSS. Cada línea con un icono `check` en `accent-text`. A la derecha de las líneas, un **pipeline decorativo** de 3 nodos unidos (SVG con `aria-hidden`), uno por línea, sin texto.
- Texto alternativo: no hace falta; el texto real se lee. El `figcaption` anuncia que es ilustrativo.

### D3 · Tres capas (B4 y FDE)

```html
<div class="wp-block-group is-style-diagrama-capas" aria-hidden="true">
  <span data-capa="1"></span><span data-capa="2"></span><span data-capa="3"></span>
</div>
```
- 3 rombos isométricos apilados (CSS `transform: rotateX(60deg) rotateZ(45deg)`) con bordes `border-strong` y relleno `control`. La capa activa usa un relleno `brand` y un borde de 2 px.
- Decorativo: las capas repiten los títulos de las tarjetas, así que no hay texto alternativo.

### D4 · Escalera de servicios (B5a)

```html
<div class="wp-block-columns is-style-escalera">
  <!-- 4 tarjetas en orden del DOM -->
</div>
```
- `counter-reset: paso` en el contenedor y `counter-increment` en cada tarjeta. Número en un círculo de 32 px (`::before { content: counter(paso) / ""; }`) en `accent-text` sobre `control` (en la tarjeta de marca, blanco). Conector vertical de 2 px en `border-strong` entre los círculos.
- Texto alternativo: no aplica; el orden lo da el DOM y el chip "Empieza aquí".

### D5 · Semáforo del informe de ejemplo (Cómo trabajo)

```html
<figure class="wp-block-table is-style-semaforo">
  <table>
    <caption>Ejemplo ilustrativo de semáforo por pilar. Datos ficticios.</caption>
    <thead><tr><th scope="col">Pilar</th><th scope="col">Estado</th><th scope="col">Comentario</th></tr></thead>
    <tbody>
      <tr><td>Estabilidad</td><td>◐ Amarillo</td><td>(comentario de la v2.3)</td></tr>
      <tr><td>Seguridad</td><td>● Rojo</td><td>(comentario de la v2.3)</td></tr>
      <tr><td>Escalabilidad</td><td>◐ Amarillo</td><td>(comentario de la v2.3)</td></tr>
      <tr><td>Operación</td><td>● Rojo</td><td>(comentario de la v2.3)</td></tr>
    </tbody>
  </table>
</figure>
```
- Forma + texto, nunca solo color (1.4.1). El símbolo va en `accent-text` (rojo) o `text-muted` (amarillo). Fondo "papel" (`surface` claro también en el modo oscuro, solo dentro del mockup; el texto en `ink` sobre blanco da 19,04:1).
- Nota: el lector de pantalla leerá el carácter del símbolo ("círculo negro"). Si molesta en la prueba con lector, se pasa a un icono CSS por clase de fila (requiere un filtro, §21).

### D6 · Línea que se quiebra (a) y mini flujo (b)

**D6a** (celda grande de B2), decorativo:
```html
<div class="wp-block-group is-style-celda-quiebre">
  <!-- fondo: assets/diagramas/d6a-quiebre.svg (aria-hidden por ser background) -->
  <span class="geboartdev-icono" aria-hidden="true">…server-crash…</span>
  <h3>Se rompe con usuarios reales</h3>
</div>
```
- Trazo de 2 px en `border-strong` que sube y se corta, con un punto final en `accent-text`. Sin ejes ni números. El SVG usa `currentColor` y lo colorea la celda.

**D6b** (escenarios):
```html
<ol class="wp-block-list is-style-flujo" aria-label="Problema, intervención y resultado esperado">
  <li><strong>Problema:</strong> claves de API dentro del repositorio.</li>
  <li><strong>Intervención:</strong> auditoría, rotación y gestor de secretos.</li>
  <li><strong>Esperado:</strong> sin secretos en el código ni en el historial.</li>
</ol>
```
- Flechas `→` en CSS entre ítems (horizontal en ≥ 768 y vertical en móvil). El último ítem lleva el punto de resultado. Los rótulos en negrita son texto de la copy.

### D7 · Marca blanca (Para agencias)

```html
<figure class="gad-d7">
  <figcaption class="screen-reader-text">Tu cliente te conoce a ti. Solo me comunico a través de ti.</figcaption>
  <ol class="wp-block-list is-style-marca-blanca">
    <li>Tu cliente</li><li>Tu agencia</li><li>GeboArt.Dev</li>
  </ol>
</figure>
```
- 3 círculos concéntricos (CSS `position: absolute` sobre `aspect-ratio: 1`): el exterior en `border-strong`, el medio en `brand` (texto blanco) y el interior en `control`. Una línea de 2 px conecta "Tu cliente" con "Tu agencia" y se detiene ahí.

### D8 · Escala de severidad (Servicios y Cómo trabajo)

```html
<ul class="wp-block-list is-style-severidad" aria-label="Primera respuesta por severidad">
  <li><strong>Crítica</strong> · 24/7 · 1 hora o menos</li>
  <li><strong>Alta</strong> · Horario extendido · 4 horas</li>
  <li><strong>Media</strong> · Horario extendido · El mismo día hábil</li>
  <li><strong>Baja</strong> · Horario extendido · 1 día hábil</li>
</ul>
```
- Barra `::before` con un ancho decreciente (100 / 75 / 50 / 25 %) en `border-strong`. En Crítica, la barra va en `accent-text` con un patrón de rayas (forma, no solo color). Los datos están en el texto; la barra es apoyo visual.
- Va junto a la tabla del SLA. Si se juzga redundante en la prueba con lector, se marca `aria-hidden` en la lista y la información queda en la tabla.

### D9 · Retícula de plano (fondo del panel plano y del hero)

```html
<div class="wp-block-group is-style-panel-plano"> … </div>
```
- `background-image`: 2 `linear-gradient` de 1 px en `border-subtle` cada 32 px, más un `radial-gradient` de `orient` al 16 % en una esquina. Sin imagen y sin texto alternativo (decorativo). En el modo claro, la línea pasa a `rgba(0,104,132,.10)` para no ensuciar.
- Ningún texto se apoya sobre el brillo con menos de 4,5:1 (se mide contra el tono más claro del brillo: en oscuro, `text` sobre la mezcla de #031217 con Orient al 16 % da unos 16:1 (mezcla calculada en #032028)).

---

## 14. Iconos Lucide necesarios

Set único: **Lucide (ISC)**, en un sprite autoalojado `assets/icons/sprite.svg` (la licencia ya está en `assets/icons/LICENSE`). Trazo de 1,5 px, `currentColor`, caja de 24 y `aria-hidden="true"`. **Hay que fijar la versión de Lucide** y verificar los nombres al construir el sprite, porque algunos se renombraron (por ejemplo, `file-question` → `file-question-mark` y `alert-triangle` → `triangle-alert`).

| Uso | Iconos |
|---|---|
| Síntomas (B2) | `server-crash`, `file-question-mark`, `key-round`, `bell-off`, `receipt` |
| Rasgos FDE (B3) y Qué hace (FDE) | `map-pin`, `badge-check`, `arrow-left-right`, `scale`, `building-2`, `server-cog` |
| Pilares (B4) | `gauge`, `shield-check`, `layers` |
| Paquetes (B5a y Servicios) | `scan-search`, `shield`, `server-cog`, `life-buoy` |
| Presencia digital (B5b) | `search`, `megaphone`, `shield-alert` |
| Proceso (B6) | `stethoscope`, `list-ordered`, `git-branch`, `check-check`, `handshake` |
| Compromisos (B8a) | `file-pen-line`, `clipboard-check`, `message-square-warning`, `lock-keyhole`, `folder-lock`, `undo-2` |
| Confidencialidad (Cómo trabajo) | `lock-keyhole`, `folder-lock`, `eye-off` |
| Para agencias | `calendar-clock`, `shield-question`, `file-warning` |
| Sobre mí | `kanban`, `code-xml`, `server`, `coins` |
| Contacto y avisos | `phone`, `message-circle`, `mail`, `calendar`, `clock`, `globe` |
| Hero y cabecera de página | `badge-check`, `file-text`, `brain-circuit`, `compass` (404) |
| Utilidad | `check`, `x`, `plus`, `arrow-right`, `arrow-up-right`, `chevron-down`, `menu`, `sun`, `moon`, `contrast` (modo medio) |

Total: **unos 55 iconos únicos** [Probable: unos 18-25 KB en el sprite].

Logos de stack (Simple Icons, CC0, otro sprite `assets/icons/stack.svg`): WordPress, PHP, JavaScript, TypeScript, Python, Docker, Linux, Amazon Web Services y Cloudflare. Van siempre con el nombre en texto, en `text-muted` y a 20 px. Antes de publicar, se verifican la licencia y las guías de marca de cada uno; si alguna lo prohíbe, se muestra solo el texto.

---

## 15. Estados de UI por pantalla

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Portada | HTML del servidor; capturas con `width`/`height`; terminal en secuencia tras `load` | Banda sin contenido: no se pinta (incluida su sección hermana dentro de B5, B7 o B8). Sin proyectos: "Pronto publicaré más proyectos." | Sin JS: `details` operables, carruseles con scroll nativo, acordeón núcleo según la prueba de §21 | — | — |
| Servicios / FDE | Índice visible con anclas de texto | — | Sin JS: el índice no marca el activo | Ancla activa con `aria-current` | — |
| Cómo trabajo | — | — | — | — | Casillas visuales: no son controles |
| Contratar | — | Canal sin dato: no se pinta | Agenda no configurada: WhatsApp pasa a ser el botón primario | — | — |
| Proyectos | Igual que la UX base | "Pronto publicaré más proyectos." + CTA | Captura rota: isotipo sobre el panel plano | Filtro: "N proyectos" en `aria-live` | — |
| Blog, entrada, 404 | Igual que la UX base §7 | Igual | Igual | — | — |

---

## 16. Design system aplicado

Ruta: `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\GeboArtDev\design-system\MASTER.md` (**v1.1**, actualizada en esta entrega).

| Tipo | Tokens usados |
|---|---|
| Color | `bg`, `surface`, `control`, `text`, `text-muted`, `accent`, `on-accent`, `accent-hover`, `accent-text`, `brand`, `on-brand`, `border-subtle`, `border-strong`, `focus` y `gradient-brand`. **Nuevos de uso:** `--gad-banda-*` y `--gad-color-panel` (MASTER §2.4) |
| Tipografía | `display-lg`, `display-md`, `headline-lg`, `headline-md`, `body-lg`, `body-md`, `label-md`, `mono-sm` y `mono-md`. **Nuevos:** `statement`, `lead` y `cifra` (MASTER §3.2) |
| Espaciado | `gutter-*` y `page-margin`. **Nuevos:** `seccion-aire`, `seccion-modular` y `seccion-detalle` (MASTER §4.1) |
| Radios | `sm`, `DEFAULT`, `md`, `lg` (tarjetas y celdas) y `full` (chips y botones) |
| Sombras | `shadow-sm` y `shadow-md` solo en el modo claro |

---

## 17. Checklist WCAG 2.1 AA

| Criterio | Verificación |
|---|---|
| Contraste de texto ≥ 4,5:1 | Todos los pares nuevos están medidos en MASTER §2.6. Mínimos reales: `accent-text` sobre `surface` en medio, 4,72; `text-muted` sobre `control` en medio, 4,64; `accent-text` sobre el panel claro, 4,78 |
| Texto grande y gráficos ≥ 3:1 | Trazos de diagrama en `border-strong`: 4,92 / 8,91 / 6,63 sobre el panel. Cifras ≥ 4,72. **Prohibido** el naranja como texto o trazo sobre la banda marca (2,44) |
| Áreas táctiles ≥ 44×44 | Botones de 48 px; `summary` y botón de acordeón ≥ 48 px de alto; enlaces del índice ≥ 44 px; teléfono del aviso a ancho completo en móvil; los chips **no** son interactivos (salvo en el filtro de Proyectos, que ya mide 44) |
| Foco visible | `:focus-visible` con 3 px y offset de 3 en todo control; en la banda marca, el anillo es `paper` en los 3 modos; las tarjetas usan `:focus-within`; carruseles con `tabindex=0` y anillo |
| Teclado | Orden igual al DOM (la rejilla no reordena). Tab recorre los controles, Enter y Espacio abren el acordeón y el `details`, las flechas desplazan el carrusel con foco y Escape cierra el menú móvil |
| 1.4.1 Uso del color | Sí/No con icono y H3; semáforo con forma y texto; fila FDE y fila Crítica con borde y negrita |
| 1.3.1 Estructura | Un H1; un H2 por `<section>`; H3 en tarjetas, celdas y encabezados de acordeón; listas y tablas reales en los diagramas |
| 2.2.2 y 2.3.3 Movimiento | Sin cinta ni animación continua; las animaciones ligadas al scroll van dentro de `@supports` y se apagan con `reduce`; 1-2 animaciones por pantalla como máximo |
| 1.4.10 Reflow | Sin scroll horizontal de página a 320 px; los carruseles son regiones con scroll propio y etiqueta |
| 2.4.11 Foco no oculto | `scroll-padding-top` de 96 px (más 44 con la barra de anclas en móvil) |

---

## 18. Responsive (resumen)

| Componente | 360 | 768 | 1280 | 1440 |
|---|---|---|---|---|
| Bento B2 | Lista de 5 + cifra + cierre | 2 columnas | 4×3 | = 1280 |
| Carruseles (pilares, presencia, proyectos, escenarios, compromisos, bio, problema de agencias) | Scroll-snap al 85 % | Rejilla 2 (+1) | Rejilla 3 | = 1280 |
| Línea de tiempo | Vertical | Vertical | Horizontal | = 1280 |
| Fichas de Servicios | Apiladas + barra de anclas | Apiladas | Índice lateral + 4/8 sticky | = 1280 |
| Tablas | Tarjetas apiladas | Tabla con scroll propio | Tabla | = 1280 |
| FAQ | 1 columna | 1 columna | 2 columnas | = 1280 |

En ningún ancho se pierde un dato: lo que en escritorio se ve en columnas, en móvil se ve en carrusel o apilado, nunca oculto ni dentro de un acordeón nuevo.

---

## 19. Decisiones visuales para el README

- **Evidencia a la vista.** Cada sección tiene un ancla visual (diagrama, terminal, cifra o icono) y el detalle queda a un clic en acordeones nativos. Los precios, el SLA, el teléfono y los CTA nunca se pliegan.
- **Bandas alternas.** Las secciones alternan fondo base, superficie y marca, con 3 densidades de padding, para que la página se lea por capítulos.
- **Tres tamaños nuevos.** `statement`, `lead` y `cifra` crean un nivel intermedio entre el titular y el cuerpo. El apoyo de cada sección deja de ser gris pequeño.
- **Un solo acento.** El naranja queda para el CTA principal, la numeración, el énfasis del H1 y el punto de estado. Los enlaces pasan a texto con flecha.
- **Diagramas en HTML.** Los diagramas son listas y tablas de bloques núcleo con dibujo en CSS: se editan, se traducen y se leen con lector de pantalla en los 3 modos.
- **Iconos Lucide autoalojados.** Un sprite SVG con unos 55 iconos de trazo fino, sin CDN y siempre acompañado de texto.
- **Portada más corta.** La portada pasa de 12.189 a 6.830 px como máximo en escritorio y de 22.797 a 11.914 px en móvil, sin borrar copy.

---

## 20. Necesidades de datos para el arquitecto

| Pantalla | Datos |
|---|---|
| Global | Teléfono, WhatsApp, 2 correos, enlace de agenda (ya en Ajustes y bindings); **versión fijada de Lucide** y lista de iconos del sprite |
| Bloque `icono` | Nombre del icono (lista cerrada del sprite), tamaño (20/24/32/40), con o sin círculo, sprite (`lucide` o `stack`) |
| Proyecto (CPT) | Imagen destacada (captura 16:10 o 2:1 con alt), extracto = "Qué me enseñó", contenido = "Qué hice y qué puedes verificar", URL del sitio, tipo ("Sitio web"), orden |
| Portada | Ninguno nuevo: todo el texto vive en los patrones. Los precios pueden seguir con Block Bindings |
| Servicios y FDE | Los `id` de ancla de cada sección para el índice |
| Cómo trabajo | Comentarios del semáforo (v2.3) en la tabla D5 |

---

## 21. Puntos que debe decidir el arquitecto

1. **WP mínimo 6.9** (decisión 4): subir `Requires at least` de 6.8 a 6.9 en `style.css` y `readme.txt`.
2. **`core/accordion` frente a `core/details`:** comprobar el comportamiento del Acordeón núcleo **sin JS** (si los paneles quedan ocultos sin JS, se usa `core/details` `is-style-faq` también en FAQ y checklist, por HV-FE-001). **No usar `core/tabs`.**
3. **Bloque PHP nuevo `geboartdev/icono`** (dinámico, renderiza `<svg aria-hidden><use href="…sprite.svg#…"></svg>`), con selector en el editor. Opcional: el mismo bloque para el sprite de stack.
4. **Estilos de bloque nuevos** que hay que registrar en `inc/setup.php` (a los existentes):
   - `core/group`: `banda-base`, `banda-superficie`, `banda-marca` (sustituye a `banda`), `bento`, `celda`, `celda-marca`, `celda-quiebre`, `panel-plano`, `navegador`, `tarjeta-destacada`, `tarjeta-compacta`, `tarjeta-si`, `icono-titulo`, `carrusel-movil`, `documento`, `diagrama-capas`, `indice`, `stack-fila`
   - `core/list`: `timeline`, `flujo`, `alcance`, `stack`, `severidad`, `marca-blanca`, `casillas`
   - `core/columns`: `sticky-split`, `escalera`
   - `core/paragraph`: `chip-prueba`, `chip-inicio`
   - `core/table`: `semaforo`, `destacada`, `flujo`
   - `core/details`: `ver-mas`
   - `core/separator`: `barra`
   - Se retiran `cinta` (lista) y, si no tiene otros usos, `franja`.
5. **Presets de theme.json:** `fontSizes` `statement`, `lead` y `cifra` con `fluid`; `spacingSizes` `seccion-aire`, `seccion-modular` y `seccion-detalle`.
6. **Filtro de render** (`render_block`) para lo que el editor no permite: `role="region"`, `tabindex="0"` y `aria-label` en `is-style-carrusel-movil`; etiqueta `nav` y `aria-label` en `is-style-indice`; resaltado del índice con un JS mínimo (IntersectionObserver) y `aria-current`.
7. **Escenarios (B7b):** una sola estructura de lista presentada como tabla con `subgrid` en ≥ 1280 (preferida) o tabla más tarjetas duplicadas.
8. **`core/post-content` dentro de `core/details`** en la plantilla de la consulta de proyectos: verificar que funciona dentro de `core/post-template`; si no, el detalle sale de un campo meta con binding.
9. **Medición automática del techo de altura** por banda (con el `id` de cada banda) en la suite de Playwright: escritorio 1440×900 y móvil 390×844, en los 3 modos.
10. **Patrón sincronizado `aviso-emergencias`:** confirmar que es una sola fuente (hoy existen el patrón y la parte de plantilla).

---

## 22. Trazabilidad

Script: `ui-ux-pro-max/scripts/search.py` (plugin sincronizado de `~/.claude/plugins`). Intérprete: `python` 3.14. Consultas sin datos privados.

| Comando | Resultado | Uso |
|---|---|---|
| `"bento grid landing" --domain landing` | Bento Grid Showcase: "Scannable value props. High information density without clutter. Mobile stack. Cards usable without hover; final readable state under reduced motion" | Bento de B2 y estados con `reduce` |
| `"accordion progressive disclosure" --domain ux` | Heading Line Balance: `max-inline-size: 20ch; text-wrap: balance` | Medida de H2 de 20ch y `text-wrap: balance` en titulares |
| `"horizontal scroll snap carousel" --domain ux` | Horizontal Scroll (High): el contenido cabe en el viewport; Motion Sensitivity: reduced motion sin scroll-jacking | Carruseles solo como región propia; sin scroll de página horizontal |
| `"sticky scroll sections" --domain ux` | Sticky Navigation: padding igual a la altura de la cabecera | `scroll-padding-top` de 96 px (+44) |
| `"dark technical minimal" --domain style` | Minimalism & Swiss Style; accesibilidad: contraste 4,5, teclado, foco visible, reduced motion | Confirma la sobriedad de un solo acento |
| `"statement large type scale" --domain typography` | Bebas Neue / Inter (fuentes por CDN) | **Descartado:** manda Plus Jakarta Sans autoalojada |
| `"timeline steps process" --domain ux` | Sin resultado aplicable (Redundant Entry) | Fallback sin coincidencia: línea de tiempo según la dirección de arte |
| `"accordion expand collapse" --domain ux` y reintento `"accordion"` | 0 resultados | Fallback sin coincidencia: patrón WAI-ARIA de acordeón y `details` nativo |
| `"outline line icons svg" --domain icons` y reintento `"lucide icons"` | 0 resultados | Fallback sin coincidencia: Lucide por la decisión 5 |
| `"html css" --stack html-tailwind` | Guía de Tailwind | No aplica (sin Tailwind); no hay stack WordPress en el buscador |

Fuentes leídas: dirección de arte, copy v3, las 2 decisiones, la UX actual, MASTER v1.0, la captura `portada-oscuro-escritorio.png` (1440×12.189), `style.css`, `inc/setup.php`, `templates/front-page.html` y los patrones `portada-hero`, `portada-problema`, `portada-proyectos`, `portafolio-cabecera` y `portafolio-otros`. La consulta al grafo (`graph_query_related`) **no está disponible** en esta sesión: la memoria se consultó leyendo el índice del proyecto y las notas enlazadas.

---

## 23. Preguntas abiertas

- **P-1 Índice en Cómo trabajo.** La copy v3 y la dirección de arte lo piden, pero la decisión 7.4 lo limita a Servicios y FDE. Es la página más larga (8 secciones de referencia). ¿Se añade también aquí?
- **P-2 Dos CTA naranjas en el primer viewport** (cabecera y hero, mismo destino). ¿Se acepta o se pasa el de la cabecera a secundario mientras el hero esté visible?
- **P-3 Sticky scroll de los pilares.** Se retira de la portada para cumplir la altura. ¿Conforme?
- **P-4 Rótulos de diagramas** ("Código / Proyecto / Recomendación / Producción" en D1 y "Tu cliente / Tu agencia" en D7). Salen de palabras de la copy, pero conviene el visto bueno del copywriter.
- **P-5 Capturas de proyectos.** Hasta que el dueño las aporte, se usa el isotipo sobre el panel plano (decisión 6).

Diseño UX listo para el arquitecto.

[[Proyectos/GeboArtDev/GeboArtDev]]
