---
tags:
  - servidor
  - infraestructura
  - lmd
  - plesk
  - ionos
  - ubuntu-24-04
  - ssh
  - php-fpm
proyecto: "[[LMD]]"
fecha: 2026-11-16
rol: architect
---

# Servidor de Producción LMD — `srvadm01.lmd.gob.do` (`62.151.177.101`)

Documento maestro de inventario, topología, reglas de red, vhosts alojados e incidentes de infraestructura del servidor principal de la **Liga Municipal Dominicana (LMD)**.

---

## 1. Ficha Técnica del Servidor (`srvadm01`)

| Parámetro | Valor Verificado en Vivo |
|---|---|
| **Hostname** | `srvadm01` (`srvadm01.lmd.gob.do`) |
| **Proveedor Cloud** | IONOS Cloud (`online-server.cloud`) |
| **Dirección IPv4 Pública** | `62.151.177.101` (`eth0`) |
| **Dirección IPv6 Pública** | `2607:f1c0:1800:1d::1` (`eth0`) |
| **Sistema Operativo** | Ubuntu 24.04.5 LTS (`GNU/Linux 6.8.0-149-generic x86_64`) |
| **Panel de Control** | **Plesk Obsidian Linux** (`PleskLin`, puerto `8443` HTTPS / `8880` HTTP) |
| **Almacenamiento (`/`)** | `909.81 GB` (uso ~`8.5%`) |
| **Estado de Memoria / Carga** | Uso de RAM base ~`2%`, Swap `0%`, Load Average ~`0.03` |
| **Runtime PHP Activo** | `/opt/plesk/php/8.4/bin/php` (**PHP 8.4.27**, servicio `plesk-php84-fpm`) |
| **Servicios Adicionales** | Postfix (`master` en `:25`, `:465`), Grafana (`:3000`), Apache + Nginx Reverse Proxy (`proxy_fcgi`) |

---

## 2. Accesos SSH y Consola Serial-over-LAN (SOL)

### 2.1 Consola de Rescate Serial-over-LAN (IONOS)
Cuando el firewall perimetral de IONOS Cloud o `fail2ban` bloquea el acceso directo, el servidor es accesible mediante la consola serie `/dev/ttyS1` provista por IONOS:
- **Host SOL**: `ub3cd8ba@sossh-lxa.online-server.cloud`
- **Puertos dinámicos asignados en el panel IONOS**: `7261`, `7265`, `7276`, `7277`, `7258`, `7273`
- **Llave privada local**: `D:\LMD\server_key.private` (copiada con ACLs restringidas en Windows a `C:\Users\geboa\.ssh\lmd_server_key`)
- **Advertencias operativas de `/dev/ttyS1`**:
  1. La consola SOL intercepta el carácter **`&`** como secuencia de escape (`&. - exit`, `&& - & character`). **Nunca usar `&&` en comandos pegados por consola serie**; usar `;` como separador de comandos.
  2. La sesión de `/etc/profile.d/do-timeout-on-ttySx.sh` cierra la sesión tras **10 minutos de inactividad**.

### 2.2 Servicio OpenSSH (`sshd`) en el Servidor
- En fecha `2026-11-16`, se detectó que `ssh.socket` en Ubuntu 24.04 impedía la escucha personalizada y rechazaba llaves `ssh-rsa` por defecto.
- Se deshabilitó `ssh.socket`, se activó `ssh.service` y se configuró `/etc/ssh/sshd_config` con:
  - Puertos de escucha activos (`ss -tlnp`): **`22`**, **`8447`** y **`50022`** (`0.0.0.0` y `[::]`).
  - `PubkeyAcceptedAlgorithms +ssh-rsa` habilitado para permitir autenticación con `server_key.private`.
  - Clave pública autorizada en `/root/.ssh/authorized_keys`.
- **⚠️ Actualización `2026-12-10` (estado vigente, ver sección 9)**: `sshd` ya **no** escucha en `8447`. Puertos SSH activos: **`22`**, **`50022`** y **`2222`**. El puerto `8447` pertenece al **Plesk Installer** (`autoinstaller --web-interface`). Acceso operativo verificado: `ssh -p 50022 root@62.151.177.101` con `lmd_server_key`.
- **Nota sobre el Firewall Perimetral de IONOS Cloud**: Si las conexiones externas a `62.151.177.101` en puertos `22`/`50022`/`8447` dan `Connection timed out` a pesar de tener `sshd` escuchando y `iptables` abierto, se debe a la política de Firewall del **Cloud Panel de IONOS** (capa externa previa al servidor), donde debe autorizarse el puerto TCP correspondiente para la IP administrativa.

---

## 3. Reglas de Firewall Local (`iptables`) y `Fail2Ban`

Configuración verificada en la cadena `INPUT` (`policy DROP`):
- **Regla #1**: `f2b-recidive` (Fail2Ban para bloqueos reiterados). Si una IP de administración queda bloqueada, desbloquear con:
  ```bash
  fail2ban-client unban --all ; iptables -F f2b-recidive
  ```
- **Puertos abiertos en `iptables` local**:
  - `80`, `443` (TCP/UDP HTTP/HTTPS/HTTP3)
  - `8443` (TCP/UDP Panel Plesk), `8880` (TCP), `8447` (TCP Plesk Installer / SSH alternativo)
  - `21` (FTP) y rango pasivo `49152:65535` (TCP, incluye `50022` para SSH)
  - `22` (TCP SSH)
  - `25`, `465`, `587` (SMTP), `110`, `995` (POP3), `143`, `993` (IMAP), `106` (Poppassd)
  - `5666` (NRPE / Monitoreo restringido a IPs `74.208.141.82`, `212.227.218.82`, `109.228.63.82`, `82.223.45.131`)

---

## 4. Vhosts / Proyectos Alojados en `/var/www/vhosts/`

| Dominio / Suscripción | Ruta DocumentRoot (`wp-login.php`) | Logs del Sistema en Plesk |
|---|---|---|
| **Municipalidad En Tus Manos** (`municipalidadentusmanos.gob.do`) | `/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs` (y copia histórica en `/var/www/vhosts/lmd.gob.do/municipalidadentusmanos.gob.do`) | `/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/` (`error_log`, `proxy_error_log`) |
| **Portal Institucional LMD** (`lmd.gob.do`) | `/var/www/vhosts/lmd.gob.do/httpdocs` | `/var/www/vhosts/system/lmd.gob.do/logs/` |
| **ICAM Virtual** (`icamvirtual.edu.do`) | `/var/www/vhosts/icamvirtual.edu.do/httpdocs` (y `/var/www/vhosts/icamvirtual.edu.do/RESTORE`) | `/var/www/vhosts/system/icamvirtual.edu.do/logs/` |

---

## 5. Registro de Incidentes y Cambios Aplicados en el Servidor (`2026-11-16`)

### Incidente: Errores `502 Bad Gateway` y `504 Gateway Timeout` en Cloudflare al autenticar en `/wp-login.php` (`municipalidadentusmanos.gob.do`)

1. **Evidencia en `/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/error_log`**:
   - Se registraban errores fatales continuos cada 30–60 segundos:
     ```text
     [proxy_fcgi:error] AH01071: Got error 'PHP message: PHP Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 2097152 bytes) in /var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-includes/class-wpdb.php on line 2324'
     ```
2. **Causa en Configuración del Servidor**:
   - Aunque `wp-config.php` tenía `define('WP_MAX_MEMORY_LIMIT', '2G');`, carecía de `WP_MEMORY_LIMIT` y el archivo `/var/www/vhosts/system/municipalidadentusmanos.gob.do/etc/php.ini` de Plesk tenía fijado `memory_limit = 128M` (`134217728 bytes`).
   - En `/wp-login.php` (`is_admin() === false`) y en las consultas de CPTs (`ayuntamiento`, `junta-municipal`, `autoridad`), PHP agotaba los 128 MB al hidratar `wp_postmeta` en `class-wpdb.php:2324`, matando al worker de `plesk-php84-fpm` y provocando el `502`/`504` en Cloudflare.
3. **Remediación Aplicada en el Servidor**:
   - Se actualizó `/var/www/vhosts/system/municipalidadentusmanos.gob.do/etc/php.ini` y `/var/www/vhosts/system/municipalidadentusmanos.gob.do/conf/php.ini` a **`memory_limit = 512M`** y se ejecutó `plesk bin php_settings -u`.
   - Se añadió `define('WP_MEMORY_LIMIT', '512M');` en `/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-config.php`.
   - Se eliminó el filtro bloqueante `site_transient_update_themes` en `/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/themes/municipalidad/inc/theme-github-updater.php`.
   - Se reinició `plesk-php84-fpm`, verificando en `error_log` el cese inmediato de los errores `Allowed memory size exhausted`.

---

## Enlaces Relacionados
- [[LMD]]
- [[Municipalidad En Tus Manos]]
- [[Auditoria-Infraestructura-Login-502-504]]
- [[Auditoria-Seguridad-srvadm01]]


### Hallazgos y Ajustes Adicionales de Apache / ModSecurity y Nginx Proxy (`2026-11-16` vía SSH `:8447`)

1. **Nginx Proxy & FastCGI Buffers (`/var/www/vhosts/system/municipalidadentusmanos.gob.do/conf/vhost_nginx.conf`)**:
   - En `proxy_error_log` se registró `upstream sent too big header while reading response header from upstream` durante `POST /wp-login.php` hacia `https://127.0.0.1:7081/wp-login.php`.
   - Se configuró en `vhost_nginx.conf`:
     ```nginx
     proxy_buffer_size 128k;
     proxy_buffers 8 256k;
     proxy_busy_buffers_size 256k;
     fastcgi_buffer_size 128k;
     fastcgi_buffers 8 256k;
     fastcgi_busy_buffers_size 256k;
     ```
2. **ModSecurity Response Body Limit (`/etc/apache2/plesk.conf.d/server.conf`, `vhost.conf`, `vhost_ssl.conf`)**:
   - En `error_log` se registró:
     `[security2:error] ModSecurity: Output filter: Response body too large (over limit of 1048576, total not specified). [hostname "municipalidadentusmanos.gob.do"] [uri "/wp-admin/index.php"]`
   - El HTML de `/wp-admin/index.php` pesa `1,269,595 bytes` (~1.27 MB), superando el límite de 1 MB de ModSecurity y provocando `[proxy_fcgi:error] (20014)Internal error: AH01075: Error dispatching request to : (passing brigade to output filters)` (`502 Bad Gateway`).
   - Se amplió `SecResponseBodyLimit` a **`52428800` (50 MB)** con `SecResponseBodyLimitAction ProcessPartial` y se reconfiguró el dominio con `plesk sbin httpdmng --reconfigure-domain municipalidadentusmanos.gob.do`.
3. **Llaves SSH Autorizadas en `/root/.ssh/authorized_keys`**:
   - Conexión directa verificada en `root@62.151.177.101` por el puerto **`8447`** (tanto con `lmd_server_key` RSA como con `id_ed25519_rpiclw` ED25519).


### 4. Corrección de Falso Positivo `403 Forbidden` en Fase 4 de COMODO WAF (`ModSecurity id:214620`)
- **Evidencia en `error_log` (`10:29:58`)**:
  ```text
  [security2:error] ModSecurity: Access denied with code 403 (phase 4). Pattern match "...call_user_func..." at RESPONSE_BODY. [file "/etc/apache2/modsecurity.d/rules/comodo_free/16_Outgoing_FilterPHP.conf"] [id "214620"] [msg "COMODO WAF: PHP source code leakage"] [uri "/wp-admin/index.php"]
  ```
- **Causa**: Al procesar el HTML saliente de `/wp-admin/index.php` (`1.25 MB`), el filtro saliente de COMODO WAF (`16_Outgoing_FilterPHP.conf`, regla `214620`) detectaba el texto `call_user_func` dentro del DOM del escritorio de WordPress y bloqueaba la salida con `403 Forbidden` (`phase 4`).
- **Solución Aplicada**: Se configuró `SecResponseBodyAccess Off` y `SecRuleRemoveById 214420 214620 214630 217800 214800 214940` en `vhost.conf`, `vhost_ssl.conf` y `/etc/apache2/plesk.conf.d/server.conf` (conservando activas todas las reglas de protección entrante en fases 1 y 2).
- **Verificación en Producción**:
  - `GET https://municipalidadentusmanos.gob.do/wp-admin/` ➔ **`HTTP 200 OK` en `1.742s`** (`1,254,684 bytes`).
  - `GET https://municipalidadentusmanos.gob.do/wp-admin/index.php` ➔ **`HTTP 200 OK` en `1.226s`**.
  - `GET https://municipalidadentusmanos.gob.do/wp-admin/themes.php` ➔ **`HTTP 200 OK` en `0.703s`**.

### 5. Implementación del Paquete 1 de Seguridad: Lista Blanca Cloudflare en `Fail2Ban` y Restauración de IP Real (`CF-Connecting-IP`) (`2026-11-16`)
- **Desbaneo y `ignoreip` en `/etc/fail2ban/jail.local`**:
  - Se desbaneó la IP de Cloudflare `172.68.175.30` en la jaula `plesk-modsecurity` (`Currently banned: 0`).
  - Se configuró `ignoreip` en `/etc/fail2ban/jail.local` (con respaldo en `/etc/fail2ban/jail.local.bak`) incluyendo los 15 rangos IPv4 y 7 rangos IPv6 oficiales de Cloudflare más la IP administrativa `179.52.208.33`.
- **Restauración de IP Real en Nginx (`/etc/nginx/conf.d/cloudflare_realip.conf`)**:
  - Se creó `/etc/nginx/conf.d/cloudflare_realip.conf` con `set_real_ip_from` para todos los CIDRs IPv4/IPv6 de Cloudflare, `real_ip_header CF-Connecting-IP;` y `real_ip_recursive on;`.
  - En combinación con `RemoteIPHeader X-Forwarded-For` de Apache (`plesk.conf.d/server.conf`), ahora tanto Nginx (`proxy_access_ssl_log`) como Apache/ModSecurity/WordPress (`access_ssl_log` y `error_log`) registran la IP real del visitante final (`179.52.208.33` / `2001:1308:29a7:6300:...`).

### 6. Implementación del Paquete 2 de Seguridad: Blindaje SSH, Fail2Ban Multi-Puerto, Grafana Local y Cierre de Puertos en Firewall (`2026-11-16`)
- **Deduplicación de `/root/.ssh/authorized_keys` y Hardening de `/etc/ssh/sshd_config`**:
  - Eliminada la entrada duplicada en `/root/.ssh/authorized_keys` (quedando 3 llaves únicas: `lmd_server_key`, `plesk-ssh-terminal` e `id_ed25519_rpiclw`, con permisos `0600`).
  - Configurado `/etc/ssh/sshd_config` (con respaldo en `/etc/ssh/sshd_config.bak`): `PermitRootLogin prohibit-password`, `PasswordAuthentication no`, `KbdInteractiveAuthentication no`, `ChallengeResponseAuthentication no`, `X11Forwarding no`, `MaxAuthTries 4`, `ClientAliveInterval 300`, `ClientAliveCountMax 2`, `LoginGraceTime 60`.
  - Verificado acceso simultáneo con ambas llaves (`lmd_server_key` e `id_ed25519_rpiclw`) en el puerto `8447`.
- **Protección de Puertos SSH (`22,8447,50022`) en `Fail2Ban`**:
  - Actualizada la jaula `[ssh]` en `/etc/fail2ban/jail.local` con `port = ssh,8447,50022` y `action = iptables-multiport[name=ssh, port="ssh,8447,50022", protocol=tcp]`.
- **Confinamiento de Grafana a Loopback (`127.0.0.1:3000`)**:
  - Actualizado `/etc/grafana/grafana.ini` (respaldo en `grafana.ini.bak`) con `http_addr = 127.0.0.1`. Verificado con `ss -tlnp`: `127.0.0.1:3000`.
- **Cierre de Puertos de Base de Datos, SMB y Poppassd en `iptables` / `ip6tables` y Plesk Firewall**:
  - Cerrados los puertos `3306` (MySQL), `5432` (PostgreSQL), `137/138/139/445` (Samba/NetBIOS) y `106` (Poppassd) tanto en las tablas activas (`iptables` e `ip6tables`) como en la base de datos de Plesk Firewall (`/usr/local/psa/var/modules/firewall/firewall.sqlite3` y `firewall-active.sh`).

### 7. Implementación del Modo Seguro (Paquetes 3 y 4 Pasivos) y Verificación de Agente Wazuh `LMD-SRVADM01` (`2026-11-16`)
- **Restricción de permisos en carpetas de respaldo fuera de `httpdocs`**:
  - `chmod 700` en `/var/www/vhosts/icamvirtual.edu.do/RESTORE` y `/var/www/vhosts/lmd.gob.do/Backup-Other-Plesk`.
  - `chmod 600` en `softsql.sql`, `archivo.tar` y `wp-config.php` dentro de `RESTORE`, y eliminación de archivos `.bak` temporales en `municipalidad/inc/`.
- **Bloqueo de descarga pública de `wp-content/debug.log`**:
  - `chmod 600` sobre `/var/www/vhosts/lmd.gob.do/httpdocs/wp-content/debug.log` y `/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/debug.log` (ambos devuelven ahora **`HTTP/2 403 Forbidden`** ante peticiones HTTP externas mientras PHP-FPM conserva permisos de escritura del propietario).
- **Ocultación de cabecera `x-powered-by: PHP/...` (`expose_php = Off`)**:
  - Configurado `expose_php = Off` en `/opt/plesk/php/{7.4,8.3,8.4}/etc/php.ini`, `/var/www/vhosts/system/*/etc/php.ini` y `conf/php.ini`, y recargados todos los pools `plesk-php*-fpm`.
- **Estado del Agente Wazuh (`LMD-SRVADM01`)**:
  - Servicio `wazuh-agent.service`: **`active`** (`status='connected'`, `last_keepalive='2026-11-16 16:32:56'`, `last_ack='2026-11-16 16:32:56'`).

### 8. Resolución de Error 403 Forbidden tras Renombrar Subdominio de Staging a Beta (`2026-11-17`)
- **Síntoma Reportado**: Al renombrar el subdominio de `staging` a `beta` (`https://beta.municipalidadentusmanos.gob.do/`), el acceso arrojaba:
  `Forbidden: You don't have permission to access this resource. Apache Server at beta.municipalidadentusmanos.gob.do Port 443`
- **Causas Raíz Identificadas**:
  1. **Desalineación de DocumentRoot en Plesk**: Al renombrar la suscripción/subdominio, el directorio físico en disco se renombró a `/var/www/vhosts/municipalidadentusmanos.gob.do/beta.municipalidadentusmanos.gob.do`, pero la directiva `DocumentRoot` en la configuración de Plesk permanecía apuntando a `/var/www/vhosts/municipalidadentusmanos.gob.do/staging.municipalidadentusmanos.gob.do` (ruta inexistente). Apache devolvía error `AH01276: Cannot serve directory ... No matching DirectoryIndex found, and server-generated directory index forbidden`.
  2. **Colisión de Autoloader en Drop-in `db.php` de Query Monitor**: El archivo `wp-content/db.php` era un enlace simbólico que apuntaba de forma cruzada hacia la ruta de producción (`/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/plugins/query-monitor/...`), generando colisión `PHP Fatal error: Cannot declare class ComposerAutoloaderInit... because the name is already in use`.
- **Acciones Aplicadas**:
  1. Actualización de raíz web del dominio con comando de Plesk:
     ```bash
     plesk bin site --update beta.municipalidadentusmanos.gob.do -www-root beta.municipalidadentusmanos.gob.do
     ```
  2. Corrección del enlace simbólico `db.php` hacia su propia instalación local de Query Monitor en beta:
     ```bash
     cd /var/www/vhosts/municipalidadentusmanos.gob.do/beta.municipalidadentusmanos.gob.do/wp-content
     ln -sf /var/www/vhosts/municipalidadentusmanos.gob.do/beta.municipalidadentusmanos.gob.do/wp-content/plugins/query-monitor/wp-content/db.php db.php
     ```
  3. Creación de enlace simbólico de seguridad para preservar retrocompatibilidad:
     ```bash
     ln -s beta.municipalidadentusmanos.gob.do /var/www/vhosts/municipalidadentusmanos.gob.do/staging.municipalidadentusmanos.gob.do
     ```
  4. Réplica de optimizaciones de Nginx, ModSecurity y PHP (`memory_limit = 512M`, `vhost_nginx.conf`, `vhost.conf`, `vhost_ssl.conf`) y reconfiguración con `plesk sbin httpdmng --reconfigure-domain beta.municipalidadentusmanos.gob.do`.
  5. Reinicio del pool `plesk-php82-fpm_beta.municipalidadentusmanos.gob.do_16.service`, Apache y Nginx.
- **Resultado Verificado**:
  - `GET https://beta.municipalidadentusmanos.gob.do/` ➔ **`HTTP/2 200 OK`**
  - `GET https://beta.municipalidadentusmanos.gob.do/wp-login.php` ➔ **`HTTP/2 200 OK`**
  - `GET https://beta.municipalidadentusmanos.gob.do/wp-json/municipalidades/v1` ➔ **`HTTP/2 200 OK`**
  - Acceso perimetral protegido por Cloudflare Zero Trust Access.


### 9. Diagnóstico de Acceso SSH y Cambio de Puerto Operativo (`2026-12-10`)
- **Síntoma**: Desde la IP administrativa actual **`200.88.228.227`** (distinta de la documentada `179.52.208.33`), `ssh -p 8447` devolvía `kex_exchange_identification: read: Connection reset by peer`; los puertos `22` y `50022` daban `Connection timed out`.
- **Causas Raíz**:
  1. **`22` / `50022` (timeout)**: bloqueados por el Firewall del Cloud Panel de IONOS para la IP nueva. Se autorizó `50022` para `200.88.228.227` en IONOS (`8447` ya estaba en *allow all*).
  2. **`8447` (reset)**: **ya no es SSH**. `/etc/ssh/sshd_config` (modificado `2026-11-16 18:07`) define `Port 22`, `Port 50022` y `Port 2222`; el puerto `8447` lo ocupa el **Plesk Installer** (`/opt/psa/admin/bin/autoinstaller --service-mode ... --web-interface`), que corta el handshake SSH. No es un bloqueo de `fail2ban` (jaulas `ssh` y `recidive` con `Currently banned: 0`) ni de `iptables`.
- **Estado verificado de `sshd -T`**: `port 22/50022/2222`, `permitrootlogin without-password`, `passwordauthentication no`, `kbdinteractiveauthentication no`, `maxauthtries 4`, `ssh-rsa` aceptado; `ssh.service` activo y `ssh.socket` inactivo.
- **Acceso operativo vigente**: puerto **`50022`** con `lmd_server_key` (`Accepted publickey for root from 200.88.228.227`). Alias local en `C:\Users\geboa\.ssh\config`:
  ```text
  Host lmd-srvadm01  →  root@62.151.177.101 -p 50022, IdentityFile lmd_server_key, PubkeyAcceptedAlgorithms +ssh-rsa
  ```
  Uso: `ssh lmd-srvadm01`.
- **Recomendaciones**: No usar `8447` para SSH (reservado por Plesk). Si la IP pública de administración vuelve a cambiar, autorizarla en el firewall de IONOS para `50022` y evaluar añadirla a `ignoreip` de `/etc/fail2ban/jail.local`. El puerto `2222` está en escucha pero no se probó desde el exterior.

### 10. Incidente: Pérdida de Conectividad de Salida y Caída de METM (`2026-12-10`)
- El servidor perdió toda conectividad saliente (DNS, HTTPS, ICMP) por causa externa al SO (IONOS). Los workers PHP de `municipalidadentusmanos.gob.do` quedaron colgados en resoluciones DNS y el sitio dejó de responder. La "memoria al 100 %" es *page cache* (falso positivo).
- Mitigación temporal y pendientes: [[Fix - caida-sitio-sin-salida-internet]]. El dominio corre **PHP 8.2** (`plesk-php82-fpm_municipalidadentusmanos.gob.do_13`), con `request_terminate_timeout = 60s` desde esta fecha.
- **Causa raíz y corrección (`2026-12-10 17:05`)**: tras un reinicio de red el `2026-12-09 06:26`, la IP privada `10.37.14.5` (alias `eth0:1`) quedó como origen de la ruta por defecto y no tiene salida. Corregido con `src 62.151.177.101` en la ruta por defecto, persistido en `/etc/network/interfaces` (`post-up` en `eth0:2`) y en `/etc/dhcp/dhclient-exit-hooks.d/zz-lmd-default-src`. **IPv4 del servidor**: `62.151.177.101` (DHCP), `10.37.14.5/18` (privada) y `74.208.87.249/32`. Firewall IONOS: política "Linux + Plesk + FTP + SSH" (solo filtra entrada).
- **Monitor de memoria IONOS (`2026-12-10`)**: la alerta "RAM al 100 %" venía de `/usr/lib/nagios-ngcs-plugins/check_mem_usage.pl` (agente NRPE de IONOS), que contaba la caché como memoria usada. Parcheado para usar `MemAvailable` (marcas `LMD 2026-12-10`, respaldo `/root/check_mem_usage.pl.bak-*`). Si IONOS reinstala su agente, el parche puede perderse.
- **Monitoreo NRPE puerto `5666` (`2026-12-10`)**: la política de IONOS solo lista `109.228.63.82`, pero el tráfico real de monitoreo llega desde **`74.208.141.82`** (~20 575 paquetes aceptados en `iptables` desde el `2026-12-09 06:26`); `109.228.63.82`, `212.227.218.82` y `82.223.45.131` tienen 0 paquetes. IONOS deja pasar su propia IP de monitoreo aunque no figure en la política. El monitoreo funciona; no se requiere cambio. `allowed_hosts` de NRPE incluye 6 IPs de IONOS (las 4 anteriores más `85.215.244.242` y `195.20.237.242`).

### 11. Pendiente SEC-11: PHP 7.4 en `lmd.gob.do`
- Plan propuesto (pendiente de aprobación del dueño): [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] — WordPress a PHP 8.4 y solo `/transparencia` (Joomla) en un pool PHP 7.4 del subdominio auxiliar `php74-transparencia.lmd.gob.do` (sin DNS público; no eliminarlo ni cambiar su handler una vez desplegado). Subdominios de prueba `phpstg` / `phpstg74` pendientes de limpieza tras la Fase 0.
- Evidencia: [[Inventario - transparencia PHP 74]] y [[PoC - transparencia en PHP 74 con dominio en PHP 84]] (pruebas en `phpstg.lmd.gob.do`, 2026-12-10).

### icam.lmd.gob.do (2026-12-11)
- A petición del dueño se eliminó el `.htaccess` roto (`</IfModule>` sin pareja, del 2026-10-06) que daba 500. Copia en `/root/backups-icam-htaccess/htaccess-icam-20261006`. El docroot solo contiene `.well-known` (no hay WordPress instalado): ahora responde 403. El nombre no resuelve en DNS público. Visto en la revisión de la Fase 1 de [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]].
