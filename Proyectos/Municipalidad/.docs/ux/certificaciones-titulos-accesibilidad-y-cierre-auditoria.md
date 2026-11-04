# Diseño UX: certificaciones, títulos, accesibilidad y cierre de auditoría

**Spec de referencia:** `docs/specs/certificaciones-titulos-accesibilidad-y-cierre-auditoria.md`  
**Alcance:** consulta de certificaciones, presentación segura del título del organigrama, nombres accesibles para enlaces sociales y revisión visual WCAG 2.1 AA. SEO queda fuera del diseño y corresponde a QA.

## Objetivo

Permitir que las personas consulten las certificaciones disponibles y naveguen el portal con controles y enlaces comprensibles para teclado y lector de pantalla. Mantener la presentación institucional y las convenciones SDD/OGTIC existentes. La auditoría se limita a las pantallas y componentes involucrados en estas historias; no propone una interfaz nueva de portal.

## Principios de diseño

- Reutilizar la estructura, paleta, tipografía y componentes vigentes del sitio. No inferir cuál tema está activo ni sustituir los tokens existentes.
- Presentar el título del organigrama como texto. La UX no determina si el guardado o los filtros del título son seguros; esa verificación corresponde a implementación y revisión técnica.
- Dar a cada control interactivo un nombre y un estado perceptibles, mantener foco visible y conservar un orden de navegación lógico.
- Tratar los sellos y tarjetas como contenido de consulta, no como elementos promocionales.
- Distinguir las decisiones de diseño de los temas que siguen pendientes de confirmación.

## Actores

- **Persona visitante:** consulta certificaciones y usa los enlaces del pie de página.
- **Persona que mantiene contenido:** publica o actualiza títulos y certificaciones según permisos que aún deben confirmarse. Este documento no presupone roles ni capacidades.

## Historias cubiertas

1. Consultar certificaciones en las ubicaciones existentes del portal.
2. Presentar el título del organigrama como texto, sin que su contenido altere la estructura visual.
3. Reconocer los enlaces sociales mediante nombres accesibles, además de sus iconos.
4. Revisar visualmente los componentes implicados con criterios WCAG 2.1 AA.

## Flujos de usuario

### Consulta de certificaciones

1. La persona llega a una ubicación que presenta certificaciones.
2. Identifica el encabezado y recorre el contenido disponible.
3. Abre o consulta el sello correspondiente, según la interacción que ofrezca el componente existente.
4. Si la lista está vacía o falla la carga del contenido, recibe un estado comprensible y puede continuar navegando por el portal.

**Camino de error:** si el sello o su contenido incrustado no está disponible, el área afectada comunica que el contenido no pudo mostrarse y no bloquea el acceso al resto de la página. El mensaje y la alternativa disponible dependen de cómo se cargue el contenido; deben definirse con arquitectura e implementación.

### Consulta desde el footer móvil

1. La persona encuentra el control de divulgación del acordeón.
2. Activa el control con teclado o puntero.
3. El estado expandido o contraído se comunica visualmente y a tecnologías de asistencia.
4. Si se muestran certificaciones, recorre los sellos disponibles.

**Camino de error:** ante una lista vacía o contenido no disponible, el acordeón conserva un comportamiento estable y ofrece un estado informativo, sin dejar un control que parezca conducir a contenido inexistente.

### Consulta desde una página con `[certificaciones]`

1. La persona llega a la página que contiene el shortcode, si existe y está publicada.
2. Recorre las tarjetas de certificación.
3. Si no hay resultados o el contenido no puede mostrarse, recibe el estado correspondiente.

La ubicación y existencia de páginas que usen el shortcode no están confirmadas. No se presupone que tema o plugin estén activos.

### Organigrama y título

1. La persona abre el organigrama.
2. Percibe su título como texto legible dentro de la jerarquía de la página.
3. Navega el contenido sin que el título se interprete visualmente como controles o marcado.

La seguridad efectiva del título, su guardado y su filtrado no puede resolverse desde UX y debe verificarse por los responsables técnicos.

### Enlaces sociales

1. La persona llega a los enlaces sociales en el footer.
2. Reconoce cada destino por un nombre accesible y activa el enlace.
3. Con lector de pantalla, el nombre anunciado identifica el destino, no solo la presencia de un icono.

**Camino de error:** si el icono no se carga o no se representa, el nombre accesible debe seguir permitiendo comprender el enlace.

## Modelo de información e interacción

### Certificaciones

La evidencia identifica dos superficies:

- El componente de stamps del footer, que consulta todos los posts (`posts_per_page=-1`) y muestra una lista `.stamp-container` con elementos `.stamp-box` y un iframe lazy por certificado.
- El shortcode `[certificaciones]`, que realiza su propia consulta sin límite (`posts_per_page=-1`) y genera una tarjeta por resultado.

La interfaz debe mantener una jerarquía clara entre el encabezado de la sección y cada elemento. Los datos visibles de cada certificado y sus rótulos deben confirmarse con el modelo de contenido vigente; no se infieren campos adicionales en este documento.

La decisión confirmada es mostrar solo certificaciones `publish`, con un máximo de 15, ordenadas por fecha de publicación descendente. No hay paginación: el dueño indicó que la institución puede tener hasta 15 certificaciones activas. Si por error hay más de 15 publicaciones, las más antiguas quedan fuera de la vista y deben resolverse administrativamente. Footer y shortcode aplican el mismo filtro y límite, pero mantienen superficies distintas.

### Footer y enlaces sociales

La evidencia muestra que los footers `footer-light.php` y `footer-dark.php` renderizan el bloque de sellos en dos variantes simultáneas en el DOM: acordeón móvil (`d-md-none`) y bloque escritorio (`d-none d-md-flex`), con dos consultas/renderizados. `liga-municipal-dominicana-child/footer.php` contiene una inclusión, pero no se puede inferir cuál tema está activo.

Desde UX, las variantes deben exponer una única experiencia coherente para el viewport y evitar contenido duplicado o controles duplicados en el recorrido por teclado y lector de pantalla. La solución técnica para lograrlo queda a cargo de implementación; debe verificarse que el contenido visualmente oculto también se comporte correctamente en el árbol de accesibilidad.

Los enlaces sociales identificados en el footer light incluyen Facebook, YouTube, Instagram, X y foro. Algunos tienen solo `title` y varios no tienen un nombre accesible explícito. El footer dark también presenta iconos solamente. Cada enlace independiente debe contar con un nombre accesible claro, consistente con el destino. No se define aquí el texto exacto de cada nombre hasta confirmar la nomenclatura institucional deseada.

### Título del organigrama

El título obtenido mediante `get_the_title()` se localiza en el navegador y JavaScript lo interpola en HTML. La decisión de UX es que se perciba como texto dentro de la jerarquía visual existente. No se prescribe ni se valida aquí el mecanismo técnico que asegura que el contenido se trate como texto y no como marcado.

## Pantallas y componentes

- **Footer móvil:** reutilizar el acordeón existente para el bloque de sellos. Su encabezado debe ser un control operable y su estado debe exponerse de forma accesible.
- **Footer escritorio:** reutilizar el bloque de sellos existente en el flujo normal del footer, con los mismos nombres accesibles y contenido que la variante móvil.
- **Sección de certificaciones por shortcode:** reutilizar las tarjetas existentes. Su ubicación real y su presencia en el sitio están pendientes de confirmar.
- **Organigrama:** conservar la composición vigente y la jerarquía visual. El título se representa como texto.
- **Enlaces sociales:** conservar iconografía y estilo existentes, añadiendo nombres accesibles explícitos para los enlaces independientes.

No se propone cambiar el diseño institucional, reemplazar componentes SDD/OGTIC ni introducir una librería o un patrón visual nuevo.

## Estados

### Certificaciones

- **Cargado:** lista o tarjetas disponibles, con orden y encabezados perceptibles. No se presupone un orden específico.
- **Vacío:** mensaje breve que indique que no hay certificaciones disponibles en esa ubicación. El texto institucional debe acordarse.
- **Error:** mensaje que indique que el contenido no pudo mostrarse; el resto del footer o de la página continúa disponible.
- **Carga:** si la superficie carga contenido de forma asíncrona, indicar que está cargando sin anunciar cambios repetitivos. Si el renderizado es del lado del servidor, no añadir un estado de carga artificial.
- **Deshabilitado:** no aplica a una lista de consulta por sí misma. Si una interacción existente debe deshabilitarse durante una operación, su estado debe comunicarse y no depender solo del color.

### Acordeón del footer móvil

- **Contraído:** nombre del control comprensible; estado contraído perceptible y expuesto.
- **Expandido:** contenido asociado disponible en el orden lógico de teclado y lector de pantalla.
- **Sin contenido:** mostrar un estado vacío coherente, o no presentar un control de divulgación si no hay contenido que revelar; la decisión final depende de la regla de negocio.
- **Error:** mantener el control operable y comunicar el fallo del contenido, sin bloquear el resto del footer.
- **Carga:** solo necesaria si el contenido se carga de forma asíncrona.
- **Deshabilitado:** no mantener el control como aparentemente activo si no puede abrir contenido.

### Título del organigrama

- **Cargado:** título visible como texto en su posición actual.
- **Vacío o error:** el comportamiento y texto alternativo para un título ausente no están definidos; confirmar con arquitectura y producto.
- **Carga:** no se presupone carga asíncrona.
- **Deshabilitado:** no aplica al título.

### Enlaces sociales

- **Disponible:** enlace identificable por un nombre accesible; el icono complementa la identificación.
- **Icono no disponible:** el nombre accesible sigue identificando el destino.
- **Deshabilitado o destino no disponible:** no se inventa un estado para el destino. Confirmar el comportamiento editorial esperado antes de mostrar un enlace inactivo.

## Teclado y lector de pantalla

- El control del acordeón debe seguir el patrón de botón nativo: nombre accesible, operación por teclado y estado expandido/contraído expuesto. El orden de tabulación debe ser lógico.
- El foco debe ser visible en todos los controles interactivos y mantenerse perceptible sobre los colores y fondos existentes.
- Los enlaces sociales solo de icono deben tener nombres accesibles explícitos. El nombre debe identificar su destino sin depender de una imagen, tooltip o del icono.
- Las listas y tarjetas deben conservar una estructura semántica coherente y un orden de lectura igual al orden visual previsto.
- El contenido de certificaciones no debe generar paradas de tabulación innecesarias. La necesidad y el comportamiento accesible de los iframes por certificado requieren validar el contenido y el uso real.
- El título del organigrama debe anunciarse como texto dentro de la jerarquía de encabezados definida por la plantilla; no se asigna aquí un nivel sin revisar la estructura existente.
- El contenido duplicado entre variantes responsive debe evitar recorridos duplicados con teclado o lector de pantalla.

## Responsive

- Respetar los breakpoints y las clases responsive que ya utiliza el tema; no introducir un breakpoint nuevo desde UX.
- En el footer móvil, preservar el patrón de acordeón existente y asegurar que su área interactiva sea cómoda y que el foco no quede oculto por elementos de la página.
- En escritorio, conservar el bloque de sellos en el flujo existente y permitir que los elementos mantengan una disposición legible. La evidencia indica `flex-wrap` en el CSS y un sello de 100px en escritorio; no se propone cambiar esas medidas sin validar el diseño vigente.
- En pantallas estrechas, evitar desbordamiento horizontal de tarjetas, sellos o contenido incrustado. La solución debe mantener el orden de lectura.
- Revisar el organigrama y los enlaces sociales en tamaños móviles y de escritorio, verificando que títulos, nombres y foco no queden recortados u ocultos.

## Design system aplicado

**Referencia de herramienta:** `Accessible & Ethical`, recomendación para portales gubernamentales y servicios públicos, modo claro/oscuro, bajo coste y riesgo de accesibilidad bajo sujeto a verificaciones de contraste, teclado, foco visible y movimiento reducido.

- Adaptar la lista de comprobación a los tokens institucionales y componentes existentes.
- La paleta de alto contraste navy/blue y Atkinson Hyperlegible se consideran sugerencias del resultado, no autorización para reemplazar la paleta SDD/OGTIC ni la tipografía del sitio.
- Solo proponer tokens nuevos si los valores vigentes no cumplen los criterios aplicables y el cambio se acuerda con los responsables del sistema visual.
- No se infieren colores, familias tipográficas, escalas de espaciado ni tema activo que no estén incluidos en la evidencia.

## QA visual y WCAG 2.1 AA

Revisar los componentes cubiertos por esta spec en claro y oscuro solo si ambos temas forman parte de la experiencia verificada; cuál está activo sigue pendiente. La conformidad no se declara únicamente por inspección visual.

- **Contraste:** texto normal con contraste mínimo de 4.5:1 frente al fondo; revisar también estados de foco, controles e iconos cuando aplique.
- **Foco y teclado:** operar el acordeón y todos los enlaces con teclado; comprobar foco visible y secuencia lógica.
- **Nombres y estados:** verificar nombres accesibles de enlaces sociales y estado del acordeón con lector de pantalla.
- **Estructura:** validar encabezados, listas, tarjetas y orden de lectura de la sección de certificaciones y el organigrama.
- **Contenido duplicado:** comprobar las variantes responsive del footer para evitar doble exposición o controles repetidos en el árbol de accesibilidad.
- **Zoom y viewport:** revisar ajuste de texto, tarjetas y contenido incrustado sin pérdida de información ni desbordamiento.
- **Movimiento:** respetar la preferencia de movimiento reducido si estos componentes usan transiciones o animaciones.
- **Criterio de versión:** foco no oscurecido se identificó en los resultados como una consideración de WCAG 2.2; no se presenta como requisito WCAG 2.1 AA de este diseño.
- **Matriz de pruebas:** páginas, plantillas, navegadores, viewports y tecnologías de asistencia aún deben definirse con QA. No se afirma cobertura de combinaciones no especificadas.

## Recomendaciones y decisiones

**Decisiones de UX para este alcance**

- Conservar los componentes y tokens institucionales vigentes.
- Presentar el título del organigrama como texto.
- Dar nombres accesibles explícitos a los enlaces sociales independientes.
- Hacer perceptibles y operables por teclado el acordeón y sus estados.
- Revisar la duplicación responsive del footer desde la experiencia visual y el árbol de accesibilidad.

**Recomendaciones sujetas a confirmación**

- Definir navegación y paginación antes de diseñar controles para listas extensas.
- Confirmar textos institucionales para vacío y error.
- Acordar la nomenclatura exacta de los enlaces sociales.
- Verificar si existen dos temas y si ambos forman parte del alcance real de QA.
- Validar que los iframes de certificados aporten contenido comprensible y no creen recorridos de teclado innecesarios.

## Preguntas abiertas

1. ¿Qué tema está activo y qué diferencias entre footer light y dark deben considerarse?
2. ¿Qué páginas usan `[certificaciones]` y cuáles forman parte del alcance de revisión?
3. ¿El footer del tema hijo sustituye alguna variante del padre en el sitio objetivo?
4. ¿Qué roles y capacidades pueden crear o editar certificaciones y títulos?
5. ¿Qué filtros o reglas se aplican a títulos del organigrama? La validación de seguridad debe quedar documentada por el equipo técnico, no inferida desde UX.
6. ¿Qué texto se desea para estados vacío, carga y error, y qué alternativa debe ofrecer un certificado cuyo contenido incrustado no esté disponible?
7. ¿Cuál es la matriz de QA WCAG: plantillas/páginas, tema, navegadores, viewports y tecnologías de asistencia?
8. ¿Qué nombres accesibles institucionales se usarán para foro y redes sociales?

## Trazabilidad de ui-ux-pro-max

- Consulta de sistema de diseño: `government public service portal responsive certification` (`--design-system`). Resultado elegido: `Accessible & Ethical`, adaptado a los tokens vigentes; las recomendaciones de paleta y tipografía no reemplazan SDD/OGTIC.
- Consulta UX: `responsive accordion keyboard accessible focus disclosure` (`--domain ux`). Resultado aplicado: botón nativo con nombre y estado expuestos, foco visible, navegación completa por teclado y orden lógico.
- Consulta de nombres de iconos: omitida por indicación del dueño. No se atribuye una ejecución ni un resultado.
- La nota del resultado sobre foco no oscurecido se mantiene como referencia WCAG 2.2 y no se convierte en criterio WCAG 2.1 AA.

## Necesidades de datos para arquitectura

- **Certificaciones:** conjunto de elementos disponibles, información necesaria para identificar y presentar cada certificado, estado de disponibilidad del contenido incrustado y criterio de orden. Los campos concretos y reglas de publicación deben confirmarse.
- **Shortcode:** confirmación de su uso y ubicación en páginas existentes; comportamiento ante lista vacía o error.
- **Footer:** contenido compartido entre variantes responsive y destinos de enlaces sociales con sus nombres accesibles institucionales.
- **Organigrama:** fuente del título, reglas de localización y filtros aplicables; la revisión técnica debe establecer cómo se presenta como texto y cómo se valida la entrada.
- No se definen endpoints ni se presupone un plugin, tema activo, rol o página.

## Notas de handoff

- El arquitecto debe resolver las preguntas de negocio sobre tamaño, orden, filtros y navegación antes de fijar el modelo de consulta.
- Implementación debe conservar SDD/OGTIC y confirmar qué variantes del tema y del footer corresponden al sitio objetivo.
- QA debe acordar la matriz de evaluación WCAG 2.1 AA y separar sus comprobaciones SEO, que no forman parte de este diseño.
- No se presupone acceso ni validación en producción.

**Diseño UX listo para el arquitecto**
