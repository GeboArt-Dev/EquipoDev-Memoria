---
tags: [portal-institucional-lmd, qa]
fecha: 2026-11-22
sprint: S4
---
# QA - Sprint 4 (ADR 001): frontera padre/hijo y opciones del tema

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · ADR: [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]] · Spec: [[Spec - frontera-padre-hijo-y-opciones-del-tema]] · Registro: [[Sprint 4 - Registro de Implementacion]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]]

**Alcance de lo validado: WordPress local (sitio Local "LMD", BD local), NO producción.** Commits af9a939, 138341b, 475d728, 7405ad9, 98f463c en la rama Development. No se tocó producción ni metm.local; no se hizo commit, push, reset ni checkout.

## Veredicto: **APROBADO** (con hallazgos Medios/Bajos para ADR 003/005, ninguno bloquea los criterios de la Spec de S4)

## Tabla criterio -> prueba -> resultado
| Criterio | Prueba | Resultado |
|---|---|---|
| HU-T7 limpiar municipio al cambiar provincia | `test-directory-province-reset.js` (6 escenarios), `test-qa-directory-cache.js` 27/27, `test-qa-directory-reactive.js` 23/23 | OK |
| CA-05 hijo activo (portada, página, noticia, búsqueda, 404) | curl, 9 vistas: 1 `<main id="contenido">`, 1 `<h1>`, 1 salto al contenido, `</main>` 1; sin avisos PHP | OK |
| CA-05 padre activo (mismas vistas) | curl con padre activo, idéntico | OK |
| CA-05 "0 errores de anidamiento" (vnu) | Solo conteo de apertura/cierre de `<main>`; vnu no ejecutado | PARCIAL (ver No validado) |
| Salto al contenido es el primer enfocable | Primer `<a>/<button>/<input>` del `<body>` en 5 vistas = `lmd-skip-link href="#contenido"`; Tab real no probado | OK (estático) |
| CA-03 0 coincidencias de `liga-municipal-dominicana-child` en el padre | `grep -rn` excluyendo tests | OK |
| CA-04 `functions.php` del hijo solo encola su hoja; 0 `add_filter\|register_\|WP_Query\|get_option\|get_theme_mod` | lectura + grep (0 coincidencias) | OK |
| `style.css` del hijo 1 vez; hoja del padre por sus ids | HTML: `lmd-base-css` 1, `lmd-child-css` 1, `lmd-style-css` 0; con padre solo `lmd-base` | OK |
| Plantillas del hijo conservan `wp_head/wp_body_open/wp_footer` | header.php (head + body_open), footer.php (footer); 404/index/page/single llaman `get_header/get_footer` | OK |
| Cadenas del hijo con tilde (U9) | grep de palabras comunes sin tilde en el hijo: 0 | OK (muestreo) |
| HU-10.3 valor sobrevive al cambio de tema | caso QA: guardado real vía `WP_Customize_Manager`, ciclo padre/padre/hijo/hijo/padre/hijo, hash de la opción estable en cada activación | OK |
| HU-10.3 `#`, dominio no permitido, clave no prevista se rechazan con mensaje en español | caso 12 (dev) + QA: 25 valores fuera de rango/tipo, 9 URL hostiles, correos ajenos/ogtic/doble; validate del Customizer en español | OK |
| HU-10.3 campo vacío no muestra bloque, 0 `href="#"` | Footer del hijo: usa `lmd_get_option`, omite vacíos (verificado por render). Persisten `href="#"` en cabecera/portada heredadas (H-3) | OK en alcance contacto/legal/redes; hallazgo H-3 |
| HU-10.3 sin `edit_theme_options` no ve ni guarda | Usuario simulado Autor: `check_capabilities()` false en panel y setting; Administrador true | OK |
| HU-10.3 datos oficiales aceptados (5 redes, teléfono, dirección, horario, correo info@lmd.gob.do) | caso 12 (dev); correo oficial y mayúsculas aceptados en QA | OK |
| HU-10.4 simulación 0 escrituras + informe | CLI local con datos reales (0 escrituras, hash igual) y sintéticos (0 INSERT/UPDATE/DELETE contados por filtro `query`; la opción no se crea) | OK |
| HU-10.4 `lmd_stats_*`, correo ogtic y `#` descartados con motivo | sintético: los 3 listados como descartados, más `lmd_helpdesk_*`, redes fuera de esquema, `http://` y host ajeno | OK |
| HU-10.4 idempotencia | desde cero: ejecución 1 = 1 escritura; ejecución 2 = 0 escrituras SQL e igual hash; real local: 2 ejecuciones extra = 0 escrituras | OK |
| HU-10.4 informe sin secretos | informe sin valores; `lmd_migration_report_is_safe` detecta claves sensibles (falla cerrada, ver H-4) | OK |
| HU-18.5 | Fuera de S4 (es S8) | N/A |

## Comandos ejecutados (resumen)
- `php -l` sobre todos los .php de los 5 commits: 0 errores.
- Runner PHP (`php -c <php.ini del sitio> tests/php/run.php`): 31 casos / 219 aserciones / 0 fallos. Con mi suite: 42 casos / 353 aserciones / 0 fallos (mi archivo: `tests/php/cases/qa-sprint4-limites.php`, 11 casos, 134 aserciones, sin tocar producción: respalda y restaura `lmd_portal_options`; tras correrlo, hash de la opción c50a3176... idéntico al inicial y tema hijo activo).
- Node: `test-frontera-padre-hijo.js` 98/98; los 3 tests previos en verde.
- Migración: `migrar-local.php --origen=liga-municipal-dominicana-child` (simulación, ejecutar x2, simulación, origen inexistente = error).
- curl a 9 vistas con hijo y con padre; cambio de tema con `switch_theme`, restaurado al hijo.
- Nota de entorno: Local estaba apagado; levanté solo el MySQL 8.0.35 del sitio LMD (puerto 10010) y un servidor `php -S` en 127.0.0.1:10011 con un router de scratchpad. Siguen en ejecución (no pude detenerlos: la acción fue denegada).

## Casos límite añadidos (no cubiertos por dev)
Opciones corruptas (cadena, entero, subárbol no array, claves ajenas) sin error fatal y con defaults; valores guardados hostiles (`javascript:`, `http://`, `#`) no se devuelven al leer; `lmd_sanitize_portal_options` con entrada no array conserva lo previo, descarta claves ajenas y es idempotente; carrusel 99/1/-3/'3abc'/2.5/array; hero 161 vs 160 multibyte; indicadores 5 y 0; XSS en dirección saneado; CRLF en URL saneado; página inexistente/negativa/no numérica; origen de migración inválido (`../x`, comillas); no sobrescribe destino ya poblado; destino corrupto en simulación; doble `lmd_upgrade_step_2`; doble activación de tema.

## Hallazgos
| # | Severidad | Descripción | Acción |
|---|---|---|---|
| H-1 | Media | Los controles legados (contacto, legales, redes) se retiraron del Customizer, pero el footer/cabecera del **padre** (`footer-dark/light.php`, `header-*.php`) siguen leyendo `theme_mods` o textos fijos (teléfono y redes fijos en `footer-light.php:48,99`). Con el padre activo (hoy producción) esos datos ya no son editables y los valores del panel "Portal LMD" no se ven. Solo el hijo consume `lmd_get_option`. Coincide con la desviación 6. | No bloquea S4 (el hijo cumple); debe cerrarse en ADR 005/003 antes de HU-T9. No activar el cambio en producción con el padre sin esto. |
| H-2 | Media | Con el hijo activo, `wp lmd migrar-opciones` sin `--origen` usa `get_template()` (el padre, sin claves) y reporta "0 migradas" sin error, aunque los datos reales están en el hijo. Riesgo de falso "nada que migrar" en HU-T9. | Documentar `--origen` en el runbook de HU-T9 o usar `get_stylesheet()` como defecto. |
| H-3 | Baja | Quedan `href="#"` en cabecera (selector ES/EN, menús) y secciones de portada (6-11 por vista). Son plantillas heredadas fuera del alcance (ADR 005/003), no de contacto/legal/redes. | Registrar para ADR 005. |
| H-4 | Baja | `lmd_migration_report_is_safe` busca `token\|key\|secret\|pass\|licen` en los nombres de clave: un theme_mod descartado como `lmd_helpdesk_token` bloquea todo el informe (falla cerrada). En datos reales no ocurrió. | Mejora: listar esa clave sin valor en lugar de bloquear. |
| H-5 | Informativa | Aserción propia `https://gob.do` (raíz) frente a la regla `*.gob.do` no se fijó; comportamiento no definido en la Spec. | Aclarar en ADR. |
| H-6 | Baja | Registro de desviaciones: 1-3, 7 y 8 no afectan criterios. La 9 (entre 138341b y 98f463c el hijo viola CA-05) afecta solo a commits intermedios: no desplegar commits sueltos. La 4 (migas dentro de `<main>`) y la 6 afectan la calidad, no CA-05. La 5 deja HU-10.3 sin selector de indicadores y sin controles de medición (solo settings). | Sin acción para S4. |

No hay hallazgos Bloqueantes. No se encontraron secretos en el código ni en el informe de migración. Nonces y capacidades los aplica el núcleo del Customizer (`edit_theme_options` en panel, secciones y settings); la sanitización (`validate_field` en `sanitize_callback` y `validate_callback`) y el escape (`esc_url`, `esc_attr`, `esc_html` en el footer del hijo) son correctos en lo revisado.

## NO validado
- Navegador real, Customizer en la interfaz (guardado con nonce desde el navegador, vista previa), Tab/teclado y lector de pantalla. El guardado se probó con `WP_Customize_Manager` en CLI, sin pasar por `admin-ajax` ni nonce.
- Validador HTML (vnu): no autorizado; "0 errores de anidamiento" solo con conteo de `<main>`.
- WP-CLI no existe en Local: `inc/cli.php` solo pasó `php -l`; se ejecutó la misma lógica con `migrar-local.php`.
- Servidor web real de Local (nginx): usé `php -S` con router propio; las reglas de reescritura de nginx no se probaron.
- Producción y datos reales de producción (HU-01.1/HU-T9): nada ejecutado.

---

# Ronda S4b: HU-11.1 (ADR 002) y HU-13.1 (ADR 003)

Commits 4dfacef, 16cd326, 2c378ac. **Todo lo validado es WordPress local (lmd.local, BD local), no producción.** Solo lectura del código de producción; sin commit/push/checkout. Respaldo de los transients `lmd_dir_*` guardado antes de las pruebas y restaurado después (14 filas); mu-plugin temporal de simulación de METM creado y eliminado; tema final: hijo activo; hash de `lmd_portal_options` idéntico al de la ronda anterior.

## Veredicto S4b: **APROBADO** (1 hallazgo Medio de UI y 1 desajuste de Spec a resolver antes de S5; ninguno invalida CA-01, CA-02 ni CA-06)

## Tabla criterio -> prueba -> resultado
| Criterio | Prueba | Resultado |
|---|---|---|
| CA-01 0 fixtures/filtros de simulación fuera de `tests/` | `test-integridad.js` 14/14 + grep propio de las 4 funciones/filtros en padre e hijo: 0 | OK |
| CA-02 0 "98.4%", "CUMPLIMIENTO 100", "A+", "+1,420", "info@ogtic" | grep propio en código (sin tests/vendor): única coincidencia es el base64 de `assets/img/iqnet.svg` (falso positivo, excluido por el ADR); HTML servido de la portada: 0 | OK |
| CA-06 sin red ni caché, provincias y entidades: 503 `lmd_directorio_no_disponible` con `Retry-After: 30` | HTTP real con curl (`X-QA-METM: fail/timeout/malformed/http500`, transients borrados): 503, `Retry-After: 30`, `Cache-Control: no-store`, cuerpo = código + mensaje neutral + `portal_url`, sin entidades ni provincias | OK |
| Con copia stale responde 200 `stale` | Caché fresca borrada, METM caído: 200 `stale-cache` con aviso | OK |
| UI: mensaje de error con Reintentar y canal alterno, `role="alert"`, 0 nombres de entidades | Lectura de `home-portal.js` (`renderError`) + reproducción de la cadena de promesas con un 503 tipificado | **PARCIAL** (H-S4b-1) |
| Regresión del directorio y del fix de provincia | `test-directory-province-reset.js`, cache 27/27, reactive 23/23; `home-portal.js` sin cambios desde af9a939 | OK |
| CA-10 parcial: 0 peticiones a CDN de Bootstrap y cdnjs | HTML de 9 vistas, hijo y padre: `cdn.jsdelivr.net/npm/bootstrap` 0, `cdnjs` 0; Bootstrap 5.2.1 local (CSS 195 KB, JS 80 KB, 200) | OK |
| CA-10 parcial según texto literal de la Spec (0 `fonts.googleapis`, `fonts.gstatic`, `flagcdn`) | Siguen: `fonts.googleapis` (portada), `flagcdn.com` (3 refs en todas las vistas), `cdn.tailwindcss.com` (portada), `lh3.googleusercontent.com` | Intencional S5 según ADR 003 (HU-13.2/13.3); contradice el texto de la Spec (H-S4b-2) |
| 4 Poppins ≤ 100 KB, solo la 400 precargada | 31 448 B (30,7 KB); 4 woff2 válidos (`wOF2`), 200; 1 solo `<link rel="preload">` (400) | OK |
| Licencia OFL y licencia del sprite | `OFL.txt` (SIL OFL 1.1, Poppins Project Authors), `assets/icons/LICENSE` Apache-2.0, Bootstrap MIT; todos con 200 | OK |
| Sprite de 19 iconos = catálogo de `lmd_icon()` | diff de ids `lmd-i-*` contra `lmd_icon_names()`: idéntico; sin `<script>` ni enlaces externos; nombre desconocido devuelve '' | OK |
| Hijo solo sobrescribe `--lmd-*` | `test-activos-portada.js` 53/53 y grep en `style.css` del hijo: 0 primitivas | OK |
| CA-05 con hijo y con padre (9 vistas) | curl: 1 `<main id="contenido">`, 1 `<h1>`, 1 salto, 0 avisos PHP, en ambos temas | OK |
| Activos nuevos devuelven 200 | tokens.css, base.css, 4 woff2, sprite, Bootstrap x2, licencias: todos 200 con MIME correcto | OK |

## Comandos y resultados
`php -l` sobre todos los PHP de los commits: 0 errores · runner PHP completo: 55 casos / 1072 aserciones / 0 fallos · node: frontera 98/98, integridad 14/14, activos-portada 53/53, cache 27/27, reactive 23/23, province-reset OK · curl a `/wp-json/lmd/v1/directorio/{provincias,entidades}` con modos de fallo · grep CA-01/CA-02 · curl a 9 vistas con hijo y con padre (`switch_theme`, restaurado).

## Casos límite del directorio
METM se simuló solo con `pre_http_request` en un mu-plugin temporal (no se llamó a METM de producción).
| Caso | Resultado |
|---|---|
| METM caído, timeout (cURL 28), HTML malformado, HTTP 500 | 503 tipificado en provincias y en entidades (OK) |
| Provincias con `[]` en 200 | 503 (OK; no cachea vacío) |
| **Entidades con JSON de forma de error en 200** (`{"code":"rest_forbidden",...}`) | **200 `success` con 0 entidades, `data_source: origin`; se cachea 1 h fresco y 7 d stale** (H-S4b-3) |
| Transient fresco corrupto (cadena) y stale corrupto (`provincias` no array) | se ignoran; 503 sin METM y recuperación correcta con METM |
| Caché fresca válida con METM caído | 200 `cache` |
| Doble petición simultánea (2 procesos, METM lento 1,5 s) | ambos 200 `origin`; ambos llaman a METM (sin protección anti-estampida); caché final consistente |
| Circuit breaker abierto/cerrado | No existe aún (HU-12.1, S8, desviación 4); no probado |
| `X-LMD-Data-Source` | sigue enviándose (lo retira HU-12.2, S8) |

## Impacto de retirar las secciones de la portada
La home local con el hijo queda con: `<h1>` solo para lector de pantalla ("Inicio — Liga Municipal Dominicana"), Servicios clave (4 tarjetas), Directorio, Noticias y Actualidad (4 notas) y el pie. Sin carrusel, cifras, transparencia, agenda ni destacados; sin anclas rotas, jerarquía h1-h2-h3 sin saltos, 0 avisos PHP. No se rompe nada accesible. Visible: la portada ya no tiene hero ni H1 visible (decisión de HU-14.1). **No contradice la decisión de mantener el carrusel como estilo opcional**, pero queda un desajuste (H-S4b-4): la opción `portada.noticias.estilo` ("Carrusel manual") sigue en el Customizer y no tiene efecto, y `slideshow.js/css` se siguen encolando (el JS está protegido y no falla). El carrusel debe rehacerse en HU-14.2 (S6, CA-11) con Anterior/Siguiente, Pausa y `prefers-reduced-motion`.

## Hallazgos S4b
| # | Severidad | Descripción | Acción |
|---|---|---|---|
| H-S4b-1 | Media | Con un 503 el directorio muestra "Error HTTP 503" (texto técnico) en el `role="alert"` y en el anuncio, no el mensaje neutral del servidor ni `i18n.error`. Causa: en `home-portal.js` (~líneas 852-860) el `.catch` encadenado a `res.json().then(...)` también atrapa el `throw new Error(msg)` y lo sustituye por 'Error HTTP ' + status. Reproducido con la cadena literal en node. Pre-existente, pero HU-11.1 lo vuelve el camino normal sin METM. Sí aparecen Reintentar y el enlace al portal; no hay nombres de entidades. | Dev: sacar el `.catch` del `.then` interno y añadir test. Antes de S5/S7 (HU-12.3). |
| H-S4b-2 | Media (documental) | El CA-10 (parcial) de la Spec exige 0 `fonts.googleapis`, `fonts.gstatic` y `flagcdn` en cualquier página, pero ADR 003 §11 los difiere a HU-13.2/13.3 (S5). Literal: no cumplido; según el plan: correcto. | PO/Architect: aclarar que CA-10 (parcial) en S4 = Poppins/Bootstrap/cdnjs. Pendiente en CDN (S5): Tailwind, DM Sans/Material Symbols, `@import` de Poppins en `components.css`, `flagcdn.com`, `ssd-lib`, `official-header@latest` sin SRI (`inc/assets.php:109`), Remix 2.5.0, `googleusercontent`. |
| H-S4b-3 | Media | `lmd_directory_search_entidades` trata cualquier JSON 200 sin clave `entidades` como lista y devuelve éxito con 0 resultados, cacheado y sobrescribiendo el stale (7 d). Un METM que responda 200 con cuerpo de error mostraría "sin resultados" en vez del error honesto. Con METM real los errores llegan con HTTP no 2xx, por eso no es Alta. | Dev: exigir lista y tratar lo demás como `lmd_directory_invalid_json`; no cachear. Puede ir con HU-12.1 (S8). |
| H-S4b-4 | Baja | Opciones del Customizer sin efecto (`portada.noticias.*`), `slideshow.js/css` encolados sin DOM, `banner-default.php` huérfano con "Lorem ipsum" (no se incluye en ninguna plantilla; no afecta CA-01 ni CA-02, pero es relleno en el artefacto). | Retirar `banner-default.php` y ocultar los controles hasta S6. |
| H-S4b-5 | Baja | `tests/test-live-metm-qa.php` referencia funciones retiradas y ya no ejecuta (declarado por dev). Sin anti-estampida ni breaker: S8. | ADR 004 / HU-12.1. |

## NO validado (S4b)
Navegador real: la UI del directorio con 503 se validó por lectura de código y reproducción de la cadena de promesas, no en pantalla; Tab, lector de pantalla, contraste y aspecto con Poppins local; regresión visual a 320/768/1280 y Lighthouse (CA-18); vnu; nginx real (se usó `php -S`); concurrencia en un servidor multihilo (se usaron 2 procesos CLI); circuit breaker (no existe); `Retry-After` frente a proxies/CDN de producción; producción y METM real caído (no se provocó contra METM de producción). Licencias verificadas por presencia y cabecera del archivo, no por revisión legal. WP-CLI sigue sin ejecutarse (no existe en Local).

---

# Ronda S5: HU-16.1, HU-11.2, HU-11.3, HU-15.2, HU-13.3, HU-13.2 (más cierre S4b)

Commits 8dae770, fe823e9, 7b8a8dc (cierre S4b) y d0b3ea0, 6fef365, c9ee407, 6d9fd76, 82ac2bd, 872b044 (S5). **Todo lo validado es WordPress local (lmd.local, BD local), no producción.** Solo lectura del código de producción. Al terminar: tema hijo activo, hash de `lmd_portal_options` idéntico (c50a3176…), 0 entradas temporales de QA, sin mu-plugins. Mi archivo de pruebas nuevo: `tests/php/cases/qa-sprint5.php` (8 casos, 67 aserciones; sin commit).

## Veredicto S5 (primera pasada): RECHAZADO solo por CA-09 (ver H-S5-1). Ver "Re-verificación S5" más abajo: APROBADO tras el fix

## Tabla criterio -> prueba -> resultado
| Criterio | Prueba | Resultado |
|---|---|---|
| CA-01 / CA-02 (S4b) | `test-integridad.js` 18/18; grep propio sin coincidencias | OK |
| CA-08 sello vencido o sin verificación no aparece; 0 "No hay certificaciones registradas."; 0 bloque sin sellos | Casos QA con posts temporales: vigente, vence hoy (vigente), vencido ayer, sin verificación, verificación futura, fecha imposible, emisión > vencimiento, sin norma, norma con HTML, verificación http / host ajeno / sufijo falso / credenciales / javascript:, sin imagen ni iframe, borrador, ID inexistente: todos correctos. HTTP: 0 `lmd-sello`/`stamp-container`, 0 iframes, 0 textos de relleno en portada y noticia (hijo y padre) | OK |
| Certificaciones no públicas | `/certificaciones/` 404, `/certificacion/<slug>/` 404, REST `wp/v2/certificacion` 404, sitemap 404; `?post_type=certificacion` muestra la portada sin ninguna certificación; CPT sin `public`, `publicly_queryable`, `show_in_rest` ni archivo | OK |
| HU-11.3 indicador sin fuente, fecha, valor, con fecha futura, fuente http/javascript:, estado no publicado | 12 casos QA: solo el completo es válido | OK |
| HU-11.3 CPT `lmd_indicador` no público, sin REST; capacidades; nonce | CPT sin REST (404); `edit_pages`: editor y admin sí, autor/colaborador/suscriptor no; guardado sin nonce, nonce inválido, autor con nonce válido, ID 0: rechazados; admin con nonce: guarda | OK |
| HU-11.3 traza en revisiones | Cubierto por el runner de dev (caso 10 y relacionados); no repetido por mí en UI | OK (por runner) |
| CA-09 0 lecturas de secretos desde opciones (regex del ADR 004 §177) | `grep` literal sobre el tema: 2 coincidencias en `inc/theme-github-updater.php` (`get_option('LMD_github_token')` l.79 y `GITHUB_TOKEN` l.83-84); `test-seguridad.js` 8/8 pasa porque excluye ese archivo | **FALLA** (H-S5-1) |
| CA-09 sin constante: petición sin cabecera de autenticación | La constante heredada `METM_API_DIRECTORIO_TOKEN` está definida en este entorno y no se puede borrar en proceso; probado: `LMD_PII_HASH_KEY` ausente da '' sin fatal, nombre no permitido da '', petición capturada con `pre_http_request` lleva 0 o 1 cabecera de autenticación, y el valor de la opción heredada no sale en cabeceras | OK parcial (caso literal 14 no reproducible aquí) |
| HU-16.1 `secrets.php` sin `get_option`, sin impresión/registro | Lectura: usa constante/entorno/`SELECT 1` sin valor; grep de echo/print/error_log con token/key/secret en el tema: solo el actualizador | OK (salvo el actualizador) |
| HU-15.2 migas con `aria-current`, BreadcrumbList válido | HTTP en 9 vistas, hijo y padre: 1 `<nav aria-label="Migas de pan">`, JSON-LD parseable, `@type` BreadcrumbList, posiciones correctas: página "Inicio › Historia"; noticia "Inicio › Noticias › {título recortado}"; búsqueda "Inicio › Búsqueda"; 404 "Inicio › Página no encontrada"; portada 0 migas, 0 JSON-LD | OK |
| HU-15.2 escape del JSON-LD | Títulos con `</script>`, `<` sin cerrar, entidades: `lmd_breadcrumb_short_title` los neutraliza; con una etiqueta cruda `</script>` el JSON (flags de la plantilla) sí rompería el script (solo defensa en profundidad, H-S5-4) | OK con observación |
| CA-10 completo: 0 `cdn.tailwindcss.com`, `fonts.googleapis`, `fonts.gstatic`, `cdnjs`, `flagcdn`, `@latest` | HTML servido de 9 vistas con hijo y con padre: 0 en todas; grep de CSS/JS propios (sin vendor): 0 `@import` ni `url(http…)`, 0 hosts prohibidos | OK |
| CA-10 jsDelivr solo con versión fija, `integrity` y `crossorigin` | HTML: `remixicon@2.5.0`, `ssd-lib@<commit>`, `official-header@<commit>`: los 3 con `integrity` sha384 y `crossorigin="anonymous"`; d3 7.9.0, d3-flextree 2.1.2 y d3-org-chart 3.1.1 también fijos | OK |
| SRI reales | Calculé `sha384` con curl+openssl de los 6 archivos del CDN (alcanzable): los 6 coinciden con el declarado (remix, ssd-lib, official-header, d3, d3-flextree, d3-org-chart) | OK |
| HU-13.2 Tailwind, DM Sans, Material Symbols e idioma retirados | HTML y código: 0; sin `href="#"` en la portada; 0 imágenes sin `alt`; 0 colores retirados | OK |
| CA-05 en 9 vistas, hijo y padre | curl: 1 `<main id="contenido">`, 1 `<h1>`, 1 salto, 0 avisos PHP | OK |
| Regresión visual 1280 / 768 / 320 | Chrome headless con `host-resolver-rules` hacia lmd.local; 320 con la página dentro de un iframe de 320 px (las media queries se evalúan por iframe) | OK con observaciones (H-S5-3). Sin comparación píxel a píxel contra capturas aprobadas |
| Regresión S4 y directorio | runner 101 casos / 1412 aserciones / 0 fallos (93 de dev + mis 8); 10 suites node en verde: activos 61/61, directory-503 (4 escenarios), frontera 98/98, integridad 18/18, seguridad 8/8, sin-terceros 21/21, terceros-fijados 27/27, province-reset, cache 27/27, reactive 23/23; `php -l` 0 errores | OK |

## Hallazgos S5
| # | Severidad | Descripción | Acción |
|---|---|---|---|
| H-S5-1 | **Alta (bloquea CA-09)** | El actualizador de GitHub sigue leyendo el token desde la BD (`get_option('LMD_github_token')`, `theme-github-updater.php:79`), acepta `GITHUB_TOKEN` y **imprime el valor en el HTML** del panel (`value="<?php echo esc_attr($license_value); ?>"`, l.307, campo `password` pero visible en el código fuente). La regex literal del ADR 004 (CA-09) da 2 coincidencias; el test node las evita excluyendo el archivo. La DoD de S5 exige CA-09 en verde y la Spec lo asigna a HU-16.1, no a HU-16.2. | Dev: o bien llevar el actualizador a `lmd_get_secret('LMD_THEME_GITHUB_TOKEN')` y no imprimir el valor (mínimo), o el dueño/PO reasigna formalmente esa parte de CA-09 a HU-16.2 (S7) y se acepta el riesgo. Quitar la exclusión del test al corregir. |
| H-S5-2 | Media | Cobertura: el caso 14 literal (sin ninguna constante de token) no se puede reproducir en lmd.local porque `METM_API_DIRECTORIO_TOKEN` está definida. Quedó probado por partes. | Repetir en un proceso sin esa constante (CLI sin wp-config o entorno aislado de HU-18.1). |
| H-S5-3 | Media (visual) | Con datos locales la portada se ve ordenada en 1280, 768 y 320 sin desbordes horizontales, pero: (a) a 768 el menú principal se corta ("Comu…") y el pie queda estrecho, con la dirección en columna muy angosta; (b) el pie tiene la columna "CONÓCENOS" vacía (título sin enlaces); (c) la red "Threads" sale como texto, sin icono (el sprite no lo trae); (d) a 320 el texto del selector y el placeholder del buscador se truncan; (e) hay mucho espacio vacío entre secciones a 1280. No rompe accesibilidad, pero conviene resolverlo en el ADR de cabecera/pie (S6). | Dev/UX: ADR 005. |
| H-S5-4 | Baja | `wp_json_encode( …, JSON_UNESCAPED_SLASHES )` en `migas.php` no aplica `JSON_HEX_TAG`; hoy `lmd_breadcrumb_short_title` lo neutraliza, pero un cambio futuro podría abrir una ruptura de `</script>`. | Añadir `JSON_HEX_TAG` (defensa en profundidad). |
| H-S5-5 | Baja | En `/category/noticias/` y `/noticias/` hay 2-3 `aria-current="page"` en la página (migas más otros elementos de la cabecera); no verificado a quién corresponden. | Revisar con lector de pantalla. |
| H-S5-6 | Informativa | Los sellos antiguos de lmd.local (1 certificación sin norma ni fechas) quedan ocultos hasta cargarles los datos, como indicó dev (RS-3). No hay aviso para el editor de que está oculto. | Considerar aviso en el listado de certificaciones. |

## Evaluación del hallazgo de dev (portada sin servicios ni cifras)
En esta BD local la portada con el hijo sí muestra el directorio y 4 noticias reales; no se muestran servicios, cifras, sellos ni visor SIG porque no hay datos válidos (sin `directorio.sig_url`, sin indicadores, sin servicios cargados). Es **coherente con la Spec** (HU-14.1: una sección sin contenido no aparece en el HTML; 0 cifras sin fuente) y con A2 4.01.h. No se rompe nada accesible: `<h1>` único (visible solo para lector de pantalla), h2 y h3 sin saltos, sin anclas rotas, sin `href="#"`, imágenes con `alt`, 0 errores PHP. Territorio queda solo como directorio: aceptable en S5; el hero y el orden D4 (Territorio, Dato, Servicio, Rendición, Actualidad) llegan con HU-14.1 (S6). Riesgo editorial: la portada pública se ve vacía hasta cargar contenido; avisar al dueño antes de HU-T9.

## NO validado (S5)
Navegador real con teclado y lector de pantalla; SRI aceptada por un navegador (solo se comprobó el hash con openssl); comparación píxel a píxel contra capturas aprobadas (no existen aprobadas); Lighthouse/CA-18; vnu y validador de schema.org (no autorizados; el JSON-LD solo se verificó con `json_decode` y estructura); contraste de color medido; guardado real de indicadores y sellos desde la interfaz de administración (nonce probado por función, no por pantalla); revisiones de WordPress del indicador (cubierto solo por el runner de dev); caso 14 literal; nginx real (se usó `php -S`); WP-CLI; producción.

## Re-verificación S5 del fix de CA-09 (commits 8b96dcb, 3070361, e9f7dd4, b1b386f, f54218e)
**WordPress local (lmd.local), no producción.** Solo lectura del código de producción. El token usado fue un valor falso ("qa-falso-…"), por variable de entorno y por constante definida en un script CLI temporal (no hizo falta mu-plugin; no queda nada que retirar). Estado final: tema hijo activo, hash de opciones c50a3176… igual, 0 páginas temporales de QA.

| Criterio | Prueba | Resultado |
|---|---|---|
| CA-09: regex literales del ADR 004 (`get_option` de `lmd_directory_api_key`/`LMD_github_token`, `\bGITHUB_TOKEN\b`, `register_setting` de `LMD_github_token`) | grep sobre TODO el tema (incluidos tests y README): 1 coincidencia, la definición dentro de `tests/js/test-seguridad.js` | OK |
| `test-seguridad.js` sin exclusión | 13/13 | OK |
| Panel del actualizador como administrador | Render en CLI con token falso: 1007 bytes, 0 coincidencias del token completo y de su prefijo, 0 `<input>`, 0 `password`; solo "Activado/Desactivado" y "Configurada/No configurada" | OK |
| Panel como autor | `wp_die('No autorizado')`; el autor no tiene `manage_options` | OK |
| Interruptor apagado | Sin `LMD_GITHUB_UPDATER_ENABLED`: 0 filtros registrados (`pre_set_site_transient_update_themes` y `http_request_args`), 0 peticiones a GitHub al disparar la búsqueda de actualizaciones, 16 URL probadas sin token | OK |
| Interruptor encendido (entorno y constante) | 1 petición a `api.github.com/repos/.../releases/latest` con `Authorization: Bearer`; el token se adjunta a `releases/latest` y `releases/assets/1` (también con esquema/host en mayúsculas) | OK |
| URLs hostiles no reciben token | `http://api.github.com`, `api.github.com.evil.com`, `evil.com`, credenciales en la URL, `api.github.com@evil.com`, URL en un parámetro, otro repositorio, `contents/`, `github.com/.../download`, `githubusercontent`, cadena vacía: 0 con token | OK |
| Sin opciones heredadas en uso | BD: 0 filas `LMD_github_token` / `lmd_directory_api_key`; el valor falso no aparece en ninguna opción | OK |
| JSON-LD con título `</script><script>` | Etiqueta cruda con las banderas de la plantilla: 0 `</script` literal, JSON decodifica y el nombre se conserva; render HTTP real con una página titulada `QA </script><script>alert(1)</script> fin`: 1 bloque JSON-LD válido, 0 `<script>alert` crudo en el HTML (página borrada) | OK |
| Regresión | `php -l` 0 errores; runner 108 casos / 1453 aserciones / 0 fallos; 10 suites node en verde (seguridad 13/13, integridad 18/18, activos 61/61, frontera 98/98, sin-terceros 21/21, terceros-fijados 27/27, directory-503, cache 27/27, reactive 23/23, province-reset) | OK |

Hallazgo nuevo (Baja, H-S5-7): `LMD_theme_github_should_attach_auth` compara solo el prefijo de la URL; una URL `https://api.github.com/repos/{owner}/{repo}/releases/../../../user` o con `%2e%2e` también recibe el token. Es el mismo host de GitHub y solo alcanzaría a quien ya controle una URL que WordPress pide, así que no es explotable por otro dominio; conviene rechazar `..` y `%2e` en la ruta cuando el actualizador se active en HU-16.2/S7. H-S5-1 (CA-09) queda cerrado; H-S5-4 (JSON_HEX_TAG) queda cerrado.

## Veredicto final del Sprint 5: **APROBADO** (CA-09 cumplido; pendientes no bloqueantes: H-S5-2 caso 14 literal sin reproducir en este entorno, H-S5-3 observaciones visuales a 768/320, H-S5-5, H-S5-6, H-S5-7). Sigue sin validarse: navegador real con teclado y lector de pantalla, SRI aceptada por un navegador, píxel a píxel, Lighthouse, vnu, interfaz real de administración, WP-CLI y producción.
