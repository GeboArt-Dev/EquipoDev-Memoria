---
tags: [METM, qa]
fecha: 2026-11-26
---
# QA - sismap-fase1

Proyecto: [[Proyectos/METM/METM]] · ADR: [[Proyectos/METM/ADR/ADR 001 - sismap-sync-mensual-y-tabla-ranking]] (fase 1, secciones 10 y 14) · Fix del dev: [[Proyectos/METM/Fixes/Fix - sismap-ranking-tabla-fase1]]

Alcance: commit local `ad4dea1` (rama `Development`, v4.4.2, sin push). Fases 2 y 3 del ADR (admin, ACF, `acf/save_post`, UI, gráfico) no están implementadas y quedan fuera de este veredicto.

## Método
- **MySQL real, sin tocar la BD del sitio.** Se creó la base temporal `metm_qa_tmp_fase1` en el MySQL 8.0.16 de Local (127.0.0.1:10004, prefijo `rdmetm_`). Sobre ella se arrancó un WordPress 7.1.5 completo (con `wp-settings.php`, el `$wpdb` real y `dbDelta` real) y se cargaron las clases del tema. Las credenciales se leyeron del `wp-config.php` sin imprimirlas.
- De la BD del sitio solo se hicieron `SELECT` (sesión `READ ONLY`): 393 entidades publicadas, 16.893 metas del repeater y de `sismap_nombre_oficial`, términos y `codigo_municipal`, para repetir el ciclo con los datos reales. La BD `local` terminó con 0 tablas `metm_sismap_*` y sin cambios.
- Además se repitió el DDL y el ciclo en dos servidores efímeros, creados en el scratchpad y ya apagados y borrados: **MySQL 8.4.0** y **MariaDB 10.6.23**.
- HTML de SISMAP: `curl` con TLS verificado (`ssl_verify_result=0`), timeout 90 s, carpeta nueva y vacía. Tipo 17: HTTP 200, 208.160 bytes, 14,5 s. Tipo 16: HTTP 200, 111.352 bytes, 5,9 s.
- La base temporal se **eliminó** al terminar (`DROP DATABASE metm_qa_tmp_fase1`). Confirmado: `information_schema.schemata` ya no contiene ninguna base `metm_qa%` y las bases del servidor son `mysql`, `information_schema`, `performance_schema`, `sys` y `local`.
- Los scripts de QA viven en el scratchpad de la sesión, no en el repo (arnés de integración contra MySQL real). No se tocó código de producción ni `README.md`.

## Resultado de las verificaciones pedidas

### 1. DDL, `dbDelta` y adaptador `$wpdb` en MySQL real
| Comprobación | Resultado |
|---|---|
| Los 3 `CREATE TABLE` crudos son válidos | OK en MySQL 8.0.16, 8.4.0 y MariaDB 10.6.23 |
| `dbDelta` crea las 3 tablas, sus claves primarias y todos los índices (`SHOW CREATE TABLE`) | OK. El formato (dos espacios tras `PRIMARY KEY`, un campo por línea, `KEY` por línea) lo acepta |
| `dbDelta` idempotente | OK en la estructura (`SHOW CREATE TABLE` idéntico tras la 2.ª pasada). **Con matiz en 8.0.16 y MariaDB, ver BUG-03**. En 8.4 la 2.ª pasada no emite nada |
| `maybe_install` | 10 consultas la primera vez y 0 la segunda; `metm_sismap_db_version = 1` |
| Charset y collation | `utf8mb4` / `utf8mb4_unicode_520_ci` aunque el servidor y `DB_CHARSET` sean `utf8`. Nombres con tildes, ñ y emoji de 4 bytes hacen ida y vuelta intactos |
| `DECIMAL(5,2)` | `91.35`/`87.40`/`95.30` crudos; `100`→`100.0`, `0`→`0.0` (no NULL), `0.005`→`0.01` |
| `uq_snapshot_post` | Duplicado `(snapshot_id, post_id)` rechazado (`Duplicate entry`); varias filas con `post_id NULL` permitidas |
| `uq_tipo_post` y `uq_tipo_organismo` | Rechazan el 2.º vínculo por entidad y por organismo; el mismo post u organismo en otro `tipo` se permite |
| `insert_many` con un duplicado dentro del lote | El `INSERT` multifila es atómico: 0 filas insertadas y el servicio lo trata como fallo |
| Inyección y `%` en valores (`'; DROP TABLE x; --`, `%s %d`, `\`, comillas) | Ida y vuelta intacta; las 3 tablas siguen existiendo |
| `EXPLAIN` | La lectura de la card usa `uq_snapshot_post` (`const`, 1 fila); el histórico usa `idx_post_snapshot`; `query_post_ids` usa `idx_snapshot_prom` (`range`); el último ok usa `idx_tipo_origen_status` |
| Ciclo completo: snapshot, 112 + 55 filas, puntero, lectura por `post_id`, `query_post_ids`, vínculos | OK (ver sección 2) |
| Segunda sincronización | El puntero se mueve (1→4). El snapshot anterior se conserva con sus 112 filas. `content_hash` idéntico. `first_seen` = snapshot original y `last_seen` = nuevo. 112 vínculos, sin duplicar. El lock se libera |
| Fallos reales: HTTP 500, conteo anómalo (40 vs 112 filas) y HTML sin tabla | Snapshot `error` o `rechazado` con `error_msg` sin `://`, 0 filas parciales, puntero intacto. Alertas `sync_failed` y `rejected`. Un ok posterior limpia la alerta. Ningún snapshot se borra y no quedan filas huérfanas ni snapshots `en_curso` |
| Lock | Secuencial OK. Con 6 procesos en paralelo gana 1 (4 rondas). **Con caché `notoptions` desactualizada deja de ser atómico, ver BUG-01** |

### 2. T0 y cruce con el HTML real (112/112 y 55/55)
| Comprobación | Resultado |
|---|---|
| Parser sobre HTML real | Ayuntamientos: 112 filas, 112 con ID, 112 IDs únicos. Juntas: 55, 55, 55 |
| Fixture del repo | Solo trae **9 + 9 filas** (md5 distinto al HTML real). La suite del repo no afirma 112/55 (ver BUG-04). Las 112 + 55 se verificaron aquí con el HTML en vivo |
| Altamira | Puesto 2, ID 21202, 91.35 / 87.40 / 95.30, leído desde MySQL por `post_id` |
| Juntas | Post 2439 → #22 (ID 21698). Post 2435 → `null` |
| Cruce con las 393 entidades reales del sitio | 112/112 ayuntamientos y 55/55 juntas, `conflicts_count = 0`, 112 + 55 vínculos `origen = nombre`. Métodos: ayuntamientos 106 exacto / 5 alias / 1 cabeza; juntas 47 / 3 / 5. Coincide con lo que declara el dev. Post 87 → #91 |
| `territorio_clave` | 167 de 167 rellenos con `codigo_municipal` (p. ej. Altamira `7002`, junta 2439 `7225`) |
| Importación del legado (volumen real) | 8 lotes de 50, 36 snapshots y **5.369 filas**, 0 descartes. Post 87: 18 filas (77.89 → 40.40, `posicion` NULL, `match_method = legado`). Junta 2435: 6 filas con `0.00` conservado. Metas del repeater idénticas antes y después (hash). Reimportar completo (8 lotes, 2,1 s) no duplica |
| Primer ciclo limpio | `run_due_check` ×8 en 13,8 s (descarga y cruce de ambos tipos en la 1.ª pasada con `trigger = calentamiento`). La siguiente pasada del comprobador no descarga ni migra nada |
| Vínculos (sobre MySQL) | Mismo ID y nombre cambiado: `revisar/nombre_cambiado`, dato servido y `nombre_sismap` sin cambios. Vuelve el nombre: recupera `activo`. ID cambiado: `conflicto/id_cambiado`, `propuesta_organismo_id = 99999` y la card sin dato de SISMAP (solo el respaldo ACF etiquetado `is_fallback`). `link_confirm`: `activo/admin` con el ID nuevo, `updated_by` correcto y dato servido sin HTTP. `link_revoke`: re-cruza por nombre y reactiva con `origen = nombre`. Dos entidades sobre el mismo organismo: la nueva no recibe fila, el vínculo previo conserva el dato y se registra `organismo_duplicado`. Un manual gana y la automática queda en conflicto |

### 3. Scheduler (America/Santo_Domingo, sin DST)
- Resultado: 39 comprobaciones OK. Las 2 que aparecieron como FALLA fueron errores de aritmética de mi script de QA (no del código) y se descartaron: "error hace 61 min" (el error era de las 09:30 locales, no de las 09:00) y el descarte del aviso, que estaba cruzado entre dos tipos. Ambas se re-verificaron bien.
- Se verificó: 02:59:59 no toca; 03:00 toca (`programado`); día 5 10:00 `catchup`; 24 h exactas en cada lado del umbral; último ok del mes no toca; `enabled = false` no toca; sin ok `sismap` toca (`calentamiento`); 24 errores no tocan y 23 sí; reintento a 59:59 no y a 60:00 sí; día 28 de febrero; cruce de año.
- `03:00` local = `07:00` UTC en las fechas de cambio horario de EE. UU. (sin DST).
- Ajustes inválidos rechazados todo o nada (día 0 y 29, `abc`, hora 24, `retention_months`, texto con SQL).
- `run_due_check` real con reloj inyectado y BD real: 02:59 no sincroniza; 03:00 sincroniza ambos tipos (`periodo 2026-12`, `started_at 07:00:00` UTC); a las 04:00 no repite; con HTTP 500 el 2027-01-01 a las 03:00 hay error, a las 03:30 espera sin HTTP, y a las 04:01 reintenta y queda OK (alerta limpiada); el 2027-02-05 a las 10:00 es `catchup`; con `max_attempts = 2` aparece `period_exhausted` (nivel `error`) y no reintenta más.
- Aviso persistente: solo `manage_options`; `dismiss` oculta para ese usuario y no para otros; un id nuevo vuelve a mostrarse; el `alert_id` mal formado se rechaza.
- `DISABLE_WP_CRON` (proceso aparte): `sync_scheduled_system_cron`, **0** peticiones a `wp-cron.php` (sin `spawn_cron`), 2 eventos únicos, 2.º clic `sync_locked`.
- Hooks: `metm_sismap_due_check` queda programado una sola vez y `hourly` tras 2 llamadas; el cron diario heredado se elimina; `unschedule_all` limpia.

### 4. Consultas por request (lectura con el adaptador real)
| Caso (caché de objetos fría) | Consultas totales | De ellas, SISMAP |
|---|---|---|
| Card de 1 entidad | 8 | 4 |
| 10 entidades | 44 | 13 |
| 50 entidades en un request | 204 | 53 |
| Ficha: card + `metm_get_sismap_history` | 10 | 6 |
| Repetir la lectura en el mismo request | 0 | 0 |

- Las 4 consultas SISMAP de una card son: `metm_sismap_db_version`, `metm_sismap_cache_bump`, el snapshot y la fila `(snapshot_id, post_id)`. Ninguna es `SHOW TABLES`.
- Cada entidad añade 1 consulta (sin lote), así que un listado de 50 cuesta unas 53. Es relevante para el futuro filtro (PEND-01).
- **0 llamadas HTTP y 0 `wp_schedule_single_event`** en todas las lecturas, con y sin snapshot.
- Las dos opciones de versión y de caché se guardan con autoload `no`, por eso suman 2 consultas por request.

### 5. Migración de transients y fallback sin tablas
- Sin tablas, forzado con un prefijo de 55 caracteres (`CREATE` falla por nombre > 64): `maybe_install` devuelve `false` sin fatal ni marcar la versión. `sync_type` devuelve `legacy_ok` por la ruta de transient 4.4.x. La card sirve el 91.35 desde el transient con 0 descargas. Las lecturas no consultan las tablas inexistentes. `has_ranking_data` es true, `query_post_ids` devuelve `[]` y `metm_get_sismap_history` no rompe (`legacy_acf`).
- Migración de transients (prefijo nuevo con `dbDelta` real): crea el snapshot de 112 filas con `trigger = migracion`, `fuente = transient:v2` y 111 vínculos (en este caso la 112.ª fila quedó sin vínculo por un artefacto de mi arnés). El transient **no** se borra. La segunda pasada es idempotente y el tipo sin datos (juntas) se descarga por `calentamiento`.

### 6. Estáticos y suite del repo
- `php -l` de los 5 archivos nuevos o modificados de `inc/api`, de los 6 tests de SISMAP, de `bootstrap.php` y de `run-tests.php`: sin errores.
- `php -d zend.assertions=1 -d assert.exception=1 tests/run-tests.php`: **100 % OK** (código de salida 0). Incluye Repository, Scheduler, Vinculo y Legacy_Importer, y no hubo avisos.

## Tabla de verificación (criterios de la sección 10 correspondientes a la fase 1)
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. `is_due` (matriz completa) | `test_is_due_matrix` + QA J1 (MySQL real, reloj inyectado) | OK |
| 2. Card y ficha sin HTTP ni eventos, con y sin snapshot | `test_card_without_snapshot_and_zero_network` + QA C4 | OK en la card. La ficha usa `parts/single-*`, que es fase 3 (no implementada) |
| 3. Fallo HTTP o parseo | `test_failure_keeps_pointer_and_serves_previous` + QA D5 | OK |
| 4. Conteo < 50 % | `test_rejected_exception_lock_and_http_args` + QA D5 | OK |
| 5. Matching con el HTML real (112/112, 55/55, Altamira, Jaibón) | `test_sync_real_fixtures_matching_and_card_reads` (fixture de 9 + 9 filas) + QA C3 y M (HTML real y 393 entidades) | OK en vivo. La suite del repo solo cubre 9 + 9 (BUG-04) |
| 6. Vínculo: las 7 reglas | `test_vinculo_consistency_rules`, `test_confirm_and_revoke`, `test_duplicates_and_contested_rows` + QA sobre MySQL | OK |
| 7. Handler admin y router | No implementado (fase 2) | Fuera de fase 1 |
| 8. `maybe_install` y migración | `test_maybe_install_once_per_version`, `test_transient_migration` + QA C1 e I2 | OK |
| 9. `query_post_ids` | `test_query_post_ids` + QA D4 (MySQL) | OK |
| 10. Cron: `sync_cron` fuera y `due_check` hourly | `test_hooks_and_legacy_cron_removal` + QA J3 | OK |
| 11. Sin borrado de histórico | `test_history_is_never_purged` + QA D5 (7 snapshots, ninguno borrado) | OK |
| 12. `sismap_nombre_oficial`, `acf/save_post`, grupo local ACF | No implementado (fase 2). Solo existe `rematch_post()` (OK en `test_manual_priority`) | Fuera de fase 1 |
| 13. Importación legada | `test_import_post_87_idempotent_and_read_only`, `test_invalid_rows_zero_and_duplicates` + QA G y M | OK |
| 14. `metm_get_sismap_history` (contrato del localize en 5.5) | `test_history_*` + QA G2/H/M | OK en función. El contrato del localize es fase 3 |
| 15. Aviso persistente (lógica) | `test_alerts_lifecycle` + QA K y J2 | OK en lógica. El `admin_notices` es fase 2 |
| 16. Agotar intentos → `period_exhausted` | `test_retries_and_exhaustion` + QA J2 | OK |
| 17. Ficha sin puntos | Fase 3 | Fuera de fase 1 |
| 18. Registry de pestañas | Fase 2 | Fuera de fase 1 |
| 19. Suite 100 % verde, versión 4.5.0 | `run-tests.php` verde. La versión sigue en 4.4.2 por decisión del dev (la sube QA al cierre de la fase 4) | OK (suite). Versión pendiente hasta cerrar las fases |

## Bugs y hallazgos
Ninguno es bloqueante para la fase 1.

### BUG-01 — Lock no atómico con `notoptions` desactualizada (Menor)
- **Dónde:** `METM_Sismap_Repository::acquire_lock()`.
- **Pasos:** en una petición A, `get_option('metm_sismap_lock_junta')` (deja la clave en `notoptions`). Otra petición B inserta el lock con un `time()` anterior. A llama a `acquire_lock('junta')`.
- **Esperado (ADR 2.3):** `false`, "atómico por la clave única `option_name`".
- **Obtenido:** `true` (reproducido de forma determinista). `add_option` de WordPress hace `INSERT ... ON DUPLICATE KEY UPDATE`: si la caché de `notoptions` dice que no existe, salta la comprobación y el `INSERT` sobrescribe en vez de fallar.
- **Alcance real:** con 6 procesos en paralelo ganó 1 en las 4 rondas (cuando coincide el segundo, los valores iguales no cambian filas y devuelve `false`). La carrera real exige otro segundo o una caché persistente (Redis o Memcached) con `notoptions` obsoleto. La consecuencia es una sincronización duplicada que no corrompe (snapshots distintos).
- **Sugerencia:** `INSERT IGNORE` directo con comprobación de `rows_affected`, o `GET_LOCK()`.

### BUG-02 — `substr(...,0,191)` en bytes puede cortar un carácter multibyte (Menor)
- **Dónde:** `publish_snapshot` (nombre, URL e ícono) y el importador (`substr($title, 0, 191)`).
- **Pasos:** nombre o título con más de 95 caracteres acentuados (p. ej. 150 × `Ñ` → corte en el byte 191).
- **Esperado:** truncado a 191 caracteres UTF-8 válidos.
- **Obtenido:** UTF-8 inválido; `wpdb` rechaza el `INSERT` ("contains invalid data"). Todo el lote de 100 filas falla y la sincronización queda en `error` ("insercion parcial"). En el importador, esa entidad se omite en silencio.
- **Probabilidad:** muy baja con nombres reales de SISMAP (< 100 caracteres).
- **Sugerencia:** `mb_strcut($s, 0, 191, 'UTF-8')` o `mb_substr`.

### BUG-03 — `dbDelta` reporta "Changed type" en cada versión nueva en MySQL < 8.0.19 y MariaDB (Menor, informativo)
- **Pasos:** ejecutar `dbDelta` dos veces sobre el DDL en MySQL 8.0.16 o MariaDB 10.6.
- **Obtenido:** la 2.ª pasada emite 9 `ALTER` no-op ("Changed type of … from smallint(5) unsigned to SMALLINT UNSIGNED", y lo mismo con `int(10)`). El esquema final es idéntico, así que es inocuo. Solo ocurre al subir `METM_SISMAP_DB_VERSION`. En MySQL 8.4 la 2.ª pasada es limpia.
- **Sugerencia:** declarar `SMALLINT(5) UNSIGNED` e `INT(10) UNSIGNED`.

### HALLAZGOS informativos
- **BUG-04 (cobertura de tests):** los fixtures `sismap-ranking-16/17.html` tienen 9 filas cada uno. Ningún test del repo afirma 112/112 y 55/55 con ID. Eso solo se comprobó aquí, en vivo. Se sugiere un test que lea el HTML completo, o un fixture completo, para detectar un cambio de marcado de SISMAP.
- **INFO-05:** `METM_Sismap_Memory_Store` y el adaptador `wpdb` difieren en `!=` sobre NULL (en SQL excluye los NULL; en memoria los incluye) y en la sensibilidad de mayúsculas y acentos de `=` en cadenas. Hoy no se usa `!=` ni se filtra por columnas de texto libre, así que no afecta, pero hay que tenerlo en cuenta si se añaden filtros.
- **INFO-06:** si `dbDelta` no puede crear las tablas (permisos), `maybe_install` repite el intento (7 consultas y un `CREATE` fallido) en cada `admin_init` y en cada sincronización. Con `WP_DEBUG` logueará un error de BD por petición de admin. Se sugiere recordar el fallo con un transient corto.
- **INFO-07:** el flujo con ACF `puntuacion_sismap` presente: ante un conflicto, la card devuelve el respaldo ACF etiquetado `is_fallback = true` y no `null`. Es coherente con el diseño ("Fallback ACF/meta"), pero el criterio 6 del ADR dice "card `null`" y solo se cumple sin esa meta.

## Qué quedó sin verificar
- **MySQL de producción:** solo se probaron MySQL 8.0.16, 8.4.0 y MariaDB 10.6.23. No se probó MySQL 5.7, MariaDB 11 ni un `CREATE` con permisos reducidos (solo el fallo simulado con nombre largo).
- **Carga concurrente real de visitantes.** El lock se probó con 6 procesos y con el caso determinista; no hay prueba de carga.
- **Persistent object cache** (Redis o Memcached): no está instalada. Se razonó sobre ella en BUG-01, pero no se ejecutó.
- **Cron real de WordPress** disparado por el servidor web. Se probaron las funciones con reloj inyectado y el programador real de eventos (`wp_schedule_event`), no el disparo por visita ni `wp cron event run`.
- **Hooks con el tema activo.** Se cargaron las clases directamente. No se ejercitó `Scheduler::register()` ni `after_switch_theme` dentro del tema real. La BD del sitio no se modificó por instrucción, por lo que no se activó el tema.
- **El tema real en el navegador.** La card se renderizó por `include`; no se comprobó la página de una entidad. La fase 3 (plantillas, gráfico, "Corte:") no existe aún, por lo que no hay verificación visual ni WCAG que hacer.
- **Fases 2 y 3 del ADR:** `site-settings`, `sismap-admin`, ACF y `acf/save_post`, aviso en pantalla, UI y gráfico (criterios 7, 12, 17 y 18, y la parte visual del 14 y el 15).
- **Estabilidad mes a mes de los IDs de organismo SISMAP.** Sigue siendo [Especulando]; solo se confirmó dentro del mismo día.
- **Versión 4.5.0, README y changelog:** no se tocaron (el dev los difiere a la fase 4).

## Veredicto: **APROBADO** (fase 1)
Sobre MySQL real el DDL, `dbDelta`, los 3 índices únicos, los tipos `DECIMAL`, el charset `utf8mb4` y el adaptador `$wpdb` funcionan, y se ejecutó un ciclo completo con el HTML real y los datos reales del sitio. Todo coincide con lo que declara el dev: 112/112, 55/55, Altamira, Jaibón y 5.369 filas importadas. Las lecturas no descargan ni programan nada. El scheduler cumple la matriz de la sección 10. La suite del repo y `php -l` están en verde. Los 3 bugs son menores y no bloquean (recomendado corregirlos en la fase 2, sobre todo BUG-01 y BUG-02). Queda pendiente la validación de las fases 2 y 3.
