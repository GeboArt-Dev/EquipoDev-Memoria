---
tags: [portal-institucional-lmd, qa]
---

# QA - ADR 010 Fase 0 (WordPress en PHP 8.4, transparencia en PHP 7.4)

Enlaces: [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[Portal Institucional]] · índice [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Inicio]]

- Fecha: 2026-12-11, 06:15 a 06:25 AST. Ejecutor: qa-engineer.
- Entorno: clon `phpstg.lmd.gob.do` (PHP 8.4, BD `lmd_wp_phpstg`) y `/transparencia/` (Joomla 3.10 clonado en PHP 7.4, BD `lmd_transp_phpstg`). Acceso con `curl -sk --resolve phpstg.lmd.gob.do:443:62.151.177.101 -H 'X-Forwarded-Proto: https'`.
- Entrada: informe de ejecución de la Fase 0 (ronda 2). Este QA cubre sus pendientes R2.4 salvo lo que exige navegador.
- Producción (lmd.gob.do): solo lecturas HTTP (descargas de phocadownload para comparar sha256). Cero escrituras.
- Credenciales: las contraseñas de los usuarios temporales se generaron con `openssl` y nunca se imprimieron ni anotaron.

## 0. Neutralización verificada antes de empezar

| Prueba | Esperado | Obtenido | Evidencia |
|---|---|---|---|
| mu-plugin `pre_wp_mail` | Presente y activo | OK | `wp-content/mu-plugins/zz-staging-neutralize.php` con `add_filter('pre_wp_mail','__return_false',PHP_INT_MAX)` y filtro `blog_public` |
| gosmtp / gosmtp-pro y otros plugins con API externa | Inactivos | OK | `wp plugin list --status=active` sin gosmtp, google-site-kit, shortpixel, media-file-renamer, ilovepdf, akismet |
| `mailonline` de Joomla | `'0'` | OK | `configuration.php` línea 46: `public $mailonline = '0';` |
| `blog_public` | 0 | OK | `wp option get blog_public` = 0 |
| Línea base `/var/log/maillog` | 247 líneas | 247 al final de todas las pruebas | 0 menciones a `invalid.example`, `qa-adr010`, `qa-tmp` |

## 1. Pruebas por pendiente

### P1. Smart Slider en portada y 3 páginas Elementor
Páginas: `/` (inicio), `/reportes/` (ID 7932), `/sigef-municipal/` (5210), `/subsecretarias/` (1150). Se extrajeron todos los `href/src` `.css` y `.js` locales del HTML y se pidió cada uno.

| Prueba | Esperado | Obtenido | Evidencia |
|---|---|---|---|
| HTML de `/` | 200, contiene Smart Slider | OK: 200 / 121 990 B, 8 marcadores `n2-ss-slider`, 11 tipos de widget Elementor | curl; slider presente solo en portada (esperado) |
| HTML `/reportes/` | 200 con widgets | OK: 200 / 152 893 B, 12 tipos de widget | curl |
| HTML `/sigef-municipal/` | 200 con widgets | OK: 200 / 100 262 B, 14 tipos de widget | curl |
| HTML `/subsecretarias/` | 200 con widgets | OK: 200 / 105 250 B, 11 tipos de widget | curl |
| CSS y JS referenciados | Todos 200 | OK: 79 + 70 + 72 + 69 = 290 recursos locales, 0 distintos de 200 | script de verificación; 1 recurso externo por página no probado (fuera del clon) |
| Render visual del slider y los widgets | Equivalente a producción | NO VERIFICABLE por curl | Verificación visual pendiente del dueño (ver sección 3) |

### P2. Editor de Elementor (`wp-admin/post.php?post=<id>&action=elementor`)
Usuario administrador temporal creado con WP-CLI, sesión por cookie, `WP_DEBUG` false.

| Prueba | Esperado | Obtenido | Evidencia |
|---|---|---|---|
| Editor página 5926 (inicio) | 200 sin error PHP | OK: 200 / 2 605 120 B, `elementorConfig` presente, 0 `Fatal/Uncaught/critical error` en el HTML | curl autenticado |
| Editor página 7932 (reportes) | 200 sin error PHP | OK: 200 / 2 453 776 B, 0 errores | curl autenticado |
| Editor página 1150 (subsecretarias) | 200 sin error PHP | OK: 200 / 2 387 620 B, 0 errores | curl autenticado |
| Log de PHP tras abrir los 3 editores | 0 Fatal/Parse/Uncaught | OK (ver sección 2) | `php-fpm_error.log` |
| Carga de widgets y botón Guardar en navegador | Funcional | NO VERIFICABLE por curl (el guardado vía `save_builder` ya pasó en la ronda 2) | Verificación visual pendiente del dueño |

### P3. wpForo (`/community/`, 3.2.6)
Nota: el foro vive en `/community/` (board slug `community`, página `foro` ID 6182 lo enlaza); `/foro/` responde 200 (página contenedor). `/foro/comunidad-municipal/...` da 404 igual que en la ronda 2 (URL no válida).

| Prueba | Esperado | Obtenido | Evidencia |
|---|---|---|---|
| Lista de foros | 200 con los 3 foros | OK: `/foro/` 200 / 168 357 B y `/community/` 200 / 169 350 B; foros "Categoría principal", "Comunidad municipal" y "¿Qué le preocupa de su comunidad?" | curl + `wpeu_wpforo_forums` |
| Ver tema (id 1) | 200 con 3 respuestas | OK: 200 / 232 004 B, título correcto | `/community/comunidad-municipal/innovacion-tecnologica-...` |
| Publicar respuesta con usuario temporal | 302 al ancla de la respuesta, fila nueva | OK: 302 a `#post-4`; `wpeu_wpforo_posts` 3 a 4, `userid`=138, `status`=0; cuerpo visible al recargar | POST del formulario con `wpfaction=post_add` y `_wpfnonce` real |
| Correo saliente al publicar | Ninguno | OK: `maillog` 247 a 247; cola `wpforo_email_queue` = 0 | `wc -l /var/log/maillog` |
| Eliminación de la respuesta | Conteos restaurados | OK: acción de la interfaz `wpforo_delete_ajax` devolvió `success:true`; posts 3, tema 3, foro 3 (valores originales) | admin-ajax + BD |
| Usuario temporal | Eliminado | OK: `wp user delete 138`, perfil wpForo borrado, 0 filas residuales | BD |

Intento previo fallido (documentado por transparencia): el primer POST sin cabecera `Referer` devolvió "Error 2252" (control antiabuso de wpForo) y no creó nada; el segundo, con `Referer`, publicó. No es un defecto.

### P4. Joomla `com_uniform`
Formulario 1 "Formulario de Solicitud de Información Pública", URL `transparencia/index.php?option=com_uniform&view=form&form_id=1` (200; el formulario apunta a `phpstg.lmd.gob.do`). La URL SEF `index.php/component/uniform/form/1` da 200 pero sin el formulario (muestra el diseño del sitio); no hay menú ni artículo que lo publique en el clon.

| Prueba | Esperado | Obtenido | Evidencia |
|---|---|---|---|
| Envío con captcha activo (como en producción) | Rechazo si falta el captcha | Rechazado: `Texto captcha incorrecto!`, 0 filas | El captcha es Google reCAPTCHA v1 (`recaptcha_ajax.js`), imposible de resolver por curl |
| Envío de prueba con captcha desactivado temporalmente en la BD del clon | Entrada registrada | OK: HTTP 200 con "Gracias por contactarnos...", `rmpea_jsn_uniform_submissions` 0 a 1 (id 1, form 1) y 13 filas en `submission_data` | Antes del envío se puso `form_captcha=0` solo en `lmd_transp_phpstg`; después se restauró a 1 |
| Correo | Nada en `/var/log/maillog` | OK: 247 líneas antes y después; 0 menciones a la dirección de prueba | `maillog` |
| Limpieza | Estado original | OK: submission y datos borrados, `form_captcha`=1, `form_submission_cout` y `form_last_submitted` devueltos a 0 y `2017-06-13 14:01:53` (valores de producción) | BD |

Limitación: el flujo con captcha real (reCAPTCHA v1, además obsoleto en Google) y la validación JS quedan para el dueño.

### P5. Descarga de phocadownload desde la interfaz
Se tomaron los enlaces `?download=` de la página de categoría (no la ruta física), con seguimiento de redirecciones, y se compararon con producción por sha256.

| Descarga | Esperado | Obtenido | Evidencia |
|---|---|---|---|
| Categoría 1745, `download=3347` | Redirige al PDF y descarga | OK: 303, luego 200 `application/pdf` 226 553 B, cabecera `%PDF-`, sha256 idéntico a producción | URL `.../category/1745-...?download=3347:informacion-general-...` |
| Categoría 1745, `download=3349` | idem | OK: 200, 1 911 200 B, sha256 idéntico | idem |
| Categoría 1713, `download=3048` | idem | OK: 200, 1 894 774 B, sha256 idéntico | idem |
| Páginas de categoría 1745 y 1713 | 200 | OK: 52 692 B y 53 042 B, títulos correctos | curl |

### P6. `administrator/` de Joomla autenticado
Superusuario temporal (grupo 8) insertado solo en `lmd_transp_phpstg`, hash bcrypt generado con PHP 7.4 y contraseña no impresa.

| Prueba | Esperado | Obtenido | Evidencia |
|---|---|---|---|
| Login por cookie | 303 al panel | OK: POST con token CSRF, 303 a `administrator/index.php`, formulario de acceso ausente después | curl |
| Panel (`com_cpanel`) | 200 | OK: 200 / 60 174 B, "Control Panel", enlace de logout | curl con cookie |
| K2 | 200 | OK: `com_k2` 200 / 139 547 B "Items"; `view=items` 200 / 139 583 B | curl |
| Phoca Download | 200 | OK: panel 200 / 39 967 B; `phocadownloadfiles` 200 / 629 610 B; `phocadownloadcats` 200 / 350 549 B | curl |
| Errores PHP en las 7 pantallas | 0 `Fatal/Uncaught/Parse` | OK: 0 en el HTML y en el log del pool 7.4 | grep |
| Limpieza | Usuario eliminado | OK: filas en `users`, `user_usergroup_map`, `session` y `action_logs` = 0; quedan los 3 usuarios originales | BD |

### P7. Login en wp-admin con `WP_DEBUG` false
`WP_DEBUG` se puso en false para esta prueba y se restauró a true al terminar (estado de la Fase 0).

| Prueba | Esperado | Obtenido | Evidencia |
|---|---|---|---|
| `GET /wp-login.php` | 200 (no 502) | OK: 200 | curl |
| `POST /wp-login.php` | 302 a `/wp-admin/` con cookie `wordpress_logged_in` | OK: 302 a `https://phpstg.lmd.gob.do/wp-admin/`, cookie presente | curl |
| Escritorio, páginas, plugins, Elementor | 200 sin errores | OK: escritorio 200 / 499 356 B "Escritorio < Liga Municipal Dominicana"; `edit.php?post_type=page`, `plugins.php`, `admin.php?page=elementor` 200; 0 errores en HTML | curl |
| Usuario temporal | Eliminado | OK: `wp user delete 138`, 0 `qa%` en `wpeu_users` | BD |

El 502 observado en la ronda 2 con `WP_DEBUG` true se confirma como artefacto de depuración y no afecta la configuración productiva (`WP_DEBUG` false).

### P8. `pdf-viewer-for-elementor`
| Prueba | Esperado | Obtenido | Evidencia |
|---|---|---|---|
| Uso en la BD del clon | Confirmar si alguna página lo usa | **0 usos.** Plugin activo (2.9.3), widgets `pdf_viewer` y `pdfjs_viewer`. Búsquedas en `wpeu_postmeta._elementor_data` (`pdf_viewer`, `pdfjs_viewer`, `"widgetType":"pdf_viewer"`, `pdf-viewer`) = 0, y en `wpeu_posts.post_content` = 0, incluidas revisiones | SQL sobre `lmd_wp_phpstg` |

Conclusión: ninguna página usa el plugin, por lo que su compatibilidad con 8.4 queda sin prueba funcional. Sin riesgo para el contenido actual; candidato a retirar si el dueño lo confirma.

## 2. Revisión de logs (después de las pruebas)

| Log | Líneas | Fatal / Parse / Uncaught |
|---|---|---|
| `phpstg` `php-fpm_error.log` (pool 8.4) | 893 | **0** |
| `phpstg` `error_log` (Apache) | 114 | **0** |
| `phpstg` `php_app_errors.log` | 0 | **0** |
| `phpstg` `proxy_error_log` (nginx) | 89 | **0** |
| `phpstg74` `php-fpm_error.log` (pool 7.4, Joomla) | 129 | **0** |
| `phpstg74` `error_log` | 23 | **0** |

Generado durante esta sesión en el pool 8.4: 28 Deprecated, 32 Notice y 7 Warning, por origen: tema whitehall (28), wpforo (3) y elementor (2). Son los mismos tipos ya inventariados en la ronda 2 (propiedades dinámicas del tema, `Members.php` de wpForo, `sidebar_upgrade` de Elementor por licencia); ninguno interrumpe la salida. En el pool 7.4 aparecen solo los avisos históricos de Joomla 3 (`fromname`, `get_magic_quotes_*`).

Nota: un intento mío de `wp eval 'WPF()->post->delete(4)'` produjo un `PHP Fatal error: Call to a member function delete() on null` en la salida de WP-CLI. No pertenece a los logs de `phpstg` (0 Fatal en ellos); es un error de mi script (wpForo no se inicializa en CLI) y se resolvió con la acción ajax de la interfaz.

## 3. Hallazgos

| ID | Severidad | Descripción | Reproducción | Esperado vs obtenido |
|---|---|---|---|---|
| H-1 | Baja | Enlaces de wpForo del clon apuntan a producción | `curl` a `/community/comunidad-municipal/<tema>/` y buscar `https://lmd.gob.do/community/...` (8 URLs únicas, entre ellas los enlaces de foros y de `#post-N`) | Esperado: enlaces a `phpstg.lmd.gob.do`. Obtenido: apuntan a `lmd.gob.do/community`. Quien navegue en el clon y pulse esos enlaces sale a producción (solo lectura, sin escritura). Causa probable: wpForo calcula su URL base desde un valor en caché o serializado que el `search-replace` no cubrió. Sin relación con PHP 8.4 |
| H-2 | Informativa | Residuo de URL de producción en `elementor_log` | `search-replace --dry-run` encuentra 1 coincidencia en `wpeu_options.elementor_log` (PHP serializado, clase Elementor no inicializada en WP-CLI) | Sin efecto funcional |
| H-3 | Informativa | `com_uniform` usa reCAPTCHA v1 (`recaptcha_ajax.js`), servicio descontinuado por Google | Cargar el formulario 1 | No es regresión de PHP; ya funciona igual en producción. Registrar para el análisis de Joomla de la sección 9 del ADR |
| H-4 | Informativa | `pdf-viewer-for-elementor` activo sin ningún uso | Ver P8 | Sin riesgo |

Ningún hallazgo es bloqueante. No hay bugs atribuibles a PHP 8.4 ni a PHP 7.4 en los pendientes ejecutados.

## 4. Verificaciones visuales que quedan para el dueño (navegador, `hosts: 62.151.177.101 phpstg.lmd.gob.do`)
1. Portada: render y animación de Smart Slider, comparado con producción.
2. Render completo y JS de `/reportes/`, `/sigef-municipal/` y `/subsecretarias/` (pestañas, iconos, mapas).
3. Editor de Elementor en navegador: carga de widgets, paneles, botón Guardar y actualizar y biblioteca de medios (el guardado por `save_builder` ya pasó en la ronda 2).
4. wpForo en navegador: editor TinyMCE, vista del tema y avatares.
5. `com_uniform`: validación JS y reCAPTCHA real (en el clon el captcha de Google no se puede resolver).
6. WPForms con validación JS y captcha, tablas ninja-tables (ordenar y buscar) y widgets de accesibilidad (UserWay, WP Accessibility).
7. Apariencia del `administrator/` de Joomla (iconos, listas K2 y Phoca) más allá del código HTTP 200.

## 5. Estado del entorno al terminar
- `WP_DEBUG` restaurado a true; `form_captcha`, contadores del formulario, usuarios temporales (WP 138 y Joomla 1373), perfil wpForo, sesiones y cookies temporales: limpios. Respuesta de prueba de wpForo eliminada y contadores restaurados.
- Producción: sin cambios (solo GET y lectura de logs/BD de comparación vía HTTP).
- No se actualizó el `README.md`: la tarea es de infraestructura y el repositorio del proyecto no contiene los artefactos del clon.

## 6. Veredicto del criterio de salida de la Fase 0

| Criterio del ADR | Estado |
|---|---|
| 0 Fatal/Parse/Uncaught en los logs de `phpstg` durante el smoke | CUMPLIDO (0 en 6 fuentes, WP 8.4 y Joomla 7.4) |
| Páginas de la lista en 200 con contenido equivalente | CUMPLIDO (4 páginas con 290 recursos en 200; editores 200; foro 200; Joomla 200) |
| Formularios con entrada registrada | CUMPLIDO (wpForo y com_uniform; WPForms en la ronda 2); correo bloqueado en los tres |
| Elementor guarda y editor carga | CUMPLIDO (editor 200 en 3 páginas, guardado en ronda 2) |
| Deprecaciones inventariadas | CUMPLIDO (sin Fatal; origen identificado) |
| Pasos 7, 8 y 9 | CUMPLIDO (7 y 9 en la ronda 1 y 2; 8 completado con `com_uniform`, phocadownload y `administrator/`) |

**VEREDICTO: APROBADO.** El criterio de salida de la Fase 0 se cumple sin hallazgos bloqueantes. Reservas: las verificaciones visuales de la sección 4 dependen del dueño y H-1 conviene corregirlo en el clon si se mantiene como banco de pruebas.

## Verificación visual del dueño (2026-12-11)
- El dueño revisó el clon en navegador (login en wp-admin incluido) y lo dio por bueno: "Lo veo todo bien". Fase 0 cerrada; la Fase 1 (producción) espera la compuerta G1.
