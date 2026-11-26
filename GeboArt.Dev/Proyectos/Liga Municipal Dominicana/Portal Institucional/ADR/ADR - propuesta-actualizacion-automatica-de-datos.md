---
tags: [portal-institucional-lmd, adr]
estado: Propuesto
numero_provisional: "008"
fecha: 2026-11-25
rama_analizada: test-78ab576eca74bb38715e4aa9e5ca830e850d0840
head_analizado: d90ecb7
tipo: analisis-de-viabilidad
---
# ADR - Propuesta de actualización automática de datos con respaldo manual

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Estado: **Propuesto** (no aprobado; numeración provisional 008, sin chocar con ADR 001 a 007) · Base: [[Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable]], [[Aprendizaje - inventario-diseno-inicial-78ab576]], [[Revision - rama-test-78ab576-normativa-y-contenido-editable]], [[ADR 002 - integridad-de-datos-sellos-y-directorio]], [[ADR 003 - activos-base-y-portada-d4]], [[ADR 004 - seguridad-pruebas-y-artefacto-de-release]], [[Decision - Token METM y Actualizador 2026-11-22]], [[Datos Institucionales Oficiales]]

**Pedido de la CEO (literal):** "Basado en los bloques actuales, analiza si se puede actualizar la información automáticamente desde los portales oficiales y agregar la alternativa de la edición o modificación manual desde el backend."

**Diagnóstico.** `[Seguro]` Sí es viable, pero solo para una parte de los datos. Hay tres fuentes oficiales legibles por máquina y útiles para la portada: la API M2M de Municipalidad en tus Manos (METM), ya integrada; el CSV de evaluaciones de transparencia de la DIGEIG; y la API pública de la DGCP. El resto no tiene API ni feed verificable: cifras propias de la LMD, sellos NORTIC, agenda, teléfonos y presupuesto. Esos datos deben quedar en modo manual, con fuente y fecha de corte. `[Seguro]` El panel Portal LMD ya resuelve la edición manual de los 198 campos (`lmd_home_content`), así que lo que falta es la capa de "dato gestionado": modo, origen, última actualización, último valor bueno y autoría. `[Seguro]` Hay que hacer algo antes de añadir fuentes: el cliente del directorio de esta rama todavía no tiene el endurecimiento del ADR 002 y el ADR 004 (ver §1.3).

Pre-flight de memoria: aplica solo [HV-FE-001] (en el cliente, primitivas nativas sin dependencias). Ningún patrón invalidado coincide con esta propuesta. La obtención es solo del lado servidor, sin scripts de terceros, así que cumple ADR 003 y CA-10.

---

## 1. Contexto

### 1.1 Alcance
Este es un análisis de viabilidad con recomendación. No hay spec aprobada: si la CEO acepta la dirección, el product-owner redacta la spec y este ADR pasa a numerarse y a detallarse. No se implementa ni se cambia el repositorio.

### 1.2 Bloques de la portada y datos que contienen (rama test-78ab576, `front-page` + `template-parts/home/*`)
| # | Bloque (sección del panel) | Datos | Origen actual en el tema `[Seguro]` |
|---|---|---|---|
| 1 | Carrusel principal | 5 diapositivas propias; el resto se completa con las últimas Entradas | `lmd_home_slides()` en `inc/home.php`: los campos manuales tienen prioridad y luego vienen las entradas. **Ya funciona como "automático con respaldo manual"** con fuente local |
| 2 | Cifras | Municipios (158), Distritos municipales (235), Índice de transparencia (98.4 %), Proyectos financiados (+1,420), periodo de corte | Campos `stats_*` marcados `pending`; filtro `lmd_home_stats_data` (punto de extensión existente) |
| 3 | Servicios | 4 tarjetas | CPT `service` (local) o 4 tarjetas manuales |
| 4 | Directorio y visor SIG | Provincias y entidades; texto con "158 municipios"; "393 Territorios Mapeados" | API METM (`inc/directory-api.php`, REST `lmd/v1/directorio/*`); textos manuales `dir_*`, `map_*` |
| 5 | Transparencia | Sello "CUMPLIMIENTO 100%", "DIGEIG Evaluado / Máxima Calificación A+", 4 accesos (SAIP, Presupuesto, DGCP, Datos abiertos) | Campos manuales `tr_*`, `pillar_*` |
| 6 | Noticias | 4 últimas Entradas | `lmd_home_query('post')`, transient de 12 h (local) |
| 7 | Agenda | Hasta 6 actividades | Campos manuales `agenda_*` |
| 7 | Mesa de ayuda | Teléfono, WhatsApp, ticket | Campos manuales `hd_*`; teléfono pendiente de decisión (+1 (809) 286-1009 o +1 (809) 533-3686) |
| Pie | Sellos de certificación | Sellos NORTIC | CPT `certificacion` + `template-parts/certifications/stamps.php` (iframe `be.nortic.ogtic.gob.do`) |

### 1.3 Hallazgos en el código que condicionan la propuesta
- `[Seguro]` `inc/directory-api.php` de esta rama mantiene los defectos que el ADR 002 ya describió (ese ADR se implementó en `Development`, no aquí):
  - `:708-715`: sin red ni caché, devuelve los fixtures de provincias como `data_source: origin`. Un dato simulado se presenta como oficial.
  - `:167-171`: el token se lee también de `get_option('lmd_directory_api_key')` y se envía en dos cabeceras. Contradice [[Decision - Token METM y Actualizador 2026-11-22]], que fija solo la constante y solo `Authorization: Bearer`.
  - `:26-57`: acepta cualquier host `.gob.do` y además `http`.
  - `:174-181`: usa `wp_remote_get` con `reject_unsafe_urls`, pero sin `limit_response_size` ni control de redirecciones.
  - `:640-641`: llama a `delete_transient` en cada petición.
- `[Seguro]` `inc/home.php:44-63` guarda un objeto `WP_Query` serializado en un transient. Funciona, pero ese patrón no debe copiarse para los datos remotos: hay que guardar valores escalares.
- `[Seguro]` El CPT `certificacion` es `public => true`, `show_in_rest => true` (`inc/post-types.php:86-89`) y `stamps.php` no filtra por vigencia. El ADR 002 §5.4 ya lo corrige, pero esta rama no lo tiene.
- `[Seguro]` `inc/customizer.php:364` anuncia el CPT `lmd_indicador` del ADR 002, que en esta rama no existe.
- `[Seguro]` El menú `Theme LMD` (`inc/admin-menu.php`, `manage_options`) existe y sirve para alojar la página "Fuentes de datos".

### 1.4 Cifras contrastadas con fuentes oficiales (consulta 2026-11-25)
- `[Seguro]` 158 municipios y 235 distritos municipales: ONE, informe general del X Censo 2022. La División Territorial 2021 de la ONE da 157 municipios más el Distrito Nacional, así que 158 cuenta el DN como municipio.
- `[Seguro]` 393 = 158 ayuntamientos + 235 juntas de distrito: el informe SISMAP Municipal de marzo 2025 dice "393 gobiernos locales monitoreados". "393 Territorios Mapeados" coincide con esa cifra, pero el texto debe decir "gobiernos locales", no "territorios mapeados", salvo que el visor SIG lo confirme.
- `[Probable]` La LMD obtuvo 100 puntos en la evaluación DIGEIG de portales de transparencia de mayo 2025 y mantuvo 100 en mayo-agosto 2025, según sus propias noticias. El "98.4 %" de la cifra 3 no se corresponde con ninguna fuente encontrada, y su texto ("calificación promedio") es ambiguo: no dice de quién es el promedio.
- `[Especulando]` "+1,420 proyectos financiados": no hay fuente pública. Es un dato interno de la LMD.
- `[Especulando]` "Máxima Calificación A+": la DIGEIG publica puntuaciones de 0 a 100, no letras. No se encontró ninguna escala "A+".

---

## 2. Inventario de fuentes y viabilidad

Leyenda de viabilidad: **API** (oficial, documentada) · **Archivo abierto** (CSV/XLSX en portal de datos abiertos) · **Solo HTML** (requeriría scraping: no se recomienda) · **Ninguna**.
Nivel de verificación: en esta sesión solo se consultaron buscadores; **no se invocó ningún endpoint**. Lo marcado `[Probable]` hay que probarlo desde el entorno aislado antes de diseñar el parser.

### 2.1 Tabla bloques × fuente × viabilidad × modo recomendado
| Bloque / dato | Fuente oficial candidata | Viabilidad y formato | Autenticación | Frecuencia de la fuente | Licencia / términos | Modo recomendado |
|---|---|---|---|---|---|---|
| Directorio: provincias y entidades | METM `municipalidades/v1` (`/provincias`, `/entidades`, `/entidades/{id}`) | **API** JSON `[Seguro]` (documentada en la decisión del 2026-11-22) | Bearer M2M (constante en `wp-config.php`) | Según METM (sin SLA documentado) | Convenio entre instituciones; servicio propio del ecosistema LMD | **Automático** (ya existe), con caché stale y estado de error honesto (ADR 002) |
| Cifra 1: municipios (158) | (a) METM: conteo de entidades tipo ayuntamiento; (b) ONE División Territorial / Censo | (a) **API** `[Probable]`: depende de que `/entidades` devuelva `total` filtrable por tipo; (b) **Ninguna** legible por máquina: PDF y shapefiles | (a) Bearer; (b) no | (a) continua; (b) años | (b) publicación oficial; no se encontraron términos explícitos | **Automático con respaldo manual** desde METM si (a) se confirma; si no, **Manual** citando ONE |
| Cifra 2: distritos municipales (235) | Igual que la cifra 1 (tipo junta de distrito) | Igual | Igual | Igual | Igual | Igual que la cifra 1 |
| Visor SIG: "393" | Suma de las cifras 1 y 2 (derivado) o SISMAP Municipal | Derivado `[Seguro]`; SISMAP **Solo HTML** | — | — | — | **Automático derivado** (1 + 2) con respaldo manual; texto corregido a "gobiernos locales" |
| Cifra 3: índice de transparencia | DIGEIG, conjunto "Evaluación de Divisiones de Transparencia 2017-2025" en `transparencia.digeig.gob.do` (copia 2017-2022 en `datos.gob.do/organization/digeig`) | **Archivo abierto** CSV/XLSX/ODS `[Probable]` (el portal parece CKAN; la estructura de columnas no está verificada). Los informes mensuales son PDF | No | Conjunto anual o irregular; la evaluación es mensual o trimestral | Portal de datos abiertos; licencia por conjunto no verificada | **Automático con respaldo manual**: lo manual manda mientras el CSV vaya por detrás de la evaluación mensual; lo automático se usa para contrastar y avisar de diferencias |
| Cifra 4: proyectos financiados | Sistema interno de la LMD (por identificar) | **Ninguna** pública | — | — | — | **Manual** con fuente interna y fecha de corte obligatorias |
| Transparencia: sello "CUMPLIMIENTO 100%" y calificación DIGEIG | DIGEIG (mismo conjunto que la cifra 3) | Igual que la cifra 3 | No | Igual | Igual | **Manual** con evidencia (URL del informe DIGEIG + fecha). El texto lo calcula el sistema a partir del valor: nada de "A+" fijo |
| Transparencia: accesos (SAIP, Presupuesto, DGCP, Datos abiertos) | URL fijas | Enlaces, no datos | — | — | — | **Manual** + verificación automática de enlaces (HEAD/GET acotado por cron; aviso en el admin si hay 4xx/5xx) |
| Transparencia: compras (opcional, nuevo dato) | DGCP, API pública `datosabiertos.dgcp.gob.do` (documentación `/datos-abiertos/apidgcp/docs`; OCDS) | **API** JSON `[Seguro]` que existe y es pública; rutas exactas y filtro por unidad de compra LMD `[Probable]` | No | Diaria (registro OCDS) | PDDL 1.0 según una fuente de terceros `[Probable]` | **Fuera de esta fase**: cambia la estructura de la portada (la CEO pidió no cambiarla). Candidato para la página Transparencia |
| Presupuesto y ejecución | Portal de transparencia LMD (Joomla `lmd.gob.do/transparencia/`); DIGEPRES (dashboard de gobiernos locales; datos abiertos por entidad) | **Ninguna** API verificada; DIGEPRES publica CSV de su propia ejecución, no de la LMD `[Seguro]` | — | Mensual | ODbL (conjunto de DIGEPRES en datos.gob.do) | **Manual** (enlace) |
| Datos abiertos (acceso 4) | `datos.gob.do`, CKAN Action API `/api/3/action/*` | **API** `[Probable]` (la base aparece en perfiles de terceros; no se encontró documentación de OGTIC) | No | — | No se encontró la licencia del portal `[Especulando]` | **Manual** (enlace). Opcional: contar los conjuntos de la organización LMD con `organization_show`, si la LMD publica allí |
| Noticias | Entradas de WordPress (local) | Ya es automático y local `[Seguro]` | — | — | Propia | **Automático local** (sin cambios). No se sindica el sitio actual `lmd.gob.do`: el portal nuevo lo reemplaza y las noticias se migran |
| Carrusel | Entradas locales + diapositivas manuales | Ya es automático con respaldo manual `[Seguro]` | — | — | Propia | Sin cambios |
| Agenda | ICAM o Comunicaciones (no se encontró calendario público con feed) | **Ninguna** | — | — | — | **Manual** (a medio plazo: CPT de eventos con fecha real, que caduca solo) |
| Mesa de ayuda, teléfonos | Datos institucionales (Comunicaciones) | **Ninguna** | — | — | — | **Manual**, fuente única "Datos institucionales" (resuelve D-11) |
| Sellos NORTIC | OGTIC `nortic.ogtic.gob.do/instituciones/{SIGLAS}` (patrón deducido de un único ejemplo) | **Solo HTML** `[Probable]`; la OGTIC suspendió la emisión del sello digital mientras cambia de plataforma (según el Defensor del Pueblo) | — | Al certificar | — | **Manual** con vigencia (ADR 002 §5.4). No se automatiza |
| Índice iTICge (opcional) | `iticge.gob.do` | **Solo HTML** | — | Anual | — | **No automatizar** |
| SISMAP Municipal (ranking) | `sismap.gob.do/Municipal` | **Solo HTML** e informes PDF | — | Periódica | — | **No automatizar** (es un enlace en la tarjeta de servicios) |

### 2.2 Evaluación transversal por tipo de fuente
| Criterio | METM (API) | DIGEIG (CSV) | DGCP (API) | Solo HTML (OGTIC, SISMAP, iTICge) |
|---|---|---|---|---|
| Legalidad y ética | Convenio o servicio M2M `[Seguro]` | Datos abiertos publicados para reutilizar `[Probable]` | API pública `[Seguro]` | Scraping sin permiso: **no se recomienda** (términos no verificados, frágil, puede leerse como uso no autorizado) |
| Fiabilidad | Media: sin SLA, caídas posibles (RS-4 del ADR 002) | Media: el conjunto va por detrás de la evaluación | Alta `[Probable]` | Baja |
| Seguridad | Token por constante; host fijo | Archivo grande: límite de tamaño y parser de CSV estricto | JSON de gran volumen: paginar y limitar | — |
| Privacidad | Hay nombres de autoridades en el directorio (son datos públicos de cargo); la portada no los persiste | El conjunto de la DIGEIG trae nombres de instituciones, no de personas `[Probable]`; no se usa el directorio de responsables de acceso a la información (tiene nombres de personas) | Proveedores: no se usan | — |
| Coherencia NORTIC y ADR 003 | Todo del lado servidor; el navegador solo llama a `lmd/v1` | Igual | Igual | — |

---

## 3. Decisión propuesta

### 3.1 Principios
1. **Ningún fetch al renderizar.** La portada lee solo valores ya guardados. Las fuentes remotas se consultan en WP-Cron o con el botón "Actualizar ahora", nunca en una petición pública. El directorio sigue hidratándose desde `lmd/v1`, como establece el ADR 002.
2. **Tres modos por dato**, elegibles desde el admin: `manual`, `automatico` y `automatico_con_respaldo` (por defecto para los datos con fuente).
   - `automatico`: publica el último valor bueno; si nunca hubo uno, el dato se oculta (estado vacío sobrio, como hoy).
   - `automatico_con_respaldo`: publica el automático si está vigente; si no, el manual.
   - `manual`: publica el manual. Además, la página de Fuentes compara con el automático si hay fuente y avisa de diferencias.
3. **Sobrescritura manual con traza:** guarda valor, fuente, fecha de corte, `user_id` y fecha de edición. El historial conserva los 10 últimos cambios.
4. **Nada sin fuente se publica como verificado.** Cada dato gestionado expone `verificado = (fuente y fecha_corte presentes) && estado != error_sin_valor`. Las etiquetas que implican aval externo ("DIGEIG CERTIFICADO", "CUMPLIMIENTO 100%", "100% COBERTURA") solo se imprimen si `verificado`; si no, se omite la etiqueta y el número se muestra solo si la CEO lo autoriza (pregunta P4).
5. **Último valor bueno persistente:** se guarda en una opción con `autoload = no`, no en un transient, para que la expulsión de la caché no lo borre. Los transients solo sirven de candado y de control de frecuencia.
6. **Proveedores cerrados en código:** el admin no escribe URL. Elige entre proveedores registrados en el tema, cada uno con host, ruta, parser y rango de validez fijos. Así se evita el SSRF por configuración.

### 3.2 Componentes (qué se reutiliza y qué se añade)
| Componente | Reutiliza | Añade |
|---|---|---|
| Valores manuales | `lmd_home_content` y su saneamiento por tipo, el panel Portal LMD del Personalizador y `lmd_hc()` | Los campos gestionados ganan la meta `gestionado => <id_dato>` en `lmd_home_content_fields()`; su valor manual sigue editándose donde está hoy |
| Resolución del valor efectivo | Filtro `lmd_home_stats_data` y los campos `pending` | `lmd_dato( string $id ): array` (contrato en §5). `lmd_home_stats()`, los textos `dir_text`/`map_count` y los sellos de transparencia la consultan en lugar de `lmd_hc()` para los campos gestionados |
| Estado automático | Patrón fresca/stale de `directory-api.php` y `lmd_log()` del ADR 002 | Opción `lmd_datos_estado` (no autoload) con `valor_auto`, `obtenido_en`, `estado`, `ultimo_error`, `intentos` |
| Configuración por dato | — | Opción `lmd_datos_config` (no autoload): `modo`, `proveedor`, `intervalo`, `respaldo` |
| Proveedores | `lmd_directory_fetch_upstream()` (METM) después de endurecerla | `inc/datos/proveedores.php` (concepto): `metm_conteo_tipo`, `digeig_evaluacion_csv`, `derivado_suma`, `verificador_enlaces`; registro filtrable solo desde código |
| Programación | WP-Cron | Un evento `lmd_datos_actualizar` con intervalos propios (6 h, 24 h, 7 d); en producción, cron real del sistema (`DISABLE_WP_CRON` + cron de TIC, **Nivel 3**) porque WP-Cron depende del tráfico |
| Página de administración | Menú `Theme LMD` (`manage_options`) | Submenú "Fuentes de datos": tabla de datos con modo, valor publicado, origen, última actualización correcta, estado, quién y cuándo editó el manual; botón "Actualizar ahora" por fila y global |
| Avisos | `admin_notices` del ADR 002 (sellos) | Aviso a `manage_options` si un dato lleva más de 2 intervalos sin actualizarse o si el automático difiere del manual |
| Salud del sitio | 6 pruebas del ADR 002 | Una prueba "Fuentes de datos" (directa: estado agregado; asíncrona: ninguna llamada remota) |

### 3.3 Flujo
```mermaid
flowchart TD
  C[WP-Cron / cron del sistema] --> L{Candado del dato libre?}
  B[Botón Actualizar ahora<br/>manage_options + nonce<br/>máx. 1 por min] --> L
  L -- no --> X[Salir sin llamar]
  L -- sí --> P[Proveedor registrado en código<br/>host en lista blanca, https]
  P --> H[wp_safe_remote_get<br/>timeout 5 s, máx. 1-2 MB,<br/>redirecciones 0-1 al mismo host]
  H -->|error / no 2xx / tamaño / tipo| E[estado=error, último valor bueno intacto,<br/>lmd_log sin secretos ni URL con token]
  H -->|2xx| V[Parser estricto + rango válido<br/>+ variación máxima vs último bueno]
  V -->|fuera de rango o salto anómalo| R[estado=revision_requerida,<br/>no se publica, aviso en el admin]
  V -->|válido| G[Guardar valor_auto, obtenido_en,<br/>estado=vigente]
  F[Render de la portada] --> D[lmd_dato id]
  D --> M{modo}
  M -- manual --> MV[valor manual]
  M -- automatico --> AV[valor_auto vigente o stale; si no hay, oculto]
  M -- auto con respaldo --> AR[valor_auto vigente; si no, manual; si no, oculto]
```

### 3.4 Manejo de fallos
- El frontend nunca falla: si no hay valor, la tarjeta se oculta, como hoy cuando el campo está vacío.
- `estado` de cada dato: `vigente` (obtenido hace menos de 1 intervalo), `desactualizado` (hasta 30 días, se sigue publicando), `caducado` (más de 30 días: se aplica el respaldo según el modo), `error`, `revision_requerida`.
- Circuit breaker por proveedor, como en el ADR 002 (3 fallos seguidos lo abren durante 1 h para fuentes por lotes).
- Sin datos simulados en ningún caso. Se retiran los fixtures que se devuelven como `origin` (hallazgo §1.3).

### 3.5 Interfaz (backend)
Este cambio no toca la interfaz pública: la portada conserva su estructura y su aspecto. En el admin se usan solo componentes nativos de WordPress (`WP_List_Table` o una tabla `widefat`, `submit_button`, avisos `notice`), sin librerías de UI ni de gráficos. **No se autoriza ninguna dependencia nueva**, coherente con [HV-FE-001] y el ADR 003. El texto "Última actualización: 25 de noviembre de 2026, 10:00" usa `lmd_time()` (ADR 001). En la portada no se muestra la hora de obtención, salvo la línea existente "Datos consolidados a …", que pasa a salir de la fecha de corte del dato.

---

## 4. Alternativas descartadas
| Alternativa | Motivo |
|---|---|
| Scraping de SISMAP, iTICge, OGTIC NORTIC o del portal Joomla de transparencia | Sin permiso ni términos verificados; se rompe en cuanto cambia el HTML; riesgo legal e institucional; viola el principio de fuente oficial reutilizable. **Descartada** |
| Consultar las fuentes desde el navegador (fetch o iframe a datos.gob.do, DIGEIG o DGCP) | Añade terceros del lado del navegador (ADR 003, CA-10), expone la IP del ciudadano y depende de CORS. **Descartada** |
| Consultar la fuente remota en cada render, con caché corta | Una caída de la fuente retrasa la portada hasta el timeout y es un vector de amplificación. **Descartada** a favor de cron + último valor bueno |
| URL de fuente libre configurable en el admin | Abre SSRF por configuración y permite publicar datos de hosts no oficiales. **Descartada**: proveedores cerrados en código y lista blanca por constante |
| Guardar el estado en transients | Se pueden expulsar (object cache) y entonces el último valor bueno se pierde. **Descartada**: opción no autoload |
| CPT `lmd_indicador` del ADR 002 como almacén de todo | `[Probable]` Más robusto (revisiones nativas, capacidades), pero su tamaño (L) no encaja con los 6 a 8 datos de esta rama ni con la instrucción de la CEO de no añadir estructura. **Aplazada**: el contrato `lmd_dato()` se define para que en el futuro pueda leer de `lmd_indicador` sin tocar las plantillas |
| Sindicar noticias del sitio actual `lmd.gob.do` por RSS o REST | El portal nuevo sustituye a ese sitio; sindicar duplicaría el contenido y el SEO. **Descartada**: se migran las entradas |

---

## 5. Contratos

### 5.1 Funciones internas (PHP, solo firmas)
| Firma | Comportamiento |
|---|---|
| `lmd_dato( string $id ): array` | Devuelve el objeto `Dato` (§5.3). No hace ninguna llamada remota. `$id` debe estar en el registro (por ejemplo `municipios`, `distritos`, `gobiernos_locales`, `indice_transparencia`, `proyectos_financiados`, `sello_cumplimiento`) |
| `lmd_datos_registro(): array` | Registro cerrado: `id`, campo manual de `lmd_home_content`, proveedor permitido, tipo (`entero`, `porcentaje`, `texto`), rango `[min, max]`, variación máxima permitida (%), intervalo por defecto |
| `lmd_datos_actualizar( string $id, string $origen ): array\|WP_Error` | `$origen` ∈ `cron`, `manual_admin`. Candado de 120 s. Devuelve el `Dato` actualizado o `WP_Error` con un código de §5.4 |
| `lmd_datos_proveedor_fetch( string $proveedor, array $args ): array\|WP_Error` | `wp_safe_remote_get` con los límites de §6. Devuelve `{valor, fecha_corte, fuente{nombre,url}}` |

### 5.2 Acción de administración "Actualizar ahora"
- `POST /wp-admin/admin-post.php` con `action=lmd_datos_actualizar`, campos `dato` (id del registro o `todos`) y `_wpnonce` (`lmd_datos_actualizar`).
- Requiere `current_user_can('manage_options')` y `check_admin_referer`.
- Responde con una redirección 303 a la página "Fuentes de datos" y `?lmd_resultado=<codigo>` (código de la lista blanca, nunca un mensaje crudo).

Errores:

| Código | Cuándo |
|---|---|
| `403` | Sin capacidad o con nonce inválido (`wp_die`) |
| `lmd_dato_desconocido` | `dato` fuera del registro |
| `lmd_frecuencia` | Más de 1 solicitud por minuto por dato |
| `lmd_fuente_no_disponible` | Red, timeout o respuesta que no es 2xx |
| `lmd_respuesta_invalida` | JSON o CSV mal formado, tipo de contenido inesperado o tamaño superado |
| `lmd_fuera_de_rango` | El valor queda fuera del rango del registro |
| `lmd_revision_requerida` | La variación supera el máximo respecto al último valor bueno |

No se crea ningún endpoint REST público nuevo. Si en el futuro el admin necesita AJAX, la ruta `lmd/v1/datos/estado` exigirá `manage_options`.

### 5.3 Esquema `Dato` (JSON Schema, resumen)
```json
{
  "type": "object",
  "required": ["id", "modo", "valor", "origen", "verificado", "estado"],
  "properties": {
    "id": {"type": "string", "pattern": "^[a-z_]{3,40}$"},
    "modo": {"enum": ["manual", "automatico", "automatico_con_respaldo"]},
    "valor": {"type": ["string", "null"], "maxLength": 40},
    "origen": {"enum": ["manual", "automatico", "derivado", "ninguno"]},
    "fuente": {"type": ["object", "null"], "properties": {"nombre": {"type": "string"}, "url": {"type": "string", "format": "uri"}}},
    "fecha_corte": {"type": ["string", "null"], "format": "date"},
    "obtenido_en": {"type": ["string", "null"], "format": "date-time"},
    "estado": {"enum": ["vigente", "desactualizado", "caducado", "error", "revision_requerida", "sin_fuente"]},
    "verificado": {"type": "boolean"},
    "editado_por": {"type": ["integer", "null"]},
    "editado_en": {"type": ["string", "null"], "format": "date-time"}
  },
  "additionalProperties": false
}
```

### 5.4 Opciones nuevas (sin tablas ni SQL)
- `lmd_datos_config`: `{ <id>: {modo, proveedor, intervalo_s, respaldo_manual: bool} }`, saneada contra el registro.
- `lmd_datos_estado`: `{ <id>: {valor_auto, fecha_corte, fuente, obtenido_en, estado, ultimo_error_codigo, intentos, historial: [máx. 10 × {valor, origen, user_id, fecha}]} }`.
- `lmd_datos_manual_meta`: `{ <id>: {fuente_nombre, fuente_url, fecha_corte, editado_por, editado_en} }`. El valor manual sigue en `lmd_home_content`. Un `update_option_lmd_home_content` registra quién y cuándo editó los campos gestionados.
- Todas con `autoload = no`.
- Desinstalación y reversión: borrar las tres opciones devuelve la portada al comportamiento actual (lectura de `lmd_home_content`).

---

## 6. Seguridad
- **SSRF:** `wp_safe_remote_get`. Host en la lista blanca `LMD_DATOS_HOSTS` (constante en `wp-config.php`; por defecto `municipalidadentusmanos.gob.do`, `transparencia.digeig.gob.do`, `datos.gob.do`, `datosabiertos.dgcp.gob.do`). Solo `https` con `sslverify` activo. `redirection` = 0 o 1, y el destino se vuelve a comprobar contra la lista. Nunca se usa una URL que venga del admin o de la propia respuesta.
- **Límites:** `timeout` 5 s (lote) o 4 s (METM), `limit_response_size` de 1 MB para JSON y 2 MB para CSV. Se comprueba `Content-Type`. Parser estricto: `json_decode` con `JSON_THROW_ON_ERROR` y profundidad máxima; CSV con columnas esperadas por nombre y cero ejecución de fórmulas. El valor se sanea a escalar y se valida por rango.
- **Integridad del dato:** rango por dato (por ejemplo municipios 150 a 200, distritos 200 a 300, índice 0 a 100). Una variación mayor que el umbral (por ejemplo 5 % en conteos territoriales) pasa a `revision_requerida` y necesita aprobación manual antes de publicarse.
- **Secretos:** solo el token de METM, leído de una constante con `lmd_get_secret()`. Se envía solo en `Authorization: Bearer` y nunca se registra. Hay que retirar la lectura de `get_option('lmd_directory_api_key')` y la cabecera `X-API-Key` (decisión del 2026-11-22). Las demás fuentes no llevan credenciales.
- **Registro:** `lmd_log()` con el contexto de la lista blanca del ADR 002 (`codigo`, `proveedor`, `http_status`, `latencia_ms`, `bytes`). Nunca se registra la URL completa, el cuerpo de la respuesta ni las cabeceras.
- **Autorización:**
  - `manage_options` para cambiar el modo y el proveedor, y para "Actualizar ahora".
  - `edit_theme_options` (como hoy) para los valores manuales.
  - Nonce en cada escritura (`admin-post`), `wp_unslash` y saneamiento contra el registro.
- **Salida:** `esc_html` y `esc_url` como hoy. El valor remoto nunca se imprime como HTML.
- **Privacidad:** no se guardan datos personales. Si una fuente trae nombres de personas (directorio de responsables de acceso a la información), no se usa.
- **Gobernanza Nivel 3:** activar el cron del sistema en producción, definir `LMD_DATOS_HOSTS` y el token en `wp-config.php` de producción y cualquier convenio con las instituciones los decide la CEO o TIC. Coste previsto: $0 en licencias. El tiempo de desarrollo está en la §7.

---

## 7. Plan de implementación (por fases; cada fase con spec y aprobación)

| Fase | Tarea | Rol | Esfuerzo | Valor / riesgo |
|---|---|---|---|---|
| **0. Requisito previo** | Portar a esta rama el endurecimiento del cliente METM del ADR 002/004: sin fixtures como `origin`, token solo por constante y solo Bearer, hosts METM en `https`, `limit_response_size`, sin `delete_transient` en cada petición, circuit breaker | backend-dev | M | Alto / bajo. Elimina un dato simulado presentado como oficial |
| 0 | Sellos: CPT `certificacion` no público y filtro de vigencia (ADR 002 §5.4), sin automatizar | backend-dev | S-M | Alto / bajo |
| **1. Capa de dato gestionado (solo manual)** | Registro `lmd_datos_registro()`, `lmd_dato()`, metadatos de fuente, fecha de corte y autoría; regla "verificado" para las etiquetas de aval; página "Fuentes de datos" de solo lectura con estado | backend-dev | M | Alto / bajo. Sin llamadas remotas; resuelve los pendientes de cifras con traza |
| 1 | Ajustar `section-stats.php`, `section-transparency.php` y `section-directory-sig.php` para leer `lmd_dato()` y ocultar la etiqueta de aval si no está verificado (sin cambio visual con datos verificados) | frontend-dev | S | — |
| **2. Primer automático: METM** | Proveedor `metm_conteo_tipo` (municipios, distritos) + `derivado_suma` (393), modo `automatico_con_respaldo`, cron de 24 h, botón "Actualizar ahora", avisos, prueba de Salud del sitio | backend-dev | M | Alto / medio. **Condicionado** a que METM confirme un conteo filtrable por tipo (P2) |
| **3. DIGEIG** | Proveedor `digeig_evaluacion_csv` (cifra 3 y sello de cumplimiento), cron semanal, en modo `manual` con contraste automático hasta comprobar que el conjunto se actualiza a tiempo | backend-dev | M | Medio / medio. Depende de la estructura real del CSV (verificar en el entorno aislado) |
| 3 | Verificador de enlaces de los 4 accesos de transparencia y de los enlaces del panel (semanal, solo hosts de la lista) | backend-dev | S | Medio / bajo |
| **4. Opcional** | DGCP (procesos de la LMD) en la página Transparencia; `datos.gob.do` (conjuntos de la LMD); agenda como CPT con caducidad | backend-dev, frontend-dev | M-L | Medio; cambia la estructura: requiere decisión de la CEO |
| Todas | Pruebas: `pre_http_request` simulando 2xx, 4xx, 5xx, timeout, tamaño excedido, redirección a otro host, JSON inválido, CSV con columnas cambiadas, salto anómalo y fuera de rango; `lmd_dato()` en los tres modos; nonce y capacidad; 0 llamadas remotas al renderizar la portada; `php -l`; README y versión | qa-engineer | M | — |
| Todas | `npx modern-web-guidance@latest legacy-scan .` sobre los archivos de admin tocados (solo si se añade JS) | qa-engineer | S | — |

No se automatiza: cifra 4 (proyectos), agenda (hasta que exista el CPT), teléfonos y datos institucionales, presupuesto, sellos NORTIC, SISMAP e iTICge.

---

## 8. Riesgos y consecuencias
| Riesgo o consecuencia | Certeza | Mitigación |
|---|---|---|
| (+) Cifras territoriales siempre alineadas con METM, con traza de fuente y fecha, y sin datos inventados en la portada | `[Probable]` | — |
| (+) La persona editora ve en un solo lugar qué dato es manual, cuál es automático y cuándo se actualizó | `[Seguro]` | — |
| METM no ofrece un conteo por tipo, o sus totales no coinciden con la ONE (por ejemplo 157 frente a 158 por el DN) | `[Probable]` | Modo con respaldo manual; regla explícita de qué se cuenta; aviso de diferencia |
| El CSV de la DIGEIG cambia de columnas o de URL sin aviso | `[Probable]` | Parser por nombre de columna, `revision_requerida` y modo manual por defecto |
| WP-Cron no se dispara si hay poco tráfico o caché de página completa | `[Seguro]` | Cron del sistema en producción (Nivel 3); el "desactualizado" visible en el admin |
| Que alguien confunda "automático" con "verificado por la institución" | `[Probable]` | La etiqueta de aval exige fuente y fecha de corte; la fuente se muestra en el admin y, si la CEO lo decide, junto a la cifra |
| La rama sigue con el cliente METM sin endurecer si se salta la fase 0 | `[Seguro]` | La fase 0 es requisito bloqueante de la fase 2 |
| (-) Más superficie: 3 opciones, 1 evento cron, 1 página de admin, 2 a 3 proveedores | `[Seguro]` | Registro cerrado y pruebas con `pre_http_request` |
| Términos de uso de las fuentes no verificados (licencia de datos.gob.do, del conjunto de la DIGEIG y de la DGCP según terceros) | `[Especulando]` | Confirmar por escrito antes de la fase 3 (P3) |
| Nota de implementación Fase 0 (2026-11-25): la búsqueda pública de entidades podía llenar `wp_options` y multiplicar llamadas a METM variando `q` o `page` (revisión final I-3) | `[Seguro]` | Cerrado en la Fase 0: `page` <= 100, `q` normalizada y de 2 o más caracteres, límite de 20 consultas nuevas por minuto y cliente (120 global, huella HMAC de la IP) con 429 y `Retry-After`, copia antigua solo con resultados. Ver [[Fix - fase-0-conector-directorio-adr-008]] |

---

## 9. Preguntas abiertas para la CEO
1. **P1. Fuentes autorizadas:** ¿qué institución es la fuente oficial de cada cifra? Propuesta: municipios y distritos de METM con respaldo de la ONE; índice de transparencia de la DIGEIG; proyectos financiados del área interna que se designe.
2. **P2. METM:** ¿puede el equipo de METM confirmar, o añadir, un conteo de entidades por tipo (ayuntamiento o junta) y decir qué contar como "municipio" (¿el DN incluido?)? ¿Hay SLA o un contacto técnico?
3. **P3. Convenios y términos:** ¿hace falta un acuerdo o una comunicación formal con la DIGEIG u OGTIC para reutilizar sus conjuntos de datos en la portada? ¿Hay términos de uso escritos de datos.gob.do?
4. **P4. Datos sin fuente:** mientras no haya fuente, ¿se publican las cifras actuales (98.4 %, +1,420, "A+") sin la etiqueta de aval, o se ocultan? Recomendación: ocultar "A+" y "98.4 %" (no coinciden con la DIGEIG) y mostrar el puntaje oficial con su mes.
5. **P5. Responsables:** ¿quién mantiene cada dato manual y con qué frecuencia? Propuesta: Comunicaciones (agenda, teléfonos, carrusel), la OAI (transparencia y sellos), Planificación (proyectos financiados), TIC (cron, constantes, METM).
6. **P6. Mostrar la fuente al público:** ¿la portada muestra "Fuente: …, corte: …" bajo cada cifra o solo en la página Transparencia?
7. **P7. Alcance:** ¿se aprueba solo la fase 0 + 1 + 2 (sin cambiar la estructura) y se deja la fase 4 (DGCP, datos.gob.do, CPT de agenda) para una decisión posterior?
8. **P8. Texto del visor SIG:** ¿se cambia "393 Territorios Mapeados" por "393 gobiernos locales" (158 + 235, según el SISMAP) o el visor SIG tiene otro conteo propio?

### Supuestos
- El portal nuevo sustituirá a `lmd.gob.do` y las noticias se migran, no se sindican.
- Producción permitirá peticiones salientes HTTPS a los hosts de la lista blanca (a confirmar con TIC).
- No hay presupuesto para servicios de pago. Todas las fuentes propuestas son gratuitas.

---

## 10. Referencias (consulta 2026-11-25; verificación por buscador, sin invocar endpoints)
- ONE, informe general del X Censo 2022 (158 municipios, 235 distritos municipales): https://www.one.gob.do/media/atbcumc0/informe-general-xcnpv-completo.pdf
- ONE, División Territorial 2021 (157 municipios + DN, 235 DM, códigos): https://www.one.gob.do/media/zsrmjfzp/divisi%C3%B3n-territorial-2021.pdf
- ONE, shapefiles: https://www.one.gob.do/informaciones-cartograficas/shapefiles
- SISMAP Municipal: https://www.sismap.gob.do/Municipal/Home · Informe de marzo 2025 (393 gobiernos locales): https://www.sismap.gob.do/Municipal/uploads/Informes/Informe%20SISMAP%20Marzo%202025.pdf
- DIGEIG, organización en datos.gob.do (Evaluación de Subportales de Transparencia 2017-2022): https://datos.gob.do/organization/digeig
- DIGEIG, portal de datos abiertos (Evaluación de Divisiones de Transparencia 2017-2025): https://transparencia.digeig.gob.do/organization/digeig
- DIGEIG, informes del Índice de Transparencia Estandarizado: https://digeig.gob.do/transparencia/oficina-de-libre-acceso-a-la-informacion-oai/indice-de-transparencia-estandarizado/reporte-de-indice-de-transparencia-estandarizado-evaluaciones-portal-de-transparencia/
- DIGEIG, resultados del 2.º trimestre de 2026: https://digeig.gob.do/noticias/93-de-las-instituciones-publicas-estan-en-cumplimiento-en-los-portales-de-transparencia-durante-el-segundo-trimestre-de-2026/
- LMD, 100 puntos en transparencia (DIGEIG): https://lmd.gob.do/lmd-que-preside-victor-daza-logra-100-puntos-en-transparencia-de-los-portales-web-institucionales/ · Portal de transparencia (Joomla): https://lmd.gob.do/transparencia/
- Portal de Datos Abiertos RD: https://datos.gob.do/ · perfil de terceros de la API CKAN (base `/api/3/action`, no oficial): https://github.com/api-evangelist/datos-gob-do
- DGCP, documentación de la API de datos abiertos: https://datosabiertos.dgcp.gob.do/datos-abiertos/apidgcp/docs · Registro OCDS (actualización diaria): https://data.open-contracting.org/en/publication/22
- DIGEPRES en datos.gob.do (ejecución presupuestaria institucional, ODbL): https://datos.gob.do/organization/direccion-general-de-presupuesto-digepres · Dashboard de gobiernos locales (noticia): https://presidencia.gob.do/noticias/digepres-presenta-nueva-herramienta-para-transparentar-ejecucion-presupuestaria-de
- OGTIC, sellos NORTIC: https://ogtic.gob.do/categoria/noticias/sellos-nortic-sinonimo-de-calidad-y-transparencia-en-el-estado-dominicano · Ejemplo de verificación y suspensión del sello digital (Defensor del Pueblo): https://defensordelpueblo.gob.do/transparencia-reporte-de-evaluacion-estandarizado/
- iTICge: https://www.iticge.gob.do/
- METM: API M2M `municipalidades/v1`, según [[Decision - Token METM y Actualizador 2026-11-22]] (documentación del servicio, no pública)

No verificado: la licencia de `datos.gob.do`, la estructura de columnas del CSV de la DIGEIG, las rutas exactas y el filtro por unidad de compra de la API de la DGCP, el conteo por tipo en METM y la URL de verificación NORTIC de la LMD.
