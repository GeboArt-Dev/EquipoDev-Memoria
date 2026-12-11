---
tipo: ux
proyecto: GeboArtDev
version_objetivo: tema geboartdev 1.3.0
estado: listo-para-el-arquitecto
fecha: 2026-12-11
autor: ux-designer
tags: [GeboArtDev, ux]
---

# UX - sitio comercial y movimiento (1.3.0)

Proyecto: [[GeboArtDev]] · Spec: [[Spec - sitio comercial y movimiento 1_3_0]] (APROBADA) · Copy: [[Copy - sitio v4 escaneable]] §9 · Precios: [[Precios y plazos LATAM 2026-12]] (APROBADO, precios no redondos) · Dirección de arte: [[Direccion de arte - comercial y movimiento 2026-12]] · Decisiones D1-D5: [[Propuesta consolidada - sitio comercial y movimiento 2026-12]] · Manual: [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] **v1.2** (actualizado en esta entrega) · Antecede: [[UX - rediseno visual tema FDE]]

Decisiones vinculantes que aplica este diseño: estilo A "producto sobrio" + galería de casos de B (D1); mensaje agnóstico de tecnología (D2); precios "desde" y plazos de la tabla APROBADA (D3); franja de tecnologías en movimiento con pausa (D4); portada solo con los 6 sitios vivos (D5); Hero v4.1 **variante A** con CTA primario **"Escribir por WhatsApp"**; tope de altura **≤6.000 px a 1440 y ≤10.000 px a 390**. Restricciones: sin métricas ni testimonios inventados, sin menciones a agentes de IA, sin CDN, sin logos de terceros (las tecnologías van como texto), sin código de producción.

---

## 1. Historias cubiertas

| HU | Dónde se resuelve en este documento |
|---|---|
| HU-01 Hero en 5 s con collage real | §4.1 B1, §5.3, §6 |
| HU-02 Enrutador "¿Qué necesitas?" | §4.1 B2, §5.1 |
| HU-03 Paquetes con precio "desde" y plazo | §4.1 B4, §4.2 (Servicios), §5.2 |
| HU-04 Galería de los 6 vivos / "En desarrollo" fuera de portada | §4.1 B5, §4.3 (Portafolio), §5.3 |
| HU-05 Franja de tecnologías con pausa | §4.1 B3, §5.4, §7 M4 |
| HU-06 Cómo empezamos en 3 pasos | §4.1 B6 |
| HU-07 FAQ corta | §4.1 B7 |
| HU-08 Cierre agenda + WhatsApp, CTA primario único | §3, §4.1 B8 |
| HU-09 Menos texto | §8 presupuesto de palabras, §9 traslados |
| HU-10 Sistema de movimiento | §7 |
| HU-11 "Agencias" en el menú | §4.4 cabecera |
| HU-12 Enlaces caídos | §6 estados (error de enlace) y §13 datos |
| HU-13 Edición por el dueño | §13 necesidades de datos |
| NF-01, NF-04, NF-05, NF-09 | §10 accesibilidad, §4.5 alturas, §7.4 |

## 2. Recomendación y justificación de stack visual

- **Stack detectado (no supuesto):** block theme de WordPress `geboartdev` 1.2.2 (`theme.json`, patrones PHP, CSS por bloque con `wp_enqueue_block_style`) + plugin `geboartdev-core` 1.0.0 (CPT `gad_proyecto`, ajustes `gad_ajustes`). Mínimo WP 7.2. Sin `package.json` de interfaz: no hay framework JS.
- **Selección:** caso "Proyecto existente con design system": se **respeta y potencia** el stack adoptado. No se propone Tailwind, FlyonUI, Shadcn ni librerías de gráficos: el sitio no tiene analítica que graficar y NF-05 prohíbe CDN.
- **Componentes:** bloques nativos (`core/group`, `core/image`, `core/details`, `core/buttons`, `core/table`, `core/navigation`) con los estilos de bloque existentes (`is-style-banda-*`, `is-style-navegador`) y los nuevos que se listan en §5.
- **Iconografía:** Lucide en el sprite autoalojado existente (trazo 1,5 px). **Tecnologías: solo texto** (se suspende el sprite de logos de stack de MASTER §10; ver MASTER v1.2).
- **Movimiento:** CSS nativo primero (HV-FE-001); JS solo para el botón de pausa, el disparo de la aparición si el arquitecto no usa una técnica CSS por tiempo, y la transición de modo (Could). Sin GSAP, AOS, Lottie, Swiper ni Lenis. La técnica concreta la decide el `architect` en el ADR.
- **Gráficos:** no aplica (sin métricas en el sitio; HU-10 E9 prohíbe contadores).

## 3. Flujos de usuario y arquitectura de pantalla

Tipo de producto: **sitio B2B/B2C de conversión** → maquetación **mobile-first** que escala a escritorio (no App Shell ni bento de dashboard). Rejilla: 1 columna < 768 → 2 columnas en `md` → 12 columnas en `lg` (MASTER §4). Puntos de control: 320, 390 (referencia móvil de la spec), 768, 1024, 1280 y 1440.

**Jerarquía de CTA (todas las páginas de la 1.3.0):**

| Nivel | Texto | Destino | Estilo | Dónde |
|---|---|---|---|---|
| Primario | `Escribir por WhatsApp` | ajuste `whatsapp_enlace` | Botón naranja (`accent` + `on-accent`), 48 px de alto, icono `message-circle` | Cabecera (≥640 px, texto corto "WhatsApp" a 640-1023), hero, tras paquetes, cierre. **Uno por banda** |
| Secundario | `Agendar una llamada` | ajuste `agenda_url` | Botón con borde `border-strong` y texto `text` (en banda marca: borde y texto blancos) | Cierre; menú móvil |
| Secundario de navegación | `Ver paquetes y precios` | ancla `#paquetes` de Inicio | Botón secundario | Hero |
| Canal alternativo | Teléfono `+1 (849) 201-9391` | `tel:` desde ajustes | Enlace de texto con icono `phone` | Aviso de emergencias y cierre |
| Terciario | `Ver …` con flecha "→" | página interna | Enlace de texto `text`, subrayado al hover/foco | Máx. 1 por sección (HU-08 E4) |
| Botones de paquete | `Pedir {paquete}` / `Agendar Auditoría` | WhatsApp con mensaje del paquete o ancla de Servicios (decide copy) | Secundario | Tarjetas de paquete. "Agendar Auditoría" deja de ser primario |

### 3.1 Flujos por historia (con camino de error)

| Flujo | Pasos | Camino de error |
|---|---|---|
| F1 Pyme decide en 5 s (HU-01, HU-08) | Llega a Inicio → lee H1 + subtítulo → ve collage real → pulsa `Escribir por WhatsApp` → se abre WhatsApp con mensaje predefinido | Ajuste `whatsapp_enlace` vacío: el botón cae a `agenda_url`; si también está vacío, a `/contratar/`. Nunca un botón sin destino |
| F2 Visitante se enruta (HU-02) | Baja a "¿Qué necesitas?" → elige 1 de 3 tarjetas (clic, toque o Enter) → evento `enrutador_{pyme|agencia|produccion}` → página destino | Destino 404 detectado en QA: bloquea publicación (HU-02 E2). Sin JS: la tarjeta es un enlace normal |
| F3 Compara precios (HU-03) | Hero `Ver paquetes y precios` → banda de paquetes → `Ver los 9 paquetes` → Servicios: tabla comparativa → clic en el nombre → ficha (ancla) → botón del paquete | Precio sin aprobar o campo vacío: la ficha muestra el texto vigente ("Precio fijo tras llamada inicial") y nunca "US$0", "US$" ni cifra provisional |
| F4 Agencia comprueba calidad (HU-04, HU-11) | Menú `Agencias` → /para-agencias/; o galería → hover/foco recorre la captura → `Ver el sitio` (pestaña nueva, aviso visual y para lector "abre en otra pestaña") | Sitio caído el día de publicar: se retira de la galería (HU-04 E5); la rejilla se recompone sin hueco (§6) |
| F5 Lee tecnologías (HU-05) | Ve la franja moverse → pasa el puntero o tabula al botón → la franja se detiene → lee | `reduce`: lista estática completa, sin botón. Sin JS: lista estática |
| F6 Urgencia (HU-08) | Aviso corto en la banda de paquetes → `Llamar` → `tel:` | Escritorio sin telefonía: el número es texto seleccionable además de enlace |
| F7 Contacto final (HU-08 E2) | Cierre → WhatsApp (primario) · Agendar (secundario) · teléfono (texto) | Igual que F1 |

## 4. Pantallas y wireframes por breakpoint

Convenciones: `[ ]` botón · `[■]` botón primario naranja · `▭` captura en marco de navegador · `{n p}` presupuesto de palabras · `h≈` altura estimada de la banda a ese ancho (incluye padding). Los textos son los del copy v4.1 §9; el texto final lo cierra `copywriter` dentro del presupuesto.

### 4.1 Inicio (8 secciones, orden del copy §9 aprobado)

Secuencia de bandas (MASTER §2.4, nunca dos iguales seguidas; 2 momentos de marca ≤3):

| # | Sección | Banda | Padding | {palabras máx.} | h≈ 1440 | h≈ 390 |
|---|---|---|---|---|---|---|
| — | Cabecera fija | `header` | — | (excluida) | 80 | 64 |
| B1 | Hero | base | `seccion-aire` | 45 | 760 | 1.180 |
| B2 | ¿Qué necesitas? | superficie | `seccion-modular` | 45 | 500 | 700 |
| B3 | Franja de tecnologías | base (bordes `border-subtle` arriba y abajo) | 32 px / 24 px | 30 | 150 | 190 |
| B4 | Paquetes y precios (`#paquetes`) | superficie | `seccion-modular` | 120 | 1.080 | 1.650 |
| B5 | Proyectos | base | `seccion-modular` | 90 | 1.080 | 2.050 |
| B6 | Cómo empezamos + compromisos | **marca** | `seccion-aire` | 45 | 600 | 950 |
| B7 | Preguntas frecuentes | base | `seccion-detalle` | 40 | 480 | 560 |
| B8 | Cierre | **marca** | `seccion-aire` | 30 | 520 | 640 |
| — | Pie (sin cambios) | vigente | — | (excluido) | 420 | 900 |
| | **Total** | | | **≤445** | **≈5.670** | **≈8.884** |

Margen frente al tope: 330 px en escritorio y 1.116 px en móvil. La prueba automatizada por ancho del ADR 003 se actualiza a 6.000 / 10.000 px.

#### B1 Hero

**1280** (contenedor 1280, 12 columnas, gap 24)
```
┌ CABECERA 80 ─────────────────────────────────────────────────────────────────────┐
│ GeboArt.Dev   Servicios Proyectos Agencias Cómo-trabajo Blog Sobre-mí  [◐] [■ Escribir por WhatsApp] │
└──────────────────────────────────────────────────────────────────────────────────┘
HERO · banda base · retícula 32 px + brillo Orient 16 % (decorativos, z -1)
┌ col 1-6 ───────────────────────────┐ ┌ col 7-12 ─────────────────────────────┐
│ H1 display-lg 72/78, 500+700        │ │      ▭ C ConstruccionesFF (+2°, atrás) │
│ "Sitios, apps y software a medida   │ │  ▭ A Andamios Dominicanos (LCP, 0°)    │
│  que funcionan en producción." {10} │ │      16:10, ancho 100 % de la columna  │
│ lead 20/30 `text` {≤20}             │ │        ▭ B OftalmologiaRD (−3°, abajo │
│ "Para pymes, agencias y empresas.   │ │           a la derecha, 55 % de ancho) │
│  Y si lo hiciste con IA, lo llevo   │ └────────────────────────────────────────┘
│  a producción."                     │
│ [■ Escribir por WhatsApp] [Ver paquetes y precios]   (48 px, gap 16)
│ ✓ +10 años en TI · Respuesta el mismo día hábil.  (body-md, text-muted)
└─────────────────────────────────────┘
```
**1440:** idéntico; el contenedor queda en 1280 con márgenes de 80 px; el collage puede desbordar 40 px a la derecha dentro del área de sangrado (nunca provoca scroll horizontal: recorte con `overflow: clip` en la banda).

**768:** 1 columna. H1 `clamp` ≈ 52 px, 3-4 líneas; botones en fila; collage debajo de la confianza: A al 80 % de ancho y B al 50 % superpuesto abajo a la derecha; C se oculta. h≈ 1.050.

**320-390:**
```
┌ CABECERA 64: GeboArt.Dev ............ [☰ 44×44] ┐
H1 display-lg-mobile 32/36 (4 líneas)
lead-mobile 18/28 (3 líneas)
[■ Escribir por WhatsApp]  ← ancho completo, 48 px
[Ver paquetes y precios]   ← ancho completo, 48 px
✓ +10 años en TI · Respuesta el mismo día hábil.
▭ A Andamios (100 % de ancho, 16:10)   ← empieza en y≈550 a 390×844: visible sin scroll (HU-01 E2)
   ▭ B Oftalmología (45 %, asoma abajo a la derecha; oculto a 320)
```
Verificación HU-01 E2 a 390×844: cabecera 64 + padding 56 + H1 144 + 16 + lead 84 + 24 + botones 104 + 16 + confianza 20 ≈ 528 px → la captura A muestra ≈ 290 px sin scroll. A 1440×900, todo el hero y la captura A completa quedan sobre el pliegue.

Reglas: el H1 y la captura A **no se animan nunca** y no empiezan invisibles (LCP, HU-10 E8). Las rotaciones del collage son estáticas. Sin eyebrow, sin terminal, sin maquetas. Las capturas no son enlaces en el hero (evita 3 paradas de tabulación sin valor); su `alt` sale del manifiesto.

#### B2 ¿Qué necesitas? (enrutador)

**1280 / 1440:** H2 `headline-lg` "¿Qué necesitas?" + 3 tarjetas en columnas 4/4/4.
```
┌ tarjeta (radio lg, panel, borde subtle, padding 32) ┐ ×3
│ [icono 32 en círculo control 56]                     │  store · handshake · server-cog (Lucide)
│ H3 headline-md "Tengo una pyme"                      │
│ body-lg "Sitio web, app o mantenimiento."            │
│ Ver servicios →        (toda la tarjeta es el enlace)│
└──────────────────────────────────────────────────────┘
```
**768:** 3 tarjetas en una columna con disposición horizontal (icono a la izquierda, texto a la derecha), alto ≈ 120. **320-390:** igual que 768, tarjetas apiladas, padding 24, área pulsable = tarjeta completa (≥ 44 px de alto con holgura).

Un único destino por tarjeta, el titular es el texto del enlace (patrón de enlace estirado), sin botones extra. Evento de analítica por tarjeta (HU-02 E4).

#### B3 Franja de tecnologías

**Todos los anchos:**
```
──────────────────────────────────────────────────────────── border-subtle
mono-sm "TECNOLOGÍAS QUE USO"                          [⏸ Pausar] 44×44
JavaScript · TypeScript · React · Next.js · Node.js · PHP · Python · Go · Rust · C#/.NET · … →  (se desplaza ←)
──────────────────────────────────────────────────────────── border-subtle
```
- Texto `body-lg` 16 px peso 500 en `text-muted`; separador "·" en `text-muted`. Sin logos, sin chips con borde (reduce ruido), sin enlaces, sin elementos enfocables dentro de la pista.
- El botón de pausa va **fuera** de la pista (arriba a la derecha a ≥768; a la derecha del rótulo en móvil), con icono + texto visible "Pausar" / "Reanudar" (a <390 puede quedar solo icono con `aria-label`, siempre 44×44).
- La pista se recorta en el borde del contenedor sin máscara de fundido (una máscara de opacidad bajaría el contraste del texto en los extremos).
- WordPress va en la posición que le dé el copy, sin peso visual distinto (HU-05 E4). Orden y lista editables (§13).
- `reduce` o sin JS: lista estática completa con `flex-wrap`, centrada, sin botón (h≈ 190 a 390 px con 4-5 líneas).

#### B4 Paquetes y precios (`#paquetes`)

**1280 / 1440:** H2 "Paquetes y precios" + nota `body-md` muted "USD, sin impuestos. Plazo típico desde que recibo accesos y contenido." + 4 tarjetas 3/3/3/3.
```
┌ tarjeta de paquete (panel, radio lg, padding 32) ┐ ×4
│ mono-sm muted   "PARA PYMES"                     │  (rótulo de público, opcional)
│ H3 headline-md-mobile 24  "Sitio web profesional"│
│ body-lg  resultado {≤7}                          │
│ label-md muted "Desde"                           │
│ headline-md 36 `text`  US$2.490                  │  ← precio en `text`, nunca naranja
│ body-md muted  "4-8 semanas"                     │  ← icono clock 16
│ [Pedir sitio web]  (secundario, ancho completo)  │
└──────────────────────────────────────────────────┘
Fila de presencia mensual (body-lg):  SEO US$690/mes · SEM US$590/mes · WebSafe US${ajuste}/mes   Ver SEO, SEM y WebSafe →
┌ aviso de emergencias (borde izquierdo 4 px accent-text, panel) ───────────────────┐
│ ⚠ Emergencias: llámame · +1 (849) 201-9391 · Primera respuesta en 1 hora o menos.  [☎ Llamar] (secundario) │
└────────────────────────────────────────────────────────────────────────────────────┘
[■ Escribir por WhatsApp]  ·  Ver los 9 paquetes →     (único naranja de la banda)
```
**Paquetes propuestos para Inicio (uno por puerta del enrutador; lo confirma copywriter):** Sitio web profesional (desde US$2.490, 4-8 semanas) · App web / MVP (desde US$7.990, 6-12 semanas, fase 1) · Auditoría de Producción (desde US$890, 5-10 días hábiles) · Operación Responsable (desde US$890/mes, alta en 1-2 semanas). Valores tomados de la tabla APROBADA; en la web siempre salen de los ajustes (§13), nunca escritos en el patrón.

**768:** tarjetas 2×2; fila de presencia en 2 líneas; aviso a ancho completo con el botón debajo del texto. **320-390:** tarjetas apiladas (padding 24, precio `headline-md-mobile` 24 px); presencia como lista de 3 líneas; aviso con botón `Llamar` a ancho completo; CTA naranja a ancho completo.

El teléfono, el SLA y los precios nunca van dentro de un acordeón (HU-09 E3). El "Ver condiciones" del aviso sí puede ir plegado (texto vigente de 33 palabras).

#### B5 Proyectos (galería de casos, D5)

**1280 / 1440:** H2 "Proyectos que puedo mostrar" + rejilla en 2 filas.
```
Fila 1 (6/6): ┌ caso grande ▭ 16:10 ──────┐ ┌ caso grande ▭ 16:10 ──────┐
              │ Iván De León Sax          │ │ Payportinc                │
              │ mono-sm "EDUCACIÓN EN LÍNEA"│ │ "PAGOS"                  │
              │ Ver el sitio ↗            │ │ Ver el sitio ↗            │
              └───────────────────────────┘ └───────────────────────────┘
Fila 2 (3/3/3/3): ▭ Gilc.do · ▭ OftalmologiaRD · ▭ Andamios Dominicanos · ▭ ConstruccionesFF (16:10, nombre + tipo + Ver el sitio)
body-md muted: "Trabajos de mi portafolio. Sin métricas; no implican respaldo ni clientes actuales."   Ver todos los proyectos →
```
- Los grandes son distintos de los del hero para no repetir; el orden y "destacado" los decide el dueño (§13).
- Toda la tarjeta lleva un solo enlace "Ver el sitio" (externo, `↗` + texto oculto "abre en otra pestaña"); el nombre no es otro enlace (1 parada de tabulación por tarjeta).
- **Tipo o sector** (HU-04 E1): propuesta derivada de la descripción del manifiesto, pendiente de confirmación del dueño (PA-UX-2): Salud · Industria · Construcción · Gestión de cartera · Pagos · Educación en línea.
- **0 proyectos en desarrollo en la portada** (spec HU-04 E2 prevalece sobre la línea de chips "En desarrollo" del copy §9.4, que se elimina de Inicio y vive solo en /portafolio/).

**768:** 2 columnas (los 6 iguales, 3 filas). **320-390:** 1 columna, 6 tarjetas apiladas (captura 16:10 a ancho completo ≈ 224 px de alto + 72 px de texto).

#### B6 Cómo empezamos + compromisos (banda marca)

**1280 / 1440:**
```
H2 white "Cómo empezamos"
 (1)────────────────(2)────────────────(3)       ← línea 2 px `white` al 40 % decorativa; números `cifra` en white
 Contacto            Propuesta           Entrega u operación
 Llamada o WhatsApp. Por escrito, con    Con SLA.
                     alcance y precio.
── divisor white 18 % ──
Lo que puedes exigirme:  [icono] Alcance por escrito · Entregables verificables · Franqueza ·
                         Confidencialidad · Tu información es tuya · Cambios reversibles      Ver alcance y límites →
```
Sin botón naranja en esta banda (la siguiente acción naranja está en el cierre); números y textos en `white`/`paper` (naranja prohibido sobre marca). **768:** pasos en 3 columnas estrechas; compromisos en 2 columnas. **320-390:** pasos en vertical con la línea a la izquierda; compromisos en 2 columnas de icono + etiqueta (cada etiqueta ≤4 palabras).

#### B7 Preguntas frecuentes

H2 "Preguntas frecuentes" + 5 `details` cerrados (radio DEFAULT, 56 px de alto mínimo, icono "+" que gira 45°). **≥1024:** 2 columnas (3 + 2). **<1024:** 1 columna. Preguntas del copy §9.6: ¿Cuánto cuesta? · ¿Cuánto tarda? · ¿Trabajas con mi stack? · ¿Emergencia en fin de semana? · ¿Firmas un NDA? (la de precio y plazo se responde con los valores aprobados; la de stack es agnóstica). Sin enlace "Ver más" adicional.

#### B8 Cierre (banda marca)

```
H2 display-md white "Hablemos de tu proyecto."
lead paper "Cuéntame qué necesitas. Respondo el mismo día hábil."
[■ Escribir por WhatsApp]   [Agendar una llamada] (borde y texto blancos)
☎ +1 (849) 201-9391  (enlace tel:, label-md white)
```
**320-390:** botones apilados a ancho completo; teléfono debajo, centrado. Centrado en todos los anchos (respiración).

### 4.2 Servicios (tabla comparativa arriba; precio y plazo en cada ficha)

Orden: S1 Cabecera de página → S2 Tabla comparativa → S3 Fichas por grupo → S4 Tiempos de primera respuesta (SLA) + aviso de emergencias (única vez en la página) → S5 Presencia digital → S6 Cierre.

**S1 (todos los anchos):** H1 `headline-lg` "Servicios" + apoyo `lead` {≤12} + nota `body-md` "Precios en USD, sin impuestos. Plazo típico: cuenta desde que recibo accesos y contenido; lo confirmo por escrito." La barra de anclas vigente se sustituye por la tabla (que ya es el índice) para no duplicar navegación.

**S2 Tabla comparativa — 1280 / 1440** (panel, radio md, filas de 56 px, encabezado `label-md` muted):
```
┌──────────────────────────────┬──────────────┬──────────────────────┐
│ Paquete                      │ Desde        │ Plazo típico         │
├ CONSTRUIR (fila de grupo, mono-sm) ─────────────────────────────────┤
│ Sitio web profesional →      │ US$2.490     │ 4-8 semanas          │
│ Tienda en línea →            │ US$4.490     │ 6-10 semanas         │
│ App web / MVP →              │ US$7.990     │ 6-12 semanas (fase 1)│
│ App móvil →                  │ US$11.990    │ 8-16 semanas (fase 1)│
├ PRODUCCIÓN E IA ────────────────────────────────────────────────────┤
│ Auditoría de Producción →    │ US$890       │ 5-10 días hábiles    │
│ Blindaje →                   │ US$2.490     │ 2-6 semanas          │
│ IA en producción →           │ US$5.990/ciclo│ 4-12 semanas        │
├ OPERAR ─────────────────────────────────────────────────────────────┤
│ Operación Responsable →      │ US$890/mes   │ Alta en 1-2 semanas  │
│ Emergencia puntual →         │ US$349       │ Según disponibilidad │
├ AGENCIAS ───────────────────────────────────────────────────────────┤
│ Marca blanca → /para-agencias/│ US$1.490/mes │ Inicio en 1-2 semanas│
└──────────────────────────────┴──────────────┴──────────────────────┘
```
- El nombre es el enlace a la ficha (ancla) o a /para-agencias/; la fila completa resalta al hover/foco (fondo `control`, mov-estado).
- Cifras con `font-variant-numeric: tabular-nums`, alineadas a la derecha en la columna "Desde". Precios en `text` (no naranja).
- Valores **siempre desde ajustes**; aquí solo como referencia de la tabla APROBADA. App móvil: pendiente de la PA 7 de Precios ("publicar o a cotizar"); si el dueño la deja a cotizar, la celda dice "A cotizar".

**S2 — 768:** misma tabla, columnas 50/22/28 %, `body-md`. **S2 — 320-390:** sin scroll horizontal: cada fila pasa a bloque apilado con etiquetas visibles:
```
CONSTRUIR
┌ Sitio web profesional →            ┐
│ Desde US$2.490 · 4-8 semanas       │
└────────────────────────────────────┘
```
El lector de pantalla conserva la relación encabezado-celda (requisito para el arquitecto: semántica de tabla preservada o lista equivalente con etiquetas, sin duplicar contenido leído).

**S3 Fichas — 1280 / 1440:** grupos con H2 `headline-md` (Construir · Producción e IA · Operar). Fichas en 2 columnas 6/6:
```
┌ ficha (id ancla) ─────────────────────────────┐
│ H3 "Auditoría de Producción"  [Empieza aquí]  │ ← chip solo en Auditoría
│ lead resultado {≤8}                           │
│ ┌ franja de precio (control, radio md) ──────┐│
│ │ Desde US$890 · 5-10 días hábiles           ││ ← label-md muted "Desde" + headline-md-mobile 24 `text`
│ └────────────────────────────────────────────┘│
│ [Agendar Auditoría]  (secundario)             │
│ ▸ Ver detalle  (details: para quién, chips, entregable, texto v2.3) │
└───────────────────────────────────────────────┘
```
**768:** 2 columnas. **320-390:** 1 columna; la franja de precio pasa a 2 líneas (precio / plazo).

**S4:** tabla SLA visible (Crítica 24/7 ≤1 h · Alta 4 h · Media mismo día hábil · Baja 1 día hábil) + nota de horario {14} + aviso corto de emergencias {19} con `Llamar` secundario. A <768, la tabla SLA pasa a lista de 4 filas con etiqueta.
**S5:** "Presencia digital" + 3 precios en línea (SEO US$690/mes · SEM US$590/mes · WebSafe {ajuste}/mes) + `details` "Ver qué incluye" + `[Cotizar por WhatsApp]` secundario.
**S6:** banda marca "¿No sabes cuál necesitas? Empieza por la Auditoría." + `[■ Escribir por WhatsApp]` + `[Agendar una llamada]`.

Bandas: S1 base · S2 superficie · S3 base · S4 superficie · S5 base · S6 marca.

### 4.3 Portafolio (/portafolio/)

**1280 / 1440:**
```
H1 "Proyectos" + lead {≤12}
BLOQUE 1 · banda base · H2 "Sitios publicados"
 rejilla 2 columnas (6/6) de 6 tarjetas de caso grandes (▭ 16:10, nombre, tipo, Ver el sitio ↗, recorrido al hover/foco)
 nota: "Trabajos de mi portafolio. Sin métricas; no implican respaldo ni clientes actuales."
BLOQUE 2 · banda superficie · H2 "En desarrollo"
 rejilla 3 columnas (4/4/4): CheckIn · Smart Logic Solutions · Kelor
 ┌ ▭ interfaz (16:10) ──────────────────────┐
 │ pie SIEMPRE visible, fuera de la imagen:  │
 │ [ilustración] mono-sm "INTERFAZ ILUSTRATIVA DEL PROYECTO EN DESARROLLO" │
 │ H3 nombre · body-md descripción corta     │
 │ (sin enlace externo, sin recorrido)       │
 └───────────────────────────────────────────┘
BLOQUE 3 · banda marca · cierre con [■ Escribir por WhatsApp]
```
**768:** bloque 1 en 2 columnas; bloque 2 en 2 columnas (la tercera tarjeta ocupa ancho completo). **320-390:** 1 columna; el rótulo "Interfaz ilustrativa…" puede ocupar 2 líneas, nunca se trunca (regresión N-1 del QA de 1.1.0).
Reglas: nunca mezclar vivos y en desarrollo en la misma rejilla ni bajo el título "Proyectos que puedo mostrar" (HU-04 E3). CheckIn y SLS tienen 2 interfaces cada uno: se muestra 1 por proyecto (la principal) para mantener 3 tarjetas.

### 4.4 Cabecera y menú con "Agencias" (HU-11)

Menú editable en wp-admin (`core/navigation`); orden propuesto: **Servicios · Proyectos · Agencias · Cómo trabajo · Blog · Sobre mí**.

**1280 / 1440** (80 px; compacta a 64 px tras 80 px de scroll, M5):
```
[GeboArt.Dev 28px] ···· Servicios  Proyectos  Agencias  Cómo trabajo  Blog  Sobre mí ···· [◐ 44×44] [■ Escribir por WhatsApp]
```
- Enlaces `label-md` 14 px, área de 44 px de alto; página actual con subrayado 2 px `text` y `aria-current="page"` (sin naranja).
- **Selector de modo compacto** (resuelve el naranja doble C6): 1 botón de icono 44×44 (`control` + borde `border-strong`, icono del modo activo, `aria-label="Modo de color: Oscuro"`) que abre un menú de 3 opciones (radio) con el activo en `selected-bg`. El naranja visible en la cabecera queda solo en el CTA (excepción del primer viewport: mismo destino que el hero).

**1024-1279:** el menú de texto no cabe con holgura junto al CTA → se usa el patrón móvil (botón `Menú`) + selector + CTA "WhatsApp" corto. **768:** `[logo] ··· [◐] [■ WhatsApp] [☰ Menú]`. **640-767:** igual que 768. **320-639:**
```
[GeboArt.Dev 24px] ······················ [☰ 44×44]
Panel (z mobile-nav, scrim .72, ancho completo, alto completo):
 [✕ Cerrar 44×44]
 Servicios / Proyectos / Agencias / Cómo trabajo / Blog / Sobre mí   (filas de 56 px, headline-md-mobile)
 Modo de color: (•) Oscuro ( ) Medio ( ) Claro   (radiogroup, filas 44 px)
 [■ Escribir por WhatsApp]  [Agendar una llamada]   (ancho completo)
```
Panel: foco atrapado, Escape y ✕ cierran y devuelven el foco al botón, `aria-expanded` en el botón, sin scroll del cuerpo detrás.

### 4.5 Presupuesto de altura (NF-04)

| Página | 1440 | 390 | Medición |
|---|---|---|---|
| Inicio | ≈5.670 (tope 6.000) | ≈8.884 (tope 10.000) | Prueba automatizada por ancho (obligatoria) |
| Servicios | ≈5.200 (orientativo ≤5.500) | ≈9.000 (orientativo ≤10.000) | Informativa, sin tope en la spec |
| Portafolio | ≈3.300 | ≈7.200 | Informativa |

Palancas si se supera en Inicio (en este orden): bajar B5 fila 2 a 16:9; reducir `seccion-aire` de B6 a `seccion-modular`; FAQ a 4 preguntas visibles nunca (la spec permite ≤5, no exige 5) solo con aprobación de copy.

## 5. Especificación de componentes

### 5.1 Tarjeta de enrutador (`is-style-tarjeta-ruta`, nuevo)
Panel contextual, borde `border-subtle`, radio `lg`, padding `gutter-xl` (móvil `gutter-lg`), icono en círculo `control` 56 px (`icono-circulo-lg`). Estados: reposo · hover/foco (M2: borde `border-strong`, −4 px, flecha +4 px, en claro `shadow-md`) · activo (`scale .98`, 100 ms) · foco visible (anillo `focus` 3 px, desplazamiento 2 px, sobre la tarjeta completa).

### 5.2 Tarjeta de paquete y ficha (`is-style-tarjeta-paquete`, nuevo; ficha reutiliza la de Servicios)
Jerarquía fija: público (opcional) → nombre → resultado → "Desde" → precio → plazo → botón. Precio `headline-md` (Inicio) o `headline-md-mobile` (fichas) en `text` con `tabular-nums`; "US$" y "/mes" en el mismo color (sin naranja: el acento queda para el CTA, regla 60-30-10). Alcance mínimo de R1 (p. ej. "hasta 8 páginas") dentro del `details` de la ficha, no en la tarjeta de Inicio (presupuesto de palabras). Sin destacado tipo "más popular" (no hay datos que lo respalden); la Auditoría lleva el chip "Empieza aquí" ya aprobado.

### 5.3 Tarjeta de caso (`is-style-caso`, evolución de `is-style-navegador`)
Marco de navegador (barra de 28 px con 3 puntos `border-strong`, radio `lg`, panel) con ventana 16:10 y `overflow: hidden`. Dentro, la captura: (a) captura de viewport actual (1440×900, existe) o (b) **captura de página completa** (no existe; §13) para el recorrido M3. Debajo: nombre (`headline-md-mobile`), tipo (`mono-sm` muted), "Ver el sitio ↗" (`label-md`). `aspect-ratio` reservado para CLS 0. Variante "en desarrollo": pie con rótulo obligatorio y sin enlace.

### 5.4 Franja de tecnologías (`is-style-cinta`, reintroducido)
Lista semántica única (`ul`) leída una vez; copia visual duplicada con `aria-hidden="true"` + `inert`; botón de pausa con `aria-pressed` y texto que cambia ("Pausar" ↔ "Reanudar"), estado anunciado (`aria-live="polite"` no necesario si cambia el nombre accesible). Sin JS: estática.

### 5.5 Selector de modo compacto (`geboartdev/modo`, cambio de presentación)
Botón + menú de 3 `menuitemradio` (o `radiogroup` en el panel móvil). Flechas arriba/abajo recorren, Enter/Espacio seleccionan, Escape cierra y devuelve el foco. Persistencia y lógica sin cambios (decisión 6 del 2026-11-30).

### 5.6 Aviso de emergencias corto (`aviso-emergencias-corto`, del copy §6)
Panel con borde izquierdo 4 px `accent-text` (gráfico ≥3:1), icono `triangle-alert`, texto {19}, `Llamar` secundario y `details` "Ver condiciones". Máx. 1 por página.

## 6. Estados de UI

| Pantalla / componente | Carga | Vacío | Error | Éxito / hover / foco | Movimiento reducido | Deshabilitado |
|---|---|---|---|---|---|---|
| Hero collage | Hueco con `aspect-ratio` y fondo `panel`; captura A con prioridad alta y sin `lazy`; B y C diferidas | Sin capturas en ajustes: la columna derecha muestra un solo marco con el isotipo (MASTER §9.2) | Imagen rota: mismo marco con isotipo; nunca icono de imagen rota | — (no interactivo) | Idéntico (no se anima nunca) | — |
| Enrutador | Texto inmediato (HTML) | Si el dueño borra una tarjeta, la rejilla se recompone a 2 columnas | Destino 404: bloquea publicación (QA) | M2 en hover **y** foco | Solo cambio de borde ≤150 ms | — |
| Franja | Texto inmediato | Lista vacía: la banda no se renderiza (sin hueco) | — | Pausada con hover/foco/botón | Lista estática, sin botón | — |
| Paquetes / fichas / tabla | Texto inmediato | Precio vacío o no aprobado: texto vigente ("Precio fijo tras llamada inicial" / "A cotizar"); plazo vacío: se omite la línea | Valor no numérico en ajustes: igual que vacío (nunca "US$NaN") | M2 en tarjetas; fila de tabla con fondo `control` | Solo color | — |
| Galería de casos | `aspect-ratio` + fondo `panel` + `lazy` | 0 proyectos vivos (o plugin desactivado, HU-13 E2): la sección B5 no se renderiza en Inicio; en /portafolio/ mensaje "Pronto habrá proyectos publicados aquí." + CTA | Captura que no carga: marco con isotipo + nombre; sitio caído en verificación: se retira antes de publicar | M2 + recorrido M3 (si hay captura completa y puntero fino) | Captura estática, solo borde | — |
| FAQ / details | — | — | — | Apertura M6 | Apertura instantánea | — |
| Botones CTA | — | Ajuste de destino vacío: cascada WhatsApp → agenda → /contratar/ | — | Hover `accent-hover`; foco anillo 3 px | Sin escala | No se usan botones deshabilitados; si un destino falta, el botón se oculta o cambia de destino |
| Botón de pausa | — | — | — | `aria-pressed="true"`, icono ▶ y texto "Reanudar" | No existe | — |
| Menú móvil | — | — | — | Panel abierto con foco en el primer enlace | Aparición instantánea (o opacidad 150 ms) | — |
| Sin JS | Todo el contenido visible en estado final; franja estática; menú móvil por `details` o fallback vigente | | | | | |

## 7. Sistema de movimiento

### 7.1 Principios (vinculantes)
1. Cada animación tiene propósito: guiar (aparición), confirmar (hover/foco), demostrar (recorrido), dar vida a la credibilidad (franja). Nada decorativo en bucle salvo la franja, que tiene pausa.
2. Todo movimiento se declara dentro de `prefers-reduced-motion: no-preference`; el estado por defecto es el final y visible (mejora progresiva, sin JS legible).
3. Solo `transform`, `opacity` y `clip-path` (protege INP y CLS).
4. **Máx. 2 animaciones activas por pantalla**; la franja cuenta como una y se detiene fuera de pantalla y con la pestaña oculta. Un grupo escalonado cuenta como una.
5. El H1 del hero y la captura LCP no se animan nunca. El logo no se anima, no cambia de opacidad ni de escala (manual 2.3).
6. 0 contadores ni cifras animadas (HU-10 E9). 0 efectos de más de 3 destellos por segundo.
7. La aparición es **por tiempo** (500 ms, una vez), no ligada al avance del scroll: una animación "arrastrada" por el scroll no cumple el ≤500 ms de HU-10 E1 y depende de la velocidad del usuario. La técnica (CSS con disparo por scroll o IntersectionObserver de ≈0,3 KB) la decide el arquitecto.

### 7.2 Tokens de movimiento (MASTER v1.2 §8)

| Token | Duración | Curva | Uso |
|---|---|---|---|
| `mov-estado` (= `state-change`) | 150 ms | `ease-out` | Color, borde, subrayado, foco; único permitido con `reduce` |
| `mov-pulsacion` | 100 ms | `ease-out` | `:active` de botones y tarjetas (`scale .98`) |
| `mov-hover` | 240 ms | `cubic-bezier(0.2, 0, 0, 1)` | Elevación −4 px de tarjetas, flecha +4 px, cabecera compacta, menú móvil |
| `mov-entrada` (= `custom.gad.motion.entrada`) | 500 ms, 16 px | `cubic-bezier(0.16, 1, 0.3, 1)` | Aparición de un bloque |
| `mov-entrada-hijo` | 320 ms, 16 px | `cubic-bezier(0.16, 1, 0.3, 1)` | Cada hijo de un grupo escalonado |
| `mov-escalonado` | 36 ms entre hijos, máx. 6 | — | Tarjetas de una rejilla (320 + 5 × 36 = 500 ms total) |
| `mov-acordeon` (= `accordion-toggle`) | 300 ms | `cubic-bezier(0.2, 0, 0, 1)` | FAQ, "Ver detalle", "+" que gira 45° |
| `mov-recorrido` | 6.000 ms | `cubic-bezier(0.45, 0, 0.55, 1)` | Captura que se desplaza dentro del marco |
| `mov-recorrido-vuelta` | 600 ms | `cubic-bezier(0.2, 0, 0, 1)` | Regreso de la captura al retirarse |
| `mov-cinta` | 40 s por ciclo (≈ 40 px/s; se recalcula si la lista cambia de longitud) | `linear` | Franja de tecnologías |
| `mov-pagina` | 220 ms | `cubic-bezier(0.2, 0, 0, 1)` | Transición entre páginas y de modo de color |
| `mov-desplazamiento-entrada` | 16 px | — | Distancia de `mov-entrada` |
| `mov-elevacion` | −4 px | — | Distancia de hover de tarjeta |

Se retira `fade-in-up` (1.000 ms, 40 px) de v1.0: lo sustituye `mov-entrada`.

### 7.3 Catálogo: qué se anima, disparador, duración, easing

| ID | Prioridad (spec) | Qué se anima | Disparador | Duración / easing (token) | Con `reduce` | Sin soporte o sin JS |
|---|---|---|---|---|---|---|
| M1 Aparición | Must (E1) | Bloques B2 y B4-B8 de Inicio, S2-S6 de Servicios, bloques de /portafolio/: `opacity 0→1` + `translateY 16→0`; rejillas escalonadas; la línea de "Cómo empezamos" se dibuja (`scaleX 0→1`) dentro del mismo tiempo | Entrada del bloque en el viewport (≥15 % visible), una sola vez | `mov-entrada` / `mov-entrada-hijo` + `mov-escalonado` (≤500 ms total) | Sin animación, estado final | Estado final visible |
| M2 Hover/foco de tarjeta | Must (E2) | Borde `border-subtle→border-strong`, `translateY(−4px)`, flecha +4 px; en claro `shadow-sm→md` (la sombra no se anima: cambia con `mov-estado`) | `:hover` (solo `hover: hover`) **y** `:focus-visible`/`:focus-within` | `mov-hover` 240 ms | Solo borde, `mov-estado` | Igual sin transición |
| M3 Recorrido de captura | Should (E3) | `translateY` de la captura de página completa desde arriba hasta abajo dentro de la ventana 16:10 | Hover o foco de la tarjeta de caso, ≥1024 px, `(hover: hover) and (pointer: fine)` y captura completa disponible | `mov-recorrido` 6 s ida; `mov-recorrido-vuelta` al salir; no se repite | Estática | Estática (solo captura de viewport) |
| M4 Franja | Must (HU-05) | `translateX` continuo de la pista (←) | Carga, solo si `no-preference` y JS activo; se pausa con hover, foco dentro, botón, fuera de pantalla y pestaña oculta | `mov-cinta` lineal | Lista estática, sin botón | Lista estática |
| M5 Cabecera compacta | Should (E4) | Altura visual 80→64 px (por `transform`/padding interno, sin cambiar el espacio reservado, CLS 0) y aparición del fondo `header` con desenfoque; el logo conserva 28 px y no se mueve | Scroll > 80 px (vuelve al subir por encima) | `mov-hover` 240 ms | Cambio instantáneo | Cabecera fija de 80 px |
| M6 Acordeones | Should | Altura del contenido + giro del "+" | Abrir/cerrar `details` | `mov-acordeon` 300 ms | Instantáneo | Instantáneo |
| M7 Botones | Must (parte de E2) | `scale .98` al pulsar; flecha +4 px al hover/foco; color `accent→accent-hover` | `:active`, `:hover`, `:focus-visible` | `mov-pulsacion` / `mov-hover` / `mov-estado` | Solo color | Igual |
| M8 Menú móvil | Should | Panel `opacity` + `translateY(−8px→0)`; scrim `opacity` | Botón Menú | `mov-hover` 240 ms | Opacidad 150 ms o instantáneo | Instantáneo |
| M9 Transición de página | Could (E5) | Fundido cruzado; cabecera y logo fijos (nombre de transición propio) | Navegación interna | `mov-pagina` 220 ms | Navegación normal | Navegación normal |
| M10 Transición de modo | Could (E6) | Fundido de la página al cambiar `data-theme` | Selector de modo | `mov-pagina` 220 ms | Instantáneo | Instantáneo |

Fuera de alcance (Won't de la spec o sin pieza en 1.3.0): spotlight que sigue al cursor, contadores, terminal animada, barra de progreso de lectura, conector de escalera de Servicios.

### 7.4 Comprobaciones para QA (movimiento)
- Con `reduce` en las 4 páginas: 0 desplazamientos, escalas o animaciones ligadas al scroll; solo color/opacidad ≤150 ms (HU-10 E7).
- Máx. 2 animaciones simultáneas en cualquier punto del scroll a 1440 y 390.
- Franja: pausa con puntero, con foco en el botón y con el botón; el lector anuncia cada tecnología una vez; la pista no contiene elementos enfocables.
- Contraste medido con las animaciones terminadas (estado de reposo) y en el estado de hover/foco. Durante la aparición (≤500 ms) el texto pasa por opacidades intermedias; se considera transición, no estado (interpretación que QA debe confirmar en su informe).
- CLS ≤0,1 con M5 activo; LCP sin animar.

## 8. Presupuesto de palabras visibles

Criterio de la spec (acordeones cerrados; incluye botones, chips, rótulos; excluye cabecera, pie y barra de anclas).

**Inicio (máx. 650; presupuesto de diseño 445):**

| Sección | Tope | Estimado copy v4.1 | Desglose del tope |
|---|---|---|---|
| B1 Hero | 45 | 41 | H1 ≤10 · subtítulo ≤20 · 2 botones ≤7 · confianza + microcopy ≤8 |
| B2 Enrutador | 45 | 35 | Título 2 · 3 × (titular ≤8 + línea ≤5 + enlace 2) |
| B3 Franja | 30 | 25 | Rótulo 3 · 20 tecnologías · botón 1 |
| B4 Paquetes | 120 | ≈105 | Título 3 · nota 12 · 4 tarjetas × ≤16 · presencia ≤12 · aviso 19 · CTA 4 + enlace 4 |
| B5 Proyectos | 90 | ≈60 | Título 4 · 6 × (nombre ≤3 + tipo ≤2 + "Ver el sitio" 3) · nota 13 · enlace 4 |
| B6 Cómo empezamos | 45 | 39 | Título 2 · 3 pasos ≤20 · rótulo 4 · 6 compromisos ≤15 · enlace 4 |
| B7 FAQ | 40 | ≈21 | Título 2 · 5 preguntas ≤5 cada una |
| B8 Cierre | 30 | ≈26 | Titular 4 · apoyo ≤9 · 2 botones 7 · teléfono 4 |
| **Total** | **445** | **≈352** | Margen de 205 frente al límite de la spec |

**Servicios (máx. 331):**

| Sección | Tope |
|---|---|
| S1 H1 + apoyo + nota | 35 |
| S2 Tabla comparativa (encabezados, 4 grupos, 10 filas × ≤7) | 80 |
| S3 Fichas: 9 × (nombre ≤3 + resultado ≤8 + "Desde" precio plazo ≤6 + botón ≤3) − ficha agencias inexistente | 120 (≤13 por ficha; el resultado se recorta a ≤6 palabras si hace falta) |
| S4 SLA (título, 4 filas, nota) + aviso de emergencias | 60 |
| S5 Presencia digital | 22 |
| S6 Cierre | 14 |
| **Total** | **331** |

Si Servicios supera 331 al maquetar: (1) la tabla deja de repetir "semanas" con encabezado "Plazo típico (semanas)" salvo Auditoría; (2) los resúmenes "Ver detalle" de las 9 fichas pasan a una palabra ("Detalle"); (3) el resultado de cada ficha se pliega en el `details`. Decide copywriter.

## 9. Qué se mueve a /forward-deployed-engineer/ y /como-trabajo/

Sin rediseño de esas páginas (Won't de la spec): los bloques se añaden reutilizando los patrones existentes, al final del contenido actual y sin duplicar lo que ya tengan.

| Contenido que sale de Inicio (copy) | Destino | Forma |
|---|---|---|
| §2.2 Problema ("El prototipo funcionó. ¿Y ahora?", 5 síntomas, cifra 45 % Veracode con su límite y acordeones) | /forward-deployed-engineer/ | Patrón `portada-problema` sin cambios de texto; la cifra 45 % solo aquí |
| §2.3 ¿Qué es un Forward Deployed Engineer? (4 rasgos, frase ancla, definición) | /forward-deployed-engineer/ | Fusionar con su sección "Qué hace" (sin repetir frases del hero de la página) |
| §2.4 Pilares (Estable, Segura, Preparada para crecer) | /forward-deployed-engineer/ | Patrón `portada-pilares` |
| §2.6 Proceso completo en 5 pasos | /como-trabajo/ | Ya existe en la página; se conserva como fuente; la portada usa la versión de 3 pasos |
| §2.9 Escenarios típicos (3, "Ejemplo ilustrativo") | /como-trabajo/ | Un `details` "Ver 3 escenarios típicos" |
| §2.10 Frases de los 6 compromisos | /como-trabajo/ | `details` "Ver los seis compromisos"; la portada solo muestra etiquetas |
| §2.11 ¿Es para ti? | /para-agencias/ (fila de agencia) y /como-trabajo/ (resto) | Lista comparativa existente |
| FAQ: las preguntas que no entran en las 5 de Inicio | /como-trabajo/ | FAQ cerrada |
| Aviso de emergencias largo (33 palabras) | `details` "Ver condiciones" del aviso corto | Texto literal |
| Presencia digital completa (SEO/SEM/WebSafe en tarjetas) | /servicios/#presencia-digital | `details` "Ver qué incluye" |
| Línea de chips "En desarrollo" de copy §9.4 | Solo /portafolio/ bloque "En desarrollo" | Spec HU-04 E2 |

El enlace `Ver alcance y límites` de B6 apunta a /como-trabajo/ (o a la sección de alcance que indique copy).

## 10. Checklist de accesibilidad WCAG 2.1 AA (3 modos)

**Contraste (razones de MASTER §2.3 y §2.6; 0 colores nuevos en 1.3.0):**

| Par usado en 1.3.0 | Oscuro | Medio | Claro | Mínimo |
|---|---|---|---|---|
| H1, nombres, precios `text` / banda base | 18,20 | 11,64 | 17,79 | 4,5 ✓ |
| `text` / panel sobre banda superficie (tarjetas de enrutador y paquete) | 18,20 | 11,64 | 16,41 | 4,5 ✓ |
| Franja `text-muted` / banda base | 13,94 | 8,91 | 7,18 | 4,5 ✓ |
| Tipo del caso, "Desde", plazos `text-muted` / panel sobre banda base | 11,81 | 6,23 | 7,69 | 4,5 ✓ |
| `text-muted` / franja de precio `control` (fichas) | 9,83 | 4,64 | 6,63 | 4,5 ✓ |
| Fila de tabla en hover `text` / `control` | 12,84 | 6,06 | 16,41 | 4,5 ✓ |
| Rótulo "Interfaz ilustrativa" `text-muted` / panel sobre banda superficie | 13,94 | 8,91 | 6,63 | 4,5 ✓ |
| Borde de hover `border-strong` / panel (base · superficie) | 4,17 · 4,92 | 6,23 · 8,91 | 7,69 · 6,63 | 3 ✓ |
| Borde del aviso `accent-text` / panel sobre superficie | 7,33 | 6,76 | 4,78 | 3 ✓ |
| CTA `on-accent` / `accent` (y hover) | 7,33 (8,65) | igual | igual | 4,5 ✓ |
| `white` / banda marca (inicio · fin) | 6,34 · 8,51 | igual | igual | 4,5 ✓ |
| Foco `focus` / banda base · superficie | 7,33 · 6,22 | 11,64 · 8,13 | 7,95 · 8,51 | 3 ✓ |
| Foco `paper` / banda marca | 6,06 | igual | igual | 3 ✓ |
| Selector compacto: borde `border-strong` / `control` | 3,47 | 4,64 | 6,63 | 3 ✓ |

Prohibiciones que siguen vigentes: naranja como texto o trazo sobre banda marca; `#FF7B00` con significado en claro; texto naranja sobre `control` en medio; precios en naranja (v1.2). Texto nunca sobre capturas.

- [ ] Contraste ≥4,5:1 en texto y ≥3:1 en gráficos/bordes de control en los 3 modos, en reposo y en hover/foco.
- [ ] Áreas táctiles ≥44×44: botones 48 px de alto, botón de pausa 44×44, selector 44×44, botón Menú 44×44, filas del menú móvil 56 px, resúmenes de FAQ 56 px, tarjetas completas pulsables.
- [ ] Foco visible `:focus-visible` (anillo 3 px `focus`, desplazamiento 2 px) en enlaces, botones, tarjetas (en la tarjeta completa), filas de tabla enlazadas, `details`, selector y botón de pausa; no tapado por la cabecera fija (`scroll-padding-top` 96 px).
- [ ] Teclado: orden de foco = orden visual (cabecera → hero → enrutador → botón de pausa → paquetes → casos → FAQ → cierre); Enter activa tarjetas y enlaces; Espacio activa botones y `details`; Escape cierra menú y selector; Tab no entra en la copia de la franja ni en capturas.
- [ ] 2.2.2: franja con pausa visible y por hover/foco; ninguna otra animación >5 s en bucle (el recorrido dura 6 s pero no se repite y solo ocurre por acción del usuario).
- [ ] 2.3.1: 0 destellos. 1.4.1: el color nunca es la única señal (página actual con subrayado, error con icono y texto).
- [ ] Enlaces externos "Ver el sitio" avisan "abre en otra pestaña".
- [ ] Un solo H1 por página; H2 por sección; H3 en tarjetas; tabla comparativa con `th` y `scope`, legible por lector también en móvil.
- [ ] Imágenes con `alt` del manifiesto; collage decorativo adicional (B y C) con `alt` propio (son capturas reales con información).
- [ ] Reflow a 320 px sin scroll horizontal (tabla, collage y franja incluidas).

## 11. Responsive (resumen)

| Elemento | 320-639 | 640-767 | 768-1023 | 1024-1279 | 1280-1440 |
|---|---|---|---|---|---|
| Cabecera | Logo + Menú | Logo + selector + "WhatsApp" + Menú | igual | igual | Menú de texto completo + selector + CTA |
| Hero | 1 col; captura A bajo los CTA (B asoma desde 390) | igual | 1 col; A 80 % + B | 6/6 con collage de 3 | 6/6; collage puede sangrar 40 px |
| Enrutador | Apilado horizontal | igual | igual | 3 columnas | 3 columnas |
| Franja | Pista 1 línea (estática: wrap) | igual | igual | igual | igual |
| Paquetes | 1 col | 1 col | 2×2 | 4 col | 4 col |
| Casos (Inicio) | 1 col | 2 col | 2 col | 2 grandes + 4 | 2 grandes + 4 |
| Cómo empezamos | Vertical | Vertical | 3 col | 3 col | 3 col |
| FAQ | 1 col | 1 col | 1 col | 2 col | 2 col |
| Tabla de Servicios | Bloques apilados con etiquetas | igual | Tabla | Tabla | Tabla |
| Fichas | 1 col | 1 col | 2 col | 2 col | 2 col |

Ningún dato se oculta por ancho (la captura C del hero y la B a 320 son repeticiones visuales de proyectos que están en la galería).

## 12. Design system aplicado

Ruta: `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\GeboArtDev\design-system\MASTER.md` → **v1.2** (esta entrega). Sin overrides por página.
- **Color:** solo tokens semánticos de §2.2 y bandas de §2.4. 0 colores nuevos.
- **Tipografía:** `display-lg(-mobile)` (H1 hero), `display-md` (cierre), `headline-lg` (H2), `headline-md(-mobile)` (H3, precios), `lead`, `body-lg`, `body-md`, `label-md`, `mono-sm` (rótulos), `cifra` solo para los números de los 3 pasos sobre banda marca (en `white`).
- **Espaciado:** `seccion-aire`, `seccion-modular`, `seccion-detalle`, `gutter-*`, `page-margin`.
- **Radios:** `lg` (tarjetas, marcos, paneles), `md` (tabla, franja de precio), `DEFAULT` (FAQ), `full` (botones).
- **Sombras:** `shadow-sm` → `shadow-md` en hover solo en claro.
- **Movimiento:** tokens de §7.2 (MASTER §8 v1.2).
- **Z-index:** sin cambios (la cabecera compacta sigue en `--gad-z-header`).

## 13. Decisiones visuales para README

- **Portada comercial en 8 secciones:** hero con collage de capturas reales, enrutador por tipo de visitante, franja de tecnologías, paquetes con precio, 6 sitios vivos, 3 pasos, 5 preguntas y cierre. Tope de 6.000 px en escritorio y 10.000 px en móvil.
- **Un solo CTA primario:** "Escribir por WhatsApp" en naranja, con el mismo destino en cabecera, hero, paquetes y cierre. Agenda y teléfono quedan como secundarios.
- **Precios sin naranja:** los precios "desde" van en el color de texto con cifras tabulares y salen de los ajustes del sitio. El naranja queda reservado a la acción principal.
- **Movimiento accesible:** aparición de 500 ms, hover de 240 ms y franja con pausa, todo en CSS nativo. Con movimiento reducido, el sitio queda estático y solo cambia de color.
- **Tecnologías como texto:** la franja no usa logos de terceros. La copia visual está oculta para los lectores de pantalla.
- **Selector de modo compacto:** un botón con menú de 3 opciones sustituye a la píldora. Así no compite con el CTA.

## 14. Necesidades de datos para el arquitecto (sin endpoints ni contratos)

| Pantalla | Dato | Editable por el dueño (HU-13) | Nota |
|---|---|---|---|
| Todas | Destino de WhatsApp (con mensaje predefinido), URL de agenda, teléfono | Sí (ajustes) | Cascada de respaldo §3.1 F1 |
| Inicio, Servicios | Por paquete (10): nombre, público, resultado, precio "desde", unidad (único, /mes, /ciclo), plazo típico, alcance mínimo, texto de respaldo si no hay precio, destino del botón, grupo, orden, "mostrar en Inicio" | Sí | Fuente única para tarjeta, tabla y ficha (HU-03 E4). Hoy solo existen `precio_seo`, `precio_sem`, `pauta_sem`, `precio_websafe` |
| Inicio, Servicios | SEO 690, SEM 590 (ajustes actuales 700/600 → el dueño los actualiza), WebSafe = valor de `precio_websafe` | Sí | WebSafe pendiente de decisión (650 / 350) |
| Inicio, Portafolio | Por proyecto: estado (vivo / en desarrollo / retirado), destacado en portada, orden, tipo o sector, URL https, captura de viewport, **captura de página completa** (nueva, para M3), `alt`, fecha de verificación del enlace | Sí (CPT) | Retirados: 0 apariciones (HU-12) |
| Inicio (hero) | 2-3 capturas del collage y cuál es la principal (LCP) | Sí | Solo proyectos vivos |
| Inicio | Lista ordenada de tecnologías (texto) | Sí | Sin logos |
| Inicio | Cifras de confianza aprobadas (+10 años; nº de sitios en línea solo si el dueño lo recuenta) | Sí | NF-07 |
| Cabecera | Menú con "Agencias" | Sí (navegación) | HU-11 E2 |
| Analítica | Eventos: CTA primario (con ubicación: cabecera, hero, paquetes, cierre), WhatsApp, agenda, teléfono, enrutador × 3, "Ver el sitio" por proyecto (opcional) | No | HU-02 E4, HU-08 E3 |
| Movimiento | Preferencia `prefers-reduced-motion`, soporte de la técnica, estado de pausa de la franja (no persistente) | No | — |

## 15. Preguntas abiertas

- **PA-UX-1:** formato de miles de los precios (Precios R4 recomienda "US$2,490" con coma; el sitio y los documentos usan "US$2.490"). Este documento usa punto como referencia; decide el dueño/copy, con un único formato en todo el sitio.
- **PA-UX-2:** tipo o sector de cada proyecto vivo (propuesta derivada del manifiesto en §4.1 B5); el copy los dejaba sin sector hasta confirmar.
- **PA-UX-3:** App móvil: ¿publicada "desde US$11.990" o "A cotizar"? (Precios, pregunta 7).
- **PA-UX-4:** ¿qué 4 paquetes van en Inicio? Propuesta en §4.1 B4 (uno por puerta); lo confirma copywriter.
- **PA-UX-5:** capturas de página completa de los 6 sitios para M3 (Should). Sin ellas, M3 no se implementa y la tarjeta queda con M2.
- **PA-UX-6:** la spec exige contraste "en el estado inicial y final de cada animación"; este diseño mide reposo y hover/foco y trata la aparición como transición (§7.4). Confirmar el criterio con QA.

## 16. Trazabilidad (`search.py`, ui-ux-pro-max)

Design system existente (MASTER): no se ejecutó `--design-system --persist`. Consultas sin datos privados:
- `"marquee pause motion" --domain ux` → Reduced Motion (High) y Excessive Motion "1-2 elementos por vista". **Aplicado:** §7.1 reglas 2 y 4.
- `"scroll reveal animation" --domain ux` → Smooth Scroll y Horizontal Scroll. **Aplicado:** sin scroll horizontal a 320 (tabla y collage); el scroll suave se descarta con `reduce` (MASTER §8).
- `"hover focus card" --domain ux` → Hover vs Tap y Hover States. **Aplicado:** M2 igual con foco; recorrido M3 solo con puntero fino; la acción nunca depende del hover.
- `"pricing comparison table" --domain landing` → Comparison Table + CTA. **Aplicado:** tabla arriba en Servicios y CTA bajo la tabla/fichas. **Descartado:** comparativa contra competidores y colores amarillo/verde (manda el manual).
- `"pricing cards tiers" --domain landing` → Pricing-Focused Landing (precio visible, FAQ para objeciones, CTA por tarjeta). **Aplicado:** B4 + B7. **Descartado:** plan "más popular" resaltado (sin datos que lo respalden).
- `"portfolio case gallery" --domain landing` → Portfolio Grid ("visuals first", fondo neutro, carga rápida). **Aplicado:** B5 y /portafolio/. **Descartado:** Horizontal Scroll Journey (secuestro del scroll).
- `"sticky header shrink" --domain ux` → Sticky Navigation (compensar la altura). **Aplicado:** M5 sin cambiar el espacio reservado (CLS 0).
- `"animation duration easing" --domain ux` → Duration Timing (tokens compartidos) y Easing (desaceleración al entrar, lineal en progreso constante). **Aplicado:** tokens §7.2; `linear` solo en la franja.
- `"mobile menu navigation" --domain ux` → Back Button y Sticky Navigation. **Aplicado:** el menú no altera el historial.
- `"loading skeleton image" --domain ux` → Image Optimization (WebP, srcset) e Image Scaling. **Aplicado:** estados de carga §6 con `aspect-ratio`.
- `"service agency trust" --domain landing` → **sin coincidencia**; reintento `"Conversion + Trust"` → Trust & Authority + Conversion (precio transparente, casos, pausar carrusel con foco/hover y estado estático con `reduce`). **Aplicado:** precios visibles, galería de casos, §5.4. **Descartado:** logos, certificados y paleta navy.
- `--stack wordpress` no existe en el buscador (MASTER §12); se aplica el stack detectado.

[[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev|Índice del proyecto]]

Diseño UX listo para el arquitecto.
