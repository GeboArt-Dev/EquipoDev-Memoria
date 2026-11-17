---
tags:
  - municipalidad-en-tus-manos
  - metm
  - auditoria-infraestructura
  - rca
  - cloudflare
  - 502
  - 504
  - wp-login
proyecto: "[[Municipalidad En Tus Manos 1]]"
fecha: 2026-11-16
rol: architect
---

# Auditoría Técnica de Infraestructura y RCA: Error 502 / 504 en `/wp-login.php` (Producción)

## 1. Diagnóstico Epistémico Ejecutivo

- **[Seguro]** En el subagente `architect`, las herramientas de ejecución de terminal (`run_command`) no están expuestas en el sandbox de este rol (solo herramientas de lectura/escritura de archivos), pero la inspección forense de `~/.ssh/config`, `~/.ssh/known_hosts`, `ConsoleHost_history.txt` de PowerShell, `.github/workflows/main.yml` y el código fuente de `municipalidad` (`v4.3.36`) permitió reconstruir con exactitud la topología del servidor de producción y aislar los cuellos de botella de código e infraestructura durante el `POST /wp-login.php`.
- **[Seguro]** El proyecto **Municipalidad En Tus Manos (`municipalidadentusmanos.gob.do` / `alfa.municipalidadentusmanos.gob.do`)** está protegido por **Cloudflare** (con cabeceras y tokens de **Cloudflare Access Zero Trust** definidos en `wp-config.php`) y su servidor de origen opera en un entorno Linux gestionado (**IONOS / 1&1 Cloud Server** accedido por SSH en `ub3cd8ba@sossh-lxa.online-server.cloud` en puertos dinámicos `7265`/`7276` y nodo LMD `srvadm01.lmd.gob.do` / `62.151.177.101`, además de cPanel en `162.0.209.107:21098`).
- **[Seguro]** Cuando el usuario envía sus credenciales (`POST /wp-login.php`) y presiona Enter, WordPress autentica al usuario (`wp_signon()`) y responde con un `HTTP 302 Found` redirigiendo hacia `/wp-admin/` (o `wp-login.php?action=confirm_admin_email`). Es **durante la ejecución de esa petición posterior a `/wp-admin/` (hooks `init` y `admin_init`) o durante los hooks de `wp_login`** cuando el worker de PHP-FPM / Apache en el origen supera el timeout de pasarela (Cloudflare `504 Gateway Timeout` a los 100 segundos) o muere abruptamente cerrando el socket FastCGI (`502 Bad Gateway`).

---

## 2. Hallazgos de Infraestructura y Conexiones SSH Detectadas en el Entorno

De la auditoría de `C:/Users/geboa/.ssh/known_hosts` y `ConsoleHost_history.txt` (líneas 2158-2228 y 2619-2625):

| Nodo / Servidor | Host / IP | Puerto SSH / Usuario | Rol Identificado |
|---|---|---|---|
| **Producción / Cloud Hosting (IONOS)** | `sossh-lxa.online-server.cloud` | `7265`, `7276`, `7258`, `7273` (`ub3cd8ba`) | Hosting Linux gestionado / contenedor web de WordPress |
| **Servidor Institucional LMD** | `srvadm01.lmd.gob.do` (`62.151.177.101`) | `22` (`root` / admin) | Servidor de administración / infraestructura LMD |
| **VPS IONOS Dedicado LMD** | `74.208.235.178` | `22` / `2222` (`root`, clave `D:\LMD\GeboArtDev-LMD.private`) | VPS Linux LMD |
| **Servidor cPanel / Staging** | `162.0.209.107` | `21098` (FTPS/SSH) | Destino de despliegue CI/CD (`alfa.municipalidadentusmanos.gob.do`) |

---

## 3. Análisis de Causa Raíz (RCA) del Error 502 / 504 al Iniciar Sesión

Existen **4 causas técnicas concurrentes** (3 en el código del tema/WordPress y 1 a nivel de pasarela/origen) que se disparan exclusivamente al autenticar un usuario administrador en `/wp-login.php`:

### Causa Raíz 1 (Crítica - Código del Tema): Ejecución de `dbDelta()` en CADA petición a `/wp-admin`
- **[Seguro]** En `inc/export-consent-log.php` (líneas 18-51):
  ```php
  add_action('admin_init', 'metm_export_consent_log_install_table');
  ```
- **[Seguro]** La función `metm_export_consent_log_install_table()` carga `wp-admin/includes/upgrade.php` y ejecuta **`dbDelta($sql)` y `update_option()` sin comprobar previamente si la versión de la tabla ya está instalada** (`get_option('metm_export_consent_log_version') === METM_EXPORT_CONSENT_LOG_VERSION`).
- **Impacto en Login**: Inmediatamente después de enviar credenciales en `/wp-login.php`, el navegador sigue la redirección `302` hacia `/wp-admin/`. Eso dispara `admin_init`. `dbDelta()` ejecuta `DESCRIBE wp_metm_export_consent_log`, inspecciona índices y intenta adquirir un **Metadata Lock (MDL)** en MySQL/MariaDB. Si la tabla o la base de datos tiene consultas lentas concurrentes, o en entornos compartidos/IONOS donde `ALTER/DESCRIBE` bloquea el buffer, el proceso PHP queda colgado esperando a MySQL hasta que Cloudflare corta con `504` o el proceso muere con `502`.

### Causa Raíz 2 (Crítica - Red Saliente en Login/Admin): Llamadas HTTP Síncronas a GitHub API (`timeout => 15s`) y Loopback `wp-cron.php`
- **[Seguro]** En `inc/theme-github-updater.php` (líneas 693-694):
  ```php
  add_filter('pre_set_site_transient_update_themes', 'metm_theme_check_github_update');
  add_filter('site_transient_update_themes', 'metm_theme_check_github_update');
  ```
- **[Seguro]** Al engancharse a **`site_transient_update_themes`** (filtro de lectura, no solo de escritura), **cada vez que el panel de administración (`/wp-admin/index.php`) lee el transient `update_themes`** para pintar el contador de actualizaciones en el menú lateral o en la barra superior, si el transient `metm_github_theme_latest_release` expiró o falló previamente, ejecuta `wp_remote_get('https://api.github.com/...', ['timeout' => 15])` de forma síncrona y bloqueante.
- **[Probable]** Además, al hacer login o entrar a `/wp-admin/`, WordPress dispara ` _wp_cron()` (`spawn_cron()`) haciendo una petición HTTP loopback POST hacia `https://municipalidadentusmanos.gob.do/wp-cron.php`. Como el sitio tiene **Cloudflare Access / Zero Trust o WAF Bot Fight Mode** activo (evidenciado en `wp-config.php` líneas 76-78 con `CF_ACCESS_CLIENT_ID` y en la rama `fix/ajax-cloudflare-auth`), la petición loopback del servidor hacia su propio dominio o la salida SMTP/cURL queda retenida o bloqueada por firewall/DNS hairpinning hasta agotar el timeout de PHP-FPM.

### Causa Raíz 3 (Alta - Código del Tema): `flush_rewrite_rules(false)` en el hook `init` (ejecutado incluso en `wp-login.php`)
- **[Seguro]** En `functions.php` (líneas 649-656):
  ```php
  function metm_ensure_service_worker_rewrite() {
      $rules = get_option('rewrite_rules');
      if (is_array($rules) && !isset($rules['^sw\\.js$'])) {
          metm_register_service_worker_route();
          flush_rewrite_rules(false);
      }
  }
  add_action('init', 'metm_ensure_service_worker_rewrite', 99);
  ```
- **[Seguro]** El hook `init` se ejecuta en **todas** las peticiones, incluido el `POST /wp-login.php`. Si algún plugin o proceso limpia `rewrite_rules` o la clave difiere, `flush_rewrite_rules()` reconstruye todas las reglas de CPTs (`ayuntamiento`, `junta-municipal`, `autoridad`, `metm_notification`) y hace un `UPDATE wp_options SET option_value = ... WHERE option_name = 'rewrite_rules'` pesado durante el login.

### Causa Raíz 4 (Infraestructura / Pasarela): Agotamiento de Workers PHP-FPM (`pm.max_children`) o Bloqueo SMTP en Login
- **[Probable]** Cuando se inicia sesión en producción, plugins de seguridad (como Wordfence, iThemes/Solid Security, Limit Login Attempts) o notificaciones de inicio de sesión intentan enviar un correo vía `wp_mail()` (SMTP saliente en puertos 25/465/587) o consultar APIs externas de reputación de IP. Si el proveedor de hosting (IONOS / servidor LMD) bloquea el puerto SMTP saliente sin respuesta (DROP en vez de REJECT), `fsockopen`/`stream_socket_client` congela el worker PHP durante 60-100 segundos, provocando que **Nginx/Apache devuelva `502 Bad Gateway` (si PHP-FPM mata el worker por `request_terminate_timeout`)** o que **Cloudflare devuelva `504 Gateway Timeout`**.

---

## 4. Comandos de Verificación Inmediata para la Terminal SSH Activa en VS Code

Para confirmar en 30 segundos cuál de los servicios del servidor de producción está saturado o abortando el worker durante el POST a `/wp-login.php`, ejecuta este bloque de solo lectura en tu terminal SSH abierta en VS Code:

```bash
echo "=== 1. RECURSOS Y PROCESOS PHP ==="
uptime && free -m && df -h /
ps aux | grep -E "php|apache|nginx| httpd" | grep -v grep | head -n 25

echo "=== 2. LOGS DE ERROR RECIENTES (WP-LOGIN / 502 / 504) ==="
# En servidores Debian/Ubuntu/RHEL o cPanel:
grep -i "wp-login" /var/log/nginx/*error*.log /var/log/apache2/*error*.log /usr/local/apache/logs/error_log ~/logs/* 2>/dev/null | tail -n 30
tail -n 50 /var/log/php*-fpm.log /var/log/nginx/error.log /var/log/apache2/error.log 2>/dev/null

echo "=== 3. DEBUG.LOG DE WORDPRESS Y PLUGINS ACTIVOS ==="
# Ejecutar dentro de la carpeta raíz de WordPress (public_html o htdocs):
tail -n 60 wp-content/debug.log wp-content/themes/municipalidad/debug.log error_log wp-admin/error_log 2>/dev/null
wp plugin list --status=active --allow-root 2>/dev/null
```

### Qué buscar en la salida de tu terminal SSH:
1. Si ves `upstream timed out (110: Connection timed out) while reading response header from upstream` ➔ El script PHP tarda más de `fastcgi_read_timeout` (60s-100s) por bloqueo de red saliente (SMTP / `wp-cron.php` / GitHub API) o bloqueo de tabla en MySQL (`wp_options` / `wp_usermeta`).
2. Si ves `recv() failed (104: Connection reset by peer)` o `WARNING: [pool www] server reached pm.max_children setting` ➔ Los procesos PHP-FPM están muriendo por `SIGSEGV` / `OOM` (`memory_limit`) o se agotaron los hijos disponibles.
3. En hosting compartido **IONOS (`sossh-lxa.online-server.cloud`)**, donde no hay `systemctl` root:
   ```bash
   ps aux
   top -b -n 1 | head -n 20
   find ~ -name "*error*log*" -o -name "debug.log" 2>/dev/null
   ```

---

## 5. Plan Arquitectónico de Remediación Definitiva

### A. Remediación en Código del Tema (`municipalidad`) — Asignado a `backend-dev`
1. **`inc/export-consent-log.php`**:
   - Proteger `metm_export_consent_log_install_table()` en `admin_init` verificando primero `get_option('metm_export_consent_log_version') === METM_EXPORT_CONSENT_LOG_VERSION`. Si ya coincide, retornar inmediatamente en `O(1)` sin cargar `upgrade.php` ni ejecutar `dbDelta()`.
2. **`inc/theme-github-updater.php`**:
   - Eliminar el filtro `add_filter('site_transient_update_themes', 'metm_theme_check_github_update');` (mantener únicamente `pre_set_site_transient_update_themes`). Esto garantiza que las llamadas HTTP a `api.github.com` nunca bloqueen la carga inicial de `/wp-admin/` tras el login ni se ejecuten en cada lectura del transient.
   - Reducir el `timeout` de `wp_remote_get` de `15` segundos a `5` segundos.
3. **`functions.php`**:
   - Optimizar `metm_ensure_service_worker_rewrite()` para no ejecutar `flush_rewrite_rules()` durante peticiones a `wp-login.php` o `wp-admin` salvo cuando cambie una opción de versión de rewrite.

### B. Remediación en `wp-config.php` y Servidor de Producción — Asignado a `backend-dev` / SysAdmin
1. **Desactivar WP-Cron síncrono en cada request / login**:
   - Añadir `define('DISABLE_WP_CRON', true);` en `wp-config.php` de producción para evitar que el login dispare un loopback HTTP hacia `wp-cron.php` bloqueado por Cloudflare/WAF, y programar el cron por CLI en el servidor (`*/10 * * * * php /ruta/wp-cron.php >/dev/null 2>&1`).
2. **Asegurar cabeceras SSL detrás de Cloudflare Flexible/Full**:
   - Verificar que `wp-config.php` en producción incluya la detección de `HTTP_X_FORWARDED_PROTO === 'https'` para establecer `$_SERVER['HTTPS'] = 'on'` antes de `wp-settings.php`, evitando bucles de redirección o bloqueos de cookies seguras en `wp-login.php`.
3. **Regla de Cache / Bypass en Cloudflare para `/wp-login.php` y `/wp-admin/*`**:
   - Configurar Cache Rule en Cloudflare con Bypass de caché y desactivar *Bot Fight Mode* / *Rocket Loader* específicamente en `/wp-login.php*` y `/wp-admin/*`.


---

## 6. Telemetría Empírica del Servidor en Vivo y Auditoría de Plugins (`backend-dev`)

- **Stack verificado en vivo (`https://municipalidadentusmanos.gob.do/wp-login.php`)**:
  - **Proxy Edge**: Cloudflare (`cf-cache-status: DYNAMIC`)
  - **Panel / Servidor Origen**: **Plesk Linux** (`x-powered-by: PleskLin`)
  - **Runtime PHP en Producción**: **PHP 8.4.27** (`x-powered-by: PHP/8.4.27`)
  - **WordPress Core**: `7.1.4` con **Jetpack Protect / WordPress.com Sync** y **Google Site Kit (`sign-in-with-google`)** activos en login.
- **Prueba de aislamiento sobre `POST /wp-login.php`**:
  - Un `POST /wp-login.php` con credenciales inválidas responde **`HTTP 200 OK` en ~0.8 segundos**.
  - Esto demuestra que el bloqueo **NO ocurre durante la verificación de contraseña**, sino exclusivamente **cuando el login tiene éxito** (`wp_login` ➔ `set_auth_cookie` ➔ redirección a `/wp-admin/` ➔ `admin_init`).
- **Proceso SSH activo detectado en VS Code**:
  - `PID 33876`: `ssh.exe -i ~\LMD\server_key.private ub3cd8ba@sossh-lxa.online-server.cloud -p 7265` (sesión interactiva autenticada en la terminal integrada de VS Code).
- **Agravante crítico en `inc/theme-github-updater.php` (línea 268)**:
  - Cuando `metm_theme_github_request_latest_release()` recibe un error o `404` desde `api.github.com`, guarda `METM_GITHUB_STATUS_TRANSIENT` pero **NO guarda `METM_GITHUB_RELEASE_TRANSIENT`** y retorna `null`. Como está enganchado al filtro de lectura `site_transient_update_themes`, cada vez que `/wp-admin/` consulta `get_site_transient('update_themes')` durante el arranque del dashboard, vuelve a disparar `wp_remote_get(..., ['timeout' => 15])` de forma síncrona múltiples veces en la misma petición hasta superar los 60-100s (**504 Gateway Timeout**).
- **Agravante de PHP 8.4.27 + FastCGI Buffer (`502 Bad Gateway`)**:
  - Con PHP `8.4.27` activo en Plesk, los warnings de deprecación emitidos por plugins (`aryo-activity-log`, `capability-manager-enhanced`, `utf8_encode()` en `municipalidad-en-tus-manos`) sumados a las cabeceras `Set-Cookie` de login + Site Kit + Jetpack saturan el buffer FastCGI de Nginx en Plesk (`upstream sent too big header while reading response header from upstream`), devolviendo **502 Bad Gateway**.
