# Home Stitch e instrucciones para páginas interiores

Estado: **aprobada por el dueño el 13 de octubre de 2026**, incluida la conservación intacta del Header y Footer originales. UX y ADR aprobados conjuntamente por el dueño el 13 de octubre de 2026; implementación autorizada.

## Objetivo

Implementar en el tema WordPress LMD la nueva composición del contenido de portada exportada de Stitch, conservando identidad institucional y administración editorial. Por instrucción expresa del dueño, **los Header y Footer actuales del template original deben permanecer intactos**. Preparar instrucciones reutilizables para que Stitch diseñe el contenido de Sobre Nosotros, Servicios, Datos Abiertos, Noticias y Contacto con el mismo lenguaje visual, dentro de ese marco original.

El dueño aprobó esta especificación. La especificación no modifica código; UX y ADR se elaboran tras su aprobación y requieren aprobación conjunta antes de implementar.

## Fuentes revisadas

- `CLAUDE.md`, `README.md` y `liga-municipal-dominicana/README.md`.
- `design-system/stitch_lmd_site/inicio_desktop_liga_municipal_dominicana_lmd/code.html` y `screen.png`.
- `design-system/stitch_lmd_site/inicio_m_vil_liga_municipal_dominicana_lmd/code.html` y `screen.png`.
- `design-system/stitch_lmd_site/portal_c_vico_municipal_dominicano/DESIGN.md` y `design-system/LMD/MASTER.md`.
- Portada y secciones del padre, Customizer, CPT y sobrescrituras de encabezado y pie del hijo.

Los HTML y capturas son referencias visuales, no fuentes verificadas de cifras, servicios, contactos, fechas, certificaciones o integraciones. No se ha comprobado la configuración activa de WordPress ni producción. El sistema existente da precedencia a SDD/OGTIC; los reclamos de conformidad, AAA, NORTIC o DIGEIG del export no acreditan cumplimiento.

## Usuarios y resultados esperados

Ciudadanos y servidores municipales deben encontrar noticias, servicios, información institucional, transparencia y canales de contacto desde una portada clara en escritorio y móvil. El equipo editorial debe seguir administrando contenido y enlaces mediante los mecanismos actuales de WordPress, sin editar plantillas para actualizar noticias o servicios.

## Alcance de implementación del home

| Área observada en Stitch | Resultado requerido y contrato de contenido |
|---|---|
| Barra oficial, identidad, búsqueda y navegación | Fuera del rediseño: conservar intacto el Header original, incluidos marcado, estilos, comportamiento, opciones, logos y contenidos, tanto en el padre y sus variantes como en el hijo. No adoptar composición, espaciado o navegación del Header de Stitch. |
| Hero fotográfico con controles | Rediseñar carrusel conservando categoría, cantidad y slides personalizados del Customizer; títulos, imágenes, fechas y destinos salen de contenido publicado/configurado. Controles coherentes con el número real de slides. |
| Cifras clave, presente en escritorio | Incluir su presentación solo si existen cifras editoriales verificadas y fecha/fuente identificables. No publicar por defecto 158, 235, 98.4 %, 1,420 ni insignias de cobertura. UX y ADR definirán configuración mínima si se necesita; sin datos, omitir el módulo sin dejar un hueco. |
| Servicios clave | Tarjetas basadas en CPT `service`, con contenido y enlaces reales. La referencia tiene cuatro tarjetas; mostrar hasta cuatro registros publicados cuando existan, sin completar con servicios inventados. Preservar el comportamiento editorial y revisar la caché actual al cambiar límites. |
| Directorio / mapa municipal | Reutilizar título, texto y enlace del mapa configurados. El código actual es un acceso a mapa, no un SIG ni directorio de municipios. Diseñar un módulo de acceso útil al portal real; no mostrar selectores, fichas municipales, búsqueda o capas que carezcan de datos y operación real. Sin destino válido, no mostrar un CTA inerte. |
| Destacados del móvil | Conservar las tres tarjetas administrables y su contenido; integrarlas también en escritorio sin duplicar información innecesaria. No eliminar configuraciones porque una captura omita la sección. |
| Transparencia y datos abiertos | Composición institucional con accesos verificados/configurados. No inventar puntuaciones, cumplimiento del 100 %, presupuestos, archivos descargables o certificaciones. Si faltan destinos, omitir los accesos correspondientes; no usar `#`. |
| Noticias | Tarjetas de publicaciones reales con fecha, título escapado, imagen si existe y permalink. Cuadrícula de hasta cuatro noticias en escritorio y adaptación móvil; nunca capturas del sitio como sustituto de fotografías editoriales. |
| Testimonio existente, ausente en Stitch | Conservar el CPT `testimonial` y el testimonio publicado cuando exista; UX lo incorporará como bloque institucional coherente. No borrar contenido o funcionalidad por omisión del mockup. |
| Agenda y atención | Preparar composición para información editorial real. Agenda solo con eventos y destinos configurados; no crear calendario o sistema de inscripciones. Atención usa teléfono, correo, redes o URL de ayuda válidos. No mostrar “activa”, horarios, WhatsApp o “crear ticket” sin soporte real. |
| Pie y navegación inferior móvil | Fuera del rediseño: conservar intacto el Footer original, incluidos marcado, estilos, comportamiento, opciones, logos, contacto, redes, enlaces y sellos, tanto en el padre y sus variantes como en el hijo. No implementar el dock móvil de Stitch ni otra navegación global nueva. |

La fidelidad a Stitch se evalúa únicamente dentro del contenido del home: jerarquía, composición, proporciones y adaptación a contenido real. Header y Footer se comparan contra el template original. Las diferencias justificadas por accesibilidad, identidad SDD y ausencia de fuentes se documentarán en UX y QA.

## Resolución propuesta de diferencias visuales

Dentro del contenido del home, escritorio guía la jerarquía general y móvil guía la adaptación compacta. UX definirá un contenido común y un orden de lectura coherente, evitando dos portadas independientes y contenido esencial disponible solo en un ancho. Las cifras verificadas, si se habilitan, también deben ser accesibles en móvil. Se excluyen los encabezados, pies y dock de ambas referencias Stitch.

La referencia utiliza DM Sans, azul `#002D5D`, rojo de acción y fondo `#F4F6F9`, pero contiene discrepancias entre tokens y prosa. UX resolverá estas diferencias para el contenido contra `MASTER.md` y los componentes SDD. Las variantes light/dark y todos los estilos de Header y Footer originales quedan intactos; las discrepancias de los pies de Stitch no requieren rediseñarlos.

No se copiarán el límite fijo de 430 px de la demo móvil, textos diminutos de 7–10 px, barras de desplazamiento ocultas, imágenes remotas de demostración o dependencias Tailwind/CDN solo para reproducir la exportación. La solución técnica se decidirá en el ADR.

## Compatibilidad y límites del repositorio

El padre contiene `front-page.php` y todos los partials de home revisados. El hijo no los sobrescribe, pero **sí sobrescribe `header.php` y `footer.php` completos**, además de `page.php`, `single.php`, `searchform.php` y `404.php`. No se modifican Header ni Footer del padre, sus variantes o las sobrescrituras del hijo, ni sus estilos, scripts, opciones, logos o contenidos. La lógica común del contenido debe permanecer en el padre y las personalizaciones intencionales del hijo deben preservarse.

El CSS del rediseño debe quedar encapsulado en el contenido de portada, sin selectores globales, cambios de tokens compartidos o herencia que alteren indirectamente Header, Footer o páginas interiores. La carga de recursos del home tampoco debe modificar su aspecto o comportamiento. Las incidencias preexistentes del marco original se documentan sin corregirlas dentro de esta feature.

Hay cambios pendientes ajenos a esta feature, incluidos banner, servicios, noticias, testimonio, certificaciones, pie, plantillas, organigrama y documentación; también archivos nuevos en `.github/`, `docs/` y `design-system/`. Desarrollo deberá registrar el estado inicial y realizar cambios acotados, conservando todo trabajo previo. “Original” significa el estado actual al iniciar esta feature, incluidos los cambios previos sin commit; no una versión histórica de Git. No se autoriza restaurar archivos, limpiar el árbol ni atribuir cambios existentes a esta feature.

Se mantienen PHP 8.2+, WordPress 6.4+, prefijos `lmd_` y `lmd-`, traducciones y patrones locales. Las salidas dinámicas se escapan según contexto. Cualquier configuración nueva requiere validación/sanitización y autorización administrativa según las API WordPress. No se alteran los contratos de CPT, shortcodes, sellos publicados ni opciones actuales sin adaptación explícita documentada.

## Entregable: instrucciones para Stitch

Crear en la fase correspondiente `docs/stitch/home-y-paginas-interiores.md`, con un contexto compartido y **cinco prompts completos, listos para copiar**, uno por página. No basta una lista de títulos. Cada prompt debe solicitar pantalla de escritorio y móvil, incluir jerarquía, componentes de contenido, estados pertinentes y criterios de accesibilidad. Se citarán los exports de home solo para el contenido y el diseño UX aprobado como referencia. Los cinco prompts exigirán reutilizar intactos Header y Footer actuales del template original, no los del export. Deben pedir que se adjunten referencias originales de escritorio y móvil para reproducir ese marco con fidelidad; si faltan, Stitch no debe inventarlo ni sustituirlo por otro diseño. Las rutas locales no se presentarán como accesibles automáticamente para Stitch.

| Página | Ruta y alcance visual solicitado |
|---|---|
| Sobre Nosotros | El enlace suministrado `https://lmd.local/#` no identifica una página. Usar la etiqueta Sobre Nosotros y proponer la página institucional existente asociada a `page-quienes-somos.php`; identificar su permalink para el prompt sin modificar el menú original ni crear o renombrar slugs. Prompt: introducción institucional, misión/visión/valores, historia y accesos a estructura/autoridades/marco legal según contenido disponible; no inventar autoridades, biografías o normas. |
| Servicios | Ruta solicitada `/servicios/`, también declarada como rewrite del CPT `service`; comprobar resolución real antes de cualquier integración futura. Prompt: catálogo de servicios, tarjetas con destinatario/descripción y acceso a ficha; búsqueda/filtros como propuesta visual identificada si no existe soporte. Incluir catálogo vacío y ausencia de resultados. |
| Datos Abiertos | Ruta solicitada `/datos-abiertos/`, cuya configuración activa no está verificada. Prompt: catálogo de conjuntos, metadatos de fuente/actualización/formato y descarga o enlace al portal existente; datos de ejemplo marcados como pendientes, nunca estadísticas oficiales. Prever sin datasets y descarga no disponible. |
| Noticias | Ruta solicitada `/noticias/`; confirmar página de entradas o archivo configurado. Prompt: listado editorial con destacado, fecha, categorías y paginación; estados sin publicaciones/sin resultados y tarjetas sin imagen. No ampliar el encargo a diseñar toda la noticia individual. |
| Contacto | Ruta solicitada `/contacto/`, no verificada en runtime. Prompt: canales reales, ubicación/dirección, horario solo si está confirmado y alternativa textual a mapa. Formulario únicamente como propuesta condicionada a soporte existente, con campos etiquetados y estados validación/enviando/éxito/error; no prometer envío o crear integración. |

Contexto compartido obligatorio: español dominicano, Header y Footer originales intactos según referencias adjuntas, marca y logos LMD auténticos, patrones del contenido del home, migas de pan y título dentro del contenido de página, foco visible, diseño fluido y fuentes editoriales reales. Los prompts deben separar contenido confirmado, espacios reservados y funciones propuestas. No rediseñar navegación global, agregar dock ni alterar enlaces existentes de Transparencia y Comunidad de Ayuda; sus pantallas no forman parte del encargo.

Entregar instrucciones no equivale a ejecutarlas: enviar prompts a Stitch, generar pantallas o publicar resultados queda fuera de esta fase y del entregable solicitado de instrucciones.

## Criterios de aceptación

1. La portada funciona tanto con el padre como con el hijo. QA compara Header y Footer con su estado inicial y verifica que marcado, estilos, comportamiento, opciones, logos y contenidos permanecen intactos, incluidas variantes y sobrescrituras. No se incorpora dock ni se modifica navegación global.
2. QA compara el contenido a 375, 768, 1024 y 1440 px contra Stitch y UX aprobado, y el marco contra el original. A 320 px el contenido nuevo no provoca desbordamiento horizontal ni recortes; zoom al 200 % conserva su lectura y controles utilizables.
3. El contenido del home tiene un único principal identificable, jerarquía coherente y orden de lectura/tabulación lógico. Conserva el destino del enlace original para saltar al contenido. Carrusel y controles nuevos son operables por teclado, con nombres y estados accesibles y foco visible; menú y búsqueda se comprueban por ausencia de regresiones, sin modificarlos.
4. En el contenido rediseñado, texto normal alcanza contraste 4.5:1; texto grande y controles relevantes, 3:1. Objetivos táctiles de al menos 44 × 44 px. Se respeta movimiento reducido; si el carrusel avanza automáticamente, permite pausarlo. Estos son requisitos de validación, no una afirmación de certificación ni autorización para alterar el marco original.
5. Los enlaces de tarjetas del home abren contenido real. No hay acciones decorativas, botones inertes ni destinos `#` en el contenido nuevo. Búsqueda y navegación originales conservan exactamente su comportamiento y configuración; cualquier incidencia previa se documenta fuera de alcance.
6. Noticias, servicios, slides, testimonio, destacados, mapa, contacto y certificaciones mantienen sus fuentes y opciones. Se prueban casos con cero, uno y varios elementos, títulos largos y ausencia de imagen; no se presentan datos ficticios para rellenar espacios.
7. Los módulos nuevos sin fuente se omiten o se adaptan a accesos reales según la tabla de alcance. Se documentan esas decisiones; no se construyen SIG, directorios, agendas ni sistemas de tickets ficticios.
8. Las variantes móvil/escritorio del contenido no duplican IDs, anuncios de lector de pantalla ni consultas innecesarias. El contenido se adapta al marco original sin taparlo ni introducir barras fijas globales; imágenes reservan espacio y tienen alternativa contextual cuando corresponde.
9. Existen cinco prompts utilizables, cada uno con ambas vistas, referencia visual común para el contenido, estructura propia, estados pertinentes y advertencias sobre datos sin verificar. Todos exigen Header y Footer originales intactos y referencias adjuntas para reproducirlos sin inventarlos. El destino de Sobre Nosotros queda identificado o pendiente de verificación, sin presentar `#` como una página válida ni cambiar el menú existente.
10. El CSS está encapsulado en el contenido del home y no produce efectos indirectos sobre Header, Footer ni páginas interiores. Se comprueban al menos una página genérica, una entrada, el listado de noticias, búsqueda y la plantilla institucional existente, comparando con su estado inicial.
11. Se conserva todo cambio previo y no se ejecutan commits, pushes, releases, despliegues, escrituras de contenido remoto ni cambios de base de datos.

## Validación y cierre

No existe suite automatizada ni configuración Composer/npm documentada. `php` no fue localizado en PATH durante esta especificación; desarrollo comprobará si hay un ejecutable disponible y ejecutará `php -l` por cada archivo PHP modificado. Si no puede ejecutarse, el informe debe decirlo explícitamente. No instalar dependencias para suplirlo sin necesidad justificada.

QA registrará inspección visual responsive, pruebas de teclado, enlaces, carrusel, datos vacíos y compatibilidad padre/hijo en WordPress local aislado si está disponible. Búsqueda, menús, Header y Footer se validarán por ausencia de regresiones respecto del estado inicial; problemas preexistentes de accesibilidad o rutas se documentarán sin autorizar su modificación. Distinguirá inspección de código, lint y verificación real en navegador; no declarará validación runtime si no pudo hacerla. El cierre requiere informe QA aprobado y revisión sin hallazgos bloqueantes conforme al flujo del equipo.

## Fuera de alcance

Modificar Header o Footer originales del padre, sus variantes o el hijo, directamente o por efectos de estilos/recursos compartidos; cambiar navegación global o incorporar un dock; implementar las cinco páginas interiores; generar o publicar sus pantallas en Stitch; migrar el sitio a otro stack; crear APIs, directorio municipal, SIG, datasets, agenda, ticketera o envío de formularios; alterar contenido en la base de datos; certificar cumplimiento normativo; publicar releases o desplegar.

## Supuestos que se someten a aprobación

Se propone aprobar una adaptación visual del contenido del home con fuentes reales, conservando destacados y testimonio actuales. Header y Footer originales quedan intactos por instrucción expresa del dueño; los cinco prompts reutilizan ese mismo marco con referencias originales. La ausencia de cifras, eventos o directorio verificables no bloquea el rediseño: esos módulos se omiten o se convierten en accesos reales, según lo indicado. La ruta de Sobre Nosotros se identifica desde la página/menú institucional existente para documentarla, sin modificar ese menú. No hay una pregunta de producto bloqueante adicional para aprobar este alcance.
