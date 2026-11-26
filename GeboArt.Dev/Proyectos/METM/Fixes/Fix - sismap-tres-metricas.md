---
tags: [METM, fix]
---
# Fix - sismap-tres-metricas

Proyecto: [[Proyectos/METM/METM]]

## Alcance
Capa de datos de `METM_Sismap_Service`: exponer Promedio General, Gestión Interna y Servicios por entidad. La plantilla de la tarjeta queda para frontend-dev.

## Fuente
`RankingConbinado?tipoOrganismoID=17|16&RankingFavorito=False`: HTML de tabla, columnas puesto | nombre | Promedio General | Gestión Interna | Servicios. Sin endpoint JSON. El puesto es por Promedio General.
Antes se leía `RankingView` (solo Gestión Interna, puesto por esa métrica): 87.40 % #1 de Altamira era Gestión Interna; su promedio general real es 91.35 (#2).

## Datos devueltos (`get_entity_data` / `metm_get_sismap_data`)
Nuevas: `promedio_general`, `gestion_interna`, `servicios` (float 0-100 o null). `puntuacion` = promedio_general (compat). Se mantienen `ranking_posicion`, `total_organismos`, `ranking_url`, `sismap_url`, `color_icon`, `color_label`, `organismo_nombre`, `fecha_actualizacion`, `is_fallback`.

## Decisiones
- Constantes `FETCH_URL_*` nuevas; `URL_*` (RankingView) se conservan como enlace público.
- Caché sin `gestion_interna` se refresca; si HTTP falla se usa la caché legada con métricas null.
- Valores no numéricos o fuera de 0-100 pasan a null.

## Limitaciones
La fuente solo lista 112 ayuntamientos y 55 juntas con datos (no 158/235). `total_organismos` = filas parseadas. Fallback ACF/meta sin gestión ni servicios (null).

## Tests
`php tests/run-tests.php`: 100 % OK (nuevo `test_combined_ranking_three_metrics`).

## Correcciones tras code-reviewer (CAMBIOS REQUERIDOS)
Bloqueante
- Caché de fallos: transient `metm_sismap_fail_<tipo>` (15 min) en cada rama de error de `sync_ranking` (WP_Error, HTTP != 200, cuerpo vacío, 0 items, conteo anómalo). `get_ranking` sirve la caché si existe (incluso formato antiguo, sin llamar a la red) y solo sincroniza si no hay caché y no hay fallo reciente. Timeout 8 s. TTL de datos 48 h (CACHE_TTL = 172800); refresco por cron diario. Éxito borra el flag de fallo. Test: dos lecturas con HTTP 500 = 1 llamada.
Mayores
- Eliminado `sslverify => false`.
- `sanitize_sismap_url()` privada (solo `/ruta` sin `//` o `https://sismap.gob.do/...`, sin espacios/control/backslash); usada en parser antiguo (enlace e icono), combinado y en lectura de `get_entity_data` (protege cachés ya sembradas). `ranking_url` siempre sale de `get_ranking_url()`.
- Búsqueda: exactas múltiples (homónimos) = null; parcial exige >= 6 caracteres en la cadena más corta, desempate por menor diferencia de longitud, null si sigue empatado; `similar_text` no aplica a nombres < 6 caracteres.
- `puntuacion` = null si el promedio no es numérico; card usa isset+is_numeric (0.00 real visible). Consumidores en single-ayuntamiento/single-junta-municipal usan `!empty()`: con null siguen funcionando, sin cambios.
Menores
- `limit_response_size` 2 MB; `error_log` con `preg_last_error()` si el parseo da 0 items.
- Sin mínimos 158/235: vacío => `total_organismos` 0 y la card omite "de N". No se sobrescribe una caché válida si el conteo nuevo es 0 o < 50 % del cacheado.
- `switch_theme` => `wp_clear_scheduled_hook(CRON_HOOK)`.
- Card: fecha inválida no se muestra; URL del ranking vía `get_ranking_url()`; eliminado `$color_icon`.
- Test de escapado real: href hostil (`javascript:`, `.evil.tld`, `https://evil.tld`, `//evil.tld`) sembrado en caché no aparece en el HTML; mock `esc_url` del bootstrap rechaza esquemas no http(s).
Tests: `php tests/run-tests.php` 100 % OK.

## Correccion: card mostraba datos viejos (87.40 / "Puesto #1 de 160") - v. posterior
Causa raiz (confirmada): transient `metm_sismap_ranking_ayuntamientos` de formato antiguo (RankingView, 160 organismos, Altamira 87.40 #1, sin gestion_interna/servicios). Tras el cambio anterior `get_ranking` servia cualquier cache existente sin refrescarla (solo el cron la actualizaba). Fuente real verificada: RankingConbinado ayuntamientos = 112 filas; Altamira puesto 2, 91.35 / 87.40 / 95.30; Villa Gonzalez #1 92.50/86.60/98.40; San Francisco de Macoris #3 87.97/79.63/96.30; el parser y el matching ("Ayuntamiento de Altamira" -> "altamira") los extraen bien. "160" y "Puesto" descartan el fallback ACF (este no tiene puesto).
Cambios en `class-sismap-service.php`:
- `SCHEMA_VERSION = 2` guardado en el transient (`parse_ranking_html`); `get_cached_ranking` trata cualquier cache sin esa version como inexistente y la borra. Primera visita tras desplegar sincroniza (respeta fallo 15 min). Si falla: no hay datos (card "En evaluacion"/"—"), nunca el 87.40 viejo.
- Lock `metm_sismap_lock_<tipo>` (60 s) alrededor de `sync_ranking` en `get_ranking` (try/finally, se borra al terminar).
- Fallback ACF/meta: `puntuacion` y `promedio_general` = null (el valor guardado no es el promedio combinado).
- Menores: `(int) ($matched_item['ranking_posicion'] ?? 0)`, `$item['nombre_normalizado'] ?? ''`, similar_text devuelve null si el segundo mejor empata con el mejor.
- No existe otra cache/opcion con el ranking (solo transients del servicio; ACF `puntuacion_sismap` se usa aparte en indicadores).
Tests: `test_stale_cache_is_refreshed`, `test_lock_and_ambiguity_and_fallback`; `php tests/run-tests.php` 100 % OK.
Accion del dueno: basta recargar la ficha (se refresca sola, ~8 s la primera vez); opcional borrar transients `metm_sismap_*` o ejecutar el cron.

## Ronda 3: endurecimiento del matching (rechazo QA por falsos positivos)

Problema: SISMAP lista solo 112 ayuntamientos y 55 juntas; el matching por subcadena y similar_text >= 75 % asignaba datos de otra entidad (La Vega -> La Ortega; San Juan -> El Rosario - San Juan de la Maguana; El Pino -> El Pinar; Jarabacoa -> Canabacoa; San Víctor -> La Victoria; Samaná -> El Limón - Samaná).

Cambio en `find_entity_in_ranking` (inc/api/services/class-sismap-service.php):
- Etapa 1: nombre completo normalizado exacto (homónimos -> null).
- Etapa 2: nombre propio completo por palabras enteras (cabeza del nombre o alias tras coma/paréntesis), solo con un único candidato; si el objetivo trae municipio ("El Limón - Samaná" o "El Limón, Samaná") debe coincidir con el contexto del ítem.
- Eliminadas subcadena y similar_text; constante MIN_PARTIAL_LENGTH retirada. El municipio tras guion de una junta NO sirve como nombre (Samaná no resuelve a "El Limón - Samaná").
- `normalize_name($name, $keep_markers=false)` admite marcadores de segmento; nuevo helper privado `parse_name_parts`.
- Corregida la taxonomía de juntas en `get_entity_data` ('distrito_municipal' -> 'distrito-municipal').
- single-ayuntamiento.php / single-junta-municipal.php: `isset(...) && is_numeric(...)` en lugar de `!empty(puntuacion)`.

Verificación con HTML real (curl TLS verificado): 112/112 ayuntamientos y 55/55 juntas resuelven por nombre completo; por nombre corto 112/112 y 53/55 (las dos juntas "El Limón" son ambiguas -> null); 0 coincidencias erróneas. Casos negativos de QA devuelven null. Cruce ayuntamientos vs juntas: solo "Nizao" coincide con "Nizao - Las Auyamas" (limitación aceptada: no ocurre en producción porque el tipo selecciona el ranking).
Limitación conocida: "La Vega" (nombre corto de "La Concepción de La Vega") y similares quedan en "En evaluación" por seguridad.
Tests: negativos/positivos con nombres reales en tests/test-sismap-service.php; se reescribieron los asserts que dependían de subcadena ('caleta norte') y similar_text (comportamiento defectuoso).

## Ronda 4: alias oficiales, contexto simétrico y caché de matching (code-reviewer: CAMBIOS REQUERIDOS)

Método: se descargaron con curl (TLS verificado) RankingConbinado tipo 17 (112 filas) y 16 (55 filas) y se cruzaron con las entidades reales del sitio (volcado local.sql: 158 ayuntamientos, 235 juntas publicadas, taxonomías 'municipio' y 'distrito-municipal'), usando los nombres que arman las plantillas (término de taxonomía; para juntas, distrito + municipio).

Hallazgo: la lista de ejemplo del reviewer no era fiable. Higüey, Puerto Plata, Barahona, Mao y Monte Cristi ya resuelven (el sitio usa el mismo nombre; solo cambia la tilde). Solo 5 ayuntamientos y 5 juntas necesitaban alias.

Cambios en `inc/api/services/class-sismap-service.php`:
- Constante `NAME_ALIASES` (nombre del sitio normalizado -> oficial SISMAP normalizado), aplicada antes de la etapa exacta: santiago -> santiago de los caballeros; la vega -> la concepcion de la vega; azua -> azua de compostela; san juan -> san juan de la maguana; bisono -> villa bisono navarrete; canca la reyna -> canca la reina; don juan rodriguez barranca -> don juan rodriguez; el estrecho de luperon omar bross -> estrecho. Los alias también se aplican al municipio (contexto) de la consulta.
- Sufijo "(D.M.)" del sitio se ignora al buscar (permite exactos como "Verón Punta Cana", "Las Lagunas Moca", "Palmarejo-Villa Linda").
- Contexto simétrico: si cualquiera de los dos lados trae municipio, ambos deben traerlo y coincidir (cierra 'El Rosario' -> 'El Rosario - San Juan de la Maguana' y 'El Limón - Samaná' -> 'El Limón').
- Alias tras coma/paréntesis solo si ninguna fila tiene esa cabeza y un único ítem lo contiene.
- `get_entity_data`: candidatos en orden: ACF `sismap_nombre_oficial` (opcional), para juntas '<distrito> - <municipio>' (taxonomía municipio), distrito/entity_name, título. Caché estática por tipo|post|candidatos|huella del ranking; `reset_match_cache()` público.
- Plantillas single-ayuntamiento/single-junta-municipal: `is_numeric($puntuacion_sismap["value"] ?? null)`.

Resultado con HTML real y entidades reales del sitio: 112/112 filas de ayuntamientos y 55/55 de juntas resuelven; 112 de 158 ayuntamientos y 56 de 235 juntas del sitio (el resto no está en el ranking SISMAP, por lo que quedan sin dato: correcto). Única duplicidad: la fila "Jaibón (Pueblo Nuevo)" la resuelven dos juntas del sitio ("Jaibón" de Laguna Salada y "Jaibón (Pueblo Nuevo)" con municipio Mao); SISMAP no trae municipio, dato a depurar en el sitio (se puede fijar con `sismap_nombre_oficial`).
Tests: `test_strict_matching_real_names` actualizado (La Vega/Santiago/Bisonó positivos por alias; 'El Rosario' sin municipio = null; 'El Limón - Samaná' contra fila sin municipio = null) y nuevo `test_entity_data_candidates_and_cache`. `php tests/run-tests.php` 100 % OK.

## Ronda 5: tests huérfanos, contexto literal, alias por tipo, UTF-8 (code-reviewer: CAMBIOS REQUERIDOS)
- BLOQUEANTE: `test_entity_data_candidates_and_cache()` no se invocaba en `run()`; ahora sí. Script de comparación (definidos vs invocados) sobre `test-sismap-service.php` y `test-sismap-card.php`: sin más métodos huérfanos.
- MAYOR: el contexto de la consulta se compara contra ambos valores (literal y alias de ayuntamiento) con `array_intersect`; 'Pedro García (Santiago) (D.M.) - Santiago' resuelve contra la fila 'Pedro García - Santiago'. Negativos de contexto siguen en verde.
- MENOR: `normalize_name` convierte bytes no UTF-8 (ISO-8859-1) a UTF-8 al inicio (sin depender de mbstring), evitando null/E_DEPRECATED de `preg_replace /u`. Test con "Ban\xED".
- MENOR: `NAME_ALIASES` separado en `NAME_ALIASES_AYUNTAMIENTO` (5) y `NAME_ALIASES_JUNTA` (3). `find_entity_in_ranking($nombre, $items, $tipo = 'ayuntamiento')`; `get_entity_data` pasa el tipo. El alias de contexto (municipio) usa siempre el mapa de ayuntamientos.
- Verificación con HTML real (RankingConbinado 17 y 16, descarga TLS verificada): 112 ayuntamientos y 55 juntas, todos se resuelven a sí mismos; Altamira = #2, 91.35 / 87.40 / 95.30. Suite completa en verde.
- Observación abierta: 'Jaibón (D.M.) - Laguna Salada' y 'Jaibón (Pueblo Nuevo)' resuelven ambos a la fila 'Jaibón (Pueblo Nuevo)' (el paréntesis se trata como alias, no contexto).

## Ronda 6: calificador entre paréntesis de la fila (hallazgo QA media: Jaibón duplicado)
- Causa: el candidato solo-distrito 'Jaibón' coincidía por cabeza con la fila 'Jaibón (Pueblo Nuevo)' e ignoraba el calificador; las juntas 2435 (Laguna Salada) y 2439 (Mao) resolvían a la fila #22.
- Corrección en `class-sismap-service.php`: `parse_name_parts` devuelve además `paren` (contenidos entre paréntesis normalizados, excluyendo '(D.M.)'). `find_entity_in_ranking` recibe un 4.º parámetro opcional `$known_municipios` (get_entity_data pasa los municipios de la taxonomía). En coincidencia por cabeza, si la fila trae calificador entre paréntesis, solo se acepta si la consulta lo menciona (alias/contexto/paréntesis) o coincide con un municipio conocido de la consulta. Las comas (Villa Bisonó, Navarrete) y los guiones (contexto) no se ven afectados.
- Resultado: 2439 resuelve a la fila #22 (por nombre exacto 'Jaibón (Pueblo Nuevo)'); 2435 resuelve a null.
- Verificación con HTML real (RankingConbinado 17 y 16, curl TLS verificado, carpeta nueva) y las 394 entidades de local.sql: 112 de 158 ayuntamientos; juntas 55 de 235 (antes 56, por la duplicidad eliminada); 0 filas de SISMAP sin cruzar; sin filas con más de una entidad del sitio; Verón (Punta Cana), Las Lagunas - Moca, Palmarejo-Villa Linda, Estrecho y Don Juan Rodríguez-Barranca siguen resolviendo.
- Tests: nuevo `test_round6_paren_qualifier_and_aliases` (invocado en `run()`): Jaibón (con y sin municipio conocido), Verón, Las Lagunas, Palmarejo, Villa Bisonó, alias Estrecho y Don Juan Rodríguez-Barranca, y get_entity_data para 2435/2439. Suite completa en verde.

## Ronda 7: conversion Latin-1 y parentesis como alias (hallazgos code-reviewer MAYOR x2, MENOR)
- Causa 1: en `normalize_name` el patron de conversion ISO-8859-1 a UTF-8 estaba escrito con literales UTF-8 y sin /u, por lo que solo cubria `\x80-\xC3` y `\xBF`; los bytes `\xE1 \xE9 \xED \xF1 \xF3 \xFA` no se convertian y el resultado era '' con Deprecated por `preg_replace(null)`.
- Correccion: `preg_replace_callback('/[\x80-\xFF]/', ...)` con escapes ASCII (sin literales no-ASCII en el patron; cada byte Latin-1 pasa a su secuencia UTF-8, sin mbstring) y casts `(string)` en todos los `preg_replace` de `normalize_name`.
- Causa 3: si la consulta casaba por alias, el parentesis de la fila contaba como alias ('Pueblo Nuevo' devolvia 'Jaibon (Pueblo Nuevo)'; 'Punta Cana' devolvia 'Veron (Punta Cana)'). Correccion: `parse_name_parts` excluye de `aliases` los segmentos presentes en `paren`.
- Tests: se reemplazan los literales UTF-8 por `"Ban\xED"`, `"Ba\xF1o"`, `"Sab\xE1na"`, `"Pe\xF1a - Moca"` (con marcadores = 'pena | moca'); nuevos casos Pueblo Nuevo y Punta Cana = null, Jaibon (Pueblo Nuevo) #22 y Veron (Punta Cana) siguen resolviendo (dentro de `test_round6_paren_qualifier_and_aliases`, ya invocado en `run()`). Demostrado: con el patron anterior falla la asercion ISO-8859-1; sin la exclusion de alias falla 'Pueblo Nuevo no resuelve'; con ambas correcciones suite 100% verde.
- Verificacion con HTML real (RankingConbinado 17 y 16 descargado con curl TLS verificado en carpeta nueva) y entidades de local.sql: 112/158 ayuntamientos y 55/235 juntas, 0 filas de SISMAP sin cruzar, sin filas con varias entidades; Altamira #2 91.35/87.40/95.30; 'Pueblo Nuevo' y 'Punta Cana' = null; Jaibon (Pueblo Nuevo) y Veron (Punta Cana) resuelven.


## Ronda 8: card en "En evaluacion" en local (v4.4.1)

**Sintoma:** ficha de entidad con Promedio General "En evaluacion", Gestion Interna/Servicios "—", sin puesto ni "Ver evidencias".

**Evidencia (BD local, prefijo `rdmetm_`, solo lectura):**
- `_transient_metm_sismap_fail_ayuntamiento` = `1` con timeout 1795655249 (puesto ~2 min antes de la consulta) y NO existe `_transient_metm_sismap_ranking_ayuntamientos`: la descarga fallo y nunca se cacheo el ranking.
- `_transient_metm_sismap_ranking_juntas` es de formato antiguo (sin `schema_version`, contiene `RankingView`): se invalida al leerse.
- `debug.log` y `logs/php/error.log` no contenian nada de SISMAP: el camino WP_Error/HTTP no registraba el motivo.

**Causa raiz (medida con cURL bajo el php.ini real del sitio, PHP 8.2.36 de Local):** SSL funciona (bundle `wp-includes/certificates/ca-bundle.crt`, HTTP 200), pero SISMAP tarda en responder `RankingConbinado`: tipo 17 = 13.4 s a 15.7 s hasta el final (208 KB), tipo 16 = 6.0 s a 6.4 s. El timeout de pagina era 8 s, asi que el ranking de ayuntamientos NUNCA se descargaba; el fallo se cacheaba 15 min y no habia reintento util. Hipotesis SSL/CA descartada. Matching descartado: con el HTML real (112 ayuntamientos, 55 juntas) Altamira resuelve #2 (91.35/87.40/95.30), Santiago #8, Bani #4, Moca #5.

**Correccion:**
- Descarga en pagina 8 s; si falla, evento unico `metm_sismap_sync_single` (30 s) y cron diario con 30 s. `FAIL_TTL` 900 a 300.
- Razon del fallo guardada en el transient y en `error_log`.
- `should_verify_ssl()`: siempre verifica; solo en `local`/`development` se puede desactivar con `METM_SISMAP_INSECURE_SSL` o filtro `metm_sismap_sslverify`.
- Reintento manual para administradores (barra de admin, nonce + `manage_options`).
- Card: "Datos no disponibles temporalmente" si no hay ranking descargado; "En evaluacion" solo si el ranking existe y la entidad no figura.
- Tests: `test_round8_*` (servicio) y caso de fallo en `test-sismap-card.php`. Version 4.4.1.

**Para el dueno:** recargar con sesion de admin y pulsar "SISMAP: reintentar sincronizacion" en la barra superior; esperar ~30 s y recargar (WP-Cron necesita visitas).


## Ronda 9: la pagina ya no descarga (v4.4.2)

Hallazgos reviewer MAYOR + menores y QA.

- MAYOR: sin cache, `get_ranking()` descargaba en la pagina con 8 s y SISMAP tarda 13-16 s (ayuntamientos) / ~6 s (juntas): un visitante esperaba ~8 s cada 5 min. Ahora la pagina NUNCA descarga: sin cache solo llama `schedule_background_sync()` (respeta `wp_next_scheduled`, el transient de fallo y el lock) y devuelve la estructura vacia al instante (card "Datos no disponibles temporalmente"). Descarga real: evento unico `metm_sismap_sync_single` (programado para "ya", se dispara en la siguiente visita via WP-Cron, timeout 30 s) y cron diario. Con `DISABLE_WP_CRON` hace falta cron del sistema (documentado en README).
- `clear_failure_state()` ya no borra el lock activo; `sync_single()` toma el lock (`LOCK_TTL`+30 s) y lo libera en `finally`; no inicia si hay lock.
- `unschedule_cron()` limpia tambien `CRON_SINGLE_HOOK` con `['ayuntamiento']` y `['junta']`.
- `maybe_handle_refresh()` delega en `handle_refresh_request()` (testeable, sin exit). Tests reales: nonce invalido, sin `manage_options`, admin valido. Mocks en `tests/bootstrap.php` (`wp_verify_nonce`, `current_user_can`, `add_query_arg`, `wp_unslash`).
- SSL: `should_verify_ssl()` delega en `resolve_ssl_verify(env, insecure, filter)` pura; test en subproceso PHP con la constante definida (production/staging true, local/development false).
- Mock `wp_next_scheduled` considera hook+args de eventos unicos; el test afirma 0 peticiones HTTP en pagina y UN evento programado en lecturas repetidas.
- `fail_sync()` reemplaza cualquier `esquema://...` (credenciales y query) por `[url]` antes de guardar y registrar.
- Verificacion con HTML real (curl TLS verificado, 13.8 s tipo 17, 6.2 s tipo 16): Altamira #2 91.35/87.40/95.30; 112 ayuntamientos, 55 juntas.

**Para el dueno:** la primera visita sin cache mostrara "Datos no disponibles temporalmente" hasta que el cron en segundo plano termine (~15-30 s tras la siguiente visita). Acelerar: sesion de admin, pulsar "SISMAP: reintentar sincronizacion" y recargar tras ~30 s.

## Ronda 8: card en "En evaluacion" en local (v4.4.1)

**Sintoma:** ficha de entidad con Promedio General "En evaluacion", Gestion Interna/Servicios "—", sin puesto ni "Ver evidencias".

**Evidencia (BD local, prefijo `rdmetm_`, solo lectura):**
- `_transient_metm_sismap_fail_ayuntamiento` = `1` con timeout 1795655249 (puesto ~2 min antes de la consulta) y NO existe `_transient_metm_sismap_ranking_ayuntamientos`: la descarga fallo y nunca se cacheo el ranking.
- `_transient_metm_sismap_ranking_juntas` es de formato antiguo (sin `schema_version`, contiene `RankingView`): se invalida al leerse.
- `debug.log` y `logs/php/error.log` no contenian nada de SISMAP: el camino WP_Error/HTTP no registraba el motivo.

**Causa raiz (medida con cURL bajo el php.ini real del sitio, PHP 8.2.36 de Local):** SSL funciona (bundle `wp-includes/certificates/ca-bundle.crt`, HTTP 200), pero SISMAP tarda en responder `RankingConbinado`: tipo 17 = 13.4 s a 15.7 s hasta primer byte (208 KB), tipo 16 = 6.0 s a 6.4 s. El timeout de pagina era 8 s, asi que el ranking de ayuntamientos NUNCA se descargaba; el fallo se cacheaba 15 min y no habia reintento util. Hipotesis SSL/CA descartada; matching descartado: con el HTML real (112 ayuntamientos, 55 juntas) Altamira resuelve #2 (91.35/87.40/95.30), Santiago #8, Bani #4, Moca #5.

**Correccion:**
- Descarga en pagina 8 s; si falla, evento unico `metm_sismap_sync_single` (30 s) y cron diario con 30 s. `FAIL_TTL` 900 a 300.
- Razon del fallo guardada en el transient y en `error_log`.
- `should_verify_ssl()`: siempre verifica; solo en `local`/`development` se puede desactivar con `METM_SISMAP_INSECURE_SSL` o filtro `metm_sismap_sslverify`.
- Reintento manual para administradores (barra de admin, nonce + `manage_options`).
- Card: "Datos no disponibles temporalmente" si no hay ranking descargado; "En evaluacion" solo si el ranking existe y la entidad no figura.
- Tests: `test_round8_*` (servicio) y caso de fallo en `test-sismap-card.php`. Version 4.4.1.

**Para el dueno:** recargar con sesion de admin y pulsar "SISMAP: reintentar sincronizacion" en la barra superior; luego recargar 1-2 veces tras ~30 s (WP-Cron necesita visitas).
