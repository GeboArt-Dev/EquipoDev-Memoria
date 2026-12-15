---
tags: [portal-institucional-lmd, ejecucion]
---

Relacionado: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[Ejecucion - ADR 010 Fase 2]] · [[Portal Institucional]]

# Observacion post Fase 2 (verificacion de solo lectura, 2026-12-15)

Verificacion ejecutada por `ssh lmd-srvadm01` el 2026-12-15 09:08 a 09:15 AST, a unas 96 h de la Fase 2 (aplicada 2026-12-11 09:24 AST). No se modifico ningun archivo, servicio ni handler. Unico archivo escrito: `$BK/post-fase2-72h.txt` (salida de la bateria). Se hicieron peticiones GET de lectura (quedan en los access logs) y un POST a `/xmlrpc.php` (403).

## Veredicto: G3 LISTA
Motivos: configuracion intacta (md5 esperados), servicios activos, 0 Fatal/Parse/Uncaught en el pool auxiliar y 0 5xx en `/transparencia` en todo el periodo, bateria de linea base sin regresiones, seguridad S1 a S6 correcta, precondiciones de Fase 3 presentes. Observaciones a atender antes o durante la ventana (no bloqueantes): ver "Anomalias".

## 1. Configuracion y servicios
| Elemento | Resultado | Esperado |
|---|---|---|
| `vhost.conf` | 68b329da9893e34099c7d8ad5cb9c940 (1 B, vacio) | sin cambio OK |
| `vhost_nginx.conf` | 55a817bedc22940c26a4dc706be4c156 | OK |
| `vhost_ssl.conf` | 5c20ff5fde60082adbf61427e78c718f | OK |
| `$SYSAUX/etc/php.ini` | 3aacefee2083d83abb2247c4d1b45597 | OK |
| `$SYSAUX/etc/php-fpm.conf` | 827fc91e6db645db86ae6638937ccad7 | OK |
| Handler lmd.gob.do | plesk-php74-fpm-dedicated | OK |
| Handler php74-transparencia.lmd.gob.do | plesk-php74-fpm-dedicated | OK |
| plesk-php74-fpm_lmd.gob.do_1 / plesk-php74-fpm_php74-transparencia.lmd.gob.do_19 | active (running) ambos | OK |
| `nginx -t` / `apache2ctl -t` | syntax ok, test successful / Syntax OK (rc 0) | OK |

Otros handlers (sin cambios respecto al informe previo): phpstg=84-dedicated, phpstg74=74-dedicated, icam=84-fpm, srvadm01=84-fpm.

## 2. Monitorizacion Fase 4 (2026-12-11 09:24 a 2026-12-15 09:09 AST)
| Fuente | Fatal/Parse/Uncaught en el periodo |
|---|---|
| `$SYSAUX/logs/php-fpm_error.log` + `.1.gz` (cubre 11-Dec 09:24 a hoy) | **0** (50139 avisos, todos `PHP Warning` del Joomla, esperados) |
| `$SYS/logs/php-fpm_error.log` (dominio) | **3** (ver anomalia A1) |
| `$SYS/logs/error_log` (Apache) | 0 (684 lineas del periodo) |
| `$SYS/logs/proxy_error_log` (+ `.1.gz`) | 3 lineas = los mismos 3 eventos de A1 (en forma de `PHP Warning` + Fatal) |

Avisos de `opcache.jit` en el auxiliar: ultimos el 11-Dec 09:29:18 (previos al Ajuste 2); **0 posteriores** en 4 dias.

Trafico real sobre el pool auxiliar (avisos PHP del Joomla por dia): 11-Dec 2272, 12-Dec 5553, 13-Dec 9368, 14-Dec 22726, 15-Dec (parcial) 10238. Peticiones `/transparencia` en Apache: 10829 / 14443 / 10137 / 15903 / 4653 (11 a 15 Dec).

5xx del periodo (Apache `access_ssl_log`, 115295 lineas, 09-Dec a hoy; filtrado desde 11-Dec 09:24): 2xx 46135, 3xx 28161, 4xx 3712, **5xx 3**:
| Dia | Codigo | Ruta | Origen |
|---|---|---|---|
| 12-Dec | 500 | `/wp-settings.php` | IP 35.190.152.84 |
| 15-Dec | 500 x2 | `/wp-settings.php` | IP 136.119.162.15 |
Por ruta principal: el 100 % de los 5xx es `/wp-settings.php`; **0 5xx en `/transparencia` y en `/`**. Linea base 0: los 3 son los eventos de A1.
Peticiones atipicas: 1 x 421 (mi prueba de Fase 2, 11-Dec 09:24:04, sin SNI) y 2 x 499 (cliente cerro la conexion, 14-Dec 03:34 y 10:33).
`proxy_access_ssl_log` solo conserva desde 15-Dec 06:31 (se rota y no se guardan copias): 1560 lineas, 2xx 722, 3xx 838, 4xx 2, **5xx 0**; 993 peticiones a `/transparencia` (PHP: 312x200, 367x303, 3x302, 1x403, 1x499).

## 3. Bateria de linea base (`$BK/post-fase2-72h.txt`, 26 URLs, vs `baseline.txt`)
Codigos: 26/26 identicos (todos los 200/301/302 de la linea base). Bytes identicos en 21; difieren 5, todas 200 y todas de WordPress (contenido dinamico, no pasan por el pool auxiliar), segunda pasada igual que la primera:
| URL | Baseline | Ahora | Delta |
|---|---|---|---|
| `/` | 122301 | 122247 | -54 |
| `/noticias/` | 94215 | 94584 | +369 |
| `/foro/` | 98329 | 98540 | +211 |
| `/community/` | 99334 | 99504 | +170 |
| `/carta-compromiso-al-ciudadano/reportes/` | 153762 | 153932 | +170 |
Las 12 URLs `/transparencia/index.php/...`, `/transparencia/`, `/transparencia/index.php`: bytes identicos a la linea base.

Seguridad y comportamiento (origen, `--resolve` + `X-Forwarded-Proto: https`):
| Prueba | Resultado | Esperado |
|---|---|---|
| S1 `.../admin-default.css/x.php` | 403 | 403/404 OK |
| S2 `/transparencia/noexiste.php` | 404 | 404 OK |
| S3 `/transparencia/secret.ini` | 403 | 403 OK |
| S4 `/transparencia/libraries/src/Cache/Cache.php` | 403 | 403 OK |
| S5 `.../administrator/components/com_akeeba/CHANGELOG.php` (existe) | 403 | 403 OK |
| S6 `/transparencia?a=1` | 301 a `/transparencia/?a=1` | OK |
| `/transparencia` | 301 a `/transparencia/` | OK |
| `/transparencia/configuration.php` | 403 | 403 OK |
| `/wp-config.php` | 403 | OK |
| `/wp-content/debug.log` | 403 | OK |
| `POST /xmlrpc.php` | 403 | OK |
| css real `/transparencia/media/.../admin-default.css` | 200 333 | OK |
| `/transparencia/administrator/` | 200 7442 | OK |
| `/transparencia/index.php/base-legal` | 200 40541 | OK |
| phocadownload PNG | 200 15917 | OK |
| `/transparencia/` cabecera | `x-content-powered-by: K2 v2.28 (by JoomlaWorks)` | OK |

## 4. Precondiciones de Fase 3 (solo comprobadas)
| Precondicion | Estado |
|---|---|
| Handler `plesk-php84-fpm-dedicated` | Existe, enabled, PHP 8.4.28 (CLI 8.4.28 y 7.4.33 presentes); en uso por phpstg, icamvirtual.edu.do y observatoriomunicipal.gob.do |
| Auto-actualizaciones de plugins (WP-CLI 7.4, lectura) | enabled: userway-accessibility-widget, akismet, really-simple-ssl, google-site-kit, wpforo; el resto disabled. Guardar con `plugin auto-updates status --all > $BK/autoupdates-plugins.txt` al iniciar la Fase 3 (aun no existe ese archivo) |
| Cron actual (`crontab -l -u $U`) | `0,5,...,55 * * * * /opt/plesk/php/7.4/bin/php -f 'httpdocs/wp-cron.php'` (cada 5 min); cambiar a 8.4 en el paso 4 |
| Espacio | `/` 910 G, 627 G libres (28 %); inodos 2 %; RAM 184 GB en cache, 7.9 GB usados |
| Copias en `$BK` | Presentes y no vacias, pero con 4 dias: `lmd_wp-portalinstitucional.sql.gz` (12.0 MB, completo, "Dump completed 2026-12-11 09:09:56"), `lmd_portaltransparencia.sql.gz` (543 KB), `wp-code.tgz` (126 MB), `plesk-config-lmd.tar`, `htaccess-*`, `crontab-...txt`, `pre-fase2/`, `pre-ajustes-fase2/`. Total 146 MB |

## 5. Cosas preexistentes
- `/transparencia/htaccess.txt`: sigue **200 (3399 B)** (ejemplo de Joomla). Pendiente de autorizacion del dueño.
- `icam.lmd.gob.do`: ya **no da 500**. El nombre no resuelve desde el servidor (curl por DNS: error de resolucion); por origen con `--resolve` da **403** (5824 B), con `AH01276: Cannot serve directory .../icam.lmd.gob.do/httpdocs/: No matching DirectoryIndex` (docroot sin index; el `.htaccess` roto ya no produce el 500). Cambio respecto a Fase 1, ajeno a este ADR. Pendiente de decision del dueño.

## Anomalias
- **A1 [Menor, no regresion]** 3 `PHP Fatal error: require(): Failed opening required 'ABSPATHwp-includes/version.php' ... wp-settings.php on line 34` en el pool del dominio (12-Dec 09:27:53; 15-Dec 01:42:38 y 01:42:52). Corresponden 1 a 1 con `GET /wp-settings.php` con respuesta 500 de bots (35.190.152.84 y 136.119.162.15, UA Mozilla generico): invocacion directa de un archivo del nucleo sin `ABSPATH` definida. Es comportamiento intrinseco de WordPress, independiente de la Fase 2 (esa ruta no pasa por el pool auxiliar) y se mantendra en PHP 8.4. No aparecia en los logs rotados previos al 11-Dec. Mejora opcional: denegar `wp-settings.php` por nginx (403), como `wp-config.php`. Debe excluirse del criterio "0 Fatal" de la Fase 4 o anotarse como conocido.
- **A2 [Informativo]** `proxy_access_ssl_log` se rota a diario sin conservar copias, por lo que el desglose por dia de 5xx del proxy no es recuperable antes del 15-Dec 06:31; el access log de Apache cubre todo el periodo y para la monitorizacion de Fase 3/4 conviene hacer una captura del proxy al inicio y al final de la ventana.
- **A3 [Informativo]** Las copias de `$BK` son del 11-Dec 09:09; antes de Fase 3 conviene un dump fresco de `lmd_wp-portalinstitucional` (la Fase 3 no toca datos, pero el rollback de handler no necesita BD; el dump reciente reduce la ventana de perdida ante cualquier incidente).
- **A4 [Informativo]** Auto-actualizaciones habilitadas en 5 plugins: congelarlas (paso 1 de Fase 3) y restaurar al cerrar Fase 4.
- La tabla `psa.phpHandlers` no existe en esta version de Plesk; la lista de handlers se obtuvo con `plesk bin php_handler --list`.

## Cumplimiento de restricciones
Sin ediciones, sin reconfiguraciones, sin reinicios, sin cambios de handler, sin archivos de prueba en el servidor (solo `$BK/post-fase2-72h.txt`). No se imprimieron secretos.
