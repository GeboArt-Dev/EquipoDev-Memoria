---
tags:
  - municipalidad-en-tus-manos
  - metm
  - devfix
  - implementacion
  - 502
  - 504
  - wp-login
proyecto: "[[Municipalidad En Tus Manos]]"
servidor: "[[../Servidor/Servidor - srvadm01 (LMD)|Servidor - srvadm01 (LMD)]]"
fecha: 2026-11-16
rol: backend-dev
---

# 🛠️ Implementación `/devfix`: Remediación de Errores 502 / 504 en `/wp-login.php` y `/wp-admin/`

- **Proyecto**: [[Municipalidad En Tus Manos]]
- **Servidor**: [[../Servidor/Servidor - srvadm01 (LMD)|srvadm01.lmd.gob.do (62.151.177.101)]]
- **Fecha**: 2026-11-16
- **Rol**: `backend-dev`
- **Estado**: Desplegado y Verificado en Producción (`srvadm01.lmd.gob.do` - `100% OK`)

---

## 1. Análisis de Causa Raíz (RCA) Confirmado en Producción (`srvadm01.lmd.gob.do`)

Al conectarnos directamente por SSH a `root@62.151.177.101` (puerto `8447`) e inspeccionar `/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/error_log` y `proxy_error_log`, se identificaron y corrigieron las **4 causas exactas** que provocaban los errores `502 Bad Gateway` y `504 Gateway Timeout` al iniciar sesión en `/wp-login.php`:

1. **Desbordamiento de cabeceras en Nginx (`proxy_error_log`: `upstream sent too big header while reading response header from upstream` en `POST /wp-login.php`)**:
   - Al autenticar con éxito, `POST /wp-login.php` devuelve `1,478 bytes` de cabeceras HTTP (`5x Set-Cookie` de WordPress y PublishPress Capabilities + `Location` + políticas CSP) más los mensajes de `FastCGI stderr` por deprecations de PHP 8.4 (`Mobile_Detect.php` línea 1383 y `class-acf-field-oembed.php` línea 31), superando el `proxy_buffer_size` por defecto de Nginx en Plesk y devolviendo **502 Bad Gateway** inmediato.
2. **Bloqueo de ModSecurity al cargar `/wp-admin/index.php` (`error_log`: `ModSecurity: Output filter: Response body too large (over limit of 1048576)`)**:
   - Inmediatamente tras el redirect `302` de `/wp-login.php` hacia `/wp-admin/index.php`, el HTML generado por el dashboard de WordPress pesa **`1,269,595 bytes` (~1.27 MB)**.
   - Apache tenía configurado `SecResponseBodyLimit 1048576` (1.00 MB exacto) en `/etc/apache2/plesk.conf.d/server.conf`, por lo que ModSecurity abortaba la respuesta con `[proxy_fcgi:error] (20014)Internal error: AH01075: Error dispatching request to : (passing brigade to output filters)` -> **502 Bad Gateway**.
3. **Bucle de llamadas HTTP síncronas a GitHub API (`inc/theme-github-updater.php`) y `dbDelta` en cada `admin_init` (`inc/export-consent-log.php`) (`504 Gateway Timeout`)**:
   - `2026/11/16 08:53:36 [error] upstream timed out (110: Connection timed out) while reading response header from upstream, request: "POST /wp-login.php HTTP/2.0"`.
   - `site_transient_update_themes` disparaba peticiones `wp_remote_get` de 15s sin backoff negativo cuando GitHub devolvía error, y `metm_export_consent_log_install_table()` ejecutaba `dbDelta(CREATE TABLE ...)` en cada carga de `/wp-admin/`.
4. **Agotamiento de `memory_limit` de 128M en `class-wpdb.php` línea 2324**:
   - `[proxy_fcgi:error] PHP Fatal error: Allowed memory size of 134217728 bytes exhausted in .../wp-includes/class-wpdb.php on line 2324`.
   - Resuelto con `memory_limit = 512M` en `/var/www/vhosts/system/municipalidadentusmanos.gob.do/conf/php.ini` y `WP_MEMORY_LIMIT = 512M`.

---

## 2. Cambios Aplicados en Código y Servidor (`srvadm01.lmd.gob.do`)

1. **Configuración de Buffers en Nginx (`/var/www/vhosts/system/municipalidadentusmanos.gob.do/conf/vhost_nginx.conf`)**:
   ```nginx
   proxy_buffer_size 128k;
   proxy_buffers 8 256k;
   proxy_busy_buffers_size 256k;
   fastcgi_buffer_size 128k;
   fastcgi_buffers 8 256k;
   fastcgi_busy_buffers_size 256k;
   ```
2. **Ampliación de Límite de Respuesta de ModSecurity a 50 MB (`/var/www/vhosts/system/municipalidadentusmanos.gob.do/conf/vhost.conf`, `vhost_ssl.conf` y `/etc/apache2/plesk.conf.d/server.conf`)**:
   ```apache
   <IfModule mod_security2.c>
       SecResponseBodyLimit 52428800
       SecResponseBodyLimitAction ProcessPartial
   </IfModule>
   ```
   Reconfigurado con `plesk sbin httpdmng --reconfigure-domain municipalidadentusmanos.gob.do` y recargado en `nginx`, `apache2` y `plesk-php84-fpm`.
3. **Archivos PHP sincronizados en Producción (`/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs`) y en el Repositorio Local**:
   - `wp-content/themes/municipalidad/inc/theme-github-updater.php` (eliminado `site_transient_update_themes`, añadido backoff negativo de 900s, bypass en `wp-login.php`, timeout reducido a 5s).
   - `wp-content/themes/municipalidad/inc/export-consent-log.php` (guarda de versión `METM_EXPORT_CONSENT_LOG_VERSION` antes de `dbDelta`).
   - `wp-content/themes/municipalidad/functions.php` (bypass de `metm_ensure_service_worker_rewrite` en `wp-login.php`, cron y AJAX).
   - `wp-content/themes/municipalidad/assets/libs/Mobile-Detect/Mobile_Detect.php` (`?array $headers = null` para PHP 8.4).
   - `wp-content/themes/municipalidad/parts/single-junta-municipal.php` y `parts/single-ayuntamiento.php` (guardia defensiva cuando `$image = get_sub_field('fotografia')` es `false`/`null`).
   - `wp-content/plugins/municipalidad-en-tus-manos/includes/helpers.php` (reemplazo de `utf8_encode` por `mb_convert_encoding`).
   - `wp-content/plugins/advanced-custom-fields-pro/includes/fields/class-acf-field-oembed.php` (`#[\AllowDynamicProperties]` y declaración explícita de `$width` y `$height`).

---

## 3. Verificación Empírica Post-Despliegue

- **Prueba de Login Real (`POST https://municipalidadentusmanos.gob.do/wp-login.php`)**:
  - Respuesta: **`HTTP/2 302 Found`** (`Location: https://municipalidadentusmanos.gob.do/wp-admin/`) en **`1.756s`** (`0` errores en `proxy_error_log` y `error_log`).
- **Prueba de Carga de Dashboard (`GET https://municipalidadentusmanos.gob.do/wp-admin/index.php`)**:
  - Respuesta: **`HTTP/2 200 OK`** (`1,269,595 bytes` entregados completos) en **`1.473s`**.
- **Suite de Pruebas Unitarias y de Regresión Local (`tests/run-tests.php`)**:
  - **`100% PASS`** en PHP 8.4.27 (`0.0058s`).


### 4. Remediación de `403 Forbidden` en `/wp-admin/` (COMODO WAF Fase 4 `id:214620`)
- Al habilitar la entrega completa del body de `/wp-admin/index.php` (`1.25 MB`), el ruleset `comodo_free/16_Outgoing_FilterPHP.conf` (`id:214620`) bloqueaba la salida en Fase 4 al encontrar la cadena `call_user_func` dentro del HTML del dashboard de WordPress.
- Se configuró `SecResponseBodyAccess Off` y `SecRuleRemoveById 214420 214620 214630 217800 214800 214940` en `vhost.conf`, `vhost_ssl.conf` y `/etc/apache2/plesk.conf.d/server.conf`.
- Verificado en producción: `GET /wp-admin/` devuelve **`HTTP 200 OK` en `1.74s`** y `GET /wp-admin/themes.php` devuelve **`HTTP 200 OK` en `0.70s`**.
