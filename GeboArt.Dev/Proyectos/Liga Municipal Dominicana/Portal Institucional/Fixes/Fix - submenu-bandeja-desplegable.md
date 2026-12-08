---
tags: [portal-institucional-lmd, fix]
fecha: 2026-12-07
rama: Development
version_tema: 2.3.0-dev
---

# Fix - Submenú desplegable como bandeja vertical

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional|Portal Institucional]] · Cuenta: [[LMD]]

## Bug
En escritorio, al abrir el submenú del menú principal (`Sobre Nosotros`), los enlaces hijos se desplegaban en una franja horizontal superpuesta encima de la propia barra de navegación principal.

## RCA
1. `liga-municipal-dominicana/assets/css/header.css:922-954` y `home-portal.css:2629-2658` usaban selectores descendientes (`.menu li`, `.menu a`) con `!important`, forzando los `<li>` y `<a>` dentro de `.dropdown-menu` a `display: inline-flex; height: 100%; white-space: nowrap` (fila horizontal).
2. `header.css:1047-1048` solo aplicaba `display: block` al `.dropdown-menu` sin `top: 100%` ni `flex-direction: column`, por lo que `align-items: center` del `<li>` padre (`height: 43px`) centraba verticalmente la lista absoluta en `top: -1.5px` sobre la barra.
3. `header.css:866-867` y `home-portal.css:2578-2579` fijaban `overflow-x: auto !important; overflow-y: hidden !important;` en `.main-menu-cont` (con `max-height: 44px` en `.main-menu`), recortando cualquier bandeja debajo de la barra.
4. `header.css:494-499` activaba `:hover` desde `768px` con `margin-top: 15px` y `layout.css:330` anulaba el `padding` de `.dropdown-menu`.

## Parche
- `liga-municipal-dominicana/assets/css/header.css`:
  - Restringe estilos de fila horizontal a hijos directos (`ul.menu > li`, `.menu > li > a`), eleva `.main-menu` a `z-index: 60 !important` y mueve el hover de escritorio a `@media screen and (min-width: 992px)`.
  - En escritorio (`>= 992px`), libera `overflow: visible !important` en `.main-menu-cont` y estiliza `.main-menu .dropdown-menu` como bandeja vertical (`position: absolute`, `top: 100%`, `left: 0`, `flex-direction: column`, `z-index: 1000`, fondo `#ffffff`, borde `1px solid #e2e8f0`, acento superior `3px solid #002d5d`, radio `0 0 10px 10px`, sombra `0 10px 25px rgba(0, 45, 93, 0.14)`, `min-width: 250px`, `max-width: min(320px, calc(100vw - 24px))`), con ajuste derecho (`.lmd-submenu-derecha` / `:last-child`).
  - Enlaces internos: `display: flex`, `width: 100%`, `min-height: 44px`, `height: auto`, `white-space: normal`, contraste `#002d5d` sobre `#ffffff`, hover/activo `#eef5ff` (`#bb001e` activo) y `:focus-visible` (`3px solid #002d5d`).
  - Alto contraste (`html[data-lmd-contrast="alto"]`): bandeja `#000000`, texto `#ffffff`, acento/hover/activo/foco `#ffba00` (texto `#000000` sobre `#ffba00`).
  - Móvil (`<= 991px` / `320px`–`768px`): libera `height: auto; max-height: none; overflow-y: visible` en barra y contenedor y conserva el submenú en flujo (`position: static; width: 100%; flex-direction: column`) sin desborde.
- `liga-municipal-dominicana/assets/css/home-portal.css`: replica el alcance directo (`> li`, `> li > a`), `z-index: 60`, `overflow: visible` en `>= 992px` y expansión vertical en `<= 991px` para no pisar `header.css` en portada.
- `liga-municipal-dominicana/assets/js/nav-submenus.js`: añade `alignSubmenu()` (clase `lmd-submenu-derecha` si el submenú excede `window.innerWidth - 12` en `>= 992px`) preservando `Enter`, `Espacio`, `Escape`, `Tab`, `aria-expanded` y `lmd-submenu-oculto`.

## Test de regresión y validación
- `liga-municipal-dominicana/tests/js/test-paginas-internas.js` (sección 10): valida selectores directos, `overflow-y: visible`, bandeja vertical `top: 100%` / `flex-direction: column`, ajuste derecho, enlaces `>= 44px` con `white-space: normal`, alto contraste y flujo móvil `<= 991px`.
- `node --check liga-municipal-dominicana/assets/js/nav-submenus.js`: OK.
- 7 suites Node en verde:
  - `test-paginas-internas.js`: 248 OK, 0 FAIL
  - `test-frontera-padre-hijo.js`: 92/92
  - `test-aviso-provincias.js`: 9/9
  - `test-plantillas-y-terceros.js`: 474/474
  - `test-directory-province-reset.js`: 6 escenarios PASS (4 + 2)
  - `test-qa-directory-cache.js`: 27/27
  - `test-qa-directory-reactive.js`: 23/23
- Suite PHP completa (`tests/php/run.php`): 132 casos, 2618 aserciones, 0 fallos.
- Verificación Chrome CDP (`http://lmd.local/` portada y `/quienes-somos/` interna) en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`, restaurando `stylesheet = liga-municipal-dominicana-child`):
  - `1280px` normal: `submenu.top = 179.5 >= parent.bottom = 179.5`, `position: absolute`, `flexDirection: column`, 6 ítems apilados verticalmente sin solapamiento con los 7 ítems hermanos, `min-height >= 44px`, `scrollWidth = 1265 === clientWidth = 1265`.
  - `1280px` `A++` (125 %): sin recortes ni solapamiento (`303.1px` ancho y `48.6px` alto por ítem en interna), `scrollWidth === clientWidth`.
  - `1280px` Alto contraste: fondo `rgb(0, 0, 0)`, acento `rgb(255, 186, 0)`, texto `rgb(255, 255, 255)` (activo `rgb(0, 0, 0)` sobre `rgb(255, 186, 0)`).
  - Teclado: `Espacio` abre (`display: flex`, `aria-expanded="true"`), `Escape` cierra (`display: none`, `aria-expanded="false"`, `lmd-submenu-oculto`).
  - `768px` y `320px`: `position: static`, `flexDirection: column`, apilado vertical sin recorte, `scrollWidth === clientWidth` (`768 === 768`, `320 === 320`).


## Validación QA

- **Veredicto:** **RECHAZADO**
- **Fecha:** 2026-12-07
- **Motivo del rechazo (1 bug bloqueante WCAG 1.4.13 / desincronización ARIA-visual):**
  - **Bug:** En escritorio (`>= 992 px`), al abrir el submenú de `Sobre Nosotros` haciendo clic (o pasando el puntero) y pulsar `Escape` —o volver a hacer clic en el botón para cerrarlo— mientras el puntero permanece sobre el elemento padre (`#menu-item-203`), `nav-submenus.js` actualiza `aria-expanded="false"` y añade `.lmd-submenu-oculto`, pero **la bandeja sigue visible (`display: flex`, `290 px` de alto)** hasta retirar el cursor.
  - **Causa raíz (`liga-municipal-dominicana/assets/css/header.css`):** La regla de ocultamiento `header.header-light .main-menu .menu-item.lmd-submenu-oculto > .dropdown-menu` (línea `1079`, especificidad `0,4,2`) queda anulada por `header.header-light .main-menu .menu-item-has-children:hover > .dropdown-menu` dentro de `@media screen and (min-width: 992px)` (línea `1152`, misma especificidad `0,4,2`, orden posterior en la cascada y ambas con `!important`).
  - **Pasos para reproducir:**
    1. Abrir `http://lmd.local/` o `http://lmd.local/quienes-somos/` a `1280 px` (tema hijo o tema padre).
    2. Hacer clic en `#menu-item-dropdown-203` (`Sobre Nosotros`) dejando el cursor encima del ítem.
    3. Pulsar `Escape` (o hacer clic por segunda vez en `#menu-item-dropdown-203`).
  - **Esperado vs obtenido:** Esperado `aria-expanded="false"`, `.lmd-submenu-oculto` y `display: none` (WCAG 1.4.13). Obtenido `aria-expanded="false"` y `.lmd-submenu-oculto` presentes, pero `getComputedStyle(#submenu-203).display === "flex"` (`height: 290 px`).
  - **Severidad:** Alta (incumple WCAG 1.4.13 y deja `aria-expanded="false"` desincronizado con la visibilidad real en pantalla).
  - **Acción requerida para `frontend-dev`:** Mover/elevar `.lmd-submenu-oculto > .dropdown-menu { display: none !important; }` por encima en cascada o excluir `:not(.lmd-submenu-oculto)` en las reglas `:hover` de `header.css:495-496` y `header.css:1151-1152` (y añadir aserción de este escenario en `test-paginas-internas.js` / CDP).

### Métricas de lint y suites automatizadas (ejecución independiente QA)
- `node --check liga-municipal-dominicana/assets/js/nav-submenus.js`: `OK` (`exit 0`).
- **7 suites Node:**
  - `tests/js/test-frontera-padre-hijo.js`: `92/92` comprobaciones en verde (`exit 0`).
  - `tests/js/test-plantillas-y-terceros.js`: `474/474` comprobaciones en verde (`exit 0`).
  - `tests/js/test-paginas-internas.js` (incluyendo sección 10): `248 OK, 0 FAIL` (`exit 0`).
  - `tests/test-qa-directory-reactive.js`: `23/23` PASS (`exit 0`).
  - `tests/test-qa-directory-cache.js`: `27/27` PASS (`exit 0`).
  - `tests/test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`, `exit 0`).
  - `tests/js/test-aviso-provincias.js`: `9/9` comprobaciones en verde (`exit 0`).
- **Suite PHP completa (`tests/php/run.php`):** `132` casos, `2618` aserciones, `0` fallos (`exit 0`).

### Mediciones Chrome CDP (`http://lmd.local/` y `http://lmd.local/quienes-somos/`)
Probado de forma idéntica en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`):
- **Escritorio `1280 px` normal (clic en `Sobre Nosotros`):**
  - Portada `/`: `submenu.top = 179.5 >= parent.bottom = 179.5`, `position: absolute`, `flexDirection: column`, `display: flex`, `zIndex: 1000`, 6 enlaces apilados verticalmente sin recortes (`minItemHeight = 44 px`), `0` solapamientos con los 8 ítems hermanos de nivel 1, `scrollWidth = 1265 === clientWidth = 1265` (`0 px` desborde).
  - Interna `/quienes-somos/`: `submenu.top = 179.5 >= parent.bottom = 179.5`, `position: absolute`, `flexDirection: column`, `250 × 290 px`, 6 enlaces apilados (`minItemHeight = 44 px`, ítem activo `¿Quienes somos?` en `#bb001e` sobre `#eef5ff`), `0` solapamientos, `scrollWidth = 1265 === clientWidth = 1265`.
- **Escritorio `1280 px` teclado (puntero fuera del encabezado en `5,5`):**
  - `Enter` abre (`aria-expanded="true"`, `display: flex`, `flexDirection: column`) y `Escape` cierra (`aria-expanded="false"`, `lmd-submenu-oculto`, `display: none`).
  - `Espacio` abre (`aria-expanded="true"`, `display: flex`, `flexDirection: column`) y `Escape` cierra (`aria-expanded="false"`, `lmd-submenu-oculto`, `display: none`).
- **Escritorio `1280 px` clic + `Escape` con puntero sobre el ítem:**
  - Portada `/` e interna `/quienes-somos/` (hijo y padre): **FALLA** (`aria-expanded="false"`, `lmd-submenu-oculto` presente, pero `display: flex` y `290 px` de alto hasta retirar el puntero).
- **Escritorio `1280 px` `A++` (`muy-grande`):**
  - Interna `/quienes-somos/`: `fontSize = 17.5 px`, `minItemHeight = 48.63 px`, `303.08 × 320.75 px`, apilado vertical sin recortes ni solapamientos, `scrollWidth = 1265 === clientWidth = 1265`.
  - Portada `/`: `fontSize = 14 px`, `minItemHeight = 44 px` (el escalado `A++` de `internal.css` aplica en internas), `scrollWidth = 1265 === clientWidth = 1265`.
- **Escritorio `1280 px` Alto contraste (`data-lmd-contrast="alto"`):**
  - Fondo `#000000` (`rgb(0, 0, 0)`), borde superior `#ffba00` (`rgb(255, 186, 0)`), enlaces `#ffffff` (`rgb(255, 255, 255)`) sobre `#000000`; ítem activo en `/quienes-somos/` en `#000000` sobre `#ffba00`; `scrollWidth = 1265 === clientWidth = 1265`.
- **Ajuste de borde derecho (`lmd-submenu-derecha`):**
  - El ítem más a la derecha actual (`Comunidad de Ayuda`) no tiene submenú. Al posicionar `#menu-item-203` en `left = 1116.58 px` (`1280 px`), `alignSubmenu()` añade `lmd-submenu-derecha` y alinea `right: 0px` (`submenuLeft = 971.19`, `submenuRight = 1222.73 <= 1280`, sin desborde).
- **Tableta `768 px` y Móvil `320 px`:**
  - `768 px`: `position: static`, `flexDirection: column`, `display: flex`, `280 × 286 px`, 6 enlaces apilados (`minItemHeight = 44 px`), `scrollWidth = 768 === clientWidth = 768` (`0 px` desborde).
  - `320 px`: `position: static`, `flexDirection: column`, `display: flex`, `224 × 299.78 px`, 6 enlaces apilados (`minItemHeight = 44 px`), `scrollWidth = 320 === clientWidth = 320` (`0 px` desborde). (El botón `.hamburger-menu` está oculto intencionalmente con `display: none !important` porque la barra de navegación permanece visible en flujo horizontal desplazable).
- **Restauración:** Confirmado `stylesheet = liga-municipal-dominicana-child` y `template = liga-municipal-dominicana` tras completar todas las pruebas, sin modificaciones al repositorio ni a `.vscode/settings.json`.

## Parche de especificidad y revalidación (WCAG 1.4.13)

- **Parche CSS (`liga-municipal-dominicana/assets/css/header.css`):**
  - Se condiciona `:hover` con `:not(.lmd-submenu-oculto):hover` en `@media screen and (min-width: 992px)` (`:495-496` y `:1147-1148`) y `:focus-within` con `:not(.lmd-submenu-oculto):focus-within` (`:1074`).
  - Se traslada la regla de ocultamiento **después** de `@media screen and (min-width: 992px)` (`:1182-1185`) elevando especificidad a `(0,6,1)` (`header.header-light .main-menu .menu-item.menu-item-has-children.lmd-submenu-oculto > .dropdown-menu, header.header-light .main-menu .menu-item.lmd-submenu-oculto > .dropdown-menu { display: none !important; }`) para garantizar que `.lmd-submenu-oculto` prevalezca siempre sobre `:hover` y `:focus-within`.
- **Test de regresión (`liga-municipal-dominicana/tests/js/test-paginas-internas.js`, sección 10):**
  - Nueva aserción que verifica que todas las reglas `:hover > .dropdown-menu` incluyen `:not(.lmd-submenu-oculto):hover`, que `:focus-within` incluye `:not(.lmd-submenu-oculto):focus-within` y que `.menu-item.menu-item-has-children.lmd-submenu-oculto > .dropdown-menu { display: none !important; }` aparece después en la cascada.
- **Re-ejecución de las 7 suites Node (post-parche):**
  - `node --check liga-municipal-dominicana/assets/js/nav-submenus.js`: `OK` (`exit 0`).
  - `tests/js/test-paginas-internas.js`: `249 OK, 0 FAIL` (`exit 0`).
  - `tests/js/test-frontera-padre-hijo.js`: `92/92` comprobaciones en verde (`exit 0`).
  - `tests/js/test-aviso-provincias.js`: `9/9` comprobaciones en verde (`exit 0`).
  - `tests/js/test-plantillas-y-terceros.js`: `474/474` comprobaciones en verde (`exit 0`).
  - `tests/test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`, `exit 0`).
  - `tests/test-qa-directory-cache.js`: `27/27` PASS (`exit 0`).
  - `tests/test-qa-directory-reactive.js`: `23/23` PASS (`exit 0`).
- **Verificación Chrome CDP (`1280 × 900`, caché deshabilitada, `http://lmd.local/` y `http://lmd.local/quienes-somos/`):**
  - Clic 1 en `#menu-item-dropdown-203` (`Sobre Nosotros`) con puntero encima: `aria-expanded="true"`, `hovered: true`, `display: "flex"`, `height: 290`.
  - Pulsación de `Escape` manteniendo el puntero encima del ítem: `aria-expanded="false"`, `lmd-submenu-oculto: true`, `hovered: true`, `display: "none"`, `height: 0`.
  - Segundo clic en `#menu-item-dropdown-203` tras reapertura y manteniendo el puntero encima: `aria-expanded="false"`, `lmd-submenu-oculto: true`, `hovered: true`, `display: "none"`, `height: 0`.


## Validación QA — Segunda ronda

- **Veredicto:** **APROBADO**
- **Fecha:** 2026-12-07
- **Resumen:** El parche de precedencia/especificidad en `liga-municipal-dominicana/assets/css/header.css` (`:not(.lmd-submenu-oculto):hover`, `:not(.lmd-submenu-oculto):focus-within` y regla posterior `.menu-item.menu-item-has-children.lmd-submenu-oculto > .dropdown-menu { display: none !important; }`) resuelve el bug bloqueante WCAG 1.4.13 tanto con `Escape` como con segundo clic manteniendo el puntero sobre el ítem padre, en tema hijo y tema padre.

### Métricas de lint y suites automatizadas
- `node --check liga-municipal-dominicana/assets/js/nav-submenus.js`: `OK` (`exit 0`).
- **7 suites Node:**
  - `liga-municipal-dominicana/tests/js/test-paginas-internas.js`: `249 OK, 0 FAIL` (`exit 0`).
  - `liga-municipal-dominicana/tests/js/test-frontera-padre-hijo.js`: `92/92` comprobaciones en verde (`exit 0`).
  - `liga-municipal-dominicana/tests/js/test-aviso-provincias.js`: `9/9` comprobaciones en verde (`exit 0`).
  - `liga-municipal-dominicana/tests/js/test-plantillas-y-terceros.js`: `474/474` comprobaciones en verde (`exit 0`).
  - `liga-municipal-dominicana/tests/test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`, `exit 0`).
  - `liga-municipal-dominicana/tests/test-qa-directory-cache.js`: `27/27` PASS (`exit 0`).
  - `liga-municipal-dominicana/tests/test-qa-directory-reactive.js`: `23/23` PASS (`exit 0`).
- **Suite PHP completa (`liga-municipal-dominicana/tests/php/run.php`):** `132` casos, `2618` aserciones, `0` fallos (`exit 0`).

### Mediciones Chrome CDP (`http://lmd.local/` y `http://lmd.local/quienes-somos/`, caché deshabilitada)
Verificado de forma idéntica en tema hijo (`liga-municipal-dominicana-child`) y tema padre (`liga-municipal-dominicana`):
- **Caso exacto del rechazo anterior (WCAG 1.4.13 en `1280 × 900` sobre `Sobre Nosotros` `#menu-item-203`):**
  - Clic 1 manteniendo el puntero encima (`hovered: true`): `aria-expanded="true"`, `.lmd-submenu-abierto: true`, `.lmd-submenu-oculto: false`, `display: "flex"`, `flexDirection: "column"`, `height: 290 px`, `submenu.top = 179.5 === parent.bottom = 179.5`.
  - Pulsación de `Escape` manteniendo el puntero encima (`hovered: true`): `aria-expanded="false"`, `.lmd-submenu-oculto: true`, `getComputedStyle(#submenu-203).display === "none"`, `height: 0 px` (OK en `/` y `/quienes-somos/`, hijo y padre).
  - Reapertura y segundo clic sobre `#menu-item-dropdown-203` manteniendo el puntero encima (`hovered: true`): `aria-expanded="false"`, `.lmd-submenu-oculto: true`, `getComputedStyle(#submenu-203).display === "none"`, `height: 0 px` (OK en `/` y `/quienes-somos/`, hijo y padre).
  - Teclado (`Enter` y `Espacio` con puntero fuera en `5,5`): abren (`aria-expanded="true"`, `display: "flex"`, `height: 290 px`) y `Escape` cierra (`aria-expanded="false"`, `.lmd-submenu-oculto: true`, `display: "none"`, `height: 0 px`).
- **Bandeja vertical completa:**
  - `1280 px` normal (`/` y `/quienes-somos/`): `submenu.top = 179.5 >= parent.bottom = 179.5`, `position: "absolute"`, `flexDirection: "column"`, `minItemHeight = 44 px`, `0` solapamientos con hermanos, `scrollWidth = 1265 === clientWidth = 1265`.
  - `1280 px` `A++` (`lmd.pref.v1` con `texto: "muy-grande"`): en `/` `251.55 × 290 px` (`minItemHeight = 44 px`, `submenu.top = 179.5 >= parent.bottom = 179.5`, `flexDirection: "column"`, `scrollWidth = 1265 === clientWidth = 1265`); en `/quienes-somos/` `303.08 × 320.75 px` (`fontSize = 17.5px`, `minItemHeight = 48.63 px`, `submenu.top = 179.5 >= parent.bottom = 179.5`, `flexDirection: "column"`, `scrollWidth = 1265 === clientWidth = 1265`).
  - `1280 px` Alto contraste (`lmd.pref.v1` con `contraste: "alto"`): `submenu.top = 179.5 >= parent.bottom = 179.5`, `flexDirection: "column"`, fondo `rgb(0, 0, 0)`, acento superior `rgb(255, 186, 0)`, enlaces `rgb(255, 255, 255)` en `/` e ítem activo `¿Quienes somos?` en `rgb(0, 0, 0)` sobre `rgb(255, 186, 0)` en `/quienes-somos/`, `scrollWidth = 1265 === clientWidth = 1265`.
  - `768 px` (tableta): `position: "static"`, `flexDirection: "column"`, disparador `#menu-item-203` en `top: 137` (`toggleCenterY: 159`) y submenú debajo en `submenu.top = 181` (`280 × 286 px`), `scrollWidth = 768 === clientWidth = 768`.
  - `320 px` (móvil): `position: "static"`, `flexDirection: "column"`, disparador `#menu-item-203` en `top: 137` (`toggleCenterY: 159`) y submenú debajo en `submenu.top = 181` (`224 × 299.78 px`), `scrollWidth = 320 === clientWidth = 320`.
- **Integridad de entorno y BD:** Restaurado `stylesheet = liga-municipal-dominicana-child` (`template = liga-municipal-dominicana`); filas de opciones de tema/widgets en `wp_options` y conteo de `wp_posts` (`4816`) verificados idénticos antes y después (`rows exact match: true`), sin cambios en `.vscode/settings.json` ni `git commit`/`push`.
## Revisión de código

- **Veredicto:** **APROBADO** (**LISTO PARA MERGE**)
- **Fecha:** 2026-12-07
- **Revisor:** `code-reviewer` (modo solo lectura sobre el repositorio; pre-flight sobre `Hipotesis-Validadas.md` [HV-FE-001] y `ADR 001` / `ADR 005`)
- **Archivos auditados:** `liga-municipal-dominicana/assets/css/header.css`, `liga-municipal-dominicana/assets/css/home-portal.css`, `liga-municipal-dominicana/assets/js/nav-submenus.js`, `liga-municipal-dominicana/tests/js/test-paginas-internas.js` (sección 10) y `liga-municipal-dominicana/README.md`.

### Detalle por severidad
- **Bloqueantes:** **0** (0 hallazgos bloqueantes detectados).
- **Importantes:** **0**.
- **Menores:** **0**.

### Verificación de ejes críticos
1. **Seguridad OWASP / XSS y calidad JS (`assets/js/nav-submenus.js`):** Sin `innerHTML`, `eval`, `document.cookie` ni peticiones de red; solo `classList`, `setAttribute('aria-expanded', ...)` y `getBoundingClientRect()`. `alignSubmenu()` limpia `lmd-submenu-derecha` antes de medir (evita oscilación), protege `innerWidth >= 992` y `getBoundingClientRect`, preserva teclado (`Enter`, `Espacio`, `Escape`, `Tab`) y limpia estado en `setOpen(..., false)` y `focusout` sin dependencias externas (cumple `HV-FE-001`).
2. **Especificidad CSS, WCAG 2.1 AA / 1.4.13 y frontera padre/hijo (`header.css`, `home-portal.css`):** Reglas de fila horizontal acotadas a hijos directos (`> li`, `> li > a`) en ambos archivos; `z-index: 60` y `overflow: visible` en `>= 992 px`; bandeja vertical `top: 100%` con ajuste derecho (`.lmd-submenu-derecha` / `:last-child`), objetivos `min-height: 44px` (y `44 px` en `.lmd-submenu-toggle` móvil), contraste normal (`#002d5d` sobre `#ffffff`, activo `#bb001e` sobre `#eef5ff`) y alto contraste (`#000000` / `#ffffff` / `#ffba00`), flujo móvil `<= 991 px` (`position: static; width: 100%`) y cierre WCAG 1.4.13 asegurado con `:not(.lmd-submenu-oculto):hover`, `:not(.lmd-submenu-oculto):focus-within` y regla posterior `.menu-item.menu-item-has-children.lmd-submenu-oculto > .dropdown-menu { display: none !important; }`. Sin sobrescrituras en `liga-municipal-dominicana-child/` ni acoplamiento inverso (`ADR 001`).
3. **Regresión y documentación (`tests/js/test-paginas-internas.js`, `README.md`):** Sección 10 cubre selectores directos, `overflow-y: visible`, bandeja vertical, ajuste derecho, `min-height: 44px`, alto contraste, flujo `<= 991 px` y precedencia WCAG 1.4.13. Diff de `README.md` coherente con **0** menciones a herramientas de IA.
4. **Reproducibilidad verificada en revisión:**
   - `node --check liga-municipal-dominicana/assets/js/nav-submenus.js`: `OK` (`exit 0`).
   - `node liga-municipal-dominicana/tests/js/test-paginas-internas.js`: `249 OK, 0 FAIL`.
   - `node liga-municipal-dominicana/tests/js/test-frontera-padre-hijo.js`: `92/92`.
   - `node liga-municipal-dominicana/tests/js/test-aviso-provincias.js`: `9/9`.
   - `node liga-municipal-dominicana/tests/js/test-plantillas-y-terceros.js`: `474/474`.
   - `node liga-municipal-dominicana/tests/test-directory-province-reset.js`: `6` escenarios PASS (`4 + 2`).
   - `node liga-municipal-dominicana/tests/test-qa-directory-cache.js`: `27/27` PASS.
   - `node liga-municipal-dominicana/tests/test-qa-directory-reactive.js`: `23/23` PASS.