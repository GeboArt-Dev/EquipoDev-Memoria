---
tipo: spec
proyecto: GeboArtDev
estado: borrador-para-aprobacion
fecha: 2026-11-30
autor: product-owner
tags: [GeboArtDev, spec]
---

# Spec: tema WordPress FDE a partir de la plantilla Stitch

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · Insumos: [[Copy - sitio FDE]] (v2.2) · [[Decision - aprobacion estrategia FDE 2026-11-28]] · [[Decision - aprobacion copy y diseno FDE 2026-11-28]] · [[Contexto - 2026-11-28 - inventario sitio para reposicionamiento FDE]] · [[Implementacion - borradores FDE]] · [[ADR 001 - implementacion reposicionamiento FDE]]

Origen: petición del dueño del 2026-11-30: *"He decidido cambiar el enfoque. He creado con stitch una plantilla personalizada [...] se necesita convertirla en un template de wordpress, sin menciones a ningun agente de ia, auditoria de GeboArt.Dev. Ahorrate las informaciones extras, enfocate en el desarrollo y productividad del template mejorando lo que haga falta. Debe estas 100% adaptable al manual de marca."*

Carpeta de origen: `D:\GeboArt.Dev\GeboArtDev.com\wp-content\themes\stitch_forward_deployed_engineer_portfolio\`

## 0. Diagnóstico

Lo que entregó Stitch son 3 maquetas HTML estáticas, no un tema: los textos, datos y enlaces están escritos a mano en el marcado, el contenido se dibuja en el navegador y los formularios muestran una confirmación falsa. Sin conversión, nada se podría editar desde wp-admin, el blog no tendría plantillas y el SEO no vería el contenido. [Seguro]

- [Seguro] **Cambia una decisión.** Este cambio sustituye el punto 2 de [[Decision - aprobacion copy y diseno FDE 2026-11-28]] ("se mantiene el diseño actual del Kit de Elementor"). El orquestador debe dejar registrada la nueva decisión al aprobarse esta spec.
- [Seguro] **No hay otro manual de marca.** No se encontró ningún "Manual de Marca GeboArt.Dev®" ni en el vault ni en el tema. La única fuente de marca disponible es `gebaortdev_design_system.md` ("GeboArt.Dev Editorial Dark"), que dice basarse en ese manual. Ver P2.
- [Seguro] **Las maquetas no respetan su propio design system.** El HTML trae un selector de 3 modos (Dark, Medio, Light) y unos 20 colores que no están en `gebaortdev_design_system.md`: #031217, #003B4A, #0C3340, #07242E, #F3F8FA, #E5F0F4, #2B5968, #FF9433, #091218, #111C24, #F8FAFC, #38BDF8, #00A3CC, #047857, #B45309, y los acentos sky-400 y purple-400. Además incrusta la fuente **Gilroy** completa en el propio HTML, mientras que el design system la sustituye por Plus Jakarta Sans. Ver P2 y P3.
- [Seguro] **El design system remite a archivos que no existen.** Cita `components/accordion.html`, `button.html`, `card.html` y `typography.html`, y ninguno está en la carpeta. También describe "ambient video loops", y no hay ningún video.
- [Seguro] **Las maquetas contradicen decisiones vigentes.** Traen métricas y clientes no verificados, cupos ficticios, fechas de agenda fijas y un correo con errata. Detalle en la sección 2.

## 1. Objetivo

Convertir la plantilla Stitch en el tema propio de geboartdev.com: fiel al diseño, con todos los tokens de marca centralizados y sacados del manual o design system, y con el contenido editable desde wp-admin sin tocar código. El tema debe renderizar bien el blog de 2.712 entradas automáticas y no puede romper el sitio en vivo.

Beneficiarios: el dueño (edita sin depender de desarrollo), los visitantes B2B (sitio rápido, accesible y coherente con la marca) y el tráfico orgánico del blog (no se pierde).

## 2. Inventario de la plantilla Stitch

### 2.1 Archivos

| Archivo | Contenido |
|---|---|
| `gebaortdev_design_system.md` | Tokens: 21 colores, 15 estilos tipográficos (Plus Jakarta Sans, Instrument Serif, JetBrains Mono), 8 espaciados, 5 radios y 3 movimientos. Voz y tono. |
| `gebaortdev_forward_deployed_engineer/code.html` | Pantalla 1: landing (unos 328 KB) |
| `gebaortdev_casos_de_estudio_log_de_despliegues/code.html` | Pantalla 2: casos de estudio y bitácora (unos 292 KB) |
| `geboart.dev_contacto_reserva/code.html` | Pantalla 3: contacto y reserva (unos 272 KB) |
| `geboart_dev_logo_02_7e9da9.png/screen.png` | Logo oficial: isotipo "G/" con punto naranja, caja de código y wordmark "GeboArt.Dev®", en blanco sobre degradado Orient |

[Seguro] Las 3 pantallas cargan el logo desde URLs externas de Google (variante clara y oscura) y apuntan a `uploads/geboart-dev-logo-11` y `-15`, que no están en el repositorio.

### 2.2 Pantallas, secciones y mapeo a WordPress

| Pantalla Stitch | Secciones | Destino en WordPress |
|---|---|---|
| **P1 Landing** | Cabecera fija (logo, menú Enfoque/Casos/Stack/FAQ, selector de modo, CTA "Agendar llamada", menú móvil) · Hero (eyebrow, H1, subtítulo, 2 CTA, red animada de fondo, cinta de tecnologías) · Caso 01 y Caso 02 con panel de métricas y modal "inspector de arquitectura" · Metodología en 3 pasos · FAQ en acordeón (4) · Contacto y reserva · CTA final · Pie de 4 columnas (marca, Navegación, Servicios, Conectar) · Modal de reserva | **Portada** (página 168, `inicio`, portada estática) |
| **P2 Casos y log** | Encabezado con 4 KPI · Filtros por categoría y búsqueda · Rejilla de casos (4) con modal inspector · Tabla "Registro de despliegues" con filtro por entorno · Bloque de reserva · Pie compacto | **Proyectos** (página 2063, `/portafolio/`) [Probable: el copy enlaza "Ver todos los proyectos" a /portafolio/] |
| **P3 Contacto y reserva** | Encabezado · Tarjeta "Canal directo" · Agenda de la sesión en 3 pasos · Formulario (tipo de proyecto, modalidad, día, hora, nombre, correo, contexto) con confirmación simulada · Pie compacto | **Contratar** (página 254, `/contratar/`) |
| Sin pantalla | Servicios (560), Sobre mí (420), páginas nuevas del copy (/forward-deployed-engineer/, /como-trabajo/, /para-agencias/) y legales (801, 820, 1129) | **Plantilla genérica de página** con los componentes y tokens del design system |
| Sin pantalla | Blog (5730): listado, entrada individual, categoría, etiqueta, autor, fecha, resultados de búsqueda y 404 | **Plantillas de blog** diseñadas con los tokens (historia H-07) |

### 2.3 Menciones a retirar o revisar (IA, agentes, auditoría)

| Pantalla | Texto literal | Tipo |
|---|---|---|
| P1 | `<title>` "Forward Deployed Engineer // AI & Data Systems" y eyebrow "FORWARD DEPLOYED ENGINEER // AI & DATA SYSTEMS" | IA |
| P1 | H1 "Llevo sistemas complejos de IA y datos a producción real." | IA |
| P1 | "conectar modelos de IA, APIs y datos heredados" | IA |
| P1 | Cinta de tecnologías: "LLMs & RAG" | IA |
| P1 | FAQ 3: "flujos críticos de IA (RAG, automatización, **agentes**)" | **Agentes de IA** |
| P1, P2, P3 | Opción de enfoque "Arquitectura IA & RAG" (formularios y modales) | IA |
| P1 | Pie: "Arquitectura IA & RAG" y "Sistemas de IA y datos en producción" | IA |
| P1, P3 | "trazar el despliegue de IA a producción", "despliegue de IA" | IA |
| P2 | "pipelines de IA" · Caso 03 "IA & RAG", "ADUANA-AI // RAG-PIPELINE", "Motor RAG", "LLMs & RAG" · Filtro "IA & RAG" · Entorno "AI-PIPELINE" · Bitácora "aduana-rag-classifier" | IA |
| P2 | Caso 03: "auditoría completa para el **agente** aduanal" | Agente (humano) y auditoría |
| P3 | "pipelines de IA y RAG" | IA |
| P3 | Modalidad "**Auditoría** Asíncrona" | **Auditoría** |
| P1, P2 | "registro inmutable de **auditoría**", "**auditoría** inmutable por cotización" | Auditoría (término técnico) |

### 2.4 Contenido de Stitch que choca con decisiones vigentes

| Hallazgo | Decisión que incumple | Tratamiento en esta spec |
|---|---|---|
| Métricas de Andamios Dominicanos y KOMFORK RD (-65 %, 42 ms, +3.2x, 99.98 %, 1,420 ms → 38 ms) | Integridad: no se fabrican métricas (decisión 2026-11-28, punto 4) | Se publican solo cifras que el dueño cargue y confirme. Por defecto, sin cifras |
| Clientes "Grupo Caribeño de Carga" y "Red Clínica Metropol" | No figuran en el portafolio real del inventario | No se publican salvo confirmación del dueño |
| KPI "14 sistemas en producción", "99.96 %", "-58 %", "0 downtime" y bitácora con fechas y versiones | No se fabrican métricas | La sección solo se muestra si tiene entradas cargadas por el dueño |
| "2 cupos de sprint abiertos" | Copy v2.2: los cupos se eliminaron (marcador 13) | Se retira o queda como campo editable vacío por defecto |
| Días y horas fijos ("Mar 1 Dic" a "Vie 4 Dic") y "Reserva técnica confirmada. Enviamos la invitación…" | Ninguna confirmación puede ser falsa | El CTA de reserva lleva al canal real configurado (H-05) |
| Correo `hola@gebaort.dev` (errata de "geboart") y perfiles `github.com/gebaortdev`, `linkedin.com/in/gebaortdev`, `x.com/gebaortdev` | Copy v2.2: se conservan los dos correos actuales; LinkedIn personal retirado | Correo y redes editables; un perfil vacío no se muestra |
| Firma "© 2026 GeboArt.Dev®" | Marca pública solo "GeboArt.Dev" | Se mantiene, sin nombres propios |

## 3. Historias de usuario y criterios de aceptación

### H-01 Fidelidad al diseño. **Must**
Como dueño, quiero que el sitio se vea como la plantilla Stitch aprobada, para que el cambio de enfoque se perciba en todo el sitio.

- **Dado** cada una de las 3 pantallas Stitch, **cuando** se compara su captura con la del tema a 1440, 768 y 360 px de ancho, **entonces** se mantienen el orden de las secciones, la jerarquía de títulos, la rejilla (contenedor de 1280 px, márgenes de 24 px, separación de 64 px) y los radios (6/12/16/24/9999 px), y las diferencias quedan listadas y aprobadas por el dueño.
- **Dado** el texto de las secciones, **cuando** se renderiza, **entonces** procede del copy aprobado (o de lo que resuelva P1) y no de los textos de ejemplo de Stitch de la sección 2.4.
- **Dado** el modal "inspector de arquitectura" y los acordeones, **cuando** se usan, **entonces** se comportan como en Stitch: abren, cierran con Escape o con el botón y conservan el contenido de cada caso.

### H-02 Tokens de marca centralizados, 100 % del manual. **Must**
Como dueño, quiero que todos los colores, tipografías, espaciados, radios y movimientos salgan de un único juego de tokens tomado del manual o design system, para que cualquier cambio de marca se haga en un solo sitio.

- **Dado** el tema, **cuando** se buscan colores, familias tipográficas o tamaños escritos a mano fuera del juego central de tokens, **entonces** el resultado es 0.
- **Dado** el juego de tokens, **cuando** se compara con `gebaortdev_design_system.md` (o con el manual, según P2), **entonces** coinciden 100 % en nombre y valor: 21 colores, 15 estilos tipográficos, 8 espaciados, 5 radios y 3 movimientos. Cualquier token extra solo existe si el dueño lo aprueba (P3).
- **Dado** que el dueño cambia un token de color (por ejemplo, `flush-orange`), **cuando** guarda, **entonces** el cambio se ve en todas las plantillas (portada, páginas, blog) sin editar archivos.
- **Dado** el logo, **cuando** se carga, **entonces** sale de la biblioteca de medios de WordPress, con una variante para fondo oscuro y otra para fondo claro, y no de URLs externas.

### H-03 Contenido editable desde wp-admin. **Must**
Como dueño-editor, quiero cambiar textos, botones, enlaces, casos, FAQ, datos de contacto y precios desde wp-admin, para no depender de un desarrollador.

- **Dado** cualquier texto visible de la portada, Proyectos y Contratar (eyebrows, títulos, párrafos, etiquetas de botón y sus URL, FAQ, pasos de metodología, tecnologías de la cinta, columnas del pie), **cuando** el dueño lo edita en wp-admin y guarda, **entonces** el cambio aparece en el sitio público sin tocar archivos.
- **Dado** un caso de estudio, **cuando** el dueño lo crea, edita, reordena o despublica (cliente, categoría, título, resumen, cuello de botella, solución, stack, nodos y métricas opcionales), **entonces** se refleja en la portada y en /portafolio/. Un caso sin métricas no muestra el bloque de métricas.
- **Dado** que una sección (bitácora, KPI, cinta de tecnologías, disponibilidad) no tiene contenido, **cuando** se renderiza la página, **entonces** la sección no aparece y no deja huecos.
- **Dado** el correo, el teléfono, el WhatsApp, el enlace de agenda y las redes, **cuando** se editan en un único lugar, **entonces** se actualizan en todas las apariciones.
- **Dado** un usuario con rol Editor, **cuando** edita contenido, **entonces** no necesita conocer HTML ni CSS: 0 campos exigen marcado.

### H-04 Menús. **Must**
Como dueño, quiero gestionar los menús de cabecera, pie y redes desde Apariencia > Menús, para cambiar la navegación sin tocar código.

- **Dado** el tema activo, **cuando** el dueño abre la gestión de menús, **entonces** hay como mínimo 3 ubicaciones: cabecera, pie (navegación y servicios) y legales.
- **Dado** los menús existentes Main (id 5) y Footer (id 6), **cuando** se activa el tema, **entonces** quedan asignados a sus ubicaciones y conservan sus elementos, incluido `[gtranslate]`.
- **Dado** un enlace de ancla (`/#faq`) desde una página interior, **cuando** se pulsa, **entonces** lleva a la sección correcta de la portada.
- **Dado** un móvil de 360 px, **cuando** se abre el menú, **entonces** todos los elementos y el CTA se pueden usar con el teclado y con un lector de pantalla (`aria-expanded` correcto).

### H-05 Reserva y contacto reales. **Must**
Como visitante, quiero que "Agendar llamada" me lleve a un canal real, para no creer que reservé algo que no existe.

- **Dado** cualquier CTA de reserva, **cuando** se pulsa, **entonces** abre el canal configurado en wp-admin (por defecto, el enlace actual de Google Calendar) y nunca muestra una confirmación que no ocurrió.
- **Dado** /contratar/, **cuando** se carga, **entonces** muestra teléfono, WhatsApp y los correos vigentes, y el aviso "Emergencias en fin de semana: llámame directamente al +1 (849) 201-9391" con un enlace `tel:` que funciona.
- **Dado** que se publique un formulario (Could), **cuando** se envía, **entonces** llega al correo del dueño, valida el correo y los campos obligatorios en el servidor, y muestra los mensajes de éxito y error del copy v2.2.

### H-06 Servicios y precios vigentes. **Must**
Como visitante, quiero ver los servicios secundarios con su precio correcto, para cotizar sin confusión.

- **Dado** la página Servicios, **cuando** se renderiza, **entonces** muestra SEO US$700/mes, SEM US$600/mes (incluye US$150 de pauta) y WEBSAFE US$650/mes, y los mensajes de WhatsApp precargados llevan esos mismos importes (0 discrepancias).
- **Dado** WEBSAFE, **cuando** se muestra, **entonces** incluye el aviso de emergencias en fin de semana por llamada, como en el copy v2.2.

### H-07 Blog completo. **Must**
Como lector que llega desde un buscador, quiero que las entradas, archivos y búsquedas del blog se vean bien, para leer sin errores.

- **Dado** las 2.712 entradas, **cuando** se solicitan una muestra de 50 al azar más las 10 más visitadas según Site Kit, **entonces** el 100 % responde 200, con título, fecha, categoría, imagen destacada (si existe), contenido y navegación anterior/siguiente.
- **Dado** /blog/ y los archivos de las 8 categorías (Trucos, InfoTech, CryptoTech, Ciberseguridad, Herramientas, AI, Productividad, Marketing), **cuando** se recorren, **entonces** la paginación llega hasta la última página sin errores 404 ni duplicados, y respeta el ajuste "Entradas por página".
- **Dado** una búsqueda con resultados y otra sin resultados, **cuando** se ejecutan, **entonces** las dos tienen plantilla propia con los tokens, y la segunda muestra un mensaje y el buscador.
- **Dado** una URL inexistente, **cuando** se solicita, **entonces** responde 404 con plantilla propia y enlaces a la portada y al blog.
- **Dado** que WP Automatic publica una entrada nueva, **cuando** se publica, **entonces** se ve correctamente sin intervención manual.
- **Dado** las URL actuales de entradas, categorías y páginas, **cuando** se activa el tema, **entonces** el 100 % conserva su URL (0 cambios de enlaces permanentes).
- **Dado** el contenido de las entradas (tablas, listas, citas, código, incrustados, imágenes alineadas), **cuando** se renderiza, **entonces** no desborda horizontalmente a 360 px.

### H-08 Compatibilidad con Yoast, GTranslate, Chatway y demás plugins activos. **Must**
Como dueño, quiero que los plugins activos sigan funcionando con el tema nuevo, para no perder SEO, traducción, chat ni medición.

- **Dado** Yoast SEO, **cuando** se revisa el HTML de la portada, de una página, de una entrada y de una categoría, **entonces** hay exactamente 1 `<title>`, 1 meta description, 1 canonical, las etiquetas Open Graph y el JSON-LD de Yoast, con 0 duplicados generados por el tema. Las migas de Yoast se pueden mostrar en las entradas.
- **Dado** GTranslate, **cuando** se cambia de idioma desde el menú, **entonces** el selector se ve, se puede usar con el teclado y traduce los textos del tema.
- **Dado** Chatway, **cuando** se carga cualquier página, **entonces** el widget aparece, no tapa el CTA principal del primer viewport a 360 px y no queda oculto tras la cabecera fija ni tras los modales.
- **Dado** Jetpack, Site Kit, Akismet, Pojo Accessibility, la caché atec y el script de Marker.io que hoy está en `header.php` de Hello Elementor, **cuando** se activa el tema, **entonces** siguen inyectando sus scripts y su medición, sin errores en la consola atribuibles al tema.

### H-09 Accesibilidad WCAG 2.1 AA. **Must**
Como visitante con discapacidad, quiero navegar el sitio con teclado y lector de pantalla, para acceder al mismo contenido.

- **Dado** cada plantilla, **cuando** se pasa una herramienta automática de accesibilidad, **entonces** hay 0 errores AA, y la revisión manual con teclado y lector de pantalla no encuentra bloqueos.
- **Dado** cada combinación de texto y fondo de cada modo de color, **cuando** se mide, **entonces** el texto normal alcanza al menos 4,5:1 y el texto grande y los componentes de interfaz al menos 3:1. [Seguro] En Stitch, el texto naranja #FF7B00 sobre el fondo claro #F3F8FA (modo Light) no llega a 4,5:1 y hay que corregirlo.
- **Dado** los modales, **cuando** se abren, **entonces** atrapan el foco, cierran con Escape, devuelven el foco al botón que los abrió y tienen un nombre accesible. [Seguro] En P2 el modal no tiene `aria-labelledby`.
- **Dado** la cinta de tecnologías en movimiento continuo y la red animada, **cuando** el usuario tiene activado "reducir movimiento" o pulsa el control de pausa, **entonces** el movimiento se detiene (criterio 2.2.2). En Stitch solo se pausa con el ratón.
- **Dado** el contenido que aparece al hacer scroll, **cuando** falla el script o no hay JavaScript, **entonces** todo el texto sigue visible.
- **Dado** cada página, **cuando** se inspecciona, **entonces** tiene 1 solo H1, no salta niveles de título, tiene un enlace "Saltar al contenido", el atributo `lang="es"` y un foco visible en todos los controles.
- **Dado** los botones de selección (tipo, día, hora), **cuando** se usan con lector de pantalla, **entonces** anuncian su estado de seleccionado.

### H-10 Responsive. **Must**
Como visitante móvil, quiero que todo se lea y se use en mi teléfono, para no tener que hacer zoom.

- **Dado** los anchos de 360, 390, 768, 1024, 1280 y 1440 px, **cuando** se carga cada plantilla, **entonces** no hay scroll horizontal y no hay texto cortado ni superpuesto.
- **Dado** los títulos de más de 32 px, **cuando** el ancho es menor de 768 px, **entonces** usan su token `-mobile` del design system.
- **Dado** la tabla de la bitácora y las tablas del blog, **cuando** el ancho es de 360 px, **entonces** se desplazan dentro de su contenedor sin romper la página.
- **Dado** los controles táctiles, **cuando** se miden, **entonces** el área de toque es de al menos 44×44 px.

### H-11 Rendimiento. **Must**
Como visitante, quiero que el sitio cargue rápido en móvil, para no abandonarlo.

- **Dado** la portada, /portafolio/, /contratar/, una entrada y /blog/, **cuando** se miden en Lighthouse móvil, **entonces** Rendimiento ≥ 90, Accesibilidad ≥ 95, Buenas prácticas ≥ 95 y SEO ≥ 95.
- **Dado** los datos de campo o de laboratorio, **cuando** se miden, **entonces** LCP < 2,5 s, INP < 200 ms y CLS < 0,1 (HV-FE-001).
- **Dado** la portada, **cuando** se carga sin caché, **entonces** el peso que aporta el tema (sin contar Chatway, GTranslate, Jetpack ni Site Kit) es ≤ 500 KB y no se pide nada a CDNs externos para dibujar el contenido. [Seguro] Hoy cada pantalla Stitch pesa entre 270 y 330 KB solo de HTML, porque lleva las fuentes incrustadas, y además descarga librerías de terceros en el navegador.
- **Dado** el HTML que entrega el servidor, **cuando** se lee sin ejecutar JavaScript, **entonces** contiene todos los textos, títulos y enlaces de la página. Es un requisito de SEO y de accesibilidad.

### H-12 Cero menciones a agentes de IA y a auditoría. **Must**
Como dueño, quiero que el tema no mencione agentes de IA ni la "auditoría de GeboArt.Dev", para que el mensaje se ajuste a mi nuevo enfoque.

- **Dado** el tema y su contenido por defecto, **cuando** se buscan los términos que fije P1 (como mínimo "agente", "agentes" y "auditoría", sin distinguir mayúsculas ni tildes), **entonces** hay 0 apariciones en plantillas, textos por defecto, metadatos, atributos `alt` y `aria-label`, y en las opciones de formularios.
- **Dado** el inventario de la sección 2.3, **cuando** se revisa el sitio publicado, **entonces** cada fila está retirada o reescrita según P1.
- **Dado** el blog, **cuando** se aplica esta regla, **entonces** no se modifica el contenido de las entradas: la regla cubre solo el tema y las páginas.

### H-13 Activación sin romper el sitio en vivo. **Must**
Como dueño, quiero activar el tema con un plan de vuelta atrás, para no perder ventas ni tráfico.

- **Dado** que el tema está instalado pero no activo, **cuando** el dueño lo previsualiza desde wp-admin, **entonces** puede revisar todas las plantillas sin que lo vean los visitantes.
- **Dado** que antes de activar hay un respaldo completo del hosting y de la base de datos, **cuando** se activa el tema, **entonces** las 9 páginas publicadas, /blog/, 3 categorías y 20 entradas de muestra responden 200 en los 15 minutos siguientes a purgar la caché atec.
- **Dado** un fallo crítico tras activar, **cuando** se vuelve a Hello Elementor, **entonces** el sitio queda como antes en 10 minutos o menos, con menús, portada estática, metas de Yoast y widgets intactos.
- **Dado** los borradores 8104-8110, el mu-plugin `gad-fde-bridge` y Elementor con sus complementos, **cuando** se activa el tema, **entonces** se aplica lo que decida el dueño en P5, y ninguna página publicada pierde contenido sin aviso.

### H-14 SEO técnico propio del tema. **Should**
Como responsable SEO, quiero que el tema entregue HTML semántico, para no perder posiciones con el cambio.

- **Dado** cada plantilla, **cuando** se valida, **entonces** usa `header`, `nav`, `main`, `article` y `footer`, tiene 0 errores de HTML que bloqueen el análisis, y las imágenes tienen `width`/`height` y `alt`.
- **Dado** las metas de Yoast fijadas en el copy v2.2 (sección 6), **cuando** se activa el tema, **entonces** se conservan en el 100 % de las páginas.
- **Dado** las 10 URL con más clics en Search Console en los 28 días previos, **cuando** pasan 28 días tras la activación, **entonces** ninguna cae más de 3 posiciones de media sin una causa identificada.

### H-15 Modos de color. **Should** (depende de P3)
Como visitante, quiero elegir modo oscuro, medio o claro, para leer con comodidad.

- **Dado** el selector de modo, **cuando** el visitante cambia de modo, **entonces** la preferencia se recuerda entre páginas, todos los colores salen de tokens aprobados y se cumple H-09 en cada modo.
- **Dado** un visitante nuevo, **cuando** entra, **entonces** ve el modo por defecto que configure el dueño.

### H-16 Formulario de calificación del copy (16 campos). **Could**
Como dueño, quiero el formulario de calificación del copy v2.2 en /contratar/, para recibir solicitudes estructuradas. Criterios: los de H-05, más la casilla de consentimiento obligatoria enlazada a la política de privacidad.

### H-17 Constructor visual por bloques en las páginas genéricas. **Could**
Como dueño, quiero componer páginas nuevas con bloques del design system (hero, tarjetas, FAQ, CTA), para crear landings sin desarrollo. Criterio: al menos 6 bloques reutilizables disponibles en el editor, que heredan los tokens.

## 4. Prioridad MoSCoW

| Historia | Prioridad |
|---|---|
| H-01 Fidelidad · H-02 Tokens · H-03 Contenido editable · H-04 Menús · H-05 Reserva real · H-06 Precios · H-07 Blog · H-08 Plugins · H-09 Accesibilidad · H-10 Responsive · H-11 Rendimiento · H-12 Cero menciones · H-13 Activación segura | **Must** |
| H-14 SEO técnico · H-15 Modos de color | **Should** |
| H-16 Formulario de 16 campos · H-17 Bloques reutilizables | **Could** |
| Bitácora de despliegues con datos inventados · KPI sin fuente · cupos de disponibilidad | **Won't** (esta iteración) |

## 5. Fuera de alcance

- Reescribir el copy. Si P1 obliga a retirar la IA o la Auditoría del copy v2.2, se devuelve al copywriter antes del desarrollo.
- Modificar, curar, despublicar o aplicar noindex a las entradas del blog, o pausar WP Automatic (decisión 2026-11-28).
- Crear testimonios, logos, clientes o métricas.
- Integrar una agenda propia o un CRM. Se usa el enlace de agenda existente.
- Migrar o rediseñar las páginas legales más allá de aplicarles la plantilla genérica.
- Cambiar hosting, dominio, caché, WAF o plugins de seguridad.
- Pruebas A/B del copy (sección 8 del copy v2.2).
- Las piezas de componentes que cita el design system y que no existen (`components/*.html`) y los videos de fondo.

## 6. Métricas de éxito

| Indicador | Meta | Cómo se verifica |
|---|---|---|
| Tokens fuera del juego central | 0 | Búsqueda en el tema |
| Coincidencia de tokens con el manual o design system | 100 % (21 colores, 15 estilos tipográficos, 8 espaciados, 5 radios, 3 movimientos) | Tabla comparativa en QA |
| Textos de portada, Proyectos y Contratar editables desde wp-admin | 100 % | Checklist de QA por sección |
| Menciones prohibidas (P1) en el tema y las páginas | 0 | Búsqueda en HTML renderizado y en el tema |
| URLs del blog que responden 200 (muestra de 60) | 100 % | Rastreo tras la activación |
| Cambios de enlaces permanentes | 0 | Comparación de sitemaps de Yoast antes y después |
| Lighthouse móvil (5 URLs) | Rendimiento ≥ 90 · Accesibilidad ≥ 95 · Buenas prácticas ≥ 95 · SEO ≥ 95 | Informe de QA |
| Core Web Vitals | LCP < 2,5 s · INP < 200 ms · CLS < 0,1 | Lighthouse y Site Kit a los 28 días |
| Errores WCAG 2.1 AA automáticos | 0 | Informe de QA |
| Tiempo de vuelta atrás probado | ≤ 10 min | Simulacro antes de la activación |
| Tráfico orgánico del blog a los 28 días | ≥ 90 % de los 28 días previos | Site Kit / Search Console |

## 7. Preguntas abiertas para el dueño (bloqueantes)

**P1. ¿Qué abarca exactamente "sin menciones a ningún agente de IA, auditoría de GeboArt.Dev"?**
(a) ¿Se retira solo "agentes de IA", o toda mención a IA? Lo segundo afecta a la UVP aprobada ("Convierto prototipos y sistemas hechos con IA…"), al H1, al eslogan y a las metas de Yoast.
(b) ¿"Auditoría" significa retirar el paquete "Auditoría de Producción" y el CTA "Solicitar Auditoría", que son el eje del copy aprobado v2.2? ¿O se refiere a otra cosa, por ejemplo a no publicar la auditoría interna del sitio hecha por el equipo?
Según la respuesta, el copy vuelve o no al copywriter antes del desarrollo.

**P2. ¿Cuál es el manual de marca de referencia?** En el vault no hay ningún "Manual de Marca GeboArt.Dev®". ¿Es `gebaortdev_design_system.md` la fuente única, o vas a aportar el manual (PDF) para contrastarlo? Y sobre la tipografía: Stitch incrusta **Gilroy**, que es una fuente comercial. ¿Tienes licencia web de Gilroy, o se usa Plus Jakarta Sans como indica el design system?

**P3. ¿Se conservan los 3 modos de color (Dark, Medio, Light) de Stitch?** Usan unos 20 colores que no están en el design system (#031217, #003B4A, #0C3340, #F3F8FA, #38BDF8, púrpura, celeste…). Las opciones son: (a) los 3 modos, y esos colores pasan a ser tokens oficiales de la marca; (b) solo el modo oscuro, con la paleta del design system.

**P4. ¿Qué datos de contacto y qué casos se publican?** Stitch usa `hola@gebaort.dev` (con errata) y perfiles `gebaortdev` en GitHub, LinkedIn y X. ¿Cuál es el correo público definitivo y cuáles son las URL reales de las redes? Para los casos de estudio, ¿se publican solo Andamios Dominicanos y KOMFORK RD sin cifras, o tienes métricas reales y autorizadas de esos clientes? "Grupo Caribeño de Carga" y "Red Clínica Metropol" no están en tu portafolio: ¿se descartan?

**P5. ¿Qué pasa con Elementor y con el trabajo previo?** Al activar el tema:
(a) ¿Los 7 borradores 8104-8110 se mandan a la papelera y su copy pasa al tema, o se conservan?
(b) ¿El ADR 001 y el mu-plugin `gad-fde-bridge` (sin subir) quedan cancelados?
(c) ¿Elementor, Essential Addons, ElementsKit, Header-Footer Elementor y Essential Blocks se desactivan, o siguen activos mientras haya páginas construidas con ellos (legales, Sobre mí, Servicios)?

---

Spec lista para aprobación del dueño.

[[Proyectos/GeboArtDev/GeboArtDev]]
