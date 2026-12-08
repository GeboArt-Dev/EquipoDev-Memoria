---
tags: [portal-institucional-lmd, revision]
fecha: 2026-12-08
rol: code-reviewer
rama: Development
base: 29a1c7c
version_tema: 2.3.0-dev
veredicto: APROBADO
---
# Revisión - ADR 009: anatomía base común y páginas internas faltantes

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Entradas: [[ADR 009 - paginas-internas-faltantes]], [[Spec - paginas-internas-faltantes]], [[UX - paginas-internas-faltantes]], [[Decision - Paginas Internas Faltantes 2026-12-07]], [[ADR 009 - Registro de Implementacion]], [[QA - adr-009-paginas-internas-faltantes]]

Alcance: `git diff HEAD` contra `29a1c7c` excluyendo `.vscode/settings.json` (37 archivos modificados, `+2454/-1585`) y 38 archivos nuevos sin seguimiento en `liga-municipal-dominicana/` y `liga-municipal-dominicana-child/` (rama `Development`, `2.3.0-dev`, `LMD_DB_VERSION = '3'`). Revisión estricta de solo lectura sobre el repositorio de código.

## Veredicto: APROBADO CON OBSERVACIONES
0 Bloqueantes · 1 Importante · 5 Menores · 2 Sugerencias.

## Pruebas del revisor (árbol de trabajo sobre `29a1c7c`, `lmd.local`)
| Prueba | Resultado |
|---|---|
| `php -l` (PHP 8.4.28) en 62 PHP añadidos o modificados | `0` errores de sintaxis (`exit 0`) |
| Runner PHP (`tests/php/run.php` con `php.ini` de Local WP) | `128` casos, `2583` aserciones, `0` fallos (`exit 0`) |
| `node tests/js/test-frontera-padre-hijo.js` | `92/92` comprobaciones en verde (`exit 0`) |
| `node tests/js/test-plantillas-y-terceros.js` | `474/474` comprobaciones en verde (`exit 0`) |
| `node tests/js/test-paginas-internas.js` | `240/240` comprobaciones en verde (`exit 0`) |
| `node tests/test-qa-directory-reactive.js` | `23/23` PASS (`exit 0`) |
| `node tests/test-qa-directory-cache.js` | `27/27` PASS (`exit 0`) |
| `node tests/test-directory-province-reset.js` | `6/6` escenarios PASS (`exit 0`) |
| `node tests/js/test-aviso-provincias.js` | `9/9` comprobaciones en verde (`exit 0`) |

No probado directamente por el revisor: inspección interactiva en navegador/lectores de pantalla ni mutaciones Nivel 3 en producción (CA-16, CA-43, CA-44); la verificación visual/DOM en Chrome CDP (54/54 mediciones con `0 px` de desborde) consta en [[QA - adr-009-paginas-internas-faltantes]].

## Conforme
- **Seguridad OWASP y WordPress:**
  - `lmd_validate_ymd_date()` (`inc/internal-pages.php:67-85`) valida formato `AAAA-MM-DD` con `checkdate()` y rechaza fechas futuras cuando aplica; `lmd_sanitize_https_url()` (`:93-106`) exige `https` sin credenciales ni `#` ni caracteres de control; `lmd_sanitize_https_or_local_url()` (`:115-147`) rechaza `whttps://`, `javascript:`, `data:`, `vbscript:`, `//host`, `#` y credenciales, admitiendo `https`, rutas `/...` vía `lmd_home_url()` y `http` solo sobre el host exacto de `home_url()`.
  - `lmd_clean_invisible_chars()` y `lmd_filter_invisible_chars_on_save()` (`inc/internal-pages.php:23-58`) eliminan `U+200B`–`U+200D` y `U+FEFF` en títulos, slugs y extractos al guardar.
  - Nonces (`wp_verify_nonce` / `check_admin_referer`), `DOING_AUTOSAVE`, `wp_is_post_revision`, comprobación de `post_type` y capacidades (`current_user_can( 'edit_post', $post_id )` / `manage_options`) verificados en los 5 meta-boxes (`paginas-internas.php`, `servicios.php`, `normas.php`, `noticias.php`, `carta-reportes.php`) y pantallas de administración (`internal-settings.php`, `organigrama-settings.php`).
  - `autoload = false` forzado en `lmd_internal_settings`, `lmd_organigrama_pdf` y `lmd_organigrama_pdf_meta` mediante `added_option`/`updated_option` y `inc/upgrade.php:233-256`; `register_setting()` sin `'default' => array()`; guardias `manage_options` en `pre_update_option_*` y `sanitize_option_*`.
  - Salidas escapadas por contexto (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`, `wp_kses` para `<time>` y `<mark>`); cero `echo $_GET` / `$_POST`; parámetros GET públicos (`?tipo=`, `?anio=`, `?post_type=`) saneados con `sanitize_key( wp_unslash(...) )` y validados contra listas cerradas.
  - Cero SQL directo en código de producción (solo `$wpdb` en pruebas de regresión `tests/php/cases/qa-adr-009-regresiones.php`); cero `document.cookie` en `toolbar.js` ni `inc/assets.php` (`localStorage['lmd.pref.v1']` en prioridad `0` de `wp_head`).
  - `assets/js/organigrama.js`: eliminados `Inter`, `onmouseover`/`onmouseout` inline y asignaciones directas `.innerHTML =`; usa `textContent`, `heading.outerHTML`, `DOMParser` con lista blanca (`appendSafeRichHtml`), `sanitizeImageUrl` y `escapeHtml`. En `assets/js/directory-search.js`, URLs filtradas con `sanitizeUrl` y textos dinámicos escapados con `escapeHtml`.
  - Power BI (`plantilla-datos-abiertos.php:162-182`, `inc/internal-pages.php:1412-1466`): lista blanca estricta `app.powerbi.com` (`https` sin credenciales ni IPs), `title`, `loading="lazy"`, `referrerpolicy="no-referrer"`, filtro `lmd_powerbi_consent_granted` y `powerbi_tiene_cookies = false` por defecto, con resumen textual, tabla HTML y descarga CSV obligatorios debajo.
- **Frontera padre / hijo (`ADR 001`) y cumplimiento de `ADR 009`:**
  - `0` referencias a `liga-municipal-dominicana-child` en PHP/JS/CSS del tema padre (solo menciones documentales en `README.md:338,348,352` para WP-CLI).
  - `liga-municipal-dominicana-child/functions.php` intacto; `H/page.php`, `H/single.php` y `H/footer.php` delegan al catálogo del padre (`lmd_breadcrumbs()`, `lmd_toolbar()`, `lmd_main_open/close()`, `template-parts/internal/page-standard`, `template-parts/internal/news-single`, `lmd_get_option()`, `lmd_get_footer_legal_links()`).
  - `1` `<main id="contenido">` (`lmd_main_open/close`) y `1` `<h1>` por plantilla; pantallas de estado (`404.php`, `estado.php`) sin barra de herramientas.
  - Prefijos `lmd_` / `_lmd_` / `lmd-` consistentes; versión `2.3.0-dev` coherente en `style.css:11`, `functions.php:35` (`LMD_VERSION`) y `README.md:360,477`; `LMD_DB_VERSION = '3'` en `functions.php:47`; PHPDoc en funciones públicas.
  - Cero librerías externas nuevas, cero Tailwind CDN, cero `href="#"`, cero `"Contenido en Actualización"` / `"Próximamente"`, y **0 menciones a herramientas de IA** en código, comentarios, README y diff.

## Bloqueantes
0 hallazgos bloqueantes detectados.

## Importantes
- **I-1.** `liga-municipal-dominicana/page-templates/plantilla-contacto.php:24-29` y `liga-municipal-dominicana/page-templates/plantilla-carta-compromiso.php:52` - Leen `_lmd_contacto_apartado_postal`, `_lmd_contacto_linea_atencion`, `_lmd_contacto_mapa_url`, `_lmd_contacto_mapa_referencias` y `_lmd_carta_resumen_compromisos`, pero `inc/meta-boxes/paginas-internas.php` no expone controles de edición para esas 5 claves (en el editor de bloques el panel de campos personalizados nativo suele estar oculto). | Impacto: el equipo editorial no puede configurar esos campos desde el editor estándar sin habilitar campos personalizados ni usar filtros PHP (CA-07). | Solución: añadir una sección opcional de "Contacto y Carta Compromiso" en `inc/meta-boxes/paginas-internas.php` y sanear las 5 claves en `lmd_save_internal_page_meta()` (usando `lmd_sanitize_https_or_local_url()` para `_lmd_contacto_mapa_url` y `wp_kses_post()` para `_lmd_carta_resumen_compromisos`).

## Menores
- **M-1.** `liga-municipal-dominicana/assets/js/directory-search.js:450-463` - `pagination.total_items` y `remaining` se concatenan en `footerHtml` sin conversión numérica explícita (`Number(...)` / `parseInt(..., 10)`). Aunque el endpoint `lmd/v1/directorio/entidades` emite enteros, conviene forzar tipo numérico en cliente como defensa en profundidad.
- **M-2.** `liga-municipal-dominicana/inc/meta-boxes/paginas-internas.php:650,653,727` - `sede_foto_id`, `himno_audio_id` y `_lmd_1c_foto_id` aplican `absint()` sin comprobar `'attachment' === get_post_type( $id )` (a diferencia de `lmd_meta_sanitize_downloads_input()`, `normas.php:164`, `internal-settings.php:191` y `organigrama-settings.php:58`). Sin riesgo en render porque `wp_get_attachment_image()` / `wp_get_attachment_url()` validan internamente, pero conviene unificar.
- **M-3.** `liga-municipal-dominicana/inc/hooks.php:56-63` - `lmd_clear_home_transients_on_save()` invalida `lmd_organigrama_tree_v1` en `save_post`, `deleted_post` y `trashed_post`, pero no en `untrashed_post`; adicionalmente la línea 59 borra `lmd_normas_grouped_v1` aunque `lmd_get_normas_grouped()` no usa transient.
- **M-4.** `liga-municipal-dominicana/inc/internal-pages.php:897-913` y `inc/meta-boxes/servicios.php:158-232` - Si se modifica `post_title`, `post_excerpt` o `post_content` de un `service` vía Edición Rápida o WP-CLI/REST (sin el nonce `lmd_service_a5_nonce`), `_lmd_service_completo` no se recalcula al guardar. `lmd_get_services_grouped()` vuelve a validar `lmd_is_service_complete()` en lectura (`inc/internal-pages.php:945`), por lo que no se exponen fichas incompletas, pero conviene añadir un hook liviano de sincronización en `save_post_service` que no dependa del nonce del meta-box.
- **M-5.** `liga-municipal-dominicana/template-parts/internal/news-single.php:165,173` - `esc_url( 'mailto:' . $prensa_correo )` y `esc_url( 'tel:' . $tel_href )` omiten el segundo argumento explícito de protocolos (`array( 'mailto' )` / `array( 'tel' )`) usado en `footer.php` y `single-service.php`.

## Sugerencias
- **S-1.** `liga-municipal-dominicana/inc/template-tags.php:334` (`lmd_get_share_mailto()`): en `is_archive()` sustituir `home_url( add_query_arg( array() ) )` por la URL canónica (`get_term_link( get_queried_object() )` en taxonomías/categorías) para no incluir parámetros arbitrarios de la petición en el enlace `mailto:`.
- **S-2.** `liga-municipal-dominicana/tests/js/test-plantillas-y-terceros.js`: documentar o enlazar la cobertura de las 9 plantillas nuevas de `page-templates/` delegada en `tests/js/test-paginas-internas.js`.

---

## Tanda de cierre (I-1 y M-1 a M-5)

Fecha: 2026-12-08 (UTC) · Alcance: revisión de solo lectura sobre `Development` (base `29a1c7c`, `2.3.0-dev`, `LMD_DB_VERSION = '3'`), validando el cierre de **I-1** y **M-1 a M-5** tras la aprobación de Cuarta ronda en [[QA - adr-009-paginas-internas-faltantes]]. Sin modificaciones al repositorio de código, sin commits/push, sin tocar `.vscode/settings.json` y sin reiniciar Local WP.

### Veredicto de cierre: **APROBADO**
0 Bloqueantes · 0 Importantes · 0 Menores · 2 Sugerencias (`S-1`, `S-2` conservadas).

### Verificación de cambios (I-1 y M-1 a M-5)
- **I-1 (CERRADO)** `liga-municipal-dominicana/inc/meta-boxes/paginas-internas.php:287-302,330-354,833-851` — Sección colapsable `<details class="lmd-internal-optional-section">` ("Contacto y Carta Compromiso") abierta automáticamente en `plantilla-contacto.php`, `plantilla-carta-compromiso.php` o cuando alguna clave tiene valor. Expone los 5 controles con `<label for="...">` y escapado por contexto; `lmd_save_internal_page_meta()` valida nonce/capacidad y sanea las 5 claves (`mb_substr` + `sanitize_text_field` + `lmd_clean_invisible_chars` para `_lmd_contacto_apartado_postal` y `_lmd_contacto_linea_atencion`; `lmd_sanitize_https_or_local_url` para `_lmd_contacto_mapa_url`; `sanitize_textarea_field` + `lmd_clean_invisible_chars` para `_lmd_contacto_mapa_referencias`; `trim( wp_kses_post( lmd_clean_invisible_chars(...) ) )` para `_lmd_carta_resumen_compromisos`), ejecutando `delete_post_meta()` cuando el valor saneado resulta vacío o inválido.
- **M-1 (CERRADO)** `liga-municipal-dominicana/assets/js/directory-search.js:450-465` — `parsedTotalItems` y `remaining` normalizados con `Math.max(0, parseInt(..., 10) || 0)` antes de interpolar en `footerHtml`.
- **M-2 (CERRADO)** `liga-municipal-dominicana/inc/meta-boxes/paginas-internas.php:81-87,104,704,707,781` — `lmd_meta_sanitize_attachment_id()` valida `$att_id > 0 && 'attachment' === get_post_type( $att_id )` y se aplica de forma uniforme a descargas, `sede_foto_id`, `himno_audio_id` y `_lmd_1c_foto_id`.
- **M-3 (CERRADO)** `liga-municipal-dominicana/inc/hooks.php:41-65` — `untrashed_post` enganchado a `lmd_clear_home_transients_on_save` para invalidar `lmd_organigrama_tree_v1` al restaurar desde papelera; retirada la limpieza huérfana de `lmd_normas_grouped_v1`.
- **M-4 (CERRADO)** `liga-municipal-dominicana/inc/internal-pages.php:922-942` — `lmd_on_service_save_sync_completeness()` enganchada a `save_post_service` (prioridad `20`) con guardias de recursión (`static $syncing` + `try/finally`), `DOING_AUTOSAVE`, `wp_is_post_revision`, `wp_is_post_autosave`, `lmd_service_deleting_state` y `'service' === get_post_type( $post_id )`, recalculando `_lmd_service_completo` / `_lmd_service_faltantes` e invalidando los transients de servicios sin depender del nonce del meta-box.
- **M-5 (CERRADO)** `liga-municipal-dominicana/template-parts/internal/news-single.php:165,173` — `esc_url()` especifica explícitamente `array( 'mailto' )` y `array( 'tel' )` como segundo argumento.
- **Seguridad OWASP, frontera padre/hijo e higiene del diff:** `0` nuevos hallazgos OWASP, `0` regresiones de frontera padre/hijo y `0` menciones a herramientas de IA en el diff completo (`37` archivos modificados excluyendo `.vscode/settings.json` + archivos nuevos de ADR 009).

### Pruebas reproducidas por el revisor (tanda de cierre)
| Prueba | Resultado |
|---|---|
| `php -l` (PHP 8.4.28 + `php.ini` de Local WP) en 5 archivos PHP modificados en la tanda | `5/5` sin errores de sintaxis (`exit 0`) |
| `node --check liga-municipal-dominicana/assets/js/directory-search.js` | `0` errores (`exit 0`) |
| Runner PHP (`tests/php/run.php` con `php.ini` de Local WP) | `132` casos, `2618` aserciones, `0` fallos (`exit 0`) |
| Regresiones QA (`tests/php/run.php --grep="qa adr009"`) | `2` casos, `5` aserciones, `0` fallos (`exit 0`) |
| `node tests/js/test-frontera-padre-hijo.js` | `92/92` comprobaciones en verde (`exit 0`) |
| `node tests/js/test-plantillas-y-terceros.js` | `474/474` comprobaciones en verde (`exit 0`) |
| `node tests/js/test-paginas-internas.js` | `240/240` comprobaciones en verde (`exit 0`) |
| `node tests/test-qa-directory-reactive.js` | `23/23` PASS (`exit 0`) |
| `node tests/test-qa-directory-cache.js` | `27/27` PASS (`exit 0`) |
| `node tests/test-directory-province-reset.js` | `6/6` escenarios PASS (`exit 0`) |
| `node tests/js/test-aviso-provincias.js` | `9/9` comprobaciones en verde (`exit 0`) |
