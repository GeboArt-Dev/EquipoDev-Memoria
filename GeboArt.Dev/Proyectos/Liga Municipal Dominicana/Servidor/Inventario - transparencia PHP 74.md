---
tags: [portal-institucional-lmd, inventario]
fecha: 2026-12-10
---

Relacionado: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[Servidor - srvadm01 (LMD)]] · [[LMD]]

# Inventario PHP / Joomla /transparencia - lmd.gob.do (solo lectura, 2026-12-10)

Servidor: Ubuntu 24.04, Plesk Obsidian 18.0.82. Ningun cambio realizado. Secretos omitidos.

## 1. Montaje de /transparencia

- Es una carpeta REAL dentro de httpdocs (no symlink, no Alias; sin symlinks en su primer nivel).
- Ruta: `/var/www/vhosts/lmd.gob.do/httpdocs/transparencia`, 7.1 GB, ~4970 archivos .php, 0 .php en tmp.
- Propietario: `lmd.gob.do_nuw51poyb7p:psacln`, permisos 755 (httpdocs es 750 `...:psaserv`).
- Mismo usuario de sistema que WordPress (el pool FPM corre como ese usuario).
- Joomla **3.10.10** (`libraries/src/Version.php`: MAJOR 3, MINOR 10, PATCH 10, RELEASE '3.10').
- Extensiones visibles: K2 v2.28 (cabecera `X-Content-Powered-By: K2 v2.28`), com_phocadownload, com_akeeba, com_osmap, com_uniform, com_wr*, plantilla `portalxtransparencia` (con overrides com_k2 y com_phocadownload).
- Base de datos: `lmd_portaltransparencia` (mysqli).
- Solo 3 puntos de entrada PHP en raiz: `index.php`, `administrator/index.php`, `configuration.php` (mas ~4970 .php de librerias/componentes que se incluyen internamente).
- `configuration.php` (solo claves pedidas; modo 444):

```
public $caching = '0';
public $dbtype = 'mysqli';
public $error_reporting = 'default';
public $force_ssl = '2';
public $live_site = '';
public $log_path = '/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/administrator/logs';
public $sef = '1';
public $sef_rewrite = '0';
public $sef_suffix = '0';
public $session_handler = 'database';
public $tmp_path = '/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/tmp';
```

`sef_rewrite = 0` implica URLs con `/transparencia/index.php/...` (PATH_INFO). Todo pasa por `index.php` con PATH_INFO.

- `.htaccess` de /transparencia (Joomla 3.10 estandar; se omiten comentarios de cabecera). Contenido efectivo:

```
Options -Indexes
<IfModule mod_autoindex.c> IndexIgnore * </IfModule>
<IfModule mod_headers.c> Header always set X-Content-Type-Options "nosniff" </IfModule>
<FilesMatch "\.svg$"> Header always set Content-Security-Policy "script-src 'none'" </FilesMatch>
<IfModule mod_rewrite.c>
  RewriteEngine On
  RewriteCond %{QUERY_STRING} base64_encode[^(]*\([^)]*\) [OR]
  RewriteCond %{QUERY_STRING} (<|%3C)([^s]*s)+cript.*(>|%3E) [NC,OR]
  RewriteCond %{QUERY_STRING} GLOBALS(=|\[|\%[0-9A-Z]{0,2}) [OR]
  RewriteCond %{QUERY_STRING} _REQUEST(=|\[|\%[0-9A-Z]{0,2})
  RewriteRule .* index.php [F]
  RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
  RewriteCond %{REQUEST_URI} ^/api/
  RewriteCond %{REQUEST_URI} !^/api/index\.php
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteRule .* api/index.php [L]
  RewriteCond %{REQUEST_URI} !^/index\.php
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteRule .* index.php [L]
</IfModule>
<IfModule !mod_rewrite.c> RedirectMatch 302 ^/$ /index.php/ </IfModule>
# bloque GZIP/BROTLI: RewriteRule css->css.gz / js->js.gz con RewriteCond Accept-encoding + -s, y
# <FilesMatch "(\.js\.gz|\.css\.gz)$"> Header set Content-Encoding gzip; Header append Vary Accept-Encoding
```

Nota: en la practica, con `sef_rewrite=0`, la regla `index.php [L]` (relativa al directorio) casi no se usa; las URLs contienen `index.php/` explicito. `.htaccess` modificado Sep 3 2026.

- Otros `.htaccess` en /transparencia (no raiz): libraries/fof30, fof40, libraries/vendor, components/com_akeeba/{Dispatcher,Model}, y dos `.tmp` de elfinder (K2).

## 2. `.htaccess` raiz de httpdocs (WordPress)

Extracto literal de reglas relevantes (7201 bytes, 2026-11-24):

```
RewriteEngine On
# 1 Forzar HTTPS con Cloudflare
RewriteCond %{HTTP:X-Forwarded-Proto} !https
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
# 2 sin www
RewriteCond %{HTTP_HOST} ^www\.lmd\.gob\.do$ [NC]
RewriteRule ^(.*)$ https://lmd.gob.do/$1 [L,R=301]
# 3 bloqueo scans: author=\d+ y wp-json/wp/v2/users -> [F]
# 4 bloqueo UA (python-requests, SemrushBot, AhrefsBot, nikto, etc.) -> 403
# 5 WordPress por defecto
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
# BEGIN WordPress: ExpiresByType (mod_expires), X-Endurance-Cache-Level 2, X-nginx-cache WordPress,
#   endurance-page-cache rewrite (/wp-content/endurance-page-cache/$1/_index.html), WP rewrite estandar
# BEGIN ShortPixelWebp: reglas avif/webp para imagenes
```

- NO excluye /transparencia explicitamente. El `.htaccess` de /transparencia gobierna su subarbol (sin `RewriteOptions Inherit`, no hereda reglas WP).
- Importante: la regla 1 depende de `X-Forwarded-Proto` (lo inyecta Cloudflare). El proxy nginx local NO lo establece; una prueba directa a la IP sin esa cabecera devuelve 301 a si mismo (ver seccion 9). El `.htaccess` de /transparencia tampoco lo aplica.
- Existen `.htaccess.phpupgrader.initial` y `.htaccess.phpupgrader.c2f97445` (Mar 2025), restos de un asistente de PHP.

## 3. Configuracion del vhost (`/var/www/vhosts/system/lmd.gob.do/conf/`)

Listado: `httpd.conf`, `nginx.conf`, `last_httpd.conf -> httpd.conf`, `last_nginx.conf -> nginx.conf`, `modsecurity_nginx.conf`, `vhost.conf` (1 byte, vacio), `vhost_ssl.conf` (1 byte, vacio), `vhost_nginx.conf` (1 byte, vacio), `httpd_ip_default.conf`, `nginx_ip_default.conf`, backups `.bak` (Dec 10 17:00).

### httpd.conf (Apache, extractos literales)

```
<VirtualHost "127.0.0.1:7081">   # SSL; ademas 127.0.0.1:7080 (HTTP)
  ServerName "lmd.gob.do"  (+ www, ipv6, ipv4)
  ProxyLockSocket "unix:/var/www/vhosts/system/lmd.gob.do/php-fpm.sock"
  DocumentRoot "/var/www/vhosts/lmd.gob.do/httpdocs"
  SuexecUserGroup "lmd.gob.do_nuw51poyb7p" "psacln"
  <Directory "/var/www/vhosts/lmd.gob.do/httpdocs">
    <IfModule mod_proxy_fcgi.c>
      ProxyFCGISetEnvIf "true" SERVER_ADDR "62.151.177.101"
      <Files ~ (\.php$)>
        SetHandler "proxy:unix:/var/www/vhosts/system/lmd.gob.do/php-fpm.sock|fcgi://127.0.0.1:9000"
      </Files>
    </IfModule>
    SSLRequireSSL
    Options -Includes -ExecCGI
  </Directory>
  <Directory "/var/www/vhosts/lmd.gob.do">
    Options -FollowSymLinks
    AllowOverride AuthConfig FileInfo Indexes Limit Options=Indexes,SymLinksIfOwnerMatch,MultiViews,ExecCGI,Includes,IncludesNOEXEC
  </Directory>
  DirectoryIndex "index.html" "index.cgi" "index.pl" "index.php" ...
  Include ".../conf/vhost_ssl.conf"   # vacio
  # Bloques wp-toolkit: deny wp-config.php y xmlrpc.php, sin PHP en uploads/wp-includes, hotlink protection
  #   (referers: lmd.gob.do, google.com, municipalidadentusmanos.gob.do, transparencia.lmd.gob.do),
  #   bloqueo author scans, archivos sensibles (log|ini|sh|...), PHP en */cache/*, .ht*, bot protection.
```

- No hay `php_admin_value open_basedir` en Apache; el handler Apache es `SetHandler proxy:unix:.../php-fpm.sock|fcgi://127.0.0.1:9000` dentro de `<Directory httpdocs>` con `<Files ~ \.php$>`. Solo hay UN Directory httpdocs para todo el docroot (incluye /transparencia).
- `AllowOverride` incluye FileInfo y Options limitado: un `.htaccess` puede usar `SetHandler`/`AddHandler`? `SetHandler` requiere FileInfo -> SI permitido en `.htaccess`. Pero el SetHandler del `<Files>` del vhost tiene precedencia segun orden de secciones (los .htaccess se fusionan despues de `<Directory>` y antes de `<Files>`; `<Files>` gana). Requiere prueba, no asumir.

### nginx.conf (extractos literales; fastcgi en nginx)

nginx 1.30.8 en 62.151.177.101:443 y [2607:f1c0:1800:1d::]:443 (http2, TLS Let's Encrypt). Para `server_name lmd.gob.do`:

```
root "/var/www/vhosts/lmd.gob.do/httpdocs";
client_max_body_size "134217728";
...bloque wp-toolkit (location ~* wp-config.php deny, regex de seguridad)...
set $sef_entry_point /;
if ($uri ~* "^/") { set $sef_entry_point "/index.php?$args"; }
location @wpt_permalinks_fallback { try_files $uri $sef_entry_point; }
error_page 404 = @wpt_permalinks_fallback;
error_page 405 = @wpt_permalinks_fallback;
location / {                       # todo lo no-PHP -> Apache
    proxy_pass "https://127.0.0.1:7081";
    proxy_set_header Host $host; X-Real-IP; X-Forwarded-For;
    proxy_set_header X-Accel-Internal /internal-nginx-static-location;
    proxy_cache "lmd.gob.do_proxy"; proxy_cache_valid "5";   # cache 5 s, bypass con cookies/auth
}
location ^~ /internal-nginx-static-location/ { alias ".../httpdocs/"; internal; }
location ~ \.php(/.*)? {            # PHP lo sirve NGINX directo a FPM
    fastcgi_split_path_info ^((?U).+\.php)(/?.+)$;
    try_files $uri $fastcgi_script_name =404;
    fastcgi_param PATH_INFO $fastcgi_path_info;
    fastcgi_pass "unix:/var/www/vhosts/system/lmd.gob.do/php-fpm.sock";
    include /etc/nginx/fastcgi.conf;
    fastcgi_cache "lmd.gob.do_fastcgi"; fastcgi_cache_valid "5";
}
disable_symlinks if_not_owner "from=/var/www/vhosts/lmd.gob.do";
add_header X-Powered-By PleskLin;
include ".../conf/vhost_nginx.conf";  # vacio
```

Conclusion: PHP lo atiende **nginx directamente por fastcgi_pass** al socket FPM; Apache solo recibe lo no-PHP (estaticos, rewrites .htaccess) y su handler FPM actua solo si una peticion PHP llega por Apache. Las reglas `.htaccess` (rewrite) no se aplican a peticiones .php en nginx, salvo que nginx envie URI no-PHP a Apache. IMPORTANTE: en nginx `location ~ \.php(/.*)?$` es regex y `include vhost_nginx.conf` queda al final del server (despues de las regex generadas). Para desviar /transparencia a otro socket habria que usar `location ^~ /transparencia/ {...}` (los prefijos `^~` ganan a las regex) o `location ~ ^/transparencia/.*\.php` con cuidado de orden; Plesk regenerara nginx.conf pero conserva `vhost_nginx.conf` (config adicional nginx en el panel).

## 4. Pools y sockets FPM

- Modo **dedicated** (un servicio systemd y master FPM por dominio), no el FPM compartido:
  - Unidad: `plesk-php74-fpm_lmd.gob.do_1.service` (active/running) con
    `ExecStart=/opt/plesk/php/7.4/sbin/php-fpm -c /var/www/vhosts/system/lmd.gob.do/etc/php.ini --fpm-config /var/www/vhosts/system/lmd.gob.do/etc/php-fpm.conf --nodaemonize`, `PrivateTmp=true`, `Restart=on-failure` (RestartSec=5).
  - Master: `php-fpm: master process (/var/www/vhosts/system/lmd.gob.do/etc/php-fpm.conf)`.
- Socket: `/var/www/vhosts/system/lmd.gob.do/php-fpm.sock` (`srw-rw---- root:psaserv`). nginx y Apache usan este mismo socket.
- Versiones instaladas: `/opt/plesk/php/` = 7.4, 8.2, 8.3, 8.4. Handlers: 7.4.33, 8.2.36, 8.3.37, 8.4.28.
- Otras unidades dedicadas: `plesk-php82-fpm_beta.municipalidadentusmanos.gob.do_16`, `plesk-php82-fpm_municipalidadentusmanos.gob.do_13`, `plesk-php84-fpm_icamvirtual.edu.do_14`, `plesk-php84-fpm_observatoriomunicipal.gob.do_7`, y `plesk-php84-fpm.service` (compartido, con pools `icam.lmd.gob.do` y `srvadm01.lmd.gob.do` en `/opt/plesk/php/8.4/etc/php-fpm.d/`; el dir `php-fpm.d` de 7.4/8.2/8.3 esta vacio).
- Config del pool de lmd.gob.do (`/var/www/vhosts/system/lmd.gob.do/etc/php-fpm.conf`, autogenerado; se personaliza en `.../conf/php.ini` seccion `[php-fpm-pool-settings]`):

```
[global]
error_log = /var/www/vhosts/system/lmd.gob.do/logs/php-fpm_error.log
log_level = warning
[lmd.gob.do]
prefix = /var/www/vhosts/system/$pool
user = lmd.gob.do_nuw51poyb7p
group = psacln
listen = php-fpm.sock
listen.owner = root
listen.group = psaserv
listen.mode = 0660
chdir = /
catch_workers_output = yes
php_admin_value[disable_functions] = "opcache_get_status"
php_value[error_reporting] = 22519
php_admin_value[max_execution_time] = 30
php_admin_value[max_input_time] = 60
php_admin_value[memory_limit] = 128M
php_value[opcache.huge_code_pages] = 1
php_value[opcache.interned_strings_buffer] = 64
php_value[opcache.jit] = 1254
php_value[opcache.jit_buffer_size] = 32M
php_value[opcache.max_accelerated_files] = 1000
php_value[opcache.max_wasted_percentage] = 15
php_value[opcache.memory_consumption] = 128
php_value[opcache.revalidate_path] = 0
php_value[open_basedir] = none
php_admin_value[post_max_size] = 22M
php_admin_value[upload_max_filesize] = 22M
pm = ondemand
pm.max_children = 10
pm.max_requests = 0
pm.max_spare_servers = 1
pm.min_spare_servers = 1
pm.process_idle_timeout = 10s
pm.start_servers = 1
```

- `open_basedir = none` (sin restriccion). `/var/www/vhosts/system/lmd.gob.do/etc/php.ini`: `display_errors = Off`, `log_errors = On`, `expose_php = Off`, `session.save_handler = files`, `session.save_path = "/var/lib/php/sessions"` (drwx-wx-wt root), `upload_tmp_dir = /var/www/vhosts/lmd.gob.do/httpdocs/transparencia/tmp`, `opcache.enable = 1`, `opcache.max_accelerated_files = 1000` (bajo para WP+Joomla, 4970+ .php), `opcache.jit = 1254` (con PHP 7.4 el JIT no existe; en 8.x aplicara).
- Extensiones PHP 7.4 CLI relevantes: mysqli, mysqlnd, pdo_mysql, gd, imagick, intl, mbstring, curl, **ionCube Loader**, imap, ldap, etc.

## 5. Plesk

- `plesk bin site --info lmd.gob.do` / `subscription --info`: Physical hosting; IPs 62.151.177.101 y 2607:f1c0:1800:1d::; PHP support Yes; SSL (Let's Encrypt) On; 301 HTTP->HTTPS On; disk limit 10.0 GB, size 96.1 GB (httpdocs 32.9 GB); traffic 15.6 GB/mes; SSH shell del usuario `/bin/false`; 3 bases de datos (676 MB); web statistics GoAccess; CGI/FastCGI No.
- Handler PHP por BD (`domains/hosting`): `lmd.gob.do` -> **plesk-php74-fpm-dedicated**.
- Handlers por dominio (todos en la instancia):

| Dominio | www_root | Handler |
|---|---|---|
| lmd.gob.do | /var/www/vhosts/lmd.gob.do/httpdocs | plesk-php74-fpm-dedicated |
| icam.lmd.gob.do | /var/www/vhosts/icam.lmd.gob.do/httpdocs | plesk-php84-fpm |
| srvadm01.lmd.gob.do | /var/www/vhosts/lmd.gob.do/srvadm01.lmd.gob.do | plesk-php84-fpm |
| municipalidadentusmanos.gob.do | .../httpdocs | plesk-php82-fpm-dedicated |
| beta.municipalidadentusmanos.gob.do | /var/www/vhosts/municipalidadentusmanos.gob.do/beta... | plesk-php82-fpm-dedicated |
| icamvirtual.edu.do | .../httpdocs | plesk-php84-fpm-dedicated |
| observatoriomunicipal.gob.do | .../httpdocs | plesk-php84-fpm-dedicated |

- `plesk bin php_handler --list` (status = habilitado en panel): `plesk-php74-fpm-dedicated` enabled; `plesk-php74-fpm` disabled; `plesk-php82-{fastcgi,fpm,fpm-dedicated}` enabled; `plesk-php83-*` disabled; `plesk-php84-{fpm,fpm-dedicated}` enabled; cgi/fastcgi 74/83/84 disabled.
- Subdominios/sitios en la suscripcion lmd.gob.do: `icam.lmd.gob.do` (PHP 8.4, docroot propio, usuario `icam.lmd.gob.do_urkr14ci9vb`) y `srvadm01.lmd.gob.do` (PHP 8.4, docroot `/var/www/vhosts/lmd.gob.do/srvadm01.lmd.gob.do`, mismo usuario de sistema que lmd.gob.do).
- Bases de datos del servidor: `wp_yb58q`, `lmd_wp-portalinstitucional`, `lmd_portaltransparencia`, `lmd_metm_v1`, `lmd_icamv3`, `RDMemt_beta`.
- WP Toolkit (`plesk ext wp-toolkit --list`): instancia 1 `https://lmd.gob.do` WP 7.1.5, estado "Unresponsive" (en el momento de la consulta; posible fallo del chequeo interno por la regla HTTPS/Cloudflare).

## 6. Staging

No hay staging de lmd.gob.do (no existen beta./staging.lmd.gob.do). El unico "beta" es `beta.municipalidadentusmanos.gob.do` (otra suscripcion, PHP 8.2 dedicated). `srvadm01.lmd.gob.do` e `icam.lmd.gob.do` son subdominios de produccion. En httpdocs hay carpeta `mantenimiento/` y en `/var/www/vhosts/lmd.gob.do/` existen `wordpress-backups` y `Backup-Other-Plesk`.

## 7. WordPress

- Version: `$wp_version = '7.1.5'` (`$wp_db_version = 61833`).
- Tema activo: `whitehall` (template y stylesheet = `whitehall`). Presentes: `whitehall`, `whitehall-child`, `twentytwentythree`, `whitehall.zip`.
- wp-cli: `/usr/local/bin/wp` (ejecutado como el usuario del dominio con `--skip-plugins --skip-themes option get ...`; sin escrituras).
- Plugins activos (27): wpforo, akismet, aryo-activity-log, auto-image-attributes-from-filename-with-bulk-updater, draw-attention, elementor-pro, elementor, essential-addons-for-elementor-lite, exclusive-addons-for-elementor, google-site-kit, gosmtp-pro, gosmtp, health-check, ilovepdf, media-file-renamer, ninja-tables, pdf-viewer-for-elementor, really-simple-ssl, shortpixel-image-optimiser, siteseo-pro, siteseo, smart-slider-3, user-role-editor, userway-accessibility-widget, wp-accessibility, wp-socializer, wpforms.
- Instalados pero no activos: `whitehall-plugin` (en disco), mas `elementor-pro.zip`.
- Drop-ins en `wp-content`: **no hay** `db.php`, `object-cache.php`, `advanced-cache.php`. Si hay `maintenance.php` (Nov 19). Hay `index.php` estandar.
- mu-plugins: `burst_rest_api_optimizer.php`, `endurance-page-cache.php` (cache de paginas basada en archivos + `.htaccess`), `sso.php`.
- Carpetas relevantes en wp-content: `ai1wm-backups`, `backuply`, `boost-cache`, `debug.log`, `endurance-page-cache`, `jetpack-waf`, `updraft`, `wpdm-assets`, `upgrade-temp-backup`.
- `wp-cli.yml`: `apache_modules: - mod_rewrite`.

## 8. Cron

Crontab de `lmd.gob.do_nuw51poyb7p` (unica tarea del dominio):

```
MAILTO="" MAILFROM="cron@lmd.gob.do" SHELL="/bin/sh"
#@desc: Running wp-cron.php for WordPress at https://lmd.gob.do
0,5,10,15,20,25,30,35,40,45,50,55 * * * * /opt/plesk/php/7.4/bin/php -f 'httpdocs/wp-cron.php'
```

Esta tarea invoca PHP 7.4 explicitamente: habra que cambiarla a la nueva version cuando se migre WordPress. Las tareas Plesk (`plesk bin scheduler --list`, usuario `psaadm`) usan `/opt/psa/admin/bin/php`, no 7.4. No hay `/etc/cron.d` propio de lmd.gob.do (hay imunify-*, plesk-*).

## 9. Respuesta HTTP actual

- Cloudflare delante: la respuesta publica de `https://lmd.gob.do/` incluye `server: cloudflare`, `cf-ray`, `cf-cache-status: DYNAMIC`, `__cf_bm` cookie; cabeceras de origen `x-powered-by: PleskLin`, `x-endurance-cache-level: 2`, `x-nginx-cache: WordPress`.
- `--resolve lmd.gob.do:443:127.0.0.1` NO funciona (nginx escucha solo en 62.151.177.101 y la IPv6); se uso `--resolve lmd.gob.do:443:62.151.177.101`.
- Resultados (origen, sin cabecera de Cloudflare):
  - `https://lmd.gob.do/` -> **301** a `https://lmd.gob.do/` (por la regla 1 del `.htaccess` raiz: falta `X-Forwarded-Proto: https`). Para probar el origen usar `-H 'X-Forwarded-Proto: https'`.
  - `https://lmd.gob.do/transparencia/` -> **200**, `server: nginx`, `x-content-powered-by: K2 v2.28`, cookie de sesion Joomla `secure; HttpOnly`, `expires` +15 min.
  - `https://lmd.gob.do/transparencia/index.php` -> **200** (mismo contenido/etag).
  - `https://lmd.gob.do/wp-login.php` -> **200**.
- Con expose_php Off no se puede leer la version; por configuracion BD/unidad es PHP 7.4.33.

## 10. Entorno

- Disco `/dev/sda4`: 910 GB, usado 406 GB, libre **458 GB** (48 %).
- Apache **2.4.58** (Ubuntu), modulos: `fcgid_module`, `proxy_module`, **`proxy_fcgi_module`**, `proxy_http_module`, `proxy_lock_module`, `proxy_wstunnel_module`.
- nginx **1.30.8**.

## Observaciones de riesgo (log `php-fpm_error.log`, 723 KB, hoy)

- Warnings PHP 7.4 en la plantilla `portalxtransparencia` (constantes sin comillas: `themeParams`, `colorUno/Dos/Tres`, `fromname`; `count()` sobre no contable): en `templates/portalxtransparencia/index.php` (439), `html/com_k2/interna/item.php` (564) y `html/com_phocadownload/category/default.php` (333). En PHP 8.x esas lineas dan **Error fatal** ("Undefined constant") y `count()` lanza TypeError. Joomla 3.10.10 + K2 2.28 + plantilla propia no estan soportados oficialmente en 8.2/8.4.
- Apache `error_log` tambien registra `AH01071` con esos warnings y un `(104) Connection reset by peer ... Error dispatching request` a las 17:00 (reinicio de servicios por regeneracion de config).
