---
tags: [portal-institucional-lmd, qa]
fecha: 2026-11-24
rama: test-78ab576eca74bb38715e4aa9e5ca830e850d0840
commits: e4413e6, 9bc4f57, d2ee3c8, 9c5e9bf, 678512a, 2770d4d
version_tema: 2.1.0-dev
---
# QA - rama test-78ab576: normativa y contenido editable

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Informe del desarrollador: [[Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable]]

Entorno: Local WP `http://lmd.local/` (tema hijo activo, PHP 8.4.28, Chrome por CDP, sin tocar mysqld). Base de comparación: copia temporal de `58b2e4e` renderizada con el mismo contenido (retirada). Todo se midió en local, no en producción.

## Veredicto: RECHAZADO
La estructura, el aspecto, la normativa de terceros y el contenido editable están sólidos. Se rechaza por 1 defecto Alto y 3 Medios que incumplen justo lo que la rama pretende cerrar (contraste, reflujo a 320 px, operabilidad por teclado). Son correcciones pequeñas; tras ellas, re-verificación parcial.

## Tabla criterio - resultado - evidencia
| Criterio | Resultado | Evidencia |
|---|---|---|
| `php -l` en los 76 PHP versionados | OK | 0 errores |
| Suite PHP del tema | OK | 51 casos, 1195 aserciones, 0 fallos |
| Suites node (5 archivos) | OK | 98/98, 208/208, 27/27, 23/23 y escenarios de reinicio de provincia OK |
| Aspecto igual a 58b2e4e salvo lo documentado | OK con 1 desviación no documentada (D-5) | Comparación por sección a 320/768/1280 (píxeles y estilos). Cabecera, carrusel y cifras: 0 % de diferencia a 768 y 1280. Servicios, directorio, transparencia y agenda: solo lo documentado. Pie y noticias: desfase de 1 px por redondeo, no real |
| Sustitución de Tailwind CDN por `home-utilities.css` | OK | Carrusel y cifras idénticos a 1280 y 768; a 320 el carrusel difiere por D-5; el resto sin diferencias |
| Desborde horizontal 320/768/1280 | OK salvo búsqueda (D-3) | scrollWidth = clientWidth; portada antes 426 px a 320, ahora 320 |
| Red real: solo `cdn.jsdelivr.net` | OK con matiz (D-6) | Caché y cookies limpias, antes de consentimiento: 4 peticiones jsdelivr, 0 a Google, gstatic, cdnjs, flagcdn, raw.githubusercontent, Tailwind; 0 fallidas, 0 errores de consola |
| Versión fija y SRI | OK | Bootstrap 5.2.1, ssd-lib y official-header por hash de commit, todos con `integrity` sha384 y `crossorigin` |
| 0 `href="#"` servidos | OK | Portada, 7 páginas, búsqueda y 404: 0; con campos vacíos, rellenos y hostiles: 0 |
| 0 `href="#"` en el código | FALLA parcial (D-7) | `shortcodes.php` 281 y 284 (fallback `'#'`), navwalker 533 (clase `disabled`); no reproducido en runtime |
| Teclado: submenús Tab/Enter/Espacio/Escape | FALLA parcial (D-4) | Tab, Enter y Escape OK a 1280 y 320; Espacio no abre el disparador `role="button"` |
| Foco visible | OK | Anillo 3 px #002d5d en saltar, logo, buscador, menú y subítems (Tab real por CDP) |
| Landmarks, idioma, título, saltar al contenido | OK | 1 `main`, 1 `h1`, `lang="es"`, títulos únicos, skip link con destino, migas con `aria-current`, 0 ids duplicados, 0 imágenes sin `alt` |
| Contraste normal (4,5:1 texto) | FALLA (D-1, D-2) | Script propio sobre fondos planos: portada sin fallos salvo lo anotado; títulos de transparencia ya legibles (antes 1:1) |
| Alto contraste | No probado | No se encontró interruptor |
| Contenido editable: 198 campos en el Personalizador | OK | 198 campos = 198 ajustes = 198 controles en 18 secciones del panel, 0 huérfanos, todos con `edit_theme_options` |
| Defaults idénticos al original | OK | 0 diferencias entre `lmd_hc()` y el valor por defecto; render con defaults igual al base |
| Guardar valor cambia la salida | OK | Siembra en memoria con marcador por campo: 190 de 196 aparecen en portada o plantillas; los 6 restantes son condicionales (estados vacíos, servicios publicados, entradas que completan el carrusel) |
| Campo vacío oculta el elemento | OK con matiz (D-8) | 198 vacíos: sin avisos PHP, sin `#`, 1 `h1`, sin desborde; quedan cascarones y 4 encabezados vacíos |
| Saneamiento por tipo / XSS | OK (D-9 menor) | `<script>`, `onerror`, `javascript:`, `data:`, `//host`, `vbscript:` rechazados; teléfono, número, imagen y categoría validados; 0 scripts ni atributos inyectados en 8 páginas |
| Capacidad y rechazo sin ella | OK | administrador: sí; editor y suscriptor: no; `check_capabilities()` del editor = falso |
| Plantillas nuevas (Contacto, Transparencia, Carta, FAQ, Mapa, búsqueda, 404, migas) | OK con defectos (D-2, D-3, D-12) | Sin avisos PHP; 1 `main`, 1 `h1`, migas, estado vacío, textos editables; sin desborde salvo búsqueda |
| Sin contenido institucional inventado en plantillas | OK con matiz | Transparencia reutiliza los 4 accesos de la portada (marcados pendientes de verificar); FAQ solo aviso; Contacto toma datos de las opciones |
| Parciales muertos retirados no referenciados | OK | `git grep` sin resultados |
| Versión 2.1.0-dev coherente | OK | `style.css`, `LMD_VERSION` y README = 2.1.0-dev; hijo 2.0.0-alpha.1 documentado |
| README con guía "dónde cambio qué" | OK | Tabla en la nota del desarrollador; README del tema actualizado |
| Menciones a herramientas de asistencia | OK en lo validado | 0 en el árbol versionado y 0 en los 6 commits. Existentes, sin modificar: 58b2e4e, 6275be5, 088d106, 5c6b983, 98f463c, 7405ad9, 475d728, 138341b, af9a939 (coincide con el informe del desarrollador) |

## Defectos
### Alta
**D-1. Título "Mesa de Ayuda a los Gobiernos Locales" ilegible (contraste cercano a 1:1).** Portada, sección agenda y mesa de ayuda. Pasos: abrir `/` a cualquier ancho. Esperado: texto legible (WCAG 1.4.3). Obtenido: h3 `rgb(0,45,93)` sobre degradado #002d5d a #0A2540 (captura 1280). Ya existe en 58b2e4e y no está en las desviaciones: es el mismo defecto que se corrigió en los accesos de transparencia.

### Media
**D-2. Plantilla Transparencia: enlaces de tarjeta con 3,55:1 y tipografía de respaldo serif.** `.card-link` de la biblioteca SDD: #0087ff, 12 px, sobre blanco, familia `Inter` no cargada (cae a serif subrayada). Esperado: >= 4,5:1 y tipografía del sitio. Obtenido: 3,55:1 en los cuatro enlaces. Además la introducción y las tarjetas se ven sin estilizar frente al resto del sitio.
**D-3. Desborde horizontal a 320 px en la búsqueda.** Pasos: `/?s=` a 320 px. Esperado: sin desplazamiento horizontal (1.4.10). Obtenido: scrollWidth 503 > 320 por un resultado titulado con la URL `https://nortic.ogtic.gob.do/instituciones/LMD` (entrada de certificación). Con una búsqueda normal no ocurre. Corregir con ajuste de palabra larga en el título. Relacionado (Menor): la búsqueda vacía lista las 270 entradas y mezcla certificaciones.
**D-4. Espacio no activa el disparador de submenú.** Pasos: foco en "Sobre Nosotros" (enlace `role="button"` sin URL), pulsar Espacio. Esperado: alterna `aria-expanded` como Enter. Obtenido: sin cambio (Enter y Escape sí funcionan). La variante con botón conmutador separado no se probó (el menú actual no tiene ese caso).

### Menor
- **D-5. Desviación no documentada en el carrusel a 320 px.** El contenedor de imagen añade `bg-gov-blue-dark`; donde la imagen no cubre los 380 px, el fondo pasa de degradado grisáceo a azul sólido #0A2540. Es una mejora de legibilidad, pero debe constar.
- **D-6. Segundo host de terceros al desplazarse.** El iframe del sello `be.nortic.ogtic.gob.do/stampprocesses/stamp/453` (CPT Certificaciones, carga diferida) se pide al bajar al pie; también ocurre en el base. Es sitio oficial OGTIC, pero el informe afirma que jsdelivr es el único.
- **D-7. Quedan `'#'` en el código:** `inc/shortcodes.php` 281 y 284 (reporte sin PDF, usado por la plantilla Carta Compromiso) y navwalker 533 (clase `disabled`). No reproducido en runtime.
- **D-8. Estado vacío total deja cascarones.** Con los 198 campos vacíos quedan la tarjeta del directorio con campo en blanco, la tarjeta oscura del visor, la agenda y la mesa de ayuda sin contenido, y 4 encabezados vacíos.
- **D-9. Saneamiento sin retroalimentación.** Una URL inválida en un campo de portada se vacía en silencio (la validación del Personalizador no avisa); un byte NUL en texto se conserva (inocuo al escapar).
- **D-10. Editorial no editable desde el panel:** insignia "NOTICIAS" de cada tarjeta, encabezados del pie (CONÓCENOS, CONTÁCTENOS, BÚSQUENOS), "Actualidad destacada", títulos "Categorías de noticias" y "Últimas noticias" del mapa del sitio, textos del shortcode de la Carta ("SECCIONES", "Sobre la Carta Compromiso").
- **D-11. Pie del tema padre con datos fijos y distintos:** `footer-light.php` trae tel. 1-809-533-3686, correo y dirección en código (el hijo activo usa las opciones: 286-1009). Solo afecta si se activa el padre solo.
- **D-12. Otros:** "SECCIONES" de la Carta a 4,45:1; las migas de "Quiénes somos" usan `aria-label="breadcrumb"` (inglés) y no "Migas de pan"; página Carta con saltos de encabezado (H1 a H3).

## Clasificación del barrido de textos
Editorial editable (campo): titulares, cifras, servicios, directorio, transparencia, noticias (Entradas), agenda, mesa de ayuda, textos de plantillas, contacto y redes. Editorial no editable: ver D-10. Rótulos de interfaz (aceptables): etiquetas aria, "Saltar al contenido", "Migas de pan", controles del carrusel, estados del buscador, nombres de iconos, provincias.

## Decisiones para la CEO
1. Autorizar la corrección de D-1 a D-4 y una re-verificación parcial.
2. Teléfono de la mesa de ayuda: el panel muestra 286-1009; la spec indica 533-3686. Confirmar cuál publicar.
3. ¿El sello OGTIC (iframe) se acepta como excepción documentada a "solo jsdelivr"?
4. ¿Se acepta el fondo sólido del carrusel a 320 px (D-5) como desviación?
5. ¿Hace falta editar desde el panel las insignias y encabezados del pie (D-10)?

## Lo no probado
Personalizador en el navegador con sesión de administrador (solo registro, saneamiento y capacidades por PHP); alto contraste (no se halló interruptor); lectores de pantalla y otros navegadores; contraste sobre degradados e imágenes (solo revisión visual); Tab con botón conmutador de submenú; sitio con el tema padre activo; shortcodes con reportes sin PDF; producción; API del directorio METM; PDF de la Carta.

## Limpieza
Páginas temporales (7), mu-plugin, dos temas temporales y perfiles de Chrome retirados. Conteos antes/después: entradas 4811/4811, metadatos de entradas 33009/33009, usuarios 31/31, términos 543/543, hash de opciones (sin transitorios) idéntico; opciones 1427/1383 (transitorios caducados) y `usermeta` 680/681 (un metadato no atribuible a una siembra). Las páginas temporales avanzaron el autoincremento de IDs. `git status` limpio; no se tocó `.vscode/settings.json` ni el stash.

## Segunda ronda (re-QA acotado, commits e720ad3 y 6050612)
Medido de forma independiente en `http://lmd.local/` con la copia temporal de 58b2e4e, siembras temporales (páginas con título largo, menú modificado solo en memoria) ya revertidas.

| Defecto / criterio | Resultado | Evidencia |
|---|---|---|
| D-1 título "Mesa de Ayuda…" | OK | h3 `rgb(255,255,255)` sobre degradado #002d5d a #0A2540 a 320/768/1280 (antes ~1:1); captura revisada |
| D-1 contraste sobre degradados e imágenes | OK por revisión visual y estilos calculados; muestreo automático no concluyente | El muestreo de píxeles bajo el texto dio falsos positivos en chips con fondo propio (la captura no coincidía con el diseño), por lo que no se afirma una cifra. Revisados a ojo: titular del carrusel y leyenda del visor SIG legibles |
| Velo del carrusel (<= 640 px) | OK | `rgba(10,37,64) .95/.8/.5`; titular blanco legible; sin solapes |
| Tarjeta del visor SIG apilada (<= 480 px) | OK | Estado, leyenda y botón apilados, sin solapes (en 58b2e4e se pisaban). Sin imagen de mapa remota: degradado, ya documentado |
| D-2 enlaces de tarjeta de Transparencia | OK | color #002d5d (>= 10:1), Poppins 14 px cargada (`document.fonts.check`) |
| D-3 `/?s=` y `/?s=zzqlong` (título URL de 90 caracteres) | OK | Sin desborde a 320/768/1280 |
| D-3 Transparencia, Carta y Contacto con título largo sin espacios | FALLA | Ver D-14 |
| D-4 Espacio, Enter, Escape | OK | Disparador `role="button"` y enlace con URL + botón conmutador (menú alterado en memoria), a 1280 y 320: Espacio abre y cierra, Enter abre, Escape cierra y devuelve el foco, Tab entra al submenú |
| D-5 carrusel a 320 px | OK con matiz (D-15) | Imagen llena la diapositiva con velo; ya no hay fondo sólido visible |
| D-6 README y Fix | OK | Ambos citan jsDelivr (4 peticiones) y el iframe `be.nortic.ogtic.gob.do` al llegar al pie, con excepción pendiente de la CEO |
| D-7 `'#'` | OK | `shortcodes.php` y navwalker sin `'#'` como valor de enlace (solo comparaciones `'#' !== url`); `href="#"` servidos: 0 en 10 URL (portada, 6 plantillas, 2 búsquedas, 404) |
| D-12 migas, SECCIONES, jerarquía | OK | Todas las migas `aria-label="Migas de pan"` (incluida Quiénes somos); "SECCIONES" rgb(86,93,100) sobre blanco (~6,5:1); Carta H1, H2, H2, H2 |
| Regresión | OK | `php -l` 0 errores; runner PHP 51 casos, 1195 aserciones, 0 fallos; node 98/98, 218/218, 27/27, 23/23 y escenarios de provincia OK; red real antes del consentimiento: solo jsDelivr (4) y, al bajar, el iframe del sello; 0 fallidas |
| Menciones a herramientas de asistencia | OK | 0 en el árbol y 0 en los 8 commits nuevos de la rama (los 9 históricos anteriores siguen sin modificar) |

### Defectos nuevos o abiertos
- **D-14 (Media). Desborde con título largo sin espacios en las migas.** `li.breadcrumb-item.active` no corta la palabra: página de Transparencia con título de 90 caracteres sin espacios desborda a 320, 768 y 1280 px (scrollWidth hasta 1313); Carta y Contacto a 320 y 768. La regla `overflow-wrap:anywhere` de `main.css` cubre `.lmd-page h1..a` pero no las migas. Corrección de una regla CSS en `migas.php`/cabecera.
- **D-15 (Menor, no documentado). El recorte de la foto del carrusel cambió también a 768 y 1280 px** (antes 0 % de diferencia con 58b2e4e, ahora 20 % y 64 %): `img.h-full{height:100%}` se aplica a todos los anchos, no solo a 320. Es visualmente aceptable (la foto cubre la diapositiva), pero el Fix solo lo anuncia para 320 px.
- **D-13 (Menor, ya existía en 58b2e4e y se me pasó en la primera ronda). Tarjeta del directorio a 320 px:** "¿Prefieres la vista geográfica?" se pinta letra por letra en vertical, el título corta "Ayuntamient/os" y el selector y el campo recortan su texto. Igual en la base; no es regresión, pero contradice el objetivo de reflujo.

### Lo no probado (segunda ronda)
Contraste cuantitativo sobre fotos y degradados (método automático descartado); Personalizador con sesión; alto contraste; lectores de pantalla; producción.

### Limpieza
Nueve páginas temporales, mu-plugin y dos temas temporales retirados. Conteos antes/después idénticos: entradas 4811, postmeta 33009, usuarios 31, usermeta 681, términos 543, opciones 1383, relaciones de términos (menús) y hash de opciones iguales. `git status` limpio.

## Veredicto final (segunda ronda): RECHAZADO
D-1, D-2, D-4, D-5, D-6, D-7 y D-12 quedan corregidos y verificados. Se mantiene el rechazo solo por D-14, que incumple el criterio de no desborde (1.4.10) con títulos largos en Transparencia y Carta; es una regla CSS. Con D-14 corregido y confirmado (y D-15 documentado), recomiendo APROBADO sin otra ronda completa.

## Tanda de decisiones de la CEO (commits cba648f, 7a21d6e, 995de98, fc3135a; HEAD fc3135a)
Medido de forma independiente en `http://lmd.local/` con copia temporal de d90ecb7 (retirada), siembras temporales en memoria o en páginas (retiradas).

| Criterio | Resultado | Evidencia |
|---|---|---|
| Contacto editable (D-11): pies del padre (claro y oscuro), del hijo y página Contacto | OK | Con datos reales los 4 pies y Contacto muestran teléfono, fax, correo, dirección y redes de Datos institucionales y Redes sociales. Con la opción vacía no aparece ninguno (0 valores fijos); Contacto muestra el aviso de estado vacío. Barrido del código: solo quedan valores por defecto en `home-content.php` (mesa de ayuda, marcados pendientes) |
| Campos "(pendiente de verificar)" | OK | Teléfono, fax, correo, dirección y horario rotulados así en el Personalizador |
| Saneamiento de teléfono, correo y URL | OK | Teléfono `abc` y correo `no-es-correo` o de otro dominio dan error en español; `<script>` se limpia; `javascript:` y `http://` se rechazan en redes |
| WhatsApp: número y enlace del mismo campo | OK | Verificado en la ronda anterior con el mismo registro; sin cambios |
| Sello OGTIC (M-3) | OK | `lmd_stamp_url` acepta solo https en `be.nortic.ogtic.gob.do` y `nortic.ogtic.gob.do`; rechaza http, otros hosts, sufijos engañosos, credenciales, `//host` y `javascript:`. Iframe servido con `sandbox=""`, `referrerpolicy="no-referrer"`, `loading="lazy"` y `title`. Host hostil: 0 iframes y 0 apariciones; degrada a enlace de texto si el enlace de verificación es válido, o no imprime nada |
| Red real, antes del consentimiento | OK | Solo jsDelivr (4) y, al llegar al pie, `be.nortic.ogtic.gob.do` (1); 0 fallidas, 0 errores de consola |
| Sello NORTIC A3 al final del pie | OK | Una sola instancia, dentro del pie y sobre la barra azul; 0 en `<main>`; sin franja gris (captura 1280 y 320). Sin solapes con "SÍGANOS" ni "Desarrollado por" (el sello termina antes de la barra a 320/768/1280, hijo y padre claro y oscuro). Visible. Prueba estática (338/338) falla si vuelve antes de las columnas |
| `.collapse` eliminada no rompe colapsables | OK | Portales de interés y "Certificaciones obtenidas" abren y cierran a 320 y 1280, igual que en la base |
| M-4 caché de `lmd_attachment_id_from_url()` | OK | 1 consulta la primera vez, 0 la segunda |
| M-8 `dominican-flag.svg` | OK | 563 bytes, sin scripts ni referencias externas; bandera legible a 23x15 (captura ampliada); solo cabeceras la usan (alt vacío) |
| D-9 avisos del Personalizador | OK a nivel PHP | `WP_Customize_Setting::validate` devuelve error en español para URL, teléfono e imagen inválidos y para texto de más de 200 y textarea de más de 600; válidos devuelven true. En navegador con sesión de administrador: no probado |
| 404 padre e hijo | OK | HTTP 404; "404", título, mensaje, buscador, botón #a84a0a con texto blanco (~6,6:1), texto #595959 (~6,9:1); enlaces útiles ocultos si están vacíos; sin desborde; 0 `href="#"` |
| Plantillas Mantenimiento, Acceso restringido, Contenido no disponible, Gracias | OK | HTTP 503 (con `Retry-After: 3600`), 403, 410 y 200; texto del editor debajo; estado vacío con los textos por defecto, sin contenido inventado; sin desborde a 320/768/1280; un `main` y un `h1`. Páginas con slug `mantenimiento`, `acceso-restringido` y `gracias` y plantilla por defecto responden 200 (no se aplican solas) |
| Aspecto de la portada | OK | Contra d90ecb7: 10 secciones con 0 % de diferencia en 320/768/1280; agenda cambia solo en la franja inferior (el sello duplicado); cabecera 12 a 14 píxeles (bandera). `main` pierde 112 px a 768 y 1280 y a 320 (el pie gana 149 px y el documento 37 px) |
| `href="#"` servidos | OK | 0 en 13 URL (portada, 5 plantillas, 4 estados, 404, 2 búsquedas) |
| Regresión | OK | `php -l` 0 errores; runner PHP 55 casos, 1348 aserciones, 0 fallos; node 98/98, 338/338, 27/27, 23/23 y escenarios de provincia; sin desborde a 320/768/1280 en portada, plantillas y estados |
| D-14 de la segunda ronda | OK | Página de Transparencia con título de 130 caracteres sin espacios: sin desborde a 320/768/1280 |
| Menciones a herramientas de asistencia | OK | 0 en el árbol y 0 en los 16 commits de `58b2e4e..HEAD` |

### Observaciones (Menores, no bloquean)
- **O-1.** Las páginas 403, 410 y 503 no llevan `noindex` ni `X-Robots-Tag`; el 410 no envía `Cache-Control: no-cache` (sí lo envían 403, 503 y 404). El código HTTP ya indica a los buscadores el estado, pero para el 403 conviene `noindex`.
- **O-2.** Con los datos de contacto vacíos, los pies dejan los encabezados "CONTÁCTENOS"/"BÚSQUENOS" (hijo) o "CONTÁCTANOS"/"BÚSCANOS" (padre) sin contenido debajo.
- **O-3.** Pie claro del padre: los enlaces de "CONÓCENOS" (¿Quiénes somos?, Marco Legal, Servicios, Noticias) siguen fijos en el código con rutas `/quienes-somos`, `/marco-legal`, etc. No son datos de contacto, pero no son editables.
- **O-4.** Con el tema padre solo activo, a 320 px el sello se reduce a 32 x 32 px (a 768 y 1280 mide 100 x 100); el hijo lo muestra a 93 x 93.
- **O-5.** Las plantillas de página se movieron a `page-templates/` con nombres nuevos (`plantilla-*.php`): cualquier página ya asignada con el nombre anterior (`page-contacto.php`, etc.) pierde la plantilla al actualizar. En este sitio local ninguna estaba en uso; en producción, revisar antes de publicar.
- **O-6.** Un teléfono con etiquetas (`<script>1</script>`) se vacía en silencio al guardar en Datos institucionales (sin mensaje).

### Lo no probado (esta tanda)
Personalizador en navegador con sesión de administrador (el aviso se probó a nivel de validación PHP); alto contraste; lectores de pantalla; producción; contraste sobre degradados e imágenes de forma cuantitativa.

### Limpieza
22 páginas temporales, mu-plugin y dos temas temporales retirados. Conteos antes/después idénticos: entradas 4811, postmeta 33009, usuarios 31, usermeta 681, términos 543, opciones 1399, hash de opciones y relaciones de menús iguales. Nota: las opciones eran 1383 en la ronda anterior y 1399 al empezar esta (cambio ajeno a mi siembra, previo a mis pruebas). `git status` limpio.

## Veredicto final (tanda de decisiones de la CEO): APROBADO
Los cuatro commits cumplen lo verificado. Las seis observaciones son menores y se dejan a criterio de la CEO (O-1 y O-5 son las que conviene decidir antes de publicar).

## Fase 0 del ADR 008 y observaciones cerradas (rama Development, HEAD 05d2c67) - PARCIAL
Commits sobre c37cf67: 7a9ca34, 5a0b4b8, bad5b95, 05d2c67. Los hashes de las secciones anteriores cambiaron con la reescritura del historial (tabla en el Fix de limpieza).

**Estado: verificación interrumpida.** A mitad de la prueba el sitio Local (`lmd.local`, nginx, PHP y MySQL) dejó de responder (conexión rechazada; sin procesos mysqld ni nginx). No lo levanté por mi cuenta (regla de entorno). Lo pendiente necesita el sitio activo y se marca abajo.

| Criterio | Resultado | Evidencia |
|---|---|---|
| `php -l` en los PHP versionados | OK | 0 errores |
| Runner PHP | OK | 74 casos, 1587 aserciones, 0 fallos |
| Suites node | OK | 92/92, 366/366, 27/27, 23/23 y escenarios de provincia |
| Menciones a herramientas de asistencia | OK | 0 en el árbol y 0 en los 31 commits de `78ab576..HEAD` de Development |
| Directorio sin datos de prueba | OK | Sin red ni caché: `WP_Error lmd_directory_unavailable` con estado 503 (antes, 32 provincias de prueba como `origin`); con el filtro `lmd_directory_use_mock_fallback` activo, la búsqueda de entidades da error; barrido del tema fuera de `tests/`: 0 fixtures y 0 referencias al filtro |
| Caché antigua | OK | Éxito y luego fallo de transporte o 5xx: `stale-cache` con `notice` y `stale_age`; la caché buena no se pisa |
| Token solo por constante | OK | Una sola cabecera `Authorization: Bearer` con el token de la constante; sin `X-API-Key`; un token puesto en la base de datos no viaja y genera aviso a administradores sin imprimir el valor; `lmd_get_secret` rechaza nombres inválidos y la opción de BD. Token en logs: 0 (línea de registro genérica); en cuerpos simulados de error: no se refleja |
| Lista blanca y URL | OK | 14 de 15 variantes hostiles rechazadas sin hacer la petición (subdominio, sufijo engañoso, `http`, credenciales, puerto 8443, IP, localhost, IPv6, metadatos 169.254, `ftp`, `//`); se aceptan `:443` y el host en mayúsculas (equivalentes al host válido) |
| Límites y respuestas anómalas | OK | `redirection=0`, timeout 6 s, `limit_response_size` 1 MB, `reject_unsafe_urls`; 3xx, 5xx, `text/html`, cuerpo de 1 MB, `Content-Length` excesivo, JSON inválido, esquema inválido y error de transporte devuelven su código; la respuesta de esquema inválido no escribe caché |
| Pausa tras 3 fallos | OK | Intentos 1 a 3 hacen petición; 4 y 5 devuelven `lmd_directory_breaker_open` sin petición; un éxito reinicia la salud |
| Avisos del escritorio | OK | Administrador: aviso de origen caído y aviso de token en base de datos (sin valor ni URL); editor y sin sesión: ninguno |
| Contra el código anterior (c37cf67) | OK (fallan, como debe) | Sin red ni caché devolvía 32 provincias como `origin`; enviaba `Authorization` y `X-API-Key`, `redirection=5`, timeout 4 s; con host subdominio hostil hacía la petición; aceptaba `http`; no existían `lmd_get_secret` ni `lmd_directory_get_token` |
| Sellos: vigencia y CPT no público | OK por lectura del código; runtime pendiente | `lmd_sello_es_visible` omite los vencidos en pie y shortcode (vigente hasta el día de vencimiento inclusive, sin fecha se muestra y se avisa); CPT con `public`, `publicly_queryable`, `rewrite` y `show_in_rest` en false. Falta ver el 404 de `/certificaciones/<slug>/`, la REST oculta y el pie con sellos sembrados |
| Gracias con noindex (S-7) | OK por lectura del código; runtime pendiente | `wp_robots_no_robots` y `X-Robots-Tag: noindex, nofollow` en la plantilla |

### Pendiente por la caída del sitio local (no probado)
UI del directorio en "no disponible" y con aviso de caché antigua por CDP; REST por HTTP; pie del hijo y del padre con columnas vacías (O-2), 4 enlaces editables sin `#` (O-3), sello de al menos 80 px a 320 con el padre (O-4), selector de idioma (S-2), teléfono con etiquetas (O-6), invalidación de la caché de adjuntos (S-8), función única de portales (S-1) y documentación y pruebas (S-3, S-4, S-6, O-5); sellos con fecha vencida o sin fecha en el pie y shortcode; CDP a 320/768/1280 (reflujo, red, contraste, aspecto de portada) y `href="#"` servidos.

### Observación nueva (Menor, informativa)
El filtro `lmd_directory_upstream_response` sigue en el código de producción como punto de simulación; su resultado pasa por la validación de esquema, pero cualquier complemento podría usarlo para sustituir la respuesta del directorio. Valorar retirarlo o limitarlo a pruebas.

### Limpieza
Retirados los dos temas temporales (copia de c37cf67) y los mu-plugins temporales. No se sembró ninguna página. Las pruebas PHP usaron `pre_http_request` y caché de objetos en memoria; la opción `lmd_directory_health` se respaldó y restauró. No pude comparar conteos finales de base de datos porque el sitio quedó caído; conteos iniciales: entradas 4811, postmeta 33009, usuarios 31, usermeta 681, términos 543, opciones 1387. `.vscode/settings.json` aparece modificado en el repositorio (ajeno a esta prueba; no se tocó).

## Veredicto (Fase 0 y observaciones): PENDIENTE de completar
Lo verificado de la Fase 0 (conector, token, hosts, límites, pausa, caché, avisos) cumple y falla contra el código anterior. No emito APROBADO hasta completar las pruebas de runtime listadas.

## Fase 0 del ADR 008 y observaciones cerradas - COMPLETA (sustituye a la sección parcial anterior)
Rama Development, HEAD 05d2c67; commits 7a9ca34, 5a0b4b8, bad5b95 y 05d2c67 sobre c37cf67. Sitio Local restablecido tras la caída; conteos iniciales tomados de nuevo (entradas 4811, postmeta 33009, usuarios 31, usermeta 681, términos 543, opciones 1393; las opciones varían por transitorios).

| Criterio | Resultado | Evidencia |
|---|---|---|
| `php -l`, runner PHP, node | OK | 0 errores; 74 casos, 1587 aserciones, 0 fallos; node 92, 366, 27, 23 y provincias |
| Conector METM (token, hosts, límites, pausa, caché, avisos) | OK | Ver tabla de la sección parcial; casos con `pre_http_request`, sin red real. Contra c37cf67 fallan (32 provincias como `origin`, `X-API-Key`, `redirection=5`, timeout 4 s, host subdominio y `http` aceptados) |
| REST sin red ni caché | OK | `/wp-json/lmd/v1/directorio/provincias` y `/entidades`: 503 `lmd_directory_unavailable` con `retry_after` 30 y enlace al portal oficial; sin token ni cabeceras en la respuesta |
| REST con caché antigua | OK | Provincias: 200 `stale-cache` con `notice` y `stale_age` 7200 |
| UI del directorio sin red (CDP) | OK | La lista de provincias cae al catálogo estático (33 opciones); al buscar sale "Servicio no disponible temporalmente, Error HTTP 503" con "Reintentar búsqueda" e "Ir al portal oficial"; sin datos de prueba. Con caché antigua el selector usa las provincias guardadas y la búsqueda de entidades da el mismo aviso sobrio |
| Sellos con vigencia (pie del hijo) | OK | Sembrados 5 sellos: vigente, vence hoy, por vencer y sin fecha se muestran; el vencido (hace 3 días) se omite; el sello real sin fecha se sigue mostrando |
| Sellos con vigencia (shortcode `[certificaciones]`) | OK | 5 sellos impresos (el vencido ausente) |
| Avisos de sellos a administradores | OK | Lista el vencido, el que vence hoy, el que vence en 30 días y los sin fecha; solo con `manage_options` |
| CPT `certificacion` no público | OK | `/certificaciones/<slug>/` responde 404; `/wp/v2/certificacion` responde 404 (`rest_no_route`); `?certificacion=<slug>` no muestra la ficha; el pie y el shortcode siguen funcionando |
| O-2 columnas sin datos | OK | Hijo con opciones vacías: 0 encabezados; con datos: CONTÁCTENOS y BÚSQUENOS con contenido. Padre claro y oscuro (CDP y render): ningún encabezado vacío con y sin datos |
| O-3 enlaces editables del pie claro del padre | OK | 4 pares texto/dirección en "Pie del tema padre"; por defecto los de antes; vacíos se ocultan; 0 `href="#"` |
| O-4 sello >= 80 px con el padre a 320 | OK | `stamp-box` e iframe de 100 px en padre claro y oscuro (antes 32 px); el hijo 93 px |
| S-2 selector de idioma | OK | Un único enlace "Idioma del sitio: español", sin desplegable; la cabecera da 0 % de diferencia con c37cf67 a 320/768/1280 |
| O-6 teléfono con etiquetas | OK | `<b>+1 (809) 286-1009</b>` se guarda limpio; `<script>1</script>` avisa y no se guarda; `abc` avisa |
| S-8 caché de adjuntos | OK | 1 consulta y luego 0; `add_attachment` incrementa la versión de la clave |
| S-1 portales | OK | Una sola `lmd_get_portales_interes()` usada por las dos cabeceras del padre y la del hijo |
| S-3, S-4, S-6, S-7, O-5 | OK | Límites 200/600 en la ayuda y el README; README con regeneración de iconos y de `home-utilities.css` y la lista previa a publicar; prueba de `start_lvl` en las suites node; Gracias con `noindex` (código y suite) |
| Reflujo, contraste | OK | Sin desborde a 320/768/1280 en portada, 404 y búsqueda; 0 fallos de contraste en fondos planos; pies con y sin datos sin desborde |
| Red real antes del consentimiento | OK | Solo jsDelivr (4) y el iframe del sello (1) al llegar al pie; 0 fallidas; 0 errores de consola |
| `href="#"` servidos | OK | 0 en portada, 404 y 2 búsquedas |
| Aspecto de la portada | OK | Contra c37cf67: cabecera y las 7 secciones 0 % de diferencia en 320/768/1280; el pie cambia (2 a 5 %) solo por las columnas vacías que desaparecen |
| Menciones a herramientas de asistencia | OK | 0 en el árbol y en los 31 commits de `78ab576..HEAD` |

### Defectos
- **Alta / Media:** ninguno.
- **Menor 1 (mantenido):** el filtro `lmd_directory_upstream_response` sigue en el código de producción como gancho de simulación; pasa por la validación de esquema, pero cualquier complemento podría sustituir la respuesta del directorio. Retirarlo o limitarlo a pruebas.
- **Menor 2:** el shortcode `[certificaciones]` imprime el iframe sin lista blanca de hosts, sin `sandbox`, sin `referrerpolicy` ni `title` (el pie sí está endurecido); incoherente con M-3.
- **Menor 3:** la respuesta REST 503 del directorio lleva `retry_after` en el cuerpo pero no la cabecera `Retry-After`.
- **Menor 4:** con caché antigua, el aviso "información guardada" solo se muestra en los resultados de búsqueda; el selector de provincias usa los datos guardados sin aviso.

### Lo no probado
Personalizador en navegador con sesión de administrador (validación probada por PHP); alto contraste; lectores de pantalla; producción; la API real de METM (sin red, por regla); filtros de la lista blanca por constante (cubiertos por la suite del desarrollador en proceso hijo).

### Limpieza y conteos
Retirados 5 sellos sembrados (borrado definitivo), dos temas temporales, mu-plugins y perfiles de Chrome. Conteos finales iguales a los iniciales: entradas 4811, postmeta 33009, usuarios 31, usermeta 681, términos 543; opciones 1393 a 1392 (un transitorio caducado; el hash de opciones sin transitorios es idéntico). `.vscode/settings.json` figura modificado en el repositorio por un cambio ajeno; no se tocó.

## Veredicto final (Fase 0 del ADR 008 y observaciones cerradas): APROBADO
