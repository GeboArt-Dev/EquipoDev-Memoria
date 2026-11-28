---
tags: [portal-institucional-lmd, revision]
fecha: 2026-11-24
rama: test-78ab576eca74bb38715e4aa9e5ca830e850d0840
head: d43b20b
commits: e4413e6, 9bc4f57, d2ee3c8, 9c5e9bf, 678512a, 2770d4d, e720ad3, 6050612, d43b20b
version_tema: 2.1.0-dev
veredicto: APROBADO CON OBSERVACIONES
---
# Revision - rama test-78ab576: normativa y contenido editable

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Entradas: [[Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable]], [[QA - rama-test-78ab576-normativa-y-contenido-editable]], [[Aprendizaje - inventario-diseno-inicial-78ab576]]

Alcance: `git diff 58b2e4e..HEAD` (66 archivos, +5323/-1426). Revisión de solo lectura. Nota persistida por el orquestador a partir del informe del revisor.

## Veredicto: APROBADO CON OBSERVACIONES
0 Bloqueantes · 2 Importantes · 8 Menores · 4 Sugerencias.

## Pruebas del revisor (HEAD d43b20b, lmd.local)
| Prueba | Resultado |
|---|---|
| `php -l` en PHP añadidos o modificados | 0 errores |
| Runner PHP con el php.ini del sitio | 51 casos, 1195 aserciones, 0 fallos |
| Suites node (frontera padre-hijo, plantillas y terceros, caché y reactividad del directorio, reinicio de provincia) | 98/98, 221/221, 27/27, 23/23, 6 escenarios OK |
| ¿La prueba de migas (D-14) falla sin el arreglo? | Sí |
| Páginas por slug (solo lectura) | `contacto` existe con plantilla elementor_header_footer; las otras 4 no existen en local; tema activo: el hijo |

No probado por el revisor: navegador, lectores de pantalla, Personalizador con sesión, producción.

## Conforme
- Registro único `lmd_home_content_fields()` (198 campos), `sanitize_callback` por tipo, `edit_theme_options` en cada ajuste; `lmd_home_url` rechaza `#`, `javascript:`, `data:`, `vbscript:`, `//host`, credenciales y espacios.
- Salida escapada; `tel:`/`mailto:` con protocolos explícitos; sin formularios nuevos, `wp_mail`, SQL directo ni secretos.
- CA-10: terceros solo desde jsDelivr con versión fija y SRI sha384; CA-12: guard de la franja OGTIC retira Google y GitHub; 0 `href="#"`.
- Piezas copiadas de Development son blobs idénticos; sin rastro del rediseño D4 ni `home-original`.
- Estructura conservada salvo desviaciones documentadas; parciales muertos retirados; versión 2.1.0-dev coherente.
- Pendientes de la CEO listados y sin resolver en silencio: teléfono, excepción del iframe del sello OGTIC (D-6), D-8 a D-11.
- 0 menciones a la herramienta de IA en el árbol y en los 9 commits.

## Importantes
- **I-1.** Las plantillas `page-contacto.php`, `page-transparencia.php`, `page-carta-compromiso.php`, `page-preguntas-frecuentes.php` y `page-mapa-del-sitio.php` se aplican solas a cualquier página con ese slug (WordPress busca `page-{slug}.php` en el padre antes de `page.php` del hijo). En producción la elección se haría sola, anticipándose a la decisión de la CEO. Solución: moverlas a `page-templates/plantilla-<nombre>.php` con `Template Name`, o documentar la excepción y verificar slugs en producción.
- **I-2.** `assets/fonts/LICENCIAS.txt` no incluye los textos de OFL 1.1 (Poppins, DM Sans) ni Apache 2.0 (Material Symbols). Añadir `OFL.txt` por familia con su copyright y `LICENSE` de Apache 2.0.

## Menores
- M-1: `page-carta-compromiso.php:26,46` el aviso vacío nunca aparece (`$lmd_tiene_algo` siempre verdadero).
- M-2: `header.css:1048` `:focus-within` muestra el submenú con `aria-expanded="false"` (WCAG 4.1.2); sincronizar en `nav-submenus.js`.
- M-3: `stamps.php:23` iframe del sello sin `referrerpolicy`/`sandbox` ni lista blanca de hosts (ligado a D-6).
- M-4: `home-content.php:278` `attachment_url_to_postid()` sin caché en cada petición.
- M-5: `caso-14-contenido-portada.php:84-98` solo prueba `javascript:`; añadir `data:`, `//host`, `vbscript:`, `#`.
- M-6: docblock desplazado en `class-wp-bootstrap-navwalker.php:56-64`.
- M-7: `migas.php:34-36` incluye ancestros no publicados.
- M-8: `dominican-flag.svg` (204 KB) en todas las páginas para un icono de 24x18.

## Sugerencias
- S-1 unificar `lmd_get_portales_interes()` con `lmd_get_portales_from_customizer()`; S-2 selector de idioma sin `aria-expanded`; S-3 documentar límites de 200/600 caracteres; S-4 documentar regeneración del subconjunto de iconos.

## Nota de desviaciones
Las migas pasan a verse en todas las páginas internas del hijo; conviene que conste en la tabla de desviaciones visuales del Fix.

## Tanda de correcciones (commits 2eef633, ba01d2b, d90ecb7 · HEAD d90ecb7)
Veredicto de la tanda: **APROBADO** (0 Bloqueantes, 0 Importantes). Revisión de solo lectura del diff `d43b20b..HEAD` (15 archivos, +468/-22).

| Id | Estado | Evidencia |
|---|---|---|
| I-1 | Cerrado | Las 5 plantillas en `page-templates/plantilla-<nombre>.php` con `Template Name` y `Template Post Type: page`; ninguna `page-{slug}.php` residual; sin referencias a los nombres antiguos; README y guía del Fix actualizados; pruebas con rutas nuevas |
| I-2 | Cerrado | `poppins/OFL.txt` y `dm-sans/OFL.txt` (OFL 1.1 completa) con copyright correcto por familia; `material-symbols/LICENSE` (Apache 2.0 completa); `LICENCIAS.txt` coherente, sin texto inventado |
| M-1 | Cerrado | Estado vacío de la Carta con `wp_count_posts( 'lmd_carta_reporte' )->publish` u opciones de texto/PDF/libro |
| M-2 | Cerrado | `nav-submenus.js:89-113`: `aria-expanded` sigue al foco solo con teclado; sin prueba en navegador por parte del revisor |
| M-5 | Cerrado | Caso PHP con aserciones reales; no falla en la base porque el saneamiento no cambió (protección ante regresiones) |
| M-6 | Cerrado | Propiedad y docblock reubicados en el navwalker |
| M-7 | Cerrado | Migas omiten ancestros no publicados |

Regresión (ejecutada por el revisor): `php -l` 0 errores; runner PHP 52 casos, 1215 aserciones, 0 fallos; node 98/98, 231/231, 27/27, 23/23 y escenarios de provincia en verde; las pruebas de I-1, I-2, M-1, M-2 y M-7 fallan sobre el árbol de d43b20b. 0 menciones a la herramienta de IA en el árbol y en los 12 commits.

Observaciones residuales (no bloquean):
- S-5: antes de publicar, confirmar en producción que ninguna página tenga guardada como plantilla `page-contacto.php` (o una de las otras cuatro): quedaría sin plantilla. En local ninguna.
- S-6: la comprobación de M-6 pasa también en la base; podría exigir la posición del docblock.
- Siguen abiertas M-3, M-4, M-8, S-1 a S-4 y las decisiones de la CEO (teléfono, excepción del sello OGTIC, D-8 a D-11).

## Fase 0 del ADR 008 y observaciones abiertas (Development, diff c37cf67..e679eb7)
Commits 7a9ca34, 5a0b4b8, bad5b95, 05d2c67, 6c0ef98, 17068c9, 13e9eae, e679eb7. Veredicto: **APROBADO CON OBSERVACIONES** (0 Bloqueantes, 1 Importante, 6 Menores). Revisión de solo lectura. Nota persistida por el orquestador.

Pruebas del revisor: `php -l` 0 errores; runner PHP 75 casos, 1605 aserciones, 0 fallos; node 9/9, 92/92, 366/366, 27/27, 23/23 y escenarios de provincia. Sobre `git archive c37cf67`, los tests node nuevos fallan (plantillas aborta por falta de `inc/sellos.php`; aviso de provincias 0/2); los casos PHP nuevos dependen de funciones inexistentes en la base (deducción, no ejecutado). 0 menciones a la herramienta de IA en el árbol y en los 35 commits de `78ab576..HEAD`.

Conforme: conector METM (hosts exactos, https, sin credenciales, SSRF, `redirection=0`, 6 s, 1 MB, Content-Type y esquema, caché fresca y antigua, pausa tras 3 fallos, token solo de constante en una cabecera, BD ignorada con aviso, logs sin secretos, avisos solo `manage_options`, REST con `Retry-After`/`Cache-Control`); sellos (fecha validada, vigencia inclusive, CPT sin `public` ni REST, `lmd_render_stamps()` única); cierre de observaciones (pie editable y escapado, teléfono sin vaciado silencioso, caché de adjuntos con invalidación, aviso del selector con `textContent`, Gracias `noindex`); README de constantes y filtros; Fase 1/2 del ADR 008 sin código.

### Importante
- **I-3.** `inc/directory-api.php:786-846` y `:887-894` (ya existía en c37cf67): `/wp-json/lmd/v1/directorio/entidades` es público y crea dos transients por cada combinación de `q`, `provincia`, `page` y `per_page` (uno de 7 días). Sin caché de objetos persistente, variar `q` o `page` (sin tope) llena `wp_options` y multiplica las llamadas a METM con el token; la pausa solo actúa ante fallos. Solución: tope a `page` (<= 100); caché antigua solo para búsquedas con resultados y `q` normalizada de >= 2 o 3 caracteres; limitación por IP (transient de 60 s) o nonce REST; registrar el riesgo en el ADR 008.

### Menores
- M-15: el CPT pasa a no público sin `flush_rewrite_rules()`; vaciar reglas una vez desde la rutina de actualización.
- M-16: `inc/hooks/shortcode-certificaciones.php` devuelve texto fijo "No hay certificaciones registradas." sin `__()` y sin WPCS; devolver `''` o texto traducible y editable.
- M-17: `wp_cache_flush_group('lmd_home')` en `home-content.php:353` vacía todo el grupo; usar grupo propio o solo cambio de versión de clave.
- M-18: contador de fallos `lmd_directory_health` no atómico; documentar o usar `wp_cache_incr`.
- M-19: flecha de desplegable sin desplegable en el selector de idioma; quitar o documentar como desviación.
- M-20: `test-frontera-padre-hijo.js` pasa de 98 a 92 comprobaciones; confirmar que no se perdió ninguna de frontera.

### Pendientes confirmados
- `inc/theme-github-updater.php:79`: el actualizador del tema aún lee `LMD_github_token` de la BD; migrar a `lmd_get_secret()` (seguridad, fuera de alcance de esta rama).
- ADR 008 Fase 1 y Fase 2 sin implementar; decisiones de la CEO abiertas (teléfono, datos institucionales, D-8, D-10) y S-5/O-5 (plantillas con nombre antiguo en producción).

## Cierre de la revisión final (Development, diff e679eb7..fd94b47)
Commits 49c6651 (I-3) y fd94b47 (M-15, M-16, M-17). Veredicto: **CAMBIOS REQUERIDOS** (1 Bloqueante). Revisión de solo lectura. Nota persistida por el orquestador.

Pruebas del revisor: `php -l` 0 errores; runner PHP 79 casos, 1627 aserciones, 0 fallos; node 9/9, 92/92, 366/366, 27/27, 23/23 y escenarios de provincia. M-20: la salida de `test-frontera-padre-hijo.js` es idéntica entre c37cf67 y HEAD (92/92); la reducción de 98 a 92 es anterior a c37cf67. Los casos PHP nuevos no se ejecutaron sobre e679eb7 (que fallarían es deducción). 0 menciones a la herramienta de IA en el árbol y en los commits.

### Bloqueante
- **B-1.** `inc/directory-api.php`, `lmd_directory_rate_limited()`: cada incremento llama a `set_transient( $key, n+1, MINUTE_IN_SECONDS )` y WordPress reescribe la caducidad de un transient existente (`wp-includes/option.php:1569`). Con al menos una consulta nueva cada 60 s el contador nunca reinicia: al llegar a 120 todo el sitio recibe 429 (o copia antigua) durante 60 s, aunque el ritmo real sea muy inferior; igual por cliente. Solución: ventana fija por bucket de minuto (`floor( time() / 60 )`) con claves por bucket y TTL de 120 s; prueba que cambie de bucket y compruebe el reinicio.

### Conforme
- I-3: `page` <= 100 con 400 por encima; `q` normalizada con mínimo de 2 caracteres sin consulta ni caché; `rawurlencode` antes de `add_query_arg` y host exacto validado sobre la URL final; 429 con `Retry-After` y `no-store`; copia antigua de 7 días solo con resultados, vacías 5 minutos; huella HMAC con `wp_salt('auth')` sin guardar la IP; `REMOTE_ADDR` y no `X-Forwarded-For` (no se elude rotando cabeceras ni se envenena el contador de otro cliente); contadores acotados por el límite global.
- M-15 (flush único en `admin_init`, opción `lmd_sellos_rewrite_v` sin autoload), M-16 (shortcode devuelve `''`), M-17 (grupo `lmd_att` con versión de clave), M-18 y M-19 documentados.

### Observaciones
- O-7: detrás de un proxy o CDN todos los visitantes comparten `REMOTE_ADDR` y el límite por cliente pasa a ser global; antes de publicar, confirmar la topología de producción e implementar `lmd_directory_client_ip` con la IP real solo desde un proxy de confianza.
- M-21: `inc/hooks/shortcode-certificaciones.php` sin formato WPCS.
- Pendientes: `inc/theme-github-updater.php:79` lee `LMD_github_token` de la BD (fuera de alcance); ADR 008 Fase 1/2 sin implementar; decisiones de la CEO sin cambios.

## Cierre de B-1 (Development, diff fd94b47..56270c4)
Commit 56270c4. Veredicto: **APROBADO CON OBSERVACIONES** (0 Bloqueantes). Revisión de solo lectura. Nota persistida por el orquestador.
- Pruebas del revisor: `php -l` 0 errores; runner PHP 80 casos, 1632 aserciones, 0 fallos; node 9/9, 92/92, 366/366, 27/27, 23/23 y escenarios de provincia OK. 0 menciones a la herramienta de IA en el árbol y los commits.
- B-1 cerrado: claves `lmd_dir_rl_<huella>_<minuto>` y `lmd_dir_rl_global_<minuto>` (minuto = `floor( time() / 60 )`), TTL 120 s; renovar la caducidad ya no prolonga la ventana. `Retry-After` = `60 - time() % 60` (1 a 60). HMAC `wp_salt('auth')` y `REMOTE_ADDR` sin cambios; contadores acotados por el límite global.
- Prueba nueva: 130 consultas a 10 por minuto sin 429; en un mismo minuto se limita; al cambiar de minuto se reinicia. No se ejecutó sobre `git archive fd94b47` (el runner carga el tema activo); por razonamiento fallaría.
- Filtro `lmd_directory_rate_bucket`: aceptable en producción (ninguna petición puede manipularlo ni inyecta datos); riesgo solo de configuración. S-9: ignorar valores lejos de `floor( time() / 60 )`.
- `true|WP_Error` (`inc/directory-api.php:97` y `:263`): válido con PHP 8.2+, que exige el proyecto; `functions.php` corta antes de cargar `inc/` con PHP < 8.2. Se mantiene; `bool|WP_Error` solo si el archivo se cargara fuera de `functions.php`.
- M-21 cerrado (guarda `ABSPATH`, docblocks, WPCS). O-7 documentado: confirmar topología del proxy de producción antes de publicar.
- Siguen pendientes: `LMD_github_token` en la BD (`inc/theme-github-updater.php:79`), ADR 008 Fase 1/2 y decisiones de la CEO.

## Tanda de decisiones de la CEO (commits cba648f, 7a21d6e, 995de98, fc3135a, 9d9e408 · HEAD 9d9e408)
Veredicto: **APROBADO CON OBSERVACIONES** (0 Bloqueantes, 0 Importantes, 6 Menores, 2 Sugerencias). Diff `d90ecb7..HEAD` (22 archivos, +707/-161).

Pruebas del revisor: `php -l` 0 errores; runner PHP 55 casos, 1348 aserciones, 0 fallos; node 98/98, 343/343, 27/27, 23/23 y escenarios de provincia; el test de plantillas de HEAD sobre el árbol de d90ecb7 falla 19 de 340 comprobaciones (una por fix). 0 menciones a la herramienta de IA en el árbol y en los 17 commits.

Conforme:
- Contacto editable: un solo origen (`institucional.*`), teléfono/correo/redes validados, salida escapada, sin datos fijos en los pies.
- Sello: https obligatorio, sin credenciales, hosts exactos (`nortic.ogtic.gob.do`, `be.nortic.ogtic.gob.do`) sin bypass por sufijo, `sandbox=""`, `no-referrer`, degradación a enlace de texto.
- Personalizador: mensajes fijos traducibles que no repiten lo escrito (sin XSS).
- Caché de adjuntos: estática más `wp_cache` 1 h; el saneamiento vuelve a comprobar el ID.
- Bandera de 563 bytes sin scripts. Pantallas de estado solo al elegirlas, con 503/403/410, `noindex` y `nocache_headers`; la 404 conserva su código.
- `.collapse` de Tailwind retirada sin efecto sobre el `.collapse` de Bootstrap.

Menores:
- M-9: 404 del hijo idéntica a la del padre (duplicación, ADR 001).
- M-10: prueba de `h1` debilitada.
- M-11: prueba PHP con `remove_all_filters`.
- M-12: `mailto:` con `esc_attr` en vez de `esc_url`.
- M-13: redes con clave pero sin icono (Threads) y retirada de LinkedIn, TikTok, WhatsApp, Foro y Formulario de Contacto sin registrar.
- M-14: el contenido del editor en pantallas de estado pasa por `wp_kses_post`.

Sugerencias: S-7 (valorar `noindex` en Gracias), S-8 (invalidar caché de adjuntos en `add_attachment`/`delete_attachment`).

Abiertas: teléfono de la mesa de ayuda, D-8, D-10, O-2 a O-6, S-1 a S-6, y O-5 (revisar en producción plantillas asignadas con el nombre antiguo).

## Revisión - token del actualizador
Veredicto: **APROBADO CON OBSERVACIONES** (0 Bloqueantes, 0 Importantes, 3 Menores). Diff sin commit contra HEAD 56270c4 (5 archivos, +100/-70, más `tests/php/cases/token-actualizador-solo-constante.php`). Referencias: [[Fix - token-actualizador-solo-constante]], [[QA - token-actualizador-solo-constante]].

Pruebas del revisor: `php -l` sin errores en `inc/theme-github-updater.php`, `functions.php`, `tests/php/support/child-directorio.php` y el caso nuevo. La suite PHP no se ejecutó (BD de Local apagada por indicación); el comportamiento en runtime se apoya en el informe de QA.

Conforme:
- `LMD_theme_github_get_auth_token()` solo lee `LMD_THEME_GITHUB_TOKEN` vía `lmd_get_secret()` (constante, nombre validado, `trim`) y exige `^[!-~]{8,512}$`; sin `get_option`, sin `GITHUB_TOKEN`, sin `getenv`.
- Se elimina `define('LMD_THEME_GITHUB_TOKEN', '')`; ningún otro código usa la constante directamente.
- `LMD_theme_github_should_attach_auth()` exige `https` y host exacto (`github.com`, `api.github.com`, `objects.githubusercontent.com`); la petición de release solo añade Bearer si el endpoint pasa ese control (cubre un endpoint redefinido a http u otro host).
- El token nunca va en URL, salida ni logs; la pantalla solo muestra estado; formulario, `register_setting` y `LMD_theme_updates_license_value()` retirados.
- Aviso solo con `manage_options`, en escritorio, Temas y la pantalla del actualizador, con `esc_html__` y sin el valor; la opción heredada no se borra.
- Versión 2.1.1-dev coherente en `style.css`, `LMD_VERSION` y README (parche); README documenta el cambio.
- Pruebas: BD simulada con `pre_option`, red simulada con `pre_http_request`, constante en proceso hijo, aserciones de no fuga en cabeceras y URL, ausencia de formulario y ajuste.

Menores:
- M-22 (`inc/theme-github-updater.php:247`): el filtro `http_request_args` añade el Bearer del tema a cualquier petición https a hosts de GitHub hecha por cualquier plugin. El destinatario es GitHub (sin fuga a terceros), pero conviene limitarlo a las URL del repositorio configurado (`/repos/<owner>/<repo>/`).
- M-23 (`inc/theme-github-updater.php:217`): GitHub sirve ahora los assets desde `release-assets.githubusercontent.com`, que no está en la lista; en repositorio privado la descarga depende de la URL firmada de la redirección. Verificar con una release real antes de publicar; no afecta a la seguridad.
- M-24 (`inc/theme-github-updater.php:121`): el texto del aviso va sin tildes ("opcion", "envia", "retirelo"); corregir en la cadena traducible.

Sin menciones a herramientas de IA en el diff.

## Revisión - ADR 008 Fase 1 (Development, diff 4cf6e85..working tree)
Veredicto: **APROBADO CON OBSERVACIONES** (0 Bloqueantes, 0 Importantes). Revisión de solo lectura; nota persistida por el orquestador. `php -l` limpio en 9 PHP de producción y 5 de pruebas; suite 117 casos, 2403 aserciones, 0 fallos (solo local).

### Conforme
- Solo Fase 1: sin llamadas de red ni eventos WP-Cron.
- DP-5: fuente, enlace y fecha con `edit_theme_options`; "mostrar sin verificar" con `manage_options`; guardias en actualización y en alta.
- Enlace solo https sin credenciales; fecha de corte no futura al guardar ni al leer; "Fuentes de datos" escapada y sin formularios; sin SQL directo fuera de pruebas ni secretos.
- `autoload = no` en las tres opciones; prefijos `lmd_`/`lmd-`; el hijo no sobrescribe las plantillas; pruebas restauran estado; CSS limitado a <=480 px; versión 2.2.0-dev coherente.

### Menores
- M-25: `inc/home-content.php:311-320` la clave `gestionado` del registro de campos no se usa.
- M-26: `README.md:159` la fila de `lmd_dato_campo()` no indica que las etiquetas descriptivas (`stats_2_badge`, `stats_4_badge`) se devuelven siempre.
- M-27: `assets/css/home-portal.css:2822` sin etiqueta, `span:last-child` aplica al icono (sin efecto visual); conviene una clase propia.
