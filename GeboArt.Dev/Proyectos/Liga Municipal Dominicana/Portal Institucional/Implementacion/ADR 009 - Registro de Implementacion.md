---
tags: [portal-institucional-lmd, implementacion]
fase: ADR 009 Backend (Fase 1)
fecha: 2026-12-08
rol: backend-dev + frontend-dev
rama: Development
version: 2.3.0-dev
commit: 1ece368
estado: Implementado y commiteado localmente en Development (1ece368)
---
# ADR 009 - Registro de Implementación

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - paginas-internas-faltantes]] · UX: [[UX - paginas-internas-faltantes]] · ADR: [[ADR 009 - paginas-internas-faltantes]] · Decisiones: [[Decision - Paginas Internas Faltantes 2026-12-07]]

Implementación completa (backend, frontend, QA y revisión aprobados) sobre la rama `Development` (`2.3.0-dev`, `LMD_DB_VERSION = '3'`), commiteada localmente en el hash `1ece368` (`79 files changed, 13341 insertions(+), 1668 deletions(-)`), **sin `git push`** y sin mutaciones en producción (Gobernanza Nivel 3). Excluido del stage `.vscode/settings.json`.

---

## Capa Backend (`backend-dev`, 2026-12-07)

### 1. Gobernanza y versión
- Aprobación registrada en [[ADR 009 - paginas-internas-faltantes]] (`estado: Aprobado (2026-12-07)`).
- `liga-municipal-dominicana/style.css` y `liga-municipal-dominicana/functions.php`: `LMD_VERSION = '2.3.0-dev'`, `LMD_DB_VERSION = '3'`, carga explícita de `inc/internal-pages.php`, `inc/internal-settings.php` y los 5 meta-boxes.

### 2. Archivos creados y modificados (tema padre `liga-municipal-dominicana/`)
| Archivo | Acción | Detalle |
|---|---|---|
| `functions.php`, `style.css` | Modificado | `2.3.0-dev`, `LMD_DB_VERSION = '3'`, carga de módulos internos y meta-boxes |
| `inc/post-types.php` | Modificado | CPT `lmd_norma` (`public => false`, `publicly_queryable => false`, `show_ui => true`, `show_in_rest => false`, `rewrite => false`, `has_archive => false`) y taxonomías `lmd_norma_tipo` y `lmd_service_category` (`public => false`, `show_ui => true`, `show_admin_column => true`, `hierarchical => true`, `rewrite => false`) |
| `inc/upgrade.php` | Modificado | Paso `3` (`lmd_upgrade_step_3`): inicializa `lmd_internal_settings`, `lmd_organigrama_pdf` y `lmd_organigrama_pdf_meta` con `autoload = no` y ejecuta `flush_rewrite_rules( false )` una sola vez |
| `inc/internal-pages.php` | Nuevo | Helpers puros de Familias 0–5: `lmd_clean_invisible_chars()` + filtro `wp_insert_post_data` para `U+200B`, `lmd_validate_ymd_date()`, `lmd_sanitize_https_url()`, `lmd_sanitize_https_or_local_url()`, `lmd_internal_summary()`, `lmd_internal_source()`, `lmd_internal_updated_date()`, `lmd_internal_downloads()`, `lmd_internal_related_pages()`, `lmd_get_contacto_url()`, `lmd_get_correction_channel()`, `lmd_get_footer_legal_links()` (7 enlaces en orden exacto omitiendo borradores), `lmd_get_organigrama_tree()`, `lmd_get_organigrama_pdf_meta()`, `lmd_service_completeness_report()`, `lmd_is_service_complete()`, `lmd_get_services_grouped()`, `lmd_get_normas_grouped()`, `lmd_get_reportes_carta_clean()`, `lmd_get_news_categories_clean()`, `lmd_get_news_meta()`, `lmd_parse_legal_toc()`, `lmd_powerbi_embed_allowed()` |
| `inc/internal-settings.php` | Nuevo | Submenú bajo `Theme LMD` (`manage_options`) para `lmd_internal_settings`; `register_setting()` sin `'default' => array()`, `autoload = false` forzado en `added_option`/`updated_option`, guardias `manage_options` en `pre_update_option_lmd_internal_settings` y `sanitize_option_lmd_internal_settings`, `powerbi_tiene_cookies = false` por defecto, `como_publicamos_plazo_sla` opcional |
| `inc/organigrama-settings.php` | Modificado | Campos de fecha de aprobación (`AAAA-MM-DD`) e instancia aprobadora (`lmd_organigrama_pdf_meta`), validación `https`/local, `autoload = false` forzado y guardias `manage_options` en `lmd_organigrama_pdf` y `lmd_organigrama_pdf_meta` |
| `inc/meta-boxes/paginas-internas.php` | Nuevo | Meta-box transversal Familia 0 y bloques condicionales Familia 1B, 1C (`Secretario General` por defecto) y 5 en `page` |
| `inc/meta-boxes/servicios.php` | Nuevo | Meta-box completo de los 15 campos A5 + base legal + fecha + fuente en `service`, sincronización de `_lmd_service_completo` / `_lmd_service_faltantes` y `admin_notices` |
| `inc/meta-boxes/normas.php` | Nuevo | Meta-box de `lmd_norma` (número/año, fecha `AAAA-MM-DD`, resumen, vigencia, fuente, archivo) |
| `inc/meta-boxes/noticias.php` | Nuevo | Meta-box A2 4.02.d en `post` (`_lmd_news_lugar`, `_lmd_news_fuente`, `_lmd_news_fuente_url`, `_lmd_news_pie_foto` y adjuntos) con aviso suave sin alterar entradas históricas |
| `inc/meta-boxes/carta-reportes.php` + `carta-reporte-meta.php` | Nuevo / Compatibilidad | Meta-box saneado para `lmd_carta_reporte` (período, fecha, descripción, PDF principal y anexos deduplicados sin `whttps://`); `carta-reporte-meta.php` delega sin duplicar hooks |
| `inc/template-tags.php` | Modificado | `lmd_internal_header()`, `lmd_internal_footer_blocks()`, `lmd_get_share_mailto()` |
| `inc/hooks.php`, `inc/home.php` | Modificado | Exclusión de `service` en `lmd_force_grid_posts_per_page()` con filtro `_lmd_service_completo = '1'`, filtro en `lmd_home_query('service')` e invalidación de transients (`lmd_organigrama_tree_v1`, `lmd_normas_grouped_v1`, `lmd_carta_compromiso_html`) |
| `inc/shortcodes.php` | Modificado | `[lmd_organigrama]` sin CSS inline con `#e5243b` ni `Inter`, con `aria-label` y botones `>= 44x44px`; `[lmd_carta_compromiso]` sin duplicidad Visualizar/Descargar y URLs validadas |
| `inc/assets.php` | Modificado | `lmd_print_preferences_bootstrap()` en `wp_head` prioridad `0` (`localStorage['lmd.pref.v1']`, 0 cookies), `lmd_get_directory_js_settings()` y encolado condicional con `file_exists()` de `lmd-internal`, `lmd-print`, `lmd-toolbar` (`defer`), `lmd-directory-page` y `lmd-directory-search` |
| `tests/php/cases/adr-009-paginas-internas.php` | Nuevo | 8 casos (91 aserciones) cubriendo contratos backend de ADR 009 §8.1 |
| `tests/php/cases/caso-13-migracion.php` | Modificado | Actualizado aserción de `LMD_DB_VERSION` (`'3'`) y paso `'3'` ya existente en `lmd_upgrade_steps()` |

### 3. Validaciones ejecutadas
- `php -l` (PHP 8.4.28): 19 archivos PHP nuevos y modificados sin errores de sintaxis.
- Runner PHP (`tests/php/run.php` con BD local de Local WP): **125 casos, 2495 aserciones, 0 fallos** (incluye los 8 casos / 91 aserciones de `adr-009-paginas-internas.php`).
- Pruebas estáticas Node:
  - `test-frontera-padre-hijo.js`: **92/92 comprobaciones en verde**.
  - `test-plantillas-y-terceros.js`: **393/393 comprobaciones en verde**.

### 4. Notas de handoff para `frontend-dev`
- Los parciales esperados por `lmd_internal_header()` y `lmd_internal_footer_blocks()` son `template-parts/internal/{page-header,downloads,related-pages,correction-banner,maintainer-box}.php`.
- `inc/assets.php` encolará automáticamente `assets/css/internal.css`, `assets/css/print.css`, `assets/js/toolbar.js`, `assets/css/directory-page.css` y `assets/js/directory-search.js` en cuanto existan en disco (`file_exists()`), y ya imprime `lmdDirectorySettings` / `lmdDirectoryConfig` en `plantilla-directorio.php`.
- `lmd_get_footer_legal_links()` devuelve el arreglo ordenado de los hasta 7 enlaces publicados para `INFÓRMESE` en `H/footer.php`, `footer-light.php` y `footer-dark.php`.
- `lmd_powerbi_embed_allowed()` devuelve `true` por defecto para URLs válidas de `app.powerbi.com` (`powerbi_tiene_cookies = false`); el template `plantilla-datos-abiertos.php` debe imprimir el `<iframe>` con `title`, `loading="lazy"`, `referrerpolicy="no-referrer"` y siempre debajo el resumen textual, tabla HTML y descarga CSV.


---

## Capa Frontend (Lotes 1–5) (`frontend-dev`, 2026-12-07)

### 1. Estética y restricciones aplicadas
- Bootstrap 5.2.1 + clases `lmd-*`, tipografía `Poppins` autoalojada, iconografía `Remix Icon 2.5.0` local y tokens vigentes (`#002d5d`, `#003670`, `#bb001e`, `#111c2c`, `#43474f`, `#f4f6f9`, `#e2e8f0`, `#fef3c7`/`#92400e`); cero Tailwind CDN, cero librerías externas nuevas, cero `href="#"`, cero cookies nuevas (`localStorage['lmd.pref.v1']`) y cero placeholders.
- Frontera padre/hijo (`ADR 001`): sin cambios a `liga-municipal-dominicana-child/functions.php`; en el tema hijo únicamente se actualizaron `page.php`, `footer.php` y `single.php`.

### 2. Archivos creados y modificados (Lotes 1–5)

#### Lotes 1 y 2 (Familia 0, alineación existente, `INFÓRMESE` y Familia 5)
| Archivo | Acción | Propósito resumido |
|---|---|---|
| `assets/css/internal.css` | Nuevo | Estilos transversales Familias 0–5, escalas `normal`/`grande`/`muy-grande`, alto contraste (`html[data-lmd-contrast="alto"]`), `:focus-visible` de 3 px, `scroll-margin-top: 9rem`, tarjetas de descargas/relacionadas/aviso/responsable y reflujo de `.lmd-data-table` a tarjetas a `<= 640 px` |
| `assets/css/print.css` | Nuevo | Reglas `@media print` ocultando cabecera, menú, buscador, utilidades y acordeones/redes del pie, mostrando URLs de enlaces |
| `assets/js/toolbar.js` | Nuevo | Lógica `defer` para Imprimir/Guardar como PDF, escala `A`/`A+`/`A++`, Alto contraste (`aria-pressed`, `role="status"`) y persistencia en `localStorage['lmd.pref.v1']` sin `document.cookie` |
| `template-parts/components/toolbar.php` | Modificado | 5 utilidades (Imprimir, Guardar como PDF, Enviar por correo vía `lmd_get_share_mailto()`, Tamaño A/A+/A++, Alto contraste) y región `role="status"` |
| `template-parts/components/migas.php` | Modificado | Títulos cortos (`<= 40` caracteres) sin desborde, soporte para `archive-service`, `single-service` y noticias, omitiendo ancestros no publicados |
| `template-parts/internal/{page-meta,page-header,downloads,related-pages,correction-banner,maintainer-box,legal-meta-box,page-standard}.php` | Nuevos | Anatomía común Familia 0 en orden DOM estricto (UX §2.1), con omisión condicional de bloques vacíos |
| `page.php`, `liga-municipal-dominicana-child/page.php` | Modificados | Delegación de página estándar a `lmd_breadcrumbs()`, `lmd_toolbar()`, `lmd_main_open/close()` y `template-parts/internal/page-standard` |
| `template-parts/footer/{footer-light,footer-dark}.php`, `liga-municipal-dominicana-child/footer.php` | Modificados | Columna `INFÓRMESE` consumiendo `lmd_get_footer_legal_links()` y botón condicional `Preferencias de privacidad` sujeto a `lmd_consent_banner_active` |
| `page-templates/plantilla-{contacto,transparencia,carta-compromiso,preguntas-frecuentes,mapa-del-sitio}.php`, `search.php` | Modificados | Alineación a Familia 0 (`lmd_breadcrumbs()`, `lmd_toolbar()`, `lmd_internal_footer_blocks()`) y contraste WCAG 2.1 AA |
| `page-templates/plantilla-legal.php` | Nuevo | Familia 5 (Términos, Privacidad, Cookies, Accesibilidad) con `legal-meta-box.php` y TOC automático para 2+ `<h2>` |

#### Lotes 3, 4 y 5 (Familias 1–4, pruebas internas y documentación)
| Archivo | Acción | Propósito resumido |
|---|---|---|
| `template-parts/internal/institutional-body.php` | Nuevo | Cuerpo editorial Familia 1B (resumen, cronología `<ol>` en Historia, audio en Himno, subsecretarías, dependencias, foto oficial y responsable) |
| `page-templates/plantilla-{sobre-nosotros,institucional,autoridad,organigrama}.php` | Nuevos | Familia 1A–1D: índice madre de subpáginas, plantilla institucional editorial, `Conoce al [Cargo]` (predeterminado `Secretario General`), y organigrama con PDF oficial + árbol HTML `<details>` sin JS + `[lmd_organigrama]` en `.lmd-js-only` |
| `page-quienes-somos.php` | Modificado | Envoltorio delgado delegando en `lmd_breadcrumbs()`, `lmd_toolbar()`, `lmd_main_open/close()` e `institutional-body` |
| `assets/js/organigrama.js` | Modificado | Eliminada fuente `Inter`, manejadores inline `onmouseover`/`onmouseout` y asignaciones directas `.innerHTML =` (reemplazadas por sanitización segura vía `DOMParser`), con `alt` y botones `>= 44x44px` |
| `archive-service.php`, `single-service.php` | Nuevos | Familias 2A y 2B: catálogo agrupado por `lmd_service_category` (`lmd_get_services_grouped()`), enlaces a Directorio/SIG/Carta, ficha NORTIC A5 de 15 campos en `<dl>` y aviso `.lmd-notice-info` cuando no está en línea |
| `assets/css/directory-page.css`, `assets/js/directory-search.js`, `page-templates/plantilla-directorio.php` | Nuevos | Familia 2C: buscador WAI-ARIA 1.2 autónomo sobre Bootstrap + `Remix Icon` (sin CSS de portada), instrucciones A2 2.01.i.i, `<noscript>` y atribución a METM |
| `assets/js/home-portal.js` | Modificado | Delegación progresiva hacia `window.LmdDirectorySearch.initForm` en WP conservando intacta la compatibilidad standalone de las pruebas de portada |
| `page-templates/plantilla-{marco-legal,reportes-carta,datos-abiertos,como-publicamos}.php` | Nuevos | Familias 3A y 3B: catálogo legal `?tipo=`, reportes `?anio=`, visor Power BI validado (`lmd_powerbi_embed_allowed`, `title`, `loading="lazy"`, `referrerpolicy="no-referrer"`) con tabla HTML + descarga CSV obligatorios debajo, y registro dinámico `lmd_datos_registro()` / `lmd_dato()` |
| `template-parts/internal/{news-card,news-single}.php`, `home.php`, `archive.php`, `single.php`, `liga-municipal-dominicana-child/single.php` | Nuevos / Modificados | Familia 4: tarjetas y detalle A2 4.02.d con fecha `lmd_time()`, lugar, fuente, pie de foto, contacto de prensa (`lmd_get_internal_settings()`), 3 noticias relacionadas, categorías limpias (`lmd_get_news_categories_clean()`) y eliminación de héroe rojo y CSS inline |
| `tests/js/test-frontera-padre-hijo.js`, `tests/js/test-plantillas-y-terceros.js`, `tests/js/test-paginas-internas.js` | Modificados / Nuevo | Verificación de delegación de `<h1>` en `institutional-body` y `news-single`, cobertura de `plantilla-legal.php` y 154 aserciones de contratos ADR 009 en `test-paginas-internas.js` |
| `README.md` | Modificado | Tabla de plantillas actualizada, decisiones de diseño de Fases 2A y 2B en 2 oraciones, ajustes `lmd_internal_settings` y versión `2.3.0-dev` |

### 3. Validaciones ejecutadas (tras la edición final)
- `php -l` (`php-8.2.36+4`): 22 archivos PHP en Fase 2A + 19 archivos PHP en Fase 2B sin errores de sintaxis (`exit 0`).
- Pruebas estáticas y funcionales Node (`7` suites en verde):
  - `node liga-municipal-dominicana/tests/js/test-frontera-padre-hijo.js`: **92/92** comprobaciones en verde.
  - `node liga-municipal-dominicana/tests/js/test-plantillas-y-terceros.js`: **474/474** comprobaciones en verde.
  - `node liga-municipal-dominicana/tests/js/test-paginas-internas.js`: **154/154** comprobaciones en verde.
  - `node liga-municipal-dominicana/tests/test-qa-directory-reactive.js`: **23/23** PASS.
  - `node liga-municipal-dominicana/tests/test-qa-directory-cache.js`: **27/27** PASS.
  - `node liga-municipal-dominicana/tests/test-directory-province-reset.js`: **6 escenarios** PASS.
  - `node liga-municipal-dominicana/tests/js/test-aviso-provincias.js`: **9/9** comprobaciones en verde.
