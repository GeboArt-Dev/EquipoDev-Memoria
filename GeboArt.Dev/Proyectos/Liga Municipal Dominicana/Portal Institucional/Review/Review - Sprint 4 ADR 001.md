---
tags: [portal-institucional-lmd, review]
fecha: 2026-11-22
sprint: S4
veredicto: APROBADO (ronda 2)
---
# Review - Sprint 4 ADR 001
Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · ADR: [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]] · QA: [[QA - Sprint 4 ADR 001]] · Registro: [[Sprint 4 - Registro de Implementacion]]

Commits revisados: af9a939, 138341b, 475d728, 7405ad9, 98f463c (Development) y el test QA sin commit. Revisor: code-reviewer (solo lectura).

## Veredicto (ronda 1): CAMBIOS REQUERIDOS
- [Bloqueante] .gitignore:11 - `liga-municipal-dominicana-child/index.php` ignorado y sin versionar; lo probado no coincide con lo commiteado (ADR §5.4, HU-10.2) | Solución: `git add -f liga-municipal-dominicana-child/index.php` en un commit HU-10.2 y ignorar solo `/index.php`.
- [Bloqueante] README.md:50,168-183 - documenta controles retirados; faltan el panel Portal LMD y la migración con `--origen`; versión del padre sin subir (style.css:11, functions.php:35) | Solución: actualizar README y aplicar SemVer.
- [Menor] Commitear `tests/php/cases/qa-sprint4-limites.php`.
- [Menor] H-4 `inc/upgrade.php:164` falla cerrada si una clave tiene nombre sensible.
- [Menor] Desviación 9: los commits intermedios no se pueden desplegar sueltos.
- [Menor] Excluir `tests/` del artefacto de release (ADR 004).

## Desviaciones y hallazgos de QA
- Desviación 6 / H-1: deuda para ADR 005/003; bloquea el paso a Production y HU-T9 con el padre activo (leen `theme_mods` legados en footer-dark.php:56-153, footer-light.php:48,99, inc/home.php:150-227, section-directory-sig.php:11, inc/assets.php:321).
- Desviación 4: migas dentro de `<main>`; enmienda a ADR 005; no es fallo WCAG.
- H-2 `inc/upgrade.php:63`: conforme al ADR; añadir aviso en la CLI y `--origen` obligatorio en el runbook.

## Seguridad
0 hallazgos: escape correcto; `edit_theme_options`; nonces del núcleo; sin SQL directo; origen validado con regex; sin secretos.

## Pruebas ejecutadas por el revisor
`php -l` 0 errores · node 98/98 + 3 suites en verde · runner PHP 42/353/0 · estado local intacto (hijo activo, hash c50a3176).

## No verificado
Customizer en navegador con nonce real, teclado y lector de pantalla, vnu, WP-CLI real, nginx, producción.

## Ronda 2 (2026-11-22): APROBADO
Commits revisados: 5c6b983 (.gitignore `/index.php`; versiona hijo/index.php, el mismo archivo probado), 088d106 (test QA), 6275be5 (aviso CLI H-2), 58b2e4e (README y versión 2.0.0-dev coherente en style.css:11, functions.php:35, README.md:329). Bloqueantes de la ronda 1: cerrados. Sin hallazgos bloqueantes nuevos. Vale para Development; el paso a Production sigue condicionado a cerrar H-1 (ADR 005/003).
Pruebas del revisor: php -l 0 errores; node 98/98, 27/27, 23/23 y 6 escenarios; runner PHP 42/353/0.
Menores abiertos (no bloquean): runbook del README sin `-c <php.ini del sitio>` en migrar-local.php; el aviso de inc/cli.php:44 no salta si el origen equivocado tiene alguna clave descartada; "los campos vacíos no se muestran" solo vale con el hijo activo (H-1).
No verificado: Customizer en navegador, WP-CLI real (el aviso solo pasó php -l), vnu, producción.

## Sprint 4b (HU-11.1, HU-13.1 + fixes) - APROBADO, 0 bloqueantes (2026-11-22)
Commits: 4dfacef, 16cd326, 2c378ac, 28d04d2, 177d9af, adb6308. QA: APROBADO (sección "Ronda S4b" de [[QA - Sprint 4 ADR 001]]).
Seguridad y procedencia OK: mensaje de error escapado (home-portal.js:565); METM con reject_unsafe_urls y timeout 4 s; 503 con Retry-After 30 y no-store; sha384 de Bootstrap coincide con la SRI oficial previa; los 19 paths del sprite coinciden con remixicon 4.6.0 (Apache-2.0, LICENSE idéntico); sin referencias vivas a funciones/plantillas retiradas.
Pruebas del revisor: php -l 0 errores; runner PHP 57/1088/0; node activos 53/53, directory-503 4/4, frontera 98/98, integridad 14/14, cache 27/27, reactive 23/23, province-reset OK.
Menores: (1) **de seguridad, a cerrar antes de cualquier merge a Production**: tests/test-live-metm-qa.php:28-40,386 sin comprobación de PHP_SAPI, lee METM_API_DIRECTORIO_TOKEN e imprime 16 caracteres del token, y ya no funciona (llama funciones retiradas) → borrarlo; (2) inc/directory-api.php:575 acepta un `data` que no sea lista → exigir `is_array && array_is_list`; (3) el borrado de banner-default.php va en 28d04d2, no en adb6308; (4) customizer.php:357 radio sin opción marcada si estilo guardado es `carrusel` → HU-14.2; (5) desvíos ya asignados a S8 (HU-12.x): `portal_url` vs `alternativa_url`, X-LMD-Data-Source, sin estampida ni breaker.
No verificado: contenido interno de las woff2 (solo firma y tamaño), navegador real, regresión visual, Lighthouse, producción.

## Sprint 5 (HU-16.1, HU-11.2, HU-11.3, HU-15.2, HU-13.3, HU-13.2 + fix CA-09) - APROBADO, 0 bloqueantes (2026-11-22)
Commits: cierre S4b 8dae770, fe823e9, 7b8a8dc; S5 d0b3ea0, 6fef365, c9ee407, 6d9fd76, 82ac2bd, 872b044; fix CA-09 8b96dcb, 3070361, e9f7dd4, b1b386f, f54218e. QA: APROBADO tras el fix (ver [[QA - Sprint 4 ADR 001]], "Ronda S5").
Verificado por el revisor: CA-09 literal 0 coincidencias; inc/secrets.php sin get_option; actualizador apagado, sin imprimir token y solo a api.github.com/repos; 6 SRI recalculados con curl+openssl y coinciden; sellos sin SSRF (https, host permitido, sin credenciales, sin petición del servidor); escape correcto; JSON-LD con JSON_HEX_*; lmd_indicador no público, sin REST, nonce + edit_post; sin referencias a lo retirado. Pruebas: php -l 0 errores; runner PHP 108/1453/0; 10 suites node en verde.
Menores (a cerrar en S5-cierre): (1) `redirection => 0` en METM (directory-api.php ~l.200) y quitar `Authorization` en `requests.before_redirect` cuando cambie el host en el actualizador (theme-github-updater.php:134); corregir README ("únicamente api.github.com" no es exacto: los assets redirigen a objects.githubusercontent.com); (2) CPT `certificacion` sin capability_type (post): un Autor podría publicar un sello visible en el pie de todo el sitio → `capability_type page` + `map_meta_cap`; (3) stamps.php:37 iframe sin `sandbox`; (4) assets.php:45 d3-org-chart@3.1.1 sin ruta exacta; (5) indicadores.php:302 traza no se guarda en la primera inserción y caché `lmd_cifras_v1` no se invalida al publicar en bloque; (6) meta-boxes/certificaciones.php:130 `(string) $_POST[...]` con array → `is_scalar`. Hallazgo QA baja: rechazar `..` y `%2e` en el actualizador (HU-16.2).
No verificado: navegador real (SRI, pantalla del actualizador, guardado de sellos/indicadores), flujo real contra GitHub y METM de producción, caso 14 literal, schema.org, vnu, Lighthouse, producción.

### Condiciones operativas para Production (Nivel 3, con TIC; NINGUNA ejecutada) además de H-1
1. Inventariar dónde vive hoy el token de METM: si solo está en la opción `lmd_directory_api_key`, el directorio pasa a llamar sin autenticación y responde 503.
2. Antes se enviaban 2 cabeceras de autenticación y ahora 1 (`Bearer` por defecto): si METM espera `X-API-Key`, definir `LMD_METM_AUTH_SCHEME`.
3. Rotar el token de GitHub y borrar `LMD_github_token` y `lmd_directory_api_key` de la BD (avisos de Salud del sitio en S7).
4. El tema ya no se autoactualiza desde GitHub: se despliega con el zip salvo que TIC active el actualizador.
