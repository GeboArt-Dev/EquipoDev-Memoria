---
tags:
  - METM
  - qa
  - devfix
  - error-502
  - wp-login
---

# QA - Fix Error 502 Login (`wp-login.php` y `/wp-admin/`)

Proyecto: [[Municipalidad En Tus Manos 1]]

## 1. Ejecución de Validación Sintáctica (`php -l`) y Suite de Pruebas

- `php -l inc/theme-github-updater.php` ➔ **OK** (`No syntax errors detected`)
- `php -l inc/export-consent-log.php` ➔ **OK** (`No syntax errors detected`)
- `php -l functions.php` ➔ **OK** (`No syntax errors detected`)
- `php -l ../../plugins/municipalidad-en-tus-manos/includes/helpers.php` ➔ **OK** (`No syntax errors detected`)
- `php -l tests/test-github-updater.php` ➔ **OK** (`No syntax errors detected`)
- `php -d zend.assertions=1 tests/run-tests.php` ➔ **OK** (`100% OK`, 9 suites ejecutadas en `0.016s`)

## 2. Tabla de Verificación de Criterios de Aceptación / No-Regresión

| Criterio Gherkin / No-Regresión | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **17.1 Desenganche de `site_transient_update_themes` en lectura**: Dado el flujo post-login en `/wp-admin/`, cuando WordPress lee el transient `update_themes`, entonces NO se dispara el filtro de lectura `site_transient_update_themes` y solo se conserva `pre_set_site_transient_update_themes`. | `Test_METM_Github_Updater::run` (17.1) | **OK** |
| **17.2 Backoff negativo ante fallo de GitHub API (HTTP 404 / WP_Error)**: Dado un estado de fallo reciente en `metm_github_updater_last_status` (`status_type !== 'success'`), cuando se invoca `metm_theme_github_request_latest_release(false)`, entonces retorna `null` inmediatamente sin bloquear el worker PHP con `wp_remote_get` y el timeout HTTP se acota a 5s. | `Test_METM_Github_Updater::run` (17.2) | **OK** |
| **17.3 Exclusión de comprobaciones remotas en `wp-login.php` y `wp-cron.php`**: Dada una petición de autenticación en `wp-login.php`, cuando se invoca `metm_theme_check_github_update()`, entonces `metm_theme_github_is_login_or_cron_request()` intercepta la ejecución y omite llamadas remotas a GitHub. | `Test_METM_Github_Updater::run` (17.3) | **OK** |
| **17.4 Guarda de versión antes de `dbDelta` en `admin_init`**: Dada una petición a `/wp-admin/`, cuando se dispara `metm_export_consent_log_install_table()` en `admin_init`, entonces verifica `get_option('metm_export_consent_log_version') === METM_EXPORT_CONSENT_LOG_VERSION` y retorna sin ejecutar `dbDelta($sql)` ni `update_option()`. | `Test_METM_Github_Updater::run` (17.4) | **OK** |
| **17.5 Exclusión de `metm_ensure_service_worker_rewrite` en login/cron/ajax y reemplazo de `utf8_encode` en PHP 8.4**: Dada una petición a `wp-login.php`, `wp-cron.php` o AJAX, cuando corre `init` (prioridad 99), entonces `metm_ensure_service_worker_rewrite()` aborta temprano; y en `helpers.php` (`metm_validate_ACF_taxonomy`) se emplea `mb_convert_encoding` evitando warnings `E_DEPRECATED` en cabeceras FastCGI. | `Test_METM_Github_Updater::run` (17.5) + Inspección estática `helpers.php` | **OK** |

## 3. Bugs Encontrados

Ninguno. Todos los criterios de no-regresión (17.1 a 17.5) y las 9 suites de la plataforma pasan sin errores.

## 4. Veredicto Final

**APROBADO**
