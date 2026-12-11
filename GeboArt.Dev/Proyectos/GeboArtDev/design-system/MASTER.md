---
tipo: design-system
proyecto: GeboArtDev
estado: vigente-v1.2
version: 1.2
fecha: 2026-12-11
fecha_v1_1: 2026-12-08
fecha_v1_0: 2026-11-30
autor: ux-designer
tags: [GeboArtDev, design-system]
---

# Design system MASTER: GeboArt.Dev (tema WordPress FDE)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · UX: [[UX - tema WordPress FDE]], [[UX - rediseno visual tema FDE]] y [[UX - sitio comercial y movimiento 1_3_0]] · Spec: [[Spec - tema WordPress FDE]] y [[Spec - sitio comercial y movimiento 1_3_0]] · Decisiones: [[Decision - tema WordPress Stitch 2026-11-30]], [[Decision - rediseno visual tema 2026-12-08]] y D1-D5 de [[Propuesta consolidada - sitio comercial y movimiento 2026-12]] · Dirección de arte: [[Direccion de arte - rediseno visual tema FDE]] y [[Direccion de arte - comercial y movimiento 2026-12]]

## Nota de versión

**Versión 1.2 (2026-12-11): sitio comercial y movimiento (tema 1.3.0).** Base: decisión D4 (franja de tecnologías en movimiento, enmienda de §8, aprobada por el orquestador por delegación del dueño) y spec 1.3.0 aprobada.
- Cambia §8: se **recupera la franja de tecnologías en movimiento** con botón de pausa visible, pausa con hover y foco, y lista estática con `prefers-reduced-motion: reduce` o sin JS. Revoca el punto "se retira la cinta animada" de v1.1.
- Nuevo §8.1: **tokens de movimiento** `mov-*` (estado, pulsación, hover, entrada, entrada-hijo, escalonado, acordeón, recorrido, recorrido-vuelta, cinta, página y distancias). Se retira `fade-in-up` (1.000 ms, 40 px): lo sustituye `mov-entrada` (500 ms, 16 px), que ya era `custom.gad.motion.entrada` desde v1.1.1.
- Nuevo §8.2: catálogo de animaciones permitidas y reglas de límite (máx. 2 activas, sin contadores, H1 y LCP sin animar, logo intocable).
- Cambia §10: **tecnologías solo como texto**; se suspende el sprite de logos de stack (Simple Icons). Sin logos de terceros.
- Cambia §2.5 y §3.2: los **precios de paquetes van en `text`** (no en `accent-text`) con cifras tabulares; `cifra` queda para numeración y cifras sueltas aprobadas.
- Nuevo en §2.5: el **selector de modo de la cabecera** se presenta compacto (botón de icono `control` + menú) para que el único naranja de la cabecera sea el CTA.
- Cambia §4.1: objetivo de altura de portada **≤6.000 px a 1440 y ≤10.000 px a 390** (antes 7.000 / 12.000).
- Sin cambios: primitivas, tokens semánticos, bandas, escala tipográfica (salvo el uso de `cifra`), radios, sombras, z-index, logo e iconos Lucide. **0 colores nuevos.**

**Versión 1.1.1 (2026-12-09), erratas de implementación (ADR 003):** se registran en §11.2 los tokens de `theme.json` que la implementación añadió y que MASTER no listaba: `custom.gad.mode.<modo>.reticula` y `custom.gad.common.brillo` (retícula D9 y brillo del hero), `custom.gad.layout` (`indice-movil` 44 px, `scroll-padding-indice` 140 px, `icono-circulo` 48 px y `icono-circulo-lg` 56 px) y `custom.gad.motion.entrada` (500 ms, 16 px, `cubic-bezier(0.16, 1, 0.3, 1)`, la propuesta de §8). Desviación de altura: el padding de banda se aplica a 60 % de los tokens de §4.1 mediante CSS (palanca L1), sin cambiar los tokens publicados.

**Versión 1.1 (2026-12-08): rediseño visual "Evidencia a la vista".** Aprobada por la decisión del 2026-12-08 (puntos 1 y 5).
- Nuevo: tamaños tipográficos `statement`, `lead` y `cifra` (§3.2).
- Nuevo: bandas de fondo por modo (`banda-base`, `banda-superficie` y `banda-marca`) y el color contextual del panel plano (§2.4).
- Nuevo: regla de uso del acento naranja 60-30-10 con sus prohibiciones (§2.5) y las razones de contraste de todos los pares nuevos en los 3 modos (§2.6).
- Nuevo: padding de sección por densidad (`seccion-aire`, `seccion-modular` y `seccion-detalle`) (§4.1).
- Cambia: los enlaces de texto dejan de ser naranjas (pasan a `text` con flecha y subrayado). `accent-text` se reserva para el énfasis, la numeración, el motivo "/" y los errores (§2.5).
- Cambia: iconografía con Lucide en un sprite autoalojado y trazo de 1,5 px; logos de stack de Simple Icons (§10). *(Logos de stack suspendidos en v1.2.)*
- Se retira: la cinta animada de tecnologías y su botón de pausa (§8). La sustituye una fila estática. *(Revocado en v1.2.)*
- Sin cambios: primitivas de color, tokens semánticos de §2.2, `display-*` y el resto de la escala, radios, sombras, z-index y logo.

**Versión 1.0 (2026-11-30):** tokens del manual para los 3 modos con contraste AA, escala, espaciado, radios, sombras, z-index, movimiento, logo e iconografía.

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
| `--gad-color-accent-text` | `flush-orange` #FF7B00 | `flush-orange-300` #FFB066 | `flush-orange-ink` #A84F00 | Texto naranja: énfasis del H1, numeración de pasos, motivo "/" del eyebrow, cifras, mensajes de error. **Desde v1.1, ya no se usa para enlaces** (§2.5). **Desde v1.2, tampoco para precios** |
| `--gad-color-brand` | `orient` #006884 | `orient` #006884 | `orient` #006884 | Relleno de marca (botón de marca, banda CTA) |
| `--gad-color-on-brand` | `white` | `white` | `white` | Texto sobre Orient o Blue Stone |
| `--gad-color-border-subtle` | `rgba(61,139,163,.28)` (orient-400) | `rgba(255,255,255,.18)` | `rgba(0,104,132,.18)` (orient) | Líneas decorativas, divisores, borde de tarjetas (no exige 3:1) |
| `--gad-color-border-strong` | `orient-400` #3D8BA3 | `orient-200` #CBE0E8 | `slate-ink` #2B5968 | Borde de inputs, checkboxes, controles que dependen del borde y trazos de diagrama (exige 3:1) |
| `--gad-color-focus` | `flush-orange` #FF7B00 | `paper` #F8FAFC | `blue-stone` #005468 | Anillo de foco (sobre la banda marca, `paper` en los 3 modos: §2.4) |
| `--gad-color-selected-bg` | `flush-orange` #FF7B00 | `paper` #F8FAFC | `orient` #006884 | Opción activa del selector de modo, chip de filtro activo |
| `--gad-color-selected-text` | `ink` #031217 | `orient-800` #003B4A | `white` | Texto de la opción activa |
| `--gad-color-scrim` | `rgba(3,18,23,.72)` | `rgba(3,18,23,.72)` | `rgba(3,18,23,.72)` | Fondo detrás de modales y menú móvil |
| `--gad-color-header` | `rgba(3,18,23,.90)` | `rgba(0,59,74,.90)` | `rgba(243,248,250,.92)` | Cabecera fija con scroll (con `backdrop-filter: blur(12px)`) |
| `--gad-gradient-brand` | `linear-gradient(135deg, #006884, #005468)` | igual | igual | Banda marca, celda de marca, CTA final y pie (degradado de la portada del manual) |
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

### 2.4 Bandas de fondo por modo (v1.1)

Cada sección de página va dentro de una banda a sangre. Las bandas **no crean colores nuevos**: son usos con nombre de tokens existentes.

| Token de banda | Oscuro | Medio | Claro | Uso |
|---|---|---|---|---|
| `--gad-banda-base` | `bg` #031217 | `bg` #003B4A | `bg` #F3F8FA | Secciones de aire y de detalle; hero |
| `--gad-banda-superficie` | `surface` #07242E | `surface` #005468 | `surface` #FFFFFF + borde superior e inferior `border-subtle` | Secciones modulares (bento, oferta, encaje) |
| `--gad-banda-marca` | `gradient-brand` | igual | igual | Proceso y CTA final; también la **celda de marca** dentro de otra banda. Máximo 3 momentos de marca por página |
| `--gad-color-panel` (contextual) | sobre banda base: `surface` · sobre banda superficie: `bg` | sobre base: `surface` · sobre superficie: `bg` | sobre base: `surface` (+ `shadow-sm`) · sobre superficie: `control` | Fondo de diagramas, terminal y marcos (panel plano con retícula de 32 px) |

Reglas:
1. Nunca dos bandas seguidas con el mismo fondo.
2. Sobre `banda-marca` solo van: texto `white` o `paper`, botón primario naranja con texto `ink`, botón secundario con borde y texto blancos y foco `paper`.
3. La retícula del panel plano usa `border-subtle` (en claro, `rgba(0,104,132,.10)`) cada 32 px. El brillo decorativo es Orient al 16 % y ningún texto queda por debajo de 4,5:1 contra el tono más claro del brillo (en oscuro, la mezcla #032028 da unos 16:1 con `text`).

### 2.5 Uso del acento naranja (v1.1)

**Regla 60-30-10 por pantalla:** 60 % `banda-base`, 30 % `banda-superficie`, `banda-marca` y paneles, y 10 % acento.

| Uso permitido | Token | Notas |
|---|---|---|
| CTA principal (relleno) | `accent` + `on-accent` | **Uno por pantalla.** Los CTA de tarjeta pasan a botón secundario o enlace con flecha |
| Énfasis del H1 ("preparada para crecer.") | `accent-text` | Texto grande |
| Numeración de pasos y cifras (`cifra`) | `accent-text` | Fuera de la banda marca |
| Motivo "/" del eyebrow y punto de estado | `accent` (decorativo) o `accent-text` (si tiene significado) | El punto del logo siempre es #FF7B00 |
| Borde de aviso de emergencias y borde superior de "Es para ti si" | `accent-text` | Gráfico ≥ 3:1 |
| Punto de "resultado" en diagramas | `accent-text` | En claro #A84F00 (4,78 sobre el panel) |
| Errores | `accent-text` | Con icono y prefijo "Error:" |

| Prohibido | Motivo |
|---|---|
| Naranja como texto o trazo sobre `banda-marca` | #FF7B00 / #006884 = 2,44:1 y / #005468 = 3,28:1 |
| #FF7B00 como gráfico con significado en el modo claro | 2,43:1 sobre `bg`; se usa `accent-text` |
| Texto naranja sobre `control` en el modo medio | 3,52:1 |
| Enlaces de texto en naranja | Diluye el acento; desde v1.1, los enlaces van en `text` con flecha "→" y subrayado al pasar el puntero o con foco |
| Más de un botón naranja en la misma banda | Compiten entre sí; la excepción es el primer viewport (cabecera + hero, mismo destino) |
| **(v1.2)** Precios de paquetes en naranja | Con 4 a 10 precios por pantalla el acento supera el 10 % y compite con el CTA. Los precios van en `text` con `tabular-nums`; "Desde" y la unidad en `text-muted` |
| **(v1.2)** Opción activa del selector de modo visible en naranja en la cabecera | Duplica el naranja del CTA. En la cabecera el selector es un botón de icono `control` + borde `border-strong` (3,47 / 4,64 / 6,63 frente a `control`) que abre un menú; `selected-bg` solo se ve dentro del menú abierto |

### 2.6 Contraste de los pares nuevos de v1.1

Todos los valores se calculan con las luminancias de §2.3. El hover del botón secundario sobre la banda marca (blanco al 12 % sobre #006884 = #1F7A93, luminancia 0,1633) es el único color resultante nuevo.

| Par | Oscuro | Medio | Claro | Resultado |
|---|---|---|---|---|
| `text` / panel sobre banda base | 15,43 | 8,13 | 19,04 | AA |
| `text` / panel sobre banda superficie | 18,20 | 11,64 | 16,41 | AA |
| `text-muted` / panel sobre banda base | 11,81 | 6,23 | 7,69 | AA |
| `text-muted` / panel sobre banda superficie | 13,94 | 8,91 | 6,63 | AA |
| `accent-text` (cifra, punto) / banda base | 7,33 | 6,76 | 5,19 | AA |
| `accent-text` / banda superficie | 6,22 | 4,72 | 5,55 | AA |
| `accent-text` / panel sobre banda superficie | 7,33 | 6,76 | 4,78 | AA |
| `border-strong` (trazo de diagrama) / panel sobre banda base | 4,17 | 6,23 | 7,69 | ≥ 3 |
| `border-strong` / panel sobre banda superficie | 4,92 | 8,91 | 6,63 | ≥ 3 |
| `white` / banda marca (inicio · fin) | 6,34 · 8,51 | igual | igual | AA |
| `paper` / banda marca (inicio · fin) | 6,06 · 8,13 | igual | igual | AA |
| Foco `paper` / banda marca (inicio) | 6,06 | igual | igual | ≥ 3 |
| `white` / hover del secundario en banda marca (#1F7A93) | 4,92 | igual | igual | AA |
| `on-accent` / CTA naranja sobre banda marca | 7,33 | igual | igual | AA (el borde del botón frente al degradado, 2,44, no aplica: se identifica por su texto) |
| `text-muted` (primer tramo del H1) / banda base | 13,94 | 8,91 | 7,18 | AA incluso como texto normal |
| Referencia prohibida: #FF7B00 / banda marca | 2,44 · 3,28 | igual | igual | Falla: prohibido (§2.5) |

**v1.2:** la 1.3.0 no crea pares nuevos; la tabla de pares que usa (franja, tarjetas de paquete, tabla comparativa, selector compacto, rótulo "Interfaz ilustrativa") está en [[UX - sitio comercial y movimiento 1_3_0]] §10 y sale de §2.3 y §2.6.

---

## 3. Tipografía

### 3.1 Familias

| Token | Valor | Origen |
|---|---|---|
| `--gad-font-sans` | `"Gilroy", "Plus Jakarta Sans", ui-sans-serif, system-ui, "Segoe UI", Roboto, Arial, sans-serif` | [Manual] Gilroy. Plus Jakarta Sans es el sustituto que fija el DS de Stitch |
| `--gad-font-mono` | `ui-monospace, "SFMono-Regular", Menlo, Consolas, "Liberation Mono", monospace` | [Derivado] Fuente del sistema (0 KB). Solo para eyebrows técnicos, etiquetas, terminal y `code`/`pre` del blog |

**Se retiran del DS de Stitch:** Instrument Serif (las palabras en cursiva serif como "producción real.") y JetBrains Mono. El manual define una sola familia. El énfasis editorial pasa a **Gilroy Medium Italic** + `--gad-color-accent-text` (en títulos grandes, donde el acento cumple también como texto grande). [Pregunta abierta P-2 si el dueño quiere conservar Instrument Serif como excepción].

**Licencia de Gilroy.** La carpeta `Font/` trae los archivos (`Gilroy Font/*.ttf, *.woff, *.eot`, más `Gilroy-Font.zip`) pero **ningún archivo de licencia** (sin .txt, .pdf ni .html; el contenido del zip no se inspeccionó). Hay duplicados con sufijo "- Copy". Gilroy es una fuente comercial (Radomir Tinkov); el uso web exige licencia web. [Seguro: no hay licencia en la carpeta.] [Probable: los archivos proceden de una descarga sin licencia web.] Hasta que el dueño confirme la licencia web:
- **Con licencia:** autoalojar Gilroy en WOFF2 (convertir desde los WOFF/TTF, si la licencia lo permite) con 5 archivos: Regular 400, Medium 500, SemiBold 600, Bold 700 y MediumItalic 500. `font-display: swap`, `preload` solo de Medium y Regular.
- **Sin licencia (por defecto en desarrollo):** autoalojar **Plus Jakarta Sans** (licencia OFL) con los mismos pesos. Nada de Google Fonts por CDN (H-11).
- Nunca incrustar fuentes en base64 en el HTML (lo que hace Stitch, ~270 KB por página).

Nota: el texto corrido del propio manual parece estar compuesto en Poppins y los títulos en Gilroy [Probable, por la forma de las letras]. El manual solo nombra Gilroy, y esa es la regla.

### 3.2 Escala (15 estilos del DS + 3 nuevos de v1.1)

| Token | Tamaño / interlínea | Peso | Tracking | Uso |
|---|---|---|---|---|
| `display-lg` | 72 / 78 px | 500 | -1.5 px | H1 de portada (≥ 768 px). En v1.1 el H1 combina 500 y 700 en línea (`strong`), sin cambiar el token |
| `display-lg-mobile` | 32 / 36 px | 500 | -0.75 px | H1 de portada (< 768 px) |
| `display-md` | 60 / 66 px | 500 | -1.2 px | H2 del CTA final |
| `display-md-mobile` | 30 / 34 px | 500 | -0.6 px | idem móvil |
| `headline-lg` | 48 / 54 px | 600 | -0.8 px | H1 de páginas interiores y H2 de secciones (máximo 20ch y `text-wrap: balance`) |
| `headline-lg-mobile` | 28 / 34 px | 600 | -0.5 px | idem móvil |
| `headline-md` | 36 / 42 px | 600 | -0.5 px | H2 de páginas y de la entrada. **v1.2:** precio de las tarjetas de paquete de Inicio (`text`, `tabular-nums`) |
| `headline-md-mobile` | 24 / 30 px | 600 | -0.3 px | idem móvil, H3 de tarjetas. **v1.2:** precio de las fichas de Servicios |
| `emphasis` (antes `editorial-serif`) | 72 / 78 px | 500 italic | -1.0 px | Palabra destacada dentro de un H1/H2 (hereda tamaño del título) |
| `emphasis-mobile` | 32 / 36 px | 500 italic | -0.5 px | idem móvil |
| **`statement`** (v1.1) | **48 / 54 px** | **600** | **-0.02 em** | Frases ancla: cierre del Problema, última fila de D1, frase de Sobre mí, cita de la entrada. Máximo 28ch |
| **`statement-mobile`** (v1.1) | **28 / 34 px** | 600 | -0.02 em | idem (< 768 px) |
| **`lead`** (v1.1) | **20 / 30 px** | **400** (600 en promesas) | 0 | Apoyo de sección, subtítulo del hero, promesa de pilar y resultado de paquete. **Color `text`, no `text-muted`.** Sustituye a la clase `gad-lead` gris de 14-16 px |
| **`lead-mobile`** (v1.1) | **18 / 28 px** | 400 | 0 | idem (< 768 px) |
| **`cifra`** (v1.1) | **64 / 64 px** | **700** | -0.02 em, `font-variant-numeric: tabular-nums` | 45 %, "+10 años", numeración de pasos. Color `accent-text` sobre banda base o superficie; `white` sobre banda marca. **v1.2: ya no se usa para precios de paquetes** (§2.5) |
| **`cifra-mobile`** (v1.1) | **44 / 44 px** | 700 | igual | idem (< 768 px) |
| `body-lg` | 16 / 26 px | 400 | 0 | Cuerpo general, texto de tarjeta (v1.1: el texto de tarjeta sube de 14 a 16) y contenido del blog |
| `body-md` | 14 / 22 px | 400 | 0 | Pie, metadatos, notas |
| `label-md` | 14 / 20 px | 500 | 0 | Botones, enlaces del menú, etiquetas de formulario, precio en texto ("Precio fijo tras…") |
| `mono-sm` | 12 / 16 px | 500 | 0.5 px, mayúsculas | Eyebrows técnicos, rótulos "Ejemplo ilustrativo". **Nunca para información esencial larga** |
| `mono-md` | 14 / 20 px | 400 | 0 | `code`, `pre` y terminal |

Extras propuestos (requieren aprobación del dueño, H-02): `prose-lg` 18/30 px peso 400 para el cuerpo de las entradas del blog en ≥ 1024 px (lectura larga) y `label-sm` 12/16 px peso 500 sin mayúsculas para microcopy bajo botones. Si no se aprueban, se usa `body-lg` y `body-md`.

Reglas: un solo H1 por página; tamaño mínimo de texto 12 px y solo en `mono-sm`; texto de párrafo ≥ 14 px; ancho de lectura máximo 72ch; cambio a tokens `-mobile` por debajo de 768 px (H-10). En CSS se recomienda `clamp()` entre el token móvil y el de escritorio para evitar saltos (ej.: H1 `clamp(2rem, 1.2rem + 4vw, 4.5rem)`), manteniendo los valores extremos del token. En `theme.json`, los 3 tokens nuevos van como presets `fluid` con `min` = móvil y `max` = escritorio.

### 3.3 Capas de escaneo (v1.1)

| Capa | Token | Presupuesto |
|---|---|---|
| 1. Titular | `headline-lg` o `display-*` | ≤ 8 palabras (salvo el H1 ancla) |
| 2. Apoyo | `lead` | ≤ 20 palabras |
| 3. Ancla | `cifra`, `statement`, icono o diagrama | 1 por banda como mínimo |
| 4. Ítems | `body-lg` con el título en negrita | 3 a 6 ítems de ≤ 12 palabras |
| 5. Detalle | `body-lg` dentro de `details` o acordeón | Texto literal de la v2.3; nunca precio, SLA, teléfono ni CTA |

---

## 4. Espaciado y layout [DS]

| Token | Valor | Uso |
|---|---|---|
| `gutter-xs` | 4 px | Separación icono-texto mínima |
| `gutter-sm` | 8 px | Chips, separación entre botones apilados |
| `gutter-md` | 16 px | Padding de inputs, separación de párrafos, gap del bento |
| `gutter-lg` | 24 px | Padding de tarjetas en móvil, gap de rejillas |
| `gutter-xl` | 32 px | Padding de tarjetas y celdas |
| `section-gap` | 64 px | Gap entre columnas de casos y entre las 2 secciones de una misma banda |
| `section-pad-y` | 96 px (móvil 64 px) | Padding vertical de sección (v1.0; en v1.1 lo sustituyen los 3 tokens de §4.1 y queda como alias de `seccion-aire`) |
| `page-margin` | 24 px (móvil 16 px en < 390 px opcional) | Margen lateral |

Constantes de layout: contenedor `1280px` · prosa `72ch` (≈ 720 px) · cabecera `80px` (móvil `64px`; **v1.2:** compacta a 64 px tras 80 px de scroll sin cambiar el espacio reservado) · `scroll-padding-top: 96px` para que las anclas y el foco no queden bajo la cabecera fija (+44 px cuando hay barra de anclas en móvil). Breakpoints: `sm 640` · `md 768` · `lg 1024` · `xl 1280`. Rejilla: 1 columna móvil → 2 columnas en `md` → 12 columnas en `lg` (casos 6/6, contratar 5/7, pie 4 columnas). Puntos de control de diseño: 360, 768, 1280 y 1440 (**v1.2:** se añaden 320 y 390).

### 4.1 Padding de sección por densidad (v1.1)

| Token | Escritorio | Móvil | Uso |
|---|---|---|---|
| `seccion-aire` | 96 px | 56 px | Hero, Proceso, CTA final (bandas de "respiración") |
| `seccion-modular` | 72 px | 48 px | Bento, rejillas de tarjetas, oferta |
| `seccion-detalle` | 56 px | 40 px | Acordeones, listas, FAQ |

Se publican como `spacingSizes` de theme.json (seleccionables en el padding del Grupo). Objetivo asociado: **v1.2: portada ≤ 6.000 px a 1440 px y ≤ 10.000 px a 390 px** (presupuesto por banda en [[UX - sitio comercial y movimiento 1_3_0]] §4.1 y §4.5). Antes (v1.1): ≤ 7.000 / ≤ 12.000 px (ver [[UX - rediseno visual tema FDE]] §0).

## 5. Radios [DS]

| Token | Valor | Uso |
|---|---|---|
| `sm` | 6 px | Chips de stack, `code` en línea |
| `DEFAULT` | 12 px | Acordeón FAQ, inputs, botones de opción |
| `md` | 16 px | Tarjetas de datos, tabla |
| `lg` | 24 px | Tarjetas, celdas de bento, paneles, modal |
| `full` | 9999 px | Botones CTA, pills, chips, selector de modo |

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
| `--gad-z-decor` | -1 | Canvas de topología, retícula y degradados |
| `--gad-z-raised` | 10 | Tarjetas con hover |
| `--gad-z-header` | 40 | Cabecera fija |
| `--gad-z-mobile-nav` | 45 | Panel del menú móvil |
| `--gad-z-overlay` | 90 | Scrim |
| `--gad-z-modal` | 100 | Modal |
| `--gad-z-skip` | 200 | Enlace "Saltar al contenido" al recibir foco |

Valores bajos a propósito: los widgets de terceros (Chatway, Pojo Accessibility, GTranslate flotante) usan z-index muy altos y deben quedar por encima del tema, no competir con él (H-08).

## 8. Movimiento [DS] (v1.2)

Histórico v1.0 (se conserva como referencia): `fade-in-up` 1000 ms, 40 px, `cubic-bezier(0.16, 1, 0.3, 1)` (**retirado en v1.2**); `accordion-toggle` 300 ms `cubic-bezier(0.2, 0, 0, 1)` (= `mov-acordeon`); `state-change` 150 ms `ease-out` (= `mov-estado`). Histórico v1.1: se retiró la cinta animada (**revocado en v1.2 por D4**).

Reglas generales (vigentes): el contenido es visible por defecto y toda animación se declara dentro de `@media (prefers-reduced-motion: no-preference)`; sin JS o sin soporte del navegador, estado final visible. El H1 del hero y la imagen LCP no se animan ni empiezan invisibles. Con `prefers-reduced-motion: reduce`: 0 desplazamientos, escalas o animaciones ligadas al scroll; solo cambios de color u opacidad de ≤ 150 ms; `scroll-behavior: auto`. Solo se animan `transform`, `opacity` y `clip-path`. **Máximo 2 animaciones activas por pantalla** (la franja cuenta como una; un grupo escalonado cuenta como una). Ninguna animación en bucle de más de 5 s sin pausa salvo la franja. 0 efectos de más de 3 destellos por segundo. 0 contadores ni cifras animadas. Logo sin animación, opacidad ni escalado (manual 2.3), también en transiciones de página. Sin librerías de animación ni CDN (GSAP, AOS, Lottie, Swiper, Lenis prohibidos; scroll suavizado por JS prohibido).

### 8.1 Tokens de movimiento (v1.2)

| Token | Valor | Curva | Uso |
|---|---|---|---|
| `mov-estado` (= `state-change`) | 150 ms | `ease-out` | Color, borde, subrayado, foco. Único permitido con `reduce` |
| `mov-pulsacion` | 100 ms | `ease-out` | `:active` de botones y tarjetas (`scale(.98)`) |
| `mov-hover` | 240 ms | `cubic-bezier(0.2, 0, 0, 1)` | Elevación de tarjeta, flecha "→" +4 px, cabecera compacta, menú móvil |
| `mov-entrada` (= `custom.gad.motion.entrada`) | 500 ms | `cubic-bezier(0.16, 1, 0.3, 1)` | Aparición de un bloque al entrar en el viewport (por tiempo, una vez; no arrastrada por el scroll) |
| `mov-entrada-hijo` | 320 ms | `cubic-bezier(0.16, 1, 0.3, 1)` | Cada hijo de un grupo escalonado |
| `mov-escalonado` | 36 ms entre hijos, máx. 6 hijos | — | Rejillas (320 + 5 × 36 = 500 ms en total) |
| `mov-acordeon` (= `accordion-toggle`) | 300 ms | `cubic-bezier(0.2, 0, 0, 1)` | `details`, FAQ, "+" que gira 45° |
| `mov-recorrido` | 6.000 ms | `cubic-bezier(0.45, 0, 0.55, 1)` | Captura de página completa que se desplaza dentro del marco al hover/foco; no se repite |
| `mov-recorrido-vuelta` | 600 ms | `cubic-bezier(0.2, 0, 0, 1)` | Regreso de la captura al retirarse |
| `mov-cinta` | 40 s por ciclo (≈ 40 px/s) | `linear` | Franja de tecnologías |
| `mov-pagina` | 220 ms | `cubic-bezier(0.2, 0, 0, 1)` | Transición entre páginas y de modo de color |
| `mov-desplazamiento-entrada` | 16 px | — | Distancia vertical de `mov-entrada` |
| `mov-elevacion` | −4 px | — | Desplazamiento de tarjeta en hover/foco |

### 8.2 Animaciones permitidas (v1.2)

| Animación | Disparador | Token | Con `reduce` |
|---|---|---|---|
| Aparición de bloques | Entrada en el viewport, una vez | `mov-entrada` / `mov-entrada-hijo` + `mov-escalonado` | Estado final |
| Hover/foco de tarjeta | `:hover` (solo `hover: hover`) y `:focus-visible`/`:focus-within`, mismo efecto | `mov-hover` | Solo borde con `mov-estado` |
| Recorrido de captura | Hover o foco, ≥ 1024 px, puntero fino, con captura de página completa | `mov-recorrido` / `mov-recorrido-vuelta` | Estática |
| Franja de tecnologías | Carga, solo con JS y `no-preference` | `mov-cinta` | Lista estática con wrap, sin botón |
| Cabecera compacta | Scroll > 80 px | `mov-hover` | Cambio instantáneo |
| Acordeones | Abrir/cerrar | `mov-acordeon` | Instantáneo |
| Botones | `:active`, `:hover`, `:focus-visible` | `mov-pulsacion`, `mov-hover`, `mov-estado` | Solo color |
| Menú móvil | Abrir/cerrar | `mov-hover` | Opacidad ≤ 150 ms o instantáneo |
| Transición de página y de modo (opcionales) | Navegación interna / cambio de `data-theme` | `mov-pagina` | Sin transición |

**Franja de tecnologías (reintroducida por D4).** Reglas: (1) lista semántica única leída una vez por el lector de pantalla; la copia visual lleva `aria-hidden="true"` e `inert`; (2) la pista no contiene enlaces ni elementos enfocables; (3) botón "Pausar"/"Reanudar" visible, fuera de la pista, ≥ 44 × 44 px, con `aria-pressed`; (4) se pausa con hover, con foco dentro de la franja, con el botón, fuera de pantalla y con la pestaña oculta; (5) con `reduce` o sin JS: lista estática completa, sin botón; (6) **tecnologías solo como texto** en `text-muted` (§10), sin máscara de fundido en los bordes (bajaría el contraste del texto); (7) WordPress u otra tecnología no se destaca sobre las demás.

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
| Reserva de marco de proyecto sin captura (v1.1) | Isotipo blanco (13) | Isotipo blanco (13) | Isotipo color (05) |

- Entrega: **SVG recortado al contenido**, exportado del `.ai`/`.pdf`, subido a la Biblioteca de medios (variante fondo oscuro y variante fondo claro, H-02). PNG de respaldo solo para OG y favicon.
- `alt="GeboArt.Dev"` y enlace a la portada (no a `#about` como en Stitch).
- **Área de respeto (decisión 8 del 2026-11-30):** alrededor del logotipo, un espacio libre igual al diámetro del punto naranja × 2 (≈ la altura de la "e"). **Tamaño mínimo:** logotipo horizontal 120 px de ancho en pantalla; isotipo 32 px de alto; miniatura 16 px (favicon). En cabecera: 28 px de alto en escritorio y 24 px en móvil (≈ 186-216 px de ancho, igual que Stitch). **v1.2:** la cabecera compacta (64 px) conserva el logo a 28 px, sin escalarlo.
- Prohibido (manual 2.3): recolorear, aplicar opacidad (incluido el `group-hover:scale` y transparencias de Stitch sobre el logo: se retira el escalado), deformar, alterar el espaciado, recortar, cambiar la tipografía del logotipo. El punto naranja siempre `#FF7B00`, también en el modo claro (es gráfico, no texto: no aplica 1.4.3). El isotipo **no** se usa como marca de agua ni sobre la retícula o los brillos (v1.1).
- Sobre fotografía: blanco o negro según la luminosidad del fondo (manual 2.2).

## 10. Iconografía

- **Set (v1.1, decisión 5 del 2026-12-08):** **Lucide** (licencia ISC; algunos iconos derivados de Feather son MIT), sin mezclar con otro set. La licencia está en `assets/icons/LICENSE`.
- **Entrega:** un **sprite SVG autoalojado** (`assets/icons/sprite.svg`) con solo los iconos usados (unos 55; lista en [[UX - rediseno visual tema FDE]] §14), referenciado con `<use href>`. Sin librería en tiempo de ejecución ni CDN. Hay que fijar la versión de Lucide, porque cambian nombres entre versiones. **v1.2** añade, si no están ya: `message-circle`, `calendar`, `phone`, `pause`, `play`, `store`, `handshake`, `server-cog`, `clock`, `external-link`, `triangle-alert`, `sun-moon`.
- **Estilo:** trazo de 1,5 px (v1.1; antes 1,6-1,75), extremos redondeados, caja de 24×24 y `currentColor`.
- **Tamaños:** 16 px en chips, 20 px en botones y en línea, 24 px en tarjetas, navegación y modales, y 32-40 px dentro de un círculo `control` de 48-56 px en las rejillas de icono + título.
- Iconos decorativos con `aria-hidden="true"`; botones solo de icono con `aria-label` en español (menú, cerrar).
- Prohibidos los emojis como iconos y el carácter "●" como único indicador (se acompaña siempre de texto).
- Las "lógicas" del isotipo (punto, slash, `<>`) pueden usarse como motivos gráficos decorativos (eyebrow con "/", motivo "<>" del CTA final), nunca deformando el logo.
- **Logos de stack: suspendidos en v1.2.** Las tecnologías se muestran **solo como texto** (franja de §8 y listas de stack). Sin logos de terceros ni de clientes en ningún lugar del sitio. El sprite `assets/icons/stack.svg` (Simple Icons, v1.1) deja de usarse en la interfaz; retirarlo o conservarlo sin uso lo decide el arquitecto.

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
  /* v1.1: bandas (alias de tokens existentes) */
  --gad-banda-base:var(--gad-color-bg);
  --gad-banda-superficie:var(--gad-color-surface);
  --gad-banda-marca:var(--gad-gradient-brand);
}
/* v1.1: panel plano contextual */
.is-style-banda-base       { --gad-color-panel:var(--gad-color-surface); }
.is-style-banda-superficie { --gad-color-panel:var(--gad-color-bg); }
html[data-theme="claro"] .is-style-banda-superficie { --gad-color-panel:var(--gad-color-control); }
/* v1.1: sobre banda marca, foco paper en los 3 modos */
.is-style-banda-marca, .is-style-celda-marca { --gad-color-focus:var(--gad-paper); }
```

### 11.2 theme.json (correspondencia)

- `settings.color.palette`: una entrada por token semántico, con `color: "var(--gad-color-…)"`, para que los bloques del editor cambien con el modo. Slugs: `bg`, `surface`, `control`, `text`, `text-muted`, `accent`, `on-accent`, `accent-text`, `brand`, `on-brand`, `border-subtle`, `border-strong`. Desactivar `custom`, `customGradient` y `defaultPalette` para que el editor no permita colores fuera del sistema.
- `settings.color.gradients`: `brand` → `var(--gad-gradient-brand)`.
- `settings.typography.fontFamilies`: `sans` (Gilroy o Plus Jakarta Sans con `fontFace` de archivos locales `file:./assets/fonts/…woff2`) y `mono` (pila del sistema). `fontSizes`: los 15 estilos como presets con `fluid` min/max = token móvil / escritorio. **v1.1:** se añaden `statement` (`fluid` 28 → 48 px), `lead` (18 → 20 px) y `cifra` (44 → 64 px). Desactivar `customFontSize`.
- `settings.spacing.spacingSizes`: los 8 tokens de la sección 4. **v1.1:** se añaden `seccion-aire` (56 → 96 px), `seccion-modular` (48 → 72 px) y `seccion-detalle` (40 → 56 px) con `clamp()`. `settings.layout`: `contentSize: 72ch`, `wideSize: 1280px`.
- `settings.custom`: `radius` (sm, default, md, lg, full), `shadow` (sm, md, lg; en `styles` por modo vía CSS), `z` y `motion` (duraciones y curvas) → se publican como `--wp--custom--…`.
- **v1.1.1:** `custom.gad.mode.<modo>.reticula` (oscuro y medio: `border-subtle`; claro: `rgba(0,104,132,.10)`), `custom.gad.common.brillo` (`rgba(0,104,132,.16)`), `custom.gad.layout.{indice-movil, scroll-padding-indice, icono-circulo, icono-circulo-lg}` (44, 140, 48 y 56 px) y `custom.gad.motion.entrada` (500 ms, 16 px, `cubic-bezier(0.16, 1, 0.3, 1)`).
- **v1.2:** `custom.gad.motion.{estado, pulsacion, hover, entrada-hijo, escalonado, acordeon, recorrido, recorrido-vuelta, cinta, pagina, desplazamiento-entrada, elevacion}` con los valores de §8.1 (duración, curva y distancia por separado). Se retira el token `fade-in-up` si existe en `theme.json`. Nombres exactos de claves: decisión del arquitecto, manteniendo la correspondencia 1:1 con §8.1.
- Los 3 modos no existen en theme.json: se resuelven con el bloque CSS de 11.1 sobre `html[data-theme]`.
- **v1.1:** las bandas se aplican como estilos de bloque del Grupo (`is-style-banda-base`, `-superficie` y `-marca`); la lista completa de estilos nuevos está en [[UX - rediseno visual tema FDE]] §21 y la decide el arquitecto. **v1.2:** estilos nuevos propuestos `is-style-tarjeta-ruta`, `is-style-tarjeta-paquete`, `is-style-caso` (evolución de `is-style-navegador`) e `is-style-cinta` (ver [[UX - sitio comercial y movimiento 1_3_0]] §5).

---

## 12. Trazabilidad

Comandos `search.py` (ui-ux-pro-max) de esta sesión, sin datos privados en las consultas:
- `search.py "B2B engineering consultant portfolio dark technical" --design-system -p "FDE portfolio"` → patrón "Trust & Authority + Conversion", estilo "Accessible & Ethical", Plus Jakarta Sans. **Uso:** se toman las reglas de accesibilidad (foco 3-4 px, enlace de salto, 44×44, reduced motion, pausa de carruseles) y la confirmación de Plus Jakarta Sans como sustituto. Su paleta (navy/azul) **se descarta**: manda el manual.
- `--domain color "teal orange dark"` → sin paleta aplicable (todas genéricas); se descarta.
- `--domain typography "geometric sans editorial serif"` → Outfit / Playfair; se descarta: manda Gilroy.
- `--domain ux "reduced motion marquee animation"`, `"modal focus trap keyboard"`, `"dark mode color scheme"` → reglas de reduced motion, máximo 1-2 animaciones por vista, foco visible, foco no oculto bajo elementos fijos (`scroll-padding-top`), color nunca como única señal.
- Fallback sin coincidencia (tras reintento): selector de modo/tema (`"theme switcher dark light toggle"`, `"dark mode preference"`), iconos (`"outline icon set"`), acordeón (`"accordion faq"`). Se aplica el criterio WAI-ARIA estándar documentado en el UX.
- `--stack wordpress` no existe en el buscador; no hay guía de stack WordPress.

**v1.1 (2026-12-08):**
- `"bento grid landing" --domain landing` → Bento Grid Showcase (alta densidad sin desorden, apilado en móvil, estado final legible con reduced motion). Base de las celdas y de §2.4.
- `"accordion progressive disclosure" --domain ux` → Heading Line Balance (`max-inline-size: 20ch; text-wrap: balance`). Aplicado a `headline-lg`.
- `"horizontal scroll snap carousel" --domain ux` y `"sticky scroll sections" --domain ux` → sin scroll de página horizontal, reduced motion sin scroll-jacking, padding igual a la altura de la cabecera.
- `"dark technical minimal" --domain style` → Minimalism & Swiss Style (contraste 4,5, teclado, foco visible, reduced motion). Confirma un solo acento.
- `"statement large type scale" --domain typography` → Bebas Neue / Inter por CDN: **descartado** (manda la familia única autoalojada).
- Fallback sin coincidencia (tras reintento): `"outline line icons svg"` y `"lucide icons"` (icons), `"accordion expand collapse"` y `"accordion"` (ux), `"timeline steps process"` (ux). Se aplican la decisión 5 (Lucide) y el patrón WAI-ARIA.
- Contraste: los pares nuevos de §2.6 se calculan con las luminancias de §2.3. El único tono resultante nuevo es #1F7A93 (luminancia 0,1633), del hover del secundario sobre la banda marca.

**v1.2 (2026-12-11):**
- `"marquee pause motion" --domain ux` → Reduced Motion y Excessive Motion (1-2 elementos animados por vista). Base de las reglas de §8.
- `"animation duration easing" --domain ux` → Duration Timing (tokens compartidos, no una duración única) y Easing (desaceleración al entrar, lineal en progreso constante). Base de §8.1; `linear` solo en la franja.
- `"hover focus card" --domain ux` → Hover vs Tap y Hover States: el hover nunca es la única vía; mismo efecto con foco.
- `"sticky header shrink" --domain ux` → Sticky Navigation: compensar la altura de la cabecera; la cabecera compacta no cambia el espacio reservado.
- `"Conversion + Trust" --domain landing` (reintento tras `"service agency trust"` sin coincidencia) → Trust & Authority + Conversion: pausar el carrusel con foco/hover y estado estático con reduced motion. Base de las reglas de la franja. Logos y paleta navy: descartados.
- Detalle completo de las consultas de la 1.3.0 en [[UX - sitio comercial y movimiento 1_3_0]] §16.

[[Proyectos/GeboArtDev/GeboArtDev]]
