---
tags: [portal-institucional-lmd, spec]
estado: lista para UX y ADR (decisiones cerradas 2026-12-07)
fecha: 2026-12-07
rol: product-owner
rama: Development
---
# Spec - Plantilla base común y páginas internas faltantes (NORTIC A2:2023 y B2:2017)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Decisión: [[Decision - Paginas Internas Faltantes 2026-12-07]] · Inventario: [[Inventario de Paginas Internas]] · Matriz normativa: [[Brechas - A2 2023 y B2 2017]] · Arquitectura editorial: [[Propuesta de Contenido - Arquitectura y Plantilla de Pagina Interna]] · Migración: [[Propuesta de Contenido - Plan de Migracion y Prioridades]] · Relacionadas: [[Spec - cabecera-pie-migas-y-herramientas]], [[Spec - seo-busqueda-y-mapa-del-sitio]], [[Spec - adr-008-fase-1-dato-gestionado]]

**Diagnóstico.** `[Seguro]` Aunque la rama `Development` ya incorpora `page.php` y `single.php` en el tema hijo, `search.php`, pantallas de estado (`404.php`, `503`, `403`, `410`, `Gracias`) y 5 plantillas temáticas (`Contacto`, `Transparencia`, `Carta Compromiso`, `Preguntas frecuentes`, `Mapa del sitio`), la barra de herramientas (`toolbar.php`) sigue vacía y ninguna página interna de producción cuenta hoy con fecha de actualización visible, fuente, resumen estandarizado, catálogo de descargas con metadatos ni canal de corrección. `[Seguro]` De las 25 páginas publicadas en `lmd.gob.do`, faltan por crear o completar la sección "Sobre nosotros" (madre, ¿Quiénes somos? editable, Organigrama accesible y descargable, Subsecretarías, Conoce al Secretario General, Marco legal, Historia e Himno; sin Dependencias activas), las 8 fichas de servicio NORTIC A5 (15 campos, incluido el ICAM como servicio interno), la página dedicada del Directorio, los Reportes de Carta Compromiso sin duplicidad, Datos Abiertos (bajo `Servicios`) con alternativa al Power BI, Cómo publicamos los datos, las mejoras estructurales de Noticias (H1 en listado, lugar y fuente en entrada) y 4 páginas legales (Términos, Privacidad, Cookies y Declaración de accesibilidad). `[Probable]` Mantener estas páginas dispersas en plantillas ad hoc duplicaría mantenimiento y rompería la consistencia de NORTIC A2:2023 y B2:2017; consolidarlas en 5 familias de plantillas reutilizables sobre una anatomía base común cierra las brechas normativas sin alterar la estética vigente de `Development` ni la frontera padre/hijo.

---

## 1. Objetivo

Estandarizar la estructura, trazabilidad y editabilidad de todas las páginas internas del portal WordPress de la Liga Municipal Dominicana (LMD) mediante una **anatomía base común** y **5 familias de plantillas reutilizables**, alineadas a la estética actual de la rama `Development` (Bootstrap + CSS propio del tema, Poppins/DM Sans autoalojadas, Remix Icon / Material Symbols locales, `#002d5d`, sin Tailwind CDN ni rediseño D4) y a las normativas NORTIC A2:2023 y B2:2017.

**Beneficiarios:**
- **Ciudadanía y gobiernos locales:** encuentran servicios con requisitos, costos y plazos claros, datos municipales verificables y páginas accesibles en cualquier pantalla desde 320 px.
- **Auditores OGTIC y DIGEIG:** verifican la estructura obligatoria (A2 4.02), fichas A5, barra de herramientas (A2 2.01.e, 7.01.v), metadatos de descargas (A2 2.01.b.xiii), cero secciones vacías (A2 4.01.h) y conformidad WCAG 2.2 AA / B2:2017.
- **Equipo editorial y áreas LMD (Comunicaciones, Planificación, Jurídica, OAI, TIC):** editan contenido desde WordPress sin depender de código y sin publicar datos sin fuente ni fecha.

---

## 2. Mapa de familias de plantillas reutilizables y alineación con existentes

En lugar de crear una plantilla PHP distinta por cada página, el portal se organiza en **1 base común** y **5 familias reutilizables** (con sub-variantes puntuales donde la estructura funcional cambia).

### 2.1 Familias nuevas o por completar

| Familia / Sub-variante | Páginas que cubre | Estado actual en `Development` | Notas de consolidación |
|---|---|---|---|
| **Familia 0: Anatomía base común** (`Base Interna A2/B2`) | Todas las páginas internas y entradas del portal | `migas.php` existe; `toolbar.php` está vacío; `child/page.php` y `child/single.php` carecen de resumen, `<time>`, fuente, descargas, relacionadas y canal de corrección | Se inyecta desde el tema padre mediante bloques/partials reutilizables; canal de corrección provisional editable apuntando a `Contacto` (o `info@lmd.gob.do`) |
| **Familia 1A: Índice madre institucional** | `Sobre nosotros` (`/sobre-nosotros/`) | No existe | Lista descriptiva automática o editable de subpáginas publicadas de Sobre nosotros |
| **Familia 1B: Institucional editorial** | `¿Quiénes somos?`, `Historia`, `Subsecretarías`, `Himno` (y soporte reutilizable para `Dependencias` si en el futuro existen organismos supervisados) | `page-quienes-somos.php` en raíz del padre (sin toolbar ni metadatos); el resto usa `page.php` | Reemplaza el uso de `page-quienes-somos.php` por plantilla común editable con bloque "Área responsable que la mantiene". No se crea ni publica `Dependencias` en el menú actual |
| **Familia 1C: Perfil de Máxima Autoridad** | `Conoce al Secretario General` (`/sobre-nosotros/conoce-al-secretario-general/`) | No existe plantilla dedicada; `/secretario-general/` vacía y `/despacho-del-presidente/` sin mensaje | Título del cargo configurable con valor confirmado **`Secretario General`**, foto oficial, Mensaje y Semblanza; `/secretario-general/` y `/despacho-del-presidente/` convergen vía 301 (Nivel 3) |
| **Familia 1D: Organigrama accesible** | `Organigrama` (`/sobre-nosotros/organigrama/`) | Existe CPT `lmd_organigrama` y shortcode `[lmd_organigrama]` (D3), sin lista textual accesible ni metadatos | Jerarquía en texto real (`<ul>` anidada) + descarga PDF oficial con tamaño/fecha + visor gráfico opcional |
| **Familia 2A: Catálogo de Servicios** | `Servicios` (`/servicios/`) | No existe `archive-service.php` (usa `archive.php` genérico con hero rojo) | Listado agrupado por categorías de servicio + enlaces a Directorio, Visor SIG, Carta Compromiso y Datos abiertos |
| **Familia 2B: Ficha de Servicio NORTIC A5** | Las 8 fichas del CPT `service` (SIGEF, SISMAP, **ICAM** como servicio interno, Observatorio, Asistencia técnica, Obras públicas, Jurídico-legal, Placas oficiales) | No existe `single-service.php`; el CPT `service` solo tiene título, editor, extracto y miniatura | 15 campos estructurados A5 + Base legal, Fecha de actualización y Fuente; oculta del catálogo si está incompleta |
| **Familia 2C: Directorio municipal dedicado** | `Directorio de ayuntamientos y juntas` (`/servicios/directorio/`) | Solo existe en portada (`section-directory-sig.php`) | Reutiliza el buscador WAI-ARIA 1.2 existente + instructivo de uso y atribución METM |
| **Familia 3A: Catálogo documental tabular** | `Marco legal` (`/sobre-nosotros/marco-legal/`) y `Reportes de Carta Compromiso` (`/sobre-nosotros/carta-compromiso-al-ciudadano/reportes/`) | Marco legal no existe; Reportes vive solo dentro de `[lmd_carta_compromiso]` | Tabla accesible con `caption`, filtros por enlace sin cambio de contexto, descarga con tipo/tamaño/fecha |
| **Familia 3B: Datos abiertos y Transparencia de datos** | `Datos abiertos` (`/datos-abiertos/`, ubicado bajo `Servicios` en nivel II del menú) y `Cómo publicamos los datos` (`/como-publicamos-los-datos/`) | Ninguna plantilla dedicada; `enlaces_legales.como_publicamos_page_id` ya existe en `lmd_portal_options` | Catálogo `datos.gob.do` + alternativa textual/CSV al Power BI; página metodológica alineada a ADR 008 Fase 1 (plazo de respuesta opcional sin SLA inventado) |
| **Familia 4: Noticias y Actualidad** | `Noticias` (`/noticias/`), archivos de categoría y entrada individual | `home.php`, `archive.php` y `single.php` (padre/hijo) sin lugar, sin fuente y con H1 ambiguo en listado | H1 fijo `"Noticias"`, filtros de categorías limpias y 5 campos obligatorios de A2 4.02.d en entrada |
| **Familia 5: Páginas Legales** | `Términos de uso`, `Política de privacidad`, `Política de cookies`, `Declaración de accesibilidad` | Usan `page.php` estándar; faltan bloques de versión/vigencia y orden completo en `child/footer.php` | Bloque de versión, fecha de vigencia, área aprobadora, canales de derechos/accesibilidad y orden definido en columna `INFÓRMESE` del pie |

### 2.2 Relación con plantillas ya existentes en `Development` (sin duplicar)

| Plantilla existente | Rol en la arquitectura consolidada | Ajuste funcional requerido |
|---|---|---|
| `template-parts/components/migas.php` | Única implementación de migas de pan (`lmd_breadcrumbs()`) | Se mantiene intacta; verificar jerarquía para CPT `service` (Inicio › Servicios › {Servicio}) y archivos |
| `page-templates/plantilla-contacto.php` | Cubre `/contacto/` (etiqueta de menú confirmada: **`Contacto`**) | Hereda `migas.php` y `toolbar.php`; añadir soporte para apartado postal, línea de atención ciudadana, alternativa textual del mapa y bloque común de actualización/fuente/corrección |
| `page-templates/plantilla-transparencia.php` | Cubre página puente de Transparencia | Hereda `migas.php` y `toolbar.php`; mantener enlace externo anunciado a `/transparencia/` (Joomla) sin mutarlo y reforzar acceso a `Datos abiertos`; añadir metadatos de actualización/fuente |
| `page-templates/plantilla-carta-compromiso.php` | Cubre `/sobre-nosotros/carta-compromiso-al-ciudadano/` | Hereda `migas.php` y `toolbar.php`; complementar con resumen textual de compromisos y enlace a la vista catálogo de Reportes (Familia 3A) |
| `page-templates/plantilla-preguntas-frecuentes.php` | Cubre `/preguntas-frecuentes/` | Hereda `migas.php` y `toolbar.php`; añadir soporte de agrupación por temas (`H2`), metadatos de fecha/fuente y canal de corrección |
| `page-templates/plantilla-mapa-del-sitio.php` | Cubre `/mapa-del-sitio/` | Hereda `migas.php` y `toolbar.php`; verificar que liste páginas legales publicadas y oculte categorías vacías/técnicas |
| `search.php` | Cubre resultados de búsqueda | Hereda `migas.php` y `toolbar.php`; alinear filtros/grupos y mensajes con [[Spec - seo-busqueda-y-mapa-del-sitio]] |
| `404.php`, `plantilla-mantenimiento.php` (503), `plantilla-acceso-restringido.php` (403), `plantilla-contenido-no-disponible.php` (410), `plantilla-gracias.php` (200 `noindex`) | Pantallas de estado y error | Se mantienen sin duplicar; conservan estructura compacta `estado.php` **sin** barra de herramientas extensa ni bloque de documentos/relacionadas |

---

## 3. Historias de usuario, prioridad MoSCoW y criterios de aceptación

### HU-PI.1 · Anatomía base común de página interna (NORTIC A2/B2) · **Must**
Como ciudadano o persona con baja visión, quiero que toda página interna del portal muestre ruta de navegación, barra de herramientas accesibles, un único título claro, resumen breve, fecha de actualización, fuente, descargas detalladas y canal de corrección, para ubicarme, adaptar la lectura y verificar la vigencia de la información.

- **CA-01** Dada cualquier página interna publicada (excepto portada y pantallas de estado), Cuando se renderiza, Entonces presenta en orden secuencial: enlace "Saltar al contenido", cabecera, `<nav aria-label="Migas de pan">` con `aria-current="page"` en el último nivel, barra de herramientas bajo las migas (nunca dentro de la cabecera), un único `<main id="contenido">` y un único `<h1>` cuyo texto coincide con el título de la página y el ítem del menú.
- **CA-02** Dada la barra de herramientas bajo las migas, Cuando la persona usuaria interactúa con ella, Entonces ofrece exactamente 5 utilidades operables por teclado y con área táctil >= 44 x 44 px: "Imprimir" (abre diálogo de impresión ocultando cabecera/menú/barra/pie extenso), "Guardar como PDF" (mismo mecanismo de impresión/PDF del navegador, sin generación en servidor), "Enviar por correo" (`mailto:` con título de página y URL canónica), selector de tamaño de texto (`A` 100%, `A+` 112.5%, `A++` 125% con `aria-pressed`) y conmutador de "Alto contraste" (cumpliendo contraste >= 4.5:1 en texto normal y >= 3:1 en texto grande), persistiendo las preferencias de lectura sin crear cookies ni generar parpadeo visible al navegar.
- **CA-03** Dada cualquier página interna de contenido institucional, servicio, catálogo, datos o legal, Cuando se renderiza, Entonces muestra inmediatamente bajo el `<h1>`: un resumen de máximo 40 palabras en voz activa y una línea de metadatos con fecha absoluta de última actualización dentro de `<time datetime="AAAA-MM-DD">` (formato `D de mes de AAAA`) junto al nombre de la fuente o área responsable.
- **CA-04** Dada una página que incluye documentos descargables, Cuando se renderiza el bloque "Documentos para descargar", Entonces cada enlace incluye texto descriptivo del documento, tipo de archivo, tamaño legible y fecha de publicación (ej. `Descargar {nombre} (PDF, 1,2 MB, publicado el 21 de noviembre de 2026)`); si la página no tiene documentos asociados, el bloque completo se omite del HTML.
- **CA-05** Dado el cierre del contenido principal de una página interna, Cuando se renderiza, Entonces muestra la sección "Páginas relacionadas" con entre 2 y 4 enlaces descriptivos (cero enlaces genéricos tipo "clic aquí" o "leer más" sin contexto) y el bloque configurable de canal de corrección provisional (*"¿Hay algo incorrecto en esta página? Avísenos mediante la página de Contacto."* apuntando por defecto a la página `Contacto` publicada o a `mailto:info@lmd.gob.do` si no hay página asignada), sin mostrar un SLA inventado y ocultándose únicamente si tanto la página como el correo institucional están vacíos.

### HU-PI.2 · Alineación de plantillas existentes en `Development` · **Must**
Como administrador del portal, quiero que las plantillas temáticas y de estado ya implementadas en `Development` se alineen con la anatomía común sin duplicarse, para mantener una sola base visual y normativa en todo el sitio.

- **CA-06** Dadas las 5 plantillas temáticas existentes (`plantilla-contacto.php`, `plantilla-transparencia.php`, `plantilla-carta-compromiso.php`, `plantilla-preguntas-frecuentes.php`, `plantilla-mapa-del-sitio.php`) y `search.php`, Cuando se renderizan, Entonces cargan la barra de herramientas operativa (`toolbar.php`) bajo las migas, un único `<main>` y un único `<h1>`, sin errores de anidación HTML ni desborde horizontal a 320 px, 768 px y 1280 px.
- **CA-07** Dada la plantilla `plantilla-contacto.php` (enlazada desde el ítem de menú confirmado **`Contacto`**), Cuando se configuran los datos institucionales desde WordPress, Entonces muestra los campos normativos de A2 4.02.e (dirección física, apartado postal si existe, teléfono `tel:`, fax si existe, correo `mailto:`, horario oficial, línea de atención si existe y alternativa textual/enlace al mapa), omitiendo cualquier campo guardado vacío.
- **CA-08** Dadas las 5 pantallas de estado (`404.php`, `plantilla-mantenimiento.php`, `plantilla-acceso-restringido.php`, `plantilla-contenido-no-disponible.php`, `plantilla-gracias.php`), Cuando se renderizan, Entonces mantienen su estructura compacta centrada sin barra de herramientas extensa, sin documentos ni páginas relacionadas, y envían sus respectivos códigos HTTP y cabeceras `noindex, nofollow` en 503, 403, 410 y Gracias.

### HU-PI.3 · Familia Institucional ("Sobre nosotros"): índice, páginas editoriales y Dependencias · **Must**
Como ciudadano o auditor de OGTIC, quiero encontrar la sección "Sobre nosotros" completa, editable desde WordPress y sin páginas vacías ni avisos de "En actualización", para conocer la identidad, historia, estructura y normativa de la LMD conforme a A2 4.02.a.

- **CA-09** Dada la página madre `Sobre nosotros` (`/sobre-nosotros/`), Cuando se renderiza, Entonces muestra su `<h1>` "Sobre nosotros", resumen <= 40 palabras y el listado de sus subpáginas publicadas (cada una con título enlazado y frase de apoyo), omitiendo cualquier subpágina en borrador o despublicada.
- **CA-10** Dada la página `¿Quiénes somos?` (`/sobre-nosotros/quienes-somos/`), Cuando la persona editora modifica su contenido en WordPress, Entonces la página pública refleja exactamente el contenido editado (definición, funciones Ley 176-07, misión, visión, valores, ubicación y fotografía oficial de la sede con `alt` descriptivo y pie de foto) sin quedar anulada por texto fijo en código y eliminando la dependencia de la plantilla heredada `page-quienes-somos.php`.
- **CA-11** Dadas las páginas `Historia`, `Subsecretarías` e `Himno`, Cuando se renderizan, Entonces todo su contenido proviene del editor/campos estructurados de WordPress (cronología ordenada en `Historia`; bloques con objetivo, funciones, responsable, contacto y fuente en `Subsecretarías`; letra completa en texto real y reproductor accesible sin reproducción automática en `Himno`), y ninguna muestra textos de "Contenido en Actualización" ni "Próximamente" (0 ocurrencias).
- **CA-12** Dada la decisión confirmada de que no se publica `Dependencias` en la iteración actual (`ICAM` es un servicio interno), Cuando se inspeccionan el menú principal, el índice de `Sobre nosotros` y el sitemap, Entonces no existe ninguna página ni enlace publicado hacia `Dependencias` (cumplimiento de A2 4.01.h); no obstante, la plantilla `Familia 1B` conserva el soporte reutilizable para bloques de organismos supervisados (nombre, descripción/funciones, dirección, teléfono y URL) en caso de que la LMD incorpore dependencias en el futuro.
- **CA-13** Dada cualquier página de la Familia Institucional, Cuando se inspecciona su cuerpo y pie de contenido, Entonces incluye el bloque "Quién mantiene esta página" con el área responsable y la fecha de verificación, y si la página aún no cuenta con contenido verificado confirmado por la LMD, permanece en borrador fuera del menú público (A2 4.01.h).

### HU-PI.4 · Perfil de Máxima Autoridad (`Conoce al Secretario General`) · **Must**
Como ciudadano, quiero consultar el mensaje oficial y la semblanza verificada de la máxima autoridad de la LMD bajo el título oficial confirmado **`Secretario General`**, para conocer quién dirige la institución y su trayectoria sin páginas duplicadas ni vacías.

- **CA-14** Dada la plantilla de Máxima Autoridad (`Familia 1C`), Cuando se asigna el título de cargo configurable con el valor confirmado **`Secretario General`**, Entonces el `<h1>` muestra exactamente `"Conoce al Secretario General"`, el último nivel de las migas coincide con ese título y la ruta canónica queda establecida en `/sobre-nosotros/conoce-al-secretario-general/`, manteniendo el campo configurable sin requerir cambios de código ante futuros cambios de denominación.
- **CA-15** Dada la página publicada `Conoce al Secretario General`, Cuando se renderiza, Entonces muestra: fotografía oficial con `alt` descriptivo y pie de foto, sección `Mensaje del Secretario General` (texto aprobado), sección `Semblanza` estructurada con encabezados H3 ordenados (Formación, Cargo actual, Experiencia, Reconocimientos), fecha de actualización y fuente (Despacho/Comunicaciones).
- **CA-16** Dadas las URLs heredadas `/secretario-general/` (vacía y con logo del dominio antiguo `ligamunicipaldominicana.net`) y `/despacho-del-presidente/`, Cuando se ejecute el plan de migración aprobado en producción (Nivel 3), Entonces ambas consolidan hacia la página única `/sobre-nosotros/conoce-al-secretario-general/` mediante redirecciones 301 de 1 solo salto, quedando 0 páginas vacías y 0 referencias al dominio antiguo.

### HU-PI.5 · Organigrama accesible y descargable · **Must**
Como usuario de lector de pantalla o auditor de OGTIC, quiero consultar el organigrama de la LMD como una jerarquía de texto accesible y poder descargarlo en PDF oficial, para comprender la estructura institucional sin depender de 49 imágenes pesadas ni perder contexto.

- **CA-17** Dada la página `Organigrama`, Cuando se renderiza, Entonces presenta como contenido principal una jerarquía semántica en listas HTML anidadas (`<ul>` de hasta 3 niveles) generada desde el contenido estructurado/CPT `lmd_organigrama` publicado, utilizando un único `<h1>` y encabezados H2/H3 ordenados (eliminando los 49 `<h2>` planos y el texto "Contenido en Actualización").
- **CA-18** Dado el organigrama en la página, Cuando existe un archivo PDF oficial aprobado cargado en WordPress, Entonces se muestra un botón/enlace visible de descarga bajo la anatomía obligatoria (`Descargar el organigrama (PDF, {tamaño}, aprobado el {fecha})`) junto con el nombre de la instancia aprobadora; si no hay PDF cargado, no se imprime un botón vacío ni `href="#"`.
- **CA-19** Dado el visor gráfico interactivo del organigrama (`[lmd_organigrama]`), Cuando se incluye como complemento visual, Entonces opera como mejora progresiva (la lista textual jerárquica permanece siempre visible y accesible con teclado/sin JavaScript) y cualquier fotografía de titular incluida posee `alt` descriptivo o `alt=""` si es puramente decorativa.

### HU-PI.6 · Catálogo de Servicios y Ficha de Servicio NORTIC A5 (15 campos) · **Must**
Como alcalde, servidor municipal o ciudadano, quiero consultar un catálogo claro de servicios (incluido el ICAM como servicio interno) y fichas estandarizadas con los 15 campos de NORTIC A5, para saber exactamente si aplico, qué requisitos necesito, cuánto cuesta y cómo solicitarlo.

- **CA-20** Dada la página catálogo `/servicios/`, Cuando se renderiza, Entonces muestra un `<h1>` "Servicios", una introducción <= 40 palabras, los servicios publicados agrupados por categoría editorial (Sistemas de gestión municipal, Capacitación con **ICAM** confirmado como servicio interno en `/servicios/icam/`, Asistencia técnica y legal, Trámites) con nombre enlazado, público objetivo y fecha de última actualización, además de enlaces descriptivos hacia el Directorio dedicado, `Datos abiertos`, el Visor SIG (anunciado como externo) y la Carta Compromiso.
- **CA-21** Dado un servicio publicado en el CPT `service`, Cuando se renderiza su ficha individual, Entonces muestra estructurados los **15 campos de NORTIC A5 / A2 4.02.b.i**: (1) Nombre formal en `<h1>`, (2) Nombre coloquial si aplica, (3) Descripción/Resumen, (4) A quién va dirigido, (5) Área responsable, (6) Contactos del área (teléfono y correo), (7) Requisitos en `<ul>` (o texto explícito si no requiere documentos), (8) Procedimiento paso a paso en `<ol>`, (9) Horario de prestación, (10) Costo con moneda o "Gratuito", (11) Tiempo de respuesta, (12) Tiempo de realización, (13) Canales de prestación, (14) Enlace de acceso si existe plataforma en línea (anunciando pestaña nueva si es externo; omitido si no existe plataforma), (15) Información adicional, además de **Base legal**, **Fecha de última actualización** y **Fuente**.
- **CA-22** Dada una ficha de servicio incompleta (con uno o más de los campos obligatorios vacíos y sin justificación explícita "No aplica porque {motivo}"), Cuando se evalúa su estado de publicación, Entonces el catálogo `/servicios/` no la muestra al público (0 fichas incompletas visibles en el catálogo) y el editor recibe indicación clara en el administrador de los campos pendientes.
- **CA-23** Dada la ficha de servicio en pantalla móvil desde 320 px hasta escritorio de 1280 px, Cuando se inspecciona, Entonces las listas de requisitos (`<ul>`), pasos (`<ol>`) y datos clave (`<dl>`) se presentan sin desborde horizontal y con tasa de éxito >= 80 % en la tarea de prueba "encontrar requisitos y costo de un trámite en <= 3 clics" (A2 5.04.1).

### HU-PI.7 · Página dedicada del Directorio de Ayuntamientos y Juntas · **Should**
Como ciudadano o periodista, quiero acceder al buscador del Directorio de Ayuntamientos y Juntas desde una página interna dedicada en `/servicios/directorio/`, para consultarlo directamente desde el menú de Servicios con instrucciones claras de uso.

- **CA-24** Dada la página dedicada del Directorio, Cuando se renderiza, Entonces reutiliza el componente interactivo WAI-ARIA 1.2 de portada (selector de 32 demarcaciones + combobox reactivo conectado a `lmd/v1/directorio`) sin duplicar lógica ni activos innecesarios.
- **CA-25** Dada la página dedicada, Cuando se carga, Entonces incluye encima del buscador un bloque instructivo breve de uso (A2 2.01.i.i) y, debajo, la atribución explícita de fuente (`municipalidadentusmanos.gob.do`) con enlace externo anunciado y el canal de reporte para corregir datos territoriales erróneos.
- **CA-26** Dado un fallo o latencia de la API remota METM, Cuando el usuario busca en la página dedicada, Entonces el componente mantiene el comportamiento resiliente existente (aviso de caché local o estado 503 con reintento manual y enlace alternativo al portal METM) sin mostrar datos ficticios.

### HU-PI.8 · Familia Catálogo Documental: Marco Legal y Reportes de Carta Compromiso · **Must**
Como ciudadano o fiscalizador, quiero consultar el Marco Legal de la LMD y los Reportes de seguimiento de la Carta Compromiso en catálogos ordenados y filtrables con descarga completa, para verificar el sustento jurídico y el cumplimiento trimestral sin enlaces rotos ni duplicados.

- **CA-27** Dada la página `Marco legal` (`/sobre-nosotros/marco-legal/`), Cuando se renderiza, Entonces presenta el catálogo agrupado por tipo normativo (Leyes, Decretos, Resoluciones, Reglamentos, Normas, Políticas, Acuerdos, Convenios) y ordenado del más reciente al más antiguo dentro de cada tipo, mostrando por norma en tabla semántica (`caption` y encabezados `th`): Tipo, Número y año, Título oficial, Fecha de promulgación/aprobación, Resumen de qué regula, Vigencia, Fuente y enlace de descarga (`Descargar {nombre} ({tipo}, {tamaño}, publicado el {fecha})`).
- **CA-28** Dada la existencia de la sección "Base legal" en el portal Joomla `/transparencia/index.php/base-legal`, Cuando se renderiza `Marco legal`, Entonces incluye una sección complementaria con enlace descriptivo anunciado en pestaña nueva hacia dicha URL sin modificar ni romper las rutas de `/transparencia/` (resguardo de NORTIC A3 vigente hasta 2027-04-01).
- **CA-29** Dada la página `Reportes de seguimiento de la Carta Compromiso` (`/sobre-nosotros/carta-compromiso-al-ciudadano/reportes/`), Cuando se renderiza a partir de los registros publicados de `lmd_carta_reporte`, Entonces muestra una sola fila por informe único (eliminando la duplicación actual de 3 enlaces por documento), con período, fecha real de publicación, descripción breve, formato/tamaño y enlace válido (0 URLs malformadas tipo `whttps://`).
- **CA-30** Dado el catálogo de Reportes o Marco Legal con múltiples años o tipos, Cuando la persona usuaria filtra por año o categoría, Entonces el filtrado se realiza mediante enlaces o botones accesibles sin cambios automáticos de contexto al recibir foco o cambiar un `<select>` (WCAG 3.2.2).

### HU-PI.9 · Datos Abiertos con alternativa accesible y "Cómo publicamos los datos" · **Should**
Como investigador, ciudadano o auditor de NORTIC A3/B2, quiero consultar el catálogo de Datos Abiertos en texto (accesible desde `Servicios`), una alternativa textual al tablero Power BI y la explicación de cómo se publican los datos, para descargar conjuntos reutilizables y entender las reglas de verificación del portal.

- **CA-31** Dada la página `Datos abiertos` (`/datos-abiertos/`, ubicada bajo `Servicios` en nivel II del menú principal y reforzada desde la tarjeta de portada y `plantilla-transparencia.php`, sin alterar `/transparencia/` en Joomla), Cuando se renderiza, Entonces muestra en tabla semántica los conjuntos publicados en `datos.gob.do` (Nómina de Empleados, Estadísticas OAI, Estadísticas ICAM u otros verificados) con descripción, período, formatos (CSV, XLSX, ODS), licencia (ODbL), última actualización, fuente, enlace directo y enlace general a la organización LMD en `datos.gob.do` (anunciado como pestaña nueva), más instrucciones de cómo citar la fuente.
- **CA-32** Dado el visor embebido de Power BI en `Datos abiertos`, Cuando se renderiza, Entonces el `<iframe>` cuenta con atributo `title` descriptivo con tema y fecha de corte, ancho responsivo sin doble scroll y, inmediatamente debajo, una alternativa accesible obligatoria compuesta por: resumen textual de hallazgos, tabla HTML equivalente con los indicadores y enlace de descarga en formato CSV (con tamaño y fecha), además de enlace para abrir el tablero en pestaña nueva.
- **CA-33** Si la auditoría técnica confirma que el iframe de Power BI instala cookies de terceros, Cuando se carga `Datos abiertos`, Entonces muestra un aviso claro de contenido de terceros enlazado a la Política de Cookies y respeta el mecanismo de consentimiento vigente.
- **CA-34** Dada la página `Cómo publicamos los datos` (`/como-publicamos-los-datos/`, vinculada a `enlaces_legales.como_publicamos_page_id`), Cuando se renderiza, Entonces explica el significado de fuente y fecha de corte según ADR 008 Fase 1 (`lmd_dato()`), cómo se tratan los datos ausentes o sin verificar, el canal provisional editable de corrección (`Contacto` / `info@lmd.gob.do`), un campo opcional de plazo de respuesta que se omite mientras el CIGETIC no fije un SLA oficial (sin inventar plazos) y el registro de correcciones únicamente cuando exista al menos una corrección documentada (cero tablas vacías).

### HU-PI.10 · Mejora estructural de Noticias (listado, categorías y entrada individual A2 4.02.d) · **Must**
Como periodista o ciudadano, quiero que la sección Noticias tenga un encabezado H1 propio en el listado, categorías limpias y que cada noticia muestre título, fecha, lugar, imagen con pie y fuente o autoría, para citar la información institucional con rigor conforme a A2 4.02.d.

- **CA-35** Dado el listado principal `/noticias/` (`home.php`) y los archivos de categoría (`archive.php`), Cuando se renderizan, Entonces muestran un único `<h1>` ("Noticias" en el listado principal; nombre de la categoría en archivos), nunca el titular de la primera entrada, junto con navegación por categorías limpias que oculta categorías vacías y excluye categorías residuales de plantilla (`blog-v1`, `tech`, `fashion`, etc.).
- **CA-36** Dadas las tarjetas de noticias en el listado y archivos, Cuando se renderizan, Entonces tanto la imagen (con `width`, `height` y `alt` descriptivo) como el título enlazan a la noticia completa, muestran fecha absoluta en `<time>` y evitan textos de enlace ambiguos como "Leer más" sin contexto accesible (A2 7.01.n).
- **CA-37** Dada una entrada individual de noticia (`single.php`), Cuando se renderiza, Entonces incorpora `migas.php` ("Inicio › Noticias › {titular corto}") y `toolbar.php`, y presenta de forma estructurada los 5 requisitos de A2 4.02.d: (1) Titular H1, (2) Fecha absoluta en `<time>`, (3) Lugar (municipio/provincia, campo específico), (4) Imagen o video con `alt` y pie de foto (o subtítulos en video), y (5) Fuente o autoría (con enlace si proviene de otra institución), además de contacto de prensa si está configurado, documentos adjuntos con metadatos y 3 noticias relacionadas.
- **CA-38** Dada una de las ~301 entradas históricas que no tenga lugar o fuente cargados en WordPress, Cuando se renderiza, Entonces omite el campo vacío sin mostrar etiquetas rotas ni inventar "Santo Domingo" o "Redacción" por defecto, mientras toda noticia nueva exige completar los 5 campos antes de publicar.

### HU-PI.11 · Familia Legal: Términos de uso, Privacidad, Cookies y Declaración de accesibilidad · **Must**
Como ciudadano o responsable jurídico, quiero consultar las páginas legales y la declaración de accesibilidad con su versión, fecha de vigencia y canales de ejercicio de derechos, para conocer mis garantías bajo la Ley 172-13 y las normativas A2/B2.

- **CA-39** Dadas las páginas `Términos de uso` (A2 3.02.f), `Política de privacidad` (A2 4.02.g), `Política de cookies` y `Declaración de accesibilidad` (B2 1.04), Cuando usan la plantilla legal común, Entonces muestran la anatomía base completa más un bloque destacado de **Versión y fecha de vigencia** (número de versión, fecha absoluta en `<time>` y unidad aprobadora) y el canal de contacto correspondiente (ejercicio de derechos Ley 172-13 o reporte de barreras de accesibilidad).
- **CA-40** Dada la columna `INFÓRMESE` del pie de página (`child/footer.php` y tema padre) alimentada por `lmd_portal_options` (`enlaces_legales.*`) y las páginas asignadas, Cuando se renderiza, Entonces muestra los enlaces publicados exactamente en este orden: (1) `Términos de uso`, (2) `Política de privacidad`, (3) `Política de cookies`, (4) `Preguntas frecuentes`, (5) `Mapa del sitio`, (6) `Accesibilidad` (`Declaración de accesibilidad`, únicamente cuando deje de estar en borrador tras pruebas reales) y (7) `Cómo publicamos los datos`; cualquier ítem cuya página no esté publicada o asignada se omite por completo (0 `href="#"`), y `Preferencias de privacidad` solo se muestra cuando el banner de consentimiento (ADR 007) esté activo. Todas las páginas legales publicadas figuran en el Mapa del sitio y en el sitemap XML (`wp-sitemap.xml`).
- **CA-41** Dada la `Declaración de accesibilidad`, Cuando aún no existan resultados de pruebas de conformidad reales sobre el portal publicado, Entonces permanece en borrador sin publicarse en producción (evitando afirmar conformidad AA no verificada).

### HU-PI.12 · Saneamiento editorial de slugs, caracteres invisibles y rutas obsoletas · **Could**
Como responsable de SEO y calidad editorial, quiero eliminar caracteres invisibles en títulos, corregir erratas en rutas técnicas y planificar el retiro ordenado del directorio de extensiones y unificación de rutas heredadas, para garantizar URLs limpias y cero enlaces rotos tras la migración.

- **CA-42** Dados los títulos y slugs de servicios y páginas migradas, Cuando se revisan antes de publicar, Entonces contienen 0 caracteres invisibles (`U+200B`) y cumplen el estándar A2 6.01.f/h (minúsculas, sin tildes en slug, palabras separadas por guiones, ej. `obras-publicas`, `juridico-legal`, `sesion-cerrada-por-inactividad`).
- **CA-43** Dada la decisión cerrada sobre `/extensiones/` y `/foro/`, Cuando se ejecute la transición en producción (Nivel 3), Entonces `/extensiones/` se retira de la navegación pública y se despublica o redirige en 1 solo salto (301) hacia `/contacto/` (mitigando exposición de datos personales bajo Ley 172-13), mientras `/foro/` permanece en la navegación y el portal unificando `/Comunidad/Foro/` -> `/foro/` en 1 solo salto (quedando las reglas de moderación como observación operativa para NORTIC E1:2026 sin retirar la ruta).
- **CA-44** Dadas las URLs modificadas en la tabla de migración (incluidas `/secretario-general/` y `/despacho-del-presidente/` hacia `/sobre-nosotros/conoce-al-secretario-general/`), Cuando el dueño apruebe su ejecución en producción (Nivel 3), Entonces cada URL anterior responde exactamente HTTP 301 en 1 solo salto hacia la URL final HTTP 200 y ningún enlace interno del menú, pie o cuerpo apunta a la URL antigua.

---

## 4. Interfaz y necesidad de UX

**Sí. Requiere diseño UX (`ux-designer`).**

Aunque se mantiene intacta la estética actual de `Development` (colores `#002d5d` / `#e5243b`, Bootstrap, Poppins/DM Sans autoalojadas, Remix Icon / Material Symbols locales, cero Tailwind CDN y cero rediseño D4), se requiere especificación visual y de interacción (`UX - paginas-internas-faltantes.md`) antes de pasar al Arquitecto para definir:
1. **Barra de herramientas bajo migas (`toolbar.php`):** disposición responsiva (320 px, 768 px, 1280 px), estados `aria-pressed` de `A/A+/A++` y Alto contraste, paleta de alto contraste compatible con el tema y hoja de impresión `@media print`.
2. **Cabecera común de página interna:** jerarquía visual de migas + herramientas + H1 + resumen (<= 40 palabras) + metadatos de `<time>` y fuente + bloque "Quién lo mantiene" / "Versión y vigencia".
3. **Bloques transversales inferiores y pie `INFÓRMESE`:** bloque de "Documentos para descargar" (icono de tipo, peso, fecha), tarjetas/lista de "Páginas relacionadas", línea de canal de corrección provisional editable (por defecto `Contacto`) y disposición de los hasta 7 enlaces en la columna `INFÓRMESE` del pie (`child/footer.php` y padre).
4. **Patrones específicos de las familias:**
   - **Organigrama (Familia 1D):** integración limpia entre lista jerárquica accesible, botón de descarga PDF y visor gráfico D3 opcional.
   - **Ficha de Servicio NORTIC A5 (Familia 2B):** disposición legible de 15 campos (bloques de requisitos, pasos numerados, `<dl>` de datos operativos y llamada de acción cuando haya plataforma).
   - **Catálogos tabulares (Familia 3A y 3B):** tablas responsivas a 320 px (Marco legal, Reportes Carta Compromiso, Datos Abiertos y tabla alternativa al Power BI) y filtros por enlace sin cambio de contexto.
   - **Noticias (Familia 4):** barra de metadatos de entrada individual (fecha, lugar, fuente, pie de foto) y tarjetas accesibles del listado.

---

## 5. Fuera de alcance

- **Mutaciones en producción (Gobernanza Nivel 3):** crear o publicar páginas reales, modificar menús en producción, despublicar páginas existentes (`/secretario-general/`, `/extensiones/`) o activar redirecciones 301 en `lmd.gob.do` queda estrictamente excluido hasta aprobación expresa del dueño/CEO.
- **Portal de Transparencia (`/transparencia/`, Joomla):** no se rediseña, no se migra y no se modifican sus URLs (resguardo de certificación NORTIC A3 vigente hasta 2027-04-01).
- **Rediseño visual D4 de portada o componentes:** no se adoptan tokens D4 ni Tailwind por CDN; se conserva la estética actual de `Development`.
- **Generación dinámica de PDF en servidor:** el botón "Guardar como PDF" utiliza el flujo nativo de impresión/PDF del navegador (decisión DS-15 en [[Spec - cabecera-pie-migas-y-herramientas]]).
- **Fases 2, 3 y 4 del ADR 008:** automatización remota, WP-Cron o consumo en vivo de DIGEIG/DGCP/datos.gob.do (solo se alinea el texto explicativo de `Cómo publicamos los datos` a la Fase 1 manual ya aprobada).
- **Redacción definitiva o validación jurídica/institucional de contenidos faltantes:** los datos marcados `[por confirmar]` en las propuestas de contenido deben ser aportados y aprobados por las áreas de la LMD (Despacho, Comunicaciones, Jurídica, Planificación, OAI, TIC, RR. HH.).
- **Rediseño o implementación de reglas de moderación del `/foro/`:** `/foro/` permanece activo como software existente; sus políticas de participación (NORTIC E1:2026) se registran solo como observación operativa fuera de esta iteración de plantillas.
- **Formularios de trámites transaccionales en línea o intranet/sesiones de usuario:** no se desarrollan flujos transaccionales nuevos ni portales privados.

---

## 6. Métrica de éxito

| Indicador | Meta verificable |
|---|---|
| Páginas internas publicadas vacías o con aviso "En actualización" / "Próximamente" | `0` |
| Páginas internas nuevas/migradas con migas, barra de herramientas, H1 único, resumen <= 40 palabras, `<time>`, fuente y relacionadas | `100 %` |
| Criterios de aceptación `Must` cubiertos por pruebas estáticas, PHP/Node y verificación accesible | `100 %` |
| Errores críticos de accesibilidad (axe/Lighthouse) y errores de validación HTML en las 5 familias | `0` |
| Desborde horizontal a 320 px, 768 px y 1280 px en todas las familias de plantillas | `0 px` |
| Fichas de servicio publicadas en el catálogo con menos de 15 campos A5 confirmados (o justificados "No aplica") | `0` |
| Reportes de Carta Compromiso con enlaces rotos o duplicados en el catálogo | `0` |
| Peticiones a dominios de terceros no autorizados o uso de `href="#"` en plantillas o pie `INFÓRMESE` | `0` |
| Tasa de éxito en prueba moderada de usuario (encontrar requisitos y costo en <= 3 clics, A2 5.04.1) | `>= 80 %` (y SUS `>= 70 %` tras despliegue) |

---

## 7. Riesgos

| Riesgo | Certeza | Impacto | Mitigación |
|---|---|---|---|
| **Retraso de insumos institucionales de la LMD:** 8 fichas de servicio incompletas, lista de Marco legal, hitos de Historia, foto de sede y letra/audio del Himno dependen de áreas LMD | `[Seguro]` | Alto (bloquea publicación de páginas por regla A2 4.01.h) | Entregar las plantillas reutilizables listas en `Development` con validaciones de completitud y publicar por olas solo las páginas con contenido validado |
| **Inconsistencias legales o de datos ya publicados:** cita "Ley 38-96 de 1954", horario de 8:00 a. m. vs 8:30 a. m., bloque repetido en 5 fichas, 13 informes con etiquetas cruzadas | `[Seguro]` | Alto (riesgo en auditoría OGTIC y credibilidad) | Bloquear publicación de campos dudosos hasta validación escrita de Jurídica y Planificación |
| **Desafío anti-bot de Cloudflare en `/contacto/`** bloqueando lectores automatizados o verificadores de OGTIC | `[Seguro]` | Medio | Excluir o ajustar regla WAF/Cloudflare con TIC antes de someter a auditoría |
| **Alteración accidental de URLs de `/transparencia/`** al crear el Marco legal o enlazar `Datos abiertos` | `[Probable]` | Alto (rompe A3:2018 vigente hasta 2027-04-01) | Enlazar `/transparencia/index.php/base-legal` y `/transparencia/index.php/datos-abiertos` en solo lectura y prohibir renombrar archivos en Joomla |
| **Desalineación en `child/footer.php` frente al orden de `INFÓRMESE`:** hoy solo imprime 3 enlaces legales | `[Seguro]` | Medio | Especificar en UX y ADR la lectura ordenada de los 7 enlaces en `child/footer.php` y pie del padre (CA-40), ocultando los no publicados |
| **Cookies de terceros en el iframe de Power BI** sin cobertura en banner de consentimiento ni política | `[Probable]` | Medio | Auditoría técnica de TIC sobre el embed de Power BI antes de publicar `Datos abiertos` |
| **Observación NORTIC E1:2026 en `/foro/`** al mantenerse la ruta activa sin reglas de moderación visibles | `[Probable]` | Medio | Registrar como observación operativa para Comunicaciones/TIC sin bloquear el desarrollo de las plantillas |

---

## 8. Decisiones cerradas y dependencias abiertas

### Decisiones cerradas (2026-12-07)

Registro formal en [[Decision - Paginas Internas Faltantes 2026-12-07]].

**Decisiones directas del dueño:**
1. **Máxima autoridad (`Familia 1C`):** El cargo oficial es **`Secretario General`**. Página única **`Conoce al Secretario General`** (`/sobre-nosotros/conoce-al-secretario-general/`), manteniendo el título configurable en plantilla con valor confirmado `Secretario General`. En migración a producción (Nivel 3), `/secretario-general/` y `/despacho-del-presidente/` se consolidan/redirigen en 1 salto (301) hacia esa ruta.
2. **`Dependencias` e `ICAM` (`Familia 1B` / `Familia 2B`):** **`ICAM` es un servicio interno** (permanece en Familia 2B, `/servicios/icam/`). No se crea ni publica `Dependencias` en el menú actual (A2 4.02.a condicional / A2 4.01.h cero vacías); la plantilla `Familia 1B` conserva el soporte reutilizable por si en el futuro existen organismos supervisados.
3. **Etiqueta en menú principal:** **`Contacto`**.
4. **Rutas `/extensiones/` y `/foro/`:** **`/extensiones/` se retira** (salir de navegación pública y despublicar / 301 a `/contacto/` en Nivel 3); **`/foro/` se mantiene** (unificando `/Comunidad/Foro/` -> `/foro/`, quedando las reglas/moderación solo como observación operativa para NORTIC E1:2026).

**Decisiones investigadas y tomadas:**
5. **Ubicación de `Datos abiertos`:** Bajo **`Servicios` (nivel II del menú principal)**, reforzado desde la tarjeta de portada y desde `plantilla-transparencia.php`, sin tocar `/transparencia/` (Joomla, resguardo A3 hasta 2027-04-01).
6. **Enlaces legales en la columna `INFÓRMESE` del pie (`child/footer.php` y padre):** Mostrar los asignados y publicados en este orden: `Términos de uso`, `Política de privacidad`, `Política de cookies`, `Preguntas frecuentes`, `Mapa del sitio`, `Accesibilidad` (`Declaración de accesibilidad`, solo cuando deje de estar en borrador tras pruebas reales) y `Cómo publicamos los datos`. Cualquier ítem sin página publicada/asignada se omite por completo (cero `href="#"`). `Preferencias de privacidad` solo aparece cuando el banner de consentimiento (ADR 007) esté activo.
7. **Canal de corrección de datos (provisional editable, sin SLA inventado):** Enlace configurable desde WordPress que apunta por defecto a la página **`Contacto`** (o a `info@lmd.gob.do` si no está asignada): *"¿Hay algo incorrecto en esta página? Avísenos mediante la página de Contacto."* El plazo de respuesta en `Cómo publicamos los datos` es un campo opcional que se omite mientras el CIGETIC no fije un SLA oficial.

### Dependencias operativas de insumos LMD (no bloqueantes para UX/ADR)

La especificación funcional y de arquitectura avanza sin bloqueos hacia UX (`ux-designer`) y ADR (`architect`). La **publicación final de contenido en producción (Nivel 3)** queda sujeta a que las áreas de la LMD entreguen y validen:
- **Planificación:** los 15 campos de las 8 fichas de servicio (y confirmación de horario 08:00 vs 08:30), organigrama oficial vigente + PDF aprobado, verificación de los 13 reportes de Carta Compromiso y resumen textual de compromisos.
- **Jurídica:** catálogo oficial de normas de `Marco legal` (corrigiendo "Ley 38-96 de 1954") y aprobación de los borradores de Términos, Privacidad y Cookies.
- **Comunicaciones / Despacho / OAI / TIC:** mensaje oficial, semblanza validada y fotografía del Secretario General; foto oficial de la sede; cronología de Historia; letra/audio del Himno (o confirmación de mantenerlo en borrador); inventario de conjuntos en `datos.gob.do` + tabla CSV alternativa del Power BI + verificación de cookies del embed y regla Cloudflare en `/contacto/`; responsable mensual de Noticias (lugar y fuente).

Spec lista para diseño UX (`ux-designer`) y ADR (`architect`) con todas las decisiones de alcance cerradas el 2026-12-07.
