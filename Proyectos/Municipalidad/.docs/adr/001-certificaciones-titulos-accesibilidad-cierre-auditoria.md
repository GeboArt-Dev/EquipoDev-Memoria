# ADR 001: Certificaciones, títulos, accesibilidad y cierre de auditoría

**Estado:** Propuesto, pendiente de aprobación del dueño  
**Fecha:** 2026-10-13

## Contexto

Este ADR cubre las historias de la spec `docs/specs/certificaciones-titulos-accesibilidad-y-cierre-auditoria.md` relacionadas con:

- La presentación de certificaciones tanto en el footer como en el shortcode `[certificaciones]`.
- La accesibilidad de las certificaciones, los títulos del organigrama y los enlaces sociales.
- La revisión y el cierre de la auditoría, conservando como no confirmados los hallazgos que aún requieren verificación.

El proyecto es un portal institucional público basado en WordPress, con tema padre e hijo. El stack definido es PHP 8.2+ y WordPress 6.4+. No hay suite automática ni configuración Composer/npm documentada. El tema debe conservar las convenciones SDD/OGTIC y no inferir la configuración de producción desde el repositorio.

El código identificado presentaba dos ramas responsive del footer, móvil y escritorio, que incluían el mismo partial de certificaciones. Ambas superficies consultaban todos los certificados. La implementación actual unifica la rama del footer en una sola representación y limita tanto el partial como el shortcode a las publicaciones del CPT `certificacion` con estado `publish`, hasta un máximo de 15.

El dueño confirmó que la institución puede mantener hasta 15 certificaciones activas y que solo deben mostrarse posts públicos. Para este CPT, la implementación representa esa regla consultando posts con estado `publish`, con límite 15. El CPT está registrado como público y disponible en REST, sin custom capabilities declaradas en la fuente. Esto no determina los permisos efectivos: roles, plugins, filtros y configuración activa deben verificarse en un entorno autorizado.

El diseño UX propuesto define títulos como contenido de texto, requiere nombres accesibles para enlaces sociales, interacción de acordeón accesible, navegación por teclado y foco visible. También recomienda no duplicar contenido para las variantes responsive. El dueño aprobó un máximo de 15 posts `publish`; no se añade paginación.

El `design-system/LMD/MASTER.md` registra tokens visuales existentes, incluidos `#003670`, `#0087ff` y `#dc052d`, y la tipografía Poppins. No contiene claims de conformidad WCAG. La recomendación `Accessible & Ethical` de UI UX Pro Max sirve como checklist de accesibilidad y no reemplaza el sistema SDD/OGTIC ni constituye evidencia de cumplimiento.

La auditoría permanece `incomplete`: la cardinalidad, la validación formal multiplataforma y otros hallazgos requieren verificación final. Este ADR no declara vulnerabilidades confirmadas ni asigna severidad a riesgos aún no validados.

## Objetivos

- Evitar consultas y renderizados redundantes dentro de una misma vista responsive del footer.
- Mantener diferenciados el propósito y el contrato de presentación del footer y del listado `[certificaciones]`.
- Mostrar únicamente certificaciones `publish` y un máximo de 15 por vista, según la política confirmada por el dueño.
- Establecer invariantes de seguridad, accesibilidad y verificación que puedan implementarse sin depender de permisos, plugins o configuración de producción supuestos.
- Delimitar los pasos necesarios para validar los puntos pendientes de la auditoría.

## No objetivos

- Cambiar o fijar el tema activo, los tokens ni la tipografía definidos por SDD/OGTIC.
- Añadir paginación o una ruta de listado completa sin aprobación del dueño.
- Definir ubicaciones de páginas, placements del shortcode, plugins, roles o rutas que no estén confirmados.
- Declarar cumplimiento WCAG o cerrar hallazgos de auditoría sin evidencia de verificación.
- Modificar contenido de producción, realizar escrituras en producción, desplegar o publicar cambios.

## Decisión

### Componentes y límites

Mantener el CPT `certificacion` como fuente de datos y separar los consumidores de su presentación:

- **Footer:** región compacta de certificaciones institucionales. En una misma respuesta debe obtener un conjunto de datos una sola vez y presentarlo mediante una única representación accesible que se adapte al viewport. No se deben mantener dos copias de contenido en el DOM para alternar entre móvil y escritorio.
- **Shortcode `[certificaciones]`:** listado independiente que conserva el contenido íntegro y tiene su propia presentación y comportamiento de navegación, sujeto a aprobación de negocio. No reutilizar el markup de footer como sustituto del listado.
- **Acceso a datos:** centralizar la normalización de argumentos y resultados en una abstracción reutilizable del tema si la implementación lo requiere. Footer y shortcode podrán compartir esa lógica; sus consultas pueden diferir en límite, orden o navegación únicamente según la política aprobada.
- **Títulos de organigrama:** conservar el título como texto. Aplicar escape contextual en PHP y APIs de texto/DOM en JavaScript; no construir HTML mediante interpolación de títulos.
- **Enlaces sociales:** preservar los destinos actuales confirmados por el sitio y proporcionar un nombre accesible explícito a cada enlace.

```mermaid
flowchart LR
    CPT["CPT certificacion"] --> Q["Acceso compartido a datos"]
    Q --> F["Footer: una representación responsive"]
    Q --> S["Shortcode [certificaciones]: listado independiente"]
    T["Título del organigrama"] --> P["Salida PHP escapada"]
    T --> J["Texto en DOM JavaScript"]
    R["Redes sociales"] --> A["Enlaces con nombre accesible"]
```

### Política de publicación y límite

- Una certificación activa que se muestra corresponde a un post del CPT `certificacion` con estado `publish`.
- Footer y shortcode consultan únicamente `post_status=publish` y limitan el resultado a 15 posts.
- Ambas superficies ordenan por fecha de publicación descendente. El shortcode conserva su orden actual y el footer usa el mismo orden explícitamente.
- El dueño confirmó el máximo de 15 certificaciones activas. No se añade paginación ni una ruta nueva.
- Si por error hay más de 15 posts `publish`, se muestran los 15 más recientes; las publicaciones excedentes requieren corrección editorial.
- El footer consulta y representa el conjunto una sola vez por respuesta. El shortcode mantiene una consulta independiente.

### Contratos de datos, consultas y rendering

No se añaden endpoints, rutas ni tablas. Se mantiene el modelo WordPress existente del CPT; no se requieren migraciones según el contexto disponible.

**Consulta de certificaciones**

- La entrada a la capa de consulta serán argumentos internos controlados por el tema, no valores arbitrarios del usuario.
- La capa debe retornar hasta 15 certificaciones con estado `publish`, ordenadas por fecha descendente, para el contexto de rendering. Cada elemento contendrá solo los campos usados por la vista, como identificador, título y URL del recurso, cuando esos campos estén confirmados en el modelo existente.
- La implementación debe verificar los campos reales y el comportamiento actual de `WP_Query` antes de declarar el orden o la cardinalidad resultante.
- Las URLs se escaparán según el contexto de salida. Los valores de título se tratarán como texto, no como HTML confiable.
- El footer usará una sola consulta por respuesta de la plantilla y no consultará por separado para cada variante responsive.
- El shortcode conservará su responsabilidad de listado y devolverá como máximo 15 posts `publish`; no se añade paginación.
- No se presupone caché persistente ni caché entre peticiones. La posible caché del sitio o de plugins forma parte del descubrimiento en staging.

**Rendering**

- Footer: una estructura semántica adaptable al viewport con un único partial y un único conjunto de contenido en el DOM.
- Shortcode: colección de hasta 15 certificaciones publicadas. Se preserva el contrato actual; no se añaden atributos, ubicaciones, paginación ni rutas.
- Iframes: cada iframe que se conserve debe tener un título accesible descriptivo y URL validada/escapada. La cantidad de iframes por respuesta debe medirse durante la verificación; no se debe inferir una cardinalidad máxima segura.
- Organigrama: los títulos se representan como texto. En JavaScript, construir nodos y asignar el título como contenido de texto mediante APIs del DOM, no concatenarlo dentro de una cadena HTML.
- Redes sociales: cada anchor tendrá un nombre accesible que identifique su destino o servicio, además del icono visual.

## Seguridad

- No se cambiará la autenticación ni se expondrán nuevas rutas. Los recursos presentados seguirán sujetos al comportamiento público existente del sitio.
- El carácter `public` del CPT no prueba qué usuarios pueden crear, editar, publicar o consultar contenido en la instalación efectiva. Antes de implementar cambios de permisos, verificar roles, capabilities, plugins y filtros en un entorno autorizado.
- Tratar títulos y campos de certificaciones como datos no confiables en las salidas, aunque WordPress aplique filtros al guardar. Usar escape contextual en PHP y APIs de texto/DOM en JavaScript.
- Validar y normalizar cualquier atributo o parámetro del shortcode que se confirme que existe; aplicar allowlists y validación de rango a futuros controles de límite o página. No aceptar rutas, URLs o nombres de campo arbitrarios.
- Escapar URLs en el contexto correspondiente y comprobar los esquemas permitidos según las APIs de WordPress.
- Para escrituras administrativas futuras, comprobar nonce y capability apropiados. Esta decisión no añade escrituras.
- No incluir credenciales, tokens ni secretos en código, documentación ni procedimientos de prueba.
- La auditoría no confirma XSS, denegación de servicio ni otro impacto. Cardinalidad, manipulación de títulos y exposición efectiva requieren validación antes de cualquier conclusión.

## Accesibilidad y diseño responsive

La implementación derivará los criterios de interacción del UX propuesto y mantendrá la identidad existente SDD/OGTIC:

- Usar tokens y estilos del sistema existente; no fijar un tema alternativo ni introducir claims de conformidad WCAG.
- Tratar los títulos del organigrama como texto, incluso si contienen caracteres que parecen markup.
- Asegurar nombres accesibles explícitos en los enlaces de redes sociales del footer light y dark.
- El `<details>` del footer comienza expandido; su control nativo comunica estado, es operable con teclado y conserva foco visible.
- Proporcionar navegación por teclado y foco visible en los controles de listado y navegación que se aprueben.
- Verificar contraste de texto de al menos 4.5:1 según el checklist UX aplicable al texto normal, sin asumir que los tokens actuales ya lo satisfacen.
- Respetar `prefers-reduced-motion` si se introducen transiciones o movimiento.
- Evitar contenido duplicado entre variantes responsive; aplicar estilos y estructura adaptable en lugar de emitir ramas paralelas con el mismo contenido.
- Mantener el mismo disclosure en cualquier viewport, comenzando expandido. No se implementa paginación porque el máximo funcional confirmado es 15 posts `publish`.

## Estados vacíos y errores

- **Sin certificaciones:** no renderizar iframes ni controles vacíos. El footer puede omitir su región cuando no hay contenido. El shortcode debe conservar el contenedor y el mensaje vacío solo si el contrato existente del sitio lo requiere o si UX/negocio aprueban su texto.
- **Consulta sin resultados:** tratar como estado vacío, no como error técnico.
- **Dato inválido o URL no utilizable:** excluir el recurso inválido del rendering y registrar el problema por un mecanismo de diagnóstico ya disponible; no exponer detalles internos al visitante.
- **Error de carga de recurso embebido:** permitir que la página circundante siga siendo utilizable y conservar un título accesible para el iframe. La política de fallback visible requiere confirmar el formato de los certificados y el comportamiento actual del sitio.
- **Error de query:** degradar de forma controlada sin markup malformado ni excepciones visibles al usuario. El manejo y registro deben seguir los mecanismos ya existentes del tema.
- Los mensajes visibles, el fallback de iframe y la respuesta del shortcode en error requieren verificación del comportamiento actual y aprobación si implican cambios editoriales.

## Descubrimiento de plugins y salvaguardas de staging

Antes de implementar o cerrar los hallazgos, el equipo de backend debe inspeccionar, en un entorno aislado autorizado:

- Plugins activos y filtros que afecten registro del CPT, REST, capabilities, saneamiento de títulos, rendering, caché y optimización.
- Roles y capabilities efectivos relevantes para la gestión del CPT, sin inferirlos desde el registro fuente.
- Overrides del tema hijo que alteren footer, partial, shortcode u organigrama.
- Uso real del shortcode, su contrato y ubicaciones existentes, sin crear placements nuevos.
- Orden, cardinalidad y número de consultas/iframes actuales para footer y shortcode.
- Comportamiento real de caché y sus claves/invalidation, si existe en la configuración del entorno.

Usar una instalación WordPress aislada con datos de prueba sintéticos para pruebas que requieran escrituras. En staging, usar credenciales gestionadas fuera del código, datos no sensibles y cambios reversibles con autorización. No ejecutar pruebas de escritura, carga, migración, publicación ni modificación de contenido en producción. Las pruebas de solo lectura en producción tampoco forman parte del plan por defecto y requieren autorización y procedimiento separado.

## Plan de implementación

1. **Backend:** caracterizar el uso actual del CPT, shortcode y partials; inspeccionar el tema hijo, hooks, filtros, plugins y permisos efectivos en entorno aislado/staging. Documentar orden, cardinalidad y consultas observadas.
2. **Backend:** obtener aprobación del dueño para política de máximo, tamaño de página, orden y navegación del shortcode. No comenzar el cambio de comportamiento del listado hasta disponer de esta decisión.
3. **Backend:** diseñar la consulta reutilizable y el contrato normalizado, manteniendo footer y shortcode como consumidores con responsabilidades distintas. Evitar consultas repetidas entre variantes responsive del footer.
4. **Frontend:** ajustar footer a una única estructura responsive y accesible, sin duplicar contenido. Aplicar la interacción escritorio/móvil aprobada y conservar los tokens SDD/OGTIC.
5. **Backend:** revisar escape contextual de certificaciones e iframe; evitar interpolación HTML de títulos en el organigrama y preservar la compatibilidad del shortcode.
6. **Frontend:** añadir nombres accesibles a enlaces sociales y asegurar teclado, foco visible, estados de controles, contraste y movimiento reducido en los componentes afectados.
7. **Backend y frontend:** ejecutar pruebas focalizadas, registrar evidencia por criterio UX y resolver solo hallazgos reproducibles antes de actualizar el estado de auditoría.
8. **QA:** validar en WordPress aislado y staging autorizado, y emitir el informe de QA. El cierre de auditoría depende de resultados verificables, no de este ADR por sí solo.

## Estrategia de pruebas

- Ejecutar `php -l` en cada archivo PHP modificado si PHP está disponible.
- En WordPress aislado, probar fixtures sintéticos con posts `draft`, privados y publicados, y con 0, 1, 15 y 16 posts publicados; verificar filtro de estado, máximo 15 y orden descendente.
- Comprobar que el footer hace una sola consulta por rendering y no incluye representaciones responsive duplicadas; contrastar separadamente el número de consultas y elementos renderizados por el shortcode.
- Verificar escape de títulos y URLs en PHP, y que títulos con caracteres similares a markup aparezcan como texto en el organigrama tanto en rendering PHP como JavaScript.
- Comprobar en el DOM nombres accesibles de enlaces sociales e iframes, estado del acordeón si aplica, navegación por teclado, foco visible, contraste de texto normal y `prefers-reduced-motion`.
- Validar estados vacíos y fallos de datos/recursos sin markup roto ni errores expuestos al usuario.
- Hacer comprobaciones responsive en los viewports acordados por UX/QA, asegurando que no haya solapamientos y que los controles aprobados sigan siendo utilizables.
- En staging, hacer verificación de integración autorizada y no destructiva. No escribir ni ejecutar pruebas de carga en producción.
- Mantener el informe de auditoría como `incomplete` hasta verificar cardinalidad y la validación formal multiplataforma; documentar resultados y límites de las pruebas. No afirmar cumplimiento WCAG ni cerrar findings sin evidencia.

## Riesgos y consecuencias

- Si se publican más de 15 certificaciones activas, las más antiguas no se mostrarán; el proceso editorial debe mantener el máximo acordado.
- La consulta reutilizable disminuye duplicación de lógica, pero footer y shortcode no deben quedar atados a la misma política de presentación.
- Plugins, filtros, roles y cachés efectivos pueden diferir del código fuente; las conclusiones sobre permisos y rendimiento requieren descubrimiento en un entorno representativo.
- La interpretación de títulos como texto evita tratarlos como markup en rendering, pero el riesgo efectivo de datos guardados requiere validar la ruta de escritura y el contexto desplegado.
- Eliminar ramas duplicadas puede alterar estilos o comportamiento responsive actual; verificar overrides del tema hijo y conservar la interacción aprobada por UX.
- Iframes externos pueden tener restricciones de carga, privacidad o disponibilidad no determinables desde el contexto disponible; confirmar origen y comportamiento antes de definir fallback.
- Los criterios UX son una base de verificación, no una certificación de conformidad WCAG. La auditoría solo puede cerrarse con evidencia de QA.

## Decisiones y preguntas abiertas

La regla funcional del listado quedó confirmada por el dueño: solo posts `publish`, máximo 15, fecha descendente y sin paginación. Permanecen por confirmar los textos y fallbacks visibles para estados vacíos o recursos embebidos no disponibles.

Pendientes de verificación técnica:

- ¿Qué plugins, filtros, roles, overrides y mecanismos de caché están activos en un entorno representativo?
- ¿Cuál es la cardinalidad y el número efectivo de consultas/iframes por vista?
- ¿Qué validador formal multiplataforma requiere la auditoría y qué resultados completan su cierre?
- ¿Cuál es el comportamiento de rendering y permisos efectivo del CPT en WordPress aislado/staging?

**ADR listo para aprobación del dueño**
