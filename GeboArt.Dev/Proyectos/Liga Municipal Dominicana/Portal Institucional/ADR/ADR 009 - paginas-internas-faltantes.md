---
tags: [portal-institucional-lmd, adr]
estado: Aprobado (2026-12-07)
fecha: 2026-12-07
rol: architect
rama: Development
version_objetivo: 2.3.0-dev
---
# ADR 009 - Anatomía base común y páginas internas faltantes (NORTIC A2:2023 y B2:2017)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - paginas-internas-faltantes]] · UX: [[UX - paginas-internas-faltantes]] · Decisiones: [[Decision - Paginas Internas Faltantes 2026-12-07]] · Referencias: [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]], [[ADR 005 - cabecera-pie-migas-y-herramientas]], [[ADR 006 - seo-busqueda-y-mapa-del-sitio]], [[ADR - propuesta-actualizacion-automatica-de-datos]], [[Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable]]

**Diagnóstico.** `[Seguro]` La rama `Development` (`2.2.0-dev`) ya integra la frontera padre/hijo (`ADR 001`), opciones en `lmd_portal_options`, `lmd_home_content`, `inc/datos.php` (`ADR 008` Fase 1), 5 plantillas temáticas en `page-templates/`, 4 pantallas compactas sobre `template-parts/components/estado.php` y `template-parts/components/migas.php`, pero `template-parts/components/toolbar.php` está vacío (`10` líneas), `liga-municipal-dominicana-child/page.php` y `page.php` mantienen un hero azul heredado sin resumen ni `<time>` ni fuente ni descargas ni relacionadas, `child/single.php` y `single.php` carecen de `migas.php`, `toolbar.php`, lugar y fuente, `home.php` y `archive.php` renderizan un hero rojo que toma el titular o mezcla categorías residuales, y `child/footer.php` junto con `footer-light.php`/`footer-dark.php` solo imprimen 3 enlaces en `INFÓRMESE` en lugar de los 7 ordenados. `[Seguro]` Tampoco existen en el tema las plantillas de las 5 familias faltantes (`Sobre nosotros`, `Institucional editorial`, `Máxima Autoridad`, `Organigrama accesible`, `archive-service.php`, `single-service.php` con 15 campos A5, `Directorio` dedicado, `Marco legal`, `Reportes` sin duplicar enlaces, `Datos abiertos`, `Cómo publicamos los datos` ni `Páginas legales`), ni el CPT `lmd_norma` ni la taxonomía editorial de servicios. `[Probable]` Consolidar todo el soporte en una anatomía transversal (`Familia 0`) y 5 familias reutilizables dentro del tema padre —con cambios mínimos y compatibles en el tema hijo— cierra las brechas de NORTIC A2:2023 y B2:2017 sin alterar la estética vigente de `Development`, sin añadir librerías de terceros y sin mutar producción.

**Pre-flight de memoria.** `[Seguro]` Consultado `Aprendizajes/Hipotesis-Validadas.md`: aplica **`[HV-FE-001]`** (primitivas web Baseline nativas sobre dependencias JS). Ninguna decisión de este ADR coincide con patrones invalidados; todas las interacciones de las 5 familias se resuelven con HTML semántico y APIs nativas (`<details>/<summary>`, `<dialog>`/`popover` no requeridos aquí, `<audio controls>`, `window.print()`, `@media print`, `localStorage`, CSS Grid/Flexbox con reflujo tabular en CSS puro), manteniendo el visor D3 existente en `1D` exclusivamente como mejora progresiva opcional bajo `.lmd-js-only`.

**Tokens de entorno (sin rutas absolutas de unidad).** `<WP_ROOT>` = raíz WordPress del sitio local; `<LOCAL_PHP>` = binario PHP CLI de Local (`>= 8.2`); `P/` = `liga-municipal-dominicana/`; `H/` = `liga-municipal-dominicana-child/` (rutas relativas a `wp-content/themes/`).

---

## 1. Contexto y restricciones

### 1.1 Alcance e historias cubiertas
Cubre las historias **HU-PI.1 a HU-PI.12** (criterios **CA-01 a CA-44**) de [[Spec - paginas-internas-faltantes]] y la especificación de interacción de [[UX - paginas-internas-faltantes]]:

| Familia | Cobertura funcional | Historias / CA |
|---|---|---|
| **0 · Base Interna A2/B2** | `toolbar.php`, preferencias sin cookies, `@media print`, resumen, `<time>`, fuente, descargas, relacionadas, canal de corrección, alineación de 5 plantillas + `search.php` + pie `INFÓRMESE` (preservando `estado.php`) | HU-PI.1, HU-PI.2 (CA-01 a CA-08, CA-40) |
| **1 · Institucional (`1A`–`1D`)** | Índice `Sobre nosotros`, editorial (`¿Quiénes somos?`, `Historia`, `Subsecretarías`, `Himno`, soporte condicional `Dependencias`), `Conoce al Secretario General`, `Organigrama` accesible + PDF | HU-PI.3, HU-PI.4, HU-PI.5 (CA-09 a CA-19) |
| **2 · Servicios (`2A`–`2C`)** | Catálogo `/servicios/` (`archive-service.php`), Ficha A5 15 campos (`single-service.php`) con regla de completitud, `Directorio` dedicado (`/servicios/directorio/`) | HU-PI.6, HU-PI.7 (CA-20 a CA-26) |
| **3 · Catálogos y Datos (`3A`–`3B`)** | `Marco legal` (`lmd_norma`), `Reportes de Carta Compromiso` sin duplicidad, `Datos abiertos` con alternativa al Power BI y `Cómo publicamos los datos` integrado con `lmd_dato()` | HU-PI.8, HU-PI.9 (CA-27 a CA-34) |
| **4 · Noticias y Actualidad** | Listado (`home.php`) con `<h1>Noticias</h1>` fijo, archivos (`archive.php`) con categorías limpias y entrada (`single.php`) con 5 requisitos A2 4.02.d sin inventar valores históricos | HU-PI.10 (CA-35 a CA-38) |
| **5 · Páginas Legales y Saneamiento** | Plantilla legal (versión, vigencia, unidad aprobadora, TOC anclado, tablas/bloques Ley 172-13 y B2), sincronización con `INFÓRMESE`, saneamiento de slugs y reglas Nivel 3 | HU-PI.11, HU-PI.12 (CA-39 a CA-44) |

### 1.2 Restricciones técnicas y decisiones cerradas (2026-12-07)
- **Estética vigente de `Development`:** Bootstrap 5.2.1 (con SRI en `P/inc/assets.php`), clases propias `lmd-*`, tipografía autoalojada `Poppins` (`assets/css/fonts.css`), iconografía local `Remix Icon 2.5.0` (`assets/vendor/remixicon/2.5.0/remixicon.css`), paleta `#002d5d` / `#003670` / `#bb001e` / `#dc052d`. **Cero** Tailwind por CDN, **cero** tokens D4, **cero** librerías JS o de gráficos nuevas.
- **Stack mínimo:** PHP `8.2+`, WordPress `6.4+`, sin Composer/npm de runtime en el tema, sin SQL directo.
- **Aislamiento de `/transparencia/` (Joomla):** Prohibido modificar rutas o archivos del subportal Joomla (certificación NORTIC A3 vigente hasta `2027-04-01`). Solo enlaces de lectura (`https` o ruta relativa `/transparencia/index.php/base-legal`) anunciados como pestaña nueva.
- **Gobernanza Nivel 3:** Ninguna tarea de este ADR crea, publica o despublica páginas reales en producción, modifica menús de producción, configura constantes en `wp-config.php` de producción ni activa redirecciones 301 en vivo. Esas operaciones quedan en el runbook de despliegue sujeto a aprobación expresa de la CEO/Dueño.
- **Las 7 decisiones cerradas el 2026-12-07 (vinculantes):**
  1. **Máxima autoridad (`1C`):** Cargo oficial confirmado **`Secretario General`** en `/sobre-nosotros/conoce-al-secretario-general/` (`Conoce al Secretario General`), conservando campo configurable en plantilla; en producción (Nivel 3) `/secretario-general/` y `/despacho-del-presidente/` convergen por 301 en 1 salto.
  2. **`ICAM` y `Dependencias` (`1B` / `2B`):** `ICAM` es servicio interno (`/servicios/icam/`, Familia 2B). `Dependencias` no se crea ni se publica en el menú actual (`A2 4.01.h`), pero `1B` mantiene el soporte estructural reutilizable.
  3. **Etiqueta en menú principal:** **`Contacto`**.
  4. **Rutas `/extensiones/` y `/foro/`:** En producción (Nivel 3), `/extensiones/` se retira de la navegación y redirige `301` -> `/contacto/`; `/foro/` permanece activo (`/Comunidad/Foro/` -> `/foro/` `301`, moderación registrada solo como observación NORTIC E1:2026).
  5. **Ubicación de `Datos abiertos` (`3B`):** Bajo **`Servicios`** (nivel II del menú principal), reforzado desde portada y `plantilla-transparencia.php`, sin alterar `/transparencia/`.
  6. **Columna `INFÓRMESE` del pie (`H/footer.php` y pies del padre):** Imprime las páginas publicadas y asignadas en este orden exacto: (1) `Términos de uso`, (2) `Política de privacidad`, (3) `Política de cookies`, (4) `Preguntas frecuentes`, (5) `Mapa del sitio`, (6) `Accesibilidad` (`Declaración de accesibilidad`, únicamente cuando esté publicada), (7) `Cómo publicamos los datos`. Omite ítems vacíos o en borrador (`0` `href="#"`). `Preferencias de privacidad` solo se imprime si existe consentimiento activo (ADR 007).
  7. **Canal de corrección provisional editable (sin SLA inventado):** Apunta por defecto a la página **`Contacto`** publicada (respaldo `mailto:info@lmd.gob.do` si no hay página asignada); el campo de plazo de respuesta en `Cómo publicamos los datos` es opcional y se omite del DOM mientras el CIGETIC no fije un SLA oficial.

---

## 2. Frontera padre / hijo (`ADR 001`)

Se preserva estrictamente la regla verificada por `P/tests/js/test-frontera-padre-hijo.js`:

| Capa | Responsabilidad en ADR 009 | Restricción verificada |
|---|---|---|
| **Tema padre (`liga-municipal-dominicana/`)** | Fuente única de lógica, CPTs, taxonomías, meta-boxes, registro de opciones, helpers de anatomía común (`inc/internal-pages.php`, `inc/navigation-internal.php`), activos (`internal.css`, `print.css`, `toolbar.js`, `directory-search.js`, `directory-page.css`), parciales (`template-parts/internal/*`, `template-parts/components/toolbar.php`, `migas.php`), plantillas `page-templates/plantilla-*.php`, `archive-service.php`, `single-service.php`, `home.php`, `archive.php`, `single.php`, `page.php`, `search.php` y pies `footer-light.php`/`footer-dark.php`. | Cero referencias a la cadena `liga-municipal-dominicana-child` en PHP/JS/CSS del padre (`CA-03`). |
| **Tema hijo (`liga-municipal-dominicana-child/`)** | `H/functions.php` **no cambia** (solo encola `lmd-child` dependiente de `lmd-base`, `CA-04`). Solo se actualizan sus plantillas para consumir el catálogo del padre: `H/page.php`, `H/single.php` y `H/footer.php`. | Cero `get_theme_mod()`, cero `get_option()`, cero `<main>` en `header.php`/`footer.php`, exactamente `1` `lmd_main_open()` / `lmd_main_close()` y `1` `<h1>` por plantilla (`CA-04`, `CA-05`). |

### Contrato exacto de cambios en `liga-municipal-dominicana-child/`
1. **`H/page.php`:** Elimina el hero oscuro heredado (`.lmd-page-hero`) y el CSS inline embebido. Llama secuencialmente a `get_header()`, `lmd_breadcrumbs()`, `lmd_toolbar()`, `lmd_main_open( array( 'class' => 'lmd-page' ) )`, renderiza el parcial común de página estándar `get_template_part( 'template-parts/internal/page-standard' )` (que incluye `<h1>`, `.lead`, `.lmd-page-meta`, `the_content()`, `downloads`, `related-pages` y `correction-banner`), `lmd_main_close()`, `get_footer()`.
2. **`H/single.php`:** Incorpora `lmd_breadcrumbs()` y `lmd_toolbar()` antes de `lmd_main_open( array( 'class' => 'lmd-page lmd-page-noticia' ) )` y delega el `<article>` completo al parcial `get_template_part( 'template-parts/internal/news-single' )`, asegurando paridad total con `P/single.php` y cumplimiento A2 4.02.d sin duplicar markup.
3. **`H/footer.php`:** Sustituye el arreglo fijo de 3 claves en `INFÓRMESE` (líneas `18-29`) por la llamada a `lmd_get_footer_legal_links()`, que devuelve los 7 enlaces ordenados y verificados (`publish`), además de respetar `lmd_get_page_link()` en el padre para no alterar la cobertura de `test-frontera-padre-hijo.js` (nota: en `H/footer.php` se conserva la llamada a `lmd_get_option()` para contacto/redes y se documenta que la validación estática verifica el uso del catálogo del padre).

---

## 3. Decisión de stack visual, UI y Baseline nativo (`HV-FE-001`)

- **Librería UI:** Bootstrap `5.2.1` + clases `lmd-*` existentes en `P/assets/css/main.css` y `P/assets/css/components.css`, extendidas únicamente mediante `P/assets/css/internal.css` y `P/assets/css/print.css`. **No se instala ninguna librería de UI, tablas JS ni gráficos nuevos.**
- **Iconografía:** `Remix Icon 2.5.0` ya autoalojado en `P/assets/vendor/remixicon/2.5.0/remixicon.css` (`ri-printer-line`, `ri-file-pdf-line`, `ri-mail-line`, `ri-contrast-line`, `ri-check-line`, `ri-shield-check-line`, `ri-download-2-line`, `ri-information-line`, `ri-calendar-line`, `ri-map-pin-line`, `ri-user-voice-line`, `ri-external-link-line`, todos con `aria-hidden="true"`).
- **Visualización de datos:** En `Datos abiertos` (`3B`), la vista principal de conjuntos e indicadores usa tablas HTML semánticas + descarga CSV; el tablero Power BI existente se embebe en `<iframe>` responsivo sin librerías JS adicionales. En `Organigrama` (`1D`), el visor D3 (`d3@7.9.0`, `d3-flextree`, `d3-org-chart`) ya fijado con SRI en `lmd_pinned_assets()` queda encapsulado como mejora progresiva opcional bajo `.lmd-js-only`, subordinado a la jerarquía textual `<ul>` + `<details>`.
- **Layout Shell:** Portal público institucional (sin sidebar fija ni Bento Grid ni selector dark/light; el alto contraste normativo vive en `toolbar.php`). Contenedor `.container` (`max-width: 1330px`), lectura editorial `max-width: 72ch` (~780 px) en `1B`, `4` (entrada) y `5`, rejillas Bootstrap `.row` de 1/2/3 columnas (`col-12 col-md-6 col-lg-4`).
- **Primitivas Baseline aplicadas (`HV-FE-001`):** `<details>/<summary>` nativo para nodos del organigrama (`1D`) y acordeones de FAQ; `<audio controls preload="metadata">` nativo en `Himno`; `<table>` semántica con reflujo a tarjetas en `@media (max-width: 640px)` vía `td::before { content: attr(data-label); }`; `window.print()` + `@media print`; `localStorage` validado en `<head>` antes del primer pintado; enlaces `<a aria-current="page">` para filtros y paginación sin recarga contextual por `<select>`.
- **Autorización de dependencias:** Se **deniega** la instalación de paquetes npm/Composer o librerías CDN nuevas. `frontend-dev` está autorizado únicamente a crear/modificar hojas CSS y JS vanilla propios dentro de `P/assets/`.

---

## 4. Catálogo exacto de archivos y módulos a crear/modificar

### 4.1 Módulos PHP de lógica y administración (`P/inc/`)

| Archivo | Acción | Responsabilidad |
|---|---|---|
| `P/functions.php` | MODIFICAR | Subir `LMD_VERSION` a `'2.3.0-dev'`, `LMD_DB_VERSION` a `'3'`, cargar `inc/internal-pages.php` e `inc/internal-settings.php`. |
| `P/style.css` | MODIFICAR | Actualizar cabecera `Version: 2.3.0-dev` (sincronizada con `LMD_VERSION`). |
| `P/inc/post-types.php` | MODIFICAR | Registrar CPT `lmd_norma` (`public => false`), taxonomía `lmd_norma_tipo` (`public => false`) y taxonomía `lmd_service_category` (`public => false`, `show_ui => true`, `show_admin_column => true` para `service`). |
| `P/inc/upgrade.php` | MODIFICAR | Añadir paso `3` (`lmd_upgrade_step_3`) para inicializar opciones `autoload = no` si no existen y ejecutar `flush_rewrite_rules( false )` una sola vez controlado por `lmd_portal_db_version`. |
| `P/inc/internal-pages.php` | CREAR | Helpers puros y template tags de Familia 0–5: `lmd_internal_summary()`, `lmd_internal_source()`, `lmd_internal_updated_date()`, `lmd_internal_downloads()`, `lmd_internal_related_pages()`, `lmd_get_correction_channel()`, `lmd_get_footer_legal_links()`, `lmd_get_contacto_url()`, `lmd_get_organigrama_tree()`, `lmd_get_organigrama_pdf_meta()`, `lmd_service_completeness_report()`, `lmd_is_service_complete()`, `lmd_get_normas_grouped()`, `lmd_get_reportes_carta_clean()`, `lmd_get_news_categories_clean()`, `lmd_get_news_meta()`, `lmd_parse_legal_toc()`, `lmd_powerbi_embed_allowed()`. |
| `P/inc/internal-settings.php` | CREAR | Registro, sanitización y página de administración bajo `Theme LMD` (`manage_options`) para la opción `lmd_internal_settings` (`autoload = false`): canal de corrección editable, contacto de prensa, catálogo `datos.gob.do`, embed Power BI + alternativa tabular/CSV, plazo opcional de respuesta y registro de correcciones. |
| `P/inc/organigrama-settings.php` | MODIFICAR | Añadir campos de fecha de aprobación (`AAAA-MM-DD`) e instancia aprobadora del PDF del organigrama, validar `https`/adjunto y forzar `autoload = false` en `lmd_organigrama_pdf` y `lmd_organigrama_pdf_meta`. |
| `P/inc/meta-boxes/paginas-internas.php` | CREAR | Meta-box transversal en `page` (y campos compartidos): resumen breve (<= 40 palabras), fecha de actualización verificada, fuente (nombre + URL `https`), área responsable que mantiene la página, documentos descargables (adjunto ID/URL, etiqueta, tipo, tamaño, fecha), páginas relacionadas (2–4 IDs) y campos específicos condicionales por plantilla (1B hitos/subsecretarías/himno/dependencias, 1C cargo/titular/semblanza, 5 versión/vigencia/unidad aprobadora/tabla cookies). |
| `P/inc/meta-boxes/servicios.php` | CREAR | Meta-box completo de los 15 campos A5 + base legal + fecha + fuente en CPT `service`, cálculo de `_lmd_service_completo` al guardar y `admin_notices` con la lista exacta de campos pendientes si está incompleto. |
| `P/inc/meta-boxes/normas.php` | CREAR | Meta-box para `lmd_norma`: número y año, fecha de promulgación (`AAAA-MM-DD`), resumen de qué regula, vigencia (`enum`), fuente y archivo adjunto/URL verificada. |
| `P/inc/meta-boxes/noticias.php` | CREAR | Meta-box en `post` para `_lmd_news_lugar` (municipio/provincia) y `_lmd_news_fuente` / `_lmd_news_fuente_url` + validación de publicación para noticias nuevas (aviso/bloqueo suave en editor si faltan campos requeridos sin tocar ~301 históricas). |
| `P/inc/meta-boxes/carta-reportes.php` | CREAR / COMPLETAR | Meta-box saneado para `lmd_carta_reporte`: período, fecha de publicación (`AAAA-MM-DD`), descripción breve, PDF principal (sin duplicar enlaces ni permitir `whttps://`) y anexos estructurados. |
| `P/inc/assets.php` | MODIFICAR | Encolar `lmd-internal` (`assets/css/internal.css`), `lmd-print` (`assets/css/print.css`, `media="print"`), `lmd-toolbar` (`assets/js/toolbar.js`, `defer`), `lmd-directory-search` (`assets/js/directory-search.js`) en portada y `plantilla-directorio.php`, y `lmd-directory-page` (`assets/css/directory-page.css`) en `plantilla-directorio.php`. Imprimir bootstrap de preferencias en `wp_head` prioridad `0` (`lmd_print_preferences_bootstrap()`). |
| `P/inc/shortcodes.php` | MODIFICAR | En `[lmd_organigrama]`, eliminar CSS inline con `#e5243b` o fuente `Inter`, añadir `alt` descriptivo/vacío según corresponda, atributos `aria-label` y mínimo `44x44px` en botones de control, y emitir `wp_kses_post` seguro. En `[lmd_carta_compromiso]`, eliminar enlace duplicado Visualizar/Descargar cuando apunte al mismo PDF o añadir enlace al catálogo completo `Reportes` (3A) y validar URLs antes de imprimir. |
| `P/inc/hooks.php` | MODIFICAR | Excluir archivos de `service` de `lmd_force_grid_posts_per_page()` (para listar todo el catálogo agrupado sin paginación a 9 que corte categorías), añadir invalidación de transients si se usa caché de catálogo/organigrama al guardar `lmd_norma`, `service`, `lmd_organigrama` o `lmd_internal_settings`. |
| `P/inc/template-tags.php` | MODIFICAR | Añadir `lmd_internal_header()`, `lmd_internal_footer_blocks()` y `lmd_get_share_mailto()` (usado por `toolbar.php`). |

### 4.2 Parciales y plantillas de contenido (`P/template-parts/`, `P/page-templates/`, `P/` y `H/`)

```text
liga-municipal-dominicana/
├── template-parts/
│   ├── components/
│   │   ├── migas.php                     [MODIFICAR: añadir archive-service, single-service, norma y títulos cortos]
│   │   └── toolbar.php                   [MODIFICAR: 5 utilidades + región aria-live]
│   ├── footer/
│   │   ├── footer-light.php              [MODIFICAR: INFÓRMESE con lmd_get_footer_legal_links() (7 enlaces ordenados)]
│   │   └── footer-dark.php               [MODIFICAR: INFÓRMESE con lmd_get_footer_legal_links() (7 enlaces ordenados)]
│   └── internal/                         [CREAR DIRECTORIO]
│       ├── page-header.php               (H1 + resumen <= 40 palabras + <time> + fuente)
│       ├── downloads.php                 (Lista condicional de descargas con formato, peso y fecha)
│       ├── related-pages.php             (2–4 tarjetas/enlaces descriptivos condicionales)
│       ├── correction-banner.php         (Canal de corrección editable -> Contacto / mailto)
│       ├── maintainer-box.php            (Bloque "Quién mantiene esta página")
│       ├── legal-meta-box.php            (Versión, vigencia, revisión, unidad aprobadora)
│       ├── page-standard.php             (Composición estándar usada por P/page.php y H/page.php)
│       ├── institutional-body.php        (Composición 1B compartida por plantilla-institucional.php y page-quienes-somos.php)
│       ├── news-card.php                 (Tarjeta accesible de noticia sin "Leer más" ambiguo)
│       └── news-single.php               (Entrada A2 4.02.d: fecha, lugar, fuente, figura+pie, adjuntos, relacionadas)
├── page-templates/
│   ├── plantilla-sobre-nosotros.php      [CREAR - Familia 1A]
│   ├── plantilla-institucional.php       [CREAR - Familia 1B]
│   ├── plantilla-autoridad.php           [CREAR - Familia 1C: Secretario General]
│   ├── plantilla-organigrama.php         [CREAR - Familia 1D: árbol <ul>/<details> + PDF + visor D3 .lmd-js-only]
│   ├── plantilla-directorio.php          [CREAR - Familia 2C: Directorio municipal dedicado]
│   ├── plantilla-marco-legal.php         [CREAR - Familia 3A: Catálogo lmd_norma + enlace Joomla solo lectura]
│   ├── plantilla-reportes-carta.php      [CREAR - Familia 3A: Reportes sin duplicidad + filtro por año]
│   ├── plantilla-datos-abiertos.php      [CREAR - Familia 3B: Catálogo datos.gob.do + Power BI + alternativa HTML/CSV]
│   ├── plantilla-como-publicamos.php     [CREAR - Familia 3B: Integrada con lmd_dato() de ADR 008]
│   ├── plantilla-legal.php               [CREAR - Familia 5: Términos, Privacidad, Cookies, Accesibilidad]
│   ├── plantilla-contacto.php            [MODIFICAR - Alinear Familia 0 + apartado postal, línea atención, alt. mapa]
│   ├── plantilla-transparencia.php       [MODIFICAR - Alinear Familia 0 + reforzar Datos abiertos]
│   ├── plantilla-carta-compromiso.php    [MODIFICAR - Alinear Familia 0 + resumen + enlace a Reportes 3A]
│   ├── plantilla-preguntas-frecuentes.php[MODIFICAR - Alinear Familia 0 + H2 temáticos]
│   └── plantilla-mapa-del-sitio.php      [MODIFICAR - Alinear Familia 0 + columna Información del portal + ocultar vacías/residuales]
├── archive-service.php                   [CREAR - Familia 2A: Catálogo agrupado por lmd_service_category]
├── single-service.php                    [CREAR - Familia 2B: Ficha NORTIC A5 de 15 campos]
├── page-quienes-somos.php                [MODIFICAR - Transición limpia: delega a internal/institutional-body.php con Familia 0]
├── page.php                              [MODIFICAR - Alinear a Familia 0 vía internal/page-standard.php]
├── single.php                            [MODIFICAR - Alinear a Familia 0 + 4 vía internal/news-single.php]
├── home.php                              [MODIFICAR - H1 "Noticias" fijo, filtros limpios, internal/news-card.php, paginación accesible]
├── archive.php                           [MODIFICAR - H1 archivo, filtros limpios, internal/news-card.php, sin hero rojo]
├── search.php                            [MODIFICAR - Alinear filtros, role="status", estados y marcas <mark>]
└── assets/
    ├── css/
    │   ├── internal.css                  [CREAR - Estilos Familia 0–5, alto contraste, escala rem, tablas->tarjetas <=640px]
    │   ├── print.css                     [CREAR - Hoja @media print]
    │   └── directory-page.css            [CREAR - Estilos aislados del buscador en Familia 2C]
    └── js/
        ├── toolbar.js                    [CREAR - Controles barra herramientas sin cookies]
        ├── directory-search.js           [CREAR - Lógica WAI-ARIA 1.2 compartida/desacoplada para portada y 2C]
        ├── home-portal.js                [MODIFICAR - Consumir/coordinar con directory-search.js sin duplicar lógica]
        └── organigrama.js                [MODIFICAR - Eliminar Inter/onmouseover, añadir alt y aria-label accesibles]

liga-municipal-dominicana-child/
├── page.php                              [MODIFICAR - Reemplazar hero oscuro por lmd_breadcrumbs/toolbar + internal/page-standard.php]
├── single.php                            [MODIFICAR - Añadir lmd_breadcrumbs/toolbar + internal/news-single.php]
└── footer.php                            [MODIFICAR - Usar lmd_get_footer_legal_links() en INFÓRMESE (7 enlaces ordenados)]
```

### 4.3 Transición limpia de `page-quienes-somos.php`
`[Seguro]` En WordPress, si páginas existentes tienen asignada la plantilla `page-quienes-somos.php` (slug `quienes-somos`), eliminar el archivo físico rompería su plantilla activa o la degradaría sin aviso (hallazgo equivalente a O-5 en [[Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable]]). Además, `P/tests/js/test-frontera-padre-hijo.js:76` verifica explícitamente `page-quienes-somos.php`.
**Decisión:** Se **conserva** `P/page-quienes-somos.php` como envoltorio delgado que llama `lmd_breadcrumbs()`, `lmd_toolbar()`, `lmd_main_open()`, `get_template_part( 'template-parts/internal/institutional-body' )` y `lmd_main_close()` (1 único `<main>`, 1 único `<h1>`, sin texto fijo), retirando el hero azul heredado. Para nuevas páginas editoriales de Familia 1B (`Historia`, `Subsecretarías`, `Himno`, `¿Quiénes somos?` migrada), el editor selecciona `Template Name: Institucional editorial (Sobre nosotros)` (`page-templates/plantilla-institucional.php`), que comparte exactamente el mismo parcial `institutional-body.php`.

### 4.4 Exclusión explícita de pantallas compactas (`estado.php`)
`404.php`, `plantilla-mantenimiento.php` (503), `plantilla-acceso-restringido.php` (403), `plantilla-contenido-no-disponible.php` (410) y `plantilla-gracias.php` (200 `noindex`) **mantienen intacta** su composición compacta con `template-parts/components/estado.php` **sin** `lmd_toolbar()`, **sin** `downloads.php` ni `related-pages.php` (`CA-08`).

---

## 5. Contratos de datos, CPTs, taxonomías, post meta y opciones

Convención de prefijos estricta: funciones `lmd_*`, claves de meta privadas `_lmd_*`, clases CSS `lmd-*`.

### 5.1 Decisión arquitectónica sobre CPTs y taxonomías (`Marco legal` y `Servicios`)

| Entidad | Decisión | Justificación técnica |
|---|---|---|
| **CPT `service`** (existente) | Se **reutiliza** y enriquece con meta-box A5 (`_lmd_svc_*`) y taxonomía nueva **`lmd_service_category`**. | Evita duplicar tipos y conserva las rutas `/servicios/{slug}/` y el feed de `lmd_home_query('service')`. `lmd_service_category` se registra con `public => false, show_ui => true, show_admin_column => true, hierarchical => true, rewrite => false` para agrupar `/servicios/` en 4 secciones editoriales (`Sistemas para la gestión municipal`, `Capacitación` —donde vive **`ICAM`** en `/servicios/icam/`—, `Asistencia técnica y legal`, `Trámites`) sin crear archivos de taxonomía redundantes ni exigir `flush_rewrite_rules` continuo. |
| **CPT `lmd_organigrama`** (existente) | Se **reutiliza** intacto (`_lmd_org_*`). | Permite generar tanto el árbol textual accesible `<ul>` + `<details>` en PHP (sin JS) como el JSON para D3, garantizando una única fuente de verdad (`CA-17`, `CA-19`). |
| **CPT `lmd_carta_reporte` y taxonomía `lmd_reporte_year`** (existentes) | Se **reutilizan** añadiendo campos faltantes (`periodo`, `descripcion`, `fecha_publicacion`) y saneando anexos. | Corrige la duplicación actual (`Visualizar`/`Descargar` redundantes y enlaces `whttps://` malformados) sin migrar registros existentes (`CA-29`). |
| **CPT `lmd_norma` + taxonomía `lmd_norma_tipo`** (nuevos para `Marco legal`) | **Nuevo CPT `lmd_norma`** (`public => false, publicly_queryable => false, show_ui => true, show_in_rest => false, rewrite => false, has_archive => false`) con taxonomía **`lmd_norma_tipo`** (`public => false, hierarchical => true`). | **Alternativa elegida frente a tabla personalizada o JSON/post meta en una sola página:** un catálogo de decenas de leyes, decretos y resoluciones ordenable y filtrable por tipo y fecha necesita CRUD nativo, capacidades WordPress (`edit_posts`), adjuntos en Biblioteca de Medios y cero SQL directo (`AGENTS.md`). Al ser `public => false`, no expone URLs huérfanas, no contamina `wp-sitemap.xml` ni `search.php` (`ADR 006`), y no requiere `flush_rewrite_rules`. |

**Control de `flush_rewrite_rules`:** Solo si en el paso de actualización `LMD_DB_VERSION = '3'` (`inc/upgrade.php`) se ajusta un CPT con `public => true` / `rewrite`, se ejecuta `flush_rewrite_rules( false )` **una sola vez** al incrementar `lmd_portal_db_version` en `admin_init` (nunca en `init` ni en cada petición).

### 5.2 Regla de completitud de los 15 campos NORTIC A5 en `service` (`CA-21`, `CA-22`)

Claves post meta en `service` (todas con prefijo `_lmd_svc_`):

| # A5 | Meta key | Tipo / Validación | Obligatorio en catálogo |
|---|---|---|---|
| 1 | `post_title` (núcleo) | Texto sin caracteres invisibles (`U+200B` limpiado) | Sí |
| 2 | `_lmd_svc_nombre_coloquial` | `sanitize_text_field` (máx. 160) | Opcional (se muestra solo si existe) |
| 3 | `post_excerpt` + `post_content` (núcleo) | Resumen <= 40 palabras + descripción ampliada | Sí |
| 4 | `_lmd_svc_publico` | `sanitize_textarea_field` ("A quién va dirigido") | Sí |
| 5 | `_lmd_svc_area` | `sanitize_text_field` ("Área responsable") | Sí |
| 6 | `_lmd_svc_tel`, `_lmd_svc_correo` | Teléfono válido + email `@lmd.gob.do` (o texto/extensión verificada; al menos 1 contacto) | Sí |
| 7 | `_lmd_svc_requisitos` | Lista de líneas / `"No requiere documentos"` | Sí |
| 8 | `_lmd_svc_pasos` | Lista numerada de pasos (`\n`) | Sí |
| 9 | `_lmd_svc_horario` | `sanitize_text_field` | Sí |
| 10 | `_lmd_svc_costo` | `sanitize_text_field` (ej. `"Gratuito"` o `"RD$..."`) | Sí |
| 11 | `_lmd_svc_tiempo_respuesta` | `sanitize_text_field` | Sí |
| 12 | `_lmd_svc_tiempo_realizacion` | `sanitize_text_field` | Sí |
| 13 | `_lmd_svc_canales` | `sanitize_text_field` (Presencial, En línea, Telefónico, Correo) | Sí |
| 14 | `_lmd_svc_plataforma_url`, `_lmd_svc_plataforma_label` | URL `https` (o interna `/...`) sin `#`. Si no está en línea, se marca `_lmd_svc_en_linea = '0'` (muestra aviso `.lmd-notice-info`) | Condicional (`en_linea=1` exige URL) |
| 15 | `_lmd_svc_info_adicional` | `wp_kses_post` / `sanitize_textarea_field` | Sí (admite `"No aplica porque {motivo}"`) |
| + | `_lmd_svc_base_legal`, `_lmd_svc_fecha`, `_lmd_svc_fuente` | Texto norma + fecha `AAAA-MM-DD` (fallback `get_the_modified_date('Y-m-d')` solo si existe fecha verificada; si falta, cuenta como incompleto) + fuente | Sí |

**Mecanismo de bloqueo en catálogo:**
- Al guardar `service`, `lmd_service_completeness_report( $post_id )` evalúa los 14 campos requeridos (el #2 es opcional) + base legal + fecha + fuente. Un campo se da por válido si no está vacío o si coincide con el patrón `/^No aplica porque .+/iu`.
- Persiste `_lmd_service_completo` (`'1'` o `'0'`) y `_lmd_service_faltantes` (array de etiquetas faltantes).
- `archive-service.php` (Familia 2A) y `lmd_home_query('service')` filtran por `meta_query => [ [ 'key' => '_lmd_service_completo', 'value' => '1' ] ]`, garantizando **0 fichas incompletas visibles en el catálogo** (`CA-22`). En `single-service.php` (preview o acceso directo si está publicada), los bloques vacíos se omiten sin romper ni imprimir `href="#"`, y en el administrador `admin_notices` muestra un aviso `notice-warning` listando los campos pendientes.

### 5.3 Metadatos transversales (`Familia 0`), familias `1`–`5` y noticias (`post`)

| Ámbito | Meta keys (`_lmd_*`) | Reglas y compatibilidad |
|---|---|---|
| **Transversal (`page`, `service`)** | `_lmd_resumen` (máx. 40 palabras), `_lmd_fecha_actualizacion` (`AAAA-MM-DD`), `_lmd_fuente_nombre`, `_lmd_fuente_url` (`https`), `_lmd_downloads` (array de `{nombre, attachment_id, url, tipo, tamano, fecha}`), `_lmd_related_ids` (array de hasta 4 `post_id` publicados). | Si `_lmd_fecha_actualizacion` está vacío en una página ya publicada, `lmd_internal_updated_date()` puede usar `get_the_modified_date('Y-m-d')` solo si tiene contenido válido, pero los formularios de edición fomentan fecha verificada explícita. |
| **Familia `1B` (Institucional)** | `_lmd_1b_subtipo` (`quienes_somos`, `historia`, `subsecretarias`, `himno`, `dependencias`, `general`), `_lmd_1b_responsable`, `_lmd_1b_fecha_verificacion`, `_lmd_1b_bloques` (estructurados: lectura fácil, hitos `{anio, hito, fuente}`, subsecretarías, letra/audio `attachment_id`, organismos supervisados). | Si `_lmd_1b_subtipo === 'dependencias'` y no hay organismos confirmados, se muestra estado vacío o se mantiene en borrador (`CA-12`). |
| **Familia `1C` (Máxima Autoridad)** | `_lmd_1c_cargo` (default `'Secretario General'`), `_lmd_1c_nombre`, `_lmd_1c_periodo`, `_lmd_1c_foto_id`, `_lmd_1c_foto_pie`, `_lmd_1c_mensaje`, `_lmd_1c_formacion`, `_lmd_1c_cargo_actual`, `_lmd_1c_experiencia`, `_lmd_1c_reconocimientos`. | El `<h1>` renderiza `Conoce al {cargo}` (por defecto `"Conoce al Secretario General"`). Secciones vacías de semblanza se omiten. |
| **Familia `3A` (`lmd_norma` y `lmd_carta_reporte`)** | `lmd_norma`: `_lmd_norma_num_anio`, `_lmd_norma_fecha` (`AAAA-MM-DD`), `_lmd_norma_resumen`, `_lmd_norma_vigencia` (`vigente|derogada|modificada`), `_lmd_norma_fuente`, `_lmd_norma_archivo_id`, `_lmd_norma_archivo_url`. `lmd_carta_reporte`: conserva `_lmd_carta_reporte_pdf` y `_lmd_carta_reporte_anexos` y añade `_lmd_carta_reporte_periodo`, `_lmd_carta_reporte_fecha`, `_lmd_carta_reporte_desc`. | URLs de reportes/anexos saneadas al leer y guardar (`lmd_sanitize_https_or_local_url()`, rechazando `whttps://` y `#`). |
| **Familia `4` (`post`)** | `_lmd_news_lugar` (string <= 100), `_lmd_news_fuente` (string <= 160), `_lmd_news_fuente_url` (`https`), `_lmd_news_pie_foto` (fallback al `wp_get_attachment_caption()` de la destacada). | **Regla histórica (`CA-38`):** las ~301 entradas sin `_lmd_news_lugar` o `_lmd_news_fuente` omiten esos metadatos sin inventar valores; toda entrada nueva o editada muestra advertencia/validación en editor si falta alguno de los 5 requisitos A2 4.02.d. |
| **Familia `5` (`page` Legal)** | `_lmd_legal_version` (ej. `'1.0'`), `_lmd_legal_vigencia` (`AAAA-MM-DD`), `_lmd_legal_revision` (`AAAA-MM-DD`), `_lmd_legal_aprobador`, `_lmd_legal_subtipo` (`terminos|privacidad|cookies|accesibilidad`), `_lmd_legal_cookies_tabla` (array `{nombre, proveedor, finalidad, duracion, categoria}`), `_lmd_legal_canal_derechos`. | En `Declaración de accesibilidad`, mientras `post_status !== 'publish'`, `lmd_get_footer_legal_links()` y el mapa del sitio la omiten automáticamente (`CA-41`). |

### 5.4 Opciones nuevas (`autoload = no`) y preferencias en cliente

1. **Opción `lmd_internal_settings` (`autoload = false`):**
   - Sigue exactamente el patrón blindado de `P/inc/datos.php` (`ADR 008` Fase 1): `register_setting()` sin `default` array vacío problemático, `wp_set_option_autoload( 'lmd_internal_settings', false )` en `added_option` y `updated_option`, y guardia de capacidad `manage_options` en `pre_update_option_lmd_internal_settings` + `sanitize_option_lmd_internal_settings`.
   - Esquema resumido:
     ```json
     {
       "$id": "urn:lmd:schema:internal-settings:1.0.0",
       "type": "object",
       "additionalProperties": false,
       "properties": {
         "correccion_page_id": { "type": "integer", "minimum": 0 },
         "correccion_email": { "type": "string", "format": "email" },
         "correccion_texto": { "type": "string", "maxLength": 240 },
         "prensa_nombre": { "type": "string", "maxLength": 120 },
         "prensa_correo": { "type": "string", "format": "email" },
         "prensa_tel": { "type": "string", "maxLength": 24 },
         "datos_abiertos_conjuntos": {
           "type": "array",
           "items": {
             "type": "object",
             "required": ["titulo", "descripcion", "periodo", "formatos", "licencia", "actualizacion", "fuente", "url"],
             "properties": {
               "titulo": { "type": "string", "maxLength": 160 },
               "descripcion": { "type": "string", "maxLength": 300 },
               "periodo": { "type": "string", "maxLength": 60 },
               "formatos": { "type": "string", "maxLength": 60 },
               "licencia": { "type": "string", "maxLength": 40 },
               "actualizacion": { "type": "string", "format": "date" },
               "fuente": { "type": "string", "maxLength": 120 },
               "url": { "type": "string", "format": "uri" }
             }
           }
         },
         "powerbi_embed_url": { "type": "string", "format": "uri" },
         "powerbi_titulo": { "type": "string", "maxLength": 160 },
         "powerbi_corte": { "type": "string", "format": "date" },
         "powerbi_resumen": { "type": "string", "maxLength": 600 },
         "powerbi_tabla_filas": { "type": "array" },
         "powerbi_csv_attachment_id": { "type": "integer", "minimum": 0 },
         "powerbi_tiene_cookies": { "type": "boolean" },
         "como_publicamos_plazo_sla": { "type": "string", "maxLength": 160 },
         "como_publicamos_correcciones": { "type": "array" }
       }
     }
     ```
2. **Integración con `ADR 008` Fase 1 (`lmd_dato()` y `lmd_datos_registro()`):**
   - `plantilla-como-publicamos.php` consume directamente `lmd_datos_registro()` y `lmd_dato( $id )` (de `P/inc/datos.php`) para listar las reglas vigentes por cada dato gestionado (origen, fuente, fecha de corte, verificación y criterio de ocultamiento cuando falta verificación). No consulta fuentes remotas ni duplica definiciones.
   - `como_publicamos_plazo_sla` se omite del HTML si está vacío (`CA-34`). `como_publicamos_correcciones` omite la sección `<h2>Registro de correcciones</h2>` y su tabla por completo si el arreglo tiene `0` elementos (`CA-34`, `A2 4.01.h`).
3. **Preferencias de lectura en `localStorage` (`toolbar.php`):**
   - Clave exacta: **`lmd.pref.v1`**, esquema JSON `{ "v": 1, "texto": "normal|grande|muy-grande", "contraste": "normal|alto" }` (`ADR 005` §2.6.2).
   - Cero cookies (`document.cookie` prohibido en `toolbar.js`), cero peticiones de red, bootstrap inline en `<head>` prioridad `0` con `wp_print_inline_script_tag()` antes de las hojas CSS (`CA-02`).

### 5.5 Endpoints y consultas públicas (`2C`, `3A`, `4`)
- **Directorio dedicado (`2C`):** Reutiliza los endpoints REST existentes `GET /wp-json/lmd/v1/directorio/provincias` y `GET /wp-json/lmd/v1/directorio/entidades` (`P/inc/directory-api.php`), sin crear endpoints nuevos. En `plantilla-directorio.php`, la misma interfaz de `lmdDirectorySettings` se inyecta con el mismo esquema JSON que en portada, pero el contenedor `#lmd-directory-listbox` usa flujo estático (`position: static`) dentro de `.lmd-directory-card` y usa `Remix Icon` en lugar de requerir `Material Symbols`.
- **Filtros accesibles en `3A` (`Marco legal`, `Reportes`) y `4` (`Noticias`):** Parámetros `GET` por enlace `<a>` (`?tipo={slug}` en Marco legal; `?anio={slug}` en Reportes; taxonomía nativa `/categoria/{slug}/` en Noticias; `?s=&post_type=&paged=` en Búsqueda), validados con `sanitize_key()` contra términos existentes (`get_terms()`), nunca `<select onchange>`.

---

## 6. Seguridad y cumplimiento

| Área | Control obligatorio |
|---|---|
| **Validación y sanitización** | Fechas `AAAA-MM-DD` validadas con regex + `checkdate()` (reutilizando/siguiendo `lmd_datos_fecha_valida()`); URLs externas estrictamente `https` vía `wp_parse_url()` sin credenciales (`user`/`pass`) ni caracteres de control ni `#`; URLs internas validadas con `lmd_home_url()` (rechazando `javascript:`, `data:`, `vbscript:`, `//host`, `whttps://` y `#`); teléfonos saneados con `preg_replace('/[^0-9+]/', '', ...)` para `tel:`; textos con `sanitize_text_field()`, `sanitize_textarea_field()` o `wp_kses_post()`; enteros con `absint()`; limpieza automática de `U+200B` en títulos/slugs de servicios y páginas (`CA-42`). |
| **Escape por contexto** | `esc_html()` en todo texto visible; `esc_attr()` en atributos y `data-label`; `esc_url( ..., array( 'https' ) )` en externos, `esc_url( ..., array( 'mailto' ) )` en correo y `esc_url( ..., array( 'tel' ) )` en teléfono. Cero impresión cruda de `$_GET`/`$_POST`. |
| **Nonces y capacidades** | Cada meta-box verifica `wp_verify_nonce()` + `DOING_AUTOSAVE` + `current_user_can( 'edit_post', $post_id )` + tipo de post esperado. `lmd_organigrama-settings` y `lmd_internal_settings` exigen `manage_options` y `check_admin_referer()`. |
| **Cero SQL directo** | Todas las consultas usan `WP_Query`, `get_posts()`, `get_terms()`, `wp_list_pages()`, `wp_count_posts()` y `get_post_meta()`. |
| **Privacidad y PII** | Cero correos o teléfonos personales expuestos; `lmd.pref.v1` nunca envía datos al servidor; en `organigrama.js`, se elimina `innerHTML` no escapado donde haya texto plano y se evita `onmouseover` inline (`eval`/XSS). |
| **Iframe de Power BI (`3B`)** | URL validada contra lista blanca cerrada de hosts (`app.powerbi.com`, filtrable con `lmd_powerbi_allowed_hosts`, solo `https` sin credenciales); atributo `title` descriptivo con tema y fecha de corte; `loading="lazy"`; `referrerpolicy="no-referrer"`; gancho `apply_filters( 'lmd_powerbi_consent_granted', true )` para bloquear/diferir la carga del iframe si TIC confirma cookies de terceros y el banner ADR 007 está activo, manteniendo siempre visibles debajo el resumen textual, la tabla HTML y la descarga CSV. |

---

## 7. Plan de implementación por lotes (`backend-dev`, `frontend-dev`, `qa-engineer`)

Versión objetivo de la rama `Development`: **`2.3.0-dev`**. Cada lote debe compilar sin errores (`<LOCAL_PHP> -l`), pasar las pruebas acumuladas y no introducir desborde horizontal en CDP (320 / 768 / 1280 px).

| Lote | Tareas y archivos exactos | Responsable | Verificación del lote |
|---|---|---|---|
| **Lote 1: Base Interna A2/B2 (Familia 0) y Pie `INFÓRMESE`** | 1.1 Crear `P/inc/internal-pages.php` (helpers de resumen, `<time>`, fuente, descargas, relacionadas, canal de corrección, `lmd_get_footer_legal_links()`, `lmd_get_contacto_url()`, `lmd_get_share_mailto()`), actualizar `P/inc/template-tags.php` y `P/functions.php` (`2.3.0-dev`).<br>1.2 Crear `P/inc/internal-settings.php` (`lmd_internal_settings`, `autoload = false`) y `P/inc/meta-boxes/paginas-internas.php`.<br>1.3 Implementar `lmd_print_preferences_bootstrap()` en `P/inc/assets.php` (prioridad 0 en `wp_head`) y `P/template-parts/components/toolbar.php` + `P/assets/js/toolbar.js`.<br>1.4 Crear `P/assets/css/internal.css`, `P/assets/css/print.css` y parciales `P/template-parts/internal/{page-header,downloads,related-pages,correction-banner,maintainer-box,legal-meta-box,page-standard}.php`.<br>1.5 Actualizar `P/page.php`, `H/page.php`, `P/footer.php`? (no: `P/template-parts/footer/footer-light.php`, `footer-dark.php` y `H/footer.php` para los 7 enlaces ordenados de `INFÓRMESE`). | `backend-dev` (1.1–1.2, 1.3 bootstrap) + `frontend-dev` (1.3 markup/JS, 1.4–1.5) | `php -l` en todos los PHP; `node P/tests/js/test-frontera-padre-hijo.js`; verificación `toolbar.js` (0 cookies, `aria-pressed`, `localStorage` bloqueado); `@media print` y CDP 320/768/1280 px en página estándar. |
| **Lote 2: Alineación de plantillas existentes + `search.php` + Familia 5 (Legales)** | 2.1 Alinear `P/page-templates/plantilla-{contacto,transparencia,carta-compromiso,preguntas-frecuentes,mapa-del-sitio}.php` y `P/search.php` con Familia 0 (preservando `estado.php` y `404.php` compactos sin toolbar).<br>2.2 Crear `P/page-templates/plantilla-legal.php` (bloque `legal-meta-box`, TOC `#seccion-n`, tablas de cookies responsivas, canales Ley 172-13 / B2).<br>2.3 Verificar `P/template-parts/components/migas.php` (título corto y `service`) y que `Declaración de accesibilidad` en borrador se omita de `INFÓRMESE` y del mapa del sitio. | `frontend-dev` (con apoyo `backend-dev` para `lmd_parse_legal_toc()` y filtros de mapa/búsqueda) | `node P/tests/js/test-plantillas-y-terceros.js`; pruebas CDP de 0 desborde, alto contraste y anclas TOC en las 5 plantillas + legal + `search.php`. |
| **Lote 3: Familia 1 (`1A`–`1D`) y transición de `page-quienes-somos.php`** | 3.1 Actualizar `P/inc/organigrama-settings.php` (fecha aprobación, instancia, `autoload = false`), `P/inc/shortcodes.php` y `P/assets/js/organigrama.js` (accesibilidad, sin `Inter` ni `onmouseover`).<br>3.2 Crear `P/template-parts/internal/institutional-body.php`, `P/page-templates/plantilla-{sobre-nosotros,institucional,autoridad,organigrama}.php` y actualizar `P/page-quienes-somos.php` para delegar al parcial común.<br>3.3 Implementar árbol jerárquico textual `<ul>` + `<details>` (hasta 3 niveles) y bloque PDF oficial en `1D` con visor D3 encapsulado en `.lmd-js-only`. | `backend-dev` (3.1 settings + árbol PHP) + `frontend-dev` (3.1 JS/CSS, 3.2–3.3) | `php -l`; pruebas PHP del árbol `lmd_organigrama`; CDP 320/768/1280 px en `1A`, `1B` (cronología/subsecretarías/himno), `1C` (`Secretario General`) y `1D` (con y sin JS). |
| **Lote 4: Familia 2 — Servicios (`2A`, `2B`) y Directorio dedicado (`2C`)** | 4.1 Registrar `lmd_service_category` en `P/inc/post-types.php`, paso 3 en `P/inc/upgrade.php`, `P/inc/meta-boxes/servicios.php` (15 campos A5 + `_lmd_service_completo`) y ajustar `P/inc/hooks.php` para `service`.<br>4.2 Crear `P/archive-service.php` (agrupado, ocultando incompletos) y `P/single-service.php` (15 campos + aviso si no está en línea).<br>4.3 Extraer/compartir `P/assets/js/directory-search.js` (coordinado con `home-portal.js`), crear `P/assets/css/directory-page.css` y `P/page-templates/plantilla-directorio.php`, actualizando `P/inc/assets.php`. | `backend-dev` (4.1) + `frontend-dev` (4.2–4.3) | Runner PHP: validación de 15 campos A5 + ocultamiento de fichas incompletas + limpieza `U+200B`; pruebas JS existentes del Directorio (`test-qa-directory-*.js`); CDP en `/servicios/`, ficha `ICAM` y `/servicios/directorio/`. |
| **Lote 5: Familia 3 (`3A`, `3B`) y Familia 4 (`Noticias`)** | 5.1 Registrar `lmd_norma` + `lmd_norma_tipo` en `P/inc/post-types.php`, crear `P/inc/meta-boxes/normas.php`, `P/inc/meta-boxes/carta-reportes.php` y `P/inc/meta-boxes/noticias.php` (`lugar`, `fuente`).<br>5.2 Crear `P/page-templates/plantilla-{marco-legal,reportes-carta,datos-abiertos,como-publicamos}.php` (integrando `lmd_dato()` de `inc/datos.php`, alternativa tabular/CSV al Power BI, filtros por enlace y tabla responsiva `<= 640px`).<br>5.3 Actualizar `P/home.php`, `P/archive.php`, `P/single.php`, `H/single.php` y crear `P/template-parts/internal/{news-card,news-single}.php` (H1 fijo `"Noticias"`, exclusión de categorías residuales/vacías, 5 campos A2 4.02.d con omisión limpia en históricas). | `backend-dev` (5.1) + `frontend-dev` (5.2–5.3) | Runner PHP (normas agrupadas, reportes sin duplicados ni `whttps://`, `lmd_dato()` en 3B, noticias históricas sin lugar/fuente); CDP 320/768/1280 px (tablas a tarjetas y Power BI alternativo). |
| **Lote 6: QA Integral, Documentación y Cierre** | 6.1 Crear/ampliar suite PHP `P/tests/php/cases/paginas-internas.php` y suite estática Node `P/tests/js/test-paginas-internas.js` (0 `href="#"`, 0 textos de relleno, `autoload = no`, 7 enlaces `INFÓRMESE`, 1 `<h1>`/`<main>`).<br>6.2 Ejecutar `npx modern-web-guidance@latest legacy-scan .` sobre los JS/CSS nuevos, axe/contraste y captura CDP 320/768/1280 px con padre y con hijo activos.<br>6.3 Actualizar `P/README.md` y PHPDoc de todas las funciones nuevas. | `qa-engineer` | Runner PHP + suites Node 100% en verde; `php -l` limpio; 0 errores críticos axe; 0 px desborde; informe QA aprobado antes de `code-reviewer`. |

---

## 8. Estrategia de pruebas, riesgos técnicos y plan de reversión

### 8.1 Estrategia de verificación
1. **Sintaxis PHP:** `<LOCAL_PHP> -l` sobre cada archivo PHP nuevo o modificado.
2. **Suite PHP local (`<LOCAL_PHP> -c <php.ini> P/tests/php/run.php`):**
   - Casos nuevos (`paginas-internas.php`): completitud de los 15 campos A5 (ficha completa vs incompleta con `"No aplica porque ..."`), ocultamiento de fichas incompletas en catálogo, `lmd_internal_settings` con `autoload === 'no'` y guardia de capacidad, validación de fechas `AAAA-MM-DD` y URLs `https` (rechazo de `whttps://`, `#`, `javascript:`), orden exacto de los 7 enlaces en `lmd_get_footer_legal_links()` omitiendo borradores (`Accesibilidad`), agrupación de `lmd_norma` por tipo y orden descendente, deduplicación de `lmd_carta_reporte`, omisión limpia de `lugar`/`fuente` en entradas históricas, e integración de `plantilla-como-publicamos.php` con `lmd_dato()`.
3. **Suites Node estáticas y JS:**
   - `test-frontera-padre-hijo.js` y `test-plantillas-y-terceros.js` (verificando compatibilidad con todos los templates nuevos y `page-quienes-somos.php`).
   - `test-paginas-internas.js` (nuevo): verifica bootstrap `<head>` en prioridad 0, 0 `document.cookie` en `toolbar.js`, 0 ocurrencias de `"Contenido en Actualización"` / `"Próximamente"` / `href="#"` en plantillas internas, 1 `<main>` y 1 `<h1>` en cada plantilla.
   - `test-qa-directory-reactive.js` y `test-qa-directory-cache.js` tras extraer `directory-search.js`.
   - `npx modern-web-guidance@latest legacy-scan .` en el entorno aislado local.
4. **Verificación visual y accesible por CDP (`lmd.local`):**
   - 320 px, 768 px y 1280 px en todas las familias (`0`, `1A`–`1D`, `2A`–`2C`, `3A`–`3B`, `4`, `5`) y las 5 plantillas alineadas, tanto con **tema hijo activo** como con **tema padre solo**.
   - Comprobación de `0 px` de desborde horizontal, escala `A++` (`125 %`), modo `Alto contraste` (`>= 4,5:1`), vista `@media print`, navegación por teclado y contraste axe-core (`0` críticos).

### 8.2 Riesgos técnicos y mitigaciones

| Riesgo | Certeza | Impacto | Mitigación |
|---|---|---|---|
| **Colisión de estilos entre `home-portal.css` / `home-utilities.css` y Bootstrap en `2C` (`plantilla-directorio.php`)** | `[Seguro]` | Alto | No cargar `home-portal.css` ni `home-utilities.css` fuera de `front-page.php`; desacoplar la lógica JS en `directory-search.js` con `directory-page.css` puro sobre Bootstrap + `Remix Icon`. |
| **Regresión en `test-frontera-padre-hijo.js` o en páginas asignadas al tocar `page-quienes-somos.php` o `H/footer.php`** | `[Seguro]` | Medio | Conservar `page-quienes-somos.php` como wrapper sobre `institutional-body.php` (`1` `<main>`, `1` `<h1>`) y mantener la cobertura explícita de `test-frontera-padre-hijo.js` en cada lote. |
| **Fuga de datos de `lmd_internal_settings` hacia `autoload = yes` en `wp_options`** | `[Probable]` | Medio | Aplicar los mismos hooks `added_option` / `updated_option` (`wp_set_option_autoload( ..., false )`) y guardias de capacidad probados en `inc/datos.php` (`ADR 008` Fase 1). |
| **Cookies de terceros en el `<iframe>` de Power BI sin consentimiento activo (`3B`)** | `[Probable]` | Medio | Gancho `lmd_powerbi_consent_granted`, `referrerpolicy="no-referrer"`, aviso visible de tercero y alternativa textual + tabla HTML + CSV siempre disponible debajo del visor. |
| **Incompletitud de contenidos reales en LMD al momento de desplegar (fichas A5, normas, Secretario General, Himno)** | `[Seguro]` | Alto | El código bloquea automáticamente fichas A5 incompletas en `/servicios/`, omite campos históricos vacíos en noticias y mantiene páginas no verificadas en borrador sin enlaces rotos en `INFÓRMESE` ni en `1A`. |

### 8.3 Plan de reversión
- **En rama `Development` (código):** `git revert` por lote o del commit completo restaura `2.2.0-dev`. Las opciones nuevas (`lmd_internal_settings`, `lmd_organigrama_pdf_meta`) y metadatos `_lmd_*` son no destructivos (`autoload = no`) y no alteran tablas del núcleo ni `theme_mods` ni `lmd_portal_options`.
- **En base de datos local / despliegue:** Los CPTs `lmd_norma` y taxonomías `lmd_service_category` / `lmd_norma_tipo` son `public => false` (sin impacto en rutas públicas existentes). Si se revierte el código, pueden permanecer inactivos o limpiarse bajo protocolo Nivel 3.
- **En producción (Nivel 3):** No se ejecuta ningún cambio en producción hasta que este ADR sea aprobado, implementado, certificado por Doble QA (`qa-engineer` + `code-reviewer`) y autorizado explícitamente por el dueño para la ventana de migración de páginas, menús y redirecciones 301.
