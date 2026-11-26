---
tags: [METM, adr]
estado: aprobado
fecha: 2026-11-26
fecha_aprobacion: 2026-11-26
version_objetivo: 4.5.0
---
# ADR 001 - sismap-sync-mensual-y-tabla-ranking

Proyecto: [[Proyectos/METM/METM]] · Antecedentes: [[Proyectos/METM/Fixes/Fix - sismap-tres-metricas]], [[Proyectos/METM/QA/QA - sismap-card-tres-metricas]], [[SISMAP]] (Arquitectura V2, 12-Integraciones)

Base de código analizada: rama `Development`, v4.4.2, commit `f4b703c`. Estado: **aprobado por el dueño el 2026-11-26** con las decisiones de la sección 0, ya incorporadas en todo el documento.

**Diagnóstico.** [Seguro] Hoy el ranking SISMAP vive en transients de 48 h (`metm_sismap_ranking_ayuntamientos|juntas`) refrescados por un cron diario, y el histórico "Sostenibilidad SISMAP" vive aparte, en un repeater ACF trimestral cargado a mano por entidad. Ninguno de los dos aguanta un ciclo mensual automatizado ni sirve como índice. Decisión: tres tablas propias (snapshots, filas y vínculos entidad-organismo) como fuente de verdad, histórico completo sin borrado, importación del repeater legado como snapshots `historico_importado`, vínculo persistente `post_id` a `sismap_organismo_id` con detección de conflictos, y un comprobador horario que decide si ya toca sincronizar el día N del mes. La configuración vive en una única página "Ajustes del Sitio" con pestañas, de la que SISMAP Ranking es la primera.

---

## 0. Decisiones del dueño (2026-11-26)

| ID | Decisión del dueño | Efecto en el diseño | Sección |
|---|---|---|---|
| P1 | Día 1, 03:00 (hora del sitio), rango 1-28 | Valores por defecto confirmados | 2.3, 2.4 |
| Menú | No crear un submenú "SISMAP Ranking" aislado. Una sola opción de menú con pestañas, ampliable por registro | Página `Ajustes del Sitio` (`metm-ajustes-sitio`) con registro de pestañas por filtro; SISMAP Ranking es la primera pestaña | 2.4 |
| P2 | Conservar todo el histórico, sin retención ni borrado automático. Considerar el histórico ya existente y mejorar el gráfico "Sostenibilidad SISMAP" | Se elimina `retention_months` y `purge()`. Importación del repeater ACF `sostenibilidad_sismap` como snapshots `origen = historico_importado`. Servicio de histórico con fallback al legado y contrato de datos para el gráfico | 2.1, 2.7, 2.8, 5.5 |
| P3 | Registrar `sismap_nombre_oficial` por código. Sin campo "excluir del ranking" por ahora | `acf_add_local_field_group` en `acf/init` (ACF Pro 5.12.3). `sismap_excluir` queda en Pendientes | 2.2, 13 |
| P4 | Vínculo persistente `post_id` a organismo SISMAP desde ya, con verificación de consistencia. Clave territorial independiente del `post_id` a largo plazo | Tabla dedicada `metm_sismap_vinculo`. El matching por nombre solo se usa para entidades sin vínculo. Los cambios de nombre o de ID generan conflicto visible en el admin. Columna `territorio_clave` nullable, sin uso como clave todavía (Pendiente) | 2.2, 2.1 |
| P5 | Aviso persistente en el admin (solo `manage_options`, descartable, se limpia al sincronizar con éxito). Sin correo | Opción `metm_sismap_alert` y `admin_notices` | 2.9 |
| P6 | Con `DISABLE_WP_CRON`, "Sincronizar ahora" espera al cron del sistema si no supone riesgo de seguridad | Validado sin riesgo adicional (2.3.1). No se llama a `spawn_cron()` con la constante activa. Guía de cron del sistema seguro | 2.3.1, 2.4 |
| P7 | El filtro de ranking en la búsqueda avanzada queda fuera de alcance, registrado como pendiente | `query_post_ids()` se entrega con contrato y tests. Pendiente PEND-01 aquí y en [[Proyectos/METM/METM]] | 4.1, 5.3, 13 |

Aclaración pedida por el dueño (P6): [Seguro] WP-Cron **no es más rápido**. La descarga y el cruce cuestan lo mismo (unos 15-30 s por los dos tipos) se ejecuten donde se ejecuten. La diferencia es que ese trabajo ocurre fuera de la petición del visitante o del administrador, en una petición de cron aparte, así que nadie espera a que termine.

---

## 1. Contexto

### 1.1 Requisitos del dueño cubiertos
| ID | Requisito | Sección |
|---|---|---|
| R1 | Sincronizar una vez al mes (por defecto el día 1 a las 03:00), configurable desde el admin: activar o desactivar, día, hora, "Sincronizar ahora" y estado de la última ejecución | 2.3, 2.4, 5.1 |
| R2 | Tabla propia preparada para un futuro filtro de ranking y matching guardado con override manual y vínculo persistente | 2.1, 2.2, 4, 5.3 |
| R3 | Datos de 35 días o más, independientes de las visitas, sin descargas en página, stale-while-revalidate, calentamiento y migración | 2.5, 2.6, 9 |
| R4 | Riesgos, plan por rol, criterios de aceptación, migración, rollback y alcance | 7, 8, 9, 10, 11 |
| R5 | Histórico completo, importación del histórico legado y gráfico "Sostenibilidad SISMAP" mejorado | 2.7, 2.8, 5.5 |
| R6 | Página única de ajustes de cara al frontend, ampliable por pestañas | 2.4, 5.1 |

### 1.2 Restricciones heredadas ya aprobadas (se mantienen)
- La página nunca descarga de SISMAP. La descarga solo ocurre en segundo plano con timeout de 30 s (`CRON_TIMEOUT`).
- `sslverify` solo se puede desactivar en `local` o `development` (`resolve_ssl_verify`).
- Hay un lock por tipo y el `error_log` sale sanitizado (`fail_sync` reemplaza cualquier `esquema://...` por `[url]`).
- Las acciones de admin exigen nonce y `manage_options`.
- Matching estricto (rondas 3-7): `find_entity_in_ranking`, `NAME_ALIASES_*`, calificador entre paréntesis y contexto simétrico. Ante la duda, null es mejor que un dato ajeno.
- Guardia contra conteos anómalos: no se reemplaza un ranking válido si el nuevo tiene menos del 50 % de las filas del anterior.

### 1.3 Hechos verificados en el código y en los datos
- [Seguro] Menú admin actual (`inc/metm-admin-menu.php`): `add_menu_page('METM', ..., 'manage_options', METM_ADMIN_MENU_SLUG = 'metm-admin', ..., 'dashicons-admin-generic', 58)` en `admin_menu` prioridad 5, submenú "General" (dashboard Bento) y cinco submenús registrados por cada módulo en su archivo: `inc/media-sanitizer.php`, `inc/reindex-tools.php`, `inc/export-consent-log.php`, `inc/theme-setup-wizard.php` e `inc/theme-github-updater.php` (`metm-theme-github-updater`). El dashboard pinta cinco `article.metm-module-card` fijos y el texto "5 Herramientas Activas" (línea 178).
- [Seguro] No hay `register_setting`, `add_options_page`, `add_theme_page`, `acf_add_options_page` ni páginas de opciones ACF en BD. Un test (`tests/test-github-token-security.php`) prohíbe `register_setting` para el token. El patrón de formularios es un handler puro con `current_user_can` y `wp_verify_nonce` (`metm_theme_github_handle_token_request`).
- [Seguro] Patrón de tablas propias: `inc/export-consent-log.php` (`dbDelta` en `admin_init`, protegido por la opción de versión). Prefijo local `rdmetm_`.
- [Seguro] ACF: **ACF Pro 5.12.3** y ACF Extended 0.9.2.8. Todos los grupos de campos viven en la BD (no hay `acf-json` ni `acf_add_local_field_group` en el tema). Por eso `acf/include_fields` (ACF 6.1+) no está disponible y el registro por código va en `acf/init`.
- [Seguro] La búsqueda avanzada (`page-search-filter.php`, AJAX `buscar_informacion`, `get_filter_results`) tiene ramas excluyentes y cachea resultados 1 h en `metm_filter_res_<md5(filtros)>`.
- [Seguro] Volumen SISMAP actual: 112 ayuntamientos y 55 juntas, frente a 158 y 235 entidades publicadas.
- [Seguro] El campo `sismap_nombre_oficial` se lee en `get_entity_data` pero no existe ni en código ni en `local.sql`.

### 1.4 Histórico existente "Sostenibilidad SISMAP" (hallazgos)
- [Seguro] **Dónde vive**: repeater ACF `sostenibilidad_sismap` en post meta de cada entidad, en dos grupos de BD: "Ayuntamientos" (`group_62bf3e7881afc`, campo `field_62c473d346604`) y "Junta municipal" (`group_62c7072600910`, campo `field_62c7072605b92`). Subcampos: `mes` (select, valores `enero`...`diciembre` en minúscula), `ano` (texto libre, obligatorio) y `puntuacion` (número, sufijo `%`). Meta en BD: `sostenibilidad_sismap` (conteo) y `sostenibilidad_sismap_<i>_mes|ano|puntuacion`.
- [Seguro] **Consumo actual**: `parts/single-ayuntamiento.php` (~1693-1735) y `parts/single-junta-municipal.php` (~2045-2084) recorren el repeater con `have_rows`, arman `categories = ucfirst("<mes> <ano>")` y `series = [puntuacion]`, y los pasan por `set_query_var` a `assets/function/enqueue-scripts.php` (claves `sostenibilidadSismap.categories|series` de `metmFooterChartsData`). El gráfico es ApexCharts de área con una sola serie, `yaxis 10-100` y tooltip desactivado, en `assets/js/metm-footer-charts.js`. **Ese JS se genera** desde `scripts/build-footer-modules.cjs` (línea 444): el cambio se hace en el generador.
- [Seguro] **Formato y granularidad**: trimestral (marzo, junio, septiembre, diciembre), una sola métrica (`puntuacion`), sin posición, sin gestión interna ni servicios y sin total de organismos. Ejemplo: post 87, 18 puntos de septiembre 2021 (77.89) a diciembre 2025 (40.4).
- [Seguro] **Cobertura en `local.sql`**: 2.731 filas `sostenibilidad_sismap` con al menos un punto, contando revisiones. [Probable] Unas 392 corresponden a entidades (IDs hasta 3931; el resto son revisiones con IDs de 4270 en adelante), lo que cuadra con las 393 publicadas (158 + 235). Los ayuntamientos tienen habitualmente 18 puntos (2021-09 a 2025-12) y las juntas 6, 12, 14 o 16 (por ejemplo, la junta 2435 tiene 6 puntos de 2024-09 a 2025-12). El último periodo cargado es 2025-12.
- [Seguro] Hay valores `0.00` (junta 2435, de 2025-03 a 2025-12). [Probable] Significan "no evaluado" y no una nota real, pero el gráfico actual los muestra (recortados por `yaxis.min = 10`).
- [Probable] `puntuacion` equivale al **Promedio General** de SISMAP del corte trimestral. Se importa en `promedio_general`.

### 1.5 Identificador de organismo SISMAP (hallazgo P4)
- [Seguro] En la descarga real de `RankingConbinado` hecha en esta misma sesión (scratchpad `dl481/r17.html` y `dl481/r16.html`), **todas las filas traen el ID**: 112 de 112 en ayuntamientos y 55 de 55 en juntas. El ID aparece dos veces en la misma fila y con el mismo valor: `/Municipal/OrganismoEvidenciasMunicipales/id/<n>` (celda Gestión Interna) y `/Municipal/OrganismoEvidenciasServicio/id/<n>` (celda Servicios). Ejemplo: Ayuntamiento de Altamira, `21202`, 91.35 / 87.40 / 95.30.
- [Seguro] Altamira conserva `21202` en las 12 descargas guardadas en el scratchpad de esta sesión. Eso solo demuestra estabilidad dentro del mismo día.
- [Especulando] Que el ID se mantenga entre meses sigue sin verificarse. Lo confirma el propio diseño (2.2): cualquier cambio queda como conflicto visible y nunca se reasigna en silencio.
- Limitación: este rol no tiene shell, así que no se pudo repetir la descarga con curl nuevo (TLS verificado, timeout de 60 s o más, carpeta vacía). Queda como tarea T0 de backend-dev (sección 7).

---

## 2. Decisión

### 2.1 Almacenamiento: tres tablas propias y un puntero en una opción
Recomendación: **sí a la tabla**. Comparativa en la sección 4.

**Tabla A: `{$wpdb->prefix}metm_sismap_snapshot`.** Registra cada ejecución, incluidas las fallidas, y cada periodo importado del legado.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT(20) UNSIGNED AUTO_INCREMENT | PK |
| tipo | VARCHAR(12) NOT NULL | `ayuntamiento` \| `junta` |
| periodo | CHAR(7) NOT NULL | `YYYY-MM` en la zona horaria del sitio (`wp_timezone()`) |
| origen | VARCHAR(20) NOT NULL DEFAULT 'sismap' | `sismap` (descargado) \| `historico_importado` (repeater ACF legado) |
| fuente | VARCHAR(64) NOT NULL DEFAULT '' | `RankingConbinado:17` / `RankingConbinado:16` o `acf:sostenibilidad_sismap` |
| status | VARCHAR(12) NOT NULL | `en_curso` \| `ok` \| `error` \| `rechazado` (conteo anómalo) |
| trigger_source | VARCHAR(14) NOT NULL | `programado` \| `manual` \| `catchup` \| `calentamiento` \| `migracion` \| `importacion` |
| started_at / finished_at | DATETIME (UTC) | `current_time('mysql', true)` |
| rows_count | SMALLINT UNSIGNED DEFAULT 0 | filas parseadas (`total_organismos`) o entidades importadas en el periodo |
| matched_count / conflicts_count | SMALLINT UNSIGNED DEFAULT 0 | resultado del cruce |
| content_hash | CHAR(64) DEFAULT '' | sha256 de las filas normalizadas ("sin cambios respecto al anterior") |
| matcher_version | SMALLINT UNSIGNED | versión del algoritmo de matching |
| error_msg | VARCHAR(255) DEFAULT '' | sanitizado con la lógica de `fail_sync` |
| user_id | BIGINT(20) UNSIGNED NULL | quién pulsó "Sincronizar ahora" o "Reimportar histórico" |
| http_ms | INT UNSIGNED NULL | duración de la descarga |

Índices: `PRIMARY KEY (id)`, `KEY idx_tipo_origen_status (tipo, origen, status, id)`, `KEY idx_tipo_periodo (tipo, periodo)`.

Reglas de `origen = historico_importado`:
- Nunca es el puntero vigente, no cuenta para `is_due` (el "último ok" filtra `origen = 'sismap'`), no participa en la guardia del 50 % y `query_post_ids()` lo ignora.
- Hay un snapshot por `(tipo, periodo)` importado. La importación hace upsert idempotente, así que no se duplica.

**Tabla B: `{$wpdb->prefix}metm_sismap_ranking`.** Una fila por fila de SISMAP y snapshot (incluidas las filas sin entidad) o una fila por entidad y periodo importado.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT(20) UNSIGNED AUTO_INCREMENT | PK |
| snapshot_id | BIGINT(20) UNSIGNED NOT NULL | referencia a A.id (FK lógica) |
| posicion | SMALLINT UNSIGNED NULL | puesto oficial dentro del tipo. NULL en filas importadas (el legado no tiene posición y no se calcula con cobertura parcial) |
| nombre | VARCHAR(191) NOT NULL | nombre SISMAP, o título del post en filas importadas |
| nombre_normalizado | VARCHAR(191) NOT NULL | `normalize_name()` |
| sismap_organismo_id | INT UNSIGNED NULL | extraído de `sismap_url` (`/id/(\d+)`). NULL en filas importadas |
| promedio_general / gestion_interna / servicios | DECIMAL(5,2) NULL | 0-100 o NULL. En las importadas solo `promedio_general` |
| color_label | VARCHAR(20) DEFAULT '' | |
| sismap_url / color_icon | VARCHAR(255) DEFAULT '' | pasados por `sanitize_sismap_url` |
| post_id | BIGINT(20) UNSIGNED NULL | entidad del sitio. NULL = sin entidad o conflicto |
| match_method | VARCHAR(12) NOT NULL DEFAULT 'ninguno' | `manual` \| `vinculo` \| `exacto` \| `alias` \| `cabeza` \| `legado` \| `conflicto` \| `ninguno` |

Índices:
- `PRIMARY KEY (id)`
- `UNIQUE KEY uq_snapshot_post (snapshot_id, post_id)`: lectura de la card en O(1), una fila por entidad y snapshot (MySQL admite varios NULL).
- `KEY idx_snapshot_pos (snapshot_id, posicion)` y `KEY idx_snapshot_prom (snapshot_id, promedio_general)`: orden y rango del filtro futuro.
- `KEY idx_post_snapshot (post_id, snapshot_id)`: histórico por entidad (gráfico).
- `KEY idx_organismo (sismap_organismo_id)`.

**Tabla C (nueva, P4): `{$wpdb->prefix}metm_sismap_vinculo`.** Es la relación persistente entre una entidad del sitio y un organismo SISMAP. Va en una tabla dedicada y no como columna de B porque el vínculo dura más que cualquier snapshot, tiene estado propio (conflicto, revisión) y tiene que admitir una clave territorial futura.

| Columna | Tipo | Notas |
|---|---|---|
| id | BIGINT(20) UNSIGNED AUTO_INCREMENT | PK |
| tipo | VARCHAR(12) NOT NULL | `ayuntamiento` \| `junta` |
| post_id | BIGINT(20) UNSIGNED NOT NULL | entidad del sitio |
| sismap_organismo_id | INT UNSIGNED NOT NULL | ID de organismo SISMAP |
| nombre_sismap | VARCHAR(191) NOT NULL | último nombre SISMAP confirmado |
| nombre_normalizado | VARCHAR(191) NOT NULL | |
| origen | VARCHAR(12) NOT NULL | `nombre` (primer cruce automático) \| `manual` (ACF `sismap_nombre_oficial`) \| `admin` (confirmado en la pantalla) |
| estado | VARCHAR(12) NOT NULL DEFAULT 'activo' | `activo` \| `revisar` (dato servido, aviso) \| `conflicto` (dato retenido) \| `revocado` |
| propuesta_organismo_id | INT UNSIGNED NULL | ID nuevo detectado, pendiente de confirmar |
| propuesta_nombre | VARCHAR(191) DEFAULT '' | nombre nuevo detectado |
| conflicto_codigo | VARCHAR(24) DEFAULT '' | `nombre_cambiado` \| `id_cambiado` \| `organismo_duplicado` \| `nombre_apunta_a_otro` |
| first_seen_snapshot_id / last_seen_snapshot_id | BIGINT(20) UNSIGNED NULL | |
| territorio_clave | VARCHAR(32) NULL | informativa. Hoy guarda `codigo_municipal` (ver 2.2.3) y no se usa como clave (PEND-03) |
| updated_by | BIGINT(20) UNSIGNED NULL | usuario que confirmó o revocó |
| created_at / updated_at | DATETIME (UTC) | |

Índices: `PRIMARY KEY (id)`, `UNIQUE KEY uq_tipo_post (tipo, post_id)` y `UNIQUE KEY uq_tipo_organismo (tipo, sismap_organismo_id)` (un organismo, una entidad), además de `KEY idx_estado (estado)`.

**Puntero de publicación.** La opción `metm_sismap_current` (autoload) guarda `{"ayuntamiento": <snapshot_id>, "junta": <snapshot_id>}` y solo apunta a snapshots `origen = sismap`, `status = ok`. Ese `update_option` es lo que publica los datos. Si algo falla, el puntero no se toca.

**Versión de esquema.** `METM_SISMAP_DB_VERSION = 1` (las tres tablas nacen juntas en 4.5.0) y opción `metm_sismap_db_version`. `maybe_install()` se llama en `after_switch_theme`, en `admin_init` y al inicio de toda sincronización o importación. Solo ejecuta `dbDelta` si la versión guardada es distinta. Reglas de `dbDelta`: un campo por línea, `PRIMARY KEY  (id)` con dos espacios, `$wpdb->get_charset_collate()`. Las lecturas de página no hacen `SHOW TABLES`.

**Histórico (P2): se conserva todo.** No existe `retention_months` ni `purge()`. No se borra ningún snapshot `ok`, `error` ni `rechazado`. Volumen: unas 170 filas al mes más unas 3.900 importadas una sola vez, y como mucho unos 576 snapshots de error al año en el peor caso. [Seguro] Es despreciable para MySQL. La única eliminación automática que queda es la de las filas parciales de un snapshot que falla durante su propia ejecución: nunca llegaron a publicarse y no son histórico.

### 2.2 Matching: vínculo persistente, override manual y consistencia

#### 2.2.1 Orden de resolución por entidad en cada sincronización
Se recorren las entidades publicadas (`ayuntamiento` y `junta-municipal`, `fields => ids`). Por cada una:
1. **`manual`**: la entidad tiene ACF `sismap_nombre_oficial` y ese nombre resuelve con `find_entity_in_ranking`. Gana siempre. Crea o actualiza el vínculo con `origen = manual` y `estado = activo`.
2. **`vinculo`**: la entidad tiene un vínculo `activo` o `revisar`. Se busca su `sismap_organismo_id` en el snapshot nuevo y se aplican las reglas de consistencia de 2.2.2.
3. **Por nombre** (`exacto`, `alias` o `cabeza`), solo si no hay vínculo (entidades nuevas o nunca cruzadas). Se usa `build_candidates()` y `find_entity_in_ranking_with_method()`. Si resuelve, se crea el vínculo con `origen = nombre`.
4. Sin resultado: `ninguno`.

Conflictos de unicidad: si dos entidades resuelven la misma fila y ninguna es `manual`, ninguna recibe el dato. La fila queda `post_id NULL` / `match_method = conflicto`. Si el organismo ya está vinculado a otra entidad, no se crea un segundo vínculo y la fila queda con `conflicto_codigo = organismo_duplicado`.

#### 2.2.2 Reglas de consistencia del vínculo (nunca se sobrescribe en silencio)
| Caso detectado en el snapshot nuevo | Dato en la card | Vínculo |
|---|---|---|
| El ID existe y el nombre normalizado no cambió | Se sirve | `activo`; se actualiza `last_seen_snapshot_id` |
| El ID existe, el nombre cambió y el matching por nombre de la entidad no resuelve ninguna fila | Se sirve (el ID es la clave más fuerte) | `revisar`, `conflicto_codigo = nombre_cambiado`, `propuesta_nombre` = nombre nuevo. `nombre_sismap` **no** se sobrescribe hasta que el admin confirme |
| El ID existe, el nombre cambió y el matching por nombre resuelve **otra** fila | **No se sirve** (null antes que dato ajeno) | `conflicto`, `conflicto_codigo = nombre_apunta_a_otro` |
| El ID ya no existe y el matching por nombre resuelve una fila con otro ID | **No se sirve** | `conflicto`, `conflicto_codigo = id_cambiado`, `propuesta_organismo_id` = ID nuevo |
| El ID ya no existe y el nombre no resuelve | Sin fila (entidad ausente este mes) | Se conserva sin cambios; `last_seen_snapshot_id` no avanza |
| La entidad tiene `sismap_nombre_oficial` y resuelve a un ID distinto del vínculo | Se sirve el manual | Se actualiza a `origen = manual` con el ID nuevo; queda registrado en `updated_at` |

Acciones del admin sobre un vínculo (5.1): `link_confirm` acepta la propuesta (nuevo nombre o nuevo ID) y vuelve a `activo` con `origen = admin`. `link_revoke` lo pasa a `revocado`, y la entidad vuelve a cruzarse por nombre en la siguiente sincronización o con "Re-cruzar". Ambas aplican el cambio al snapshot vigente sin descargar nada.

#### 2.2.3 Clave territorial a largo plazo (PEND-03, no se implementa como clave)
- [Seguro] El tema ya maneja tres códigos candidatos:
  - Código de provincia ONE de 2 dígitos (`METM_Territorio_Service::resolve_codigo_oficial`, que consulta term meta, ACF y un catálogo canónico).
  - ACF `codigo_municipal` en los términos de municipio y distrito municipal (grupos "Municipios" y "Distritos municipales"). Hay 393 valores en `local.sql`, por ejemplo `7054`, y lo leen `parts/single-ayuntamiento.php:120` y `parts/single-junta-municipal.php:718`.
  - `rnc_gobierno` (RNC de la institución).
- [Probable] `codigo_municipal` (4 dígitos, serie 7xxx) es un código institucional o presupuestario y no el código territorial ONE de municipio y distrito. [Especulando] Que sea único por entidad está sin verificar.
- Decisión ahora: `territorio_clave` se rellena con `codigo_municipal` del término asociado cuando existe, solo a efectos informativos. La migración a una clave estable independiente del `post_id` (validar unicidad, elegir entre `codigo_municipal`, RNC o un código ONE completo y reindexar `uq_tipo_post`) queda como decisión futura.

#### 2.2.4 Override en caliente y re-cruce
- Hook `acf/save_post` (prioridad 20, solo `ayuntamiento` y `junta-municipal`):
  - Si cambia `sismap_nombre_oficial`, `rematch_post($post_id)` vuelve a resolver la entidad en el snapshot vigente y actualiza el vínculo.
  - Además, `import_legacy_history_for_post($post_id)` reimporta el repeater de esa entidad (2.7).
  - Sin HTTP.
- "Re-cruzar entidades" (acción del admin) y re-cruce automático si `snapshot.matcher_version < MATCHER_VERSION` tras un despliegue con alias nuevos. Respetan los vínculos: solo cruzan por nombre las entidades sin vínculo.

#### 2.2.5 Registro del campo ACF por código (P3)
- Archivo `inc/acf-fields-sismap.php`, enganchado a `acf/init` y protegido con `function_exists('acf_add_local_field_group')`. Grupo local `group_metm_sismap_vinculo` ("SISMAP"), en la barra lateral (`position = side`, `menu_order` alto) y con ubicación `post_type == ayuntamiento` OR `post_type == junta-municipal`.
- Campo `field_metm_sismap_nombre_oficial`, `name = sismap_nombre_oficial`, tipo `text`, `maxlength 191`, no obligatorio. Instrucciones: "Nombre exacto del organismo en el ranking SISMAP. Úsalo solo si el cruce automático falla o es incorrecto."
- [Seguro] Es el primer grupo local del tema y convive con los grupos de BD. ACF lo muestra como no editable desde su UI, que es lo que se busca: queda versionado en el repositorio.
- `sismap_excluir` no se crea (PEND-02).

### 2.3 Programación mensual: comprobador horario idempotente
Opciones evaluadas para "el día N de cada mes" (WP-Cron no tiene recurrencia mensual):

| Opción | Veredicto |
|---|---|
| `cron_schedules` personalizado de unos 30 días | Descartada: deriva (30 días no son un mes) y no respeta "día 1". |
| `wp_schedule_single_event` en el próximo día N, reprogramado al terminar | Descartada como mecanismo único: si el evento se pierde no se recupera, y los reintentos necesitan lógica aparte. |
| **Comprobador recurrente `hourly` que evalúa si toca** | **Elegida.** Es idempotente y se repara solo; el catch-up y los reintentos salen gratis. |

Diseño:
- Hook `metm_sismap_due_check` con recurrencia `hourly`. Al actualizar se elimina el diario heredado `metm_sismap_sync_cron` y se mantiene `metm_sismap_sync_single` para "Sincronizar ahora" y el calentamiento.
- Función pura `METM_Sismap_Scheduler::is_due(DateTimeImmutable $now_local, array $settings, array $state): array{due: bool, reason: string}`. `$state` solo considera snapshots con `origen = sismap`.
  - `enabled = false`: nunca toca, salvo la acción manual.
  - No hay ningún `ok` de origen `sismap` para el tipo: toca ya (`calentamiento`). El histórico importado no cuenta.
  - `objetivo = <año-mes actual>-<day> <hour>:00` en `wp_timezone()`. Toca si `now >= objetivo` y el último `ok` tiene `periodo < año-mes actual`.
  - Catch-up: `trigger_source = catchup` si `now` es más de 24 h posterior al objetivo.
  - Reintentos: tras un `error` o un `rechazado` en el periodo, espera al menos 1 h y hace como mucho `max_attempts_per_period` intentos (24 por defecto). Después se detiene, levanta el aviso `period_exhausted` (2.9) y sigue sirviendo el snapshot anterior.
- Zona horaria: `new DateTimeImmutable('now', wp_timezone())`. Lo persistido va en UTC y se muestra con `wp_date()`. [Seguro] `America/Santo_Domingo` no tiene horario de verano.
- Día permitido: 1-28. Valores por defecto: día 1 a las 03:00 (P1).
- Precisión: [Seguro] WP-Cron se dispara con visitas. Con poco tráfico, la sincronización llega en la primera visita (o en la primera pasada del cron del sistema) posterior a la hora configurada.
- Ejecución: el comprobador toma el lock y llama a `sync_type('ayuntamiento')` y luego a `sync_type('junta')`, con `set_time_limit(2 * 30 + 15)`. Los tipos son independientes.
- Lock: un lock por opción no autoload, `add_option('metm_sismap_lock_<tipo>', time(), '', 'no')`, que es atómico por la clave única `option_name`. Un lock de más de `LOCK_TTL + CRON_TIMEOUT` (90 s) se considera huérfano. Se libera en `finally`.

#### 2.3.1 Cron del sistema y `DISABLE_WP_CRON` (P6): validación de seguridad
- [Seguro] Ejecutar por cron del sistema no añade riesgo, por tres motivos:
  - El cron solo dispara eventos ya programados (`metm_sismap_due_check` y `metm_sismap_sync_single`) con el mismo código y la misma idempotencia de `is_due` y del lock.
  - Los callbacks no leen parámetros de la petición (`$_GET`/`$_POST`) ni reciben argumentos externos.
  - No hay elevación de privilegios: el cron corre sin usuario y ninguna rama del cron comprueba ni concede capacidades.
- [Seguro] `wp-cron.php` sigue siendo accesible por HTTP aunque `DISABLE_WP_CRON` esté activa: la constante solo desactiva el disparo automático en las cargas de página. Que alguien lo solicite desde fuera no puede forzar descargas extra, porque `is_due` no deja sincronizar fuera de plazo y el lock impide ejecuciones paralelas. El peor efecto sería un consumo de CPU equivalente a una petición normal.
- Configuración recomendada en producción (se documenta en el README):
  1. Preferida, por WP-CLI y sin HTTP: `*/5 * * * * cd <ruta-del-sitio> && wp cron event run --due-now --quiet` con el usuario del servidor web, nunca root. Así `wp-cron.php` puede bloquearse en el servidor web (`location = /wp-cron.php { allow 127.0.0.1; deny all; }` en nginx o el equivalente `Require local` en Apache).
  2. Alternativa por HTTP local: `*/5 * * * * curl -fsS --max-time 120 https://<dominio>/wp-cron.php?doing_wp_cron >/dev/null`, limitando `wp-cron.php` a la IP del propio servidor.
  3. Con cualquiera de las dos, definir `define('DISABLE_WP_CRON', true);` en `wp-config.php`.
- "Sincronizar ahora" con `DISABLE_WP_CRON` activa: programa `metm_sismap_sync_single` y **no llama a `spawn_cron()`**, respetando la decisión del administrador del servidor. El aviso es `sync_scheduled_system_cron`: "se ejecutará en la próxima pasada del cron del sistema".
- El admin avisa "WP-Cron parece detenido" si `wp_next_scheduled('metm_sismap_due_check')` lleva más de 2 h vencido.

### 2.4 Ajustes del Sitio: una opción de menú con pestañas registrables
**Decisión (menú).** Se crea un único submenú del menú raíz `METM`: **"Ajustes del Sitio"** (slug `metm-ajustes-sitio`, título de página "METM - Ajustes del Sitio", `manage_options`). Es la página donde vivirán los módulos de configuración orientados al frontend, cada uno como una pestaña. SISMAP Ranking es la primera. El menú `METM` pasa de 6 a 7 ítems y no crece más con los módulos futuros. Las herramientas técnicas existentes (medios, índices, consentimientos, asistente y GitHub) no se tocan: son utilidades de mantenimiento, no ajustes de frontend.

**Integración con el mínimo cambio:**
- `inc/site-settings.php` (nuevo) registra el submenú en `admin_menu` con prioridad 20, para que el menú raíz (prioridad 5) ya exista. Lo carga `functions.php` junto a los demás módulos del admin.
- `inc/metm-admin-menu.php`: solo se añade una card "Ajustes del Sitio" (categoría "Configuración", `dashicons-admin-settings`) que enlaza a la página y lista las pestañas registradas. El contador pasa a "6 Herramientas Activas". El menú raíz no cambia.

**Registro de pestañas (contrato del registry).** Filtro `metm_site_settings_tabs`. Cada módulo añade su pestaña desde su propio archivo:

```json
{
  "type": "object",
  "required": ["slug", "title", "render_callback", "handle_callback"],
  "properties": {
    "slug":            { "type": "string", "pattern": "^[a-z0-9-]{2,32}$", "description": "sismap" },
    "title":           { "type": "string", "description": "SISMAP Ranking" },
    "order":           { "type": "integer", "default": 100, "description": "SISMAP = 10" },
    "capability":      { "type": "string", "default": "manage_options" },
    "render_callback": { "description": "callable(array $context): void; pinta el contenido de la pestaña" },
    "handle_callback": { "description": "callable(array $post): array{code: string, changed: bool}; handler puro, sin exit" },
    "notices":         { "type": "object", "description": "mapa cerrado code => {type: success|error|warning|info, message: string}" }
  },
  "additionalProperties": false
}
```
- `metm_get_site_settings_tabs(): array` aplica el filtro, valida cada entrada (descarta y registra `_doing_it_wrong` si falta una clave, si el slug no cumple el patrón o está duplicado, o si los callbacks no son `callable`) y ordena por `order`.
- Ruta de la página: `admin.php?page=metm-ajustes-sitio&tab=<slug>`. Una pestaña desconocida o sin capacidad cae en la primera permitida.
- Un único router de guardado: `admin_post_metm_site_settings` comprueba capacidad y nonce `metm_site_settings_<slug>` y delega en `handle_callback` de la pestaña. Después hace PRG a `admin.php?page=metm-ajustes-sitio&tab=<slug>&metm_notice=<code>`, y el aviso sale del mapa `notices` de esa pestaña. No se usa `register_setting`/`options.php`, por coherencia con el patrón y el test vigente.
- Añadir un módulo futuro consiste en un archivo nuevo con `add_filter('metm_site_settings_tabs', ...)`, sin tocar el menú.

**Pestaña "SISMAP Ranking"** (`slug = sismap`, `order = 10`). Opción `metm_sismap_settings` (autoload, pequeña):
```json
{ "enabled": true, "day": 1, "hour": 3, "max_attempts_per_period": 24 }
```
Secciones internas (encabezados `h2`, no subpestañas):
1. **Programación**: activar o desactivar, día (1-28) y hora (0-23, se muestra la zona horaria). Incluye "Próxima ejecución prevista" y el aviso de `DISABLE_WP_CRON` o de WP-Cron detenido.
2. **Estado por tipo** (Ayuntamientos / Juntas). Último `ok`: fecha, periodo, filas, cruzadas, conflictos, sin entidad, "sin cambios" y duración HTTP. Último intento: estado, `error_msg` e intentos en el periodo. Lock activo sí o no.
3. **Acciones**: "Sincronizar ahora" (ambos o uno), "Re-cruzar entidades", "Reimportar histórico legado" y "Guardar ajustes".
4. **Vínculos y conflictos**: vínculos en `revisar` o `conflicto` con el nombre actual, la propuesta y los botones "Confirmar" y "Revocar", más un enlace a la edición del post.
5. **Diagnóstico de cruce**: filas SISMAP sin entidad y entidades del sitio sin fila, enlazadas a la edición del post para fijar `sismap_nombre_oficial`.
6. **Histórico importado**: periodos importados por tipo, entidades por periodo, filas descartadas (mes o año inválido) y fecha de la última importación.

La entrada de la barra de admin ("SISMAP: reintentar sincronizacion") se mantiene y apunta a la operación `sync_now` (ambos tipos).

**Candidatos a migrar más adelante a Ajustes del Sitio (no se migran ahora, PEND-04):**
- [Seguro] La clave de Google Maps está escrita en `assets/function/enqueue-scripts.php:138`. Es configuración de frontend por entorno; además conviene restringirla por referrer en Google Cloud.
- [Seguro] El color base de los gráficos (`colorForCharts = '#55b423'`) está fijo en `enqueue-scripts.php:111`.
- [Seguro] Los theme mods del Customizer `navbar_scheme`, `navbar_position` y `search_enabled` (`header.php`, `404.php`, `content-none.php`). Prioridad baja: el Customizer ya es su sitio natural.
- [Probable] Los grupos ACF de BD "home data and percentages" (`group_64eccbfc0f705`) y "Panel De Datos" (`group_67930135b06a0`), si su regla de ubicación es una página única de configuración (sin verificar).
- No son candidatos los ajustes de la API Directorio (`metm_api_directorio_*`, asistente) ni el token de GitHub: son de backend o seguridad.

### 2.5 Lectura en página (la card)
- `get_entity_data($post_id, $entity_name, $type)` mantiene su **contrato de salida idéntico** (5.2).
- Con la tabla instalada y un snapshot vigente: `SELECT ... FROM ranking WHERE snapshot_id = %d AND post_id = %d` (`uq_snapshot_post`). `total_organismos` sale de `snapshot.rows_count` y `fecha_actualizacion` de `snapshot.finished_at` en hora local. Caché `wp_cache_get/set` (grupo `metm_sismap`, clave `<snapshot_id>:<post_id>`).
- `post_id = 0` (llamadas solo por nombre): matching en memoria contra las filas del snapshot vigente.
- **La página no programa ni descarga nada.** `has_ranking_data($type)` significa "existe puntero vigente".
- Fallback ACF/meta `puntuacion_sismap`: sin cambios (`is_fallback = true`).

### 2.6 Stale-while-revalidate y calentamiento
```mermaid
sequenceDiagram
    participant C as WP-Cron (due_check / sync_single)
    participant S as METM_Sismap_Service
    participant R as METM_Sismap_Repository
    participant X as sismap.gob.do
    C->>S: sync_type(tipo, trigger)
    S->>R: maybe_install(); acquire_lock(tipo)
    S->>R: insert snapshot (origen=sismap, status=en_curso)
    S->>X: GET RankingConbinado (timeout 30 s, sslverify por entorno)
    alt HTTP/parseo falla o conteo < 50 % del vigente
        S->>R: status=error|rechazado, error_msg sanitizado; borrar filas parciales de ESTE snapshot
        S->>R: set_alert(tipo, sync_failed|rejected|period_exhausted)
        Note over R: puntero intacto: la card sigue con el mes anterior
    else OK
        S->>R: insert filas; resolver manual > vinculo > nombre; upsert vinculos y conflictos
        S->>R: status=ok, counts, hash
        S->>R: update_option(metm_sismap_current[tipo]=snapshot_id)
        S->>R: clear_alert(tipo); bump cache salt
    end
    S->>R: release_lock(tipo) (finally)
```
Calentamiento al desplegar o activar:
1. `maybe_install()` crea las tres tablas.
2. Migración de transients: si hay transients válidos (`schema_version = 2`), se importan como snapshot `origen = sismap`, `trigger_source = migracion`, y se crean los vínculos.
3. Importación del histórico legado (2.7) en el mismo paso, por lotes.
4. Si un tipo sigue sin snapshot `sismap`, `is_due` devuelve `calentamiento`. `after_switch_theme` además programa `metm_sismap_sync_single` para `time()`.

### 2.7 Importación del histórico legado (P2a)
- Servicio `METM_Sismap_Legacy_Importer` (backend):
  - `import_all(int $batch = 50): array{posts: int, rows: int, skipped: int, done: bool}` recorre `ayuntamiento` y `junta-municipal` publicados, por lotes, con el cursor en la opción no autoload `metm_sismap_legacy_import_cursor`.
  - `import_legacy_history_for_post(int $post_id): array` hace lo mismo para una sola entidad.
- Lectura: con `get_field('sostenibilidad_sismap', $post_id, false)` o leyendo directamente las metas `sostenibilidad_sismap_<i>_*`. **Solo lectura: el legado nunca se modifica ni se borra.**
- Normalización por fila:
  - `mes` con mapa cerrado `enero => 01` ... `diciembre => 12` (sin distinguir mayúsculas y sin acentos).
  - `ano`, que es texto libre: se recorta y se exige `^\d{4}$` entre 2015 y el año actual.
  - `puntuacion`: numérica entre 0 y 100 (reglas de `to_percentage`).
  - Una fila inválida se descarta y se cuenta en `skipped`; nunca se adivina.
  - Si un post tiene periodos duplicados, gana la última fila del repeater y el caso se cuenta.
  - `0.00` se importa como `0.00`, tal como está en el legado. No se reinterpreta y el gráfico lo muestra igual que hoy (ver 5.5 y riesgos).
- Escritura:
  - Snapshot por `(tipo, periodo)`: `origen = historico_importado`, `fuente = acf:sostenibilidad_sismap`, `status = ok`, `trigger_source = importacion`, `finished_at` = momento de la importación.
  - Fila por entidad: `post_id`, `nombre` = título del post, `promedio_general` = puntuación, y `posicion`, `gestion_interna`, `servicios` y `sismap_organismo_id` a NULL. `match_method = legado`.
  - Upsert por `uq_snapshot_post`: reimportar es idempotente y refleja las correcciones hechas en ACF.
  - Si una entidad ya no tiene un periodo en el repeater, su fila importada para ese periodo se elimina. Es dato derivado y el original sigue en ACF.
- Disparadores:
  - Calentamiento (2.6), ejecutado por el comprobador horario en lotes de 50 posts hasta terminar.
  - `acf/save_post` de la entidad, para que las ediciones manuales del repeater sigan reflejándose.
  - La acción "Reimportar histórico legado" del admin.
- Coste: [Probable] unas 3.900 filas y 393 posts, de 8 a 10 lotes en pocas pasadas del comprobador.

### 2.8 Histórico para la ficha y el gráfico "Sostenibilidad SISMAP" (P2b, P2c)
- Función pública nueva (backend): `metm_get_sismap_history(int $post_id, string $type = 'ayuntamiento'): array`, contrato en 5.5. Envuelve `METM_Sismap_Repository::get_history_for_post()`.
- Fuente y prioridad:
  1. Con la tabla instalada, se leen las filas del post en snapshots `status = ok` de ambos orígenes (`idx_post_snapshot`). Por periodo gana `origen = sismap` sobre `historico_importado`, y dentro de `sismap` el snapshot `ok` más reciente del periodo (las resincronizaciones manuales no duplican puntos).
  2. Fallback, si la tabla no está instalada o no hay filas del post: se lee el repeater ACF en memoria con la misma normalización de 2.7 y se devuelve `source = legacy_acf`. Así el gráfico nunca desaparece por el despliegue.
- Plantillas (`parts/single-ayuntamiento.php` y `parts/single-junta-municipal.php`): el bloque deja de depender de `have_rows('sostenibilidad_sismap')`. Se pinta si `count(points) > 0`. El título y la descripción salen de `get_field_object('sostenibilidad_sismap')` si existe; si no, se usan los textos por defecto "Sostenibilidad SISMAP" y "Comportamiento de la puntuación del gobierno local en el SISMAP Municipal".
- Datos al JS: `enqueue-scripts.php` amplía `metmFooterChartsData.sostenibilidadSismap` (5.5) y conserva `categories` y `series` para compatibilidad.
- Mejora del gráfico, con el alcance mínimo y en `scripts/build-footer-modules.cjs`, regenerando `assets/js/metm-footer-charts.js`:
  - Tres series de línea: Promedio General (siempre), Gestión Interna y Servicios. Las dos últimas aparecen solo si `has_breakdown`, con `null` en los puntos legados para que ApexCharts deje huecos sin inventar datos.
  - `yaxis` de 0 a 100, en lugar de 10 a 100, para no recortar los valores legados.
  - Tooltip compartido activado: valor con `metmFormatPercent` y, si hay posición, "Posición #<n> de <total>". Las etiquetas de datos se desactivan cuando hay más de 12 puntos.
  - Marcador visual distinto para el origen: "Trimestral (histórico)" frente a "Mensual (SISMAP)", con una leyenda breve bajo el gráfico.
  - Eje X por categorías en orden cronológico (`label` del contrato). Mezclar la granularidad trimestral y la mensual es aceptable porque la leyenda lo explica.

### 2.9 Aviso persistente en el admin (P5)
- Opción `metm_sismap_alert` (no autoload), una entrada por tipo:
```json
{ "ayuntamiento": { "id": "ayuntamiento:2026-12:1234", "code": "period_exhausted", "level": "error", "periodo": "2026-12", "snapshot_id": 1234, "created_at": "2026-12-02 03:00:00" } }
```
- `code` ∈ `sync_failed` (warning, falló un intento), `rejected` (warning, conteo anómalo) y `period_exhausted` (error, se agotaron los intentos del mes sin éxito). `set_alert` sobrescribe la entrada del tipo con la más grave del periodo.
- `admin_notices`: se muestra en todas las pantallas del admin solo a usuarios con `manage_options`, con texto de un mapa cerrado de códigos (más `error_msg` con `esc_html`) y un enlace a `Ajustes del Sitio > SISMAP Ranking`. Lleva `notice is-dismissible`.
- Descartar: botón con nonce, operación `dismiss_alert` (5.1) que guarda en la user meta `metm_sismap_alert_dismissed` el `id` del aviso. Un fallo nuevo genera un `id` nuevo y vuelve a mostrarse.
- Limpieza: una sincronización `ok` del tipo borra su entrada (`clear_alert`). No se envía correo.

### 2.10 Archivos a crear o modificar
| Acción | Ruta (relativa al tema) | Responsable |
|---|---|---|
| Crear | `inc/api/services/class-sismap-repository.php` (`METM_Sismap_Repository`: esquema de 3 tablas, `maybe_install`, migración de transients, CRUD de snapshots, filas y vínculos, `get_row_for_post`, `get_history_for_post`, `query_post_ids`, lock por opción, `get_cache_salt`) | backend-dev |
| Crear | `inc/api/services/class-sismap-scheduler.php` (`METM_Sismap_Scheduler`: ajustes, `is_due` puro, hook `hourly`, limpieza del hook heredado, lotes de importación pendientes) | backend-dev |
| Crear | `inc/api/services/class-sismap-legacy-importer.php` (`METM_Sismap_Legacy_Importer`) | backend-dev |
| Crear | `inc/site-settings.php` (submenú `metm-ajustes-sitio`, registry `metm_site_settings_tabs`, router `admin_post_metm_site_settings`, layout de pestañas) | backend-dev (registry y router) / frontend-dev (marcado de pestañas y estilos) |
| Crear | `inc/sismap-admin.php` (registra la pestaña `sismap`; handler puro `metm_sismap_handle_admin_request`; datos de vista; `admin_notices` y `dismiss_alert`) | backend-dev (lógica) / frontend-dev (marcado y estilos) |
| Crear | `inc/acf-fields-sismap.php` (`acf_add_local_field_group` en `acf/init`) | backend-dev |
| Modificar | `inc/api/services/class-sismap-service.php` (`sync_type` según 2.6, `build_candidates`, `find_entity_in_ranking_with_method`, resolución manual > vínculo > nombre, alertas, lectura desde el repositorio, sin programación en página, `metm_get_sismap_history`) | backend-dev |
| Modificar | `inc/api/class-api-bootstrap.php` (require de repositorio, scheduler e importador) y `functions.php` (require de `inc/site-settings.php`, `inc/sismap-admin.php` e `inc/acf-fields-sismap.php`) | backend-dev |
| Modificar | `inc/metm-admin-menu.php` (card "Ajustes del Sitio" y contador a 6) | frontend-dev |
| Modificar | `parts/shared/card-sismap-ranking.php` ("Corte: <mes año>") | frontend-dev |
| Modificar | `parts/single-ayuntamiento.php` y `parts/single-junta-municipal.php` (bloque "Sostenibilidad SISMAP" desde `metm_get_sismap_history`) | frontend-dev |
| Modificar | `assets/function/enqueue-scripts.php` (`sostenibilidadSismap` ampliado, 5.5) | frontend-dev |
| Modificar | `scripts/build-footer-modules.cjs` y el regenerado `assets/js/metm-footer-charts.js` (gráfico mejorado) | frontend-dev |
| Modificar | `tests/bootstrap.php` (mocks `wp_timezone`, `wp_date`, `spawn_cron`, `add_option` atómico, `wp_cache_*`, `get_user_meta/update_user_meta`, `apply_filters` con registro, almacén en memoria inyectable) y `tests/run-tests.php` | backend-dev |
| Crear | `tests/test-sismap-repository.php`, `tests/test-sismap-scheduler.php`, `tests/test-sismap-admin.php`, `tests/test-sismap-vinculo.php`, `tests/test-sismap-legacy-importer.php`, `tests/test-site-settings-registry.php` | backend-dev (unitarios) / qa-engineer (validación) |
| Crear | `tests/test-sismap-history-chart.php` (contrato de 5.5 en las plantillas y el localize) | frontend-dev |
| Modificar | `README.md`, `style.css`, `package.json`: versión **4.5.0** | qa-engineer |

Testabilidad: el repositorio recibe un adaptador de almacenamiento inyectable (`METM_Sismap_Store_Interface`) con implementaciones `wpdb` y memoria. El runner (`php tests/run-tests.php`) no tiene BD real.

---

## 3. Decisión de Stack Visual y UI
- Interfaz afectada:
  - La página de wp-admin "Ajustes del Sitio" con pestañas.
  - El aviso del admin.
  - El texto de corte de la card pública.
  - El gráfico público "Sostenibilidad SISMAP".
- **Librería de componentes UI**: ninguna nueva. En wp-admin se usan los componentes nativos (`nav-tab-wrapper`/`nav-tab`/`nav-tab-active` para las pestañas, `form-table`, `button-primary`, `notice notice-*`, `widefat striped` para las tablas de vínculos y diagnóstico) y las clases del dashboard METM (`metm-admin-screen`, `metm-module-card`, `metm-status-pill`, `metm-health-badge`). Justificación: coherencia con los cinco módulos existentes, sin build en wp-admin, y la línea de HV-FE-001 (primitivas nativas antes que librerías JS).
- **Iconografía**: Dashicons en el admin (`dashicons-admin-settings` para la card, `dashicons-chart-bar` para la pestaña). En el front se mantiene Font Awesome, ya presente en la ficha (`fa-chart-line`). No se añaden Lucide, Tabler ni Heroicons.
- **Visualización de datos**: **ApexCharts**, que ya se carga en la ficha (`charts_apex`). Se reutiliza para el gráfico mejorado sin cambiar de versión ni de librería.
- **Layout shell**: el de wp-admin. Dentro de la pestaña SISMAP, una rejilla de dos columnas como `metm-dashboard-grid-layout` (principal con programación y acciones; lateral con estado), apilable a 782 px o menos. Vínculos, diagnóstico e histórico ocupan todo el ancho debajo. Sin selector dark/light (no aplica en wp-admin). La ficha pública conserva su layout Bootstrap.
- **Card pública**: solo cambia el texto de fecha a "Corte: <mes año>". Se conservan "Datos no disponibles temporalmente" y "En evaluación".
- **Autorización de dependencias**: **no se autoriza ninguna dependencia nueva** (ni npm ni Composer). frontend-dev puede seguir usando ApexCharts y Dashicons, que ya están cargados.
- Accesibilidad WCAG 2.1 AA:
  - Pestañas como enlaces con `aria-current="page"` en la activa, `label` asociado a cada control y avisos con `role="status"` o `role="alert"`.
  - Botones con texto y foco visible.
  - En el gráfico, un `aria-label` descriptivo en el contenedor y una tabla de datos alternativa en un `details`/`summary` ("Ver datos del gráfico") con periodo, promedio, gestión, servicios y posición.

---

## 4. Alternativas descartadas

| Criterio | **Tabla propia (elegida)** | Post meta / ACF por entidad | Opción serializada | Transients (actual) |
|---|---|---|---|---|
| Duración de 35 días o más sin visitas | Sí, sin TTL | Sí | Sí | **No** (TTL de 48 h y expulsión) |
| Filtrar y ordenar | `post__in` desde una consulta indexada o JOIN | `meta_query` NUMERIC con `CAST` sin índice | Solo en PHP | Solo en PHP |
| Filas SISMAP sin entidad | Sí (`post_id NULL`) | **No** | Sí | Sí |
| Histórico mensual y legado unificados | Sí (snapshots con `origen`) | No (sobrescribe) | Costoso | No |
| Publicación atómica | Sí (puntero) | No | Sí | Sí |

- **Post meta / ACF**: descartada como fuente de verdad. Pierde las filas sin entidad y el histórico y no publica de forma atómica. Más adelante se podría proyectar una meta desnormalizada para el filtro, pero no se incluye.
- **Vínculo como columnas de la tabla B** (alternativa de P4): descartada. El vínculo viviría en cada snapshot y no tendría estado propio (conflicto o revisión) ni un sitio para la clave territorial futura. Además, confirmar un conflicto obligaría a actualizar filas históricas.
- **Sobrescribir el repeater ACF con los datos mensuales** (alternativa de P2): descartada. Mezcla un dato editorial con uno automático, multiplica las escrituras de meta y viola "sin sobrescribir el dato legacy".
- **Un submenú por módulo** (diseño anterior): descartado por decisión del dueño. El menú crecería con cada módulo de frontend.
- **`register_setting` / Settings API para las pestañas**: descartada por coherencia con el patrón del tema (handler puro, test que prohíbe `register_setting` para el token) y porque la Settings API no encaja con acciones que no son de guardado (sincronizar, confirmar vínculo).
- **Opción serializada** y **transients**: descartados como almacén. Los transients solo se usan para la migración y el rollback.

### 4.1 Impacto en el futuro filtro de ranking (PEND-01, fuera de alcance; contrato listo)
- Integración recomendada en `get_filter_results`: rama `aplicar_filtros_ranking($filters)`, que llama a `METM_Sismap_Repository::query_post_ids($criteria)` y arma un `WP_Query` con `post__in` y `orderby = 'post__in'`.
- Combinación con otros filtros: `posts_clauses` con `INNER JOIN ... r.snapshot_id IN (<punteros vigentes>)`, o `LEFT JOIN` con `ORDER BY r.posicion IS NULL, r.posicion`.
- Las entidades sin ranking quedan excluidas de un filtro por rango y al final de un orden por ranking ("Sin datos SISMAP").
- `posicion` solo se compara dentro del mismo tipo.
- La caché `metm_filter_res_*` debe incluir `get_cache_salt()`.
- Solo se usan los snapshots vigentes (`origen = sismap`). El histórico importado nunca entra en el filtro.

---

## 5. Contratos

### 5.1 Acción de administración (POST, PRG, router de Ajustes del Sitio)
`POST /wp-admin/admin-post.php` con `action=metm_site_settings` y `tab=sismap`. Hook `admin_post_metm_site_settings` (no se registra `admin_post_nopriv_*`). El router valida la pestaña y delega en `metm_sismap_handle_admin_request`.

Request (`application/x-www-form-urlencoded`), JSON Schema:
```json
{
  "type": "object",
  "required": ["action", "tab", "_wpnonce", "op"],
  "properties": {
    "action":     { "const": "metm_site_settings" },
    "tab":        { "const": "sismap" },
    "_wpnonce":   { "type": "string", "description": "wp_create_nonce('metm_site_settings_sismap')" },
    "op":         { "enum": ["save_settings", "sync_now", "rematch", "reimport_legacy", "link_confirm", "link_revoke", "dismiss_alert"] },
    "tipo":       { "enum": ["all", "ayuntamiento", "junta"], "default": "all" },
    "vinculo_id": { "type": "integer", "minimum": 1, "description": "obligatorio en link_confirm y link_revoke" },
    "alert_id":   { "type": "string", "pattern": "^(ayuntamiento|junta):\\d{4}-\\d{2}:\\d+$", "description": "obligatorio en dismiss_alert" },
    "settings": {
      "type": "object",
      "properties": {
        "enabled":                 { "enum": ["0", "1"] },
        "day":                     { "type": "integer", "minimum": 1, "maximum": 28 },
        "hour":                    { "type": "integer", "minimum": 0, "maximum": 23 },
        "max_attempts_per_period": { "type": "integer", "minimum": 1, "maximum": 72 }
      },
      "additionalProperties": false
    }
  }
}
```
Response: `302` a `admin.php?page=metm-ajustes-sitio&tab=sismap&metm_notice=<code>` (`dismiss_alert` vuelve a `wp_get_referer()` validado con `wp_validate_redirect`, por defecto a la misma página). Mapa cerrado de códigos, que nunca refleja texto del request:

| Código | HTTP | Condición |
|---|---|---|
| `saved` | 302 | ajustes válidos guardados |
| `invalid_input` | 302 | campo fuera de rango, `vinculo_id` inexistente o `alert_id` mal formado (todo o nada) |
| `sync_scheduled` | 302 | evento único programado y `spawn_cron()` llamado (WP-Cron normal) |
| `sync_scheduled_system_cron` | 302 | evento único programado con `DISABLE_WP_CRON` (sin `spawn_cron`) |
| `sync_locked` | 302 | lock activo o enfriamiento de 60 s desde la última petición manual |
| `rematch_done` | 302 | re-cruce del snapshot vigente terminado |
| `reimport_scheduled` | 302 | importación legada reiniciada (cursor a 0); la completa el comprobador por lotes |
| `link_confirmed` / `link_revoked` | 302 | vínculo actualizado y snapshot vigente re-cruzado |
| `alert_dismissed` | 302 | id guardado en la user meta |
| (`wp_die`) | 403 | nonce inválido, pestaña desconocida o sin `manage_options` |

Handler testable sin `exit`: `metm_sismap_handle_admin_request(array $post, bool $can_manage, bool $nonce_valid): array{code: string, changed: bool}`. El router: `metm_site_settings_dispatch(array $post, array $tabs, callable $can, callable $verify_nonce): array{tab: string, code: string}`.

### 5.2 Servicio para la card (contrato sin cambios)
`metm_get_sismap_data(int $post_id = 0, string $entity_name = '', string $type = 'ayuntamiento'): ?array`
```json
{
  "type": ["object", "null"],
  "required": ["puntuacion","promedio_general","gestion_interna","servicios","ranking_posicion","total_organismos","ranking_url","sismap_url","color_icon","color_label","organismo_nombre","fecha_actualizacion","is_fallback"],
  "properties": {
    "puntuacion":          { "type": ["number","null"], "minimum": 0, "maximum": 100 },
    "promedio_general":    { "type": ["number","null"], "minimum": 0, "maximum": 100 },
    "gestion_interna":     { "type": ["number","null"], "minimum": 0, "maximum": 100 },
    "servicios":           { "type": ["number","null"], "minimum": 0, "maximum": 100 },
    "ranking_posicion":    { "type": ["integer","null"], "minimum": 1 },
    "total_organismos":    { "type": "integer", "minimum": 0 },
    "ranking_url":         { "type": "string", "format": "uri" },
    "sismap_url":          { "type": "string" },
    "color_icon":          { "type": "string" },
    "color_label":         { "type": "string" },
    "organismo_nombre":    { "type": "string" },
    "fecha_actualizacion": { "type": "string", "description": "Y-m-d H:i:s hora local (finished_at del snapshot vigente)" },
    "is_fallback":         { "type": "boolean" }
  }
}
```
No lanza excepciones. Una entidad cuyo vínculo está en `conflicto` devuelve `null` (o el fallback ACF si existe), igual que una entidad sin fila.

### 5.3 Consulta para el futuro filtro (PEND-01)
`METM_Sismap_Repository::query_post_ids(array $criteria): int[]`. Solo usa los snapshots vigentes (`origen = sismap`) y nunca devuelve `post_id NULL`.
```json
{
  "type": "object",
  "properties": {
    "tipo":         { "enum": ["ayuntamiento", "junta", "all"], "default": "all" },
    "metric":       { "enum": ["promedio_general", "gestion_interna", "servicios", "posicion"], "default": "promedio_general" },
    "min":          { "type": "number", "minimum": 0, "maximum": 100 },
    "max":          { "type": "number", "minimum": 0, "maximum": 100 },
    "posicion_max": { "type": "integer", "minimum": 1, "description": "Top N; exige tipo != all" },
    "order":        { "enum": ["asc", "desc"], "default": "desc" }
  },
  "additionalProperties": false
}
```
`metric` y `order` se traducen por un mapa blanco. Los valores van por `$wpdb->prepare`. `posicion_max` con `tipo = all` devuelve `[]` y registra `_doing_it_wrong`. Las métricas NULL quedan fuera de cualquier rango. Parámetros AJAX futuros (no se implementan): `rankingTipo`, `rankingMetric`, `rankingMin`, `rankingMax`, `rankingTop` y `rankingOrder`.

### 5.4 Esquema de datos y migraciones
- DDL `v1`: tablas A, B y C según 2.1. Opciones: `metm_sismap_db_version` (no autoload), `metm_sismap_current` (autoload), `metm_sismap_settings` (autoload), `metm_sismap_lock_<tipo>` (no autoload, efímera), `metm_sismap_alert` (no autoload), `metm_sismap_legacy_import_cursor` (no autoload). User meta `metm_sismap_alert_dismissed`.
```mermaid
erDiagram
    WP_POSTS ||--o{ METM_SISMAP_RANKING : "post_id (NULL = sin entidad)"
    WP_POSTS ||--o| METM_SISMAP_VINCULO : "post_id (uno por tipo)"
    METM_SISMAP_SNAPSHOT ||--|{ METM_SISMAP_RANKING : snapshot_id
    METM_SISMAP_VINCULO }o--o{ METM_SISMAP_RANKING : "sismap_organismo_id"
    METM_SISMAP_SNAPSHOT {
        bigint id PK
        varchar tipo
        char periodo
        varchar origen
        varchar fuente
        varchar status
        varchar trigger_source
        smallint rows_count
        smallint conflicts_count
        char content_hash
    }
    METM_SISMAP_RANKING {
        bigint id PK
        bigint snapshot_id
        smallint posicion "NULL en importadas"
        int sismap_organismo_id
        decimal promedio_general
        decimal gestion_interna
        decimal servicios
        bigint post_id
        varchar match_method
    }
    METM_SISMAP_VINCULO {
        bigint id PK
        varchar tipo
        bigint post_id
        int sismap_organismo_id
        varchar estado
        varchar conflicto_codigo
        int propuesta_organismo_id
        varchar territorio_clave
    }
```
- Futuras versiones: subir `METM_SISMAP_DB_VERSION` y ampliar el DDL. Los borrados se hacen con un ALTER explícito y versionado.

### 5.5 Histórico para la ficha y el gráfico (contrato para frontend-dev)
`metm_get_sismap_history(int $post_id, string $type = 'ayuntamiento'): array`. Puntos en orden cronológico ascendente; sin excepciones.
```json
{
  "type": "object",
  "required": ["source", "points", "has_breakdown", "has_position"],
  "properties": {
    "source":        { "enum": ["tabla", "legacy_acf", "vacio"] },
    "has_breakdown": { "type": "boolean", "description": "algún punto tiene gestion_interna o servicios" },
    "has_position":  { "type": "boolean" },
    "points": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["periodo", "label", "origen", "promedio_general", "gestion_interna", "servicios", "posicion", "total_organismos"],
        "properties": {
          "periodo":          { "type": "string", "pattern": "^\\d{4}-\\d{2}$" },
          "label":            { "type": "string", "description": "wp_date('M Y') en es: 'Dic 2025'" },
          "origen":           { "enum": ["sismap", "historico_importado", "legacy_acf"] },
          "promedio_general": { "type": ["number", "null"], "minimum": 0, "maximum": 100 },
          "gestion_interna":  { "type": ["number", "null"], "minimum": 0, "maximum": 100 },
          "servicios":        { "type": ["number", "null"], "minimum": 0, "maximum": 100 },
          "posicion":         { "type": ["integer", "null"], "minimum": 1 },
          "total_organismos": { "type": ["integer", "null"], "minimum": 1 }
        }
      }
    }
  }
}
```
Proyección en `metmFooterChartsData.sostenibilidadSismap`, compatible con la versión anterior:
```json
{
  "categories": ["Sep 2021", "...", "Dic 2026"],
  "series": [77.89, "...", 40.4],
  "breakdown": { "promedio_general": [77.89], "gestion_interna": [null], "servicios": [null] },
  "posicion": [null],
  "total": [null],
  "origen": ["historico_importado"],
  "meta": { "source": "tabla", "has_breakdown": true, "has_position": true }
}
```
Reglas:
- `series` es siempre igual a `breakdown.promedio_general`, para que el JS antiguo siga funcionando durante el despliegue.
- Las cinco listas tienen la misma longitud que `categories`.
- Los valores son números o `null` (nunca cadenas).
- `source = vacio` implica no pintar el bloque.

---

## 6. Seguridad
- **Autenticación y autorización**: la página, el router, el aviso y todas las acciones exigen `manage_options` (o la `capability` de la pestaña, que por defecto es `manage_options`). Nonce por pestaña `metm_site_settings_<slug>` (`check_admin_referer`). El enlace de la barra de admin conserva su nonce. Sin `admin_post_nopriv` ni endpoints públicos nuevos.
- **Registry**: las pestañas se validan (slug con patrón, callbacks `callable`, sin duplicados). El router solo despacha slugs registrados y nunca construye nombres de función a partir del request.
- **Validación de entradas**: `absint` y rango en todo campo (todo o nada), `op`/`tipo`/`tab` por lista blanca, `vinculo_id` comprobado contra la BD, `alert_id` por patrón y `wp_unslash`. Los avisos salen de códigos cerrados. La redirección de `dismiss_alert` pasa por `wp_validate_redirect`.
- **SQL**: `$wpdb->prepare` en todas las consultas. Tablas desde `$wpdb->prefix`. Columnas de orden y filtro por mapa blanco.
- **Datos externos no confiables**: el HTML de SISMAP pasa por `to_percentage`, `sanitize_sismap_url` y `sanitize_text_field`. El ID de organismo solo se acepta como entero de `/id/(\d+)` dentro de una URL ya saneada. El repeater legado (dato editorial) pasa por la misma normalización (mapa cerrado de meses, año con patrón, número entre 0 y 100). Salidas con `esc_html`/`esc_url`, y en el localize con `wp_localize_script` (JSON). `limit_response_size` de 2 MB.
- **TLS**: `sslverify` según `resolve_ssl_verify`.
- **Cron del sistema (P6)**: sin riesgo adicional (2.3.1). Se recomienda WP-CLI con el usuario del servidor web y bloquear `wp-cron.php` desde fuera.
- **Logs**: sanitización de `fail_sync`, 200 caracteres como máximo, mostrados con `esc_html`.
- **Secretos**: no aplica. Hallazgo colateral: la clave de Google Maps está escrita en `enqueue-scripts.php:138`. Se registra como candidata en PEND-04 y no se toca en este ADR.
- **Gobernanza**: coste $0. Ninguna eliminación de histórico automática. Borrar las tablas requiere confirmación expresa del dueño (9.3).

---

## 7. Plan de implementación

Orden por fases. Cada fase deja la suite en verde. frontend-dev empieza la fase 3 cuando están los contratos 5.1, 5.5 y el registry (fases 1 y 2).

### Fase 0 - Verificación previa (backend-dev)
T0. Repetir la descarga real de `RankingConbinado` 17 y 16 con curl (TLS verificado, `--max-time 60` o más, carpeta nueva y vacía en el scratchpad, sin ejecutar nada de ella). Confirmar 112/55 filas con `/id/<n>` en las dos celdas y apuntar los ID de Altamira (21202), Jaibón y Estrecho en la nota QA como referencia para comparar el mes siguiente.

### Fase 1 - Núcleo de datos (backend-dev)
1. `METM_Sismap_Repository` con el adaptador de almacenamiento (wpdb y memoria), `maybe_install()` para las tablas A, B y C, CRUD, puntero, lock atómico, `get_cache_salt()`, `get_history_for_post()` y `query_post_ids()`. Sin `purge()`.
2. Migración de transients `schema_version = 2` (snapshot `sismap`/`migracion`, con vínculos). No se borran los transients.
3. Refactor del servicio: `build_candidates()`, `find_entity_in_ranking_with_method()`, `sync_type()` según 2.6, resolución manual > vínculo > nombre con las reglas de 2.2.2, `MATCHER_VERSION`, lectura de la card desde el repositorio y retirada de `schedule_background_sync` del camino de página.
4. `METM_Sismap_Scheduler`: ajustes sin `retention_months`, `is_due()` puro que filtra `origen = sismap`, hook `hourly`, limpieza del hook heredado, avance por lotes de la importación legada pendiente y `unschedule_cron` ampliado.
5. `METM_Sismap_Legacy_Importer` (2.7) y `metm_get_sismap_history()` con fallback `legacy_acf` (2.8, 5.5).
6. Alertas: `set_alert`/`clear_alert`, `admin_notices` (lógica y datos) y `dismiss_alert`.
7. Tests unitarios de la fase (sección 10, puntos 1-6, 8-11 y 13-17).

### Fase 2 - Admin y ACF (backend-dev)
8. `inc/site-settings.php`: submenú `metm-ajustes-sitio`, registry `metm_site_settings_tabs` con validación, router `admin_post_metm_site_settings` y `metm_site_settings_dispatch()` puro.
9. `inc/sismap-admin.php`: registro de la pestaña `sismap`, handler puro (5.1, todas las `op`), `spawn_cron()` solo sin `DISABLE_WP_CRON`, enfriamiento y datos de vista (estado, próxima ejecución, vínculos y conflictos, diagnóstico, histórico importado). La barra de admin pasa a `sync_now`.
10. `inc/acf-fields-sismap.php` (2.2.5) y `acf/save_post`: `rematch_post()` e `import_legacy_history_for_post()`.
11. Tests: registry, router, handler y ACF (sección 10, puntos 7, 12 y 18).

### Fase 3 - Interfaz (frontend-dev)
12. Layout de "Ajustes del Sitio": `nav-tab-wrapper` y contenedor `metm-admin-screen`, a partir del array de pestañas que entrega el registry.
13. Vista de la pestaña SISMAP (las seis secciones de 2.4), la rejilla de dos columnas apilable, las tablas `widefat striped`, los botones Confirmar y Revocar con su formulario y nonce, y el marcado del aviso persistente (`notice is-dismissible` con formulario de descarte). WCAG 2.1 AA según 3.
14. Card "Ajustes del Sitio" en `metm-admin-menu.php` y contador a 6.
15. `card-sismap-ranking.php`: "Corte: <mes año>" (con `wp_date` y locale `es`). Actualizar `tests/test-sismap-card.php`.
16. Plantillas `single-ayuntamiento.php` y `single-junta-municipal.php`: el bloque "Sostenibilidad SISMAP" pasa a `metm_get_sismap_history()` (condición `count(points) > 0`, títulos con fallback). `enqueue-scripts.php` amplía `sostenibilidadSismap` (5.5).
17. Gráfico en `scripts/build-footer-modules.cjs` (2.8): tres series con huecos `null`, `yaxis` 0-100, tooltip compartido con posición, leyenda de origen y tabla accesible. Regenerar `assets/js/metm-footer-charts.js` con el script y comprobar que el JS antiguo, que solo lee `series`, sigue funcionando.
18. `tests/test-sismap-history-chart.php`.

### Fase 4 - Validación (qa-engineer)
19. Validar la sección 10 con tests y en Local (prefijo `rdmetm_`):
    - Instalación limpia y migración desde transients.
    - Importación legada: post 87 con 18 puntos y junta 2435 con 6 puntos (`0.00` conservado); metas ACF sin cambios (comparando conteos antes y después).
    - Fallo simulado y aviso persistente.
    - Sincronización real: 112/55, Altamira #2 91.35/87.40/95.30, Jaibón 2435 null y 2439 #22.
    - Conflictos de vínculo simulados.
    - Comportamiento con `DISABLE_WP_CRON` (sin `spawn_cron`).
    - Pestaña desconocida.
20. Escribir `QA - sismap-sync-mensual-y-tabla-ranking.md` en el vault. README con la sección v4.5.0 (programación mensual, Ajustes del Sitio, cron del sistema seguro, histórico importado, rollback) y versión 4.5.0 en `style.css` y `package.json`. Docblocks de las clases, del registry y de las funciones públicas nuevas.

---

## 8. Riesgos y consecuencias

**Positivas**
- [Seguro] Datos sin TTL, independientes de las visitas y del object cache.
- [Seguro] Lectura en página O(1) sin matching por petición.
- [Seguro] Un solo histórico (legado trimestral más SISMAP mensual) con origen trazable. El gráfico pasa a mostrar gestión interna, servicios y posición desde el primer mes sincronizado.
- [Seguro] El vínculo por ID de organismo reduce la dependencia del matching por nombre (casos Jaibón y homónimos) y deja visibles los cambios en lugar de aplicarlos en silencio.
- [Seguro] El menú no crece con los módulos de frontend futuros.

**Negativas y riesgos**
- [Especulando] SISMAP no publica una fecha de corte. El día 1 podría devolver todavía los datos del mes anterior. Mitigación: `content_hash` y "sin cambios" en el admin; el día es configurable.
- [Especulando] La estabilidad del ID de organismo entre meses no está verificada (1.5). Mitigación: las reglas de 2.2.2 retienen el dato y avisan; nunca se propaga un cruce dudoso.
- [Probable] Durante unos meses, el gráfico mezcla puntos trimestrales (legado) y mensuales (SISMAP). Mitigación: leyenda de origen y marcador distinto.
- [Probable] Los `0.00` del legado (por ejemplo, la junta 2435) parecen "no evaluado" pero se muestran como 0 %, igual que hoy, y con `yaxis` desde 0 serán más visibles. Mitigación: se conserva el dato sin reinterpretarlo; el tratamiento queda como pendiente editorial (PEND-05).
- [Probable] Los editores pueden seguir cargando el repeater trimestral a mano después del despliegue y duplicar con datos SISMAP del mismo periodo. Mitigación: en un mismo periodo gana `sismap` (2.8); se registra la decisión de congelar el repeater (PEND-05).
- [Probable] Con poco tráfico y sin cron del sistema, la sincronización llega tarde. Recomendación: cron del sistema por WP-CLI en producción (2.3.1).
- [Seguro] Primeras tablas del tema en el camino público. Si `dbDelta` fallara, la card cae en el transient heredado y el gráfico en `legacy_acf`.
- [Probable] Un cambio de formato del HTML produce `rechazado`/`error` y el aviso persistente (2.9) mientras se sirve el último mes válido.
- [Seguro] Más superficie de código: cuatro clases o archivos de servicio nuevos, el registry, el router, un grupo ACF local y seis archivos de test.
- [Probable] La importación inicial (unas 3.900 filas) tarda varias pasadas del comprobador. Hasta que termina, el gráfico usa el fallback `legacy_acf` de las entidades no importadas, sin pérdida visible.

---

## 9. Migración y rollback

### 9.1 Migración (4.4.2 a 4.5.0)
1. El despliegue crea las tres tablas en la primera ejecución de `admin_init`, `after_switch_theme` o el comprobador horario.
2. Importa `metm_sismap_ranking_ayuntamientos|juntas` si tienen `schema_version = 2` (snapshot `sismap`/`migracion`, vínculos y puntero).
3. Arranca la importación del repeater `sostenibilidad_sismap` por lotes (2.7). El legado no se toca.
4. Se elimina el hook diario `metm_sismap_sync_cron` y se programa `metm_sismap_due_check` (hourly).
5. Un tipo sin datos se descarga en el siguiente comprobador (`calentamiento`).
6. Los transients no se borran y caducan solos.

### 9.2 Rollback (volver a 4.4.2)
- Revertir el código. Las tablas, opciones y user meta quedan inertes. El repeater ACF sigue intacto y 4.4.2 lo vuelve a leer como antes. El campo `sismap_nombre_oficial` deja de verse en el editor, pero su meta persiste y 4.4.2 la sigue leyendo en `get_entity_data`.
- 4.4.2 vuelve a registrar su cron diario y se repara sola.
- El hook huérfano `metm_sismap_due_check` es inocuo y se puede limpiar con `wp cron event delete metm_sismap_due_check`.

### 9.3 Limpieza definitiva (solo con confirmación del dueño)
`DROP TABLE` de `metm_sismap_ranking`, `metm_sismap_snapshot` y `metm_sismap_vinculo`, y borrado de las opciones `metm_sismap_*` y de la user meta `metm_sismap_alert_dismissed`. No se automatiza ni se ejecuta en `switch_theme`.

---

## 10. Criterios de aceptación (testables)
1. `is_due` con `America/Santo_Domingo`, `day = 1` y `hour = 3`:
   - 2026-12-01 02:59: no toca.
   - 2026-12-01 03:00 con último `ok` `sismap` en `2026-11`: toca (`programado`).
   - 2026-12-05 10:00 con último `ok` en `2026-11`: `catchup`.
   - Último `ok` en `2026-12`: no toca.
   - `enabled = false`: no toca.
   - Sin `ok` `sismap` pero con snapshots `historico_importado`: toca (`calentamiento`).
   - 24 errores en el periodo: no toca.
   - Error hace 30 min: no toca. Hace 61 min: toca.
2. Renderizar la card y la ficha con snapshot vigente: 0 llamadas a `wp_remote_get` y 0 a `wp_schedule_single_event`. Sin snapshot, igual, y la card muestra "Datos no disponibles temporalmente".
3. Fallo HTTP o de parseo con snapshot previo:
   - Snapshot `error` con `error_msg` sin `://`.
   - Puntero intacto.
   - Sin filas parciales.
   - Aviso `sync_failed` creado.
4. Conteo menor que el 50 % del vigente: `rechazado`, puntero intacto y aviso `rejected`.
5. Matching con el HTML real:
   - Altamira con `posicion 2`, 91.35/87.40/95.30 y `sismap_organismo_id 21202`.
   - Junta 2439 #22; junta 2435 `null`.
   - 112/112 y 55/55 filas con `sismap_organismo_id` no nulo.
   - Vínculos creados con `origen = nombre`.
   - `conflicts_count = 0`.
6. Vínculo (con un almacén en memoria y dos snapshots consecutivos):
   - Mismo ID y mismo nombre: `activo` y dato servido.
   - Mismo ID, nombre cambiado y sin otra coincidencia: `revisar` con `nombre_cambiado`, dato servido y `nombre_sismap` sin cambios.
   - Mismo ID, nombre cambiado y el nombre resuelve otra fila: `conflicto`, card `null`.
   - ID ausente y el nombre resuelve otro ID: `conflicto` con `id_cambiado`, `propuesta_organismo_id` relleno y card `null`.
   - `link_confirm`: `activo`/`admin` con el ID nuevo, dato servido sin HTTP.
   - `link_revoke`: `revocado` y re-cruce por nombre.
   - Dos entidades sobre el mismo organismo: segunda con `organismo_duplicado` y ninguna fila asignada a ella.
7. Handler admin y router:
   - Nonce inválido o sin `manage_options`: 403 y sin cambios.
   - `tab` desconocida: 403.
   - `day` en 0, 29 o `abc`, o `hour` en 24: `invalid_input` y opción intacta.
   - `settings.retention_months`: rechazado por `additionalProperties`.
   - `sync_now`: `sync_scheduled`, un evento y 0 HTTP. Con `DISABLE_WP_CRON`, `sync_scheduled_system_cron` y 0 llamadas a `spawn_cron`.
   - Segundo `sync_now` en menos de 60 s: `sync_locked`.
8. `maybe_install()` ejecuta `dbDelta` una sola vez por versión y crea las tres tablas. La migración importa un transient `schema_version = 2` y no lo borra.
9. `query_post_ids`:
   - `{tipo: ayuntamiento, metric: promedio_general, min: 80, order: desc}` devuelve los IDs ordenados, sin NULL ni filas importadas.
   - `metric` desconocida: rechazada.
   - `posicion_max` con `tipo: all`: `[]`.
10. Tras actualizar, `metm_sismap_sync_cron` no está programado y `metm_sismap_due_check` sí, una vez, `hourly`.
11. **Sin borrado de histórico**: tras 30 sincronizaciones simuladas (ok, error y rechazado), el número de snapshots es 30 más los importados. No existe `purge` ni `retention_months` en el código ni en los ajustes.
12. Guardar `sismap_nombre_oficial` vuelve a cruzar el post en el snapshot vigente con `match_method = manual`, actualiza el vínculo a `origen = manual` y reimporta su legado, sin HTTP. El grupo local `group_metm_sismap_vinculo` se registra en `acf/init` solo si existe `acf_add_local_field_group`.
13. Importación legada:
    - Post 87 (18 filas de 2021-09 a 2025-12): 18 filas `historico_importado` con `promedio_general` 77.89 (2021-09) y 40.40 (2025-12), `posicion` NULL y `match_method = legado`.
    - Reimportar no duplica nada.
    - Una fila con `ano = '20 24'` o un mes desconocido se descarta y se cuenta en `skipped`.
    - `0.00` se conserva.
    - Las metas `sostenibilidad_sismap*` del post quedan idénticas antes y después.
    - Los snapshots importados nunca son el puntero vigente.
14. `metm_get_sismap_history`:
    - Sin tabla: `source = legacy_acf`, mismos puntos que el repeater y en orden cronológico.
    - Con tabla y un periodo presente en ambos orígenes: gana `sismap`.
    - Varios `ok` `sismap` en el mismo periodo: uno solo (el más reciente).
    - Las listas del localize (5.5) tienen la misma longitud que `categories` y `series === breakdown.promedio_general`.
15. Aviso persistente:
    - Se muestra solo con `manage_options`.
    - `dismiss_alert` lo oculta para ese usuario.
    - Un fallo nuevo (otro `id`) vuelve a mostrarse.
    - Una sincronización `ok` del tipo borra la entrada.
    - 0 llamadas a `wp_mail`.
16. Agotar `max_attempts_per_period`: aviso `period_exhausted` de nivel `error`.
17. Ficha sin puntos (`source = vacio`): el bloque "Sostenibilidad SISMAP" no se renderiza. Con puntos, renderiza `#chart_sostenibilidad` y la tabla accesible.
18. Registry:
    - Una pestaña sin `render_callback` o con slug inválido o duplicado se descarta con `_doing_it_wrong`.
    - Las pestañas se ordenan por `order`.
    - SISMAP es la primera.
    - Registrar una pestaña de prueba por filtro no añade ningún `add_submenu_page`.
19. `php tests/run-tests.php` 100 % en verde. `style.css`, `package.json` y `README.md` en 4.5.0.

---

## 11. Fuera de alcance
- El filtro de ranking en la búsqueda avanzada (PEND-01): solo se entrega `query_post_ids()`, `get_cache_salt()` y los contratos de 4.1 y 5.3.
- El campo `sismap_excluir` (PEND-02).
- La clave territorial estable como sustituta del `post_id` (PEND-03).
- La migración de otros ajustes a Ajustes del Sitio (PEND-04).
- Retirar o congelar el repeater ACF manual (PEND-05).
- Notificaciones por correo (descartadas por el dueño en P5).
- Comando WP-CLI propio (basta `wp cron event run --due-now`).
- Borrado automático de tablas o de histórico.

## 12. Referencias de código
- `inc/api/services/class-sismap-service.php`: `init`, `sync_all`, `sync_ranking`, `get_ranking`, `get_entity_data`, `find_entity_in_ranking`, `fail_sync`, `resolve_ssl_verify`, `sanitize_sismap_url`, `to_percentage`.
- `inc/metm-admin-menu.php` (menú raíz y dashboard), `inc/theme-github-updater.php` (patrón de handler), `inc/export-consent-log.php` (dbDelta versionado).
- `parts/single-ayuntamiento.php` (~1602-1735), `parts/single-junta-municipal.php` (~1968-2084), `assets/function/enqueue-scripts.php` (110-132), `scripts/build-footer-modules.cjs` (297-320, generador de `assets/js/metm-footer-charts.js`).
- `inc/api/services/class-territorio-service.php` (`resolve_codigo_oficial`), ACF `codigo_municipal` en los términos de municipio y distrito.
- `page-search-filter.php`: `get_filter_results`, caché `metm_filter_res_*`.

## 13. Pendientes (registrados, fuera de alcance)
| ID | Pendiente | Contrato o base ya disponible | Disparador para retomarlo |
|---|---|---|---|
| PEND-01 | Filtro de ranking en la búsqueda avanzada (UI, parámetros AJAX `ranking*`, rama `aplicar_filtros_ranking` en `get_filter_results`) | `METM_Sismap_Repository::query_post_ids(array $criteria): int[]` (5.3), `get_cache_salt()`, integración 4.1 | Spec del product-owner |
| PEND-02 | Campo ACF `sismap_excluir` (forzar "sin datos") | Grupo local `group_metm_sismap_vinculo` (2.2.5): basta añadir un campo | Primer caso real de dato ajeno no resoluble con `sismap_nombre_oficial` |
| PEND-03 | Clave territorial estable independiente del `post_id` | Columna `territorio_clave` en `metm_sismap_vinculo` (rellenada con `codigo_municipal`); candidatos: `codigo_municipal`, `rnc_gobierno`, código ONE de provincia | Validar la unicidad de `codigo_municipal` (393 valores) o conseguir el código ONE municipal o distrital oficial; antes de cualquier migración de contenido |
| PEND-04 | Migrar ajustes de frontend dispersos a Ajustes del Sitio (clave de Google Maps, `colorForCharts`, theme mods de navbar y búsqueda, posibles grupos ACF de configuración) | Registry `metm_site_settings_tabs` (2.4) | Siguiente módulo de configuración de frontend |
| PEND-05 | Política editorial del repeater `sostenibilidad_sismap`: congelarlo cuando SISMAP mensual cubra el periodo y decidir cómo tratar los `0.00` ("no evaluado" frente a 0 %) | Importador idempotente (2.7) y prioridad `sismap` (2.8) | Tras el primer trimestre completo sincronizado (2027-03) |

---

## 14. Desviaciones de implementación (fases 0 y 1, 2026-11-26)
Detalle completo en [[Proyectos/METM/Fixes/Fix - sismap-ranking-tabla-fase1]]. Resumen:
- Archivo extra `class-sismap-store.php` (interfaz y adaptadores `wpdb`/memoria) y `require_once` de dependencias dentro del servicio.
- Opciones nuevas no autoload: `metm_sismap_conflicts` (conflictos `organismo_duplicado`, que no caben en la tabla de vínculos por `uq_tipo_organismo`) y `metm_sismap_cache_bump`; transient `metm_sismap_manual_cooldown` (60 s).
- Si `dbDelta` no deja las tablas disponibles, la sincronización y la lectura usan la ruta de transient 4.4.x.
- Un vínculo en `revisar`/`conflicto` solo vuelve solo a `activo` cuando es exactamente consistente (mismo ID y nombre); `revoke_link` re-cruza por nombre de inmediato.
- El calentamiento respeta el tope de intentos y la espera de 1 h. `label` del histórico con mapa fijo en español.
- Volumen real del histórico legado: 5.369 filas y 36 snapshots importados (el ADR estimaba unas 3.900 filas), 8 lotes de 50.
- T0: 112/112 y 55/55 filas con ID de organismo en las dos celdas; el parser lo extrae en todas.
