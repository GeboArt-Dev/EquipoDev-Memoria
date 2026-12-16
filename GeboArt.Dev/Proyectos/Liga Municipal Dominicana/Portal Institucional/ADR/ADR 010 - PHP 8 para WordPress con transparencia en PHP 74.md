---
tags: [portal-institucional-lmd, adr]
estado: Aceptado — estrategia elegida por el dueño (2026-12-10); ejecución en producción pendiente de autorización
fecha: 2026-12-10
rol: architect
ambito: servidor srvadm01 / lmd.gob.do (infraestructura, sin cambios de código del tema)
hallazgo: SEC-11
---
# ADR 010 - PHP 8 para WordPress con /transparencia en PHP 7.4

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Cuenta: [[Proyectos/Liga Municipal Dominicana/LMD|LMD]] · Servidor: [[Servidor - srvadm01 (LMD)]] · Auditoría: [[Auditoria-Seguridad-srvadm01]] (SEC-11 y "Restricción aceptada: PHP 7.4")

**Estado:** Aceptado por el dueño el 2026-12-10 como estrategia (opción (d) de [[Analisis - migrar transparencia a WordPress]]). La ejecución de cada fase en producción requiere autorización explícita del dueño con su ventana. Code review ronda 1: CAMBIOS REQUERIDOS (B-1, M-1 a M-6, m-1 a m-10), resueltos en esta versión (ver "Historial de revisión"). Ninguna acción de este ADR se ha ejecutado en producción.

**Diagnóstico.** `[Seguro]` `lmd.gob.do` (WordPress 7.1.5) corre en PHP 7.4.33 (sin parches de seguridad desde noviembre de 2022) únicamente porque el Joomla 3.10.10 de `/transparencia` (carpeta real `httpdocs/transparencia`, 7.1 GB) da errores fatales en PHP 8 (constantes sin comillas y `count()` sobre no contables en la plantilla `portalxtransparencia`, K2 2.28, phocadownload). `[Seguro]` La prueba de concepto del 2026-12-10 en `phpstg.lmd.gob.do` / `phpstg74.lmd.gob.do` (dos rondas) demostró que un mismo host puede servir la raíz en PHP 8.4 y solo `/transparencia/` en un pool PHP 7.4, sin cambiar la URL, conservando las reglas de seguridad de WP Toolkit y con configuración persistente en los archivos `vhost_*.conf` gestionados por Plesk. `[Probable]` Aplicar ese patrón a `lmd.gob.do` saca a WordPress de PHP 7.4 con riesgo bajo y reversible en minutos; el PHP 7.4 residual queda confinado a `/transparencia` hasta su migración definitiva (sección 9).

**Pre-flight de memoria.** `[Seguro]` Consultados `Aprendizajes/Hipotesis-Validadas.md` (METM), las carpetas `Decisiones/` y `Aprendizaje/` del proyecto y la auditoría del servidor. Ningún patrón invalidado coincide con esta solución. La propia auditoría ("Decisiones del dueño 2026-12-10") ya apuntaba a esta vía: "pasar el dominio a PHP 8.x y enviar solo los `.php` de `/transparencia` a un pool PHP 7.4 mediante un `SetHandler` por directorio o un `location` de Nginx, manteniendo la URL".

**Fuentes.** Inventario de solo lectura de `/transparencia` y PoC ejecutada el 2026-12-10, rondas 1 y 2 (notas de sesión fuera del vault; su contenido esencial queda transcrito en las secciones 3 y 6 de este ADR).

---

## 1. Contexto, problema y restricciones

### 1.1 Problema (SEC-11)
- `[Seguro]` Hallazgo **SEC-11 (Alta)**: `lmd.gob.do` usa el handler `plesk-php74-fpm-dedicated` (servicio `plesk-php74-fpm_lmd.gob.do_1.service`, socket `/var/www/vhosts/system/lmd.gob.do/php-fpm.sock`) y su cron `wp-cron.php` invoca `/opt/plesk/php/7.4/bin/php`.
- `[Seguro]` Hoy un único pool atiende WordPress y Joomla. nginx sirve **todo** `.php` directamente por `fastcgi_pass` (`location ~ \.php(/.*)?`); Apache solo recibe lo no-PHP y las reescrituras `.htaccess`.
- `[Seguro]` El dueño aceptó temporalmente la restricción el 2026-12-10 ("Restricción aceptada: PHP 7.4") porque migrar el dominio deja `/transparencia` inaccesible.

### 1.2 Restricciones
| ID | Restricción | Origen |
|---|---|---|
| R1 | La URL pública debe seguir siendo exactamente `https://lmd.gob.do/transparencia` (y sus subrutas, incluidas `index.php/...` con PATH_INFO, porque `sef_rewrite = 0`). | Dueño |
| R2 | No modificar archivos ni rutas del Joomla (certificación NORTIC A3 vigente hasta `2027-04-01`). | [[ADR 009 - paginas-internas-faltantes]] §1.2 |
| R3 | Cloudflare delante; HTTPS se deduce de `X-Forwarded-Proto` en el `.htaccess` raíz. Sin cambios en Cloudflare ni en ModSecurity. | Inventario |
| R4 | Solución gestionada por Plesk Obsidian 18.0.82 (que sobreviva a `httpdmng --reconfigure`, cambios de handler y actualizaciones). | Operación |
| R5 | Gobernanza Nivel 3: cada fase que muta producción requiere aprobación expresa del dueño. Coste: $0. | Protocolo global |
| R6 | Cero secretos en este documento (contraseñas de BD se generan y se inyectan sin imprimirse). | Seguridad |
| R7 | El PHP de `/transparencia` no puede perder ninguna de las protecciones que hoy le aplican las reglas de WP Toolkit del `nginx.conf` de producción. | Code review B-1 |

---

## 2. Opciones evaluadas

| Opción | Descripción | Veredicto | Justificación |
|---|---|---|---|
| **(a)** | Solo Apache: `<Directory transparencia>` con `SetHandler` al socket 7.4 | **Insuficiente** | `[Seguro]` nginx ejecuta los `.php` directamente contra el socket del dominio; Apache solo vería las URLs SEF y los directorios. `index.php` y `index.php/...` seguirían en el PHP del dominio. Además mod_proxy_lock de Plesk rechaza un socket distinto sin `ProxyLockSocket` propio (PoC, problema 2). |
| **(b)** | nginx `location ^~ /transparencia/` (con las reglas de WP Toolkit replicadas, `location .php` anidado al socket 7.4 y `proxy_pass` a Apache) + Apache `<Directory transparencia>` con `ProxyLockSocket` y `SetHandler` al socket 7.4; pool 7.4 aportado por un **subdominio auxiliar gestionado por Plesk** | **ELEGIDA** | `[Seguro]` Probado de extremo a extremo en la PoC (rondas 1 y 2, nginx y Apache directo), persistente tras `--reconfigure-domain` y tras cambiar el handler del sitio que enruta (8.4 → 8.2 → 8.4). `[Seguro]` Plesk crea, arranca y mantiene el servicio systemd y el socket del pool 7.4. |
| **(c)** | Servicio systemd PHP-FPM 7.4 creado a mano (pool propio fuera de Plesk) | Descartada | `[Probable]` No lo gestiona Plesk: no se regenera ni se actualiza con los paquetes de Plesk, puede perderse o quedar inconsistente en actualizaciones, `PrivateTmp=true` de las unidades de Plesk complica rutas temporales compartidas, y no aparece en el panel (riesgo operativo de "pool fantasma"). |
| **(d)** | Mover transparencia a un subdominio separado (p. ej. `transparencia.lmd.gob.do`) | Descartada | `[Seguro]` Incumple R1 (la URL debe quedar igual). Ya se intentó y el dueño lo rechazó (auditoría, "Decisiones del dueño"). |
| **(e)** | Actualizar Joomla a 4/5 o portar transparencia a WordPress | **Solución definitiva a medio plazo** | `[Seguro]` Joomla 3.10 está sin soporte desde el 2023-08-17 y K2 no tiene versión para Joomla 4/5. `[Probable]` Requiere migrar contenido K2, rehacer la plantilla y coordinar con la recertificación NORTIC A3 (R2); no cabe en una intervención de infraestructura. Ver sección 9. |
| **(f)** | Mantener PHP 7.4 en todo el dominio | Estado actual (no recomendado) | `[Seguro]` Deja WordPress 7.1.5, 27 plugins y Elementor sobre un runtime sin parches. `[Probable]` El riesgo crece con cada CVE de PHP 7.4 sin corregir y con plugins que abandonan 7.4. |

`[Grounding Memoria]`: Se descarta la alternativa (d) debido a la decisión registrada en [[Auditoria-Seguridad-srvadm01]] el 2026-12-10 (la URL de transparencia debe mantenerse en `lmd.gob.do/transparencia`).

---

## 3. Decisión y diseño

### 3.1 Decisión
Se adopta la **opción (b)**:
1. Subdominio auxiliar **`php74-transparencia.lmd.gob.do`** dentro de la suscripción `lmd.gob.do`, con handler `plesk-php74-fpm-dedicated`, **sin DNS público** (Cloudflare es autoritativo; la zona local de Plesk es irrelevante). Su única función es aportar un pool PHP-FPM 7.4 gestionado por Plesk; su socket es `/var/www/vhosts/system/php74-transparencia.lmd.gob.do/php-fpm.sock`.
2. `lmd.gob.do` pasa a **`plesk-php84-fpm-dedicated`**.
3. `vhost_nginx.conf` y `vhost_ssl.conf` de `lmd.gob.do` (hoy vacíos, 1 byte) envían todo `/transparencia/` al pool 7.4 (nginx para `.php`, Apache para SEF, directorios y `.htaccess`), con las reglas de seguridad de WP Toolkit replicadas dentro del bloque de nginx.

### 3.2 Desviación respecto del encargo: docroot del subdominio auxiliar
El encargo sugería docroot `httpdocs/transparencia`. **Se decide un docroot propio y vacío (`/var/www/vhosts/lmd.gob.do/php74-transparencia.lmd.gob.do`, creado con `-empty-document-root true`)** por tres motivos:
- `[Seguro]` Al crear un subdominio, Plesk deposita un `index.html` por defecto en su docroot (ocurrió en la PoC). En `httpdocs/transparencia` ese archivo tendría prioridad sobre `index.php` (`DirectoryIndex "index.html" ... "index.php"`) y **rompería la portada de transparencia en producción** al instante.
- `[Probable]` Al eliminar un subdominio (rollback o limpieza), Plesk puede borrar su docroot; con `httpdocs/transparencia` se arriesgaría el borrado del Joomla (7.1 GB). La propia PoC dejó esta duda abierta ("si Plesk deja el docroot").
- `[Seguro]` El docroot del subdominio auxiliar no interviene en la ejecución: `SCRIPT_FILENAME` lo construye nginx (`include fastcgi.conf` → `$document_root` del server `lmd.gob.do`) o Apache (DocumentRoot del vhost `lmd.gob.do`). Así lo mostró la PoC (SCRIPT_NAME `/transparencia/index.php` resuelto desde el vhost que enruta).
- `[Probable]` Esta variante no se probó literalmente en la PoC (allí el docroot estaba anidado); la Fase 0 incluye su verificación en staging cambiando el docroot de `phpstg74`.
- `[Seguro]` El subdominio hereda al crearse los ajustes PHP personalizados del dominio (comprobado en `phpstg74`). Por eso se crea en Fase 1, con el dominio aún en sus valores actuales, y se verifican `open_basedir` y `upload_tmp_dir` del pool auxiliar tras crearlo y de nuevo tras la Fase 3.

### 3.3 Versión de PHP del dominio: 8.4 (alternativas 8.3 y 8.2)
- `[Seguro]` Soporte de seguridad de PHP: 8.2 hasta el **31-12-2026** (dentro de tres semanas), 8.3 hasta el 31-12-2027, 8.4 hasta el 31-12-2028. Elegir 8.2 obligaría a repetir la migración en enero.
- `[Seguro]` Lint de 8263 `.php` (plugins, `whitehall`, mu-plugins): 0 errores de sintaxis en 8.4 y en 8.2; 1 aviso (`Merlin_Logger::__wakeup()` en la importación demo de `whitehall`, no se ejecuta en producción). 0 dependencias ionCube.
- Regla de decisión: **8.4** si la Fase 0 pasa. Si un plugin crítico falla en 8.4 y no tiene actualización, usar **8.3** (habilitar antes `plesk-php83-fpm-dedicated`, hoy deshabilitado en el panel). **8.2 solo como paso temporal** con fecha de salida, nunca como destino.

### 3.4 Diagrama de enrutado

```mermaid
flowchart LR
  CF[Cloudflare] -->|HTTPS 443| NG[nginx server lmd.gob.do]
  NG -->|"= /transparencia → 301 /transparencia/?args"| CF
  NG -->|"^~ /transparencia/ + reglas WP Toolkit replicadas"| DENY[403]
  NG -->|"^~ /transparencia/ + .php(/.*)?"| P74[(Pool PHP 7.4<br/>php74-transparencia.lmd.gob.do)]
  NG -->|"^~ /transparencia/ resto (SEF, estáticos, dirs)"| AP[Apache :7081]
  AP -->|"&lt;Directory httpdocs/transparencia&gt; .php"| P74
  NG -->|"~ \.php(/.*)? (WordPress)"| P84[(Pool PHP 8.4<br/>lmd.gob.do)]
  NG -->|"/ (WordPress no-PHP)"| AP
  AP -->|"&lt;Directory httpdocs&gt; .php"| P84
```

### 3.5 Configuración nginx (`/var/www/vhosts/system/lmd.gob.do/conf/vhost_nginx.conf`)
Versión final validada en la ronda 2 de la PoC, con el socket del subdominio auxiliar y la línea `access_log` en la `location` `.php` anidada. `[Seguro]` Plesk incluye este archivo al final de los `server` 443. Los prefijos `^~` ganan a las `location` regex de Plesk: **precisamente por eso las regex de seguridad de WP Toolkit del `nginx.conf` de producción (líneas ~111-115 y ~158-187) dejarían de aplicarse a `/transparencia/` y se replican dentro del bloque**, antes de la `location` `.php` (las regex anidadas se evalúan en orden y gana la primera que coincide). Se omiten las reglas de author-scan y bot protection, que no afectan al PHP de transparencia.

```nginx
location ^~ /wp-settings.php { deny all; }
location = /transparencia { return 301 /transparencia/$is_args$args; }
location ^~ /transparencia/ {
	# WP Toolkit security rules copied from production nginx.conf (nested so they apply before the PHP location)
	location ~* wp-config.php { deny all; }
	location ~* xmlrpc.php { deny all; }
	location ~* ".*/cache/.*\.ph(?:p[345]?|t|tml)" {
		access_log off;
		log_not_found off;
		deny all;
	}
	location ~* "(?:wp-config\.bak|\.wp-config\.php\.swp|(?:readme|license|changelog|-config|-sample)\.(?:php|md|txt|htm|html))" {
		return 403;
	}
	location ~* ".*\.(?:psd|log|cmd|exe|bat|csh|ini|sh)$" {
		return 403;
	}
	location ~* /\.ht {
		deny all;
	}
	location ~* ^/transparencia/configuration\.php$ { deny all; }
	location ~ \.php(/.*)?$ {
		fastcgi_split_path_info ^(.+?\.php)(/.*)?$;
		fastcgi_param PATH_INFO $fastcgi_path_info;
		fastcgi_pass "unix:/var/www/vhosts/system/php74-transparencia.lmd.gob.do/php-fpm.sock";
		include /etc/nginx/fastcgi.conf;
		fastcgi_param HTTP_HOST $host;
		access_log "/var/www/vhosts/system/lmd.gob.do/logs/proxy_access_ssl_log";
	}
	proxy_pass "https://127.0.0.1:7081";
	proxy_hide_header upgrade;
	proxy_ssl_server_name on;
	proxy_ssl_name $host;
	proxy_ssl_session_reuse off;
	proxy_set_header Host             $host;
	proxy_set_header X-Real-IP        $remote_addr;
	proxy_set_header X-Forwarded-For  $proxy_add_x_forwarded_for;
	proxy_set_header X-Accel-Internal /internal-nginx-static-location;
	access_log off;
}
```

Notas de diseño:
- **Bloqueo de `/wp-settings.php` (2026-12-15).** `[Seguro]` Línea añadida a la cabecera del archivo: un prefijo `^~` prevalece sobre la regex `\.php(/.*)?$` de Plesk y devuelve 403 en lugar de ejecutar el archivo del núcleo (antes 500). Cubre también PATH_INFO (`/wp-settings.php/x`) y query string, que la forma inicial `location =` dejaba pasar (hallazgo de la revisión, corregido el 2026-12-15 16:07 AST). md5 del archivo: `2ca503243896a3f18277df522a93ed7f`. Detalle y pruebas en [[Ejecucion - ADR 010 Pendientes post Fase 3]]. La regla `^/transparencia/configuration\.php$` (403) ya estaba en producción desde una fase anterior y se refleja ahora en el bloque.
- **Reglas de WP Toolkit replicadas (B-1).** `[Seguro]` Sin ellas quedarían ejecutables bajo `/transparencia/` 30 `.php` en rutas `*/cache/*` y 5 archivos `CHANGELOG`/`license` `.php` del Joomla. Validado en la ronda 2: `Cache.php` bajo `/cache/`, `CHANGELOG.php` de `com_akeeba` y `README.php` dan 403 sin ejecutarse. **Efecto lateral aceptado:** un `readme.php`, `changelog.php` o `*-sample.php` legítimo de una extensión daría 403, exactamente igual que ocurre hoy en producción. La regla `-config` no afecta a Joomla (`configuration.php` no lleva guion). **Mantenimiento:** la copia no se actualiza sola; si WP Toolkit cambia sus reglas, revisar este bloque (riesgo R12).
- **`access_log` en la `location` `.php` anidada.** `[Seguro]` (confirmado en revisión) La `location` anidada hereda `access_log off` de la exterior: sin esta línea, las peticiones PHP del Joomla (las sirve nginx, nunca llegan a Apache) dejarían de registrarse. Hoy se registran en `proxy_access_ssl_log` porque la `location ~ \.php` de Plesk hereda el `access_log` del `server`. Lo no-PHP sigue registrándose en Apache (`access_ssl_log`), igual que hoy.
- **Redirección `/transparencia` con query string.** `[Seguro]` `$is_args$args` conserva la consulta (`/transparencia?a=1` → `/transparencia/?a=1`, verificado en la ronda 2).
- **Sin `try_files` en la `location` `.php`.** `[Seguro]` Con `try_files $uri $fastcgi_script_name =404;` (patrón de Plesk) `PATH_INFO` llegaba vacío (PoC, problema 3). Un `.php` inexistente sigue dando 404 ("File not found." de FPM). La ruta tipo `<estatico>/x.php` (verificado con `media/test.css/x.php`) ya la bloquea el valor por defecto de FPM (403 verificado); `security.limit_extensions = .php` endurece además quitando `.phar` (§3.7).
- **No cambiar `cgi.fix_pathinfo`.** `[Probable]` Joomla 3 calcula `JUri::base()` con `SCRIPT_NAME` cuando `cgi.fix_pathinfo` está activo y con `PHP_SELF` (que incluye el PATH_INFO) si está a 0; ponerlo a 0 rompería las URLs base del portal.
- **PATH_INFO deja de llegar vacío.** `[Seguro]` En producción hoy nginx entrega `PATH_INFO` vacío (Joomla enruta con `REQUEST_URI`). `[Probable]` Con este diseño llega correcto (`/component/k2/item/1`), lo que no debería alterar el enrutado de Joomla 3; se verifica con el clon real en Fase 0 y con el portal real en Fase 2 (aún en 7.4 y reversible).
- `proxy_cache` no se activa para `/transparencia/` (la PoC no lo usaba). Impacto de rendimiento despreciable: Cloudflare cachea los estáticos y la caché de Plesk es de 5 s.
- **Propietario y modo:** en producción los archivos existen con `root:nginx 600` (`vhost_nginx.conf`) y `root:www-data 600` (`vhost_ssl.conf`). Se sobrescriben con `cat >` para conservar propietario y modo; no se hace `chown`/`chmod`.

### 3.6 Configuración Apache (`/var/www/vhosts/system/lmd.gob.do/conf/vhost_ssl.conf`)
Copia literal de la PoC con rutas de producción (sin cambios en la ronda 2). `[Seguro]` Plesk lo incluye dentro del `VirtualHost` 7081. `ProxyLockSocket` va **dentro** del `<Directory>`: un segundo `ProxyLockSocket` a nivel de `VirtualHost` sobrescribe el del dominio y rompe la raíz (PoC, problema 2).

```apache
<Directory "/var/www/vhosts/lmd.gob.do/httpdocs/transparencia">
	<IfModule mod_proxy_lock.c>
		ProxyLockSocket "unix:/var/www/vhosts/system/php74-transparencia.lmd.gob.do/php-fpm.sock"
	</IfModule>
	<IfModule mod_proxy_fcgi.c>
		ProxyFCGISetEnvIf "true" SERVER_ADDR "62.151.177.101"
		<Files ~ (\.php$)>
			SetHandler "proxy:unix:/var/www/vhosts/system/php74-transparencia.lmd.gob.do/php-fpm.sock|fcgi://127.0.0.1:9000"
		</Files>
	</IfModule>
</Directory>
```

`vhost.conf` (HTTP 7080) no se crea: `[Seguro]` el vhost HTTP solo redirige a HTTPS (redirección 301 activa en Plesk).

### 3.7 Ajustes PHP del pool 7.4 (subdominio auxiliar) — réplica del pool actual
Se replican los valores vigentes de `lmd.gob.do` para que el Joomla no note el cambio, con dos mejoras marcadas:

| Directiva | Valor | Nota |
|---|---|---|
| `memory_limit` | 128M | igual que hoy |
| `max_execution_time` / `max_input_time` | 30 / 60 | igual que hoy |
| `post_max_size` / `upload_max_filesize` | 22M / 22M | igual que hoy |
| `upload_tmp_dir` | `/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/tmp` | igual que hoy |
| `open_basedir` | none (igual que hoy) | o una ruta que contenga `httpdocs/transparencia`; endurecimiento opcional en §4 R9 |
| `display_errors` / `log_errors` / `error_reporting` | Off / On / 22519 | igual que hoy |
| `expose_php` | Off | explícito: Plesk puede heredar On en un dominio nuevo |
| `session.save_path` | `/var/lib/php/sessions` | Joomla usa sesiones en BD |
| `disable_functions` | `opcache_get_status` | igual que hoy |
| `opcache.enable` / `opcache.memory_consumption` | 1 / 128 | igual que hoy |
| `opcache.max_accelerated_files` | **10000** | mejora: hoy 1000 para ~4970 `.php` de Joomla |
| ionCube Loader | cargado por el PHP 7.4 de Plesk (extensión global) | comprobar con `/opt/plesk/php/7.4/bin/php -m` |
| Pool (`[php-fpm-pool-settings]`) | `pm = ondemand`, `pm.max_children = 10`, `pm.max_requests = 0`, `pm.process_idle_timeout = 10s` | igual que hoy |
| Pool | **`security.limit_extensions = .php`** | endurece: limita a `.php` (quita `.phar`); el valor por defecto de FPM ya bloquea `<estatico>/x.php` (p. ej. `media/test.css/x.php`) (403 verificado) |

### 3.8 Ajustes PHP del dominio en 8.4
| Directiva | Valor | Justificación |
|---|---|---|
| `memory_limit` | **512M** | `[Probable]` WordPress + Elementor Pro + 27 plugins; mismo valor que resolvió los 502 de METM ([[Servidor - srvadm01 (LMD)]] §5). Hoy 128M. |
| `opcache.max_accelerated_files` | **20000** | `[Seguro]` ~8263 `.php` en plugins y tema, más el núcleo; 1000 provoca expulsiones constantes. |
| `opcache.memory_consumption` | 256 | acompaña al aumento anterior |
| `opcache.interned_strings_buffer` | 64 | igual que hoy |
| `opcache.jit` | **disable** (y `opcache.jit_buffer_size = 0`) | `[Probable]` Hoy figura `1254` pero no tenía efecto en 7.4; en 8.4 activaría JIT por trazas, con ganancia despreciable en WordPress (limitado por E/S) y un riesgo nuevo. Se puede evaluar más tarde. |
| `upload_tmp_dir` | valor por defecto (quitar la ruta de `transparencia/tmp`) | ya no hay motivo para que WordPress use el temporal del Joomla |
| `open_basedir` | none | igual que hoy |
| `post_max_size` / `upload_max_filesize` | 22M / 22M | igual que hoy |
| `max_execution_time` | 30 | igual que hoy |
| `expose_php` / `display_errors` / `log_errors` / `error_reporting` | Off / Off / On / 22519 | igual que hoy |
| Pool | `pm = ondemand`, `pm.max_children = 10` | igual que hoy (RAM sobrada: uso base ~2 %) |
| ionCube | no requerido | 0 coincidencias en plugins, tema y mu-plugins |

Mecanismo: `[Seguro]` (confirmado en revisión) los ajustes PHP de `lmd.gob.do` viven en la BD de Plesk; **no existe** `conf/php.ini` personalizado. Se aplican desde el panel (Sitios web y dominios → Configuración de PHP, incluidas "Directivas adicionales") o con `plesk bin site --update-php-settings <dominio> -settings <archivo>` / `-additional-settings <archivo>`, y se consultan con `plesk bin site --show-php-settings <dominio>`. Las directivas de pool van en `/var/www/vhosts/system/<dominio>/conf/php.ini`, sección `[php-fpm-pool-settings]`, seguido de `plesk bin php_settings -u`. No editar `etc/php.ini` ni `etc/php-fpm.conf` (Plesk los regenera). Verificar siempre el resultado en `etc/php.ini` y `etc/php-fpm.conf`.

### 3.9 Cron, WAF, Cloudflare y mayúsculas
- **Cron `wp-cron.php`:** pasar de `/opt/plesk/php/7.4/bin/php` a **`/opt/plesk/php/8.4/bin/php -f 'httpdocs/wp-cron.php'`** (misma frecuencia de 5 min). `[Probable]` La tarea la creó WP Toolkit ("Running wp-cron.php for WordPress..."): editarla desde Plesk (Tareas programadas del dominio) o desde WP Toolkit, no con `crontab -e` (Plesk la regenera desde su BD).
- **ModSecurity / Cloudflare:** sin cambios. `[Seguro]` Igual que hoy, los `.php` del Joomla los sirve nginx sin pasar por el ModSecurity de Apache; lo no-PHP sigue pasando por Apache/ModSecurity. Con las reglas replicadas, `.ini`, `.log`, `.sh` y `.ht*` bajo `/transparencia/` los deniega ya nginx (en la ronda 1 era ModSecurity).
- **`/Transparencia` en mayúsculas:** `[Seguro]` `^~` distingue mayúsculas; `/Transparencia/` cae a WordPress (404 de WordPress), **igual que hoy** (el sistema de archivos distingue mayúsculas). No hay fuga de PHP 8.4 sobre archivos del Joomla (`/Transparencia/index.php` → 404). Mejora opcional, a decidir por el dueño y no probada en la PoC (`[Probable]`): añadir al final de `vhost_nginx.conf`
  `location ~* ^/transparencia(?<rest>/.*)?$ { return 301 /transparencia$rest$is_args$args; }`
  (solo captura variantes no minúsculas, porque `= /transparencia` y `^~ /transparencia/` ganan antes; las variantes con `.php` siguen dando 404 porque la regex PHP de Plesk aparece antes en el archivo).

### 3.10 Stack visual y UI
No aplica: es un cambio de infraestructura sin interfaz. No se autorizan dependencias de UI.

---

## 4. Riesgos y mitigaciones

| ID | Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|---|
| R1 | **mod_proxy_lock** rechaza el socket 7.4 desde Apache (403 en URLs SEF y directorios de `/transparencia/`) | Baja | Alto | `[Seguro]` `ProxyLockSocket` dentro del `<Directory>` (resuelto en la PoC). Prueba explícita de `/transparencia/algo-sef` y de Apache directo en Fase 2. |
| R2 | **`subdomain --create` ignora `-php_handler_id`** y hereda el handler del padre | Media | Medio | `[Seguro]` En Fase 1 el padre sigue en 7.4, así que la herencia da el resultado deseado. Verificar handler, servicio y socket; si falta, ciclar `82 → 74` con `plesk bin site --update`. |
| R3 | **Deprecaciones o errores en tiempo de ejecución** de plugins en 8.4 (propiedades dinámicas 8.2, nullables implícitos 8.4) que el lint no detecta | Media | Medio-Alto | Fase 0 obligatoria con clon funcional cuyo pool replica producción (paso 1b) y `error_reporting = E_ALL`; criterio de salida; congelación de actualizaciones automáticas hasta cerrar Fase 4; vuelta atrás de Fase 3 en ~10-15 min. |
| R4 | **Mismo usuario de sistema** (`lmd.gob.do_nuw51poyb7p`) para los pools 8.4 y 7.4: un Joomla comprometido puede escribir en WordPress | Existente | Alto | `[Seguro]` No empeora respecto de hoy. Residual hasta la sección 9. Compensación recomendada: restringir `/transparencia/administrator/` por IP o con Cloudflare Access (seguimiento aparte). |
| R5 | **Logs que crecen** (warnings conocidos de `portalxtransparencia` en el pool 7.4; posibles deprecaciones en 8.4) | Media | Bajo | Producción mantiene `error_reporting = 22519` (sin E_DEPRECATED). Comprobar que la rotación de Plesk cubre `/var/www/vhosts/system/*/logs/php-fpm_error.log`; vigilar tamaños 48 h. Disco libre 458 GB. |
| R6 | **Actualizaciones de Plesk** regeneran `nginx.conf` / `httpd.conf` | Baja | Medio | `[Seguro]` Los `vhost_*.conf` se conservan (PoC: md5 idénticos tras reconfigurar y tras cambiar el handler del sitio que enruta). Repetir la batería de Fase 4 tras cada actualización mayor de Plesk. |
| R7 | **Borrado o cambio accidental del subdominio auxiliar** (parece un sobrante) o retirada futura del paquete PHP 7.4 por Plesk | Baja | Alto (`/transparencia` da 502) | Nombre explícito, descripción en [[Servidor - srvadm01 (LMD)]] y en este ADR; no reutilizar el subdominio para nada más. La retirada de 7.4 en Plesk es el disparador de la sección 9. |
| R8 | **`index.html` por defecto** de Plesk en el docroot del auxiliar | Segura sin mitigación | Nulo con el diseño | Docroot propio creado con `-empty-document-root true` (§3.2); nunca `httpdocs/transparencia`. |
| R9 | Pool 7.4 sin `open_basedir` (igual que hoy) | Existente | Medio | Opcional, solo si se valida en el clon de Fase 0: `open_basedir = /var/www/vhosts/lmd.gob.do/httpdocs/transparencia/:/tmp/:/var/lib/php/sessions/`. `[Especulando]` phocadownload o K2 podrían leer rutas fuera; no aplicar sin prueba. |
| R10 | Espera tras `--reconfigure-domain` (recarga asíncrona de nginx) produce lecturas falsas | Alta | Bajo | `sleep 3` antes de probar (PoC, problema 4). |
| R11 | Microcorte al cambiar el handler (parada del master 7.4 y arranque del 8.4) | Alta | Bajo | Segundos; ventana de mantenimiento; `/transparencia` no se ve afectada (ya está en su pool desde Fase 2). `[Probable]` El handler de `lmd.gob.do` es independiente del pool del hijo 7.4: la PoC cambió el handler del sitio que enruta (`phpstg`), no el de un padre; hay evidencia indirecta (`icam` y `srvadm01` ya funcionan en 8.4 con el padre en 7.4). |
| R12 | **Bypass de las reglas de WP Toolkit** por el `location ^~` (B-1) o divergencia futura entre la copia y las reglas de WP Toolkit | Media sin mitigación | Alto | `[Seguro]` Reglas replicadas dentro del bloque (§3.5), probadas en la ronda 2. Tras cada actualización de WP Toolkit o Plesk, comparar con `sed -n '100,200p' $SYS/conf/nginx.conf` y repetir las filas de seguridad de la Fase 4. |

Consecuencias positivas: `[Seguro]` WordPress sale de un runtime sin soporte; opcache dimensionado; `/transparencia` aislada en su propio proceso (reinicios independientes) sin perder las protecciones actuales. Negativas: `[Seguro]` dos pools, una copia de reglas de seguridad que mantener y una pieza más en el servidor; PHP 7.4 sigue presente.

---

## 5. Plan de despliegue por fases

Responsables: **backend-dev** (DevOps, fases 0 a 3 y rollback), **qa-engineer** (smoke test de Fase 0, batería de Fase 4, informe en `QA/QA - adr-010-php84-wordpress-transparencia-php74.md`), **code-reviewer** (revisión de los `vhost_*.conf` y de los ajustes antes de Fase 2). Compuertas del dueño: **G0** aprobación de este ADR; **G1** antes de Fase 1; **G2** antes de Fase 2; **G3** ventana de Fase 3.

Variables comunes (sesión root por `ssh lmd-srvadm01`; definirlas al inicio de **cada** sesión; si se usa la consola serie de IONOS, no usar `&&`, solo `;`):

```bash
D=lmd.gob.do
AUX=php74-transparencia.lmd.gob.do
U=lmd.gob.do_nuw51poyb7p
VH=/var/www/vhosts/lmd.gob.do
SYS=/var/www/vhosts/system/lmd.gob.do
SYSAUX=/var/www/vhosts/system/$AUX
STG=$VH/phpstg.lmd.gob.do      # retirada el 2026-12-15 (§7 ejecutada); solo para la Fase 0 histórica
BK=/root/backups-adr010-php84
WP74="sudo -u $U /opt/plesk/php/7.4/bin/php /usr/local/bin/wp --skip-plugins --skip-themes"
O="--resolve lmd.gob.do:443:62.151.177.101 -H X-Forwarded-Proto:https"
mkdir -p $BK; chmod 700 $BK
```

### Fase 0 — Clon funcional en staging (no productivo, pre-requisito)
Usa los subdominios de la PoC ya existentes: `phpstg.lmd.gob.do` (PHP 8.4, docroot `$STG`) y `phpstg74.lmd.gob.do` (PHP 7.4, docroot `$STG/transparencia`, ya enrutado por sus `vhost_*.conf` de la ronda 2).

1. **Archivos de WordPress** (sin transparencia ni copias de seguridad):
   ```bash
   rsync -a --exclude='/transparencia/' --exclude='/wp-content/ai1wm-backups/' --exclude='/wp-content/backuply/' \
     --exclude='/wp-content/updraft/' --exclude='/wp-content/upgrade-temp-backup/' --exclude='/wp-content/debug.log' \
     $VH/httpdocs/ $STG/
   chown -R $U:psacln $STG
   ```
   **1b. Igualar el pool 8.4 de `phpstg` a producción.** `[Seguro]` Hoy no la replica (`open_basedir` = webspace, `post_max_size` 8M, `upload_max_filesize` 2M, `memory_limit` distinto). Aplicar los ajustes de §3.8 más `open_basedir = none` (panel o `plesk bin site --update-php-settings phpstg.lmd.gob.do -settings <archivo>` / `-additional-settings <archivo>`) y verificar con `plesk bin site --show-php-settings phpstg.lmd.gob.do`.
2. **Base de datos con otro nombre** (la contraseña se genera y se inyecta sin imprimirse):
   ```bash
   WPDB=$($WP74 --path=$VH/httpdocs config get DB_NAME)
   MYSQL_PWD="$(cat /etc/psa/.psa.shadow)" mysqldump -uadmin --single-transaction --quick --routines --triggers "$WPDB" | gzip > $BK/stg-src-wp.sql.gz
   test -n "$WPDB" && ls -l $BK/*.sql.gz        # el dump debe pesar más de 1 MB
   PASS="$(openssl rand -base64 24)"
   PSA_PASSWORD="$PASS" plesk bin database --create lmd_wp_phpstg -domain $D -type mysql -add_user u_wp_phpstg -passwd ""
   zcat $BK/stg-src-wp.sql.gz | MYSQL_PWD="$(cat /etc/psa/.psa.shadow)" mysql -uadmin lmd_wp_phpstg
   WP84="sudo -u $U /opt/plesk/php/8.4/bin/php /usr/local/bin/wp --path=$STG"
   $WP84 --skip-plugins --skip-themes config set DB_NAME lmd_wp_phpstg
   $WP84 --skip-plugins --skip-themes config set DB_USER u_wp_phpstg
   $WP84 --skip-plugins --skip-themes config set DB_PASSWORD "$PASS"; unset PASS
   ```
   `PSA_PASSWORD` evita que la contraseña aparezca en la lista de procesos. Pasarla a `wp config set DB_PASSWORD` es aceptable en staging (exposición breve en `ps` y solo en un clon).
3. **Neutralizar efectos externos del clon** (obligatorio antes de abrirlo):
   - `$WP84 config set DISABLE_WP_CRON true --raw`; `$WP84 option update blog_public 0`.
   - URLs: `$WP84 search-replace 'https://lmd.gob.do' 'https://phpstg.lmd.gob.do' --all-tables-with-prefix --skip-columns=guid --precise` y `$WP84 elementor replace-urls https://lmd.gob.do https://phpstg.lmd.gob.do`; después `$WP84 elementor flush-css`.
   - Correo: desactivar `gosmtp-pro` y `gosmtp` **y** bloquear `wp_mail` en el clon con un mu-plugin de una línea sobre el filtro `pre_wp_mail` (sin él, WordPress usaría `mail()` y Postfix enviaría correos reales desde WPForms y wpForo).
   - Desactivar en el clon: `google-site-kit`, `shortpixel-image-optimiser`, `media-file-renamer`, `ilovepdf` (llamadas a API externas o cambios de archivos).
   - `.htaccess` del clon: la regla 1 redirige si falta `X-Forwarded-Proto` (bucle 301 sin Cloudflare); añadir en el clon `RewriteCond %{HTTPS} !=on` antes de su `RewriteRule`.
   - Depuración: en el pool de `phpstg` poner `error_reporting = E_ALL` (para ver deprecaciones) y en el `wp-config.php` del clon `WP_DEBUG` true, `WP_DEBUG_DISPLAY` false, `WP_DEBUG_LOG` false (los avisos van al `php-fpm_error.log` del pool).
4. **Acceso de prueba:** en el equipo de pruebas, entrada en el archivo hosts `62.151.177.101 phpstg.lmd.gob.do` (certificado no válido: aceptar la advertencia solo para este host).
5. **Smoke test WordPress en 8.4** (qa-engineer): portada (smart-slider), `/noticias/` y una entrada, 3 páginas Elementor, página con `ninja-tables`, formulario WPForms (la entrada debe quedar registrada y el correo bloqueado), `/foro/` (wpForo: listar, ver tema, publicar respuesta de prueba), `pdf-viewer-for-elementor`, búsqueda `/?s=`, `/wp-json/`, `/wp-login.php`, escritorio de wp-admin, editar y actualizar un borrador con Elementor, subir una imagen de 20 MB, `user-role-editor`, `aryo-activity-log` y `$WP84 cron event run --due-now`.
6. **Revisión de logs:** `grep -cE 'PHP (Fatal|Parse)|Uncaught' /var/www/vhosts/system/phpstg.lmd.gob.do/logs/php-fpm_error.log` y `.../logs/error_log`; listar deprecaciones por plugin (`grep -oE 'in /[^ ]+/plugins/[^/]+' ... | sort | uniq -c`).
7. **Docroot separado del auxiliar** (valida §3.2): `plesk bin site --update phpstg74.lmd.gob.do -www-root phpstg74-aux.lmd.gob.do`, `plesk sbin httpdmng --reconfigure-domain phpstg.lmd.gob.do`, `sleep 3` y repetir `/transparencia/`, `/transparencia/index.php/x` y `/transparencia/algo-sef` contra `phpstg`. Debe responder igual (7.4 en `/transparencia/`).
8. **Opcional, recomendado: clon del Joomla real** en `$STG/transparencia` (sustituye los archivos de la PoC): `rsync -a $VH/httpdocs/transparencia/ $STG/transparencia/`, copia de `lmd_portaltransparencia` como `lmd_transp_phpstg` (mismo procedimiento del paso 2), y en la **copia** de `configuration.php` (modo 444: `chmod 644`, editar, `chmod 444`):
   - actualizar `$db`, `$user`, `$password`, `$log_path` y `$tmp_path` a las rutas y credenciales del clon;
   - añadir o fijar **`public $mailonline = '0';`** (desactiva todo envío de correo de Joomla) y verificarlo **antes de abrir el clon**: `grep -n "mailonline" $STG/transparencia/configuration.php` debe mostrar `'0'`;
   - `upload_tmp_dir` del pool `phpstg74` a `$STG/transparencia/tmp`.
   Probar portada, 10 URLs reales `index.php/...` (sacadas de `proxy_access_ssl_log`), un ítem K2, una categoría y una descarga de phocadownload, búsqueda, formulario de `com_uniform` (sin envío de correo) y la pantalla de acceso de `administrator/`. Comparar título y tamaño con producción.
9. **Pruebas de seguridad del enrutado** sobre `phpstg`:
   - `/transparencia/media/test.css/x.php` → 403 o 404 (nunca el CSS ejecutado);
   - `/transparencia/noexiste.php` → 404;
   - `/transparencia/secret.ini` → 403;
   - `/transparencia/libraries/src/Cache/Cache.php` → **403** (regla `/cache/`, sin ejecutar);
   - `/transparencia/administrator/components/com_akeeba/CHANGELOG.php` → **403** (sin ejecutar);
   - `/transparencia?a=1` → **301** a `/transparencia/?a=1`.

**Criterio de salida de Fase 0:** 0 `Fatal`/`Parse`/`Uncaught` en los logs de `phpstg` durante el smoke completo; todas las páginas de la lista en 200 con contenido equivalente a producción; formularios con entrada registrada; Elementor guarda; deprecaciones inventariadas y ninguna en una ruta crítica sin plan; pasos 7 y 9 superados; paso 8 superado si se ejecutó. Si falla un plugin en 8.4: actualizarlo en el clon o repetir con 8.3 (§3.3). Resultado en el informe QA. Duración estimada: 1 a 2 días.

### Fase 1 — Copias de seguridad y subdominio auxiliar (producción) · Compuerta G1
Impacto: **recarga controlada de nginx y Apache** al crear el subdominio (Plesk regenera configuración); ningún tráfico usa aún el socket auxiliar. Hacerlo en horario de bajo tráfico.

1. **Copias:**
   ```bash
   cp -a $SYS/conf $BK/conf-lmd; cp -a $SYS/etc $BK/etc-lmd
   cp -p $VH/httpdocs/.htaccess $BK/htaccess-root; cp -p $VH/httpdocs/transparencia/.htaccess $BK/htaccess-transparencia
   crontab -l -u $U > $BK/crontab-$U.txt
   plesk db -Ne "select d.name,h.php_handler_id from domains d join hosting h on h.dom_id=d.id where d.name like '%lmd.gob.do'" > $BK/handlers.txt
   plesk bin site --show-php-settings $D > $BK/php-settings-lmd.txt
   tar czf $BK/wp-code.tgz -C $VH/httpdocs wp-content/plugins wp-content/themes wp-content/mu-plugins
   WPDB=$($WP74 --path=$VH/httpdocs config get DB_NAME)
   for db in "$WPDB" lmd_portaltransparencia; do MYSQL_PWD="$(cat /etc/psa/.psa.shadow)" mysqldump -uadmin --single-transaction --quick --routines --triggers "$db" | gzip > $BK/$db.sql.gz; done
   test -n "$WPDB" && ls -l $BK/*.sql.gz        # cada dump debe pesar más de 1 MB
   plesk bin pleskbackup --domains-name $D -exclude-files -exclude-mail -exclude-logs -exclude-databases -output-file $BK/plesk-config-lmd.tar
   ```
   La copia de Plesk excluye archivos (la suscripción ocupa 96 GB y no se tocan archivos del sitio), correo, logs y bases de datos (ya volcadas arriba; si se omiten los dumps, quitar `-exclude-databases`).
2. **Línea base** (las 12 URLs de Joomla más visitadas, de `proxy_access_ssl_log`, porque el PHP lo registra nginx, más las páginas clave de WordPress):
   ```bash
   awk '{print $7}' $SYS/logs/proxy_access_ssl_log | grep '^/transparencia/index.php/' | sort | uniq -c | sort -rn | head -12 | awk '{print $2}' > $BK/urls.txt
   printf '%s\n' / /wp-login.php /wp-json/ /transparencia/ /transparencia/index.php /noticias/ /foro/ >> $BK/urls.txt
   # añadir a $BK/urls.txt 3 páginas Elementor y la página con formulario WPForms
   while read -r u; do printf '%s ' "$u"; curl -sk -o /dev/null -w '%{http_code} %{size_download}\n' $O "https://lmd.gob.do$u"; done < $BK/urls.txt > $BK/baseline.txt
   ```
3. **Pre-chequeo:** `test ! -e $VH/httpdocs/transparencia/index.html && echo OK` (no debe existir).
4. **Crear el subdominio auxiliar** (el padre aún está en 7.4, la herencia es correcta; docroot propio y vacío):
   ```bash
   plesk bin subdomain --create php74-transparencia -domain $D -www-root php74-transparencia.lmd.gob.do -empty-document-root true -php true -php_handler_id plesk-php74-fpm-dedicated
   ```
5. **Verificar:**
   ```bash
   plesk db -Ne "select d.name,h.php_handler_id from domains d join hosting h on h.dom_id=d.id where d.name='$AUX'"   # plesk-php74-fpm-dedicated
   systemctl list-units --all "plesk-php74-fpm_${AUX}*"                                                               # active (running)
   ls -l $SYSAUX/php-fpm.sock                                                                                           # srw-rw---- root:psaserv
   grep -E '^(user|group|listen)' $SYSAUX/etc/php-fpm.conf                                                              # user = lmd.gob.do_nuw51poyb7p
   grep -E 'open_basedir|upload_tmp_dir' $SYSAUX/etc/php.ini                                                            # none o ruta que contenga httpdocs/transparencia
   ls -la /var/www/vhosts/lmd.gob.do/php74-transparencia.lmd.gob.do                                                     # vacío
   ```
   Si el handler o el socket no aparecen: `plesk bin site --update $AUX -php_handler_id plesk-php82-fpm-dedicated; plesk bin site --update $AUX -php_handler_id plesk-php74-fpm-dedicated` y volver a verificar.
6. Aplicar los ajustes de §3.7 (panel o CLI + `[php-fpm-pool-settings]` en `$SYSAUX/conf/php.ini`, luego `plesk bin php_settings -u`) y verificar en `$SYSAUX/etc/php.ini` y `$SYSAUX/etc/php-fpm.conf`.

Duración: 30 a 60 min.

### Fase 2 — Enrutado de /transparencia al pool 7.4 con el dominio aún en 7.4 · Compuerta G2
Cambio inocuo por construcción: ambos pools son PHP 7.4; si algo falla, solo cambia el proceso que atiende.
1. Confirmar la ruta del `access_log` del server 443: `grep -n 'access_log' $SYS/conf/nginx.conf` (debe ser `/var/www/vhosts/system/lmd.gob.do/logs/proxy_access_ssl_log`) y que las reglas de WP Toolkit siguen siendo las replicadas: `sed -n '100,200p' $SYS/conf/nginx.conf`.
2. Sobrescribir con `cat >` (conserva propietario y modo; no hacer `chown`/`chmod`):
   ```bash
   cat > $SYS/conf/vhost_nginx.conf <<'EOF'
   # contenido literal de §3.5
   EOF
   cat > $SYS/conf/vhost_ssl.conf <<'EOF'
   # contenido literal de §3.6
   EOF
   ls -l $SYS/conf/vhost_nginx.conf $SYS/conf/vhost_ssl.conf    # root:nginx 600 y root:www-data 600
   ```
   Al pegarlo en la shell, cada `EOF` de cierre debe quedar en la columna 0 (sin espacios); si no, el heredoc no se cierra.
3. Validar y aplicar:
   ```bash
   nginx -t; apache2ctl -t
   plesk sbin httpdmng --reconfigure-domain $D
   sleep 3; nginx -t; apache2ctl -t
   ```
4. Probar (batería de Fase 4, filas de `/transparencia`, incluidas las de seguridad) y comprobar que atiende el pool auxiliar:
   ```bash
   curl -sk -o /dev/null -w '%{http_code}\n' $O https://lmd.gob.do/transparencia/; pgrep -fa "php-fpm: pool $AUX"
   curl -sk -o /dev/null -w '%{http_code}\n' --resolve $D:7081:127.0.0.1 -H 'X-Forwarded-Proto: https' https://$D:7081/transparencia/index.php/base-legal   # con -H Host sobre 127.0.0.1 da 421 por SNI
   tail -n 30 $SYSAUX/logs/php-fpm_error.log   # deben aparecer aquí los warnings conocidos de portalxtransparencia
   ```
5. Comparar con `$BK/baseline.txt` y dejar en observación **24 h** antes de Fase 3 (tráfico real del Joomla sobre el pool auxiliar).

Duración: 15 min + 24 h de observación.

### Fase 3 — WordPress a PHP 8.4 (ventana de mantenimiento) · Compuerta G3
1. **Congelar actualizaciones automáticas** de núcleo, plugins y temas hasta cerrar la Fase 4 (así el rollback no mezcla cambio de PHP con cambio de código): en WP Toolkit, desactivar las actualizaciones automáticas de la instancia (la CLI `plesk ext wp-toolkit` no lo permite: se hace en el panel; guardar antes `--info -instance-id 1 -format json` en `$BK/pre-fase3/wptk-instance1-antes.json`); en WordPress, registrar el estado (`sudo -u $U /opt/plesk/php/7.4/bin/php /usr/local/bin/wp --path=$VH/httpdocs plugin auto-updates status --all > $BK/autoupdates-plugins.txt`) y desactivarlas (`... plugin auto-updates disable --all`). Reactivarlas al cerrar la Fase 4 según el estado registrado.
2. Aplicar los ajustes del dominio de §3.8 (con el dominio aún en 7.4 son inocuos; el pool 8.4 arranca ya con ellos). Verificar después que el pool auxiliar conserva los de §3.7 (`grep -E 'open_basedir|upload_tmp_dir|memory_limit' $SYSAUX/etc/php.ini`).
3. Cambiar el handler:
   ```bash
   plesk bin site --update $D -php_handler_id plesk-php84-fpm-dedicated
   sleep 5
   plesk db -Ne "select d.name,h.php_handler_id from domains d join hosting h on h.dom_id=d.id where d.name like '%lmd.gob.do'"
   systemctl list-units --all 'plesk-php*-fpm_lmd.gob.do_*'      # 84 activo; el 74 del dominio ya no
   systemctl cat 'plesk-php84-fpm_lmd.gob.do_*' | grep ExecStart  # /opt/plesk/php/8.4/sbin/php-fpm
   ls -l $SYS/php-fpm.sock; ls -l $SYSAUX/php-fpm.sock
   ```
   Si el servicio 8.4 no se crea (síntoma de la PoC): ciclar `plesk-php82-fpm-dedicated` → `plesk-php84-fpm-dedicated`.
4. Cron: editar la tarea a `/opt/plesk/php/8.4/bin/php -f 'httpdocs/wp-cron.php'` (Plesk o WP Toolkit) y verificar con `crontab -l -u $U`.
5. Cachés: vaciar la de `endurance-page-cache` (botón de purga de la barra de administración o vaciar el contenido de `wp-content/endurance-page-cache/`), `sudo -u $U /opt/plesk/php/8.4/bin/php /usr/local/bin/wp --path=$VH/httpdocs elementor flush-css` y "Purge Everything" en Cloudflare.
6. Ejecutar la batería de Fase 4 de inmediato.

Duración: 30 min de ventana; corte efectivo de WordPress de segundos.

### Fase 4 — Pruebas post-despliegue y monitorización
Origen: `curl -sk -o /dev/null -w '%{http_code} %{size_download} %{redirect_url}\n' $O "https://lmd.gob.do<ruta>"`. Cloudflare: lo mismo sin `$O` y con `-A 'Mozilla/5.0'` (el `.htaccess` bloquea varios agentes de usuario).

| Ruta | Esperado | Atiende |
|---|---|---|
| `/` | 200, cabecera `x-endurance-cache-level` | pool 8.4 |
| `/wp-login.php` | 200 | pool 8.4 |
| `/wp-admin/` | 302 a `wp-login.php` | pool 8.4 |
| `/wp-json/` | 200 JSON | pool 8.4 |
| `/una-pagina-elementor/`, `/noticias/`, `/foro/` | 200, igual que la línea base | pool 8.4 |
| `/wp-config.php` | 403 | nginx (WP Toolkit) |
| `POST /xmlrpc.php` | 403 | nginx |
| `/wp-content/debug.log` | 403 | nginx/Apache |
| `/transparencia` | 301 → `https://lmd.gob.do/transparencia/` | nginx |
| `/transparencia?a=1` | 301 → `https://lmd.gob.do/transparencia/?a=1` | nginx |
| `/transparencia/` | 200, `x-content-powered-by: K2 v2.28` | pool 7.4 |
| `/transparencia/index.php` | 200 (mismo contenido) | pool 7.4 |
| 12 URLs `/transparencia/index.php/...` de la línea base | 200 y tamaño similar a la línea base | pool 7.4 |
| `/transparencia/administrator/` | 200 (formulario de acceso) | pool 7.4 |
| `/transparencia/media/<css real>` y `/transparencia/images/<imagen real>` | 200 con `Content-Type` correcto | Apache |
| `/transparencia/libraries/src/Cache/Cache.php` | **403** (sin ejecutar) | nginx (regla `/cache/` replicada) |
| `/transparencia/administrator/components/com_akeeba/CHANGELOG.php` | **403** (sin ejecutar) | nginx (regla `changelog` replicada) |
| `/transparencia/administrator/logs/<archivo>.log` o cualquier `.ini` / `.ht*` | 403 | nginx (reglas replicadas) |
| `/transparencia/<css real>/x.php` | 403 o 404, nunca contenido ejecutado | pool 7.4 (`security.limit_extensions`) |
| `/transparencia/noexiste.php` | 404 | pool 7.4 |
| `/Transparencia/` | 404 de WordPress (igual que hoy) o 301 si se adopta la mejora de §3.9 | pool 8.4 / nginx |
| Apache directo `curl -sk --resolve lmd.gob.do:7081:127.0.0.1 -H 'X-Forwarded-Proto: https' https://lmd.gob.do:7081/transparencia/index.php/base-legal` | 200 Joomla (en producción `/transparencia/algo-sef` responde 302 de Joomla) | pool 7.4 |

Verificación de pool: `pgrep -fa "php-fpm: pool $AUX"` tras pedir `/transparencia/` y `pgrep -fa 'php-fpm: pool lmd.gob.do'` tras pedir `/` (pools `ondemand`: los hijos aparecen durante 10 s).

Monitorización 24 a 48 h:
```bash
for f in $SYS/logs/php-fpm_error.log $SYS/logs/error_log $SYS/logs/proxy_error_log $SYSAUX/logs/php-fpm_error.log; do echo "$f $(grep -cE 'PHP (Fatal|Parse)|Uncaught' $f) $(du -h $f | cut -f1)"; done
awk '$9 ~ /^5/' $SYS/logs/proxy_access_ssl_log $SYS/logs/access_ssl_log | wc -l
```
Revisar además los avisos de WP Toolkit y de Wazuh. Criterio de cierre: 0 fatales nuevos, 5xx sin aumento respecto de la línea base, formularios y cron funcionando (`wp cron event list` sin eventos vencidos acumulados). Al cerrar: reactivar las actualizaciones automáticas congeladas en Fase 3.

### Rollback por fase
El orden importa: **nunca deshacer la Fase 2 con el dominio ya en 8.4** (el Joomla pasaría a 8.4 y caería). Deshacer siempre en orden inverso.

| Fase | Comandos | Tiempo |
|---|---|---|
| 3 | `plesk bin site --update $D -php_handler_id plesk-php74-fpm-dedicated`; comprobar servicio, socket y ExecStart (`systemctl list-units --all 'plesk-php*-fpm_lmd.gob.do_*'`, `ls -l $SYS/php-fpm.sock`, `systemctl cat 'plesk-php74-fpm_lmd.gob.do_*' \| grep ExecStart` → `/opt/plesk/php/7.4/sbin/php-fpm`); si fallan, ciclar `plesk-php82-fpm-dedicated` → `plesk-php74-fpm-dedicated`. Restaurar los ajustes PHP previos (memory_limit 128M; opcache.max_accelerated_files 1000, memory_consumption 128, interned_strings_buffer 64, jit 1254, jit_buffer_size 32M, huge_code_pages 1, max_wasted_percentage 15, revalidate_path 0) con los archivos ya preparados, sin aplicar: `plesk bin site --update-php-settings $D -settings $BK/pre-fase3/rollback-settings.ini -additional-settings $BK/pre-fase3/rollback-additional.ini`; `upload_tmp_dir` (hacia `transparencia/tmp`) vuelve solo desde el ini global de 7.4; comprobar con `plesk bin site --show-php-settings $D` contra `$BK/pre-fase3/php-settings-lmd.txt`. Si se actualizaron plugins o temas durante la ventana, restaurar `tar xzf $BK/wp-code.tgz -C $VH/httpdocs` y `chown -R $U:psacln` sobre esas carpetas. Cron de nuevo a `/opt/plesk/php/7.4/bin/php` (lo hace Plesk con el handler; confirmar con `crontab -l -u $U`); purgar cachés (paso 5 de Fase 3). **Tras dos ejecuciones del cron (10 min) comprobar `sudo -u $U /opt/plesk/php/7.4/bin/php /usr/local/bin/wp --path=$VH/httpdocs --skip-plugins --skip-themes cron event list`: no debe quedar ningún evento con fecha anterior a 10 min** (con 7.4 el cron dejó de procesar eventos; ver "Cierre de hallazgos" en [[Ejecucion - ADR 010 Fase 3]]). Verificar con la batería. | ~10 a 15 min |
| 2 | `cat $BK/conf-lmd/vhost_nginx.conf > $SYS/conf/vhost_nginx.conf; cat $BK/conf-lmd/vhost_ssl.conf > $SYS/conf/vhost_ssl.conf` (vuelven a estar vacíos, conservando propietario y modo); `plesk sbin httpdmng --reconfigure-domain $D; sleep 3; nginx -t; apache2ctl -t`; `curl ... /transparencia/` → 200 servido por el pool del dominio. | ~2 a 3 min |
| 1 | Solo con la Fase 2 ya deshecha (si no, `/transparencia` da 502): `plesk bin subdomain --remove php74-transparencia -domain $D` (sintaxis válida en Plesk 18.0.82; Plesk borra el docroot del subdominio, que por §3.2 está separado del Joomla y no lo toca); comprobar que `$SYSAUX` y el servicio desaparecen. Las copias de `$BK` se conservan 30 días. | ~2 min |
| 0 | Sin efecto en producción; ver sección 7. | — |

---

## 6. Resultados de la PoC (2026-12-10)

Entorno: `phpstg.lmd.gob.do` (8.4.28) y `phpstg74.lmd.gob.do` (7.4.33), ambos pools como `lmd.gob.do_nuw51poyb7p:psacln`; producción no tocada. Pruebas con `curl -sk --resolve phpstg.lmd.gob.do:443:62.151.177.101 -H 'X-Forwarded-Proto: https'`.

### 6.1 Ronda 1 (configuración inicial)
| Ruta | Código | Resultado |
|---|---|---|
| `/` | 200 | ROOT 8.4.28 fpm-fcgi |
| `/cualquier/ruta-wp` | 200 | ROOT 8.4.28 (reescritura de Apache → `/index.php`) |
| `/transparencia` | 301 | `https://phpstg.lmd.gob.do/transparencia/` |
| `/transparencia/` | 200 | TRANSP 7.4.33, `SCRIPT_NAME=/transparencia/index.php` |
| `/transparencia/index.php` | 200 | TRANSP 7.4.33, PATH_INFO vacío |
| `/transparencia/index.php/component/k2/item/1` | 200 | TRANSP 7.4.33, `PATH_INFO=/component/k2/item/1` |
| `/transparencia/administrator/` | 200 | ADMIN 7.4.33 |
| `/transparencia/administrator/index.php` | 200 | ADMIN 7.4.33 |
| `/transparencia/algo-sef` | 200 | TRANSP 7.4.33 (Apache + `.htaccess` de Joomla) |
| `/transparencia/media/test.css` | 200 | estático |
| `/transparencia/images/test.txt` | 200 | estático |
| `/transparencia/noexiste.php` | 404 | "File not found." |
| `/transparencia/secret.ini` | 403 | ModSecurity |
| `/transparencia/media/test.css/x.php` | 403 | bloqueado por el valor por defecto de `security.limit_extensions` de FPM (verificado en revisión) |
| `/Transparencia/` | 200 | ROOT 8.4.28 (en WordPress real: 404 de WordPress) |
| `/Transparencia/index.php` | 404 | nginx |
| Apache directo `/transparencia/index.php/x/y` | 200 | TRANSP 7.4.33, `PATH_INFO=/x/y` |
| Apache directo `/index.php` | 200 | ROOT 8.4.28 |

### 6.2 Ronda 2 (configuración final de §3.5, reglas de WP Toolkit replicadas y `$is_args$args`)
`nginx -t` OK, `--reconfigure-domain` y espera de 3 s. `vhost_ssl.conf` sin cambios. Ficheros de prueba que imprimen `EXECUTED` si se ejecutan.

| Ruta | Código | Nota |
|---|---|---|
| `/transparencia/libraries/src/Cache/Cache.php` | 403 | sin EXECUTED (regla `/cache/`) |
| `/transparencia/administrator/components/com_akeeba/CHANGELOG.php` | 403 | sin EXECUTED |
| `/transparencia/README.php` | 403 | sin EXECUTED |
| `/transparencia/x.log` | 403 | |
| `/transparencia/.htaccess-test` | 403 | |
| `/transparencia?a=1` | 301 | `Location: https://phpstg.lmd.gob.do/transparencia/?a=1` |
| `/`, `/cualquier/ruta-wp` | 200 | ROOT 8.4.28 |
| `/transparencia` | 301 | `/transparencia/` |
| `/transparencia/` | 200 | TRANSP 7.4.33 |
| `/transparencia/index.php` | 200 | TRANSP 7.4.33 |
| `/transparencia/index.php/component/k2/item/1` | 200 | 7.4.33, `PATH_INFO=/component/k2/item/1` |
| `/transparencia/administrator/`, `/transparencia/administrator/index.php` | 200 | ADMIN 7.4.33 |
| `/transparencia/algo-sef` | 200 | TRANSP 7.4.33 |
| `/transparencia/media/test.css`, `/transparencia/images/test.txt` | 200 | contenido correcto |
| `/transparencia/noexiste.php` | 404 | File not found. |
| `/transparencia/secret.ini` | 403 | ahora lo deniega nginx (antes ModSecurity) |
| `/Transparencia/`, `/Transparencia/index.php` | 200 ROOT 8.4 / 404 | sin cambios |
| Apache directo: `index.php/x/y`, `algo-sef`, `administrator/index.php` | 200 | 7.4.33; `/index.php` 8.4.28 |

Persistencia: `[Seguro]` segundo `--reconfigure-domain` con md5 idénticos de `vhost_*.conf`; cambio del handler del sitio que enruta (`phpstg`) 8.4 → 8.2 → 8.4 sin afectar a `/transparencia/` (siempre 7.4.33). Lint de WordPress: 0 errores en 8.4.28 y 8.2.36. Problemas resueltos: handler ignorado en `subdomain --create`, mod_proxy_lock, `try_files` que vacía PATH_INFO, espera tras reconfigurar y bypass de las reglas de WP Toolkit (ronda 2). Límite: la PoC usó scripts de prueba, no el Joomla real (de ahí el paso 8 de Fase 0 y la observación de 24 h de Fase 2).

---

## 7. Limpieza de los subdominios de prueba (tras cerrar la Fase 0)
**EJECUTADA el 2026-12-15 (15:37 a 15:39 AST), con aprobación del dueño.** Evidencia, desviaciones y rollback en [[Ejecucion - ADR 010 Pendientes post Fase 3]]. Correcciones al procedimiento: la sintaxis válida en Plesk 18.0.82 es `plesk bin subdomain --remove <nombre> -domain lmd.gob.do` (sin `-subdomains`), y Plesk eliminó por sí mismo los docroots y los `conf` de `phpstg*`, por lo que el bucle `rm -rf` no fue necesario. Texto original conservado abajo como referencia.

Ejecutar cuando la Fase 0 cumpla su criterio de salida (o, si el dueño prefiere conservar un banco de pruebas, tras cerrar la Fase 4). Quitar `phpstg74` primero (su docroot estaba dentro del de `phpstg`).
```bash
plesk bin subdomain --remove phpstg74 -domain lmd.gob.do
plesk bin subdomain --remove phpstg   -domain lmd.gob.do
plesk bin database --remove lmd_wp_phpstg
plesk bin database --remove lmd_transp_phpstg          # si se creó el clon de Joomla
for d in /var/www/vhosts/lmd.gob.do/phpstg.lmd.gob.do /var/www/vhosts/lmd.gob.do/phpstg74-aux.lmd.gob.do; do test -d "$d" && rm -rf --one-file-system -- "$d"; done
rm -f /root/t_phpstg.sh /root/vhost_nginx.v2
rm -f /var/www/vhosts/system/phpstg*.lmd.gob.do/conf/vhost_*.conf   # solo si Plesk no los eliminó con el dominio
```
Retirar también la entrada `phpstg.lmd.gob.do` del archivo hosts de los equipos de prueba y borrar `$BK/stg-src-wp.sql.gz`.

**Restos de staging borrados el 2026-12-15** (con autorización del dueño): `/root/phpstg*.ini`, `/root/vhost_nginx.v1` y, en `$BK`, `stg-src-transp.sql.gz`, `poc-transparencia-phpstg.tgz`, `php-settings-phpstg*-before.txt`, `htaccess-phpstg-poc`, `htaccess-clon-wp-original`, `sso.php.clon-disabled` y `pre-pendientes/stg-conf/`. Detalle, md5 y verificación en [[Ejecucion - ADR 010 Pendientes post Fase 3]].

---

## 8. Actualización posterior de SEC-11
No se edita ahora. Al cerrar la Fase 4 con criterio cumplido, actualizar [[Auditoria-Seguridad-srvadm01]]:
- SEC-11 pasa a **"Mitigado parcialmente"**: WordPress en PHP 8.4 (fecha, handler `plesk-php84-fpm-dedicated`, cron en 8.4); PHP 7.4 confinado a `/transparencia` en el pool `php74-transparencia.lmd.gob.do`, con las reglas de WP Toolkit replicadas.
- Reemplazar la "Restricción aceptada: PHP 7.4" por una referencia a este ADR y al riesgo residual (Joomla 3.10 y PHP 7.4 sin soporte, mismo usuario de sistema, copia de reglas que mantener).
- Añadir a la ficha del servidor el subdominio auxiliar y la advertencia de no eliminarlo ni cambiar su handler.

---

## 9. Seguimiento: retirada completa de PHP 7.4
Objetivo: `[Probable]` eliminar el pool 7.4 antes de que Plesk retire el paquete o, a más tardar, en el ciclo de la recertificación NORTIC A3 (2027-04-01).
1. **Contención inmediata (seguimiento aparte, recomendado):** restringir `/transparencia/administrator/` por IP o con Cloudflare Access; revisar las cuentas de administrador del Joomla; vigilar el `php-fpm_error.log` del pool auxiliar.
2. **Descubrimiento (Q1 2027):** inventario del contenido (ítems y categorías K2, archivos de phocadownload, formularios de `com_uniform`, menús), mapa completo de URLs públicas `/transparencia/index.php/...` (`proxy_access_ssl_log` de 90 días) y requisitos de la estructura estandarizada de transparencia (DIGEIG / NORTIC A3).
3. **Decisión (ADR propio) entre:**
   - **e1. Joomla 3.10 → 4.4 → 5.x:** migrar K2 a `com_content` (K2 no existe para Joomla 4/5), actualizar phocadownload, rehacer `portalxtransparencia` y sustituir extensiones `com_wr*`/`com_uniform` sin versión. Mantiene la tecnología del subportal.
   - **e2. Portar a WordPress** dentro del Portal Institucional: tipos de contenido para documentos de transparencia, reutilizando la base de [[ADR 009 - paginas-internas-faltantes]] (CPT `lmd_norma`, `plantilla-transparencia.php`, `lmd_dato()`), con redirecciones 301 desde cada URL `index.php/...` del mapa. Unifica stack, usuario y parches; requiere conservar la estructura exigida por NORTIC A3.
4. **Ejecución y retirada:** migración en staging, validación con la DIGEIG/OGTIC si afecta a la certificación, corte, y después: vaciar `vhost_nginx.conf` / `vhost_ssl.conf`, eliminar `php74-transparencia.lmd.gob.do` y deshabilitar `plesk-php74-fpm-dedicated` en el servidor. Cierre definitivo de SEC-11.

---

## Enlaces
- [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]]
- [[Proyectos/Liga Municipal Dominicana/LMD|LMD]]
- [[Servidor - srvadm01 (LMD)]]
- [[Auditoria-Seguridad-srvadm01]]
- [[ADR 009 - paginas-internas-faltantes]] (restricción de aislamiento de `/transparencia/`)

---

## Historial de revisión

### Ronda 1 de code review (2026-12-10): CAMBIOS REQUERIDOS → resuelto en esta versión
| ID | Severidad | Hallazgo | Resolución |
|---|---|---|---|
| B-1 | Bloqueante | `location ^~ /transparencia/` hacía que el PHP de transparencia se saltara las reglas de seguridad de WP Toolkit (30 `.php` en `*/cache/*` y 5 `CHANGELOG`/`license` `.php` quedarían ejecutables). | §3.5 sustituida por la configuración final validada en la ronda 2 de la PoC (reglas replicadas antes de la `location` `.php`), con el socket auxiliar y el `access_log` anidado conservado. Corregida la explicación de los prefijos `^~`; efecto lateral documentado; pruebas añadidas en Fase 0 (paso 9) y Fase 4; nuevo riesgo R12 y restricción R7. |
| M-1 | Mayor | El PHP se registra en `proxy_access_ssl_log`, no en `access_ssl_log`. | Línea base de Fase 1 y monitorización de Fase 4 corregidas; referencias de Fase 0 y §9 actualizadas. |
| M-2 | Mayor | Variables incompletas o dependientes de la fecha. | `BK` fijo (`/root/backups-adr010-php84`), `WP74` y `STG` en el bloque común; comprobación `test -n "$WPDB" && ls -l $BK/*.sql.gz` tras los dumps. |
| M-3 | Mayor | `pleskbackup -c` no existe. | Sustituido por `-exclude-files -exclude-mail -exclude-logs -exclude-databases -output-file`; eliminada la nota `[Probable]`. |
| M-4 | Mayor | El pool 8.4 de `phpstg` no replicaba producción. | Nuevo paso 1b en Fase 0: ajustes de §3.8 + `open_basedir = none` y verificación con `--show-php-settings`. |
| M-5 | Mayor | Rollback de Fase 3 incompleto (no existe `conf/php.ini`; los ajustes viven en la BD de Plesk). | Fase 1 guarda `php-settings-lmd.txt` y `wp-code.tgz`; Fase 3 congela actualizaciones automáticas; rollback restaura valores desde `php-settings-lmd.txt` (incluido `upload_tmp_dir`) y, si aplica, `wp-code.tgz`. §3.8 aclara el mecanismo. |
| M-6 | Mayor | El clon de Joomla podía enviar correo. | `public $mailonline = '0';` en la copia de `configuration.php`, verificado antes de abrirla. |
| m-1 | Menor | Query string en `/transparencia`. | Cubierto con `$is_args$args`. |
| m-2 | Menor | Docroot vacío y herencia de ajustes. | `-empty-document-root true`; verificación de `open_basedir`/`upload_tmp_dir` en Fase 1 (paso 5); nota de herencia en §3.2. |
| m-3 | Menor | Contraseña visible en `-passwd`. | `PSA_PASSWORD="$PASS" ... -passwd ""`; nota sobre `wp config set` en staging. |
| m-4 | Menor | `chown`/`chmod` de `vhost*.conf` alteraba sus permisos reales. | Sobrescritura con `cat >` conservando `root:nginx 600` y `root:www-data 600` (también en rollback). |
| m-5 | Menor | Sintaxis de `subdomain --remove`. | `plesk bin subdomain --remove <nombre> -domain lmd.gob.do` (corregido el 2026-12-15: `-subdomains` da "Unknown option" en Plesk 18.0.82). |
| m-6 | Menor | El cambio de handler probado fue el del sitio que enruta. | Redacción corregida en §2, §4 (R6, R11) y §6; independencia del pool hijo marcada como `[Probable]` con evidencia indirecta. |
| m-7 | Menor | Beneficio de `security.limit_extensions` sobrevalorado. | Redactado como endurecimiento (quita `.phar`); fila de `imagen.jpg/x.php` → 403 añadida en §6.1. |
| m-8 | Menor | Rollback de Fase 3 sin verificación del pool 7.4. | Comprobación de servicio, socket y ExecStart, con ciclo 82 → 74 si fallan. |
| m-9 | Menor | Fase 1 descrita como "sin impacto". | Documentada la recarga controlada de nginx/Apache. |
| m-10 | Menor | Limpieza con `rm -rf` sin salvaguardas. | Bucle `test -d ... && rm -rf --one-file-system --`; añadido `/root/vhost_nginx.v2`. |

§6 actualizada con la tabla de la ronda 2.

### Ejecución (2026-12-10)
- Fase 0 parcial: pasos 7 y 9 superados; resto bloqueado por permiso de clonado de BD. Evidencia: [[Ejecucion - ADR 010 Fase 0 parcial]]. Producción sin cambios.
- Ronda 2 (mismo día, BD autorizada por el dueño): Fase 0 cumplida con pendientes de navegador para qa-engineer. Correcciones al procedimiento detectadas (aplicar en la próxima revisión del ADR):
  - Paso 1: tras el rsync, el docroot del clon debe quedar `$U:psaserv` 755 (con `psacln` Apache devuelve 403).
  - Paso 8: excluir `configuration.php` del rsync del Joomla y crearlo editado aparte (evita una ventana con el clon apuntando a la BD de producción y `mailonline=1`).
  - Paso 1b: `opcache.*`, `error_log` y `upload_tmp_dir` van con `-additional-settings`, no con `-settings`.
  - Paso 5: hacer el login de QA con `WP_DEBUG` false (con true, nginx da 502 "upstream sent too big header").
- QA de Fase 0 (2026-12-11): APROBADO, sin bloqueantes. Ver [[QA - adr-010-php84-wordpress-transparencia-php74]]. Pendiente: verificación visual del dueño en navegador antes de la compuerta G1.
- Fase 0 cerrada (2026-12-11): verificación visual del dueño conforme. Siguiente: compuerta G1 (Fase 1 en producción).
- Fase 1 completada en producción (2026-12-11), code review APROBADO: [[Ejecucion - ADR 010 Fase 1]]. Siguiente: compuerta G2.
- Fase 2 aplicada en producción (2026-12-11 09:24 AST), code review APROBADO: [[Ejecucion - ADR 010 Fase 2]]. Observación 24 h; G3 no antes de 2026-12-12 09:24 AST.
- Fase 3 aplicada (2026-12-15 09:17 AST), code review APROBADO: [[Ejecucion - ADR 010 Fase 3]]. Fase 4 en observación.
- Pendientes post Fase 3 ejecutados (2026-12-15 15:37 a 15:39 AST): limpieza §7, bloqueo de `/wp-settings.php` en nginx y `htaccess.txt` movido a copias: [[Ejecucion - ADR 010 Pendientes post Fase 3]].
