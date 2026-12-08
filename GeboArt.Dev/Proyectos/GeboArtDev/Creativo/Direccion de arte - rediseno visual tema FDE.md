---
tipo: creativo
proyecto: GeboArtDev
estado: propuesta-para-aprobacion
fecha: 2026-12-08
autor: creative-director
etapa_respira: E (Estructura) - dirección de arte
tags: [GeboArtDev, creativo]
---

# Dirección de arte: rediseño visual del tema FDE

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · UX: [[UX - tema WordPress FDE]] · Design system: [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] · Copy: [[Copy - sitio FDE]] (v2.3) · Decisión vinculante: [[Decision - tema WordPress Stitch 2026-11-30]]

El tema no falla por la cantidad de texto, sino por cómo lo presenta. Las 14 secciones de la portada usan el mismo molde: un H2, un párrafo gris pequeño y una rejilla de tarjetas iguales con 3 a 6 líneas de texto de 14 px, todo sobre el mismo fondo. No hay una sola imagen, icono o diagrama que ancle la vista. Esta propuesta conserva el copy aprobado palabra por palabra y cambia la forma: cada sección muestra un **artefacto** (un diagrama, una terminal, una checklist, un documento o una cifra) y el detalle queda a un clic.

---

## 0. Pre-flight de memoria

- `Aprendizajes/Hipotesis-Validadas.md`: solo contiene **HV-FE-001** (validada). Prefiere las primitivas nativas Baseline frente a JS de terceros. No hay hipótesis invalidadas que descarten ningún eje. La aplico así: `<details>` nativo, `position: sticky`, CSS scroll-driven animations con `@supports` y sin librerías de animación. [Seguro]
- `perfil-marca.md`: **no existe** para GeboArtDev. La identidad sale del Manual de Marca (Orient, Blue Stone, Flush Orange y Gilroy), de MASTER y de la decisión del 2026-11-30 (Plus Jakarta Sans, área de respeto, 3 modos). [Seguro] Conviene crearlo.
- `plataformas_acordadas`: no está definido. Este trabajo cubre solo el sitio propio. [Seguro]
- No hay benchmarking ni desarmes de competidores en el vault. Los referentes salen de la investigación de la sección 1.
- Restricciones vinculantes que se respetan:
  - sin menciones a agentes de IA;
  - sin testimonios, clientes, logos de clientes ni métricas inventadas;
  - sin CDN;
  - block theme con patrones editables;
  - copy v2.3 tal cual (las secciones 1 a 8 "se publican tal cual");
  - logo sin deformar, recolorear ni aplicar opacidad.

Nivel de consciencia Schwartz (del copy): 3 en general, 2 en Problema y 4 en Servicios y CTA. La dirección visual lo sigue: Problema usa síntomas reconocibles con iconos, Pilares y FDE muestran la solución con diagramas y Servicios muestra la oferta con precio y CTA destacados.

---

## 1. Investigación: patrones para mostrar mucha información sin abrumar

### 1.1 Hallazgos y fuentes

| Patrón | Qué dicen los referentes | Fuente | Confianza |
|---|---|---|---|
| **Escaneo en capas ("layer-cake")** | Es el patrón de escaneo más eficaz: el ojo salta de título en título y se detiene poco en el cuerpo. El patrón en F es negativo y se evita con buenos encabezados | [NN/g, layer-cake](https://www.nngroup.com/articles/layer-cake-pattern-scanning/) · [NN/g, F-pattern](https://www.nngroup.com/articles/f-shaped-pattern-reading-web-content/) · [NN/g, text scanning patterns](https://nngroup.com/articles/text-scanning-patterns-eyetracking/) | [Seguro] |
| **Revelado progresivo** | Mejora 3 de los 5 componentes de usabilidad (aprendizaje, eficiencia y errores). Más de 2 niveles de revelado degradan la usabilidad | [NN/g, progressive disclosure](https://nngroup.com/articles/progressive-disclosure/) · [IxDF](https://ixdf.org/literature/topics/progressive-disclosure) | [Seguro] |
| **Acordeones y pestañas** | Sirven para contenido de apoyo (FAQ, detalle, especificaciones), no para la información crítica. Las pestañas funcionan en escritorio y fallan con muchas en móvil | [NN/g, accordions on desktop](https://www.nngroup.com/articles/accordions-on-desktop/) · [NN/g, accordions complex content](https://www.nngroup.com/articles/accordions-complex-content/) · [OSU, accordions vs tabs](https://bux.osu.edu/blog/accordions-vs-tabs) | [Seguro] |
| **Bento grid** | Celdas asimétricas para destacar un mensaje prioritario. Cada celda lleva un título corto, una línea y un icono o visual pequeño: "si escribes más de dos frases por celda, es documentación". Encaja con 4 a 8 capacidades de importancia desigual | [SaaSFrame, bento guide 2026](https://www.saasframe.io/blog/designing-bento-grids-that-actually-work-a-2026-practical-guide) · [SaaSFrame, 43 ejemplos](https://www.saasframe.io/patterns/bento-grid) · [DEV, anatomía de landing](https://dev.to/thekitbase/the-anatomy-of-a-high-converting-ai-saas-landing-page-with-real-examples-5hj6) · [B12](https://www.b12.io/resource-center/website-design/web-design-guide-bento-grids-and-kinetic-typography/) | [Probable] (opinión de profesionales) |
| **Landings de devtools** | La mayoría de los heroes de 2025 siguen un patrón constante: composición centrada o partida, con el producto o un fragmento de código visible. Prefieren un número concreto a un claim y código real a una captura | [Evil Martians, 100 devtool landing pages 2025](https://evilmartians.com/chronicles/we-studied-100-devtool-landing-pages-here-is-what-actually-works-in-2025) · [Evil Martians, tech marketing](https://evilmartians.com/services/tech-marketing) · [daily.dev](https://business.daily.dev/resources/create-developer-first-landing-pages-convert/) | [Probable] (fragmentos) |
| **Narrativa con scroll** | El rediseño de AppSignal con una narrativa guiada por scroll subió un 14 % los usuarios activados (dato del estudio que lo hizo) | [Evil Martians, AppSignal](https://evilmartians.com/chronicles/plus-14-percent-activated-users-for-appsignal-designing-a-new-homepage-in-code) | [Probable] |
| **Oscuro, sobrio y un solo acento** | Linear usa un fondo casi negro, un único color de acento y tipografía que carga la diferenciación. En 2025 redujo aún más el color. Resend deja que la tipografía diferencie | [Linear, design refresh](https://linear.app/now/behind-the-latest-design-refresh) · [LogRocket sobre Linear 2025](https://blog.logrocket.com/?p=186781) · [AdminLTE, SaaS landings](https://adminlte.io/blog/saas-landing-page-design-examples/) · [Veza, devtool sites](https://www.vezadigital.com/post/best-devtool-website-design-examples) | [Probable] |
| **Titular grande y copy corto** | "Big idea + small copy": titulares contundentes, apoyo breve, espacio en blanco y microinteracciones sutiles. En B2B, el mensaje debe entenderse en unos 3 segundos | [B12, tendencias 2026](https://www.b12.io/resource-center/website-design/nine-landing-page-trends-to-watch-for/) · [Axon Garside, B2B 2026](https://axongarside.com/blog/b2b-website-design-trends-2026) · [Webflow, tendencias 2026](https://webflow.com/blog/web-design-trends-2026) · [Bop Design, B2B 2026](https://www.bopdesign.com/bop-blog/b2b-web-design-trends-2026/) | [Probable] |
| **Tablas comparativas** | Encabezados fijos al hacer scroll, la opción recomendada resaltada, cada celda innecesaria cuesta conversiones y se quitan los separadores que no aportan | [Baymard, comparison tools](https://baymard.com/blog/user-friendly-comparison-tools) · [Smashing, pricing UX](https://smashingmagazine.com/2022/07/designing-better-pricing-page) · [LogRocket, comparison UI](https://blog.logrocket.com/ux-design/ui-design-comparison-features) · [Sky design system](https://sky-ui.cf.sky.com/sections/comparison-table/usage) | [Seguro] |
| **Sticky scroll** | `position: sticky` resuelve el anclaje sin JS. Las animaciones van ligadas al scroll con `animation-timeline: view()`. Con `prefers-reduced-motion` todo queda en su estado final y la historia se entiende sin JS | [Chrome, scrollytelling](https://developer.chrome.com/docs/modern-web-guidance/guides/ui-behaviors/scrollytelling) · [The Pudding, sticky](https://pudding.cool/process/scrollytelling-sticky/) · [WebKit, scroll-driven](https://webkit.org/?p=17101) · [Craft CMS, reduced motion](https://craftcms.com/blog/designing-for-reduced-motion) | [Seguro] |
| **Bloques nativos de WordPress** | El bloque **Acordeón** llegó al núcleo en WP 6.9 (con Interactivity API). El bloque **Pestañas** pasó a estable en Gutenberg en julio de 2026 y apunta a WP 7.0 o posterior. El bloque Detalles existe desde antes | [WP Developer, accordions en 6.9](https://developer.wordpress.org/news/2025/10/styling-accordions-in-wordpress-6-9/) · [WP 6.9 Field Guide](https://make.wordpress.org/core/2025/11/25/wordpress-6-9-field-guide/) · [Gutenberg 23.6](https://make.wordpress.org/core/2026/07/22/whats-new-in-gutenberg-23-6-july-22-2026/) · [Design tools WP 7.0](https://make.wordpress.org/core/2026/04/22/roster-of-design-tools-per-block-wordpress-7-0/) | [Seguro] para Acordeón; [Probable] para Pestañas en núcleo |
| **Iconos con licencia libre** | Lucide tiene licencia ISC (unos pocos iconos derivados de Feather son MIT) y no exige atribución. Tabler Icons tiene licencia MIT | [Lucide, licencia](https://lucide.dev/license) · [Lucide, GitHub](https://github.com/lucide-icons/lucide) · [Tabler Icons](https://github.com/tabler/tabler-icons) | [Seguro] |

### 1.2 Lo que se adopta, en una frase cada uno

1. **Escaneo en capas:** el titular y una línea de apoyo cuentan la sección; el cuerpo es opcional.
2. **Un artefacto por sección:** cada sección lleva un diagrama, una terminal, un documento, un icono o una cifra real, nunca solo párrafos.
3. **Revelado progresivo de un solo nivel:** el detalle de apoyo ("Cómo lo compruebas", "Qué hice", exclusiones) va en `<details>`. Lo crítico (precio, CTA, emergencias) nunca se oculta.
4. **Bento asimétrico** donde hay de 4 a 8 elementos de peso desigual (síntomas, rasgos, servicios).
5. **Ritmo de densidad alterno:** una sección de aire, una modular y una de detalle, con cambio de banda de fondo.
6. **Tipografía que cuenta:** titular grande, apoyo corto y contraste de peso dentro del mismo H1.
7. **Un solo acento:** el naranja se reserva para la acción y la numeración. El resto es Orient y Blue Stone.

---

## 2. Diagnóstico: por qué se siente plano y denso

Base: capturas `tools/theme/screenshots/portada-{oscuro,medio,claro}-{escritorio,movil}.png`, los patrones del tema y el HTML y la captura de Stitch.

### 2.1 Medidas de la portada actual

- **Escritorio (1440 px):** 12 189 px de alto, unas 13,5 pantallas de 900 px. [Seguro, captura]
- **Móvil (390 px):** 22 797 px de alto, unas 27 pantallas de 844 px. [Seguro, captura]
- **Texto:** unas 2 000 palabras visibles en la portada (copy §1 completo, sin plegar). [Probable, estimación sobre el copy]
- **Stitch:** su portada tenía 6 secciones (hero con canvas, 2 casos con panel visual, franja de metodología, FAQ y reserva) y **cada una tenía un elemento visual dominante**. El tema pasó a 14 secciones y **perdió los paneles visuales**, porque se retiraron con razón las métricas ficticias que contenían y no se sustituyeron por nada. Esa es la causa raíz. [Seguro]

### 2.2 Problemas transversales

| # | Problema visto en las capturas | Efecto | Patrón que lo corrige |
|---|---|---|---|
| T1 | **El mismo molde se repite unas 10 veces:** H2 a la izquierda, lead gris y rejilla de tarjetas `surface` del mismo tamaño y radio | El ojo no distingue jerarquías y todo pesa igual. No hay escaneo en capas posible | Módulos distintos por función (§4) y ritmo alterno (§3.6) |
| T2 | **Cero anclas visuales:** ningún icono, ilustración ni imagen después del hero. El único color fuerte es la banda CTA final | La página se lee como un documento legal | Iconos Lucide, diagramas propios y una cifra real (§5) |
| T3 | **Fondo único** de principio a fin (`bg` en los 3 modos) y separación solo por padding | No hay "capítulos", así que no se percibe el avance | Bandas alternas `bg`, `surface` y `brand` (§3.6) |
| T4 | **El cuerpo domina la tipografía:** tarjetas con 14 px gris (`text-muted`) y 4 a 8 líneas cada una, "Qué hago:" en negrita dentro del párrafo y listas dentro de las tarjetas | Paredes de texto gris de bajo contraste percibido, aunque cumplan AA | Tarjeta con título y una línea; el resto en `<details>` (§3.3) |
| T5 | **Falta un nivel tipográfico intermedio.** Del H2 (36-48 px) se pasa directamente al cuerpo de 14 px. Los H3 de las tarjetas son casi del tamaño del cuerpo | Se pierden las capas del escaneo | Escala con `lead` 20 px y `statement` de 40 a 56 px (§3.3) |
| T6 | **El naranja está disperso:** en precios, enlaces, botones de tarjeta, el aviso de emergencias y los números | El acento deja de señalar la acción principal | Regla 60-30-10 y un solo CTA naranja por pantalla (§3.2) |
| T7 | **En móvil todo pasa a 1 columna sin compresión:** 5 síntomas, 3 pilares, 4 paquetes, 3 secundarios, 5 pasos, 3 proyectos, 3 escenarios y 6 compromisos, cada uno a ancho completo | 27 pantallas de scroll | Carruseles con scroll-snap solo en móvil para grupos homogéneos, plegado por defecto y bento a 2 columnas (§3.5) |

### 2.3 Diagnóstico por sección (portada)

| Sección | Qué se ve hoy | Por qué falla |
|---|---|---|
| S1 Hero | H1 de 5 líneas a la izquierda; debajo, 5 bloques de texto pequeño (subtítulo, apoyo, CTA, microcopy y microprueba) y una fila de chips de tecnologías. A la derecha, una tarjeta de terminal pequeña y unas líneas de topología | El H1 es bueno pero no tiene contraste interno. El apoyo compite con el subtítulo. La terminal, que es el mejor activo visual, es diminuta y está desconectada. Los chips de stack parecen etiquetas de formulario |
| S2 Problema | 5 tarjetas iguales (3+2), un párrafo de dato Veracode de 6 líneas en 12-14 px y un cierre en negrita pequeña | El dato verificado (45 %), que es la única cifra real del sitio, está enterrado en letra pequeña. El cierre ("La IA no es el problema…"), la frase más fuerte de la sección, se ve como una nota al pie |
| S3 Qué es un FDE | Texto a la izquierda; 4 rasgos como lista con viñetas a la derecha; la frase de contraste en una tarjeta | La frase de contraste es el corazón de la marca y no tiene escala. Los 4 rasgos no tienen iconos |
| S4 Pilares | 3 tarjetas con número, título, promesa, párrafo "Qué hago", rótulo y lista de 2-3 puntos con enlaces | Es la sección más densa (unas 120 palabras por tarjeta). La promesa, que es lo único memorable, queda al mismo nivel que la lista |
| S5 Servicios | 4 tarjetas iguales con precio y botón naranja pequeño en cada una | No se distingue por dónde empezar. 4 botones naranjas compiten entre sí. El copy dice "Empieza por la Auditoría" y el diseño no lo refleja |
| S5b Secundarios | Bloque de 3 tarjetas más un aviso naranja de emergencias y una nota legal de 5 líneas | Los precios (el único dato duro de la oferta) no destacan. El aviso naranja grita más que el CTA principal |
| S6 Proceso | 5 columnas de 13-14 px sin conector | Parece una tabla sin bordes. Un proceso pide una línea de tiempo |
| S7 Proyectos | 3 tarjetas con 3 subtítulos cada una ("Qué hice", "Qué puedes verificar", "Qué me enseñó") y el mismo texto repetido 3 veces ("diseño y desarrollo del sitio…") | Hay repetición visible y ninguna captura. La sección que debería probar es la más plana |
| S7b Escenarios | 3 tarjetas largas (Problema, Intervención y Resultado en párrafos) | Son unas 100 palabras por tarjeta. El flujo problema → intervención → resultado es un diagrama natural que hoy se muestra como texto |
| S7c Compromisos | 6 tarjetas de texto | Sin iconos, se lee como un contrato |
| S8 ¿Es para ti? | Dos listas en columnas | No hay contraste visual entre "sí" y "no" |
| S9 FAQ | Acordeón de 9 preguntas a ancho completo | Es correcto como patrón, pero las líneas de 1200 px son incómodas y hay espacio muerto a la derecha |
| S10 CTA | Banda con degradado de marca y titular grande | **Es lo único que funciona visualmente.** Prueba que la marca luce cuando se le da escala y color |

En el modo claro la planitud es mayor: tarjetas blancas sobre `#F3F8FA` con sombra mínima y casi sin diferencia de valor. En el modo medio, el texto `orient-200` sobre Blue Stone produce un efecto "monocromo azul" sin profundidad. [Seguro, capturas]

---

## 3. Dirección de arte

### 3.1 Concepto visual: "Evidencia a la vista"

**Tensión narrativa:** prototipo frente a producción, es decir, caos que funciona en la demo frente a un sistema que aguanta.
**Promesa visual verificable:** el sitio se ve como el trabajo que vende. Diagramas de arquitectura, checklists, terminales, informes y líneas de tiempo, todo rotulado y sin decoración gratuita. Si el servicio entrega "evidencia que puedes revisar", la página muestra evidencia en lugar de describirla.
**Tono visual:** sala de control sobria con dos ideas. Es técnico y preciso como un plano (la retícula de 32 px de Stitch, trazos de 1,5 px y la mono del sistema para rótulos). Y es cálido en un solo punto: el naranja de la acción, que es también el punto del logo.
**Motivos gráficos de marca** (MASTER §10, sin tocar el logo): la barra "/" y los corchetes "<>" del isotipo como separadores y rótulos de eyebrow, y el punto naranja como marcador de estado y de "aquí empiezas".

Diferenciación: los portafolios de freelance hispanos suelen usar foto, mockups de móvil y barras de habilidad. Las devtools usan el producto como protagonista. GeboArt.Dev no tiene producto ni puede mostrar métricas, así que **el método es el producto**. Los diagramas del proceso, los pilares y la responsabilidad son el equivalente a la captura de la interfaz de Linear. [Probable]

### 3.2 Color (dentro del manual, 3 modos, WCAG 2.1 AA)

Se mantienen **todas las primitivas y tokens semánticos de MASTER §2** sin crear colores de marca nuevos. Cambia el **uso**: bandas alternas y una regla de proporción.

**Regla 60-30-10 por modo**
- 60 % fondo de página `bg`.
- 30 % bandas y superficies: `surface` como banda completa y `brand` (degradado Orient → Blue Stone) en 2 o 3 momentos de la página.
- 10 % acento: naranja **solo** en el CTA principal (uno por pantalla), la numeración de pasos, la palabra de énfasis del H1 y el punto de estado. Los CTA de tarjeta pasan a botón secundario o enlace con flecha.

**Bandas de sección (nuevo uso de tokens existentes)**

| Banda | Oscuro | Medio | Claro | Uso |
|---|---|---|---|---|
| `banda-base` | `bg` #031217 | `bg` #003B4A | `bg` #F3F8FA | Secciones de aire y detalle |
| `banda-superficie` | `surface` #07242E | `surface` #005468 | `surface` #FFFFFF | Secciones modulares (bento, servicios) |
| `banda-marca` | degradado #006884 → #005468 | igual | igual | Statement, Proceso y CTA final (máximo 3 por página) |
| `panel-plano` (interior de módulos visuales) | `bg` sobre banda superficie, retícula 32 px con `border-subtle` | `bg` sobre `surface` | `orient-100` #E5F0F4 sobre blanco | Fondo de diagramas, terminal y capturas |

**Contraste de las combinaciones nuevas** (valores de MASTER §2.3; ninguna razón nueva sin medir):

| Par | Oscuro | Medio | Claro | Resultado |
|---|---|---|---|---|
| `text` sobre banda-superficie | 15,43 | 8,13 | 19,04 | AA |
| `text-muted` sobre banda-superficie | 11,81 | 6,23 | 7,69 | AA |
| `accent-text` sobre banda-superficie | 6,22 (#FF7B00) | 4,72 (#FFB066) | 5,55 (#A84F00) | AA |
| `white` sobre banda-marca (inicio · fin) | 6,34 · 8,51 | igual | igual | AA |
| `on-accent` sobre CTA naranja | 7,33 | 7,33 | 7,33 | AA |
| `text` sobre panel-plano | 18,20 | 11,64 | 16,41 | AA |
| Trazo de diagrama `border-strong` sobre panel | 4,92 (#3D8BA3/#031217) | 8,91 | 6,63 (#2B5968/#E5F0F4) | ≥ 3:1 (1.4.11) |

**Reglas de color bloqueantes**
1. **Naranja sobre banda-marca, prohibido como texto o trazo:** #FF7B00 sobre #006884 da 2,44:1 y falla. Sobre el degradado solo van texto blanco, el botón naranja con texto `ink` (identificado por su texto) y el botón secundario con borde blanco (6,34:1).
2. **Naranja como gráfico con significado en modo claro:** se usa `accent-text` #A84F00, porque #FF7B00 sobre #F3F8FA da 2,43:1. El #FF7B00 puro queda para el punto del logo y para decoración sin significado.
3. **Modo medio:** nunca texto naranja sobre `control` (3,52:1), que ya es regla de MASTER. Los números grandes de paso en medio usan #FFB066.
4. **Modo oscuro:** Orient #006884 nunca como texto ni como trazo con significado (3,00:1). En ese modo los trazos usan `orient-400`.
5. Semáforos e indicadores sin colores fuera del manual: se distinguen por **forma y texto** (círculo lleno, medio y vacío, más la etiqueta "Rojo/Amarillo/Verde" o "Crítico/Alto…"), nunca solo por color (1.4.1).
6. Brillos radiales decorativos (Orient al 16 % en hero y CTA) solo como fondo, sin texto encima de menos de 4,5:1 con el color más claro del brillo.

### 3.3 Tipografía (Plus Jakarta Sans, autoalojada, OFL)

La familia sigue siendo **una sola** (decisión 7), con la mono del sistema para rótulos y código. Cambian la escala y los pesos para crear las capas del escaneo. Plus Jakarta Sans es variable con pesos de 200 a 800 [Seguro]. Se autoalojan 400, 500, 600, 700 y 500 italic (sin cambios en número de archivos si se usa el variable).

| Rol | Escritorio | Móvil | Peso / tracking | Cambio frente a MASTER |
|---|---|---|---|---|
| `display` (H1 de portada) | 76 / 80 px, máximo 16ch por línea | 34 / 38 px | 700 / -0,03 em | Antes 72 y peso 500. Gana presencia |
| `statement` (frase de contraste, cierre del Problema, H2 del CTA) | 48 / 54 px | 28 / 34 px | 600 / -0,02 em | **Nuevo** (requiere aprobación H-02) |
| `h2` de sección | 44 / 50 px, máximo 20ch | 28 / 34 px | 650-700 / -0,02 em | Más corto de línea |
| `lead` (subtítulo de sección y promesa de pilar) | 20 / 30 px | 18 / 28 px | 400, color `text` (no muted) | **Nuevo** (sustituye el `gad-lead` gris de 14-16 px) |
| `h3` de tarjeta | 22 / 28 px | 20 / 26 px | 600 | Antes casi igual al cuerpo |
| `body` | 16 / 26 px, máximo 62ch | 16 / 26 px | 400 | Sin cambios (texto de tarjeta pasa de 14 a 16) |
| `meta` (precio, entregable, rótulos) | 14 / 20 px | 14 / 20 px | 500 | `label-md` existente |
| `eyebrow` (mono del sistema) | 12 / 16 px, mayúsculas, +0,08 em | igual | 500, `text-muted` con "/" en `accent-text` | Sin cambios, con el motivo "/" |
| `cifra` (45 %, precios, números de paso) | 64 / 64 px, tabular | 44 / 44 px | 700, `accent-text` o `text` | **Nuevo** |

**Contraste interno del H1 sin tocar el copy.** El H1 aprobado tiene 2 frases y se queda como un solo H1, con el mismo texto. Visualmente:
- "Cualquiera puede generar código con IA." va en `text-muted`, peso 500.
- "Pocos pueden convertirlo en una plataforma estable, segura y" va en `text`, peso 700.
- "preparada para crecer." va en `accent-text`, peso 700 italic.

Esto crea la tensión prototipo/producción dentro del propio titular. El contraste de `text-muted` cumple como texto grande en los 3 modos (13,94, 8,91 y 7,18:1).

Reglas:
- **Presupuesto de palabras visibles por sección sin abrir nada:** 60 en secciones de aire y 120 en modulares. Lo demás va en `<details>` o en la página interior. No se borra copy.
- Título de tarjeta con un máximo de 6 palabras y descripción de 1-2 líneas.
- Nunca párrafo justificado ni centrado de más de 3 líneas.
- Enlaces con flecha "→" en `text` y subrayado al pasar el puntero. El naranja queda solo en el CTA.

### 3.4 Logo y área de respeto

- **Versiones** (MASTER §9.2): horizontal blanco con punto naranja (serie 15) en los modos oscuro y medio y sobre banda-marca; horizontal a color (07) en el modo claro. SVG recortado desde el `.ai`.
- **Área de respeto** (decisión 8): espacio libre igual a **2 veces el diámetro del punto naranja** en los 4 lados. En cabecera, con un logo de 28 px de alto, son unos 10-12 px [Probable, el punto mide aprox. 0,2 de la altura de la "G"]. Ningún elemento (menú, selector ni retícula decorativa) entra en esa zona.
- **Tamaño mínimo:** 120 px de ancho para el horizontal. Cabecera de 28 px de alto en escritorio y 24 px en móvil.
- **Prohibido** (manual 2.3): opacidad, escalado al pasar el puntero, recolorear, sombras y colocar el logo sobre la retícula o sobre brillos. El isotipo **no** se usa como marca de agua (sería aplicar opacidad). Solo se usan los motivos "/" y "<>" dibujados como gráficos independientes.
- El pie lleva el logo con su área de respeto sobre `bg`, nunca sobre el degradado salvo en la versión blanca.

### 3.5 Retícula, espacio y móvil

- Contenedor de 1280 px y 12 columnas. Prosa de 62-72ch.
- **Ritmo vertical por tipo de sección:** aire 160 px de padding (móvil 96), modular 128 px (móvil 80) y detalle 96 px (móvil 64). El cambio de padding es tan importante como el de fondo.
- Tarjetas con padding de 32 px, radio de 24 px y gap de 16 px en bento (más compacto = se lee como un solo objeto).
- **Móvil:**
  - grupos homogéneos de 3 o más (síntomas, escenarios, compromisos y proyectos) pasan a **carrusel horizontal con scroll-snap** (CSS nativo, con `overflow-x`, foco visible, `role="region"` y `aria-label`), con la siguiente tarjeta asomando un 15 %;
  - los pilares y servicios se quedan apilados porque son contenido crítico;
  - objetivo: **bajar de unas 27 a unas 14 pantallas** sin quitar copy. [Probable, estimación]
- **Zonas seguras móvil:** el CTA del hero queda dentro del primer viewport de 390×844, por encima del 20 % inferior, dejando libre la esquina de 96 px del widget de chat (UX §6). La cabecera fija ocupa 64 px y no tapa titulares por `scroll-padding-top`.

### 3.6 Ritmo de la portada (densidad alterna)

```
S1  Hero ................ base + brillo   · AIRE      · titular + terminal
S2  Problema ............ base           · MODULAR   · bento de síntomas + cifra
S2b Cierre .............. marca          · AIRE      · statement
S3  Qué es un FDE ....... superficie     · MODULAR   · diagrama de responsabilidad + 4 rasgos
S4  Pilares ............. base           · DETALLE   · sticky scroll
S5  Servicios ........... superficie     · MODULAR   · escalera con la Auditoría destacada
S5b Secundarios ......... base           · DETALLE   · lista de precios compacta
S6  Proceso ............. marca          · AIRE      · línea de tiempo
S7  Proyectos ........... base           · MODULAR   · marcos de navegador
S7b Escenarios .......... superficie     · DETALLE   · pestañas o acordeón con mini-flujo
S7c Compromisos ......... base           · MODULAR   · rejilla de iconos 3×2
S8  ¿Es para ti? ........ superficie     · MODULAR   · comparativa sí/no
S9  FAQ ................. base           · DETALLE   · 2 columnas, título fijo + acordeón
S10 CTA final ........... marca          · AIRE      · sin cambios de fondo, más escala
```

Nunca van dos secciones seguidas con el mismo fondo y la misma densidad. La banda marca aparece 3 veces (S2b, S6 y S10) como "respiración".

---

## 4. Patrón visual por sección

Notación: **[bloque]** indica el bloque núcleo de WordPress o el estilo de bloque propuesto. Todo es editable en el editor. Los estilos se registran como `is-style-*` (la decisión técnica final es del arquitecto).

### 4.1 Portada

| Sección | Patrón visual | Por qué | Bloques |
|---|---|---|---|
| **S1 Hero** | **Partido 7/5.** Izquierda: eyebrow pill, H1 con contraste interno (§3.3), subtítulo en `lead`, 2 CTA (naranja + secundario) y microcopy en una línea. La microprueba "Más de 10 años llevando tecnología a producción" pasa a **chip con icono** junto al microcopy. El párrafo de apoyo baja como `lead` del bloque S3, sin borrarlo (requiere el visto bueno del dueño, porque cambia la posición del copy). Derecha: **mockup de terminal grande** (D2) en un panel-plano con retícula, con la etiqueta "Ejemplo ilustrativo" visible y 3 líneas de check (`tests: passed`, `security: 0 critical`, `deploy: ok`) más un mini pipeline de 5 nodos debajo. Debajo del hero: **fila estática de stack** con logos monocromos de tecnologías (§5.2) en lugar de la cinta animada | El patrón hero de devtools (titular + fragmento técnico) da prueba de oficio sin métricas. Quitar la cinta elimina movimiento y un botón de pausa | `core/columns`, `core/heading`, `core/buttons`, `core/group` con `is-style-terminal`, `core/list` con `is-style-stack` |
| **S2 Problema** | **Bento 4×2 asimétrico.** La celda grande (2×2), "Funciona en la demo y se rompe con usuarios reales", lleva la ilustración D6a (línea de carga que se quiebra, sin números). Las 4 celdas pequeñas llevan icono, título en negrita y la frase corta del copy. **Celda de cifra** (2×1): "45 %" en `cifra` con el texto de contexto en `meta` y el enlace a Veracode. La frase de herramientas (Cursor, Lovable…) pasa a línea de chips sobre el bento | El 45 % es la única cifra real y verificada: en grande ancla la sección sin inventar nada. El bento asimétrico jerarquiza el síntoma más reconocible | `core/group` con layout `grid` y `columnSpan`/`rowSpan`, estilo `is-style-bento` |
| **S2b Cierre** | **Statement a ancho completo** sobre banda-marca: "La IA no es el problema. Usarla sin quien responda por producción, sí." en `statement` blanco, y "Yo me ocupo de esa parte." en `lead` | Es la frase más fuerte de la sección. Darle una banda propia crea una pausa de lectura y alterna la densidad | `core/group` con `is-style-banda-marca` y `core/paragraph` con `is-style-statement` |
| **S3 Qué es un FDE** | **Partido 5/7.** Izquierda: H2, texto de definición y enlace "Leer la guía completa →". Derecha: **diagrama D1 "Hasta dónde llega cada uno"**: una pista horizontal Código → Proyecto → Recomendación → Producción, con una barra por modelo (Freelance, Agencia, Consultor y Yo); la barra de "Yo" llega hasta Producción con el punto naranja. Encima, la frase de contraste en `statement`. Debajo, los **4 rasgos en rejilla 2×2 con icono** y el título en negrita, con la explicación de una línea. La nota de límites queda en `meta` | La frase de contraste se vuelve un diagrama: se entiende en 3 segundos. Es cualitativo (no hay cifras) y se construye con HTML, así que es accesible | `core/columns`, D1 como `core/list` con `is-style-diagrama-alcance`, `core/group` de rejilla |
| **S4 Pilares** | **Sticky scroll (≥ 1024 px).** Columna izquierda fija con el H2, el subtítulo y el diagrama D3 (3 capas apiladas, donde se ilumina la capa del pilar visible si hay soporte de scroll-driven animations; si no, las 3 iguales). La columna derecha avanza con 3 paneles, cada uno con número grande `cifra`, título, promesa en `statement` pequeño (32 px), "Qué hago" como **chips** de 1-3 palabras (pruebas, CI/CD, entornos…) y **"Cómo lo compruebas" en `<details>`** abierto al pulsar. En móvil se apilan los 3 paneles, con el `details` cerrado | Es la sección más densa: la promesa queda arriba y la prueba a un clic. El sticky mantiene el contexto sin JS (`position: sticky`) | `core/columns` con `is-style-sticky-split`, `core/details` (o `core/accordion` si el mínimo sube a 6.9) |
| **S5 Servicios** | **Escalera de 4 pasos con la primera tarjeta destacada.** En escritorio: Auditoría en tarjeta grande (5 columnas) sobre banda-marca, con el rótulo "Empieza aquí" y el punto naranja, más resultado, entregable, precio y el **único CTA naranja**. Las otras 3 tarjetas van en columna a la derecha (7 columnas), compactas, con icono, nombre, resultado de una línea, precio en `meta` y enlace "Pedir Blindaje →". Un conector vertical o horizontal (D4) une los 4 en orden. Bajo la tarjeta de Auditoría, el callout "No sé por dónde empezar…" | El copy dice "empieza por la Auditoría": el diseño lo hace obvio. 1 CTA naranja en lugar de 4. Patrón de "plan recomendado resaltado" | `core/columns`, `core/group` con `is-style-tarjeta-destacada` y `is-style-tarjeta-compacta` |
| **S5b Secundarios** | **Lista de precios compacta en 3 columnas** con el precio en `cifra` (US$700/mes, US$600/mes y US$650/mes), una línea de "qué incluye" y el botón secundario "Cotizar…". WEBSAFE lleva un **aviso con icono de teléfono** integrado en su tarjeta (borde izquierdo `accent-text`), no como bloque naranja aparte. La nota legal larga va en `<details>` "Condiciones de atención" | Los precios son el dato duro: en grande se leen solos. El aviso de emergencias sigue visible (es crítico), pero ya no compite con el CTA | `core/columns`, `core/details` |
| **S6 Proceso** | **Línea de tiempo horizontal** sobre banda-marca: 5 nodos numerados unidos por una línea (que se dibuja al entrar en vista con scroll-driven animation; con reduced motion, ya dibujada), con título en blanco y descripción de una línea. En móvil pasa a vertical, con la línea a la izquierda. El subtítulo "Quien diagnostica es quien ejecuta" va en `lead` | Un proceso es secuencia y la línea de tiempo la muestra sin leer. La banda de marca da la segunda "respiración" | `core/list` ordenada con `is-style-timeline` |
| **S7 Proyectos** | **3 marcos de navegador** (2+1 o carrusel en móvil): una captura real del sitio si el dueño la aporta (P-7 de UX) o, si no, un marco con el dominio en la barra y el nombre del proyecto en tipografía grande sobre panel-plano. Debajo: nombre, tipo (eyebrow) y **"Qué me enseñó" como cita** (es el texto distinto de cada caso). "Qué hice" y "Qué puedes verificar", que se repiten igual en los 3, se agrupan en **una sola línea común sobre la rejilla**. Enlaces "Ver el sitio ↗" | Se elimina la repetición visible y la captura prueba que el trabajo existe. **El cambio de agrupación toca la estructura del copy y requiere el visto bueno del copywriter y del dueño** | `core/group` con `is-style-navegador` y `core/image`, `core/quote` |
| **S7a Lista de proyectos** | **Chips de texto** en una línea fluida, con el aviso de no respaldo en `meta` | 11 nombres como chips se escanean de un vistazo. Sin logos de clientes (restricción) | `core/list` con `is-style-chips` |
| **S7b Escenarios** | **Pestañas** (si el tema exige WP ≥ 7.0 y el bloque Pestañas está en núcleo) o, por defecto, **acordeón de 3 elementos** con el primero abierto. Dentro de cada uno, un **mini flujo de 3 pasos** (D6b): Problema → Intervención → Resultado esperado, con flechas e icono por paso. El rótulo "Ejemplo ilustrativo" va visible en la cabecera de la sección y en cada panel | Son unas 300 palabras de apoyo, no críticas: encajan en el revelado progresivo. El flujo convierte 3 párrafos en un diagrama | `core/accordion` o `core/details`, `core/list` con `is-style-flujo` |
| **S7c Compromisos** | **Rejilla 3×2 de icono + título**, con la descripción de una línea en `body` 16 px y aire generoso. Sin bordes de tarjeta: solo el icono en un círculo `control` | 6 tarjetas con borde hacían ruido. El icono y el título bastan para escanear y el detalle sigue visible pero ligero | `core/group` de rejilla con `is-style-icono-titulo` |
| **S8 ¿Es para ti?** | **Comparativa de 2 columnas con peso distinto.** "Es para ti si" va en tarjeta `surface` con borde superior `accent` y iconos ✓. "No es para ti si" va sin tarjeta, en `text-muted`, con iconos ✕ en `border-strong`. El enlace a agencias va como botón secundario | El contraste visual de sí y no se entiende sin leer. El "sí" pesa más | `core/columns` con `is-style-comparativa` |
| **S9 FAQ** | **2 columnas:** izquierda fija (sticky) con el H2, una línea "¿Otra pregunta? Escríbeme por WhatsApp" y el enlace. Derecha, acordeón de 9 preguntas con el ancho de lectura correcto (unos 760 px). La FAQ de emergencias lleva el icono de teléfono | Aprovecha el espacio muerto y mantiene el canal de contacto a la vista | `core/columns` con `is-style-sticky-split`, `core/accordion` o `core/details` |
| **S10 CTA final** | Sin cambio de fondo. El titular pasa a `display` con un máximo de 18ch. Botón naranja + botón secundario de borde blanco. El bloque agencias va en una línea con flecha, separado por un divisor `/`. Se añade el motivo "<>" decorativo dibujado en trazo fino detrás (no el logo) | Ya funciona: solo se refuerza la escala | `core/group` con `is-style-banda-marca` |

### 4.2 Páginas clave

**Servicios (560)**
- **Cabecera:** H1, intro en `lead` y el aviso de alcance como chip con icono de documento.
- **Índice fijo lateral** (≥ 1024 px) con los 4 paquetes y los secundarios, y el elemento activo marcado (con JS mínimo y `aria-current`; sin JS, enlaces de ancla). En móvil, una barra de anclas horizontal con scroll-snap bajo la cabecera.
- **Cada paquete es una ficha de 2 columnas:**
  - izquierda fija: icono grande, nombre, resultado en `statement` pequeño, precio en `cifra` o `meta` y CTA;
  - derecha: rejilla de definición (Para quién, Problema, Qué incluye y Entregable), con "Qué incluye" como lista de checks.
  - Por qué: cada paquete responde a las mismas 4 preguntas, y la forma constante permite comparar sin tabla.
- **Operación Responsable:** la cobertura y los tiempos se muestran como la **escala de severidad D8** (4 barras Crítica, Alta, Media y Baja con su tiempo de primera respuesta como etiqueta). Son compromisos reales del copy, no métricas. Debajo va el aviso de emergencias de fin de semana con icono de teléfono, siempre visible.
- **Secundarios:** igual que en la portada S5b.
- **Cierre:** banda-marca con statement y CTA.

**Cómo trabajo**
- **Índice fijo** (TOC) en la columna izquierda en escritorio. La página es larga a propósito (es la página de prueba), así que la navegación es lo que la hace usable.
- **5 fases en línea de tiempo vertical con sticky scroll:** a la izquierda, el número de fase fijo y grande; a la derecha, "Qué hago" y "Qué recibes" como 2 bloques con etiqueta. Sustituye a la tabla en móvil. En escritorio se puede mantener la tabla como alternativa en `<details>` "Ver como tabla".
- **"Terminado":** checklist visual con iconos de check grandes.
- **Estándares:** rejilla 5 de icono + título.
- **Comunicación:** lista corta y el aviso de emergencias.
- **Checklist pública:** 5 grupos en acordeón (Secretos y accesos abierto). Las casillas son visuales y no interactivas (decisión UX vigente). Un contador por grupo, "4 puntos", en `meta`.
- **Informe y ADR de ejemplo:** **mockups de documento.** Una tarjeta "papel" (`surface` claro también en modo oscuro, solo dentro del mockup) con cabecera de documento, la etiqueta "Ejemplo ilustrativo. Datos ficticios." en la parte superior y la **tabla de semáforo con formas** (●, ◐ y ○ más el texto). El ADR va en mono del sistema con bloques "Contexto, Opciones, Decisión y Consecuencias". Por qué: enseñar el entregable es la prueba más fuerte que se puede dar sin clientes.
- **Alcance y límites:** acordeón por apartado (Alcance, Auditoría, Exclusiones, Límite de responsabilidad y Propiedad).
- **SLA:** tabla con la fila Crítica resaltada, más D8 y el aviso de fin de semana visible.
- **NDA:** 3 puntos con icono de candado.
- **FAQ y CTA.**

**Forward Deployed Engineer** (guía editorial)
- **Formato de artículo largo:** prosa de 68ch con TOC fijo a la izquierda y una barra de progreso de lectura fina en la parte superior (scroll-driven animation; con reduced motion, oculta).
- **"De dónde viene":** **mini línea de tiempo de 3 hitos sin logos de empresas** (los nombres van como texto, para no sugerir afiliación): inicios de la década de 2010, años recientes y hoy, más la fuente.
- **Comparativa:** la tabla del copy con la **fila FDE resaltada** (fondo `control` y borde izquierdo `accent`), encabezado fijo al hacer scroll y el **diagrama D1** encima como resumen visual. En móvil, filas como tarjetas apiladas.
- **Cita de contraste:** en `statement` con comillas grandes en `accent-text`.
- **Pilares:** franja de 3 con iconos. **FAQ:** acordeón. **CTA:** banda-marca.

**Sobre mí** (sin foto ni nombre propio)
- **Retrato tipográfico:** H1 grande y, a la derecha, una **tarjeta tipo `whoami`** en terminal con solo datos del copy: rol, experiencia de más de 10 años, base en Santo Domingo y remoto, e idioma. Lleva la etiqueta "ficha" y no es un ejemplo (son datos reales), así que no lleva el rótulo "ilustrativo".
- **Bio** en prosa de 64ch con **una cita destacada** extraída del propio texto ("el código es una parte pequeña del problema: lo difícil es que siga funcionando cuando llegan usuarios reales").
- **"Lo que hago":** 4 filas con icono.
- **Trayectoria:** **etapas cualitativas sin fechas** (Autodidacta → Soporte y gestión de TI → Gestión de proyectos de TI → Ingeniero responsable de producción), tomadas de la bio. No se inventan años.
- **Herramientas:** chips agrupados en Infraestructura, Seguridad, Web y Gestión, con logo monocromo donde exista en el set de §5.2. Sin barras de progreso.
- **CTA.**

**Contratar** (sin formulario en esta iteración)
- **Cabecera corta:** H1, subtítulo e intro en `lead`.
- **3 tarjetas de canal grandes como protagonistas:** Agendar una llamada, Escribirme por WhatsApp y Llamar. Cada una lleva icono de 32 px, título, una línea de qué esperar y el botón a ancho de tarjeta. Agendar lleva el único botón naranja. Los correos van en una línea debajo.
- **"Qué pasa después":** línea de tiempo horizontal de 3 pasos (patrón S6, sobre `bg`).
- **Canal directo:** tarjeta con lista de definición (zona horaria, modalidad y respuesta).
- **Aviso de emergencias:** con icono de teléfono y borde `accent-text`. **Notas de plazo y NDA** en `meta`.
- Por qué: es una página de decisión. Menos lectura y acciones grandes.

**Para agencias**
- **Hero partido:** H1 y subtítulo a la izquierda. A la derecha, el **diagrama D7 "Marca blanca"**: 3 círculos concéntricos o capas (Tu cliente → Tu agencia → GeboArt.Dev, detrás), con la línea de comunicación que pasa solo por la agencia.
- **Problema:** 3 tarjetas con icono.
- **Qué hago:** bento 2×2 (la tarjeta "Atención de incidentes" más ancha, con el aviso de fin de semana).
- **Marca blanca:** 4 garantías como checklist con icono de escudo.
- **Cómo empezamos:** línea de tiempo de 3 pasos.
- **Paquetes:** tabla de 2 columnas con icono por paquete.
- **FAQ** y CTA "Hablar de mi agencia".

**Proyectos (/portafolio/)**
- **Cabecera** sin KPI.
- **Filtros** como chips (ya existe el bloque `proyectos-filtro`).
- **Rejilla de marcos de navegador** de 2 columnas (patrón S7). La tarjeta completa es clicable a "Ver el sitio ↗", con un solo enlace.
- **Otros proyectos:** chips. **Canal directo** al final.

### 4.3 Blog (sin cambios de contenido)

- Tarjetas con imagen 16:9 y, si no hay imagen, el **motivo "/<>" sobre panel-plano** (no el logo).
- La categoría va como eyebrow con "/". El ritmo es de 3 columnas sin cambios de banda.

---

## 5. Recursos visuales

### 5.1 Iconografía: Lucide (ISC), autoalojada

- **Set:** [Lucide](https://lucide.dev/license), licencia ISC (algunos iconos derivados de Feather son MIT). No exige atribución, pero se incluye el archivo de licencia en `assets/icons/LICENSE` por buena práctica. Alternativa equivalente: Tabler Icons (MIT). **Se usa un solo set**, nunca se mezclan.
- **Entrega:** un **sprite SVG** autoalojado en el tema con solo los iconos usados (unos 35). Se referencia con `<use href="…/sprite.svg#icono">`. Sin librería JS ni CDN.
- **Estilo:** trazo de 1,5 px (Lucide trae 2 por defecto; se ajusta `stroke-width` en el sprite), extremos redondeados y `currentColor`.
- **Tamaños:** 20 px en línea, 24 px en tarjetas y 32-40 px en un círculo `control` de 56-64 px para las rejillas de icono + título.
- **Uso:** decorativos con `aria-hidden="true"`. Los botones que son solo icono llevan `aria-label` en español.
- **Edición:** el editor necesita poder elegir el icono. Recomendación para el arquitecto: un bloque dinámico pequeño `geboartdev/icono` (un atributo `nombre` con selector), igual que los bloques propios que ya tiene el tema (logo, menú…). [Probable: es la vía más limpia; la alternativa es una clase CSS con `mask-image`.]

Mapa propuesto (los nombres deben verificarse en lucide.dev al implementar, porque el set cambia entre versiones) [Probable]:

| Uso | Iconos |
|---|---|
| Síntomas | `server-crash`, `file-question`, `key-round`, `bell-off`, `receipt` |
| Rasgos FDE | `map-pin`, `badge-check`, `arrow-left-right`, `scale` |
| Pilares | `gauge` (Estable), `shield-check` (Segura), `layers` (Crecer) |
| Servicios FDE | `scan-search` (Auditoría), `shield` (Blindaje), `server-cog` (Despliegue), `life-buoy` (Operación) |
| Secundarios | `search` (SEO), `megaphone` (SEM), `shield-alert` (WEBSAFE) |
| Proceso | `stethoscope`, `list-ordered`, `git-branch`, `check-check`, `handshake` |
| Compromisos | `file-pen-line`, `clipboard-check`, `message-square-warning`, `lock-keyhole`, `folder-lock`, `undo-2` |
| Contacto | `phone`, `message-circle`, `mail`, `calendar`, `clock`, `globe` |
| Utilidad | `check`, `x`, `arrow-right`, `arrow-up-right`, `chevron-down`, `plus`, `sun`, `moon`, `circle-half` |

### 5.2 Logos de stack (tecnologías, no clientes)

- Logos monocromos de las tecnologías del copy (WordPress, PHP, JavaScript, TypeScript, Python, Docker, Linux, AWS y Cloudflare), en `text-muted` y a 20-24 px, **siempre acompañados del nombre en texto**. LLMs y RAG van como texto con icono genérico (`brain-circuit` o `database`), sin logo de proveedor.
- **Fuente propuesta:** Simple Icons, autoalojado y solo los SVG necesarios. [Probable: licencia CC0 para los SVG; las marcas siguen siendo de sus dueños. **Verificar la licencia y las guías de marca** de cada tecnología antes de publicar; si alguna lo prohíbe, se muestra solo el texto.]
- Patrón: **fila estática con wrap** (sin cinta animada). Es un uso nominativo de tecnologías con las que se trabaja, no logos de clientes, así que no choca con la restricción.

### 5.3 Diagramas e ilustraciones propios

**Principio técnico:** los diagramas con texto se construyen como **HTML semántico** (`ol`, `ul` o `dl`) con conectores en CSS, no como SVG con texto. Así son editables en el editor de bloques como listas, los traduce GTranslate, los leen los lectores de pantalla y cambian con los 3 modos por tokens. El SVG queda para lo puramente gráfico (líneas, retícula y formas) con `aria-hidden`.

| ID | Diagrama | Dónde | Construcción | Datos |
|---|---|---|---|---|
| D1 | **Hasta dónde llega cada uno:** una pista con 4 etapas y una barra por modelo; la del FDE llega a Producción con el punto naranja | Portada S3 y página FDE | `ol` de modelos con `--alcance: 1..4` y barra CSS | Cualitativo, del copy. Sin cifras |
| D2 | **Terminal + pipeline:** 3 líneas de check y 5 nodos (Repositorio → Pruebas → Seguridad → Despliegue → Monitoreo) | Hero | `core/group` `is-style-terminal` + `ol` | Con la etiqueta "Ejemplo ilustrativo" |
| D3 | **Tres capas:** 3 placas isométricas apiladas (Estable, Segura y Crecer) | Pilares (portada y FDE) | SVG decorativo + etiquetas HTML | Sin datos |
| D4 | **Escalera de servicios:** conector numerado 1 → 4 | Servicios | Pseudo-elementos CSS | Orden del copy |
| D5 | **Semáforo de informe:** tabla con formas ●, ◐ y ○ más texto | Cómo trabajo, ejemplo de informe | `core/table` `is-style-semaforo` | Datos ficticios del copy, rotulados |
| D6a | **Línea que se quiebra:** trazo de carga que sube y se corta, sin ejes ni números | S2, celda grande | SVG decorativo `aria-hidden` | Sin datos |
| D6b | **Mini flujo** Problema → Intervención → Resultado | Escenarios | `ol` `is-style-flujo` | Del copy, rotulado como ilustrativo |
| D7 | **Marca blanca:** capas Tu cliente / Tu agencia / GeboArt.Dev | Para agencias | HTML + CSS (círculos concéntricos) | Del copy |
| D8 | **Escala de severidad:** 4 barras de longitud decreciente con su tiempo de primera respuesta | Servicios (Operación) y Cómo trabajo (SLA) | `dl` con barras CSS | Compromisos reales del copy, "primera respuesta, no resolución" |
| D9 | **Retícula de plano de 32 px** con brillo Orient | Fondo de panel-plano | CSS `background` (sin imagen) | Decorativo |

Todas las líneas de diagrama usan `border-strong` (≥ 3:1 en los 3 modos, §3.2). El punto naranja marca "aquí estás" o "resultado" (en modo claro, `accent-text`).

### 5.4 Microinteracciones (todas respetan `prefers-reduced-motion`)

| Interacción | Comportamiento | Duración | Con `reduce` |
|---|---|---|---|
| Hover y foco en tarjeta | Borde `border-subtle` → `border-strong` y elevación de -2 px (modo claro: `shadow-md`) | 150 ms ease-out | Solo el cambio de borde, sin desplazamiento |
| Flecha de enlace "→" | Se desplaza 4 px a la derecha | 150 ms | Sin desplazamiento, con subrayado |
| `details` y acordeón | Icono "+" que gira 45° y contenido con `grid-template-rows 0fr→1fr` | 300 ms | Instantáneo |
| Terminal del hero | Las 3 líneas aparecen en secuencia una sola vez (60 ms entre líneas) después de `load` | 600 ms en total | Todas visibles desde el inicio |
| Línea de tiempo | La línea se dibuja según el progreso del scroll (`animation-timeline: view()` dentro de `@supports`) | Ligada al scroll | Línea completa estática |
| Pilares (sticky) | Se ilumina la capa de D3 del panel visible | Ligada al scroll | Las 3 capas iguales |
| Entrada de secciones | Fade de 16 px (antes 40 px), solo con la clase `js` y solo en S2-S9 | 500 ms | Sin animación (contenido visible por defecto, regla de MASTER §8) |
| Barra de progreso de lectura (FDE) | Fina, de 2 px, en `accent` | Ligada al scroll | Oculta |
| Cabecera | Al bajar 20 px: fondo `header` con desenfoque y altura de 80 → 64 px | 150 ms | Cambio instantáneo |
| Cambio de modo | Fundido de colores | 150 ms | Instantáneo |

Límites: **máximo 1 o 2 animaciones activas por pantalla** (MASTER §12). Sin parallax, sin contadores animados (no hay métricas que contar) y sin cursores personalizados. Las animaciones solo usan `transform` y `opacity` (INP y CLS). Se retira la cinta animada de tecnologías y, con ella, su botón de pausa.

---

## 6. Encaje con el block theme

- **Todo con bloques núcleo y estilos de bloque**, más 1 o 2 bloques dinámicos propios (`icono` y, si el arquitecto lo prefiere, `diagrama`).
- **Estilos de bloque nuevos propuestos:**
  - `core/group`: `is-style-bento`, `is-style-banda-superficie`, `is-style-banda-marca`, `is-style-terminal`, `is-style-navegador`, `is-style-tarjeta-destacada`, `is-style-tarjeta-compacta` e `is-style-icono-titulo`;
  - `core/list`: `is-style-timeline`, `is-style-flujo`, `is-style-chips`, `is-style-stack` e `is-style-diagrama-alcance`;
  - `core/columns`: `is-style-sticky-split` e `is-style-comparativa`;
  - `core/paragraph`: `is-style-statement` e `is-style-cifra`;
  - `core/table`: `is-style-semaforo` e `is-style-destacada`.
- **Bento:** el Grupo con layout `grid` y el span de columnas y filas en los hijos ya existe en el editor [Probable, desde WP 6.6]. Si no alcanza, el estilo `is-style-bento` fija las áreas por CSS.
- **Acordeón:** el tema declara `Requires at least: 6.8`. El bloque Acordeón es de 6.9, así que **por defecto se usa `core/details`** (`<details>` nativo, HV-FE-001). Si el dueño sube el mínimo a 6.9, se puede migrar a `core/accordion`. **Pestañas** solo si el mínimo sube a la versión que lo incluya en el núcleo. Si no, se usa el acordeón. Es una decisión del arquitecto y del dueño.
- **Patrones:** cada sección de §4 es un patrón del tema (ya existen unos 50). Se rediseñan los existentes con estos estilos. No hacen falta plantillas nuevas.
- **Rendimiento:** sin imágenes nuevas pesadas salvo las capturas de proyectos (AVIF/WebP con `width` y `height`). Diagramas en HTML y CSS. Sprite de iconos de unos 15-25 KB [Probable].

---

## 7. Checklist de calidad previa al handoff

- [x] Pre-flight hecho: Hipótesis Validadas (HV-FE-001 aplicada) y sin `perfil-marca.md`. Se avisa.
- [x] Concepto con tensión (prototipo frente a producción), promesa visual verificable y niveles Schwartz asignados.
- [x] Color solo con primitivas de MASTER; combinaciones nuevas con razón medida ≥ 4,5:1 (texto) y ≥ 3:1 (gráficos y componentes) en los 3 modos; prohibiciones explícitas (naranja sobre degradado, naranja claro como gráfico, Orient en oscuro).
- [x] Plus Jakarta Sans como única familia; tokens nuevos marcados para aprobación (H-02).
- [x] Logo: área de respeto de 2 veces el punto, mínimo de 120 px, sin opacidad ni marca de agua.
- [x] Sin agentes de IA, testimonios, clientes, logos de clientes ni métricas inventadas. Las únicas cifras son el 45 % de Veracode (verificado y citado), los precios y los tiempos de SLA (copy aprobado) y "más de 10 años" (copy).
- [x] Sin CDN: fuentes, sprite y logos de stack autoalojados.
- [x] Frontera ADR 009: no se reescribe copy. Los cambios de **posición o agrupación** del copy (apoyo del hero, "Qué hice" común en Proyectos) se señalan para el copywriter y el dueño.
- [x] Sin código de producción: solo nombres de estilos, tokens y comportamiento.

## 8. Decisiones que necesita el dueño

1. **Aprobar la dirección "Evidencia a la vista"** y los tokens tipográficos nuevos (`statement`, `lead`, `cifra`, y `display` a 700).
2. **Movimientos de copy sin reescritura:**
   - el párrafo "Apoyo" del hero pasa a S3;
   - "Qué hice" y "Qué puedes verificar" de los 3 proyectos se agrupan en una línea común.
   - Requieren el visto bueno del copywriter.
3. **Mínimo de WordPress:** se queda en 6.8 (acordeón con `<details>`) o sube a 6.9 o más (bloque Acordeón y, más adelante, Pestañas).
4. **Capturas de los 3 proyectos** (P-7 de UX). Sin ellas se usa el marco de navegador tipográfico.
5. **Logos de stack:** aprobar el uso de logos monocromos de tecnologías (Simple Icons, pendiente de verificar licencia y guías de marca) o quedarse solo con texto.
6. Crear `perfil-marca.md` del proyecto con este documento y MASTER como base.

**Siguiente paso:** con la aprobación, `ux-designer` actualiza los wireframes de UX §4 y MASTER (tokens nuevos), `architect` decide los estilos de bloque, el bloque `icono` y la versión mínima, y `frontend-dev` rediseña los patrones. Después, `qa-director` y `qa-engineer` verifican el contraste en los 3 modos, el comportamiento con reduced motion y las 0 menciones a agentes.

[[Proyectos/GeboArtDev/GeboArtDev]]
