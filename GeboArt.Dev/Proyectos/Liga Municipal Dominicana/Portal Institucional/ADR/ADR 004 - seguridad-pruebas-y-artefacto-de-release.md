---
tags: [portal-institucional-lmd, adr]
fecha: 2026-11-21
historia: HU-PR3
estado: "propuesto→aprobado por autonomía"
spec: "[[Spec - seguridad-pruebas-y-artefacto-de-release]]"
historias: [HU-16.1, HU-16.2, HU-16.3, HU-11.5, HU-18.1, HU-18.2, HU-T8]
criterios: [CA-09, CA-19, CA-20]
sprint: S3 a S8
---
# ADR 004 - Secretos, actualizador, pruebas y artefacto de release

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - seguridad-pruebas-y-artefacto-de-release]] · UX: no aplica · Marco: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-11, DS-12; §2.8, §2.12, §2.14) · Relacionados: [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]], [[ADR 002 - integridad-de-datos-sellos-y-directorio]], [[ADR 003 - activos-base-y-portada-d4]] · Índice: [[Indice de ADR P1 - Parte 1]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]] · Autonomía: [[Decision - Autonomia de Ejecucion 2026-11-19]]

**Diagnóstico.** Hay cuatro problemas de seguridad y de empaquetado en el código:
- Dos secretos se leen de `wp_options`.
- El token de GitHub se reimprime en el administrador y se adjunta a cualquier petición hacia GitHub.
- La clave de METM viaja en dos cabeceras.
- El artefacto incluye `tests/`.

Q5 ya está resuelta: lmd.local es el entorno aislado autorizado. Este ADR centraliza la lectura de secretos (constante → entorno → nada), apaga por defecto el actualizador, monta un runner PHP sin dependencias para la integración en lmd.local y define un empaquetado verificable con SHA-256.

Pre-flight de memoria: [HV-FE-001] no aplica (no hay cliente). No hay coincidencias con patrones invalidados. Tokens de entorno: `<LOCAL_PHP>` y `<WP_ROOT>`, ver [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]] §0.

## 1. Contexto

| Historia | Alcance | CA | Sprint |
|---|---|---|---|
| HU-18.1 | Entorno aislado (lmd.local) y base de pruebas PHP con METM simulado | CA-19 | S3 |
| HU-16.1 | Secretos solo en constantes o entorno; 1 cabecera de autenticación hacia METM | CA-09 | S5 |
| HU-16.2 | Actualizador desactivado por constante; 0 campos que impriman el token; token limitado al repositorio | — | S7 |
| HU-11.5 | Artefacto sin `tests/` ni fixtures | CA-20 | S7 |
| HU-T8 | Zip verificable, SHA-256, guía de despliegue y vuelta atrás, SemVer coherente | — | S7 |
| HU-16.3 | `wp_unslash` en organigrama y carta reporte; recomendación de cabeceras a TIC | — | S8 |
| HU-18.2 | Pruebas de node en `tests/js/` | — | S8 |

Hallazgos verificados en `liga-municipal-dominicana/`:
- `[Seguro]` `inc/directory-api.php:150-151`: base URL con un filtro `lmd_directory_api_base_url` que cualquier plugin puede redirigir.
- `[Seguro]` `inc/directory-api.php:167-171`: `get_option( 'lmd_directory_api_key' )` como último recurso, y `Authorization` y `X-API-Key` a la vez.
- `[Seguro]` `inc/theme-github-updater.php`:
  - `:19-21` define `LMD_THEME_GITHUB_TOKEN` como `''` si no existe.
  - `:79` `get_option( 'LMD_github_token' )` tiene **prioridad** sobre las constantes; `:83` acepta la constante genérica `GITHUB_TOKEN`.
  - `:184-195`/`:199-224`: el token se adjunta a todo `github.com`, `api.github.com` y `objects.githubusercontent.com`.
  - `:244-252` hace `register_setting` del token; `:307` imprime el token en `value`.
  - `:181` y `:224` registran los filtros siempre, sin interruptor.
- `[Seguro]` `inc/meta-boxes/organigrama-meta.php:157,176,181` y `carta-reporte-meta.php:119,124,128`: `$_POST` sin `wp_unslash`, y `wp_verify_nonce` sobre el valor crudo.
- `[Seguro]` `.gitattributes` (raíz) solo tiene `* text=auto`: no excluye nada del artefacto.
- `[Seguro]` Las 3 pruebas de node viven en `liga-municipal-dominicana/tests/` y resuelven rutas con `path.resolve( __dirname, '..' )`. `tests/test-live-metm-qa.php` es QA en vivo y no debe ir en el artefacto.
- `[Seguro]` Versiones: el padre está en 1.2.0 (`style.css:11` y `functions.php:35`); el hijo, en 1.0.0.
- `[Seguro]` La raíz WordPress de lmd.local contiene `wp-load.php` en `<WP_ROOT>` (ADR 001 §0).

## 2. Decisión
1. **Secretos:** un único lector `lmd_get_secret()` con este orden: constante canónica → `getenv` → constantes heredadas (con aviso de obsolescencia) → `''`. **Nunca `get_option`.** La página del actualizador solo informa "Configurado por constante: sí/no".
2. **METM:**
   - base URL solo desde constante, con `https` obligatorio; se retira el filtro `lmd_directory_api_base_url`;
   - **una** cabecera según `LMD_METM_AUTH_SCHEME`;
   - sin token, la petición sale **sin** cabecera de autenticación (caso 14).
3. **Actualizador:** `LMD_GITHUB_UPDATER_ENABLED` vale `false` por defecto **en el código** (seguro por defecto).
   - Desactivado: el módulo no registra ningún filtro, así que hace 0 peticiones.
   - Activado: el token solo se adjunta a las URL con el prefijo `https://api.github.com/repos/{owner}/{repo}/releases/`.
   - Se retiran `register_setting` y el formulario.
4. **Pruebas en lmd.local:**
   - runner PHP **sin Composer** (`tests/php/run.php`), ejecutado con `wp eval-file` en el shell de sitio de Local;
   - METM simulado con `pre_http_request`;
   - se niega a ejecutar fuera de los entornos `local` o `development`.

   PHPUnit con la librería de pruebas de WordPress queda como **evolución opcional**. Las pruebas de node pasan a `tests/js/` con un `run-all.js`.
5. **Artefacto:** `export-ignore` en `.gitattributes` y un zip **por tema** generado con `git archive` desde un tag. Se verifica que no contiene `tests/` ni nombres de fixtures, y se publica su SHA-256. Crear el tag y publicar el release son de **Nivel 3** (el dueño).
6. **Versionado:** la release P1 es **2.0.0**, un cambio mayor:
   - la configuración pasa de `theme_mods` a `lmd_portal_options`;
   - se retira el mantenimiento por página;
   - el CPT `certificacion` deja de ser público.

   En `Development` se usan prereleases `2.0.0-alpha.N`, una por historia aprobada. La versión coincide en `style.css` (padre e hijo), `LMD_VERSION` y el README.

## 3. Decisión de stack visual y UI
Sin interfaz pública. La página de administración "Actualizaciones del tema" usa marcado nativo del administrador (`.wrap`, `form-table`). **No se autorizan dependencias de ejecución.** Como **dependencias de desarrollo**, el runner no necesita ninguna. PHPUnit, PHPCS/WPCS, Playwright, axe-core y Lighthouse CI se pueden instalar **solo dentro de lmd.local** y solo con una nota de decisión del equipo que fije versiones y alcance. No van en el artefacto.

## 4. Alternativas rechazadas
| Alternativa | Motivo |
|---|---|
| Guardar los secretos cifrados en `wp_options` | La clave de cifrado acabaría en `wp-config.php` igualmente; añade código criptográfico sin reducir la superficie (DS-11) `[Probable]` |
| Mantener las dos cabeceras de METM "por compatibilidad" | Duplica la exposición del secreto en logs de proxies; la cabecera válida la confirma HU-03.1 `[Probable]` |
| Actualizador endurecido (opción B) en P1 | Es HU-35.4 (Won't). El despliegue manual con checksum es más simple y auditable `[Seguro]` |
| Retirar el módulo del actualizador (opción C) | El dueño no ha decidido (Spec, pregunta 2). Desactivarlo por constante deja la opción abierta sin riesgo `[Probable]` |
| PHPUnit + `wp-env` (Docker) como base de CA-19 | Requiere Docker y Composer, y la autorización vigente cubre lmd.local, no Docker `[Seguro]`. El runner cumple CA-19 hoy; PHPUnit se puede añadir después |
| Un único zip con los dos temas | WordPress instala un tema por zip, con la carpeta del tema en la raíz `[Seguro]` |
| Excluir `tests/` con una lista manual en el script | La exclusión se olvida en el siguiente cambio. `export-ignore` viaja con el repositorio `[Probable]` |

## 5. Diseño concreto

### 5.1 Secretos (`liga-municipal-dominicana/inc/secrets.php`, nuevo; se carga primero en `functions.php`)

| Firma | Contrato |
|---|---|
| `lmd_get_secret( string $name, array $legacy = array() ): string` | `$name` debe estar en `lmd_secret_names()`, y si no lo está devuelve `''` con `_doing_it_wrong`. Orden: `defined( $name )` con un valor no vacío → `getenv( $name )` no vacío → la primera constante de `$legacy` definida y no vacía, que se anota en `lmd_secret_legacy_used( $name, $legacy_name )` para Salud del sitio → `''`. **Sin `get_option`** |
| `lmd_secret_names(): array` | `LMD_METM_API_TOKEN`, `LMD_THEME_GITHUB_TOKEN` y `LMD_PII_HASH_KEY` (este último en P2) |
| `lmd_secret_source( string $name, array $legacy = array() ): string` | Devuelve `constante`, `entorno`, `legado` o `ninguno`. **Nunca el valor.** Lo usan Salud del sitio y la página del actualizador |
| `lmd_config( string $name, string $default = '' ): string` | Configuración no secreta con el mismo orden (constante → `getenv` → default): `LMD_METM_API_BASE_URL`, `LMD_METM_AUTH_SCHEME`, `LMD_METM_FICHA_HOSTS`, `LMD_LOG_LEVEL` y `LMD_GITHUB_UPDATER_ENABLED` |
| `lmd_legacy_option_exists( string $option ): bool` | Comprueba si siguen presentes `lmd_directory_api_key` o `LMD_github_token`, **sin leer el valor**: `$wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $option ) )`. Es el único SQL directo, y es imprescindible para no llamar a `get_option` sobre un secreto (CA-09) |

### 5.2 METM (`inc/directory-api.php`, sobre el ADR 002)

| Firma | Contrato |
|---|---|
| `lmd_metm_base_url(): string` | `lmd_config( 'LMD_METM_API_BASE_URL' )`. Si está vacía, usa las heredadas `METM_API_BASE_URL` o `LMD_DIRECTORY_API_BASE_URL` (con aviso), y si no, `https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1`. Si el esquema no es `https`, devuelve `''` y la consulta responde 503 |
| `lmd_metm_auth_headers(): array` | `$token = lmd_get_secret( 'LMD_METM_API_TOKEN', array( 'METM_API_DIRECTORIO_TOKEN', 'LMD_DIRECTORY_API_KEY' ) )`. Sin token, `array()`. Con `LMD_METM_AUTH_SCHEME` = `x-api-key`, `array( 'X-API-Key' => $token )`. En cualquier otro caso (por defecto `bearer`, pendiente de HU-03.1), `array( 'Authorization' => 'Bearer ' . $token )` |
| `lmd_directory_fetch_upstream()` | Usa `lmd_metm_base_url()` y `lmd_metm_auth_headers()`. Mantiene `timeout => 4.0` y `reject_unsafe_urls => true`. `User-Agent: LMD-Portal/<LMD_VERSION>` |

### 5.3 Actualizador (`inc/theme-github-updater.php`, refactor)
- Al principio del archivo, después de `ABSPATH`:
  - se registra la página informativa (§5.3.1);
  - `if ( ! lmd_github_updater_enabled() ) { return; }`, donde `lmd_github_updater_enabled(): bool` es `filter_var( lmd_config( 'LMD_GITHUB_UPDATER_ENABLED', 'false' ), FILTER_VALIDATE_BOOLEAN )`;
  - con el actualizador desactivado **no** se registran `pre_set_site_transient_update_themes` ni `http_request_args`, así que hay 0 peticiones al repositorio.
- **Se eliminan:**
  - `define( 'LMD_THEME_GITHUB_TOKEN', '' )` (`:19-21`);
  - la lectura de `get_option( 'LMD_github_token' )` y de `GITHUB_TOKEN`;
  - `LMD_theme_github_updater_register_settings` y el `<form>` de `:296-319`.
- `LMD_theme_github_get_auth_token()` pasa a ser `return lmd_get_secret( 'LMD_THEME_GITHUB_TOKEN' );`.
- `LMD_theme_github_should_attach_auth( $url )` devuelve `true` solo si `str_starts_with( $url, 'https://api.github.com/repos/' . LMD_THEME_GITHUB_OWNER . '/' . LMD_THEME_GITHUB_REPO . '/releases/' )`. Con eso la descarga del asset por la API (`/releases/assets/{id}`) sigue funcionando y **no** se adjunta el token a `github.com` ni a `objects.githubusercontent.com`.
- **5.3.1 Página "Actualizaciones del tema"** (`lmd_updater_status_page(): void`, capacidad `manage_options`). Tabla de solo lectura:
  - "Actualizador: Desactivado / Activado";
  - "Token: Configurado por constante: sí / no" (con `lmd_secret_source`);
  - "Repositorio: {owner}/{repo}";
  - aviso si `lmd_legacy_option_exists( 'LMD_github_token' )`: "Hay un token antiguo guardado en la base de datos. Debe rotarse y borrarse (HU-16.4, Nivel 3)."
- Las funciones conservan el prefijo `LMD_`; el cambio a `lmd_` es de P2 (EP-35). Las nuevas usan `lmd_`.

### 5.4 Salud del sitio (completa las pruebas 2 y 3 del ADR 002, `inc/site-health.php`)
- **`lmd_secretos`:**
  - `critical` si `LMD_METM_API_TOKEN` es `ninguno` con el directorio activo;
  - `recommended` si su fuente es `legado` ("Use la constante LMD_METM_API_TOKEN; las constantes METM_API_DIRECTORIO_TOKEN y LMD_DIRECTORY_API_KEY dejarán de aceptarse en la próxima versión menor.");
  - `critical` si `lmd_legacy_option_exists()` encuentra `lmd_directory_api_key` o `LMD_github_token` ("Rote y borre el secreto guardado en la base de datos.");
  - `good` en otro caso.
- **`lmd_actualizador`:** `good` si está desactivado. `recommended` si está activado en `wp_get_environment_type() === 'production'`.

### 5.5 Saneamiento (HU-16.3)
- `organigrama-meta.php`: `wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lmd_organigrama_meta_box_nonce'] ) ), … )`. En `:176`, `sanitize_text_field( wp_unslash( $_POST[ $field ] ) )`; en `:181`, `wp_kses_post( wp_unslash( … ) )`.
- `carta-reporte-meta.php`: el mismo patrón en `:119` y `:124`. En `:128`, `array_map( 'esc_url_raw', wp_unslash( (array) $_POST['lmd_carta_reporte_anexos'] ) )`.
- Prueba estática: 0 `$_POST[` sin `wp_unslash(` en la misma expresión dentro de `inc/meta-boxes/` (regex en `test-seguridad.js`).

**Recomendación de cabeceras para TIC** (las configura el servidor; el tema no las envía):

| Cabecera | Valor recomendado |
|---|---|
| `Content-Security-Policy-Report-Only` (primero solo informe, 30 días) | `default-src 'self'; script-src 'self' https://cdn.jsdelivr.net https://www.googletagmanager.com; style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; img-src 'self' data: https://*.gob.do https://*.google-analytics.com; font-src 'self'; connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com; frame-src https://*.gob.do; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'` `[Probable]`. Los dominios de GA4 solo cuentan tras el consentimiento (ADR de medición) |
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains`. Sin `preload` hasta verificar todos los subdominios |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=(), payment=(), usb=(), browsing-topics=()` |
| `X-Frame-Options` | `SAMEORIGIN` (compatibilidad con navegadores antiguos; la regla moderna es `frame-ancestors`) |

qa-engineer persiste esta tabla, sin cambios, como nota del vault `Recomendacion - Cabeceras HTTP para TIC` dentro del proyecto.

### 5.6 Base de pruebas PHP (HU-18.1, `liga-municipal-dominicana/tests/php/`, excluido del artefacto)

| Archivo / firma | Contrato |
|---|---|
| `tests/php/run.php` | Se ejecuta con `wp eval-file liga-municipal-dominicana/tests/php/run.php [--grep=<regex>]` desde `wp-content/themes/`, en el **shell de sitio de Local** (WP-CLI incluido en Local `[Probable]`). Aborta con código 2 si `wp_get_environment_type()` no es `local` ni `development` y no está definida `LMD_TESTS_ALLOWED`. Carga `tests/php/lib.php` y cada `tests/php/cases/test-*.php`. Imprime `ok`/`FALLO` por caso y termina con `WP_CLI::halt( $fallos ? 1 : 0 )` |
| `lmd_test( string $nombre, callable $fn ): void` | Registra un caso |
| `lmd_assert_same( mixed $esperado, mixed $real, string $msg = '' ): void` / `lmd_assert_true( bool $c, string $msg = '' ): void` | Lanzan `LMD_Test_Failure` (extiende `Exception`) |
| `lmd_test_mock_metm( callable $responder ): callable` | `add_filter( 'pre_http_request', … , 10, 3 )`, solo para URL que empiecen por `lmd_metm_base_url()`. Cuenta las llamadas y guarda los argumentos (cabeceras) para inspección. Devuelve la función de retirada |
| `lmd_test_reset_state(): void` | Tras cada caso: borra **por nombre** los transients del inventario (ADR 002 §6) con `delete_transient`, `wp_cache_flush_group( 'lmd_dir' )` si hay soporte, y restaura `lmd_portal_options` desde una copia tomada al empezar |

Casos mínimos de este ADR (`tests/php/cases/test-secretos.php`):
- **CA-19:** "METM simulado responde 200 y `lmd_directory_get_provincias()` devuelve `success`" (al menos 1 en verde).
- **Caso 14:** con la constante sin definir y `update_option( 'lmd_directory_api_key', 'x-prueba' )` en lmd.local, la petición capturada **no** lleva `Authorization` ni `X-API-Key`. Después se borra la opción.
- **HU-16.1:** con la constante definida en el proceso del runner (`define` en el propio caso, solo si no existe), **exactamente 1** cabecera de autenticación.
- **HU-16.2:** con el actualizador desactivado, `has_filter( 'pre_set_site_transient_update_themes', 'LMD_theme_check_github_update' )` es `false`. Con un filtro `pre_http_request` que cuenta, `wp_update_themes()` hace 0 peticiones a `api.github.com/repos/…`.

Los casos de los ADR 001 a 003 (1 a 13 y 15 a 18 del ADR-Hibrido §2.14, según corresponda) se añaden en `tests/php/cases/` con este mismo runner.

### 5.7 Pruebas de node (HU-18.2)
- Mover `tests/test-qa-directory-reactive.js`, `test-qa-directory-cache.js` y `test-directory-province-reset.js` a `liga-municipal-dominicana/tests/js/`. Cambiar `path.resolve( __dirname, '..' )` por `path.resolve( __dirname, '..', '..' )`.
- Mover `tests/test-live-metm-qa.php` a `tests/live/` (sigue siendo manual y solo en staging).
- `tests/js/run-all.js`: ejecuta en secuencia cada `test-*.js` con `child_process.spawnSync( process.execPath, [ archivo ] )` y termina con el primer código distinto de 0.
- Pruebas estáticas nuevas: `test-frontera-padre-hijo.js` (ADR 001), `test-integridad.js` (ADR 002), `test-activos-portada.js` (ADR 003) y `test-seguridad.js` (este ADR). `test-seguridad.js` comprueba:
  - CA-09: 0 coincidencias de `get_option\(\s*['"](lmd_directory_api_key|LMD_github_token)['"]`, 0 de `\bGITHUB_TOKEN\b` y 0 de `register_setting\([^)]*LMD_github_token` en padre e hijo;
  - 0 `value="<?php echo esc_attr( $license_value )`;
  - el bloque `export-ignore` presente en `.gitattributes`;
  - las versiones coinciden en `style.css` (padre e hijo), `LMD_VERSION` y el README;
  - el saneamiento de §5.5.

### 5.8 Artefacto y release (HU-11.5, HU-T8)
`.gitattributes` (raíz del repositorio), líneas añadidas:
```
liga-municipal-dominicana/tests/ export-ignore
liga-municipal-dominicana-child/tests/ export-ignore
.github/ export-ignore
.vscode/ export-ignore
tools/ export-ignore
CLAUDE.md export-ignore
.gitattributes export-ignore
.gitignore export-ignore
```
`tools/release/empaquetar.sh <ref> <version>` (nuevo, en Git Bash; queda fuera del artefacto):
1. `git archive --format=zip -o dist/liga-municipal-dominicana-<version>.zip <ref> liga-municipal-dominicana/`, y lo mismo para el hijo. Los zips conservan la carpeta del tema en la raíz y aplican `export-ignore` `[Probable]`; el paso 2 lo verifica.
2. **Verificación (CA-20):** `tar -tf <zip>` (bsdtar, que lee zip en Windows 10 o posterior `[Probable]`) no debe listar ninguna ruta con `/tests/`. `git grep -n -E "lmd_directory_get_mock_fixtures|lmd_directory_mock_upstream_provider|lmd_directory_use_mock_fallback|lmd_directory_upstream_response" <ref> -- liga-municipal-dominicana liga-municipal-dominicana-child ':!**/tests/**'` debe dar 0 coincidencias. Si algo falla, el script termina con código 1 y borra el zip.
3. `sha256sum dist/*.zip > dist/SHA256SUMS`.
4. Comprueba que `<version>` coincide con `Version` del `style.css` de cada tema en `<ref>`.

`dist/` va en `.gitignore`. **Rehearsal** (autónomo): `empaquetar.sh HEAD 2.0.0-alpha.N` en Development. **Release** (Nivel 3): el dueño crea el tag `v2.0.0` y autoriza `empaquetar.sh v2.0.0 2.0.0`. El SHA-256 se publica en la nota del vault `Release - P1 2-0-0` (sin puntos en el nombre).

**Guía de despliegue** (contenido obligatorio de esa nota; todo es Nivel 3 y lo ejecuta TIC con el dueño):
1. **Precondiciones:**
   - Inventario HU-01.1, con sí/no por constante y sin valores.
   - Respaldo de la BD y copia del directorio actual `wp-content/themes/liga-municipal-dominicana` (1.2.0) para volver atrás.
   - Constantes definidas en `wp-config.php`: `LMD_METM_API_TOKEN`, `LMD_METM_AUTH_SCHEME` y `LMD_GITHUB_UPDATER_ENABLED=false`.
2. Comparar el SHA-256 del zip con el de la nota.
3. Subir los dos temas.
4. `wp lmd migrar-opciones`: simulación, aprobación y `--ejecutar`.
5. Activar el hijo.
6. `wp lmd limpiar-cache-directorio`: simulación y `--ejecutar`.
7. Purgar la caché de página y del CDN.
8. Pruebas de humo: portada (D4, 1 H1, sin sellos), `/wp-json/lmd/v1/directorio/provincias` responde 200 o 503 tipificado, y Salud del sitio en verde.
9. Comunicaciones carga `lmd_lugar` en las noticias recientes (ADR 003).
10. **Vuelta atrás:** reactivar el padre restaurado (1.2.0) y purgar la caché. Si hizo falta tocar la BD, restaurar el respaldo.

## 6. Contratos
No hay endpoints nuevos. Contratos de configuración (solo nombres; los valores nunca van en código ni en el vault):

| Constante | Tipo | Valores | Por defecto |
|---|---|---|---|
| `LMD_METM_API_TOKEN` | secreto | cadena | — (sin autenticación) |
| `LMD_METM_API_BASE_URL` | config | URL `https` | `https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1` |
| `LMD_METM_AUTH_SCHEME` | config | `bearer` \| `x-api-key` | `bearer` (pendiente de HU-03.1) |
| `LMD_METM_FICHA_HOSTS` | config | hosts separados por comas | `municipalidadentusmanos.gob.do` |
| `LMD_THEME_GITHUB_TOKEN` | secreto | token fine-grained `contents:read` | — |
| `LMD_GITHUB_UPDATER_ENABLED` | config | `true` \| `false` | `false` |
| `LMD_LOG_LEVEL` | config | `debug` … `error` | sin log |
| `LMD_TESTS_ALLOWED` | config | `true` | sin definir (solo lo usa el runner) |
| `LMD_MANTENIMIENTO`, `LMD_MANTENIMIENTO_REGRESO` | config | bool, ISO 8601 | sin definir (ADR 002) |

Constantes heredadas aceptadas durante 2.x con aviso: `METM_API_DIRECTORIO_TOKEN`, `LMD_DIRECTORY_API_KEY`, `METM_API_BASE_URL` y `LMD_DIRECTORY_API_BASE_URL`. `GITHUB_TOKEN` deja de aceptarse.

## 7. Seguridad
- 0 secretos leídos de `wp_options` (CA-09).
- 0 secretos impresos en HTML.
- El token de GitHub queda limitado a un prefijo de URL.
- La base URL de METM es fija, sin filtro, y solo `https` (SSRF).
- El runner se niega a ejecutar fuera de los entornos locales y restaura el estado después de cada caso.
- Las notas del vault (inventario, release) solo registran **sí/no** por constante.
- Rotación de la clave de METM y del token de GitHub y borrado de las opciones antiguas: HU-16.4, **Nivel 3**, fuera de este ADR.

## 8. Rendimiento
- `lmd_get_secret` y `lmd_config` solo hacen `defined()` y `getenv()`: coste despreciable.
- Con el actualizador desactivado se elimina una petición HTTP a GitHub en cada comprobación de actualizaciones, con timeout de 15 s.
- El artefacto es más pequeño, porque no incluye `tests/`, `.github/` ni `tools/`.

## 9. Plan de pruebas
| Capa | Comando | Qué verifica |
|---|---|---|
| Sintaxis | Desde `wp-content/themes/`: `git diff --name-only --diff-filter=ACMR Production -- '*.php' \| xargs -n1 "<LOCAL_PHP>" -l` | CA-19: 0 errores en todo PHP modificado |
| Node | `node liga-municipal-dominicana/tests/js/run-all.js` | HU-18.2 (3 pruebas existentes, código 0) y CA-09 estático (`test-seguridad.js`) |
| Integración (lmd.local) | `wp eval-file liga-municipal-dominicana/tests/php/run.php` en el shell de sitio de Local | CA-19 (≥ 1 caso en verde con METM simulado), caso 14, 1 cabecera de autenticación y 0 peticiones del actualizador |
| Integración manual (lmd.local) | Administrador → "Actualizaciones del tema" | 0 campos de token; "Configurado por constante: sí/no" |
| Artefacto | `tools/release/empaquetar.sh HEAD 2.0.0-alpha.N` | CA-20: 0 `tests/` y 0 nombres de fixtures; `SHA256SUMS` generado; versión coherente |
| Salud del sitio (lmd.local) | Salud del sitio | Las pruebas de secretos y actualizador, con texto en español |

Todo lo validado en lmd.local se declara **comportamiento local**. Lo que dependa de producción (constantes reales, TIC, cabeceras) queda como no verificado en QA.

## 10. Migración y reversa
- **Local:** si existen las opciones antiguas en lmd.local, se borran en local tras la prueba del caso 14. En producción eso es HU-16.4 (Nivel 3).
- **Producción:** definir las constantes **antes** de desplegar (RS-11). Sin `LMD_METM_API_TOKEN`, METM recibe la petición sin autenticación. Si METM la exige, el directorio responde 503 honesto y Salud del sitio marca `critical`.
- **Reversa:**
  - Volver al zip 1.2.0 del padre: lee de nuevo la opción. Por eso **no se borra** hasta que la rotación de HU-16.4 esté cerrada.
  - `LMD_GITHUB_UPDATER_ENABLED=true` reactiva el actualizador sin tocar código.

## 11. Tareas de implementación
| # | Tarea | Rol | HU | Sprint |
|---|---|---|---|---|
| 1 | `tests/php/run.php`, `lib.php` y el primer caso CA-19 con METM simulado; comprobar WP-CLI en el shell de sitio de Local | qa-engineer | HU-18.1 | S3 |
| 2 | `inc/secrets.php` (`lmd_get_secret`, `lmd_config`, `lmd_secret_source`, `lmd_legacy_option_exists`) | backend-dev | HU-16.1 | S5 |
| 3 | METM: `lmd_metm_base_url`, `lmd_metm_auth_headers`; retirar `get_option` y el filtro de base URL | backend-dev | HU-16.1 | S5 |
| 4 | Casos 14 y "1 cabecera" en el runner | qa-engineer | HU-16.1 | S5 |
| 5 | Actualizador: interruptor, token por `lmd_get_secret`, prefijo de URL, página informativa y retiro de `register_setting` y del formulario | backend-dev | HU-16.2 | S7 |
| 6 | `.gitattributes` y `tools/release/empaquetar.sh` con verificación y SHA-256 | backend-dev | HU-11.5, HU-T8 | S7 |
| 7 | Rehearsal del empaquetado y nota `Release - P1 2-0-0` con la guía (el SHA-256 se completa en la release) | qa-engineer | HU-T8 | S7 |
| 8 | Versiones `2.0.0-alpha.N` en `style.css` (padre e hijo), `LMD_VERSION` y README | backend-dev | HU-T8 | S4 a S8 |
| 9 | `wp_unslash` en organigrama y carta reporte | backend-dev | HU-16.3 | S8 |
| 10 | Nota `Recomendacion - Cabeceras HTTP para TIC` con la tabla de §5.5 | qa-engineer | HU-16.3 | S8 |
| 11 | Mover las pruebas de node a `tests/js/`, `run-all.js` y `test-seguridad.js` | qa-engineer | HU-18.2 | S8 |
| 12 | Salud del sitio: pruebas de secretos y actualizador | backend-dev | HU-16.1, HU-16.2 | S7 |

## 12. Riesgos y consecuencias
| Riesgo o consecuencia | Certeza | Mitigación |
|---|---|---|
| (+) 0 secretos en la BD leídos por el tema, artefacto limpio y verificable, actualizador sin superficie por defecto | `[Seguro]` | — |
| Constantes sin definir al desplegar (RS-11) | `[Probable]` | Guía con precondiciones; Salud del sitio `critical` |
| La rotación rompe METM (R7) | `[Probable]` | Fuera de alcance (HU-16.4), con prueba en staging |
| METM valida `X-API-Key` y no `Bearer` | `[Probable]` | `LMD_METM_AUTH_SCHEME=x-api-key` sin cambiar código (HU-03.1) |
| WP-CLI no disponible en el shell de sitio de Local | `[Especulando]` | Alternativa: `"<LOCAL_PHP>" tests/php/bootstrap-cli.php`, que hace `require <WP_ROOT>/wp-load.php` y después `run.php`, con la misma guarda de entorno |
| `export-ignore` no se aplica con la ruta elegida de `git archive` | `[Probable]` que sí se aplica | El paso 2 del script falla y borra el zip si aparece `tests/` |
| Cambio a 2.0.0 percibido como "grande" | `[Seguro]` | Justificado por SemVer: cambios incompatibles de configuración y de contenido público |

## 13. Criterios de aceptación trazados
| CA | Diseño | Prueba |
|---|---|---|
| CA-09 | §5.1 a §5.3 | `test-seguridad.js` (estático) y caso 14 (runner en lmd.local) |
| CA-19 | §5.6, Q5 resuelta | Runner con ≥ 1 caso en verde y `php -l` con 0 errores |
| CA-20 | §5.8 | `empaquetar.sh`, paso 2 |
| HU-16.2 | §5.3 | Runner (0 peticiones) e inspección manual de la página |
| HU-16.3 | §5.5 | `test-seguridad.js` y nota para TIC |
| HU-18.2 | §5.7 | `run-all.js` con código 0 |
| HU-T8 | §5.8 | Rehearsal, nota de release y versiones coherentes |
