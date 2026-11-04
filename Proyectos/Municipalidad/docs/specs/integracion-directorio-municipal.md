# Integración del directorio municipal

Fecha: 2026-10-15. Rol: Product Owner. Estado: pendiente de aprobación del dueño.

## Objetivo

[Seguro] El formulario de LMD necesita consultar el directorio de Municipalidad en tus Manos para que la ciudadanía encuentre ayuntamientos y juntas por provincia y nombre y abra su ficha oficial sin mantener un segundo catálogo manual. El dueño confirmó este alcance; la aprobación de esta especificación está pendiente.

## Situación comprobada

- [Seguro] `liga-municipal-dominicana/inc/home.php`, función `lmd_home_provinces()`, contiene un catálogo fijo. `template-parts/home/section-directory-sig.php` muestra ese catálogo y envía el formulario al portal externo; no presenta resultados del servicio.
- [Seguro] `assets/js/home-portal.js` contiene una rutina de redirección, pero sus selectores de formulario no aparecen en la plantilla inspeccionada. No se ha validado su ejecución en navegador.
- [Seguro] El hijo no sobrescribe la sección del directorio ni la portada; sí tiene encabezado, pie y estilos propios. Se debe conservar su presentación intencional y la navegación al visor existente.
- [Seguro] El usuario comunicó los requerimientos al desarrollador externo. No se han entregado ni verificado respuestas reales, autenticación, límites o disponibilidad del servicio.
- [Probable] La estructura final del servicio puede requerir ajustes respecto de la propuesta compartida. La conexión operativa no se puede acreditar únicamente con datos de prueba.

## Historias y criterios de aceptación

Los escenarios describen el comportamiento solicitado para aprobación; no certifican comportamiento implementado. Las colecciones de prueba indicadas no son datos oficiales.

### H1 — Provincias actualizadas · Must

Como visitante, quiero elegir una provincia del directorio oficial, para limitar la búsqueda al territorio correspondiente.

```gherkin
Dado un catálogo válido de N provincias con identificadores distintos
Cuando el formulario termina de cargar el catálogo
Entonces ofrece exactamente esas N provincias y una opción de todas las provincias
Y conserva los identificadores del origen sin sustituirlos por nombres o códigos locales

Dado un catálogo actualizado que cambia el nombre de una provincia
Cuando LMD renueva los datos conforme a la vigencia acordada
Entonces muestra el nuevo nombre sin editar manualmente el catálogo de LMD
```

### H2 — Búsqueda y autocompletado · Must

Como visitante, quiero buscar ayuntamientos y juntas por nombre y provincia, para identificar la entidad correcta.

```gherkin
Dada una provincia seleccionada y un término de búsqueda
Cuando escribo el término o activo Buscar
Entonces se consultan entidades con ambos criterios
Y cada coincidencia muestra nombre, tipo y ubicación territorial suficiente para distinguir homónimos
Y no se aplica un filtro exclusivo de ayuntamientos que omita las juntas

Dada la opción de todas las provincias
Cuando busco un término
Entonces la búsqueda no restringe la provincia

Dada una entidad seleccionada en la provincia A
Cuando cambio a la provincia B o modifico el texto de búsqueda
Entonces se invalida la selección anterior
Y una respuesta tardía de la consulta anterior no sustituye los resultados de la consulta vigente

Dada una búsqueda con resultados en más de una página
Cuando consulto las coincidencias siguientes
Entonces puedo acceder a las páginas restantes sin perder el término ni la provincia
Y no se presenta una página parcial como si fuera el conjunto completo

Dado un término sin entidad seleccionada
Cuando activo Buscar
Entonces se muestra la búsqueda correspondiente
Y no se abre automáticamente la primera ficha
```

### H3 — Ficha oficial · Must

Como visitante, quiero abrir la ficha de la entidad elegida, para consultar sus autoridades y contactos oficiales en el portal responsable.

```gherkin
Dada una entidad elegida con una URL de ficha oficial válida
Cuando activo la acción de abrir su ficha
Entonces se abre exactamente la ficha de esa entidad
Y no se construye una URL a partir de su nombre

Dada una entidad sin enlace de ficha válido
Cuando se muestran sus datos
Entonces no se ofrece un enlace de ficha roto o inventado
Y se informa que la ficha no está disponible y se permite acceder al portal oficial

Dada una entidad con contactos incompletos
Cuando aparece entre los resultados
Entonces sus campos ausentes no se sustituyen por información inventada
Y puede abrirse su ficha si dispone de un enlace válido
```

### H4 — Estados comprensibles y recuperación · Must

Como visitante, quiero distinguir espera, ausencia de resultados e interrupción del servicio, para saber cómo continuar.

```gherkin
Dada una consulta pendiente
Cuando el formulario espera su respuesta
Entonces informa que está cargando
Y no presenta esa espera como una búsqueda sin coincidencias

Dada una respuesta válida sin entidades
Cuando finaliza la búsqueda
Entonces informa que no hay coincidencias para los criterios actuales
Y permite modificar los criterios

Dada una falla de conexión, una respuesta inválida o una integración todavía no configurada
Y no existen datos guardados utilizables
Cuando intento consultar el directorio
Entonces informa la indisponibilidad sin afirmar que no existen entidades
Y ofrece un enlace al portal oficial
Y permite reintentar cuando corresponda sin recargar toda la portada

Dado un servicio recuperado después de un fallo
Cuando reintento y recibo una respuesta válida
Entonces desaparece el estado de error y se muestran los nuevos resultados
```

### H5 — Caché y continuidad · Must

Como visitante, quiero disponer de datos previamente recuperados cuando sea posible, para continuar buscando ante interrupciones temporales.

```gherkin
Dada una consulta que tiene una respuesta guardada dentro de su vigencia acordada
Cuando repito la misma consulta
Entonces se reutiliza esa respuesta sin repetir la consulta al origen

Dada una consulta que requiere renovación
Y existe una respuesta previa dentro del límite de conservación acordado
Cuando falla la renovación
Entonces se ofrece esa respuesta identificándola como datos guardados que no pudieron actualizarse
Y un error no sustituye la última respuesta válida

Dadas dos consultas con provincias, términos o páginas distintos
Cuando existen datos guardados de ambas
Entonces cada consulta recibe únicamente su propia respuesta

Dada una respuesta guardada fuera del límite de conservación acordado
Cuando el origen no está disponible
Entonces se muestra indisponibilidad y no se presenta esa respuesta como información vigente
```

La vigencia y el límite de conservación requieren acuerdo; no se establece un plazo de negocio arbitrario en esta especificación.

### H6 — Uso accesible y continuidad de la portada · Must

Como visitante que usa teclado, lector de pantalla o teléfono, quiero operar el directorio, para encontrar mi entidad sin depender del ratón.

```gherkin
Dado el formulario y sus coincidencias
Cuando lo uso solo con teclado
Entonces puedo seleccionar provincia, escribir, recorrer y elegir coincidencias, cerrar sugerencias y abrir la ficha
Y el foco es visible y no queda atrapado

Dado un lector de pantalla
Cuando cambian los estados de carga, resultados, ausencia de coincidencias o error
Entonces se anuncia el estado correspondiente sin mover el foco de forma automática
Y los controles tienen nombres accesibles y la selección puede identificarse

Dada la portada a 320 y 1280 píxeles de ancho, con tema padre o hijo activo
Cuando uso el directorio
Entonces sus controles no producen desplazamiento horizontal de la página
Y siguen disponibles encabezado, pie y acceso al visor geográfico

Dado JavaScript no disponible
Cuando consulto la sección
Entonces encuentro un enlace utilizable al portal oficial
Y no se promete autocompletado disponible
```

## Dependencia externa y preparación posible

[Seguro] La propuesta enviada comprende catálogo de provincias, búsqueda paginada de entidades por provincia y texto, y ficha individual. Incluye identificadores estables, relaciones territoriales, tipo, autoridad, contactos públicos, enlace de ficha y fecha de actualización; las coordenadas son opcionales. No constituye un contrato confirmado por el proveedor.

[Seguro] Se puede preparar el comportamiento de LMD y verificar los escenarios con respuestas controladas, identificadas como pruebas, sin publicar registros ficticios. El desarrollo queda sujeto a las aprobaciones posteriores del flujo del equipo.

[Seguro] La validación real requiere que el proveedor entregue dirección del servicio, estructura definitiva, ejemplos de un ayuntamiento y una junta, caso con contactos incompletos, paginación, errores, condiciones de acceso y límites. Mientras falte esa entrega, QA deberá separar pruebas controladas de integración real pendiente; no declarar la feature conectada ni cerrada.

## Fuera de alcance · Won't

- Programar, administrar o corregir el portal externo y su catálogo.
- Editar autoridades o contactos desde LMD, ni duplicar su gestión editorial.
- Mostrar fichas completas de contactos dentro de LMD; esta iteración abre la ficha del origen.
- Rediseñar el visor SIG, añadir capas o sincronizar coordenadas con el mapa.
- Actualizar cifras territoriales u otras secciones de la portada.
- Scraping, extracción de datos privados, campañas de analítica, publicación, despliegue o releases.

## Métricas de éxito

- 100 % de escenarios Must aprobados; los pendientes por dependencia externa se registran como pendientes, no aprobados.
- 100 % de provincias e identificadores coincidentes con el catálogo de referencia válido usado en cada prueba; cero duplicados introducidos por LMD.
- Cero entidades ajenas al filtro y cero destinos de ficha incorrectos en la colección controlada que incluye un ayuntamiento, una junta y dos entidades homónimas.
- Cero sustituciones de resultados vigentes por respuestas antiguas en una prueba de dos consultas completadas en orden inverso.
- Cero consultas adicionales al origen al repetir una consulta durante la vigencia de su caché.
- Cuatro estados distinguibles y comprobados: carga, resultados, vacío y error; además, aviso al utilizar datos guardados tras un fallo.
- Una prueba real completa por ayuntamiento y por junta, y una búsqueda real con filtro de provincia y paginación, antes del cierre de integración.
- Cien por ciento del recorrido principal completado con teclado y anuncio comprobado de los cuatro estados con lector de pantalla. Esto no equivale a certificar toda la portada.

## Preguntas abiertas

1. ¿Cuál es la antigüedad máxima aceptable de los datos en uso normal y durante una caída? Se necesita acordar vigencia de caché y límite de conservación.
2. ¿Qué estructura, paginación, autenticación y límites confirmará el proveedor, y cuándo entregará un entorno o servicio para validar?
3. ¿El origen garantiza búsqueda equivalente con y sin acentos y mayúsculas? La expectativa fue enviada al proveedor, pero no está verificada.
4. ¿Qué responsable del portal externo atenderá incidencias de datos o indisponibilidad y comunicará cambios de contrato?

Spec lista para aprobación del dueño.
