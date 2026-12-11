---
tags: [portal-institucional-lmd, ejecucion]
---

Relacionado: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[Portal Institucional]]

**Estado (2026-12-10):** Fase 0 cumplida con pendientes. Ronda 1: pasos 7 y 9. Ronda 2 (con autorización del dueño para clonar las BD): pasos 1, 1b, 2, 3, 5 (curl/WP-CLI), 6 y 8. 0 Fatal/Parse/Uncaught en PHP 8.4; ningún plugin falla. Pendiente: pruebas de navegador de qa-engineer antes de G1. Producción intacta (vhost*.conf md5 68b329da…, handler 7.4 sin cambios, / y /transparencia/ en 200).

# Fase 0 ADR 010 (alcance reducido, sin BD) - 2026-12-10

Alcance: pasos 7 y 9 sobre phpstg/phpstg74 y salud de transparencia en produccion (solo lectura). No se toco ninguna BD, ni credenciales, ni se copiaron archivos WP/Joomla.

## 1. Paso 7 - docroot separado del auxiliar
- Valor anterior de www-root de phpstg74: `/var/www/vhosts/lmd.gob.do/phpstg.lmd.gob.do/transparencia` (rollback: `plesk bin site --update phpstg74.lmd.gob.do -www-root phpstg.lmd.gob.do/transparencia`). No fue necesario.
- `plesk bin site --update phpstg74.lmd.gob.do -www-root phpstg74-aux.lmd.gob.do` -> SUCCESS. Nuevo www-root: `/var/www/vhosts/lmd.gob.do/phpstg74-aux.lmd.gob.do` (dir creado, vacio).
- `plesk sbin httpdmng --reconfigure-domain phpstg.lmd.gob.do` RC=0; sleep 3; `nginx -t` y `apache2ctl -t` OK.

| Ruta (phpstg) | Antes | Despues |
|---|---|---|
| /transparencia/ | 200 TRANSP 7.4.33 | 200 TRANSP 7.4.33 |
| /transparencia/index.php/x | 200 7.4.33 PATH_INFO=/x | 200 7.4.33 PATH_INFO=/x |
| /transparencia/algo-sef | 200 7.4.33 | 200 7.4.33 |
| /transparencia | 301 | 301 |
| / | 200 ROOT 8.4.28 | 200 ROOT 8.4.28 |

Resultado: SUPERADO (docroot desacoplado, sigue 7.4 en /transparencia/, 8.4 en raiz).

## 2. Paso 9 - seguridad de enrutado (phpstg, tras paso 7)
| Ruta | Esperado | Obtenido | Ejecutado |
|---|---|---|---|
| /transparencia/media/test.css/x.php | 403 o 404 | 403 | no |
| /transparencia/noexiste.php | 404 | 404 | no |
| /transparencia/secret.ini | 403 | 403 | no |
| /transparencia/libraries/src/Cache/Cache.php | 403 | 403 | no (sin EXECUTED) |
| /transparencia/administrator/components/com_akeeba/CHANGELOG.php | 403 | 403 | no (sin EXECUTED) |
| /transparencia?a=1 | 301 | 301 -> https://phpstg.lmd.gob.do/transparencia/?a=1 | n/a |

Resultado: 6/6 SUPERADAS.

## 3. Salud de transparencia en produccion (solo lectura, 2026-12-10 ~23:05 AST)
Nota: el log `proxy_access_ssl_log` no existe en `/var/www/vhosts/system/lmd.gob.do/logs/`; se uso `access_ssl_log` (mismo formato, 1.2 MB, actualizado a las 23:04). URLs tomadas de sus ultimas 6000 lineas con 200.

Formato: codigo / bytes / segundos / titulo. Publico = https://lmd.gob.do (Cloudflare); Origen = --resolve 62.151.177.101 + X-Forwarded-Proto.

| # | URL | Publico | Origen |
|---|---|---|---|
| 1 | /transparencia/ | 200 / 62772 / 0.85 / Inicio | 200 / 61423 / 0.50 / Inicio |
| 2 | index.php/oai/manual-de-procedimientos-de-la-oai | 200 / 42505 / 0.52 / Manual de procedimientos de la OAI | 200 / 41156 / 0.41 |
| 3 | index.php/declaracion-jurada/category/1109-2021-2025 | 200 / 38743 / 0.45 / Declaraciones juradas de Patrimonio | 200 / 37394 / 0.42 |
| 4 | index.php/compras-y-contrataciones/estado-de-cuentas-de-suplidores/category/1048-febrero | 200 / 42538 / 0.41 / Estado de cuentas de suplidores | 200 / 41189 / 0.40 |
| 5 | index.php/component/phocadownload/category/1745-... | 200 / 53999 / 0.47 / LMD-DAF-CM-2023-0020 | 200 / 52650 / 0.56 |
| 6 | index.php/recursos-humanos | 200 / 41243 / 0.43 / Recursos humanos | 200 / 39894 / 0.43 |
| 7 | index.php/recursos-humanos/nomina | 200 / 44291 / 0.43 / Nomina de empleados | 200 / 42942 / 0.50 |
| 8 | .../nomina/category/2444-2026nom | 200 / 44410 / 0.40 / Nomina - 2026 | 200 / 43061 / 0.39 |
| 9 | .../nomina/category/2447-oct-nom26 | 200 / 45812 / 0.35 / Nomina - Octubre | 200 / 44463 / 0.42 |
| 10 | index.php/component/phocadownload/category/1713-... | 200 / 54349 / 0.29 / LMD-DAF-CM-2023-0009 | 200 / 53000 / 0.39 |
| extra | index.php?id=223&layout=item&option=com_k2&view=item | 200 / 56747 / 0.39 / "[Error 404] La pagina que esta..." | 200 / 55398 / 0.49 / igual |
| D1 | phocadownload/.../SORTEODEOBRASSEPTIEMBRE2021.pdf | 200 / 125390 / 0.34 | 200 / 125390 / 0.49 |
| D2 | phocadownload/Organigrama/2026/RESOLUCION MOF LIGA MUNICIPAL.pdf | 200 / 387612 / 0.50 | 200 / 387612 / 0.58 |
| D3 | phocadownload/.../EMMIENDA AL PLIEGO DE CONDICIONES-II.pdf | 200 / 2339326 / 0.76 | 200 / 2339326 / 0.92 |
| A | /transparencia/administrator/ | 302 / 143 / 0.22 (Www-Authenticate: Cloudflare-Access, esperado) | 200 / 7442 / 0.30 / Administration |

Las descargas son PDF (sin titulo HTML); tamanos identicos publico/origen. La diferencia de ~1.3 KB en paginas HTML entre publico y origen es inyeccion de Cloudflare (misma en todas). El item K2 id=223 devuelve HTTP 200 con cuerpo "Error 404" en ambos caminos (soft 404 del Joomla; no es regresion de infraestructura, pero conviene revisar si ese contenido fue retirado).

### Errores ultimas 24 h (23:05 del 9-dic a 23:05 del 10-dic)
- `error_log` (Apache): 39 lineas totales, 30 con /transparencia (todas AH01071 envolviendo PHP Warning); 0 Fatal/Parse/Uncaught.
- `php-fpm_error.log` (pool lmd.gob.do): 4646 lineas totales, 1818 con /transparencia; 0 Fatal/Parse/Uncaught. Todo son Warnings preexistentes de PHP 7.4: `undefined constant fromname` (602), `count()` (454), `themeParams` (381), `colorUno`/`colorTres` (127 c/u). Sin errores nuevos de infraestructura.
- Hay 2 avisos de arranque `Unable to set php_value 'opcache.jit*'` (06:56, no relacionados).

### Configuracion
- `vhost.conf`, `vhost_nginx.conf`, `vhost_ssl.conf` de lmd.gob.do: md5 `68b329da9893e34099c7d8ad5cb9c940` los 3 (1 byte, vacios) -> sin cambios.
- Handler PHP del dominio: servicio `plesk-php74-fpm_lmd.gob.do_1` activo; `nginx.conf` y `httpd.conf` apuntan a `/var/www/vhosts/system/lmd.gob.do/php-fpm.sock` (socket del 9-dic 06:26, anterior a esta sesion). httpd.conf/nginx.conf del dominio con mtime 17:00 (reconfiguraciones de la PoC) y tamanos identicos a sus `.bak`. Sin cambio de handler.
- Servicios 7.4 (prod y phpstg74) y 8.4 (phpstg) activos.

Veredicto: transparencia en produccion OK. Produccion no fue modificada (solo GET por HTTP y lectura de logs/estado).

## 4. Pendiente por permiso de BD
Pasos 1 (rsync de WP), 1b (ajuste pool phpstg a produccion; no requiere BD pero depende del clon), 2 (dump/restore y BD lmd_wp_phpstg), 3 (neutralizar clon, search-replace con WP-CLI), 5 (smoke test WP en 8.4), 6 (revision de logs de phpstg con trafico WP), 8 (clon Joomla con BD lmd_transp_phpstg). Pasos 4 (hosts, trabajo del equipo de pruebas), 7 y 9 hechos/independientes de BD.

---

# Ronda 2 - pasos con BD (2026-12-10, 23:15 a 23:40 AST)

Autorizacion: "Autorizo el acceso" del dueno. La credencial de Plesk se uso solo para `mysqldump` (lectura) de las 2 BD de produccion y para crear/restaurar `lmd_wp_phpstg` y `lmd_transp_phpstg`. No se imprimio ni se copio ninguna contrasena; las nuevas de las BD del clon se generaron con `openssl` y se inyectaron sin mostrarlas. Produccion solo en lectura.

## R2.1 Pasos ejecutados
| Paso | Resultado | Evidencia |
|---|---|---|
| 1 rsync WP -> `$STG` | OK, 3.3 GB, 18 s, exclusiones del ADR | `$STG/transparencia` preservado hasta el paso 8 |
| 1b pool 8.4 de phpstg | OK | `show-php-settings`: memory 512M, post/upload 22M, open_basedir none, error_reporting E_ALL, opcache 20000/256/64, jit disable; `etc/php.ini` coincide. Respaldo del estado previo en `$BK/php-settings-phpstg-before.txt` |
| 2 dump/restore WP | OK | dump 12.2 MB, 78 tablas origen = 78 en `lmd_wp_phpstg`; `wp config get DB_NAME/DB_USER` y `db query` confirman que el clon apunta a `lmd_wp_phpstg` antes de cada escritura |
| 3 neutralizacion WP | OK, verificada | `DISABLE_WP_CRON=true`; `blog_public=0` (ademas filtro en mu-plugin); mu-plugin `zz-staging-neutralize.php` con `pre_wp_mail` => `wp_mail()` devuelve `false`; gosmtp, gosmtp-pro, google-site-kit, shortpixel, media-file-renamer, ilovepdf y akismet desactivados (0 activos); mu-plugin `sso.php` retirado del clon (SSO de hosting); WP_DEBUG true, DISPLAY false. Tras enviar un WPForms real al clon: `maillog` sin ningun mensaje saliente |
| 3 URLs | OK | search-replace 2367 + 2 reemplazos (https y http), `--skip-columns=guid`; siteurl/home = `https://phpstg.lmd.gob.do`; `elementor replace-urls` 0 filas restantes; `flush-css` OK. `.htaccess` del clon: anadida `RewriteCond %{HTTPS} !=on` (la regla 2 redirigiria a lmd.gob.do solo para `www`, no afecta) |
| 5 smoke (curl/WP-CLI) | OK, ver R2.2 | |
| 6 logs | OK, ver R2.3 | |
| 8 clon Joomla | OK | rsync 7.1 GB (disco: 637 GB libres, no se excluyo phocadownload), `lmd_transp_phpstg` 118 tablas = 118 origen; `configuration.php` del clon: `$db`, `$user`, `$password`, `$log_path`, `$tmp_path` del clon, `mailonline='0'` (grep verificado ANTES de abrir; conexion mysqli del clon comprobada con 0 referencias a la BD de produccion en el archivo); `upload_tmp_dir` de phpstg74 = `$STG/transparencia/tmp` (php.ini y php-fpm.conf) |
| 9 (repetido con Joomla real) | 6/6 OK | media/test.css/x.php 404, noexiste.php 404, secret.ini 403, Cache.php 403, CHANGELOG.php 403, `/transparencia?a=1` 301; `/transparencia/` 200 7.4 |

Incidencias del procedimiento (corregidas, sin impacto en produccion):
1. `chown -R $U:psacln $STG` dejo el docroot `phpstg` en `psacln` y Apache dio 403 (".htaccess ilegible"). Corregido: `$STG` = `U:psaserv` 755. Anadir al ADR (paso 1: `chown -R` y despues `chown $U:psaserv $STG`).
2. Entre el rsync del paso 8 y la edicion del `configuration.php`, la copia apuntaba brevemente a la BD de produccion y con `mailonline=1` (ventana de segundos, sin trafico; solo se ejecuto el comando de edicion en la misma sesion). Recomendacion para el ADR: ejecutar el paso 8 con `--exclude=/configuration.php` y crear el del clon aparte.
3. Directivas `opcache.*` y `error_log` se aplican con `-additional-settings`, no con `-settings`; `upload_tmp_dir` tambien (en phpstg74 `-settings` no lo cambio).
4. WP_DEBUG=true + `error_reporting=E_ALL` provoca **502 en `/wp-login.php?reauth=1` y en `/wp-admin/` sin sesion** (nginx: "upstream sent too big header"): los avisos van por stderr de FPM antes de las cabeceras y desbordan el buffer. Es un artefacto de depuracion (con WP_DEBUG false: 200; produccion tiene WP_DEBUG false). No bloquea la Fase 0, pero el QA debe hacer el login con WP_DEBUG false, o poner `WP_DEBUG_LOG` a ruta absoluta. Con sesion iniciada, wp-admin responde 200 con debug activo.

## R2.2 Smoke test WordPress en 8.4 y Joomla (curl, produccion vs clon)
WordPress (origen vs `phpstg`; codigo/bytes; la diferencia de ~1 KB es la URL del host y la inyeccion de Cloudflare solo en produccion publica; los titulos coinciden en todas):
- 200 en: `/`, `/noticias/`, entrada (`?p=13622`), pagina Elementor (himno-lmd, Subsecretarias, SISMAP, Servicios, Juridico-Legal con WPForms, Obras Publicas, Extensiones con ninja-tables), `/?s=liga`, `/wp-json/`, `/wp-json/wp/v2/posts`, `/wp-login.php`, `/foro/`, `/feed/`, `/sitemap.xml`, `/robots.txt` (clon con `Disallow` por blog_public=0), `/wp-sitemap.xml`, `/wp-cron.php`. `/xmlrpc.php`: 403 produccion (regla de produccion) vs 405 clon; sin relevancia para PHP 8.4.
- 0 coincidencias de "critical error / Fatal / Uncaught" en el HTML de las 26 URLs publicas y de 23 pantallas de wp-admin.
- wp-admin autenticado (usuario temporal `qastg` creado en la BD del clon, eliminado al final): escritorio, entradas, paginas, medios, usuarios, plugins, temas, ajustes, Elementor (home), WPForms (resumen y entradas), Ninja Tables, wpForo (ajustes y addons), User Role Editor, Activity Log (`page=activity-log-page`), Site Health, SiteSEO, Smart Slider, WP Accessibility, editor de Elementor sobre `historia` (8293) y edicion de una entrada: todo 200.
- Elementor guarda: `save_builder` sobre pagina 8293 respondio `success:true`, `post_modified` actualizado y 2 revisiones.
- WPForms (form 7508, pagina Juridico-Legal): envio por `admin-ajax` => `success:true`, entradas 195 -> 196 (registrada), correo bloqueado (`maillog` sin envios).
- Subida de imagen PNG de 20.3 MB por `async-upload.php`: 200 `success:true` (adjunto eliminado luego).
- `wp cron event run --due-now`: 4 eventos ejecutados sin error.
- Foro: `/foro/` 200 igual que produccion; las URLs de tema que probe dan 404 en produccion y clon por igual (no son URLs validas); listar y publicar respuesta queda para navegador.
Joomla (clon en `/transparencia/` sobre phpstg74 7.4):
- 10 URLs `index.php/...` (oai, declaracion-jurada, estado de cuentas, recursos humanos, nomina x3, phocadownload x2, oai/manual): 200 en ambos, mismo titulo, diferencia de +42 bytes (host). Portada, item K2 223 (soft-404 que ya existe en produccion), busqueda `com_search`, pantalla de `administrator/`: 200 y mismo titulo. 3 descargas PDF de phocadownload: 200 y tamano identico. `/transparencia/index.php/x` y `/algo-sef`: 302 al item K2 223 igual que produccion.

## R2.3 Logs de phpstg (pool 8.4 `php-fpm_error.log`, `error_log` Apache, WP-CLI 8.4)
- **Fatal / Parse / Uncaught: 0** en `php-fpm_error.log` (818 lineas), `error_log` (99), `php_app_errors.log` (0) y WP-CLI (248).
- Totales: 901 Deprecated, 607 Notice, 34 Warning.
- Deprecated por origen: tema whitehall 297 (propiedades dinamicas, clase Merlin/Base), elementor 199 (nullable implicito en php-di vendor; `get_style_controls`, `get_active_controls`, php-di), wpforms 86 (`${var}` en cadenas x34, ActionScheduler nullable), wp-includes (core) 50 (paso de null a string), elementor-pro 12 (php-di). Sin Deprecated en: ninja-tables, smart-slider, user-role-editor, aryo, siteseo, pdf-viewer, wpforo (solo Warning).
- Warning (distintos): whitehall `Merlin_Logger::__wakeup()` visibilidad; wpforms `wpforms.php:52` clave "path" indefinida; elementor `filter-sidebar-upgrade-by-license.php:31` clave `sidebar_upgrade` null (relacionado con licencia en el clon); wpforo `Members.php:2303-2305` offset en null.
- Notice: `_load_textdomain_just_in_time` (WP 6.7) por health-check, wpforms, wpforms-lite y whitehall (cosmetico).
- Ninguno esta en una ruta que rompa la salida; todos son avisos no fatales (en produccion `error_reporting=22519` no los muestra ni registra).

## R2.4 Pendiente para qa-engineer (requiere navegador)
1. Portada: render visual de smart-slider y comparacion visual con produccion; 3 paginas Elementor completas (JS).
2. Editor de Elementor en el navegador (carga de widgets, guardar con el boton) y subida desde la biblioteca de medios.
3. wpForo: listar foros, abrir un tema real, publicar una respuesta de prueba (revisar que no envie correo).
4. WPForms con validacion JS y captcha, y pagina con ninja-tables (ordenar/buscar), `pdf-viewer-for-elementor` (no hay pagina en BD que lo use: confirmar), UserWay/WP Accessibility.
5. Login real a wp-admin con WP_DEBUG false (ver incidencia 4).
6. Joomla: formulario `com_uniform` (confirmar que no envia correo; `mailonline=0`), una descarga de phocadownload desde la UI, navegacion de `administrator/` autenticada (requiere credencial de Joomla que no se toco), K2 categoria.
7. Hosts del equipo de pruebas: `62.151.177.101 phpstg.lmd.gob.do` (paso 4). Credencial para wp-admin: crear un usuario temporal con WP-CLI en el clon; no hay credenciales guardadas.

## R2.5 Produccion intacta (comprobado al final)
- md5 de `vhost.conf`, `vhost_nginx.conf`, `vhost_ssl.conf` de lmd.gob.do = `68b329da9893e34099c7d8ad5cb9c940` (los 3).
- Handler de lmd.gob.do `plesk-php74-fpm-dedicated`, socket `/var/www/vhosts/system/lmd.gob.do/php-fpm.sock`, servicio activo; `nginx.conf`/`httpd.conf` con mtime 17:00 (sin cambios en esta ronda).
- `https://lmd.gob.do/` 200 y `/transparencia/` 200 (origen). `.htaccess`, `wp-config.php` (17:54, previo) y `configuration.php` (4-sep) de produccion sin cambios.
- Solo se hicieron: `mysqldump` de 2 BD, `rsync` en modo lectura, `wp ... config get` de lectura y GET por HTTP. Una solicitud GET a `https://lmd.gob.do/wp-cron.php` formo parte de la bateria de comparacion: con `DISABLE_WP_CRON` solo ejecuta los eventos vencidos que el cron del sistema ejecuta cada 5 min; no es una escritura de configuracion, pero se registra por transparencia.
- Archivos de respaldo del clon en `/root/backups-adr010-php84` (root 700): dumps `stg-src-*.sql.gz`, ajustes previos de ambos pools, `.htaccess` originales del clon y tgz de la PoC de transparencia. Retirados los `wp-config`/`configuration.php` originales copiados.

## R2.6 Veredicto del criterio de salida de Fase 0
| Criterio | Estado |
|---|---|
| 0 Fatal/Parse/Uncaught en logs de phpstg durante el smoke | CUMPLIDO (0 en 4 fuentes) |
| Paginas de la lista en 200 con contenido equivalente | CUMPLIDO (26 URLs publicas + 23 pantallas admin, titulos iguales); excepcion explicada: login con WP_DEBUG=true da 502 (artefacto) |
| Formularios con entrada registrada | CUMPLIDO para WPForms (195 -> 196, correo bloqueado); wpForo y com_uniform pendientes de navegador |
| Elementor guarda | CUMPLIDO (save_builder success, revisiones creadas) |
| Deprecaciones inventariadas, ninguna en ruta critica sin plan | CUMPLIDO (R2.3); plan: no tocar produccion; los avisos son de vendor (php-di en elementor/elementor-pro), whitehall (tema) y wpforms, actualizables en Fase 3 o silenciados por `error_reporting=22519` |
| Pasos 7 y 9 superados | CUMPLIDO (ronda 1 y repetidos con Joomla real) |
| Paso 8 superado | CUMPLIDO en lo automatizable; `com_uniform` y descarga por UI pendientes |

**Veredicto: CUMPLIDO CON PENDIENTES.** El criterio tecnico (sin fatales, paginas, Elementor, WPForms, subida de 20 MB, cron, Joomla en 7.4) pasa. Antes de pedir G1/G2, qa-engineer debe cerrar R2.4 (navegador), en particular wpForo, com_uniform y el login con WP_DEBUG false. Ningun plugin fallo en 8.4; no hizo falta repetir con 8.3 ni actualizar nada.

## Ajuste posterior (2026-12-11)
- `WP_DEBUG` del clon pasado a `false` para la revisión visual del dueño: con `true`, `wp-login.php` daba 502 (upstream sent too big header). Verificado: wp-login 200, wp-admin 302. Producción sin cambios.
