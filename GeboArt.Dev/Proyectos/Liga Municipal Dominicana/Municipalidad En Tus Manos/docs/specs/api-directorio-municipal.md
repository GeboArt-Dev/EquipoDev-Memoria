# API del directorio municipal para LMD

Estado: aprobada por el dueño con decisiones de autenticación obligatoria, actualización máxima de 5 minutos y coordenadas existentes. Fecha: 2026-10-15.
Proyecto: Municipalidad en tus Manos (METM). Feature: `api-directorio-municipal`.

## 1. Objetivo y evidencia

[Seguro] LMD necesita consultar el directorio actualizado de METM desde su formulario existente para seleccionar provincias, localizar ayuntamientos y juntas y abrir su ficha oficial. El usuario requiere un plugin WordPress con consultas REST de lectura, datos administrables y continuidad al cambiar el tema.

[Seguro] La inspección estática de `parts/single-ayuntamiento.php`, `parts/loop-junta-municipal.php` y del plugin vecino `../../plugins/municipalidad-en-tus-manos/metm.php` y `includes/helpers.php` muestra autoridades relacionadas, taxonomías territoriales y contactos gestionados mediante ACF. Hay denominaciones territoriales diferentes entre consumidores. Esto no confirma el mapeo efectivo ni la integridad de los datos instalados. No se consultaron base de datos, credenciales ni servicio público. `README.TECNICO.MD` y `package.json` aportan contexto del tema; no demuestran pruebas de la futura API.

[Probable] Será necesario conciliar las relaciones y dependencias existentes para evitar duplicar entidades o perder su administración al cambiar el tema. El ADR deberá verificarlo antes de implementar.

## 2. Historias y prioridad MoSCoW

| Historia | Necesidad | Prioridad |
| --- | --- | --- |
| H1 | Como administrador de METM, quiero mantener información estructurada del directorio, para publicar datos oficiales sin duplicarlos. | Must |
| H2 | Como consumidor LMD, quiero consultar provincias y Distrito Nacional, para poblar el selector territorial. | Must |
| H3 | Como consumidor LMD, quiero buscar entidades con filtros y paginación, para presentar coincidencias pertinentes. | Must |
| H4 | Como consumidor LMD, quiero recuperar la ficha completa por ID, para mostrar contactos públicos y abrir la ficha oficial. | Must |
| H5 | Como responsable de METM, quiero un servicio de lectura estable, actualizado e independiente del tema, para mantener la integración operativa. | Must |
| H6 | Como desarrollador de LMD, quiero documentación y ejemplos verificables, para conectar el formulario sin acceso administrativo al origen. | Must |
| H7 | Como consumidor de un mapa, quiero las coordenadas existentes verificadas cuando estén disponibles, para ubicar la entidad. | Must |

## 3. Información del directorio

[Seguro] Cada ficha debe representar estos conceptos. Los nombres JSON, tipos y reglas de representación definitivos se documentarán en el contrato aprobado, sin inferirlos de etiquetas visuales o slugs existentes.

| Información | Regla de aceptación |
| --- | --- |
| ID de entidad | Estable ante edición del nombre; identifica la misma entidad en listado y detalle. |
| Nombre y tipo | Nombre oficial; ayuntamiento o junta de distrito municipal. |
| Provincia | ID y nombre; contempla Distrito Nacional. |
| Municipio | ID y nombre del municipio al que pertenece. |
| Distrito municipal | ID y nombre cuando corresponda; ausencia representada como `null`. |
| Autoridad | Nombre y cargo del alcalde o director; solo información pública requerida. |
| Contactos | Teléfono, correo institucional y dirección públicos. Selección de contacto principal o múltiples contactos pendiente de definición. |
| Ficha pública | URL permanente de la entidad en METM, diferenciada del portal externo de la entidad. |
| Última actualización | Fecha de modificación del registro servido, con formato y zona horaria documentados. |
| Coordenadas | Latitud y longitud existentes verificadas; no inferidas de una sede ni de un centro geográfico. No se requiere geocodificar ni crear coordenadas. |

Todo dato ausente se entrega como `null`, nunca como contacto inventado, ubicación supuesta o cadena de relleno. Los campos de identificación y relaciones faltantes deben ser detectables para su corrección editorial; la API no los completará arbitrariamente.

## 4. Criterios de aceptación por historia

### H1 — Administración y fidelidad

- Dado un ayuntamiento y una junta administrables, cuando un editor autorizado actualiza y publica sus datos, entonces la consulta devuelve esos valores y conserva el ID de cada entidad al renombrarla.
- Dada una entidad con contactos incompletos, cuando se consulta su ficha, entonces cada valor faltante es `null` y no se sustituyen datos de otra entidad.
- Dada una junta con relaciones verificadas, cuando se consulta, entonces provincia, municipio y distrito corresponden a sus registros oficiales y no se confunde el ID de la junta con el de su territorio.

### H2 — Provincias

- Dado el catálogo oficial validado por METM, cuando se ejecuta `GET /wp-json/municipalidades/v1/provincias`, entonces se obtienen las 31 provincias y el Distrito Nacional, sin duplicados, con identificadores estables y nombres.
- Dada una provincia sin entidades publicadas, cuando se consulta el catálogo, entonces continúa disponible en el selector.

### H3 — Entidades filtradas

- Dadas entidades publicadas, cuando se consulta `GET /wp-json/municipalidades/v1/entidades` con cualquier combinación admitida de `provincia_id`, `tipo`, `search`, `page` y `per_page`, entonces se aplican conjuntamente los filtros presentes y los ausentes no restringen la búsqueda.
- Dado el mismo texto de búsqueda con variaciones de mayúsculas y acentos, cuando se consulta, entonces se devuelve el mismo conjunto de coincidencias para los campos de búsqueda documentados.
- Dado un conjunto fijo que ocupa varias páginas, cuando se recorre, entonces se informa total de resultados y páginas y no hay duplicados ni omisiones por orden inestable.
- Dada una búsqueda sin coincidencias, cuando se consulta, entonces se recibe una colección vacía con total cero; no un error de servicio.
- Dado un filtro o límite inválido, cuando se consulta, entonces se recibe un error identificable y documentado; no se interpreta silenciosamente como una búsqueda válida sin resultados.

### H4 — Detalle

- Dado el ID de una entidad publicada, cuando se ejecuta `GET /wp-json/municipalidades/v1/entidades/ID`, entonces se obtiene la ficha con todos los conceptos definidos, sus contactos públicos y enlace oficial.
- Dado un ID inexistente o no publicado, cuando se consulta, entonces se informa que no hay ficha pública accesible y no se revela contenido privado.

### H5 — Servicio y continuidad

- Dado el servicio publicado, cuando LMD consulta por HTTPS con credenciales válidas de solo lectura, entonces recibe JSON conforme al contrato estable y no necesita acceso directo a la base de datos ni credenciales administrativas.
- Dada una solicitud sin credencial válida, cuando se consulta cualquiera de las tres rutas, entonces se rechaza con un error identificable de autenticación (401); una identidad autenticada sin permiso de lectura recibe un error de autorización (403). La solución técnica de autenticación se definirá en el ADR.
- Dadas solicitudes de escritura a las rutas del directorio, cuando se ejecutan, entonces no modifican registros; las rutas solo permiten lectura.
- Dada una falla del servicio, cuando se consulta, entonces hay estado de error y código identificable, distinguibles de una colección vacía y sin exponer información interna sensible.
- Dada una modificación publicada de entidad, contacto, autoridad o relación territorial incluida en su representación, cuando transcurren como máximo 5 minutos desde su publicación, entonces la API muestra la nueva información y fecha de actualización coherente. Al retirar una entidad de publicación, deja de estar disponible en un máximo de 5 minutos.
- Dado un entorno de prueba con el plugin y sus dependencias declaradas activos, cuando se cambia el tema, entonces permanecen disponibles las tres consultas, la administración de los datos requeridos, sus identificadores y los enlaces públicos. La verificación incluye registros de tipos de contenido, taxonomías y metadatos necesarios; no basta mantener el código de las rutas fuera del tema.

### H6 — Entrega al consumidor

- Dada la entrega de la integración, cuando LMD revisa la documentación, entonces dispone de URL base verificada, campos y nulabilidad, filtros, valores de tipo, campos buscables, orden, paginación, límites, errores, actualización máxima de 5 minutos y autenticación obligatoria.
- Dado el ambiente acordado, cuando se ejecutan las tres consultas documentadas, entonces se reproducen ejemplos reales capturados del servicio. No se presentan respuestas ficticias como evidencia real.
- Dada la entrega, cuando QA consulta los registros de prueba autorizados, entonces verifica al menos un ayuntamiento, una junta y una entidad con contactos incompletos. No se crean datos ficticios en el directorio público.
- Dada la credencial obligatoria del servicio, cuando se entrega a LMD, entonces concede solo lectura y se transmite por un canal seguro, fuera del repositorio y documentación pública.

- Dado que el dueño valida los datos, cuando recibe la entrega, entonces dispone de una guía que indica qué registros y campos revisar, cómo compararlos con la ficha y la fuente editorial, cómo identificar contactos públicos y principales, cómo comprobar coordenadas existentes y cómo registrar discrepancias sin inventar valores.

### H7 — Coordenadas existentes

- Dado que existen coordenadas verificadas, cuando se consulta la ficha, entonces la pareja latitud/longitud coincide con la fuente oficial; si falta, se entrega `null` conforme al contrato.

Las rutas anteriores son propuestas del usuario. Podrán sustituirse por equivalentes documentadas y aprobadas; no se ha confirmado que exista hoy un servicio equivalente.

## 5. Fuera de alcance

- Implementación o rediseño del formulario de LMD, su autocompletado, su mapa y su caché de contingencia.
- Escritura remota de entidades por la API, administración desde LMD o acceso de LMD a la base de datos.
- Geocodificación, creación o estimación de coordenadas nuevas.
- Carga masiva, reconstrucción del directorio nacional o investigación para inventar/completar datos ausentes; se documentarán las carencias encontradas.
- Cambios visuales públicos en METM, salvo los necesarios para conservar el acceso a las fichas al cambiar de tema; su solución corresponde al diseño posterior.
- Despliegue en producción y publicación de credenciales sin autorización específica.

## 6. Métricas de éxito y cierre

- 3 de 3 operaciones de lectura documentadas y verificadas en el ambiente acordado.
- 32 entradas únicas de primer nivel territorial, verificadas contra el catálogo oficial entregado por METM.
- 3 casos mínimos de datos validados: ayuntamiento, junta y contactos incompletos.
- 100 % de criterios Must cubiertos por evidencia de QA; cero contactos inventados y cero registros no publicados expuestos.
- Igualdad de conjuntos en las pruebas de mayúsculas y acentos; cero duplicados u omisiones al recorrer un conjunto fijo paginado.
- 3 de 3 consultas y edición de datos requeridos conservadas después del cambio de tema de prueba.
- Frescura: cambios publicados, incluidos datos dependientes de contactos, autoridad y territorio, visibles en un máximo de 5 minutos. Límites de consultas: se documentarán y verificarán según el ADR aprobado.
- Cierre sujeto a QA APROBADO y revisión sin bloqueantes, además de documentación y paquete de integración entregados.

## 7. Decisiones del dueño y pendientes del diseño

[Seguro] El dueño aprobó la especificación con estas decisiones:

- Credenciales obligatorias para acceder a las tres consultas; permisos exclusivamente de lectura, sin requerir administrador de METM. El mecanismo técnico no está elegido.
- Actualización máxima de 5 minutos, incluidos cambios en datos relacionados que afecten la ficha servida.
- Incluir coordenadas ya existentes; ausencias como `null`, sin geocodificación ni ubicaciones inventadas.
- El dueño validará los datos y necesita instrucciones concretas sobre qué revisar y cómo. La guía de validación editorial forma parte de H6.

Pendientes para el ADR y la validación editorial:

1. Límites y paginación: `per_page` predeterminado 20 y máximo 100 siguen siendo propuestas, no decisiones aprobadas. Definir límites de frecuencia según las capacidades del alojamiento.
2. Contactos múltiples: el dueño identificará cuáles son públicos y cuál es el principal, o confirmará que deben entregarse varios; no se seleccionará arbitrariamente.
3. Confirmar ambiente y URL de entrega y seleccionar con el dueño los tres registros reales de prueba. No presentar ejemplos ficticios como evidencia ni crear datos de prueba en el directorio público.

Spec aprobada por el dueño; lista para diseño técnico.
