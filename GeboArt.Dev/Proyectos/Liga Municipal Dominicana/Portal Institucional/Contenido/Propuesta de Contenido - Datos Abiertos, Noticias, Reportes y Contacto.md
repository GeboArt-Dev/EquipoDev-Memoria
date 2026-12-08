---
tags: [portal-institucional-lmd, contenido]
tipo: propuesta-contenido
etapa_respira: "Producir (P)"
fecha: 2026-11-21
autor: copywriter
estado: borrador para aprobación de Comunicaciones, OAI y TIC LMD
---

# Propuesta de Contenido: Datos abiertos, Noticias, Reportes, Contacto, Preguntas frecuentes, Mapa del sitio y 404

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Inventario: [[Inventario de Paginas Internas]] · Estructura y plantilla: [[Propuesta de Contenido - Arquitectura y Plantilla de Pagina Interna]] · Voz y microcopy: [[Copy - UVP Voz y Pilares]] · Norma: [[Brechas - A2 2023 y B2 2017]]

**Diagnóstico de comunicación:** las páginas que más podrían demostrar transparencia (Datos abiertos, Reportes, Noticias y Contacto) son las que menos dicen: Datos abiertos tiene unos 2 textos y un iframe, Reportes enlaza PDF sin título claro, Noticias no muestra lugar ni fuente y Contacto da solo teléfono y correo genérico `[Seguro]` (Inventario, §3; HTML del 2026-11-19).

Taxonomía: `[Seguro]` visto en el sitio, el vault o la norma · `[Probable]` inferido · `[Especulando]` hipótesis. `[por confirmar]` = lo aporta la LMD.

---

## 1. Datos abiertos

- **URL:** `/datos-abiertos/` (se mantiene) · **Menú:** Servicios › Datos abiertos `[Probable]`
- **H1:** Datos abiertos de la LMD
- **Estado actual:** un iframe de Power BI (800 × 600) sin texto, sin catálogo ni enlace a datos descargables; imagen del escudo con `alt` vacío; última modificación 2023-09-13 `[Seguro]`. En datos.gob.do la LMD tiene 3 conjuntos: Nómina de Empleados, Estadísticas OAI y Estadísticas ICAM, período 2018-2026, en XLSX, ODS y CSV, con licencia ODbL, publicados desde la cuenta `lmd2` `[Seguro]` ([[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]], [[Brechas - A3 2018]]).

### Texto propuesto

**Resumen (≤ 40 palabras):** "Aquí encuentra los datos que la LMD publica en formato abierto, con su fuente, período y licencia. Puede consultarlos en línea o descargarlos para usarlos."

**H2 Conjuntos de datos**
Tabla con `caption` "Conjuntos de datos abiertos de la LMD en datos.gob.do":

| Conjunto | Qué contiene | Período | Formatos | Licencia | Última actualización | Fuente | Enlace |
|---|---|---|---|---|---|---|---|
| Nómina de Empleados (título en datos.gob.do `[por alinear]`: debe incluir "LMD") | `[por confirmar]` descripción en una frase, con las columnas principales | 2018-2026 | CSV, XLSX, ODS | ODbL | `[por confirmar]` (leerla en datos.gob.do) | Dirección de Recursos Humanos `[por confirmar]` | `[por confirmar]` URL del conjunto |
| Estadísticas OAI | `[por confirmar]` | 2018-2026 | CSV, XLSX, ODS | ODbL `[Probable]` | `[por confirmar]` | Oficina de Acceso a la Información `[por confirmar]` | `[por confirmar]` URL |
| Estadísticas ICAM | `[por confirmar]` | 2018-2026 | CSV, XLSX, ODS | ODbL `[Probable]` | `[por confirmar]` | Instituto de Capacitación Municipal `[por confirmar]` | `[por confirmar]` URL |

- Enlace general verificado en el vault: organización LMD en datos.gob.do, `https://datos.gob.do/organization/liga-municipal-dominicana` `[Seguro]`. En el texto del enlace: "Ver todos los conjuntos de datos de la LMD en datos.gob.do (se abre en una pestaña nueva)".
- Hoy el enlace del portal apunta a la portada genérica de datos.gob.do: se corrige ([[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] 2.2).
- Cada fila lleva la etiqueta `Datos actualizados al {fecha} · Fuente: {fuente}`. Sin fecha de corte confirmada, la fila no se publica (regla del copy).
- El título de cada conjunto en datos.gob.do debe incluir "LMD" y alinear el período con la cobertura real (P0-5 de [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]); mientras tanto, la página usa el nombre ya publicado.

**H2 Cómo usar estos datos**
1. Elija el conjunto y descargue el formato que prefiera.
2. Cite la fuente: "Liga Municipal Dominicana (LMD), {nombre del conjunto}, datos.gob.do, consultado el {fecha}".
3. La licencia ODbL permite usar, compartir y adaptar los datos citando la fuente `[por confirmar]` Jurídica valida este resumen de la licencia antes de publicarlo.

**H2 Visor de indicadores (Power BI)**
- Texto introductorio: "Este tablero muestra {qué muestra} con corte al {fecha}. Puede explorarlo aquí o ver la misma información en la tabla de abajo." `[por confirmar]` contenido real del tablero (no se pudo ver desde el HTML: es un iframe de Power BI sin texto).
- Iframe con `title="Tablero de Power BI: {tema}, datos con corte al {fecha}"`, ancho adaptable y sin altura fija que provoque desplazamiento doble.
- Enlace alternativo: "Abrir el tablero en una pestaña nueva".
- **Alternativa textual (obligatoria):**
  - **Descripción:** 2 a 4 frases con lo que muestra el tablero y sus hallazgos principales, con fecha de corte `[por aportar]` (TIC o Planificación).
  - **Tabla equivalente** con los valores que el tablero muestra (por ejemplo indicador, valor, unidad, período, fuente) `[por aportar]`.
  - **Descarga** de la tabla en CSV, con tamaño y fecha.
- Aviso de terceros: el tablero se carga desde Microsoft Power BI. La [[Politica de Privacidad]] y la [[Politica de Cookies y Banner]] deben mencionarlo `[por confirmar]` (TIC verifica si el iframe instala cookies).

**H2 Cómo publicamos los datos** (enlace a `/como-publicamos-los-datos/`)

**H2 ¿Encontró un error?** "Avísenos qué dato es y cuál debería ser: {canal [por confirmar]}."

**Fecha y fuente:** `Última actualización: {fecha} · Fuente: Oficina de Acceso a la Información y Dirección de Tecnología [por confirmar]`.

### Variantes A/B

| Elemento | A | B |
|---|---|---|
| H1 | "Datos abiertos de la LMD" | "Datos de la LMD que usted puede descargar y reutilizar" |
| Botón de acceso | "Ver todos los conjuntos de datos" | "Descargar datos en CSV, XLSX u ODS" |

### Nueva página de apoyo: Cómo publicamos los datos (`/como-publicamos-los-datos/`)

Resumen: "Toda cifra de este portal lleva su fuente y su fecha. Esta página explica cómo lo hacemos y cómo se corrigen los errores."
Secciones: (1) Qué significa "fuente" y "fecha de corte"; (2) Qué hacemos si falta un dato (textos de [[Copy - UVP Voz y Pilares]] §4.5); (3) Cómo corregimos un error y en cuánto tiempo `[por definir con el CIGETIC]`; (4) Registro de correcciones: fecha, qué se corrigió y por qué (solo cuando haya la primera corrección; sin registro vacío); (5) Contacto. Sin "100 %" ni "A+".

---

## 2. Noticias

- **URL:** `/noticias/` (se mantiene) · Entradas: 301 URL de 2022-08 a 2026-11; sus URL no cambian `[Seguro]`.
- **H1 del archivo:** Noticias (hoy el H1 es el titular de la primera noticia, `[Probable]`).
- **Estado actual:** muestra posts recientes, sin fecha, lugar ni fuente por noticia; un enlace `#` `[Seguro]`.
- **A2 4.02.d:** título, fecha, lugar, imágenes o videos y fuente o autor en cada noticia; actualización al menos mensual.

### 2.1 Categorías limpias

| Categoría | Acción | Descripción para el público (1 frase) |
|---|---|---|
| Institucional | Mantener | Actividades, decisiones y comunicados de la LMD. |
| Servicios | Mantener | Novedades sobre servicios y trámites de la LMD. |
| Región | Mantener, con subcategorías por región (existe Ozama; las demás `[por confirmar]`) | Noticias de los municipios, agrupadas por región. |
| Micronoticias (slug actual `micronewslmd`) | Revisar: renombrar el slug o fusionar con Institucional | `[por confirmar]` si se sigue usando |
| Noticias | Fusionar con "Institucional" si no tiene criterio propio | |
| `blog-v1`, `blog-v2`, `blog-grid`, `our-blog`, `tech`, `lifestyle`, `gadgets`, `fashion`, `footer-menu`, `uncategorized` | **Retirar** (restos de plantilla) | Reasignar primero las entradas que las usen |

Los archivos de categoría siguen la regla: una categoría sin noticias no se muestra (A2 4.01.h).

### 2.2 Plantilla de noticia

```
Inicio › Noticias › {titular corto}
[Imprimir] [PDF] [Correo]   Texto [A][A+][A++]   [Alto contraste]
H1  {Titular: verbo + qué + dónde, hasta 12 palabras, sin mayúsculas continuas}
{Fecha en <time>}  ·  {Lugar: municipio y provincia}  ·  Fuente o autoría: {nombre o cargo}
[Foto 16:9, width y height, alt]
Pie de foto: {descripción}. {Lugar}, {fecha}. Foto: {autoría o fuente}
Entradilla (1-2 frases: qué pasó, quién, dónde y cuándo)
Cuerpo (párrafos cortos; subtítulos H2 si pasa de 400 palabras)
H2  Documentos                      (solo si hay: Descargar {nombre} (PDF, 1,2 MB, publicado el {fecha}))
Contacto de prensa: {nombre, teléfono, correo [por confirmar]}
H2  Otras noticias                  (3 titulares con fecha y lugar)
```

| Campo | Regla | Obligatorio |
|---|---|---|
| Título | Informativo, en minúsculas normales, sin signos de exclamación ni adjetivos de valor | Sí |
| Fecha | Fecha absoluta de publicación; si el hecho ocurrió antes, se dice en el cuerpo | Sí |
| Lugar | Municipio y provincia donde ocurrió el hecho (campo propio, no escrito en el cuerpo) | Sí (A2 4.02.d.i) |
| Autoría o fuente | Persona o unidad que firma; si viene de otra institución, su nombre y enlace directo | Sí (A2 4.02.d.i; 4.01.d-e) |
| Imagen o video | Foto propia con pie y `alt`; video con subtítulos (B2) | Sí (A2 4.02.d.i) |
| Cifras | Con unidad, período y fuente | Cuando haya cifras |
| Citas | Con nombre y cargo de quien habla | Cuando haya citas |

**Reglas de estilo:** primera frase = lo más importante; sin "recientemente" ni "este año"; siglas desglosadas; los cargos de autoridades con nombre completo la primera vez; fotos de personas con consentimiento; sin contenido ficticio ni de relleno.

**Entradas antiguas:** se actualiza primero lo de los últimos 12 meses. Para las 301 entradas, un barrido de Comunicaciones completa lugar y fuente solo si los conoce; si no, no se inventan y se prioriza el contenido que sigue vigente `[Probable]`.

### 2.3 Estados y microcopy

| Situación | Texto |
|---|---|
| Archivo con noticias | H1 "Noticias" y filtro por categorías (enlaces, no controles que cambien de contexto) |
| Mes sin noticias | "No hay noticias publicadas este mes. Consulte el archivo de noticias." |
| Sin ninguna noticia | La sección y el ítem del menú no se muestran |
| Categoría sin noticias | No se lista |
| Búsqueda sin resultados | Texto de [[Copy - UVP Voz y Pilares]] §2.3 |

### 2.4 Variantes A/B

| Elemento | A | B |
|---|---|---|
| Enlace a la lista completa | "Ver todas las noticias" | "Ir al archivo de noticias" |
| Meta de la noticia | "12 de noviembre de 2026 · Santiago · Fuente: Dirección de Comunicaciones" (ejemplo de formato) | "Santiago, 12 de noviembre de 2026 · Por: Dirección de Comunicaciones" (ejemplo de formato) |

*Los ejemplos de formato no son noticias reales y no se publican.*

### 2.5 Cadencia

A2 4.02.d.ii exige actualizar la sección como mínimo una vez al mes. Se propone un calendario editorial mensual con responsable y aprobador `[por confirmar]` (Comunicaciones). Meta del pilar: 100 % de noticias nuevas con sus 5 campos ([[Copy - UVP Voz y Pilares]] §3.1).

---

## 3. Reportes de la Carta Compromiso al Ciudadano

- **URL:** `/sobre-nosotros/carta-compromiso-al-ciudadano/reportes/` (301 desde `/carta-compromiso-al-ciudadano/reportes/`)
- **H1:** Reportes de seguimiento de la Carta Compromiso al Ciudadano
- **Estado actual:** una lista con 39 enlaces a PDF, sin descripción, tamaño ni fecha de publicación (A2 2.01.b.xiii) `[Seguro]`. Al leer el HTML guardado se ven 13 informes distintos y cada uno aparece con 3 enlaces `[Probable]`: los 39 enlaces del inventario corresponden a 13 documentos. Se confirma al migrar.

**Resumen:** "Cada trimestre la LMD mide si cumple los compromisos de su Carta Compromiso. Aquí están los informes de seguimiento, del más reciente al más antiguo."

### 3.1 Catálogo propuesto (13 informes)

Orden: del más reciente al más antiguo. "Mes de carga" sale de la carpeta del archivo (`/uploads/aaaa/mm/`) y sirve solo como aproximación de la fecha de publicación `[Probable]`; la fecha real la confirma Planificación. Tamaño: se mide al migrar `[por confirmar]`. Formato de todos: PDF `[Seguro]` por la extensión; si son escaneos o texto seleccionable `[por confirmar]`.

| # | Título propuesto | Período | Mes de carga | Tamaño | Observación en el enlace actual |
|---|---|---|---|---|---|
| 1 | Informe de seguimiento de la Carta Compromiso al Ciudadano, tercer trimestre de 2026 | julio-septiembre 2026 | 2026-11 | `[medir]` | **Enlace roto:** la URL repite el dominio (`…/whttps://lmd.gob.do/…`). Se corrige |
| 2 | Informe de seguimiento, segundo trimestre de 2026 | abril-junio 2026 | 2026-09 | `[medir]` | La etiqueta de descarga dice "2025": se corrige |
| 3 | Informe de seguimiento, primer trimestre de 2026 | enero-marzo 2026 | 2026-09 | `[medir]` | |
| 4 | Informe de seguimiento, cuarto trimestre de 2025 | octubre-diciembre 2025 | 2026-09 | `[medir]` | |
| 5 | Informe de seguimiento, tercer trimestre de 2025 | julio-septiembre 2025 | 2026-09 | `[medir]` | El nombre del archivo escribe "Septimbre": se corrige el archivo al volver a subirlo |
| 6 | Informe de seguimiento, segundo trimestre de 2025 | abril-junio 2025 | 2025-08 | `[medir]` | La etiqueta dice "enero-marzo 2025": se corrige |
| 7 | Informe de seguimiento, primer trimestre de 2025 | enero-marzo 2025 | 2025-05 | `[medir]` | |
| 8 | Informe de seguimiento, cuarto trimestre de 2024 | octubre-diciembre 2024 | 2025-04 | `[medir]` | La etiqueta dice "enero-marzo 2024": se corrige |
| 9 | Informe de seguimiento, tercer trimestre de 2024 | julio-septiembre 2024 | 2024-11 | `[medir]` | La etiqueta no indica período |
| 10 | Informe de seguimiento, segundo trimestre de 2024 | abril-junio 2024 | 2024-07 | `[medir]` | |
| 11 | Informe de seguimiento, primer trimestre de 2024 | enero-marzo 2024 | 2024-06 | `[medir]` | |
| 12 | Informe de seguimiento, cuarto trimestre de 2023 | octubre-diciembre 2023 | 2024-01 | `[medir]` | |
| 13 | Informe de seguimiento, tercer trimestre de 2023 | julio-septiembre 2023 | 2024-01 | `[medir]` | El nombre del archivo no indica trimestre |

`[Seguro]` los períodos se leen de las etiquetas de descarga del HTML; `[Probable]` la correspondencia trimestre-archivo en las filas donde la etiqueta y el archivo no coinciden. Antes de publicar, Planificación abre cada PDF y confirma el período real.

### 3.2 Estructura de la página

- **Tabla con `caption`** "Informes de seguimiento de la Carta Compromiso al Ciudadano" y columnas: Informe (enlace con el título propuesto), Período, Fecha de publicación, Tamaño y formato, Descripción.
- **Descripción de cada fila (1 frase, igual para todas salvo que el informe aporte un dato):** "Informe trimestral con el nivel de cumplimiento de los compromisos de servicio de la LMD." Resultado principal del trimestre `[por aportar]` (Planificación), con fuente y fecha.
- **Texto del enlace:** `Descargar informe del tercer trimestre de 2026 (PDF, 1,2 MB, publicado el 12 de noviembre de 2026)`. Los números del ejemplo ilustran el formato.
- **Archivos con nombre estándar** al volver a subirlos: `informe-seguimiento-carta-compromiso-2026-t3.pdf`.
- Filtro por año (enlaces, no desplegable que cambie de contexto): 2026, 2025, 2024, 2023.
- **Fecha y fuente:** `Última actualización: {fecha} · Fuente: Dirección de Planificación y Desarrollo [por confirmar]`.

---

## 4. Contacto (Contactos)

- **URL:** `/contacto/` (se mantiene) · **Etiqueta del menú:** "Contactos" (literal de A2 4.02.e), confirmar P-UX7.
- **H1:** Contactos
- **Estado actual:** ~35 palabras, solo teléfono y correo, y un iframe de Google Maps; sin apartado postal ni horario `[Seguro]`. El HTML renderizado no pudo descargarse porque Cloudflare devolvió el desafío "Just a moment…"; se usó la API `[Seguro]`.
- **A2 4.02.e exige:** contacto de la oficina principal y de otras oficinas si hay sucursales; dirección física, apartado postal, mapa con la ubicación exacta de la sede, teléfono, correo y otra información relevante.

**Resumen:** "Escríbanos, llámenos o visítenos. Aquí están nuestra dirección, el horario de atención y cómo llegar."

### 4.1 Datos oficiales (de [[Datos Institucionales Oficiales]], 2026-11-19)

| Dato | Contenido | Estado |
|---|---|---|
| Nombre | Liga Municipal Dominicana (LMD) | `[Seguro]` |
| Dirección física | Avenida Enrique Jiménez Moya, esquina avenida Dr. Bernardo Correa y Cidrón, Santo Domingo, D. N. 10117 | `[Seguro]` |
| Apartado postal | `[por confirmar]` si existe; si no existe, se omite la línea y se registra la decisión (A2 4.02.e pide mostrarlo) | Falta |
| Teléfono | +1 (809) 533-3686 (como enlace `tel:+18095333686`) | `[Seguro]` |
| Fax | `[por confirmar]` si existe | Falta |
| Correo | info@lmd.gob.do (como enlace `mailto:`) | `[Seguro]` |
| Horario de atención | Lunes a viernes, de 08:00 a. m. a 04:00 p. m. | `[Seguro]` en el vault; las fichas de servicio dicen 8:30 a. m.: la LMD confirma cuál vale |
| Línea de atención ciudadana | No indicada; no se afirma que exista | `[por confirmar]` |
| Otras oficinas o sucursales | `[por confirmar]` | Falta |
| Contacto de prensa | `[por confirmar]` nombre, teléfono y correo | Falta |
| Quejas y sugerencias | `[por confirmar]` canal y plazo | Falta |

### 4.2 Estructura de la página

1. **H2 Cómo comunicarse:** lista con teléfono, correo y, si existen, fax y línea ciudadana. Cada enlace dice qué hace: "Llamar al +1 (809) 533-3686", "Escribir a info@lmd.gob.do".
2. **H2 Dónde estamos:** dirección completa en texto; apartado postal; referencias de llegada `[por aportar]`.
3. **H2 Mapa:** el mapa de Google se incrusta con `title="Mapa con la ubicación de la sede de la Liga Municipal Dominicana"`; debajo, **alternativa accesible**: dirección en texto, enlace "Cómo llegar en Google Maps (se abre en una pestaña nueva)" y, si la LMD lo autoriza, "Cómo llegar en transporte público" `[por aportar]`. El mapa no debe ser la única forma de saber la dirección.
4. **H2 Horario de atención:** lunes a viernes, de 8:00 a. m. a 4:00 p. m., y aclaración: "El horario de cada servicio puede ser distinto. Consúltelo en la ficha del servicio."
5. **H2 Prensa:** contacto para medios `[por confirmar]`.
6. **H2 Redes sociales oficiales:** Facebook, Instagram, X, YouTube y Threads, con nombre accesible ("LMD en Instagram, se abre en una pestaña nueva"). URL de [[Datos Institucionales Oficiales]]. El pie limita las redes a 4 en móvil; esta página no tiene ese límite.
7. **H2 Otras oficinas:** solo si existen.
8. **Canal de correcciones:** "¿Algún dato de esta página no está al día? Avísenos."

**Fecha y fuente:** `Última actualización: {fecha} · Fuente: Dirección de Comunicaciones [por confirmar]`.

### 4.3 Nota técnica para TIC

Verificar que `/contacto/` no esté detrás del desafío de Cloudflare para lectores de pantalla, auditores automáticos y verificadores de OGTIC. Si la protección es necesaria, usar una regla que no bloquee solicitudes legítimas `[por confirmar]` con TIC.

### 4.4 Variantes A/B

| Elemento | A | B |
|---|---|---|
| Enlace de correo | "Escribir a info@lmd.gob.do" | "Enviar un mensaje a la LMD" (con el correo visible al lado) |
| Enlace al mapa | "Cómo llegar (se abre en una pestaña nueva)" | "Ver la ubicación en el mapa (se abre en una pestaña nueva)" |

### 4.5 Directorio de extensiones (`/extensiones/`)

Estado `[Probable]`: tabla buscable con extensiones internas, sin actualizar desde 2024-12, con posible exposición de datos de personas. Propuesta: retirar del acceso público (301 a Contactos) y publicar, si la LMD lo quiere, un directorio por unidad (nombre de la unidad y teléfono principal), sin nombres de empleados. Decisión de la LMD y Jurídica (Ley 172-13).

---

## 5. Preguntas frecuentes

- **URL:** `/preguntas-frecuentes/` (se mantiene) · **Ubicación:** pie, bloque Infórmate (A2 4.02.h).
- **H1:** Preguntas frecuentes
- **Estado actual `[Seguro]`:** la página responde 200 pero no contiene preguntas de la ciudadanía: es una explicación institucional con 10 preguntas sobre la LMD (qué es, funciones, Asamblea General de Municipios, Comité Ejecutivo y su integración, PEI 2017-2021 y sus líneas, leyes vinculantes, Unidad Municipal de Programas Especiales, ICAM). No aparece en la API ni en el sitemap `[Probable]`.
- **Qué hacer con ese contenido:** se reparte y se reescribe.

| Contenido actual | Nuevo destino |
|---|---|
| Qué es la LMD; funciones (Ley 176-07, arts. 105-106) | ¿Quiénes somos? ([[Propuesta de Contenido - Sobre Nosotros]], §2) |
| Asamblea General de Municipios y Comité Ejecutivo (integración incluida) | ¿Quiénes somos?, subsección "Órganos de dirección" `[por confirmar]` datos vigentes (la composición actual incluye menciones al Ministro de Interior y Policía y a partidos políticos: Jurídica valida su vigencia) |
| PEI-LMD 2017-2021 y líneas estratégicas | Historia, como hito pasado. `[por confirmar]` si hay un PEI vigente |
| Leyes vinculantes | Marco legal |
| Unidad Municipal de Programas Especiales e ICAM | Servicios (fichas) y Subsecretarías |

### 5.1 Esqueleto de la página nueva

**Resumen:** "Respuestas rápidas sobre la LMD, sus servicios y este portal. Si no encuentra lo que busca, escríbanos."

Formato: un H2 por tema y una pregunta por H3 (o `<details>` con botón con texto de la pregunta). Cada respuesta de hasta 80 palabras, con un enlace descriptivo a la página completa. Fecha y fuente por tema.

Preguntas reales sugeridas, a validar con consultas recibidas por la OAI, el correo y las redes (la LMD aporta el histórico `[por aportar]`):

**H2 Sobre la LMD**
1. ¿Qué es la Liga Municipal Dominicana y qué hace?
2. ¿Qué diferencia hay entre la LMD y un ayuntamiento? ¿Y una junta de distrito municipal? `[por confirmar]` con Jurídica
3. ¿Quién dirige la LMD y cómo se elige?
4. ¿Dónde está y a qué hora atiende?

**H2 Servicios**
5. ¿Qué servicios ofrece la LMD y a quién?
6. ¿Cómo solicito placas oficiales para vehículos de un ayuntamiento? ¿Cuánto cuesta?
7. ¿Qué es el SIGEF Municipal y quién puede usarlo?
8. ¿Qué es el SISMAP Municipal y cómo consulto los resultados de mi municipio?
9. ¿Cómo me inscribo en una capacitación del ICAM? ¿Tiene costo?

**H2 Ayuntamientos y juntas de distrito**
10. ¿Cómo encuentro el contacto de mi ayuntamiento o junta de distrito?
11. ¿De dónde salen los datos del directorio y de qué fecha son?
12. ¿Cómo aviso de un dato incorrecto en la ficha de mi municipio?

**H2 Información pública y datos**
13. ¿Cómo solicito información pública a la LMD? (Ley 200-04, procedimiento y contacto de la OAI `[por confirmar]`)
14. ¿Dónde encuentro el Portal de Transparencia?
15. ¿Dónde están los datos abiertos y con qué licencia se pueden usar?

**H2 Quejas y sugerencias**
16. ¿Cómo presento una queja o sugerencia sobre un servicio de la LMD? `[por confirmar]` canal y plazo

**H2 Este portal**
17. ¿Qué datos personales recoge este portal y cómo los protege? (enlace a la política de privacidad)
18. ¿Cómo ejerzo mis derechos de acceso, rectificación y supresión? (Ley 172-13, `[por confirmar]` canal)
19. ¿Cómo cambio el tamaño del texto o el contraste?
20. ¿Cómo reporto un problema de accesibilidad?

Las respuestas de 13, 16 y 18 dependen de procedimientos que la LMD debe confirmar. No se redactan por suposición.

### 5.2 Variantes A/B

| Elemento | A | B |
|---|---|---|
| H1 | "Preguntas frecuentes" | "Preguntas frecuentes: resolvemos sus dudas" (menos formal, evaluar con usuarios) |
| Cierre | "¿No encontró su respuesta? Escríbanos." | "Si su pregunta no está aquí, envíela y la respondemos." |

---

## 6. Mapa del sitio (crear)

- **URL:** `/mapa-del-sitio/` · enlazado desde el pie (Infórmate) · `/mapa-del-sitio/` hoy responde 404 `[Seguro]`.
- **H1:** Mapa del sitio
- **Resumen:** "Esta página muestra todas las secciones del portal para que encuentre lo que busca."
- **Contenido:** lista anidada generada automáticamente desde el menú y las páginas publicadas (no escrita a mano, para no quedar desactualizada). Debe incluir: Inicio; Sobre nosotros y sus subpáginas; Servicios y sus fichas; Datos abiertos; Transparencia (enlace externo, pestaña nueva anunciada); Noticias y sus categorías; Contactos; y las páginas del pie (Términos de uso, Política de privacidad, Política de cookies, Preguntas frecuentes, Declaración de accesibilidad). Las páginas técnicas y la búsqueda no se listan.
- **Fecha:** `Generado el {fecha}`; fuente: menú del portal.
- **Requisito de la spec:** responde 200 con el menú principal, el árbol de páginas, las categorías de noticias y los enlaces del pie ([[Spec - seo-busqueda-y-mapa-del-sitio]], CA-14). La crea el dueño en producción (Nivel 3).
- **Variantes A/B de enlace en el pie:** A "Mapa del sitio"; B "Ver todas las secciones del portal".

---

## 7. Página 404 y mensajes técnicos

Se reutilizan los textos aprobados en [[Copy - UVP Voz y Pilares]] §4.3 y §4.4. Mantienen cabecera, pie e identidad (A2 2.01.b.xii) y enlace a la portada (A2 6.01.i.ii).

**404 (HTTP 404, plantilla, no es una página de WordPress)**
- H1: No encontramos esta página
- Cuerpo: "Es posible que la dirección tenga un error o que la página haya cambiado de lugar. Estas opciones pueden ayudarle:"
- Acciones: buscar en el portal · ir al inicio · encontrar mi municipio · ver el mapa del sitio (todos como enlaces o botones con texto).
- Pie del mensaje: "Si llegó aquí desde un enlace del portal, avísenos para corregirlo: {canal [por confirmar]}."
- Variante A/B del cuerpo: B = "No existe una página en esa dirección. Puede que se haya movido. Pruebe con la búsqueda o con estas opciones."
- Tras la migración, las URL antiguas que tengan 301 no deben caer en esta página ([[Propuesta de Contenido - Arquitectura y Plantilla de Pagina Interna]], §2.5).

**Sesión cerrada por inactividad** (`/sesion-cerrada-por-inactividad/`, con `noindex`)
- H1: Su sesión se cerró por inactividad
- Cuerpo: "Cerramos su sesión para proteger su información. Vuelva a iniciar sesión para continuar." (Verificar con TIC si el portal tiene sesiones de usuarios; si no las tiene, la página se retira `[por confirmar]`.)

**Mantenimiento del sitio completo** (HTTP 503 con `Retry-After`): titular "Estamos mejorando el portal" y textos de [[Copy - UVP Voz y Pilares]] §4.3. Nunca para una sección (A2 4.01.h).

---

## 8. Control de calidad de este documento

- Sin cifras sin fuente. Los 13 informes y los 3 conjuntos de datos se contaron desde el HTML y el vault; todo lo demás es `[por confirmar]`.
- Frases de hasta 25 palabras, trato de "usted", sin superlativos propios.
- Filtro automático de brand safety no ejecutado en esta entrega `[por ejecutar]`.
- Preguntas para la LMD y orden de ejecución: [[Propuesta de Contenido - Plan de Migracion y Prioridades]].
