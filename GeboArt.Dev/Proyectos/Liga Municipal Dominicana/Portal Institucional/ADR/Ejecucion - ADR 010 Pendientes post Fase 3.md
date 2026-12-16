---
tags: [portal-institucional-lmd, ejecucion]
---

Relacionado: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[Ejecucion - ADR 010 Fase 3]] · [[Portal Institucional]]

# Ejecucion ADR 010 - Pendientes post Fase 3

**Aprobacion del dueno (2026-12-15):** "Si, apruebo los tres". Alcance exacto: (1) retirar `phpstg.lmd.gob.do` y `phpstg74.lmd.gob.do` con las BD clonadas `lmd_wp_phpstg` y `lmd_transp_phpstg` (no recuperables) y `$BK/stg-src-wp.sql.gz`; (2) bloquear `/wp-settings.php` en nginx; (3) mover `/transparencia/htaccess.txt` a la carpeta de copias (sin borrar).
Ejecutado por `ssh lmd-srvadm01` (root), 2026-12-15 15:37:03 a 15:39:03 AST (hora del servidor). `$BK` = `/root/backups-adr010-php84`; copias en `$BK/pre-pendientes/` (700 root). La Fase 4 sigue en observacion (inicio 09:17 AST): no se cerro, no se reactivaron auto-actualizaciones, no se cambio handler ni ajustes PHP, no se toco el auxiliar `php74-transparencia`, `.htaccess`, `wp-config.php`, contenido ni BD de produccion. No se reiniciaron servicios (solo `httpdmng --reconfigure-domain` en la tarea 2). No se imprimieron secretos.

## Veredicto: LAS TRES TAREAS APLICADAS (sin rollback)
| Tarea | Resultado |
|---|---|
| 1. Limpieza de staging (ADR §7) | Subdominios, BD, docroots, scripts y dump retirados; produccion intacta (restos DNS y archivos de staging: ver "Corrección de hallazgos") |
| 2. `location = /wp-settings.php { deny all; }` (sustituida por `^~`, ver "Corrección de hallazgos") | `/wp-settings.php` pasa de 500 a 403; bateria completa OK |
| 3. `htaccess.txt` movido a copias | Archivo ya no existe en el docroot; `/transparencia/` 200 |

## Cronologia (AST)
| Hora | Accion |
|---|---|
| 15:37:03 | Inventario de solo lectura (subdominios, BD, rutas, referencias de `configuration.php` / `wp-config.php`) |
| 15:37:27 | Copias previas en `$BK/pre-pendientes/`, md5 antes, linea base HTTP |
| 15:37:37 | Primer intento de `subdomain --remove` con la sintaxis del ADR: rechazado por Plesk ("Unknown option"), sin efecto |
| 15:37:48 | `subdomain --remove phpstg74` y `phpstg` (sintaxis correcta), SUCCESS |
| 15:37:5x | Eliminadas BD `lmd_wp_phpstg` y `lmd_transp_phpstg`; borrados `/root/t_phpstg.sh`, `/root/vhost_nginx.v2` y `$BK/stg-src-wp.sql.gz` |
| 15:38:19 | Verificacion de la tarea 1 (nginx -t, apache2ctl -t, URLs, servicios, md5) |
| 15:38:44 | Tarea 2: escritura de `vhost_nginx.conf`, reconfigure, bateria |
| 15:39:03 | Tarea 3: `mv` de `htaccess.txt`, verificacion y md5 finales |

## Tarea 1 - Limpieza de los subdominios de prueba (§7)
**Inventario previo (solo lectura).**
- Dominios `%lmd.gob.do` en Plesk: `lmd.gob.do` (id 1, 8.4), `srvadm01` (8), `icam` (11), `phpstg` (17, docroot `.../phpstg.lmd.gob.do`, 8.4), `phpstg74` (18, docroot `.../phpstg74-aux.lmd.gob.do`, 7.4), `php74-transparencia` (19, 7.4, NO tocado).
- BD de la suscripcion: `lmd_wp-portalinstitucional` (id 9) y `lmd_portaltransparencia` (id 10) = produccion; `lmd_wp_phpstg` (21) y `lmd_transp_phpstg` (22) = clones. Confirmado: `wp-config.php` del clon apunta a `lmd_wp_phpstg` y `configuration.php` del clon a `lmd_transp_phpstg`; los de produccion a `lmd_wp-portalinstitucional` y `lmd_portaltransparencia`. Tablas: clones 78 y 118, igual que produccion (78 y 118).
- Docroot `phpstg.lmd.gob.do` 11 GB, sin enlaces simbolicos ni montajes. Existian `/root/t_phpstg.sh`, `/root/vhost_nginx.v2` y `$BK/stg-src-wp.sql.gz` (12 214 873 B).

**Copias previas** (`$BK/pre-pendientes/stg-conf/`): `phpstg.lmd.gob.do-conf/` y `phpstg74.lmd.gob.do-conf/` (copia de `/var/www/vhosts/system/phpstg*/conf`; el `conf` real esta en `/var/www/vhosts/system/`, no en `$VH/system/`), `t_phpstg.sh`, `vhost_nginx.v2`. md5 del dump borrado en `md5-stg-src-wp.txt`. El dump es el unico elemento sin copia (era la copia).

**Comandos ejecutados (orden del ADR):**
```bash
plesk bin subdomain --remove phpstg74 -domain lmd.gob.do      # SUCCESS
plesk bin subdomain --remove phpstg   -domain lmd.gob.do      # SUCCESS
plesk bin database --remove lmd_wp_phpstg                     # rc 0
plesk bin database --remove lmd_transp_phpstg                 # rc 0
rm -f /root/t_phpstg.sh /root/vhost_nginx.v2
rm -f /root/backups-adr010-php84/stg-src-wp.sql.gz
```
**Desviaciones respecto de §7 (anotadas, sin improvisar acciones adicionales):**
- La sintaxis `subdomain --remove -subdomains <n> -domain <d>` del ADR no es valida en Plesk 18.0.82; la correcta es `plesk bin subdomain --remove <n> -domain <d>`. Corregido en el ADR.
- El bucle `rm -rf --one-file-system` NO se ejecuto: Plesk elimino por si mismo los docroots `phpstg.lmd.gob.do` y `phpstg74-aux.lmd.gob.do` (11 GB) y los `conf` de `/var/www/vhosts/system/phpstg*`, de modo que `test -d` no se cumple. Tampoco el `rm -f .../conf/vhost_*.conf` (los directorios ya no existen).
- No se proceso la entrada de hosts de los equipos de prueba (fuera del servidor): el dueno o QA debe retirar `62.151.177.101 phpstg.lmd.gob.do` de su archivo hosts.
- Queda sin tocar (fuera del alcance aprobado): `$BK/stg-src-transp.sql.gz` (dump del Joomla de produccion para el clon) y `$BK/poc-transparencia-phpstg.tgz`; decidir su retencion (el ADR fija 30 dias para `$BK`).

**Verificacion (15:38:19):** `nginx -t` y `apache2ctl -t` OK; `/` 200; `/transparencia/` 200; `phpstg.lmd.gob.do` y `phpstg74.lmd.gob.do` ya no existen (no hay `server` ni en `/etc/nginx` ni en `/etc/apache2`; responden la "Web Server's Default Page" de Plesk, identica a la de un host inexistente como `nonexiste.lmd.gob.do`); `ls` de `$VH/phpstg*`, `$VH/system/phpstg*` y `/var/www/vhosts/system/phpstg*`: no existen; listado de BD de Plesk y `show databases`: solo quedan `wp_yb58q`, `lmd_wp-portalinstitucional`, `lmd_portaltransparencia`, `lmd_metm_v1`, `lmd_icamv3`, `RDMemt_beta`; usuarios de BD `%phpstg%`: ninguno; BD de produccion con 78 y 118 tablas (sin cambio); servicios activos: `plesk-php84-fpm_lmd.gob.do_1` (8.4) y `plesk-php74-fpm_php74-transparencia.lmd.gob.do_19` (7.4 auxiliar), mas los demas pools del servidor.

**md5 antes / despues (produccion, `$BK/pre-pendientes/md5-antes.txt` y `md5-despues.txt`):** 10 de 10 identicos (los de la tarea 2 se listan abajo).
| Archivo | md5 (antes = despues) |
|---|---|
| `vhost.conf` | 68b329da9893e34099c7d8ad5cb9c940 |
| `vhost_ssl.conf` | 5c20ff5fde60082adbf61427e78c718f |
| `$SYS/etc/php.ini` (8.4) | 04a6eb7fa230369412bea46f9af80c4b |
| `$SYS/etc/php-fpm.conf` | c769b041429d0e9020c313ac3ad2a4c9 |
| `$SYSAUX/etc/php.ini` | 3aacefee2083d83abb2247c4d1b45597 |
| `$SYSAUX/etc/php-fpm.conf` | 827fc91e6db645db86ae6638937ccad7 |
| `httpdocs/.htaccess` | 372d7103d8e29725cd5ee5b9693dc8ae |
| `httpdocs/wp-config.php` | e1400d59c0c4e538c32cc4243b44a423 |
| `httpdocs/transparencia/.htaccess` | 265d4cbd9451b12baa31aa8da0e6be00 |
| `httpdocs/transparencia/configuration.php` | eef22bb27e253cad8a86a3ad8473ff45 |

**Rollback tarea 1:** las BD y los sitios clonados NO son recuperables (aprobado por el dueno; el dump fuente tambien se borro, aunque la BD de produccion se puede volver a volcar). Si hiciera falta un staging nuevo: repetir Fase 0 del ADR. La configuracion de Plesk de ambos subdominios esta en `$BK/pre-pendientes/stg-conf/` solo como referencia.

## Tarea 2 - Bloqueo de `/wp-settings.php` en nginx
Motivo: los bots pedian `/wp-settings.php` y PHP lo ejecutaba (antes de la tarea respondia 500; tres Fatal conocidos en los logs de Fase 3).

**Cambio** en `/var/www/vhosts/system/lmd.gob.do/conf/vhost_nginx.conf`: primera linea nueva (las demas, identicas):
```nginx
location = /wp-settings.php { deny all; }
```
Una `location` exacta (`=`) gana a las regex de Plesk (`location ~ \.php`), por lo que su posicion en el archivo no altera la prioridad; se dejo antes de las reglas de `/transparencia/` y de la `location` `.php`, con la misma forma `deny all;` que las reglas de WP Toolkit (`wp-config.php`, `xmlrpc.php`). Antes se comprobo que `nginx.conf` de Plesk no define ya `/wp-settings.php` (sin duplicados).

**Copia previa:** `$BK/pre-pendientes/vhost_nginx.conf.antes` (md5 55a817bedc22940c26a4dc706be4c156, 39 lineas, `cmp` identico al original); tambien `vhost_ssl.conf.antes`. Version nueva preparada en `vhost_nginx.conf.nuevo`.

**Aplicacion:** `cat $P/vhost_nginx.conf.nuevo > $SYS/conf/vhost_nginx.conf` (conserva propietario y modo: `root:nginx 600` comprobado despues); `nginx -t` y `apache2ctl -t` OK antes y despues; `plesk sbin httpdmng --reconfigure-domain lmd.gob.do` rc 0; `sleep 4`.
| md5 `vhost_nginx.conf` | Valor |
|---|---|
| Antes | 55a817bedc22940c26a4dc706be4c156 |
| Despues (40 lineas) | b07bfd9049ec56c028e14249da136346 (igual a `vhost_nginx.conf.nuevo`; se mantuvo tras el reconfigure) |

**Pruebas por origen (15:38:44):**
| Ruta | Esperado | Obtenido |
|---|---|---|
| `/wp-settings.php` | 403 | 403 (antes 500) |
| `/` | 200 | 200 |
| `/wp-login.php` | 200 | 200 |
| `/wp-admin/` | 302 | 302 |
| `/wp-json/` | 200 | 200 |
| `/transparencia/` | 200 | 200 |
| `/transparencia/index.php/base-legal` | 200 | 200 |
| `/transparencia/configuration.php` | 403 | 403 |
| `/wp-config.php` | 403 | 403 |

**Rollback tarea 2 (no ejecutado):**
```bash
cat $BK/pre-pendientes/vhost_nginx.conf.antes > /var/www/vhosts/system/lmd.gob.do/conf/vhost_nginx.conf
plesk sbin httpdmng --reconfigure-domain lmd.gob.do; sleep 4; nginx -t; apache2ctl -t
md5sum /var/www/vhosts/system/lmd.gob.do/conf/vhost_nginx.conf   # 55a817bedc22940c26a4dc706be4c156
```

## Tarea 3 - `htaccess.txt` a la carpeta de copias
- Copia previa y md5 antes: `md5-htaccess-antes.txt` (066df20dc8db99374a5d82c9aafb4fac, 3399 B, propietario `lmd.gob.do_nuw51poyb7p:psacln`, modo 755); el archivo habia respondido 200 a `/transparencia/htaccess.txt` (contenido publico de reglas del Joomla).
- Comando: `mv -n /var/www/vhosts/lmd.gob.do/httpdocs/transparencia/htaccess.txt $BK/pre-pendientes/htaccess.txt` (destino libre comprobado; rc 0). md5 despues del movimiento: 066df20dc8db99374a5d82c9aafb4fac (igual; `md5-htaccess-despues.txt`). La copia intermedia redundante `htaccess.txt.copia-previa` se elimino dentro de `pre-pendientes` por ser identica.
- Verificacion (15:39:03): el archivo ya no existe en el docroot ni se sirve su contenido. **Observacion:** la URL no da 404 sino **302** a `/transparencia/index.php?option=com_k2&view=item&layout=item&id=223` (200 final), el mismo comportamiento del Joomla para cualquier archivo inexistente (`/transparencia/noexiste-xyz.txt` hace lo mismo); no es una regresion y no se altero el `.htaccess`. `/transparencia/` 200, `/` 200.
- Rollback: `mv -n $BK/pre-pendientes/htaccess.txt /var/www/vhosts/lmd.gob.do/httpdocs/transparencia/htaccess.txt` y comprobar md5 066df20d... (propietario y modo se conservaron con `mv` en el mismo volumen).

## Estado final
`nginx -t` y `apache2ctl -t` OK; pool 8.4 de `lmd.gob.do` y pool auxiliar 7.4 activos; `vhost.conf`, `vhost_ssl.conf`, ajustes PHP, `.htaccess`, `wp-config.php` y `configuration.php` sin cambio (md5 identicos). Fase 4: observacion en curso hasta 2026-12-16 09:17 / 2026-12-17 09:17 AST.

## Revisión (code-reviewer)
Revisión independiente de solo lectura, 2026-12-15 15:40-15:43 AST, por `ssh lmd-srvadm01` y por Cloudflare. Sin cambios en el servidor. La prueba de `/wp-settings.php/x` dejó a las 15:41:40 un Fatal y un 500 en los logs (provocados por la revisión).

**Veredicto: CAMBIOS REQUERIDOS.** Sin bloqueantes ni regresiones; producción estable, sin rollback.

Comprobado: BD de producción intactas (78 y 118 tablas); BD clonadas y sus usuarios eliminados; auxiliar 7.4 y pool 8.4 activos; sin restos de phpstg en Plesk, docroots, `system/`, nginx, Apache, pools, systemd, certificados ni cron; `vhost_nginx.conf` md5 b07bfd90… con única diferencia la línea 1 y §3.5 del ADR idéntico al archivo; regla presente una vez en los `server` 443 IPv4 e IPv6; `nginx -t` y `apache2ctl -t` OK; los otros 10 archivos sin cambio; `htaccess.txt` en `$BK/pre-pendientes/` (md5 066df20d…); batería por origen y Cloudflare correcta; comandos de rollback de las tareas 2 y 3 correctos.

### Hallazgos
- **[Mayor] El bloqueo se salta con PATH_INFO:** `location = /wp-settings.php` no cubre `/wp-settings.php/<x>`, que la regex de Plesk `\.php(/.*)?$` sigue ejecutando (500 y Fatal). Solución: `location ^~ /wp-settings.php { deny all; }`; verificar 403 en ambas rutas y actualizar §3.5 y md5.
- **[Mayor] Rollback de Fase 1 con sintaxis inválida:** fila 1 de "Rollback por fase" y fila m-5 del historial usan `--remove -subdomains`. Correcto en Plesk 18.0.82: `plesk bin subdomain --remove php74-transparencia -domain $D` (Plesk borra el docroot del subdominio; con el docroot separado de §3.2 no se toca el Joomla).
- **[Menor] Registros DNS huérfanos en la zona local de Plesk:** AAAA de `phpstg.lmd.gob.do` (id 1090) y `phpstg74.lmd.gob.do` (id 1132). Sin exposición pública (NS en Cloudflare).
- **[Menor] Archivos de staging sin inventariar:** en `/root`: `phpstg-settings.ini`, `phpstg-add.ini`, `phpstg-add2.ini`, `phpstg74-settings.ini`, `phpstg74-add.ini`, `vhost_nginx.v1`; en `$BK`: `stg-src-transp.sql.gz`, `poc-transparencia-phpstg.tgz`, `php-settings-phpstg*-before.txt`, `htaccess-phpstg-poc`. Retención pendiente de decisión del dueño.
- **[Menor] Variable obsoleta** `STG=$VH/phpstg.lmd.gob.do` en §5.

No verificado: respuesta por IPv6 de origen (solo por configuración en `nginx -T`).

## Corrección de hallazgos (2026-12-15)
**Aprobación del dueño (2026-12-15):** "Sí, apruebo ambos". Alcance exacto: (A) cambiar en nginx de `lmd.gob.do` el bloqueo de `/wp-settings.php` para cubrir PATH_INFO (hallazgo Mayor de la revisión); (B) borrar de la zona DNS interna de Plesk los AAAA de `phpstg` y `phpstg74` (hallazgo Menor). Ejecutado por `ssh lmd-srvadm01` (root). No se tocó handler, ajustes PHP, auxiliar 7.4, `.htaccess`, `wp-config.php`, contenido, BD, Cloudflare ni servicios (solo `httpdmng --reconfigure-domain`); no se borró ni movió ningún archivo de staging.

**Cronología (AST, hora del servidor):**
| Hora | Acción |
|---|---|
| 16:06:57 | Estado previo de solo lectura (md5, zona DNS: 37 registros) |
| 16:07:04 | Copia `vhost_nginx.conf.antes-pathinfo`; línea 1 cambiada; `cat >` al archivo (root:nginx 600 intactos); `httpdmng --reconfigure-domain` rc 0; `nginx -t` y `apache2ctl -t` OK |
| 16:07:20 | Baterías por origen y Cloudflare; revisión de logs |
| 16:07:34 | B: registro de la zona y borrado de los dos AAAA con la CLI de Plesk (SUCCESS ambos) |
| 16:07:35 | Verificación de la zona (35 registros) |

### A. Bloqueo con `^~`
Línea 1: `location = /wp-settings.php { deny all; }` pasa a `location ^~ /wp-settings.php { deny all; }` (única diferencia, `diff` comprobado). Un prefijo `^~` gana a las regex de Plesk, así que cubre `/wp-settings.php/<x>` (PATH_INFO) y `/wp-settings.php?...`.
| md5 `vhost_nginx.conf` | Valor |
|---|---|
| Antes | b07bfd9049ec56c028e14249da136346 (1497 B) |
| Después | 2ca503243896a3f18277df522a93ed7f (1498 B, root:nginx 600) |

**Pruebas (16:07:20).** Origen (`$O`): `/wp-settings.php` 403, `/wp-settings.php/x` 403, `/wp-settings.php?a=1` 403, `/` 200, `/wp-login.php` 200, `/wp-admin/` 302, `/wp-json/` 200, `/transparencia/` 200, `/transparencia/index.php/base-legal` 200, `/transparencia/configuration.php` 403, `/wp-config.php` 403. Cloudflare (`-A 'Mozilla/5.0'`): `/wp-settings.php` 403, `/wp-settings.php/x` 403, `/` 200, `/wp-login.php` 302 (a Access, esperado), `/wp-admin/` 302, `/wp-json/` 200, `/transparencia/` 200, `/transparencia/index.php/base-legal` 200, `/transparencia/configuration.php` 403, `/wp-config.php` 403. Todo conforme.
**Logs:** sin Fatal/Parse nuevos desde las 16:07 en `php-fpm_error.log` y `error_log` del dominio ni en el pool auxiliar (0); sin 5xx desde las 16:07. (Los Fatal previos de `/wp-settings.php/x`, incluido el de la revisión de las 15:41, quedan en el histórico.)
**Rollback (no ejecutado):**
```bash
cat /root/backups-adr010-php84/pre-pendientes/vhost_nginx.conf.antes-pathinfo > /var/www/vhosts/system/lmd.gob.do/conf/vhost_nginx.conf
plesk sbin httpdmng --reconfigure-domain lmd.gob.do; sleep 4; nginx -t; apache2ctl -t
md5sum /var/www/vhosts/system/lmd.gob.do/conf/vhost_nginx.conf   # b07bfd9049ec56c028e14249da136346
```

### B. Registros DNS eliminados (zona interna de Plesk; NS públicos en Cloudflare, sin exposición)
| id | Host | Tipo | Valor |
|---|---|---|---|
| 1090 | phpstg.lmd.gob.do. | AAAA | 2607:f1c0:1800:1d:5:5968:442:1238 |
| 1132 | phpstg74.lmd.gob.do. | AAAA | 2607:f1c0:1800:1d:5:5968:442:1238 |

Comandos: `plesk bin dns --del lmd.gob.do -aaaa phpstg -ip 2607:f1c0:1800:1d:5:5968:442:1238` y lo mismo con `phpstg74` (SUCCESS ambos). Verificación: registros de la zona 37 antes, 35 después; `diff` del listado completo (`dns_recs`) muestra únicamente esas dos líneas eliminadas; sin referencias a `phpstg` en `plesk bin dns --info lmd.gob.do`. Copias: `$BK/pre-pendientes/dns-zona-lmd-antes.txt`, `dns-recs-antes.txt`, `dns-recs-despues.txt`.
**Recrear si hiciera falta:** `plesk bin dns --add lmd.gob.do -aaaa phpstg -ip 2607:f1c0:1800:1d:5:5968:442:1238` (y `phpstg74`). Los ids nuevos serán distintos.

### Corrección de la afirmación "sin restos"
La Tarea 1 y su verificación daban a entender que el staging quedaba retirado por completo. No era exacto: persistían los AAAA en la zona DNS interna (ya eliminados arriba) y archivos de staging en `/root` y `$BK` (inventario abajo). Sí era correcto que no quedaban `server` nginx/Apache, docroots, `conf` de Plesk, BD ni usuarios de BD de phpstg.

### Archivos de staging pendientes de decisión del dueño (no se tocaron)
En `/root`:
| Ruta | Tamaño | Fecha |
|---|---|---|
| /root/phpstg-settings.ini | 392 B | 2026-12-10 23:25 |
| /root/phpstg-add.ini | 148 B | 2026-12-10 23:25 |
| /root/phpstg-add2.ini | 223 B | 2026-12-10 23:30 |
| /root/phpstg74-settings.ini | 106 B | 2026-12-10 23:28 |
| /root/phpstg74-add.ini | 78 B | 2026-12-10 23:28 |
| /root/vhost_nginx.v1 | 791 B | 2026-12-10 18:18 |

En `/root/backups-adr010-php84` (`$BK`, 147 MB en total, la mayor parte copias de producción de Fase 2/3 a conservar 30 días según el ADR):
| Ruta | Tamaño | Fecha |
|---|---|---|
| stg-src-transp.sql.gz (dump del Joomla de producción para el clon; contiene datos) | 539 137 B | 2026-12-10 23:25 |
| poc-transparencia-phpstg.tgz | 3 846 B | 2026-12-10 23:27 |
| php-settings-phpstg-before.txt | 677 B | 2026-12-10 23:25 |
| php-settings-phpstg74-before.txt | 902 B | 2026-12-10 23:28 |
| htaccess-phpstg-poc | 200 B | 2026-12-10 18:17 |
| htaccess-clon-wp-original | 7 201 B | 2026-11-24 04:38 |
| sso.php.clon-disabled | 2 259 B | 2025-03-19 15:59 |
| pre-pendientes/stg-conf/ (conf de Plesk de ambos subdominios) | directorio | 2026-12-15 15:37 |
Recomendación: el dump `stg-src-transp.sql.gz` es el de mayor sensibilidad; los demás son de bajo valor tras retirar el staging. Decisión de retención: del dueño.

## Retirada de archivos de staging (2026-12-15)

**Autorización del dueño (2026-12-15):** "Si no se necesitan, bórralos". Alcance: lista cerrada de 6 archivos en `/root`, 7 archivos y 1 directorio en `$BK` (`/root/backups-adr010-php84`); nada más.

**Comprobación de necesidad (grep en las notas de la carpeta ADR y en los scripts de `/root` y `$BK/pre-fase3`):**
- Rollback de Fases 1, 2 y 3 y cierre de Fase 4 (ADR §5 y "Rollback por fase"): ninguno de los archivos aparece como insumo. Solo se citan en la Fase 0 histórica, en §6 (PoC) y en esta nota como inventario.
- `stg-conf/` figura en esta nota como "solo referencia" del staging ya retirado; no es insumo de ningún procedimiento.
- `htaccess-clon-wp-original` solo lo usa `/root/fin.sh` (línea 21), script puntual de la Fase 0 (2026-12-10) no citado en el ADR ni en las notas; el `.htaccess` de producción tiene su copia propia (`htaccess-root`, no tocada). Efecto conocido: esa línea de `fin.sh` ya no puede ejecutarse; `fin.sh` no se modificó.
- Resultado: ninguno se necesita; se borraron todos.

**Registro previo al borrado (md5 de archivo; fecha en AST):**
| Ruta | Tamaño (B) | Fecha | md5 |
|---|---|---|---|
| /root/phpstg-settings.ini | 392 | 2026-12-10 23:25 | e3aa77d52a35145b3c2b32fa232daf70 |
| /root/phpstg-add.ini | 148 | 2026-12-10 23:25 | 7fabaa6b8c20f4203efbd6b9db539567 |
| /root/phpstg-add2.ini | 223 | 2026-12-10 23:30 | 15df57a9f148601d5d9e6b1165a5251a |
| /root/phpstg74-settings.ini | 106 | 2026-12-10 23:28 | 4cd57b2181196d9909bc1827f4779960 |
| /root/phpstg74-add.ini | 78 | 2026-12-10 23:28 | 75777b17d1de59422a697a641320c93d |
| /root/vhost_nginx.v1 | 791 | 2026-12-10 18:18 | e7e672ed4fef18a4851a37546c6d630f |
| $BK/stg-src-transp.sql.gz | 539 137 | 2026-12-10 23:25 | f4dbfdad5bb4537b6985989a9ca3d3a4 |
| $BK/poc-transparencia-phpstg.tgz | 3 846 | 2026-12-10 23:27 | 355132a34affd39d2efa68c43dbbd62e |
| $BK/php-settings-phpstg-before.txt | 677 | 2026-12-10 23:25 | 61fdb62c930b29ac4273b0a2434dfdf9 |
| $BK/php-settings-phpstg74-before.txt | 902 | 2026-12-10 23:28 | 6ddac3b88a18bc7cb6408c0cb118f4f9 |
| $BK/htaccess-phpstg-poc | 200 | 2026-12-10 18:17 | 6128431f79ce1f8263e3fa1802b17ec9 |
| $BK/htaccess-clon-wp-original | 7 201 | 2026-11-24 04:38 | 372d7103d8e29725cd5ee5b9693dc8ae |
| $BK/sso.php.clon-disabled | 2 259 | 2025-03-19 15:59 | b3f6592b8fc38abfc93546921f9ccfa7 |
| $BK/pre-pendientes/stg-conf/ (directorio) | 58 904 (18 archivos, 4 enlaces relativos internos) | 2026-12-15 15:37 | md5 de md5s ordenados de sus archivos: d1bb5899da119860bd1db4cac197ea92 |

**Ejecución (2026-12-15, ~23:50 AST):** `rm -f --` por ruta exacta para los 13 archivos; para el directorio, comprobado antes que existe, es directorio, no es enlace y su ruta real está dentro de `$BK`, y luego `rm -rf --one-file-system -- $BK/pre-pendientes/stg-conf`.

**Resultado:**
- Los 6 archivos de `/root` y los 7 de `$BK` ya no existen; `stg-conf/` ya no existe. No quedan archivos `phpstg*` en `/root` ni en `$BK`.
- Intactos: dumps `lmd_wp-portalinstitucional.sql.gz` y `lmd_portaltransparencia.sql.gz`, `wp-code.tgz`, `plesk-config-lmd.tar`, `conf-lmd/`, `etc-lmd/`, `etc-aux-before-step6/`, `pre-fase2/`, `pre-ajustes-fase2/`, `pre-fase3/`, `post-fase3/`, `htaccess-root`, `htaccess-transparencia` y los demás; en `pre-pendientes/` quedan `vhost_nginx.conf.antes`, `.antes-pathinfo`, `.nuevo`, `.pathinfo`, `vhost_ssl.conf.antes`, `htaccess.txt`, `dns-*`, `md5-*` e `inicio.txt`. Los scripts `.sh` de `/root` no se tocaron.
- `$BK` pasa a 147 M (los archivos retirados sumaban unos 0,6 MB). Verificación HTTP: `/` 200 y `/transparencia/` 200.
- Queda cerrado el hallazgo "[Menor] Archivos de staging sin inventariar".
