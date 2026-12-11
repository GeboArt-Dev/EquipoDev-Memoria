---
tags: [portal-institucional-lmd, analisis]
fecha: 2026-12-10
estado: Decidido — opción (d), 2026-12-10
rol: architect
---
# Análisis - Migrar /transparencia (Joomla) a WordPress como plugin + tema

Índice: [[Portal Institucional]] · Relacionado: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[ADR 009 - paginas-internas-faltantes]] · [[Inventario - transparencia PHP 74]] · [[Inventario - contenido Joomla transparencia]] · [[Brechas - A2 2023 y B2 2017]] · [[Brechas - A3 2018]] · [[Backlog-y-Presupuesto]]

**Estado:** Decidido por el dueño el 2026-12-10: opción (d), aplicar el ADR 010 ahora como contención y migrar transparencia a WordPress (plugin `lmd-transparencia` + tema) después de renovar la A3 (Q2 2027). No es un ADR: es el análisis de opciones que alimenta la decisión (e1/e2) que el ADR 010 §9 deja abierta. No se ha tocado ningún servidor ni código.

**Pregunta del dueño.** En lugar de aislar el Joomla de `/transparencia` en un pool PHP 7.4 (ADR 010), ¿conviene migrar `https://lmd.gob.do/transparencia` a WordPress como plugin, apoyado en el tema `liga-municipal-dominicana` en desarrollo?

**Respuesta corta.** `[Probable]` Sí conviene migrar a WordPress, pero **no en lugar del ADR 010, sino después de él**. Las dos opciones son secuenciales: el ADR 010 es la contención inmediata (horas, reversible en minutos) y la migración (e2) es un proyecto de varios sprints que no debe salir antes de la renovación A3. Recomendación: **opción (d), ADR 010 ahora + e2 como proyecto propio después de la renovación A3 (Q2 2027)**; al terminar e2 se retiran PHP 7.4 y el subdominio auxiliar.

**Pre-flight de memoria.** `[Seguro]` Consultados `Aprendizajes/Hipotesis-Validadas.md` (METM), las carpetas `Decisiones/` y `Aprendizaje/` del proyecto, el ADR 009, el ADR 010 y las brechas OGTIC. Ningún aprendizaje invalida la migración ni el patrón CPT + taxonomía. La [[Decision - Aprobacion Revelacion 2026-11-19]] dejó `/transparencia` fuera del alcance del plan actual ("queda fuera por ahora"); este análisis no cambia ese alcance, propone una épica nueva.

---

## 1. Por qué las opciones son secuenciales y no excluyentes

| Hecho | Fuente | Consecuencia |
|---|---|---|
| `[Seguro]` WordPress de producción corre en PHP 7.4.33 solo porque el Joomla 3.10.10 da fatales en PHP 8 (SEC-11, Alta). | ADR 010 §1.1 | Cualquier solución que tarde meses deja a WordPress meses en un runtime sin parches. |
| `[Seguro]` El tema nuevo exige **PHP 8.2 o superior** (`functions.php:13`, `version_compare( PHP_VERSION, '8.2.0', '<' )`; README del tema). | Código del tema | **Sin ADR 010 (o algo equivalente) el tema nuevo no puede desplegarse en producción.** El despliegue N3 de P1 está previsto entre el 2027-03-01 y el 03-05 (S8). El ADR 010 es prerrequisito del propio portal, haya o no migración. |
| `[Seguro]` El Joomla está congelado: "Prohibido modificar rutas o archivos del subportal Joomla (certificación NORTIC A3 vigente hasta `2027-04-01`)". | ADR 009 §1.2; ADR 010 R2 | La migración no se puede publicar antes de que acabe la renovación A3 sin poner en riesgo la única certificación activa. |
| `[Seguro]` Solicitud de renovación A3: objetivo el 2027-02-19, límite el 2027-03-01; vencimiento el 2027-04-01. Los sprints planificados llegan hasta el 2027-04-23 sin capacidad libre (47 pts de P2 ya quedan fuera). | [[Backlog-y-Presupuesto]] §2 | e2 no cabe en el plan actual: es una épica nueva desde mayo de 2027. |
| `[Seguro]` Los cambios mayores al portal y a la transparencia se consultan con el CIGETIC (A2 1.06.a.ii), y la estructura debe seguir la resolución vigente de DIGEIG, que hay que confirmar ("la norma cita la 002-2021 en actualización"). | [[Brechas - A2 2023 y B2 2017]] | e2 tiene una dependencia externa de calendario que el equipo no controla. |
| `[Seguro]` El ADR 010 no toca ni un archivo del Joomla y se revierte en 2-15 min por fase. | ADR 010 §5 | Aplicarlo no compromete ninguna opción futura: solo compra tiempo. |

**Matiz sobre "después de la renovación A3".** `[Especulando]` Tras la solicitud puede haber rondas de observación de la OGTIC (RC-8); "después" debe leerse como "cuando la OGTIC emita el certificado renovado", que puede ser posterior al 2027-04-01. Mientras tanto se pueden hacer descubrimiento, spec, ADR y desarrollo en local o staging; lo que no debe hacerse es cambiar lo que ve el evaluador.

**Matiz en sentido contrario (riesgo RC-7).** `[Probable]` La solicitud A2+B2 (≤ 2027-03-12) evalúa también los requisitos de transparencia 4.03 y 4.04 (19 secciones, enlace a transparencia.gob.do, versión móvil en 5 grupos más Contactos), hoy marcados "No verificable" porque viven en el Joomla. Si la OGTIC exige corregir esos puntos en A2, el Joomla congelado no permite hacerlo con facilidad y e2 pasaría a ser urgente. Esto refuerza hacer el **descubrimiento de e2 ya en Q1 2027**, en paralelo y sin publicar nada.

---

## 2. Plugin o tema: dónde vive cada cosa

`[Probable]` Datos y lógica en un plugin `lmd-transparencia`; presentación en el tema. Es la práctica recomendada de WordPress (el contenido no debe desaparecer al cambiar de tema), permite que otro equipo mantenga la transparencia sin tocar el tema y aísla el ciclo de versiones de una sección con requisitos normativos propios.

**Desviación consciente del patrón actual.** `[Seguro]` Hoy el tema registra sus CPT dentro de `inc/post-types.php` (`service`, `certificacion`, `lmd_organigrama`, `lmd_carta_reporte`, `lmd_norma` con `lmd_norma_tipo`). Para transparencia se propone romper ese patrón por volumen (≈ 6.955 documentos), por el ciclo de vida normativo y por la necesidad de que el contenido sobreviva al tema. `[Especulando]` Más adelante podría valorarse mover `lmd_norma` al mismo plugin, porque "Marco legal" es una de las 19 secciones; no se propone ahora.

| Plugin `lmd-transparencia` (datos y lógica) | Tema `liga-municipal-dominicana` (presentación) |
|---|---|
| CPT `lmd_documento`: archivo (ruta heredada o adjunto), fecha de publicación, periodo (año y mes), fuente, formato, tamaño, sección | Plantilla de portada de transparencia (la actual `plantilla-transparencia.php` evoluciona o se crea una nueva) |
| Taxonomía jerárquica `lmd_seccion_transparencia`: 19 secciones DIGEIG y subsecciones (hasta año/mes, p. ej. Nómina) | Plantillas de sección y de listado con filtros, paginación y vista móvil en 5 grupos (A2 4.04) |
| Importador idempotente desde la BD de Phoca Download y K2, con `--dry-run` e informe de huérfanos | "Última actualización" por sección mediante `template-parts/internal/page-meta.php` |
| Carga masiva para la OAI (varios archivos, periodo y sección en un paso) | Migas, barra de herramientas (imprimir, PDF, correo: U13) y anatomía A2/B2 ya existentes |
| Módulo de Compras: API de DGCP con caché (cron + transients o tabla propia), paginado | Bloque "Datos abiertos" (ya existe en `plantilla-transparencia.php` y `plantilla-datos-abiertos.php`) |
| Mapa de redirecciones 301 (Joomla → WordPress), con informe de aciertos | Estilos de tabla de documentos (reutilizar los de `plantilla-marco-legal.php`) |
| REST de solo lectura o exportación CSV/JSON para datos abiertos | — |
| Rol editorial `editor_transparencia` (capacidades limitadas al CPT) | — |
| Buscador y filtros (sección, año, mes, formato) incluidos en la búsqueda del sitio | — |

Detalles del tema que condicionan el diseño (verificados en código):
- `[Seguro]` `page-meta.php` **oculta la fecha en las páginas** (`$lmd_show_date = 'page' !== $lmd_post_type`) salvo que se pase `updated_date`. Las vistas de sección deben pasarle la fecha más reciente de los documentos de la sección; el plugin debe ofrecer esa función (p. ej. "última publicación en la sección").
- `[Seguro]` `plantilla-marco-legal.php:31` construye el enlace `home_url( '/transparencia/index.php/base-legal' )`. Al migrar hay que actualizarlo o confiar en la 301; mejor actualizarlo y dejar la 301 como red.
- `[Seguro]` `inc/datos.php` (`lmd_dato()`) gestiona datos institucionales individuales con estado y vigencia; sirve de referencia para la fecha y la fuente, no para miles de documentos. Los documentos van en el CPT.
- `[Seguro]` El tema es clásico y sin ACF: los campos del CPT se registran con `register_post_meta` y metaboxes propios, sin añadir ACF.

Contrato preliminar del recurso de documento (solo ilustrativo; el contrato definitivo, con errores tipados, va en el ADR de la épica):

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "title": "lmd_documento (lectura pública)",
  "type": "object",
  "required": ["id", "titulo", "seccion", "url_archivo", "formato", "fecha_publicacion"],
  "properties": {
    "id": { "type": "integer" },
    "titulo": { "type": "string", "maxLength": 250 },
    "seccion": { "type": "string", "description": "slug de lmd_seccion_transparencia" },
    "periodo": { "type": "object", "properties": { "anio": { "type": "integer", "minimum": 2000 }, "mes": { "type": ["integer", "null"], "minimum": 1, "maximum": 12 } } },
    "url_archivo": { "type": "string", "format": "uri" },
    "origen_archivo": { "enum": ["heredado_phoca", "biblioteca"] },
    "formato": { "enum": ["pdf", "xlsx", "xls", "csv", "ods", "docx", "zip", "rar", "png", "jpg", "jpeg"] },
    "tamano_bytes": { "type": "integer", "minimum": 0 },
    "fecha_publicacion": { "type": "string", "format": "date" },
    "fuente": { "type": "string" }
  }
}
```
Errores previstos para la lectura: 400 (filtro inválido), 404 (sección o documento inexistente), 429 (límite de peticiones). Sin escritura pública.

---

## 3. Idea clave: conservar `/transparencia/phocadownload/` como archivos estáticos

**Propuesta.** El CPT apunta a los archivos que ya existen en `httpdocs/transparencia/phocadownload/` (7.693 archivos, 7,0 GB) en lugar de copiarlos a la biblioteca de medios. Esa carpeta queda como árbol estático que sirve nginx/Apache, sin PHP.

**Por qué reduce mucho el riesgo** (datos del inventario de logs del 18-nov al 10-dic de 2026):
- `[Seguro]` 77.535 descargas en 23 días (~3.370/día, 5.401 archivos distintos) llegan por URL física `/transparencia/phocadownload/<ruta>`; los enlaces `?download=ID:slug` de Phoca solo suman 103.
- `[Probable]` datos.gob.do enlaza recursos a esas URL físicas (A3 R20; riesgo D4 de [[Brechas - A3 2018]]). Conservar la ruta cumple 4.02.5(b) y 4.03.3(a) **sin una sola redirección** para los archivos.
- `[Seguro]` Solo hacen falta 301 para las páginas HTML `index.php/...` (~2.000 vistas/día, con sesgo: 21.980 de 46.500 son la portada `index.php`) y para los 103 enlaces `?download=`.

**Matices respecto de la postura inicial:**
- `[Probable]` "Pocas URLs distintas" no está demostrado. Hay ~129.600 coincidencias de `/category/` en los logs (incluidas 302/303 y bots) y categorías anidadas por año y mes (p. ej. `2444-2026nom`, `2447-oct-nom26`). Las categorías distintas pueden ser cientos o más de mil. La 301 por categoría **solo se puede construir con los ID de la BD**; sin ellos, la alternativa es una 301 genérica por sección (peor para SEO y para el usuario).
- `[Seguro]` El `mtime` de los archivos está falseado por la restauración de septiembre de 2026 (7.539 de 7.693 con esa fecha). La fecha de publicación de cada documento importado **debe salir de la BD de Phoca**, no del disco.
- `[Seguro]` Los 738 `index.html` de Phoca evitan el listado de directorios; se conservan.

**Documentos nuevos: ¿misma carpeta o `uploads`?**

| Criterio | A la carpeta heredada `phocadownload/` | A `wp-content/uploads/transparencia/<sección>/<año>/` |
|---|---|---|
| Coherencia de URL | Una sola convención de rutas | Dos raíces (heredada y nueva) |
| Seguridad | Hay que bloquear PHP en un directorio escribible fuera del estándar de WordPress | `[Probable]` Se beneficia del endurecimiento estándar de WP Toolkit para `uploads` (prohibir PHP), además del bloqueo propio |
| Implementación | Manejador de subida propio (saneado de nombres, colisiones, permisos) | Filtro `upload_dir` para el CPT; flujo nativo de medios |
| Copias y retención | El árbol heredado sigue cambiando | El árbol heredado queda **congelado y de solo lectura** (archivo histórico) |
| Experiencia del editor | Igual que hoy por FTP, sin control | Subida desde el admin, con validación de formato y tamaño |

`[Probable]` Recomendación: **el árbol heredado se congela (solo lectura) y los documentos nuevos van a `uploads/transparencia/`**; el campo `origen_archivo` del CPT distingue ambos casos. Se decide en el ADR de la épica.

**Endurecimiento obligatorio de la carpeta heredada** (a diseñar en el ADR, no se escribe aquí la configuración final): denegar la ejecución de cualquier `.php` bajo `/transparencia/phocadownload/` en nginx y en Apache, `Options -Indexes`, cabecera `X-Content-Type-Options: nosniff`, y lista blanca de extensiones servibles (pdf, xlsx, xls, csv, ods, docx, zip, rar, png, jpg, jpeg, html de índice).

**Enrutado tras el corte (punto técnico a resolver en el ADR):**
- `[Probable]` Al retirar el Joomla, el directorio físico `httpdocs/transparencia/` sigue existiendo (contiene `phocadownload/`). La regla de WordPress del `.htaccess` (`RewriteCond %{REQUEST_FILENAME} !-d`) **no enviará `/transparencia/` a WordPress** porque es un directorio: hace falta una regla explícita.
- `[Probable]` Las URL `/transparencia/index.php/...` las intercepta la `location ~ \.php(/.*)?` de nginx antes que WordPress; si `transparencia/index.php` ya no existe, FPM devuelve "File not found." y la 301 nunca se ejecuta. La redirección debe resolverse en nginx (mapa estático generado por el plugin) o reenviando esas rutas al front controller de WordPress conservando `REQUEST_URI`.
- `[Seguro]` Los bloques `location ^~ /transparencia/` y `<Directory transparencia>` del ADR 010 se sustituyen en el corte; sin ellos se retira el pool 7.4.

```mermaid
flowchart LR
  CF[Cloudflare] --> NG[nginx lmd.gob.do]
  NG -->|"/transparencia/phocadownload/* (estático, sin PHP)"| FS[(Archivos heredados 7 GB<br/>solo lectura)]
  NG -->|"/transparencia/index.php/* y ?download=ID"| R301[Mapa 301]
  R301 --> WP
  NG -->|"/transparencia/ y secciones nuevas"| WP[WordPress PHP 8.4<br/>plugin lmd-transparencia + tema]
  WP -->|"wp-content/uploads/transparencia/*"| UP[(Documentos nuevos)]
  WP -->|cron, caché| DGCP[API datosabiertos.dgcp.gob.do]
```

---

## 4. Comparativa de opciones

Esfuerzos en sprints de 2 semanas del equipo de agentes; **son estimaciones `[Especulando]` sin datos de la BD**.

| Criterio | (a) ADR 010 solo, Joomla 3 indefinido | (b) e1: Joomla 4/5 | (c) e2: WordPress plugin + tema (sin ADR 010) | **(d) ADR 010 ahora + e2 después (recomendada)** |
|---|---|---|---|---|
| Seguridad | WordPress en 8.4 ya. Joomla 3.10 (EOL 2023-08-17) y PHP 7.4 (sin parches desde 2022) **indefinidos**, mismo usuario de sistema (R4) | Resuelve los EOL al final; mientras dura, WordPress sigue en 7.4 salvo que se aplique también el ADR 010 | WordPress sigue en 7.4 **durante meses** y el tema nuevo no se puede desplegar (exige 8.2+) | WordPress en 8.4 ya; residual (Joomla + 7.4 confinados) hasta Q2-Q3 2027; después, cero EOL |
| Riesgo de certificación | Bajo a corto plazo; medio-alto a medio (4.03/4.04 sin poder adaptarse, RC-7) | Medio: plantilla nueva y cambio mayor, consulta CIGETIC | **Alto** si sale antes de la renovación A3; además bloquea el despliegue de P1 (A2+B2) | Bajo: nada visible cambia antes de la renovación; e2 se valida con DIGEIG/CIGETIC antes del corte |
| Esfuerzo | < 0,5 sprint (horas de operación + Fase 0 de 1-2 días) | 4-7 sprints: J3→J4→J5, K2 → `com_content`, Phoca 3 → versión J5, plantilla nueva, sustituir UniForm, portar `mod_processes` | 6-10 sprints de trabajo (4-6 de calendario con backend y frontend en paralelo) + validación externa | < 0,5 ahora + 6-10 después |
| Coste de mantenimiento | Alto y oculto: dos pools, copia de reglas WP Toolkit (R12), dependencia del paquete 7.4 de Plesk | Alto permanente: dos CMS, dos ciclos de parches, dos sistemas de usuarios | El más bajo a largo plazo: un CMS, un runtime | Temporalmente doble; al cerrar e2, el más bajo |
| Experiencia del editor | Igual que hoy (Joomla + FTP) | Requiere reaprender un admin Joomla distinto | Admin único de WordPress, carga masiva, rol propio | Igual hasta el corte; después, admin único |
| URLs y SEO | Intactas | `[Probable]` Las rutas físicas de Phoca se mantienen y los ID de categoría se conservan en la actualización; la ruta de K2 cambia | Archivos intactos (sección 3); 301 para HTML; requiere mapa por ID de categoría | Igual que (c) |
| Dependencia del equipo | Conocimiento Joomla 3/K2 heredado y escaso | Exige perfil Joomla fuera del stack del equipo | Stack único del equipo (WordPress, PHP 8.x) | Transitoria; al final, stack único |

`[Seguro]` Corrección al ADR 010 §9 (e1): la lista "sustituir extensiones `com_wr*`" no aplica; el inventario de contenido confirma que `com_wrapper` es core y que no hay `com_wr*` de terceros. Sí hay que sustituir JSN UniForm, OSMap, `mod_processes` (a medida), `mod_baccessibility` y las plantillas con 24 overrides.

Opciones descartadas:
- (a) como estado final: `[Probable]` no cierra SEC-11 y deja la certificación A2 expuesta a 4.03/4.04 sin margen de cambio.
- (b): `[Probable]` cuesta casi lo mismo que (c) (K2 no existe en Joomla 4/5 y la plantilla se rehace igual) y perpetúa dos CMS; solo tendría sentido si la LMD exigiera seguir en Joomla.
- (c) sin ADR 010: `[Seguro]` bloquea el despliegue del tema nuevo (PHP 8.2+) y obliga a publicar la migración antes de la renovación A3 o a dejar WordPress en 7.4 hasta mediados de 2027.

---

## 5. Esfuerzo orientativo de e2 por bloques

`[Especulando]` Sin acceso a la BD `lmd_portaltransparencia`: no se conocen el número de categorías Phoca, los ítems K2, los campos extra ni los envíos de UniForm. Rango en sprints de trabajo; varios bloques corren en paralelo.

| Bloque | Rango | Responsable | Notas |
|---|---|---|---|
| Descubrimiento, spec, UX y ADR de la épica | 1 | product-owner, ux-designer, architect | Mapeo de las ~22 secciones actuales a las 19 DIGEIG; puede ir en Q1 2027 sin publicar |
| CPT `lmd_documento`, taxonomía, metadatos, rol editorial, carga masiva | 1-1,5 | backend-dev | Incluye filtro `upload_dir` y validación de formato y tamaño |
| Importador Phoca/K2 (idempotente, `--dry-run`, informe de huérfanos y de archivos sin registro) | 1-2 | backend-dev | ≈ 6.955 documentos; fechas desde la BD; genera también el mapa 301 |
| Plantillas (portada, sección, listado con filtros, móvil en 5 grupos, "última actualización") | 1-1,5 | frontend-dev | Reutiliza page-meta, migas, toolbar y estilos de marco legal |
| Compras / API DGCP (cron, caché, paginación, degradación sin salida a Internet) | 0,5-1 | backend-dev | Hoy la página pesa 5 MB y llama a la API en cada carga (~2.100 procesos) |
| Formularios: UniForm → WPForms (ya instalado) y exportación del histórico de envíos | 0,5 | backend-dev | Histórico con datos personales (Ley 172-13): exportar y archivar, no publicar |
| 301, enrutado nginx/Apache, bloqueo de PHP en la carpeta heredada, verificación de enlaces de datos.gob.do | 0,5-1 | backend-dev | Control mensual de enlaces (A3 acción 7) |
| QA de las 19 secciones, accesibilidad B2/WCAG 2.1 AA, rendimiento con miles de documentos | 1-1,5 | qa-engineer | Comparación página a página con el Joomla |
| Validación DIGEIG/CIGETIC, corte y observación | 0,5-1 de equipo + 2-6 semanas de calendario externo | account-lead, dueño | Calendario que el equipo no controla |
| **Total** | **≈ 7-11 sprints de trabajo; 4-6 sprints de calendario en paralelo + validación externa** | | Recalibrar al tener los conteos reales |

Cierre de e2 (heredado del ADR 010 §9.4): vaciar `vhost_nginx.conf` y `vhost_ssl.conf` del bloque de transparencia, eliminar `php74-transparencia.lmd.gob.do`, deshabilitar `plesk-php74-fpm-dedicated`, archivar fuera de línea el Joomla (archivos + volcado de `lmd_portaltransparencia`) y cerrar SEC-11.

---

## 6. Datos que faltan y bloquean una estimación firme

| Dato | Para qué | Cómo obtenerlo |
|---|---|---|
| BD `lmd_portaltransparencia`: ID y alias de cada categoría Phoca y de cada ítem K2 | Mapa 301 por categoría; volumen real del importador | Lectura de la BD (consulta o volcado a un entorno aislado) |
| Registros de Phoca: número de categorías y archivos registrados frente a disco, fechas reales de alta, estado publicado, huérfanos | Fechas de publicación (el `mtime` no sirve) y alcance real | Ídem |
| Ítems K2: total, campos extra, etiquetas, adjuntos | Diseño de los campos del CPT y de las páginas OAI, Compras y Consultas | Ídem |
| Envíos y configuración de JSN UniForm | Plan de archivo del histórico y campos del formulario de WPForms | Ídem |
| Menú completo (ítems ocultos, parámetros, acceso) y `com_redirect` | Mapa de secciones y 301 existentes | Ídem |
| Resolución DIGEIG vigente (la A2 cita la 002-2021 "en actualización") | Estructura de las 19 secciones y subsecciones | Oficial OAI / DIGEIG |
| Texto oficial de la NORTIC A3:2014 (no está en el vault) | Saber qué evalúa la renovación y qué no se puede tocar | Dueño / OGTIC |

`[Seguro]` **Leer la BD requiere autorización expresa del dueño** (es producción y contiene datos personales de los formularios). Propuesta para cuando se autorice: consultas de solo lectura de conteos y estructura (sin volcar contenido personal) o un volcado a un entorno aislado; nunca credenciales ni datos personales en el vault.

---

## 7. Riesgos de e2

| Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|
| Publicar antes del certificado A3 renovado | Media | Alto | Corte condicionado a la recertificación y a la consulta al CIGETIC |
| 404 masivos por un mapa 301 incompleto | Media | Alto (SEO, datos.gob.do, usuarios) | Archivos físicos sin tocar; mapa desde la BD; informe de 404 durante 30 días tras el corte |
| Ejecución de PHP subido a la carpeta heredada | Baja con mitigación | Alto | Bloqueo en nginx y Apache, árbol de solo lectura, documentos nuevos en `uploads` |
| La API de DGCP lenta o sin salida a Internet bloquea la página | Media | Medio | `[Probable]` Datos en caché por cron; la página nunca llama a la API al renderizar |
| Pérdida del histórico de UniForm | Baja | Medio (OAI, Ley 172-13) | Exportación y archivo antes del corte |
| Rendimiento de listados con miles de documentos | Media | Medio | Taxonomía indexada, paginación, consultas sin `meta_query` costosas, caché de página |
| Cambio de la resolución DIGEIG durante la ejecución | Media | Medio | Taxonomía editable desde el admin, no fija en código |

Consecuencias positivas `[Probable]`: un solo CMS, un runtime con soporte, un sistema de usuarios con MFA, editores sin FTP, transparencia con "última actualización" por sección y lista para 4.03/4.04. Negativas: proyecto de varios sprints con dependencia externa, convivencia temporal de dos rutas de archivos (heredada y `uploads`) y un mapa 301 que mantener.

---

## 8. Próximos pasos si el dueño elige (d)

1. **Aprobar el ADR 010** (compuerta G0) y ejecutar su **Fase 0** en staging; después, Fases 1 a 4 con sus compuertas. Es además prerrequisito del despliegue del tema nuevo (PHP 8.2+).
2. **Abrir la épica "Transparencia en WordPress"** con `/feature`, empezando por la spec del `product-owner`. Hasta la renovación A3, solo como descubrimiento (spec, UX, ADR, prototipo en el entorno local autorizado); la publicación, después del certificado renovado.
3. **Pedir a la DIGEIG la resolución vigente** de la estructura de transparencia (y el texto oficial de la NORTIC A3:2014), vía Oficial OAI.
4. **Autorizar la lectura de la BD `lmd_portaltransparencia`** (solo lectura, alcance de la sección 6) para convertir esta estimación en un plan.
5. Contención mientras tanto (ADR 010 §9.1): restringir `/transparencia/administrator/` por IP o con Cloudflare Access.

---

## Enlaces
- [[Portal Institucional]]
- [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] (§2 opción e, §9 e1/e2)
- [[ADR 009 - paginas-internas-faltantes]] (§1.2 aislamiento de `/transparencia/` hasta 2027-04-01)
- [[Inventario - transparencia PHP 74]]
- [[Inventario - contenido Joomla transparencia]]
- [[Brechas - A2 2023 y B2 2017]] · [[Brechas - A3 2018]] · [[Brechas - A4 2024 y E1 2026]]
- [[Backlog-y-Presupuesto]]
