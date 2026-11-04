# Especificación: certificaciones, títulos, accesibilidad y cierre de auditoría

## Objetivo
Reducir trabajo repetido al mostrar certificaciones y asegurar que los títulos editoriales se presenten como texto, no como marcado ejecutable. Completar las verificaciones pendientes de permisos, metadatos y accesibilidad para que el equipo pueda cerrar la auditoría con evidencia comprobable.

## Historias de usuario

### HU-1: Consulta de certificaciones
**Como visitante**, quiero consultar las certificaciones publicadas sin cargar copias redundantes, para encontrar los sellos disponibles tanto en móvil como en escritorio.

**Prioridad:** Must

**Criterios de aceptación:**

```gherkin
Dado un conjunto de certificaciones con distintos estados de publicación
Cuando un visitante consulte el footer o el listado mediante el shortcode
Entonces solo se mostrarán certificaciones con estado "publish"
Y se mostrarán como máximo 15 certificaciones
Y si existen más de 15 certificaciones publicadas, se mostrarán las 15 más recientes por fecha de publicación
```

```gherkin
Dado un visitante que carga una página con el pie de certificaciones
Cuando el diseño muestre la variante móvil o la de escritorio
Entonces cada certificación aparecerá una sola vez en el documento renderizado
Y el partial del footer se renderizará una sola vez
Y podrá consultarse en la variante correspondiente al viewport
```

```gherkin
### HU-2: Presentación segura de títulos
**Como visitante**, quiero que los títulos editoriales y del organigrama se presenten como texto, para que el contenido no altere la página ni ejecute marcado aportado en un título.

**Prioridad:** Must

**Criterios de aceptación:**

```gherkin
Dado un título guardado que contiene caracteres o etiquetas de marcado
Cuando se muestre en una plantilla pública o en el gráfico del organigrama
Entonces el título se presentará como texto en su contexto
Y no se crearán elementos HTML ni se ejecutarán atributos o contenido del título
```

```gherkin
Dado un usuario autorizado para editar un título
Cuando guarde un título con un marcador de prueba inocuo
Entonces el valor mostrado conservará el texto legible
Y el resultado no dependerá únicamente de filtros de guardado cuya presencia no esté verificada
```

### HU-3: Verificación del entorno de staging
**Como responsable de WordPress**, quiero documentar la configuración efectiva de staging que controla títulos, certificaciones y metadatos, para resolver los bloqueos de la auditoría sin inferir permisos a partir del código.

**Prioridad:** Must

**Criterios de aceptación:**

```gherkin
Dado el entorno de staging autorizado
Cuando se realice la verificación de configuración
Entonces quedarán registrados la versión de WordPress, el tema padre o hijo activo y los plugins activos
Y no se incluirán secretos, tokens ni datos personales en el registro
```

```gherkin
Dado cada tipo de contenido afectado
Cuando se revisen las cuentas de prueba y sus capacidades
Entonces quedará documentado quién puede crear, editar y publicar certificaciones, reportes y entradas del organigrama
Y quedará documentado si esas cuentas tienen la capacidad unfiltered_html
```

```gherkin
Dado el flujo de títulos del organigrama
Cuando se inspeccione staging
Entonces quedarán documentados los filtros efectivos de guardado y presentación de títulos
Y se confirmará si una página visible para visitantes utiliza el shortcode del organigrama
```

### HU-4: Cierre de la auditoría
**Como responsable de auditoría**, quiero que todas las unidades y candidatos tengan una decisión verificable, para cerrar el informe sin presentar candidatos sin revisar como vulnerabilidades.

**Prioridad:** Must

**Criterios de aceptación:**

```gherkin
Dado el ledger de cobertura de la auditoría
Cuando se revise el resultado final
Entonces cada unidad tendrá estado terminal y evidencia asociada o una razón explícita de bloqueo
Y no quedarán candidatos sin una decisión independiente válida
```

```gherkin
Dado el informe y sus registros estructurados
Cuando se ejecute la validación final en un entorno compatible
Entonces los validadores de findings y de cobertura terminarán correctamente
Y el informe coincidirá con los estados y fingerprints validados
```

```gherkin
Dado que el critic final de cobertura identifique trabajo pendiente
Cuando el equipo intente cerrar el run
Entonces el run permanecerá incompleto hasta resolver ese trabajo o documentar explícitamente el alcance no cubierto
```

### HU-5: Metadatos SEO sin duplicados
**Como responsable de contenidos**, quiero que las páginas tengan una única fuente efectiva para sus metadatos principales, para evitar señales contradictorias a buscadores y redes sociales.

**Prioridad:** Could

**Criterios de aceptación:**

```gherkin
Dado que SiteSEO esté activo junto con el tema
Cuando se renderice una página representativa de cada tipo utilizado
Entonces el documento contendrá como máximo una URL canonical
Y como máximo una instancia de cada metadato description y Open Graph principal
```

```gherkin
Dado que SiteSEO no esté activo
Cuando se rendericen las mismas páginas
Entonces se mantendrán los metadatos previstos por la configuración vigente del sitio
```

### HU-6: Accesibilidad de la experiencia pública
**Como visitante que utiliza teclado o tecnología de asistencia**, quiero que los enlaces y controles tengan nombres accesibles y que las vistas cumplan WCAG 2.1 AA, para poder navegar y comprender el contenido.

**Prioridad:** Could

**Criterios de aceptación:**

```gherkin
Dado un enlace de redes sociales cuyo contenido visual sea solo un icono
Cuando se exponga a tecnologías de asistencia
Entonces tendrá un nombre accesible que identifique el destino
```

```gherkin
Dado el conjunto de plantillas públicas acordado para la revisión
Cuando se complete la evaluación WCAG 2.1 AA con comprobaciones automáticas y manuales
Entonces no quedarán incumplimientos AA sin resolver en las plantillas evaluadas
Y cada excepción aceptada quedará documentada con responsable y justificación
```

## Fuera de alcance
- Cambiar permisos o roles de usuarios del sitio sin aprobación del responsable de WordPress.
- Modificar, actualizar o sustituir plugins de terceros.
- Cambiar configuración de TLS, proxy, hosting, firewall o CDN.
- Publicar una versión del tema, desplegar cambios o realizar pruebas sobre producción.
- Definir por cuenta propia el comportamiento editorial de títulos con formato.

## Métrica de éxito
- Footer y shortcode muestran solo certificaciones `publish`, como máximo 15 y en orden de fecha descendente cuando se excede ese máximo.
- El footer consulta y renderiza el partial una sola vez por respuesta.
- Los títulos de prueba se representan como texto en todas las rutas evaluadas y no crean nodos HTML a partir del título.
- Staging tiene documentados el tema y plugins activos, capacidades relevantes, filtros de títulos y uso del shortcode.
- El informe de auditoría termina con todos los candidatos validados o con los bloqueos explícitos; los validadores oficiales pasan.
- Si se aprueba HU-5, las páginas representativas no emiten duplicados de los metadatos definidos.
- Si se aprueba HU-6, las plantillas evaluadas cumplen WCAG 2.1 AA según las comprobaciones automáticas y manuales acordadas.

## Preguntas abiertas
- ¿Los títulos deben admitir formato enriquecido o siempre tratarse como texto plano?
- ¿Qué cuentas y roles están autorizados en staging para editar cada tipo de contenido y quién aprobará las pruebas con datos sintéticos?
- ¿Qué páginas y estados de SiteSEO se incluirán en la comprobación de metadatos?
- ¿Qué plantillas, navegadores, dispositivos y tecnologías de asistencia formarán parte del alcance WCAG 2.1 AA?
- ¿Quién será responsable de resolver cada bloqueo del run y en qué plataforma se ejecutarán los validadores que no son compatibles con el Windows actual?

Spec lista para aprobación del dueño
