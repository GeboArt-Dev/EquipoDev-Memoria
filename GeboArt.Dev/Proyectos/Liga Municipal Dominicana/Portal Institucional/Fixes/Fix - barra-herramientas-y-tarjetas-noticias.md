---
tags: [portal-institucional-lmd, fix]
fecha: 2026-12-07
rama: Development
version_tema: 2.3.0-dev
---

# Fix - Barra de herramientas segmentada y espaciado compacto en tarjetas de noticias

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional|Portal Institucional]] · Cuenta: [[LMD]]

## Problemas reportados
1. **Grupo de herramientas (`toolbar.php`):** Los botones individuales quedaban muy separados por un hueco vacío central (`535 px` en `1280 px`), con bordes repetidos y aspecto disperso.
2. **Tarjetas de noticias (`section-news.php` y `news-card.php`):** En portada había exceso de espacio vertical entre la imagen y la fecha (`48 px`) y un hueco blanco de `108 px` entre el extracto y el botón `"Leer más"`.

## RCA
1. **Toolbar (`liga-municipal-dominicana/assets/css/internal.css:127-140` y `toolbar.php:23-60`):** `.lmd-toolbar-inner` aplicaba `justify-content: space-between` sobre dos `.lmd-toolbar-group` sueltos y cada `.lmd-toolbar-btn` llevaba borde individual `1px solid #64748b`, generando un abismo de `535 px` entre acciones y lectura en escritorio (`1280 px`).
2. **Tarjetas de noticias en portada (`liga-municipal-dominicana/template-parts/home/section-news.php:67,83,96`):** El cuerpo (`class="p-5"`) y el pie (`class="p-5 pt-0"`) colisionaban con `.p-5 { padding: 3rem !important; }` (`48 px`) de Bootstrap 5.2.1 (que prevalece sobre `home-utilities.css` sin `!important`), dejando `48 px` sobre la fecha y `48 px + 48 px + 12 px = 108 px` de vacío entre el extracto y `"Leer más"` junto con `flex-col justify-between`.
3. **Tarjetas de noticias en listado (`/noticias/`, `news-card.php:59,74,79`):** `p-3 p-md-4` aplicaba `24 px` de relleno y `.card-text` heredaba margen inferior y `pt-2` (`28 px` mínimos sobre el CTA).

## Parche
- `liga-municipal-dominicana/template-parts/components/toolbar.php` y `liga-municipal-dominicana/assets/css/internal.css`:
  - Banda sutil `#f8fafc` (`border-bottom: 1px solid #e2e8f0`, `padding: 0.5rem 0`), con clusters alineados a la derecha en escritorio (`.lmd-toolbar-clusters`) y flujo envolvente fluido en `<= 767 px` (`justify-content: flex-start`, ocultando `.lmd-toolbar-divider`).
  - **Cluster Acciones (`.lmd-toolbar-actions.lmd-toolbar-segmented`):** `Imprimir | PDF | Correo` en contenedor único (`border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; overflow: hidden`), divisores internos finos (`border-right: 1px solid #e2e8f0` solo en `print` y `pdf`), hover `#eef5ff` / `#002d5d` y foco `:focus-visible` interior (`outline: 3px solid #002d5d; outline-offset: -3px`).
  - **Cluster Lectura / Accesibilidad (`.lmd-toolbar-reading`):** etiqueta `Texto:` + bandeja unificada `.lmd-toolbar-tray` (`#eef2f6`, `padding: 3px`, `border-radius: 8px`, `border: 1px solid #cbd5e1`) para `[ A | A+ | A++ ]` donde `[aria-pressed="true"]` destaca en `#002d5d` con texto blanco y sombra sutil, más pastilla `Alto contraste` con `data-lmd-action="contrast"` y `data-lmd-contrast-toggle`.
  - Conservados `role="region"`, `aria-label`, `role="status"`, `.lmd-js-only`, `@media print`, objetivos táctiles `>= 44×44 px` y modo alto contraste (`#000000` / `#ffffff` / `#ffba00`).
- `liga-municipal-dominicana/template-parts/home/section-news.php` y `liga-municipal-dominicana/assets/css/home-portal.css`:
  - Sustituye `p-5`, `p-5 pt-0` y `justify-between` por `.lmd-news-home-card`, `.lmd-news-home-body` (`padding: 16px 18px 12px; gap: 8px`), `.lmd-news-home-footer` (`padding: 0 18px 16px; margin-top: auto`) y `.lmd-news-home-cta` (`min-height: 44px`), evitando colisión con Bootstrap sin modificar `home-utilities.css`.
- `liga-municipal-dominicana/template-parts/internal/news-card.php` y `liga-municipal-dominicana/assets/css/internal.css`:
  - Sustituye `p-3 p-md-4` / `mb-3 flex-grow-1` / `pt-2` por `.lmd-news-card-body` (`padding: 1rem 1.125rem; gap: 0.5rem`), `.lmd-news-card-meta`, `.lmd-news-card-title`, `.lmd-news-card-excerpt` (`margin: 0`) y `.lmd-news-card-actions` (`padding-top: 0.25rem`).
- `liga-municipal-dominicana/README.md`: documentadas las decisiones de diseño en 2 oraciones bajo `barra-herramientas-y-tarjetas-noticias`.

## Regresión y validación automatizada
- `liga-municipal-dominicana/tests/js/test-paginas-internas.js` (sección 11): valida clusters segmentados cohesivos, ausencia de `justify-content: space-between` / recorte de foco, clases semánticas de tarjetas de portada sin `.p-5` y densidad compacta de `news-card.php`.
- `php -l` sobre `toolbar.php`, `section-news.php` y `news-card.php`: `3/3` sin errores de sintaxis.
- `tests/php/run.php`: `132 casos, 2618 aserciones, 0 fallos`.
- **7 suites Node:**
  - `test-paginas-internas.js`: `253 OK, 0 FAIL`
  - `test-frontera-padre-hijo.js`: `92/92`
  - `test-aviso-provincias.js`: `9/9`
  - `test-plantillas-y-terceros.js`: `474/474`
  - `test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`)
  - `test-qa-directory-cache.js`: `27/27` PASS
  - `test-qa-directory-reactive.js`: `23/23` PASS

## Mediciones Chrome CDP (`http://lmd.local/`, `/quienes-somos/` y `/noticias/`)
Verificado de forma idéntica en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`), restaurando `stylesheet = liga-municipal-dominicana-child` (`template = liga-municipal-dominicana`):
- **Portada `/` (`1280 px`, `768 px`, `320 px`, 4 tarjetas):**
  - `paddingTop` cuerpo: `48 px` -> `16 px` (`img.bottom -> fecha.top`: `48 px` -> **`16 px`**).
  - `extracto.bottom -> boton.top`: `108 px` -> **`12 px`** (`-89 %`).
  - Altura tarjeta: `569 px` -> **`421 px`** (`ctaH: 44 px`, `0 px` desborde horizontal).
- **Barra de herramientas `/quienes-somos/` (`1280 px`, `768 px`, `320 px`, `A++` y Alto contraste):**
  - Separación entre cluster Acciones y Lectura en `1280 px` / `768 px`: `535 px` -> **`25 px`** (`dividerDisplay: "block"`).
  - En `320 px` fluye en 2 líneas sin divisor huérfano (`dividerDisplay: "none"`).
  - Botones `>= 44×44 px` (`minBtnW: 44`, `minBtnH: 44`), `0` solapamientos, `aria-pressed` sincronizado y `0 px` desborde en normal y `A++` + Alto contraste (`#000000` / `#ffba00`).
- **Listado `/noticias/` (`1280 px`, `768 px`, `320 px`):**
  - `paddingTop` cuerpo: `24 px` -> `16 px` (`img.bottom -> fecha.top`: `24 px` -> **`16 px`**), `excerptMarginBottom: 0px`, `excerptToCta` base `28 px` -> **`16 px`** (`44/68 px` en tarjetas más cortas de fila por alineación `mt-auto`), `0 px` desborde horizontal.


## Validación QA
- **Veredicto:** **APROBADO**
- **Lint PHP y suites automatizadas (ejecución independiente QA):**
  - `php -l` sobre `template-parts/components/toolbar.php`, `template-parts/home/section-news.php` y `template-parts/internal/news-card.php`: `3/3` sin errores de sintaxis.
  - `liga-municipal-dominicana/tests/php/run.php`: `132 casos, 2618 aserciones, 0 fallos`.
  - **7 suites Node:**
    - `test-frontera-padre-hijo.js`: `92/92`
    - `test-plantillas-y-terceros.js`: `474/474`
    - `test-paginas-internas.js` (incluye sección 11): `253 OK, 0 FAIL` (`9/9` comprobaciones)
    - `test-qa-directory-reactive.js`: `23/23 PASS`
    - `test-qa-directory-cache.js`: `27/27 PASS`
    - `test-directory-province-reset.js`: `6` escenarios PASS (`4` base + escenario 5 + escenario 6)
    - `test-aviso-provincias.js`: `9/9`
- **Verificación Chrome CDP (`http://lmd.local/`, `/quienes-somos/`, `/noticias/`) en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`):**
  - Resultados idénticos en ambos temas:
  - **Portada `/` (`1280 / 768 / 320 px`, normal y `A++` + Alto contraste):** 4 tarjetas `.lmd-news-home-card` con `bodyPaddingTop: 16 px`, `img.bottom -> fecha.top: 16 px`, `extracto.bottom -> boton.top: 12 px`, `cardH: 421 px`, botón `"Leer más"` `44 px` (`>= 44 px`), `0 px` desborde horizontal (`scrollWidth === clientWidth`) y contraste legible en ambos modos (`headerBg: rgb(0, 0, 0)` bajo `data-lmd-contrast="alto"`).
  - **Toolbar `/quienes-somos/` (`1280 / 768 / 320 px`, normal, `A+`, `A++` y Alto contraste):** clusters `.lmd-toolbar-actions` y `.lmd-toolbar-reading` en misma fila con separación de `25 px` y `.lmd-toolbar-divider` visible (`block`) en `1280 px` y `768 px`; flujo multilínea sin divisor (`none`) en `320 px`; `7` botones con `minBtnW: 44 px`, `minBtnH: 44 px`, `0` solapamientos; clics en `A+` / `A++` / `Alto contraste` actualizan `aria-pressed`, `data-lmd-text-size` (`rootFontSize: 20px` en `A++`), `data-lmd-contrast="alto"`, `localStorage['lmd.pref.v1']`, paleta alto contraste (`#000000` / `#ffba00`), `0` cookies (`document.cookie === ""` y `Network.getCookies: 0`) y `0 px` desborde horizontal en `320 / 768 / 1280 px`.
  - **Listado `/noticias/` (`1280 / 768 / 320 px`):** `9` tarjetas con `bodyPaddingTop: 16 px`, `imgToMeta: 16 px`, `excerptMarginBottom: 0 px`, `excerptToCta: 16 px` base (`42–94 px` en tarjetas más cortas por alineación `mt-auto`), botón `45 px` (`66 px` en `320 px`), grilla `3 / 2 / 1` columnas intacta y `0 px` desborde horizontal.
- **Restauración y limpieza:** Confirmado `stylesheet = liga-municipal-dominicana-child`, `template = liga-municipal-dominicana` y BD intacta (`237` entradas y `25` páginas publicadas); cero modificaciones en código de producción ni `.vscode/settings.json`.
## Revisión de código

- **Veredicto:** **APROBADO** (**LISTO PARA MERGE**)
- **Fecha:** 2026-12-08
- **Revisor:** `code-reviewer` (modo solo lectura sobre el repositorio; pre-flight sobre `Hipotesis-Validadas.md` [HV-FE-001] y `ADR 001` / `ADR 009`)
- **Archivos auditados:** `liga-municipal-dominicana/template-parts/components/toolbar.php`, `liga-municipal-dominicana/assets/css/internal.css`, `liga-municipal-dominicana/template-parts/home/section-news.php`, `liga-municipal-dominicana/assets/css/home-portal.css`, `liga-municipal-dominicana/template-parts/internal/news-card.php`, `liga-municipal-dominicana/tests/js/test-paginas-internas.js` (sección 11) y `liga-municipal-dominicana/README.md`.

### Detalle por severidad
- **Bloqueantes:** **0** (0 hallazgos bloqueantes detectados).
- **Importantes:** **0**.
- **Menores:** **0**.

### Verificación de ejes críticos
1. **Seguridad OWASP y escape por contexto:** `toolbar.php` aplica `esc_attr_e` en todos los `aria-label`, `esc_html_e` en etiquetas visibles y `esc_url( $lmd_mailto, array( 'mailto' ) )`; `section-news.php` y `news-card.php` escapan enlaces con `esc_url` y salidas de texto/atributos con `esc_html` / `esc_html_e` / `esc_attr` (y `lmd_time()` documentado en `ADR 001`). Cero `href="#"` y cero cookies en `toolbar.php` (persistencia exclusiva en `localStorage['lmd.pref.v1']` vía `toolbar.js`).
2. **Accesibilidad WCAG 2.1 AA, dependencias y frontera padre/hijo (`ADR 001`):** `toolbar.php` conserva `role="region"`, `role="group"`, `aria-label`, `aria-pressed` y región viva `role="status" aria-live="polite"`. En `internal.css`, `.lmd-toolbar-btn` garantiza objetivos `>= 44×44 px`, foco `:focus-visible` de `3 px` (interior `outline-offset: -3px` en `.lmd-toolbar-seg-btn` para no recortarse en `overflow: hidden`) y paleta de alto contraste `#000000` / `#ffffff` / `#ffba00`. En `section-news.php` y `news-card.php`, los CTA alcanzan `>= 44 px` con texto complementario para lectores de pantalla. Sin librerías externas nuevas (cumple `HV-FE-001`) y sin sobrescrituras en `liga-municipal-dominicana-child/`.
3. **Calidad y aislamiento CSS (`internal.css`, `home-portal.css`):** En `internal.css` (cargado solo cuando `! is_front_page()`), las reglas nuevas usan clases semánticas `.lmd-toolbar-*` y `.lmd-news-card*` sin alterar selectores genéricos ni `estado.php`. En `home-portal.css` (cargado solo en portada), `.lmd-home-portal .lmd-news-home-*` mantiene especificidad limpia `(0,2,0)` que prevalece sobre `home-utilities.css` `(0,1,0)` sin afectar otras secciones ni requerir cambios en `home-utilities.css`.
4. **Cobertura de regresión e higiene (`tests/js/test-paginas-internas.js`, `README.md`):** Sección 11 cubre clusters segmentados de `toolbar.php`/`internal.css`, ausencia de `.p-5`/`.p-md-4` y densidad compacta en portada y archivo. `0` menciones a herramientas de IA en los 7 archivos auditados y en `README.md`.
5. **Reproducibilidad verificada en revisión:**
   - `php -l` (`toolbar.php`, `section-news.php`, `news-card.php`): `3/3` sin errores de sintaxis.
   - `node liga-municipal-dominicana/tests/js/test-paginas-internas.js`: `253 OK, 0 FAIL`.
   - `node liga-municipal-dominicana/tests/js/test-frontera-padre-hijo.js`: `92/92`.
   - `node liga-municipal-dominicana/tests/js/test-aviso-provincias.js`: `9/9`.
   - `node liga-municipal-dominicana/tests/js/test-plantillas-y-terceros.js`: `474/474`.
   - `node liga-municipal-dominicana/tests/test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`).
   - `node liga-municipal-dominicana/tests/test-qa-directory-cache.js`: `27/27` PASS.
   - `node liga-municipal-dominicana/tests/test-qa-directory-reactive.js`: `23/23` PASS.