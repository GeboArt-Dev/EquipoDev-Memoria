---
tags: [portal-institucional-lmd, contenido]
tipo: propuesta-contenido
etapa_respira: "Producir (P)"
fecha: 2026-11-21
autor: copywriter
estado: borrador para aprobación de Planificación, TIC y Comunicaciones LMD
---

# Propuesta de Contenido: Servicios

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Inventario: [[Inventario de Paginas Internas]] · Estructura y plantilla: [[Propuesta de Contenido - Arquitectura y Plantilla de Pagina Interna]] · Norma: [[Brechas - A2 2023 y B2 2017]] (C9)

**Diagnóstico de comunicación:** las 8 páginas de servicios describen qué es cada sistema, pero no dicen qué debe hacer una persona para obtenerlo, y al menos 5 repiten el mismo bloque de horario, costo, tiempo y canal, lo que indica un texto copiado y no verificado servicio por servicio `[Seguro]` (HTML y API del 2026-11-19).

Taxonomía: `[Seguro]` visto en el sitio, el vault o la norma · `[Probable]` inferido · `[Especulando]` hipótesis. `[por confirmar]` = lo aporta la LMD.

---

## 1. Qué exige la norma sobre la ficha de servicio

**Fuente consultada:** el texto de NORTIC A5 (Prestación y Automatización de los Servicios Públicos, A5:2019) **no está** en la carpeta de normas del proyecto: solo se guardaron A2:2023, A3, A4:2024, B2:2017 y E1:2026. Por eso cualquier exigencia de A5 distinta de la lista de abajo se marca `[Probable]`.

**Lo que sí es `[Seguro]`:** A2:2023, numeral 4.02.b.i, exige que cada servicio publique la información "tal como lo especifica" la sección 2.02.1 de A5 sobre el catálogo de servicios, y la enumera. Son 15 campos:

| # | Campo exigido (A2 4.02.b.i) | Cómo se muestra en la ficha |
|---|---|---|
| 1 | Nombre formal | H1 |
| 2 | Nombre representativo o coloquial, cuando aplique | Debajo del H1 ("También conocido como…") |
| 3 | Descripción del servicio | Resumen y primer H2 "Qué es" |
| 4 | A quién va dirigido | H2 "A quién va dirigido" |
| 5 | Área responsable | Campo "Área responsable" |
| 6 | Contactos del área (teléfono, correo institucional) | Campo "Cómo comunicarse" |
| 7 | Requerimientos para obtener el servicio | H2 "Requisitos" (lista) |
| 8 | Procedimiento para obtener el servicio | H2 "Cómo se solicita" (lista numerada) |
| 9 | Horario de prestación | Campo "Horario" |
| 10 | Costo del servicio | Campo "Costo" |
| 11 | Tiempo de respuesta a la solicitud, cuando aplique | Campo "Tiempo de respuesta" |
| 12 | Tiempo de realización | Campo "Tiempo en que se presta" |
| 13 | Canales de prestación | Campo "Dónde y cómo se presta" |
| 14 | Acceso al servicio, si hay plataforma | Enlace "Acceder al servicio (se abre en una pestaña nueva)" |
| 15 | Información adicional | H2 "Más información" |

Además, por la política de contenido del portal: **base legal** del servicio, **fecha de última actualización** y **fuente** en cada ficha. La base legal no figura entre los 15 campos de A2; se añade porque lo pidió la dirección del proyecto y porque da trazabilidad `[Probable]`.

**Regla de publicación:** una ficha solo se publica cuando sus 15 campos tienen dato confirmado o la frase "No aplica porque {motivo}". Un campo vacío o con "por confirmar" no sale al público (A2 4.01.h).

---

## 2. Plantilla de ficha de servicio

**URL:** `/servicios/{slug}/` · **Migas:** Inicio › Servicios › {nombre del servicio}

```
H1  {Nombre formal del servicio}
    También conocido como: {nombre coloquial}              (solo si aplica)
    Resumen: {qué obtiene la persona y para qué, en ≤ 40 palabras}
    Última actualización: {fecha absoluta} · Fuente: {área o resolución}

[Imprimir] [PDF] [Correo]   Texto [A][A+][A++]   [Alto contraste]

H2  Qué es
H2  A quién va dirigido
H2  Requisitos                      (lista; si no hay: "Este servicio no requiere documentos.")
H2  Cómo se solicita                (lista numerada de pasos; un paso por viñeta)
H2  Datos del servicio              (lista de definición)
      Área responsable:
      Cómo comunicarse:             teléfono y correo institucional del área
      Horario:
      Costo:                        monto o "Gratuito"
      Tiempo de respuesta:
      Tiempo en que se presta:
      Dónde y cómo se presta:       presencial, en línea, otro
H2  Acceder al servicio             (enlace a la plataforma, si existe)
H2  Base legal                      (nombre de la norma; enlace a Marco legal)
H2  Más información
H2  Servicios relacionados          (2 a 4 enlaces descriptivos)
¿Algún dato no está al día? Avísenos: {canal [por confirmar]}
```

### Reglas de redacción de la ficha

1. **Un paso, una acción.** "1. Prepare una carta dirigida a…" y no "Se debe proceder a la remisión de…".
2. **Costo con monto y moneda** ("RD$ 2,000.00") y a quién se paga; si es gratuito, "Gratuito".
3. **Plazos en días hábiles u horas**, con unidad. Prohibido "lo antes posible" y "inmediato" sin condición.
4. **Dos horarios distintos no se mezclan:** horario de atención al público de la sede y horario de prestación del servicio.
5. **Servicio no disponible en línea:** "Este servicio todavía no está disponible en línea. Puede solicitarlo en: {canal}."
6. **Nombre coloquial:** solo si el público ya lo usa (por ejemplo "placa oficial"); no se inventa.
7. **A quién va dirigido** nombra al público real. Hoy varios servicios son para gobiernos locales (ayuntamientos y juntas de distrito) y no para la ciudadanía general: se dice.
8. **Siglas desglosadas** en el primer uso (SIGEF, SISMAP, ICAM).
9. **Nunca copiar** el bloque de horario o costo de otra ficha sin confirmar.

### Variantes A/B (para probar con usuarios)

| Elemento | A | B |
|---|---|---|
| Titular del bloque de pasos | "Cómo se solicita" | "Qué debe hacer para obtener este servicio" |
| Enlace de acceso | "Acceder al servicio" | "Ir a {nombre de la plataforma} (se abre en una pestaña nueva)" |
| Título del catálogo (`/servicios/`) | "Servicios de la LMD" | "Servicios para gobiernos locales y ciudadanía" |

---

## 3. Página de catálogo `/servicios/`

- **H1:** Servicios
- **Resumen:** "La LMD presta servicios técnicos, legales y de capacitación a los gobiernos locales. Elija un servicio para ver quién puede solicitarlo, qué necesita y cuánto tarda." (Verificar que "técnicos, legales y de capacitación" refleja el catálogo real `[por confirmar]`.)
- **Estado actual:** ~1 palabra de texto y 7 imágenes de tarjetas, sin descripción ni introducción `[Seguro]`.
- **Cuerpo:** lista de las 8 fichas. Cada elemento lleva nombre (enlace), a quién va dirigido en una línea y `Última actualización`. Si una ficha aún no tiene sus 15 campos, no aparece en el catálogo.
- **Agrupación propuesta** `[Probable]`:
  - Sistemas para la gestión municipal: SIGEF Municipal, SISMAP Municipal, Observatorio Municipal.
  - Capacitación: Instituto de Capacitación Municipal (ICAM).
  - Asistencia técnica y legal: Asistencia técnica municipal, Obras públicas, planeamiento y ordenamiento territorial, Asesoría jurídico-legal.
  - Trámites: Placas oficiales de vehículos municipales.
- **También en el catálogo:** enlaces a Directorio de ayuntamientos y juntas, Visor SIG municipal (externo) y Carta Compromiso al Ciudadano.

---

## 4. Los 8 servicios actuales: fichas propuestas

Convenciones: **Existe** = texto ya publicado en el sitio (revisión del 2026-11-19), reescrito con claridad. **[por confirmar]** = dato que debe aportar la LMD. Todos los campos de la plantilla que no aparecen en una ficha están `[por confirmar]` (en particular: área responsable, contactos del área, base legal, tiempo de respuesta, acceso, información adicional y fecha de verificación). Fecha de última actualización de cada página en WordPress: servicios 2024-06 y 2024-08 (no es fecha visible al ciudadano).

> **Bloque de horario repetido.** En la API de páginas, 5 repeticiones del mismo bloque: horario "de lunes a viernes de 8:30 am a 4:00 pm", costo "servicio gratuito", tiempo de realización "inmediata de acuerdo a programación anual" y canal "presencial y web". Una de ellas es ICAM. El horario oficial de la sede es de 08:00 a 16:00 ([[Datos Institucionales Oficiales]]). No se traslada a ninguna ficha sin confirmación servicio por servicio.

### 4.1 SIGEF Municipal

| Campo | Contenido propuesto |
|---|---|
| Nombre formal | Sistema de Gestión Financiera Municipal (SIGEF Municipal) |
| Nombre coloquial | SIGEF Municipal |
| Qué es (existe) | Herramienta modular automatizada para la administración financiera de los gobiernos locales. Permite gestionar y vincular los sistemas integrados de cada gobierno local y facilita su seguridad, mantenimiento y la actualización de sus repositorios. |
| A quién va dirigido (existe) | A los gobiernos locales: ayuntamientos y juntas de distrito municipal, con sus órganos administrativos (alcaldes y directores) y fiscalizadores y normativos (concejo de regidores y junta de vocales). |
| Área responsable (existe) | Dirección de Tecnología de la Información y Comunicaciones de la LMD, que desarrolla el sistema `[por confirmar]` nombre exacto de la dirección |
| Documentos (existe) | 1 PDF en la página; título, tamaño y fecha `[por confirmar]` |
| Requisitos | `[por confirmar]` (¿convenio, solicitud del alcalde, usuarios autorizados?) |
| Pasos | `[por confirmar]` |
| Costo | `[por confirmar]` |
| Plazo de respuesta y de realización | `[por confirmar]` |
| Canal y acceso | `[por confirmar]` (¿URL del sistema?) |
| Horario | `[por confirmar]` |
| Base legal | `[por confirmar]` |

### 4.2 SISMAP Municipal

| Campo | Contenido propuesto |
|---|---|
| Nombre formal | Sistema de Monitoreo de la Administración Pública aplicado a los Gobiernos Locales (SISMAP Municipal) |
| Nombre coloquial | SISMAP Municipal (también "SISMAP Servicios" según el texto actual, `[por confirmar]` si es el mismo servicio) |
| Qué es (existe) | Aplicación tecnológica que recoge información sobre la gestión de los gobiernos locales para identificar sus avances, áreas de mejora y resultados. Es un sistema público y en tiempo real. |
| A quién va dirigido | Gobiernos locales y público interesado en su desempeño `[por confirmar]` |
| Área responsable | Observatorio Municipal, que acompaña, monitorea y evalúa el SISMAP Municipal `[Probable]` (texto de la ficha de Observatorio); confirmar |
| Acceso | URL del sistema `[por confirmar]` |
| Resto de campos | `[por confirmar]` |

Nota: "en tiempo real" es un dato verificable; solo se mantiene si TIC confirma la frecuencia real de actualización, que debe aparecer con fecha de corte.

### 4.3 Instituto de Capacitación Municipal (ICAM)

| Campo | Contenido propuesto |
|---|---|
| Nombre formal | Instituto de Capacitación Municipal (ICAM) |
| Qué es (existe) | Instituto de capacitación creado por decisión del Comité Ejecutivo de la LMD. Orienta la capacitación de los servidores municipales hacia un servicio de calidad, con la satisfacción ciudadana y el desarrollo local como ejes. Coordina, promueve y realiza programas de capacitación, información, asesoría e investigación sobre los servicios públicos municipales. |
| A quién va dirigido | Servidores municipales (la ficha actual no lo dice con esas palabras `[por confirmar]`) |
| Horario (en la ficha actual) | De lunes a viernes, de 8:30 a. m. a 4:00 p. m. `[por confirmar]`: coincide con el bloque repetido |
| Costo (en la ficha actual) | Gratuito `[por confirmar]` |
| Tiempo (en la ficha actual) | "Inmediata de acuerdo a programación anual" `[por confirmar]`: reescribir como "Según el calendario anual de capacitación" y enlazar el calendario `[por aportar]` |
| Canal (en la ficha actual) | Presencial y web `[por confirmar]` qué es presencial y qué en línea |
| Datos abiertos | Estadísticas del ICAM, 2018-2026, en datos.gob.do (ver [[Propuesta de Contenido - Datos Abiertos, Noticias, Reportes y Contacto]], §1) |
| Requisitos, pasos, área, contacto, base legal | `[por confirmar]` |

### 4.4 Observatorio Municipal

| Campo | Contenido propuesto |
|---|---|
| Nombre formal | Observatorio Municipal |
| Qué es (existe) | Unidad técnica de la LMD cuyo objetivo es acompañar técnicamente, monitorear y evaluar el SISMAP Municipal. |
| A quién va dirigido | Gobiernos locales `[por confirmar]` |
| Área responsable | Unidad Técnica del Observatorio Municipal (texto actual) |
| Resto de campos | `[por confirmar]` |

### 4.5 Asistencia técnica municipal

| Campo | Contenido propuesto |
|---|---|
| Nombre formal | Subsecretaría de Gestión y Asistencia Técnica Municipal (título actual, con un carácter invisible al final que se elimina) |
| Nombre coloquial | Asistencia técnica municipal |
| Qué es (existe, ~280 palabras) | Reescribir en 2-3 frases a partir del texto actual `[por confirmar]` con el área. La página de Subsecretarías atribuye a la subsecretaría funciones de asesoría técnica a gobiernos locales (informes de auditoría de la Cámara de Cuentas, formulación de presupuestos, certificaciones de cargos electos): confirmar cuáles son de esta unidad |
| A quién va dirigido | Alcaldías y juntas distritales `[por confirmar]` |
| Resto de campos | `[por confirmar]` |

### 4.6 Obras públicas, planeamiento y ordenamiento territorial

| Campo | Contenido propuesto |
|---|---|
| Nombre formal | Apoyo Municipal de Obras Públicas, Planeamiento y Ordenamiento Territorial (título actual) |
| Slug | `/servicios/obras-publicas/` (301 desde `/servicios/obraspublicas/`) |
| Qué es (existe) | Asesoría técnica a la LMD, a las alcaldías y a las juntas distritales en proyectos de planificación y desarrollo urbano o de edificación: planes de desarrollo urbano, usos de suelo, tasaciones, diseños, presupuestos y cubicaciones, estudios topográficos y catastrales, y delimitaciones municipales. |
| A quién va dirigido | Alcaldías y juntas distritales (texto actual) |
| Resto de campos | `[por confirmar]` |

### 4.7 Asesoría jurídico-legal

| Campo | Contenido propuesto |
|---|---|
| Nombre formal | Departamento Jurídico-Legal (título actual) |
| Slug | `/servicios/juridico-legal/` (301 desde `/servicios/juridicolegal/`) |
| Qué es (existe, ~220 palabras) | El texto habla de procedimientos y asesoría en materia administrativa y financiera para el mejor desempeño de las operaciones de la institución: reescribir y precisar qué asesoría recibe un gobierno local `[por confirmar]` |
| A quién va dirigido | `[por confirmar]` (¿gobiernos locales o también la propia institución?) |
| Resto de campos | `[por confirmar]` |

### 4.8 Placas oficiales de vehículos municipales (trámite)

Es el servicio con más datos en el sitio actual y el único que parece un trámite con requisitos y costo.

| Campo | Contenido propuesto |
|---|---|
| Nombre formal | Gestión de Placas Oficiales de Vehículos Municipales |
| Nombre coloquial | Placa oficial (o exonerada estatal) `[por confirmar]` |
| Qué es | Trámite para que un ayuntamiento obtenga la placa oficial "Exonerada Estatal" para sus vehículos `[por confirmar]` el nombre exacto de la placa |
| A quién va dirigido | Ayuntamientos y juntas de distrito `[por confirmar]` |
| Requisitos (existe, parcial) | 1) Comunicación dirigida al presidente de la LMD solicitando la placa oficial "Exonerada Estatal", en hoja timbrada del ayuntamiento, firmada por el solicitante y sellada por el ayuntamiento. 2) Matrícula original a nombre del titular del cargo y sin oposición (se entrega en la fase final). 3) Fotocopia de la cédula de identidad y electoral. 4) Fotocopia del certificado de elección expedido por la Junta Municipal Electoral correspondiente. 5) En el portal del Ministerio de Hacienda, pagar la tasa por servicio y guardar la captura de pantalla del pago `[por confirmar]` el resto del requisito, que se corta en la fuente |
| Pasos | `[por confirmar]` orden completo; el texto actual enumera requisitos pero no el procedimiento |
| Costo (existe) | Tasa de RD$ 2,000.00, que se paga en el portal del Ministerio de Hacienda (servicio "Solicitud de expedición, cancelación o traspaso de placas oficiales y exoneradas estatales") `[por confirmar]` vigencia del monto |
| Acceso | Enlace al servicio de Hacienda (pestaña nueva) |
| Área responsable, contacto, horario, plazo, canal, base legal | `[por confirmar]` |
| Formulario o formato descargable | `[por confirmar]` si existe |

---

## 5. Resumen de datos que faltan por servicio

| Campo | SIGEF | SISMAP | ICAM | Observatorio | Asist. técnica | Obras | Jurídico | Placas |
|---|---|---|---|---|---|---|---|---|
| Qué es | Sí | Sí | Sí | Sí | Parcial | Sí | Parcial | Parcial |
| A quién va | Sí | Parcial | Parcial | No | Parcial | Sí | No | Parcial |
| Área responsable | Sí | Parcial | No | Sí | No | No | No | No |
| Contacto del área | No | No | No | No | No | No | No | No |
| Requisitos | No | No | No | No | No | No | No | Parcial |
| Pasos | No | No | No | No | No | No | No | No |
| Horario | Dudoso | Dudoso | Dudoso | Dudoso | Dudoso | Dudoso | Dudoso | No |
| Costo | No | No | Dudoso | No | No | No | No | Sí |
| Plazos | No | No | Dudoso | No | No | No | No | No |
| Canal | No | No | Dudoso | No | No | No | No | No |
| Base legal | No | No | No | No | No | No | No | No |

"Dudoso" = el sitio lo muestra, pero es el bloque repetido sin verificar. De los 15 campos de A2, ninguna ficha tiene hoy los 15.

**Consecuencia:** hasta que la LMD confirme los datos, las fichas no se publican incompletas. Orden recomendado para completar: Placas (casi completa), ICAM, SIGEF, SISMAP, Observatorio, Asistencia técnica, Obras públicas, Jurídico-legal ([[Propuesta de Contenido - Plan de Migracion y Prioridades]]).

---

## 6. Pruebas con usuarios y accesibilidad de las fichas

- Tarea de prueba: "Encuentre qué necesita para pedir una placa oficial y cuánto cuesta." Éxito si lo hace en menos de 3 clics (meta de éxito de 80 %, A2 5.04.1) `[Seguro]` como meta de norma.
- Las listas de requisitos y pasos son listas reales (`<ul>` y `<ol>`); los datos del servicio van en lista de definición `<dl>`; ningún dato clave solo en imagen o PDF.
- Los PDF de formatos se ofrecen además en texto en la página.
- Un servicio sin plataforma en línea no lleva botón de "Acceder": lleva el canal presencial con dirección y horario.

Control de calidad: sin superlativos ni cifras sin fuente; filtro automático de brand safety no ejecutado `[por ejecutar]`.
