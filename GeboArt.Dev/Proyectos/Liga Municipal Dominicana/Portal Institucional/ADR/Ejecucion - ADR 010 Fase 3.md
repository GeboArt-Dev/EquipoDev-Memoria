---
tags: [portal-institucional-lmd, ejecucion]
---

Relacionado: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[Ejecucion - ADR 010 Observacion post Fase 2]] · [[Ejecucion - ADR 010 Fase 2]] · [[Portal Institucional]]

# Ejecucion ADR 010 - Fase 3 (WordPress a PHP 8.4) y bateria de Fase 4

**Autorizacion del dueno:** "Si, Fase 3 ahora" (2026-12-15). Ejecutado por `ssh lmd-srvadm01` (root) el 2026-12-15, 09:14 a 09:36 AST. Alcance: pasos previos a, b, c; pasos 1 a 6 de Fase 3; bateria de Fase 4. No se tocaron `vhost_*.conf`, `.htaccess`, `wp-config.php`, contenido ni el subdominio auxiliar. No se aplico el bloqueo de `/wp-settings.php` ni se borro `/transparencia/htaccess.txt`. No se crearon archivos de prueba en el docroot. No se imprimieron secretos (el dump uso la credencial admin de Plesk solo para `mysqldump`, en `MYSQL_PWD` con `unset`).

## Veredicto: FASE 3 APLICADA (sin rollback)
`lmd.gob.do` (WordPress 7.1.5) corre en PHP 8.4.28 con `plesk-php84-fpm-dedicated`; `/transparencia/` sigue en el pool 7.4 auxiliar. 0 Fatal/Parse/Uncaught nuevos en ambos pools, 0 5xx atribuibles a PHP 8.4 (1 solo 503 de un bot durante el corte de 12 s del handler). Bateria sin regresiones.

**Inicio de la observacion de 24-48 h: 2026-12-15 09:17 AST (cambio de handler).** Fin de 24 h: 2026-12-16 09:17 AST; fin de 48 h: 2026-12-17 09:17 AST. Las auto-actualizaciones siguen congeladas hasta cerrar la Fase 4.

## Cronologia (AST)
| Hora | Accion |
|---|---|
| 09:14:54 | Comprobacion previa: md5 esperados, handlers, servicios |
| 09:15:07 | Paso previo a/b/c: copias en `$BK/pre-fase3/` (dump, ajustes, ini, cron, log del proxy, linea base) |
| 09:16:07 | Paso 1: registro y congelacion de auto-actualizaciones |
| 09:16:39 | Paso 2: ajustes PHP del dominio (3.8) aplicados con el dominio aun en 7.4 |
| 09:16:54 a 09:17:06 | Paso 3: cambio de handler a `plesk-php84-fpm-dedicated` (SUCCESS, servicio 8.4 activo a los 5 s) |
| 09:20:01 | Primera ejecucion del cron ya con `/opt/plesk/php/8.4/bin/php` (paso 4, ver nota) |
| 09:17:49 a 09:17:58 | Paso 5: purga de endurance-page-cache y `elementor flush-css` con PHP 8.4 |
| 09:18:09 | Paso 6: bateria 1 (origen y Cloudflare), pools, WPForms, cron |
| 09:35:33 | Bateria 2 (~18 min) y segunda monitorizacion de logs |
| 09:35:54 | Captura final de `proxy_access_ssl_log` en `$BK/post-fase3/` |

## Pasos previos
| Paso | Resultado |
|---|---|
| a. Dump `lmd_wp-portalinstitucional` | `$BK/pre-fase3/lmd_wp-portalinstitucional.sql.gz`, 12 011 576 B, `gzip -t` OK, termina en "Dump completed on 2026-12-15 9:15:10" |
| a. Copias | `php-settings-lmd.txt`, `php.ini`, `php-fpm.conf` (de `$SYS/etc`), `crontab-lmd.gob.do_nuw51poyb7p.txt`, `handlers.txt`, `md5-antes.txt`, ini globales de PHP 7.4 y 8.4 |
| b. `proxy_access_ssl_log` | `$BK/pre-fase3/proxy_access_ssl_log.pre` (611 791 B) |
| c. Linea base inmediata | `$BK/pre-fase3/baseline.txt`, 26 URLs; identica en codigos y bytes a `post-fase2-72h.txt` |

## Paso 1 - auto-actualizaciones
Estado previo (guardado en `$BK/autoupdates-plugins.txt`, `$BK/pre-fase3/autoupdates-plugins.txt`, `autoupdates-themes.txt` y `autoupdates-options-antes.txt`):
| Elemento | Antes | Despues |
|---|---|---|
| Plugins | enabled: userway-accessibility-widget, akismet, really-simple-ssl, google-site-kit, wpforo (el resto disabled, 28 en total) | 0 enabled (`plugin auto-updates disable --all`) |
| Temas (twentytwentythree, whitehall-child, whitehall) | disabled los 3 | sin cambio |
| Nucleo: opciones `auto_update_core_major` / `auto_update_core_minor` / `auto_update_core_dev` | disabled / enabled / enabled | disabled / disabled / disabled |
| Opcion `auto_update_plugins` | 10 entradas (5 de plugins instalados y 5 de plugins ya no instalados: wp-super-cache, idle-user-logout, jetpack, wordpress-seo, loginizer) | quedan solo las 5 entradas de plugins no instalados |
| `AUTOMATIC_UPDATER_DISABLED` / `WP_AUTO_UPDATE_CORE` | no definidos en `wp-config.php` | sin cambio (no se edita) |

Restauracion al cerrar la Fase 4: `plugin auto-updates enable` para los 5 plugins listados; `option update auto_update_core_minor enabled` y `auto_update_core_dev enabled`.

**WP Toolkit:** la CLI (`plesk ext wp-toolkit`) no tiene comando para cambiar las auto-actualizaciones de una instancia (solo parametros en `--install`); `--config` es global del servidor y no se toco. La instancia 1 (lmd.gob.do) figura con `forceUpdates: minor`. Existe la tarea programada global de WP Toolkit `instances-auto-update.php`. Queda pendiente para el dueno: en el panel (WP Toolkit, instancia lmd.gob.do) desactivar las actualizaciones automaticas de nucleo y plugins hasta cerrar la Fase 4. Las opciones de WordPress ya estan congeladas.

## Paso 2 - ajustes PHP (3.8)
Comando: `plesk bin site --update-php-settings lmd.gob.do -settings fase3-settings.ini -additional-settings fase3-additional.ini` (archivos en `$BK/pre-fase3/`: `[PHP] memory_limit = 512M` y las directivas adicionales `opcache.*`).
| Directiva | Antes | Despues |
|---|---|---|
| memory_limit | 128M | 512M |
| opcache.max_accelerated_files | 1000 | 20000 |
| opcache.memory_consumption | 128 | 256 |
| opcache.interned_strings_buffer | 64 | 64 |
| opcache.jit / jit_buffer_size | 1254 / 32M | disable / 0 |
| upload_tmp_dir | `.../httpdocs/transparencia/tmp` (venia del ini global de PHP 7.4, no de los ajustes del dominio) | sin valor (por defecto): al cambiar a 8.4 el `php.ini` regenerado ya no lo contiene |
| open_basedir, post_max_size, upload_max_filesize, max_execution_time, error_reporting (22519), display_errors, expose_php, pm.* | | sin cambio |
Verificado en `$SYS/etc/php.ini` y `$SYS/etc/php-fpm.conf` (`php_admin_value[memory_limit] = 512M`, `opcache.*` presentes).

### md5 antes / despues
| Archivo | Antes | Despues |
|---|---|---|
| `vhost.conf` | 68b329da9893e34099c7d8ad5cb9c940 | igual |
| `vhost_nginx.conf` | 55a817bedc22940c26a4dc706be4c156 | igual |
| `vhost_ssl.conf` | 5c20ff5fde60082adbf61427e78c718f | igual |
| `$SYS/etc/php.ini` (dominio) | e6a2c5b0b57b4327236a1a625bf549e6 | 04a6eb7fa230369412bea46f9af80c4b (esperado: nuevos ajustes y 8.4) |
| `$SYS/etc/php-fpm.conf` (dominio) | 96ede032a0b1642a6bed7e41c9a2e43f | c769b041429d0e9020c313ac3ad2a4c9 (esperado) |
| `$SYSAUX/etc/php.ini` (auxiliar) | 3aacefee2083d83abb2247c4d1b45597 | igual (conserva 3.7: memory_limit 128M, open_basedir none, upload_tmp_dir transparencia/tmp) |
| `$SYSAUX/etc/php-fpm.conf` (auxiliar) | 827fc91e6db645db86ae6638937ccad7 | igual |

## Paso 3 - handler
| Comprobacion | Resultado |
|---|---|
| BD de Plesk | `lmd.gob.do plesk-php84-fpm-dedicated`; `php74-transparencia.lmd.gob.do plesk-php74-fpm-dedicated` (sin cambio) |
| Servicios | `plesk-php84-fpm_lmd.gob.do_1.service` active (running); `plesk-php74-fpm_php74-transparencia.lmd.gob.do_19.service` active (running); el 74 del dominio ya no existe |
| ExecStart | `/opt/plesk/php/8.4/sbin/php-fpm -c .../lmd.gob.do/etc/php.ini --fpm-config .../etc/php-fpm.conf` |
| Sockets | `$SYS/php-fpm.sock` `srw-rw---- root:psaserv` (09:16); `$SYSAUX/php-fpm.sock` sin cambio (Dec 13) |
No hizo falta ciclar por 8.2. Corte efectivo: hubo 1 respuesta 503 (bot, `POST /AutoDiscover/autodiscover.svc`, 09:16:57, "No such file or directory" del socket) durante el relevo del pool.

## Paso 4 - cron
Plesk actualizo la tarea programada sola al cambiar el handler: la tarea 106 (`php`, `httpdocs/wp-cron.php`, cada 5 min) tiene `phpHandlerId = plesk-php84-fpm` y `crontab -l -u lmd.gob.do_nuw51poyb7p` muestra `/opt/plesk/php/8.4/bin/php -f 'httpdocs/wp-cron.php'`. No se edito a mano. Confirmado en syslog: ejecuciones 09:20, 09:25, 09:30 y 09:35 con PHP 8.4.

## Paso 5 - cachés
| Cache | Resultado |
|---|---|
| endurance-page-cache | 487 entradas (80 MB) borradas del directorio (cache solamente); regenerada desde la portada (`x-endurance-cache-level: 2`) |
| Elementor | `wp elementor flush-css` con PHP 8.4: "Success: Flushed the Elementor CSS Cache" |
| Cloudflare "Purge Everything" | **PENDIENTE para el dueno** (no se busco credencial de API). Mientras tanto Cloudflare puede servir HTML cacheado antiguo |

## Paso 6 - bateria de Fase 4
Archivos: `$BK/post-fase3/bateria-1.txt` (09:18), `bateria-2.txt` (09:35), `baseline-post.txt`; script `bateria.sh` (solo lectura). Cloudflare con `-A 'Mozilla/5.0'`. Las URLs largas de Cloudflare Access (login) se recortan en los archivos guardados.

### Origen y Cloudflare (resultados bateria 1; la bateria 2 da los mismos codigos)
| Ruta | Origen | Cloudflare | Esperado |
|---|---|---|---|
| `/` | 200 122301, `x-endurance-cache-level: 2` | 200 | OK |
| `/wp-login.php` | 200 12953 | 302 a Cloudflare Access (control previo del dominio) | OK |
| `/wp-admin/` | 302 a wp-login.php | 302 a wp-login.php | OK |
| `/wp-json/` | 200 275622 | 200 275622 | OK |
| `/noticias/`, `/foro/`, `/community/`, `/subsecretarias/`, `/servicios/juridicolegal/` | 200 | 200 | OK |
| `/wp-config.php`, `/wp-content/debug.log`, `POST /xmlrpc.php` | 403, 403, 403 | 403, 403, 403 | OK |
| `/transparencia` y `?a=1` | 301 a `/transparencia/` y `/transparencia/?a=1` | igual | OK |
| `/transparencia/`, `/index.php`, `index.php/base-legal` | 200 61423, 61450, 40541 (K2 v2.28) | 200 | OK |
| `/transparencia/administrator/` | 200 7442 | 302 a Cloudflare Access | OK |
| `configuration.php`, `Cache/Cache.php`, `CHANGELOG.php`, `secret.ini` | 403 los 4 | 403 / 403 / 302 CF Access / 403 | OK |
| `/transparencia/noexiste.php` | 404 | 404 | OK |
| css real y `css/x.php` | 200 333 / 403 | 200 / 403 | OK |
| `/Transparencia/` | 404 de WordPress | 404 | OK (igual que antes) |
| Apache directo `:7081` `/transparencia/index.php/base-legal` | 200 | | OK |

### Linea base (origen, 26 URLs)
Codigos 26 de 26 identicos. Las 12 URLs de Joomla, `/transparencia/`, `/transparencia/index.php`, `/wp-login.php`, `/wp-json/`, redirecciones 301: bytes identicos. Cambian solo +/-41 a 170 bytes en paginas dinamicas de WordPress (`/noticias/`, `/foro/`, `/community/`, `/subsecretarias/`, `/servicios/...`), el mismo fenomeno ya visto en Fases 1 y 2.

### Pools (`pgrep`)
Tras pedir `/`: `php-fpm: pool lmd.gob.do` (3 hijos); tras pedir `/transparencia/`: `php-fpm: pool php74-transparencia.lmd.gob.do` (1 hijo). Maestros: dominio (`.../lmd.gob.do/etc/php-fpm.conf`, 8.4) y auxiliar separados.

### WPForms (solo lectura)
`/servicios/juridicolegal/` 200 y contiene `wpforms-form-7508` con boton `wpforms-submit`. No se envio ningun formulario.

### `wp cron event list` (PHP 8.4)
65 eventos; 60 figuraban vencidos ("now") **tanto con PHP 7.4 como con 8.4** (el mas antiguo, `action_scheduler_run_queue`, vencido desde 2026-12-11 03:30 UTC): atraso preexistente, `DISABLE_WP_CRON = true` en `wp-config.php`. Con el cron en 8.4 se fue procesando: 09:26 AST 4 vencidos; 09:36 AST 2 vencidos (`spio-single-cron`, `action_scheduler_run_queue`, se reprograman solos). Sin errores en el log. Lista en `$BK/post-fase3/cron-event-list.txt`.

## Monitorizacion de logs
| Fuente | Inmediata (09:20) | ~18 min (09:36) |
|---|---|---|
| `$SYS/logs/php-fpm_error.log` (pool 8.4) | 1 linea nueva (Warning), 0 Fatal | 1 linea nueva, 0 Fatal/Parse/Uncaught |
| `$SYS/logs/error_log` (Apache) | 11 nuevas, 0 Fatal | 17 nuevas, 0 Fatal (warnings del Joomla `themeParams`, `count()` ya conocidos, del pool 7.4) |
| `$SYS/logs/proxy_error_log` | 27 nuevas, 0 Fatal | 55 nuevas, 0 Fatal (mismos warnings del Joomla) |
| `$SYSAUX/logs/php-fpm_error.log` | 0 Fatal | 208 nuevas, todas Warning conocidas, 0 Fatal |
| 5xx (proxy y Apache) desde 09:15 | 1 (503 durante el relevo, ver Paso 3) | 1 (el mismo); `proxy_access_ssl_log` desde 06:31: 1801 peticiones, 0 5xx |
Los 3 Fatal conocidos de bots en `/wp-settings.php` no se repitieron en la ventana (se anotan como conocidos, no como regresion).

## Anomalias y observaciones
- **O1 [Informativo]** 503 unico a las 09:16:57 (bot, `/AutoDiscover/autodiscover.svc`) durante el relevo del handler: riesgo R11 materializado, 12 s.
- **O2 [Menor]** `PHP Warning: The magic method Merlin_Logger::__wakeup() must have public visibility` (tema `whitehall`, `demo-import/includes/class-merlin-logger.php` linea 194) se registra en 8.4 una vez por cada compilacion de opcache del archivo (no en cada pagina sin cache; opcache lo conserva compilado) y en cada llamada de WP-CLI (proceso nuevo, sin opcache compartido). Es el aviso unico del lint de la Fase 0 (codigo de importacion de demo). Ruido acotado en `php-fpm_error.log` (rotacion de Plesk 10 MB x 10); vigilar su tamano durante la observacion. Corregido en el cierre de hallazgos (2026-12-15).
- **O3 [Informativo]** Elementor registra en su log interno avisos de deprecacion de PHP 8.4 (parametro nullable implicito en `elementor/vendor_prefixed/php-di`); no son Fatal ni salen en la pagina.
- **O4 [Preexistente]** Atraso de eventos de WP-Cron (ver arriba): ya existia con PHP 7.4; con 8.4 se procesa. Revisar durante la observacion que no se disparen correos o tareas masivas no deseadas (wpforo_ai, gosmtp, etc.).
- **O5 [Pendiente dueno]** Purga "Purge Everything" de Cloudflare (cerrada por el dueno, ver cierre); auto-actualizaciones de WP Toolkit desactivadas por el dueno el 2026-12-15 (cerrado, ver cierre).
- **O6 [Informativo]** La cabecera `/wp-login.php` por Cloudflare responde 302 a Cloudflare Access (preexistente); la verificacion de login desde fuera requiere autenticarse ahi.

## Rollback disponible (fila 3 del ADR, NO ejecutado)
```
plesk bin site --update lmd.gob.do -php_handler_id plesk-php74-fpm-dedicated
# comprobar: systemctl list-units --all 'plesk-php*-fpm_lmd.gob.do_*'; ls -l $SYS/php-fpm.sock;
#            systemctl cat 'plesk-php74-fpm_lmd.gob.do_*' | grep ExecStart  -> /opt/plesk/php/7.4/sbin/php-fpm
# si fallan: ciclar plesk-php82-fpm-dedicated -> plesk-php74-fpm-dedicated
# restaurar ajustes (archivos ya preparados, NO aplicados; 600 root):
#   plesk bin site --update-php-settings lmd.gob.do -settings $BK/pre-fase3/rollback-settings.ini -additional-settings $BK/pre-fase3/rollback-additional.ini
#   comprobar con --show-php-settings contra $BK/pre-fase3/php-settings-lmd.txt; upload_tmp_dir vuelve solo desde el ini global de 7.4.
#   Referencia: $BK/pre-fase3/php.ini y php-fpm.conf, $BK/etc-lmd.
# el cron vuelve solo a 7.4 con el handler (tarea 106); verificar con crontab -l -u lmd.gob.do_nuw51poyb7p
# purgar caches (endurance-page-cache y elementor flush-css) y repetir bateria.sh
# tras DOS ejecuciones del cron (10 min): wp cron event list con PHP 7.4 (sudo -u lmd.gob.do_nuw51poyb7p /opt/plesk/php/7.4/bin/php /usr/local/bin/wp
#   --path=/var/www/vhosts/lmd.gob.do/httpdocs --skip-plugins --skip-themes cron event list): ningun evento vencido hace mas de 10 min
```
NUNCA deshacer la Fase 2 con el dominio en 8.4. Si hubiera plugins actualizados en la ventana, restaurar `$BK/wp-code.tgz` (no aplica: las actualizaciones estaban congeladas).

## Proximos pasos
1. Observacion 24-48 h (hasta 2026-12-16 09:17 / 2026-12-17 09:17 AST): repetir los comandos de monitorizacion de Fase 4 y `bateria.sh`; vigilar tamanos de logs (O2) y 5xx.
2. Dueno: Purge Everything en Cloudflare (hecho) y auto-actualizaciones en WP Toolkit (hecho, 2026-12-15).
3. Al cerrar la Fase 4: reactivar auto-actualizaciones segun este registro; actualizar SEC-11 en la auditoria (seccion 8 del ADR).

## Revisión (code-reviewer)
Revisión independiente de solo lectura, 2026-12-15 09:37-09:45 AST, por `ssh lmd-srvadm01`. Sin cambios en el servidor.

**Veredicto: APROBADO, 0 bloqueantes.** El Mayor y los Menores se cierran durante la observación de 24-48 h.

Comprobado: handler `plesk-php84-fpm-dedicated` (maestro e hijos con binario 8.4) y auxiliar en 7.4 con socket intacto; §3.8 cumplido en `etc/` y valores efectivos (512M, opcache 20000/256/64, `opcache.jit = disable`, buffer 0, `upload_tmp_dir` vacío); md5 del auxiliar y de `vhost_*.conf` sin cambio; crontab y tarea 106 en 8.4, ejecutándose cada 5 min; auto-actualizaciones de WordPress congeladas con estado previo en `$BK/pre-fase3/autoupdates-*.txt`; dump pre-Fase 3 íntegro (78 tablas, "Dump completed"); rollback fila 3 viable (`wp-code.tgz` vigente, 0 `.php` modificados desde el 11-dic); batería por origen y Cloudflare correcta; 0 Fatal/Parse/Uncaught nuevos; único 5xx el 503 de las 09:16:57 (relevo del handler). Aviso `Merlin_Logger::__wakeup()`: 1 línea (se emite al compilar, opcache lo cachea); log con logrotate de Plesk (10 MB × 10), sin riesgo de llenado. Atraso de wp-cron: sin envíos masivos (1 intento de correo fallido, colas vacías; la mayoría de hooks vencidos son de plugins no instalados).

### Hallazgos
- **[Mayor] WP Toolkit sin congelar** (Fase 3 paso 1): instancia 1 con `forceUpdates: minor`. Hoy sin versión menor pendiente. Solución: el dueño desactiva las actualizaciones automáticas de lmd.gob.do en el panel antes del cierre de 24 h; comprobar con `plesk ext wp-toolkit --info -instance-id 1 -format json`.
- **[Menor] Causa del atraso de wp-cron sin determinar** (eventos vencidos desde 2026-12-11 03:30 UTC pese a ejecutarse el cron en 7.4). Documentar antes de cerrar Fase 4 y añadir al rollback `wp cron event list` tras dos ejecuciones.
- **[Menor] Faltan archivos de ajustes de rollback**: dejar `$BK/pre-fase3/rollback-settings.ini` y `rollback-additional.ini` construidos desde `php-settings-lmd.txt`.
- **[Menor] Comando "Apache directo" de Fase 4 del ADR** da 421 por SNI: usar `--resolve lmd.gob.do:7081:127.0.0.1 https://lmd.gob.do:7081/...`.
- **[Menor] El aviso de whitehall** no aparece "en cada página sin caché" sino una vez por compilación de opcache.
- **[Menor] Purge Everything de Cloudflare** pendiente del dueño.

### Informativo (fuera de alcance)
- **Correo saliente roto antes del cambio:** GoSMTP Pro (Outlook) responde `401 InvalidAuthenticationToken` al menos desde el 5-dic; los avisos de WPForms no se entregan. Requiere fix aparte.
- **Staging sin retirar:** `phpstg` y `phpstg74` (BD de producción clonada) siguen activos; limpieza de §7 pendiente.

## Cierre de hallazgos (2026-12-15)
Autorizacion del dueno: "Si, cierralos". Ejecucion de solo lectura mas archivos de rollback en `$BK/pre-fase3/` (`$BK` = `/root/backups-adr010-php84`), 10:25 a 10:50 AST, por `ssh lmd-srvadm01`. No se cambio handler, ajustes PHP efectivos, `vhost_*.conf`, `.htaccess`, `wp-config.php`, contenido ni el auxiliar; no se reiniciaron servicios ni se ejecuto wp-cron.

| Hallazgo | Accion y evidencia | Estado |
|---|---|---|
| [Mayor] WP Toolkit sin congelar | Estado previo guardado en `$BK/pre-fase3/wptk-instance1-antes.json` (600 root, 13 562 B). La CLI de WP Toolkit de Plesk 18.0.82.6 no tiene comando para cambiar las actualizaciones automaticas de una instancia (`--help` lista backup, clone, config, install, smart-update, etc.; `--config` es global; `--smart-update` es otra funcion). Sin atajos (no se toco la BD de Plesk). `--info` tras el intento: `forceUpdates: minor`, plugins y temas con `autoUpdates: False` (consecuencia del paso 1), `update_version_minor` vacio (no hay version menor pendiente; solo existe 7.2, mayor, que `minor` no instala). Tarea global `instances-auto-update.php` (04:38 diaria) sin tocar. La suscripcion tiene WP Toolkit habilitado (`urn:ext:wp_toolkit:plan-item-sdk:WP = true`) y el usuario del dueno (cliente id 2) ya abrio WP Toolkit antes. Ruta del panel: ver abajo | **Cerrado (2026-12-15)**: lo hizo el dueno en el panel; ver verificacion abajo |
| [Menor] Causa del atraso de wp-cron | Ver "Analisis wp-cron" abajo. Hipotesis principal con evidencia: agotamiento de memoria silencioso del PHP CLI (128M global) | Cerrado (causa probable documentada; confirmacion pendiente de decision del dueno sobre el cron) |
| [Menor] Archivos de rollback de ajustes | `$BK/pre-fase3/rollback-settings.ini` (`[PHP] memory_limit = 128M`) y `rollback-additional.ini` (8 directivas `opcache.*` previas: huge_code_pages 1, interned_strings_buffer 64, jit 1254, jit_buffer_size 32M, max_accelerated_files 1000, max_wasted_percentage 15, memory_consumption 128, revalidate_path 0), ambos `-rw------- root root`, validados con `parse_ini_file` y mismas claves que `fase3-additional.ini`. NO aplicados. Comando en la fila 3 del rollback del ADR y de esta nota | Cerrado |
| [Menor] Comando "Apache directo" de Fase 4 | ADR corregido (Fase 2 paso 4 y tabla de Fase 4) a `--resolve lmd.gob.do:7081:127.0.0.1 -H 'X-Forwarded-Proto: https' https://lmd.gob.do:7081/...`. Comprobado: con `-H Host` sobre `127.0.0.1` da 421; con `--resolve` y `/transparencia/index.php/base-legal` da 200. Nota: `/transparencia/algo-sef` (ruta de la PoC) en produccion responde 302 de Joomla, por eso el ejemplo usa `index.php/base-legal` | Cerrado |
| [Menor] Aviso whitehall (O2) | Observacion O2 corregida arriba: una vez por compilacion de opcache (y en cada llamada WP-CLI), no por pagina | Cerrado |
| [Menor] Fila 3 del rollback | Fila 3 del ADR y bloque de esta nota actualizados: comando de ajustes con los `.ini`, y `wp cron event list` (7.4) tras dos ejecuciones del cron | Cerrado |
| [Menor] Purge Everything de Cloudflare | Purga realizada por el dueno | Cerrado por el dueno |

### WP Toolkit: ruta del panel (ejecutada por el dueno)
La CLI no permite el ajuste; hay que hacerlo en el panel de Plesk Obsidian 18.0.82 (la extension WP Toolkit esta habilitada y la suscripcion de lmd.gob.do tiene el permiso de WP Toolkit; los nombres exactos de menus y botones son los habituales de esta version y no se vieron en pantalla, se comprobo solo por CLI y BD):
1. Entrar al panel de Plesk con el usuario cliente (genesis.bueno@lmd.gob.do). Menu lateral izquierdo: **WordPress**. Si no aparece en el menu: **Sitios web y dominios** > tarjeta de **lmd.gob.do** > pestana/boton **WordPress** (la tarjeta del dominio muestra "Liga Municipal Dominicana" con version 7.1.5).
2. **Ubicacion confirmada por el dueno:** la opcion esta en la pantalla de la instancia "Liga Municipal Dominicana", enlace **"Autoupdate settings"** al pie de la pantalla. Texto previo (no verificado en pantalla): abrir la instancia "Liga Municipal Dominicana". En la parte superior de la ficha, abrir **Actualizaciones** (o el enlace "Ajustes de actualizacion"/"Update settings" de la tarjeta). Poner **Actualizaciones automaticas de WordPress (nucleo): No actualizar** (hoy "Solo actualizaciones menores") y dejar plugins y temas desactivados (ya lo estan).
3. Verificacion posterior (del equipo): `plesk ext wp-toolkit --info -instance-id 1 -format json` debe mostrar `forceUpdates` distinto de `minor` (`none`/vacio). El estado previo para restaurar al cerrar la Fase 4 esta en `$BK/pre-fase3/wptk-instance1-antes.json` (`forceUpdates: minor`).
4. Si el menu "WordPress" no aparece ni en la tarjeta del dominio: el usuario no ve WP Toolkit por el plan de servicio de la suscripcion (en este servidor el permiso esta activo, asi que seria un problema de la vista o del usuario). Entrar entonces con el administrador de Plesk (cuenta `admin`), menu **WordPress**, o pedirselo al equipo para revisar permisos. Alternativa sin panel (a decision del dueno): esperar; el riesgo es bajo porque hoy no hay version menor pendiente y la tarea global corre a las 04:38.

### Verificacion WP Toolkit tras el cambio del dueno (2026-12-15, solo lectura)
Salida guardada en `$BK/post-fase3/wptk-instance1-despues.json` (600 root) con `plesk ext wp-toolkit --info -instance-id 1 -format json`; comparada con `$BK/pre-fase3/wptk-instance1-antes.json`.
| Elemento | Antes | Despues |
|---|---|---|
| `forceUpdates` (nucleo) | `minor` | `false` (desactivado; unica diferencia entre ambos JSON) |
| Plugins (31) `autoUpdates` | 0 activados | 0 activados |
| Temas (3) `autoUpdates` | 0 activados | 0 activados |
| Version del nucleo | 7.1.5 | 7.1.5 (`wp-includes/version.php` = 7.1.5; `update_version` 7.2 mayor, `update_version_minor` vacio) |
| Versiones de plugins y temas | | identicas; 11 plugins con actualizacion disponible sin aplicar; ningun `.php` de plugins ni temas modificado hoy |
Resultado: hallazgo [Mayor] **Cerrado el 2026-12-15**. Para restaurar al cerrar la Fase 4: `forceUpdates: minor` (estado previo, JSON "antes").

### Analisis wp-cron (solo lectura)
Hechos comprobados:
- `DISABLE_WP_CRON = true` en `wp-config.php`; cron del sistema cada 5 min con `/opt/plesk/php/7.4/bin/php -f 'httpdocs/wp-cron.php'`, `MAILTO=""` y sin redireccion de salida: cualquier error de la ejecucion CLI se descarta. Syslog confirma que el cron se lanzo cada 5 min desde noviembre (8 752 ejecuciones de la tarea con 7.4 en los logs disponibles).
- No hay bloqueo: no existe `doing_cron` (option ni transient) ni en la BD actual ni en el dump pre-Fase 3. No hubo cambio de ruta ni `--skip`; `wp-cron.php` (5 617 B, 19-mar-2025) y los `.php` de `wp-content` no cambiaron desde el 8-dic (0 archivos). No hay cambios de codigo en la fecha del corte.
- Historial de Action Scheduler (`wpeu_actionscheduler_logs`): ejecuciones "via WP Cron" solo en 25-27 nov, 29 nov, 5 dic, 7 dic, **11 dic 03:29:52 UTC (ultima con 7.4)** y 15 dic 13:20 UTC (primera con 8.4). Acciones programadas para el 6 y 8 dic se ejecutaron 1 a 3 dias tarde: el cron ya procesaba de forma esporadica antes del 11 dic, no empezo ese dia; con 7.4 solo corria un tramo corto, de madrugada, y se detenia.
- Memoria: el CLI usa el `php.ini` global de Plesk (`/opt/plesk/php/<v>/etc/php.ini`: `memory_limit = 128M`, `display_errors = Off`, `log_errors = On`, sin `error_log`), no los ajustes del dominio (512M en 8.4 son solo del pool FPM). Medicion de solo lectura (`require wp-load.php` en CLI, sin ejecutar eventos): pico tras cargar WordPress y los plugins = **106,0 MB con 7.4 y 103,7 MB con 8.4**, es decir 22 MB (7.4) o 24 MB (8.4) de margen sobre 128M para procesar los eventos. El pool FPM ya habia agotado 128M el 10-dic 17:00 UTC (`Allowed memory size of 134217728 bytes exhausted`, `class-wpdb.php`), el mismo patron.
- Estado actual con 8.4 (`wp cron event list`, solo lectura, 10:32 AST): 0 eventos vencidos acumulados (el mas antiguo vence hoy 14:30 UTC = ejecucion del propio cron de hace minutos); Action Scheduler completa tareas desde 13:20 UTC.

Causa (hipotesis mas probable, `[Probable]`, no confirmada por ausencia de log): al ejecutarse en CLI con el limite global de 128M y solo ~22 MB de margen tras cargar WordPress, los eventos acumulados (Action Scheduler, wpForo, GoSMTP, Jetpack, etc.) agotaban la memoria con un Fatal que PHP escribia en stderr y cron descartaba (`MAILTO` vacio y sin redireccion). Solo prosperaban las pasadas con pocos eventos. Con 8.4 el consumo base baja ~2 MB y el atraso se fue drenando en pasadas sucesivas. Descartados: bloqueo `doing_cron`, cambio de ruta/`--skip`, cambios de codigo, cron que no se lanza. Para confirmarlo sin riesgo, en una ventana autorizada: añadir al comando del cron `-d memory_limit=512M` y redirigir la salida a un log (p. ej. `>> /var/www/vhosts/system/lmd.gob.do/logs/wp-cron-cli.log 2>&1`) desde la tarea 106 de Plesk. No se aplico (esta fuera del alcance de este cierre; propuesta para decidir con el dueno al cerrar la Fase 4). Comprobacion de rollback anadida: tras dos ejecuciones del cron con 7.4, `wp cron event list` no debe mostrar eventos vencidos con mas de 10 min.
