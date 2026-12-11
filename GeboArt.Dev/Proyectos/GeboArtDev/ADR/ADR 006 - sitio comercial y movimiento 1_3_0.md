---
tipo: adr
proyecto: GeboArtDev
numero: 006
estado: PROPUESTO
fecha: 2026-12-11
autor: architect
complementa: [ADR 002, ADR 003, ADR 004, ADR 005]
version_tema: 1.3.0
version_plugin: 1.1.0
tags: [GeboArtDev, adr]
---

# ADR 006 - Sitio comercial y movimiento (tema 1.3.0 + plugin 1.1.0)

Proyecto: [[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev|Índice del proyecto]]
Insumos APROBADOS: [[Spec - sitio comercial y movimiento 1_3_0]] · [[UX - sitio comercial y movimiento 1_3_0]] · [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] v1.2 · [[Copy - sitio v4 escaneable]] §9 · [[Precios y plazos LATAM 2026-12]] (tabla revisada de precios no redondos, APROBADA el 2026-12-11) · contratos vigentes de [[ADR 002 - tema WordPress FDE]], [[ADR 003 - rediseno visual tema FDE]], [[ADR 004 - aprovechamiento WordPress 7_2]] y [[ADR 005 - plugin geboartdev-core]].

**Estado: PROPUESTO.** Requiere la aprobación del dueño (G0-006) antes de que empiece `frontend-dev`.

**Diagnóstico.** [Seguro] La 1.3.0 se puede hacer sin dependencias nuevas, sin CDN y dentro del presupuesto de JS (≤ 7 KB). Hay tres cambios de fondo:
1. Los precios "desde" y los plazos pasan a ser **datos del plugin**: se amplía `gad_ajustes` en `geboartdev-core` 1.1.0, con un esquema aditivo `ajustes.v2` y sin migración.
2. El movimiento usa **CSS nativo y un único `IntersectionObserver`** (aparición por tiempo, no ligada al scroll). Las View Transitions entre páginas son solo CSS y degradan a una navegación normal.
3. La portada pasa de 10 bandas a 8. Tres bandas se trasladan a /forward-deployed-engineer/ y /como-trabajo/, y la ficha de un proyecto gana **estado y sector** como metadatos del CPT.

Convenciones de rutas (iguales que en ADR 002-005): `<repo>`, `<tema>` = `<repo>/wp-content/themes/geboartdev/`, `<plugin>` = `<repo>/wp-content/plugins/geboartdev-core/`, `<tools>` = `<repo>/tools/theme/`, `<gen>` = `<tools>/gen/` y `<vault>`.

---

## 0. Pre-flight, grounding y hallazgos

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` contiene solo **HV-FE-001**: primitivas nativas Baseline antes que JS. Se aplica de forma directa: Popover API para el selector de modo, `IntersectionObserver` en lugar de librerías de revelado, View Transitions en CSS en lugar de un enrutador JS, y `<details>` sin cambios.
- [Grounding Memoria]: Se descarta la alternativa **GSAP/AOS/Swiper/Lenis para el movimiento y la franja** debido al aprendizaje histórico HV-FE-001 registrado el 2026-11-18 (primitivas nativas Baseline antes que dependencias JS; además MASTER §8 las prohíbe).
- [Grounding Memoria]: Se descarta la alternativa **patrón ARIA `menu` con `menuitemradio` y teclado programado para el selector compacto** por HV-FE-001 (2026-11-18). Se usa en su lugar un botón con `popover` nativo que contiene los radios nativos que ya existen, de modo que el navegador gestiona las flechas y Escape (§2.7).
- [Seguro] El repositorio no tiene un `CLAUDE.md` de proyecto con el stack. El stack lo fijan ADR 002-005: block theme sin build, PHP ≥ 8.2.35, WordPress ≥ 7.2, Node ≥ 20 solo para herramientas, sin CDN y sin depender de Yoast.
- [Seguro] En esta sesión el rol no tiene terminal: no se ejecutó Playground ni se midieron tamaños. Las cifras de presupuesto de la 1.2.x salen de las notas de implementación y de QA.

### 0.1 Hallazgos en el código (solo lectura)

| # | Hallazgo | Evidencia | Certeza |
|---|---|---|---|
| H1 | `gad_ajustes` solo tiene `precio_seo`, `precio_sem`, `pauta_sem` y `precio_websafe` (700/600/150/650). El saneado arranca de `ajustes_vigentes()`, que **descarta las claves que no están en los valores por defecto**: una clave nueva solo se guarda si se añade a los valores por defecto del plugin | `<plugin>/includes/ajustes.php` l. 18-54 y 79-81 | [Seguro] |
| H2 | Los precios usan `absint`, así que `-5` se guarda como `5` | `ajustes.php` l. 178-188 | [Seguro] |
| H3 | El tema lee con `array_merge( $defectos, $guardado )` sin `intersect`, y los valores por defecto del tema son una copia de los del plugin, igualada por prueba | `<tema>/inc/settings.php` | [Seguro] |
| H4 | Los bindings formatean `US$<n>` sin separador de miles. Ya existe el marcador `%telefono%`, que se sustituye en cualquier bloque | `<tema>/inc/bindings.php` l. 68-83 y 163-173 | [Seguro] |
| H5 | El CTA de la cabecera y del menú móvil es "Solicitar Auditoría" con `href="/contratar/"` fijo | `<tema>/parts/header.html` l. 20 y 42 | [Seguro] |
| H6 | La aparición `gad-entra` usa `animation-timeline: view()`, es decir, está **ligada al scroll** (lo contrario de la regla 7 de UX §7.1). La cabecera se compacta a partir de 20 px | `<tema>/assets/css/base.css` l. 223-228; `assets/js/theme.js` l. 78-88 | [Seguro] |
| H7 | Las imágenes de los proyectos salen de `assets/img/proyectos/manifest.json` (6 `captura-real` y 5 `interfaz-ilustrativa`), no de la Biblioteca de medios. No hay capturas de página completa ni variantes de 800 px | `manifest.json`; `inc/proyectos-imagenes.php` | [Seguro] |
| H8 | El CPT no tiene metadatos de estado ni de sector. /portafolio/ mezcla los vivos y los que están en desarrollo en un solo Query Loop con filtro `?tipo=` | `<plugin>/includes/proyectos.php`; `<gen>/paginas-a.mjs` l. 167-180 | [Seguro] |
| H9 | `budget.test.mjs` limita el CSS a **18 KB** gzip (el límite de 26 KB de ADR 003 nunca llegó a la prueba). Medido en la 1.2.0: CSS 14,9 KB y JS 2,9 KB (prueba del repo); QA, incluyendo el editor: 21,4 KB y 4,6 KB | `<tools>/tests/unit/budget.test.mjs` l. 14-26; [[Implementacion - tema 1_2_0 WordPress 7_2]]; [[QA - tema 1_2_0 WordPress 7_2]] | [Seguro] |
| H10 | `altura.spec.mjs` y `qa-rediseno.spec.mjs` tienen fijados los 10 ids de banda de ADR 003 §5.5 y los topes 7.500/12.000 | `<tools>/tests/integration/altura.spec.mjs` l. 6-20; `qa-rediseno.spec.mjs` l. 303-304 | [Seguro] |
| H11 | `<gen>/v23/portafolio-otros.php` l. 16 contiene los 6 nombres retirados. Hoy `paginas-a.mjs` solo usa el párrafo 1 de ese archivo, pero la fuente sigue en el repo | Grep | [Seguro] |
| H12 | Bloques `logo` y `selector-modo` registrados solo en PHP (`autoRegister: true`): el piloto C5 de ADR 004 está adoptado | `blocks/*/block.json` | [Seguro] |
| H13 | Site Kit instala la etiqueta de Google (`GT-…`). El tema no emite ningún evento de analítica | [[Perfil-Cliente]]; Grep sin coincidencias en `<tema>` | [Seguro] la ausencia en el tema. [Probable] `window.gtag` existe cuando Site Kit está activo |

### 0.2 Soporte de navegadores de las técnicas elegidas

| Técnica | Soporte | Certeza | Uso en 1.3.0 |
|---|---|---|---|
| `IntersectionObserver` | Baseline, ampliamente disponible | [Seguro] | M1 y pausa de la franja fuera de pantalla |
| Transiciones y `@keyframes` en `transform`/`opacity` | Universal | [Seguro] | M2, M3, M4, M5, M7 y M8 |
| Popover API (`popover`, `popovertarget`) | Baseline 2024 (Chrome 114, Safari 17, Firefox 125) | [Seguro] | Selector de modo compacto |
| `inert` | Baseline 2023 | [Seguro] | Copia visual de la franja |
| View Transitions de mismo documento (`startViewTransition`) | Baseline, disponible desde octubre de 2025 (Firefox 144) | [Seguro] ([web.dev](https://web.dev/blog/same-document-view-transitions-are-now-baseline-newly-available)) | M10 (Could) |
| View Transitions entre documentos (`@view-transition`) | Chrome/Edge 126+ y Safari 18.2+; Firefox **parcial o sin soporte** | [Probable] ([caniuse](https://caniuse.com/cross-document-view-transitions), [Bugzilla 2001878](https://bugzilla.mozilla.org/show_bug.cgi?id=2001878)) | M9 (Could). Sin soporte, la navegación es normal |
| `animation-timeline: view()` | Chrome 115+, Safari 26; Firefox detrás de una bandera | [Probable] | **Se retira de la aparición M1.** Se conserva en los diagramas existentes de FDE, sin cambios |
| `::details-content` + `interpolate-size` | Chromium; resto parcial | [Probable] | M6 dentro de `@supports`. Sin soporte, la apertura es instantánea |
| Texto alternativo en `content` (`content: "x" / ""`) | Chrome, Safari 17.4+ y Firefox 128+ | [Probable] | Etiquetas visuales de la tabla en móvil, sin duplicar la lectura |

---

## 1. Contexto

**Historias cubiertas:** HU-01 a HU-13 y NF-01 a NF-11 de la spec 1.3.0 (todas las Must; Should: HU-07, HU-10 E3 y E4; Could: HU-10 E5 y E6).

**Respuestas del orquestador a UX §15 (vinculantes para este ADR):**

| # | Pregunta | Respuesta | Efecto en este ADR |
|---|---|---|---|
| R1 | Formato de moneda | `US$2,490` (coma de miles) | Una sola función de formato en el tema (§5.2). Se aplica también a SEO, SEM y WebSafe |
| R2 | Sector de los 6 vivos | Lo verifica `frontend-dev` leyendo cada sitio público (solo GET) y lo guarda en el manifest y en la meta. No se inventa | Meta `gad_sector` (§5.3) y campo `sector` del manifest (§5.4); tarea F2 |
| R3 | App móvil | Se publica con precio (US$11,990) | Valor por defecto `precio_app_movil = 11990` |
| R4 | Paquetes de Inicio | Sitio web profesional, App web / MVP, Auditoría de Producción y Operación y mantenimiento. El resto va en Servicios | Patrón `portada-paquetes` con 4 tarjetas ligadas a `sitio`, `app_web`, `auditoria` y `operacion` |
| R5 | Capturas de página completa | Playwright sobre los sitios públicos vivos (solo lectura), WebP, dentro del presupuesto. Si un sitio no lo permite, esa tarjeta no tiene recorrido | Script F3 y presupuesto de imagen (§2.10) |
| R6 | Contraste durante animaciones | Lo decide el arquitecto | Método de QA en §2.6 |

**Lo que no cambia:** arquitectura de ADR 002 (block theme, `theme.json` como fuente única de tokens, 3 modos por `data-theme`), migas y JSON-LD de ADR 004, separación datos/presentación de ADR 005 (el tema solo lee `gad_ajustes`), carga especulativa `prefetch` + `moderate`, `core/details` para el revelado, sprite de Lucide y compuertas G1-G4.

---

## 2. Decisión

### 2.1 Alcance y versiones

| Paquete | Versión | Tipo SemVer | Motivo |
|---|---|---|---|
| Tema `geboartdev` | **1.3.0** | Menor | Patrones, estilos, bloque `collage`, bindings y JS nuevos. Compatible con el contenido existente (los estilos retirados se quedan como alias) |
| Plugin `geboartdev-core` | **1.1.0** | Menor | 20 claves nuevas en `gad_ajustes` y 2 metas nuevas en `gad_proyecto`. Es aditivo: no hay migración ni se renombra nada |

Compatibilidad cruzada:
- **Tema 1.3.0 con plugin 1.0.0:** funciona con los valores por defecto aprobados, pero el dueño no puede editar los precios nuevos (el saneado de 1.0.0 descarta las claves nuevas, H1). El tema muestra un aviso en wp-admin (`manage_options`): "Actualiza GeboArt.Dev Core a 1.1.0 para editar precios y plazos de paquetes." La comprobación es `version_compare( \GeboArtDev\Core\VERSION, '1.1.0', '<' )`, protegida con `defined()`.
- **Tema 1.2.2 con plugin 1.1.0:** sin efectos. El tema viejo ignora las claves nuevas.

### 2.2 Precios y plazos: dónde viven (HU-03, HU-13)

**Decisión: en `gad_ajustes` del plugin, como claves planas `precio_<id>` y `plazo_<id>`.** El dueño los edita en Ajustes > GeboArt.Dev sin desplegar código, y el cambio se ve a la vez en Inicio y en Servicios (HU-03 E4).

Justificación:
- [Seguro] Cumple la enmienda D1 de ADR 005: precios y contacto son datos, no presentación, y se rellenan antes de activar el tema.
- [Seguro] Las claves planas aprovechan la combinación por defecto de nivel superior del tema (H3), así que una opción guardada sin las claves nuevas recibe los valores por defecto. Una estructura anidada (`paquetes.<id>.precio`) obligaría a duplicar la combinación especial que hoy solo tiene `redes`, en dos paquetes distintos.
- [Seguro] Sigue la convención que ya existe (`precio_seo`).
- [Seguro] El nombre, el público, el resultado y el texto del botón de cada paquete son **contenido de página**, editables en el editor de bloques (HU-13 E1). En Ajustes solo van las cifras y los plazos: así se evita tener dos fuentes de texto.

**Catálogo de paquetes.** Los ids son estables y los valores por defecto coinciden con la tabla APROBADA, tanto en el plugin como en el tema:

| id | Paquete (texto de referencia) | `precio_<id>` por defecto (USD) | Unidad fija | `plazo_<id>` por defecto | Ancla en Servicios | En Inicio |
|---|---|---|---|---|---|---|
| `auditoria` | Auditoría de Producción | 890 | — | 5-10 días hábiles | `#auditoria` (se conserva) | Sí |
| `blindaje` | Blindaje | 2490 | — | 2-6 semanas | `#blindaje` (se conserva) | No |
| `sitio` | Sitio web profesional | 2490 | — | 4-8 semanas | `#sitio-web` | Sí |
| `tienda` | Tienda en línea | 4490 | — | 6-10 semanas | `#tienda` | No |
| `app_web` | App web / MVP | 7990 | — | 6-12 semanas (fase 1) | `#app-web` | Sí |
| `app_movil` | App móvil | 11990 | — | 8-16 semanas (fase 1) | `#app-movil` | No |
| `ia` | IA en producción | 5990 | `/ciclo` | 4-12 semanas | `#despliegue` (se conserva por los enlaces entrantes) | No |
| `operacion` | Operación y mantenimiento (ver §9, punto 2) | 890 | `/mes` | Alta en 1-2 semanas | `#operacion` (se conserva) | Sí |
| `agencias` | Marca blanca para agencias | 1490 | `/mes` | Inicio en 1-2 semanas | /para-agencias/ | No |
| `emergencia` | Emergencia puntual | 349 | — | Según disponibilidad | `#emergencia` | No |

Mensualidades vigentes: `precio_seo` pasa de 700 a **690** y `precio_sem` de 600 a **590** (tabla aprobada). `pauta_sem` (150) no se modifica. `precio_websafe` sigue en **650** hasta que el dueño decida (Precios, "WebSafe sigue pendiente").

**Reglas:**
- `precio_<id> = 0` significa "no publicado". La tarjeta y la ficha muestran el texto de respaldo que fija el patrón ("Precio fijo tras llamada inicial"), la tabla muestra "A cotizar" y la etiqueta "Desde" se oculta. Nunca se muestra "US$0", "US$" suelto ni una cifra provisional (HU-03 E3).
- Si `plazo_<id>` está vacío, la línea de plazo de la tarjeta se omite y la tabla muestra "Se confirma por escrito".
- **Formato único:** `US$` + número entero con coma de miles (`US$2,490`, `US$11,990`, `US$890/mes`, `US$5,990/ciclo`). Lo produce una única función del tema; el plugin guarda enteros.
- **Mensaje de WhatsApp por paquete:** el importe sale del mismo campo que el precio visible (regla H-06 de ADR 002).

**Cómo llegan los valores a la página:**

```mermaid
flowchart LR
  A["Ajustes > GeboArt.Dev<br/>(plugin 1.1.0, manage_options + nonce)"] -->|"gad_ajustes (ajustes.v2)"| B[("wp_options")]
  B --> C["Tema: gad_ajustes()<br/>valores por defecto = copia del plugin"]
  C --> D["Bindings geboartdev/ajustes<br/>paquete_id_precio · _desde · _plazo · wa_paquete_id · cta_primario_url"]
  C --> E["Marcadores en render_block<br/>%precio:id% · %plazo:id% · %telefono%"]
  D --> F["Tarjetas de Inicio y fichas de Servicios<br/>(core/paragraph, core/button)"]
  E --> G["Tabla comparativa (core/table)<br/>y prosa de FAQ"]
  B --> H["drift-check v3 (solo lectura)<br/>compara con fixtures/precios-aprobados.json"]
```

- **Bindings** (párrafos, encabezados y botones): el editor muestra el valor real (`editor-bindings.js` ya recorre `gad_binding_claves()`) y la clase `gad-si-vacio` oculta "Desde" o el plazo cuando no hay dato.
- **Marcadores** (celdas de `core/table` y prosa): [Probable] Block Bindings no admite las celdas de `core/table`. Se amplía el filtro de `%telefono%` (H4) con `%precio:<id>%` y `%plazo:<id>%`, solo con ids del catálogo. Un marcador con un id desconocido se deja tal cual y la prueba estática falla si aparece en un patrón.

### 2.3 Proyectos: estado, sector y capturas (HU-04, HU-12)

- **Estado y sector son datos del CPT (plugin 1.1.0):** meta `gad_estado` (`vivo`, `en_desarrollo` o `retirado`) y meta `gad_sector` (texto ≤ 40). El dueño puede retirar un sitio el día de publicar sin desplegar (HU-04 E5, HU-13).
- **Consultas:** `query_loop_block_query_vars` (en `inc/query-filters.php`) añade `meta_query gad_estado = vivo` a los Query Loop con la clase `gad-proyectos-vivos`, y `= en_desarrollo` a los que tienen `gad-proyectos-desarrollo`. **Sin estado no hay portada:** un proyecto sin la meta no aparece en ninguna de las dos rejillas.
- **Portada:** muestra los 6 vivos ordenados por `menu_order`. Los 2 primeros son las tarjetas grandes (por CSS, `:nth-child`); el dueño elige cuáles cambiando el orden. No hace falta una meta "destacado".
- **Sección vacía:** una banda con la clase `gad-si-sin-proyectos` no se pinta si no hay ningún proyecto vivo publicado, o si el CPT no existe porque el plugin está inactivo (UX §6; HU-13 E2). La comprobación es una consulta de conteo en el filtro de render.
- **Retirados (HU-12):** se marcan `gad_estado = retirado` y pasan a `draft` con `seed-projects.mjs --sincronizar` (§5.9), que es reversible. **No se borran** sin la confirmación del dueño (§9, punto 4).
- **Fuente de los nombres retirados:** se borra la línea 16 de `<gen>/v23/portafolio-otros.php` (H11) y los 6 nombres entran en `fixtures/forbidden.json` como lista `retirados`, que se aplica a `<tema>`, `<plugin>`, `<gen>`, `migrate/recipes` y el manifest.
- **Capturas** (manifest v2, §5.4):
  - `escritorio` (1440×900, existe).
  - `escritorio_800` (nueva, 800×500, para `srcset`; el LCP en móvil no debe bajar la imagen de 1440).
  - `completa` (nueva, 800 px de ancho, alto ≤ 6.000 px, para el recorrido M3).
  - Se generan con Playwright solo con GET, sin iniciar sesión, sin enviar formularios y sin aceptar consentimientos. Los avisos de cookies y los widgets de chat solo se ocultan con CSS inyectado en el navegador local, que no altera el sitio remoto.
  - Si el sitio bloquea la captura o la página completa supera los límites, no se genera `completa` y la tarjeta queda sin recorrido (R5).
- **Sector (R2):** `frontend-dev` lee la portada pública de cada uno de los 6 sitios (solo GET) y deja el sector en el manifest (`sector`) y en la carga de `--sincronizar`, con la URL y la fecha de verificación en la nota de implementación. Las propuestas de UX (Salud · Industria · Construcción · Gestión de cartera · Pagos · Educación en línea) son solo hipótesis que hay que confirmar. Si un sitio no deja clara su actividad, el campo queda vacío y la tarjeta muestra solo el nombre.

### 2.4 Movimiento: técnica por pieza (HU-10)

Regla general: todo movimiento se declara dentro de `@media (prefers-reduced-motion: no-preference)`. El estado por defecto es el **final y visible**. Solo se animan `transform`, `opacity` y `clip-path`, y se usan los tokens `mov-*` de MASTER §8.1, que se añaden a `theme.json` en `custom.gad.motion.*` (solo se consumen como `var()`).

| ID | Pieza | Técnica elegida | Sin soporte / sin JS | Con `reduce` | JS |
|---|---|---|---|---|---|
| M1 | Aparición de bloques (Must) | **`IntersectionObserver` único** (umbral 0,15) que añade `is-visible` una sola vez; transición CSS de 500 ms (`mov-entrada`) y escalonado de 36 ms (≤ 6 hijos) | Visible (el estado oculto solo existe si `theme.js` puso `html.gad-mov`) | Nada se oculta ni se mueve | ≈ 0,4 KB |
| M2 | Hover y foco de tarjeta (Must) | Transición CSS con `:hover` (dentro de `@media (hover: hover)`) y `:focus-within`/`:focus-visible`, con el mismo efecto | Igual, sin transición | Solo borde, `mov-estado` (150 ms) | 0 |
| M3 | Recorrido de captura (Should) | Transición CSS de `transform` en 6 s sobre `<picture>`. La captura `completa` solo se sirve con `<source media="(min-width: 1024px) and (hover: hover) and (pointer: fine)">` y `loading="lazy"`. El desplazamiento usa unidades de contenedor del marco | Captura de viewport estática | Estática; además la fuente `completa` lleva `prefers-reduced-motion: no-preference` en su `media` y ni siquiera se descarga | 0 |
| M4 | Franja de tecnologías (Must) | `@keyframes` lineal en la pista (`translateX`) más una copia clonada por JS (§2.5) | Lista estática con salto de línea | Lista estática, sin botón | ≈ 0,6 KB |
| M5 | Cabecera compacta (Should) | `theme.js` cambia `is-scrolled` a partir de **80 px** (hoy 20). El fondo pasa de 80 a 64 px con `transform: scaleY()` en un pseudoelemento. La caja de la cabecera fija no cambia, así que no hay desplazamiento de contenido. El logo no se transforma, no cambia de opacidad ni de escala | Cabecera de 80 px | Cambio instantáneo | Solo el umbral |
| M6 | Acordeones (Should) | `::details-content` + `interpolate-size` dentro de `@supports` (lo que ya existe, ajustado a `mov-acordeon`) | Instantáneo | Instantáneo | 0 |
| M7 | Botones | CSS (`:active` con `scale(.98)`, flecha +4 px) | Igual | Solo color | 0 |
| M8 | Menú móvil | `<dialog>` existente con `@starting-style`/opacidad | Instantáneo | Opacidad ≤ 150 ms | 0 |
| M9 | Transición entre páginas (Could) | **`@view-transition { navigation: auto; }` en CSS**, dentro de `no-preference`, con un fundido de raíz de 220 ms. La cabecera lleva `view-transition-name: gad-cabecera` con `animation: none` en su par viejo/nuevo, así que no hay fundido y el logo no cambia de opacidad | Navegación normal (Firefox) | Sin transición | 0 |
| M10 | Transición de modo (Could) | `document.startViewTransition()` alrededor del cambio de `data-theme`, solo si la función existe y hay `no-preference`. La cabecera está excluida igual que en M9 | Cambio instantáneo | Instantáneo | ≈ 0,15 KB |

**Decisión sobre la aparición (M1):** se **retira** `animation-timeline: view()` de `gad-entra` (H6). Se mantiene el nombre de clase `gad-entra` como gancho para no tocar el contenido de las demás páginas, pero la implementación pasa a ser por tiempo.
- [Seguro] Una animación ligada al scroll no cumple "≤ 500 ms" (HU-10 E1) ni la regla 7 de UX §7.1, porque depende de la velocidad a la que el usuario desplaza.
- [Especulando] Los disparadores por scroll de CSS (`animation-trigger`) evitarían el JS, pero no son Baseline. Se reevaluará cuando lo sean.

**Garantías de M1 (no negociables):**
1. El estado inicial oculto usa solo `opacity: 0` y `transform`. **Prohibido** usar `visibility: hidden`, `display: none`, `content-visibility`, `aria-hidden`, `inert` o `hidden` para revelar: el texto sigue en el árbol de accesibilidad.
2. Al iniciar, los elementos que ya están en el viewport no se ocultan nunca. El H1 y la captura LCP no llevan `gad-entra`.
3. Un `focusin` sobre un elemento todavía oculto lo revela al instante (evita el foco invisible). `beforeprint` revela todo.
4. Si `IntersectionObserver` no existe, no se añade `html.gad-mov` y todo queda visible.
5. Límite de 2 animaciones activas a la vez: un grupo escalonado cuenta como una y la franja como otra. Ninguna otra animación en bucle.

### 2.5 Franja de tecnologías con pausa accesible (HU-05, D4)

- **Marcado** (patrón `portada-tecnologias`): `core/group` con la clase `gad-cinta` que contiene el rótulo, un `core/group` vacío con la clase `gad-cinta__acciones` (el hueco del botón) y una única `core/list is-style-cinta`. Es texto, sin logos, sin enlaces y sin elementos enfocables. El dueño edita el orden y la lista en el editor.
- **Sin JS o con `reduce`:** se ve la lista estática completa con salto de línea y sin botón (MASTER §8.2). No hay ningún botón en el HTML del servidor.
- **Con JS y `no-preference`:** `theme.js` hace lo siguiente.
  1. Si una copia de la lista es más estrecha que el contenedor, no anima y la deja estática.
  2. Si no, clona la lista una vez con `aria-hidden="true"` e `inert` (el lector anuncia cada tecnología una sola vez, HU-05 E3) y fija `--gad-cinta-duracion` = ancho de una copia ÷ 40 px/s (`mov-cinta`).
  3. Crea un `<button type="button" aria-pressed="false">` con el icono `pause` y el texto visible "Pausar". Al pulsarlo cambia a `aria-pressed="true"` con el icono `play` y el texto "Reanudar". Mide 44×44 como mínimo, va dentro de `gad-cinta__acciones` (fuera de la pista) y con menos de 390 px puede mostrar solo el icono con `aria-label`.
  4. Pausa: por CSS con `:hover` y `:focus-within` de la franja, por el atributo `data-pausada` del botón y por `data-fuera` cuando la franja sale del viewport (el mismo `IntersectionObserver` de M1).
  5. [Probable] Los navegadores no pintan las animaciones de una pestaña oculta, así que no se añade `visibilitychange`.
- **Sin máscara de fundido** en los bordes (MASTER §8.2-6). La pista se recorta con `overflow: clip` y no provoca scroll horizontal a 320 px.
- **WCAG 2.2.2:** se cumple con el botón visible y la pausa por hover y por foco. La franja es la única animación en bucle de más de 5 s.

### 2.6 Contraste durante las animaciones: método de QA (R6, NF-01)

El criterio de la spec ("estado inicial y final de cada animación") se aplica así. QA lo deja escrito en su informe.

| # | Qué se mide | Cómo | Umbral |
|---|---|---|---|
| C1 | **Estado final** de todo el contenido | axe (`wcag2a/aa`, `wcag21a/aa`) y `contraste.spec` en dos pasadas por página y modo: **(a)** `reducedMotion: 'reduce'`; **(b)** `no-preference`, tras recorrer la página hasta el final, terminar con `getAnimations().forEach(a => a.finish())` y esperar 600 ms | 0 violaciones; texto ≥ 4,5:1 (≥ 3:1 si es grande); gráficos ≥ 3:1 |
| C2 | **Estados interactivos** (hover y foco de tarjetas, filas de tabla, botones, botón de pausa y selector) | Forzar `:hover` y `:focus-visible` con Playwright y calcular las parejas de UX §10 desde los colores computados | Igual que C1 |
| C3 | **Estado inicial (antes de revelar)**: el texto no queda oculto para los lectores de pantalla | Con `no-preference` y antes de desplazar: cada elemento con `gad-entra` tiene `visibility` distinta de `hidden` y `display` distinta de `none`, ni él ni sus ancestros tienen `aria-hidden` ni `inert`, y su texto aparece en el árbol de accesibilidad (`getByRole`/`toHaveAccessibleName` sobre sus encabezados y enlaces). La única diferencia permitida respecto al estado final es `opacity` y `transform` | 100 % |
| C4 | **Contenido que nunca se anima** | H1 del hero, captura LCP y logo: `opacity` computada = 1 en `DOMContentLoaded` y en `load`, y `getAnimations()` vacío sobre ellos | 100 % |
| C5 | **Franja** | Contraste de `text-muted` sobre la banda medido con la franja pausada (botón). Comprobación de que no hay máscara (`mask-image: none`) | ≥ 4,5:1 |
| C6 | **Transición intermedia** (≤ 500 ms de M1, ≤ 300 ms de M9/M10) | No se mide como "estado": [Probable] 1.4.3 se evalúa sobre la presentación en reposo, y estas transiciones son momentáneas, no las inicia un control y no contienen información que no esté en el estado final. Interpretación registrada; si el dueño o QA la rechazan, la palanca es quitar `opacity` de M1 y dejar solo `transform` | — |

### 2.7 Cabecera, menú "Agencias" y selector compacto (HU-08, HU-11)

- **Menú:** "Agencias" → /para-agencias/ se añade como elemento del menú clásico de la ubicación `cabecera` (Main, id 5), que el dueño edita en Apariencia > Menús (HU-11 E2). Orden: Servicios · Proyectos · Agencias · Cómo trabajo · Blog · Sobre mí. **Enmienda a ADR 002 §2.6.6:** se permite añadir este único elemento en G2, y lo añade el dueño. En Playground, `seed.php` lo añade para las pruebas. Requisito: /para-agencias/ (borrador 8151) tiene que estar publicada antes de G2 para que responda 200.
- **CTA de la cabecera y del menú móvil:**
  - Texto "Escribir por WhatsApp". Entre 640 y 1279 px se muestra "WhatsApp", ocultando visualmente "Escribir por " sin quitarlo del nombre accesible (cumple 2.5.3: el texto visible está dentro del nombre).
  - `url` vinculada a `cta_primario_url` (§5.2), con cascada WhatsApp → agenda → /contratar/ (UX F1).
  - Clases de evento `gad-ev-whatsapp gad-ubic-cabecera`.
  - Se elimina el `href="/contratar/"` fijo (H5).
- **Selector de modo compacto:** atributo nuevo `variante` (`lista` | `compacto`, por defecto `lista`, compatible hacia atrás) en `geboartdev/selector-modo`.
  - `compacto` pinta un `<button popovertarget>` de 44×44 con el icono del modo activo y `aria-label="Modo de color: <modo>"`, y un `<div popover>` con el `fieldset` de 3 radios que ya existe.
  - Flechas, Espacio, cierre al hacer clic fuera y Escape los gestiona el navegador, que también devuelve el foco al botón [Probable, comportamiento del popover con invocador; T1 lo comprueba].
  - El popover se coloca con `position: fixed` bajo la cabecera, sin anchor positioning.
  - La cabecera usa `compacto` y el panel móvil, `lista` (radiogroup).
  - Persistencia y `localStorage` sin cambios (ADR 002 §5.5).
- **Puntos de corte:** menú de texto completo a partir de 1280 px; por debajo, botón "Menú" + selector + CTA corto (UX §4.4).

### 2.8 Patrones, plantillas y traslados (HU-01 a HU-09, HU-12)

**Inicio (receta `168-inicio.json`, 8 patrones en este orden):**

| # | Patrón | Origen | Id de banda (contrato §5.8) |
|---|---|---|---|
| B1 | `portada-hero` (reescrito: H1 y subtítulo de la variante A, 2 CTA y la fila de confianza, más el bloque `geboartdev/collage`) | Copy §9.1 A | `inicio` |
| B2 | `portada-enrutador` (nuevo: 3 `core/group is-style-tarjeta-ruta` con enlace estirado) | Copy §9.2 | `que-necesitas` |
| B3 | `portada-tecnologias` (nuevo, §2.5) | Copy §2.7 | `tecnologias` |
| B4 | `portada-paquetes` (nuevo; sustituye a `portada-oferta`): 4 `is-style-tarjeta-paquete`, fila de presencia mensual, parte `aviso-emergencias-corto` y CTA primario | Copy §9.3 y UX B4 | `paquetes` |
| B5 | `portada-proyectos` (nuevo; sustituye a `portada-prueba`): Query Loop `gad-proyectos-vivos` (6), nota "no implican respaldo" y enlace a /portafolio/ | Copy §9.4 (sin la línea "En desarrollo") | `proyectos` |
| B6 | `portada-pasos` (nuevo; sustituye a `portada-proceso` y `portada-encaje`): 3 pasos y 6 etiquetas de compromisos | Copy §9.5 | `como-empezamos` |
| B7 | `faq-portada` (reescrito: 5 preguntas cerradas; la de precio usa marcadores) | Copy §9.6 | `preguntas` |
| B8 | `banda-cta` (reescrito: WhatsApp primario, agenda secundaria, teléfono) | Copy §9.7 | `contacto-final` |

**Servicios (receta `560-servicios.json`), en orden:**
- **S1:** cabecera.
- **S2:** tabla comparativa. Son **4 `core/table is-style-comparativa`**, una por grupo (Construir, Producción e IA, Operar, Agencias), cada una con su `caption` y el mismo `thead`. Visualmente se ven como una sola tabla: el `thead` de las tablas 2-4 se oculta solo a la vista y sigue disponible para el lector. Las cifras salen de los marcadores.
- **S3:** 9 fichas, con las anclas de §2.2.
- **S4:** SLA con el aviso de emergencias, la única vez en la página.
- **S5:** presencia digital.
- **S6:** cierre.

Se retira el índice `is-style-indice` de Servicios, porque la tabla ya hace de índice. El índice sigue en FDE.

- **Tabla en < 768 px** (filtro de render, §5.6):
  - Cada `td` recibe `data-etiqueta` con el texto de su `th` de columna, y CSS lo pinta con `content: attr(data-etiqueta) / ""` para que el lector no lo lea dos veces.
  - El filtro añade también los roles explícitos `table`, `rowgroup`, `row`, `columnheader` y `cell`. Así se conserva la semántica cuando las celdas pasan a `display: block` [Probable: Safari pierde la semántica de tabla con `display` cambiado].
  - Sin scroll horizontal.
- **Por qué 4 tablas y no una con filas de grupo:** [Especulando] `colspan` en las celdas del cuerpo de `core/table` no está garantizado en el editor. Además, los `caption` dan un nombre de grupo accesible sin ARIA adicional.

**/portafolio/ (receta `2063-portafolio.json`):**
- H1 "Proyectos".
- Bloque 1 "Sitios publicados": Query Loop `gad-proyectos-vivos` en 2 columnas con recorrido.
- Bloque 2 "En desarrollo": Query Loop `gad-proyectos-desarrollo` en 3 columnas, sin enlace externo, sin recorrido y con el pie "Interfaz ilustrativa del proyecto en desarrollo" que ya genera el manifest.
- Cierre.
- Se quitan de la plantilla el filtro `geboartdev/proyectos-filtro` y el título "Proyectos que puedo mostrar públicamente". El bloque sigue registrado para que el contenido antiguo no se rompa.

**Traslados (sin rediseñar las páginas de destino; los bloques se añaden al final del contenido actual):**

| Sale de Inicio | Destino (receta) | Forma |
|---|---|---|
| Problema (`portada-problema`, con la cifra 45 % y su límite) | /forward-deployed-engineer/ (`nueva-forward-deployed-engineer.json`) | Patrón sin cambios de texto. La cifra 45 % queda **solo** aquí |
| ¿Qué es un FDE? (`portada-fde`) | /forward-deployed-engineer/ | Se fusiona con "Qué hace" (`#que-hace`) sin repetir frases |
| Pilares (`portada-pilares`) | /forward-deployed-engineer/ | Patrón sin cambios |
| Escenarios (con el rótulo "Ejemplo ilustrativo") | /como-trabajo/ (`nueva-como-trabajo.json`), ancla `#escenarios` | `details` "Ver 3 escenarios típicos" |
| Frases de los 6 compromisos | /como-trabajo/, ancla `#compromisos` | `details` "Ver los seis compromisos" |
| ¿Es para ti? | /como-trabajo/ `#para-ti`; la fila de agencia va a /para-agencias/ | Lista comparativa existente |
| Preguntas que no caben en las 5 de Inicio | /como-trabajo/ | FAQ cerrada |
| Presencia digital completa | /servicios/#presencia-digital | `details` "Ver qué incluye" |

- **Enlaces internos:** las anclas que salen de la portada (`/#servicios`, `/#escenarios`, `/#compromisos`, `/#para-ti` y `/#presencia-digital`) se reescriben a su destino nuevo en patrones, partes y recetas. La prueba de anclas (§7.2) falla si un `href` interno apunta a un ancla que no existe. Los elementos de menú guardados en la base de datos que apunten a `/#…` los revisa el dueño en G2, con la lista que da `drift-check` (`ancla-inexistente`).
- **Partes nuevas:** `parts/aviso-emergencias-corto.html` (19 palabras, con el texto largo literal en `details` "Ver condiciones"). Como máximo 1 por página (prueba).
- **Patrones que dejan de usarse en todas las recetas** (`portada-oferta`, `portada-proceso`, `portada-prueba` y `portada-encaje`): se eliminan del tema y de `<gen>`, siguiendo la regla de ADR 003 §2.7. `portada-problema`, `portada-fde` y `portada-pilares` se conservan porque los usa FDE.
- **Prohibiciones del contenido** (pruebas §7): el hero no contiene "WordPress" ni "Forward Deployed Engineer". No hay métricas, testimonios ni logos de clientes. No hay contadores. Las 0 cadenas de agentes de IA de `forbidden.json` se mantienen.

### 2.9 Analítica (HU-02 E4, HU-08 E3)

- **Un único receptor delegado en `theme.js`** (`click` en `document`, fase de captura). Lee las clases `gad-ev-<evento>` y `gad-ubic-<ubicación>` del enlace pulsado o de su ancestro más cercano, porque `core/button` admite clases desde el editor pero no atributos `data-*`.
  - Si existe `window.gtag`, llama a `gtag('event', nombre, parámetros)` con `transport_type: 'beacon'`.
  - Si no, y si existe `window.dataLayer`, añade `{ event: nombre, …parámetros }`.
  - Si no hay ninguno de los dos, no hace nada.
  - Nunca llama a `preventDefault`, no carga ningún script de terceros (NF-05) y no envía datos personales.
- Eventos y parámetros en §5.7. La recepción real en GA4 (DebugView) la comprueba el dueño después de publicar (§9).

### 2.10 Presupuestos

| Recurso | 1.2.x (medido) | **1.3.0** | Justificación |
|---|---|---|---|
| JS propio total (en línea + `theme.js`), gzip | 2,9 KB | **≤ 7 KB** (estimado: ≈ 4,6 KB) | +0,4 (M1) + 0,6 (franja) + 0,3 (eventos) + 0,15 (M10) + 0,2 (selector y cabecera) [Probable] |
| `theme.js` | ≤ 6 KB | **≤ 6 KB** | — |
| Script en línea del `<head>` | ≤ 1 KB | **≤ 1 KB** (sin cambios) | — |
| CSS propio del tema, todas las hojas concatenadas (`budget.test`) | 14,9 KB (límite de la prueba: 18) | **≤ 22 KB gzip** (estimado: ≈ 19 KB) | +4 KB por los componentes nuevos y el movimiento, −0,5 KB por los estilos retirados. **El límite de la spec (≤ 26 KB) no se supera**: no hace falta la aprobación de NF-03 |
| CSS que llega a la portada (navegador) | ≤ 24 KB | **≤ 26 KB gzip** (NF-03) | Medido en `rendimiento.spec` |
| Imagen LCP (captura A del hero) | 1440 px, ≤ 150 KB | **≤ 60 KB a 390 px** (`escritorio_800` en `srcset`); `fetchpriority="high"`, sin `lazy`; B y C con `loading="eager"` y `fetchpriority="low"` | LCP < 2,5 s en móvil (ADR 002 §7.2) |
| Imágenes de la portada antes de desplazar (390×844) | — | **≤ 250 KB** | Las capturas de la galería son `lazy` |
| Captura `completa` | — | **800 px de ancho, ≤ 6.000 px de alto y ≤ 160 KB cada una (WebP)**; solo se descarga en escritorio con puntero fino y `no-preference` | 6 × 160 KB ≈ 0,96 MB en el zip |
| Zip del tema | 1,48 MB | **≤ 3 MB** (estimado: ≈ 2,6 MB) | Límite heredado de QA 1.1.0 |
| Altura de la portada | 7.500 / 12.000 px | **≤ 6.000 px a 1440×900 y a 1280×800; ≤ 10.000 px a 390×844**, en los 3 modos | Spec NF-04 y MASTER v1.2. Topes orientativos por banda en §5.8 |
| Palabras visibles | — | **Inicio ≤ 650** (diseño ≤ 445) **y ≤ 8 secciones; Servicios ≤ 331** | HU-09 |
| CLS, LCP e INP | ADR 002 §7.2 | CLS ≤ 0,1 con M5 activo; LCP < 2,5 s; INP < 150 ms | NF-09 |
| Módulos de la Interactivity API, jQuery y CDN | 0 | **0** | — |

### 2.11 Impacto en `drafts.mjs`, operaciones y pruebas existentes

**Borradores 8144-8151.** [Seguro] Cambia el marcado de 8144 (Inicio), 8145 (Portafolio), 8148 (Servicios), 8149 (Cómo trabajo), 8150 (FDE) y 8151 (Agencias). 8146 (Contratar) y 8147 (Sobre mí) solo cambian si incluyen `banda-cta` o la cabecera; `drafts.mjs` se salta los que no tienen cambios.
- **`drafts.mjs` no se modifica:** se reutiliza `--actualizar --backup <fecha>` (ADR 003 §5.3), con la lista blanca `borradores.json` sin cambios.
- **Secuencia:** G1 (subir 1.3.0 inactivo) → dry-run → **G1c** (OK del dueño) → `--confirm` → verificación.
- Si el dueño editó algún borrador a mano, el script aborta salvo con `--incluir-editados` (decisión del dueño).
- Igual que en ADR 003: con Hello activo no se editan los borradores en el editor; solo se revisan con `wp_theme_preview`.

**Pruebas existentes que cambian:**

| Prueba | Cambio |
|---|---|
| `altura.spec.mjs` | 8 ids nuevos (§5.8) y totales 6.000 (1440 y 1280) / 10.000 (390) |
| `qa-rediseno.spec.mjs` (alturas 7.500/12.000 e ids viejos) | Se retiran esas aserciones de altura y bandas (las cubre `altura.spec`). Se anota en el archivo |
| `patterns.test` / `recipes.test` / `redisenio-1-1.test` | Receta de Inicio con 8 patrones; anclas requeridas nuevas; 0 patrones huérfanos |
| `estado-y-estructura.spec` | El índice `nav` solo es obligatorio en FDE (sale de Servicios) |
| `proyectos.spec` / `capturas.spec` | Portada: exactamente los 6 vivos y 0 en desarrollo. /portafolio/: 2 bloques separados |
| `tecnologias-stack.test` / `qa-1-2-2-tecnologias.spec` | La pregunta "¿Trabajas con mi stack?" sigue en Inicio; las demás preguntas de stack se buscan en /como-trabajo/, /sobre-mi/ y /para-agencias/ |
| `budget.test` | CSS ≤ 22 KB; JS sin cambios de límite |
| `qa-estatico.test` / `plugin-ajustes.test` / `ajustes-harness.php` | Valores por defecto `ajustes.v2` iguales en plugin y tema (incluidos 690/590 y las 20 claves nuevas); saneado de precios con rango y plazos |
| `plugin-core.test` / `revision.test` | Plugin 1.1.0 y tema 1.3.0 (`style.css`, `readme.txt`, `GAD_VERSION`, `<tools>/package.json`) |
| `plugin-core-front.spec` | Precios con el formato nuevo (`US$690/mes`) y bindings de paquetes |
| `estilos-bloque.test` / `bloques.test` | Estilos nuevos (`tarjeta-ruta`, `tarjeta-paquete`, `caso`, `comparativa`) y bloque `collage` |
| `forbidden-strings.test` | Lista `retirados` (6 nombres) en tema, plugin, gen, recetas y manifest |
| `axe.spec` | Matriz de movimiento: `reduce` y `no-preference` con revelado completo (C1) |
| `modos-y-responsive.spec` | Sin scroll horizontal también con la franja animada y con la tabla comparativa a 320 px |
| `drift-check.test` | Motivos nuevos (§5.9) |

---

## 3. Decisión de stack visual y UI

| Eje | Decisión | Justificación |
|---|---|---|
| **Librería de componentes UI** | **Ninguna** (igual que ADR 002-004). Bloques del núcleo, catálogo `is-style-*`, 5 bloques propios y **1 nuevo (`geboartdev/collage`)**. Se descartan FlyonUI, DaisyUI, Shadcn, Mantine, Ant Design y Tremor | Es un sitio de marketing con tokens únicos en `theme.json`; una librería rompería H-02 y el presupuesto |
| **Primitivas Baseline (HV-FE-001)** | `IntersectionObserver` (M1 y franja), Popover API (selector), `inert` (copia de la franja), `<dialog>` (menú, sin cambios), `<details>` (sin cambios), `<picture>` con `media` por puntero (M3), View Transitions de documento y entre documentos (Could, mejora progresiva) y `@starting-style` (M8) | 0 librerías JS. ≈ 1,7 KB de JS propio nuevo |
| **Iconografía vectorial** | **Lucide** en el sprite autoalojado (versión fijada en `readme.txt`). Se añaden, si faltan: `message-circle`, `calendar`, `phone`, `pause`, `play`, `store`, `handshake`, `server-cog`, `clock`, `external-link`, `triangle-alert` y `sun-moon` (MASTER §10). **Tecnologías solo como texto.** `assets/icons/stack.svg` (Simple Icons) **se elimina** del tema y su licencia sale de `readme.txt` porque ya no se usa en la interfaz (MASTER v1.2 deja la decisión al arquitecto: menos peso y menos riesgo de marca) | Sin CDN ni logos de terceros |
| **Visualización de datos / gráficos** | **Ninguna**. No hay métricas publicables y HU-10 E9 prohíbe los contadores | — |
| **Layout shell** | Sin cambios de estructura: cabecera fija de 80 px que se compacta visualmente a 64, contenedor de 1280 px y pie vigente. Mobile-first: 1 → 2 → 12 columnas (MASTER §4). **No aplican** la barra lateral fija, la topbar de panel ni el Bento Grid de dashboard (es un sitio de conversión, UX §3). El selector de modo sigue en la cabecera, ahora compacto | — |
| **Autorización explícita de dependencias** | **Tema y plugin:** 0 paquetes, 0 plugins y 0 CDN. **Desarrollo:** 0 dependencias nuevas. Las capturas usan Playwright, que ya está en `<tools>`, y la conversión a WebP se hace en el propio Chromium (`canvas.toBlob('image/webp')`) o con Pillow, como en la 1.1.0. Coste: $0 | Si `frontend-dev` necesita algún paquete más, pide una enmienda antes de instalarlo |

---

## 4. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| **Precios escritos en los patrones** | Cada cambio de precio exigiría desplegar y regenerar los borradores. Incumple HU-03 E4 y HU-13 E1. Duplicaría cifras en Inicio, la tabla y las fichas, con riesgo de que no coincidan (H-06) |
| **Precios en una opción propia del tema** | Rompe ADR 005 D1 (los datos van en el plugin) y no se pueden editar con el tema inactivo |
| **Estructura anidada `paquetes.<id>.{precio,plazo}` en `gad_ajustes`** | Obliga a una combinación especial en plugin y tema (como `redes`) y a un esquema REST más profundo. Las claves planas ya se combinan bien (H3) |
| **CPT `gad_paquete` con metas** | Una pantalla y una REST más, y orden y textos en dos sitios; no aporta nada frente a 20 claves en una pantalla que ya existe |
| **Aparición con `animation-timeline: view()`** (lo que hay hoy) | Ligada al scroll: incumple el "≤ 500 ms" de HU-10 E1 y la regla 7 de UX. Sin soporte en Firefox |
| **Aparición solo con CSS por tiempo, sin disparador** (animar al cargar) | Los bloques de abajo terminarían de animarse antes de llegar a ellos: no guía la atención y gasta animaciones simultáneas |
| **GSAP, AOS, Lottie, Swiper o Lenis** | HV-FE-001, MASTER §8, NF-05 y el presupuesto de JS |
| **Franja con la copia duplicada en el HTML del servidor** | Sin JS se vería la lista dos veces; el clon por JS deja el HTML limpio y cumple "sin JS, lista estática" |
| **Franja con `<marquee>` o con desplazamiento por `scrollLeft` en JS** | `<marquee>` está obsoleto y no admite pausa accesible; mover con `scrollLeft` en cada fotograma afecta al INP y no es un compositor `transform` |
| **Selector como menú ARIA (`menuitemradio`) con teclado programado** | Más JS y más riesgo de errores de teclado; el popover con radios nativos da lo mismo con comportamiento del navegador (HV-FE-001) |
| **View Transitions entre documentos con JS (`pagereveal`/`pageswap`)** | Para un fundido sencillo basta CSS. 0 JS |
| **Una sola tabla comparativa con filas de grupo (`colspan`)** | `colspan` en el cuerpo de `core/table` no está garantizado [Especulando]; 4 tablas con `caption` dan nombres de grupo accesibles sin ARIA extra |
| **Capturas completas como imagen única de la tarjeta en todos los dispositivos** | Descargaría unos 160 KB por tarjeta en móvil, sin recorrido; `<picture>` con `media` por puntero solo las sirve donde se usan |
| **Meta `gad_destacado` en el CPT** | `menu_order` ya decide el orden y las 2 primeras posiciones; una meta más sería otra fuente de verdad |
| **Borrar los proyectos retirados** | Es destructivo e irreversible sin respaldo; `draft` + `retirado` cumple HU-12 en el sitio público |

---

## 5. Contratos

JSON Schema draft-07. Errores de la REST nativa: `{ "code": string, "message": string, "data": { "status": int } }`. **No hay endpoints REST nuevos.** Se amplían recursos existentes (`/wp/v2/settings` y `/wp/v2/gad-proyectos`).

### 5.1 `gad_ajustes` → esquema `geboartdev/ajustes.v2` (plugin 1.1.0; responsable: backend-dev)

Es aditivo sobre `ajustes.v1` (ADR 002 §5.1 y ADR 005 §5.3): misma opción, mismo grupo, misma pantalla y misma REST. Solo se muestran las propiedades nuevas o cambiadas.

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/ajustes.v2",
  "type": "object",
  "additionalProperties": false,
  "definitions": {
    "precio": { "type": "integer", "minimum": 0, "maximum": 999999 },
    "plazo":  { "type": "string", "maxLength": 40 }
  },
  "properties": {
    "precio_seo":        { "$ref": "#/definitions/precio", "default": 690 },
    "precio_sem":        { "$ref": "#/definitions/precio", "default": 590 },
    "pauta_sem":         { "$ref": "#/definitions/precio", "default": 150 },
    "precio_websafe":    { "$ref": "#/definitions/precio", "default": 650 },
    "precio_auditoria":  { "$ref": "#/definitions/precio", "default": 890 },
    "precio_blindaje":   { "$ref": "#/definitions/precio", "default": 2490 },
    "precio_sitio":      { "$ref": "#/definitions/precio", "default": 2490 },
    "precio_tienda":     { "$ref": "#/definitions/precio", "default": 4490 },
    "precio_app_web":    { "$ref": "#/definitions/precio", "default": 7990 },
    "precio_app_movil":  { "$ref": "#/definitions/precio", "default": 11990 },
    "precio_ia":         { "$ref": "#/definitions/precio", "default": 5990 },
    "precio_operacion":  { "$ref": "#/definitions/precio", "default": 890 },
    "precio_agencias":   { "$ref": "#/definitions/precio", "default": 1490 },
    "precio_emergencia": { "$ref": "#/definitions/precio", "default": 349 },
    "plazo_auditoria":   { "$ref": "#/definitions/plazo", "default": "5-10 días hábiles" },
    "plazo_blindaje":    { "$ref": "#/definitions/plazo", "default": "2-6 semanas" },
    "plazo_sitio":       { "$ref": "#/definitions/plazo", "default": "4-8 semanas" },
    "plazo_tienda":      { "$ref": "#/definitions/plazo", "default": "6-10 semanas" },
    "plazo_app_web":     { "$ref": "#/definitions/plazo", "default": "6-12 semanas (fase 1)" },
    "plazo_app_movil":   { "$ref": "#/definitions/plazo", "default": "8-16 semanas (fase 1)" },
    "plazo_ia":          { "$ref": "#/definitions/plazo", "default": "4-12 semanas" },
    "plazo_operacion":   { "$ref": "#/definitions/plazo", "default": "Alta en 1-2 semanas" },
    "plazo_agencias":    { "$ref": "#/definitions/plazo", "default": "Inicio en 1-2 semanas" },
    "plazo_emergencia":  { "$ref": "#/definitions/plazo", "default": "Según disponibilidad" }
  }
}
```

**Saneado en el servidor** (idempotente y con errores deduplicados por código, ADR 005 §2.3):

| Campo | Regla | Si no se cumple |
|---|---|---|
| Todos los `precio_*` (los 4 existentes **y** los 10 nuevos) | Escalar que cumpla `^\d{1,6}$` tras `trim` → entero entre 0 y 999.999 | Se conserva el anterior y se registra el error `gad_<clave>`. **Cambio de comportamiento respecto a 1.0.0:** `-5` o `12.5` ya no se convierten con `absint`, se rechazan (H2) |
| `plazo_*` | `sanitize_text_field` y luego `mb_substr` a 40. Se admite vacío | Si no es escalar: se conserva el anterior y se registra el error |

- **Pantalla:** sección nueva "Paquetes: precio «desde» (US$) y plazo típico", con 10 filas de 2 campos (número `min=0 step=1` y texto `maxlength=40`) y etiquetas visibles por campo. Texto de ayuda: "0 = no publicar el precio (se muestra el texto de respaldo)". Misma comprobación de `manage_options`, mismo nonce de `settings_fields` y escape con `esc_attr` y `esc_html`.
- **REST:** `GET|POST /wp/v2/settings` → `gad_ajustes` con el esquema v2. Errores: `400 rest_invalid_param` (tipo, mínimo, máximo o longitud; clave desconocida), `401 rest_not_logged_in` y `403 rest_forbidden`.
- **Tema:** `gad_ajustes_defaults()` es una copia idéntica (prueba de igualdad) y `gad_ajustes()` no cambia.
- **Constante del plugin:** `GeboArtDev\Core\VERSION = '1.1.0'`.

### 5.2 Bindings `geboartdev/ajustes` → `geboartdev/binding-args.v2` y marcadores (tema; responsable: frontend-dev)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/binding-args.v2",
  "type": "object",
  "required": ["key"],
  "additionalProperties": false,
  "properties": {
    "key": {
      "type": "string",
      "anyOf": [
        { "enum": ["telefono_texto", "telefono_tel", "whatsapp_enlace", "email_1", "email_1_mailto", "email_2", "email_2_mailto", "agenda_url", "precio_seo", "precio_sem", "precio_websafe", "precio_seo_monto", "precio_sem_monto", "precio_websafe_monto", "sem_pauta_texto", "precios_resumen_texto", "wa_cotizar_seo", "wa_cotizar_sem", "wa_cotizar_websafe", "zona_horaria_texto", "modalidad_texto", "respuesta_texto", "anio", "cta_primario_url"] },
        { "pattern": "^paquete_(auditoria|blindaje|sitio|tienda|app_web|app_movil|ia|operacion|agencias|emergencia)_(precio|desde|plazo)$" },
        { "pattern": "^wa_paquete_(auditoria|blindaje|sitio|tienda|app_web|app_movil|ia|operacion|agencias|emergencia)$" }
      ]
    }
  }
}
```

| Clave | Valor (`string`) | Vacío → `null` (el bloque muestra su texto por defecto o se oculta con `gad-si-vacio`) |
|---|---|---|
| `paquete_<id>_precio` | Precio formateado + unidad fija: `US$2,490`, `US$890/mes`, `US$5,990/ciclo` | Precio = 0 → el párrafo muestra su texto de respaldo del patrón |
| `paquete_<id>_desde` | `Desde` | Precio = 0 |
| `paquete_<id>_plazo` | Valor de `plazo_<id>` | Plazo vacío |
| `wa_paquete_<id>` | `https://wa.me/<whatsapp_numero>?text=` + `rawurlencode("Hola, me interesa <Nombre> (desde <precio formateado>).")`. `<Nombre>` sale de un mapa fijo del tema con los nombres del catálogo §2.2 | Sin `whatsapp_numero` o precio = 0: devuelve el `whatsapp_enlace` general; si tampoco existe, `null` |
| `cta_primario_url` | `whatsapp_enlace`; si está vacío, `agenda_url`; si también, `home_url('/contratar/')` | Nunca vacío (UX F1: ningún botón sin destino) |
| `precio_seo`, `precio_sem`, `precio_websafe`, `*_monto`, `wa_cotizar_*`, `sem_pauta_texto` | **Mismo contrato**, ahora con el formato de miles | Igual que en v1 |
| `precios_resumen_texto` | **Se conserva la clave.** El texto lo redacta `copywriter` y se rellena con los campos nuevos; desaparece "precio fijo … tras una llamada inicial" para la Auditoría | — |

- Escape: `esc_html` en `content` y `esc_url` (`https`, `tel`, `mailto`) en `url`, igual que en v1.
- **Formato:** una sola función del tema, `gad_usd( int $n ): string` → `'US$' . number_format( $n, 0, '.', ',' )`. Ningún otro sitio formatea importes. Una prueba busca `'US$' .` fuera de esa función.
- **Marcadores en `render_block`**, en el mismo filtro que `%telefono%` (prioridad 20):
  - `%precio:<id>%` → el precio formateado con su unidad, o "A cotizar" si es 0.
  - `%plazo:<id>%` → el plazo, o "Se confirma por escrito" si está vacío.
  - Solo se admiten ids del catálogo. El texto sustituido pasa por `esc_html`. Solo se procesa HTML que contenga `%precio:` o `%plazo:` (corte rápido con `strpos`).

### 5.3 Metas del CPT `gad_proyecto` → `geboartdev/proyecto-meta.v2` (plugin 1.1.0; responsable: backend-dev)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/proyecto-meta.v2",
  "type": "object",
  "additionalProperties": false,
  "properties": {
    "gad_url":    { "type": "string", "maxLength": 200, "description": "sin cambios: https absoluto con host o vacío" },
    "gad_estado": { "type": "string", "enum": ["", "vivo", "en_desarrollo", "retirado"], "default": "" },
    "gad_sector": { "type": "string", "maxLength": 40, "default": "" }
  }
}
```

- `register_post_meta` con `single: true`, `show_in_rest` con este esquema y `auth_callback` = `current_user_can( 'edit_post', $id )`, igual que `gad_url`.
- Saneado: `gad_estado` admite solo un valor del `enum` (si no, vacío); `gad_sector` pasa por `sanitize_text_field` y se recorta a 40.
- Errores: `400 rest_invalid_param` (valor fuera del `enum` o demasiado largo), `401` y `403 rest_cannot_edit`.
- **Salida en el tema:** `gad_sector` se pinta con `core/post-meta` o con un binding del núcleo `core/post-meta` sobre un `core/paragraph` con la clase `gad-sector` (`esc_html`). Si está vacío, el párrafo no se pinta.
- `seed-projects.mjs` (esquema `proyecto-create.v1` + `meta`) admite `meta.gad_estado` y `meta.gad_sector`.

### 5.4 Manifest de capturas → `geboartdev/proyectos-manifest.v2` (tema; responsable: frontend-dev)

Cambios sobre v1: `version: 2`; en cada elemento `captura-real`, el campo `sector` (string ≤ 40 o `null`; verificado según R2) y `imagenes.escritorio_800` (obligatoria en `captura-real`); `imagenes.completa` es opcional. Restricciones que comprueba la prueba:

| Archivo | Dimensiones | Peso | Formato |
|---|---|---|---|
| `<slug>-escritorio.webp` | 1440×900 | ≤ 150 KB | WebP |
| `<slug>-escritorio-800.webp` | 800×500 | ≤ 60 KB | WebP |
| `<slug>-completa.webp` | 800 × (≤ 6.000) | ≤ 160 KB | WebP |

- `fecha` = día de la captura. `alt` de `completa` = el mismo `alt` de la ficha (es la misma página).
- Las imágenes `interfaz-ilustrativa` no tienen `completa` y nunca tienen recorrido.

### 5.5 Bloque `geboartdev/collage` (6.º bloque; solo PHP con `autoRegister`; responsable: frontend-dev)

| Atributo | Tipo | Valores | Por defecto |
|---|---|---|---|
| `principal` | string `enum` | `""` + los 6 slugs `captura-real` del manifest | `andamios-dominicanos` |
| `segunda` | string `enum` | ídem | `oftalmologiard` |
| `tercera` | string `enum` | ídem | `construccionesff` |

- **Salida:** `<div class="gad-collage">` con 1 a 3 `<figure>` en marco de navegador, sin enlaces. La principal lleva `fetchpriority="high"`, `loading="eager"`, `width` y `height`, `srcset` 800w/1440w y `sizes`; B y C llevan `fetchpriority="low"`. `alt` del manifest y rotaciones estáticas.
- **Reglas:**
  - Se omite un slug si no existe en el manifest, si no es `captura-real` o si, con el plugin activo, el proyecto correspondiente (por el alias de `proyectos-imagenes.php`) tiene un `gad_estado` distinto de `vivo`.
  - Sin ninguna captura válida, pinta un solo marco con el isotipo (MASTER §9.2) y `alt=""`.
  - Nunca pinta un icono de imagen rota.
- **Validación:** los atributos se vuelven a comprobar en el servidor contra el manifest (lista cerrada) y todo se escapa con `esc_url` y `esc_attr`.

### 5.6 Filtro de render (`inc/render.php`; ampliación de ADR 003 §5.2)

| Selector | Cambio | Idempotente |
|---|---|---|
| `core/table` + `is-style-comparativa` | `scope="col"` en cada `th` del `thead`; `data-etiqueta` en cada `td` con el texto (sin etiquetas) del `th` de su columna; roles explícitos `table`, `rowgroup`, `row`, `columnheader` y `cell` | Sí: no sobrescribe un atributo que ya existe |
| `core/group` + `gad-si-sin-proyectos` | Devuelve `''` si no existe el CPT o si hay 0 `gad_proyecto` publicados con `gad_estado = vivo` | — |
| `core/group` + `gad-cinta` | Ninguno (el JS hace la mejora; el HTML del servidor queda como lista estática) | — |

Todo con `WP_HTML_Tag_Processor::set_attribute`, que escapa. No lee la petición.

### 5.7 Eventos de analítica (`theme.js`; responsable: frontend-dev)

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "$id": "geboartdev/evento-analitica.v1",
  "type": "object",
  "required": ["nombre", "parametros"],
  "additionalProperties": false,
  "properties": {
    "nombre": { "enum": ["contacto_whatsapp", "contacto_agenda", "contacto_telefono", "enrutador_seleccion"] },
    "parametros": {
      "type": "object",
      "additionalProperties": false,
      "required": ["ubicacion"],
      "properties": {
        "ubicacion": { "enum": ["cabecera", "menu_movil", "hero", "enrutador", "paquetes", "tarjeta_paquete", "aviso", "cierre", "servicios", "portafolio", "como_trabajo", "agencias"] },
        "opcion":    { "enum": ["pyme", "agencia", "produccion"], "description": "solo en enrutador_seleccion" },
        "paquete":   { "enum": ["auditoria", "blindaje", "sitio", "tienda", "app_web", "app_movil", "ia", "operacion", "agencias", "emergencia"] },
        "primario":  { "type": "boolean", "description": "true si es el CTA naranja" },
        "transport_type": { "const": "beacon" }
      }
    }
  }
}
```

- **Mapa de clases → evento:** `gad-ev-whatsapp`, `gad-ev-agenda`, `gad-ev-telefono`, `gad-ev-enrutador-pyme`, `gad-ev-enrutador-agencia` y `gad-ev-enrutador-produccion`, más `gad-ubic-<ubicación>`, `gad-paq-<id>` y `gad-primario`. Una clase desconocida no envía nada.
- **Prohibido:** enviar texto escrito por el usuario, la URL completa con consulta, el número de teléfono o cualquier identificador personal.

### 5.8 Ids de banda de la portada (contrato con las pruebas; sustituye a ADR 003 §5.5)

| Banda | `id` | Techo orientativo 1440 / 390 (px, UX §4.1) | Palabras máx. (prueba obligatoria / anotación) |
|---|---|---|---|
| Cabecera | `.gad-header` | 80 / 64 | excluida |
| B1 Hero | `inicio` | 760 / 1.180 | **≤ 45** (H1 ≤ 10, subtítulo ≤ 20) |
| B2 Enrutador | `que-necesitas` | 500 / 700 | **≤ 45** |
| B3 Tecnologías | `tecnologias` | 150 / 190 | 30 (anotación) |
| B4 Paquetes | `paquetes` | 1.080 / 1.650 | **≤ 120** |
| B5 Proyectos | `proyectos` | 1.080 / 2.050 | **≤ 90** |
| B6 Cómo empezamos | `como-empezamos` | 600 / 950 | pasos **≤ 40**; banda 45 (anotación) |
| B7 Preguntas | `preguntas` | 480 / 560 | **≤ 40** y ≤ 5 `details` cerrados |
| B8 Cierre | `contacto-final` | 520 / 640 | 30 (anotación) |
| Pie | `footer.gad-footer` | 420 / 900 | excluido |
| **Página** | `scrollHeight` | **≤ 6.000 (1440 y 1280) / ≤ 10.000 (390)** | **≤ 650 y 8 bandas en `main`** |

**Recuento de palabras** (definición de la spec): `innerText` de `main` sin cabecera ni pie (los `details` cerrados no se pintan, así que quedan fuera), excluyendo `.screen-reader-text` y `[aria-hidden="true"]` (la copia de la franja se cuenta una vez). Son palabras los tokens con al menos una letra o un dígito ("·", "→" y "↗" no cuentan). Se mide con `reduce` y con los 3 modos.

### 5.9 Operaciones (`<tools>/ops/`; Node ≥ 20, sin dependencias; responsable: backend-dev)

| Script | Modo | Contrato |
|---|---|---|
| **`verificar-enlaces.mjs`** (nuevo) | Solo lectura (GET), sin `.env` | Lee `gad_url` de los proyectos `vivo` (REST anónima o `--manifest` sin red de WordPress) y las URL del manifest. Para cada una: GET con User-Agent `gad-theme-ops/1.0`, ≤ 5 redirecciones, 15 s de espera y solo `https`. **Falla** con DNS, 4xx, 5xx, salida de `https` o cuerpo que contenga `Coming soon`, `Próximamente` o `Proximamente` (sin distinguir mayúsculas). Salida: 0 (todo bien), 2 (fallos, con la tabla `url · estado · motivo`) o 1 (error). Se ejecuta el día de publicar (HU-04 E5, HU-12 E2) |
| **`seed-projects.mjs --sincronizar`** (ampliado) | Dry-run por defecto; `--confirm` lo autoriza el dueño | Para cada proyecto existente (por slug): `POST /wp/v2/gad-proyectos/<id>` con la **lista blanca** `{ meta: { gad_estado, gad_sector } }`; solo para los retirados además `{ status: "draft" }`. Nunca `DELETE`, nunca `title` ni `content`. Respaldo previo del objeto con `context=edit` en `backups/geboartdev/<fecha>/proyectos/`. Antes de escribir, `verificaProyectosRest` (ADR 005 §5.2) más la comprobación de que el esquema `OPTIONS` expone `gad_estado`. Errores: los de ADR 005 y `400 rest_invalid_param` |
| **`drift-check.mjs` v3** | Solo lectura | Esquema `geboartdev/drift-item.v3` = v2 + `tipo: "ajustes"` + motivos `precio-distinto-del-aprobado` (compara `gad_ajustes` con `<tools>/fixtures/precios-aprobados.json`, que copia la tabla APROBADA; WebSafe queda como "pendiente" y no se compara), `mencion-retirado` (páginas o proyectos publicados con alguno de los 6 nombres) y `ancla-inexistente` (elementos del menú `cabecera` o del pie que apuntan a `/#ancla` sin destino). Códigos de salida sin cambios (0 / 2 / 1) |
| **`<tools>/scripts/capturar-proyectos.mjs`** (nuevo, herramienta local; no va en el zip) | Solo lectura (GET) | Abre cada URL `captura-real` del manifest a 1440×900. Desplaza la página para cargar las imágenes diferidas, oculta con CSS local los avisos de cookies y los widgets de chat **sin hacer clic en consentimientos**, hace una captura de página completa y la escala a 800 px. Si el alto pasa de 6.000 px, recorta. Codifica en WebP con calidad ajustable hasta ≤ 160 KB y genera `escritorio-800`. Si algo falla, informa y no escribe `completa` para ese sitio. Actualiza el manifest solo con `--escribir` |

---

## 6. Seguridad

- **Autenticación y autorización:**
  - Ajustes: solo `manage_options` (pantalla, `options.php` y REST).
  - Metas de proyecto: `auth_callback` por entrada con `edit_post`.
  - No hay endpoints propios nuevos. Los scripts de escritura usan la Application Password de `<repo>/.env` (ignorado por git) con `redact()` y paran en el primer 401 (heredado de `lib.mjs`).
- **Validación de entradas** (siempre en el servidor):
  - Precios con `^\d{1,6}$` y rango; plazos con `sanitize_text_field` y 40 caracteres.
  - `gad_estado` con `enum`; `gad_sector` con `sanitize_text_field` y 40 caracteres.
  - Atributos de `collage` comprobados contra el manifest.
  - Marcadores solo con ids del catálogo.
  - Los eventos de analítica no leen datos de formularios.
- **Escape de salida:** `esc_html` en los valores de texto (incluidos los marcadores), `esc_url` con lista de protocolos en las URL y `esc_attr` en los atributos. `rawurlencode` en el mensaje de WhatsApp. Ninguna cadena de Ajustes se imprime sin escapar.
- **Secretos:** ninguno nuevo. El tema y el plugin no contienen credenciales. Los scripts de captura y verificación no usan `.env`.
- **Terceros:** 0 peticiones del tema a terceros (NF-05). La analítica solo llama a `gtag` o `dataLayer` si ya existen (los carga Site Kit). `capturar-proyectos.mjs` y `verificar-enlaces.mjs` solo hacen GET a sitios públicos del portafolio: no envían formularios, no inician sesión y no aceptan consentimientos.
- **Integridad del contenido (NF-06 y NF-07):** `forbidden.json` (agentes de IA + `retirados`), sin métricas, testimonios ni logos, y cifras solo de la tabla aprobada (prueba contra `precios-aprobados.json`).
- **Gobernanza nivel 3** (compuertas humanas; gasto $0):

| Compuerta | Acción | Quién |
|---|---|---|
| **G0-006** | Aprobar este ADR | Dueño |
| **G1-P** | Subir y activar `geboartdev-core` 1.1.0 (sustituye al 1.0.0) | Dueño |
| **G1-A** | Revisar Ajustes > GeboArt.Dev: SEO **690**, SEM **590** y WebSafe (valor guardado); guardar los 20 campos nuevos | Dueño |
| **G1-S** | `seed-projects.mjs --sincronizar --confirm` (metas y retirados a `draft`) tras revisar el dry-run | Dueño |
| **G1** | Subir el tema 1.3.0 **inactivo** ("Reemplazar el actual por el subido") | Dueño |
| **G1c** | `drafts.mjs --actualizar --backup <fecha> --confirm` tras el dry-run | Dueño |
| **G2** | Activación (ADR 002 §9.3) más el elemento "Agencias" en el menú Main y la publicación de /para-agencias/, /como-trabajo/ y /forward-deployed-engineer/ | Dueño |
| Día de publicar | `verificar-enlaces.mjs` con salida 0 y `drift-check` sin `precio-distinto-del-aprobado` ni `mencion-retirado` | Dueño / qa-engineer |

---

## 7. Plan de implementación

Orden estricto. Cada tarea cierra con evidencia en `<vault>/GeboArt.Dev/Proyectos/GeboArtDev/Implementacion/Implementacion - sitio comercial y movimiento 1_3_0.md`. Si se toca un patrón, se cambia en `<gen>` y se regenera (`build.mjs`); nunca se edita a mano `<tema>/patterns/`.

| # | Tarea | Responsable | Depende de | Hecho cuando |
|---|---|---|---|---|
| G0-006 | Aprobación del ADR | Dueño | — | Registrado en la nota de decisiones |
| **B1** | Plugin 1.1.0: valores por defecto y esquema `ajustes.v2` (§5.1), saneado de precios con rango (incluidos los 4 existentes) y de plazos, sección nueva de la pantalla, `VERSION`, cabecera y `readme.txt` | backend-dev | G0 | `plugin-ajustes.test`, `ajustes-harness` y `plugin-core.test` en verde |
| **B2** | Plugin 1.1.0: metas `gad_estado` y `gad_sector` (§5.3) | backend-dev | G0 | `proyectos-harness` ampliado en verde |
| **B3** | Tema: `settings.php` con valores por defecto v2 iguales a los del plugin; aviso de versión del plugin < 1.1.0; `query-filters.php` con `gad-proyectos-vivos` y `gad-proyectos-desarrollo` | backend-dev | B1, B2 | `qa-estatico` (igualdad) en verde |
| **B4** | Ops: `verificar-enlaces.mjs`, `seed-projects --sincronizar`, `drift-check` v3, `fixtures/precios-aprobados.json` y `forbidden.json` con `retirados`; borrar la línea 16 de `v23/portafolio-otros.php`; `playground.mjs`/`seed.php` con metas, menú con "Agencias" y plugin 1.1.0 | backend-dev | B2 | `ops*.test` y `drift-check.test` en verde |
| **F1** | `theme.json`: tokens `custom.gad.motion.*` de MASTER §8.1; `tokens-master` y `theme-json.test` actualizados | frontend-dev | G0 | `no-hardcoded` en verde |
| **F2** | **Sector (R2):** leer la portada pública de los 6 vivos (solo GET), anotar el sector con URL y fecha; manifest v2 `sector`; carga de `--sincronizar` | frontend-dev | B4 | Tabla en la nota de implementación; 0 sectores sin fuente |
| **F3** | **Capturas (R5):** `capturar-proyectos.mjs`; `escritorio-800` y `completa` de los sitios que lo permitan; manifest v2 | frontend-dev | F2 | Límites de §5.4 en verde; lista de sitios sin recorrido |
| **F4** | `inc/bindings.php`: `gad_usd`, claves v2, `cta_primario_url`, `wa_paquete_*`, marcadores `%precio:%` y `%plazo:%`; `precios_resumen_texto` con el texto de copywriter | frontend-dev | B3 | `bindings.test` (nuevo) en verde |
| **F5** | Bloque `geboartdev/collage` (§5.5), su CSS y su registro | frontend-dev | F3 | `bloques.test` en verde |
| **F6** | `inc/render.php` (§5.6): tabla comparativa y `gad-si-sin-proyectos` | frontend-dev | B3 | `render-filter.test` ampliado en verde |
| **F7** | Cabecera (`parts/header.html`): CTA con binding y clases de evento; selector `variante: compacto` con popover; puntos de corte del menú; M5 a 80 px | frontend-dev | F4 | `cabecera.spec` (nuevo) en verde |
| **F8** | CSS: `group-comercial.css` (tarjeta de ruta, tarjeta de paquete, caso, collage y franja de precio), `table.css` (comparativa responsive), `list.css` (cinta), `base.css` (M1 por tiempo, M9, cabecera compacta y retirada de `view()` en `gad-entra`); estilos registrados en `setup.php` | frontend-dev | F1 | `budget` (≤ 22 KB), `estilos-bloque` y `no-hardcoded` en verde |
| **F9** | `theme.js`: M1 (IO único y garantías de §2.4), franja (§2.5), eventos (§5.7), M10 y umbral de cabecera; retirada de la clase `is-scrolled` a 20 px | frontend-dev | F8 | `budget` (JS ≤ 7 KB) en verde |
| **F10** | `<gen>`: 8 patrones de Inicio (§2.8), parte `aviso-emergencias-corto`, Servicios (tabla, 9 fichas y anclas), Portafolio (2 bloques), traslados a FDE, Cómo trabajo y Agencias, `banda-cta`; patrones huérfanos eliminados; recetas actualizadas. Texto del copy v4.1 §9 (variante A) y fichas de `copywriter` dentro de los topes de palabras | frontend-dev | F4-F9 | `patterns`, `recipes` y `forbidden-strings` en verde |
| **F11** | Sprite: iconos de MASTER §10 v1.2; eliminar `stack.svg` y su licencia; `iconos.test` actualizado | frontend-dev | F10 | `iconos.test` en verde |
| **F12** | Versión 1.3.0 en `style.css`, `readme.txt` (changelog y licencias), `GAD_VERSION` y `<tools>/package.json`; `build:zip` doble | frontend-dev | F1-F11 | `revision.test` en verde; zip ≤ 3 MB |
| **Q1** | Pruebas unitarias e integración de §7.1-7.2; actualización de las pruebas de §2.11 | qa-engineer | F12, B1-B4 | `npm run test:all` en verde en Playground 7.2 (arranques A, C y E1) |
| **Q2** | Recorridos de QA de §7.3 (contraste C1-C6, teclado, lector de pantalla, prueba de 5 s si el dueño recluta a las personas) | qa-engineer | Q1 | Nota `QA - sitio comercial y movimiento 1_3_0` |
| **Q3** | README del repo (1.3.0 y plugin 1.1.0, orden de despliegue); DocBlocks de `inc/bindings.php`, `inc/render.php`, `blocks/collage/render.php`, las funciones nuevas de `theme.js` y los scripts nuevos de `ops/` | qa-engineer | Q1 | Revisión de `code-reviewer` |
| G1-P … G2 | Compuertas de §6 | Dueño | Q2 + code-reviewer | OK registrado |

**Orden para `frontend-dev`:** F1 → F2 → F3 → F4 → F5 → F6 → F7 → F8 → F9 → F10 → F11 → F12. B1-B4 (backend-dev) pueden ir en paralelo con F1-F3; F4 necesita B3.

### 7.1 Pruebas unitarias (`node --test`, sin red)

| Archivo | Comprueba |
|---|---|
| `plugin-ajustes.test` + `ajustes-harness.php` | 20 claves nuevas con sus valores por defecto; precio `"2490"` → 2490; `"-5"`, `"12.5"`, `"1e3"`, `"1234567"` y arreglos → se conserva el anterior más 1 error por código (doble pasada idempotente); plazo de 41 caracteres → recortado a 40; plazo con HTML → texto plano; clave desconocida → descartada |
| `qa-estatico.test` | Valores por defecto del plugin = los del tema = `precios-aprobados.json` (salvo WebSafe, que se compara con 650) |
| **`bindings.test`** (nuevo, con `fake-wp`) | `gad_usd(2490)` = `US$2,490`; `US$890/mes`; `US$5,990/ciclo`; precio 0 → `null` en `_precio` y `_desde`; plazo vacío → `null`; `wa_paquete_sitio` contiene `desde%20US%242%2C490`; `cta_primario_url` en cascada (3 casos); marcadores conocidos sustituidos y escapados; marcador desconocido intacto; ninguna construcción `'US$' .` fuera de `gad_usd` |
| `render-filter.test` | Tabla comparativa: `scope`, `data-etiqueta` y roles; idempotencia; `gad-si-sin-proyectos` con 0, con 1 y sin CPT |
| `bloques.test` | `collage`: atributos `enum` = slugs `captura-real` del manifest; `autoRegister`; render con slug inválido, retirado, sin capturas y con 3 capturas (atributos de LCP solo en la principal) |
| `patterns.test` / `recipes.test` | Inicio = 8 patrones en el orden de §2.8 con los ids de §5.8; 0 `wp:accordion`; 0 `<svg>`; 0 `style="`; precio, SLA, teléfono y CTA nunca dentro de `wp:details`; hero sin "WordPress" ni "Forward Deployed Engineer"; 0 cifras de precio literales en patrones (solo bindings y marcadores); todos los `href` internos `/ruta/#ancla` existen en la receta de destino; ≤ 1 `aviso-emergencias-corto` por receta |
| `forbidden-strings.test` | Listas de ADR 002 §8.4 + `retirados` en tema, plugin, gen, recetas y manifest |
| `budget.test` | CSS ≤ 22 KB; JS en línea ≤ 1 KB, `theme.js` ≤ 6 KB y total ≤ 7 KB; manifest: pesos y dimensiones de §5.4; zip ≤ 3 MB |
| `estilos-bloque.test` | `tarjeta-ruta`, `tarjeta-paquete` y `caso` (core/group) y `comparativa` (core/table) registrados y con regla |
| `ops*.test` / `drift-check.test` | `verificar-enlaces` con `fetch` simulado: 200 → OK; DNS, 404, 503, "Coming soon" y redirección a `http` → salida 2. `--sincronizar`: dry-run sin POST; carga con la lista blanca exacta; `status: draft` solo en los retirados; nunca DELETE; respaldo antes del POST. `drift-check` v3: los 3 motivos nuevos |
| `revision.test` / `plugin-core.test` | Tema 1.3.0 y plugin 1.1.0 coherentes en todos los archivos |

### 7.2 Integración (Playwright contra Playground con WordPress 7.2)

Arranques: **A** (tema 1.3.0 + plugin 1.1.0; suite completa), **C** (tema sin plugin; degradación) y **E1** (Hello + plugin 1.1.0; ajustes y metas). En A, también con Yoast (migas, de ADR 004).

| Prueba | Criterio |
|---|---|
| `altura.spec` | §5.8 en 1440×900, 1280×800 y 390×844, en los 3 modos, con `reduce`: total ≤ 6.000 / ≤ 10.000 |
| **`palabras.spec`** (nuevo) | Recuento de §5.8: Inicio ≤ 650 y 8 bandas; Servicios ≤ 331; topes obligatorios por banda; anotaciones por banda (HU-09 E5) |
| **`movimiento.spec`** (nuevo; sustituye a la parte de movimiento de `qa-rediseno`) | **Con `reduce`:** 0 animaciones en curso (`getAnimations()`), 0 transformaciones en `gad-entra`, franja estática sin botón y sin clon. **Con `no-preference`:** C3 y C4 de §2.6; un bloque fuera de pantalla pasa a visible en ≤ 600 ms tras entrar en el viewport; `focusin` revela; ≤ 2 animaciones activas a la vez en 10 posiciones de scroll a 1440 y 390; 0 animaciones en H1, LCP y logo. **Sin JS:** todo visible y franja estática. **Sin `IntersectionObserver`** (eliminado con `addInitScript`): todo visible |
| **`franja.spec`** (nuevo) | El botón aparece, mide ≥ 44×44 y alterna `aria-pressed` y el texto; pausa (`animationPlayState`) con hover, con foco dentro y con el botón; el árbol de accesibilidad lista cada tecnología una vez; 0 elementos enfocables en la pista; sin scroll horizontal a 320; se pausa fuera de pantalla |
| **`cabecera.spec`** (nuevo) | "Agencias" → /para-agencias/ (200) en escritorio y en el menú móvil; CTA `href` = `cta_primario_url` (3 casos de cascada cambiando Ajustes en E1/A); selector compacto: abre con Enter, flechas entre radios, Escape cierra y devuelve el foco, persistencia; compacta a > 80 px; CLS ≤ 0,1 recorriendo la página; el logo sin `transform` ni `opacity` < 1 |
| **`precios.spec`** (amplía el de ADR 002) | Las 4 tarjetas de Inicio, la tabla y las 9 fichas muestran los valores de Ajustes con el formato `US$2,490`; tras cambiar un precio en Ajustes (E1/A) cambian Inicio y Servicios a la vez; precio 0 → texto de respaldo sin "US$"; el importe de `wa_paquete_*` coincide con la tarjeta; tabla a 320 px sin scroll horizontal y con el nombre accesible de celda correcto |
| **`proyectos.spec`** (actualizado) | Portada: exactamente 6 tarjetas con `gad_estado = vivo`, 0 en desarrollo, sector o solo nombre, un único enlace "Ver el sitio" por tarjeta con aviso de pestaña nueva, nota "no implican respaldo"; /portafolio/: dos bloques con títulos distintos y el pie ilustrativo visible en 3 modos y 320-1440; retirar un vivo (meta) lo quita de la galería y del collage; recorrido solo a ≥ 1024 con puntero fino (emulado) y no con `reduce` |
| **`eventos.spec`** (nuevo) | Con `window.gtag` simulado (`addInitScript`) y la navegación interceptada: WhatsApp (cabecera, hero, paquetes, cierre), agenda, teléfono y las 3 tarjetas del enrutador producen exactamente un evento válido según §5.7; sin `gtag` pero con `dataLayer`, se añade; sin ninguno, no hay errores en la consola |
| `axe.spec` | 0 violaciones en Inicio, Servicios, /portafolio/, /para-agencias/, /como-trabajo/ y /forward-deployed-engineer/ × 3 modos × {`reduce`, `no-preference` con revelado completo} × {`details` cerrados, abiertos} |
| `contraste.spec` | C1, C2 y C5 de §2.6, incluidos los pares de UX §10 en hover y foco |
| `rendimiento.spec` | CSS de la portada ≤ 26 KB gzip; imágenes antes de desplazar a 390 ≤ 250 KB; la captura `completa` no se pide a 390 ni con `reduce`; 0 peticiones a hosts externos; 0 módulos de la Interactivity API; LCP = captura A o H1, sin animación |
| `modos-y-responsive.spec` | Sin scroll horizontal a 320, 360, 390, 768, 1024, 1280 y 1440 en las 4 páginas, con la franja en movimiento |
| Arranque C | Portada sin la banda B5 (`gad-si-sin-proyectos`), collage sin filtro de estado, precios con los valores por defecto, 0 `Fatal`/`Warning` y aviso de plugin |
| `view-transitions.spec` (Could) | En Chromium: la navegación interna crea una transición (`document.activeViewTransition` o el pseudoelemento) ≤ 300 ms y la cabecera no tiene animación; con `reduce`, ninguna; en un navegador sin soporte, la navegación funciona sin errores |

### 7.3 Criterios de aceptación para QA (resumen)

- **A.** Versiones 1.3.0 / 1.1.0, mínimo WordPress 7.2, zip ≤ 3 MB y 0 CDN.
- **B.** HU-01 a HU-13: cada criterio Gherkin de la spec trazado a una prueba de §7.1-7.2. La prueba de 5 s (HU-01 E1) depende de PA-4 (reclutamiento) y se registra aparte.
- **C.** NF-01 con el método C1-C6. NF-02/03 con los presupuestos de §2.10. NF-04 con 6.000/10.000.
- **D.** Cifras: 100 % iguales a `precios-aprobados.json` (HU-03 E2) y 0 métricas o testimonios.
- **E.** `verificar-enlaces` con salida 0 y `drift-check` sin hallazgos de precio ni de retirados, el mismo día de publicar.
- **F.** Regresión: suite existente en verde (blog, migas con y sin Yoast, plugin E1/C).

---

## 8. Riesgos y consecuencias

| # | Riesgo / consecuencia | Certeza | Mitigación |
|---|---|---|---|
| R1 | (+) El dueño cambia precios y plazos en un único sitio y se actualizan Inicio, la tabla, las fichas y el mensaje de WhatsApp | [Seguro] | — |
| R2 | (−) Los valores **guardados** en producción tienen prioridad sobre los valores por defecto: si el dueño guardó 700/600, el sitio seguirá mostrándolos | [Seguro] | Paso G1-A y `drift-check` con `precio-distinto-del-aprobado` |
| R3 | (−) Cambia el saneado de los 4 precios existentes (rango estricto en lugar de `absint`) | [Seguro] | Solo afecta a entradas inválidas; prueba de arnés |
| R4 | (−) Las cifras siguen duplicadas como valores por defecto en el plugin y en el tema (ADR 005 R) | [Seguro] | Prueba de igualdad más fixture de precios aprobados |
| R5 | (−) La opacidad intermedia de M1 podría considerarse una infracción de 1.4.3 si QA no acepta la interpretación C6 | [Probable] bajo | Palanca: M1 solo con `transform`, sin `opacity` |
| R6 | (−) Un fallo de JS tras añadir `html.gad-mov` dejaría bloques con `opacity: 0` | [Especulando] | `gad-mov` se añade solo después de crear el observador; `focusin` y `beforeprint` revelan; `movimiento.spec` sin IO |
| R7 | (−) Firefox no tendrá transición entre páginas | [Probable] | Es Could; navegación normal |
| R8 | (−) Las capturas `completa` envejecen cuando el cliente cambia su sitio; algún sitio puede bloquear Playwright | [Probable] | Fecha en el manifest; se regeneran con el script; sin `completa`, tarjeta sin recorrido (R5) |
| R9 | (−) Algunos borradores pueden estar editados a mano: `drafts --actualizar` aborta | [Probable] | `--incluir-editados` solo con el OK del dueño (G1c) |
| R10 | (−) Enlaces de menú en la base de datos hacia anclas que desaparecen de la portada | [Probable] | `drift-check` con `ancla-inexistente`; revisión en G2 |
| R11 | (−) El retorno del foco al cerrar el popover depende del navegador | [Probable] | `cabecera.spec`; si falla, ≈ 0,1 KB de JS que devuelve el foco en el evento `toggle` |
| R12 | (+) Portada ≈ 40 % más corta (≈ 5.670 px frente a 7.470) y ≈ 2/3 menos de texto visible | [Probable] | `altura.spec` y `palabras.spec` |
| R13 | (−) `wa_paquete_*` usa un mapa fijo de nombres comerciales: si el dueño renombra un paquete en la página, el mensaje de WhatsApp conserva el nombre anterior hasta el siguiente despliegue | [Seguro] | Riesgo bajo; el mapa vive en un solo sitio (`bindings.php`) |
| R14 | (+) Se elimina `stack.svg` (Simple Icons): menos peso y 0 riesgo de marcas | [Seguro] | — |

---

## 9. Puntos que requieren al dueño

1. **G0-006:** aprobar este ADR, incluida la enmienda a ADR 002 §2.6.6 (añadir "Agencias" al menú Main en G2).
2. **Nombre comercial del paquete `operacion`:** el orquestador lo llama "Operación y mantenimiento" en Inicio y la tabla aprobada, "Operación Responsable". Lo mismo pasa con `ia` ("IA en producción" frente a "Despliegue Embebido"). Decide copy o el dueño; el id no cambia. Afecta al texto de las tarjetas y al mapa de nombres de los mensajes de WhatsApp.
3. **"Precios en USD, sin impuestos":** la nota de UX depende de la regla R5 de Precios (definir con el contador si se factura ITBIS). Sin confirmación, la nota debería decir solo "Precios en USD".
4. **Proyectos retirados:** se pasan a `draft` con `gad_estado = retirado`. Borrarlos (papelera) es opcional y requiere una orden expresa.
5. **WebSafe:** sigue pendiente (650 en Ajustes, 350 en WhatsApp). El sitio usa el valor de Ajustes y `drift-check` no lo compara hasta que haya decisión.
6. **Valores guardados en producción:** después de subir el plugin 1.1.0, revisar Ajustes y poner SEO 690 y SEM 590 (G1-A).
7. **Analítica:** comprobar en GA4 DebugView, después de publicar, que llegan los 6 eventos (la prueba de Playground solo verifica la emisión).

### Orden de despliegue (lo ejecuta el dueño)

1. G1-P: subir y activar `geboartdev-core` 1.1.0 (Plugins > Añadir > Subir plugin > Reemplazar).
2. G1-A: Ajustes > GeboArt.Dev: revisar los precios (SEO 690, SEM 590), los 20 campos de paquetes y guardar.
3. `node ops/seed-projects.mjs --sincronizar` (dry-run) → G1-S → `--confirm`.
4. G1: subir `geboartdev.zip` 1.3.0, **sin activar**.
5. `node ops/drafts.mjs --actualizar --backup AAAA-MM-DD` (dry-run) → G1c → `--confirm`. Revisar con `wp_theme_preview`.
6. Día de publicar: `node ops/verificar-enlaces.mjs` (salida 0) y `node ops/drift-check.mjs` (sin `precio-distinto-del-aprobado` ni `mencion-retirado`).
7. G2: activación (ADR 002 §9.3), "Agencias" en el menú Main, publicar /para-agencias/, /como-trabajo/ y /forward-deployed-engineer/, y revisar `ancla-inexistente`.

Fuentes externas consultadas: [web.dev, same-document view transitions Baseline](https://web.dev/blog/same-document-view-transitions-are-now-baseline-newly-available) · [caniuse, cross-document view transitions](https://caniuse.com/cross-document-view-transitions) · [Bugzilla 2001878](https://bugzilla.mozilla.org/show_bug.cgi?id=2001878).

[[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev|Índice del proyecto]]

## Aprobación y enmiendas del dueño (2026-12-11)
- ADR 006 **APROBADO** por el dueño (incluida la enmienda a ADR 002: "Agencias" en el menú Main en la activación).
- Nombre del paquete mensual de mantenimiento: **WebSafe** (el dueño lo prefiere a "Operación y mantenimiento" / "Operación Responsable"). Se unifica con la clave existente `precio_websafe`: no hay un paquete "Operación" aparte. Valor por defecto en código: 890/mes (tabla aprobada); el valor guardado en Ajustes manda (hoy 650). Precio final de WebSafe: lo fija el dueño en Ajustes.
- Servicio de IA: nombre **"IA en producción"** (sustituye a "Despliegue Embebido" en el sitio).
- Leyenda de precios: **"Precios en USD, sin impuestos"** (ITBIS se suma en factura cuando aplique).
