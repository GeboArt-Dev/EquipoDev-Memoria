---
tipo: ux
proyecto: GeboArtDev
estado: borrador-para-aprobacion
fecha: 2026-11-30
autor: ux-designer
tags: [GeboArtDev, ux]
---

# UX - tema WordPress FDE (plantilla Stitch ajustada al manual de marca)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · Design system: [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] · Spec: [[Spec - tema WordPress FDE]] · Decisión: [[Decision - tema WordPress Stitch 2026-11-30]] · Copy: [[Copy - sitio FDE]] (v2.2)

Sustituye en lo visual a [[UX - rediseno sitio FDE]] (diseño para Elementor), que queda sin efecto por la decisión del 2026-11-30.

## 0. Diagnóstico

La estructura de Stitch es buena (cabecera fija, hero centrado con cinta de tecnologías, casos en dos columnas alternas, franja de pasos con divisores, FAQ en acordeón, banda CTA y pie de 4 columnas) y se conserva. Lo que falla es el contenido y la base: datos inventados, confirmaciones falsas, una mención a agentes, una errata en el correo, colores y fuentes que no son del manual, y un modo medio con fallos de contraste y de estado. El tema traslada la estructura y sustituye todo lo demás por el copy v2.2 y los tokens de [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]].

Reglas transversales de esta UX:
- **Sin agentes de IA** en ningún texto, `alt`, `aria-label`, opción de formulario ni metadato del tema. La IA como tecnología ("hecho con IA", LLMs, RAG) y la **Auditoría de Producción** se mantienen.
- **Sin cifras ni datos inventados.** Casos solo del portafolio real y sin métricas. Sin KPI, bitácora, cupos, fechas de agenda ni "uptime".
- **Ninguna confirmación que no ocurrió.** Los CTA de reserva abren el canal real configurado.
- **Todo el texto llega en el HTML del servidor** (sin React en el navegador) y se edita en wp-admin.

---

## 1. Historias cubiertas

| Historia | Dónde se resuelve en este documento |
|---|---|
| H-01 Fidelidad | §4 wireframes (estructura Stitch conservada) y §9 lista de cambios |
| H-02 Tokens | MASTER completo; §7 |
| H-03 Contenido editable | §11 necesidades de datos (qué campo alimenta cada bloque) |
| H-04 Menús | §3 cabecera y pie |
| H-05 Reserva real | §4.3 Contratar, §9 confirmaciones falsas |
| H-06 Precios | §4.1 bloque secundario y §4.4 Servicios |
| H-07 Blog | §4.5 |
| H-08 Plugins | §3 (GTranslate, Chatway), §8 |
| H-09 Accesibilidad | §8 |
| H-10 Responsive | §6 |
| H-12 Cero menciones | §9 |
| H-15 Modos de color | §3.3 selector y MASTER §2 |
| H-16 Formulario (Could) | §4.3 |
| H-17 Bloques (Could) | §5 patrones |

## 2. Recomendación de stack visual (para validación del arquitecto)

Stack del proyecto: WordPress (PHP) con tema propio; sustituye a Hello Elementor. No hay `package.json` en la raíz del repo con stack de front [Seguro: el repo es una instalación WordPress]. Stitch usa Tailwind por CDN + React + Babel en el navegador: **no se traslada** (peso, SEO y H-11).

| Capa | Recomendación | Motivo |
|---|---|---|
| Estilos | CSS propio con custom properties (MASTER §11.1) + `theme.json` (§11.2). Sin Tailwind en tiempo de ejecución | Un solo juego de tokens que alimenta plantillas y editor; ≤ 500 KB |
| Componentes | Plantillas PHP y patrones de bloque nativos. Sin librería de UI (FlyonUI, DaisyUI, Shadcn no aplican: no es un dashboard ni una app React) | Es un sitio B2B de contenido + blog |
| Interacción | JS mínimo y progresivo: menú móvil, selector de modo, acordeón (`<details>` nativo como base), modal de caso, pausa de cinta | Funciona sin JS salvo lo puramente decorativo |
| Iconos | Lucide (ISC) como SVG en línea o sprite | Mismo trazo que Stitch |
| Gráficos | Ninguno | No se publican métricas |

La elección técnica final (tema clásico o de bloques, campos personalizados, formulario) es del arquitecto.

---

## 3. Cabecera, pie y selector de modo

### 3.1 Cabecera (todas las plantillas)

```
┌──────────────────────────────────────────────────────────────────────────────┐
│ [Saltar al contenido] (visible solo con foco)                                │
│ [Logo GeboArt.Dev]   Servicios  Cómo trabajo  Proyectos  Blog  Sobre mí      │
│                       [ES▾ gtranslate]  (Oscuro|Medio|Claro)  [Solicitar Auditoría] │
└──────────────────────────────────────────────────────────────────────────────┘
 móvil (< 1024):  [Logo]                                   [≡ Menú]
```

- Altura 80 px (móvil 64 px), `position: sticky`/fija, transparente sobre el hero y `--gad-color-header` + blur + borde inferior `border-subtle` tras 20 px de scroll (como Stitch).
- Menú: ubicación **Cabecera** (menú Main id 5, conserva `[gtranslate]`). Propuesta de elementos según el copy: Servicios, Cómo trabajo, Proyectos (/portafolio/), Blog, Sobre mí. Los anclas de Stitch (Enfoque, Casos, Stack, FAQ) se sustituyen por páginas; "Stack" apuntaba a la metodología y estaba mal rotulado. Si el dueño quiere anclas de portada, se escriben como `/#faq` para que funcionen desde páginas interiores (H-04).
- Elemento activo: `aria-current="page"` + subrayado de 2 px en `accent-text` (no solo color).
- CTA: **Solicitar Auditoría** → /contratar/ (CTA A del copy). Botón naranja `accent` con texto `on-accent`. Sustituye a "Agendar llamada", que abría un modal de reserva falso.
- Entre 1024 y 1279 px, si no caben los 5 enlaces + selector + CTA, el selector de modo pasa al menú desplegable (no se reduce el tamaño táctil).
- **Menú móvil:** botón de 44×44 con `aria-expanded`, `aria-controls` y `aria-label` "Abrir menú"/"Cerrar menú". Panel a pantalla completa bajo la cabecera, fondo `bg` opaco (no translúcido, para legibilidad), enlaces de 48 px de alto, luego GTranslate, selector de modo y CTA a ancho completo. Escape cierra y devuelve el foco al botón; el foco no sale del panel mientras está abierto; el scroll del cuerpo se bloquea.

### 3.2 Pie (todas las plantillas)

```
┌───────────────── banda CTA (solo si la plantilla lo pide) ───────────────────┐
│   Si tu prototipo ya funciona, hagamos que también aguante.                  │
│   [Solicitar Auditoría]   [Escribirme por WhatsApp]                          │
├──────────────────────────────────────────────────────────────────────────────┤
│ [Logo]                │ Navegación      │ Servicios          │ Contacto       │
│ Ingeniero responsable │ (menú pie)      │ Auditoría de Prod. │ +1 (849) 201-9391 (tel:) │
│ de producción para    │                 │ Blindaje           │ WhatsApp        │
│ software hecho con IA.│                 │ Despliegue Embebido│ correo 1 · correo 2 │
│                       │                 │ Operación Resp.    │ redes (solo si existen) │
├──────────────────────────────────────────────────────────────────────────────┤
│ Legales: Privacidad · Términos · Cookies      © 2026 GeboArt.Dev · Santo Domingo y remoto │
└──────────────────────────────────────────────────────────────────────────────┘
```

- Cuatro columnas en ≥ 1024 px, dos en 768-1023 px, una en móvil. Títulos de columna como `h2` visualmente pequeños (`mono-sm`), no `h4` (Stitch saltaba niveles).
- Ubicaciones de menú: **Pie - navegación** (Footer id 6), **Pie - servicios** y **Legales** (H-04).
- Contacto y redes desde el ajuste global único (H-03). Un perfil vacío no se pinta. No se usan los perfiles `gebaortdev` de Stitch (no verificados).
- Firma: "© {año} GeboArt.Dev". Sin nombres propios. El "®" solo va en el logo, no en el texto corrido (decisión de presentación, el manual lo muestra en el isotipo).
- Fondo `bg`; la banda CTA usa `--gad-gradient-brand` con texto blanco (6,34-8,51:1) en los 3 modos, que es el recurso de la portada del manual.

### 3.3 Selector de modo (accesible)

```
 Modo de color:  ( Oscuro | Medio | Claro )
```

- Semántica: `<fieldset>` con `<legend>` oculta visualmente "Modo de color" y **3 radios nativos** estilizados como control segmentado. Teclado nativo: Tab entra al grupo, flechas cambian de opción, la opción marcada se aplica al instante. Sin JS los radios no se muestran (el sitio queda en el modo por defecto).
- Etiquetas en español: "Oscuro", "Medio", "Claro" (Stitch decía "Dark"/"Light"). Cada opción con icono (luna, medio círculo, sol) + texto; nunca solo icono.
- Tamaño: cada opción mínimo 44×44 px de área táctil (Stitch: ~24 px de alto, falla 2.5.8/2.5.5 de destino táctil de la spec).
- Estado activo: `selected-bg` + `selected-text` + marca ✓ (MASTER §2.3: 5,17 / 6,06 / 5,46:1 contra el contenedor). Corrige el fallo de Stitch en modo medio, donde la opción activa (Orient) era invisible sobre el contenedor (también Orient).
- Persistencia: `localStorage`; un script mínimo en `<head>` aplica `data-mode` antes del primer pintado (sin destello). Visitante nuevo: modo por defecto configurado por el dueño (H-15). Se actualiza `<meta name="color-scheme">` y `theme-color`.
- No se anuncia con `aria-live` (el cambio es visible y el radio ya comunica su estado).

---

## 4. Mapa de plantillas y wireframes

| Plantilla | Páginas | Base Stitch |
|---|---|---|
| Portada | 168 `inicio` | P1 Landing |
| Proyectos / casos | 2063 `/portafolio/` | P2 Casos (sin KPI ni bitácora) |
| Contratar | 254 `/contratar/` | P3 Contacto y reserva |
| Página genérica | Servicios 560, Sobre mí 420, legales 801/820/1129, /forward-deployed-engineer/, /como-trabajo/, /para-agencias/ | Componentes de P1-P3 |
| Blog | /blog/ 5730 (índice), entrada, categoría/etiqueta/autor/fecha, búsqueda, 404 | Sin pantalla: se diseña con tokens |

### 4.1 Portada

Orden de secciones = copy v2.2 §1, maquetado con los componentes de Stitch.

```
[S1 HERO] (min-height 100svh en ≥768; auto en móvil)    fondo: bg + canvas topología (decorativo)
           ( ● Forward Deployed Engineer · ingeniero responsable de producción )   ← eyebrow pill
     Cualquiera puede generar código con IA. Pocos pueden convertirlo en una
     plataforma estable, segura y *preparada para crecer.*        ← H1 display-lg, énfasis en italic
     No me pagas por programar. Me pagas por asumir la responsabilidad de que
     funcione de forma segura para todos.                          ← subtítulo body-lg muted
     Convierto prototipos y sistemas hechos con IA en plataformas…  ← apoyo
           [Solicitar Auditoría]   [Ver cómo trabajo]
     Cuéntame qué construiste y dónde falla. Formulario de 2 minutos. Respuesta el mismo día hábil.
     Más de 10 años llevando tecnología a producción.               ← microprueba
     ┌ terminal ─────────────────────────────── Ejemplo ilustrativo ┐
     │ tests: passed · security: 0 critical · deploy: ok            │
     └──────────────────────────────────────────────────────────────┘
     TECNOLOGÍAS CON LAS QUE TRABAJO                        [⏸ Pausar]
     ( WordPress · PHP · JavaScript · TypeScript · Python · Docker · Linux · AWS · Cloudflare · LLMs y RAG … ) ← cinta

[S2 PROBLEMA]  El prototipo funcionó. ¿Y ahora?  + subtítulo + frase de herramientas
     ┌síntoma┐┌síntoma┐┌síntoma┐┌síntoma┐┌síntoma┐   ← 5 tarjetas surface (1/2/3 cols)
     Dato de contexto Veracode (texto pequeño + enlace a la fuente)
     Cierre: La IA no es el problema. Usarla sin quien responda por producción, sí.

[S3 QUÉ ES UN FDE]  2 columnas: texto + 4 rasgos numerados 01-04 (estilo "agenda" de P3)
     Cita destacada: "Un freelance entrega código… Yo me quedo hasta que funciona."
     [Leer la guía completa]   Nota de límites (texto pequeño + enlace)

[S4 TRES PILARES]  franja de 3 columnas con divisores (MethodologyStrip de Stitch)
     01 / Estable  · 02 / Segura · 03 / Preparada para crecer
     cada una: promesa, qué hago, "Cómo lo compruebas" (lista con enlaces)

[S5 SERVICIOS FDE]  4 tarjetas (2×2 en ≥768; 4 en fila en ≥1280)
     ┌ 01 Auditoría de Producción ┐ resultado · entregable · precio · [Solicitar Auditoría]
     ┌ 02 Blindaje ┐ … [Pedir Blindaje]   ┌ 03 Despliegue Embebido ┐ … ┌ 04 Operación Responsable ┐ …
     "No sé por dónde empezar." Empieza por la Auditoría…   [Ver todos los servicios]
   [S5b SECUNDARIOS] SEO US$700/mes · SEM US$600/mes · WEBSAFE US$650/mes
     3 tarjetas compactas con precio y [Cotizar …] (WhatsApp con el mismo importe)
     Aviso WEBSAFE: "Emergencias en fin de semana: llámame directamente" + enlace tel:
     Nota pequeña sobre primera respuesta y SLA

[S6 PROCESO]  5 pasos en franja (5 cols ≥1280, 1 col móvil con numeración 01-05) [Ver cómo trabajo]

[S7 PROYECTOS REALES]  (layout de caso de Stitch, 2 columnas alternas, SIN panel de métricas)
     PROYECTO 01 // SITIO WEB                     ┌───────────────────────────┐
     PwnedDRSecurity                              │ captura del sitio (imagen │
     Qué hice · Qué puedes verificar ·            │ destacada del caso) o      │
     Qué me enseñó                                │ marco de topología neutro  │
     [Ver el sitio ↗]  [Ver en el portafolio]     └───────────────────────────┘
     (se repite alternando lados: OftalmologiaRD, Andamios Dominicanos)
     Proyectos en los que he trabajado: lista en línea de 11 nombres + aviso de no respaldo
     ESCENARIOS TÍPICOS · Ejemplo ilustrativo (rótulo visible en cada tarjeta)
     ┌Escenario 1┐┌Escenario 2┐┌Escenario 3┐  problema · intervención · resultado esperado
     LO QUE PUEDES EXIGIRME: 6 compromisos (2×3)   [Ver alcance y límites completos]
     Trayectoria verificable + [Ver proyectos]

[S8 ¿ES PARA TI?]  2 columnas: "Es para ti si" (✓) / "No es para ti si" (✕ + texto)  [Ver oferta para agencias]

[S9 FAQ]  acordeón de 9 preguntas, ancho 768 px, primera abierta

[S10 CTA FINAL]  banda gradient-brand: titular, texto, [Solicitar Auditoría] [Escribirme por WhatsApp],
     microcopy, bloque agencias con [Ver oferta para agencias]
[PIE]
```

Decisiones:
- El hero es la única sección sin animación de entrada (LCP). El canvas se pinta después de `load`, solo en ≥ 768 px y sin reduced motion; en móvil, fondo estático con el degradado radial de Stitch sobre `bg`.
- "Ver arquitectura" de Stitch → "Ver cómo trabajo" (copy).
- El modal "inspector de arquitectura" **no se usa por defecto**: sus nodos, cuellos de botella y soluciones eran inventados. El componente queda disponible (H-01) y solo se activa en un caso si el dueño carga esos campos con información real. Sin datos, el caso muestra los dos enlaces.
- Variante de hero B y CTA A/B/C: los textos son campos editables; la UX no cambia.
- Una sola sección de escenarios ilustrativos y siempre con el rótulo visible arriba de cada tarjeta (no solo en el encabezado).

### 4.2 Proyectos (/portafolio/)

```
[CABECERA DE PÁGINA]
   ( ● Proyectos // Portafolio )
   Proyectos que puedo mostrar *públicamente.*               ← H1 headline-lg (texto editable)
   Intro: sitios entregados y publicados. No publico métricas de negocio ni de tráfico: no tengo autorización.
   (Sin franja de KPI)

[FILTROS] (solo si hay ≥ 2 tipos de proyecto con casos)
   (Todos) (Sitio web) (…)          ← enlaces/botones con aria-pressed; sin buscador

[REJILLA DE CASOS]  1 col móvil · 2 cols ≥768
   ┌─────────────────────────────────────────────┐
   │ SITIO WEB                                   │  ← eyebrow accent-text (mono-sm)
   │ [captura 16:10, opcional]                   │
   │ Andamios Dominicanos                        │  ← h2 headline-md-mobile
   │ Qué hice: …                                 │
   │ Qué me enseñó: …                            │
   │ [stack: WordPress] [PHP] (chips, opcionales)│
   │ [Ver el sitio ↗]   [Detalles] (solo si hay inspector con datos) │
   └─────────────────────────────────────────────┘

[OTROS PROYECTOS]  lista de los proyectos sin ficha, con enlace si existe + aviso de no respaldo

[BLOQUE CONTACTO]  (reutiliza #reserva de P2 sin "cupos")
   ¿Quieres que revise tu plataforma?  [Solicitar Auditoría]  [Agendar una llamada]
   ┌ CANAL DIRECTO ──────────────────────────┐
   │ Zona horaria   Santo Domingo · AST (UTC-4) │
   │ Modalidad      Remoto; presencial en RD por acuerdo │
   │ Respuesta      El mismo día hábil, normalmente en menos de 2 horas │
   └──────────────────────────────────────────┘
[PIE]
```

- Se eliminan: franja de 4 KPI, "Registro de despliegues" (tabla, filtros por entorno), casos "Grupo Caribeño de Carga" y "Red Clínica Metropol", métricas de Andamios y KOMFORK, "2 CUPOS ABIERTOS", "< 24 horas hábiles" (sustituido por el plazo del copy).
- Casos: los 3 con ficha del copy (PwnedDRSecurity, OftalmologiaRD, Andamios Dominicanos) y el resto de la lista (incluido KOMFORK RD) como ficha mínima o lista. El orden lo fija el dueño.
- Filtro sin JS: enlaces a `?tipo=` que el servidor filtra; con JS, filtra sin recargar y anuncia "N proyectos" en una región `aria-live="polite"`.

### 4.3 Contratar (/contratar/)

```
[CABECERA]
   ( ● Contratar // Auditoría de Producción )
   Solicitar una Auditoría de *Producción*                   ← H1 (copy)
   Cuéntame qué construiste y dónde sientes el riesgo…        ← subtítulo
   Este formulario toma unos 2 minutos…                       ← intro

[2 COLUMNAS]  lg: 5 / 7 · móvil: apiladas (formulario primero si existe; si no, canales primero)
 ┌ CANAL DIRECTO ────────────────────┐   ┌ FORMULARIO (H-16, Could) ─────────────────────┐
 │ Teléfono   +1 (849) 201-9391 (tel:)│   │ Nombre*  Correo*                              │
 │ WhatsApp   [Escribirme ↗]          │   │ WhatsApp/teléfono · Empresa                   │
 │ Correo     correo 1 · correo 2     │   │ Rol (radios) · Cómo se construyó (checkbox)   │
 │ Zona horaria · Modalidad           │   │ Tecnologías · Enlace (sin credenciales)       │
 │ [Agendar una llamada ↗] (Google Calendar) │ Usuarios reales · Preocupación (máx. 2)  │
 └────────────────────────────────────┘   │ Motivo · Urgencia · Interés · Presupuesto     │
 ┌ QUÉ PASA DESPUÉS ─────────────────┐   │ Canal preferido · [ ] Consentimiento*         │
 │ 01 Reviso y respondo el mismo día…│   │ [Enviar y solicitar Auditoría]                │
 │ 02 Te propongo una llamada corta  │   └────────────────────────────────────────────────┘
 │ 03 Si encaja, alcance y precio fijo│
 └────────────────────────────────────┘
 ┌ AVISO (borde accent-text, icono teléfono) ──────────────────────────────────────────┐
 │ Emergencias en fin de semana: llámame directamente al +1 (849) 201-9391. Este       │
 │ formulario no es el canal para emergencias.                                         │
 └──────────────────────────────────────────────────────────────────────────────────────┘
 Nota de plazo (pequeña) · Nota de confidencialidad (NDA)
[PIE]
```

- **Sin formulario publicado (por defecto en la 1ª iteración):** la columna derecha muestra una tarjeta "Elige cómo quieres comunicarte" con 3 botones grandes: Agendar una llamada (Google Calendar, nueva pestaña con aviso "se abre en una pestaña nueva"), Escribirme por WhatsApp, Llamar. Ninguno simula una reserva.
- **Con formulario:** campos agrupados en `<fieldset>` con `<legend>` (sustituye los "01 //" de Stitch por leyendas reales); los "botones de selección" de Stitch pasan a radios/checkbox nativos estilizados como chips (anuncian su estado, H-09). Selector de día/hora fijo de Stitch: **retirado**.
- Validación: en servidor siempre; en cliente al salir del campo y al enviar. Mensajes del copy: "Escribe un correo válido." · "Este campo es obligatorio.". Resumen de errores arriba del formulario con enlaces a cada campo, foco al resumen.
- Éxito (solo tras respuesta real del servidor): panel que sustituye al formulario con icono ✓ y "Recibido. Te escribo el mismo día hábil, normalmente en menos de 2 horas, para proponerte el siguiente paso." Foco al título del panel. Sin eco de datos del usuario ni "invitación de calendario enviada".
- Error de envío: "No se pudo enviar. Revisa los campos marcados o escríbeme por WhatsApp." con enlace a WhatsApp; los datos escritos se conservan.
- Placeholders neutros ("Tu nombre", "nombre@empresa.com"); se retira "Carlos Méndez · Logística RD" (persona ficticia).

### 4.4 Página genérica

Una plantilla para Servicios, Sobre mí, legales y las 3 nuevas. Se compone con patrones (§5).

```
[CABECERA DE PÁGINA]  eyebrow (opcional) · H1 · subtítulo/intro (opcional)
[MIGAS Yoast] (opcional por página; activas en las 3 nuevas y en legales)
[CONTENIDO]  ancho de prosa 72ch para texto; ancho 1280 para patrones (tarjetas, tablas, franjas)
[CTA FINAL] (opcional por página; desactivado en legales)
[PIE]
```

Composición por página (copy v2.2):

| Página | Secciones |
|---|---|
| Servicios (560) | Cabecera (H1 + intro + aviso de alcance) · 4 tarjetas de paquete ampliadas (para quién, problema, qué incluye, entregable, resultado, precio, CTA); en Operación Responsable una tabla de severidades · Secundarios SEO/SEM/WEBSAFE con precios (US$700, US$600 con US$150 de pauta, US$650) y aviso de fin de semana · Cierre "¿No sabes cuál necesitas?" |
| Sobre mí (420) | Cabecera · Bio en prosa · "Lo que hago" (lista) · Herramientas (chips, sin barras de progreso) · Trayectoria + [Ver proyectos] · Contacto · CTA. Sin foto ni nombre propio |
| /forward-deployed-engineer/ | Cabecera · Intro · De dónde viene (con fuente) · Qué hace (lista) · Tabla comparativa (fila FDE resaltada con borde `accent`) · Cita · Por qué importa con la IA · Pilares (franja 3) · Responsabilidad · FAQ (4) · CTA |
| /como-trabajo/ | Cabecera · Tabla de 5 fases · "Terminado" (lista) · Estándares · Comunicación con aviso de emergencias · Checklist pública (`#checklist`, casillas visuales no interactivas, agrupadas) · Ejemplo de informe (`#ejemplo-informe`) y de ADR (`#ejemplo-adr`) en tarjetas con rótulo "Ejemplo ilustrativo. Datos ficticios." · Alcance y límites (`#alcance-y-limites`) · SLA (`#sla`, tabla) · NDA · FAQ (5) · CTA |
| /para-agencias/ | Cabecera con eyebrow · Problema (3 tarjetas) · Qué hago (4) · Marca blanca (4) · Cómo empezamos (3 pasos) · Tabla de paquetes · FAQ (4) · CTA "Hablar de mi agencia" |
| Legales (801, 820, 1129) | Cabecera · prosa con índice de anclas si hay más de 4 H2 · sin CTA |

Tablas (SLA, comparativa, paquetes): en ≥ 768 px tabla normal; en móvil, contenedor con scroll horizontal propio (`tabindex="0"`, `role="region"`, `aria-label` con el nombre de la tabla) y sombra de borde que indica que hay más contenido. Las tablas de 2-3 columnas se reflejan como tarjetas apiladas.

### 4.5 Blog

**Índice /blog/ y archivos (categoría, etiqueta, autor, fecha)**

```
[CABECERA]  eyebrow "Blog" (o "Categoría") · H1 (nombre del archivo) · descripción de la categoría (si existe)
[CATEGORÍAS]  chips enlace a las 8 categorías (Trucos, InfoTech, CryptoTech, Ciberseguridad,
              Herramientas, AI, Productividad, Marketing); actual con aria-current
[BUSCADOR]    campo + botón "Buscar" (role="search")
[REJILLA]     1 col móvil · 2 cols ≥768 · 3 cols ≥1280
   ┌──────────────────────────┐
   │ [imagen destacada 16:9]  │  ← si no hay imagen: bloque surface con la miniatura del logo (decorativo)
   │ CATEGORÍA · 12 nov 2026  │  ← mono-sm, categoría en accent-text
   │ Título de la entrada (h2)│  ← enlace en todo el título (área de la tarjeta clicable sin anidar enlaces)
   │ Extracto 3 líneas        │
   └──────────────────────────┘
[PAGINACIÓN]  « Anterior  1 2 … 271  Siguiente »  (nav con aria-label="Paginación", aria-current en la actual)
[PIE]
```

**Entrada individual**

```
[MIGAS Yoast]  Inicio › Blog › Categoría › Título
[CABECERA DE ENTRADA]  categoría (chip) · H1 headline-lg · fecha (time datetime) · autor "GeboArt.Dev"
[IMAGEN DESTACADA]  ancho 1280, ratio original, width/height, carga prioritaria (LCP)
[CONTENIDO]  prosa 72ch: h2-h4, listas, citas (borde izquierdo accent), tablas con scroll propio,
             código mono-md en surface, imágenes alineadas que pasan a ancho completo en < 640 px,
             incrustados responsive (16:9), botones de WP Automatic heredan el estilo de enlace
[ETIQUETAS]  chips
[NAVEGACIÓN]  ← Entrada anterior (título)  |  Entrada siguiente (título) →
[CTA SUAVE] (opcional, editable, desactivable): "¿Tu plataforma está lista para producción?" [Ver la checklist]
[PIE]
```

**Búsqueda**: cabecera "Resultados para «término»" con el número de resultados, buscador con el término precargado, lista (mismo componente de tarjeta sin imagen para aligerar) y paginación. Sin resultados: mensaje + buscador + enlaces a las 8 categorías y al blog (H-07).

**404**: H1 "No encontré esta página", texto breve, buscador, botones [Ir a la portada] [Ir al blog], y enlaces a Servicios y Contratar. Responde 404 real.

Reglas del blog: no se toca el contenido de las entradas (H-12 no aplica al blog); el H1 de la entrada es el título y el contenido de WP Automatic que traiga su propio H1 se degrada visualmente a H2 por CSS (no se reescribe el HTML). Ningún elemento del contenido desborda a 360 px (`overflow-wrap: anywhere` en URLs largas, `max-width: 100%` en medios, scroll propio en tablas y `pre`).

---

## 5. Componentes y patrones reutilizables

| Componente | Origen Stitch | Variantes / notas |
|---|---|---|
| Botón | `bg-white text-black` y `bg-[#1F1F22]` | **Primario** (accent + on-accent, pill, 48 px de alto, 44 mín.) · **Secundario** (control + text + border-subtle) · **Marca** (brand + on-brand) · **Enlace** (accent-text subrayado). Icono ↗ y texto oculto "(se abre en una pestaña nueva)" en externos |
| Eyebrow pill | pill con "●" naranja | control + text-muted + punto SVG `accent`; `mono-sm` |
| Tarjeta | `bg-[#141416]/90 rounded-3xl` | surface + border-subtle + radio `lg` + shadow-sm (claro); hover: borde `border-strong` (150 ms) |
| Franja de pasos | MethodologyStrip | 3-5 columnas con divisores; número `accent-text` |
| Ficha de proyecto | CaseStudy | Sin bloque de métricas; el bloque solo se pinta si el dueño carga cifras confirmadas (H-03) |
| Acordeón FAQ | FAQSection | `<details>/<summary>` nativo o botón con `aria-expanded`/`aria-controls`; + que gira 45°; radio 12 px |
| Cinta de tecnologías | TechStackMarquee | Lista `<ul>` real; botón Pausar/Reanudar (44×44, `aria-pressed`); se pausa también con foco dentro y con hover; reduced motion: lista estática con wrap |
| Tabla | log table | Encabezados `<th scope>`, `caption`, scroll propio en móvil |
| Aviso | — | Icono + borde izquierdo de 4 px + texto; variantes info (brand), emergencia (accent-text) |
| Terminal ilustrativa | — | surface, `mono-md`, rótulo "Ejemplo ilustrativo" visible, `aria-label` descriptivo |
| Modal | Inspector / Booking | Solo el inspector, y solo con datos reales: `role="dialog"`, `aria-modal`, `aria-labelledby`, trampa de foco, Escape, devolución del foco, scrim |
| Banda CTA | footer CTA | gradient-brand + texto blanco |
| Migas | — | Las de Yoast con estilo `body-md` text-muted |

Patrones de bloque para el editor (H-17, al menos 6): Cabecera de página, Franja de pasos, Rejilla de tarjetas, FAQ, Banda CTA, Aviso, Tabla de precios/servicios, Ficha de proyecto.

---

## 6. Responsive (mobile-first)

| Ancho | Cambios |
|---|---|
| 360-639 | Cabecera 64 px, logo 24 px de alto, menú móvil. Margen 16-24 px. Tipos `-mobile`. Todo en 1 columna; CTA a ancho completo apilados (gap 8 px). Hero sin canvas; cinta con desplazamiento táctil si está en pausa. Tablas con scroll propio. Banda CTA y pie apilados |
| 640-767 | Rejillas de tarjetas a 2 columnas donde el contenido es corto (síntomas, compromisos). CTA en línea |
| 768-1023 | Tipos de escritorio. Casos y "Es para ti" a 2 columnas. Pie a 2 columnas. Canvas activo |
| 1024-1279 | Menú horizontal (selector de modo puede pasar al desplegable). Contratar 5/7. Blog 2 columnas |
| ≥ 1280 | Contenedor 1280. Servicios FDE 4 en fila, proceso 5 en fila, blog 3 columnas |

Sin scroll horizontal en ningún ancho (H-10). Áreas táctiles ≥ 44×44 px, con 8 px entre objetivos. El widget de Chatway no debe tapar el CTA del hero a 360 px: el bloque de CTA del hero deja 96 px libres en la esquina inferior derecha del primer viewport.

---

## 7. Estados de UI

| Pantalla / componente | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Portada | Contenido en el HTML del servidor; imágenes con `width/height` (sin saltos); canvas aparece en fundido tras `load` | Cada sección sin contenido (cinta, escenarios, lista de proyectos, secundarios) no se pinta y no deja hueco (H-03) | Si falla el JS: todo visible, acordeón nativo abierto/cerrable, cinta estática | — | — |
| Proyectos | Igual; filtro con JS muestra "Cargando…" solo si tarda > 300 ms | Sin casos publicados: mensaje "Pronto publicaré más proyectos." + CTA a Contratar. Filtro sin resultados: "No hay proyectos de este tipo." + botón "Ver todos" | Captura que no carga: se muestra el marco neutro con el nombre | Filtro aplicado: "N proyectos" en `aria-live` | Chip de filtro sin casos no se muestra (no se deshabilita) |
| Contratar (formulario) | Al enviar: botón con spinner y texto "Enviando…", `aria-busy`, deshabilitado para evitar doble envío | Campos vacíos con placeholder neutro; los obligatorios marcados con "*" y texto "(obligatorio)" | Por campo: mensaje bajo el campo, `aria-invalid`, `aria-describedby`, borde `accent-text` + icono. Global: resumen arriba + mensaje del copy + enlace a WhatsApp | Panel de éxito del copy, solo tras respuesta 2xx real | Botón deshabilitado solo durante el envío (nunca antes, para que el usuario descubra errores) |
| Contratar (sin formulario) | — | Canal sin dato (ej. segundo correo vacío) no se muestra | Enlace de agenda no configurado: el botón no se pinta y se muestra WhatsApp como canal principal | — | — |
| Página genérica | — | Sin CTA ni migas si están desactivados | — | — | — |
| Blog índice/archivo | Imágenes `loading="lazy"` salvo las 2 primeras | Categoría sin entradas: "Aún no hay entradas en esta categoría." + enlaces a otras categorías | Imagen destacada rota o ausente: bloque surface con la miniatura del logo (decorativo, `alt=""`) | — | Paginación: "Anterior" no se muestra en la página 1 (no un enlace deshabilitado) |
| Entrada | Imagen destacada con prioridad | Sin imagen destacada: cabecera sin imagen | Incrustado que falla: el enlace original queda visible | — | — |
| Búsqueda | — | Sin resultados: mensaje + buscador + categorías (H-07) | Búsqueda vacía: muestra el buscador y "Escribe qué quieres buscar." | Resultados con número total | — |
| 404 | — | — | Es el estado de error: H1, buscador, enlaces | — | — |
| Selector de modo | Modo aplicado antes del pintado | Sin preferencia guardada: modo por defecto | `localStorage` no disponible: funciona solo en la página actual | Cambio inmediato con transición `state-change` (sin transición con reduced motion) | — |
| Menú móvil | — | — | Sin JS: el botón no se muestra y el menú se presenta como lista visible bajo la cabecera | — | — |
| Modal inspector | — | No existe si el caso no tiene datos | — | — | — |

---

## 8. Accesibilidad WCAG 2.1 AA

| Criterio | Diseño |
|---|---|
| Contraste 1.4.3 / 1.4.11 | Todos los pares de los 3 modos medidos en MASTER §2.3: texto ≥ 4,5:1 (mínimo real 4,64 en `text-muted` sobre control en modo medio y 4,72 en acento sobre surface en medio); componentes y foco ≥ 3:1 (mínimo 3,47). Reglas de uso: no texto naranja sobre `control` en modo medio; Orient no se usa como texto ni como borde en modo oscuro |
| Foco visible 2.4.7 | `:focus-visible` con `outline: 3px solid var(--gad-color-focus)` y `outline-offset: 3px` en todo control (enlaces, botones, radios del selector, chips, summary, campos, tarjetas enlace). Nunca `outline: none` sin sustituto (Stitch lo quitaba en el logo y en los inputs) |
| Foco no oculto | `scroll-padding-top: 96px`; los modales y el menú móvil quedan por encima de la cabecera |
| Teclado 2.1.1 / 2.4.3 | Orden: saltar al contenido → logo → menú → GTranslate → selector de modo → CTA → contenido → pie. Enter/Espacio activan; flechas en el selector de modo y en los radios; Escape cierra menú móvil y modal; Tab no sale de un modal abierto |
| Saltar al contenido 2.4.1 | Primer elemento enfocable, visible al recibir foco, salta a `<main id="contenido">` |
| Estructura 1.3.1 | `header`, `nav` (con `aria-label` distinto: principal, pie, legales, paginación, migas), `main`, `article`, `footer`; 1 solo H1; sin saltos de nivel; `lang="es"` |
| Movimiento 2.2.2 / 2.3.3 | Cinta y canvas con botón de pausa visible y respeto de `prefers-reduced-motion`; contenido visible sin JS; máximo 1-2 animaciones por vista |
| Selector de modo | Radios nativos en `fieldset` con leyenda; texto + icono; estado ✓; 44×44 |
| Formularios 3.3.1-3.3.3 / 1.3.5 | `label` visibles (no solo placeholder), `autocomplete` (name, email, tel, organization), mensajes de error en texto, resumen enlazado, obligatorios indicados en texto |
| Estados 4.1.2 | `aria-expanded` (menú, acordeón), `aria-pressed` (pausa, filtros), `aria-current` (menú, paginación, categoría), `aria-invalid`, `aria-live` para resultados del filtro y del envío |
| Destino táctil | ≥ 44×44 px en todos los controles, incluidos los chips del blog y el selector |
| Imágenes 1.1.1 | Logo `alt="GeboArt.Dev"`; capturas de proyectos con `alt` descriptivo ("Página de inicio del sitio de …"); decorativas `alt=""`/`aria-hidden` |
| Enlaces externos | Icono ↗ + texto oculto "(se abre en una pestaña nueva)"; `rel="noopener"` |
| Color no único 1.4.1 | Error, éxito, activo y seleccionado siempre con icono o texto además del color |
| Reflow 1.4.10 / texto 1.4.4 | Sin scroll horizontal a 320 px CSS; unidades `rem`; zoom 200 % sin pérdida |
| Plugins | GTranslate operable con teclado y con nombre accesible; Pojo Accessibility convive (no se duplica el enlace de salto) |

---

## 9. Piezas de la plantilla Stitch que se cambian y por qué

### 9.1 Menciones a agentes de IA (H-12)

| Pantalla | Texto | Cambio |
|---|---|---|
| P1 FAQ 3 | "flujos críticos de IA (RAG, automatización, **agentes**)" | Se retira la FAQ de Stitch; FAQ del copy v2.2 (9 preguntas), sin agentes |
| P2 Caso 03 | "auditoría completa para el **agente** aduanal" (y todo el caso ADUANA-AI) | Caso ficticio: se retira entero |

Búsqueda de verificación para QA: `agente`, `agentes`, `agentic`, `agéntico`, `multi-agente`, `multiagente`, `agent` (sin distinguir mayúsculas ni tildes) en plantillas, textos por defecto, `alt`, `aria-label`, metadatos y opciones de formulario = 0.

Lo que **se mantiene** por la decisión: IA como tecnología ("sistemas hechos con IA", "LLMs y RAG" en la cinta), "Auditoría de Producción" y "Solicitar Auditoría". Lo que se retira igualmente por ser contenido inventado: "Auditoría Asíncrona" (modalidad de reserva falsa) y "registro inmutable de auditoría" (texto de un caso inventado).

### 9.2 Datos ficticios

| Pantalla | Pieza | Cambio |
|---|---|---|
| P1 | Métricas de casos: -65 %, 0, CACHE HIT 98.4 %, QUERY OPTIMIZATION DIFF, 1,420 ms → 38 ms, 42 ms, 99.98 %, "latencia sub-40ms" | Retiradas. Fichas sin cifras (copy §1.7) |
| P1/P2 | Descripciones técnicas de Andamios Dominicanos y KOMFORK RD (worker CDC, túnel, PostgreSQL, Cloudflare Edge, ISR) | No verificadas: sustituidas por "Qué hice / Qué puedes verificar / Qué me enseñó" del copy |
| P2 | KPI: 14 sistemas, 99.96 % uptime, -58 % latencia, 0 downtime | Franja eliminada |
| P2 | Casos "Grupo Caribeño de Carga" (Caso 03) y "Red Clínica Metropol" (Caso 04) con sus métricas (-74 %, 99.2 %, 48 ms, +12,000) | Eliminados (no están en el portafolio) |
| P2 | Tabla "Registro de despliegues recientes" con fechas, versiones y entornos (incl. AI-PIPELINE) | Eliminada (Won't) |
| P2/P3 | "2 CUPOS ABIERTOS" | Eliminado (copy, marcador 13) |
| P2/P3 | "Tiempo de respuesta < 24 horas hábiles" | Sustituido por "El mismo día hábil, normalmente en menos de 2 horas" (copy) |
| P1/P2/P3 | Días fijos "Mar 1 Dic"…"Vie 4 Dic" y franjas horarias | Eliminados; agenda real por enlace |
| P1 FAQ 2 | "100% de continuidad operativa" | Retirada (el copy prohíbe "100 %") |
| P3 | Placeholder "Carlos Méndez · Logística RD", "carlos@empresa.com" | Placeholders neutros |
| P1/P2 | Estados "PROD", "CLUSTER", "DEPLOYMENT LOG", "PRODUCTION RELEASES", "Sync Latency", "DISCOVERY CALL" | Retirados o traducidos (contenido en español) |

### 9.3 Errata y contactos no verificados

| Pieza | Cambio |
|---|---|
| `hola@gebaort.dev` (P1 pie ×2, P2 bloque reserva y botón, P3 canal directo) | Errata "gebaort". Se sustituye por los dos correos actuales de /contratar/, desde el ajuste global de contacto |
| `github.com/gebaortdev`, `linkedin.com/in/gebaortdev`, `x.com/gebaortdev` | Solo se muestran redes que ya existan en el sitio actual; LinkedIn personal retirado (copy). Campo vacío = no se pinta |
| Carpeta de origen `gebaortdev_*` y `gebaortdev_design_system.md` | Errata en nombres de archivo; no se publica, pero el tema y sus tokens usan `geboart`/`gad` |

### 9.4 Confirmaciones falsas

| Pantalla | Pieza | Cambio |
|---|---|---|
| P1 sección #reserva | "Reserva técnica confirmada" tras enviar, sin envío real | Retirado; CTA a Contratar o agenda real |
| P1/P2 modal | "Llamada técnica confirmada", "Modificar horario", "Confirmar llamada técnica" | Modal de reserva eliminado; botones llevan al canal configurado (H-05) |
| P3 | "Reserva técnica confirmada. Enviamos la invitación de calendario a {correo}" + resumen de la reserva | Eliminado. El éxito solo existe si el formulario (H-16) se envía de verdad, con el texto del copy |

### 9.5 Diseño, marca y técnica

| Pieza Stitch | Problema | Cambio |
|---|---|---|
| Logo desde `lh3.googleusercontent.com` y recorte con `overflow` | Externo y deforma el área del logo | SVG recortado desde el `.ai`/`.pdf`, en la Biblioteca de medios (MASTER §9) |
| Hover `scale(1.02)` sobre el logo | El manual prohíbe alterar proporciones | Retirado |
| Gilroy incrustado en base64 + Plus Jakarta Sans, Instrument Serif y JetBrains Mono por Google Fonts | Peso, CDN externo, familias fuera del manual | Gilroy autoalojado si hay licencia; si no, Plus Jakarta Sans autoalojado; mono del sistema |
| 3 modos con colores no documentados y degradados del hero/pie en `#000000`, `#111C24`, `#F8FAFC` | No coinciden con el fondo de cada modo | Tokens formalizados (MASTER §2); degradados derivados de `bg` |
| Texto naranja sobre fondo claro (2,43:1) | Falla AA | `flush-orange-ink` #A84F00 (5,19:1) |
| Texto naranja sobre Blue Stone en modo medio (3,28:1) | Falla AA | `flush-orange-300` #FFB066 (4,72:1) |
| Selector de modo: opción activa Orient sobre contenedor Orient en modo medio | Estado invisible | `selected-bg` por modo, ✓ y radios nativos |
| Selector en inglés ("Dark", "Light") y botones de ~24 px | Idioma y destino táctil | "Oscuro/Medio/Claro", 44×44 |
| Ámbar, esmeralda, celeste y púrpura de Tailwind | Fuera del manual | Acento naranja por modo; estados con icono + texto |
| Cinta que solo se pausa con el ratón | Falla 2.2.2 | Botón de pausa + reduced motion |
| `FadeInUp` que oculta el contenido hasta que corre JS | Contenido invisible sin JS | Visible por defecto; animación solo como mejora |
| Modal sin `aria-labelledby` (P2), sin trampa de foco | Falla 4.1.2 / 2.4.3 | Patrón de diálogo completo |
| Inputs con `focus:outline-none` y solo cambio de borde | Foco poco visible | Anillo `focus` de 3 px |
| `h4` en columnas del pie | Salto de niveles | `h2` con estilo pequeño |
| Logo enlazado a `#about`; enlaces de P2 a `../fde-portfolio/GebaortdevLanding.html` | Enlaces rotos fuera del prototipo | URL de portada y de páginas WordPress |
| `<title>` "… // AI & Data Systems" | Lo gestiona Yoast | El tema no imprime título propio (H-08) |
| Eyebrow "FORWARD DEPLOYED ENGINEER // AI & DATA SYSTEMS", H1 y textos de Stitch | No son el copy aprobado | Copy v2.2 |
| Tailwind CDN, React y Babel en el navegador | Rendimiento, SEO (H-11) | HTML del servidor + CSS de tokens + JS mínimo |
| Pie "Forward Deployed Engineering — Sistemas de IA y datos en producción." y "© 2026 GeboArt.Dev® · Forward Deployed Engineer · Santo Domingo & Remoto" | Tagline fuera del copy | Eslogan del copy y firma "© {año} GeboArt.Dev · Santo Domingo y remoto" |

---

## 10. Decisiones visuales para el README

- **Marca del manual como fuente única.** Orient #006884, Blue Stone #005468 y Flush Orange #FF7B00 son los únicos colores de marca; los demás tonos son sombras y tintes de esos tres, con contraste AA medido en los tres modos.
- **Tres modos de color.** Oscuro, medio y claro con selector accesible de radios nativos; la preferencia se guarda y se aplica antes del primer pintado.
- **Acento naranja ajustado por modo.** El naranja del manual se usa tal cual en rellenos y en el modo oscuro; como texto se usa #FFB066 en el modo medio y #A84F00 en el claro para cumplir 4,5:1.
- **Tipografía Gilroy, una sola familia.** Gilroy autoalojada si hay licencia web, Plus Jakarta Sans como sustituto libre; se retiran la serif y la mono de Stitch.
- **Sin datos inventados.** Los proyectos muestran solo lo que se puede verificar y ningún formulario muestra una confirmación que no ocurrió.
- **Movimiento opcional.** La cinta y la red animada tienen pausa y se detienen con "reducir movimiento"; el contenido es visible sin JavaScript.

---

## 11. Necesidades de datos para el arquitecto

Sin endpoints ni contratos; solo qué información necesita cada pantalla y quién la edita.

| Ámbito | Datos |
|---|---|
| Global (un solo lugar) | Logo variante oscura y clara (medios), favicon; teléfono; WhatsApp (URL); correo 1 y correo 2; enlace de agenda (Google Calendar); redes (URL opcional por red); zona horaria; modalidad; plazo de respuesta; modo de color por defecto; textos de banda CTA global; eslogan |
| Menús | Ubicaciones: cabecera, pie navegación, pie servicios, legales |
| Portada | Por sección: eyebrow, títulos (con palabra de énfasis opcional), textos, CTA (texto + URL) y microcopy; terminal (línea + rótulo); tecnologías de la cinta (lista ordenable); síntomas (lista); dato Veracode (texto + URL); rasgos FDE (4); pilares (3: promesa, qué hago, comprobaciones con enlaces); paquetes (4: nombre, resultado, entregable, precio, CTA); secundarios (3: nombre, incluye, precio, mensaje de WhatsApp); pasos (5); escenarios (3, con rótulo); compromisos (6); "Es para ti / No es para ti" (listas); FAQ (pregunta/respuesta, ordenable); visibilidad por sección |
| Proyecto (tipo de contenido) | Nombre, tipo, qué hice, qué puedes verificar, qué me enseñó, URL del sitio, captura (imagen con alt), stack (opcional), orden, publicado/no; opcional y oculto por defecto: métricas confirmadas por el dueño y datos del inspector (resumen, cuello de botella, solución, nodos) |
| Proyectos | Encabezado, intro, lista de "otros proyectos", aviso de no respaldo |
| Contratar | Encabezado, intro, pasos "Qué pasa después" (3), avisos (emergencias, plazo, NDA); formulario: 16 campos del copy, textos de éxito y error, destinatario, URL de la política de privacidad |
| Páginas genéricas | Contenido de bloques; toggles de migas y CTA final por página |
| Blog | Entradas, categorías (con descripción), etiquetas, imagen destacada, extracto, autor; ajuste "Entradas por página"; CTA suave del single (texto, URL, activo/inactivo) |
| SEO | Títulos, descripciones, canonical, OG, JSON-LD y migas: Yoast (el tema no los genera) |

---

## 12. Trazabilidad

Comandos `search.py` ejecutados (ui-ux-pro-max), detalle en MASTER §12:
- `"B2B engineering consultant portfolio dark technical" --design-system -p "FDE portfolio"` → se adoptan reglas de accesibilidad (foco 3-4 px, enlace de salto, 44×44, reduced motion, pausa de carruseles); se descarta su paleta y su tipografía (manda el manual).
- `--domain ux "reduced motion marquee animation"` → reduced motion obligatorio y 1-2 animaciones por vista.
- `--domain ux "modal focus trap keyboard"` → foco visible en modales y foco no oculto bajo elementos fijos.
- `--domain ux "dark mode color scheme"` → contraste 4,5:1 y color no como única señal.
- `--domain color "teal orange dark"`, `--domain typography "geometric sans editorial serif"` → sin resultado aplicable; descartados.
- **Fallback sin coincidencia** (tras reintento): selector de modo, iconos, acordeón; se aplicaron los patrones WAI-ARIA estándar (radios nativos, `details/summary`, diálogo modal).

Fuentes leídas: spec, decisión 2026-11-30, copy v2.2, inventario del 2026-11-28, `gebaortdev_design_system.md`, las 3 pantallas HTML, el manual de marca (18 páginas), los PNG de logo (Horizontal 03/07/11/15, Original 06, Mínima 16) y el listado de la carpeta `Font/`. La consulta al grafo (`graph_query_related`) no está disponible en esta sesión; la memoria se consultó leyendo el índice [[Proyectos/GeboArtDev/GeboArtDev]] y las notas enlazadas.

---

## 13. Preguntas abiertas para el dueño

- **P-1 Licencia de Gilroy.** La carpeta `Font/` no incluye licencia. ¿Tienes licencia web de Gilroy? Sin ella, el tema usa Plus Jakarta Sans (libre).
- **P-2 Serif editorial.** El manual solo define Gilroy, así que se retira Instrument Serif (las palabras en cursiva serif de Stitch, como "producción real."). ¿La conservas como excepción aprobada o te vale la cursiva de Gilroy?
- **P-3 Color de error.** Para no salir del manual, los errores usan el naranja de cada modo con icono y texto. ¿Prefieres un rojo de error convencional como token funcional?
- **P-4 Área de respeto y tamaño mínimo del logo.** El manual no los define. Propuesta: espacio libre igual a 2 veces el diámetro del punto naranja; logotipo de 120 px de ancho como mínimo. ¿Lo apruebas?
- **P-5 Modo por defecto.** Propuesta: oscuro (como Stitch). ¿O medio, que es el más cercano a la portada del manual?
- **P-6 Correos y redes.** Confirmar los dos correos vigentes y qué redes existen hoy en el sitio.
- **P-7 Capturas de proyectos.** ¿Tienes capturas de los sitios del portafolio para las fichas, o se usa el marco neutro?
- **P-8 Formulario de 16 campos (H-16).** ¿Se publica en esta iteración o se queda la tarjeta de canales?

Diseño UX listo para el arquitecto.

[[Proyectos/GeboArtDev/GeboArtDev]]
