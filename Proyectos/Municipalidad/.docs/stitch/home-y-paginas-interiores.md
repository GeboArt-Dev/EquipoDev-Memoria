# Instrucciones para Stitch: páginas interiores LMD

Estado: **aprobados junto con UX/ADR por el dueño el 13 de octubre de 2026**. No enviados a Stitch. No se han generado pantallas interiores.

## Preparar adjuntos antes de usar

Adjuntar capturas actuales completas del Header y Footer originales en escritorio y móvil de la variante de tema que se diseñará; si se requieren padre e hijo, identificar sus referencias por separado. Adjuntar ambos exports home de `design-system/stitch_lmd_site/`, el documento UX `docs/ux/home-stitch-y-paginas-interiores.md` una vez aprobado, logos auténticos y contenido editorial/URLs confirmados. Los archivos locales y lmd.local no se consideran accesibles automáticamente para Stitch. El código local no acredita contenidos publicados ni permalinks activos.

Cada bloque siguiente es autónomo: copiarlo completo junto con los adjuntos. Los bloques repiten deliberadamente las restricciones del marco. Generar únicamente estas cinco páginas y las dos vistas por página; Transparencia y Comunidad de Ayuda no forman parte del encargo.

## Prompt: Sobre Nosotros

```text
Diseña dos pantallas de la Liga Municipal Dominicana: escritorio 1440 px y móvil 375 px, fluidas hasta 320 px y adaptables a 768/1024 px. Español dominicano, marca y logos LMD auténticos. Reutiliza EXACTAMENTE el Header y Footer originales del template actual de las referencias adjuntas: no rediseñar, recolorear, reordenar, cambiar texto, enlaces, sellos, menús ni comportamiento. No usar los Header/Footer del export Stitch; no añadir dock, barra fija ni nueva navegación global. No cambiar enlaces de Transparencia o Comunidad de Ayuda.

Si faltan capturas originales completas de escritorio/móvil, no inventes el marco: indica que se requieren y entrega solo el contenido entre dos áreas reservadas claramente rotuladas como marco original pendiente de referencia. Las rutas locales mencionadas no son accesibles automáticamente: usa los adjuntos. Usa los exports del home únicamente para su contenido y la propuesta UX aprobada como guía; si UX aún no está aprobada, marca este resultado como borrador.

Contenido con fondo #F4F6F9, tarjetas blancas, azul institucional #003670, rojo #dc052d, texto #111c2c y secundario #43474f. Conserva la tipografía existente identificada en referencias; sin nueva fuente global. Ancho interior máximo 1280 px, márgenes 16/24/32 px, espaciado 8/16/24/32/48/64 px, radios 8 px, sombras discretas. Texto base 16 px, metadatos mínimo 14 px, títulos 24–40 px. Prioriza lectura y fotografía editorial real; ninguna captura de una página como foto de noticia. No inventes cifras, autoridades, horarios, certificaciones o cumplimiento.

Migas «Inicio / [página]» y un título principal dentro del contenido, nunca dentro de un Header nuevo. Foco visible, contraste 4.5:1 en texto normal y 3:1 en texto grande/controles, blancos táctiles 44 × 44 px, teclado, zoom 200 %, títulos largos sin recorte y movimiento reducido. No indicar certificación WCAG. Separa en anotaciones: contenido confirmado por adjuntos, contenido pendiente y función propuesta no implementada. No representar enlaces # como acciones funcionales. Entrega las dos vistas completas de contenido y variantes de estados relevantes; no desarrollar backend ni afirmar integraciones activas.

Página: Sobre Nosotros. El enlace recibido https://lmd.local/# no identifica una página. La plantilla existente es page-quienes-somos.php; el permalink queda pendiente de verificación en WordPress. No cambiar el menú, crear slug o afirmar una URL definitiva.

Composición: introducción institucional con título y párrafo proveniente del contenido editorial; fotografía institucional solo si se adjunta una real. A continuación misión, visión y valores con buena jerarquía, historia en lectura continua o cronología solo con fechas documentadas, y enlaces a estructura, autoridades y marco legal únicamente si hay destinos confirmados. La plantilla actual muestra contenido del editor: estas divisiones son propuesta de presentación, no prueba de campos estructurados. No escribir biografías, normas o atribuciones ficticias.

Escritorio: introducción en dos columnas cuando haya imagen; texto largo de máximo 70 caracteres por línea; misión y visión paralelas y valores como lista. Móvil: una columna en el mismo orden, imagen opcional y enlaces que envuelven. Evitar acordeones para contenido institucional esencial. Estados: sin imagen conservar composición tipográfica; sección sin contenido se omite del diseño final y se marca pendiente en anotaciones; enlaces aún no confirmados no parecen botones activos. No crear organigrama o sistema de autoridades nuevo.
```

## Prompt: Servicios

```text
Diseña dos pantallas de la Liga Municipal Dominicana: escritorio 1440 px y móvil 375 px, fluidas hasta 320 px y adaptables a 768/1024 px. Español dominicano, marca y logos LMD auténticos. Reutiliza EXACTAMENTE el Header y Footer originales del template actual de las referencias adjuntas: no rediseñar, recolorear, reordenar, cambiar texto, enlaces, sellos, menús ni comportamiento. No usar los Header/Footer del export Stitch; no añadir dock, barra fija ni nueva navegación global. No cambiar enlaces de Transparencia o Comunidad de Ayuda.

Si faltan capturas originales completas de escritorio/móvil, no inventes el marco: indica que se requieren y entrega solo el contenido entre dos áreas reservadas claramente rotuladas como marco original pendiente de referencia. Las rutas locales mencionadas no son accesibles automáticamente: usa los adjuntos. Usa los exports del home únicamente para su contenido y la propuesta UX aprobada como guía; si UX aún no está aprobada, marca este resultado como borrador.

Contenido con fondo #F4F6F9, tarjetas blancas, azul institucional #003670, rojo #dc052d, texto #111c2c y secundario #43474f. Conserva la tipografía existente identificada en referencias; sin nueva fuente global. Ancho interior máximo 1280 px, márgenes 16/24/32 px, espaciado 8/16/24/32/48/64 px, radios 8 px, sombras discretas. Texto base 16 px, metadatos mínimo 14 px, títulos 24–40 px. Prioriza lectura y fotografía editorial real; ninguna captura de una página como foto de noticia. No inventes cifras, autoridades, horarios, certificaciones o cumplimiento.

Migas «Inicio / [página]» y un título principal dentro del contenido, nunca dentro de un Header nuevo. Foco visible, contraste 4.5:1 en texto normal y 3:1 en texto grande/controles, blancos táctiles 44 × 44 px, teclado, zoom 200 %, títulos largos sin recorte y movimiento reducido. No indicar certificación WCAG. Separa en anotaciones: contenido confirmado por adjuntos, contenido pendiente y función propuesta no implementada. No representar enlaces # como acciones funcionales. Entrega las dos vistas completas de contenido y variantes de estados relevantes; no desarrollar backend ni afirmar integraciones activas.

Página: Servicios; ruta solicitada /servicios/, también rewrite del CPT service, resolución real pendiente de verificar. No renombrar rutas ni modificar el menú.

Composición: migas, título, introducción corta y catálogo con tarjetas de servicios publicados del CPT service. Cada tarjeta contiene nombre, descripción breve, destinatario solamente si fue suministrado, imagen si existe y acceso «Ver servicio» a su ficha real. No inventar requisitos, costos, plazos o trámites digitales. Mostrar tantos registros como se proporcionen sin completar con servicios ficticios.

Escritorio: catálogo de tres columnas, dos en tablet; móvil una columna y controles de ancho flexible. Búsqueda y filtros por destinatario/tipo se presentan solamente en una variante separada rotulada «Propuesta funcional, requiere soporte» si no existe soporte confirmado; la vista base debe funcionar como catálogo simple. No afirmar que los filtros están integrados ni rediseñar fichas individuales.

Estados adicionales: catálogo vacío «No hay servicios publicados por el momento»; en la variante con búsqueda, sin resultados con consulta preservada y «Limpiar filtros»; tarjetas sin imagen, títulos largos y un único servicio. Si se propone carga remota, boceto de carga y error con reintento condicionado a integración; no mostrar esos estados como comportamiento existente.
```

## Prompt: Datos Abiertos

```text
Diseña dos pantallas de la Liga Municipal Dominicana: escritorio 1440 px y móvil 375 px, fluidas hasta 320 px y adaptables a 768/1024 px. Español dominicano, marca y logos LMD auténticos. Reutiliza EXACTAMENTE el Header y Footer originales del template actual de las referencias adjuntas: no rediseñar, recolorear, reordenar, cambiar texto, enlaces, sellos, menús ni comportamiento. No usar los Header/Footer del export Stitch; no añadir dock, barra fija ni nueva navegación global. No cambiar enlaces de Transparencia o Comunidad de Ayuda.

Si faltan capturas originales completas de escritorio/móvil, no inventes el marco: indica que se requieren y entrega solo el contenido entre dos áreas reservadas claramente rotuladas como marco original pendiente de referencia. Las rutas locales mencionadas no son accesibles automáticamente: usa los adjuntos. Usa los exports del home únicamente para su contenido y la propuesta UX aprobada como guía; si UX aún no está aprobada, marca este resultado como borrador.

Contenido con fondo #F4F6F9, tarjetas blancas, azul institucional #003670, rojo #dc052d, texto #111c2c y secundario #43474f. Conserva la tipografía existente identificada en referencias; sin nueva fuente global. Ancho interior máximo 1280 px, márgenes 16/24/32 px, espaciado 8/16/24/32/48/64 px, radios 8 px, sombras discretas. Texto base 16 px, metadatos mínimo 14 px, títulos 24–40 px. Prioriza lectura y fotografía editorial real; ninguna captura de una página como foto de noticia. No inventes cifras, autoridades, horarios, certificaciones o cumplimiento.

Migas «Inicio / [página]» y un título principal dentro del contenido, nunca dentro de un Header nuevo. Foco visible, contraste 4.5:1 en texto normal y 3:1 en texto grande/controles, blancos táctiles 44 × 44 px, teclado, zoom 200 %, títulos largos sin recorte y movimiento reducido. No indicar certificación WCAG. Separa en anotaciones: contenido confirmado por adjuntos, contenido pendiente y función propuesta no implementada. No representar enlaces # como acciones funcionales. Entrega las dos vistas completas de contenido y variantes de estados relevantes; no desarrollar backend ni afirmar integraciones activas.

Página: Datos Abiertos, ruta solicitada /datos-abiertos/, configuración no verificada. No asumir un catálogo o API existentes.

Composición: migas, título y explicación concisa; priorizar un acceso al portal real de datos abiertos si solo se proporciona esa fuente. Una segunda variante puede mostrar catálogo de conjuntos únicamente con datos adjuntos o reservas marcadas «Pendiente de contenido». Cada conjunto: nombre, descripción, organismo fuente, fecha de actualización, formato y acceso/descarga según información suministrada. Nunca inventar estadísticas oficiales, tamaño de archivos, licencias o frecuencia de actualización. Los formatos CSV/JSON/XLSX son ejemplos de esquema, no archivos disponibles.

Escritorio: listado de filas amplias con metadatos alineados y acción al extremo; móvil tarjetas verticales con etiquetas visibles y orden equivalente. Filtros/búsqueda solo como propuesta funcional claramente separada si su soporte no fue demostrado. Diferenciar «Abrir portal» de «Descargar archivo», mostrar formato/peso solo si conocidos. No crear gráficas con cifras ficticias ni métricas de cumplimiento.

Estados: sin conjuntos publicados; conjunto con actualización pendiente de confirmar; descarga no disponible presentada como texto de estado, sin falso botón activo; ausencia de resultados solo en variante de filtros; error de descarga con mensaje y alternativa al portal si hay URL real. Añadir notas para validación de URLs antes de integración.
```

## Prompt: Noticias

```text
Diseña dos pantallas de la Liga Municipal Dominicana: escritorio 1440 px y móvil 375 px, fluidas hasta 320 px y adaptables a 768/1024 px. Español dominicano, marca y logos LMD auténticos. Reutiliza EXACTAMENTE el Header y Footer originales del template actual de las referencias adjuntas: no rediseñar, recolorear, reordenar, cambiar texto, enlaces, sellos, menús ni comportamiento. No usar los Header/Footer del export Stitch; no añadir dock, barra fija ni nueva navegación global. No cambiar enlaces de Transparencia o Comunidad de Ayuda.

Si faltan capturas originales completas de escritorio/móvil, no inventes el marco: indica que se requieren y entrega solo el contenido entre dos áreas reservadas claramente rotuladas como marco original pendiente de referencia. Las rutas locales mencionadas no son accesibles automáticamente: usa los adjuntos. Usa los exports del home únicamente para su contenido y la propuesta UX aprobada como guía; si UX aún no está aprobada, marca este resultado como borrador.

Contenido con fondo #F4F6F9, tarjetas blancas, azul institucional #003670, rojo #dc052d, texto #111c2c y secundario #43474f. Conserva la tipografía existente identificada en referencias; sin nueva fuente global. Ancho interior máximo 1280 px, márgenes 16/24/32 px, espaciado 8/16/24/32/48/64 px, radios 8 px, sombras discretas. Texto base 16 px, metadatos mínimo 14 px, títulos 24–40 px. Prioriza lectura y fotografía editorial real; ninguna captura de una página como foto de noticia. No inventes cifras, autoridades, horarios, certificaciones o cumplimiento.

Migas «Inicio / [página]» y un título principal dentro del contenido, nunca dentro de un Header nuevo. Foco visible, contraste 4.5:1 en texto normal y 3:1 en texto grande/controles, blancos táctiles 44 × 44 px, teclado, zoom 200 %, títulos largos sin recorte y movimiento reducido. No indicar certificación WCAG. Separa en anotaciones: contenido confirmado por adjuntos, contenido pendiente y función propuesta no implementada. No representar enlaces # como acciones funcionales. Entrega las dos vistas completas de contenido y variantes de estados relevantes; no desarrollar backend ni afirmar integraciones activas.

Página: Noticias; ruta solicitada /noticias/, pendiente de confirmar como página de entradas o archivo. El alcance es listado editorial, no diseño de noticia individual.

Composición: migas, título y una noticia destacada real; listado posterior con fecha, categoría disponible, imagen editorial, título íntegro o con salto natural, extracto breve y enlace a publicación. Evitar repetir la noticia destacada en el mismo listado. No reutilizar capturas de sitios, fechas del mockup ni logos como fotografías. Si solo hay una publicación, mostrarla sin tarjetas falsas.

Escritorio: destacado horizontal y cuadrícula de tres columnas; tablet dos columnas y móvil una, con destacado apilado. Paginación legible al final si corresponde al archivo real; evitar scroll infinito. Categorías y búsqueda como filtros solo si existe soporte confirmado; de lo contrario entregar variante propuesta separada y listado base sin controles ficticios.

Estados: «No hay noticias publicadas por el momento»; sin resultados con consulta visible y acción para limpiar cuando haya búsqueda; tarjeta sin imagen tipográfica; títulos largos y última página sin siguiente activo. Conservar fechas y categoría como metadatos legibles, no badges diminutos. No inventar total de resultados ni número de páginas.
```

## Prompt: Contacto

```text
Diseña dos pantallas de la Liga Municipal Dominicana: escritorio 1440 px y móvil 375 px, fluidas hasta 320 px y adaptables a 768/1024 px. Español dominicano, marca y logos LMD auténticos. Reutiliza EXACTAMENTE el Header y Footer originales del template actual de las referencias adjuntas: no rediseñar, recolorear, reordenar, cambiar texto, enlaces, sellos, menús ni comportamiento. No usar los Header/Footer del export Stitch; no añadir dock, barra fija ni nueva navegación global. No cambiar enlaces de Transparencia o Comunidad de Ayuda.

Si faltan capturas originales completas de escritorio/móvil, no inventes el marco: indica que se requieren y entrega solo el contenido entre dos áreas reservadas claramente rotuladas como marco original pendiente de referencia. Las rutas locales mencionadas no son accesibles automáticamente: usa los adjuntos. Usa los exports del home únicamente para su contenido y la propuesta UX aprobada como guía; si UX aún no está aprobada, marca este resultado como borrador.

Contenido con fondo #F4F6F9, tarjetas blancas, azul institucional #003670, rojo #dc052d, texto #111c2c y secundario #43474f. Conserva la tipografía existente identificada en referencias; sin nueva fuente global. Ancho interior máximo 1280 px, márgenes 16/24/32 px, espaciado 8/16/24/32/48/64 px, radios 8 px, sombras discretas. Texto base 16 px, metadatos mínimo 14 px, títulos 24–40 px. Prioriza lectura y fotografía editorial real; ninguna captura de una página como foto de noticia. No inventes cifras, autoridades, horarios, certificaciones o cumplimiento.

Migas «Inicio / [página]» y un título principal dentro del contenido, nunca dentro de un Header nuevo. Foco visible, contraste 4.5:1 en texto normal y 3:1 en texto grande/controles, blancos táctiles 44 × 44 px, teclado, zoom 200 %, títulos largos sin recorte y movimiento reducido. No indicar certificación WCAG. Separa en anotaciones: contenido confirmado por adjuntos, contenido pendiente y función propuesta no implementada. No representar enlaces # como acciones funcionales. Entrega las dos vistas completas de contenido y variantes de estados relevantes; no desarrollar backend ni afirmar integraciones activas.

Página: Contacto; ruta solicitada /contacto/, configuración y soporte de formulario pendientes de verificar.

Composición base: migas, título, breve orientación y canales reales aportados: teléfono, correo, dirección y enlaces de atención. Horarios solo si confirmados. Ubicación con dirección textual seleccionable y enlace real a mapa si existe; no fabricar pin geográfico ni incorporar un mapa inerte. Escritorio en dos columnas para canales/ubicación y móvil apilado en igual orden. No duplicar un Footer rediseñado dentro del contenido.

Solo si hay soporte de formulario confirmado, incluirlo en vista base; en otro caso entregar una variante aparte claramente rotulada «Propuesta de formulario, requiere integración». Campos propuestos mínimos: nombre, correo y mensaje, con etiquetas persistentes y requisitos explícitos; asunto opcional si es necesario para el flujo proporcionado. No pedir cédula ni datos adicionales sin requerimiento. Texto de privacidad y consentimiento solo según política y necesidad suministradas, sin inventar reglas legales.

Estados de esa variante: inicial, campos inválidos con mensaje junto al campo y resumen enfocable arriba enlazado a errores; enviando con prevención de envío duplicado; éxito únicamente tras confirmación del servidor; error de envío conservando datos y ofreciendo reintento cuando exista mecanismo. Errores anunciables y sin depender solo del rojo. No mostrar éxito simulado ni prometer respuesta en un plazo, WhatsApp, tickets o integración no aportados. Sin canales confirmados, reservar contenido pendiente de verificación y no rellenar con teléfonos o correos del mockup.
```

