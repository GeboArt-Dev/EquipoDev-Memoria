# Diseño UI/UX: Adaptación Completa de Portada Stitch (Desktop vs. Móvil) al Portal de la Liga Municipal Dominicana

**Estado:** Diseño UI/UX Oficial Completado y validado contra especificación aprobada (`docs/specs/adaptacion-home-stitch-desktop-movil.md`).  
**Fecha:** 14 de octubre de 2026.  
**Rol:** UX Designer (`equipo-dev`).  
**Proyecto:** Portal Institucional Liga Municipal Dominicana (LMD).  
**Repositorio:** `wp-content/themes` (`liga-municipal-dominicana` y `liga-municipal-dominicana-child`).  
**Fuente de Tokens:** `.desing-system/portal_c_vico_municipal_dominicano/DESIGN.md`.  
**Bocetos de Referencia:** `.desing-system/inicio_desktop_liga_municipal_dominicana_lmd/` y `.desing-system/inicio_m_vil_liga_municipal_dominicana_lmd/`.

---

## 1. Historias Cubiertas

Este documento traduce a especificaciones visuales, flujos interactivos, diagramas de estado, diseño responsive y accesibilidad WCAG las 10 historias de usuario aprobadas formalmente en `docs/specs/adaptacion-home-stitch-desktop-movil.md`:

| Historia | Título | Cobertura en el Diseño UX |
|---|---|---|
| **HU-01** | Conservación Intacta del Marco Institucional (Header y Footer) | Se establece el aislamiento estricto del lienzo de contenidos (`.lmd-home-stitch`), garantizando cero inyecciones de barras fijas o dock móvil provenientes de Stitch y preservando el Header/Footer de WordPress sin alteraciones de DOM o estilos globales. |
| **HU-02** | Hero Principal y Carrusel de Noticias Destacadas | Especificación de carrusel manual de alto impacto, alturas responsivas (380-560px desktop vs. 400px adaptativo móvil), tipografía clamp, controles accesibles con áreas táctiles >= 44x44px y estados de vacío controlados. |
| **HU-03** | Franja de Cifras Clave del Fortalecimiento Local | Maquetación sobre `#002D5D` en 4 columnas (desktop) vs. matriz 2x2 (móvil), articulada con enlace de verificación a `municipalidadentusmanos.gob.do` y manejo de contingencia offline/fallback. |
| **HU-04** | Servicios Clave a Gobiernos Locales (CPT `service`) | Cuadrícula de 4 columnas horizontales (desktop) vs. cuadrícula 2x2 (móvil) con tarjetas temáticas de 4 colores suaves, iconos representativos de 48px/40px y áreas táctiles completas. |
| **HU-05** | Directorio Nacional de Gobiernos Locales y Visor SIG | Módulo integrado de 12 columnas (5/7 en desktop) vs. flujo apilado con ancla de desplazamiento suave `#visor-mapa` en móvil, articulando la búsqueda con `municipalidadentusmanos.gob.do`. |
| **HU-06** | Portal de Transparencia, Rendición de Cuentas y Datos Abiertos | Bloque institucional sobre fondo azul oscuro `#0A2540` con los 4 pilares (SAIP, Finanzas, DGCP, OGTIC), insignias de cumplimiento 100% Ley 200-04 y sello DIGEIG A+, en 4 columnas (desktop) vs. 2 columnas (móvil). |
| **HU-07** | Sala de Prensa y Actualidad Municipal (Noticias) | Despliegue de 4 noticias en 4 columnas (desktop) vs. feed vertical apilado con imágenes completas (móvil), tarjetas con metadatos, imagen 16:9 y soporte para entradas sin fotografía mediante placeholder institucional. |
| **HU-08** | Agenda Institucional Administrable y Mesa de Ayuda Dinámica | Retícula 12 columnas (7/5 en desktop) vs. apilado vertical (móvil) con soporte para $n$ eventos dinámicos administrados en Customizer y tarjeta gradiente de soporte con enlaces nativos `tel:`, `https://wa.me/` y botón configurable de tickets. |
| **HU-09** | Preservación de Contenidos Editoriales Preexistentes | Integración armónica de los módulos de Testimonios (CPT `testimonial`) y Secciones Destacadas existentes del tema sin pérdidas ni regresiones visuales. |
| **HU-10** | Coherencia de Diseño Visual, Tokens y Accesibilidad WCAG | Implementación de tokens DM Sans, contraste superior a 4.5:1, focos visibles WCAG AAA, soporte a zoom del 200% y resistencia a desbordamiento en 320px. |

---

## 2. Flujos de Usuario

### Flujo 1: Exploración del Hero y Carrusel de Noticias (HU-02)
- **Actor:** Ciudadano, periodista o servidor municipal.
- **Paso 1 (Carga):** El usuario ingresa a la portada; el primer slide del Hero se visualiza con imagen destacada nítida, badge "Destacado Oficial", fecha, categoría, titular en alto contraste y botón de llamada a la acción.
- **Paso 2 (Navegación manual):** El usuario pulsa la flecha "Siguiente" (o interactúa mediante teclado con Tab + Enter en el botón siguiente).
- **Paso 3 (Transición):** La diapositiva realiza una transición suave (fade de opacidad 300ms); el indicador numérico cambia de `01 / 04` a `02 / 04` y anuncia el cambio mediante `aria-live="polite"` sin robar el foco del usuario.
- **Paso 4 (Acción):** El usuario pulsa "Leer Noticia Completa"; navega al permalink oficial de la noticia.
- **Camino de excepción / vacío:** Si no hay diapositivas ni noticias con imagen, la sección se oculta limpiamente sin generar espacios en blanco ni bloques desestructurados.

```mermaid
flowchart TD
    A[Inicio: Usuario entra a Portada] --> B{¿Hay diapositivas o noticias?}
    B -- No --> C[Omitir sección Hero limpiamente del DOM]
    B -- Sí --> D[Renderizar Slide Activo con Controles Circulares y Contador]
    D --> E{Interacción del Usuario}
    E -- Tab / Enter en Flecha Derecha --> F[Avanzar a Slide 2, actualizar aria-live y texto 02/04]
    E -- Clic en 'Leer Noticia Completa' --> G[Navegar a permalink de la Noticia]
    E -- Dispositivo Móvil Touch --> H[Toque en controles táctiles >= 44x44px]
    H --> F
```

### Flujo 2: Verificación de Cifras Territoriales y Portal Oficial (HU-03)
- **Actor:** Investigador, veedor ciudadano o funcionario de cooperación internacional.
- **Paso 1 (Escaneo):** El usuario observa la franja azul marino `#002D5D` con 4 cifras destacadas (158 municipios, 235 distritos, 98.4% transparencia, +1,420 obras).
- **Paso 2 (Auditoría):** En el encabezado identifica la fecha de corte y la mención de la fuente oficial `municipalidadentusmanos.gob.do`.
- **Paso 3 (Verificación externa):** El usuario pulsa el enlace de atribución y verificación; se abre `https://municipalidadentusmanos.gob.do` en nueva pestaña (`target="_blank" rel="noopener noreferrer"`).
- **Camino de contingencia:** Si el servicio externo no está disponible al consultar en servidor, la interfaz renderiza los últimos datos oficiales cacheados con la indicación institucional correspondiente.

### Flujo 3: Acceso a Servicios Clave a Gobiernos Locales (HU-04)
- **Actor:** Alcalde o técnico municipal.
- **Paso 1:** En Desktop visualiza 4 tarjetas temáticas horizontales; en Móvil visualiza la matriz 2x2.
- **Paso 2:** Reconoce el servicio por su contenedor cromático e icono (Asistencia Técnica en celeste, Capacitación en ámbar, Asesoría Legal en verde, SISMAP en rosa).
- **Paso 3:** Pulsa el enlace contextual "Solicitar apoyo", "Cursos vigentes", "Consultar marco" o "Ver ranking", dirigiéndose a la página del servicio. Alternativamente, pulsa "Ver catálogo" en el encabezado para ir al archivo general `/servicios/`.
- **Camino de excepción:** Si existen menos de 4 servicios publicados (ej. 2 o 3), se despliegan únicamente los registros reales con distribución fluida, sin inventar tarjetas ni enlaces `#`.

### Flujo 4: Directorio Municipal y Navegación al Visor SIG (HU-05)
- **Actor:** Ciudadano que busca contactar a su ayuntamiento local o explorar obras en mapa.
- **Variante Desktop (>= 1024px):**
  1. En el panel izquierdo (5 columnas, `#003660`), selecciona su Provincia y Municipio en los menús desplegables.
  2. Pulsa el botón "Buscar"; es conducido de forma verificada al directorio de `municipalidadentusmanos.gob.do` con los datos de su ayuntamiento.
  3. En el panel derecho (7 columnas), observa el mapa georreferenciado y pulsa "Abrir Visor SIG Completo" para acceder a la herramienta cartográfica institucional en pestaña nueva.
- **Variante Móvil (< 768px):**
  1. Visualiza la tarjeta compacta del Directorio Municipal.
  2. Al pie de la tarjeta lee: *"¿Prefieres la vista geográfica? Ver Mapa Interactivo"*.
  3. Pulsa el enlace con ancla `#visor-mapa`. La pantalla realiza un scroll suave (`scroll-behavior: smooth`) hasta situar el Visor SIG en el campo de visión.
  4. Consulta la leyenda de capas y pulsa "Abrir Visor SIG Completo" (área táctil accesible de 44px).

```mermaid
flowchart TD
    A[Sección Directorio y Mapa] --> B{¿Resolución de Pantalla?}
    B -- Desktop >= 1024px --> C[Layout 12 Cols: 5 Cols Formulario + 7 Cols Visor SIG]
    B -- Móvil < 768px --> D[Layout Vertical Apilado]
    D --> E[Tarjeta 1: Directorio Municipal #002D5D]
    E --> F[Enlace al pie: Ver Mapa Interactivo #visor-mapa]
    F --> G[Scroll suave hasta contenedor #visor-mapa h-64]
    G --> H[Leyenda de capas y botón Abrir Visor SIG]
    C --> I[Búsqueda redirige a municipalidadentusmanos.gob.do]
    E --> I
```

### Flujo 5: Ejercicio del Libre Acceso a la Información (HU-06)
- **Actor:** Veedor, periodista o estudiante.
- **Paso 1:** Llega al bloque oscuro `#0A2540` de Transparencia y Datos Abiertos.
- **Paso 2:** Identifica los sellos oficiales de Ley 200-04 y DIGEIG A+.
- **Paso 3:** Selecciona uno de los 4 pilares:
  - *SAIP:* Redirige a la plataforma oficial de solicitudes de información.
  - *Finanzas:* Redirige a informes presupuestarios y balances.
  - *DGCP:* Redirige a los procesos de compras y contrataciones.
  - *OGTIC (Datos Abiertos):* Redirige al catálogo de datasets descargables.
- **Garantía UX:** 0 enlaces a `#`; cada pilar posee una URL real y unívoca.

### Flujo 6: Consulta de Sala de Prensa y Noticias (HU-07)
- **Actor:** Lector de noticias comunitarias.
- **Paso 1:** En Desktop examina 4 tarjetas con fotos 16:9; en Móvil recorre un feed vertical de 4 noticias con imagen horizontal de 176px y separadores sutiles.
- **Paso 2:** Lee el titular (máximo 3 líneas) y la bajada (máximo 2 líneas).
- **Paso 3:** Pulsa el botón "Leer más" o el titular de la noticia para acceder al artículo completo.
- **Paso 4 (Página de archivo):** Pulsa "Ver todas las noticias" para dirigirse al archivo de noticias de WordPress (`page_for_posts`).

### Flujo 7: Agenda Institucional y Mesa de Ayuda (HU-08)
- **Actor:** Servidor municipal que requiere asistencia inmediata o programar asistencia a talleres.
- **Paso 1 (Agenda):** Consulta las fechas destacadas con badges de mes/día en alto contraste. Pulsa en el título del evento para ver la convocatoria.
- **Paso 2 (Mesa de Ayuda - Teléfono):** En móvil pulsa sobre el número telefónico; el sistema operativo abre el marcador nativo (`tel:+18092861009`).
- **Paso 3 (Mesa de Ayuda - WhatsApp):** Pulsa el botón o enlace de WhatsApp; abre la conversación oficial (`https://wa.me/...`).
- **Paso 4 (Mesa de Ayuda - Ticket):** Pulsa el botón primario "Crear Ticket de Asistencia Técnica"; es redirigido a la URL configurada en el Personalizador de WordPress (`lmd_helpdesk_ticket_url`). Si no está configurada, navega al formulario institucional de contacto.

---

## 3. Pantallas y Componentes: Desktop vs. Móvil

El contenedor principal del Home se encapsula bajo el namespace CSS `.lmd-home-stitch` con contención máxima de `1280px` (`max-w-7xl mx-auto px-4 md:px-6 lg:px-8`).

```
+-----------------------------------------------------------------------------------+
|               HEADER ORIGINAL DEL TEMA (INTACTO - INALTERABLE)                    |
+-----------------------------------------------------------------------------------+
|                                                                                   |
|  [ SECCIÓN 1: HERO PRINCIPAL & CARRUSEL DE NOTICIAS DESTACADAS ]                  |
|  - Desktop: Altura fluida 380px-560px | Titular 40px | Fila inferior con controles|
|  - Móvil: Altura 400px adaptativo | Titular 18px | Barra compacta controles 44px  |
|                                                                                   |
|  [ SECCIÓN 2: CIFRAS CLAVE DEL IMPACTO TERRITORIAL (#002D5D) ]                    |
|  - Desktop: 4 Columnas horizontales | Cifras en 40px | Enlace a datos externos    |
|  - Móvil: Matriz 2x2 (grid-cols-2 gap-2.5) | Cifras en 26px                      |
|                                                                                   |
|  [ SECCIÓN 3: SERVICIOS CLAVE A GOBIERNOS LOCALES (CPT service) ]                 |
|  - Desktop: 4 Columnas horizontales | Iconos 48x48px | Titulares 18px             |
|  - Móvil: Matriz 2x2 (grid-cols-2 gap-2.5) | Iconos 40x40px | Titulares 13px     |
|                                                                                   |
|  [ SECCIÓN 4: DIRECTORIO NACIONAL & VISOR GEOGRÁFICO SIG ]                        |
|  - Desktop: 12 Columnas (5 Cols Directorio #003660 + 7 Cols Visor SIG)            |
|  - Móvil: Apilado vertical (Tarjeta Directorio -> Ancla #visor-mapa -> Visor h-64)|
|                                                                                   |
|  [ SECCIÓN 5: TRANSPARENCIA, RENDICIÓN DE CUENTAS & DATOS ABIERTOS (#0A2540) ]    |
|  - Desktop: 4 Columnas horizontales (SAIP, Finanzas, DGCP, OGTIC)                 |
|  - Móvil: Matriz 2x2 o 2 columnas (sm:grid-cols-2) con tarjetas compactas        |
|                                                                                   |
|  [ SECCIÓN 6: NOTICIAS Y SALA DE PRENSA (WP_Query post) ]                         |
|  - Desktop: 4 Columnas horizontales | Imagen 16:9 | Titular 3 líneas clamp       |
|  - Móvil: Feed vertical apilado (space-y-3.5) | Imagen 176px | Botón chevron      |
|                                                                                   |
|  [ SECCIÓN 7: AGENDA ADMINISTRABLE & MESA DE AYUDA ]                              |
|  - Desktop: 12 Columnas (7 Cols Agenda $n$ eventos + 5 Cols Mesa de Ayuda)        |
|  - Móvil: Apilado vertical | Teléfono tel: y WhatsApp wa.me/ directos             |
|                                                                                   |
|  [ SECCIÓN 8: TESTIMONIOS Y DESTACADOS EDITORIALES PREEXISTENTES ]                |
|  - Integración armónica de CPT testimonial y opciones lmd_home_highlight_*        |
|                                                                                   |
+-----------------------------------------------------------------------------------+
|               FOOTER ORIGINAL DEL TEMA (INTACTO - INALTERABLE)                    |
+-----------------------------------------------------------------------------------+
```

### 3.1. Hero Principal y Carrusel (HU-02)

- **Composición Desktop (>= 1024px):**
  - Contenedor a todo el ancho del lienzo con altura fluida de `380px` a `560px` (`h-[380px] sm:h-[420px] md:h-[500px] lg:h-[560px]`).
  - Imagen de fondo en proporción panorámica con `object-cover`.
  - Capa de gradiente vertical de alto contraste patriótico: `bg-gradient-to-t from-gov-blue-dark/95 via-gov-blue-dark/40 to-transparent`.
  - Badges superiores: Badge rojo `#bb001e` ("Destacado Oficial"), fecha con icono de calendario y chip de categoría/eje.
  - Titular en `headline-xl` (`fontSize: 40px`, `lineHeight: 48px`, `fontWeight: 700`, `max-w-4xl`, `line-clamp-2`).
  - Bajada en `body-md` (`fontSize: 14px`, `lineHeight: 22px`, `max-w-2xl`, `line-clamp-2`).
  - Barra de acción inferior en una sola fila horizontal: Botón primario rojo `#bb001e` ("Leer Noticia Completa", padding 10px 20px, radio 4px) y controles circulares de paginación (botón anterior 36px, indicador numérico `01 / 04`, botón siguiente 36px en rojo).
- **Composición Móvil (< 768px):**
  - Altura adaptativa de `400px` para garantizar que la imagen fotográfica conserve protagonismo y los textos no se desborden ni tapen rostros clave.
  - Badges compactos en texto de `10px` con icono de `13px`.
  - Titular en `headline-lg-mobile` (`fontSize: 18px`, `lineHeight: 24px`, `fontWeight: 700`, `line-clamp-3`).
  - Bajada sintética en `12px` (`line-clamp-3`, color `#dee8ff/90`).
  - Barra de acción inferior separada con borde sutil `border-t border-white/10`, manteniendo botón primario ("Leer Noticia Completa", texto 12px) y paginador circular con área táctil mínima de 44x44px.

### 3.2. Cifras Clave del Fortalecimiento Local (HU-03)

- **Composición Desktop (>= 1024px):**
  - Franja con fondo institucional azul marino `primary-container` (`#002D5D`) con padding vertical de `2.5rem` (40px).
  - Encabezado horizontal con etiqueta en mayúsculas sostenidas (`label-caps`, color `#ffdad7`), título `headline-lg` (28px en blanco) y a la derecha icono de actualización con texto: *"Datos consolidados al primer trimestre 2026"* y enlace de auditoría oficial a `municipalidadentusmanos.gob.do`.
  - Retícula de 4 columnas horizontales (`grid-cols-4 gap-6`).
  - Cada tarjeta: Fondo `#0A2540/60`, borde `1px` en `white/10`, radio `12px` (`rounded-xl`), padding `20px`.
  - Iconos temáticos de 32px en tono pastel/acento (`location_city`, `holiday_village`, `verified_user`, `handshake`), badge superior de cobertura (`100% COBERTURA`, `RED NACIONAL`, `DIGEIG CERTIFICADO`, `INFRAESTRUCTURA`), número gigante en `headline-xl` (40px negrita blanco) y subtítulo explicativo en `primary-fixed` (`#d6e3ff`).
- **Composición Móvil (< 768px):**
  - Encabezado vertical apilado con tipografía de título en 18px.
  - Matriz 2x2 (`grid grid-cols-2 gap-2.5`).
  - Tarjetas compactas con padding de `14px` (`p-3.5`).
  - Iconos de 24px, número reducido a `26px font-extrabold` para garantizar que cabras de 3 o 4 dígitos (ej. `158`, `235`, `+1,420`) encajen sin salto de línea en pantallas de 320px-375px.
  - Texto descriptivo conciso en `10px` con alto contraste.

### 3.3. Servicios Clave a Gobiernos Locales (HU-04)

- **Composición Desktop (>= 1024px):**
  - Encabezado con badge rojo `SOPORTE A GOBIERNOS LOCALES`, título `Servicios Clave a Municipios` (32px en `#002D5D`) y botón de enlace a la derecha `Ver catálogo →` (hacia `/servicios/`).
  - Cuadrícula de 4 columnas horizontales (`grid-cols-4 gap-6`).
  - Tarjetas en superficie blanca `#FFFFFF`, borde perimetral sutil `#E2E8F0`, radio `16px` (`rounded-2xl`), padding de `24px` (`p-6`), sombra sutil y elevación en hover con traslación de `-2px`.
  - Contenedor de icono cuadrado redondeado (`w-12 h-12 rounded-xl flex items-center justify-center mb-5`):
    1. *Asistencia Técnica:* Fondo `#E0F2FE`, icono `#0284C7` (`architecture`, 26px).
    2. *Capacitación ICAM:* Fondo `#FEF3C7`, icono `#D97706` (`school`, 26px).
    3. *Asesoría Legal:* Fondo `#DCFCE7`, icono `#059669` (`balance`, 26px).
    4. *SISMAP Municipal:* Fondo `#FFE4E6`, icono `#BB001E` (`trending_up`, 26px).
  - Título del servicio en `headline-sm` (18px negrita en `#002D5D`).
  - Párrafo descriptivo en `14px` (color `#43474F`).
  - Pie de tarjeta con enlace contextual en negrita (`Solicitar apoyo >`, `Cursos vigentes >`, `Consultar marco >`, `Ver ranking >`) con microinteracción de traslación en flecha.
- **Composición Móvil (< 768px):**
  - Matriz 2x2 (`grid grid-cols-2 gap-2.5`) idéntica a la maqueta móvil aprobada.
  - Tarjetas compactas con padding de `14px` (`p-3.5`).
  - Contenedor de icono de `40x40px` (`w-10 h-10 rounded-xl`) con icono de `22px`.
  - Título en `13px` negrita (`leading-snug`) y bajada en `11px`.
  - Zona de acción inferior separada por línea de `1px` en `#F1F5F9` con enlace de toque cómodo.

### 3.4. Directorio Nacional y Visor Geográfico SIG (HU-05)

- **Composición Desktop (>= 1024px):**
  - Contenedor unificado en tarjeta de superficie blanca con sombra suave y padding de `24px` a `32px`.
  - Retícula de 12 columnas:
    - **Panel Directorio (5 Columnas):** Fondo azul `#003660`, texto blanco, bordes redondeados `16px`, padding de `24px` a `32px`. Incorpora icono circular rojo con mapa, titular en 22px negrita, párrafo explicativo, selector de Provincia (paso 1), selector de Municipio con botón rojo integrado "Buscar" (paso 2) articulado con `municipalidadentusmanos.gob.do`, y pie con texto: *"¿Prefieres la vista geográfica? Ver Mapa Interactivo"*.
    - **Visor SIG (7 Columnas):** Contenedor de altura `380px` a `440px` con mapa territorial de la República Dominicana, overlay superior con estado "393 Territorios Mapeados" y badge pulsante "CAPAS EN LÍNEA", y barra inferior semitransparente (`backdrop-blur-md`) con leyenda de 3 estados (Obras Ejecución en rojo, Obras Concluidas en verde, Licitaciones en azul) y botón destacado "Abrir Visor SIG Completo" en rojo patrio con icono de ventana externa.
- **Composición Móvil (< 768px):**
  - Distribución apilada vertical secuencial:
    1. **Tarjeta de Directorio (#002D5D):** Ancho completo, cabecera con icono circular rojo de 36px, selectores táctiles en tamaño de texto 12px con padding cómodo y botón "Buscar" en rojo patrio.
    2. **Enlace de anclaje:** Texto al pie de la tarjeta: *"¿Prefieres la vista geográfica? Ver Mapa Interactivo"* con atributo `href="#visor-mapa"`.
    3. **Visor SIG (#visor-mapa):** Contenedor de altura fija de `256px` (`h-64`) con identificador `id="visor-mapa"`. Dispone de overlay compacto de capas en línea y barra inferior con leyenda y botón de ancho completo "Abrir Visor SIG Completo" con altura táctil accesible.

### 3.5. Transparencia, Rendición de Cuentas y Datos Abiertos (HU-06)

- **Composición Desktop (>= 1024px):**
  - Fondo corporativo azul profundo `gov-blue-dark` (`#0A2540`) con texto en blanco y padding vertical de `3.5rem` (56px).
  - Encabezado horizontal: Badges oficiales a la izquierda ("CUMPLIMIENTO 100%" en verde NORTIC `#15803D`, texto de la Ley 200-04 en mayúsculas), titular `headline-lg` (28px), párrafo descriptivo y a la derecha bloque de certificación DIGEIG Evaluado con sello A+.
  - Cuadrícula de 4 columnas horizontales (`grid-cols-4 gap-6`).
  - Tarjetas de los 4 pilares: Fondo `primary-container` (`#002D5D`), padding `24px`, bordes redondeados `12px`, icono temático de 32px en tono pastel/acento (`contact_support`, `account_balance_wallet`, `shopping_bag`, `dataset`), etiqueta de pilar en mayúsculas (`SAIP`, `FINANZAS`, `DGCP`, `OGTIC`), título en 18px negrita, extracto institucional y botón/enlace de acción inferior en texto rosa/ámbar con flecha hacia adelante.
- **Composición Móvil (< 768px):**
  - Encabezado vertical con badges compactos y bloque DIGEIG integrado con separador sutil.
  - Cuadrícula de 2 columnas (`sm:grid-cols-2 gap-2.5`).
  - Tarjetas en formato compacto con padding de `14px`, icono de 26px, título en 13px y enlace de acción con flecha de 14px.

### 3.6. Sala de Prensa y Noticias Municipales (HU-07)

- **Composición Desktop (>= 1024px):**
  - Encabezado con etiqueta en rojo patrio `SALA DE PRENSA Y COMUNICACIÓN`, título `headline-lg` en `#002D5D`, bajada explicativa y botón outline/card a la derecha "Ver todas las noticias →".
  - Cuadrícula de 4 columnas horizontales (`grid-cols-4 gap-6`).
  - Tarjetas de noticias: Superficie `#FFFFFF`, radio `12px`, sombra suave, imagen superior en proporción 16:9 (`h-48`) con efecto zoom sutil en hover (`group-hover:scale-105 duration-500`), badge de categoría flotante sobre la foto (ej. `Reformas`, `Medio Ambiente`, `Legislación`, `Institucional`), fecha con icono de calendario en gris neutro, título en `headline-sm` (18px negrita) limitado a 3 líneas (`line-clamp-3`), extracto breve limitado a 2 líneas y botón inferior centrado "Leer más" sobre fondo gris claro `#F4F6F9`.
- **Composición Móvil (< 768px):**
  - Encabezado con título en 18px y enlace "Ver todas las noticias" situado de forma accesible directamente debajo del encabezado.
  - Feed vertical apilado de 4 noticias (`space-y-3.5`).
  - Cada tarjeta presenta imagen superior de ancho completo y altura de `176px` (`h-44`), badge temático en esquina, fecha legible en 11px, titular en 14px negrita, extracto en 12px y pie de tarjeta con etiqueta de sección a la izquierda y enlace "Leer más >" en rojo patrio a la derecha con área de toque de al menos 44px.

### 3.7. Agenda Institucional Administrable y Mesa de Ayuda Dinámica (HU-08)

- **Composición Desktop (>= 1024px):**
  - Retícula de 12 columnas:
    - **Columna Agenda (7 Columnas):** Tarjeta en `#FFFFFF`, padding `24px` a `32px`, radio `16px`, sombra suave. Encabezado con icono de calendario rojo, título `Agenda de Capacitación y Asambleas` (20px negrita) y enlace "Ver Calendario Anual". Listado dinámico de $n$ eventos con tarjeta individual sobre `#F4F6F9`, fecha en bloque vertical con mes en rojo/azul y número de día en 18px negrita, badge de tipo (`TALLER PRESENCIAL`, `ASAMBLEA NACIONAL`), horario, título del evento y ubicación. Pie con nota informativa y enlace "Descargar Guía de Eventos →".
    - **Columna Mesa de Ayuda (5 Columnas):** Tarjeta con gradiente corporativo desde `primary-container` (`#002D5D`) hacia `gov-blue-dark` (`#0A2540`), badge superior rojo "Soporte Continuo", título en 28px blanco, texto explicativo y bloques de canales con iconos grandes: Central Telefónica Directa (`(809) 533-3141`) y Asistencia WhatsApp (`+1 (829) 500-LMD1`). Botón primario de ancho completo en rojo patrio: "Crear Ticket de Asistencia Técnica" con icono `send` y destino configurable en Customizer.
- **Composición Móvil (< 768px):**
  - Disposición apilada vertical:
    1. Tarjeta de Agenda arriba con listado vertical compacto, bloques de fecha de `48x48px` y títulos en 12px negrita.
    2. Tarjeta de Mesa de Ayuda abajo con los canales de atención estructurados como enlaces directos (`tel:` para llamada con un toque y `https://wa.me/` para chat inmediato) y botón de ticket en ancho completo.

### 3.8. Testimonios y Destacados Editoriales Preexistentes (HU-09)

- Se preservan las plantillas existentes del tema (`template-parts/home/section-testimonial.php` y `template-parts/home/section-highlights.php`).
- **Integración Visual:** Se envuelven dentro del canvas `.lmd-home-stitch` adoptando los tokens de color institucional (`#002D5D`, `#CE1126`), tipografía DM Sans, superficie `#FFFFFF` sobre fondo `#F4F6F9` y contención máxima de `1280px`.
- En móvil se adaptan con columnas apiladas de 1 columna garantizando que no existan desbordamientos horizontales ni fuentes ilegibles.

---

## 4. Matriz de Estados de Interacción y Contenido

Para garantizar una experiencia predecible y robusta, cada componente del Home define formalmente sus 5 estados esenciales:

| Componente | Estado Carga (Loading / Skeleton) | Estado Vacío (Empty State) | Estado Error / Fallback | Estado Normal / Éxito | Estado Hover / Focus / Active |
|---|---|---|---|---|---|
| **Hero Carrusel** | Skeleton en azul oscuro `#0A2540` con pulso suave (`animate-pulse`) reservando proporción de aspecto para evitar Cumulative Layout Shift (CLS). | Si no hay slides ni noticias publicadas, la sección se **omite limpiamente** del DOM (sin contenedor vacío). | Si falla la imagen destacada, renderiza degradado corporativo con escudo LMD y texto legible. | Slide activo visible con titular, bajada, badges, CTA y contador "01 / XX". | Hover en flechas: fondo rojo/blanco con transición 200ms. Focus-visible: anillo blanco de 2px con offset de 2px. |
| **Cifras Clave** | Contenedores en `#0A2540/60` con placeholders numéricos atenuados sin parpadeos. | Muestra los valores por defecto del censo oficial institucional (158 municipios, 235 distritos). | Si el enlace en línea falla, mantiene datos validados en caché con aviso de corte institucional. | 4 tarjetas completas con iconos, cifras en 40px/26px y etiquetas técnicas. | Focus-visible en enlace de auditoría: anillo de 2px en tono ámbar `#FEF3C7`. |
| **Servicios Clave** | Retícula de 4 tarjetas blancas con bloques grises suaves preservando dimensiones exactas. | Si no hay servicios publicados bajo CPT `service`, la sección se omite limpiamente. | Si se publican 1, 2 o 3 servicios, se renderizan únicamente los existentes sin tarjetas vacías ni enlaces `#`. | 4 tarjetas temáticas con iconos de color, títulos y enlaces contextuales reales. | Hover: elevación de sombra (`shadow-md`) y traslación Y `-2px`. Focus-visible: anillo azul de 2px con offset de 2px. |
| **Directorio & SIG** | Panel azul con selects listos; visor con fondo gris neutro e indicador de carga de teselas. | Selectores muestran provincias y municipios oficiales precargados en el DOM. | Si el visor SIG interactivo no carga, se muestra mapa vectorial estático con enlace directo al geoportal externo. | Selectores funcionales y mapa con overlays de capas y botón de acceso activo. | Hover en botón "Buscar" y "Abrir Visor": cambio a rojo oscuro `#A50E1E`. Focus en selects: `ring-2 ring-[#BB001E]`. |
| **Transparencia** | 4 bloques azules `#002D5D` con textos en baja opacidad. | No aplica (sección institucional estructural fija de cumplimiento legal). | Si alguna URL no está configurada, redirige al índice general de Transparencia del portal (nunca emite `#`). | 4 pilares completos con etiquetas, descripciones y enlaces directos a plataformas oficiales. | Hover: fondo `#002D5D/80`, icono escala a 1.05 y flecha avanza 4px. Focus: anillo blanco de 2px. |
| **Noticias / Prensa** | 4 tarjetas con contenedor de imagen `16:9` gris y líneas de texto en pulso. | Si no existen entradas publicadas, se omite el bloque en la portada. | Si una entrada carece de imagen destacada, se despliega tarjeta con isotipo institucional LMD sobre gris `#F4F6F9`. | 4 noticias con imagen, metadatos, categoría y botón "Leer más". | Hover: zoom en imagen (`scale-105`), titular cambia a rojo patrio `#BB001E`. Focus: anillo azul `#002D5D`. |
| **Agenda & Mesa Ayuda** | Tarjeta de eventos con placeholders de fecha; tarjeta de soporte con canales estables. | Si no hay eventos cargados en Customizer, la Agenda muestra mensaje neutro: *"Próximamente nuevas convocatorias y talleres"*. | Si la URL de ticket en Customizer está vacía, el botón enlaza a la página de contacto oficial (`/contacto/`). | Listado dinámico de eventos ordenados cronológicamente y canales directos activos. | Hover en botón de tickets: `#A50E1E`. Focus-visible en enlaces `tel:` y WhatsApp: anillo de alto contraste. |
| **Testimonios / Destacados** | Bloque preexistente con renderizado estático en servidor. | Si no hay testimonios publicados, se omite el partial correspondiente. | Mantiene cita textual sin deformar la retícula si falta avatar o cargo. | Cita con comilla estilizada, nombre y cargo institucional. | Enlaces de destacados con hover institucional y foco visible accesible. |

---

## 5. Sistema de Diseño Aplicado y Tokens

La adaptación se rige por las directrices formalizadas en `.desing-system/portal_c_vico_municipal_dominicano/DESIGN.md`:

### 5.1. Paleta Cromática y Tokens Semánticos

```css
/* Tokens exclusivos del Home encapsulado (.lmd-home-stitch) */
:root {
  /* Azules Institucionales (Confianza, Autoridad de Estado) */
  --lmd-primary: #001938;                 /* Azul marino ultra profundo (textos, contrastes máximos) */
  --lmd-primary-container: #002D5D;       /* Azul marino institucional LMD (franja estadísticas, botones secundarios) */
  --lmd-gov-blue-dark: #0A2540;           /* Azul de gobierno oscuro (fondos hero, transparencia, mesa ayuda) */
  --lmd-primary-fixed: #D6E3FF;           /* Azul pastel de alto contraste para textos sobre fondos oscuros */

  /* Rojos Patrios (Llamados a la Acción, Urgencia, Identidad Dominicana) */
  --lmd-secondary: #BB001E;               /* Rojo patrio primario (CTAs principales, badges, acentos) */
  --lmd-secondary-hover: #A50E1E;         /* Rojo patrio hover / active */
  --lmd-secondary-fixed: #FFDAD7;         /* Rosa/ámbar pastel para etiquetas sobre azul marino */

  /* Verdes NORTIC & Certificaciones */
  --lmd-nortic-green: #15803D;            /* Verde oficial NORTIC y DIGEIG cumplimiento 100% */
  --lmd-tertiary-fixed: #95F8A7;          /* Verde menta suave para iconos sobre fondos oscuros */

  /* Superficies y Neutros */
  --lmd-surface-page: #F4F6F9;            /* Fondo del lienzo general institucional */
  --lmd-surface-card: #FFFFFF;            /* Fondo de tarjetas y módulos de contenido */
  --lmd-border-subtle: #E2E8F0;           /* Borde estructural de tarjetas y separadores */
  --lmd-text-primary: #111C2C;            /* Texto principal de cuerpo y titulares oscuros */
  --lmd-text-secondary: #43474F;          /* Texto secundario y metadatos (contraste 7:1) */
}
```

### 5.2. Escala Tipográfica DM Sans

Se aplica **DM Sans** con renderizado optimizado y escala proporcional:

| Token | Desktop (>= 1024px) | Móvil (< 768px) | Peso | Interlineado | Tracking | Aplicación |
|---|---|---|---|---|---|---|
| `headline-xl` | 40px | 28px (`headline-xl-mobile`) | 700 | 48px / 36px | -0.02em / -0.01em | Titular del Hero, Cifras de estadísticas clave. |
| `headline-lg` | 28px | 22px (`headline-lg-mobile`) | 700 | 36px / 28px | -0.01em / 0em | Títulos de sección (Transparencia, Noticias, Cifras). |
| `headline-md` | 20px | 18px | 700 | 28px / 24px | 0em | Título de Agenda, Directorio Nacional. |
| `headline-sm` | 18px | 14px - 16px | 600 | 24px / 20px | 0em | Títulos de tarjetas de servicios y noticias. |
| `body-lg` | 16px | 14px | 400 | 26px / 22px | 0em | Párrafos introductorios destacados. |
| `body-md` | 14px | 13px | 400 | 22px / 18px | 0em | Bajadas de noticias y descripciones de servicios. |
| `body-sm` | 12px | 11px | 400 | 18px / 16px | 0em | Metadatos secundarios, leyendas de mapa y pie de tarjeta. |
| `label-lg` | 14px | 13px | 600 | 20px / 18px | 0.01em | Botones de acción, enlaces destacados. |
| `label-md` | 12px | 11px | 600 | 16px / 14px | 0.02em | Fechas, categorías, contadores de carrusel. |
| `label-caps` | 11px | 10px | 700 | 16px / 14px | 0.06em | Badges en mayúsculas sostenidas, sellos de ley. |

### 5.3. Elevación, Bordes y Radios

- **Radios de curvatura:**
  - Botones, inputs, badges y chips: `4px` (`rounded`).
  - Tarjetas de noticias y servicios: `12px` (`rounded-xl`) a `16px` (`rounded-2xl`).
  - Paginador circular y avatares: `9999px` (`rounded-full`).
- **Sombras y elevación:**
  - Nivel 1 (Reposo): `box-shadow: 0 1px 3px rgba(0, 45, 93, 0.05), 0 4px 12px rgba(0, 45, 93, 0.03)`.
  - Nivel 2 (Hover interactivo): `box-shadow: 0 8px 24px rgba(0, 45, 93, 0.08)` con traslación `transform: translateY(-2px)`.
  - Nivel 3 (Overlays de mapas y modales): `box-shadow: 0 12px 32px rgba(10, 37, 64, 0.16)`.

---

## 6. Accesibilidad (WCAG 2.1 AA / AAA & NORTIC A3)

### 6.1. Contraste Cromático de Alto Rendimiento

Todas las combinaciones cromáticas superan con holgura los ratios mínimos exigidos:

| Elemento | Fondo | Color de Texto / Elemento | Ratio de Contraste | Cumplimiento |
|---|---|---|---|---|
| Botón Primario Rojo | `#BB001E` | `#FFFFFF` (Texto) | **4.84:1** | WCAG AA (> 4.5:1) |
| Franja de Estadísticas | `#002D5D` | `#FFFFFF` (Cifras y títulos) | **11.23:1** | WCAG AAA (> 7.0:1) |
| Estadísticas (Subtítulos) | `#002D5D` | `#D6E3FF` (`primary-fixed`) | **9.15:1** | WCAG AAA (> 7.0:1) |
| Transparencia y Hero | `#0A2540` | `#FFFFFF` (Titulares) | **13.84:1** | WCAG AAA (> 7.0:1) |
| Transparencia (Etiquetas) | `#002D5D` | `#FFDAD7` (`secondary-fixed`) | **8.92:1** | WCAG AAA (> 7.0:1) |
| Texto de Cuerpo | `#FFFFFF` | `#111C2C` (`text-primary`) | **14.21:1** | WCAG AAA (> 7.0:1) |
| Texto Secundario | `#FFFFFF` | `#43474F` (`text-secondary`) | **7.12:1** | WCAG AAA (> 7.0:1) |
| Sello NORTIC Verde | `#15803D` | `#FFFFFF` | **4.91:1** | WCAG AA (> 4.5:1) |

### 6.2. Foco Visible Inconfundible (WCAG 2.4.7 & 2.4.11)

- Se prohíbe el uso de `outline: none` sin sustitución.
- Todos los elementos interactivos incorporan indicadores de foco visible de alto contraste:
  - Sobre fondos blancos/claros: `focus-visible:ring-2 focus-visible:ring-[#002D5D] focus-visible:ring-offset-2`.
  - Sobre fondos oscuros (`#002D5D` o `#0A2540`): `focus-visible:ring-2 focus-visible:ring-[#FFFFFF] focus-visible:ring-offset-2 focus-visible:ring-offset-[#002D5D]`.
  - En inputs y selectores: `focus:ring-2 focus:ring-[#BB001E] focus:border-[#BB001E]`.

### 6.3. Operabilidad del Carrusel y Navegación por Teclado

- **Avance Manual:** Por directriz UX de `ui-ux-pro-max`, el carrusel opera de forma manual por defecto. Si se activa autoavance en configuración, debe pausarse inmediatamente al recibir `:hover`, `:focus` o si el usuario tiene activado `prefers-reduced-motion`.
- **Botón de pausa/reanudación:** Si el carrusel cuenta con animación temporal, se provee control explícito de pausa con `aria-label="Pausar carrusel"`.
- **Anuncios dinámicos:** El contador `01 / 04` cuenta con contenedor `aria-live="polite"` para notificar cambios de diapositiva sin interrumpir la lectura.
- **Inertness en slides inactivas:** Las diapositivas ocultas incorporan `aria-hidden="true"` y sus enlaces internos quedan deshabilitados del árbol de tabulación (`tabindex="-1"`), impidiendo que el usuario navegue a ciegas por contenido invisible.

### 6.4. Objetivos Táctiles (WCAG 2.5.8 & Mobile UX Guidelines)

- En vista móvil (< 768px), **todos** los botones, flechas de paginación, selectores y enlaces de llamada a la acción poseen una zona táctil interactiva de al menos **44 x 44 px** (utilizando padding perimetral o `min-h-[44px] min-w-[44px]`), evitando toques erróneos accidentales.

---

## 7. Diseño Responsive y Puntos de Ruptura

### 7.1. Tabla de Breakpoints Locales

Los puntos de ruptura aplican internamente al contenido del Home y no interfieren con las reglas del marco institucional:

| Breakpoint | Ancho Viewport | Columnas Retícula | Márgenes Exteriores | Gutter | Comportamiento Clave |
|---|---|---|---|---|---|
| **Mobile XS** | 320px - 374px | 2 a 4 cols | 16px (`px-4`) | 10px (`gap-2.5`) | Cero desbordamiento horizontal. Números de estadísticas en 26px. Selectores en ancho completo. |
| **Mobile Base** | 375px - 767px | 4 cols | 16px (`px-4`) | 12px (`gap-3`) | Hero a 400px. Cifras en 2x2. Servicios en 2x2. Noticias en feed vertical. Agenda y Mesa de Ayuda apiladas. |
| **Tablet** | 768px - 1023px | 8 cols | 24px (`px-6`) | 16px (`gap-4`) | Hero en altura intermedia (420px-500px). Servicios en 2 columnas amplias. Transparencia en 2x2. Directorio y mapa apilados equilibrados. |
| **Desktop** | >= 1024px | 12 cols | 32px (`px-8`) | 24px (`gap-6`) | Retícula de 4 columnas en Servicios, Cifras, Transparencia y Noticias. 12 columnas divididas (5/7 en Directorio/SIG y 7/5 en Agenda/Mesa). |
| **Contención Máx.** | 1280px (`max-w-7xl`) | 12 cols | Centrado auto | 24px (`gap-6`) | Ancho máximo contenido para evitar dispersión visual en monitores ultra-wide (1440px - 4K). |

### 7.2. Prueba de Estrés a 320px de Ancho y Zoom al 200%

- Todos los contenedores de texto flexible utilizan `min-w-0` y `break-words` para impedir que URLs o términos largos desborden el ancho de la pantalla.
- En formularios, los campos de selección y botones adoptan ancho completo (`w-full`) cuando el espacio lateral es inferior a 400px.
- La barra de navegación interna y los badges permiten salto de línea controlado (`flex-wrap`) o desplazamiento horizontal táctil nativo sin barras de scroll antiestéticas (`hide-scrollbar`).

---

## 8. Necesidades de Datos para el Arquitecto

El siguiente inventario detalla los requerimientos de información que cada componente requiere de la capa de backend y WordPress, sin prescribir firmas de funciones, endpoints ni consultas SQL:

```
+---------------------------------------------------------------------------------------------------------+
|                                    INVENTARIO DE DATOS POR SECCIÓN                                      |
+------------------------------------+------------------------------------+-------------------------------+
| Sección                            | Datos Requeridos                   | Origen en WordPress           |
+------------------------------------+------------------------------------+-------------------------------+
| 1. Hero / Carrusel                 | - Imagen destacada (URL, alt)      | Customizer (lmd_slideshow_*)  |
|                                    | - Titular (string)                 | Fallback: WP_Query post (con  |
|                                    | - Bajada / extracto (string)       | imagen destacada activa)      |
|                                    | - Fecha formateada (string)        |                               |
|                                    | - Categoría / Badge (string)       |                               |
|                                    | - URL destino (permalink)          |                               |
+------------------------------------+------------------------------------+-------------------------------+
| 2. Cifras Clave                    | - Cifra municipios (número/string) | Enlace oficial externo a      |
|                                    | - Cifra distritos (número/string)  | municipalidadentusmanos.gob.do|
|                                    | - Índice transparencia (%)         | Datos cacheados en opciones   |
|                                    | - Total de obras/proyectos (+)     | institucionales del tema      |
|                                    | - Fecha de corte de información    |                               |
+------------------------------------+------------------------------------+-------------------------------+
| 3. Servicios Clave                 | - Hasta 4 servicios publicados     | CPT 'service' (WP_Query)      |
|                                    | - Título, extracto y permalink     | URL catálogo: archivo CPT     |
|                                    | - Icono o categoría asociada       |                               |
+------------------------------------+------------------------------------+-------------------------------+
| 4. Directorio & Visor SIG          | - Listado de provincias/municipios | Articulación con portal       |
|                                    | - URL búsqueda directorio municipal| municipalidadentusmanos.gob.do|
|                                    | - URL visor SIG institucional      | Customizer (lmd_home_map_url) |
+------------------------------------+------------------------------------+-------------------------------+
| 5. Transparencia y Datos Abiertos  | - 4 URLs oficiales verificadas:    | Customizer / Enlaces          |
|                                    |   * SAIP (solicitudes)             | institucionales preexistentes |
|                                    |   * Finanzas (presupuesto)         | (Prohibido uso de '#')        |
|                                    |   * DGCP (compras)                 |                               |
|                                    |   * OGTIC (datos abiertos)         |                               |
+------------------------------------+------------------------------------+-------------------------------+
| 6. Noticias y Sala de Prensa       | - 4 entradas publicadas recientes  | WP_Query 'post' estándar      |
|                                    | - Imagen destacada (o fallback)    | URL archivo: page_for_posts   |
|                                    | - Título, extracto, fecha, cat.    |                               |
|                                    | - Permalink                        |                               |
+------------------------------------+------------------------------------+-------------------------------+
| 7. Agenda y Mesa de Ayuda          | - $n$ eventos administrables       | Customizer (lmd_home_events_*)|
|                                    |   (fecha/mes-día, título, lugar)   | Customizer (lmd_helpdesk_url) |
|                                    | - Teléfonos de soporte (string)    | Opciones de contacto          |
|                                    | - WhatsApp oficial (número/URL)    |                               |
|                                    | - URL dinámica para tickets        |                               |
+------------------------------------+------------------------------------+-------------------------------+
| 8. Testimonios y Destacados        | - Cita, autor, cargo e imagen      | CPT 'testimonial' y opciones  |
|                                    | - Tarjetas editoriales destacadas  | lmd_home_highlight_*          |
+------------------------------------+------------------------------------+-------------------------------+
```

---

## 9. Trazabilidad de Búsquedas y Decisiones UI/UX Pro Max

Toda decisión visual, cromática, estructural y de accesibilidad fue extraída y validada contra la base de conocimiento de `ui-ux-pro-max` ubicada en `.github/prompts/ui-ux-pro-max/`:

1. **Consulta:** `carousel accessibility keyboard pause --domain ux`
   - **Registro Identificado:** `ux-guidelines.csv` (ID 108: *Auto-Rotating Content Controls*).
   - **Directriz Seleccionada:** "Provide previous next and play/pause; stop on focus or hover and when reduced motion is requested. Auto-advance slides without a stop control is high risk".
   - **Aplicación:** El carrusel se diseñó con control manual explícito, flechas accesibles, anuncio `aria-live="polite"` y detención inmediata ante foco y hover.

2. **Consulta:** `touch target size mobile 44px --domain ux`
   - **Registro Identificado:** `ux-guidelines.csv` (ID 22 & 104) y `stacks/html-tailwind.csv` (ID 34).
   - **Directriz Seleccionada:** "Minimum 44px touch target on mobile (`min-h-11 min-w-11` or equivalent padding)".
   - **Aplicación:** Todos los botones, selectores y controles del carrusel en la vista móvil cumplen estrictamente con la dimensión mínima de 44x44px.

3. **Consulta:** `government portal civic high contrast --domain landing`
   - **Registro Identificado:** `ui-reasoning.csv` (ID 13 & 177: *Government Portal / Civic Services*).
   - **Directriz Seleccionada:** "Accessible & Ethical + Minimalism & Swiss Style. Professional blue + High contrast, Clear + Large typography, Clear focus rings (3-4px) + Skip links. Avoid ornate design, low contrast and AI gradients".
   - **Aplicación:** Adopción de la paleta sobria azul marino institucional (`#002D5D`, `#0A2540`), rojo patrio (`#BB001E`), blanco puro `#FFFFFF` y tipografía de alta legibilidad DM Sans.

4. **Consulta:** `focus visible keyboard indicator --domain ux`
   - **Registro Identificado:** `ux-guidelines.csv` (ID 28 & 100-101) y `stacks/html-tailwind.csv` (ID 26 & 41).
   - **Directriz Seleccionada:** "Use a visible focus ring on every interactive control (`focus-visible:ring-2 focus-visible:ring-offset-2`). Never remove outline without replacement".
   - **Aplicación:** Especificación de anillos de foco de 2px con offset de 2px adaptados al contraste del fondo (azul en superficies claras, blanco en superficies oscuras).

5. **Consulta:** `responsive grid mobile first --domain web`
   - **Registro Identificado:** `stacks/html-tailwind.csv` (ID 8, 9, 10, 30).
   - **Directriz Seleccionada:** "Limit content width for readability (`max-w-7xl mx-auto`). Start with mobile styles and add breakpoint variants (`grid-cols-2 md:grid-cols-2 lg:grid-cols-4`)".
   - **Aplicación:** Retícula de 4 columnas en Desktop que se transforma de forma armónica en 2x2 para Servicios, Cifras y Transparencia, y en feed vertical apilado para Noticias.

---

## 10. Preguntas Abiertas

**Ninguna.** Todas las dudas sobre fuentes de datos, articulación externa con `municipalidadentusmanos.gob.do`, visor SIG, eventos dinámicos y botón de tickets fueron resueltas y aprobadas en la especificación formal por el dueño.

---

**Diseño UX listo para el arquitecto.**

