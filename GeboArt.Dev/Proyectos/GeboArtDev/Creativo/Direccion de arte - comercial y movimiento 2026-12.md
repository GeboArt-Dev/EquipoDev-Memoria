---
tipo: creativo
proyecto: GeboArtDev
estado: propuesta-para-aprobacion
fecha: 2026-12-11
autor: creative-director
etapa_respira: E (Estructura) - dirección de arte, iteración 2
tema: 1.2.x
tags: [GeboArtDev, creativo]
---

# Dirección de arte: comercial y movimiento (2026-12)

Proyecto: [[GeboArtDev]] · Antecede: [[Direccion de arte - rediseno visual tema FDE]] ("Evidencia a la vista", 1.1.0) · Manual vinculante: [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] v1.1.1 · UX: [[UX - rediseno visual tema FDE]] · Copy: [[Copy - sitio FDE v3 condensado]]

La versión 1.1.0 ordenó la información, pero no la vendió. La portada sigue siendo una sucesión de 14 bloques con la misma forma (H2 a la izquierda, línea gris y rejilla de tarjetas oscuras iguales), sin un solo elemento en movimiento y con el activo más comercial del sitio (9 proyectos reales con capturas) reducido a 3 miniaturas, 2 de ellas maquetas ilustrativas. El problema ya no es solo la cantidad de texto. Es que **no hay nada que mirar antes de leer**.

Queja del dueño (2026-12-11): "no se ve comercial, tiene cero animaciones y demasiado texto. Los usuarios se pierden entre tanto texto plano".

---

## 0. Pre-flight de memoria

- `Aprendizajes/Hipotesis-Validadas.md`: solo **HV-FE-001** (validada): primitivas nativas Baseline antes que JS de terceros. No hay hipótesis invalidadas, rechazadas ni fallidas que descarten un eje. Se aplica: movimiento en CSS (scroll-driven animations, View Transitions, `@property`) y JS solo donde no hay alternativa nativa. [Seguro]
- `perfil-marca.md` del proyecto: **no existe** (pendiente desde el 2026-12-08). La identidad sale del Manual de Marca y de MASTER v1.1.1, que se cumple al 100 %. [Seguro]
- `Perfil-Cliente.md`: estado preliminar; `plataformas_acordadas` sin definir; agencias creativas/marketing como hipótesis de segmento. Este trabajo cubre solo el sitio propio. [Seguro]
- Benchmarking y desarmes: no existen en el vault. Las referencias salen de la sección 2 (verificadas con WebSearch el 2026-12-11).
- `scripts/angles-query.mjs`: **no ejecutado** en esta sesión (sin acceso a terminal en este rol). No afecta al entregable, que es dirección visual y de movimiento, no nuevos ejes de mensaje. Si el dueño quiere reabrir ángulos, se ejecuta antes de la siguiente iteración de copy. [Seguro]
- Nivel Schwartz (del copy): 3 general, 2 en Problema, 4 en Servicios y CTA. Sin cambios.

**Restricciones vinculantes que esta propuesta respeta:**
1. Sin métricas, testimonios ni clientes inventados. Proyectos solo del portafolio real: publicados OftalmologiaRD, Andamios Dominicanos, ConstruccionesFF, Gilc.do, Payportinc e Iván De León Sax; en desarrollo CheckIn, Smart Logic Solutions y Kelor (estos siempre con el rótulo "Interfaz ilustrativa del proyecto en desarrollo"). Las únicas cifras animables son las ya aprobadas: 45 % (Veracode 2025, citado), +10 años, US$700/600/650 y "1 hora o menos" (SLA crítico).
2. Sin menciones a agentes de IA.
3. WCAG 2.1 AA: texto ≥ 4,5:1, gráficos ≥ 3:1, 2.2.2 (pausar contenido en movimiento), 2.3.1, 1.4.1; `prefers-reduced-motion` respetado.
4. Sin CDN: nada de GSAP, AOS, Lottie, Framer Motion ni fuentes externas.
5. Manual de marca: sin colores nuevos, un solo CTA naranja por banda, naranja prohibido sobre banda marca, logo sin animación, opacidad ni escalado.

**Discrepancia detectada (para copywriter y dueño):** el copy v3 §2.8 destaca PwnedDRSecurity y lista 11 sitios (KOMFORK RD, TeteCreativa.com, RogalConstruction, Llanesarias, ContactAmerica…). La lista vinculante de este encargo y el `/portafolio/` actual tienen 9 proyectos distintos. Esta dirección usa **solo los 9 del portafolio**. El copy debe alinearse. [Seguro]

---

## 1. Diagnóstico visual con evidencia

Base: `tools/theme/screenshots/portada-{oscuro,claro}-escritorio.png` (1440 × 7470 px), `portada-oscuro-movil.png` (390 × 11 138 px), `servicios-oscuro-escritorio.png` (1440 × 4500 px) y `portafolio-oscuro-escritorio.png` (1440 × 2933 px).

### 1.1 Causas transversales de "no comercial"

| # | Causa | Evidencia en captura | Efecto |
|---|---|---|---|
| C1 | **No hay "plano de producto".** Ninguna imagen domina la primera pantalla. El panel derecho del hero es una caja vacía con 3 líneas de terminal | Portada escritorio, hero: unos 60 % del panel derecho sin contenido. En claro es una caja blanca vacía | El sitio se percibe como borrador o documento. Las webs comerciales muestran el trabajo en la primera pantalla |
| C2 | **El mejor activo está escondido.** El portafolio tiene 9 capturas reales de calidad (Andamios, Iván De León Sax, Payportinc, ConstruccionesFF…) y la portada muestra 3 miniaturas pequeñas, 2 de ellas maquetas de proyectos en desarrollo | Portada, sección Proyectos (y ≈ 4.400 px de profundidad) frente a `/portafolio/` | La prueba visual llega tarde, pequeña y con el rótulo "ilustrativa" |
| C3 | **Un solo molde repetido unas 11 veces:** H2 + lead + rejilla de tarjetas `surface` con borde fino y radio 24 | Problema, FDE, Pilares, Servicios, Presencia digital, Escenarios, Compromisos, Es para ti | Todo pesa igual; el ojo no sabe dónde detenerse |
| C4 | **Cero movimiento.** No hay entrada, hover perceptible, contador, cinta ni transición. La cinta de tecnologías se retiró en v1.1 | Todas las capturas; MASTER §8 v1.1 | Sensación estática de "plantilla" |
| C5 | **Escala tímida.** El H1 ocupa ≈ 40 % del ancho a 1440 px; los botones son pequeños (≈ 36 px de alto); el cuerpo de las tarjetas, 14-16 px | Hero escritorio | Sin impacto de "marca"; la página parece un documento a 80 % de zoom |
| C6 | **Naranja disperso.** Selector de modo activo naranja junto al CTA naranja en la cabecera; 3 precios grandes naranjas; botón naranja de teléfono en el aviso de emergencias | Cabecera, Presencia digital | El aviso de emergencias grita más que "Solicitar Auditoría" |
| C7 | **Texto visible aún alto** y en el mismo nivel visual: eyebrow, H1, subtítulo, apoyo, CTA, microcopy y chip en el hero (7 capas en ≈ 600 px) | Hero | Paradoja: se escribe menos pero se ve igual de denso porque todo es texto pequeño |

### 1.2 Portada, sección por sección

| Sección | Qué se ve | Por qué se lee como "texto plano" | Corrección comercial |
|---|---|---|---|
| Cabecera | Logo, 5 enlaces, selector de 3 modos tipo pill grande y CTA | El selector compite con el CTA (dos naranjas) y ocupa el espacio de un elemento de navegación | Selector compacto de icono (1 botón con menú de 3 opciones) con el estado activo en `selected-bg` neutro; el CTA queda como único naranja |
| Hero | H1 de 5 líneas, 6 líneas de apoyo pequeñas y terminal vacía | Sin imagen protagonista; terminal sin contenido; CTA pequeños | **Composición "plano de producto":** 2-3 marcos de navegador superpuestos con capturas reales (OftalmologiaRD, Andamios, ConstruccionesFF) y la terminal "Ejemplo ilustrativo" flotando encima como capa. H1 a 72-76 px ocupando 7 columnas; quitar el apoyo de lo visible; CTA de 48 px |
| Bajo el hero | Nada (chips de stack integrados en Problema) | Falta la franja de "credibilidad" típica de una web comercial | **Cinta de tecnologías** (marquee con pausa) con logos monocromos + nombre. No son clientes |
| Problema | Fila de chips de herramientas, 5 tarjetas pequeñas con icono y 2-3 líneas, 45 % y statement | Las 5 tarjetas tienen mucho vacío y nada de jerarquía; los chips parecen etiquetas de formulario | Bento asimétrico ya diseñado en 1.1 pero no logrado: celda grande "Se rompe con usuarios reales" con la ilustración D6a animada (línea que sube y se quiebra al entrar), 45 % con contador |
| Cierre (statement) | Celda de marca con frase grande | **Funciona.** Es el único momento con escala y color | Mantener; añadir revelado por líneas al entrar |
| Qué es un FDE | 4 tarjetas de rasgos + la frase de contraste como bloque de texto enorme sin contenedor | La frase gigante sin soporte visual parece un párrafo; el diagrama D1 no existe | Implementar D1 ("hasta dónde llega cada uno") con barras que crecen al entrar; la frase pasa a `statement` dentro del diagrama |
| Pilares | 3 tarjetas idénticas con chips y "Qué hago" plegado | Sin D3 ni sticky; 3 cajas iguales | Sticky split con D3 (3 capas) que se iluminan por scroll; o, si se quiere menos, 3 tarjetas con icono grande animado al hover |
| Servicios | 4 tarjetas iguales; la Auditoría solo se distingue por un chip | El "Empieza aquí" no se ve; no hay escalera D4 | Tarjeta Auditoría grande sobre banda marca, otras 3 compactas en escalera con conector que se dibuja |
| Presencia digital | 3 tarjetas con precio naranja de 64 px y aviso de emergencias con botón naranja | 4 elementos naranja en una banda (incumple MASTER §2.5) | Precios en `text` con "US$" en `text-muted`; teléfono como botón secundario con icono; el naranja vuelve al CTA |
| Proceso | Banda marca con 5 pasos y línea fina | Correcta pero estática y con texto de 14 px | Línea que se dibuja con el scroll y nodos que se encienden en secuencia |
| Proyectos | 3 miniaturas (CheckIn, OftalmologiaRD, SLS) | 2 de 3 son maquetas; tamaño pequeño; sin hover | **Galería de casos protagonista** (ver §3, patrón "tarjeta de caso"): 3 publicados grandes + fila de los 6 restantes; hover que "recorre" la captura |
| Escenarios | 3 tarjetas de texto con rótulo "Ejemplo ilustrativo" | Texto sobre texto | Mover a `/como-trabajo/` o plegar en una sola fila de pestañas visuales (decisión de copy y dueño) |
| Compromisos + "+10 años" | 6 tarjetas con icono y una cifra suelta | La cifra flota sin contexto; 6 tarjetas más de lo mismo | Fila de iconos sin tarjeta + cifra "+10 años" con contador integrada en la banda |
| ¿Es para ti? | 2 cajas con listas | Sin contraste visual | Comparativa con peso distinto (ya diseñada en 1.1, no implementada) |
| FAQ | Acordeón en 2 columnas | Correcto | Animación de apertura con `interpolate-size` / `::details-content` |
| CTA final | Banda marca con titular grande | **Funciona** | Motivo "<>" con trazo que se dibuja una vez |

**Móvil (390 px):** 11 138 px (≈ 13 pantallas). Cumple el techo de 12 000, pero el hero ocupa la primera pantalla solo con texto; la primera imagen aparece hacia la pantalla 8. Corrección: el collage de capturas pasa debajo de los CTA en el primer scroll y la galería de casos sube de posición.

**Servicios y /portafolio/:** `/servicios/` reproduce el patrón de fichas (índice lateral + 4 fichas) y es legible, pero es la página más "contrato" del sitio; la tabla SLA y el aviso naranja dominan la ficha 04. `/portafolio/` es **la página más comercial del sitio** y la prueba de que, con capturas grandes, la marca luce. Es el modelo a llevar a la portada.

### 1.3 Orden de portada recomendado (requiere visto bueno del dueño y del copywriter)

```
1  Hero "plano de producto" (H1 + CTA + collage de capturas reales y terminal)
2  Cinta de tecnologías (marquee con pausa)
3  Proyectos (galería de casos)         <- sube desde la posición 7
4  Problema (bento + 45 %)
5  Statement de marca
6  Servicios (escalera, Auditoría destacada) + Presencia digital compacta
7  Proceso (línea de tiempo animada)
8  Qué es un FDE (D1) + Compromisos en una fila + "+10 años"
9  FAQ
10 CTA final
   (Pilares, Escenarios y ¿Es para ti? pasan a /como-trabajo/ o /forward-deployed-engineer/,
    o quedan plegados; decisión del dueño)
```

Frontera ADR 009: este documento no reescribe copy. Los movimientos de sección y las supresiones de la portada se señalan para `copywriter` y el dueño.

---

## 2. Referencias reales (verificadas el 2026-12-11)

Verificación: existencia y vigencia del dominio con WebSearch. Los patrones descritos son los característicos de cada sitio [Probable]: estas webs cambian a menudo, así que `frontend-dev` debe revisar la versión en vivo antes de implementar. Se toman **patrones**, nunca textos, imágenes, ilustraciones ni código.

### Dirección A: "Producto sobrio" (estética SaaS oscura, la más cercana a lo que hay)

Para quien quiere que GeboArt.Dev se vea como una herramienta seria: fondo `ink`, un único brillo Orient, capturas tratadas como producto y movimiento discreto y preciso.

| Sitio | URL | Qué tomar | Qué NO copiar |
|---|---|---|---|
| Linear | https://linear.app/ | Hero con titular corto y un plano de producto grande inclinado/recortado; secciones que alternan texto breve y visual grande; revelado suave al hacer scroll; tipografía como diferenciador | El fondo casi negro sin color de marca; el discurso sobre agentes; las capturas de interfaz falsas a pantalla completa |
| Vercel | https://vercel.com/ | Rejilla de líneas finas como fondo (coincide con la retícula D9); bento de capacidades con una mini-animación por celda; marquee o fila de logos de prueba social | Los logos de clientes de terceros (aquí serían logos de tecnologías); el volumen de gradientes multicolor |
| Resend | https://resend.com/ | Fragmento de código protagonista en el hero, tratado como objeto (sombra, marco, resaltado); mucho aire; tipografía grande y pocos elementos por pantalla | El estilo 3D en blanco y negro; el tono "para developers" puro (el cliente de GeboArt.Dev es pyme o agencia) |
| Raycast | https://www.raycast.com/ | Tarjetas con borde iluminado al hover ("spotlight"); microinteracciones de teclas/botones muy pulidas; secciones de función con visual a la derecha | Los fondos de color saturado y los objetos 3D; el exceso de brillo |

### Dirección B: "Estudio con portafolio" (agencia que enseña su trabajo)

Para quien quiere que el sitio se venda por los proyectos: capturas grandes, casos como protagonistas y la oferta después.

| Sitio | URL | Qué tomar | Qué NO copiar |
|---|---|---|---|
| basement.studio | https://www.basement.studio/ | Galería de casos a gran formato con hover que activa la pieza; ritmo de portada "trabajo primero"; contraste fuerte de escala tipográfica | El 3D/WebGL, el cursor personalizado, el tono irreverente y el peso de la página (rompe el presupuesto de 7 KB y el LCP) |
| thoughtbot | https://thoughtbot.com/ | Tarjetas de caso con imagen, sector y una línea de resultado cualitativo; servicios explicados como proceso; tono claro y honesto | Los testimonios y logos de clientes (no hay equivalentes reales); la paleta propia |
| 10up | https://10up.com/ | Posicionamiento de ingeniería WordPress seria; casos con captura grande y etiquetas de capacidad; bloques de "qué hacemos" con icono | Los logos de grandes clientes y las cifras de equipo; el tamaño de empresa que no aplica a un ingeniero individual |
| Human Made | https://humanmade.com/ | Credibilidad técnica WordPress mostrada con capturas y estándares (seguridad, accesibilidad) en vez de adjetivos; transición clara de "trabajo" a "servicios" | La certificación SOC 2 y las marcas de clientes; el tono corporativo de gran agencia |

### Dirección C: "Ingeniero de autor" (portafolio personal con oficio)

Para quien quiere que se note que hay una persona responsable: más editorial, menos tarjetas, microinteracciones finas.

| Sitio | URL | Qué tomar | Qué NO copiar |
|---|---|---|---|
| Evil Martians | https://evilmartians.com/ | Consultora técnica que vende con casos y artículos ("chronicles"); bloques de caso con captura + tecnologías; precio publicado como señal de franqueza (encaja con US$700/600/650) | Las ilustraciones de marcianos y el tono humorístico; las menciones a agentes de IA; los logos de clientes |
| Brittany Chiang | https://brittanychiang.com/ | Columna izquierda fija con navegación y "quién soy"; columna derecha que desplaza proyectos; hover de fila que resalta un proyecto y atenúa el resto; spotlight sutil que sigue al cursor | El esquema de color navy/verde; el formato de CV; la foto personal (el sitio no usa foto) |
| Rauno Freiberg | https://rauno.me/ | Microinteracciones de precisión (enlaces, listas, estados de pulsación) y la idea de que el detalle es la prueba de oficio [Probable: el dominio aparece en perfiles de terceros; no se abrió directamente] | Los experimentos de interacción como contenido; la estética de laboratorio personal |
| Plausible | https://plausible.io/ | Tono honesto y sobrio; secciones cortas con un visual real por bloque; página ligera como argumento de marca | El modo claro casi sin color; el discurso de privacidad |

### Recomendación

**A + la galería de casos de B** [Probable]. A es la evolución natural de "Evidencia a la vista" (mismos tokens, misma retícula, mismo tono técnico) y B aporta lo que falta: prueba visual con los 9 proyectos reales. C es la mejor opción si el dueño quiere reforzar "una sola persona responsable", pero exige más trabajo editorial y menos tarjetas, es decir, otra reescritura de copy.

---

## 3. Patrones comerciales que se adoptan (dirección A + B)

| Patrón | Dónde | Construcción | Datos |
|---|---|---|---|
| **Plano de producto del hero** | Hero | 3 `core/image` en marcos `is-style-navegador` superpuestos en abanico (rotación ≤ 3°, desfase vertical) + `is-style-terminal` flotando encima. Captura principal: la de mayor contraste (Andamios Dominicanos o Iván De León Sax) | Solo capturas de sitios publicados; la terminal mantiene "Ejemplo ilustrativo" |
| **Cinta de tecnologías** | Bajo el hero | Lista duplicada (la copia con `aria-hidden`), logos Simple Icons monocromos `text-muted` + nombre, máscara de fundido en los bordes | Tecnologías del copy; AWS solo texto (ADR 003) |
| **Tarjeta de caso** | Portada y /portafolio/ | Marco de navegador con captura de alto completo dentro de una ventana 16:10; al hover/foco, la captura se desplaza hacia abajo ("recorrer el sitio"); nombre, tipo y "Qué me enseñó" | Los 9 proyectos reales; los 3 en desarrollo con su rótulo |
| **Bento con micro-visual** | Problema y Servicios | Rejilla de 4×2 con una celda grande; cada celda con un icono o diagrama que se anima una vez al entrar | Sin cifras salvo 45 % |
| **Contador** | 45 %, +10 años | Número real en el DOM; capa visual animada con `@property` (ver §4) | Solo cifras aprobadas |
| **Prueba de franqueza** (sustituto de la prueba social) | Junto a los casos | Banda corta: "Precio publicado · Alcance por escrito · NDA antes de ver tu código" con iconos | Del copy de Compromisos |
| **CTA con presencia** | Hero, Servicios, CTA final | Botón de 48 px de alto, flecha que avanza 4 px al hover, pulsación con escala 0,98 | — |

Prohibido en todas las direcciones: logos de clientes (los proyectos van por nombre y captura, con la nota "No implica respaldo"), testimonios, cifras de tráfico o negocio, contadores de "proyectos entregados" que no salgan del portafolio, foto de stock de personas.

---

## 4. Sistema de movimiento

### 4.1 Principios

1. **Movimiento con significado:** cada animación explica algo (aparece, avanza, se dibuja, se recorre). Nada decorativo en bucle salvo la cinta, que tiene pausa.
2. **CSS primero** (HV-FE-001): scroll-driven animations (`animation-timeline: view()` / `scroll()`), View Transitions (`@view-transition`), `@property`, `@starting-style`, `interpolate-size`. JS solo para lo que no tiene equivalente nativo.
3. **Mejora progresiva:** el contenido es visible y legible sin animación, sin JS y en navegadores sin soporte. Todo lo ligado al scroll va dentro de `@supports (animation-timeline: view())`.
4. **`prefers-reduced-motion: reduce`:** todas las animaciones se declaran dentro de `@media (prefers-reduced-motion: no-preference)`. Con `reduce`: estado final inmediato, cinta estática con wrap, sin desplazamientos, solo cambios de color y opacidad ≤ 150 ms.
5. **Solo `transform`, `opacity` y `clip-path`** (sin animar `width`, `top` ni sombras pesadas): protege INP y CLS.
6. **Máximo 2 animaciones activas por pantalla** (MASTER §8). La cinta cuenta como una.
7. **El hero no anima el H1** (LCP). La imagen LCP del collage no se oculta nunca con `opacity: 0`.
8. **Logo intocable:** sin animación, opacidad ni escalado (manual 2.3). Las transiciones de página lo mantienen fijo.
9. **Sin parpadeo:** ningún efecto supera 3 destellos por segundo (WCAG 2.3.1).

### 4.2 Tokens de movimiento (ampliación de MASTER §8, requieren aprobación H-02)

| Token | Duración | Curva | Uso |
|---|---|---|---|
| `mov-estado` (= `state-change`) | 150 ms | `ease-out` | Color, borde, foco, subrayado |
| `mov-hover` | 240 ms | `cubic-bezier(0.2, 0, 0, 1)` | Elevación de tarjeta, flecha, zoom de imagen |
| `mov-entrada` (existente) | 500 ms | `cubic-bezier(0.16, 1, 0.3, 1)` | Aparición de bloques, 16 px |
| `mov-escalonado` | 60 ms entre hijos, máx. 6 | — | Celdas de bento, nodos, líneas de terminal |
| `mov-dibujo` | ligado al scroll (`entry 10%` → `cover 45%`) | `linear` | Líneas de tiempo, conectores, barras de D1 |
| `mov-contador` | 1 200 ms (o ligado a `entry`) | `cubic-bezier(0.16, 1, 0.3, 1)` | 45 %, +10 años |
| `mov-cinta` | 40 s por ciclo (≈ 12 elementos) | `linear` | Marquee de tecnologías |
| `mov-pagina` | 220 ms | `cubic-bezier(0.2, 0, 0, 1)` | View Transitions entre páginas y cambio de modo |
| `mov-recorrido` | 6 s | `ease-in-out` | Desplazamiento de la captura dentro del marco |

### 4.3 Catálogo de animaciones

| # | Animación | Comportamiento | Técnica | ¿JS? | Con `reduce` |
|---|---|---|---|---|---|
| M1 | **Aparición al hacer scroll** | Bloques de B2-B9: opacidad 0 → 1 y 16 px → 0; hijos de bento y listas escalonados 60 ms | `animation-timeline: view(); animation-range: entry 0% entry 35%` dentro de `@supports` | No | Sin animación |
| M2 | **Hover de tarjeta** | Borde `border-subtle` → `border-strong`, elevación -4 px, sombra `shadow-md` solo en claro; flecha "→" +4 px; foco igual que hover (`:focus-within`) | `transition` | No | Solo cambio de borde |
| M3 | **Spotlight de tarjeta** (opcional) | Brillo radial Orient 16 % (token `brillo`) que sigue al cursor dentro de la tarjeta | Variables `--x`/`--y` actualizadas en `pointermove` | **Sí** (≈ 0,3 KB) | Desactivado; también en táctil |
| M4 | **Recorrido de captura** | Al hover/foco de la tarjeta de caso, la captura de alto completo se desplaza de arriba abajo dentro del marco | `transition: transform` con `translateY(calc(-100% + alto-marco))` | No | Captura estática |
| M5 | **Cinta de tecnologías** | Desplazamiento continuo; se pausa con hover, con foco dentro y con el botón "Pausar cinta" (visible, 44 × 44, `aria-pressed`) | `@keyframes` + `animation-play-state` | **Sí, solo el botón** (≈ 0,3 KB); sin JS la cinta se pausa con hover/foco y se muestra el botón oculto | Fila estática con wrap, sin botón |
| M6 | **Contador** | 0 → valor final al entrar en vista, una vez | `@property --n { syntax: '<integer>' }` + `counter-reset` + `content: counter(n)` en un `::after` con `aria-hidden`; el número real va en el DOM visualmente oculto | No | Valor final directo |
| M7 | **Terminal del hero** | Las 3 líneas aparecen en secuencia (60 ms) con cursor parpadeante que se detiene a los 3 s; los 5 nodos del pipeline se encienden en orden | `animation-delay` escalonado (ya existe; pasar a CSS puro si hoy usa JS) | No | Todo visible; cursor fijo |
| M8 | **Dibujo de líneas** | Línea de tiempo de Proceso, conector de la escalera de Servicios, barras de D1, línea quebrada de D6a | `scaleX`/`scaleY` o `clip-path` con `animation-timeline: view()` | No | Dibujadas |
| M9 | **Revelado del statement** | La frase de marca aparece línea a línea (máx. 3 líneas) | `clip-path: inset()` escalonado con `view()` | No | Visible |
| M10 | **Cabecera que se compacta** | De 80 a 64 px, fondo `header` con desenfoque tras 80 px de scroll | `animation-timeline: scroll(root)` con `animation-range: 0 80px` | No (sustituye el JS actual si lo hay) | Cambio instantáneo |
| M11 | **Barra de progreso de lectura** | 2 px en `accent` (guía FDE, entradas del blog) | `animation-timeline: scroll(root)` sobre `scaleX` | No | Oculta |
| M12 | **Acordeones y "Ver más"** | Apertura suave de altura y giro del "+" | `::details-content` + `interpolate-size: allow-keywords` (o `grid-template-rows`) | No | Instantáneo |
| M13 | **Cambio de modo de color** | Fundido de toda la página (o círculo que se expande desde el selector) | `document.startViewTransition()` envolviendo el cambio de `data-theme` existente; `::view-transition-*` en CSS | **Sí** (≈ 0,2 KB sobre el JS del selector) | Cambio instantáneo (no se llama a la transición) |
| M14 | **Transición entre páginas** | Fundido cruzado de 220 ms; la cabecera y el logo permanecen fijos (`view-transition-name: cabecera`); la tarjeta de caso "crece" hacia la cabecera de la página destino si existe | `@view-transition { navigation: auto; }` dentro de `@media (prefers-reduced-motion: no-preference)` | No | Navegación normal |
| M15 | **Botones** | Pulsación `scale(.98)`; flecha que avanza; el CTA naranja no cambia de color más allá del token `accent-hover` | `transition` / `:active` | No | Sin escala |
| M16 | **Índice de anclas activo** | Subrayado que se desliza al elemento activo | Ya existe con IntersectionObserver (UX §21.6); en el futuro, `scroll-target-group` cuando sea Baseline | Ya existente | Sin deslizamiento |

### 4.4 Soporte de navegadores y presupuesto

- **Scroll-driven animations:** Chrome/Edge desde 115 y Safari 26 [Seguro]; Firefox 159 las activó por defecto (InfoQ, 2026-12), lo que las haría Baseline [Probable, pendiente de confirmar en MDN]. Sin soporte, el contenido se ve en su estado final.
- **View Transitions:** same-document con soporte en los 3 motores en 2026 [Probable]; cross-document (`@view-transition`) en Chromium y Safari 18.2+ [Probable]; en Firefox, navegación normal.
- **`interpolate-size` y `::details-content`:** Chromium [Seguro]; resto, apertura instantánea (degradación aceptable).
- **JS nuevo:** M3 (opcional), M5 (botón) y M13 suman ≈ 0,8 KB sin comprimir [Probable]. Total del tema ≤ 7 KB gzip (ADR 003): `frontend-dev` mide el total actual antes de añadir. Si M10 y M7 hoy usan JS, pasarlos a CSS libera presupuesto.
- **CSS nuevo:** estimado 3-5 KB sin comprimir, cargado por bloque con `wp_enqueue_block_style` (ADR 003).
- **Sin librerías:** nada de GSAP, AOS, Lottie, Swiper ni Lenis (scroll suavizado: prohibido, rompe el scroll nativo y la accesibilidad).

### 4.5 Accesibilidad del movimiento (checklist bloqueante para QA)

- [ ] 2.2.2: la cinta se pausa con botón visible, con hover y con foco; con `reduce` no se mueve. Ninguna otra animación dura más de 5 s en bucle (el cursor de la terminal se detiene a los 3 s).
- [ ] La copia duplicada de la cinta lleva `aria-hidden="true"` e `inert`; la cinta no contiene enlaces (evita foco persiguiendo un objetivo móvil).
- [ ] Contadores: el lector de pantalla oye el valor final una sola vez.
- [ ] Ningún contenido depende de que una animación termine para ser legible o pulsable.
- [ ] Recorrido de captura: también se activa con foco de teclado, no solo con hover.
- [ ] Spotlight y recorrido desactivados en `(hover: none)`.
- [ ] Contraste medido en el estado inicial y final de cada animación (el brillo Orient 16 % no baja ningún texto de 4,5:1; MASTER §2.4 regla 3).
- [ ] Prueba en los 3 modos con `reduce` activado y con JS desactivado.

---

## 5. Encaje con el manual de marca (MASTER v1.1.1)

| Regla del manual | Cómo se cumple |
|---|---|
| Solo primitivas de §2.1 | Brillo y spotlight con `custom.gad.common.brillo` (Orient 16 %); cinta en `text-muted`; marcos en `surface`/`control`. **0 colores nuevos** |
| Un CTA naranja por banda | El selector de modo deja de ser naranja en la cabecera (propuesta: `selected-bg` del modo, que en oscuro es naranja; se pide al dueño cambiarlo a `control` + borde `border-strong` solo en la cabecera, o aceptar la excepción del primer viewport de §2.5) |
| Naranja prohibido sobre banda marca | Las animaciones sobre banda marca (Proceso, statement, CTA final) usan `white`/`paper` |
| Gilroy / Plus Jakarta Sans | Sin fuentes nuevas; la escala sube con los tokens existentes (`display-lg` a todo su ancho, `statement`, `cifra`) |
| Logo | Sin animación; persiste fijo en View Transitions |
| Iconos Lucide 1,5 px | Las mini-animaciones de icono solo trazan (`stroke-dashoffset`), sin cambiar el grosor |
| §8 v1.1 retiró la cinta | **Cambio que requiere enmienda de MASTER §8:** se reintroduce la cinta con botón de pausa y `reduce` estático. Es la petición explícita del dueño ("marquee de tecnologías") |

---

## 6. Decisiones que necesita el dueño

1. **Elegir dirección:** A (producto sobrio), B (estudio con portafolio), C (ingeniero de autor) o la recomendada **A + galería de casos de B**.
2. **Reordenar la portada** (§1.3): Proyectos sube a la posición 3; Pilares, Escenarios y ¿Es para ti? salen de la portada o quedan plegados. Requiere `copywriter`.
3. **Reintroducir la cinta de tecnologías** (enmienda a MASTER §8 y a la decisión del 2026-12-08).
4. **Spotlight con JS (M3):** sí o no.
5. **Selector de modo en la cabecera:** compactarlo y quitarle el naranja, o mantener la excepción.
6. **Alinear la lista de proyectos del copy v3** con los 9 del portafolio (§0).
7. Crear `perfil-marca.md` con MASTER y estos dos documentos de dirección de arte como base.

**Siguiente paso:** con la elección, `ux-designer` actualiza la portada y MASTER §8 (tokens de §4.2), `architect` valida el presupuesto JS y el soporte de View Transitions en un ADR (ya previsto en ADR 004), `frontend-dev` implementa, y `qa-director` + `qa-engineer` verifican §4.5, contraste en 3 modos y 0 menciones a agentes.

## 7. Fuentes

- [Linear](https://linear.app/) · [Vercel](https://vercel.com/) · [Resend](https://resend.com/) · [Raycast](https://raycast.com/)
- [basement.studio](https://www.basement.studio/) · [thoughtbot](https://thoughtbot.com/services) · [10up](https://10up.com/about/) · [Human Made](https://humanmade.com/)
- [Evil Martians](https://www.evilmartians.com) · [Brittany Chiang](https://brittanychiang.com/) · [Rauno Freiberg (perfil de terceros)](https://yespress.io/rauno-freiberg) · [Plausible](https://plausible.io/privacy-focused-web-analytics)
- Soporte: [InfoQ, Firefox 159 scroll animations](https://infoq.com/news/2026/12/firefox-159-scroll-animations) · [Chrome, view transitions 2025](https://developer.chrome.com/blog/view-transitions-in-2025) · [web.dev, marzo 2026](https://web.dev/blog/web-platform-03-2026)

[[GeboArtDev]]
