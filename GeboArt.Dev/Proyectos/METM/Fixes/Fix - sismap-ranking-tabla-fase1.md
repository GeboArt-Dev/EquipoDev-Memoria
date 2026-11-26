---
tags: [METM, fix]
fecha: 2026-11-26
---
# Fix - sismap-ranking-tabla-fase1

Proyecto: [[Proyectos/METM/METM]] · ADR rector: [[Proyectos/METM/ADR/ADR 001 - sismap-sync-mensual-y-tabla-ranking]] (aprobado)

Implementación de las **fases 0 y 1** del ADR 001 sobre `Development` (v4.4.2, sin subir versión: la 4.5.0 la sube QA al final). Sin push. Fases 2 (admin, ACF, `acf/save_post`, aviso en pantalla) y 3 (UI, gráfico, dashboard) pendientes.

## T0 - descarga real (2026-11-26)
- `curl` con TLS verificado (sin `-k`), `--max-time 90`, carpeta nueva y vacía del scratchpad. Tipo 17: HTTP 200, 208.160 bytes, 16,8 s. Tipo 16: HTTP 200, 111.352 bytes, 6,9 s.
- Ayuntamientos: **112 filas, 112 con ID** (112 IDs únicos). Juntas: **55 filas, 55 con ID** (55 únicos). En ambos casos el ID de la celda Gestión Interna (`OrganismoEvidenciasMunicipales/id/<n>`) y el de Servicios (`OrganismoEvidenciasServicio/id/<n>`) coinciden fila a fila. Sin nombres normalizados repetidos.
- El parser (`parse_ranking_html`) extrae `sismap_organismo_id` en las 167 filas.
- Referencias para comparar el mes siguiente (estabilidad del ID, aún [Especulando]):

| Organismo | Puesto | ID | Promedio / Gestión / Servicios |
|---|---|---|---|
| Ayuntamiento de Altamira | 2 | 21202 | 91.35 / 87.40 / 95.30 |
| Junta de D.M. Jaibón (Pueblo Nuevo) (post 2439) | 22 | 21698 | 36.85 / 73.70 / 0.00 |
| Junta de D.M. Estrecho | 25 | 21842 | 35.11 / 70.22 / 0.00 |
| Junta de D.M. Hato Viejo | 55 | 21696 | 10.76 / 21.52 / 0.00 |

- Jaibón de Laguna Salada (post 2435) sigue sin fila (null).
- Prueba de integración sobre datos reales, solo lectura de la BD local (393 entidades con título y términos, HTML de T0, almacén en memoria): 112/112 ayuntamientos y 55/55 juntas cruzados, `conflicts_count = 0`, 112 + 55 vínculos `origen = nombre`; métodos: ayuntamientos 106 exacto / 5 alias / 1 cabeza, juntas 47 exacto / 3 alias / 5 cabeza. Post 87 → #91, post 2439 → #22, post 2435 → null. Cruce de ambos tipos en 0,22 s.
- Histórico real (SELECT): 393 entidades con `sostenibilidad_sismap`, **5.369 filas** (no ~3.900 como estimaba el ADR), 0 años inválidos, 0 puntuaciones no numéricas ni > 100, 26 valores `0.00`, 0 `sismap_nombre_oficial` guardados. Importador sobre ese volumen: 8 lotes de 50, 5.369 filas, 0 descartes, 36 snapshots importados (18 por tipo), 5,3 s en memoria; reimportar no duplica (post 87: 19 filas antes y después, 18 importadas + 1 de SISMAP).

## Qué se hizo (Fase 1)
Archivos nuevos (`inc/api/services/`):
- `class-sismap-store.php`: `METM_Sismap_Schema` (DDL dbDelta de las 3 tablas, columnas con tipo), `METM_Sismap_Store_Interface`, `METM_Sismap_Wpdb_Store` (SQL siempre con plantilla + `prepare()`, listas blancas de columnas y operadores) y `METM_Sismap_Memory_Store` (pruebas; replica las claves únicas).
- `class-sismap-repository.php`: `maybe_install` (una vez por versión, verifica con `SHOW TABLES` solo al instalar), snapshots, filas, vínculos, puntero `metm_sismap_current`, lock atómico por opción (`add_option`, huérfano > 90 s), alertas (`set/clear/get/dismiss/get_visible`), `get_history_for_post`, `query_post_ids`, `get_cache_salt`, utilidades de zona horaria. Sin `purge()` ni retención.
- `class-sismap-scheduler.php`: ajustes (día 1, 03:00, activo, 24 intentos; validación todo o nada), `is_due()` puro, `build_state`, `run_due_check` (instala, migra, re-cruza matcher viejo, avanza importación y sincroniza), `schedule_sync_now` (enfriamiento 60 s, sin `spawn_cron()` con `DISABLE_WP_CRON`), `ensure_scheduled` (elimina el cron diario heredado, programa `metm_sismap_due_check` hourly), `on_switch_theme`, `unschedule_all`.
- `class-sismap-legacy-importer.php`: lectura de las metas del repeater (solo lectura), normalización (mapa cerrado de meses, año `^\d{4}$` entre 2015 y el actual, 0-100), upsert idempotente por (tipo, periodo), borrado de la fila derivada si el periodo desaparece del repeater, `import_all` por lotes con cursor `metm_sismap_legacy_import_cursor`.

Modificados: `class-sismap-service.php` (sincronización con snapshots, cruce manual > vínculo > nombre, vínculos y conflictos, `confirm_link`/`revoke_link`/`rematch_snapshot`/`rematch_post`/`rematch_outdated`, `migrate_transients`, lectura de la card desde la tabla con respaldo al transient, `sismap_organismo_id` en el parser, `metm_get_sismap_history`), `class-api-bootstrap.php` (requires) y las pruebas.

Pruebas: `tests/test-sismap-repository.php`, `test-sismap-scheduler.php`, `test-sismap-vinculo.php`, `test-sismap-legacy-importer.php`, `sismap-test-helper.php`, `fixtures/sismap-ranking-17.html|16.html` (filas reales verbatim de T0) y mocks nuevos en `tests/bootstrap.php`.

## Cambios en pruebas existentes (cambio de contrato)
`tests/test-sismap-service.php`, solo donde el ADR cambia el contrato:
- Cron: ya no hay `metm_sismap_sync_cron` diario; hay `metm_sismap_due_check` hourly (`test_cron_registration`, `test_cron_unschedule`).
- La página no programa eventos únicos ni descarga (`test_failure_cache_and_http_args`, `test_round8_...`).
- El lock es una opción atómica `metm_sismap_lock_<tipo>`, no un transient (tres tests).
El resto (parser, matching estricto, SSL, URLs, guardia del 50 %, razón del fallo) pasa sin cambios porque, sin esquema disponible, la sincronización usa la ruta de transient 4.4.x.

## Desviaciones de implementación (para añadir al ADR en la sección "Desviaciones de implementación")
1. **Archivo extra** `class-sismap-store.php` (el ADR lista tres archivos; la interfaz y los adaptadores necesitan sitio propio). `class-sismap-service.php` hace `require_once` de sus dependencias porque `helpers-territorio.php` lo carga antes del bootstrap de la API.
2. **Opciones nuevas** (no autoload): `metm_sismap_conflicts` (conflictos `organismo_duplicado`, ver 4) y `metm_sismap_cache_bump` (invalida cachés y alimenta `get_cache_salt()`). Transient nuevo `metm_sismap_manual_cooldown` (60 s para "Sincronizar ahora").
3. **Esquema no disponible** (`dbDelta` falla): `sync_type` usa la ruta legada de transient en lugar de abortar, y la card sigue leyendo el transient. Es la opción más conservadora y mantiene verdes los tests de 4.4.x.
4. **`organismo_duplicado`**: la tabla de vínculos no puede guardar un segundo vínculo sobre el mismo organismo (`uq_tipo_organismo`), así que la entidad que pierde la fila se registra en la opción `metm_sismap_conflicts` (post, código, organismo, nombre) y cuenta en `conflicts_count`. Si la que pierde tenía vínculo (porque gana un manual), ese vínculo pasa a `conflicto/organismo_duplicado`. La fase 2 puede leerlo para "Vínculos y conflictos".
5. **Recuperación automática** de `revisar`/`conflicto` a `activo` solo cuando el vínculo vuelve a ser exactamente consistente (mismo ID y mismo nombre normalizado que `nombre_sismap`). No se sobrescribe ningún dato; cualquier otra salida exige `confirm_link`/`revoke_link`.
6. **`revoke_link`** deja el vínculo `revocado` y re-cruza el snapshot vigente por nombre: si el nombre resuelve una fila, el vínculo se reactiva con `origen = nombre` sobre esa fila; si no resuelve, queda `revocado` sin dato.
7. **`nombre_apunta_a_otro`**: `propuesta_organismo_id`/`propuesta_nombre` apuntan a la fila a la que resuelve el nombre del sitio (confirmar reasigna el vínculo a esa fila).
8. **`calentamiento` también respeta** el tope de intentos y la espera de 1 h tras un fallo (el ADR no lo precisa).
9. **Sin ACF en la importación**: se leen directamente las metas `sostenibilidad_sismap_<i>_*` (el ADR admite ambas). Etiquetas de `label` con un mapa fijo en español (`Sep 2021`, `Dic 2025`), no `wp_date('M Y')`, para que no dependan del locale.
10. **`rematch_post()`** re-cruza el tipo completo (no solo el post). Es simple y correcto; la fase 2 puede optimizarlo si hace falta. Una entidad publicada entre sincronizaciones no tiene fila hasta el siguiente cruce (la lectura de la card es solo por `post_id`, sin matching en página).
11. **`get_ranking()`** en modo tabla añade las claves `snapshot_id` y `periodo`; `http_ms` se guarda también cuando es 0.
12. **Seams de prueba** en el repositorio: `use_store()` y `set_clock()`.
13. **`sync_single`** usa `trigger_source = calentamiento` si el tipo no tiene ningún ok `sismap`, y `manual` en otro caso.

## Estado de verificación
- `php -d zend.assertions=1 -d assert.exception=1 tests/run-tests.php` y `php -l` de todos los archivos tocados: en verde.
- **No verificado contra MySQL real**: el DDL y el adaptador `$wpdb` se probaron con un `$wpdb` simulado que registra las sentencias (por instrucción no se creó ninguna tabla en la BD local). QA debe cargar el sitio en Local y comprobar `dbDelta`, las 3 tablas, los índices y el primer ciclo (migración, importación en 8 lotes, calentamiento).
- `README.md`, `style.css` y `package.json` siguen en 4.4.2; el README aún describe que la página programa el evento único (ya no) y debe actualizarse en la 4.5.0.

## Pendiente para fases 2 y 3
- Fase 2: `inc/site-settings.php` (registry y router), `inc/sismap-admin.php` (pestaña, handler puro con todas las `op`, `admin_notices`/`dismiss_alert`, vista de datos), `inc/acf-fields-sismap.php`, hook `acf/save_post` (`rematch_post` + `import_legacy_history_for_post`), `functions.php` y la barra de admin a `sync_now`. La lógica ya expuesta: `Scheduler::validate_settings/save_settings/schedule_sync_now`, `Service::confirm_link/revoke_link/rematch_snapshot/rematch_post`, `Importer::restart/import_legacy_history_for_post`, `Repository::get_visible_alerts/dismiss_alert/get_conflicts`.
- Fase 3: card "Corte: <mes año>", plantillas de ficha con `metm_get_sismap_history`, `enqueue-scripts.php`, generador del gráfico, card del dashboard.
