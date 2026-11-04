# Especificación Funcional: Adaptación de Portada Stitch Desktop y Móvil al Template de WordPress

**Estado:** APROBADA por el dueño (Acuerdos formalizados el 14 de octubre de 2026).  
**Fecha de actualización:** 14 de octubre de 2026.  
**Autor:** Product Owner (`equipo-dev`).  
**Proyecto:** Portal Institucional Liga Municipal Dominicana (LMD).  
**Repositorio:** `wp-content/themes` (`liga-municipal-dominicana` y `liga-municipal-dominicana-child`).

---

## 1. Objetivo

Adaptar la composición visual y estructural de la portada exportada en `.desing-system` al tema WordPress de la Liga Municipal Dominicana tanto en versión escritorio como en versión móvil, articulando con fidelidad las diferencias de maquetación de cada resolución bajo el sistema de diseño institucional dominicano (`gob.do`), manteniendo intactos los Header y Footer originales del tema y garantizando que todo el contenido se alimente de fuentes editoriales y portales oficiales del Estado (entradas, CPT, Customizer y articulación en línea con `municipalidadentusmanos.gob.do`) sin enlaces rotos ni datos ficticios.

---

## 2. Alcance y Matriz Comparativa Desktop vs Móvil

Por instrucción expresa del dueño:
- **Header y Footer originales:** Tanto del tema padre como de las sobrescrituras del tema hijo permanecen **100% intactos** en marcado, scripts, estilos, menús y comportamiento. Ningún elemento de cabecera, navegación global o pie de página exportado en Stitch reemplaza al marco institucional preexistente.
- **Foco del rediseño:** El contenedor principal del Home (`front-page.php` y sus secciones secundarias).
- **Resolución de discrepancias entre Desktop y Móvil:**

| Componente / Sección | Versión Desktop (>= 1024px) | Versión Móvil (< 768px) | Contrato de Contenido en WordPress |
|---|---|---|---|
| **Marco (Header/Footer)** | Header y Footer originales del tema intactos. | Header y Footer originales del tema intactos (sin dock ni barras fijas nuevas). | Sistema de menús, widgets y opciones de WordPress existentes. |
| **Hero / Carrusel Principal** | Banner full-width altura fluida (380px a 560px), badges institucionales, titular (`headline-xl`, 40px), bajada (2 líneas clamp), botón primario "Leer Noticia Completa" y paginador circular con flechas y contador "01 / 04" en una sola fila. | Altura fija/adaptativa (400px), badges compactos (10px), titular (`headline-lg-mobile`, 18px), bajada compacta (12px, 3 líneas clamp), botón y paginador en fila inferior delimitada con separador sutil. | Customizer (`lmd_slideshow_*`) hasta 5 slides; fallback automático con entradas publicadas (`post`). |
| **Cifras Clave (Métricas)** | Franja azul marino (`#002d5d`), encabezado horizontal con fecha de corte y enlace oficial, cuadrícula de 4 columnas horizontales con cifras en `headline-xl` (40px) y badges superiores. | Franja azul marino compacta, encabezado apilado vertical, cuadrícula 2x2 (`grid-cols-2 gap-2.5`) con cifras en 26px y textos concisos (10-12px). | Datos oficiales de gobiernos locales articulados/integrados desde el portal oficial `municipalidadentusmanos.gob.do` (158 municipios, 235 distritos, etc.) con enlace institucional de auditoría y respaldo. |
| **Servicios Clave a Municipios** | Cuadrícula de 4 columnas horizontales (`lg:grid-cols-4 gap-6`). Tarjetas con contenedores de iconos temáticos de 48x48px (celeste, ámbar, verde, rosa), titular 18px, bajada y enlace contextual con flecha. | Cuadrícula de 2x2 (`grid-cols-2 gap-2.5`). Tarjetas compactas (`p-3.5`), contenedores de iconos de 40x40px, titulares de 13px y textos de 11px. | CPT `service` de WordPress (hasta 4 registros publicados más recientes). El enlace "Ver catálogo" conduce al archivo del CPT `service`. |
| **Directorio & Mapa SIG** | Contenedor integrado de 12 columnas: columna izquierda (5 cols, `#003660`) con panel del Directorio Nacional de Gobiernos Locales articulado con `municipalidadentusmanos.gob.do` y enlace al mapa; columna derecha (7 cols) con visor geográfico (altura 380-440px), badges de capas y leyenda inferior con botón "Abrir Visor SIG Completo". | Flujo vertical apilado: primero tarjeta del Directorio Nacional de Gobiernos Locales (`#002d5d`) articulada con `municipalidadentusmanos.gob.do` con enlace ancla `#visor-mapa`; segundo módulo del visor SIG (altura 256px) con leyenda y botón de acción directa. | Articulación oficial del Directorio con el portal del Estado `municipalidadentusmanos.gob.do` y enlaces al visor SIG institucional configurados en Customizer (`lmd_home_map_*`). |
| **Transparencia y Datos Abiertos** | Franja azul oscuro (`#0A2540`), cabecera con badge Ley 200-04, 100% cumplimiento, sello DIGEIG a la derecha; cuadrícula de 4 pilares temáticos (SAIP, Finanzas, DGCP, OGTIC) en 4 columnas (`lg:grid-cols-4`). | Cabecera vertical con sello DIGEIG integrado; cuadrícula de 4 pilares en disposición 2x2 o 2 columnas (`sm:grid-cols-2 gap-2.5`) con tarjetas compactas y bordes sutiles. | Enlaces institucionales oficiales configurados (SAIP, presupuestos, compras/DGCP, catálogo de datos abiertos). Se prohíbe el uso de `#`. |
| **Noticias y Sala de Prensa** | Encabezado horizontal con botón "Ver todas las noticias"; cuadrícula de 4 columnas (`lg:grid-cols-4`) con imagen 16:9 (h-48), badge temático flotante, fecha, titular (3 líneas clamp), extracto (2 líneas clamp) y botón "Leer más". | Encabezado con enlace "Ver todas las noticias" debajo del título; feed vertical apilado de 4 noticias (`space-y-3.5`) con imagen completa (h-44), badges temáticos, metadatos y enlace "Leer más" con chevron. | WP_Query estándar de WordPress (`post`, 4 entradas publicadas). Enlace general a la página configurada para posts (`page_for_posts`). |
| **Agenda y Mesa de Ayuda** | Cuadrícula de 12 columnas dividida: 7 columnas para "Agenda de Capacitación y Asambleas" (listado de $n$ eventos administrables desde el Personalizador con fecha, título y ubicación/enlace); 5 columnas para tarjeta gradiente de "Mesa de Ayuda" con teléfonos directos, WhatsApp y botón de ticket con URL configurable en el Personalizador. | Disposición apilada vertical: tarjeta de Agenda arriba con listado dinámico de eventos en formato compacto; tarjeta de Mesa de Ayuda abajo con los canales de atención y botón de ticket configurado. | Agenda: soporte en Customizer para cargar $n$ eventos administrables (fecha, título, ubicación/enlace). Mesa de ayuda: canales telefónicos/WhatsApp y campo en Customizer para URL dinámica de tickets. |
| **Testimonios y Destacados (Preexistentes)** | Módulos preexistentes en el tema actual (`section-testimonial.php`, `section-highlights.php`) para no perder continuidad editorial. | Adaptación responsiva compacta de las tarjetas destacadas y testimonios si están activos. | CPT `testimonial` y opciones `lmd_home_highlight_*` del Customizer. |

---

## 3. Historias de Usuario y Criterios de Aceptación (Gherkin)

### HU-01: Conservación Intacta del Marco Institucional (Header y Footer)
**Como** Director de Comunicaciones y Tecnología de la LMD,  
**Quiero** que el Header y el Footer originales del tema padre e hijo no sufran alteraciones en marcado, estilos, scripts ni navegación,  
**Para** preservar la identidad oficial del Estado, la barra `gob.do`, el menú institucional y las certificaciones vigentes sin riesgos de regresión técnica.

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 1.1: Inspección de Header en Desktop y Móvil**
    - **Dado** que un usuario accede a la portada en cualquier ancho de pantalla (desde 320px hasta 1920px),
    - **Cuando** se renderiza la cabecera del sitio,
    - **Entonces** el marcado HTML, clases CSS, identificadores y scripts del Header corresponden idénticamente a los definidos en `header.php` del tema activo (incluyendo las sobrescrituras del tema hijo),
    - **Y** no se inyecta ninguna barra fija, dock ni botón de navegación global propio de la exportación de Stitch.
  - **Escenario 1.2: Inspección de Footer y Sellos Oficiales**
    - **Dado** que un usuario navega hasta el pie de página de la portada,
    - **Cuando** se visualiza la sección de cierre institucional,
    - **Entonces** se conservan íntegros los bloques de widgets, columnas de contacto, enlaces de transparencia, derechos reservados y sellos NORTIC preexistentes del tema,
    - **Y** ningún estilo del Home altera el diseño o visibilidad del Footer.

---

### HU-02: Hero Principal y Carrusel de Noticias Destacadas
**Como** ciudadano o servidor municipal que visita la portada,  
**Quiero** visualizar una noticia de alto impacto con fotografía, titular, metadatos claros y controles de navegación,  
**Para** enterarme de las principales disposiciones y acuerdos del organismo rector de los municipios.

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 2.1: Visualización en Desktop (>= 1024px)**
    - **Dado** que existen diapositivas configuradas o entradas publicadas,
    - **Cuando** la página carga en una pantalla de escritorio (ej. 1440px),
    - **Entonces** el Hero se despliega en un contenedor de altura entre 380px y 560px con imagen de fondo cubierta y gradiente de alto contraste (`gov-blue-dark`),
    - **Y** presenta los badges temáticos ("Destacado Oficial", fecha con icono, categoría), titular en `headline-xl` (40px, máx. 2 líneas clamp), botón "Leer Noticia Completa" y controles circulares de paginación ("Anterior", "Siguiente" e indicador "01 / XX").
  - **Escenario 2.2: Adaptación en Móvil (< 768px)**
    - **Dado** que el usuario accede desde un dispositivo móvil (ej. 375px a 430px),
    - **Cuando** se visualiza el Hero,
    - **Entonces** la altura del contenedor se ajusta a 400px con tipografía de titular en `headline-lg-mobile` (18px, máx. 3 líneas clamp),
    - **Y** los controles de navegación y el botón de acción se ubican en una barra inferior compacta con objetivos táctiles de al menos 44x44px.
  - **Escenario 2.3: Operabilidad y accesibilidad del carrusel**
    - **Dado** que el carrusel contiene 2 o más diapositivas,
    - **Cuando** un usuario navega mediante teclado (Tab + Enter/Espacio) o pulsa los botones de avance/retroceso,
    - **Entonces** la diapositiva cambia en pantalla, el indicador de posición textual actualiza su estado con `aria-live="polite"`, y no se produce salto de foco inesperado ni desbordamiento horizontal.
  - **Escenario 2.4: Comportamiento ante contenido vacío**
    - **Dado** que no existen entradas publicadas ni diapositivas configuradas en el Customizer,
    - **Cuando** se renderiza la portada,
    - **Entonces** la sección Hero se omite limpiamente sin mostrar contenedores vacíos, iconos rotos ni textos por defecto sin sentido.

---

### HU-03: Franja de Cifras Clave del Fortalecimiento Local (Integración Oficial)
**Como** representante de gobierno local o ciudadano veedor,  
**Quiero** visualizar las cifras consolidadas de la administración local (158 municipios, 235 distritos municipales y métricas territoriales) articuladas con el portal oficial del Estado,  
**Para** constatar datos oficiales, actualizados y auditables del sistema municipal dominicano.

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 3.1: Presentación en Desktop (4 columnas)**
    - **Dado** que la franja de estadísticas está activa con los datos oficiales,
    - **Cuando** se visualiza en pantalla de escritorio (>= 1024px),
    - **Entonces** se muestran 4 tarjetas en una fila horizontal sobre fondo `primary-container` (`#002d5d`), cada una con su icono institucional, badge de cobertura, cifra destacada (40px) y descripción técnica,
    - **Y** el encabezado del bloque incluye la atribución y enlace de verificación hacia `municipalidadentusmanos.gob.do`.
  - **Escenario 3.2: Presentación en Móvil (Matriz 2x2)**
    - **Dado** que la franja de estadísticas está activa,
    - **Cuando** se visualiza en un dispositivo móvil (< 768px),
    - **Entonces** las tarjetas se reorganizan en una cuadrícula de 2 columnas por 2 filas (`grid-cols-2 gap-2.5`),
    - **Y** el tamaño de los números se escala a 26px manteniendo la legibilidad de las etiquetas y contraste WCAG AA.
  - **Escenario 3.3: Articulación y fuente de datos externa oficial**
    - **Dado** que los datos de gobiernos locales provienen de `municipalidadentusmanos.gob.do`,
    - **Cuando** el usuario pulsa en el enlace de fuente o verificación oficial de las cifras,
    - **Entonces** es dirigido a `https://municipalidadentusmanos.gob.do` en una nueva pestaña con atributos de seguridad (`target="_blank" rel="noopener noreferrer"`).
  - **Escenario 3.4: Resiliencia ante indisponibilidad de datos en línea**
    - **Dado** que el servicio en línea de la fuente externa experimenta contingencia o no responde,
    - **Cuando** se compila o sirve la portada en WordPress,
    - **Entonces** se muestran los últimos datos oficiales validados en caché/opciones del tema con indicación clara de la fuente, sin generar errores visibles, tiempos de espera bloqueantes ni caída del renderizado del sitio.

---

### HU-04: Servicios Clave a Gobiernos Locales (CPT `service`)
**Como** alcalde, tesorero o servidor público municipal,  
**Quiero** acceder rápidamente a los servicios fundamentales que ofrece la LMD (asistencia técnica, capacitación ICAM, asesoría legal y SISMAP),  
**Para** iniciar trámites, solicitar soporte técnico o inscribirme en programas de formación.

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 4.1: Despliegue de tarjetas en Desktop**
    - **Dado** que existen servicios publicados bajo el CPT `service`,
    - **Cuando** la página carga en pantalla de escritorio (>= 1024px),
    - **Entonces** se muestra una cuadrícula de hasta 4 columnas con las tarjetas de servicio, incorporando contenedor de icono estilizado, título del servicio (`headline-sm`), extracto descriptivo y enlace "Solicitar apoyo / Más detalles" que redirige a la URL real del servicio,
    - **Y** el encabezado muestra el botón "Ver catálogo" que apunta al archivo oficial de `/servicios/`.
  - **Escenario 4.2: Cuadrícula 2x2 en Móvil**
    - **Dado** que existen servicios publicados,
    - **Cuando** la página se visualiza en móvil (< 768px),
    - **Entonces** la sección se estructura en una cuadrícula de 2 columnas por 2 filas (`grid-cols-2 gap-2.5`) tal como define la maqueta móvil de Stitch,
    - **Y** cada tarjeta conserva su icono (40x40px), título legible en 13px y enlace de acción con área de toque de al menos 44px de altura.
  - **Escenario 4.3: Menos de 4 servicios publicados**
    - **Dado** que solo existen 1, 2 o 3 servicios publicados en WordPress,
    - **Cuando** se renderiza la sección,
    - **Entonces** se muestran únicamente los servicios reales existentes sin inventar tarjetas de relleno ni mostrar enlaces muertos `#`.

---

### HU-05: Directorio Nacional de Gobiernos Locales y Visor Geográfico SIG
**Como** ciudadano, investigador o funcionario municipal,  
**Quiero** acceder al Directorio Nacional de Gobiernos Locales integrado con el portal oficial `municipalidadentusmanos.gob.do` y explorar el mapa territorial de la LMD,  
**Para** consultar autoridades, ayuntamientos y proyectos de infraestructura en cada provincia y municipio del país.

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 5.1: Composición de 12 columnas en Desktop**
    - **Dado** que el usuario accede desde escritorio (>= 1024px),
    - **Cuando** visualiza la sección de Directorio y Mapa,
    - **Entonces** se despliega una tarjeta contenedora dividida en 12 columnas: 5 columnas a la izquierda con el panel del Directorio Nacional (`#003660`) con acceso/búsqueda articulada al portal oficial `municipalidadentusmanos.gob.do`, y 7 columnas a la derecha con el visor geográfico interactivo de la LMD, badges de capas y botón "Abrir Visor SIG Completo".
  - **Escenario 5.2: Flujo apilado y anclaje en Móvil**
    - **Dado** que el usuario accede desde móvil (< 768px),
    - **Cuando** visualiza la sección,
    - **Entonces** los elementos se apilan verticalmente en el siguiente orden:
      1. Tarjeta del Directorio Nacional (`#002d5d`) con enlace al portal oficial `municipalidadentusmanos.gob.do`.
      2. Enlace en el pie de la tarjeta "¿Prefieres la vista geográfica? Ver Mapa Interactivo" con ancla `#visor-mapa`.
      3. Contenedor del Visor SIG (identificador `#visor-mapa`, altura de 256px) con leyenda informativa y botón de acceso al visor.
    - **Y** al pulsar "Ver Mapa Interactivo", la pantalla se desplaza suavemente hasta el visor geográfico sin recargar la página.
  - **Escenario 5.3: Articulación directa con el portal oficial**
    - **Dado** que el Directorio se articula con `municipalidadentusmanos.gob.do`,
    - **Cuando** el usuario interactúa con el botón de consulta o búsqueda del directorio municipal,
    - **Entonces** es conducido de forma transparente y directa al portal oficial `municipalidadentusmanos.gob.do` (con los parámetros o ruta que correspondan a la búsqueda de ayuntamientos), garantizando 0 enlaces rotos (`#`) y 0 páginas 404 locales.
  - **Escenario 5.4: Enlace configurable del Visor SIG**
    - **Dado** que el visor geográfico posee URL institucional configurada en el Personalizador (`lmd_home_map_url`),
    - **Cuando** el usuario pulsa "Abrir Visor SIG Completo",
    - **Entonces** se abre la URL del visor oficial en una nueva pestaña con atributos seguros.

---

### HU-06: Portal de Transparencia, Rendición de Cuentas y Datos Abiertos
**Como** ciudadano interesado en la gestión pública y la legalidad,  
**Quiero** acceder a los 4 pilares de transparencia (SAIP, Presupuesto/Finanzas, Compras DGCP y Datos Abiertos OGTIC) con sus certificaciones,  
**Para** ejercer mi derecho constitucional de libre acceso a la información pública (Ley 200-04).

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 6.1: Cuadrícula de 4 Pilares en Desktop**
    - **Dado** que se ingresa desde pantalla de escritorio (>= 1024px),
    - **Cuando** se visualiza la sección sobre fondo azul institucional (`#0A2540`),
    - **Entonces** se despliegan en 4 columnas los 4 pilares: SAIP, Presupuesto y Ejecución, Compras y Contrataciones, y Datos Abiertos,
    - **Y** cada tarjeta presenta icono dedicado, tag institucional (SAIP, FINANZAS, DGCP, OGTIC), descripción de contenidos y enlace directo ("Iniciar solicitud", "Ver balances", "Consultar procesos", "Explorar catálogo").
  - **Escenario 6.2: Adaptación 2x2 en Móvil**
    - **Dado** que se ingresa desde dispositivo móvil (< 768px),
    - **Cuando** se renderiza la sección de Transparencia,
    - **Entonces** los 4 pilares se organizan en una cuadrícula compacta de 2 columnas (`sm:grid-cols-2 gap-2.5`),
    - **Y** los enlaces de acción conservan contraste superior a 4.5:1 y dimensiones accesibles al tacto.
  - **Escenario 6.3: Integración de insignias oficiales (DIGEIG y Ley 200-04)**
    - **Dado** que la LMD cuenta con evaluación de transparencia,
    - **Cuando** se carga la sección,
    - **Entonces** se muestran las insignias oficiales ("CUMPLIMIENTO 100%", "LEY 200-04" y sello DIGEIG A+) en formato texto/SVG nativo con marcado semántico.

---

### HU-07: Sala de Prensa y Actualidad Municipal (Noticias)
**Como** periodista o ciudadano interesado en la actualidad,  
**Quiero** consultar las noticias más recientes publicadas por la LMD con sus fechas, categorías e imágenes de prensa,  
**Para** mantenerme informado sobre eventos, asambleas y proyectos locales.

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 7.1: Grid de 4 columnas en Desktop**
    - **Dado** que existen al menos 4 entradas publicadas en WordPress,
    - **Cuando** se visualiza la sección de Noticias en escritorio (>= 1024px),
    - **Entonces** se presentan 4 tarjetas en cuadrícula horizontal, cada una con imagen de portada (proporción 16:9, carga diferida `lazy`), badge con la categoría principal, fecha de publicación formateada, titular truncado a 3 líneas (`line-clamp-3`), extracto truncado a 2 líneas y botón "Leer más" con enlace al permalink.
  - **Escenario 7.2: Feed vertical en Móvil**
    - **Dado** que existen entradas publicadas,
    - **Cuando** se visualiza la sección en móvil (< 768px),
    - **Entonces** las 4 noticias se despliegan en una lista vertical apilada (`space-y-3.5`) tipo feed de prensa,
    - **Y** cada tarjeta presenta imagen completa de ancho relativo (altura 176px), metadatos legibles y enlace de lectura al pie con separador sutil.
  - **Escenario 7.3: Enlace general a archivo de noticias**
    - **Dado** que está configurada la página de entradas de WordPress (`page_for_posts`),
    - **Cuando** el usuario pulsa "Ver todas las noticias",
    - **Entonces** es redirigido a la URL configurada de noticias. Si no está configurada, el enlace apunta al archivo general de entradas sin usar `#`.
  - **Escenario 7.4: Manejo de entradas sin imagen destacada**
    - **Dado** que una entrada publicada no dispone de imagen destacada,
    - **Cuando** se renderiza su tarjeta,
    - **Entonces** se muestra un contenedor neutro institucional con el logo o isotipo de la LMD sin deformar la retícula ni romper el layout.

---

### HU-08: Bloque de Agenda Institucional Administrable y Mesa de Ayuda Dinámica
**Como** servidor público municipal que requiere capacitación o asistencia técnica,  
**Quiero** consultar las fechas de las próximas asambleas/talleres gestionados desde el panel y acceder a los canales de la Mesa de Ayuda con botón de tickets configurable,  
**Para** programar mi participación en eventos institucionales y levantar incidencias o solicitar apoyo técnico en el canal oficial correspondiente.

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 8.1: Composición 7/5 en Desktop con contenido administrable**
    - **Dado** que el usuario accede desde pantalla de escritorio (>= 1024px),
    - **Cuando** visualiza este bloque,
    - **Entonces** se despliega una cuadrícula de 12 columnas: 7 columnas para "Agenda de Capacitación y Asambleas" con el listado dinámico de eventos, y 5 columnas para la tarjeta "Mesa de Ayuda a los Gobiernos Locales" con teléfonos de soporte, enlace a WhatsApp y botón dinámico para radicación de tickets.
  - **Escenario 8.2: Apilado vertical en Móvil con enlaces directos**
    - **Dado** que el usuario accede desde móvil (< 768px),
    - **Cuando** visualiza este bloque,
    - **Entonces** la tarjeta de Agenda se muestra primero en formato vertical y, a continuación, la tarjeta de Mesa de Ayuda en ancho completo,
    - **Y** los números telefónicos tienen enlace nativo `tel:` y el WhatsApp enlace directo `https://wa.me/`, permitiendo contacto inmediato con un solo toque.
  - **Escenario 8.3: Gestión de $n$ eventos desde el Personalizador de WordPress**
    - **Dado** que el administrador del sitio ingresa al Personalizador (Theme Customizer),
    - **Cuando** accede a la sección de configuración de Agenda del Home,
    - **Entonces** dispone de controles para cargar y administrar $n$ eventos (permitiendo añadir nuevos eventos con sus campos: fecha/mes-día, título, y ubicación o URL de enlace),
    - **Y** los eventos registrados se renderizan ordenadamente en la tarjeta de Agenda respetando la jerarquía visual institucional.
  - **Escenario 8.4: Configuración dinámica de la URL de tickets en el Personalizador**
    - **Dado** que el administrador necesita apuntar el botón de tickets a un canal o plataforma específica,
    - **Cuando** configura el campo de URL de ticket en el Personalizador de WordPress (`lmd_helpdesk_ticket_url`),
    - **Entonces** el botón "Crear Ticket de Asistencia Técnica" / "Solicitar Soporte" adopta dinámicamente esa URL como destino,
    - **Y** si la URL es externa, se renderiza con `target="_blank"` y `rel="noopener noreferrer"`.
  - **Escenario 8.5: Fallback ante ausencia de eventos o URL de tickets**
    - **Dado** que no se han registrado eventos en el Personalizador,
    - **Cuando** se visualiza la portada,
    - **Entonces** la Agenda despliega un aviso institucional neutro ("Próximamente nuevas convocatorias y talleres") o se ajusta el layout manteniendo la simetría con la Mesa de Ayuda,
    - **Y** si el campo de URL de tickets no ha sido completado, el botón redirige por defecto a la página de contacto oficial del portal sin emitir enlaces `#`.

---

### HU-09: Preservación de Contenidos Editoriales Preexistentes
**Como** administrador editorial del portal de la LMD,  
**Quiero** que los contenidos preexistentes administrados por Customizer (Secciones Destacadas) y CPT (Testimonios) no se pierdan ni queden inaccesibles,  
**Para** garantizar la continuidad del portal y preservar el trabajo editorial previo aprobado por la institución.

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 9.1: Compatibilidad con CPT Testimonial**
    - **Dado** que existe un testimonio publicado bajo el CPT `testimonial`,
    - **Cuando** se compila la portada de WordPress,
    - **Entonces** el testimonio se integra armónicamente en el flujo de la página respetando los tokens de diseño (`#F4F6F9`, tipografía DM Sans, comilla editorial estilizada y atribución de cargo), sin ser eliminado por no figurar en el mockup estático de Stitch.
  - **Escenario 9.2: Conservación de opciones del Customizer**
    - **Dado** que el sitio tiene configurados títulos, textos y enlaces en las opciones `lmd_home_*`,
    - **Cuando** se aplique la nueva adaptación,
    - **Entonces** ninguna opción guardada en base de datos es eliminada o sobrescrita arbitrariamente.

---

### HU-10: Coherencia de Diseño Visual, Tokens y Accesibilidad WCAG
**Como** ciudadano con diversas condiciones de acceso y dispositivos,  
**Quiero** que la interfaz cumpla con estándares de legibilidad, contraste cromático, jerarquía tipográfica y adaptación fluida,  
**Para** navegar de forma cómoda y accesible tanto en teléfonos inteligentes como en pantallas de alta resolución.

- **Prioridad MoSCoW:** MUST.
- **Criterios de Aceptación:**
  - **Escenario 10.1: Tipografía y jerarquía**
    - **Dado** el sistema de diseño de la LMD (`DESIGN.md`),
    - **Cuando** se renderizan los textos de la portada,
    - **Entonces** se emplea la tipografía DM Sans con la escala definida: titulares mayores entre 28px (móvil) y 40px (desktop), subtítulos de 18-20px, cuerpo de texto en 14-16px y etiquetas compactas en 11-12px.
  - **Escenario 10.2: Contraste y objetivos táctiles**
    - **Dado** el estándar WCAG 2.1 AA / NORTIC A3,
    - **Cuando** se evalúa el contraste cromático de textos sobre fondos azul marino (`#002D5D`), rojo (`#CE1126`), gris (`#F4F6F9`) o blanco (`#FFFFFF`),
    - **Entonces** el ratio de contraste es como mínimo de 4.5:1 para texto normal y 3:1 para texto grande y elementos de interfaz,
    - **Y** todos los enlaces interactivos y botones en vista móvil poseen una zona táctil mínima de 44x44px.
  - **Escenario 10.3: Resistencia al desbordamiento en anchos reducidos**
    - **Dado** un dispositivo con ancho de pantalla de 320px o zoom del 200%,
    - **Cuando** se recorre todo el contenido de la portada,
    - **Entonces** no se genera barra de desplazamiento horizontal ni recorte de textos o botones.

---

## 4. Prioridad MoSCoW Consolidada

| Prioridad | Historias / Módulos Comprendidos |
|---|---|
| **MUST** | **HU-01:** Conservación intacta de Header y Footer originales (padre e hijo).<br>**HU-02:** Hero principal y carrusel de noticias destacadas responsive.<br>**HU-03:** Franja de cifras clave del impacto territorial (integrada con `municipalidadentusmanos.gob.do`).<br>**HU-04:** Servicios clave alimentados por CPT `service` (Desktop 4 cols vs Móvil 2x2).<br>**HU-05:** Directorio Nacional de Gobiernos Locales (`municipalidadentusmanos.gob.do`) y Visor Geográfico SIG.<br>**HU-06:** Portal de Transparencia y Datos Abiertos (4 pilares institucionales).<br>**HU-07:** Sala de prensa y noticias (Desktop grid 4 cols vs Móvil feed vertical apilado).<br>**HU-08:** Agenda institucional administrable ($n$ eventos en Customizer) y Mesa de Ayuda con URL de tickets configurable.<br>**HU-09:** Preservación de testimonios (CPT) y destacados preexistentes.<br>**HU-10:** Cumplimiento de tokens de diseño, tipografía DM Sans y accesibilidad WCAG AA. |
| **SHOULD** | Enriquecimiento visual de microinteracciones en las transiciones entre pestañas o filtros de las noticias. |
| **COULD** | **HU-08 (Extensión):** Filtrado dinámico de eventos por categoría (asambleas, capacitaciones, talleres regionales). |
| **WON'T** | Modificar Header o Footer del tema padre o hijo.<br>Incorporar barra dock fija inferior en móvil.<br>Crear un sistema gestor de tickets o CRM interno dentro de WordPress (se enlaza mediante URL configurable en Customizer).<br>Crear una base de datos local relacional paralela de municipios (se articula con `municipalidadentusmanos.gob.do`).<br>Copiar scripts externos de Tailwind CDN en producción de WordPress. |

---

## 5. Fuera de Alcance

1. **Alteración del Header o Footer:** Queda expresamente prohibido modificar el código de `header.php`, `footer.php`, sus scripts o estilos en los temas padre e hijo. Las versiones de cabecera y pie contenidas en `.desing-system` solo tienen carácter referencial en cuanto a paleta institucional, pero el marco existente es intocable.
2. **Navegación inferior (Dock móvil):** No se implementará el menú flotante inferior que figura en algunos mockups móviles de Stitch; la navegación móvil se rige por el menú institucional del tema original.
3. **Páginas interiores completas:** El alcance está restringido a la portada (`front-page.php` y partials asociados). Las páginas interiores (Sobre Nosotros, Servicios catálogo, Transparencia, Datos Abiertos, Noticias y Contacto) se abordarán en sus respectivas fases según las directrices aprobadas previamente.
4. **Desarrollo de un SIG o base de datos de municipios desde cero:** No se creará una base de datos relacional nueva ni CPTs complejos de municipios en esta feature. Los datos territoriales y el directorio se articulan directamente con la plataforma en línea `municipalidadentusmanos.gob.do` y con el visor SIG oficial de la LMD.
5. **Motor de Ticketing interno en WordPress:** El botón de tickets de la Mesa de Ayuda no procesará formularios ni tickets dentro de la base de datos de WordPress; se configura como un enlace dinámico en el Personalizador que apunta al sistema o canal de soporte oficial designado por la institución.

---

## 6. Métricas de Éxito

1. **Fidelidad Estructural (100%):**
   - En pantallas >= 1024px: Las secciones de Servicios, Noticias y Transparencia presentan cuadrículas de 4 columnas horizontales; la sección Directorio/SIG y Agenda/Mesa de Ayuda respetan las proporciones de 12 columnas (5/7 y 7/5 respectivamente).
   - En pantallas < 768px: Servicios y Transparencia se presentan en cuadrícula 2x2; Noticias se despliega en feed vertical apilado; Directorio y Mapa se apilan con anclaje funcional `#visor-mapa`.
2. **Cero Regresiones en Header y Footer:**
   - Verificación automatizada y visual de que el hash o estructura de `header.php` y `footer.php` en ambos temas no se altera.
3. **Calidad de Enlaces y Contenido (100%):**
   - 0 enlaces apuntando a `#` o URLs rotas en el contenido publicado del Home.
   - 100% de las tarjetas de servicios y noticias provienen de registros publicados reales en WordPress.
   - Directorio y cifras vinculados verificadamente a `municipalidadentusmanos.gob.do`.
4. **Capacidad de Gestión Editorial:**
   - Capacidad comprobada en el Personalizador de WordPress para añadir, editar o remover $n$ eventos de agenda y configurar la URL de tickets de soporte sin modificar código PHP.
5. **Accesibilidad y Rendimiento:**
   - 0 desbordamientos horizontales a 320px de ancho viewport.
   - Contraste cromático >= 4.5:1 en textos estándar sobre fondos corporativos.
   - Puntuación de Accesibilidad en Lighthouse >= 90 en la portada.

---

## 7. Decisiones de Negocio y Acuerdos Aprobados (Cierre de Preguntas Abiertas)

Las 4 inquietudes iniciales planteadas al dueño han sido resueltas y formalizadas con los siguientes acuerdos definitivos:

1. **Datos de Gobiernos Locales y Cifras Territoriales (Sección 2 y HU-03):**  
   - **Acuerdo:** Las cifras de impacto municipal (158 municipios, 235 distritos, etc.) y la articulación de datos territoriales se integran y obtienen en línea desde el portal oficial del Estado: `municipalidadentusmanos.gob.do`, incluyendo su respectiva atribución y enlace de verificación.  
   - **Estado:** CERRADA Y APROBADA.

2. **Directorio Nacional de Gobiernos Locales (Sección 4 y HU-05):**  
   - **Acuerdo:** El bloque del Directorio se articula con el portal oficial `municipalidadentusmanos.gob.do`. La acción de consulta y búsqueda conduce al usuario de forma verificada a la fuente oficial externa para la información de ayuntamientos, complementando el acceso al visor territorial SIG de la LMD.  
   - **Estado:** CERRADA Y APROBADA.

3. **Mesa de Ayuda y Botón de Tickets (Sección 7 y HU-08):**  
   - **Acuerdo:** Se incorpora un campo de configuración en el Personalizador de WordPress (Theme Customizer) para gestionar de forma dinámica la URL o tipo de enlace del botón de tickets / solicitud de soporte técnico.  
   - **Estado:** CERRADA Y APROBADA.

4. **Agenda de Eventos (Sección 7 y HU-08):**  
   - **Acuerdo:** Se incorpora soporte en el Personalizador de WordPress para cargar y administrar $n$ eventos de agenda (con opción para añadir eventos con campos: fecha, título, ubicación/enlace).  
   - **Estado:** CERRADA Y APROBADA.

**Preguntas Abiertas Pendientes:** Ninguna. Todas las decisiones de negocio han quedado solventadas y aprobadas.

---

**Estado:** Especificación APROBADA por el dueño con los acuerdos definitivos. Lista para UX Designer y Arquitectura (ADR).
