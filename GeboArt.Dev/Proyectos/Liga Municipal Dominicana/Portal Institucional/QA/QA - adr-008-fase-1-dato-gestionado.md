---
tags: [portal-institucional-lmd, qa]
fecha: 2026-11-27
rol: qa-engineer
rama: Development
base: 4cf6e85
version: 2.2.0-dev
veredicto: APROBADO (segunda ronda)
---
# QA - adr-008-fase-1-dato-gestionado

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - adr-008-fase-1-dato-gestionado]] · Implementación: [[ADR 008 Fase 1 - Registro de Implementacion]] · ADR: [[ADR - propuesta-actualizacion-automatica-de-datos]]

Entorno: rama Development, HEAD 4cf6e85 más los cambios de la Fase 1 sin commit, WordPress 7.1.5 local (`localhost:10011`, encendido), PHP 8.4.28 CLI de Local. No se levantó ningún servicio. Validado solo en local, no en producción.

## Evidencia ejecutada
- Suite del desarrollador: **113 casos, 2384 aserciones, 0 fallos** (reproducido dos veces; `--grep="adr008 f1"`: 27 casos, 713 aserciones, 0 fallos).
- Caso de regresión nuevo de QA `tests/php/cases/qa-adr-008-fase1-autoload-personalizador.php`: **FALLA** (2 aserciones, ver B-1). Suite con el caso: 114 casos, 2392 aserciones, 2 fallos.
- `php -l`: sin errores en los 12 PHP tocados o nuevos y en el caso de QA.
- Node: `test-directory-province-reset` PASS, `test-qa-directory-cache` 27/27, `test-qa-directory-reactive` 23/23, `test-aviso-provincias` 9/9, `test-frontera-padre-hijo` 92/92, `test-plantillas-y-terceros` 372/372.
- Pruebas independientes (scripts de QA fuera del repo): 58 comprobaciones CLI contra la API real (registro, esquema, saneamiento con 10 URL y 5 fechas hostiles, autoría, historial de 11 cambios, guardias de capacidad con un editor al que se le concedió `edit_theme_options`, Personalizador real con `WP_Customize_Manager`, página de admin con datos maliciosos crudos en BD y nombre visible `<svg onload=…>`).
- HTTP real: portada 200 en 3 estados sembrados; página "Fuentes de datos" con sesión temporal de administrador (200) y de editor (403 "Lo siento, no tienes permisos…" de WordPress); anónimo 302 a login.
- CA-8.1 independiente: plantillas de HEAD extraídas con `git show` (no las copias del desarrollador) renderizadas con los 6 datos verificados: 3 de 3 secciones idénticas; además las 3 secciones del render CLI aparecen idénticas en el HTML servido por HTTP. Las copias `tests/php/support/portada-fase0/` difieren de HEAD solo en el comentario de cabecera y en `lmd_fase0_home_stats()`.
- Red: portada completa (`wp-blog-header.php`) y página de admin con `pre_http_request` interceptado: 0 peticiones salientes en ambos casos, con y sin fuentes. 0 avisos PHP del tema (manejador de errores sobre E_ALL) y 0 líneas nuevas del tema en `logs/php/error.log` durante las peticiones HTTP.
- Navegador (Chrome headless, 320/768/1280): ver B-3.

## Tabla de verificación
| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| CA-1.1 registro de 6 ids con campos, tipo, avales y valor por defecto | caso dev "registro cerrado"; QA CLI ids y DP-1 | OK |
| CA-1.2 0 ids nuevos al guardar con id inventado | caso dev; QA CLI `update_option` con `inventado` y claves ajenas en meta y config: 0 ids y 0 claves nuevas | OK |
| CA-1.3 sin URL de proveedor, cron ni modo no manual | caso dev; QA CLI sobre el registro serializado | OK |
| CA-2.1 esquema Dato 11 propiedades, modo manual | caso dev; QA CLI orden exacto de 11 claves en los 6 ids | OK |
| CA-2.2 origen manual / ninguno y valor null | caso dev; QA CLI con valor por defecto y vacío | OK |
| CA-2.3 id ajeno sin avisos y no publicable | caso dev; QA CLI `../<x>` y cadena vacía, 0 avisos | OK |
| CA-2.4 verificado exige valor, fuente y fecha | caso dev; QA HTTP: sin fuentes 0 avales, con fuentes 5 avales | OK |
| CA-2.5 máximo 40 caracteres | caso dev; QA CLI 120 dígitos y 90 caracteres multibyte | OK |
| CA-3.1 fuente, URL y fecha por dato en el Personalizador | caso dev; QA CLI 18 settings con control | OK |
| CA-3.2 fecha AAAA-MM-DD no futura (DP-4) | caso dev; QA CLI hoy sí, mañana/30 feb/dd/mm/aaaa no; Personalizador: `validate()` devuelve error y `sanitize()` vacío para mañana | OK (ver B-4) |
| CA-3.3 URL solo https sin credenciales | caso dev; QA CLI `http`, `javascript:`, `JAVASCRIPT:`, `data:`, `u:p@`, `u@`, `//host`, `https:///x` descartadas | OK |
| CA-3.4 autoría solo en el dato modificado | caso dev; QA CLI: solo municipios y distritos reciben `editado_por` = admin | OK |
| CA-3.5 guardado sin cambios no toca autoría | caso dev; QA CLI meta igual y contenido con campo no gestionado cambiado | OK |
| CA-4.1 entrada `{valor, origen, user_id, fecha}` por cambio | caso dev; QA CLI | OK |
| CA-4.2 11 cambios dejan 10 entradas | caso dev; QA CLI (10) | OK |
| CA-4.3 sin datos personales salvo `user_id` | caso dev; QA CLI claves exactas | OK |
| CA-5.1 0 avales sin verificar | caso dev; QA HTTP sin fuentes y con "mostrar sin verificar" activo en los 6: "100% COBERTURA", "DIGEIG CERTIFICADO", "CUMPLIMIENTO 100%", "DIGEIG Evaluado", "A+" = 0 | OK |
| CA-5.2 aval verificado con el mismo texto y marcado | caso dev; QA CLI contra plantillas de HEAD y HTTP | OK |
| CA-5.3 sin verificar y visible: valor, nombre y descripción sin contenedor de etiqueta | caso dev; QA HTTP "98.4%" visible sin "DIGEIG CERTIFICADO"; el `<span>` de etiqueta está condicionado (section-stats.php:44) | OK |
| CA-5.4 "RED NACIONAL" e "INFRAESTRUCTURA" como hoy | caso dev; QA HTTP presentes con y sin fuentes | OK |
| CA-6.1 valores por defecto DP-1 | caso dev; QA CLI y HTTP: sin opciones, 158/235/393/+1,420 visibles, 98.4 % y sello ocultos | OK |
| CA-6.2 sin verificar y oculto no se imprime | caso dev; QA HTTP `municipios` oculto: 0 "158" y 0 "158 municipios" (`dir_text`) | OK |
| CA-6.3 verificado se publica con cualquier ajuste | caso dev; QA HTTP con los 6 verificados | OK |
| CA-6.4 sin `manage_options` 0 cambios en el ajuste | caso dev; QA CLI `update_option` del editor: opción idéntica; Personalizador `check_capabilities()` falso | OK (ver B-2) |
| CA-6.5 cambio del ajuste en el historial | caso dev; QA CLI +1 entrada con `user_id` del admin | OK |
| CA-6.6 4 cifras ocultas, sin franja | caso dev; QA HTTP con los 6 ocultos: 0 `lmd-stats-heading` | OK |
| CA-7.1 submenú solo con `manage_options`; URL directa bloqueada | caso dev; QA HTTP admin 200 y submenú en el menú; editor 403 estándar y submenú ausente | OK |
| CA-7.2 6 filas, 9 columnas | caso dev; QA CLI y HTTP | OK |
| CA-7.3 sin formularios ni botones | caso dev; QA HTTP 0 `<form>` en la página | OK |
| CA-7.4 enlace a la sección del Personalizador por fila | caso dev; QA CLI 6 enlaces `customize.php?autofocus[section]` | OK |
| CA-7.5 todo escapado | caso dev; QA CLI con `<script>`, `<img onerror>`, `<b onmouseover>`, `javascript:` y URL con comillas crudos en BD y nombre `<svg onload>`: solo texto escapado (`&lt;svg…`), 0 etiquetas ejecutables | OK |
| CA-7.6 resumen "N de 6" y publicados sin verificar | caso dev; QA HTTP "0 de 6 datos verificados. 4 se publican sin verificar." | OK |
| CA-8.1 HTML idéntico con los 6 verificados | caso dev; QA contra `git show HEAD` y HTTP | OK |
| CA-8.2 campos gobernados vía `lmd_dato()` | caso dev; QA revisión: 0 lecturas `lmd_hc()` de campos gobernados fuera de la capa en padre e hijo | OK |
| CA-8.3 filtro `lmd_home_stats_data` con `{cutoff, items}` | caso dev; QA CLI claves `cutoff,items` e ítem `index,value,badge,title,text` | OK |
| CA-8.4 "Datos consolidados a …" desde `stats_cutoff`, oculto si vacío | caso dev; QA CLI vacío 0, valor 1 | OK |
| CA-8.5 tema hijo aplica la regla | caso dev; QA: el hijo no tiene `template-parts/` ni lee campos gobernados | OK |
| CA-9.1 0 peticiones HTTP de la capa | caso dev; QA CLI portada completa y página de admin con red interceptada: 0 | OK |
| CA-9.2 0 eventos WP-Cron `lmd_datos_*` | caso dev; QA CLI `_get_cron_array()` y búsqueda de `wp_schedule` en la capa | OK |
| CA-9.3 sin manejador `lmd_datos_actualizar` | caso dev; QA CLI `admin_post` y `admin_post_nopriv` | OK |
| CA-10.1 todas las opciones con `autoload = no` | caso dev (solo creación); **caso QA `qa-adr-008-fase1-autoload-personalizador`** | **FALLA** (B-1) |
| CA-10.2 opciones borradas: sin avisos y valores por defecto | caso dev; QA HTTP y CLI en estado limpio: 0 avisos, DP-1 aplicado | OK |
| CA-10.3 `lmd_home_content` sin cambios | caso dev; QA: la opción no existía y sigue sin existir tras todas las pruebas | OK |

42 de 43 OK, 1 FALLA.

## Bugs encontrados
### B-1 (Media) Guardar desde el Personalizador cambia `autoload` a `on` (CA-10.1)
- Pasos: como administrador, en Personalizar > Portal LMD cambiar la fuente de un dato y publicar; volver a cambiarla y publicar otra vez (o cambiar dos veces "mostrar sin verificar"). Reproducible con `php tests/php/run.php --grep="qa adr008"`.
- Esperado: `lmd_datos_manual_meta` y `lmd_datos_config` con `autoload = off` siempre.
- Obtenido: `off` en la creación y **`on` desde el segundo guardado** en ambas opciones (`lmd_datos_estado` sigue en `off`).
- Causa: los settings de `inc/datos-admin.php:66-84` (meta) y `inc/datos-admin.php:100-111` (config) no declaran `'autoload' => false`; `WP_Customize_Setting::set_root_value()` llama a `update_option( $base, $valor, true )` (wp-includes/class-wp-customize-setting.php:873-877) y WordPress reescribe `autoload`. El gancho `added_option` de `inc/datos.php:297-302` solo cubre la creación. El caso dev "las opciones nuevas se crean con autoload no" no recorre esta ruta.
- Vuelve a backend-dev.

### B-2 (Baja) La guardia de capacidad no cubre `add_option` (DP-5)
- `inc/datos.php:326-332` filtra solo `pre_update_option_lmd_datos_config`. Si la opción no existe, un `add_option( 'lmd_datos_config', … )` ejecutado con un usuario sin `manage_options` la crea (QA CLI: opción creada con `sello_cumplimiento` visible). Lo mismo para `lmd_datos_manual_meta` (`inc/datos.php:311-317`). No hay ruta de interfaz que lo use (`update_option` sí queda bloqueado y el Personalizador exige `manage_options`); solo código de terceros.

### B-3 (Media, previo a la fase, no atribuible) Desborde horizontal a 320 px en la franja de cifras
- Portada a 320 px: `scrollWidth` 402 frente a 320 en los dos estados (sin fuentes y con los 6 verificados, que reproduce el marcado de HEAD). Lo provoca la etiqueta `<span class="px-2 py-0.5 rounded text-[10px] uppercase…">` de la tarjeta en la rejilla `grid-cols-2` (`template-parts/home/section-stats.php:37-45`). 768 y 1280 px: sin desborde en el estado por defecto. La fase no lo introduce (salida idéntica a HEAD con datos verificados); se registra para seguimiento.

### B-4 (Baja, observación) Fecha futura escrita directamente en la BD se acepta como fecha de corte
- `lmd_datos_meta_leer()` (`inc/datos.php:350`) valida al leer con `no_posterior = false`: un `2099-01-01` escrito fuera del tema se muestra en "Fuentes de datos" y cuenta como verificado si hay valor y fuente. Por interfaz no se puede guardar (CA-3.2 OK).

### Observaciones
- `sello_cumplimiento`: sus tres campos son etiquetas de aval, así que "mostrar sin verificar" activo no publica nada (coherente con CA-5.1); la página muestra "Mostrar sin verificar: Sí" y "No se publica". Conviene que la CEO lo sepa.
- La suite completa (casos previos a la fase, no los de la Fase 1) cambia `sidebars_widgets.time` dentro de `theme_mods_*`; los casos de la Fase 1 dejan el transitorio `lmd_home_testimonial` (caché). Ninguno toca contenido.

## Estado de la BD tras QA
Igual al inicial en entradas (4811), postmeta (33009), usuarios, `usermeta` (sesiones temporales restauradas byte a byte), y sin `lmd_datos_*` ni `lmd_home_content`. Se borraron 2 borradores automáticos (`auto-draft`, ids 18303 y 18304) y 3 pares de transitorios creados al abrir el escritorio y la portada durante QA. Diferencias restantes: `theme_mods_*` (marca de tiempo de widgets de la suite previa) y transitorios de caché.

## No probado
- Publicación real desde la interfaz del Personalizador en un navegador (se probó `WP_Customize_Setting::save()`, la misma ruta que usa la publicación del changeset).
- Contraste y accesibilidad WCAG de la página "Fuentes de datos" con lector de pantalla; solo se comprobó `caption` y `th scope`.
- Producción y otros navegadores. `WP_DEBUG` está en `false` en Local: los avisos se midieron con manejador propio en CLI y con el log de PHP.

## README
No actualizado: la actualización se hace al aprobar la feature. El README del tema ya trae la sección de uso del desarrollador.

## Veredicto: **RECHAZADO**
Motivo: CA-10.1 falla (B-1). Corregir B-1 (y, opcionalmente, B-2) y volver a QA; el caso `qa-adr-008-fase1-autoload-personalizador.php` debe quedar en verde.

## Segunda ronda
Fecha: 2026-11-27. Alcance: correcciones B-1 a B-4 del [[ADR 008 Fase 1 - Registro de Implementacion]] y regresión rápida. Sitio local `http://localhost:10011/` (lmd.local), PHP 8.4 CLI con el php.ini del sitio, Chrome sin interfaz por protocolo de depuración. Código sin commit en `Development`.

| Criterio | Resultado | Evidencia |
|---|---|---|
| B-1 / CA-10.1: caso QA `qa-adr-008-fase1-autoload-personalizador` | OK | `run.php --grep="qa adr008"`: 1 caso, 8 aserciones, 0 fallos (2 guardados por opción, `autoload = off` en cada uno) |
| B-1: prueba propia, 3 publicaciones por changeset | OK | `WP_Customize_Manager::save_changeset_post( status = publish )` 3 veces en `lmd_datos_manual_meta` (`fuente_url` x2, `fecha_corte`) y 3 en `lmd_datos_config` (`mostrar_sin_verificar` false/true/false): `autoload = off` tras las 6; `lmd_datos_estado` `off`; `update_option( …, true )` directo con cambio de valor también deja `off`. Changesets de prueba borrados (entradas 4811 antes y después) |
| B-2: `add_option` sin capacidad (editor) | OK | `lmd_datos_config` con `sello_cumplimiento` visible y `lmd_datos_manual_meta` con fuente: ambas se crean como `a:0:{}`; sello sigue oculto y municipios con su valor por defecto. `update_option` del editor sobre un valor del admin: sin cambios |
| B-4: fecha futura escrita en la BD | OK | Inserción directa `2099-01-01` en `municipios` y fecha de hoy en `distritos`: `lmd_dato('municipios')['verificado'] = false`, fecha leída vacía; "Fuentes de datos" (HTTP admin) muestra "Fuente Futura · Sin fecha · No", 0 apariciones de "2099" en la página y en la portada, resumen "1 de 6 datos verificados. 3 se publican sin verificar." |
| B-3: sin desborde a 320, 375 y 480 px | OK | Portada real, estados por defecto y con los 6 verificados: `scrollWidth = clientWidth` en las 3 anchuras; rejilla de cifras en una columna (256/311/416 px); desborde interno de las tarjetas 0 px. Con el CSS de HEAD inyectado y los 6 verificados, a 375 px las tarjetas desbordan 23-83 px (confirma el defecto y su corrección) |
| B-3: 768 y 1280 px idénticos a HEAD | OK | Huella de estilos calculados y cajas de todos los elementos de las secciones: CSS actual = CSS de HEAD a 768 y 1280 px en los estados por defecto y verificado (rejilla `340px 340px` y `286px x4`). Las capturas PNG no son deterministas entre cargas (carrusel y animaciones), por eso se comparó la huella de estilos, que sí repite |
| B-3 / CA-8.1: con datos verificados las secciones siguen iguales a HEAD | OK | HTML de la portada con los 6 verificados (código actual, por HTTP y por render CLI) frente al render del tema padre de HEAD (`git archive`): 0 líneas de diferencia tras normalizar `ver=` y nonces |
| Quitar `default` de `register_setting`: opción inexistente, vacía y corrupta | OK | Las 3 opciones con `''`, `a:0:{}`, serializado truncado, `abc`, entero y arreglo anidado con tipos erróneos: `lmd_dato()`, `lmd_datos_mostrar_sin_verificar()`, `lmd_datos_meta_leer()` y `lmd_datos_estado_leer()` idénticos a los de la opción inexistente en los 6 ids; `lmd_home_stats()` sin avisos; 0 avisos PHP con manejador propio |
| Regresión: portada 200 sin avisos | OK | HTTP 200; 0 `Warning/Notice/Deprecated` en el HTML; log de PHP sin líneas nuevas salvo el aviso de arranque de `php_imagick.dll` del propio CLI |
| Regresión: 0 peticiones remotas | OK | Render completo de la portada con `pre_http_request` interceptado, estados por defecto y verificado: 0 peticiones, 0 avisos |
| Regresión: "Fuentes de datos" 200 admin / 403 editor | OK | `admin.php?page=lmd-fuentes-de-datos`: administrador 200 ("0 de 6 datos verificados. 4 se publican sin verificar."), editor 403 |
| Suite completa | OK | 117 casos, 2403 aserciones, 0 fallos (corrida dos veces) |

### Defectos
Ninguno nuevo. B-1, B-2, B-3 y B-4 cerrados.

Observación (sin severidad, no atribuible): en 1 de 13 cargas a 480 px se midió `scrollWidth` 491 durante la carga; no se reprodujo en 12 cargas posteriores ni afecta a la franja de cifras (desborde interno 0). Probable animación de entrada de otra sección.

### Estado de la BD tras la segunda ronda
Igual a la línea base: 1206 opciones sin transitorios (huella por opción idéntica), entradas 4811, postmeta 33009, 31 usuarios, `usermeta` con la misma huella (las 2 filas `session_tokens` de las sesiones temporales se restauraron desde el binlog con su `umeta_id` y valor originales), `theme_mods_*` restaurados, sin `lmd_datos_*` ni `lmd_home_content`. Única diferencia: la opción `cron`, reprogramada por el WP-Cron del sitio al recibir visitas HTTP (no por la capa: 0 eventos `lmd_datos_*`), y transitorios de caché.

### No probado
- Publicación con clic en el Personalizador en navegador (se probó la ruta `save_changeset_post` con estado `publish`, la misma que usa el botón).
- Comparación píxel a píxel de capturas: no determinista por el carrusel; sustituida por huella de estilos calculados y cajas.
- Producción, otros navegadores y lectores de pantalla.

### README
Actualizado `liga-municipal-dominicana/README.md`: sección "Nuevas Capacidades y Cambios (adr-008-fase-1-dato-gestionado)" y 8 filas en la referencia técnica.

### Veredicto segunda ronda: **APROBADO**
