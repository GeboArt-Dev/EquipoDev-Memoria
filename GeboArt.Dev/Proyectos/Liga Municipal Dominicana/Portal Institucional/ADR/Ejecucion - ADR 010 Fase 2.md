---
tags: [portal-institucional-lmd, ejecucion]
---

Relacionado: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[Ejecucion - ADR 010 Fase 1]] · [[Portal Institucional]]

**Estado (2026-12-11):** Fase 2 aplicada en producción a las 09:24 AST con aprobación del dueño ("inicia fase 2"). Code review: APROBADO, sin rollback. `/transparencia` (PHP) lo atiende el pool auxiliar `php74-transparencia.lmd.gob.do`; 0 5xx y 0 Fatal tras el cambio. Observación de 24 h hasta 2026-12-12 09:24 AST; la Fase 3 no empieza antes.

## Hallazgos de la revisión
- [Mayor] No abrir G3 antes de cumplir las 24 h; repetir entonces la monitorización de Fase 4 (Fatal/Parse/Uncaught en ambos php-fpm_error.log y 5xx en ambos access logs).
- [Menor, preexistente] `/transparencia/configuration.php` se ejecuta (200, 0 bytes). Propuesta: `location ~* ^/transparencia/configuration\.php$ { deny all; }` dentro de `^~ /transparencia/` antes de la `location ~ \.php`, y actualizar §3.5. Pendiente de aprobación del dueño. **Aplicado 2026-12-11.**
- [Menor] §3.9: `/Transparencia/index.php` da 301 a `/Transparencia/` y luego 404 de WordPress (no 404 directo). Corregir texto y la fila de Fase 4.
- [Menor] `/transparencia/htaccess.txt` da 200 (ejemplo de Joomla, preexistente) y el pool auxiliar registra `Unable to set php_value opcache.jit` (ruido). Propuesta: quitar `opcache.jit*` de las directivas adicionales del auxiliar; borrar `htaccess.txt` solo con autorización.
- Corrección al paso 4 de Fase 2: la prueba directa a Apache necesita `--resolve lmd.gob.do:7081:127.0.0.1` (sin SNI da 421).

## Informe de ejecución (copia)


Autorizacion del dueño: "inicia fase 2" (2026-12-11). Ejecutado por `ssh lmd-srvadm01` segun ADR 010 §3.5, §3.6 y Fase 2. Solo se tocaron `vhost_nginx.conf` y `vhost_ssl.conf` de lmd.gob.do (escritos con `cat >`, sin chown/chmod). `vhost.conf` queda vacio.

## Cronologia (AST)
- 09:23:38 copia de los tres `vhost*.conf` vacios a `$BK/pre-fase2/` y escritura de los dos archivos.
- 09:23:54 `plesk sbin httpdmng --reconfigure-domain lmd.gob.do`; 09:24:03 aplicado.
- **Inicio de las 24 h de observacion: 2026-12-11 09:24 AST (fin 2026-12-12 09:24 AST).**

## Precondiciones
- Socket `/var/www/vhosts/system/php74-transparencia.lmd.gob.do/php-fpm.sock` existe (`srw-rw---- root:psaserv`); servicio `plesk-php74-fpm_php74-transparencia.lmd.gob.do_19.service` active (running).
- `access_log` del 443 en `nginx.conf` = `/var/www/vhosts/system/lmd.gob.do/logs/proxy_access_ssl_log` (existe, 255 KB). 5xx previos en logs proxy+apache: 0.

## md5
| Archivo | Antes | Despues |
|---|---|---|
| vhost.conf | 68b329da9893e34099c7d8ad5cb9c940 | 68b329da9893e34099c7d8ad5cb9c940 (sin cambio) |
| vhost_nginx.conf | 68b329da9893e34099c7d8ad5cb9c940 | 0555f57fe2652622e8bcb9dda78f845b (1392 B, root:nginx 600) |
| vhost_ssl.conf | 68b329da9893e34099c7d8ad5cb9c940 | 5c20ff5fde60082adbf61427e78c718f (457 B, root:www-data 600) |

Contraste con los vhost de `phpstg` (PoC): `vhost_ssl.conf` identico salvo socket y ruta; `vhost_nginx.conf` identico salvo el socket y la linea `access_log` de la `location` `.php` (anadida por §3.5 tras la revision).

## Validacion
Antes y despues de `--reconfigure-domain`: `nginx: the configuration file /etc/nginx/nginx.conf syntax is ok` / `test is successful`; `apache2ctl -t` -> `Syntax OK` (rc 0 en ambos).

## Pruebas (origen, `--resolve` + X-Forwarded-Proto)
| Prueba | Resultado | Esperado |
|---|---|---|
| `/` | 200 122301 | 200 OK |
| `/transparencia/` | 200 61423, `x-content-powered-by: K2 v2.28` | 200 OK |
| `/transparencia/index.php` | 200 61450 | 200 OK |
| `/transparencia?a=1` | 301 -> `/transparencia/?a=1` | 301 OK |
| `/transparencia` | 301 -> `/transparencia/` | 301 OK |
| `/transparencia/index.php/base-legal` (PATH_INFO real) | 200 40541 (igual a baseline) | 200 OK |
| `/transparencia/index.php/x` (inexistente) | 302 a ruta K2 (comportamiento Joomla/K2) | n/a |
| S1 `/transparencia/media/plg_system_ossystem/css/admin-default.css/x.php` | 403 | 403/404 OK |
| S2 `/transparencia/noexiste.php` | 404 | 404 OK |
| S3 `/transparencia/secret.ini` | 403 | 403 OK |
| S4 `/transparencia/libraries/src/Cache/Cache.php` (existe) | 403 | 403 OK |
| S5 `.../com_akeeba/CHANGELOG.php` (existe) | 403 | 403 OK |
| S6 `/transparencia?a=1` | 301 | 301 OK |
| css real `/transparencia/media/.../admin-default.css` | 200 333 | 200 OK |
| `/wp-config.php`, `/wp-content/debug.log`, `POST /xmlrpc.php` | 403, 403, 403 | 403 OK |
| `/transparencia/administrator/` | 200 7442 | 200 OK |
| phocadownload `/transparencia/phocadownload/DeclaracionesJuradas/2021-2025/Logo%20190x190%20v2.png` | 200 15917 | 200 OK |
| Apache directo `:7081` `/transparencia/index.php/base-legal` (SNI lmd.gob.do) | 200 | 200 OK |
| Apache directo `/transparencia/algo-sef` | 302 (URL inexistente; con `-H Host` sin SNI da 421, artefacto de la prueba) | n/a |

No se crearon archivos de prueba en produccion.

## Evidencia del pool auxiliar
- Tras pedir `/transparencia/`: `pgrep -fa "php-fpm: pool php74-transparencia.lmd.gob.do"` -> `179083 php-fpm: pool php74-transparencia.lmd.gob.do`.
- `$SYSAUX/logs/php-fpm_error.log` registra desde 09:24:04 los warnings conocidos de portalxtransparencia (`Use of undefined constant fromname/themeParams/colorUno...`, child 179083, pool `php74-transparencia.lmd.gob.do`). `proxy_error_log` muestra los mismos warnings y `proxy_access_ssl_log` registra las peticiones PHP (access_log anidado funciona).
- Pool del dominio (`php-fpm: pool lmd.gob.do`) activo atendiendo `/`.

## Comparacion con `$BK/baseline.txt` (salida en `$BK/post-fase2.txt`)
- Las 12 URLs Joomla `index.php/...`, `/`, `/wp-login.php`, `/wp-json/`, `/transparencia/`, `/transparencia/index.php`, `/noticias/`, `/reportes/` (301), `/sigef-municipal/` (301), `/carta-compromiso.../`: codigos y bytes identicos (ver diferencias abajo).
- Diferencias: `/subsecretarias/`, `/community/`, `/servicios/juridicolegal/`, `/servicios/sigef-municipal/` -41 B y `/foro/` +41 B en la primera pasada; tres peticiones consecutivas posteriores de `/foro/` dan 98329 (= baseline). Mismo -41 B ya observado en Fase 1 (contenido dinamico de WordPress, rutas que no pasan por el pool auxiliar). Todas 200.
- 5xx nuevos: 0 (antes 0, despues 0). Fatal/Parse/Uncaught en `php-fpm_error.log` del dominio y del auxiliar: 0.

## Rollback
No ejecutado. Si hiciera falta: `cat $BK/pre-fase2/vhost_nginx.conf > $SYS/conf/vhost_nginx.conf; cat $BK/pre-fase2/vhost_ssl.conf > $SYS/conf/vhost_ssl.conf; plesk sbin httpdmng --reconfigure-domain lmd.gob.do; sleep 3; nginx -t; apache2ctl -t`.

## Veredicto: FASE 2 APLICADA
Handler de lmd.gob.do, `.htaccess` y contenido no tocados. Siguiente: observacion 24 h (hasta 2026-12-12 09:24 AST) con monitorizacion de la Fase 4 y compuerta G3 para la Fase 3.

## Ajustes menores aplicados (2026-12-11, aprobados por el dueño: "Sí, aplicarlos")
- `configuration.php` bloqueado en nginx (403); `opcache.jit*` retirado del pool auxiliar. Copias en `/root/backups-adr010-php84/pre-ajustes-fase2/`. §3.5 del ADR debe incorporar la nueva `location`.

Aprobados por el dueño ("Sí, aplicarlos"). Respaldo: `/root/backups-adr010-php84/pre-ajustes-fase2/`.

**Ajuste 1 - bloqueo de `/transparencia/configuration.php`**
- Añadida en `vhost_nginx.conf`, antes de `location ~ \.php(/.*)?$`: `location ~* ^/transparencia/configuration\.php$ { deny all; }`. Propietario y modo intactos (root:nginx 600).
- md5 `vhost_nginx.conf`: antes `0555f57fe2652622e8bcb9dda78f845b`, después `55a817bedc22940c26a4dc706be4c156`.
- `nginx -t` OK, reconfigure OK, tras 3 s `nginx -t` y `apache2ctl -t` OK.

**Ajuste 2 - quitar `opcache.jit` y `opcache.jit_buffer_size` del auxiliar (solo `php74-transparencia.lmd.gob.do`)**
- Conservadas: huge_code_pages, interned_strings_buffer, max_accelerated_files=10000, max_wasted_percentage, memory_consumption, revalidate_path, upload_tmp_dir. `security.limit_extensions = .php` sigue en el pool (viene de `conf/php.ini`).
- md5 `etc/php.ini` y `etc/php-fpm.conf` del auxiliar: antes `3cefe77fb4012c418df1964b8d557e89` / `4dcf3bf4a1e92a418106c47ba46b27a8`; después `3aacefee2083d83abb2247c4d1b45597` / `827fc91e6db645db86ae6638937ccad7`.
- Sin jit en `php-fpm.conf`; en `php.ini` solo `auto_globals_jit` (inocuo). Todos los ajustes de §3.7 presentes. Servicio `plesk-php74-fpm_php74-transparencia.lmd.gob.do_19` activo.
- lmd.gob.do sin tocar (jit se queda para Fase 3).

**Pruebas (origen, `--resolve 62.151.177.101`, `X-Forwarded-Proto: https`)**
| Ruta | Antes | Después |
|---|---|---|
| `/` | 200 122301 | 200 122301 |
| `/transparencia/` | 200 61423 | 200 61423 |
| `/transparencia/index.php/base-legal` | 200 40541 | 200 40541 |
| `/transparencia/configuration.php` | 200 0 | 403 |
| `/transparencia/libraries/src/Cache/Cache.php` | - | 403 |
| phocadownload (PDF) | - | 200 177521 |
- `php-fpm_error.log` auxiliar: 0 avisos nuevos de `opcache.jit` tras las peticiones (solo warnings PHP 7.4 habituales del Joomla); 0 Fatal; 0 5xx en las últimas 200 líneas del access log.
