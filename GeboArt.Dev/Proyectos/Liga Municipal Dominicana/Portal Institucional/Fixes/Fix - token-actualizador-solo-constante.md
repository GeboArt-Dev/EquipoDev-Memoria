---
tags: [portal-institucional-lmd, fix]
fecha: 2026-11-26
rol: backend-dev
---
# Fix - El actualizador del tema lee el token de GitHub solo de una constante

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Decisión: [[Decision - Token METM y Actualizador 2026-11-22]] · Antecedente: [[Fix - fase-0-conector-directorio-adr-008]] (pendiente de seguridad §7)

Rama `Development`, sin commit. Versión del tema 2.1.0-dev a 2.1.1-dev (parche).

## RCA
`LMD_theme_github_get_auth_token()` priorizaba `get_option('LMD_github_token')`, luego `GITHUB_TOKEN` y `LMD_THEME_GITHUB_TOKEN`. Además la pantalla "Actualizaciones GitHub" guardaba el token en la BD (`register_setting`) y lo volcaba en el `value` del campo. Contradice la decisión del 2026-11-22 (solo constantes de `wp-config.php`).

## Solución (`liga-municipal-dominicana/inc/theme-github-updater.php`)
- Token solo vía `lmd_get_secret('LMD_THEME_GITHUB_TOKEN')` (creada en la Fase 0); formato imprimible de 8 a 512 caracteres, o vacío. La decisión no nombra constante para GitHub (la de METM es `METM_API_DIRECTORIO_TOKEN`); se usó la ya existente en el tema. Se retiró el alias `GITHUB_TOKEN` y el valor por defecto `define(..., '')` (impedía definirla después).
- Opción `LMD_github_token`: ignorada (nunca se envía). Aviso a `manage_options` en Escritorio, Temas y la pantalla del actualizador, sin leer el valor en texto ni imprimirlo.
- Retirados `register_setting`, el formulario y `LMD_theme_updates_license_value()`. La pantalla es de solo lectura (repositorio, endpoint, estado de la constante).
- Credenciales solo en la cabecera `Authorization: Bearer`, y ahora solo hacia hosts de GitHub por https (antes aceptaba http).
- Sin token: el actualizador sigue consultando sin autenticar (comportamiento previo; sirve con repositorio público; con privado no encuentra releases). No se desactiva.
- La opción existente en la BD no se borró (operación destructiva): avisar a TIC.

## Pruebas
- Nuevo `tests/php/cases/token-actualizador-solo-constante.php` (5 casos, 26 aserciones) y modo `gh-const` en `tests/php/support/child-directorio.php` (proceso hijo con la constante). Red con `pre_http_request`.
- Contra el código anterior: 14 fallos. Con el arreglo: suite completa 85 casos, 1658 aserciones, 0 fallos (antes 80/1632).
- `php -l` limpio en los tres PHP tocados. Ejecutado en Local (PHP 8.4.28, php.ini del sitio LMD); la BD de LMD estaba apagada y se levantó el `mysqld` del sitio solo para la prueba y se detuvo.

## Riesgos
- Con repositorio privado hace falta definir `LMD_THEME_GITHUB_TOKEN` o el actualizador no ve releases.
- Pendientes de la decisión (no tocados): verificación SHA-256 del zip, bloqueo de prereleases/versiones mayores, pérdida de Authorization en redirecciones a otro host, activación en producción (Nivel 3).
- TIC debe borrar la opción `LMD_github_token` en producción y rotar ese token si estuvo guardado.

## Vuelta QA (2026-11-26): B-1 (Bajo)
`LMD_theme_github_request_latest_release()` añadía `Authorization` al endpoint sin pasar por `LMD_theme_github_should_attach_auth()`; si `wp-config.php` redefinía el endpoint a http o a otro host, el token viajaba allí. Ahora solo se añade si `should_attach_auth()` acepta esa URL. Caso nuevo en `token-actualizador-solo-constante.php` (modo hijo `gh-endpoint`: endpoint http de otro host con la constante definida, sin `Authorization`). `php -l` limpio. La suite PHP NO se ejecutó en esta vuelta (BD de Local apagada; no se levantan servicios por regla del entorno): el caso nuevo está sin correr.

## Vuelta del revisor (2026-11-26): M-22, M-23, M-24
- M-22: `LMD_theme_github_should_attach_auth()` en `github.com` y `api.github.com` exige la ruta `/repos/<owner>/<repo>/` del repositorio del tema (y sus assets), sin `..`, `%2e` ni `%2f`; cualquier otra ruta de GitHub va sin Bearer. Aplica a la consulta de la release y al filtro `http_request_args`.
- M-23: añadido `release-assets.githubusercontent.com` (junto a `objects.githubusercontent.com`, que admite cualquier ruta).
- M-24: aviso con tildes (opción, envía, retírelo).
- Casos: ampliados el de hosts/rutas (otro repositorio, `/user`, escapes, host nuevo, sufijo engañoso) y el del aviso (tildes). `php -l` limpio. La suite PHP no se ejecutó (BD de Local apagada; no se levantan servicios): los casos nuevos están sin correr.

## Cierre (2026-11-26)
- Suite PHP con el sitio LMD encendido (PHP 8.4.28, php.ini del sitio): **86 casos, 1671 aserciones, 0 fallos**. Condición de QA cumplida.
- Commit local `4cf6e85` en `Development`, sin push.
- Pendiente de TIC en producción: borrar la opción `LMD_github_token` y rotar ese token.
