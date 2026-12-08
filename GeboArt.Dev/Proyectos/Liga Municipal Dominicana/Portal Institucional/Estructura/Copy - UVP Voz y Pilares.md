---
tags: [portal-institucional-lmd, estructura, copy]
tipo: copy
etapa_respira: "Estructura (E)"
fecha: 2026-11-19
autor: copywriter
estado: borrador para aprobación del dueño
---

# Copy: UVP institucional, voz y pilares de contenido

Perfil: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] · Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Decisión: [[Decision - Aprobacion Revelacion 2026-11-19]]

Taxonomía: `[Seguro]` respaldado por el vault o por el texto normativo · `[Probable]` inferido · `[Especulando]` hipótesis.

**Diagnóstico de comunicación:** el activo central del portal es la veracidad, y hoy está comprometida por relleno ficticio, cifras sin fuente y un sello vencido (Perfil-Cliente, 2.1) `[Seguro]`. Por eso la UVP se redacta solo con promesas que el portal pueda demostrar el día de la publicación. Este documento no es una pieza comercial: no hay paid media, ni A/B de anuncios, ni claims de superlativos.

**Reglas duras de este copy** (A2 4.01.h, decisión del dueño del 2026-11-19):
1. Nada de contenido ficticio ni cifras sin fuente y fecha de corte. Si no hay dato, se dice que no hay dato (sección 4.5).
2. Nada de "100%", "A+", "el mejor", "líder" ni sellos que no estén vigentes.
3. Ninguna sección vacía ni "en mantenimiento" en la navegación (A2 4.01.h). El mensaje de mantenimiento (4.3) es solo para una ventana técnica de todo el sitio.
4. Ortografía con tildes y siglas desglosadas la primera vez (A2 2.01.c.iii y 2.01.c.v).
5. Todo dato de contacto, dirección, nombre legal o dependencia lleva `[por confirmar]` hasta que la LMD lo entregue. No se inventan.

---

## 1. Posicionamiento y UVP por audiencia

**Posicionamiento (plantilla):** para quienes necesitan información municipal confiable, lmd.gob.do es el portal institucional de la Liga Municipal Dominicana donde cada dato público se publica con su fuente y su fecha de corte, y donde se puede consultar, verificar y contactar a los gobiernos locales sin intermediarios.

**Qué lo hace defendible:** no es un adjetivo, es una regla editorial verificable: "sin fuente y fecha, no se publica". Cada UVP de abajo trae una prueba que un tercero puede comprobar. Las pruebas marcadas `[por activar]` solo se pueden afirmar cuando el elemento exista en producción.

| Audiencia | UVP (1 frase) | Prueba verificable | Estado de la prueba |
|---|---|---|---|
| Ciudadanía | "Encuentre en un solo lugar a su ayuntamiento o junta de distrito, cómo contactarlos y qué trámites puede hacer, con datos que dicen de dónde vienen y hasta cuándo están al día." | Directorio provincia-municipio con ficha de contacto, que ya existe y se consulta vía API propia (`lmd/v1/directorio`); cada ficha muestra "Datos actualizados al <fecha> · Fuente: <x>" | Directorio `[Seguro]` en código; etiqueta de fuente y fecha `[por activar]` |
| Alcaldes y directores de distrito | "Un canal institucional para que su gobierno local sea encontrado, y para que la LMD le comunique lo que le toca, sin llamadas ni intermediarios." | Su ficha en el directorio con datos que ellos pueden solicitar corregir; canal de contacto institucional | Corrección de ficha `[por activar]`; canal `[por confirmar]` |
| Servidores municipales (ICAM) | "Todo lo que necesita para su carrera y capacitación en un solo sitio: programas, convocatorias y estadísticas del ICAM, con fecha de publicación." | Estadísticas ICAM publicadas como dato abierto en datos.gob.do (período 2018-2026, ODbL) `[Seguro]`, enlazadas desde la página ICAM | Enlace a la organización LMD (no a la portada genérica) `[por corregir]` |
| Medios de comunicación | "Fuentes citables: comunicados, cifras y contactos de prensa con fecha, autor y fuente, listos para verificar." | Cada noticia con título, fecha, lugar, imagen y fuente o autor (A2 4.02.d); contacto de prensa publicado | Campos lugar y fuente `[por activar]` (hoy faltan); contacto `[por confirmar]` |
| Fiscalizadores (DIGEIG, OGTIC, CCRD, SISMAP) | "Un portal que se deja auditar: estructura NORTIC, datos con trazabilidad y documentos de gobierno a la vista." | Matriz de brechas pública internamente, política de gestión de portales y estado de certificaciones tal como figura en OGTIC. A3-2014 activa hasta el 01/04/2027 `[Seguro]` | Política de portales y CIGETIC `[por producir]`; estado de A2 y E1: lo controla solo OGTIC; no se afirma ninguna vigencia que no esté confirmada |
| Academia y cooperación | "Datos municipales abiertos, con licencia clara y metadatos, para investigar y comparar." | 3 conjuntos en datos.gob.do (Nómina, OAI, ICAM), 2018-2026, CSV/XLSX/ODS, ODbL `[Seguro]` | Metadatos completos y "LMD" en títulos `[por corregir]` (P0-5) |

**Frase paraguas (para el hero de la portada y el `<title>` de la home):**
- Opción A (servicio): "Liga Municipal Dominicana. Encuentre su ayuntamiento, sus trámites y datos municipales con fuente y fecha."
- Opción B (confianza): "Liga Municipal Dominicana. Información municipal que usted puede verificar."
- Ojo con A2 7.01.m: el `<title>` de la portada debe ser solo el nombre completo y las siglas. Estas frases van en el hero y en la meta description, no en el `<title>`.

**Prohibido en el posicionamiento** `[Seguro]`: "Cumplimiento 100%", "Máxima calificación A+", "98.4%", "el portal más transparente", "datos territoriales JSON/XML" (hoy no existen, Perfil-Cliente 2.2).

---

## 2. Voz y tono

### 2.1 Principios

| Principio | Qué significa en la práctica |
|---|---|
| Claro | Frases de hasta 25 palabras, voz activa, una idea por párrafo. Sin jerga jurídica si hay alternativa. |
| Verificable | Toda cifra lleva fuente y fecha de corte. Todo "hicimos X" lleva enlace al documento. |
| Institucional y cercano | Trato de "usted". Tono sereno y respetuoso, sin frialdad burocrática ni coloquialismos pasajeros. |
| Útil primero | La primera frase dice qué puede hacer la persona o qué debe saber. El contexto institucional va después. |
| Honesto con los límites | Cuando no hay dato, se dice; cuando algo falla, se dice qué pasó y qué hacer. |
| Inclusivo | Lenguaje claro para lectura en voz alta (lector de pantalla), sin dependencia del color o del ícono para entender (B2). |
| Dominicano sin modismos | Español de la República Dominicana neutro y formal. Sin regionalismos, chistes ni jerga. |

### 2.2 Sí y no

| Sí | No |
|---|---|
| "Datos actualizados al 15 de noviembre de 2026 · Fuente: Dirección de Planificación [por confirmar]" | "Datos actualizados" (sin fecha ni fuente) |
| "Este servicio todavía no está disponible en línea. Puede solicitarlo en: <canal>." | "Próximamente", "En construcción" |
| "No encontramos resultados para 'xyz'. Pruebe con otra palabra o busque por provincia." | "Error 0x04. Operación fallida." |
| "Liga Municipal Dominicana (LMD)" la primera vez; luego "la LMD" | Siglas sin desglosar |
| "Su municipio" | "El usuario", "el administrado" |
| Cifras exactas con unidad y período | "Más de", "miles de", "la mayoría" sin respaldo |
| Verbos concretos: consulte, descargue, solicite, escriba | Verbos huecos: "potenciar", "sinergias", "empoderar" |
| Mensajes de error que dicen qué pasó y qué hacer | Culpar a la persona ("usted introdujo mal...") |
| "Calificación vigente según OGTIC al <fecha>" solo si está confirmada | Mostrar sellos o calificaciones sin vigencia comprobada |

**Vocabulario excluido:** revolucionario, único, el mejor, líder, de clase mundial, innovador (sin ejemplo), sin precedentes, 100 %, garantizado.

### 2.3 Microcopy modelo

**Etiqueta de datos (obligatoria en cualquier dato con cifra, ficha o tabla):**
- Estándar: `Datos actualizados al {fecha} · Fuente: {fuente}`
- Con enlace: `Datos actualizados al {fecha} · Fuente: {fuente} · Ver conjunto de datos`
- Fecha de corte distinta de la de publicación: `Datos con corte al {fecha}. Publicado el {fecha}. Fuente: {fuente}`
- Dato sin fecha de corte conocida: no se publica la cifra (ver 4.5).

**Errores:**
- Búsqueda vacía: "Escriba una palabra para buscar." (A2 2.01.i.ii.a)
- Sin resultados: "No encontramos resultados para '{término}'. Revise la ortografía, pruebe con una palabra más general o explore por provincia."
- Resultados con conteo: "{n} resultados para '{término}'" (A2 2.01.i.ii.d)
- Directorio no disponible: "No pudimos cargar el directorio en este momento. Intente de nuevo en unos minutos o escríbanos a {correo institucional [por confirmar]}."
- Conexión caída: "Parece que no tiene conexión. Cuando vuelva, esta página se actualizará."
- Formulario: "Falta el campo {nombre}. Escríbalo para continuar." / "El correo debe tener el formato nombre@dominio.do."
- Límite de caracteres: "Máximo {n} caracteres. Le quedan {m}."

**Estados vacíos:**
- Directorio sin selección: "Elija una provincia para ver sus municipios."
- Provincia sin municipios cargados: "Aún no tenemos municipios para {provincia}. Si conoce una fuente oficial, escríbanos."
- Sin noticias recientes: "No hay noticias publicadas este mes. Consulte el archivo de noticias." (sección con contenido previo; si no hay ninguna, la sección no se muestra: A2 4.01.h)
- Sin documentos en categoría: la categoría no se muestra.

**Confirmaciones:**
- Suscripción: "Revise su correo y confirme su suscripción. Hasta entonces no le enviaremos nada."
- Baja: "Listo, ya no recibirá este boletín. Puede volver a suscribirse cuando quiera."

**Descargas (A2 2.01.b.xiii):** `Descargar {nombre} (PDF, 1,2 MB, publicado el {fecha})`.

**Enlaces:** nunca "Leer más". Usar "Leer: {título}" o texto oculto con contexto (A2 7.01.n).

---

## 3. Pilares de contenido

La audiencia es institucional y el objetivo no es la venta, sino información útil, servicio y confianza. Línea base: ninguna (no hay analítica; Perfil-Cliente 2.3). Las metas numéricas se fijan después de 90 días de medición. Las únicas metas con cifra provienen de la norma (A2 5.04.1) `[Seguro]`.

### 3.1 Pilar 1: Informar y educar

**Propósito:** que la persona entienda qué es la LMD, qué hace el gobierno local y qué datos existen.

| Ejemplo de contenido | Audiencia | Requisito |
|---|---|---|
| Quiénes somos: misión, visión, valores, historia, organigrama descargable, dependencias, marco legal (A2 4.02.a) | Todas | Texto institucional entregado por la LMD `[por confirmar]` |
| "¿Qué hace un ayuntamiento y qué hace una junta de distrito?" (guía breve) | Ciudadanía | Redactada con base legal citada |
| Noticias con título, fecha, lugar, imagen y fuente o autor (A2 4.02.d), al menos mensuales | Medios, ciudadanía | Sin noticia no se publica relleno |
| Explicador de cada conjunto de datos abiertos: qué contiene, período y cómo usarlo | Academia, medios | 3 conjuntos existentes `[Seguro]` |
| Glosario municipal | Ciudadanía, servidores | Siglas desglosadas (A2 2.01.c.v) |

**KPI medible (con la analítica de P1-8):**
- Páginas informativas vistas por sesión y tiempo de lectura (línea base a 90 días).
- % de noticias publicadas con los 5 campos completos (meta: 100 %, auditable).
- Frecuencia de publicación: al menos 1 noticia al mes (A2 4.02.d) `[Seguro]`.
- Tasa de éxito de tareas en pruebas de usabilidad: 80 % o más (A2 5.04.1) `[Seguro]`.

### 3.2 Pilar 2: Autoridad y transparencia

**Propósito:** que el portal sea la fuente de referencia y que se pueda auditar.

| Ejemplo de contenido | Nota |
|---|---|
| Etiqueta "Datos actualizados al… · Fuente: …" en cada cifra | Es el diferenciador central |
| Página "Cómo publicamos los datos": criterios de fuente, fecha de corte y correcciones | Sustituye cualquier "100 %" o "A+" |
| Registro de correcciones: qué se corrigió, cuándo y por qué | Honestidad editorial |
| Enlaces a datos.gob.do, a la organización LMD (no a la portada genérica) | Corregir el enlace actual (Perfil-Cliente 2.2) |
| Documentos de gobierno: Política de Gestión de Portales, política de accesibilidad | Cuando estén firmados; hoy no existen `[Seguro]` |
| Estado de certificaciones NORTIC tal como figura en OGTIC, con fecha de consulta | Solo sellos vigentes; el estado lo controla OGTIC |

`/transparencia` queda fuera de alcance por ahora. No se copia ni se promete su contenido en este documento.

**KPI medible:**
- % de cifras del portal con fuente y fecha (meta: 100 %; auditoría trimestral por conteo).
- 0 contenidos ficticios o sellos vencidos visibles (meta de cierre P0-1 y P0-2).
- Días desde la última actualización de cada conjunto abierto (reportado en la ficha).
- Solicitudes de corrección atendidas dentro del plazo que fije el CIGETIC `[por definir]`.

### 3.3 Pilar 3: Servicio y conversión (consultas, trámites, contactos)

En un portal público, "conversión" es que la persona logre su tarea: encontrar a su gobierno local, un contacto o un trámite.

| Ejemplo de contenido | Acción objetivo |
|---|---|
| Directorio: provincia, municipio, ficha con contacto | Contactar o descargar |
| Fichas de servicio según NORTIC A5: requisitos, procedimiento, horario, costo, tiempos, canales (A2 4.02.b) | Iniciar el trámite o ir al canal oficial |
| Contactos: dirección, apartado postal, mapa, teléfono, correo (A2 4.02.e) | Escribir o llamar |
| Preguntas frecuentes en el pie (A2 4.02.h) | Resolver sin contacto |
| Botón "Reportar un dato incorrecto" en cada ficha | Cierra el ciclo de calidad |

**CTA modelo** (dos variantes para evaluar con pruebas de usabilidad, no con publicidad):
- A: "Encuentre su municipio" / B: "Busque su ayuntamiento o junta de distrito"
- A: "Contactar a este ayuntamiento" / B: "Ver cómo comunicarse"
- A: "Corregir este dato" / B: "Avisar de un error en esta ficha"

**KPI medible (eventos del embudo del directorio, P1-8):**
- Tasa de éxito: sesiones que llegan de la provincia a la ficha de un municipio / sesiones que inician el directorio.
- Clics en contacto y en descargas por ficha.
- Tiempo hasta llegar a la ficha (mediana).
- Búsquedas sin resultado (indicador de brecha de contenido).
- SUS de 70 % o más al menos una vez al año (A2 5.04.1) `[Seguro]`.

### 3.4 Pilar 4: Retención (boletín y alertas por municipio)

No existe hoy ningún mecanismo de retención `[Seguro]`. Se publica solo cuando esté activo y con consentimiento (Ley 172-13).

| Ejemplo | Detalle |
|---|---|
| Boletín institucional mensual | Noticias del mes, datos nuevos, convocatorias |
| Alertas por municipio | Aviso cuando cambie la ficha o haya noticia de un municipio elegido |
| Alertas por audiencia | Para alcaldes y directores, para servidores ICAM, para prensa |
| RSS de noticias | Alternativa sin correo |

**Texto de suscripción** (con dos variantes de titular):
- A: "Reciba los cambios que le importan" / B: "Avísenos qué municipio sigue y le escribimos solo cuando cambie algo"
- Cuerpo: "Indique su correo y lo que quiere recibir. Solo le escribiremos sobre eso. Puede darse de baja en cada mensaje. Su correo se usa únicamente para este envío; vea nuestra Política de privacidad."
- Casilla de consentimiento (sin marcar de antemano): "Acepto recibir este boletín."

**Asuntos de correo (variantes):**
- A: "Boletín LMD de {mes}: lo que cambió en los municipios" / B: "{n} novedades de {municipio} este mes" (solo si el número es real)

**KPI medible:**
- Suscriptores activos (confirmados) y crecimiento mensual.
- Tasa de apertura y de clic (línea base a 90 días).
- Tasa de baja (alerta si sube de forma sostenida).
- % de suscripciones confirmadas (doble opt-in).
- Alertas por municipio enviadas / alertas con clic.

---

## 4. Textos para elementos obligatorios

Todo lo que está entre `{llaves}` o `[por confirmar]` lo completa la LMD. Esto es esqueleto de redacción, no texto jurídico: **Jurídica de la LMD debe revisar y aprobar** los apartados 4.2 antes de publicar.

### 4.1 Pie de página (A2 3.02.f)

Solo los elementos que la norma permite. Quitar "Desarrollado por OGTIC" (D8) y el correo por defecto `info@ogtic.gob.do`.

| Bloque | Texto |
|---|---|
| Conócenos | "Liga Municipal Dominicana (LMD)" [nombre oficial por confirmar] + enlaces a Sobre nosotros, Servicios, Noticias |
| Contáctanos | "Teléfono: {tel} · Fax: {fax} · Correo: {correo institucional}" [por confirmar] |
| Búscanos | "{Dirección física completa}, Santo Domingo, República Dominicana" [por confirmar] |
| Infórmate | "Términos de uso" · "Política de privacidad" · "Preguntas frecuentes" (URL reales, nunca `#`) |
| Derechos | "© 2026 Liga Municipal Dominicana. Todos los derechos reservados." (año calculado) |
| Redes | Solo redes oficiales verificadas, con nombre accesible: "LMD en Instagram (se abre en una pestaña nueva)" |
| Sellos | Solo los vigentes. Si no hay ninguno vigente, el bloque no se muestra y no se escribe "No hay certificaciones registradas" |

### 4.2 Esqueletos legales (para revisión de Jurídica)

**Términos de uso (esqueleto)**
1. Objeto: "Este sitio es el portal institucional de la Liga Municipal Dominicana (LMD), {descripción legal por confirmar}."
2. Naturaleza informativa: "La información tiene carácter informativo. Para efectos legales, prevalece el documento oficial."
3. Fuentes y actualización: "Cada dato indica su fuente y fecha de corte. La LMD se esfuerza por mantenerlos al día, pero {alcance de responsabilidad por confirmar con Jurídica}."
4. Uso permitido de los contenidos y licencia: "Los datos abiertos se publican bajo licencia ODbL en datos.gob.do. Otros contenidos: {condiciones por confirmar}."
5. Enlaces a sitios externos: "La LMD no controla los sitios enlazados."
6. Conducta en espacios de participación, si existen (E1:2026, reglas de participación): {por definir}.
7. Propiedad intelectual y marcas: {por confirmar}.
8. Contacto y correcciones: "Para avisar de un error: {canal}."
9. Cambios a estos términos: "Se publican con su fecha de vigencia."
10. Ley aplicable: {por confirmar con Jurídica}.

**Política de privacidad (esqueleto, A2 4.02.g)**
1. Quién es el responsable: "Liga Municipal Dominicana (LMD), {datos de contacto}".
2. Qué datos recogemos: los que usted escribe (formularios, suscripciones) y los técnicos (dirección IP, navegador, páginas vistas). `[Confirmar con la configuración real; hoy no está verificado si hay analítica activa]`.
3. Para qué: responder consultas, enviar los envíos que usted pida, medir el uso del portal para mejorarlo (A2 5.04.3).
4. Rastreo y cookies: "Qué cookies usa el portal, para qué y cómo desactivarlas. Las que no son necesarias solo se activan con su consentimiento." `[tabla de cookies por completar tras auditar producción]`.
5. Con quién se comparte: "No vendemos datos. {Terceros por confirmar}."
6. Conservación: {plazo por definir}.
7. Sus derechos conforme a la Ley 172-13 (acceso, rectificación, supresión): "{cómo ejercerlos}" [Jurídica].
8. Seguridad: "{medidas verificables por confirmar}". No afirmar cifrado, MFA ni respaldos hasta confirmarlos.
9. Menores de edad: {por definir}.
10. Cambios y fecha de la última versión.

**Banner de cookies (microcopy):** "Usamos cookies necesarias para que el sitio funcione. Con su permiso, también usamos cookies de medición para mejorar el portal. [Aceptar] [Rechazar] [Ver política]". Los dos botones con igual peso visual.

### 4.3 Mensaje de mantenimiento

Uso: solo ventana técnica de **todo el sitio**, con respuesta HTTP 503 y `Retry-After`. Nunca para una sección (A2 4.01.h).

- Titular: "Estamos mejorando el portal"
- Cuerpo: "El portal de la Liga Municipal Dominicana no está disponible por una tarea técnica programada. Volveremos el {fecha} a las {hora} (hora de República Dominicana)."
- Si no hay hora cierta: "Estamos trabajando para restablecer el servicio lo antes posible. Hemos tomado nota y lo reabriremos en cuanto sea seguro."
- Alternativa: "Para algo urgente, comuníquese con nosotros por {teléfono o correo [por confirmar]}."
- Prohibido: prometer una hora que no se controla; mostrar un error técnico al público.

### 4.4 Página 404

- Titular (H1): "No encontramos esta página"
- Cuerpo: "Es posible que la dirección tenga un error o que la página haya cambiado de lugar. Estas opciones pueden ayudarle:"
- Acciones: [Buscar en el portal] · [Ir al inicio] · [Encontrar mi municipio] · [Ver el mapa del sitio]
- Pie del mensaje: "Si llegó aquí desde un enlace del portal, avísenos para corregirlo: {canal}."
- Reglas: mantiene cabecera, pie e identidad (A2 2.01.b.xii); indexable y con enlace a la portada (6.01.i.ii).

### 4.5 Aviso de datos no disponibles (sin inventar)

Principio: ningún relleno. Si falta un dato, la interfaz lo declara; si falta una sección entera, no se muestra.

| Situación | Texto |
|---|---|
| Dato puntual ausente | "Dato no disponible. La fuente aún no lo ha publicado." |
| Dato desactualizado | "Último dato disponible: {fecha}. Fuente: {fuente}. Está pendiente de actualización." |
| Fuente caída / API sin respuesta | "No pudimos consultar {fuente} en este momento. No mostramos una cifra para no darle información sin verificar." |
| Dato en revisión | "Este dato está en revisión por la LMD y se publicará en cuanto se confirme." |
| Ficha de municipio con campos vacíos | "Contacto no disponible. Si usted lo conoce y puede acreditarlo, ayúdenos a completarlo: {canal}." |
| Directorio sirviendo caché | "Mostrando la última consulta guardada el {fecha}." (nunca etiquetar caché como `origin`; ver P1-1) |

Regla técnica asociada (para backend-dev): si no hay red ni caché, responder con error honesto y no con datos de prueba (Perfil-Cliente 3.1).

---

## 5. Pendientes y preguntas abiertas para el dueño

1. Textos institucionales (misión, visión, valores, historia, marco legal), nombre oficial, siglas y dependencias: los entrega la LMD `[por confirmar]`.
2. Canales y contactos oficiales: teléfono, fax, correo, dirección, apartado postal, redes y contacto de prensa.
3. Revisión de Jurídica de 4.2 y de la base legal citada; Ley 172-13 aplicada a medición y boletín.
4. Si analítica o Site Kit están activos hoy (afecta el texto de privacidad y el banner).
5. Nombre y datos de quien recibe "Reportar un dato incorrecto" y plazo de atención.
6. Verificación manual del estado de A2, E1 y A3 en OGTIC antes de mostrar cualquier sello o afirmación.
7. Línea base: sin analítica no hay metas numéricas; fijarlas tras 90 días.

Ninguna cifra de este documento proviene de una fuente no citada en [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] o de las normas A2:2023 y B2:2017.
