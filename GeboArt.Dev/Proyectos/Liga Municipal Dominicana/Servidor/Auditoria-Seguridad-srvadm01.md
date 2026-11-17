---
tags:
  - auditoria-seguridad
  - servidor
  - lmd
  - plesk
  - hardening
  - ubuntu-24-04
  - devsecops
proyecto: "[[Liga Municipal Dominicana]]"
fecha: 2026-11-16
rol: backend-dev
---

# 🛡️ Auditoría Integral de Seguridad del Servidor de Producción — `srvadm01.lmd.gob.do` (`62.151.177.101`)

- **Servidor**: `srvadm01.lmd.gob.do` (`62.151.177.101` / `74.208.87.249` / `2607:f1c0:1800:1d::1`)
- **Sistema Operativo**: Ubuntu 24.04.5 LTS (`GNU/Linux 6.8.0-149-generic x86_64`)
- **Panel de Gestión**: Plesk Obsidian Linux (`sw-cp-serverd`)
- **Modalidad de Auditoría**: **100% Solo Lectura (Diagnóstico Empírico sin Mutaciones)**
- **Documento Padre**: [[Servidor - srvadm01 (LMD)]]

---

## 📊 Matriz Ejecutiva de Riesgos Detectados

| ID | Severidad | Capa | Hallazgo Verificado en Vivo | Impacto Potencial |
|---|---|---|---|---|
| **SEC-01** | ✅ **[IMPLEMENTADO]** | Red / WAF | **Restauración de IP Real de Cloudflare (`CF-Connecting-IP`) y Lista Blanca en `Fail2Ban` (`ignoreip`)**: Se desbaneó `172.68.175.30`, se agregaron los 22 rangos oficiales IPv4/IPv6 de Cloudflare + `179.52.208.33` a `ignoreip` en `/etc/fail2ban/jail.local` y se creó `/etc/nginx/conf.d/cloudflare_realip.conf` (`set_real_ip_from` + `real_ip_header CF-Connecting-IP; real_ip_recursive on;`). Verificado en `access_ssl_log` que ahora registra la IP real del visitante (`179.52.208.33` y `2001:1308:...`). | Eliminado el riesgo de que Fail2Ban bloquee nodos edge de Cloudflare y habilitado el baneo selectivo de IPs reales de atacantes. |
| **SEC-02** | ✅ **[IMPLEMENTADO]** | SSH (`sshd`) | **Blindaje de `/etc/ssh/sshd_config` + Jaula `[ssh]` de Fail2Ban en `22,8447,50022`**: Se deduplicó `/root/.ssh/authorized_keys` (3 llaves únicas, `0600`), se configuró `PermitRootLogin prohibit-password`, `PasswordAuthentication no`, `KbdInteractiveAuthentication no`, `X11Forwarding no`, `MaxAuthTries 4`, `ClientAliveInterval 300`, `ClientAliveCountMax 2`, `LoginGraceTime 60`, y se actualizó `[ssh]` en `/etc/fail2ban/jail.local` con `action = iptables-multiport[name=ssh, port="ssh,8447,50022", protocol=tcp]`. | Eliminados los ataques de fuerza bruta por contraseña contra `root` y protegidos los 3 puertos SSH por Fail2Ban. |
| **SEC-03** | ✅ **[IMPLEMENTADO]** | Firewall (`iptables` / `ip6tables`) | **Cierre de Puertos Sensibles (`3306`, `5432`, `137:139`, `445`, `106`) y Confinamiento de Grafana (`127.0.0.1:3000`)**: Se cerraron en `iptables`, `ip6tables`, `firewall-active.sh` y `firewall.sqlite3` de Plesk las reglas `ACCEPT` hacia `3306` (MySQL), `5432` (PostgreSQL), `137/138/139/445` (SMB/NetBIOS) y `106` (Poppassd), y se configuró Grafana con `http_addr = 127.0.0.1` (`127.0.0.1:3000`). | Superficie de ataque de red reducida al mínimo indispensable sin afectar Plesk, Web, Correo ni Monitoreo. |
| **SEC-04** | ✅ **[IMPLEMENTADO]** | Vhosts / Backups | **Permisos restringidos en Backups (`0700`/`0600`) y Protección HTTP de `wp-content/debug.log` (`403 Forbidden`)**: Se aplicó `chmod 700` a `/var/www/vhosts/icamvirtual.edu.do/RESTORE` y `/var/www/vhosts/lmd.gob.do/Backup-Other-Plesk`, `chmod 600` a `softsql.sql`, `archivo.tar` y `wp-config.php` de `RESTORE`, se eliminaron los `.bak` de `municipalidad/inc/`, y se aplicó `chmod 600` a `wp-content/debug.log` en `lmd.gob.do` y `municipalidadentusmanos.gob.do` (verificado `HTTP/2 403 Forbidden` ante peticiones externas). | Eliminada la descarga pública de `debug.log` y el acceso no autorizado a volcados SQL sin afectar la escritura de PHP-FPM. |
| **SEC-05** | 🟠 **ALTA** | DNS (`named` / BIND9) | **Servidor DNS BIND9 (`named`) escuchando en todas las IPs públicas (`62.151.177.101:53`, `74.208.87.249:53`, IPv6 `:53`)** y abierto en `iptables`/`ip6tables` cuando los dominios usan los DNS de Cloudflare. | Vector de ataques de amplificación DNS o enumeración de zonas si no se utiliza como DNS autoritativo público. |
| **SEC-06** | ✅ **[MODO SEGURO]** | PHP-FPM / Apache | **Ocultación de `x-powered-by: PHP/...` (`expose_php = Off`)**: Se configuró `expose_php = Off` en `/opt/plesk/php/{7.4,8.3,8.4}/etc/php.ini`, `/var/www/vhosts/system/*/etc/php.ini` y `conf/php.ini`, recargando todos los pools PHP-FPM sin afectar `disable_functions` ni `open_basedir`. | Eliminada la exposición de versión exacta de PHP en cabeceras HTTP manteniendo 100% de compatibilidad con plugins WordPress/Joomla y Wazuh Agent (`LMD-SRVADM01`). |
| **SEC-07** | 🟡 **MEDIA** | Kernel (`sysctl`) | **`net.ipv4.conf.all.accept_redirects = 1`** y **`net.ipv4.conf.all.send_redirects = 1`** habilitados en el kernel. | Susceptibilidad a manipulación de tablas de enrutamiento mediante paquetes ICMP Redirect maliciosos. |
| **SEC-08** | 🟡 **MEDIA** | MariaDB / Cuentas | **12 cuentas en `mysql.user` usando el plugin legacy `mysql_native_password`** y el usuario de sistema `postgres` con shell interactivo `/bin/bash` en `/etc/passwd`. | Menor resistencia criptográfica de hashes internos e innecesaria capacidad de login interactivo para demonios. |

---

## 🔍 Análisis Detallado por Capa (Evidencia Empírica)

### Capa 1: Acceso SSH y Autenticación (`/etc/ssh/sshd_config` y `/root/.ssh/authorized_keys`)

1. **Configuración efectiva de `sshd -T`**:
   ```text
   port 22
   port 50022
   port 8447
   permitrootlogin yes
   pubkeyauthentication yes
   passwordauthentication yes
   maxauthtries 6
   clientaliveinterval 0
   x11forwarding yes
   allowtcpforwarding yes
   ```
   - **Diagnóstico**:
     - `permitrootlogin yes` + `passwordauthentication yes` permite que cualquier atacante intente adivinar la contraseña de `root` por fuerza bruta. Debe cambiarse a **`PermitRootLogin prohibit-password`** y **`PasswordAuthentication no`** (dado que ya funcionan las llaves SSH y además tienes la consola de rescate SOL de IONOS y la terminal web de Plesk).
     - `x11forwarding yes` y `clientaliveinterval 0` (sin timeout de sesiones colgadas) son innecesarios en un servidor web dedicado.
2. **Llaves autorizadas en `/root/.ssh/authorized_keys`**:
   - Actualmente hay **4 llaves**:
     - Línea 1 y Línea 3: La misma llave `ssh-rsa AAAAB3NzaC1yc2E...` está **duplicada dos veces** sin comentario.
     - Línea 2: `ssh-rsa ... plesk-ssh-terminal` (usada internamente por la extensión SSH Terminal de Plesk).
     - Línea 4: `ssh-ed25519 ... admin-openclaw@rpi3`.
3. **Usuarios con shell en `/etc/passwd`**:
   - `root:0:/root:/bin/bash`
   - `postgres:114:/var/lib/postgresql:/bin/bash`
   - `observatoriomunicipa_cojl2lgid8d:10001:/var/www/vhosts/observatoriomunicipal.gob.do:/opt/psa/bin/chrootsh`
   - `icam.lmd.gob.do_urkr14ci9vb:10002:/var/www/vhosts/icam.lmd.gob.do:/opt/psa/bin/chrootsh`

---

### Capa 2: Superficie de Red, Firewall (`iptables` / `ip6tables`) y `Fail2Ban`

1. **Hallazgo Crítico en `Fail2Ban`: ¡Está baneando IPs de Cloudflare!**:
   - Al consultar `fail2ban-client status plesk-modsecurity`, la IP actualmente baneada es:
     ```text
     Currently banned: 1
     Banned IP list: 172.68.175.30
     ```
   - **`172.68.175.30` pertenece al rango oficial `172.64.0.0/13` de Cloudflare**.
   - **¿Por qué ocurre esto?**: Cuando un visitante detrás de Cloudflare hace una petición que activa una regla de ModSecurity o falla el login en WordPress, Apache/Nginx registra la IP del proxy de Cloudflare (`172.68.*`, `104.22.*`, `162.158.*`) o Fail2Ban lee el log sin `ignoreip` para los rangos de Cloudflare. Si Fail2Ban banea una IP de Cloudflare en `iptables` (`f2b-plesk-modsecurity` o `f2b-recidive`), **todos los usuarios de República Dominicana que entren por ese nodo de Cloudflare reciben `522 Connection Timed Out` o `502 Bad Gateway`**.
2. **Puertos escuchando en todas las interfaces (`0.0.0.0` / `::`) según `ss -tulpn`**:
   - `*:3000` (**Grafana**): Escuchando en todas las interfaces (`*:3000`), aunque actualmente protegido por el `DROP` final de `iptables` (debería hacer bind exclusivamente a `127.0.0.1:3000` en `/etc/grafana/grafana.ini`).
   - `0.0.0.0:111` / `[::]:111` (**`rpcbind`**): Servicio RPC activo e innecesario en un servidor web público.
   - `*:21` (**FTP vía `xinetd`**) y `*:106` (**`poppassd` vía `xinetd`**): Protocolos legacy en texto plano abiertos en `iptables` (reglas #21 y #30).
   - `62.151.177.101:53` y `74.208.87.249:53` (**`named` / BIND9**): Abierto a todo el mundo en TCP/UDP 53.
   - `0.0.0.0:8443` y `0.0.0.0:8880` (**Panel Plesk**): Expuesto a cualquier IP en Internet.
3. **Puertos peligrosamente abiertos en `iptables` e `ip6tables`**:
   - Regla #31 (`tcp dpt:3306` MySQL), Regla #32 (`tcp dpt:5432` PostgreSQL), Reglas #33-#36 (`137, 138, 139, 445` Samba/SMB) están en `ACCEPT` para `0.0.0.0/0` y `::/0`. Deben cerrarse de inmediato en el Firewall de Plesk.

---

### Capa 3: Sistema Operativo, Kernel (`sysctl`) y Actualizaciones (`Ubuntu 24.04.5 LTS`)

1. **Estado de Parches (`apt list --upgradable`)**:
   - `unattended-upgrades` está **`enabled`**.
   - Solo hay **5 paquetes pendientes de actualización**: `distro-info`, `galera-4` (`26.4.27`), `linux-firmware`, `python3-distro-info`, `snapd` (`2.78`).
2. **Parámetros `sysctl` de Red y Kernel**:
   - `kernel.randomize_va_space = 2` (ASLR completo: ✅ Correcto).
   - `net.ipv4.tcp_syncookies = 1` (Protección SYN Flood: ✅ Correcto).
   - `net.ipv4.icmp_echo_ignore_broadcasts = 1` (Protección Smurf: ✅ Correcto).
   - ⚠️ **`net.ipv4.conf.all.accept_redirects = 1`** y **`net.ipv4.conf.all.send_redirects = 1`**: Deben establecerse en **`0`** para impedir ataques de redirección ICMP.
3. **Cronjobs de Dominios (`/var/spool/cron/crontabs/`)**:
   - En el crontab de `lmd.gob.do_nuw51poyb7p` se ejecuta cada 5 minutos:
     `/opt/plesk/php/7.4/bin/php -f 'httpdocs/wp-cron.php'` (verifica si `lmd.gob.do` sigue usando PHP 7.4 o una versión superior para alinear el binario CLI del cron).

---

### Capa 4: Servidores Web (Nginx / Apache), ModSecurity y PHP 8.4

1. **Fuga de Versiones en Cabeceras HTTP (`Information Disclosure`)**:
   - Actualmente cada respuesta de `municipalidadentusmanos.gob.do` emite:
     ```http
     x-powered-by: PHP/8.4.27
     x-powered-by: PleskLin
     ```
   - En `/etc/apache2/conf-enabled/security.conf` está activo `ServerTokens OS` y `ServerSignature On` (deben ser `ServerTokens Prod` y `ServerSignature Off`).
   - En PHP 8.4 está activo `expose_php = On` (debe ser `expose_php = Off`).
2. **Directivas de Aislamiento en PHP 8.4 (`php -i`)**:
   - `disable_functions => no value` (ninguna función peligrosa deshabilitada).
   - `session.cookie_httponly => Off` y `session.cookie_secure => Off` a nivel global de `php.ini`.
3. **Cabeceras de Seguridad HTTP en el Origen**:
   - En la portada (`/`) faltan `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` y `Strict-Transport-Security: max-age=31536000; includeSubDomains` (actualmente Cloudflare inyecta `Strict-Transport-Security: max-age=0`, lo cual desactiva HSTS en los navegadores).
4. **Protección de `xmlrpc.php`**:
   - ✅ **Verificado Positivo**: Al probar `POST /xmlrpc.php`, Nginx bloquea la petición con **`HTTP/2 403 Forbidden`** (protegido contra ataques de amplificación de fuerza bruta XML-RPC).

---

### Capa 5: Base de Datos (MariaDB) y Vhosts WordPress / Joomla

1. **MariaDB (`127.0.0.1:3306`)**:
   - ✅ Escucha únicamente en `127.0.0.1:3306` (no expuesta a red externa a nivel de socket).
   - Todas las cuentas tienen contraseña (`empty_pass = 0` salvo `mariadb.sys` bloqueado por sistema).
2. **Auditoría de los 5 Dominios Alojados en `/var/www/vhosts/`**:
   - **`municipalidadentusmanos.gob.do`**:
     - `wp-config.php` tiene permisos seguros `-rw-------` (`0600`) y `define('DISALLOW_FILE_EDIT', true);`.
     - ⚠️ Existe `/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/debug.log` (`111 KB`, permisos `-rw-r--r--` accesible vía URL pública) y los archivos `.bak` creados hoy en `wp-content/themes/municipalidad/inc/*.bak`.
   - **`lmd.gob.do`**:
     - `wp-config.php` tiene permisos `-rw-------` (`0600`) y `define('DISALLOW_FILE_EDIT', true);`.
     - ⚠️ Tiene `define('WP_DEBUG_LOG', true);` y un archivo `/var/www/vhosts/lmd.gob.do/httpdocs/wp-content/debug.log` de **`596 KB`** con permisos `-rw-r--r--` (descargable públicamente en `https://lmd.gob.do/wp-content/debug.log`).
     - Existe una carpeta `/var/www/vhosts/lmd.gob.do/Backup-Other-Plesk` de **`2.3 GB`**.
   - **`icamvirtual.edu.do`**:
     - `httpdocs/wp-config.php` tiene permisos `-rw-------` (`0600`) y `DISALLOW_FILE_EDIT = true`.
     - 🔴 **Riesgo Alto**: Existe `/var/www/vhosts/icamvirtual.edu.do/RESTORE` (`2.4 GB`) con permisos `0755` (`drwxr-xr-x`) que contiene un `wp-config.php` legible por otros (`-rw-r--r--`), un volcado completo de base de datos `softsql.sql` (`11.1 MB`, `-rw-r--r--`) y `archivo.tar` (`424.8 MB`, `-rw-rw-r--`).

---

## 🛠️ Plan de Remediación Recomendado (Para Aprobación del Usuario)

Si decides implementarlo, te sugiero hacerlo en **4 fases seguras** (sin riesgo de corte de servicio):

### ✅ Fase 1 [IMPLEMENTADO - 2026-11-16]: Evitar que Fail2Ban bloquee a Cloudflare + Restaurar IP Real del Visitante (Prioridad #1)
1. **Desbaneada la IP de Cloudflare `172.68.175.30` y agregados los 22 CIDRs oficiales de Cloudflare a `ignoreip` en `/etc/fail2ban/jail.local`**:
   - Verificado con `fail2ban-client status plesk-modsecurity` (`Currently banned: 0`) y `fail2ban-client get plesk-modsecurity ignoreip`.
2. **Habilitado `set_real_ip_from` + `real_ip_header CF-Connecting-IP` en Nginx (`/etc/nginx/conf.d/cloudflare_realip.conf`)**:
   - Validado con `nginx -t` y `systemctl reload nginx`.
   - Verificado en `/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/access_ssl_log` que tanto IPv4 (`179.52.208.33`) como IPv6 (`2001:1308:29a7:6300:...`) se registran con la IP real del cliente final y no con la IP del nodo de Cloudflare.

### ✅ Fase 2 [IMPLEMENTADO - 2026-11-16]: Hardening de SSH y Cierre de Puertos Innecesarios en Firewall
1. **Endurecido `/etc/ssh/sshd_config` y `/root/.ssh/authorized_keys`**:
   - Eliminada la llave duplicada en `/root/.ssh/authorized_keys` (`chmod 700 /root/.ssh`, `chmod 600 /root/.ssh/authorized_keys`).
   - Configurado `PermitRootLogin prohibit-password`, `PasswordAuthentication no`, `KbdInteractiveAuthentication no`, `ChallengeResponseAuthentication no`, `X11Forwarding no`, `MaxAuthTries 4`, `ClientAliveInterval 300`, `ClientAliveCountMax 2`, `LoginGraceTime 60`.
   - Verificado acceso sin interrupción tanto con `lmd_server_key` (`ssh-rsa`) como con `id_ed25519_rpiclw` (`ssh-ed25519`) en el puerto `8447`.
   - Configurada la jaula `[ssh]` en `/etc/fail2ban/jail.local` con `port = ssh,8447,50022` y `action = iptables-multiport[name=ssh, port="ssh,8447,50022", protocol=tcp]`.
2. **Cerrados puertos innecesarios en `iptables` / `ip6tables`, Plesk Firewall y Grafana**:
   - Eliminadas las reglas `ACCEPT` de `3306` (MySQL), `5432` (PostgreSQL), `137:139`, `445` (Samba/SMB) y `106` (Poppassd) tanto en caliente (`iptables` / `ip6tables`) como de forma persistente en `/usr/local/psa/var/modules/firewall/firewall-active.sh` y `firewall.sqlite3`.
   - Configurado Grafana (`/etc/grafana/grafana.ini`) con `http_addr = 127.0.0.1` y verificado con `ss -tlnp | grep 3000` (`LISTEN 127.0.0.1:3000`).

### ✅ Fase 3 y 4 en Modo Seguro [IMPLEMENTADO - 2026-11-16]: Higiene de Permisos en Backups, Bloqueo Público de `debug.log` y `expose_php = Off`
1. **Permisos restringidos en backups fuera de `httpdocs`**:
   - Aplicado `chmod 700` a `/var/www/vhosts/icamvirtual.edu.do/RESTORE` (`drwx------`) y `/var/www/vhosts/lmd.gob.do/Backup-Other-Plesk` (`drwx------`).
   - Aplicado `chmod 600` (`-rw-------`) a `softsql.sql`, `archivo.tar` y `wp-config.php` dentro de `RESTORE`.
   - Eliminados los archivos temporales `.bak` en `/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/themes/municipalidad/inc/*.bak`.
2. **Protección contra descarga pública HTTP de `wp-content/debug.log`**:
   - Aplicado `chmod 600` sobre `/var/www/vhosts/lmd.gob.do/httpdocs/wp-content/debug.log` y `/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/debug.log` manteniendo sus propietarios de suscripción Plesk (el pool PHP-FPM sigue escribiendo, mientras que Nginx devuelve **`HTTP/2 403 Forbidden`** a cualquier intento de descarga externa).
3. **Ocultación de versión de PHP (`expose_php = Off`)**:
   - Configurado `expose_php = Off` en `/opt/plesk/php/{7.4,8.3,8.4}/etc/php.ini`, `/var/www/vhosts/system/*/etc/php.ini` y `conf/php.ini`, recargando todos los servicios `plesk-php*-fpm`.
4. **Verificación de Agente Wazuh (`LMD-SRVADM01`)**:
   - Servicio `wazuh-agent` verificado **`active`** y `/var/ossec/var/run/wazuh-agentd.state` reportando `status='connected'`, `last_keepalive='2026-11-16 16:34:56'`, `last_ack='2026-11-16 16:34:56'`. Verificado 0% de interferencia y funcionamiento continuo ininterrumpido.
