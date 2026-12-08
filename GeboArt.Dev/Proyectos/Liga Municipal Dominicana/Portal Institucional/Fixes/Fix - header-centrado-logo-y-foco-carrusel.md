---
tags: [portal-institucional-lmd, fix]
fecha: 2026-12-08
rama: Development
version_tema: 2.3.0-dev
---

# Fix - Centrado del menú, posición unificada del logotipo y foco del carrusel

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional|Portal Institucional]] · Cuenta: [[LMD]]

## Problemas reportados
1. **Menú principal:** Centrar horizontalmente el menú principal en escritorio (`>= 992 px`), tanto en portada como en páginas internas.
2. **Posición del logotipo:** Aumentar el margen respecto al borde y unificar la posición horizontal del logotipo en portada frente a las páginas internas (`/quienes-somos/`, `/noticias/`), manteniendo alineados los controles derechos.
3. **Centro de foco del slideshow de noticias:** Ajustar el encuadre de la imagen del carrusel en portada para mostrar la zona media-inferior (sujetos visibles) en lugar del exceso superior de techo/pared.

## RCA
1. **Menú sin centrar (`header.css:866,891` y `home-portal.css:2612,2643`):** `.main-menu-cont` forzaba `justify-content: flex-start !important` y `nav.main-menu` ocupaba `min-width: 100% !important`, dejando `ul.menu` alineado a la izquierda (`menuCenterX = 448.6px` frente a `containerCenterX = 632.5px` en `1280px`).
2. **Logotipo inconsistente (`header.css` / `home-utilities.css` / `main.css`):** `.main-menu .container` fijaba `max-width: 1280px; padding-inline: 1.5rem`, pero `.topbar .container` carecía de regla propia y heredaba `home-utilities.css` en portada (`max-width: 1280px` a `1280–1535px`, `1536px` a `>= 1536px`, `padding-left: 15px`) frente a `main.css` en internas (`max-width: 1330px`, `padding-left: 15px`), produciendo `logoLeft = 87.5px` en `/` vs `62.5px` en internas a `1440px` (`25px` de desfase; `199.5px` vs `302.5px` a `1920px`) y solo `15px` de margen en `1280px`.
3. **Foco del carrusel (`home-portal.css:3034-3038`, regla D-15):** `@media (min-width: 641px)` imponía `img.h-full { height: auto; }`, haciendo que la imagen (`2560×1707`) midiera `1265 × 843.48px` a `1280px` (`1425 × 950.17px` a `1440px`) dentro de una caja de `560px` (`overflow: hidden`). Al coincidir con su proporción natural, `object-fit: cover` y `object-position` (`50% 50%`) no surtían efecto y se recortaban los `283–390px` inferiores.

## Parche
- `liga-municipal-dominicana/assets/css/header.css` y `liga-municipal-dominicana/assets/css/home-portal.css`:
  - **Menú centrado en escritorio (`>= 992 px`):** Se añade `justify-content: center !important;` en `.main-menu-cont`, `nav.main-menu` y `ul.menu` dentro de `@media screen and (min-width: 992px)`, conservando `position: relative` en `li.menu-item-has-children`, la bandeja vertical desplegable (`.dropdown-menu`), `.lmd-submenu-derecha`, WCAG 1.4.13 (`:not(.lmd-submenu-oculto):hover` / `.lmd-submenu-oculto`) y el desplazamiento horizontal en móvil (`<= 991 px`).
  - **Unificación de `.topbar .container` (`>= 768 px`):** Se define `header.header-light .topbar .container { max-width: 1280px !important; margin-inline: auto !important; padding-inline: 1.5rem !important; }` en `@media screen and (min-width: 768px)`, igualando `.main-menu .container` sin alterar el relleno compacto (`15px`) en `<= 767 px` / `320 px`.
- `liga-municipal-dominicana/assets/css/home-portal.css`:
  - **Reemplazo autorizado de D-15 en carrusel:** En `.lmd-home-portal [data-lmd-home-slide] img.h-full` (base y `@media (min-width: 641px)`), se reemplaza `height: auto` por `width: 100%; height: 100% !important; object-fit: cover !important; object-position: center 68% !important;`, manteniendo intacto el gradiente de contraste del velo en `1280 / 768 / 320 px`.
- `liga-municipal-dominicana/README.md`: documentadas las decisiones de diseño en 2 oraciones bajo `header-centrado-logo-y-foco-carrusel`.

## Regresión y validación automatizada
- `liga-municipal-dominicana/tests/js/test-plantillas-y-terceros.js`: actualizada la aserción de la línea 123 (antes D-15) para exigir `height: 100% !important; object-fit: cover !important; object-position: center 65%-75% !important;` en `@media (min-width: 641px)`.
- `liga-municipal-dominicana/tests/js/test-paginas-internas.js` (sección 12): valida el centrado del menú en `>= 992 px`, la unificación de `.topbar .container` en `>= 768 px` (`1280px` + `1.5rem`) y el encuadre del carrusel en `home-portal.css`.
- **7 suites Node (`7/7` en verde):**
  - `test-paginas-internas.js`: `256 OK, 0 FAIL`
  - `test-frontera-padre-hijo.js`: `92/92`
  - `test-aviso-provincias.js`: `9/9`
  - `test-plantillas-y-terceros.js`: `474/474`
  - `test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`)
  - `test-qa-directory-cache.js`: `27/27 PASS`
  - `test-qa-directory-reactive.js`: `23/23 PASS`
- **Suite PHP completa (`tests/php/run.php`):** `132 casos, 2618 aserciones, 0 fallos`.

## Mediciones Chrome CDP (`http://lmd.local/`, `/quienes-somos/`, `/noticias/`)
Verificado de forma idéntica en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`), restaurando `stylesheet = liga-municipal-dominicana-child`:
- **Posición del logotipo (`logoLeft`, diff = `0 px` entre portada e internas):**
  - `1440 px`: `96.5 px` en `/`, `/quienes-somos/` y `/noticias/` (`|diff| = 0 <= 2`).
  - `1280 px`: `24 px` en `/`, `/quienes-somos/` y `/noticias/` (`|diff| = 0 <= 2`).
  - `768 px`: `24 px` en `/`, `/quienes-somos/` y `/noticias/` (`|diff| = 0 <= 2`).
  - `320 px`: `15 px` en `/`, `/quienes-somos/` y `/noticias/` (`|diff| = 0 <= 2`).
- **Centrado del menú (`|menuCenterX - containerCenterX|`):**
  - `1440 px`: `|712.5 - 712.5| = 0 px` en `/`, `/quienes-somos/` y `/noticias/`.
  - `1280 px` (normal, `A++`, Alto contraste): `|632.5 - 632.5| = 0 px` en `/`, `/quienes-somos/` y `/noticias/`.
  - Submenú en bandeja vertical (`1280 px`): clic abre (`aria-expanded="true"`, `display: flex`, `flexDirection: column`, `position: absolute`, `subTop = 179.5 >= parentBottom = 179.5`); `Escape` con puntero encima cierra (`aria-expanded="false"`, `lmd-submenu-oculto`, `display: none`).
- **Encuadre del carrusel y reflujo (`0 px` desborde en todas las vistas):**
  - `1440 px` / `1280 px`: `boxH = 560 px`, `imgH = 560 px`, `objectFit = "cover"`, `objectPosition = "50% 68%"`.
  - `768 px`: `boxH = 500 px`, `imgH = 500 px`, `objectFit = "cover"`, `objectPosition = "50% 68%"`.
  - `320 px`: `boxH = 380 px`, `imgH = 380 px`, `objectFit = "cover"`, `objectPosition = "50% 68%"`.
  - `scrollWidth === clientWidth` (`overflow = 0 px`) en `1440 / 1280 / 768 / 320 px`, modos `normal`, `A++` y `Alto contraste` en ambos temas.

## Validación QA
- **Veredicto:** **APROBADO** (validación independiente de QA Engineer, sin modificaciones al código de producción ni a `.vscode/settings.json`).
- **Suites automatizadas (ejecución independiente):**
  - **Suite PHP (`tests/php/run.php`):** `132 casos, 2618 aserciones, 0 fallos` (exit 0).
  - **7 suites Node (`7/7` en verde, exit 0):**
    - `liga-municipal-dominicana/tests/js/test-frontera-padre-hijo.js`: `92/92`
    - `liga-municipal-dominicana/tests/js/test-plantillas-y-terceros.js`: `474/474`
    - `liga-municipal-dominicana/tests/js/test-paginas-internas.js` (incluye sección 12): `256 OK, 0 FAIL`
    - `liga-municipal-dominicana/tests/test-qa-directory-reactive.js`: `23/23 PASS`
    - `liga-municipal-dominicana/tests/test-qa-directory-cache.js`: `27/27 PASS`
    - `liga-municipal-dominicana/tests/test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`)
    - `liga-municipal-dominicana/tests/js/test-aviso-provincias.js`: `9/9`
- **Mediciones independientes Chrome CDP (`http://lmd.local/`, `/quienes-somos/`, `/noticias/`):**
  - Ejecutadas en ambos temas (`liga-municipal-dominicana-child` y `liga-municipal-dominicana`):
  - **Paridad del logotipo y controles derechos:**
    - `1440 px`: `logo.left = 96.5 px` en `/`, `/quienes-somos/` y `/noticias/` (`|diff| = 0 px <= 2`); `.topbar-right` alineado a `1328.5 px` dentro de `.topbar .container` (`[72.5..1352.5]`, `24 px` de padding derecho) en ambos temas.
    - `1280 px`: `logo.left = 24 px` en `/`, `/quienes-somos/` y `/noticias/` (`|diff| = 0 px <= 2`); `.topbar-right` alineado a `1241 px` dentro de `.topbar .container` (`[0..1265]`) en ambos temas.
    - `768 px`: `logo.left = 24 px` (`|diff| = 0 px`), `.topbar-right` a `744 px` en `[0..768]`.
    - `320 px`: `logo.left = 15 px` (`|diff| = 0 px`), `.topbar-right` a `313.5 px` en `[0..320]`.
  - **Menú centrado en escritorio (`normal`, `A++`, `Alto contraste`):**
    - `1440 px`: `ul.menu centerX = 712.5 px` vs `containerCenterX = 712.5 px` (`|diff| = 0 px <= 4`) en `/`, `/quienes-somos/` y `/noticias/`, en los 3 modos y ambos temas.
    - `1280 px`: `ul.menu centerX = 632.5 px` vs `containerCenterX = 632.5 px` (`|diff| = 0 px <= 4`) en `/`, `/quienes-somos/` y `/noticias/`, en los 3 modos y ambos temas.
    - **Submenú vertical y WCAG 1.4.13 (`1440 px` y `1280 px`):** clic abre (`aria-expanded="true"`, `.lmd-submenu-abierto`, `display: flex`, `flex-direction: column`, `position: absolute`, `subTop = 179.5 >= parentBottom = 179.5`); `Escape` con el puntero encima descarta la bandeja (`aria-expanded="false"`, `.lmd-submenu-oculto`, `display: none`) en ambos temas.
  - **Carrusel de noticias en portada (`1440 / 1280 / 768 / 320 px`):**
    - `1440 px`: `imgH === boxH === 560 px`, `objectFit: "cover"`, `objectPosition: "50% 68%"`.
    - `1280 px`: `imgH === boxH === 560 px`, `objectFit: "cover"`, `objectPosition: "50% 68%"`.
    - `768 px`: `imgH === boxH === 500 px`, `objectFit: "cover"`, `objectPosition: "50% 68%"`.
    - `320 px`: `imgH === boxH === 380 px`, `objectFit: "cover"`, `objectPosition: "50% 68%"`.
    - Título (`rgb(255, 255, 255)`) y botón CTA (`rgb(255, 255, 255)` sobre `rgb(187, 0, 30)`) legibles sobre el velo `linear-gradient(to top, rgba(10, 37, 64, 0.95), ...)` en todas las resoluciones y ambos temas.
  - **Móvil `320 px` y tableta `768 px` (y escritorio `1280 / 1440 px`):**
    - `scrollWidth === clientWidth` (`overflow = 0 px`) en `/`, `/quienes-somos/` y `/noticias/`, en `normal`, `A++` (`data-lmd-text-size="muy-grande"`) y `Alto contraste` (`data-lmd-contrast="alto"`) en ambos temas.
    - Menú móvil intacto (`overflow-x: auto`, submenú desplegable `display: flex`, `position: static`, `aria-expanded="true"`, `0 px` desborde al abrir).
- **Restauración verificada:** `stylesheet = liga-municipal-dominicana-child`, `template = liga-municipal-dominicana` y repositorio sin cambios adicionales de QA.

## Revisión de código

- **Veredicto:** **APROBADO** (**LISTO PARA MERGE**)
- **Fecha:** 2026-12-08
- **Revisor:** `code-reviewer` (modo solo lectura; pre-flight sobre `Hipotesis-Validadas.md` [HV-FE-001], `ADR 001`, `ADR 003` y `ADR 005`)
- **Archivos auditados:** `liga-municipal-dominicana/assets/css/header.css`, `liga-municipal-dominicana/assets/css/home-portal.css`, `liga-municipal-dominicana/tests/js/test-plantillas-y-terceros.js` (línea 123), `liga-municipal-dominicana/tests/js/test-paginas-internas.js` (sección 12) y `liga-municipal-dominicana/README.md`.

### Detalle por severidad
- **Bloqueantes:** **0** (0 hallazgos bloqueantes detectados).
- **Importantes:** **0**.
- **Menores:** **0**.

### Verificación de ejes críticos
1. **Calidad CSS, especificidad y aislamiento (`header.css`, `home-portal.css`):** `@media screen and (min-width: 768px)` unifica `header.header-light .topbar .container` (`max-width: 1280px !important; margin-inline: auto !important; padding-inline: 1.5rem !important;`, especificidad `0,3,1`), ganando sobre `.container` de `home-utilities.css` `(0,1,0)` en portada e igualando `.main-menu .container` en internas sin afectar `<= 767 px` (`320 px`) ni `.topbar-right`. `@media screen and (min-width: 992px)` añade `justify-content: center !important;` en `.main-menu-cont`, `nav.main-menu` y `ul.menu` preservando `position: relative`, `overflow: visible`, bandeja vertical (`.dropdown-menu`), alto contraste (`header.css:1256-1308`), `A++`, flujo móvil `<= 991 px` y WCAG 1.4.13 (`header.css:1199-1202`). En `home-portal.css` (`:3004-3009`, `:3053-3061`), el reemplazo autorizado de D-15 aplica `width: 100%; height: 100% !important; object-fit: cover !important; object-position: center 68% !important;` sin romper `320 px` ni el velo de contraste.
2. **Seguridad OWASP, frontera padre-hijo (`ADR 001`) e higiene:** Cero librerías externas nuevas (`HV-FE-001`), cero cambios en `liga-municipal-dominicana-child/` (`ADR 001`), sin modificaciones a `.vscode/settings.json` ni operaciones Git de escritura, y **0** menciones a herramientas de IA en el diff y en `README.md`.
3. **Cobertura de regresión:** `test-plantillas-y-terceros.js:123` y `test-paginas-internas.js` (sección 12, `:341-368`) cubren centrado del menú `>= 992 px`, paridad `.topbar .container` `>= 768 px` y encuadre del carrusel.
4. **Reproducibilidad verificada en revisión (`7/7` suites Node en verde):**
   - `node liga-municipal-dominicana/tests/js/test-paginas-internas.js`: `256 OK, 0 FAIL`
   - `node liga-municipal-dominicana/tests/js/test-frontera-padre-hijo.js`: `92/92`
   - `node liga-municipal-dominicana/tests/js/test-aviso-provincias.js`: `9/9`
   - `node liga-municipal-dominicana/tests/js/test-plantillas-y-terceros.js`: `474/474`
   - `node liga-municipal-dominicana/tests/test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`)
   - `node liga-municipal-dominicana/tests/test-qa-directory-cache.js`: `27/27 PASS`
   - `node liga-municipal-dominicana/tests/test-qa-directory-reactive.js`: `23/23 PASS`

## Registro de commit
- **Commit local:** `9883b8b` en rama `Development` (sin push; `.vscode/settings.json` excluido).
