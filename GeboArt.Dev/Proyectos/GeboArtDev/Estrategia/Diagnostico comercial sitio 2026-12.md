---
tipo: estrategia
proyecto: GeboArtDev
estado: borrador-para-aprobacion-del-dueno
fecha: 2026-12-11
etapa_tete360: DESCUBRIR (diagnóstico) y DISEÑAR (estructura comercial)
autor: strategy-consultant
tags: [GeboArtDev, estrategia]
---

# Diagnóstico comercial del sitio nuevo (2026-12)

Índice: [[GeboArtDev]] · Base: [[Copy - sitio FDE v3 condensado]] · [[UX - rediseno visual tema FDE]] · [[Decision - rediseno visual tema 2026-12-08]] · [[Estrategia - reposicionamiento FDE]] · [[Implementacion - imagenes de proyectos]]

**Diagnóstico en una línea:** la portada no vende porque habla de un problema técnico (software hecho con IA) a un público que en buena parte viene a comprar otra cosa (sitio web, WordPress, mantenimiento), no tiene un precio en los paquetes principales, no tiene una ruta por tipo de visitante y mezcla la prueba real con ejemplos ilustrativos. El volumen de texto y la falta de movimiento son síntomas; la causa es que no hay una decisión clara por visitante. [Probable: lectura del copy v3, la UX y las capturas de `tools/theme/screenshots/`. No hay analítica ni grabaciones de sesión.]

## 0. Grounding y límites

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene HV-FE-001 (técnica: primitivas nativas antes que JS). No hay hipótesis comerciales fallidas que descarten ángulos. HV-FE-001 se aplica a la recomendación de animación (CSS nativo).
- [Seguro] `Perfil-Cliente.md` (2026-10-30): tráfico, CAC, ROAS, LTV, presupuesto, margen, capacidad y `plataformas_acordadas` **no disponibles**. Por eso este documento **no proyecta leads ni facturación**. Solo propone qué medir para tener línea base (§7).
- [Seguro] La estrategia aprobada el 2026-11-28 centra el sitio en FDE para software hecho con IA y deja SEO/SEM como secundarios. El encargo actual describe el negocio como "desarrollo web, WordPress e ingeniería FDE para pymes y agencias". **Esa diferencia es el hallazgo principal (§1.1) y necesita decisión del dueño (§8, P1).**
- Capturas revisadas: portada en escritorio (1440 × 7.470 px) y móvil (390 × 11.138 px), modo oscuro; Servicios en escritorio (1440 × 4.500 px).

## 1. Diagnóstico comercial

### 1.1 Propuesta de valor en 5 segundos

Prueba de los 5 segundos (qué es, para quién y qué hago ahora), sobre la captura del hero:

| Pregunta | Qué responde hoy el hero | Semáforo |
|---|---|---|
| ¿Qué vende? | "Convertir código generado con IA en plataforma estable". No dice sitio web, WordPress ni mantenimiento. WordPress solo aparece en la fila de tecnologías | Rojo [Seguro, copy 2.1] |
| ¿Para quién? | No nombra pymes, agencias ni empresas. Lo implica ("tu prototipo") | Rojo [Seguro] |
| ¿Qué hago ahora? | "Solicitar Auditoría": un compromiso alto y un término que asusta a una pyme que quiere una web | Amarillo [Probable] |
| ¿Por qué creerle? | Chip "Más de 10 años" y una terminal con "tests: passed", que es un ejemplo ilustrativo | Amarillo [Seguro] |

- El hero tiene unas 70 palabras visibles (eyebrow, H1 de 21 palabras, subtítulo, apoyo, microcopy y chip) [Seguro, copy 2.1]. Las guías B2B piden responder en 5 segundos qué problema se resuelve, qué es y para quién ([Genesys Growth](https://genesysgrowth.com/blog/designing-b2b-saas-homepages)), y NN/g recomienda un tagline descriptivo en el hero ([NN/g, Homepage design principles](https://nngroup.com/articles/homepage-design-principles/)).
- "Forward Deployed Engineer" es jerga de la industria de IA en EE. UU. Para una pyme de RD no es una categoría de compra. [Probable] Funciona como **diferenciador** en la segunda capa, no como **titular**.

### 1.2 Jerarquía de CTA

- [Seguro] Primario único "Solicitar Auditoría" (cabecera, hero, paquete 1, CTA final). Es correcto tener un primario, pero **es el más caro en compromiso** para los tres visitantes.
- [Seguro] WhatsApp aparece como botón solo en el CTA final (B10), a unos 6.500 px en escritorio. Los botones "Cotizar SEO/SEM/WEBSAFE" abren WhatsApp, pero se ven como botones grises.
- [Seguro] No hay "Agendar llamada" en la portada (sí en Contratar y Sobre mí, según el copy).
- [Probable] La portada tiene más de 25 salidas secundarias ("Ver más", "Ver alcance y límites", "Leer la guía", "Ver SLA", "Ver cómo trabajo" dos veces, "Ver todos los servicios" y otras). Cada acordeón y enlace compite con el CTA: así se explica el "los usuarios se pierden".
- Recomendación: **un primario de bajo compromiso** ("Agendar llamada de 20 min" o "Escríbeme por WhatsApp") y **un secundario de exploración** ("Ver paquetes y precios"), repetidos en el hero, después de los paquetes y al final. Las guías coinciden en repetir el mismo primario 2 o 3 veces ([Instapage](https://instapage.com/blog/b2b-landing-page-best-practices), [Salespanel](https://salespanel.io/blog/marketing/best-practices-for-landing-pages/)). La Auditoría pasa a ser **un paquete**, no la puerta de entrada.

### 1.3 Prueba: qué evidencia real hay

| Evidencia | Estado verificado | Uso recomendado |
|---|---|---|
| Sitios en línea con captura real (2026-12-08): Andamios Dominicanos, ConstruccionesFF, Gilc.do, OftalmologiaRD, Payportinc, Ivan De Leon Sax | 6, con captura de escritorio (Ivan De Leon Sax también móvil) [Seguro, Implementación - imágenes] | **Prueba principal**: tarjeta con captura, sector y enlace "Ver el sitio" |
| KOMFORK, Llanesarias, ContactAmerica | El dominio no resuelve [Seguro] | **Retirar** de la lista de chips. Un enlace muerto es antiprueba |
| PwnedDRSecurity, TeteCreativa.com | "Coming soon" o "Próximamente" [Seguro] | **Retirar**. PwnedDRSecurity es hoy una de las 3 tarjetas destacadas del copy v3 (2.8 A) |
| RogalConstruction | Portada rota en navegador limpio [Seguro] | Retirar hasta verificarla |
| CheckIn, Smart Logic Solutions, Kelor | Maquetas "Interfaz ilustrativa" con datos ficticios [Seguro] | Fuera de "Proyectos que puedo mostrar". Si son productos reales en desarrollo, van en un bloque propio, "En desarrollo", con el rótulo visible |
| Escenarios típicos (3) | Ejemplos ilustrativos, no clientes [Seguro] | Fuera de la portada; quedan en /como-trabajo/ |
| +10 años en TI; colaboraciones con agencias (Téte Creativa, Anlogic, Creative Empire Corp, We Media RD) | Declarados por el dueño [Seguro, Estrategia FDE] | Fila de confianza en el hero. Los nombres de agencias **solo con autorización escrita** (§5) |
| Precios publicados (SEO US$700, SEM US$600, WEBSAFE US$650) y SLA | Aprobados [Seguro] | Prueba de transparencia (§1.4) |
| El propio sitio (rendimiento y AA en 3 modos) | Pruebas internas en verde; no hay CWV de campo [Seguro, QA] | Prueba posible cuando haya datos de campo |

- Hallazgo: hoy la prueba real (6 sitios vivos) se diluye entre 11 chips (5 muertos o rotos), 3 maquetas y 3 escenarios ficticios. La recomendación de la práctica es poner la prueba donde hay más atención, no al final ([HubSpot, 100+ sitios](https://blog.hubspot.com/marketing/conversion-lessons-critiquing-100-websites), [Clutch](https://clutch.co/resources/social-proof-placement)). **Son fuentes de práctica, no estudios controlados.**
- La frase "Aún no muestro testimonios" llama la atención sobre lo que falta. [Probable] Mejor no mencionar la ausencia y dejar que los compromisos y los sitios hablen.

### 1.4 Objeciones por resolver en la página

| Objeción | ¿Se resuelve hoy? | Cómo resolverla |
|---|---|---|
| "¿Cuánto cuesta?" | Solo SEO, SEM y WEBSAFE. Los 4 paquetes principales dicen "A consultar" o "tras llamada" | Precio "desde" o casos de precio de ejemplo. NN/g observa en estudios con compradores B2B que se van a la competencia cuando no ven precio y recomienda dar precios de casos representativos si el precio es complejo ([NN/g, Show price](https://www.nngroup.com/articles/show-price/), [NN/g, Prices for common scenarios](https://www.nngroup.com/articles/show-prices-for-common-scenarios/)) |
| "¿Haces sitios web o WordPress?" | No, como oferta visible | Paquete propio (§3), si el dueño lo confirma (P1) |
| "¿Cuánto tarda?" | Solo "4 a 12 semanas" en Despliegue Embebido | Plazo de referencia por paquete (dato del dueño) |
| "Eres una sola persona: ¿y si no estás?" | Parcial (SLA y ausencias en acordeón) | Una línea visible: "Un responsable, con SLA por escrito y continuidad documentada" |
| "¿Quién eres?" | Sin rostro en la portada | Foto real y nombre del dueño en el hero o en la franja de confianza (P5) |
| "¿Cómo pago? ¿En USD o RD$?" | No | Línea en la FAQ (dato del dueño, P4) |
| "¿Me vas a hacer reescribir todo?" / NDA / remoto | Sí, en la FAQ | Mantener |

### 1.5 Recorrido por tipo de visitante (hoy)

| Visitante | Qué busca | Qué encuentra y dónde | Fuga probable |
|---|---|---|---|
| **Pyme** (sitio, WordPress, mantenimiento, SEO) | Precio, ejemplos de sitios, WhatsApp | Un mensaje sobre IA en el hero. WEBSAFE y SEO a unos 3.000 px (escritorio) o 4.500 px (móvil). "No es para ti si buscas la web más barata" | Alta: no se reconoce en el hero [Probable] |
| **Agencia** (marca blanca) | Que entiendas su modelo, NDA, capacidad | Una línea en "¿Es para ti?" (B8) y un enlace en el CTA final. **No hay "Agencias" en el menú** | Alta: la oferta existe (/para-agencias/), pero no se ve [Seguro, captura de cabecera] |
| **Empresa que busca FDE o IA a producción** | Método, seriedad y casos | Bien servida: definición, pilares, proceso, FAQ y la página FDE | Media: falta un caso real; todo es ilustrativo [Seguro] |

## 2. Estructura recomendada

### 2.1 Portada (de 14 secciones a 8; de unas 1.080 a 550 palabras visibles como máximo)

Topes de palabras: criterio editorial propio [Probable], heredado de la regla de la copy v3 (titular de 8 palabras o menos). Se validan con mapas de calor y scroll (§7).

| # | Sección | Contenido | Máx. palabras visibles |
|---|---|---|---|
| 1 | **Hero** (arriba del pliegue en 1440×900 y 390×844) | H1 concreto de 10 palabras o menos (qué haces y para quién) · subtítulo de 20 palabras o menos con los 3 públicos · primario "Agendar llamada" o WhatsApp · secundario "Ver paquetes y precios" · fila de confianza (+10 años · N sitios en línea · Santo Domingo y remoto) · **visual real**: mosaico o pila animada de capturas de los sitios vivos, no la terminal | 45 |
| 2 | **"¿Qué necesitas?"** (enrutador por visitante, justo bajo el pliegue) | 3 tarjetas grandes con icono: *Tengo una pyme* → sitio, mantenimiento y SEO · *Soy agencia* → marca blanca · *Mi software o IA debe llegar a producción* → FDE. Cada una lleva a su página o ancla | 45 |
| 3 | **Paquetes con precio visible** | 4 o 5 tarjetas: nombre, para quién en 1 línea, precio "desde" o "fijo", plazo y botón. Destacar uno por público | 120 |
| 4 | **Proyectos reales** | 6 tarjetas con captura real, sector, 1 línea de lo que hice y "Ver el sitio". Línea obligatoria "No implica respaldo…" | 90 |
| 5 | **Cómo trabajo en 3 pasos** | 1. Llamada de 20 min · 2. Propuesta por escrito con precio fijo · 3. Entrega y, si quieres, operación con SLA | 40 |
| 6 | **Lo que puedes exigirme** (garantías reales) | 4 compromisos: alcance y precio por escrito · NDA · el informe es tuyo · SLA con teléfono de emergencias | 50 |
| 7 | **Preguntas frecuentes** (5, cerradas) | Precio · plazos · WordPress o stack · emergencias · formas de pago | 40 cerradas |
| 8 | **CTA final** | Titular, agenda, WhatsApp y teléfono; microcopy "Respuesta el mismo día hábil" | 35 |

Se van de la portada (pasan a páginas internas, sin perder texto aprobado): definición de FDE y comparativa (→ /forward-deployed-engineer/) · tres pilares (→ FDE o Servicios) · cifra Veracode y su aviso (→ FDE) · escenarios ilustrativos (→ /como-trabajo/) · "¿Es para ti?" (→ cada página de público) · chips "Hecho con Cursor, Lovable…" (→ FDE) · aviso largo de emergencias (en la portada basta con el teléfono en la sección 6).

Menú: Servicios · Proyectos · **Agencias** · Cómo trabajo · Sobre mí · botón primario. El selector de 3 modos de color ocupa en la cabecera el espacio de un CTA. [Especulando] Conviene moverlo al pie o a un icono. Decisión de UX.

### 2.2 Servicios

| # | Sección | Contenido | Máx. palabras |
|---|---|---|---|
| 1 | Cabecera | H1 + 1 línea + 3 chips de filtro por público (Pyme · Agencia · Producción e IA) que saltan a su grupo | 30 |
| 2 | Tabla comparativa | Filas por paquete: para quién · resultado · plazo · precio · botón. Se escanea en 10 segundos | 120 |
| 3 | Fichas por paquete | Las 5 filas actuales (para quién, resultado, incluye, entregable, precio) + **plazo** + botón. Detalle en "Ver más" | 60 por ficha |
| 4 | SLA | Tabla visible (como hoy) + teléfono | 60 |
| 5 | FAQ de compra | Pago, plazos, qué necesito darte, qué pasa si no sigo | 40 cerradas |
| 6 | CTA | Agenda + WhatsApp | 25 |

El índice lateral fijo y las fichas actuales funcionan [Seguro, captura]. El cambio es comercial: **precio y plazo en cada ficha, y la tabla comparativa arriba**.

### 2.3 Movimiento ("cero animaciones")

- [Seguro, UX §3.3] El diseño especifica movimiento: entrada de bandas, terminal en secuencia, barras D1 y la línea del proceso con `animation-timeline`. Si el dueño ve "cero", hay dos opciones: no se implementó o queda por debajo del umbral de percepción (un fundido de 16 px). [Especulando] Lo verifica `frontend-dev`.
- Movimiento con propósito comercial, no decorativo (NN/g: la animación sirve sobre todo como feedback y para dirigir la atención, [NN/g, Animation purpose](https://www.nngroup.com/articles/animation-purpose-ux/)):
  1. Hero: las capturas reales de los sitios se desplazan o apilan (es la prueba en movimiento).
  2. Enrutador y tarjetas de paquete: elevación y realce del borde al pasar el puntero, y un CTA visible al enfocar.
  3. Proceso de 3 pasos: la línea se dibuja con el scroll.
  4. Precios: entrada escalonada de las tarjetas.
- Técnica: CSS nativo (HV-FE-001). Las animaciones guiadas por scroll son Baseline desde Firefox 159, el 27-10-2026 ([web.dev](https://web.dev/blog/web-platform-10-2026?hl=en), [InfoQ](https://infoq.com/news/2026/12/firefox-159-scroll-animations)). Todo va dentro de `prefers-reduced-motion: no-preference` y nada dura más de 5 segundos sin pausa ([web.dev, Motion](https://web.dev/learn/accessibility/motion?hl=en), [Primer](https://primer.style/accessibility/design-guidance/motion-and-animation)). **Sin contadores animados**: no hay métricas publicables.

## 3. Elementos comerciales: qué falta y qué sobra

**Faltan**
1. **Precio visible en los paquetes principales** ("desde US$X" o 2 o 3 casos de ejemplo con precio). Las cifras las define el dueño (P2). Hoy solo hay precio en los servicios secundarios, al revés de lo que conviene.
2. **Paquete de sitio web o WordPress**, si el dueño lo vende (P1). Hoy el sitio dice que no es para "la web más barata", pero no ofrece la web a precio justo.
3. **Enrutador por visitante** (sección 2) y **"Agencias" en el menú**.
4. **Llamada a agenda** en el hero y en el CTA final (con la herramienta que el dueño ya usa en Contratar; P3).
5. **WhatsApp visible**: botón en el hero o un botón flotante en móvil, y "Cotizar" como botón claro. El 61 % de compra por WhatsApp en RD lo da un proveedor sin metodología ([Aurora Inbox](https://www.aurorainbox.com/en/2026/03/04/estadisticas-ecommerce-whatsapp-latam/)) [Especulando como dato], pero WhatsApp ya es un canal del dueño [Seguro].
6. **Proceso de 3 pasos** orientado a la compra (llamada → propuesta con precio fijo → entrega), no los 5 pasos técnicos.
7. **Plazos de referencia** por paquete (P2).
8. **Rostro**: foto real del dueño (P5). Es una oferta de una sola persona.
9. **Formulario corto** (nombre, WhatsApp o correo, qué necesitas). Hoy no hay formulario por la decisión 6 [Seguro]. Se recomienda reabrirlo (P6).
10. **Garantías reales y sostenibles**: precio fijo por escrito, alcance cerrado, el informe es tuyo, NDA y SLA. **Ninguna garantía de devolución** sin decisión expresa del dueño (P7). No encontré evidencia medida de que una garantía suba la conversión en servicios ([búsqueda sin resultados concluyentes; Shopify sobre servicios productizados](https://www.shopify.com/blog/productized-service)).

**Sobran (en la portada)**
- Terminal "tests: passed · security: 0 critical" (decorativa, ilustrativa y sin sentido para una pyme).
- Cifra Veracode del 45 % con su aviso (miedo prestado y largo de matizar).
- Escenarios ilustrativos y maquetas dentro de "Proyectos".
- Chips de 11 sitios (5 muertos o rotos).
- Definición de FDE, comparativa y pilares (bien hechos, pero son segunda capa).
- Aviso de emergencias completo (3 líneas): basta el teléfono.
- "Aún no muestro testimonios".
- Más de 25 acordeones y enlaces secundarios: máximo 1 "Ver más" por sección.

## 4. Sobre la estrategia aprobada (consistencia)

Esta recomendación **no retira la posición FDE**: la mueve de titular a diferenciador. "Quien diagnostica es quien ejecuta, y me quedo hasta que funciona" sirve igual para una web de pyme, para una agencia y para un piloto de IA. Pero amplía el público del hero a pymes que compran web y mantenimiento, y **eso enmienda el punto "SEO/SEM pasan a secundarios" de la decisión del 2026-11-28**. Lo tiene que aprobar el dueño (P1).

## 5. Riesgos (bloqueantes de integridad)

1. **Nada de métricas, testimonios ni clientes inventados.** Sin contadores, sin "+50 proyectos" y sin logos sin autorización. Las únicas cifras permitidas son las ya aprobadas (precios, SLA, +10 años, 4 a 12 semanas) y el número de sitios en línea **recontado el día de publicar**.
2. **Antiprueba por enlaces muertos:** antes de publicar, verificar cada URL del portafolio (5 de los 11 fallaron el 2026-12-08). Recomiendo una revisión mensual.
3. **Maquetas confundidas con clientes:** las interfaces ilustrativas nunca van en "Proyectos que puedo mostrar" y siempre llevan su rótulo visible.
4. **Nombres de agencias o clientes:** solo con autorización escrita. Mencionarlos sugiere respaldo.
5. **Sin menciones a agentes de IA** en ningún texto (restricción del 2026-11-30, vigente).
6. **Precio "desde" que no se respeta:** publicar solo pisos que el dueño pueda sostener. El primer precio visto ancla la expectativa ([NN/g, Show price](https://www.nngroup.com/articles/show-price/)).
7. **Dependencia de WhatsApp:** Meta suspendió cuentas Business en la región en 2025 al aplicar sus políticas de forma automática ([Infobip](https://www.infobip.com/es/tendencias-de-mensajeria/analisis-regional)). Siempre ofrecer un canal alternativo (teléfono, agenda y correo).
8. **Garantías con alcance legal:** cualquier garantía nueva pasa por la revisión legal que sigue pendiente (copy v3 §7.7).
9. **Fuentes de práctica:** casi toda la evidencia de conversión citada viene de blogs de proveedores. Es direccional y se valida con datos propios.

## 6. Anti-patrones revisados

- Sin proyecciones de facturación ni leads (no hay tráfico, CVR ni ticket) → cumple.
- Canales: solo los que ya usa el dueño (sitio, WhatsApp, teléfono, correo y agenda); no se añaden canales pagados → cumple. `plataformas_acordadas` sigue sin definir.
- Sin datos financieros inventados: precios nuevos, plazos y pago van a Preguntas Abiertas → cumple.

## 7. Medición mínima (para la fase MEDIR)

[Seguro] Hay una etiqueta de Google (GT-5TGH7BZ); no se verificó la recepción de eventos. Eventos propuestos: clic en el CTA primario, `wa.me`, `tel:`, agenda, enrutador (qué tarjeta) y envío del formulario. Profundidad de scroll y mapas de calor durante 30 días antes y después. Primera prueba A/B: el hero actual frente al hero concreto con enrutador. [Especulando] Sin umbrales previos hasta tener la línea base.

## 8. Preguntas abiertas (decisiones del dueño)

- **P1.** ¿Vendes hoy sitios web, WordPress y mantenimiento como oferta principal para pymes? Si la respuesta es sí, se enmienda la decisión del 2026-11-28 y el hero se amplía.
- **P2.** Precio "desde" y plazo de referencia de: Auditoría, Blindaje, sitio web o WordPress (si aplica), y la mensualidad mínima de Operación Responsable.
- **P3.** ¿Qué herramienta de agenda usas (URL)?
- **P4.** ¿Monedas y formas de pago aceptadas?
- **P5.** ¿Autorizas una foto real tuya en la portada?
- **P6.** ¿Reabrimos un formulario corto (revierte la decisión 6)?
- **P7.** ¿Hay alguna garantía que quieras ofrecer por escrito (por ejemplo, revisión sin costo si algo entregado falla en X días)?
- **P8.** ¿Qué agencias o clientes autorizan por escrito que se los mencione?
- **P9.** ¿Las maquetas CheckIn, SLS y Kelor son productos reales tuyos en desarrollo, o solo ejemplos?

Siguiente paso sugerido: con P1, P2 y P5 respondidas, `copywriter` reescribe el hero, el enrutador y los paquetes; `ux-designer` ajusta las 8 secciones y el movimiento; `frontend-dev` verifica por qué no se perciben las animaciones especificadas.

[[GeboArtDev]]
