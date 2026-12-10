---
tags: [municipalidad-en-tus-manos, fix, incidente, servidor, lmd]
fecha: 2026-12-10
estado: resuelto (causa raíz corregida 2026-12-10 17:05)
---

# Fix - Caída de municipalidadentusmanos.gob.do por pérdida de salida a internet del servidor

Proyecto: [[Municipalidad En Tus Manos]] · Servidor: [[Servidor - srvadm01 (LMD)]] · Índice: [[LMD]]

## Síntoma
- `https://municipalidadentusmanos.gob.do/` sin respuesta (timeout 30–40 s), tanto vía Cloudflare como directo al origen. `lmd.gob.do` seguía respondiendo `200`.
- Alerta de "memoria al 100 % desde el 26 de noviembre".

## Diagnóstico (2026-12-10, vía SSH :50022)
1. **Memoria: falso positivo.** `free -m`: 191 GB totales, ~8 GB usados por procesos, ~183 GB de *page cache* (reclamable, `available` 183 GB). 0 eventos OOM desde 2026-11-25. El monitor cuenta la caché como uso.
2. **Pool PHP saturado.** Pool `municipalidadentusmanos.gob.do` (PHP **8.2**, `pm = ondemand`, `pm.max_children = 10`, sin `request_terminate_timeout`): los 10 workers llevaban ~24 h vivos, bloqueados (`futex_wait` + hilo en `poll` del resolvedor DNS de curl). Apache: `AH01075 ... The timeout specified has expired (polling)`; Nginx: `upstream timed out`. Primeros timeouts: 2026-12-09 17:03.
3. **Causa raíz: el servidor no tiene conectividad de salida.** Fallan DNS (UDP y TCP) contra `212.227.123.16/17`, `1.1.1.1`, `8.8.8.8`; HTTPS saliente; ping. `getent hosts api.wordpress.org` falla a los 80 s. Cada petición de WordPress que hace llamadas externas (`wp_remote_*`: actualizaciones, actualizador GitHub del tema, etc.) queda colgada y ocupa un worker.
4. **No es el firewall local ni el de IONOS.** `iptables` OUTPUT termina en `ACCEPT` y las políticas de IONOS solo filtran entrada. La causa real se identificó después: ver "Causa raíz definitiva".

## Causa raíz definitiva
- `eth0` tiene tres IPv4 (`/etc/network/interfaces`): `62.151.177.101` (DHCP, pública), `10.37.14.5/18` (alias estático `eth0:1`, privada, **sin NAT de salida**) y `74.208.87.249/32` (`eth0:2`).
- El **2026-12-09 06:26** se reinició la red (`DHCPRELEASE of 62.151.177.101`, reinicio simultáneo de `ssh`, `php-fpm`, etc.). Al volver, `10.37.14.5` quedó como dirección primaria y la ruta por defecto (`default via 10.255.255.1`, sin `src`) empezó a usarla como origen. Todo el tráfico saliente quedó sin respuesta.
- Prueba: `curl --interface 10.37.14.5` ➔ falla; `--interface 62.151.177.101` o `74.208.87.249` ➔ responde.

## Corrección definitiva (aprobada por el dueño, 2026-12-10)
1. Inmediata: `ip route replace default via 10.255.255.1 dev eth0 src 62.151.177.101` (ruta previa respaldada en `/root/route-default.bak-*`).
2. Persistente: `post-up` con esa misma orden en el bloque `eth0:2` de `/etc/network/interfaces` (respaldo `interfaces.bak-*`) y hook DHCP `/etc/dhcp/dhclient-exit-hooks.d/zz-lmd-default-src` (BOUND/RENEW/REBIND/REBOOT). Hook probado manualmente; próxima renovación DHCP: 2026-12-10 23:17.
3. Verificado: DNS (IONOS y 1.1.1.1) en ~10 ms; HTTPS saliente `200` a api.wordpress.org, api.github.com y google.com. IPv6 saliente por defecto `200` (origen `2607:f1c0:1800:1d::1`).
4. Retirado `WP_HTTP_BLOCK_EXTERNAL` de `wp-config.php` (respaldo `*-preunblock`). Sitio `200` en ~1 s; sin `AH01075` desde las 17:00; workers sanos.

## Mitigación aplicada (aprobada por el dueño)
Respaldos con sufijo `.bak-20261210-165924`.
1. `httpdocs/wp-config.php`: añadido **temporalmente** `define( 'WP_HTTP_BLOCK_EXTERNAL', true );` (con comentario `TEMPORAL 2026-12-10`). Las llamadas `wp_remote_*` fallan al instante en vez de colgarse.
2. `/var/www/vhosts/system/municipalidadentusmanos.gob.do/conf/php.ini`: sección `[php-fpm-pool-settings]` con `request_terminate_timeout = 60s`; aplicado con `plesk bin php_settings -u` (verificado en `etc/php-fpm.conf`).
3. Reinicio de `plesk-php82-fpm_municipalidadentusmanos.gob.do_13.service`.

## Verificación
- `/`, `/wp-login.php`, `/robots.txt`, `/autoridad/...` ➔ **HTTP 200 en ~1 s** desde el exterior.
- Primer minuto tras el reinicio: 60 respuestas `200`, 5 `503` transitorios; la ráfaga de `AH01075` de las 17:00:10 corresponde a la cola previa liberada por el reinicio.

## Pendientes
- [x] Restablecer la salida a internet (corregida la IP de origen de la ruta por defecto; IONOS no era la causa).
- [x] Al restablecerla: **quitar `WP_HTTP_BLOCK_EXTERNAL`** de `wp-config.php` (si no, no funcionan actualizaciones ni integraciones externas).
- [x] Corregir la métrica del monitor de memoria (2026-12-10): el monitor es el agente de **IONOS** (NRPE, `/usr/lib/nagios-ngcs-plugins/check_mem_usage.pl`), que calculaba RAM usada como `MemTotal - MemFree` (99,37 % CRITICAL). Parcheado para usar `MemTotal - MemAvailable` (líneas marcadas `LMD 2026-12-10`; respaldo en `/root/check_mem_usage.pl.bak-*`). Resultado: **RAM 4,49 %**. Notas: la métrica separada *Cache* (93 %) sigue existiendo y puede avisar si IONOS le aplica umbral; el archivo no pertenece a un paquete dpkg y una reinstalación del agente IONOS podría revertir el parche.
- [ ] Revisar llamadas externas fuera de la API HTTP de WordPress (curl directo / `file_get_contents`) que no cubre `WP_HTTP_BLOCK_EXTERNAL`.
- [ ] Actualizar en la nota del servidor que el dominio corre PHP 8.2 (no 8.4).
- [ ] Confirmar tras la renovación DHCP de las 23:17 que la ruta conserva `src 62.151.177.101`.
- [ ] Averiguar qué reinició la red el 2026-12-09 06:26 y si `10.37.14.5` sigue siendo necesaria.
- [ ] Firewall IONOS: el puerto 5666 solo permite 1 de las 4 IPs de monitoreo (`109.228.63.82`).
- [ ] El `request_terminate_timeout = 60s` se mantiene como protección permanente.
