---
tags: [portal-institucional-lmd, normativa, brechas]
fecha: 2026-11-19
etapa: RESPIRA - Revelación (ampliación normativa)
autor: architect
fuente_norma: "[[NORTIC-A3-2018-1.pdf]] (NORTIC A3-2:2018, Guía de Uso del Portal de Datos Abiertos, v0.1.0, mayo 2018)"
---
# Brechas - A3 2018

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Perfil: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]

> **Alcance de versión.** Este análisis usa la **NORTIC A3-2:2018** (la guía de uso de datos.gob.do). La NORTIC A3:2014, que es la que tiene certificada la LMD, no está en el vault. No está confirmado contra qué versión evaluará OGTIC en la recertificación de 01/04/2027.

## 1. Diagnóstico

- `[Seguro]` El documento del vault **no es una norma sustituta de la A3:2014**. Es la **A3-2:2018**, una guía operativa de OPTIC/DIGEIG para publicar en datos.gob.do (CKAN). En todos los pasos remite a la A3:2014 para lo sustantivo: levantamiento (cap. II), identificación (cap. III), estructuración (cap. IV), formatos (4.01), taxonomía y Anexo A (4.03), licencias (4.05) y frecuencia de actualización (5.02). Fuente: texto de la norma, líneas 101-110, 818-837, 979-990, 1297-1301 y 1483-1484.
- `[Seguro]` Casi todos los numerales de la guía se cumplen **fuera del tema WordPress**: en la cuenta y la organización de datos.gob.do y en el subportal `/transparencia` (otro sistema). El repo solo toca dos cosas: el enlace del portal a datos.gob.do y la continuidad de las URL de los recursos.
- `[Seguro]` La LMD ya tiene presencia operativa. Organización en datos.gob.do con 3 conjuntos (Nómina de Empleados, Estadísticas OAI y Estadísticas ICAM, período 2018-2026), en XLSX, ODS y CSV, con licencia ODbL. Los publica la cuenta `lmd2`. **Esto corrige el Perfil-Cliente**, que estimaba datos abiertos solo para 2018-2021 `[Probable]`: los títulos actuales llegan a 2026.
- `[Probable]` La interfaz de datos.gob.do ha cambiado desde 2018 (existe `backoffice.datos.gob.do`). Los pasos de UI de la guía pueden no coincidir con la interfaz actual, pero los **campos de metadatos** (título, descripción, etiquetas, licencia, fuente, versión, autor, mantenedor y periodicidad) siguen siendo el criterio que se puede auditar.
- Las secciones 1 y 2 (roles e interfaz de datos.gob.do) son informativas y no generan obligaciones para la LMD. Se excluyen del conteo.

## 2. Matriz de requisitos normativos (A3-2:2018)

Leyenda de evidencia. **R** = repo `liga-municipal-dominicana/` (rama Development). **P** = producción observable mediante búsqueda pública, sin acceso autenticado. Las fuentes de P están en la sección 6.

| ID | Numeral | Requisito verificable (obligatorio) | Evidencia | Estado |
|---|---|---|---|---|
| R01 | 3.01.3(a) | El nombre de usuario es la sigla del organismo en minúscula (`lmd`) | P: el flujo de actividad muestra la cuenta `lmd2` `[Probable]` | Parcial |
| R02 | 3.01.3(c) | Correo de la cuenta `datosabiertos@<dominio>.gob.do` | No es observable públicamente | No verificable |
| R03 | 3.02.2.1 | La cuenta tiene biografía y reseña de la función principal en "Acerca de" | Requiere ver el perfil de la cuenta | No verificable |
| R04 | 3.02.2.2(a-b) | Avatar Gravatar con el mismo correo; isotipo centrado sobre fondo blanco | No observado | No verificable |
| R05 | 3.03 | Organización creada por DIGEIG y vinculada a la cuenta | P: `datos.gob.do/organization/liga-municipal-dominicana` existe | Cumple |
| R06 | 3.03(a) | El portal institucional tiene un enlace a un isotipo con las especificaciones de 3.02.2.2.b | R: no hay ningún activo ni referencia "isotipo" en el tema (búsqueda sin resultados). P: no observado en `/transparencia` | No verificable |
| R07 | 3.03(a) | La descripción de la organización incluye breve descripción, función principal, misión, visión y valores | No se obtuvo el texto de "Acerca de" de la organización | No verificable |
| R08 | 4.01(a) | Los recursos cumplen los caps. II-IV de la A3:2014 | La A3:2014 no está en el vault | No verificable |
| R09 | 4.01(c) | Los documentos están en una sección "Datos Abiertos" del subportal de transparencia | P: `lmd.gob.do/transparencia/index.php/datos-abiertos` existe y enlaza a la organización | Cumple |
| R10 | 4.02.5(a) | El título del conjunto es un nombre clave **seguido de las siglas del organismo** | P: "Nómina de Empleados, 2018-2026" no lleva "LMD"; lo mismo ocurre con los otros dos conjuntos `[Probable]` | No cumple |
| R11 | 4.02.5(a) | La descripción del conjunto indica los datos, el nombre y la sigla del organismo y el período | P: la descripción menciona la LMD y el período 2018-2026 `[Probable]` | Cumple |
| R12 | 4.02.5(a) | Tres etiquetas (Categoría, Subcategoría y Palabra clave) según el Anexo A de la A3:2014 | No se observaron las etiquetas y el Anexo A no está en el vault | No verificable |
| R13 | 4.02.5(a) | Licencia ODbL | P: el recurso de Nómina indica ODbL `[Seguro]`; los otros dos `[Probable]` | Cumple |
| R14 | 4.02.5(a) / 4.03.1(c) | Visibilidad pública después de la verificación | P: los conjuntos son públicos | Cumple |
| R15 | 4.02.5(a) | El campo "Fuente" apunta a la sección de datos abiertos de transparencia | No observado | No verificable |
| R16 | 4.02.5(a) | La versión empieza en 1.0 y sube con cambios significativos, **incluido un cambio de nombre** | P: el título pasó de 2018-2023 a 2018-2025 y luego a 2018-2026 (renombrados). No se vio si la versión subió | No verificable |
| R17 | 4.02.5(a) | Autor (área que provee los datos) y su correo | No observado | No verificable |
| R18 | 4.02.5(a) | Mantenedor (área responsable) y su correo | No observado en los resultados públicos | No verificable |
| R19 | 4.02.5(a) | Campo personalizado `Periodicidad` con su valor | No observado en los resultados públicos | No verificable |
| R20 | 4.02.5(b) | La URL del recurso descarga el archivo directamente | P: los recursos apuntan a archivos en `lmd.gob.do/transparencia` (phocadownload) `[Probable]` | Cumple |
| R21 | 4.02.5(b) | El nombre del recurso lleva el nombre del dato y la sigla | P: "Histórico Nómina de empleados fijos, LMD, 2018-2025" | Cumple |
| R22 | 4.02.5(b) | La descripción del recurso explica su estructura interna | P: "organizado por Nombre, Departamento, Función, Estatus, Sueldo bruto, Mes y Año" | Cumple |
| R23 | 4.02.5(b) | Los términos técnicos y acrónimos se explican en la descripción | No se revisaron los 3 conjuntos | No verificable |
| R24 | 4.02.5(b) | El formato corresponde a la sección 4.01 de la A3:2014 | P: CSV, ODS y XLSX (abiertos o reutilizables) | Cumple |
| R25 | 4.02(c) | Sin errores ni faltas ortográficas en los metadatos | No hay revisión completa | No verificable |
| R26 | 4.03.1(a-b) | Se publica después de la verificación de OPTIC y la aprobación de DIGEIG | Es un proceso interno sin evidencia pública | No verificable |
| R27 | 4.03.2(a-b) | Al publicarse está actualizado a esa fecha y luego se actualiza según su periodicidad | P: hay actualizaciones periódicas en el flujo de actividad, **pero** el recurso indica "Última actualización: agosto 31, 2018" y el ODS dice "actualizada hasta marzo 2025" mientras el título dice 2026 `[Probable]` | Parcial |
| R28 | 4.03.2(c-d) | Periodicidad por conjunto según la sección 5.02 de la A3:2014 | Depende de R19 y de la A3:2014 | No verificable |
| R29 | 4.03.3(a) | Verificación planificada de enlaces rotos o incompletos | No hay evidencia de un proceso. R: el tema no tiene comprobación de enlaces | No verificable |
| R30 | 4.03.3(b) | Revisión de la estructura y ampliación de los conjuntos (maduración) | P: el catálogo sigue con los mismos 3 conjuntos desde 2018 y sin temas misionales (municipios, transferencias, capacitación territorial) `[Probable]` | Parcial |

### Totales normativos (30 requisitos)

| Estado | Cantidad |
|---|---|
| Cumple | 9 (R05, R09, R11, R13, R14, R20, R21, R22, R24) |
| Parcial | 3 (R01, R27, R30) |
| No cumple | 1 (R10) |
| No verificable | 17 |

## 3. Requisitos derivados para el portal WordPress

No son numerales literales de la A3-2:2018. Se derivan de 3.03(a), 4.01(c) y 4.03.3, y del objetivo del dueño: datos en línea e interoperabilidad.

| ID | Requisito derivado | Evidencia (repo) | Estado |
|---|---|---|---|
| D1 | El pilar "Datos Abiertos" enlaza a la **organización LMD** en datos.gob.do o a la sección "Datos Abiertos" de transparencia, no a la portada genérica | `inc/home.php:284`, `inc/customizer.php:816`, `template-parts/home/section-transparency.php:77`: el valor por defecto es `https://datos.gob.do` | Parcial |
| D2 | El texto del pilar describe los conjuntos y formatos reales | Texto mostrado: `inc/home.php:282` ("datasets cívicos y territoriales"; no hay ninguno territorial). Texto de respaldo: `section-transparency.php:75` (anuncia JSON/XML y "transferencias y proyectos", que no existen) | No cumple |
| D3 | Las afirmaciones de cumplimiento tienen fuente verificable | `section-transparency.php:20` ("CUMPLIMIENTO 100%") y `:38-39` ("Máxima Calificación A+") fijos en el código; `inc/home.php:176` (98.4% por defecto) | No cumple |
| D4 | Las URL de los recursos enlazados desde datos.gob.do (`/transparencia/...phocadownload`) siguen funcionando si se migra o integra `/transparencia` | No hay un plan de redirecciones. Si se rompen, se incumple 4.02.5(b) y 4.03.3(a) | No verificable (riesgo) |
| D5 | Hay un conjunto de datos propio derivado de la interoperabilidad existente (directorio municipal METM), con contrato documentado | `inc/directory-api.php:862-936`: REST `lmd/v1/directorio/*` sin OpenAPI ni exportación CSV/JSON publicada en datos.gob.do | No cumple |

## 4. Brechas priorizadas (hito 01/04/2027, quedan unos 4,5 meses)

Esfuerzo: B (bajo, menos de 1 día), M (1-5 días), A (más de 5 días). Impacto: sobre la recertificación y la integridad.

| # | Brecha | IDs | Esfuerzo | Impacto | Responsable sugerido | Fecha objetivo |
|---|---|---|---|---|---|---|
| 1 | Conseguir el texto oficial de la **A3:2014** (o de la versión vigente) y confirmar con OGTIC qué versión se auditará | R08, R12, R24, R28 | B | Crítico (sin esto, 17 requisitos quedan No verificable) | Dueño / account-lead | 2026-12 |
| 2 | Auditar los metadatos de los 3 conjuntos en el backoffice: Fuente, Versión, Autor, Mantenedor, Periodicidad y Etiquetas del Anexo A | R15-R19, R12, R23, R25 | B | Alto | Oficial OAI de la LMD + data-analyst | 2026-12 |
| 3 | Agregar " LMD" a los títulos de los 3 conjuntos y subir la versión por el cambio de nombre | R10, R16 | B | Alto (es incumplimiento observable) | Oficial OAI | 2026-12 |
| 4 | Sincronizar la fecha de "última actualización" de los recursos y la cobertura declarada (marzo 2025 frente a 2026) | R27 | B | Alto | Oficial OAI | 2026-12 |
| 5 | Cambiar el enlace del pilar a la organización LMD y corregir el texto del pilar (formatos y temas reales) | D1, D2 | B | Medio | frontend-dev (Customizer o valores por defecto) | 2027-01 |
| 6 | Quitar o respaldar con fuente los sellos "CUMPLIMIENTO 100%", "A+" y "98.4%" | D3 | B | Alto (integridad institucional; enlaza con el riesgo 1 del Perfil-Cliente) | Dueño decide; frontend-dev ejecuta | 2027-01 |
| 7 | Plan de continuidad de las URL de `/transparencia` (inventario y redirecciones 301) antes de cualquier migración, más un control mensual de enlaces | D4, R29 | M | Alto | backend-dev | Antes de migrar; control desde 2027-01 |
| 8 | Ampliación del catálogo: publicar el Directorio de municipios y juntas (METM) como conjunto CSV/JSON con ODbL y periodicidad, con un contrato OpenAPI de `lmd/v1` | D5, R30 | A | Medio-alto (madurez 4.03.3 y objetivo "datos en línea") | architect (ADR) → backend-dev | ADR en 2027-01; publicación antes de 2027-03 |
| 9 | Cuenta: renombrar o usar `lmd`, correo `datosabiertos@lmd.gob.do`, biografía, avatar con isotipo y enlace al isotipo desde el portal | R01-R04, R06 | B | Bajo-medio | Oficial OAI + DIGEIG | 2027-02 |
| 10 | Revisar la descripción de la organización (función, misión, visión y valores) | R07 | B | Bajo | Oficial OAI / DIGEIG | 2027-02 |

`[Probable]` Las brechas 1 a 4 y la 6 no requieren desarrollo y se cierran en diciembre de 2026 si la LMD da acceso al backoffice. La única brecha de desarrollo con tamaño real es la 8, y necesita Spec y ADR propios (el flujo /feature).

## 5. No verificable y por qué

- **Contenido de la A3:2014**: es la norma base. Sin ella no se pueden auditar formatos (4.01), taxonomía y Anexo A (4.03), licencias (4.05) ni frecuencia (5.02).
- **Metadatos internos de los conjuntos** (Fuente, Versión, Autor, Mantenedor, Periodicidad y Etiquetas): solo se vieron fragmentos de búsqueda. No hubo navegación directa ni acceso al backoffice.
- **Configuración de la cuenta** (correo, biografía y avatar) y **proceso interno** (verificación OPTIC/DIGEIG, revisión de enlaces).
- **Subportal `/transparencia`**: es otro sistema y no está en este repo. Solo se observó la existencia de la sección "Datos Abiertos".
- No hubo ejecución en tiempo de ejecución ni validación HTTP de los enlaces de descarga. "Cumple" en R20 es `[Probable]`.

## 6. Fuentes observables (producción)

- https://datos.gob.do/organization/liga-municipal-dominicana
- https://datos.gob.do/organization/activity/liga-municipal-dominicana?offset=0
- https://backoffice.datos.gob.do/dataset/nomina-de-empleados-2018-2025/resource/3dcf6ba6-b711-4d04-a559-5f6d9bcc5307
- https://transparencia.digeig.gob.do/organization/liga-municipal-dominicana (espejo)
- https://lmd.gob.do/transparencia/index.php/datos-abiertos
