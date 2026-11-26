---
tags: [METM, qa]
---
# QA - sismap-card-tres-metricas
Proyecto: [[METM]] · [[Proyectos/METM/Inicio]]

Revisión 4 (re-validación de la "Ronda 4": alias, sufijo (D.M.), contexto simétrico de municipio, candidatos en `get_entity_data`, caché estática con `reset_match_cache()`). Revisiones 1-3 quedan superadas. Datos reales: SISMAP RankingConbinado descargado con curl (TLS verificado, sin `-k`), tipo 17 = 112 filas, tipo 16 = 55 filas (HTML en carpeta nueva del scratchpad). Entidades del sitio extraídas de `app/sql/local.sql` (prefijo `rdmetm_`): 158 ayuntamientos y 235 juntas publicadas (+1 junta privada, excluida). Scripts QA fuera del repo.

Nota de proceso: durante la revisión el dev modificó el servicio (16:47:05): `NAME_ALIASES` pasó a `NAME_ALIASES_AYUNTAMIENTO` / `NAME_ALIASES_JUNTA` (alias por tipo) y `find_entity_in_ranking` recibió el parámetro `$type`. Todo lo reportado abajo se re-ejecutó contra esa versión final (service 37 803 bytes, tests 54 316 bytes).

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. Falsos positivos cerrados: "El Rosario" sin municipio = null; "El Rosario - San Juan de la Maguana" = #13; "El Rosario - Pueblo Viejo" = null; "El Limón - Samaná" contra fila "El Limón" sin municipio = null (contra fila real = #40); "El Limón" solo = null | Script QA con HTML real tipo 16 + fila sintética; unit `test_entity_data_candidates_and_cache` y bloque Ronda 5 (líneas 599-602, 849-857) | OK |
| 1b. La Vega, San Juan, El Pino, Jarabacoa, San Víctor, Samaná, Santo Domingo Este contra ranking de juntas = null | Script QA tipo 16 (7/7 null) | OK |
| 2. Alias de ayuntamiento: Santiago #8, La Vega #19, Azua #21, San Juan #24, Bisonó #49 | Script QA tipo 17 + unit líneas 572-584 | OK |
| 2b. Alias de junta: Canca la Reyna #1, Don Juan Rodríguez-Barranca #29, El Estrecho De Luperón Omar Bross #25 (y "Estrecho" #25); alias no cruzan de tipo (Canca la Reyna contra ayuntamientos = null; Santiago contra juntas = null) | Script QA; unit Ronda 5 (líneas 859-864) cubre Canca/tipo. Estrecho y Don Juan Rodríguez-Barranca NO tienen unit test (ver Obs. B) | OK (resolución) / cobertura unitaria parcial |
| 2c. Fiabilidad del alias "Estrecho" | Evidencia en SISMAP: la página `OrganismoEvidenciasMunicipales/id/21842` de la fila "Estrecho" lista evidencias "COMITE JUNTA DISTRITAL EL ESTRECHO OMAR BROS", "RSOLUCION PRESUPUESTO EL ESTRECHO LUPERON OMAR BROOS", "(53) EL ESTRECHO OMAR BROSS". En el sitio solo existe un término con "Estrecho" (id 357, "El Estrecho De Luperón Omar Bross (D.M.)"); en tipo 16 solo hay una fila "Estrecho". Resolución por alias correcta | OK (firme con evidencia; la menos firme por ser alias no literal, pero no hay homónimo en ninguno de los dos lados) |
| 3. Altamira #2, 91.35 / 87.40 / 95.30 | Script QA vía `metm_get_sismap_data` con ranking real | OK |
| 4. Cruce con `local.sql`: ayuntamientos | 158 publicados: 112 resuelven, 46 sin resolver; filas SISMAP sin cruzar: 0; filas con más de una entidad: 0. Las 46 no resueltas no existen en SISMAP (revisadas por palabra completa: solo "Cabrera" y "Cristóbal" aparecen como parte de "Loma de Cabrera" / "San Cristóbal", que son otras entidades; null correcto) | OK |
| 4b. Cruce con `local.sql`: juntas | 235 publicadas: 56 resuelven (55 filas), 179 sin resolver; filas SISMAP sin cruzar: 0; 1 fila con 2 entidades (Jaibón, ver Bug 1). Las 179 no resueltas: solo 5 presentan coincidencia parcial con una fila (Guayabo vs Guayabo Dulce, Yaque vs Hato del Yaque, Las Lagunas (Padre Las Casas) vs Las Lagunas - Moca, Quita Sueño (Cotuí) vs Quita Sueño - Bajos de Haina, Caleta vs La Caleta): todas son entidades distintas y el null es correcto | OK con 1 hallazgo (Bug 1) |
| 5. Caché estática no sirve datos obsoletos | Script QA (8 escenarios sin llamar `reset_match_cache`): refresco de transient (91.35 pasa a 50.0 / #77), transient borrado, restauración, cambio de ACF `sismap_nombre_oficial`, mismo ID como otro tipo, `METM_Test_Store::reset()` con ID reutilizado y otro nombre, null cacheado que luego gana fila. Todos devuelven el dato vigente. Clave = tipo + post + md5(candidatos) + md5(items); post_id 0 no se cachea. Unit en líneas 826-833 | OK |
| 6. `php -l` (service, test-sismap-service, test-sismap-card, test-transparencia-page, bootstrap, run-tests) y `php tests/run-tests.php` | 6 archivos sin errores; suite 100 % OK con `zend.assertions=1` (aserciones activas, PHP 8.1.29) | OK |

## Bugs encontrados
**Bug 1 - Media - Falso positivo residual en juntas homónimas por nombre base: "Jaibón (D.M.)" (Laguna Salada) recibe los datos de "Jaibón (Pueblo Nuevo)" (Mao).**
- Pasos: con el ranking real tipo 16 cargado, `metm_get_sismap_data(2435, 'Jaibón (D.M.)', 'junta')` (post 2435, municipio Laguna Salada) y `metm_get_sismap_data(2439, 'Jaibón (Pueblo Nuevo) (D.M.)', 'junta')` (post 2439, municipio Mao).
- Esperado: solo 2439 resuelve a la fila #22 (36.85 / 73.70 / 0.00). 2435 debería ser null.
- Obtenido: ambos resuelven a "Junta de Distrito Municipal de Jaibón (Pueblo Nuevo)". El candidato "Jaibón (D.M.) - Laguna Salada" falla por contexto (la fila no trae municipio), pero el candidato solo-distrito "Jaibón" coincide con la cabeza de la fila ("jaibon") e ignora el calificador "(Pueblo Nuevo)", que queda como alias.
- Cuál es la correcta: **2439 (Mao)**. Evidencia: (a) el nombre de la fila SISMAP contiene "Pueblo Nuevo" y solo el post 2439 lo contiene; (b) las evidencias de SISMAP (`OrganismoEvidenciasMunicipales/id/21698`) incluyen "CID-2026-Junta-Distrital-Jaibon-Pueblo-Nuevo-MAO.pdf" y el portal oficial `distritomunicipaldejaibonpueblonuevo.gob.do`; (c) geolocalización de 2439 "Jaibón de Pueblo Nuevo, Mao, Valverde" frente a 2435 "Jaibón, Laguna Salada, Valverde" (coordenadas distintas); (d) la puntuación histórica de 2439 (69.7) es cercana a Gestión Interna 73.70, la de 2435 es 7.8.
- Impacto acotado: las plantillas solo llaman al servicio si `puntuacion_sismap` está vacío, y 2435 tiene 7.8, por lo que hoy la ficha de Laguna Salada no muestra el dato ajeno; cualquier otro consumidor del helper sí lo recibiría. Es el único caso detectado en las 235 juntas.
- Sugerencia al dev: no aceptar coincidencia por cabeza cuando la fila trae un calificador entre paréntesis (alias) y el candidato no lo menciona y existe municipio conocido; o fijar `sismap_nombre_oficial` vacío/"sin datos" para 2435. No bloqueante porque no es regresión de la Ronda 4 ni afecta a la UI actual.

### Observaciones (no bloqueantes)
A. Baja: `sismap_nombre_oficial` no existe en `local.sql` (ningún post lo usa todavía); el candidato ACF solo está cubierto por el unit test.
B. Baja: sin test unitario para los alias "Estrecho" y "Don Juan Rodríguez-Barranca"; recomendable añadir un caso feliz por alias con la fila real.
C. Baja: "El Rosario (San Juan) (D.M.)" suelto (sin municipio) devuelve null en `find_entity_in_ranking`; en `get_entity_data` resuelve porque arma "<distrito> - <municipio>". Comportamiento esperado.
D. Baja (heredada): `!empty($puntuacion)` en la tarjeta puede mostrar "En evaluación" para un 0.00 real.
E. Info: `NAME_ALIASES_AYUNTAMIENTO` se usa también para normalizar el contexto (municipio) de las juntas; es correcto porque el municipio es siempre un ayuntamiento.
F. Info: la caché estática calcula `md5(serialize($items))` en cada llamada (coste lineal en 112 filas); aceptable.

## Documentación
README.md no modificado por indicación del orquestador.

## Veredicto: **APROBADO**
Los criterios de la Ronda 4 se cumplen con datos reales: falsos positivos cerrados, alias correctos, Altamira #2 intacta, 0 filas SISMAP sin cruzar en ambos rankings (112/112 y 55/55), caché estática sin datos obsoletos y suite 100 % en verde. El Bug 1 (Jaibón homónimo, severidad Media) se reporta al dev como mejora no bloqueante porque la UI actual no lo expone; la entidad correcta es 2439 (Mao).

---

# Revisión v4.4.1 (commit 7524351): sincronización en segundo plano, razón de fallo, SSL solo local, reintento admin y estado "Datos no disponibles"
Proyecto: [[METM]] · [[Proyectos/METM/Inicio]]

Alcance: `class-sismap-service.php`, `card-sismap-ranking.php`, `tests/bootstrap.php`, `tests/test-sismap-service.php`, `tests/test-sismap-card.php`. Datos reales descargados con curl (TLS verificado, sin `-k`) en carpeta nueva del scratchpad: RankingConbinado tipo 17 (HTTP 200, 13.3 s, 112 filas) y tipo 16 (HTTP 200, 5.8 s, 55 filas). Scripts QA fuera del repo.

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. Página: timeout 8 s; si falla se programa UNA vez `metm_sismap_sync_single` por tipo; sin duplicados en visitas repetidas dentro del TTL de fallo | Unit `test_round8_timeouts_ssl_and_background_sync` (2 llamadas: 1 descarga, timeout 8, 1 evento `...|["ayuntamiento"]`); probe QA: 5 visitas a `get_ranking('junta')` = 1 petición HTTP y 1 evento | OK |
| 2. Cron diario (`sync_all`) y evento (`sync_single`) con 30 s; sin `sslverify=false` en producción | Unit mismo test (`sync_single` = 30, `sync_all` = 30/30; producción sin clave `sslverify`) | OK |
| 2b. `should_verify_ssl()`: solo local/development desactivan (constante o filtro); production y staging siempre verifican | Unit (production y staging con filtro=false => true; local por defecto true; local+filtro => false y llega a `wp_remote_get`); probe QA con constante `METM_SISMAP_INSECURE_SSL=true`: production true, staging true, local false, development false. La constante en local/development no tiene test unitario propio (cubierta por probe) | OK |
| 3. `fail_sync` registra motivo sin datos sensibles; `FAIL_TTL=300` | Unit (`FAIL_TTL===300`, razón en transient y `error_log`); probe QA: mensaje con URL con credenciales y salto de línea => se trunca a 200 caracteres y sin saltos de línea; el HTML nunca se vuelca (solo códigos/mensajes cortos) | OK (ver Obs. A) |
| 4. Reintento manual: nonce + `manage_options`; sin parámetro no hace nada; sin vía para anónimos; sin open redirect; enlace de admin bar solo para administradores | Unit `test_round8_manual_refresh` cubre `process_refresh_request` (sin parámetro / sin capability / sin nonce = false; admin+nonce = true y borra fallos, lock, reprograma 2 eventos). `maybe_handle_refresh` y `add_admin_bar_refresh` NO tienen unit test efectivo (el bootstrap no define `current_user_can`, así que salen por el guard). Verificado con probe QA con mocks: no admin = 0 nodos; admin = 1 nodo con nonce; nonce inválido o sin capability = no limpia fallos; admin+nonce = limpia y redirige solo a `remove_query_arg(...)` (relativo, vía `wp_safe_redirect`, sin parámetro de destino controlable) | OK (cobertura unitaria parcial, Obs. B) |
| 5. Card: "Datos no disponibles temporalmente" (sin ranking del tipo) vs "En evaluación" (entidad fuera de ranking cargado); no muestra datos ajenos | Unit `test_fallback_and_no_data` (ranking cargado + entidad ausente => "En evaluación"; sin ranking y fallo HTTP => "Datos no disponibles", sin "En evaluación", conserva enlace al ranking); unit línea 735 (sin red); probe QA: ranking 17 cargado y 16 vacío => `has_ranking_data` true/false por tipo (no mezcla tipos) | OK |
| 6. Sin regresión de matching ni valores reales | Script QA con datos reales (17 => 112 filas, 16 => 55): Altamira #2 = 91.35 / 87.40 / 95.30; Santiago #8, La Vega #19, Azua #21, San Juan #24, Bisonó #49; juntas: "El Rosario" = null, "El Rosario - San Juan de la Maguana" = #13, "El Limón" = null, "Canca la Reyna" = #1, "La Vega" = null | OK |
| 7. `php -l` y suite completa; todo `test_*` invocado | `php -l` sin errores en los 5 archivos; `php -d zend.assertions=1 -d assert.exception=1 tests/run-tests.php` => "TODAS LAS PRUEBAS PASARON (100% OK)", exit 0. Los 22 `test_*` de `Test_METM_Sismap_Service` (más `test_strict_matching_real_names` invocado desde `test_ambiguous_matching`) y los 6 de `Test_METM_Sismap_Card` están en `run()` | OK |

## Bugs encontrados
Ninguno bloqueante ni de severidad Media/Alta.

### Observaciones (no bloqueantes)
A. Baja: `fail_sync` no depura URLs dentro del mensaje de `WP_Error`; solo trunca a 200 caracteres y quita caracteres de control. La URL consultada es constante y sin credenciales, por lo que hoy no hay fuga; una credencial solo aparecería si un proxy/cURL la incluyera en el mensaje. El motivo queda en transient y `error_log`, no se muestra al visitante. Sugerencia opcional: `preg_replace('#https?://[^\s/]*@#', 'https://***@', ...)`.
B. Baja: tests sin cobertura efectiva de `maybe_handle_refresh` (nonce/capability vía `$_GET`) ni `add_admin_bar_refresh` (visibilidad solo admin), porque el bootstrap no define `current_user_can`, `wp_verify_nonce` ni `add_query_arg` y los guards retornan antes. El comportamiento se verificó con probe QA; conviene añadir mocks y 3 asserts (no admin = sin nodo, nonce inválido = sin efecto, admin+nonce = limpia).
C. Baja: el mock `wp_next_scheduled` del bootstrap ignora hook/argumentos (solo mira `cron[$hook]`); el test de "una sola vez" se apoya en el transient de fallo, no en la guarda `wp_next_scheduled`. En WordPress real ambas guardas actúan (además de la deduplicación nativa de eventos únicos), por lo que no hay duplicados.
D. Info: si el evento en segundo plano también falla, no se reprograma hasta la primera visita posterior a los 300 s (comportamiento esperado: ese intento de página vuelve a bloquear hasta 8 s una vez por tipo y TTL).
E. Heredadas (Bug 1 Jaibón y Obs. A-F de la Revisión 4): sin cambios en esta revisión; el matching no se tocó.

## Documentación
README.md ya actualizado por el dev en el commit (v4.4.1); QA no lo modifica.

## Veredicto Revisión v4.4.1: **APROBADO**
Los 7 criterios se cumplen: 8 s en página con un único evento por tipo, 30 s en cron/evento, SSL verificado siempre en production/staging, motivo de fallo acotado, reintento admin protegido por nonce y capability sin open redirect, card con estados diferenciados, valores reales intactos (Altamira #2 91.35/87.40/95.30, 112 y 55 filas) y suite 100 % en verde.
