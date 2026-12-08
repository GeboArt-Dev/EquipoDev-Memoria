---
tags: [portal-institucional-lmd, fix]
fecha: 2026-12-08
rama: Development
version_tema: 2.3.0-dev
---

# Fix - Línea activa del menú, fecha en páginas y herramientas en botón flotante

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional|Portal Institucional]] · Cuenta: [[LMD]]

## Problemas reportados
1. **Línea activa del menú:** Acercar visualmente al texto la línea horizontal que indica el enlace o página activa en el menú principal.
2. **Fecha de actualización en páginas:** Omitir `"Última actualización"` en páginas (`post_type = page`), conservando la fecha de publicación en entradas (`post`), servicios (`service`) y `Fecha de vigencia` en documentos legales.
3. **Herramientas en botón flotante:** Agrupar las herramientas de página por tipo dentro de un botón flotante (FAB) con panel desplegable, sin mostrarse en la página de Inicio (`is_front_page()`).

## RCA
1. **Línea activa alejada del texto (`header.css:938-979` y `home-portal.css:2703-2735`):** Los enlaces de nivel 1 tenían `height: 100%` (`44 px`) con `border-bottom: 2px solid #bb001e` pegado al borde inferior de la barra, dejando ~`13 px` de separación respecto a la línea base del texto; además faltaba cubrir `.current-menu-ancestor`.
2. **Metadato de actualización en páginas (`template-parts/internal/page-meta.php:15-17`):** `page-meta.php` consultaba `lmd_internal_updated_date( $lmd_post_id )` sin discriminar `get_post_type( $lmd_post_id ) === 'page'`, imprimiendo `"Última actualización: ..."` en páginas estándar y plantillas de página.
3. **Barra de herramientas fija en flujo (`toolbar.php`, `toolbar.js`, `internal.css`):** La barra ocupaba una franja horizontal fija bajo las migas de pan en todas las páginas internas en lugar de un disparador flotante compacto con panel agrupado por tipo.

## Parche
- `liga-municipal-dominicana/assets/css/header.css` y `liga-municipal-dominicana/assets/css/home-portal.css`:
  - `position: relative !important; min-height: 44px !important; border-bottom: 0 !important;` en los enlaces de nivel 1 y dibujo de la línea activa vía `> a::after` (`bottom: 8px !important; height: 2px !important; background-color: #bb001e !important;`) cubriendo `.current-menu-item`, `.current-menu-ancestor`, `.current_page_item`, `.current_page_ancestor`, `.active`, `[aria-current="page"]` y portada (`body.home`/`body.front-page`), con `#ffba00` en `html[data-lmd-contrast="alto"]`.
- `liga-municipal-dominicana/template-parts/internal/page-meta.php`:
  - Omite `updated_date` y `lmd_internal_updated_date()` cuando `get_post_type( $lmd_post_id ) === 'page'`. Si tampoco existe `Fuente`, retorna sin imprimir `.lmd-page-meta` vacío. Mantiene intactos `post`, `service` y `legal-meta-box.php`.
- `liga-municipal-dominicana/template-parts/components/toolbar.php`, `assets/js/toolbar.js`, `assets/css/internal.css` y `assets/css/print.css`:
  - Conserva `if ( is_front_page() ) { return; }` (y `front-page.php`, `estado.php`, `404.php` no invocan `lmd_toolbar()`).
  - `.lmd-toolbar.lmd-toolbar-floating` fijado en `right: 20px; bottom: 20px; z-index: 950;`, FAB `#002d5d`/`#ffffff` (`>= 48×48 px`, etiqueta `"Herramientas"` visible en `>= 480 px` y compacto solo icono en `320 px`, indicador `.lmd-toolbar-fab-dot` cuando `texto !== 'normal' || contraste === 'alto'`).
  - Panel `#lmd-toolbar-panel` (`hidden` por defecto, `bottom: calc(100% + 12px); width: min(320px, calc(100vw - 24px)); max-height: calc(100vh - 104px); overflow-y: auto;`) con botón cerrar (`>= 44×44 px`) y 2 grupos: **"Compartir y exportar"** (`Imprimir`, `PDF`, `Correo`) y **"Lectura y accesibilidad"** (`Tamaño de texto` `A | A+ | A++` y `Contraste` `Alto contraste`).
  - `toolbar.js` gestiona toggle FAB, cierre con botón cerrar / `Escape` (devolviendo foco al FAB) / clic fuera, sincronía de `aria-pressed` y `localStorage['lmd.pref.v1']` (`0` cookies, `0` `innerHTML`). `print.css` añade `.lmd-toolbar-floating`, `.lmd-toolbar-fab` y `.lmd-toolbar-panel` a `display: none !important`.
- `liga-municipal-dominicana/README.md`: registrada la decisión de diseño en 2 oraciones.

## Regresión y validación automatizada
- `liga-municipal-dominicana/tests/js/test-paginas-internas.js`: actualizada sección 11 al botón flotante agrupado por tipo y añadida sección 13 (línea activa cercana al texto y omisión de `"Última actualización"` en `page`).
- `liga-municipal-dominicana/tests/php/cases/plantillas-catalogo.php` y `adr-009-paginas-internas.php`: añadida cobertura del FAB/grupos y de la omisión de `"Última actualización"` en `page` frente a `service` y `post`.
- `php -l` (4 archivos PHP tocados) y `node --check` (`toolbar.js`, `test-paginas-internas.js`): sin errores de sintaxis.
- **Suite PHP completa (`tests/php/run.php`):** `133 casos, 2628 aserciones, 0 fallos`.
- **7 suites Node (`7/7` en verde):**
  - `test-paginas-internas.js`: `260 OK, 0 FAIL`
  - `test-frontera-padre-hijo.js`: `92/92`
  - `test-aviso-provincias.js`: `9/9`
  - `test-plantillas-y-terceros.js`: `474/474`
  - `test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`)
  - `test-qa-directory-cache.js`: `27/27 PASS`
  - `test-qa-directory-reactive.js`: `23/23 PASS`

## Mediciones Chrome CDP (`http://lmd.local/`, `/quienes-somos/`, `/noticias/` y entrada individual)
Verificado de forma idéntica en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`), restaurando `stylesheet = liga-municipal-dominicana-child`:
- **Línea activa del menú (`1280 px`):** enlace `height = 44 px`, `border-bottom-width = 0px`, `::after` con `height = 2px`, `bottom = 8px`, `rgb(187, 0, 30)` en normal y `rgb(255, 186, 0)` en alto contraste en ambos temas.
- **Fecha de actualización:** `0` apariciones de `"Última actualización"` y `0` `.lmd-page-meta` vacíos en `/quienes-somos/` (`page`); fecha visible (`"16 de enero de 2026"`) en entrada individual (`post`) y `9` elementos `<time>` en `/noticias/`.
- **Inicio (`/`):** `.lmd-toolbar === null` (`0` FAB) y `0 px` desborde.
- **Botón flotante en `/quienes-somos/` y `/noticias/`:**
  - FAB `fixed` (`right: 20px; bottom: 20px; z-index: 950`), `163×48 px` (`>= 48×48 px`) en `1280/768 px` y `48×48 px` solo icono en `320 px`, `#002d5d`/`#ffffff`.
  - Panel abierto sobre el FAB (`panelRect.bottom <= fabRect.top`), 2 grupos (`["Compartir y exportar", "Lectura y accesibilidad"]`), `A++` + `Alto contraste` sincronizan `aria-pressed`, `data-lmd-has-prefs="true"`, `localStorage['lmd.pref.v1']` y `0` cookies.
  - `Escape` cierra el panel y devuelve el foco al FAB; clic fuera cierra el panel.
  - `0 px` desborde horizontal (`scrollWidth - clientWidth = 0`) en `1280`, `768` y `320 px` con panel abierto, `A++` y Alto contraste en ambos temas.


## Validación QA
- **Veredicto:** **APROBADO**
- **Sintaxis (`php -l` y `node --check`):** `0` errores en `template-parts/internal/page-meta.php`, `template-parts/components/toolbar.php`, `tests/php/cases/plantillas-catalogo.php`, `tests/php/cases/adr-009-paginas-internas.php` y `assets/js/toolbar.js`.
- **Suite PHP (`tests/php/run.php`):** `133 casos, 2628 aserciones, 0 fallos`.
- **Suites Node (`7/7` en verde):**
  - `test-frontera-padre-hijo.js`: `92/92`
  - `test-plantillas-y-terceros.js`: `474/474`
  - `test-paginas-internas.js`: `260 OK, 0 FAIL` (incluidas secciones 11 y 13)
  - `test-aviso-provincias.js`: `9/9`
  - `test-qa-directory-reactive.js`: `23/23 PASS`
  - `test-qa-directory-cache.js`: `27/27 PASS`
  - `test-directory-province-reset.js`: `6/6` escenarios PASS (`4 + 2`)
- **Mediciones independientes Chrome CDP (`http://lmd.local/`, `/quienes-somos/`, `/historia/`, `/carta-compromiso-al-ciudadano/`, `/noticias/` y entrada individual) en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`):**
  - **Línea activa del menú (`1280 px`):** enlace activo (`Inicio`, `Sobre Nosotros` `.current-menu-ancestor`, `Noticias` `.current-menu-item`) con `height = 44 px`, `border-bottom-width = 0px`, `::after` con `bottom: 8px`, `height: 2px`, `rgb(187, 0, 30)` (`#bb001e`) en modo normal y `rgb(255, 186, 0)` (`#ffba00`) en alto contraste; menú centrado (`gaps` simétricos `183.9px` / `198.2px` / `198.8px`), `8` ítems en una sola fila (centro vertical `158 px`) y bandeja vertical `.dropdown-menu` intacta (`position: absolute`, `top: 100%`, `min-width: 250px`) en ambos temas.
  - **Fecha de actualización:** `0` apariciones de `"Última actualización"` y `0` `.lmd-page-meta` vacíos en `/quienes-somos/`, `/historia/` y `/carta-compromiso-al-ciudadano/`; fecha de publicación `<time>` visible en `/noticias/` (`9/9`) y en entrada individual (`4/4`, `"16 de enero de 2026"`).
  - **Botón flotante (FAB) de herramientas:**
    - En `/`: `document.querySelector('.lmd-toolbar') === null` (`0` FAB), `0 px` desborde.
    - En `/quienes-somos/` y `/noticias/`: `.lmd-toolbar` `fixed` (`right: 20px`, `bottom: 20px`, `z-index: 950`), FAB `#002d5d`/`#ffffff` de `162.5×48 px` (`163×48 px`) en `1280 px`, `202×48 px` en `768 px` y compacto `48×48 px` solo icono en `320 px` (`.lmd-toolbar-fab-label` `1×1 px`).
    - Panel `#lmd-toolbar-panel` (`hidden` inicial, `panelRect.bottom = 820 <= fabRect.top = 832`, botón cerrar `44×44 px`) con los 2 grupos `"Compartir y exportar"` y `"Lectura y accesibilidad"`.
    - `A++` + `Alto contraste` sincronizan `aria-pressed="true"`, `data-lmd-has-prefs="true"`, `.lmd-toolbar-fab-dot` visible (`block`), `html[data-lmd-text-size="muy-grande"]`, `html[data-lmd-contrast="alto"]` y `localStorage['lmd.pref.v1'] = {"v":1,"texto":"muy-grande","contraste":"alto"}` con `0` cookies.
    - `Escape` cierra el panel y devuelve el foco al FAB (`document.activeElement === fab`); clic fuera cierra el panel.
    - `0 px` de desborde horizontal (`scrollWidth - clientWidth === 0`) en `1280`, `768` y `320 px` en `/quienes-somos/` y `/noticias/` con panel abierto, `A++` y Alto contraste en ambos temas.
- **Restauración:** confirmado `stylesheet = liga-municipal-dominicana-child` y `template = liga-municipal-dominicana`, sin cambios en código de producción ni commits/pushes.

## Revisión de código

- **Veredicto:** **APROBADO** (**LISTO PARA MERGE**)
- **Fecha:** 2026-12-08
- **Conteo por severidad:** Bloqueante: 0 | Alto: 0 | Medio: 0 | Bajo: 0
- **Seguridad OWASP / XSS y calidad JS/PHP:**
  - `assets/js/toolbar.js`: sin `innerHTML`, sin `document.cookie` ni peticiones de red; lectura y escritura en `localStorage['lmd.pref.v1']` encapsuladas en `try/catch` con validación estricta de esquema (`v === 1`, `VALID_SIZES`, `contraste === 'alto'`); manejo seguro de foco, cierre con `Escape` retornando el foco al botón FAB y cierre por clic exterior (`!toolbar.contains(event.target)`).
  - `template-parts/components/toolbar.php`: guarda `ABSPATH`, retorno temprano en `is_front_page()`, protocolo restringido con `esc_url( $lmd_mailto, array( 'mailto' ) )` tanto en el panel como en `<noscript>`, y escape contextual (`esc_attr_e`, `esc_html_e`).
  - `template-parts/internal/page-meta.php`: guarda `ABSPATH`, obtención tipada con `absint` y `(string) get_post_type( $lmd_post_id )`, omisión exclusiva de `"Última actualización:"` para `'page'` conservando `post`, `service` y `legal-meta-box.php`, retorno temprano si no hay fecha ni fuente, y escape contextual (`wp_kses`, `esc_url(..., array( 'http', 'https' ))`, `esc_html`, `rel="noopener noreferrer"`).
- **Accesibilidad WCAG 2.1 AA:**
  - Área táctil `>= 44 px` verificada en enlaces del menú principal (`header.css` y `home-portal.css`: `min-height: 44px; line-height: 44px;` con indicador activo en `::after`, `bottom: 8px; height: 2px; pointer-events: none`), FAB (`48x48 px`), botón cerrar (`44x44 px`) y controles del panel (`min-width: 44px; min-height: 44px`).
  - Semántica ARIA completa en `toolbar.php` y `toolbar.js`: `role="region"`, `aria-expanded`, `aria-controls="lmd-toolbar-panel"`, `aria-pressed` sincronizado, `role="group"` con `aria-labelledby`, región viva `role="status"` / `aria-live="polite"`, retorno de foco al FAB con `Escape` y botón cerrar, foco visible (`outline: 3px`) y modo alto contraste `#000000`/`#ffffff`/`#ffba00` en `header.css` e `internal.css`.
  - `@media print`: `assets/css/print.css` y `d-print-none` ocultan `.lmd-toolbar`, `.lmd-toolbar-floating`, `.lmd-toolbar-fab` y `.lmd-toolbar-panel`.
- **Contratos, frontera y limpieza:**
  - `ADR 001`: sin cambios en `liga-municipal-dominicana-child/` (`test-frontera-padre-hijo.js` 92/92 OK).
  - `HV-FE-001` y limpieza: cero librerías externas nuevas, cero `href="#"` en plantillas/parciales y `0` menciones a herramientas de IA en los archivos tocados y `README.md`.
- **Reproducibilidad verificada:**
  - `php -l` en los 4 archivos PHP modificados: 4/4 sin errores de sintaxis.
  - `node --check liga-municipal-dominicana/assets/js/toolbar.js`: OK.
  - 7/7 suites Node en verde (`test-directory-province-reset.js` 6/6, `test-qa-directory-cache.js` 27/27, `test-qa-directory-reactive.js` 23/23, `test-aviso-provincias.js` 9/9, `test-frontera-padre-hijo.js` 92/92, `test-paginas-internas.js` 260/260, `test-plantillas-y-terceros.js` 474/474).

## Registro de commit
- **Commit local:** `9883b8b` en rama `Development` (sin push; `.vscode/settings.json` excluido).

## Ajuste de seguimiento (FAB circular con símbolo universal de accesibilidad)
- **Solicitud del dueño:** Reemplazar el icono `ri-tools-line` y retirar el texto `"Herramientas"` del botón flotante, dejando únicamente un botón circular con el símbolo universal de accesibilidad.
- **Cambios aplicados:**
  - `liga-municipal-dominicana/template-parts/components/toolbar.php`: sustituido `ri-tools-line` y eliminada `<span class="lmd-toolbar-fab-label">` (tanto en el `<button>` principal como en `<noscript>`); insertado SVG inline simétrico del símbolo universal de accesibilidad (`viewBox="0 0 24 24"`, `width="26"`, `height="26"`, `fill="currentColor"`, `aria-hidden="true"`, `focusable="false"`), conservando `aria-label="Herramientas y accesibilidad de la página"`, `title`, `aria-expanded="false"`, `aria-controls="lmd-toolbar-panel"` y `.lmd-toolbar-fab-dot`.
  - `liga-municipal-dominicana/assets/css/internal.css`: `.lmd-toolbar-fab` fijado a círculo `52×52 px` (`min-width: 48px; min-height: 48px; padding: 0; border-radius: 50%;`) en todos los viewports, retiradas las reglas de `.lmd-toolbar-fab-label`, ajustado `.lmd-toolbar-fab-dot` a `top: 4px; right: 4px;` y preservado el anillo `:focus-visible` (`3px`) y alto contraste `#000000`/`#ffba00`.
  - `liga-municipal-dominicana/tests/js/test-paginas-internas.js` (sección 11), `liga-municipal-dominicana/tests/php/cases/plantillas-catalogo.php` y `liga-municipal-dominicana/README.md`: actualizados con las nuevas aserciones y documentación.
- **Validación ejecutada tras el ajuste:**
  - `php -l` (`toolbar.php`, `plantillas-catalogo.php`): `0` errores de sintaxis.
  - `node --check` (`toolbar.js`, `test-paginas-internas.js`): `0` errores.
  - **Suite PHP (`tests/php/run.php`):** `133 casos, 2634 aserciones, 0 fallos`.
  - **7 suites Node (`7/7` en verde):** `test-paginas-internas.js` `260 OK, 0 FAIL`; `test-frontera-padre-hijo.js` `92/92`; `test-aviso-provincias.js` `9/9`; `test-plantillas-y-terceros.js` `474/474`; `test-directory-province-reset.js` `6/6` escenarios; `test-qa-directory-cache.js` `27/27 PASS`; `test-qa-directory-reactive.js` `23/23 PASS`.
  - **Chrome CDP (`http://lmd.local/`, `/quienes-somos/`, `/noticias/` en tema hijo y tema padre, `1280 / 768 / 320 px`, normal, `A++`, Alto contraste; restaurado `stylesheet = liga-municipal-dominicana-child`):** `242/242` aserciones en verde; `0` FAB en `/`; en `/quienes-somos/` y `/noticias/`, `.lmd-toolbar-fab` mide `52×52 px` (`border-radius: 50%`), `textContent.trim() === ""`, `<svg aria-hidden="true">` `26×26 px` visible, `aria-label` y `title` presentes, punto `.lmd-toolbar-fab-dot` en `top: 4px; right: 4px;` (`#ffba00`/`#000000` en alto contraste), panel abre/cierra con clic/`Escape`/clic fuera, `0` cookies y `0 px` de desborde horizontal.


### Validación QA del ajuste (FAB circular)
- **Veredicto:** **APROBADO**
- **Sintaxis (`php -l` y `node --check`):** `0` errores en `template-parts/components/toolbar.php`, `tests/php/cases/plantillas-catalogo.php`, `assets/js/toolbar.js` y `tests/js/test-paginas-internas.js`.
- **Suite PHP (`tests/php/run.php`):** `133 casos, 2634 aserciones, 0 fallos`.
- **Suites Node (`7/7` en verde):**
  - `test-frontera-padre-hijo.js`: `92/92`
  - `test-plantillas-y-terceros.js`: `474/474`
  - `test-paginas-internas.js`: `260 OK, 0 FAIL`
  - `test-aviso-provincias.js`: `9/9`
  - `test-directory-province-reset.js`: `6/6` escenarios (`4 + 2` PASS)
  - `test-qa-directory-cache.js`: `27/27 PASS`
  - `test-qa-directory-reactive.js`: `23/23 PASS`
- **Validación independiente Chrome CDP (`http://lmd.local/`, `/quienes-somos/`, `/noticias/` en tema hijo y tema padre, `1280 / 768 / 320 px`, normal, `A++` + Alto contraste):** `366/366` aserciones en verde (`0` fallos):
  - En `/`: `document.querySelector('.lmd-toolbar') === null` (`0` FAB) y `0 px` de desborde horizontal en los 3 viewports y ambos temas.
  - En `/quienes-somos/` y `/noticias/`: `.lmd-toolbar` `fixed` (`right: 20px; bottom: 20px; z-index: 950;`), `.lmd-toolbar-fab` mide `52×52 px` con `border-radius: 50%`, `textContent.trim() === ""`, sin `.lmd-toolbar-fab-label` ni `.ri-tools-line`, `<svg aria-hidden="true">` visible (`26×26 px`) dentro del círculo y `aria-label` + `title` presentes.
  - Panel `#lmd-toolbar-panel` abre sobre el FAB con 2 grupos (`"Compartir y exportar"` y `"Lectura y accesibilidad"`); `A++` y `Alto contraste` sincronizan `aria-pressed="true"`, `is-active`, `data-lmd-has-prefs="true"`, `.lmd-toolbar-fab-dot` visible (`block`, `top: 4px`, `right: 4px`, `#ffba00`), `localStorage['lmd.pref.v1']`, `0` cookies y `0 px` de desborde horizontal.
  - `Escape` cierra el panel y devuelve el foco al FAB; clic fuera cierra el panel.
- **Restauración y limpieza:** confirmado `stylesheet = liga-municipal-dominicana-child` y `template = liga-municipal-dominicana`, BD intacta, sin modificaciones en código de producción, `.vscode/settings.json` ni operaciones de `git commit`/`push`.

### Revisión de código del ajuste (FAB circular)

- **Revisor**: `code-reviewer` (auditoría estricta de solo lectura)
- **Veredicto**: **APROBADO** (`LISTO PARA MERGE`) — `0` hallazgos bloqueantes, `0` mayores, `1` nota informativa de entorno PHP CLI (`mysqli` ausente sin `-c <php.ini>` para `tests/php/run.php`).
- **Archivos auditados**: `toolbar.php`, `internal.css`, `tests/js/test-paginas-internas.js`, `tests/php/cases/plantillas-catalogo.php` y `README.md` (excluyendo `.vscode/settings.json`).
- **Seguridad y accesibilidad**: SVG inline limpio (`viewBox="0 0 24 24"`, `aria-hidden="true"`, `focusable="false"`, sin scripts, eventos inline ni referencias externas), `aria-label` y `title` escapados con `esc_attr_e()`, `<noscript>` saneado con `esc_url(..., array( 'mailto' ))` y retorno anticipado en `is_front_page()`.
- **CSS y contratos**: `.lmd-toolbar-fab` circular `52×52 px` (`border-radius: 50%`), `.lmd-toolbar-fab-dot` en `top: 4px; right: 4px;` con `pointer-events: none`, foco `:focus-visible` (`#002d5d` / `#ffba00`), alto contraste `#000000`/`#ffba00` y retiro de reglas muertas (`.lmd-toolbar-fab-label`), respetando `ADR 001` (frontera padre/hijo), `HV-FE-001` (cero librerías nuevas) y cero menciones a IA.
- **Validación reproducida**: `php -l` limpio en `toolbar.php` y `plantillas-catalogo.php`; `7/7` suites Node en verde (`6` escenarios reset provincia, `27/27` cache, `23/23` reactivo, `9/9` aviso provincias, `92/92` frontera padre/hijo, `260/260` páginas internas, `474/474` plantillas y terceros).
