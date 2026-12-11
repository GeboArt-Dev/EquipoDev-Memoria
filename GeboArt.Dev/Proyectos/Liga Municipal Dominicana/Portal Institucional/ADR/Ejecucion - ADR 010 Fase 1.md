---
tags: [portal-institucional-lmd, ejecucion]
---

Relacionado: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[Ejecucion - ADR 010 Fase 0 parcial]] · [[Portal Institucional]]

**Estado (2026-12-11):** Fase 1 completada en producción con aprobación del dueño. Code review: APROBADO (sin bloqueantes ni mayores). Producción sin cambios visibles (vhost*.conf md5 68b329da…, handler 7.4, / y /transparencia/ en 200). Copias en `/root/backups-adr010-php84` (700 root; tras la revisión, `chmod -R go-rwx` y `chown -R root:root`).

## Hallazgos menores de la revisión
- `php-settings-lmd.txt` no basta para restaurar: `upload_tmp_dir` está en el ini global `/opt/plesk/php/7.4/etc/php.ini` (afecta a todo PHP 7.4). Corregir §3.8 y el rollback de Fase 3 antes de G3; usar `etc-lmd/php.ini` y `etc-lmd/php-fpm.conf` como referencia.
- Permisos de `$BK`: corregido.
- `proxy_access_ssl_log` sí existe (es el access_log de nginx); el informe de Fase 0 lo negó por error. La línea base sigue válida.
- Ajenos a esta fase (preexistentes): `icam.lmd.gob.do` da 500 por `.htaccess` roto (`</IfModule>` sin pareja, del 06-10); `observatoriomunicipal.gob.do` da 403 sin index.

## Informe de ejecución (copia)


Autorizacion: "Si, Fase 1" del dueno (2026-12-11). Credencial admin de Plesk usada solo para `mysqldump` (lectura) de las 2 BD. Ninguna contrasena impresa; `MYSQL_PWD` en entorno y `unset` al terminar. Alcance: pasos 1 a 6. No se tocaron `vhost*.conf` de lmd.gob.do, handler de lmd.gob.do, `.htaccess`, `wp-config.php`, `configuration.php` ni contenido.

## Estado antes
- Espacio: `/` (incluye `/root` y `/var/www`) 637 GB libres de 910 GB (27 %).
- `vhost.conf`, `vhost_nginx.conf`, `vhost_ssl.conf` de lmd.gob.do: md5 `68b329da9893e34099c7d8ad5cb9c940` los 3. Handler lmd.gob.do `plesk-php74-fpm-dedicated`. `nginx -t` y `apache2ctl -t` OK. Subdominio auxiliar inexistente. `$BK` ya existia (Fase 0), 700 root:root.

## Paso 1 - copias (en `/root/backups-adr010-php84`, 145 MB en total con lo de Fase 0)
Todos los comandos con rc=0: `cp -a conf/etc`, `.htaccess` (root y transparencia), crontab del usuario, handlers, `show-php-settings`, `tar` de plugins/themes/mu-plugins, 2 `mysqldump` (`--single-transaction --quick --routines --triggers`) y `pleskbackup` (config, sin archivos/correo/logs/BD).
| Copia | Tamano |
|---|---|
| conf-lmd / etc-lmd | 148 KB / 12 KB |
| htaccess-root / htaccess-transparencia | 7201 B / 6900 B |
| crontab-lmd.gob.do_nuw51poyb7p.txt, handlers.txt, php-settings-lmd.txt | 212 B, 195 B, 902 B |
| wp-code.tgz | 126 165 066 B (121 MB), `tar tzf` OK |
| lmd_wp-portalinstitucional.sql.gz (78 tablas) | 12 010 831 B (11.5 MB), `gzip -t` OK, 131.7 MB sin comprimir, termina en "Dump completed" |
| lmd_portaltransparencia.sql.gz (118 tablas) | 543 089 B (0.52 MB), `gzip -t` OK, 4.3 MB sin comprimir, "Dump completed" |
| plesk-config-lmd.tar | 238 089 B, `tar tf` OK |
Observacion (no es desviacion de fondo): el ADR pide dumps > 1 MB; el de transparencia comprimido pesa 0.52 MB, pero tiene las 118 tablas (= BD) y su tamano es el mismo que el dump de Fase 0 (539 137 B). Dumps con modo 600. `$BK` final: 700 root:root.

## Paso 2 - linea base (`urls.txt` 26 URLs, `baseline.txt`)
- Correccion aplicada: `proxy_access_ssl_log` no existe; se uso `access_ssl_log` + `access_ssl_log.processed.1.gz` (el de hoy se rota a las 06:36 y es pequeno). Formato combined verificado, `$7` = URL, `$9` = estado; se filtro `$9==200` (7783 peticiones `/transparencia/index.php/` en ambos).
- 12 URLs Joomla mas visitadas (200): recursos-humanos (+ nomina, 2 categorias de nomina), compras-y-contrataciones (5.06 MB), base-legal, proyectos-y-programas, presupuesto categoria 2427, organigrama, oai (+ manual), marco-legal-de-transparencia: 200 en las 12, 39-61 KB (excepto compras 5 MB).
- Fijas: `/` 200/122301, `/wp-login.php` 200/12953, `/wp-json/` 200/275622, `/transparencia/` 200/61423, `/transparencia/index.php` 200/61450, `/noticias/` 200/94215, `/foro/` 200/98329.
- Anadidas: `/reportes/` 301, `/sigef-municipal/` 301 (redirigen a `/carta-compromiso-al-ciudadano/reportes/` 200/153762 y `/servicios/sigef-municipal/` 200/101511, ambas anadidas), `/subsecretarias/` 200/106477, `/community/` 200/99334, WPForms: `/servicios/juridicolegal/` 200/93877 (`/juridicolegal/` 301 a ella; pagina con form 7508).
- Paso 3: `transparencia/index.html` no existe (OK).

## Paso 4 - crear subdominio
`plesk bin subdomain --create php74-transparencia -domain lmd.gob.do -www-root php74-transparencia.lmd.gob.do -empty-document-root true -php true -php_handler_id plesk-php74-fpm-dedicated` -> SUCCESS. Tras 5 s: `nginx -t` OK, `apache2ctl -t` Syntax OK, `/` 200, `/transparencia/` 200 (origen), 3 `vhost*.conf` md5 `68b329da...` intactos, handler lmd.gob.do `plesk-php74-fpm-dedicated`. No hizo falta rollback.

## Paso 5 - verificacion
- Handler BD: `php74-transparencia.lmd.gob.do  plesk-php74-fpm-dedicated` (herencia correcta, R2 no se materializo).
- Servicio `plesk-php74-fpm_php74-transparencia.lmd.gob.do_19.service` active (running).
- Socket `/var/www/vhosts/system/php74-transparencia.lmd.gob.do/php-fpm.sock` `srw-rw---- root:psaserv`.
- `user = lmd.gob.do_nuw51poyb7p`, `group = psacln`, `listen = php-fpm.sock`.
- `open_basedir = none`; `upload_tmp_dir = /var/www/vhosts/lmd.gob.do/httpdocs/transparencia/tmp`.
- Docroot `/var/www/vhosts/lmd.gob.do/php74-transparencia.lmd.gob.do`: vacio, `lmd.gob.do_nuw51poyb7p:psaserv` 750.
- ionCube cargado en `/opt/plesk/php/7.4/bin/php -m`.

## Paso 6 - ajustes de §3.7 (aux)
El subdominio heredo del padre todos los valores de la tabla. Cambios aplicados:
1. `plesk bin site --update-php-settings $AUX -additional-settings $BK/aux-additional-settings.ini` (copia de las directivas heredadas con `opcache.max_accelerated_files=10000` y `upload_tmp_dir` hacia `transparencia/tmp`; las `opcache.*` y `upload_tmp_dir` van por `-additional-settings`, como se aprendio). `opcache.jit=1254` y `jit_buffer_size=32M` se conservan (replica del padre, sin efecto en 7.4).
2. `$SYSAUX/conf/php.ini` (nuevo, root:root 644): `[php-fpm-pool-settings]` / `security.limit_extensions = .php`; luego `plesk bin php_settings -u` ("Per-domain PHP settings of all domains were successfully updated"). Respaldo del estado previo: `$BK/etc-aux-before-step6`.
Verificado en `etc/php.ini` y `etc/php-fpm.conf`: memory_limit 128M; max_execution_time 30; max_input_time 60; post_max_size 22M; upload_max_filesize 22M; upload_tmp_dir transparencia/tmp; open_basedir none; display_errors Off; log_errors On; error_reporting 22519; expose_php Off; session.save_path /var/lib/php/sessions; disable_functions opcache_get_status; opcache.enable 1, memory_consumption 128, max_accelerated_files **10000**, interned_strings_buffer 64; pm ondemand, max_children 10, max_requests 0, process_idle_timeout 10s; **security.limit_extensions = .php**. Servicio recargado por systemd a las 09:12:55 (tras la regeneracion de `php-fpm.conf` a las 09:12:47). `php.ini` y `php-fpm.conf` no se editaron a mano.

## Estado despues
- `nginx -t` y `apache2ctl -t` OK; md5 de los 3 `vhost*.conf` de lmd.gob.do sin cambio; handler lmd.gob.do `plesk-php74-fpm-dedicated`; `show-php-settings lmd.gob.do` identico a `php-settings-lmd.txt` (diff vacio); servicios 7.4/8.2/8.4 del servidor todos active (running); `php74-transparencia` es el unico nuevo.
- Baseline repetida: 24 de 26 URLs identicas (codigo y bytes). `/subsecretarias/` 106477 -> 106436 y `/community/` 99334 -> 99293 (-41 B, ambas 200); tres peticiones consecutivas posteriores dan 99293 y el mismo md5, o sea contenido estable (cambio de contenido de WordPress, no de infraestructura; ninguna ruta pasa por el subdominio nuevo). Sin Fatal/Parse/Uncaught en las ultimas 2000 lineas de `error_log`.
- Ningun trafico usa aun el pool auxiliar (Fase 2 pendiente, compuerta G2).

## Veredicto: FASE 1 COMPLETADA (sin rollback, sin incidencias de produccion)
