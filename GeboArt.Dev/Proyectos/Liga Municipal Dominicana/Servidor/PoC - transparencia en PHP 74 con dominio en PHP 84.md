---
tags: [portal-institucional-lmd, poc]
fecha: 2026-12-10
---

Relacionado: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[Servidor - srvadm01 (LMD)]] · [[LMD]]

# PoC: dominio en PHP 8.4 + solo /transparencia/ en pool PHP 7.4 (staging phpstg.lmd.gob.do) - 2026-12-10

Resultado: FUNCIONA. Produccion lmd.gob.do no tocada (solo lectura del .htaccess de transparencia y lint).

## 1. Creacion de subdominios
```
plesk bin php_handler --list     # ids: plesk-php74-fpm-dedicated, plesk-php82-fpm-dedicated, plesk-php84-fpm-dedicated (enabled)
plesk bin subdomain --create phpstg   -domain lmd.gob.do -www-root phpstg.lmd.gob.do -php true -php_handler_id plesk-php84-fpm-dedicated
plesk bin subdomain --create phpstg74 -domain lmd.gob.do -www-root phpstg.lmd.gob.do/transparencia -php true -php_handler_id plesk-php74-fpm-dedicated
```
- Problema: `subdomain --create` IGNORA -php_handler_id y hereda el handler del padre (7.4 dedicated). Para phpstg Plesk intento crear el servicio 7.4, fallo
  ("Service plesk-php74-fpm_phpstg.lmd.gob.do_17 doesn't exist") y revirtio la config FPM: phpstg quedo SIN socket. phpstg74 si se creo bien.
- Solucion: `plesk bin site --update phpstg.lmd.gob.do -php_handler_id plesk-php82-fpm-dedicated` y luego `... plesk-php84-fpm-dedicated`
  (a la primera con 84 directo no regenero el FPM; el ciclo 82->84 si creo `plesk-php84-fpm_phpstg.lmd.gob.do_17.service`).
- phpstg74 docroot = /var/www/vhosts/lmd.gob.do/phpstg.lmd.gob.do/transparencia (Plesk lo permitio; docroot anidado dentro del de phpstg).
  Plesk creo un index.html por defecto en ambos; se borraron.
- Sockets (srw-rw---- root:psaserv): /var/www/vhosts/system/phpstg.lmd.gob.do/php-fpm.sock (8.4) y /var/www/vhosts/system/phpstg74.lmd.gob.do/php-fpm.sock (7.4).
  Ambos pools corren como `lmd.gob.do_nuw51poyb7p:psacln` (mismo usuario que la suscripcion/produccion). Servicios systemd:
  plesk-php84-fpm_phpstg.lmd.gob.do_17.service, plesk-php74-fpm_phpstg74.lmd.gob.do_18.service.
- DNS: Plesk creo zona DNS local para phpstg.lmd.gob.do y phpstg74 (A ipv4.*, AAAA ipv6.*, CNAME www/ftp/mail, TXT SPF/DMARC...). Sin DNS publico.
  Para las pruebas se usa --resolve.

## 2. Contenido (propietario lmd.gob.do_nuw51poyb7p:psacln, dirs 755)
```
/var/www/vhosts/lmd.gob.do/phpstg.lmd.gob.do/
  index.php                    ROOT PHP_VERSION=.. SAPI=..
  .htaccess                    RewriteBase /; RewriteRule ^index\.php$ - [L]; !-f !-d -> /index.php [L]
  transparencia/index.php      TRANSP PHP_VERSION= PATH_INFO= SCRIPT_NAME= REQUEST_URI=
  transparencia/administrator/index.php   ADMIN ...
  transparencia/.htaccess      copia literal del Joomla de produccion (6900 B)
  transparencia/media/test.css, transparencia/images/test.txt, transparencia/secret.ini
```

## 3. Configuracion final (literal)
`/var/www/vhosts/system/phpstg.lmd.gob.do/conf/vhost_nginx.conf` (root:nginx 640; incluido al final de los server 443 por Plesk):
```
location = /transparencia { return 301 /transparencia/; }
location ^~ /transparencia/ {
	location ~ \.php(/.*)?$ {
		fastcgi_split_path_info ^(.+?\.php)(/.*)?$;
		fastcgi_param PATH_INFO $fastcgi_path_info;
		fastcgi_pass "unix:/var/www/vhosts/system/phpstg74.lmd.gob.do/php-fpm.sock";
		include /etc/nginx/fastcgi.conf;
		fastcgi_param HTTP_HOST $host;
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
`/var/www/vhosts/system/phpstg.lmd.gob.do/conf/vhost_ssl.conf` (root:psaserv 640; Plesk lo incluye en httpd.conf linea 87 dentro del VirtualHost 7081):
```
<Directory "/var/www/vhosts/lmd.gob.do/phpstg.lmd.gob.do/transparencia">
	<IfModule mod_proxy_lock.c>
		ProxyLockSocket "unix:/var/www/vhosts/system/phpstg74.lmd.gob.do/php-fpm.sock"
	</IfModule>
	<IfModule mod_proxy_fcgi.c>
		ProxyFCGISetEnvIf "true" SERVER_ADDR "62.151.177.101"
		<Files ~ (\.php$)>
			SetHandler "proxy:unix:/var/www/vhosts/system/phpstg74.lmd.gob.do/php-fpm.sock|fcgi://127.0.0.1:9000"
		</Files>
	</IfModule>
</Directory>
```
`vhost.conf`: no creado (el vhost :7080 de Apache solo redirige a https; nginx ya redirige 80->443).
Aplicar: `plesk sbin httpdmng --reconfigure-domain phpstg.lmd.gob.do`; validado con `nginx -t` y `apache2ctl -t` (OK).

## 4. Problemas encontrados y resolucion
1. subdomain --create ignora handler: ver seccion 1.
2. mod_proxy_lock de Plesk: Apache RECHAZA (`proxy_lock: refused proxy backend unix:.../phpstg74.../php-fpm.sock`, 403) cualquier SetHandler a un socket distinto
   del declarado con `ProxyLockSocket` del vhost. Un 2o ProxyLockSocket a nivel VirtualHost SOBREESCRIBE el primero (rompio el 8.4 raiz). Solucion: poner
   `ProxyLockSocket` del 7.4 DENTRO de `<Directory .../transparencia>`; el lock del vhost (8.4) sigue valido fuera. Sin esto, /transparencia/ via Apache (SEF, directorio, .htaccess) da 403.
3. PATH_INFO vacio: con `try_files $uri $fastcgi_script_name =404;` (patron usado por Plesk y por el template propuesto) `$fastcgi_path_info` quedaba vacio
   (se reprodujo tambien en la ubicacion nativa de Plesk del raiz). Al quitar `try_files` PATH_INFO es correcto (/component/k2/item/1). Un .php inexistente
   sigue dando 404 ("File not found." de FPM). Nota: en produccion hoy PATH_INFO esta en realidad vacio en nginx (Joomla usa REQUEST_URI); con este diseno mejora.
4. Aviso: tras `--reconfigure-domain` esperar ~2-3 s antes de probar (reload nginx asincrono); mis primeras lecturas iban un paso por detras.
5. ModSecurity (Comodo WAF) bloquea .ini con 403 (secret.ini) - no es PHP, bien.
6. Mayusculas: /Transparencia/ NO coincide con ^~ (case-sensitive) -> cae al sitio raiz 8.4 (200 ROOT; en WP real seria el 404 de WordPress). /Transparencia/index.php -> 404 nginx
   (no existe en FS case-sensitive). No hay fuga de PHP 8.4 sobre archivos de Joomla.

## 5. Pruebas (curl -sk --resolve phpstg.lmd.gob.do:443:62.151.177.101 -H 'X-Forwarded-Proto: https' https://phpstg.lmd.gob.do<ruta>) - configuracion final
| Ruta | Codigo | Resultado |
|---|---|---|
| / | 200 | ROOT 8.4.28 fpm-fcgi |
| /cualquier/ruta-wp | 200 | ROOT 8.4.28 (Apache rewrite -> /index.php) |
| /transparencia | 301 | Location https://phpstg.lmd.gob.do/transparencia/ |
| /transparencia/ | 200 | TRANSP 7.4.33 SCRIPT_NAME=/transparencia/index.php |
| /transparencia/index.php | 200 | TRANSP 7.4.33 PATH_INFO= |
| /transparencia/index.php/component/k2/item/1 | 200 | TRANSP 7.4.33 PATH_INFO=/component/k2/item/1 |
| /transparencia/administrator/ | 200 | ADMIN 7.4.33 |
| /transparencia/administrator/index.php | 200 | ADMIN 7.4.33 |
| /transparencia/algo-sef | 200 | TRANSP 7.4.33 (por Apache+.htaccess Joomla; SCRIPT_NAME=/transparencia/index.php, REQUEST_URI=/transparencia/algo-sef) |
| /transparencia/media/test.css | 200 | body{color:red} |
| /transparencia/images/test.txt | 200 | static-ok |
| /transparencia/noexiste.php | 404 | File not found. |
| /transparencia/secret.ini | 403 | ModSecurity (no se sirve) |
| /Transparencia/ | 200 | ROOT 8.4.28 |
| /Transparencia/index.php | 404 | nginx |
Apache directo (`curl -sk -H 'Host: phpstg.lmd.gob.do' https://127.0.0.1:7081<ruta>`):
- /transparencia/index.php/x/y -> TRANSP 7.4.33 PATH_INFO=/x/y
- /transparencia/algo-sef -> TRANSP 7.4.33
- /transparencia/administrator/index.php -> ADMIN 7.4.33
- /index.php -> ROOT 8.4.28

## 6. Persistencia
- 2a `--reconfigure-domain phpstg.lmd.gob.do`: md5 de vhost_nginx.conf y vhost_ssl.conf identicos; nginx -t / apache2ctl -t OK; todas las pruebas identicas (7.4 en /transparencia, 8.4 raiz).
- Cambio handler padre 8.4 -> 8.2 (`plesk bin site --update phpstg.lmd.gob.do -php_handler_id plesk-php82-fpm-dedicated`): raiz y /Transparencia/ pasan a 8.2.36,
  /transparencia/* sigue 7.4.33 (incluido Apache directo y SEF); ficheros vhost_* intactos. Vuelta a 8.4: raiz 8.4.28, /transparencia/ 7.4.33. Se conserva todo. Socket del padre se recrea; el de phpstg74 no cambia.
  (Comprobar: el pool 7.4 depende de la existencia del subdominio phpstg74 / su servicio systemd; en produccion bastaria un subdominio auxiliar equivalente.)

## 7. Lint PHP de WordPress (solo lectura, `php -l`, 8263 archivos .php en plugins + themes/whitehall + mu-plugins)
- PHP 8.4.28: 0 errores de sintaxis (Parse/Fatal). 1 warning: `Merlin_Logger::__wakeup() must have public visibility` en themes/whitehall/demo-import/includes/class-merlin-logger.php:194.
- PHP 8.2.36: igual (0 errores, mismo warning).
- ionCube (`grep -rli "ioncube\|sg_load"` en plugins, whitehall, mu-plugins): 0 coincidencias.
- Limite: el lint solo detecta sintaxis; deprecaciones/incompatibilidades en tiempo de ejecucion (p.ej. propiedades dinamicas 8.2, parametros implicitos nullable 8.4) requieren pruebas funcionales.

## 8. Rollback / limpieza (NO ejecutado; subdominios dejados para el dueno)
```
plesk bin subdomain --remove phpstg74 -domain lmd.gob.do
plesk bin subdomain --remove phpstg   -domain lmd.gob.do
rm -rf /var/www/vhosts/lmd.gob.do/phpstg.lmd.gob.do      # si Plesk deja el docroot
rm -f /root/t_phpstg.sh                                   # script de pruebas en el servidor
```
(quitar phpstg74 primero; su docroot esta dentro del de phpstg). Los vhost_*.conf se eliminan con el dominio; si no, `rm /var/www/vhosts/system/phpstg*.lmd.gob.do/conf/vhost_*.conf`.

## Ronda 2 - correcciones de revision (B-1, m-1)
Origen de las reglas: /var/www/vhosts/system/lmd.gob.do/conf/nginx.conf lineas ~111-115 y 158-187 (solo lectura). Se omiten las de author-scan y bot protection (no son del PHP de transparencia).
Las regex anidadas dentro de `^~ /transparencia/` se evaluan en orden; las de denegacion van antes del location .php. Backup de la version anterior en el servidor: /root/vhost_nginx.v2.

vhost_nginx.conf final (/var/www/vhosts/system/phpstg.lmd.gob.do/conf/):
```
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
	location ~ \.php(/.*)?$ {
		fastcgi_split_path_info ^(.+?\.php)(/.*)?$;
		fastcgi_param PATH_INFO $fastcgi_path_info;
		fastcgi_pass "unix:/var/www/vhosts/system/phpstg74.lmd.gob.do/php-fpm.sock";
		include /etc/nginx/fastcgi.conf;
		fastcgi_param HTTP_HOST $host;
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
vhost_ssl.conf sin cambios. Ficheros de prueba nuevos (propietario lmd.gob.do_nuw51poyb7p:psacln): libraries/src/Cache/Cache.php, administrator/components/com_akeeba/CHANGELOG.php, README.php (imprimen EXECUTED), x.log, .htaccess-test.

Resultados (nginx -t OK, reconfigure, espera 3 s):
| Ruta | Codigo | Nota |
|---|---|---|
| /transparencia/libraries/src/Cache/Cache.php | 403 | sin EXECUTED (regla /cache/) |
| /transparencia/administrator/components/com_akeeba/CHANGELOG.php | 403 | sin EXECUTED |
| /transparencia/README.php | 403 | sin EXECUTED |
| /transparencia/x.log | 403 | |
| /transparencia/.htaccess-test | 403 | |
| /transparencia?a=1 | 301 | Location https://phpstg.lmd.gob.do/transparencia/?a=1 |
| / , /cualquier/ruta-wp | 200 | ROOT 8.4.28 |
| /transparencia | 301 | /transparencia/ |
| /transparencia/ | 200 | TRANSP 7.4.33 |
| /transparencia/index.php | 200 | TRANSP 7.4.33 |
| /transparencia/index.php/component/k2/item/1 | 200 | 7.4.33 PATH_INFO=/component/k2/item/1 |
| /transparencia/administrator/ , /administrator/index.php | 200 | ADMIN 7.4.33 |
| /transparencia/algo-sef | 200 | TRANSP 7.4.33 |
| /transparencia/media/test.css , /images/test.txt | 200 | contenido correcto |
| /transparencia/noexiste.php | 404 | File not found. |
| /transparencia/secret.ini | 403 | ahora lo deniega nginx (antes ModSecurity) |
| /Transparencia/ , /Transparencia/index.php | 200 ROOT 8.4 / 404 | sin cambios |
| Apache directo: index.php/x/y, algo-sef, administrator/index.php | 200 | 7.4.33 ; /index.php 8.4.28 |
Nota: la regla `-config` no afecta a Joomla (configuration.php no tiene guion); si una extension real usa nombres como *-sample.php o changelog.php se bloqueara igual que en produccion hoy.
