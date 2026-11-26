---
tags: [portal-institucional-lmd, ux]
fecha: 2026-11-21
historia: HU-PR2
spec: "[[Spec - activos-base-y-portada-d4]]"
estado: listo para ADR de feature
---
# UX - Activos base y portada D4 con estilos de Actualidad

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - activos-base-y-portada-d4]] · Base: [[Narrativa-y-UX]] §3, §5.2, §5.6, §5.9 · Tokens: [[Direccion de Arte - Big Idea]] §2-3, §5.3, §5.5 · Decisiones: [[Decision - Aprobacion Estructura 2026-11-19]] (D2 a D5) · [[Decision - Aprobacion ADR Sistema 2026-11-19]] (Q2) · ADR: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] DS-07 (`portada.noticias.*`)

Alcance: portada en orden D4 (Territorio → Dato → Servicio → Rendición de cuentas → Actualidad) en móvil y escritorio, y los dos estilos del bloque de noticias (`destacada` por defecto, `carrusel`) conmutables en el Customizer, con sus estados vacío, sin JS y movimiento reducido. HU-13.x no requiere diseño nuevo: aplica los tokens aprobados. El directorio de la banda Territorio está en [[UX - integridad-de-datos-sellos-y-directorio]]; la barra de herramientas, en [[UX - cabecera-pie-migas-y-herramientas]].

## 1. Historias cubiertas
| Historia | Qué diseña esta nota | Criterios |
|---|---|---|
| HU-13.1 a HU-13.3 | Aplicación de tokens, Poppins 400/500/600/700, sprite; sin terceros | CA-10 |
| HU-14.1 | Orden D4, 1 solo H1, secciones vacías ausentes, sin sellos ni cifras sin fuente | A2 3.02.e.ii, 4.01.h, 7.01.m, 7.01.w |
| HU-14.2 | Estilos `destacada` y `carrusel`, carrusel manual sin bucle, lista sin JS, reduced motion, sin relleno | CA-11 |
| HU-14.3 | Sección Dato con hasta 4 tarjetas | Datos con fuente y fecha |
| HU-14.4 | Meta de noticia: fecha · lugar · fuente o autor | A2 4.02.d |
| HU-18.4 | Decisiones de diseño que protegen LCP y CLS | CA-18 |

## 2. Recomendación y justificación de stack visual
Sin cambios frente a [[Narrativa-y-UX]] §4.1: Kit SDD + `--lmd-*`, sprite SVG lineal, Bootstrap solo como rejilla vendorizada, **0 librerías de carrusel** (scroll-snap de CSS + botones, según ADR §2.9) y **0 gráficos** en P1. Un carrusel de terceros añadiría JS, terceros y riesgo B2 sin beneficio.

## 3. Flujos
- **Ciudadana en móvil:** abre la portada → lee el H1 y la frase → la primera sección es Territorio (directorio) → barra de herramientas → Dato → Servicio → Rendición → Actualidad. Ningún bloque precede a Territorio salvo el H1.
- **Periodista:** llega a Actualidad → ve fecha, lugar y fuente en cada noticia → "Ver todas las noticias".
- **Editor de Comunicaciones (Customizer):** Apariencia → Personalizar → "Portada: noticias" → elige "Noticia destacada con lista" o "Carrusel manual" → ajusta cantidades → Publicar. Sin código ni despliegue. La vista previa del Customizer muestra el estilo elegido.
- **Caminos de error:** sin noticias con lugar → la sección Actualidad no existe; menos noticias que las configuradas → solo las existentes; sin indicadores válidos → sin sección Dato; sin servicios → sin sección Servicio; sin JS → carrusel visto como lista; imagen ausente en una noticia → tarjeta sin imagen (sin marcador gris ni imagen de banco).

## 4. Wireframes

### 4.1 Portada, móvil (≤ 400 px)
```
[ cabecera: ver UX de cabecera ]
┌──────────────────────────────────────┐
│ H1 Liga Municipal Dominicana         │ display 28 px, 700
│ {texto_hero: frase A o B}            │ body 16; ausente si vacío
├── ▬ TERRITORIO (banda navy) ─────────┤ filete rojo 4×32
│ H2 Encuentre su municipio            │
│ [directorio: ver UX de integridad]   │
│ → Abrir el visor SIG (pestaña nueva) │
├──────────────────────────────────────┤
│ [barra de herramientas]              │ justo después de Territorio
├── ▬ DATO ────────────────────────────┤ solo si hay ≥ 1 indicador válido
│ H2 Datos municipales                 │
│ ┌──────────────────────────────────┐ │
│ │ H3 {Indicador}                   │ │ 14-16, 500, muted
│ │ {valor} {unidad}                 │ │ data 32, 700, tabular
│ │ Fuente: {fuente} (enlace)        │ │
│ │ Actualizado: {21 de noviembre de 2026}      │ │ <time>
│ │ → Ver datos y metodología: {ind.}│ │
│ └──────────────────────────────────┘ │ ×1-4 apiladas, gap 16
├── ▬ SERVICIO ────────────────────────┤ solo si hay servicios
│ H2 Servicios a los gobiernos locales │
│ ┌ H3 {servicio} (enlace) ──────────┐ │
│ │ {descripción breve}              │ │ ×0-8 (servicios_cantidad)
│ └──────────────────────────────────┘ │
│ → Ver todos los servicios            │
├── ▬ RENDICIÓN DE CUENTAS ────────────┤
│ H2 Transparencia y datos abiertos    │
│ → Portal de Transparencia (se abre…) │ cada enlace 44 px de alto
│ → Datos abiertos de la LMD en        │
│   datos.gob.do (se abre…)            │
│ → Cómo publicamos los datos          │ solo con página asignada
├── ▬ ACTUALIDAD ──────────────────────┤ estilo destacada (por defecto)
│ H2 Noticias                          │
│ [img 16:9, width/height, alt]        │
│ H3 {titular} (enlace único)          │
│ {12 nov. 2026} · {Santiago} ·        │
│ Fuente: {Comunicaciones LMD}         │
│ {extracto 2-3 líneas}                │
│ ─ H3 {titular 2}                     │ lista 0-3
│   {fecha} · {lugar} · Fuente: {x}    │
│ ─ H3 {titular 3} …                   │
│ → Ver todas las noticias             │
└──────────────────────────────────────┘
[ pie ]
```

### 4.2 Actualidad estilo carrusel, móvil
```
├── ▬ ACTUALIDAD ──────────────────────┤
│ H2 Noticias                          │
│ ┌──────────────────────────────────┐ │ región aria-roledescription="carrusel"
│ │ [img 16:9]                       │ │ diapositiva 1 de {n}
│ │ H3 {titular} (enlace)            │ │
│ │ {fecha} · {lugar} · Fuente: {x}  │ │
│ │ {extracto}                       │ │
│ └──────────────────────────────────┘ │ ← sin texto sobre la foto
│ [‹ Anterior]  Noticia 1 de 4  [Siguiente ›]
│  aria-disabled   role=status (polite)  44 px de alto
│ → Ver todas las noticias             │
```
Sin JS: las {n} noticias como lista vertical (mismo marcado de tarjeta). Botones ocultos (se insertan por JS).

### 4.3 Portada, escritorio (≥ 1024 px, 12 col, contenedor 1200)
```
┌────────────────────────────────────────────────────────────────────────────────────┐
│ H1 Liga Municipal Dominicana (36 px)                                                │
│ {texto_hero}                                                                        │
├─ ▬ TERRITORIO (navy) ── col 1-5 directorio · col 6-12 visor SIG ───────────────────┤
├────────────────────────────────────── [Imprimir][PDF][Correo] Texto [A][A+][A++] [Contraste]
├─ ▬ DATO ───────────────────────────────────────────────────────────────────────────┤
│ ┌ 3 col ──────┐ ┌ 3 col ──────┐ ┌ 3 col ──────┐ ┌ 3 col ──────┐  (1-4 tarjetas;      │
│ │ {Indicador} │ │             │ │             │ │             │   con 1-3, cada una  │
│ │ {valor}     │ │             │ │             │ │             │   ocupa 4 col y se   │
│ │ Fuente →    │ │             │ │             │ │             │   alinea a la izq.)  │
│ │ Actualizado │ │             │ │             │ │             │                      │
│ └─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘                      │
├─ ▬ SERVICIO ── tarjetas de 3 col (4 por fila) ─────────────── → Ver todos los servicios
├─ ▬ RENDICIÓN DE CUENTAS ── 3 enlaces destacados de 4 col ──────────────────────────┤
├─ ▬ ACTUALIDAD (destacada) ─────────────────────────────────────────────────────────┤
│ ┌ col 1-7 ─────────────────────────────┐ ┌ col 8-12 ──────────────────────────────┐ │
│ │ [img 16:9]                           │ │ H3 {titular 2}                          │ │
│ │ H3 {titular destacado}               │ │ {fecha} · {lugar} · Fuente: {x}         │ │
│ │ {fecha} · {lugar} · Fuente: {x}      │ │ ─────────────────────────────────────── │ │
│ │ {extracto}                           │ │ H3 {titular 3} …                        │ │
│ └──────────────────────────────────────┘ │ H3 {titular 4} …                        │ │
│                                          └─────────────────────────────────────────┘ │
│                                                              → Ver todas las noticias │
└────────────────────────────────────────────────────────────────────────────────────┘
Lista = 0 → la destacada usa col 1-12: imagen col 1-7, texto col 8-12.
```
**Carrusel en escritorio:** una diapositiva a la vez a 12 col (imagen col 1-7, texto col 8-12); controles bajo la diapositiva alineados a la derecha: `[‹ Anterior] Noticia 2 de 4 [Siguiente ›]`.

## 5. Especificación de componentes
| Componente | Medidas | Tokens | Semántica y ARIA | Teclado y movimiento |
|---|---|---|---|---|
| Hero | padding 32/24 móvil, 48 escritorio; frase `max-inline-size: 70ch` | `--lmd-font-size-display`, `--lmd-text`; frase `--lmd-text-muted` | `<h1>` único; frase `<p>` | No aplica |
| Encabezado de sección | filete 4 × 32 encima del H2; separación 48 px móvil / 64 px escritorio | `--color-red`, `--lmd-font-size-h2` | `<section aria-labelledby>` al H2 | No aplica |
| Tarjeta de dato | padding 24, radio 4, borde 1 px | `--lmd-surface`, `--lmd-control-border`, valor `--lmd-font-size-data` 700 `tabular-nums` | `<article>`; H3; fecha `<time datetime>`; la tarjeta no es enlace | Enlace "Ver datos y metodología: {indicador}"; sin animación del número |
| Tarjeta de servicio | padding 24, radio 4 | `--lmd-surface`, titular `--lmd-link` | H3 con el enlace (1 tab) | No aplica |
| Enlace de rendición | alto mín. 44 px, icono 20 | `--lmd-link`, subrayado | `lmd_external_link()` en los externos | No aplica |
| Tarjeta de noticia | imagen 16:9 con `width`/`height`; padding 16 | titular `--lmd-link` 600 h3; meta `--lmd-text-muted` small | `<article>`; imagen dentro del mismo enlace que el titular o `alt=""` si repite el titular; meta con `<time>` | 1 parada de tabulación por noticia |
| Carrusel | pista `overflow-x: auto; scroll-snap-type: x mandatory`; diapositiva 100 % | igual que tarjeta | contenedor `role="region" aria-roledescription="carrusel" aria-labelledby` al H2; cada diapositiva `role="group" aria-roledescription="diapositiva" aria-label="{i} de {n}"`; las no visibles con `inert` | Tab a Anterior y Siguiente (`<button>`); sin bucle: en la 1.ª Anterior `aria-disabled="true"`, en la última Siguiente igual; sin autoplay; con reduced motion `scroll-behavior: auto` |
| Botones Anterior/Siguiente | 44 × 44 mín. (texto + icono 20), padding 8/16, radio 4 | fondo `--lmd-surface`, texto `--lmd-action-primary`, borde `--lmd-control-border`; deshabilitado: fondo `--lmd-surface-alt`, texto `--lmd-text-muted` | nombre "Noticia anterior" / "Noticia siguiente" (contiene el texto visible) | Enter/Espacio; el foco se queda en el botón |
| Indicador de posición | small 500 | `--lmd-text-muted` | `role="status"` con "Noticia {i} de {n}" | Se actualiza también al deslizar |

**Customizer (nativo, solo microcopy):** sección "Portada: noticias". Control radio "Estilo del bloque de noticias": "Noticia destacada con lista" (por defecto) · "Carrusel manual". Descripción: "El carrusel no avanza solo; las personas lo mueven con los botones Anterior y Siguiente." Números: "Noticias en el carrusel (de 2 a 5)" · "Noticias en la lista (de 0 a 3)" · "Categoría de las noticias". Ayuda: "Solo aparecen noticias con lugar indicado."

**Rendimiento (CA-18):** la imagen LCP es la de la noticia destacada o de la 1.ª diapositiva solo si queda en la primera pantalla; en móvil la primera pantalla es el H1 + Territorio, así que todas las imágenes de Actualidad llevan `loading="lazy"` en móvil y la LCP será texto. Todas las imágenes con `width`/`height` y relación 16:9 reservada (CLS). Poppins 400 precargada, `font-display: swap`.

## 6. Estados de UI
| Bloque | Vacío | Parcial | Sin JS | Movimiento reducido | Deshabilitado |
|---|---|---|---|---|---|
| Hero | `texto_hero` vacío → solo H1 | No aplica | Igual | No aplica | No aplica |
| Dato | 0 válidos → sección ausente | 1-4 tarjetas; desactualizada con chip | Igual | Sin animación (siempre) | No aplica |
| Servicio | `servicios_cantidad` = 0 o sin servicios → ausente | Las existentes | Igual | No aplica | No aplica |
| Rendición | Enlace sin URL o sin página → no aparece; 0 enlaces → ausente | Los existentes | Igual | No aplica | No aplica |
| Actualidad destacada | 0 noticias con lugar → ausente | 1 destacada + 0-3 en lista | Igual | No aplica | No aplica |
| Actualidad carrusel | 0 → ausente; 1 noticia → se muestra como destacada sin controles | 2-5 diapositivas; con menos de las configuradas, las existentes | Lista vertical | Cambio instantáneo | Anterior/Siguiente en extremos: `aria-disabled` + texto de posición |
| Agenda / Mesa de ayuda | Canales no confirmados → no se renderiza | No aplica | No aplica | No aplica | No aplica |

La portada no tiene estado de carga propio (render del servidor); el del directorio está en su nota.

## 7. Microcopy
| Clave | Texto |
|---|---|
| H1 | "Liga Municipal Dominicana" |
| Frase hero (pendiente de elección) | A: "Encuentre su ayuntamiento, sus trámites y datos municipales con fuente y fecha." · B: "Información municipal que usted puede verificar." |
| H2 | "Encuentre su municipio" · "Datos municipales" · "Servicios a los gobiernos locales" · "Transparencia y datos abiertos" · "Noticias" |
| Dato | "Fuente: {fuente}" · "Actualizado: {fecha}" · "Ver datos y metodología: {indicador}" · chip "Último dato disponible: {fecha}" |
| Rendición | "Portal de Transparencia (se abre en una pestaña nueva)" · "Datos abiertos de la LMD en datos.gob.do (se abre en una pestaña nueva)" · "Cómo publicamos los datos" |
| Noticia | "{fecha} · {lugar} · Fuente: {fuente o autor}" |
| Carrusel | "Anterior" / "Siguiente" (nombres "Noticia anterior" / "Noticia siguiente") · "Noticia {i} de {n}" |
| Enlaces de cierre | "Ver todos los servicios" · "Ver todas las noticias" |

Prohibido en portada: "Leer más" sin contexto, "Próximamente", "CUMPLIMIENTO 100%", "A+", "98.4%", "+1,420", sellos.

## 8. Design system aplicado
Fuente única: [[Direccion de Arte - Big Idea]] §3 (no existe `design-system/<proyecto>/MASTER.md`). Tokens usados: `--lmd-bg`, `--lmd-surface`, `--lmd-surface-alt`, `--lmd-surface-strong`, `--lmd-text`, `--lmd-text-muted`, `--lmd-link`, `--lmd-action-primary`, `--lmd-control-border`, `--color-red` (filete), `--lmd-status-stale-*`, `--lmd-focus-*`, escala tipográfica completa, `--lmd-space-4/6/8/12/16`, `--lmd-container-max`, `--lmd-radius`, `--lmd-target-min`, `--lmd-motion-*`. Sombras: ninguna (elevación por borde). El hijo solo sobrescribe `--lmd-*`.

## 9. Contraste verificado
| Par | Ratio | Uso |
|---|---|---|
| `#111C2C` / `#F4F6F9` | 15,82:1 | H1, cuerpo sobre lienzo |
| `#43474F` / `#F4F6F9` | 8,61:1 | frase del hero, meta de noticias en lienzo |
| `#111C2C` / `#FFFFFF` | 17,12:1 | valor de dato, extractos |
| `#43474F` / `#FFFFFF` | 9,32:1 | etiqueta del indicador, meta |
| `#003670` / `#FFFFFF` | 11,92:1 | titulares enlazados, texto de botones del carrusel |
| `#003670` / `#F4F6F9` | 11,01:1 | enlaces de rendición sobre lienzo |
| `#43474F` / `#F3F3F3` | 8,40:1 | botón del carrusel deshabilitado |
| `#64748B` / `#FFFFFF` | 4,76:1 | borde de tarjetas y botones (≥ 3:1) |
| `#64748B` / `#F3F3F3` | 4,29:1 | borde del botón deshabilitado (≥ 3:1; calculado aquí) |
| `#DC052D` / `#F4F6F9` | 4,73:1 | filete de sección (decorativo, informa con el H2) |
| `#92400E` / `#FEF3C7` | 6,37:1 | chip de dato desactualizado |
| `#FFFFFF` / `#001938` | 17,56:1 | banda Territorio |
| Alto contraste `#FFBA00` / `#000000` | 12,28:1 | enlaces, foco, botones |

## 10. Checklist WCAG 2.2 AA
- [x] Contraste (tabla 9); `#0087FF` y `#64748B` nunca como texto.
- [x] Anterior/Siguiente y enlaces de sección ≥ 44 × 44 px.
- [x] Foco visible (`--lmd-focus-*`); las diapositivas fuera de vista son `inert` para que el foco no salte a contenido oculto.
- [x] Teclado: todo con Tab, Enter y Espacio; el carrusel no exige gesto (2.5.1, 2.5.7: botones como alternativa al deslizamiento).
- [x] Sin movimiento automático (2.2.2) y `prefers-reduced-motion` respetado (2.3.3 como buena práctica).
- [x] 1 solo H1, jerarquía H1 → H2 → H3 sin saltos.
- [x] Texto nunca sobre fotografía; imágenes con `alt` o `alt=""` si repiten el titular.
- [x] Reflujo a 320 px y texto al 125 %: tarjetas sin alto fijo.

## 11. Responsive
≤ 639 px (4 col): todo apilado en el orden del DOM. 640-1023 px (8 col): Dato 2 × 2, Servicio 2 col, Rendición 1 col, Actualidad destacada arriba y lista debajo en 2 col; carrusel con imagen arriba y texto debajo. ≥ 1024 px (12 col): wireframe 4.3. Ninguna noticia, cifra ni enlace se oculta en móvil.

## 12. Decisiones visuales para README
- **Portada en orden D4:** abre con el territorio y sigue con datos, servicios, rendición de cuentas y noticias. Una sección sin contenido no se muestra.
- **Dos estilos de noticias desde el Customizer:** "Noticia destacada con lista" (por defecto) o "Carrusel manual". El carrusel no avanza solo, no hace bucle y sin JS se ve como lista.
- **Noticias citables:** cada noticia de portada muestra fecha, lugar y fuente o autor. Sin lugar, no entra en la portada.

## 13. Necesidades de datos para el arquitecto
- `portada.texto_hero`, `portada.noticias.{estilo, categoria_id, carrusel_cantidad, lista_cantidad}`, `portada.indicadores_destacados`, `portada.servicios_cantidad`.
- Noticias: título, enlace, fecha, **lugar**, fuente o autor, extracto, imagen con tamaños de WordPress, `alt` y dimensiones.
- Indicadores: etiqueta, `valor_formateado`, unidad, fuente con URL, `fecha_corte`, `estado_frescura`, enlace a metodología.
- Rendición: URL de Transparencia, `directorio.datos_abiertos_org_url`, `enlaces_legales.como_publicamos_page_id`.
- Servicios: título, descripción breve, enlace (CPT `service`).

## 14. Preguntas abiertas
1. **[RESUELTA 2026-11-21: sin movimiento automático por defecto; si se activa autoplay, Pausa es obligatoria] Pausa en el carrusel:** [[Direccion de Arte - Big Idea]] §2.7 y [[Narrativa-y-UX]] §4.5 piden Anterior, Siguiente **y Pausa**; la Spec (CA-11) pide solo Anterior y Siguiente y el carrusel no se mueve solo. Se diseña sin Pausa, porque no hay nada que pausar. ¿Se confirma? No se cambió el texto aprobado.
2. Frase del hero A o B (Spec, pregunta 2). Sin decisión se publica solo el H1.
3. Comunicaciones: regla "noticia sin lugar fuera de la portada" (HU-14.4).
4. Q9: formato de fecha resuelto 2026-11-21 (texto "21 de noviembre de 2026", `datetime` ISO 8601); el formato numérico de las cifras sigue abierto.

## 15. Trazabilidad
| Elemento | Criterio |
|---|---|
| Orden D4, secciones ausentes si vacías, 1 H1, sin sellos ni cifras sin fuente | HU-14.1 · A2 3.02.e.ii, 4.01.h, 7.01.m, 7.01.w |
| Conmutación `destacada`/`carrusel` en el Customizer | CA-11 |
| Carrusel manual, sin bucle, lista sin JS, reduced motion, sin relleno | HU-14.2 (CA-11) |
| Tarjeta de dato con fuente, `<time>`, sin animación | HU-14.3 |
| Meta fecha · lugar · fuente | HU-14.4 · A2 4.02.d |
| Tokens, Poppins, sprite, sin terceros ni Tailwind | CA-10 · HU-13.1 a 13.3 |
| Imágenes con dimensiones, lazy en móvil, LCP de texto | CA-18 |

Comandos `search.py`: `"carousel accessibility" --domain ux` (alt, errores anunciados, contraste) y `"auto play motion" --domain ux` (controles Anterior/Siguiente, detener con reduced motion: aplicado como carrusel sin autoplay). Tabla común en [[UX - cabecera-pie-migas-y-herramientas]] §15.

Diseño UX listo para el arquitecto.
