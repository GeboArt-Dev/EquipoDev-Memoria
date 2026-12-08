---
tags: [portal-institucional-lmd, contenido]
tipo: propuesta-contenido
etapa_respira: "Producir (P)"
fecha: 2026-11-21
autor: copywriter
estado: borrador para aprobación del dueño y de Comunicaciones LMD
---

# Propuesta de Contenido: Arquitectura y plantilla de página interna

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Fuente principal: [[Inventario de Paginas Internas]] · Voz: [[Copy - UVP Voz y Pilares]] · Menú y flujos: [[Narrativa-y-UX]] · Norma: [[Brechas - A2 2023 y B2 2017]]

Otras propuestas de esta serie: [[Propuesta de Contenido - Sobre Nosotros]] · [[Propuesta de Contenido - Servicios]] · [[Propuesta de Contenido - Datos Abiertos, Noticias, Reportes y Contacto]] · [[Propuesta de Contenido - Plan de Migracion y Prioridades]]

**Diagnóstico de comunicación:** las 25 páginas WordPress hoy no dicen quién las mantiene, de cuándo son ni de dónde sale lo que afirman, y varias están vacías o con el aviso "Contenido en Actualización", así que el portal pide confianza sin dar prueba `[Seguro]` (Inventario, §4). Esta propuesta fija una sola estructura y una sola plantilla para que cada página diga qué es, de quién es y hasta cuándo está al día.

Taxonomía: `[Seguro]` visto en el sitio, el vault o el texto de la norma · `[Probable]` inferido · `[Especulando]` hipótesis. Marca `[por confirmar]` = lo debe aportar la LMD.

Alcance: solo páginas WordPress de `lmd.gob.do`. `/transparencia/` (Joomla) queda fuera: se enlaza, no se toca. Ninguna acción sobre producción (crear páginas, redirecciones, retirar contenido) se ejecuta sin autorización del dueño (Nivel 3, [[Decision - Autonomia de Ejecucion 2026-11-19]]).

---

## 1. Principios de la arquitectura

1. **Los nombres de la norma no se cambian.** A2 4.01.a pide no alterar orden ni nombres de la estructura obligatoria. Los nombres literales de A2 4.02 son: "Sobre nosotros" con "¿Quiénes somos?", "Historia", "Organigrama", "Dependencias" (si aplica), "Conoce al [título de la máxima autoridad]" y "Marco legal"; luego "Servicios", "Transparencia", "Noticias" y "Contactos" `[Seguro]` (texto A2 4.02.a-e). Un nombre como "Despacho del Presidente" no es el que pide la norma.
2. **La jerarquía de la URL es la jerarquía del menú y de las migas.** WordPress genera las migas desde la jerarquía de páginas; por eso las páginas de "Sobre nosotros" pasan a colgar de una página madre.
3. **Ninguna sección vacía ni "en actualización"** (A2 4.01.h). Una página sin contenido verificado no se publica ni aparece en el menú. Hoy `/estructura-organica/` y `/subsecretarias/` muestran el encabezado "Contenido en Actualización" con una disculpa `[Seguro]` (HTML descargado): ese texto incumple 4.01.h y sale.
4. **Una URL cambia solo si hay un error o si rompe la jerarquía.** Cada cambio lleva una redirección 301 de un solo salto desde la URL actual.
5. **Slugs:** minúsculas, sin tildes, palabras separadas con guiones, sin artículos innecesarios (A2 6.01.f y 6.01.h).
6. **Profundidad del menú: dos niveles** (A2 3.02.g y 3.04.a.iv). Las fichas de servicio y los reportes no van en el menú desplegable: se llega a ellos desde el catálogo, la búsqueda y el mapa del sitio.

---

## 2. Árbol de páginas propuesto

Acciones: **Mantener** (misma URL), **Mover** (URL nueva con 301), **Rehacer** (se conserva la URL, cambia el contenido), **Crear**, **Fusionar**, **Retirar**.

### 2.1 Menú principal (SDD, A2 4.02)

| Nivel I | Nivel II | Notas |
|---|---|---|
| Inicio | | `/` |
| Sobre nosotros | ¿Quiénes somos? · Historia · Organigrama · Subsecretarías · Conoce al Presidente · Marco legal · Carta Compromiso al Ciudadano · Himno | "Dependencias" se añade solo si la LMD tiene organismos bajo su supervisión (§2.2, fila 7) |
| Servicios | Catálogo de servicios · Directorio de ayuntamientos y juntas · Visor SIG municipal (externo, se anuncia) · Datos abiertos | El Directorio depende de P-UX2 ([[Narrativa-y-UX]] §5.14). Datos abiertos va aquí porque la norma no prevé un ítem propio de primer nivel `[Probable]`: confirmar con OGTIC |
| Transparencia | | Enlace a `/transparencia/` (externo, Joomla), pestaña nueva anunciada |
| Noticias | Archivo por categoría | |
| Contactos | | Literal de A2 4.02.e ("Contactos"); el slug puede seguir siendo `/contacto/`. Confirmar la etiqueta exacta (P-UX7) |

### 2.2 Tabla maestra: qué pasa con cada página

| # | Página (título visible) | URL actual | Acción | Slug propuesto | 301 desde | Motivo |
|---|---|---|---|---|---|---|
| 1 | Inicio | `/` | Mantener | `/` | | Rediseño en otra ola ([[Narrativa-y-UX]] §5.2) |
| 2 | Sobre nosotros | no existe | **Crear** | `/sobre-nosotros/` | | Página madre del menú. No queda vacía: resume y enlaza sus subsecciones |
| 3 | ¿Quiénes somos? | `/quienes-somos/` | Mover y rehacer | `/sobre-nosotros/quienes-somos/` | `/quienes-somos/` | Cuerpo vacío en el editor; el título actual pierde la tilde `[Seguro]` |
| 4 | Historia | `/historia/` | Mover y rehacer | `/sobre-nosotros/historia/` | `/historia/` | Huérfana del menú; cuerpo vacío |
| 5 | Organigrama | `/estructura-organica/` | Mover y rehacer | `/sobre-nosotros/organigrama/` | `/estructura-organica/` | Nombre literal de A2; 49 imágenes y 275 KB; falta descarga |
| 6 | Subsecretarías | `/subsecretarias/` | Mover y rehacer | `/sobre-nosotros/subsecretarias/` | `/subsecretarias/` | Mismo aviso "en actualización"; sin responsables ni contacto |
| 7 | Dependencias | no existe | **Crear solo si aplica** | `/sobre-nosotros/dependencias/` | | A2 4.02.a: solo "organismos bajo su supervisión y control". Pregunta 9 de [[Propuesta de Contenido - Plan de Migracion y Prioridades]] |
| 8 | Conoce al Presidente | `/despacho-del-presidente/` | Mover, renombrar y rehacer | `/sobre-nosotros/conoce-al-presidente/` | `/despacho-del-presidente/` | Nombre literal de A2 con el título de la máxima autoridad `[por confirmar]` |
| 9 | Secretario General | `/secretario-general/` | **Fusionar** con la 8 (o retirar) | | `/secretario-general/` a la 8 | Vacía desde 2022, logo del dominio antiguo. Ver §2.3 |
| 10 | Marco legal | no existe (404) | **Crear** | `/sobre-nosotros/marco-legal/` | | A2 4.02.a; hoy el menú envía a `/transparencia/index.php/base-legal` `[Seguro]` |
| 11 | Carta Compromiso al Ciudadano | `/carta-compromiso-al-ciudadano/` | Mover y rehacer | `/sobre-nosotros/carta-compromiso-al-ciudadano/` | `/carta-compromiso-al-ciudadano/` | Hoy es ítem suelto del menú. Se enlaza también desde Servicios |
| 12 | Reportes de seguimiento de la Carta Compromiso | `/carta-compromiso-al-ciudadano/reportes/` | Mover y rehacer | `/sobre-nosotros/carta-compromiso-al-ciudadano/reportes/` | `/carta-compromiso-al-ciudadano/reportes/` | Catálogo con título, período, tamaño y fecha (A2 2.01.b.xiii) |
| 13 | Himno | `/quienes-somos/himno-lmd/` | Mover y rehacer | `/sobre-nosotros/himno/` | `/quienes-somos/himno-lmd/` | Solo imagen; sin letra visible. Si no hay letra y audio no se publica |
| 14 | Servicios (catálogo) | `/servicios/` | Rehacer | `/servicios/` | | ~1 palabra de texto; sin introducción |
| 15 | SIGEF Municipal | `/servicios/sigef-municipal/` | Mantener y rehacer ficha | igual | | Ficha A5 |
| 16 | SISMAP Municipal | `/servicios/sismap-municipal/` | Mantener y rehacer ficha | igual | | Ficha A5 |
| 17 | Instituto de Capacitación Municipal (ICAM) | `/servicios/icam/` | Mantener y rehacer ficha | igual | | Ficha A5 |
| 18 | Observatorio Municipal | `/servicios/observatorio/` | Mantener y rehacer ficha | igual | | Ficha A5; enlace del menú sin barra final |
| 19 | Asistencia técnica municipal | `/servicios/asistencia-tecnica/` | Mantener y rehacer ficha | igual | | Quitar el carácter invisible U+200B del título |
| 20 | Obras públicas, planeamiento y ordenamiento territorial | `/servicios/obraspublicas/` | Mover | `/servicios/obras-publicas/` | `/servicios/obraspublicas/` | Slug sin guion; título largo con U+200B |
| 21 | Asesoría jurídico-legal | `/servicios/juridicolegal/` | Mover | `/servicios/juridico-legal/` | `/servicios/juridicolegal/` | Slug sin guion |
| 22 | Placas oficiales de vehículos municipales | `/servicios/gestion-de-placas-oficiales-de-vehiculos-municipales/` | Mantener y rehacer ficha | igual (acortar es opcional) | | Es un trámite con requisitos y costo |
| 23 | Directorio de ayuntamientos y juntas | no existe como página | **Crear** si se aprueba P-UX2 | `/servicios/directorio/` | | El componente ya existe en portada; la ficha va a METM (decisión del 2026-11-19) |
| 24 | Datos abiertos | `/datos-abiertos/` | Rehacer | `/datos-abiertos/` | | Hoy solo un iframe de Power BI sin texto |
| 25 | Cómo publicamos los datos | no existe | **Crear** | `/como-publicamos-los-datos/` | | Pilar 2 de [[Copy - UVP Voz y Pilares]]: fuente, fecha de corte y correcciones |
| 26 | Noticias | `/noticias/` | Rehacer | `/noticias/` | | El H1 es el titular de la primera noticia, no "Noticias" `[Probable]` |
| 27 | Contactos | `/contacto/` | Rehacer | `/contacto/` | | Faltan apartado postal, horario y canales |
| 28 | Extensiones LMD | `/extensiones/` | **Retirar** del acceso público (decisión LMD) | | `/extensiones/` a `/contacto/` | Directorio telefónico interno con posible exposición de datos de personas `[Probable]`; sin actualizar desde 2024-12 |
| 29 | Foro | `/foro/` (y `/Comunidad/Foro/`) | **Retirar** del menú (decisión LMD) | | `/Comunidad/Foro/` y `/foro/` a `/contacto/` | No es contenido institucional; sin reglas ni moderación visibles; E1:2026 exige reglas para espacios de participación `[Probable]` |
| 30 | Términos de uso | no hay página | **Crear** | `/terminos-de-uso/` | | Pie, A2 3.02.f. Borrador: [[Terminos de Uso]] |
| 31 | Política de privacidad | `/politica-de-privacidad/` | Rehacer | igual | | Borrador: [[Politica de Privacidad]]. Hoy fuera del sitemap `[Probable]` |
| 32 | Política de cookies | no existe | **Crear** | `/politica-de-cookies/` | | Borrador: [[Politica de Cookies y Banner]] |
| 33 | Preguntas frecuentes | `/preguntas-frecuentes/` | Rehacer | igual | | Hoy es una explicación institucional, no preguntas reales; ese contenido se reparte (ver [[Propuesta de Contenido - Datos Abiertos, Noticias, Reportes y Contacto]], §5) |
| 34 | Declaración de accesibilidad | no existe | **Crear** | `/declaracion-de-accesibilidad/` | | B2 1.04. Borrador: [[Declaracion de Accesibilidad]] |
| 35 | Mapa del sitio | no existe (404) | **Crear** | `/mapa-del-sitio/` | | A2 6.01.i. Ver [[Spec - seo-busqueda-y-mapa-del-sitio]] |
| 36 | Sesión cerrada por inactividad | `/sesion-cerrada-por-inactvidiad/` | Mover (corregir errata) | `/sesion-cerrada-por-inactividad/` | `/sesion-cerrada-por-inactvidiad/` | Errata en título y slug; página técnica con `noindex` |
| 37 | 404 y mantenimiento | plantilla del hijo | Rehacer textos | no son páginas WP | | Textos en la propuesta de contacto, §7 |

**Conteo:** se mantienen 5 URLs sin cambio de slug (Inicio, Servicios, Datos abiertos, Noticias, Contacto) y 6 fichas de servicio (SIGEF, SISMAP, ICAM, Observatorio, Asistencia técnica y Placas); se mueven 11 (con 301: ¿Quiénes somos?, Historia, Organigrama, Subsecretarías, Conoce al Presidente, Carta Compromiso, Reportes, Himno, Obras públicas, Jurídico-legal y Sesión cerrada); se crean 7 seguras (Sobre nosotros, Marco legal, Cómo publicamos los datos, Términos de uso, Política de cookies, Declaración de accesibilidad, Mapa del sitio) y 2 condicionadas (Dependencias, Directorio); se retiran 2 (Extensiones, Foro) y se fusiona 1 (Secretario General).

### 2.3 Decisión sobre "Secretario General" y "Conoce al Presidente"

`[Probable]` Son el mismo cargo con dos nombres. La página actual de "Despacho del Presidente" dice que la Asamblea Nacional de Municipios eligió al titular "presidente de la LMD" para 2021-2025 y 2025-2029, y la página de preguntas frecuentes dice que la Asamblea elige "al Secretario General" cada cuatro años. El organigrama lista "Secretario General".

| Caso | Qué hacer |
|---|---|
| Es el mismo cargo | Una sola página "Conoce al {título}" con el título oficial `[por confirmar]`. `/secretario-general/` redirige a ella con 301. |
| Son cargos distintos | Dos páginas con contenido real. Mientras no haya texto, `/secretario-general/` se despublica (A2 4.01.h) y no se enlaza. |

### 2.4 Taxonomía de noticias

Se mantienen (con descripción): Institucional, Servicios, Región (con subcategoría Ozama y las demás regiones `[por confirmar]`) y Micronoticias (renombrar el slug `micronewslmd` y revisar si se usa). Se retiran las 10 categorías de plantilla: `blog-v1`, `blog-v2`, `blog-grid`, `our-blog`, `tech`, `lifestyle`, `gadgets`, `fashion`, `footer-menu` y `uncategorized` `[Seguro]` (sitemap de categorías). Antes de borrarlas, reasignar las entradas que las usen. Detalle en [[Propuesta de Contenido - Datos Abiertos, Noticias, Reportes y Contacto]], §2.

### 2.5 Reglas de redirección (para el desarrollador)

1. Todas son 301, de un solo salto, sin cadenas (por ejemplo `/Comunidad/Foro/` va directo a su destino final, no a `/foro/` primero).
2. Se actualizan en el mismo cambio: menú, enlaces internos, pie, mapa del sitio y sitemap.
3. Las URL de `/transparencia/` y de los recursos que usa datos.gob.do no se tocan: la renovación de A3 depende de ellas (A3 vence el 2027-04-01) `[Seguro]` ([[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]).
4. Después de publicar: probar cada 301 (código 301, destino 200) y rastrear enlaces rotos.
5. Las 301 entradas de noticias no cambian de URL.

---

## 3. Plantilla común de página interna

Toda página interna sigue este orden. Los campos con `*` son obligatorios y, si falta uno, la página no se publica.

```
[ Saltar al contenido ]
[ Cabecera y menú ]
Inicio › Sobre nosotros › Organigrama            <- migas*, la actual con aria-current="page"
[Imprimir] [Guardar como PDF] [Enviar por correo]  Texto [A][A+][A++]  [Alto contraste]   <- herramientas*
H1 Organigrama                                    <- un solo H1*, igual al ítem del menú
Resumen: una o dos frases que dicen qué encuentra aquí*   <- máx. 40 palabras
Última actualización: 21 de noviembre de 2026 · Fuente: {área responsable}*
H2 ... contenido (H2 y H3 sin saltar niveles)
H2 Documentos para descargar                      <- solo si hay archivos
H2 Páginas relacionadas*                          <- de 2 a 4 enlaces con texto descriptivo
¿Hay algo incorrecto en esta página? Avísenos: {canal [por confirmar]}
[ Pie ]
```

### 3.1 Campos y reglas

| Campo | Regla | Ejemplo | Origen normativo o de voz |
|---|---|---|---|
| Migas de pan* | Ruta completa desde Inicio; la última no es enlace; texto igual al título del menú | Inicio › Servicios › SIGEF Municipal | A2 2.01.b.iii, 3.02.e.i |
| H1* | Uno por página; sin punto final; sin siglas sin desglosar; igual al nombre del menú | ¿Quiénes somos? | A2 6.01.b.iv; B2 3.02.4.f |
| Título del navegador (`<title>`) | `{H1} · Liga Municipal Dominicana (LMD)`; en portada solo el nombre y las siglas | Organigrama · Liga Municipal Dominicana (LMD) | A2 6.01.b.i-iii, 7.01.m |
| Resumen* | Primera frase = qué puede hacer o saber la persona. Voz activa. ≤ 40 palabras | "Conozca cómo se organiza la LMD y descargue el organigrama oficial." | Voz "Útil primero" |
| Fecha de actualización* | Fecha absoluta en texto (`21 de noviembre de 2026`) dentro de `<time datetime="2026-11-21">`. Es la fecha en que el área responsable verificó el contenido, no la fecha técnica de guardado del CMS | Última actualización: 21 de noviembre de 2026 | Etiqueta de datos ([[Copy - UVP Voz y Pilares]] §2.3) |
| Fuente* | Nombre del área o documento de origen y, si existe, enlace directo | Fuente: Dirección de Planificación y Desarrollo `[por confirmar]` | A2 4.01.d-e |
| Herramientas* | Imprimir, PDF, correo, tamaño de texto y contraste, bajo las migas, no en la cabecera | | A2 2.01.e, 7.01.v; [[Narrativa-y-UX]] §4.5 |
| Cuerpo | H2 y H3 en orden; párrafos de 1 idea; frases de hasta 25 palabras; listas para pasos y requisitos; tablas con encabezados y `caption` | | Voz "Claro" |
| Imágenes | Con `alt` que describe la información, no el adorno; `width` y `height`; foto real con pie (lugar, fecha, autoría) | | A2 7.01.a-b |
| Documentos | `Descargar {nombre} (PDF, 1,2 MB, publicado el {fecha})` | | A2 2.01.b.xiii |
| Páginas relacionadas* | 2 a 4 enlaces, cada uno con el nombre de la página destino | "Ver el organigrama" y "Conocer las subsecretarías" | A2 7.01.n |
| Canal de corrección | Frase fija con vía de contacto `[por confirmar]` | | Pilar 2 |

### 3.2 Variantes de la plantilla

| Tipo de página | Cambia respecto de la plantilla común |
|---|---|
| Institucional (Sobre nosotros) | Añade bloque "Quién lo mantiene" con el área responsable |
| Ficha de servicio | Cuerpo = ficha A5 (15 campos) en lista de definición; ver [[Propuesta de Contenido - Servicios]] |
| Catálogo o listado (reportes, marco legal, datos abiertos) | Tabla con título, descripción, fecha, tamaño y formato; sin tarjetas que solo sean imagen |
| Noticia | Sustituye "Fuente" por fecha, lugar y autoría o fuente; ver propuesta de noticias |
| Legal (términos, privacidad, cookies) | Añade "Versión y fecha de vigencia" y número de versión |
| Técnica (404, sesión cerrada, mantenimiento) | Sin herramientas largas; con enlace a inicio, búsqueda y mapa del sitio |

### 3.3 Variantes A/B para probar con usuarios (no con publicidad)

| Elemento | Variante A | Variante B |
|---|---|---|
| Frase de corrección al pie de página | "¿Hay algo incorrecto en esta página? Avísenos." | "Si un dato no está al día, díganos cuál y lo revisamos." |
| Enlace a documentos relacionados | "Páginas relacionadas" | "Siga leyendo" (con el nombre de la página en cada enlace) |
| Fecha | "Última actualización: 21 de noviembre de 2026" | "Contenido verificado el 21 de noviembre de 2026" |

La prueba la define el plan de usabilidad (A2 5.04.1); las metas numéricas se fijan tras 90 días de medición.

---

## 4. Reglas editoriales

1. **Sin fuente y fecha, no se publica.** Todo dato, cifra, nombre de cargo o requisito lleva fuente y fecha de verificación.
2. **Datos de la LMD, de una sola fuente.** Misión, visión, valores, reseña y contacto salen de [[Datos Institucionales Oficiales]]. Si otra página dice algo distinto (por ejemplo, el horario de 8:30 en las fichas de servicio frente a 08:00 oficial), se consulta a la LMD antes de publicar.
3. **Trato de "usted"**, español formal de República Dominicana, sin modismos ni jerga.
4. **Dato antes que adjetivo.** Se evitan "único", "el mejor", "líder", "revolucionario", "moderno" sin ejemplo, "100 %" y "garantizado". La visión oficial usa "moderno y transparente": es texto institucional y se cita tal cual, sin reforzarlo en otros párrafos.
5. **Territorio antes que institución.** Cada descripción empieza por lo que ocurre en los municipios ("los gobiernos locales reciben…") y no por la LMD ("la LMD se enorgullece de…").
6. **Tildes y siglas.** Todo con ortografía completa. Cada sigla se desglosa la primera vez en cada página: "Instituto de Capacitación Municipal (ICAM)".
7. **Lectura fácil.** Frases de hasta 25 palabras; una idea por párrafo; listas para pasos; palabras comunes antes que jurídicas. Cuando un texto oficial es largo (misión, visión, leyes), se conserva íntegro y se añade debajo un resumen "En pocas palabras".
8. **Encabezados jerárquicos.** Un H1; H2 para secciones; H3 para subsecciones; nunca elegir el nivel por el tamaño.
9. **Enlaces descriptivos.** Prohibido "clic aquí", "aquí", "leer más" y "ver más". Se escribe el destino: "Descargar el organigrama (PDF, 1,2 MB)". Un enlace externo dice "(se abre en una pestaña nueva)".
10. **Fechas absolutas** ("21 de noviembre de 2026"), nunca "recientemente", "hoy" ni "este año".
11. **Cifras con unidad, período y fuente.** Sin cifras sin fuente.
12. **Nombres de personas y cargos** solo con autorización de la persona y confirmación de la unidad. Se escribe cargo y nombre; sin fotos sin consentimiento.
13. **Archivos.** Nombre de archivo en minúsculas con guiones; PDF con texto seleccionable (no solo escaneo) y con título en las propiedades; se indica tipo, tamaño y fecha. Cada PDF clave tiene también su versión en texto en la página.
14. **Sin "Próximamente" ni "En construcción".** Si el servicio no está en línea: "Este servicio todavía no está disponible en línea. Puede solicitarlo en: {canal}."
15. **Dato ausente:** se usa el texto de [[Copy - UVP Voz y Pilares]] §4.5, o la sección no se muestra.
16. **Control de voz antes de publicar:** quien redacta pasa el control de vocabulario excluido; el filtro automático de brand safety del agente no se ejecutó en esta entrega `[por ejecutar]`.
17. **Cambios importantes** (marco legal, estructura, servicios) se consultan con el CIGETIC cuando exista (A2 1.06.a.ii).

---

## 5. Checklist de publicación por página

Marcar todo antes de pasar a producción. Quien aprueba: Comunicaciones (texto), Jurídica (si hay texto legal o marco legal) y el área responsable del contenido (datos).

**Contenido**
- [ ] El H1 coincide con el nombre del menú y es único en el sitio.
- [ ] Resumen de hasta 40 palabras que dice qué puede hacer la persona.
- [ ] Fecha de última actualización (absoluta) y fuente visibles.
- [ ] Cada dato, cifra y cargo tiene fuente; los `[por confirmar]` están resueltos o la página no se publica.
- [ ] Ninguna sección vacía, ninguna en "actualización", ningún texto de relleno.
- [ ] Siglas desglosadas; sin faltas ni caracteres invisibles (U+200B).
- [ ] Sin vocabulario excluido; cifras con fuente.

**Estructura y accesibilidad**
- [ ] Migas de pan presentes y correctas.
- [ ] Herramientas (imprimir, PDF, correo, tamaño, contraste) visibles bajo las migas.
- [ ] Encabezados H1-H3 sin saltos; listas y tablas con marcado semántico.
- [ ] Todas las imágenes con `alt` útil (o vacío si son decorativas) y con `width` y `height`.
- [ ] Enlaces descriptivos; los externos anuncian la pestaña nueva.
- [ ] Contraste y foco verificados; la página se lee al 200 % sin perder contenido.
- [ ] Probada con teclado y con lector de pantalla (NVDA y Firefox), y con zoom a 320 px.

**Archivos**
- [ ] Cada descarga con nombre, tipo, tamaño y fecha.
- [ ] PDF con texto seleccionable y título; versión equivalente en texto en la página.

**SEO y enlaces**
- [ ] `<title>` con el formato definido; meta description de una frase.
- [ ] Slug en minúsculas y con guiones; 301 desde la URL anterior probada.
- [ ] Aparece en el menú o en el mapa del sitio; ningún enlace roto ni `#`.
- [ ] Incluida en el sitemap (excepto técnicas y de búsqueda).

**Aprobación y registro**
- [ ] Revisión de Comunicaciones y del área responsable; Jurídica si corresponde.
- [ ] Fecha de aprobación y nombre del aprobador anotados en el registro de cambios.
- [ ] Próxima fecha de revisión definida (como máximo 12 meses; noticias: mensual, A2 4.02.d.ii).

---

## 6. Qué no resuelve esta nota

- No define el diseño visual ni los componentes: eso es [[Narrativa-y-UX]] y [[Direccion de Arte - Big Idea]].
- No fija el mecanismo técnico de las migas, de las herramientas ni del campo "fuente y fecha": lo decide el ADR ([[Spec - cabecera-pie-migas-y-herramientas]]).
- No verifica nada en producción: las observaciones salen de [[Inventario de Paginas Internas]] (2026-11-19) y de los HTML guardados.
- Orden de ejecución y preguntas para la LMD: [[Propuesta de Contenido - Plan de Migracion y Prioridades]].
