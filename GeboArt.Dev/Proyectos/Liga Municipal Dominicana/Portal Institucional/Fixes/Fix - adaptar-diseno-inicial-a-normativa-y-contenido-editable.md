---
tags: [portal-institucional-lmd, fix]
fecha: 2026-11-24
rama: test-78ab576eca74bb38715e4aa9e5ca830e850d0840
version_tema: 2.1.0-dev
estado: implementado en la rama, commits locales sin publicar
---
# Fix - adaptar el diseño inicial a normativa y contenido editable

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Línea base: commit `58b2e4e` (diseño inicial) · Referencias: [[Aprendizaje - inventario-diseno-inicial-78ab576]], [[ADR 003 - activos-base-y-portada-d4]], [[ADR 005 - cabecera-pie-migas-y-herramientas]], [[Decision - Restaurar diseno original portada 2026-11-23]]

Instrucción de la CEO: mejorar lo que está, adaptarlo a normativa sin cambiar la estructura, que el contenido se edite desde el Dashboard y crear plantillas para las páginas que faltan. Sin spec ni ADR nuevos, sin bloques ni rediseño. La spec `Spec - portada-diseno-inicial-contenido-editable` (no aprobada) se usó solo como inventario de hallazgos.

## Commits (rama test-78ab576…, locales, sin push)
| Hash | Contenido |
|---|---|
| e4413e6 | Fuentes autoalojadas, Remix Icon local, utilidades de portada estáticas, guard de la franja OGTIC |
| 9bc4f57 | Contenido editable de la portada (`inc/home-content.php`), secciones sin `#` ni relleno, recursos fijados con SRI, casos de prueba 14 |
| d2ee3c8 | Submenús accesibles, foco visible base, reflujo a 320 px |
| 9c5e9bf | Plantillas de página, búsqueda, migas de pan, README y versión 2.1.0-dev |
| 678512a | Títulos de los accesos de transparencia legibles |
| 2770d4d | Submenú cerrado a mano no se reabre por el foco |

## Guía corta para la persona editora: ¿dónde cambio qué?
Todo en **Apariencia → Personalizar → Portal LMD** (la vista previa de la portada se ve al lado). Un campo que usted **borra** oculta ese elemento; para volver al texto original, escríbalo de nuevo. Los campos marcados **(pendiente de verificar)** tienen datos que el tema no puede respaldar: confírmelos antes de publicar.

| Quiero cambiar… | Dónde |
|---|---|
| Imágenes, titulares, resumen y botón del carrusel de inicio | Portal LMD → Portada 1: carrusel principal (hasta 5 diapositivas; si deja cupo se completan con las últimas entradas) |
| Las cuatro cifras y el periodo de corte | Portada 2: cifras |
| Tarjetas de servicios | Menú lateral → Servicios (si no hay, se usan las cuatro de Portada 3: servicios) |
| Buscador del directorio, enlaces del directorio y del visor SIG, imagen del mapa | Portada 4: directorio y visor SIG |
| Sellos (cumplimiento, DIGEIG) y los cuatro accesos de transparencia | Portada 5: transparencia |
| Noticias | Menú lateral → Entradas (título, imagen destacada, categoría); textos de la sección en Portada 6: noticias |
| Actividades de la agenda | Portada 7: agenda (hasta 6) |
| Teléfono, WhatsApp, botón de ticket | Portada 7: mesa de ayuda |
| Sellos de certificación | Menú lateral → Certificaciones |
| Teléfono, fax, correo, dirección, horario, redes, páginas legales (pie y página Contacto) | Portal LMD → Datos institucionales, Redes sociales, Páginas legales |
| Portales de interés del encabezado | Encabezado y Pie → Portales de Interés |
| Logotipos | Identidad del sitio |
| Texto de Contacto, Transparencia, Carta Compromiso, Preguntas frecuentes, Mapa del sitio, búsqueda | Portal LMD → "Página: Contacto", "Página: Transparencia", "Páginas con plantilla: otros textos" |
| Contenido de cualquier página | Páginas → Editar; plantilla en Atributos de página |

## Inventario de campos editables (198 en el registro `lmd_home_content`)
Capacidad `edit_theme_options`; cada campo se sanea por tipo (texto, párrafo, enlace http(s) o interno, teléfono, imagen de la biblioteca, número, categoría) y se escapa al imprimir. Sin guardar usa el valor heredado (theme_mod anterior) o el texto del diseño.

| Sección del panel | Campos | Qué cubre |
|---|---|---|
| Portada 1: carrusel principal | 39 | etiqueta, total, categoría, botón; 5 diapositivas × (imagen, titular, resumen, categoría, fecha, enlace, botón) |
| Portada 2: cifras | 19 | antetítulo, título, periodo; 4 cifras × (valor, etiqueta, nombre, descripción) |
| Portada 3: servicios | 20 | antetítulo, título, enlace del catálogo, texto del enlace; 4 tarjetas × (título, descripción, enlace, URL) |
| Portada 4: directorio y visor SIG | 18 | títulos, etiquetas, placeholder, URL del directorio y del visor, imagen y texto alternativo del mapa, estado, 3 leyendas, botón |
| Portada 5: transparencia | 26 | sello, marco legal, título, descripción, calificación; 4 accesos × (etiqueta, título, descripción, enlace, URL) |
| Portada 6: noticias | 6 | antetítulo, título, descripción, enlace, botón, aviso sin noticias |
| Portada 7: agenda | 49 | título, enlaces, pie, aviso vacío; 6 actividades × (título, día, mes, tipo, lugar, hora, URL) |
| Portada 7: mesa de ayuda | 10 | etiqueta, título, descripción, teléfono y su etiqueta, WhatsApp, nota, botón de ticket y URL |
| Página: Contacto | 3 | introducción, aviso vacío, nota |
| Página: Transparencia | 1 | introducción |
| Páginas con plantilla: otros textos | 7 | Carta Compromiso, Preguntas frecuentes, Mapa del sitio y búsqueda |

Ya eran editables y se mantienen: pie (contacto, redes, páginas legales), portales de interés, logotipos, noticias (Entradas), servicios, certificaciones y testimonios (CPT).

### Pendientes de verificar (marcados así en el panel)
- Cifras 158, 235, 98.4 % y +1,420, el periodo "Primer trimestre 2026" y las etiquetas "100% COBERTURA" y "DIGEIG CERTIFICADO". No se inventan ni se quitan: quedan editables.
- "CUMPLIMIENTO 100%", "DIGEIG Evaluado / Máxima Calificación A+" y "393 Territorios Mapeados". La descripción del directorio menciona 158 municipios.
- Mesa de ayuda: el teléfono visible es el guardado en el sitio local (+1 (809) 286-1009; sin valor guardado, el defecto del código era 809-533-3141). El teléfono oficial indicado en la spec es +1 (809) 533-3686: la CEO debe confirmar cuál publicar. WhatsApp: se conserva el número del enlace (+1 (829) 500-5631).
- Dirección "/transparencia/" del acceso de Presupuesto: es el portal Joomla, fuera de este sitio.

## Normativa: qué se adaptó y cómo
| Requisito | Cambio |
|---|---|
| Sin recursos de terceros indebidos (ADR 003) | Tailwind CDN sustituido por `assets/css/home-utilities.css`, salida estática del mismo motor (idéntica pixel a pixel a 1280 px, medida con CDP); DM Sans, Poppins y Material Symbols (solo los iconos usados) autoalojadas con licencias en `assets/fonts/LICENCIAS.txt`; Remix Icon 2.5.0 local; highlight.js y d3 por jsDelivr; flagcdn retirado (bandera del tema); imágenes de relleno de Google retiradas. Scripts y hojas de terceros solo desde `cdn.jsdelivr.net` (4 peticiones: Bootstrap CSS/JS, ssd-lib, official-header); además el iframe del sello oficial `be.nortic.ogtic.gob.do` se carga al llegar al pie (ver pendiente de la CEO) |
| Versiones fijas e integridad | `lmd_pinned_assets()` con URL fija y SRI sha384 (ssd-lib, official-header, Bootstrap JS, d3, highlight.js). Los hashes se recalcularon el 2026-11-24 sobre el archivo descargado; el de ssd-lib y official-header coincide con la versión sin fijar de ese día |
| Franja oficial OGTIC sin Google ni GitHub | `official-header-guard.js` y sus 3 iconos |
| Sin `href="#"` | 0 en la portada, el encabezado, el pie y las plantillas (prueba estática sobre todos los PHP). Los elementos sin destino se omiten (CTA de servicios, enlaces de agenda, tarjetas sin URL) |
| Sin imágenes ni datos de relleno | Carrusel de 4 noticias ficticias, 4 noticias de respaldo, 2 eventos ficticios y mapa con imagen remota retirados; sección vacía = aviso sobrio u oculta |
| Escape y sanitización, capacidades | Registro único con saneamiento por tipo, enlaces solo http(s) o internos (rechaza `#` y `javascript:`), `edit_theme_options`, salida con `esc_html`/`esc_url`/`esc_attr` |
| Enlaces y metadatos | WhatsApp: número visible y enlace salen del mismo campo (antes "+1 (829) 500-LMD1" enlazaba a …5631). Enlaces externos con `rel="noopener noreferrer"` y aviso "(se abre en una nueva pestaña)" |
| Teclado y lectores | Submenús: el navwalker deja de emitir `href="#"`/`data-toggle` de Bootstrap 4; disparador con `aria-expanded` y `aria-controls`, o botón conmutador junto al enlace (origen: Development a962ea1, adaptado); Escape y cierre manual (prueba CDP: abre, cierra y no se reabre). Foco visible base de 3 px #002d5d en cabecera, pie y páginas internas |
| Reflujo (1.4.10) | Sin desborde horizontal a 320, 768 y 1280 px (antes 426 px a 320: barra superior y componente OGTIC) |
| Contraste (1.4.3) | Títulos de los accesos de transparencia: eran #002d5d sobre #002d5d |
| Textos alternativos | Imágenes decorativas con `alt=""` (el titular ya está en el texto), iconos con `aria-hidden`, bandera con `alt=""` y enlace con `aria-label` |
| Landmarks, idioma, título, saltar al contenido | Ya cumplían (1 `main`, 1 `h1`, `lang="es"`, título, enlace "Saltar al contenido" con destino); se mantienen. Se implementan las migas de pan (`migas.php` estaba vacío) |
| Control de calidad del menú móvil | El botón de menú actualiza `aria-expanded` y ya no apunta a una ruta de icono inexistente |

Piezas traídas de `Development` (copia dirigida, sin cherry-pick del rediseño): Remix Icon 2.5.0 local (84f9404), guard de la franja OGTIC y sus iconos (d915695), hashes SRI y versiones fijas (f97cb1c) y la lógica del conmutador de submenú (a962ea1, adaptada). No se trajo nada del rediseño (home-original.css, tokens D4, orden D4).

## Desviaciones visuales (valor original → nuevo → razón)
| Elemento | Original | Nuevo | Razón |
|---|---|---|---|
| Títulos de los 4 accesos de transparencia | color #002d5d (ilegible) | #ffffff | Contraste 1:1 sobre el fondo #002d5d; el diseño pretendía texto blanco |
| Enlace inferior de cada tarjeta de servicios ("Solicitar apoyo >", etc.) | texto inerte (el enlace era `#`) | se omite hasta que la tarjeta tenga URL | Sin `#`; las tarjetas quedan 26 px más bajas |
| Agenda | 2 eventos ficticios con `#`, "Ver Calendario Anual" y "Descargar Guía de Eventos" con `#` | aviso "Pronto publicaremos las próximas actividades."; los enlaces aparecen al darles URL | Relleno ficticio y `#` |
| Tarjeta del visor SIG | imagen remota de Google | degradado #002d5d → #0A2540 hasta cargar una imagen | Imagen remota de relleno |
| WhatsApp visible | "+1 (829) 500-LMD1" | "+1 (829) 500-5631" | Debe coincidir con el enlace |
| Carrusel | botón de apariencia sin destino cuando no hay enlace; controles con 1 diapositiva | sin botón sin enlace; sin controles con 1 diapositiva | Sin `#` ni controles sin función |
| Insignia de categoría de noticia sin categoría | "Institucional" inventada | se omite | Sin dato inventado |
| Selector de idioma | bandera remota y entrada "EN" (sin versión en inglés) | bandera del tema y solo "ES" | Tercero y promesa falsa de idioma |
| Barra superior a 320 px | márgenes 14/30 px, logotipo 130 px | márgenes 4 px, logotipo 116 px (solo ≤ 360 px) | Reflujo 1.4.10 |
| Foco con teclado en cabecera, pie y páginas internas | sombra tenue de Bootstrap | anillo de 3 px #002d5d | Foco visible |
| Migas de pan | no se mostraban (`migas.php` vacío) | se ven en todas las páginas internas del hijo (Inicio › ancestros publicados › página) | Navegación NORTIC A2; antes no existían |
| Menú principal con submenús | caret del propio enlace | padre con enlace: botón con flecha propia; padre sin enlace: igual que antes | Operable por teclado y toque |

Sin otras diferencias: a 1280 px la comparación con la captura previa es idéntica hasta el borde superior de la sección de servicios; el resto cambia solo por lo listado.

## Plantillas
Existentes sin usar y se dejan así: `section-highlights`, `section-map`, `section-testimonial` (el diseño inicial de la portada no las incluye; `section-contact` se reutiliza con datos institucionales). Retiradas por muertas y con imágenes remotas: `banner-default`, `card-simple`, `carousel-testimonials`.

Creadas, solo lo que faltaba (Páginas → Atributos de página → Plantilla): Contacto, Transparencia y datos abiertos, Carta Compromiso al Ciudadano, Preguntas frecuentes (bloque "Detalles"), Mapa del sitio, `search.php` (conteo, estado vacío) y migas de pan. Para usar una: **Páginas → Editar → Atributos de página → Plantilla** (viven en `page-templates/plantilla-*.php`; ya no se aplican por slug). Cada una: un `main`, un `h1`, migas, estado vacío y textos editables (arriba). Sin contenido institucional inventado.
Cubiertas con plantillas existentes: Quiénes somos, Noticias (`home.php`), 404 y páginas legales (plantilla de página estándar con los textos de Contenido Legal).
Decisión mínima: no se creó plantilla específica de Privacidad, Términos ni Accesibilidad (la plantilla de página estándar basta); se registró para revisión.

## Pruebas y mediciones (entorno local http://lmd.local, PHP 8.4.28, Chrome 158 por CDP)
- `php -l` en los PHP modificados y nuevos: sin errores.
- Suite PHP del tema: 51 casos, 1195 aserciones, 0 fallos (9 casos nuevos: defaults, campo vacío, herencia de theme_mods, saneamiento, WhatsApp coherente, estados vacíos sin `#` ni terceros, escape, Personalizador, marcas de pendiente).
- Node: 5 archivos en verde, incluido el nuevo `test-plantillas-y-terceros.js` (208 comprobaciones: hosts prohibidos, `href="#"`, SRI, activos locales, plantillas).
- Desborde horizontal: 320, 768 y 1280 px sin desborde (antes: 426 px a 320).
- Captura de red de la portada: antes 9 hosts de terceros (jsdelivr, fonts.googleapis, fonts.gstatic, cdn.tailwindcss, flagcdn, lh3.googleusercontent, raw.githubusercontent…); ahora `cdn.jsdelivr.net` (4 peticiones) y, al bajar al pie, el iframe del sello OGTIC `be.nortic.ogtic.gob.do`; 0 peticiones fallidas.
- Contraste (script propio, 159 textos): solo quedan avisos en iconos decorativos y en bloques sobre degradado, revisados a ojo.
- Páginas de prueba temporales con cada plantilla (sembradas y eliminadas, 6 páginas) y búsqueda con y sin resultados y 404: todas responden y muestran migas; la siembra se revirtió.

## No probado (límites)
Otros navegadores; lectores de pantalla; producción; el Personalizador en el navegador con sesión de administrador (solo su registro y saneamiento por pruebas PHP); la barra de foco con Tab real (CDP headless no emitió el foco; se verificó por reglas CSS y por prueba de comportamiento del submenú); la API del directorio METM; el sitio con el tema padre activo (los pies y la cabecera del padre se ajustaron en `#` y bandera, pero conservan sus textos fijos); PDF de la carta compromiso.

## Pendientes para la CEO
1. Confirmar cifras, sellos y teléfonos marcados como pendientes (arriba).
2. Subir imagen para la tarjeta del visor SIG y, si lo desea, diapositivas propias.
3. Cargar las actividades de la agenda y los enlaces "Ver Calendario" y "Guía de eventos".
4. Decidir si las páginas legales y Contacto/Transparencia reales se pasan a las plantillas nuevas.
5. Commits anteriores a esta tarea con mención a la herramienta de IA (por orden de la CEO no se tocan): 58b2e4e, 6275be5, 088d106, 5c6b983, 98f463c, 7405ad9, 475d728, 138341b, af9a939; y notas del vault: ADR 004, Narrativa-y-UX, Backlog-y-Presupuesto, Estimacion de Historias, ADR-Hibrido, la Spec de la portada y UX de cabecera/pie.

## Correcciones de QA (2026-11-24, commits e720ad3 y 6050612)
| Id | Corrección |
|---|---|
| D-1 | Título "Mesa de Ayuda a los Gobiernos Locales": #002d5d → #ffffff sobre el degradado. Medición real por píxeles (texto oculto, captura y comparación con el peor fondo bajo cada texto): portada a 320, 768 y 1280 px sin textos bajo 4,5:1 (3:1 en grandes), salvo iconos decorativos de servicios (aria-hidden: 2,86 a 3,57) |
| D-1 (hallazgos de la medición) | Carrusel a ≤ 640 px: titular a 2,5:1 sobre fotos claras; el velo pasa a `rgba(10,37,64)` .95 → .8 → .5 (antes .95 → .4 → 0), ahora ≥ 3:1. Tarjeta del visor SIG a ≤ 480 px: estado y leyenda se pisaban (1,1:1); las capas se apilan |
| D-2 | Enlaces de tarjeta de Transparencia: #0087ff (3,55:1) y fuente Inter inexistente → #002d5d, Poppins del tema, subrayado; medido 0 textos bajo el umbral |
| D-3 | `overflow-wrap: anywhere` en títulos, párrafos, enlaces y tarjetas de las páginas internas; búsqueda con título y URL largos sin desborde a 320, 768 y 1280 px (entrada temporal sembrada y eliminada) |
| D-4 | Espacio (con `preventDefault`) activa el disparador `role="button"`. Probado con un menú temporal (padre con URL e hijos, padre sin URL): Espacio abre y cierra, Escape cierra, Enter abre en el disparador de enlace; en el botón conmutador Enter no se pudo simular con CDP sin eventos de carácter (comportamiento nativo del botón). Menú y páginas sembrados eliminados; el menú principal original (22) quedó restaurado |
| D-7 | `shortcodes.php`: sin PDF no se emiten los botones Descargar/Visualizar; navwalker: la clase `disabled` quita el `href` y marca `aria-disabled`. 0 `'#'` (prueba estática) |
| D-12 | Migas con `aria-label="Migas de pan"` en Quiénes somos, archivo, noticias, índice y página; "SECCIONES" #6c757d → #565d64; Carta Compromiso: SECCIONES pasa a `h2` y cada reporte a `h3` |
| D-5 | Restablecido el aspecto anterior: a 320 px la imagen vuelve a llenar la diapositiva (`img{height:auto}` ganaba a `h-full`), de modo que ya no hay fondo sólido #0A2540 bajo el degradado; solo cambia el velo más oscuro de D-1 en ≤ 640 px |
| D-6 | README e informe corregidos: scripts y hojas de terceros solo de jsDelivr; el iframe del sello `be.nortic.ogtic.gob.do` se carga al llegar al pie. Excepción **pendiente de decisión de la CEO** |

Desviaciones visuales añadidas: título de la mesa de ayuda #002d5d → #ffffff; velo del carrusel más oscuro en ≤ 640 px; tarjeta del visor SIG apilada en ≤ 480 px; enlaces de tarjeta de plantillas #0087ff → #002d5d con Poppins; "SECCIONES" #6c757d → #565d64.

Pruebas tras las correcciones: `php -l` limpio; runner PHP 51 casos / 1195 aserciones / 0 fallos; node 5 archivos en verde (el de plantillas ahora con 218 comprobaciones, 10 nuevas: Espacio, 0 `#`, migas, tipografía, contraste, jerarquía); CDP a 320/768/1280 px sin desborde en portada, búsqueda, Transparencia y Carta; red de la portada: jsDelivr (4) y 0 fallos.

Pendientes que no se tocaron por decisión de la CEO: D-8 (cascarones con todo vacío), D-9 (aviso de URL inválida), D-10 (insignia NOTICIAS, encabezados del pie y títulos del mapa del sitio no editables), D-11 (pie del padre con teléfono, correo y dirección fijos y otro teléfono), qué teléfono se publica (+1 (809) 286-1009 o +1 (809) 533-3686) y la excepción del iframe del sello OGTIC (D-6).

### Segunda ronda de QA (commit d43b20b)
| Id | Corrección |
|---|---|
| D-14 | Las migas (`.lmd-migas .breadcrumb`, `.breadcrumb-item`) llevan `min-width:0` y `overflow-wrap:anywhere`. CDP con páginas y entrada temporales de título de 90 caracteres (Transparencia, Carta, Contacto, FAQ, Mapa, búsqueda y la entrada) a 320, 768 y 1280 px: 21 mediciones sin desborde; siembra eliminada. Prueba estática nueva que falla sin la regla |
| D-15 | `img.h-full{height:100%}` queda solo a ≤ 640 px (a más ancho vuelve `height:auto`). Captura del carrusel a 768 y 1280 px: 0,000 % de diferencia con 58b2e4e |
| D-13 | Mejora (el defecto ya existía en 58b2e4e), solo ≤ 480 px: la frase y el enlace del mapa se apilan, el título no se parte, y el padding y la tipografía de la tarjeta se reducen para que provincia y municipio no se recorten; 768 y 1280 px sin cambios. Desviación registrada: padding de la tarjeta 32/24 → 16/12 px y título 22 → 17 px a ≤ 480 px |

Validación: `php -l` limpio, runner PHP 51 casos / 0 fallos, node en verde (221 comprobaciones en el test de plantillas), reflujo y red a 320/768/1280 px (solo jsDelivr, 0 fallos).

## Tanda de revisión de código (commits 2eef633, ba01d2b, d90ecb7)
| Id | Cambio |
|---|---|
| I-1 | Las cinco plantillas pasan a `page-templates/plantilla-<nombre>.php` con `Template Name`; ya no se aplican por slug. Verificado: la página real `contacto` con plantilla por defecto ya no usa la de Contacto (0 coincidencias) y una página con la plantilla elegida sí. Pruebas, README y guía ajustados |
| I-2 | Añadidos `poppins/OFL.txt` (Copyright 2020 The Poppins Project Authors), `dm-sans/OFL.txt` (Copyright 2014 The DM Sans Project Authors) y `material-symbols/LICENSE` (Apache 2.0), con los textos oficiales de los repositorios google/fonts y google/material-design-icons; `LICENCIAS.txt` actualizado. Sin pendientes de texto |
| M-1 | El estado vacío de la Carta Compromiso usa la existencia real de reportes publicados (`wp_count_posts`) y de texto, PDF o libro configurados; el shortcode solo se invoca si hay carta |
| M-2 | `nav-submenus.js` sincroniza `aria-expanded` con el foco de teclado (focusin/focusout, solo tras Tab; con puntero manda el clic). Probado por CDP con foco emulado a 1280, 768 y 320 px: teclado abre, salir cierra, puntero no interfiere |
| M-5 | Caso PHP nuevo: `data:`, `//host`, `vbscript:`, `#`, `javascript:`, `ftp:`, credenciales y saltos de línea se rechazan en `lmd_home_url()` y en un campo de enlace |
| M-6 | Docblock de `start_lvl` restaurado y propiedad `$lmd_parent_id` documentada en el navwalker |
| M-7 | Las migas omiten ancestros que no están publicados (verificado con una página hija de un borrador temporal, eliminada) |

Validación: `php -l` limpio; runner PHP 52 casos / 1215 aserciones / 0 fallos; node en verde (231 comprobaciones en el test de plantillas); CDP a 320/768/1280 px sin desborde, red con solo jsDelivr (4) y 0 fallos; portada idéntica a la de la ronda anterior a 320 y 768 px (a 1280 px una diferencia de 210×16 px de contenido dinámico que no se repite entre dos capturas posteriores). Siembras temporales eliminadas (0 restos). Las plantillas solo cambiaron de ruta, sin cambio de aspecto.

Siguen pendientes, sin tocar: M-3, M-4 y M-8 del revisor; D-8 a D-11; qué teléfono se publica (+1 (809) 286-1009 o +1 (809) 533-3686); excepción del iframe del sello OGTIC.

## Tanda de decisiones de la CEO (commits cba648f, 7a21d6e, 995de98, fc3135a)
| Punto | Qué se hizo y dónde se edita |
|---|---|
| 1. Contacto editable (D-11) | Un solo origen: Portal LMD → Datos institucionales (teléfono, fax, correo, dirección, horario), Redes sociales y Páginas legales. Los pies del tema padre (claro y oscuro) ya no traen teléfono, correo, dirección, redes ni enlaces fijos y leen esos campos; el hijo y la página Contacto ya los leían. Mesa de ayuda: teléfono y WhatsApp (número y enlace del mismo campo) en Portada 7: mesa de ayuda. Los campos de contacto quedan marcados "(pendiente de verificar)". El padre no trae valores por defecto (los institucionales son vacíos por diseño: la CEO los carga) |
| 2. Sello OGTIC (M-3) | `stamps.php`: solo imprime el iframe si la URL es https y el host está en la lista blanca (`be.nortic.ogtic.gob.do` y `nortic.ogtic.gob.do`, filtrable); `referrerpolicy="no-referrer"`, `loading="lazy"`, título descriptivo y `sandbox=""` (probé vacío, `allow-scripts`, `allow-scripts allow-same-origin` y sin sandbox: el sello, un gráfico, se ve igual con el sandbox más restrictivo, por eso queda vacío). Con host no válido se degrada a un enlace de texto de verificación (host `*.ogtic.gob.do`) o no se imprime. Excepción al "solo jsDelivr" documentada en README y aquí: aceptada por la CEO al endurecerla |
| 5. Sello al final del pie | Causa real: la portada lo imprimía además dentro de `<main>` (franja gris duplicada sobre el pie) y, en el pie, quedaba oculto por `visibility:collapse` (la regla `.collapse` de las utilidades de Tailwind pisaba a la de Bootstrap). Se quitó el duplicado de `front-page.php`, se eliminó esa regla (no se usa) y en móvil el bloque ya no se pliega. Colocación elegida: fila inmediatamente encima de la barra azul, a la izquierda, sobre fondo blanco: es el final real de la página, no pelea con "SÍGANOS" y "Desarrollado por" en la barra (a 320 px la barra ya ocupa tres líneas) y evita colocar un sello verde sobre azul. Una prueba estática falla si el sello vuelve a renderizarse antes de las columnas o se duplica. Medido a 320/768/1280 px: sin desborde, sello de 93-100 px visible y con área táctil de ese tamaño, sin solapes |
| 3. M-4 | `lmd_attachment_id_from_url()`: caché por petición y en la caché de objetos; sustituye las llamadas directas a `attachment_url_to_postid()` |
| 3. M-8 | `dominican-flag.svg` de 204 KB a 563 bytes (cinco rectángulos y un escudo simplificado), sin scripts. Lo usan el selector de idioma y la franja oficial de OGTIC. Capturas a 24×18 y 20×14: se ve igual salvo el escudo, simplificado |
| 4a. D-9 / S-3 | El Personalizador valida en vivo: una URL inválida, un teléfono inválido, una imagen que no es de la biblioteca, un texto de más de 200 caracteres o un párrafo de más de 600 muestran un mensaje en español en el campo y no se guardan en silencio |
| 4b. Pantallas de estado | Nueva sección del panel "Páginas de estado y error". `404.php` (padre e hijo) mejorada: mensaje, buscador accesible y hasta 3 enlaces útiles editables. Nuevas plantillas elegibles (Páginas → Editar → Plantilla), con el texto del editor debajo: Mantenimiento o sin servicio (503, con `Retry-After`), Acceso restringido (403), Contenido no disponible (410) y Gracias o confirmación. Todas con el estilo de la 404 original, sin contenido inventado. Verificado: códigos HTTP 503/403/410/200/404, un solo `h1`, sin desborde a 320/768/1280, 0 textos bajo el umbral de contraste |

Revisadas y descartadas: búsqueda sin resultados (ya existe y se revisó: conteo y aviso editables); 500 y errores de servidor (los emite el servidor, no el tema); login (lo cubren WordPress y sus plugins); cookies y consentimiento (ADR 007).

Desviaciones visuales: botón "Buscar" de la 404 #f47e20 → #a84a0a (el texto blanco no llegaba a 4,5:1); texto de la 404 #666666 → #595959; la 404 pasa a tener el `h1` en el título y el "404" como texto grande; el sello deja de aparecer en la franja gris sobre el pie de la portada (se quitan 112 px a 768 y 1280 px) y se ve en el pie, también en móvil (+37 px a 320 px); escudo de la bandera simplificado; en el selector de idioma y la franja de OGTIC el icono de la bandera pesa 563 bytes.

Validación: `php -l` limpio; runner PHP 55 casos / 1348 aserciones / 0 fallos; node en verde (338 comprobaciones en el test de plantillas, nuevas para sello, pie, contacto, estados, bandera y memoización; ajustado el test de frontera para la 404 con pantalla de estado); CDP a 320/768/1280 px sin desborde, red solo con jsDelivr (4) más el iframe del sello al llegar al pie (be.nortic.ogtic.gob.do, 1 petición), 0 fallos. Siembras temporales eliminadas.

Pendientes: D-8 (actualización automática desde portales oficiales: lo analiza otro rol) y D-10 (se mantiene a propósito; a futuro irá a bloques) sin tocar; la CEO debe cargar los datos de contacto y confirmar el teléfono de la mesa de ayuda (+1 (809) 286-1009 o +1 (809) 533-3686); M-3, M-4 y M-8 quedan cerrados con esta tanda.

### Cierre de O-1
Mantenimiento (503), Acceso restringido (403) y Contenido no disponible (410) envían `X-Robots-Tag: noindex, nofollow` y la meta robots por `wp_robots`; la 503 conserva `Retry-After: 3600` y la 410 envía `Cache-Control: no-cache, no-store, must-revalidate`. Verificado con cabeceras HTTP reales en Local (páginas temporales, eliminadas): Gracias (200) y la 404 no cambian. Prueba estática nueva que falla sin el cambio.

Pendientes sin tocar: O-2 a O-6. O-5 (una página ya asignada con el nombre antiguo de plantilla pierde la plantilla) debe verificarse en producción antes de publicar.

## Cierre de menores de la revisión (commit c37cf67)
| Id | Cambio |
|---|---|
| M-13 | Los pies del tema padre (claro y oscuro) muestran Facebook, YouTube, Instagram, X y Threads (de Datos institucionales > Redes sociales) y, desde la nueva sección "Pie del tema padre: redes y enlaces adicionales" de Portal LMD, LinkedIn, TikTok, WhatsApp y Foro (por defecto `/foro`, como en 58b2e4e), más el enlace "Formulario de Contacto" (texto y página editables, por defecto la página Contacto). Todo se oculta si está vacío. Se implementó en el registro de contenido y no en el esquema `lmd_portal_options` para no alterar el ADR 001 ni la migración. Diferencias con 58b2e4e que quedan: LinkedIn, TikTok, WhatsApp y Foro empiezan vacíos o con `/foro` (no se heredan los `theme_mods` genéricos tipo https://linkedin.com); TikTok y Threads salen como texto porque Remix Icon 2.5.0 no tiene su icono; el enlace al formulario también aparece en el pie oscuro (antes solo en el claro). El pie del hijo (el activo) no cambia |
| M-9, M-10 | Se borró `404.php` del hijo (hereda la del padre) y la prueba exige un único `<h1` en `estado.php` |
| M-11 | Las pruebas del sello quitan sus propios filtros con `remove_filter` y se eliminó la variable sin uso |
| M-12 | `esc_url( 'mailto:' . $correo, array( 'mailto' ) )` en los tres pies |
| M-14 | README y guía: el texto del editor en las pantallas de estado pasa por `wp_kses_post` (admite formato y enlaces, no formularios, iframes ni incrustaciones) |

Validación: `php -l` limpio, runner PHP 55 casos / 1372 aserciones / 0 fallos (caso nuevo de pies con todas las redes y ocultos si vacíos), node en verde (347 comprobaciones), CDP a 320/768/1280 px sin desborde, red solo con jsDelivr, 404 del hijo servida por la del padre. Pendientes sin tocar: S-1 a S-8, O-2 a O-6 y las decisiones de la CEO (teléfono, D-8, D-10).

## Cierre de observaciones abiertas (rama Development, commits bad5b95 y 05d2c67)
| Id | Cambio |
|---|---|
| O-2 | Los pies del padre (claro y oscuro) y del hijo imprimen cada columna solo si tiene algún dato: CONÓCENOS, CONTÁCTENOS, BÚSQUENOS e INFÓRMATE ya no quedan con encabezado vacío. Pruebas PHP con y sin datos |
| O-3 | El pie claro del padre ya no trae cuatro enlaces fijos: Portal LMD → "Pie del tema padre: redes y enlaces adicionales" tiene texto y dirección de cada uno (por defecto los actuales: ¿Quiénes Somos?, Marco Legal, Servicios y Noticias, sin `#`), ocultos si están vacíos. El pie del hijo usa el menú "Pie: Conócenos" y ahora oculta el encabezado si no hay menú |
| O-4 | `.stamp-box` con `min-width: 80px`. Reproducido el defecto (32 px a 320 px con un contenedor que se ajusta al contenido, como el pie del padre) y corregido (80 px); el hijo sigue en 93-100 px |
| O-6 | Un teléfono con etiquetas conserva el valor válido sin ellas; si solo había etiquetas, el Personalizador avisa y no se guarda. Nunca se vacía en silencio |
| S-1 | Una sola función de portales, `lmd_get_portales_interes()`; los dos encabezados del padre y el del hijo la usan (el del padre también muestra el portal adicional del Personalizador) |
| S-2 | Selector de idioma con una sola opción: se quitó el desplegable; queda el enlace con la bandera y la flecha, sin cambio de aspecto |
| S-3 / S-4 | Límites de 200 y 600 caracteres en la ayuda del panel y en el README; el README explica cómo regenerar el subconjunto de iconos y `home-utilities.css` (sin la regla `.collapse`) |
| S-6 | La prueba exige `private $lmd_parent_id` antes de `start_lvl()` y el docblock propio de este |
| S-7 | La plantilla Gracias envía `noindex, nofollow` (meta robots y `X-Robots-Tag`); la prueba que decía lo contrario se invirtió |
| S-8 | `lmd_attachment_id_from_url()` usa una versión en la clave que `add_attachment` y `delete_attachment` incrementan (y vacían el grupo si el caché de objetos lo permite); prueba incluida |

**Lista de verificación previa a publicar (O-5 y S-5)**, también en el README: (1) volver a elegir la plantilla de las páginas que usaban `page-contacto.php`, `page-transparencia.php`, `page-carta-compromiso.php`, `page-preguntas-frecuentes.php` y `page-mapa-del-sitio.php`; (2) regenerar los enlaces permanentes por el CPT `certificacion` sin URL pública; (3) cargar los datos de contacto; (4) cargar el vencimiento de cada sello; (5) definir la constante del token METM en `wp-config.php`; (6) revisar el pie con y sin datos, el sello y los códigos 503/403/410.

Validación: `php -l` limpio; runner PHP 74 casos / 1587 aserciones / 0 fallos; node en verde (366 comprobaciones en el test de plantillas); CDP a 320/768/1280 px sin desborde, red solo con jsDelivr (4) y 0 fallos; el aspecto de la portada no cambia a 320 y 768 px (a 1280 px solo el rectángulo dinámico de 210×16 px ya conocido). Siguen pendientes, sin tocar: D-8, D-10 y el ADR 008 Fase 1/2; los datos de contacto y el teléfono de la mesa de ayuda dependen de la CEO.
