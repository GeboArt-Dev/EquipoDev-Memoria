---
tipo: ux
proyecto: GeboArtDev
estado: borrador-para-aprobacion
fecha: 2026-11-28
etapa_respira: Estructura
autor: creative-director
tags: [GeboArtDev, ux]
---

# UX y dirección de arte: rediseño de geboartdev.com como Forward Deployed Engineer

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]]
Insumos: [[Estrategia - reposicionamiento FDE]] · [[Decision - aprobacion estrategia FDE 2026-11-28]] · [[Contexto - 2026-11-28 - inventario sitio para reposicionamiento FDE]] · [[Copy - sitio FDE]] · `Aprendizajes/Hipotesis-Validadas.md` (HV-FE-001)

## 0. Diagnóstico creativo y grounding

**Diagnóstico.** El sitio actual comunica "portafolio creativo de agencia": un saludo en C++ ("¡Hola! Soy GeboArt.Dev"), voz plural, tarjetas genéricas y barras de porcentaje. El FDE necesita lo contrario. La estética debe parecer un **informe de estado de producción**: sobria, legible, con cada elemento visual respaldado por algo comprobable.

Pre-flight en memoria:
- [Seguro] `Hipotesis-Validadas.md` solo contiene **HV-FE-001**, que es técnica. No hay estéticas ni ejes descartados, así que no descarto alternativas por memoria. HV-FE-001 se adopta como **requisito de diseño**: LCP < 2,5 s, INP < 150 ms y primitivas nativas Baseline antes que JS de terceros (acordeón con `<details>`, sin carruseles ni animaciones JS). En la sección 7 queda como criterio de aceptación.
- [Seguro] No existe `perfil-marca.md` para GeboArtDev (solo hay uno de otra cuenta). No se conoce el kit de color ni el logo actuales, porque el inventario no los recoge. El grounding de marca se apoya en la estrategia (5.3, "sala de control"), la decisión del dueño y el inventario. Para mitigar AP-CRD-01, el dueño debe confirmar el logo (ver dudas).
- [Seguro] `plataformas_acordadas` no está definido. Este documento solo cubre el sitio web; no hay piezas de pauta.
- [Seguro] El script `angles-query.mjs` no está disponible en este entorno. Uso los niveles de consciencia Schwartz que fijó el copywriter: nivel 2 en Problema, 3 dominante y 4 en Servicios y CTA. La dirección de arte acompaña esa progresión con color (ver 1.1).
- [Probable] **Elementor Free, no Pro.** El inventario no lista Elementor Pro. La presencia de Header-Footer Elementor (HFE), que sustituye al Theme Builder de Pro, apunta a Free. Todo este diseño se puede construir con **Elementor Free + Essential Addons Lite + HFE + Jetpack** (ya activos). Architect debe confirmarlo con `GET /wp/v2/plugins`. Si hubiera Pro, nada cambia; solo se abrirían opciones (widget Form, CSS por página).
- Frontera ADR 009: no redacto textos. Todos los textos vienen de `Copy - sitio FDE.md`. Aquí solo defino tratamiento, jerarquía y composición.

---

## 1. Big Idea visual y principios de dirección de arte

### 1.1 Big Idea: "Estado de producción: verificado"

> **El sitio funciona como un panel de estado de producción. Cada sección es una comprobación, y el visitante recorre el mismo camino que su software: de "atención" a "verificado".**

- **Tensión narrativa (color con significado):** el **ámbar** marca el riesgo del prototipo (sección Problema, Schwartz 2) y el **verde** marca un estado verificado (pilares, proceso y CTA, Schwartz 3 y 4). La página escenifica la promesa: de "funciona en la demo" a "funciona en producción".
- **Promesa verificable:** el propio sitio es la prueba del pilar *Estable*. Debe ser rápido, accesible y sin errores (HV-FE-001). Mientras no se mida, no se publica ninguna métrica.
- **Tono visual:** sala de control, no estudio creativo. Un ingeniero senior que enseña su tablero, no una agencia que enseña su portafolio.

### 1.2 Decisión sobre el efecto C++ del hero

**Se retira el efecto C++ "¡Hola! Soy GeboArt.Dev" y se reinterpreta como un _Status Board de producción_** (terminal ilustrativo con checks en verde).
- Por qué [Probable]: el "Hola, soy" en C++ es lenguaje de portafolio junior. Además, C++ no forma parte del stack que se vende y el saludo no aporta nada al pilar. El terminal mantiene el ADN técnico que reconocen los visitantes actuales, pero lo pone al servicio de la promesa: *tests passed · security 0 critical · deploy ok*.
- Honestidad: lleva la etiqueta visible "Ejemplo ilustrativo", como fija el copy. No muestra métricas inventadas (nada de "uptime 99,99 %").
- Se construye con widgets nativos (contenedor + icon-list), sin imagen ni JS. No compite con el LCP, que será el H1 de texto.

### 1.3 Principios de dirección de arte

1. **Evidencia antes que adorno.** Cada recurso visual representa algo comprobable: un check, un entregable, un paso del proceso. Si no representa nada, se elimina.
2. **El verde se gana.** El verde se usa solo para estados verificados; el ámbar, para riesgos o síntomas; el rojo, solo para un riesgo crítico de seguridad o un error de formulario. El color de estado nunca se usa como decoración ni en botones.
3. **Un solo color de acción.** El azul (#1D4ED8 sobre claro y #60A5FA sobre oscuro) es exclusivo de botones y enlaces. Así el usuario sabe siempre dónde se hace clic.
4. **Monoespaciada como señal, no para leer.** JetBrains Mono se reserva para eyebrows, etiquetas, numeración de pasos, el terminal y metadatos. Ningún párrafo va en mono.
5. **Oscuro para el contexto de producción, claro para leer.** El fondo oscuro se usa en el hero, los pilares, el CTA final, el header y el footer. Las secciones de lectura usan fondo claro.
6. **Una persona, no un equipo.** Nada de fotos de stock de equipos ni de manos estrechándose. La única foto de persona es la real del dueño, en Sobre mí.
7. **Sobriedad de ingeniero.** Dos familias tipográficas, sin degradados de color, sin glassmorphism, sin 3D y sin parallax. Clichés de IA vetados: robots, cerebros digitales, circuitos de neón, lluvia de código tipo Matrix, hackers con capucha, candados 3D.
8. **El sitio cumple lo que promete.** Accesibilidad AA, Core Web Vitals en verde y cero CSS global. Un sitio que vende "estable y seguro" no puede ser lento ni frágil.

---

## 2. Sistema de diseño

### 2.1 Paleta (globales de Elementor) con contraste WCAG 2.1 AA verificado

Las luminancias se calcularon con la fórmula WCAG 2.1 (sRGB linealizado). Los ratios están redondeados a dos decimales.

| Global Elementor (nombre) | Hex | Rol |
|---|---|---|
| `Primary` (sistema) | **#1D4ED8** | Acción sobre fondo claro (botones, enlaces) |
| `Secondary` (sistema) | **#0B1220** | Fondo oscuro "producción" (hero, pilares, CTA final, header, footer) |
| `Text` (sistema) | **#0F172A** | Texto principal sobre claro |
| `Accent` (sistema) | **#60A5FA** | Acción sobre fondo oscuro (botón primario invertido, enlaces) |
| `gad-ink-2` | #111A2E | Superficie oscura (terminal, tarjetas sobre oscuro) |
| `gad-line-dark` | #24314D | Bordes decorativos sobre oscuro (nunca texto) |
| `gad-text-on-dark` | #E6EDF7 | Texto principal sobre oscuro |
| `gad-muted-on-dark` | #A7B3C7 | Texto secundario sobre oscuro |
| `gad-bg` | #F7F9FC | Fondo claro de secciones alternas |
| `gad-surface` | #FFFFFF | Tarjetas y secciones blancas |
| `gad-muted` | #475569 | Texto secundario sobre claro |
| `gad-border-ui` | #64748B | Bordes de inputs y controles (no texto en párrafos) |
| `gad-line` | #D5DCE6 | Separadores y bordes decorativos (nunca texto) |
| `gad-primary-hover` | #1E40AF | Hover del primario sobre claro |
| `gad-primary-tint` | #EFF6FF | Hover del secundario sobre claro |
| `gad-ok-on-dark` | #34D399 | Estado verificado sobre oscuro |
| `gad-ok` | #047857 | Estado verificado sobre claro |
| `gad-warn-on-dark` | #FBBF24 | Atención sobre oscuro |
| `gad-warn` | #B45309 | Atención / síntoma sobre claro |
| `gad-crit-on-dark` | #F87171 | Crítico sobre oscuro |
| `gad-crit` | #B91C1C | Crítico y errores de formulario sobre claro |

**Contrastes verificados (texto normal: mínimo 4,5:1; componentes UI: mínimo 3:1):**

| Primer plano / fondo | Ratio | Uso permitido |
|---|---|---|
| #FFFFFF / #0B1220 | 18,71 | Titulares sobre oscuro |
| #E6EDF7 / #0B1220 | 15,88 | Texto sobre oscuro |
| #E6EDF7 / #111A2E | 14,72 | Texto dentro del terminal y de las tarjetas oscuras |
| #A7B3C7 / #0B1220 | 8,84 | Secundario sobre oscuro, primera frase del H1 |
| #A7B3C7 / #111A2E | 8,19 | Etiquetas del terminal |
| #34D399 / #0B1220 | 9,74 | Checks y estado "ok" |
| #34D399 / #111A2E | 9,02 | Checks dentro del terminal |
| #FBBF24 / #0B1220 | 11,21 | Atención sobre oscuro |
| #F87171 / #0B1220 | 6,77 | Crítico sobre oscuro |
| #60A5FA / #0B1220 | 7,36 | Enlaces sobre oscuro y anillo de foco sobre oscuro |
| #0B1220 / #60A5FA | 7,36 | Texto del botón primario invertido |
| #0F172A / #FFFFFF | 17,85 | Texto principal |
| #0F172A / #F7F9FC | 16,93 | Texto principal en secciones alternas |
| #475569 / #FFFFFF | 7,58 | Texto secundario |
| #475569 / #F7F9FC | 7,18 | Texto secundario en secciones alternas |
| #FFFFFF / #1D4ED8 | 6,70 | Texto del botón primario |
| #1D4ED8 / #F7F9FC | 6,35 | Enlaces y anillo de foco sobre claro |
| #FFFFFF / #1E40AF | 8,72 | Hover del primario |
| #047857 / #FFFFFF | 5,48 | Estado "ok" sobre claro |
| #047857 / #F7F9FC | 5,20 | Estado "ok" en secciones alternas |
| #B45309 / #FFFFFF | 5,02 | Síntomas y atención sobre blanco |
| #B45309 / #F7F9FC | 4,76 | Atención en secciones alternas (texto ≥ 16 px) |
| #B91C1C / #FFFFFF | 6,47 | Errores de formulario |
| #64748B / #FFFFFF | 4,76 | Bordes de input (≥ 3:1) y metadatos pequeños solo sobre blanco |
| #64748B / #F7F9FC | 4,51 | Al límite: **no usar para texto** sobre #F7F9FC |

Prohibido:
- Texto en #24314D o #D5DCE6 (son solo decorativos).
- Verde o ámbar en botones.
- #1D4ED8 sobre #0B1220. Da 2,79:1, así que sobre oscuro siempre se usa #60A5FA.

### 2.2 Tipografía (Google Fonts, globales de Elementor)

- **Inter** (400, 600 y 700): titulares, texto y botones. Sobria, muy legible en pantalla, con buen soporte del español.
- **JetBrains Mono** (500): eyebrows, etiquetas, numeración, terminal y metadatos.
- Máximo **4 archivos de fuente**. Carga local (Elementor > Ajustes > Rendimiento/Avanzado: "Cargar Google Fonts localmente") y `font-display: swap`. Fallbacks: `system-ui, -apple-system, "Segoe UI", sans-serif` y `ui-monospace, "Cascadia Mono", monospace`.

Escala tipográfica (globales personalizados de Elementor; valores responsive desktop / móvil ≤ 767 px; tablet = interpolado o el valor desktop × 0,9):

| Global | Familia / peso | Desktop | Móvil | Interlineado | Tracking | Etiqueta HTML |
|---|---|---|---|---|---|---|
| `gad-h1` | Inter 700 | 48 px | 30 px | 1,10 / 1,15 | -0,02 em | h1 (uno por página) |
| `gad-h2` | Inter 700 | 36 px | 26 px | 1,20 | -0,01 em | h2 |
| `gad-h3` | Inter 600 | 22 px | 19 px | 1,30 | 0 | h3 |
| `gad-h4` | Inter 600 | 18 px | 17 px | 1,35 | 0 | h4 o p |
| `gad-lead` | Inter 400 | 20 px | 18 px | 1,50 | 0 | p |
| `gad-body` | Inter 400 | 17 px | 16 px | 1,60 | 0 | p |
| `gad-small` | Inter 400 | 14 px | 14 px | 1,50 | 0 | metadatos, notas legales (nunca párrafos largos) |
| `gad-eyebrow` | JetBrains Mono 500 | 13 px | 13 px | 1,40 | 0,08 em, mayúsculas | p o span |
| `gad-mono` | JetBrains Mono 500 | 15 px | 14 px | 1,70 | 0 | terminal y etiquetas de entregables |
| `gad-button` | Inter 600 | 16 px | 16 px | 1,00 | 0,01 em | botón |

La medida máxima de lectura es de 68 caracteres (unos 680 px) en párrafos. Los textos van alineados a la izquierda y nunca justificados.

### 2.3 Espaciado, rejilla, radios y sombras

- **Escala de espaciado (base 8):** 4 · 8 · 12 · 16 · 24 · 32 · 48 · 64 · 96 px.
- **Padding vertical de sección:** 96 px en desktop, 64 px en tablet y 56 px en móvil. Padding lateral: 24 px en móvil y 32 px en tablet. En desktop el ancho de contenido es de 1200 px en contenedor *boxed*.
- **Separaciones (gap):** 24 px entre tarjetas en desktop y 16 px en móvil. Entre titular y texto, 16 px. Entre bloque de texto y CTA, 32 px.
- **Rejilla:** contenedores flex/grid de Elementor. Columnas: hero 7/5, tarjetas 3 o 4 por fila en desktop, 2 en tablet y 1 en móvil.
- **Radios:** 4 px en inputs, etiquetas y chips; 8 px en botones y tarjetas; 12 px en el panel terminal. No se usan pastillas de 999 px salvo en los chips de estado.
- **Sombras:** ninguna sobre fondo oscuro. Sobre claro, una sola sombra para tarjetas: `0 1px 2px rgba(15,23,42,.06), 0 1px 3px rgba(15,23,42,.10)`. En hover de tarjeta enlazable: `0 4px 12px rgba(15,23,42,.08)`, sin desplazamiento.
- **Bordes:** 1 px en #D5DCE6 para tarjetas claras y 1 px en #24314D para las oscuras. La tarjeta destacada (Auditoría) lleva 2 px en #1D4ED8.

### 2.4 Botones (widget Button de Elementor + clase `gad-btn`)

Todos los botones tienen una altura mínima de 48 px (objetivo táctil ≥ 44 × 44), padding de 14 × 24 px, radio de 8 px y el global `gad-button`. El texto es siempre descriptivo; nunca "Leer más" a secas.

| Tipo | Sobre claro (normal → hover) | Sobre oscuro (normal → hover) | Uso |
|---|---|---|---|
| **Primario** | Fondo #1D4ED8 y texto #FFF → fondo #1E40AF | Fondo #60A5FA y texto #0B1220 → fondo #93C5FD | Una sola acción principal por vista: "Solicitar Auditoría" |
| **Secundario** | Borde 1,5 px #1D4ED8, texto #1D4ED8 y fondo transparente → fondo #EFF6FF | Borde 1,5 px #A7B3C7, texto #E6EDF7 → fondo #111A2E y borde #E6EDF7 | "Ver cómo trabajo", "Agendar una llamada", WhatsApp |
| **Terciario (enlace)** | Texto #1D4ED8 subrayado (offset 4 px) + "→" → grosor del subrayado de 2 px | Texto #60A5FA subrayado → grosor de 2 px | "Ver alcance", "Leer la guía completa", enlaces de tarjetas |

Estados comunes:
- **Foco visible** (`:focus-visible`, CSS acotado): contorno de 2 px en #1D4ED8 con separación de 2 px sobre claro, y en #60A5FA sobre oscuro. Nunca se elimina el outline.
- **Activo:** el mismo color que el hover, sin animación de escala.
- **Transición:** solo de color y fondo, 150 ms, dentro de `prefers-reduced-motion: no-preference`.
- **Enviando** (botón del formulario de Jetpack): el texto pasa a "Enviando…" y el botón se deshabilita con opacidad 0,6 y `aria-disabled`. Lo implementa Jetpack o el CSS acotado.
- WhatsApp nunca es primario ni usa el verde de marca de WhatsApp, porque el verde está reservado para estados verificados.

### 2.5 Iconografía

- Se usa **Font Awesome 5 Free**, incluido en Elementor, con el experimento "Inline Font Icons" para servir SVG en línea en lugar de la fuente completa. No se habilita la subida de SVG ("Unfiltered uploads"), porque contradice el pilar *Segura*.
- Estilo: un solo peso (solid), 24 px dentro de las tarjetas y 16 px en las listas. El icono toma el color del contexto; nunca es multicolor.
- Mapa semántico:
  - Estable: `fa-check-circle` / `fa-server`
  - Segura: `fa-shield-alt` / `fa-lock`
  - Preparada para crecer: `fa-chart-line` / `fa-layer-group`
  - Auditoría: `fa-search`
  - Blindaje: `fa-shield-alt`
  - Despliegue Embebido: `fa-code-branch`
  - Operación Responsable: `fa-tachometer-alt`
  - Síntoma: `fa-exclamation-triangle` (#B45309)
  - Exclusión ("no es para ti"): `fa-minus-circle` (#475569, no rojo)
  - Entregable: `fa-file-alt`
  - Terminal: `fa-terminal`
- Los iconos son decorativos (`aria-hidden`, como hace Elementor por defecto). El significado siempre va también en texto: "ok", "atención" o "crítico" nunca se comunican solo con color o icono.

### 2.6 Implementación de estilos (restricciones vinculantes)

1. Los colores y tipografías se crean primero como **Globales en el Kit de Elementor** (Ajustes del sitio > Colores / Tipografía globales). En `_elementor_data`, cada widget los referencia con `__globals__` (por ejemplo `"__globals__": {"title_color": "globals/colors?id=<id-generado>"}`). Architect recoge los IDs que genere el Kit.
2. **No se modifica "Estilo del tema"** del Kit (tipografía de body, H1–H6, enlaces, botones, campos), porque se propaga a todo el sitio mediante `body.elementor-kit-N` y alteraría el blog (ver sección 6).
3. **CSS acotado:** como Elementor Free no tiene CSS personalizado por widget ni por sitio, va en *Apariencia > Personalizar > CSS adicional*. Ahí **todos los selectores empiezan por `.gad-`**: nada de `body`, `html`, `*`, `h1`, `a` ni selectores de etiqueta sueltos. Las clases se asignan en *Avanzado > Clases CSS* de cada contenedor o widget. Presupuesto: ≤ 6 KB.
4. El widget HTML del timeline de Sobre mí, que tiene `body{...}`, **se elimina** y se reconstruye con contenedores nativos.
5. Contenedores flex/grid: el inventario indica estructura legacy (sección/columna). Architect debe confirmar que el experimento *Flexbox Container* está activo. Si no lo está, todo se puede traducir a sección/columna/sección interna, aunque se pierde la rejilla grid.

CSS acotado de referencia (es la base del componente terminal, el foco y el movimiento; frontend-dev lo ajusta):

```css
/* GeboArt.Dev FDE · todos los selectores bajo .gad-* · sin body/html/* */
.gad-terminal{background:#111A2E;border:1px solid #24314D;border-radius:12px}
.gad-terminal, .gad-terminal .elementor-icon-list-text{font-family:"JetBrains Mono",ui-monospace,monospace}
.gad-btn .elementor-button:focus-visible,.gad-link a:focus-visible{outline:2px solid #1D4ED8;outline-offset:2px}
.gad-on-dark .elementor-button:focus-visible,.gad-on-dark a:focus-visible{outline-color:#60A5FA}
.gad-link a{text-decoration:underline;text-underline-offset:4px}
.gad-grid-bg{background-image:linear-gradient(rgba(167,179,199,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(167,179,199,.05) 1px,transparent 1px);background-size:32px 32px}
@media (prefers-reduced-motion:no-preference){
  .gad-btn .elementor-button{transition:background-color .15s,color .15s,border-color .15s}
  .gad-terminal .elementor-icon-list-item{animation:gad-line .3s ease-out both}
  .gad-terminal .elementor-icon-list-item:nth-child(2){animation-delay:.12s}
  .gad-terminal .elementor-icon-list-item:nth-child(3){animation-delay:.24s}
  .gad-terminal .elementor-icon-list-item:nth-child(4){animation-delay:.36s}
}
@keyframes gad-line{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}
```

**Prohibido:** las "Animaciones de entrada" y los "Efectos de movimiento" de Elementor y los efectos de EA y ElementsKit. Cargan JS y retrasan el pintado.

---

## 3. Wireframes de la portada (mobile-first, 10 secciones)

Ritmo de fondos: **1 oscuro · 2 #F7F9FC · 3 blanco · 4 oscuro · 5 #F7F9FC · 6 blanco · 7 #F7F9FC · 8 blanco · 9 #F7F9FC · 10 oscuro**. Las tres bandas oscuras (hero, pilares y CTA) son los momentos de "producción". Cada sección es un contenedor raíz con ID de ancla (`#inicio`, `#problema`, `#fde`, `#pilares`, `#servicios`, `#proceso`, `#casos`, `#para-quien`, `#faq`, `#contacto`). Así se conservan las anclas que ya usa el menú actual (`/#servicios`, `/#inicio`).

**Zonas seguras mobile-first (traducción web de las Safe Zones):**
- Los 56 px superiores son del header.
- El área inferior derecha de 96 × 96 px queda reservada a la burbuja de Chatway, así que ningún CTA, enlace ni elemento fijo se coloca ahí.
- No hay barras fijas inferiores.
- En 360 × 640 el CTA primario del hero debe quedar **dentro del primer viewport**. Cálculo: header 56 + padding 40 + eyebrow 36 + H1 a 30 px en 6 líneas (unos 210) + 16 + subtítulo (unos 84) + 24 + botón 48 ≈ 514 px.

### Sección 1: Hero "Status Board" (`#inicio`, oscuro + `gad-grid-bg`)
- **Layout:**
  - Móvil, una columna en este orden: eyebrow → H1 → subtítulo → CTA primario (ancho 100 %) → microcopy → CTA secundario (100 %) → microprueba → panel terminal.
  - Desktop, contenedor 7/5: el texto a la izquierda y el panel terminal a la derecha, centrado verticalmente.
  - Altura según el contenido (no `100vh`), con padding de 96/56 px.
- **Jerarquía:**
  - Eyebrow `gad-eyebrow` en #A7B3C7, con un punto verde (icono `fa-circle` de 8 px en #34D399).
  - **H1 a dos tonos**: la primera frase ("Cualquiera puede generar código con IA.") en #A7B3C7 y la segunda ("Pocos pueden convertirlo…") en #FFFFFF. El contraste de tono escenifica la tensión de la Big Idea. Se resuelve con un `<span>` en el Heading.
  - Subtítulo `gad-lead` en #E6EDF7.
  - La línea UVP de apoyo va en `gad-body` #A7B3C7, debajo del subtítulo, solo en desktop. En móvil se mueve tras los CTA para no empujar el botón fuera del viewport.
- **Panel terminal** (contenedor `gad-terminal`):
  - Barra superior con el texto mono "production · verify" en #A7B3C7 y el chip "Ejemplo ilustrativo" (`gad-small`, borde #24314D).
  - Línea de comando `$ verify --env=production` en #E6EDF7.
  - Icon List con check #34D399 y estas líneas: `tests ........ passed`, `security ..... 0 critical`, `deploy ....... ok`, `rollback ..... ready`.
  - Pie con tres chips: "● estable · ● segura · ● escalable". Son enlaces terciarios a `#pilares`.
  - En móvil se ocultan las líneas 4 y el comando (visibilidad responsive) para mostrar 3 líneas y los chips.
- **Widgets:** Container (x3), Heading (eyebrow como `p`, H1 como `h1`), Text Editor, Button ×2 (`gad-btn gad-on-dark`), Icon List (microprueba y terminal), Text Editor (microcopy).
- **CTA:**
  - Primario invertido "Solicitar Auditoría" → `/contratar/`.
  - Secundario oscuro "Ver cómo trabajo" → `#proceso`.
  - En desktop van en línea con un gap de 16 px; en móvil se apilan.
  - Estados: normal, hover, foco visible en #60A5FA y activo (ver 2.4).
- **Movimiento:** solo aparecen escalonadas las líneas del terminal (≤ 0,7 s en total) con `no-preference`. El H1 nunca se anima, porque es el LCP. No hay cursor parpadeante.
- **A/B:** la variante B del copy (frase 2 como H1) usa la misma composición. Solo cambia qué frase es H1 y cuál subtítulo; el tratamiento a dos tonos se aplica al H1 vigente.

### Sección 2: Problema "El prototipo funcionó. ¿Y ahora?" (`#problema`, #F7F9FC)
- **Layout:**
  - Cabecera centrada a la izquierda (H2 + subtítulo + párrafo de herramientas).
  - Rejilla de 5 síntomas: 1 columna en móvil, 2 en tablet, y en desktop 3 + 2 (grid de 6 columnas, con las tarjetas 4 y 5 centradas) o lista de 2 columnas.
  - Debajo va el callout del dato y una línea de cierre.
- **Síntoma:** Icon Box horizontal con `fa-exclamation-triangle` en #B45309, el título en negrita (`gad-h4`) y el texto `gad-body` #475569. Tarjeta blanca de radio 8, borde #D5DCE6 y sin sombra: es estado de "atención", no de oferta.
- **Callout del dato:** contenedor con borde izquierdo de 4 px en #B45309, fondo blanco y Text Editor con enlace a la fuente (terciario). Mientras exista `[PENDIENTE DUEÑO]` sobre la cita, **el callout no se publica**.
- **Cierre:** `gad-lead` en #0F172A. La frase "Yo me ocupo de esa parte." va en peso 600.
- **Widgets:** Heading, Text Editor, Icon Box ×5, Container.
- **CTA:** ninguno primario, para no saturar. Como mucho, un terciario "Empieza por la Auditoría →" a `#servicios`.
- **Móvil:** las tarjetas se apilan con gap de 12 px y el icono queda alineado arriba.

### Sección 3: Qué es un FDE (`#fde`, blanco)
- **Layout:**
  - En desktop, 2 columnas 6/6: a la izquierda H2, definición (`gad-lead`) y el "En español lo llamo **ingeniero responsable de producción**" en negrita; a la derecha, la rejilla 2 × 2 de los 4 rasgos.
  - En móvil todo se apila.
  - Debajo, a ancho completo, el **bloque de contraste**.
- **Rasgos:** Icon Box con icono #1D4ED8 de 24 px, título `gad-h4` y texto `gad-body`.
- **Bloque de contraste** ("Un freelance entrega código…"): contenedor de 4 filas en mono.
  - Las tres primeras ("freelance → código", "agencia → proyecto", "consultor → recomendación") van en `gad-mono` #475569.
  - La cuarta, "**Yo → me quedo hasta que funciona**", va en `gad-h3` #0F172A con borde izquierdo de 4 px en #1D4ED8 y un check #047857.
  - Es la única "tabla" de la portada; la comparativa completa va en la página FDE.
- **Nota de honestidad:** `gad-small` #475569 bajo el bloque.
- **Widgets:** Heading, Text Editor, Icon Box ×4, Icon List o Container + Heading para el contraste, Button terciario "Leer la guía completa" → `/forward-deployed-engineer/`.
- **Móvil:** rasgos en 1 columna. Las filas de contraste se mantienen en una línea cada una (texto corto), con salto si hace falta.

### Sección 4: Tres pilares (`#pilares`, oscuro)
- **Layout:** H2 + subtítulo arriba. En desktop, 3 tarjetas `gad-card-dark` (#111A2E, borde #24314D, radio 8) en 3 columnas; en tablet y móvil, una columna. Al final, la línea de cierre.
- **Tarjeta (de arriba abajo):**
  1. Chip de estado mono "● ESTABLE" en #34D399.
  2. Icono 24 px #60A5FA.
  3. Promesa como `gad-h3` #FFFFFF.
  4. Etiqueta mono "QUÉ HAGO" #A7B3C7 + texto #E6EDF7.
  5. Etiqueta mono "CÓMO LO COMPRUEBAS" + Icon List con check #34D399 solo para las evidencias **ya verificables**. Las evidencias pendientes no se muestran: nunca se publican marcadores `[PENDIENTE DUEÑO]` ni el texto "en preparación".
- Los tres pilares comparten el verde, sin un color por pilar: se distinguen por icono y título, no se convierte el sitio en un arcoíris.
- **IDs de ancla:** `#estable`, `#segura`, `#crecer`, que son el destino de los chips del hero.
- **Widgets:** Container, Heading, Text Editor, Icon List.
- **CTA:** ninguno. Es una sección de evidencia.
- **Móvil:** tarjetas apiladas con gap de 16 px y padding interno de 24 px.

### Sección 5: Servicios FDE (`#servicios`, #F7F9FC)
- **Layout:**
  - H2 + subtítulo.
  - **Pipeline de 4 tarjetas**: 4 columnas en ≥ 1200 px, 2 × 2 en tablet y 1 columna en móvil, en orden 1 → 4.
  - Línea "No sé por dónde empezar" y terciario "Ver todos los servicios".
  - Después, el bloque de servicios complementarios (ver sección 5 de este documento).
- **Tarjeta FDE** (blanca, sombra de tarjeta, radio 8, borde superior de 3 px en #D5DCE6):
  1. Etiqueta mono "01 · ENTRADA", "02 · PROYECTO", "03 · PROYECTO" o "04 · CONTINUIDAD" en #475569.
  2. Icono 24 px #1D4ED8.
  3. Nombre como `gad-h3`.
  4. Resultado en una línea (`gad-body` #0F172A).
  5. Etiqueta mono "ENTREGABLE" + texto `gad-body` #475569.
  6. Separador #D5DCE6.
  7. Línea de precio en `gad-small` peso 600 #0F172A ("Precio fijo tras diagnóstico" o "A consultar").
  8. Botón.
- **Tarjeta 1 (Auditoría) destacada:** borde de 2 px en #1D4ED8, chip "Empieza aquí" (fondo #EFF6FF, texto #1D4ED8, radio 4) y **botón primario** "Solicitar Auditoría". Las tarjetas 2 a 4 llevan un botón **secundario** con su texto del copy ("Pedir Blindaje", etc.) y apuntan a la landing correspondiente, o a `/contratar/` hasta que esta exista.
- **Botones alineados abajo:** contenedor flex en columna y `margin-top:auto` mediante la clase `gad-card`, para que los CTA queden alineados entre tarjetas.
- **Widgets:** Container (grid), Heading, Text Editor, Icon, Divider, Button.
- **Móvil:** las tarjetas se apilan sin conector. La numeración mono ya transmite la secuencia.

### Sección 6: Proceso en 5 pasos (`#proceso`, blanco)
- **Layout:**
  - **Móvil:** timeline vertical. Cada paso es un contenedor con borde izquierdo de 2 px en #D5DCE6 y un número mono "01" en un círculo de 32 px (borde #1D4ED8, texto #1D4ED8) a la izquierda; a la derecha, el título `gad-h4` y el texto.
  - **Desktop:** stepper horizontal de 5 columnas, con el número arriba y un conector de borde superior de 2 px en #D5DCE6.
- **El paso 4 (Verificación)** sustituye su número por un check #047857: es el momento "en verde" de la Big Idea.
- Subtítulo destacado ("Quien diagnostica es quien ejecuta…") en `gad-lead`.
- **Widgets:** Container, Heading, Text Editor, Icon (para el check).
- **CTA:** secundario "Ver cómo trabajo" → `/como-trabajo/`. Si la página no existe, no se muestra, porque el usuario ya está en la sección.

### Sección 7: Casos y prueba (`#casos`, #F7F9FC)
- **Regla de publicación (bloqueante):** sin un caso autorizado con datos reales, **no se muestran tarjetas de caso vacías ni de ejemplo**. Solo se publican las partes que tengan contenido real. Hoy eso es la trayectoria verificable y, cuando haya autorización, las colaboraciones.
- **Layout con casos:** 3 tarjetas blancas (1 columna en móvil, 3 en desktop). Cada una lleva:
  - Chip de pilar mono ("PILAR · SEGURA").
  - Nombre y giro (`gad-h3`).
  - Tres filas con etiqueta mono: PROBLEMA, INTERVENCIÓN y RESULTADO. Si el resultado tiene cifra real autorizada, va en `gad-h3` #047857.
- **Colaboraciones:** si se usan logos, rejilla de logos en escala de grises (SVG o PNG ≤ 10 KB, alto de 32 px, con `alt` = nombre); si no, nombres en texto mono #475569. Rejilla de 2 columnas en móvil y 4 en desktop. **Sin carrusel.**
- **Testimonios:** widget Testimonial de Elementor Free, hasta 2 en columnas, con texto `gad-lead` en regular (sin cursiva), nombre y cargo. Sin foto si no está autorizada.
- **Trayectoria:** una línea `gad-lead` + terciario "Ver proyectos" → `/portafolio/`.
- **Widgets:** Container, Heading, Text Editor, Image (logos), Testimonial, Button.

### Sección 8: ¿Es para ti? (`#para-quien`, blanco)
- **Layout:** H2 y después 2 columnas en desktop (1 en móvil):
  - **"Es para ti si"**: tarjeta blanca con borde #D5DCE6 e Icon List con check #047857.
  - **"No es para ti si"**: tarjeta #F7F9FC sin borde, con Icon List `fa-minus-circle` #475569 y texto #475569.
  - La exclusión es neutra, no roja: filtra sin agredir.
- **Bloque agencias:** debajo, una franja con borde de 1 px #D5DCE6, icono `fa-handshake` y Text Editor + terciario "Ver oferta para agencias" (a `/contratar/` hasta que exista `/para-agencias/`).
- **Widgets:** Container, Heading, Icon List ×2, Text Editor, Button.
- **Móvil:** primero "Es para ti" y después "No es para ti".

### Sección 9: Preguntas frecuentes (`#faq`, #F7F9FC)
- **Layout:** una columna de máximo 800 px. H2 a la izquierda y el acordeón debajo.
- **Widget:** **Acordeón anidado de Elementor (Free, `<details>`/`<summary>` nativos)**. Cumple HV-FE-001: teclado y lectores de pantalla nativos, sin JS de terceros. No se usan el acordeón de EA ni el de ElementsKit.
  - Título de cada ítem: `gad-h4` #0F172A con etiqueta `h3`.
  - Icono `+` / `−` en #1D4ED8 a la derecha.
  - Separador de 1 px #D5DCE6.
  - Respuesta `gad-body` #475569 con padding de 16 px.
  - Todos los ítems empiezan cerrados.
- **Estados:** hover con el título subrayado; foco visible de 2 px en #1D4ED8 sobre el `summary`; el ítem abierto muestra el icono `−` y el título en #1D4ED8.
- Las respuestas con `[PENDIENTE DUEÑO]` no se publican hasta resolverse. La pregunta 2 (responsabilidad) requiere revisión legal antes.
- **Móvil:** el área táctil del summary tiene al menos 48 px de alto.

### Sección 10: CTA final (`#contacto`, oscuro)
- **Layout:**
  - Desktop, 7/5: a la izquierda H2 (`gad-h2` #FFF), texto `gad-lead` #E6EDF7 y una Icon List "Qué recibes" con 3 checks #34D399 (informe con semáforos, plan 30/60/90 días y sesión de lectura, tomados de la estrategia); a la derecha, una tarjeta #111A2E con los CTA apilados.
  - Móvil: una columna.
- **CTA:**
  - Primario invertido "Solicitar Auditoría" → `/contratar/` (100 % del ancho de la tarjeta).
  - Microcopy `gad-small` #A7B3C7.
  - Secundario oscuro "Escribirme por WhatsApp".
  - Terciario "Agendar una llamada" (Google Calendar).
  - La línea de cupos solo se publica si el dueño confirma un número real.
- **Franja de agencias:** debajo, separada por un borde superior de 1 px #24314D, una línea `gad-body` #E6EDF7 + terciario #60A5FA "Ver oferta para agencias".
- **Formulario:** la portada no lleva formulario, porque el formulario único vive en `/contratar/`: una sola fuente de eventos para el data-analyst y menos peso en la portada. Si el dueño lo quiere aquí, se reutiliza el mismo shortcode de Jetpack (ver 4.4).
- **Widgets:** Container, Heading, Text Editor, Icon List, Button ×3.

### Header y footer globales (HFE, toda la web, incluido el blog)
- **Header** (#0B1220, 64 px desktop / 56 px móvil, `position: sticky` mediante la clase `gad-header`, sin cambio de altura al hacer scroll para evitar CLS):
  - Logo o wordmark a la izquierda.
  - Menú: FDE, Servicios, Casos, Cómo trabajo, Sobre mí, Blog. Texto #E6EDF7 y activo #60A5FA con subrayado.
  - `[gtranslate]` compacto.
  - Botón primario invertido "Solicitar Auditoría".
  - En móvil: logo, el botón compacto "Auditoría" y el menú hamburguesa del widget Navigation Menu de HFE (con `aria-expanded` y foco atrapado; QA lo verifica). El menú se despliega a pantalla completa con ítems de 48 px.
- **Footer** (#0B1220):
  - Opcional: una **banda CTA** arriba (ver sección 6 de este documento).
  - 4 columnas en desktop; en móvil, columnas apiladas (sin acordeón): (1) marca + eslogan; (2) Servicios FDE; (3) Complementarios: SEO, SEM, WEBSAFE; (4) Contacto + legales (801, 820 y 1129).
  - Barra inferior en mono `gad-small` #A7B3C7: "© 2026 GeboArt.Dev · estable · segura · escalable".

---

## 4. Plantillas tipo

### 4.1 Landing de servicio FDE (auditoria-produccion, blindaje-seguridad, despliegue-embebido, operacion)
1. **Hero claro compacto** (#F7F9FC):
   - Migas con el shortcode `[wpseo_breadcrumb]` de Yoast (ya activo) en un widget Shortcode, `gad-small`.
   - Eyebrow mono "SERVICIO 01 · ENTRADA".
   - H1 = resultado.
   - Lead.
   - CTA primario + secundario.
   - A la derecha (desktop) o debajo (móvil), una **Ficha técnica**: tarjeta blanca con filas de etiqueta mono y valor (PARA QUIÉN, DURACIÓN, ENTREGABLES, PRECIO).
2. **El problema que resuelve:** 3 Icon Box de síntoma en ámbar (reutiliza la sección 2).
3. **Qué incluye:** Icon List con check #047857, en 2 columnas en desktop.
4. **Entregables:** tarjetas con nombre de archivo en mono como metáfora (`informe-auditoria.pdf`, `plan-30-60-90.md`) + descripción. Recurso exclusivo de las landings FDE.
5. **Proceso específico:** stepper de 3 a 5 pasos (reutiliza la sección 6).
6. **Qué NO incluye / límites:** tarjeta #F7F9FC con `fa-minus-circle` #475569. Refuerza la responsabilidad acotada.
7. **Pilar relacionado:** banda oscura corta con el chip verde del pilar y un terciario a `/#pilares`.
8. **FAQ** (acordeón anidado).
9. **Siguiente paso del embudo:** tarjeta "Después de la Auditoría → Blindaje", con terciario.
10. **CTA final** (reutiliza la sección 10).

Recomendación de construcción: guardar cada bloque como plantilla de Elementor (*Mis plantillas > Sección/Contenedor*) para reutilizarlo de forma coherente. Esto lo decide architect, porque la REST de `elementor_library` devuelve 401.

### 4.2 Página `/forward-deployed-engineer/` (página pilar editorial)
- **Hero claro** con H1, lead y un **índice de la página** (Icon List de enlaces a anclas, sin TOC con JS).
- Cuerpo en una columna de máximo 720 px, `gad-body` de 17 px e interlineado de 1,6. Los H2 llevan un eyebrow mono numerado ("01 · ORIGEN").
- **"De dónde viene":** texto con citas. Las fuentes van como enlaces terciarios y en una lista final "Fuentes" en `gad-small`.
- **"FDE frente a otros modelos":** **EA Data Table** (Essential Addons Lite, ya instalado) para tener un `<table>` semántico con `<caption>`. La fila "FDE GeboArt Dev" se resalta con fondo #EFF6FF y borde izquierdo #1D4ED8. En móvil, la tabla va dentro de un contenedor `gad-table-scroll` (`overflow-x: auto`, primera columna fija con `position: sticky`) con la indicación "Desliza →" en `gad-small`. Alternativa: tarjetas por modelo si QA detecta problemas de lectura.
- **"Los tres pilares":** banda oscura (reutiliza la sección 4).
- **"Qué significa asumir la responsabilidad":** callout con borde #1D4ED8 y texto legal revisado.
- FAQ + CTA final.

### 4.3 Sobre mí (420)
- **Hero:** en desktop, 2 columnas 5/7: **foto profesional real** (WebP, 4:5, 480 × 600, ≤ 60 KB, `alt` descriptivo, sin lazy load por estar en el primer viewport) y, a la derecha, H1, subtítulo y CTA. En móvil la foto va arriba con un ancho máximo de 280 px.
- **Bio:** 1 columna de máximo 680 px. La frase de marca personal va destacada en un callout mono.
- **"Lo que hago":** Icon List con los iconos de pilar.
- **Herramientas:** **rejilla de chips** agrupada por pilar (Estable: CI/CD, Docker, SonarQube; Segura: Sophos, Cloudflare, OpenVAS; Crecer: AWS, Linux, Windows Server; Operación: Jira Service Manager, Power Automate, PBX…). Cada chip mide 4 px de radio, tiene borde #D5DCE6 y texto `gad-small` #0F172A. **Se eliminan las barras de porcentaje.**
- **Trayectoria:** timeline vertical nativo (el mismo componente que el proceso en móvil), con el año en mono #1D4ED8, el cargo en `gad-h4` y la organización en #475569. Reemplaza al widget HTML con `body{}`.
- **Certificaciones:** solo las verificables, como lista con un enlace a la verificación si existe.
- **"Cómo trabajo":** cita `gad-lead`.
- CTA final.

### 4.4 Contratar (254)
- **Hero corto** (#F7F9FC): H1, lead, intro y **"Qué pasa después"** como stepper de 3 pasos horizontal en desktop y vertical en móvil.
- **Desktop 8/4:** a la izquierda el formulario en una tarjeta blanca; a la derecha, "Otras vías" (secundario Agendar, secundario WhatsApp y datos de contacto) y la nota de confidencialidad con `fa-lock`.
- **Formulario:** **Jetpack Forms** (Jetpack ya está activo) incrustado mediante el widget Shortcode de Elementor con el shortcode `[contact-form]`. No es una dependencia nueva. Architect valida que admite los tipos de campo (texto, email, url, select, radio, checkbox múltiple, textarea y consentimiento) y el evento de conversión para GA4.
  - Los 16 campos del copy se agrupan en **3 `fieldset` con `legend`** visibles en una sola página, sin pasos con JS: 1) Tú (1–5), 2) Tu plataforma (6–9), 3) Prioridad y contacto (10–16).
  - Etiquetas siempre visibles sobre el campo (nunca solo un placeholder). Los obligatorios se marcan con "(obligatorio)" en texto, no solo con un asterisco.
  - Inputs de 48 px de alto, borde de 1 px #64748B, radio 4 y foco de 2 px #1D4ED8.
  - El error va en #B91C1C con el icono `fa-exclamation-circle` y el texto del copy debajo del campo, enlazado con `aria-describedby`.
  - El éxito va en un callout con borde #047857 y check.
  - El botón de envío es primario y ocupa el 100 % en móvil.
  - Estilado mediante la clase `gad-form` en el CSS acotado.
- FAQ corta + legales.

---

## 5. Diferenciación visual de los servicios secundarios (SEO, SEM, WEBSAFE)

La decisión del dueño fija que los FDE protagonizan y que SEO, SEM y WEBSAFE quedan como secundarios. Su menor peso visual es deliberado y coherente:

| Atributo | Paquetes FDE | Complementarios SEO · SEM · WEBSAFE |
|---|---|---|
| Ubicación | Sección 5 de la portada (protagonista), hub `/servicios/` arriba, landings propias | Bloque al final de la sección 5 de la portada y sección `/servicios/#complementarios` (ancla). Nunca en el hero ni en los pilares |
| Contenedor | Tarjeta blanca con sombra, radio 8 y borde superior; la Auditoría destacada en azul | **Tarjeta plana**: fondo #F7F9FC sobre una sección blanca (o blanca sobre #F7F9FC), borde de 1 px #D5DCE6, **sin sombra** |
| Encabezado | `gad-h3` + numeración mono 01–04 (secuencia de embudo) | `gad-h4`, **sin numeración** (no forman parte del embudo FDE) |
| Etiqueta | Chip de etapa ("01 · ENTRADA") | Chip neutro "COMPLEMENTARIO" en #475569 con borde #D5DCE6 |
| Iconos | #1D4ED8 de 24 px | #475569 de 20 px: `fa-search-plus` SEO, `fa-bullhorn` SEM, `fa-server` WEBSAFE |
| Precio | "Precio fijo tras diagnóstico" / "A consultar" | **Precio público visible**: "US$700/mes", "US$600/mes (incluye US$150 de pauta)", "US$650/mes", en `gad-h4` #0F172A |
| CTA | Primario (Auditoría) o secundario | **Terciario** "Cotizar SEO →" (WhatsApp con mensaje prellenado que **debe coincidir con el precio visible**) |
| Densidad | Tarjeta alta con resultado, entregable y precio | Fila compacta: nombre, una línea de "qué incluye", precio y enlace. En desktop, 3 columnas; en móvil, lista |
| Color de estado | Se permite el verde en los pilares y en el proceso relacionados | **Sin verde de estado** (el verde es territorio de "responsabilidad de producción") |

- En la portada, el bloque lleva el titular del copy en `gad-h3` (no H2), separado de las tarjetas FDE por 48 px y un divisor #D5DCE6.
- En `/servicios/` va en su propia sección con H2 "Servicios complementarios".
- Se retira la mención "ISO 27001" de WEBSAFE (copy y estrategia).
- [Probable] Si WEBSAFE se reformula más adelante como el nivel de entrada de *Operación Responsable*, se podrá enlazar con un terciario "¿Necesitas más cobertura? Operación Responsable →". Lo decide el dueño.

---

## 6. Convivencia con el blog autopublicado (sin tocar contenido)

La decisión del dueño, que es vinculante, es que WP Automatic sigue activo, sin noindex ni borrados, y que el rediseño no afecta al blog. Por eso **solo cambian el header y el footer**:

1. **Header y footer de HFE** con la regla de visualización "Todo el sitio". Las 2712 entradas, los archivos de categoría y la página Blog (5730) reciben la marca nueva sin editar ni una entrada.
2. **No se toca el "Estilo del tema" del Kit de Elementor** (tipografía y colores de body, H1–H6, enlaces, botones), porque cascada a las entradas renderizadas por Hello Elementor mediante `body.elementor-kit-N`. Los globales nuevos se aplican **solo por referencia en los widgets** de las páginas rediseñadas.
3. **No se toca la página 5730** ni las plantillas de entrada (`single.php` de Hello). Tampoco se modifica nada del Personalizador de Hello, salvo "CSS adicional" con selectores `.gad-*`, que no existen en las entradas.
4. **Puente de conversión opcional (solo footer):** una banda CTA en la parte superior del footer de HFE (#111A2E): una línea `gad-h4` #FFF ("¿Tu app hecha con IA está lista para producción?"; el texto final lo pone el copywriter) + botón primario invertido "Solicitar Auditoría". Así el tráfico del blog llega a la oferta sin tocar las entradas. Requiere la aprobación del dueño.
5. **Menú:** la etiqueta "Blog" se mantiene. [Probable] Más adelante podrá convivir con `/recursos/` (contenido propio con la plantilla 4.2) para separar visualmente lo que escribe el dueño de lo autopublicado.
6. **Verificación de QA en el blog:** 5 entradas por categoría (Trucos, InfoTech, CryptoTech), el archivo y el buscador. Hay que comprobar que el header fijo no tapa anclas ni imágenes destacadas, que el CLS es < 0,1 y que el menú móvil funciona. Las fuentes nuevas solo se cargan por el header y el footer (Inter 600 y JetBrains Mono 500); el texto de las entradas mantiene su fuente actual.

---

## 7. Checklist de accesibilidad y rendimiento (criterios de aceptación)

### 7.1 Accesibilidad (WCAG 2.1 AA)
- [ ] Contraste de texto ≥ 4,5:1 (≥ 3:1 en texto de 24 px o 18,66 px en negrita) y de componentes UI ≥ 3:1, según la tabla 2.1. No hay texto en #24314D, #D5DCE6 ni #64748B sobre #F7F9FC.
- [ ] Un solo `h1` por página y jerarquía sin saltos (Heading de Elementor con la etiqueta correcta; los eyebrows van en `p`, no en `h6`).
- [ ] Enlace "Saltar al contenido" de Hello Elementor operativo y visible al recibir el foco.
- [ ] Foco visible en todos los interactivos (2.4) y orden de tabulación lógico. El menú móvil de HFE tiene `aria-expanded`, se cierra con Esc y devuelve el foco.
- [ ] Objetivos táctiles ≥ 44 × 44 px y botones de 48 px de alto. Separación ≥ 8 px entre enlaces de listas.
- [ ] El estado nunca se transmite solo con color: el verde, el ámbar y el rojo siempre llevan texto ("ok", "atención", "crítico").
- [ ] Iconos decorativos con `aria-hidden`. Los logos y la foto tienen `alt` real; las imágenes decorativas, `alt=""`.
- [ ] Textos de enlace descriptivos (nada de "Leer más" o "Click aquí" sin contexto).
- [ ] Formulario: `label` visible, `fieldset`/`legend`, errores con `aria-describedby` y texto, campos obligatorios marcados en texto y `autocomplete` (name, email, tel, organization).
- [ ] FAQ con `<details>`/`<summary>` nativos (acordeón anidado de Elementor).
- [ ] Reflow a 320 px sin scroll horizontal (salvo la tabla de la página FDE, que va dentro de su contenedor con scroll) y zoom al 200 % sin pérdida de contenido.
- [ ] Sin carruseles, sin autoplay y sin parpadeos.
- [ ] `lang="es"` y GTranslate sin romper el orden del foco.
- [ ] Pojo Accessibility se mantiene, pero **no sustituye** el cumplimiento nativo.

### 7.2 Rendimiento y Core Web Vitals (HV-FE-001)
- [ ] **LCP < 2,5 s, INP < 150 ms y CLS < 0,1** en móvil (p75 de CrUX cuando haya datos; en laboratorio, PSI móvil). El LCP es el H1 de texto: **no hay imagen en el hero**.
- [ ] **Fuentes:** solo 2 familias y 4 archivos (Inter 400/600/700, JetBrains Mono 500), WOFF2 subconjunto latino, cargadas en local por Elementor, con `font-display: swap`. Peso total ≤ 120 KB. Sin Google Fonts externos ni otras familias de EA o ElementsKit.
- [ ] **Imágenes:**
  - Formato WebP (atec-webp).
  - Foto de Sobre mí ≤ 60 KB; imágenes de contenido ≤ 80 KB; ninguna > 150 KB.
  - Logos en SVG o PNG ≤ 10 KB.
  - `width`/`height` siempre presentes.
  - `loading="lazy"` solo por debajo del primer viewport.
  - Peso total de la portada ≤ 1 MB transferido.
- [ ] **Movimiento:** toda animación o transición dentro de `@media (prefers-reduced-motion: no-preference)`. Sin "Animaciones de entrada" ni "Efectos de movimiento" de Elementor, EA o ElementsKit; sin parallax ni `scroll-behavior: smooth` fuera de `no-preference`. Duraciones ≤ 300 ms por elemento y ≤ 700 ms por secuencia.
- [ ] **JS:** ninguna dependencia nueva. Primitivas nativas (`<details>`). Sin sliders, sin popups de EA y sin contadores animados.
- [ ] **CSS:** el CSS acotado `.gad-*` ocupa ≤ 6 KB y no contiene selectores globales (`body`, `html`, `*`, etiquetas sueltas). Revisión con búsqueda en el CSS adicional.
- [ ] **Configuración de Elementor que architect debe validar:** experimentos *Optimized DOM Output*, *Improved Asset Loading*, *Improved CSS Loading*, *Inline Font Icons*, *Lazy Load Background Images* y *Flexbox Container*. Desactivar en Essential Addons y en ElementsKit Lite los widgets o módulos no usados.
- [ ] **Terceros:** evaluar con architect la carga diferida de Chatway y del Google tag, que son los principales riesgos de INP. Ninguno se añade.
- [ ] **Después de publicar:** regenerar el CSS de Elementor, purgar la caché (atec/APCu y Jetpack) y GTranslate, y medir PSI en la portada, en una landing y en una entrada del blog. **Las métricas del sitio solo se publican como evidencia del pilar Estable si están en verde** (regla de honestidad).
- [ ] QA ejecuta `npx modern-web-guidance@latest legacy-scan` sobre el CSS y JS propios, según HV-FE-001.

---

## 8. Dudas para el dueño (bloquean o condicionan la implementación)

1. **Logo y marca:** ¿hay un logo vigente (archivo y colores)? ¿La marca pública es "GeboArt.Dev" o el nombre propio? Mientras tanto se propone un wordmark de texto "GeboArt.Dev" en Inter 700 #FFF con ".Dev" en JetBrains Mono #60A5FA.
2. **Elementor Free o Pro:** que architect confirme la versión y si el experimento *Flexbox Container* está activo. El diseño funciona en Free.
3. **Formulario:** ¿se acepta Jetpack Forms (ya instalado) para `/contratar/`? ¿El formulario va solo en `/contratar/` (recomendado) o también en la portada?
4. **Banda CTA en el footer del blog:** ¿se aprueba como puente de conversión sin tocar las entradas?
5. **Foto profesional** para Sobre mí y **autorizaciones** de casos, logos y testimonios. Sin ellas, la sección 7 se publica reducida.
6. **Hero:** ¿se aprueba retirar el C++ y usar el Status Board con la etiqueta "Ejemplo ilustrativo"?
7. **WEBSAFE:** ¿se mantiene como complementario independiente o se presenta como puerta de entrada a Operación Responsable?
8. **Páginas nuevas** (`/como-trabajo/`, `/para-agencias/` y las 4 landings): hasta que existan, los CTA apuntan a anclas o a `/contratar/`. ¿Qué orden de construcción se prefiere?

## 9. Handoff

- **architect:** ADR con la confirmación de Free/Pro, experimentos de Elementor, creación de los Globales del Kit, ubicación del CSS acotado, Jetpack Forms, carga de terceros y estrategia de edición. La portada nueva cambia la estructura, así que conviene crearla como borrador o página nueva en lugar de editar por ID de widget sobre el JSON legacy.
- **frontend-dev:** construir con widgets nativos y `__globals__`, aplicar el CSS de 2.6 y cumplir HV-FE-001.
- **copywriter:** los textos vienen de `Copy - sitio FDE.md`. Falta la frase de la banda CTA del footer (6.4) y la etiqueta del chip "Ejemplo ilustrativo", ya incluida.
- **qa-director / qa-engineer:** checklist de la sección 7 + verificación del blog (6.6).
- **data-analyst:** eventos de clic en "Solicitar Auditoría" (hero, servicios, CTA final, header y footer del blog) con la ubicación como parámetro, para medir el A/B del copy.

No se modificó el sitio.

[[Proyectos/GeboArtDev/GeboArtDev]]
