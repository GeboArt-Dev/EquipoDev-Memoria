---
tipo: implementacion
proyecto: GeboArtDev
fecha: 2026-12-01
revision: 3 (code review y PHP 8.2.35)
autor: frontend-dev
adr: ADR 002
tags: [GeboArtDev, implementacion]
---

# Implementación - tema WordPress FDE (`geboartdev` 1.0.0)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · Insumos: [[ADR 002 - tema WordPress FDE]] · [[Decision - tema WordPress Stitch 2026-11-30]] · [[UX - tema WordPress FDE]] · [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] · [[Copy - sitio FDE]] (v2.3) · [[QA - tema WordPress FDE]]

Estado: construido y probado en local. **No se activó, no se subió nada al servidor, no se tocó el sitio en vivo ni los borradores 8104-8110, y no se hizo commit.**

## Entregables
- Tema: `wp-content/themes/geboartdev/` (theme.json única fuente de tokens, 13 plantillas, partes `header`/`footer`/`post-meta` más 4 partes editables, 51 patrones, 4 bloques PHP, Ajustes > GeboArt.Dev, Block Bindings, CPT `gad_proyecto`, selector de 3 modos sin parpadeo, `modes.css`, Plus Jakarta Sans OFL, logos SVG).
- Zip instalable: `tools/theme/dist/geboartdev.zip` (450 KB, sin Gilroy, sin LEEME).
- Herramientas: `tools/theme/` (pruebas, Playground, recetas, `ops/*` en dry-run por defecto, `scripts/export-logo.mjs`, `scripts/build-assets.mjs`, `scripts/build-zip.mjs`).
- Capturas regeneradas: `tools/theme/screenshots/portada-{oscuro,medio,claro}-{movil,escritorio}.png`.
- MASTER actualizado a `data-theme`; Copy actualizado a v2.3 (sin "13 sitios" ni "Formulario de 2 minutos"); `.gitignore` con la carpeta Stitch, `node_modules`, `migrate/out`, `dist`.

## Revisión 3.1 (re-review: N2 a N5)

Rama `feature/tema-geboartdev`; sin commit ni push. N1 (runbook del ADR) lo hace el architect.

- **N2:** `rollback.mjs` y `swap.mjs` validan `--date` y `--backup` con `/^\d{4}-\d{2}-\d{2}$/`, y los ids de `nuevas.json` y de `--publish-new` (arreglo de enteros > 0 que no sean páginas publicadas ni la 5730) **antes de escribir**. Al probarlo salió un defecto propio: `swap --publish-new` publicaba antes de validar el `nuevas.json` previo; ya valida primero.
- **N3:** tras el POST de la 5730, el rollback la relee (`context=edit`) y lanza error si `_elementor_edit_mode` está expuesta y no coincide con el respaldo. Prueba con la opción `noAplicaMeta` de `fake-wp.mjs`.
- **N4 y N5:** `mu-e1.php` (con `return` al inicio), `seed.php` y `seed-e1.php` comparan el host con `wp_parse_url(..., PHP_URL_HOST)` exactamente contra 127.0.0.1 o localhost, sin `strpos`. Test estático.
- **Pruebas:** `php -l` 69 archivos con PHP 8.2.36 sin errores; unitarias y QA 293 de 293; integración parcial sobre Playground PHP 8.2 (`rollback.spec`, `correcciones` y `estado-y-estructura`, que arrancan el servidor principal y el perfil E1): 40 de 40. E1: activación 237,3 s + vuelta atrás 180,4 s = 417,7 s (7,0 min, límite 10). No repetí la corrida completa (axe en los 3 modos): este cambio no toca el tema.
- Zip regenerado (452 KB).


## Revisión 3 (code review I1-I7, M1-M13 y PHP 8.2.35)

Rama: `feature/tema-geboartdev` (I7; cambios sin commit, sin push).

**Resultado final de `npm --prefix tools/theme run test:all`: en verde.** `php -l` 69 archivos sin errores con PHP 8.2.36 (y sin `Deprecated`); unitarias y QA 290 de 290; integración 129 de 129 (incluye `tests/qa` y el simulacro E1).

**Decisión del dueño (cierra M8):** versión mínima de PHP **8.2.35**. `style.css` y `readme.txt` dicen `Requires PHP: 8.2.35`; Playground (principal y E1) usa PHP 8.2; `lint-php.mjs` busca PHP 8.2.x y avisa si solo hay otra. Revisión de deprecados de 8.2 (propiedades dinámicas, `${var}`, `utf8_encode`, callables parciales): 0 hallazgos; no se reescribió código.

**Simulacro E1 (I6), tiempos reales** en Playground (WordPress 7.1.5, PHP 8.2, Hello Elementor + Elementor + Header Footer Elementor instalados desde wordpress.org): activación 234,5 s + vuelta atrás 182,2 s = **416,7 s (6,9 min), por debajo de 10 min** (ejecuciones anteriores: 6,2 min y 6,0 min). Incluye respaldo, desactivar HFE, activar el tema por la interfaz, swap de 8 páginas, 3 nuevas, `page_for_posts`, humo anónimo, y a la inversa. Playground en WASM es más lento que un hosting real, y no incluye el respaldo de hosting (15 min), los menús, la purga de caché ni Chatway/GTranslate.
- **Hallazgo del simulacro:** con Elementor activo y `page_for_posts=5730`, volver a marcar la 5730 como `builder` devuelve 403 (`rest_cannot_update`). `rollback.mjs` ahora pone `page_for_posts=0` antes de restaurar la meta (el runbook 9.4 debe respetar ese orden).
- Limitación: la meta `_elementor_edit_mode` se expone en el perfil E1 con un mu-plugin de prueba (en producción ya está expuesta, ADR H2); la autenticación REST del simulacro usa una cabecera de prueba, no una contraseña de aplicación. El humo se hace anónimo.

**Importantes**
- I1: `gad_cargar_atec()` hace `require_once` de `atec-wpca-pcache-tools.php` si atec está activo; la purga no falla el guardado. Verificación real (`X-Cache`) queda para G1b.
- I2: `templateLock: contentOnly` en `header` y `footer` (con test).
- I3: `smoke.mjs` separa `RUTAS_BASE` de `RUTAS_NUEVAS`, y comprueba 3 legales (por REST anónima), 3 categorías, 20 entradas, búsqueda y 404; tras un rollback las nuevas deben dar 404.
- I4: `swap --publish-new` escribe `<respaldo>/nuevas.json` y `rollback` lo lee; sin él aborta (salvo `--sin-nuevas`).
- I5: `drafts.mjs` crea sin `template` y omite los `tema-borrador-*` existentes.
- I6: los 8 scripts exportan `main(argv, { fetchImpl, env, ... })`; 12 pruebas de flujo con un WordPress simulado (`tests/unit/fake-wp.mjs`, `ops-flujos.test.mjs`) y `rollback.spec.mjs` (E1).
- I7: rama `feature/tema-geboartdev`.

**Menores**
- M1: el rollback restaura `_elementor_edit_mode` del respaldo y verifica contenido, plantilla y meta. M2: `--blog` envía solo la meta.
- M3: `editor-bindings.js` registra la fuente de bindings en el editor (valores desde Ajustes). M4: la taxonomía no tiene URL ni consulta pública. M5: la purga también se dispara al despublicar.
- M6: `topologia.js` solo en la portada. M7: se retiró la etiqueta `translation-ready` (el sitio es solo en español) y se corrigió "Pie - navegación".
- M9: `og-default.png` y `site-icon-512.png` quedan documentados en `readme.txt` como recursos para subir a Medios. M10: `seed.php` y `seed-e1.php` abortan fuera de 127.0.0.1/localhost; `tools/theme/.htaccess` niega el acceso.
- M11: `tools/theme/screenshots/` y `dist/` fuera del repo (siguen en disco). M12: corregida la ruta de respaldo de `tar.exe`. M13: `popstate` en el filtro de proyectos.
- Harness: `globalSetup` espera siembra completa (centinela en la descripción del sitio, menús y HTML del tema), porque una corrida en frío daba falsos rojos.

**Pasos previos de G1 para el dueño (M8 y M10, no verificables en local)**
1. Comprobar en Salud del sitio que el servidor tiene PHP 8.2.35 o superior; si no, el tema no debe subirse.
2. Confirmar que `https://geboartdev.com/wp-content/themes/geboartdev/` no expone `tools/` (la carpeta `tools/theme/` no está en el zip) y, si el repo se despliega entero, que `/tools/theme/package.json` devuelve 403 en LiteSpeed.
3. Hacer el respaldo completo del hosting antes de G2.

## Resultados de pruebas (`npm --prefix tools/theme run test:all`, revisión 2; superados por la revisión 3)
- Ejecutado **dos veces seguidas, ambas en verde**. La cadena es `lint:php`, `build:zip`, `npm test` y `test:integration`.
- `php -l`: 69 archivos sin errores (PHP 8.1.29, entonces el mínimo era 8.1; ver revisión 3).
- Unitarias y QA estáticas (`node --test tests/unit/ tests/qa/`): 265 de 265.
- Integración (Playwright + axe sobre WordPress Playground 7.1.5, PHP 8.1 en esa revisión; incluye `tests/qa/blog.spec.mjs`, `correcciones.spec.mjs` y las 6 capturas): 110 de 110.
- axe: 0 violaciones en 15 URL × 3 modos y portada móvil; sin scroll horizontal de 360 a 1440 px; 0 peticiones externas; precios 700/600/650 coherentes con los enlaces de WhatsApp.
- **Corrección del dato anterior:** la revisión 1 de esta nota decía "92 de 92". La corrida limpia de QA dio 90 de 92 por un arranque en frío (Playground respondía "WordPress is not ready yet"). El harness ahora espera HTML real del tema con reintentos de hasta 5 min (`tests/global-setup.mjs`) y no hay falsos rojos.

## Correcciones de QA (revisión 2)
- **M1 (Mayor):** el 404 tiene el botón "Ir al blog" (`/blog/`); `tests/qa` en verde.
- **M3:** espera real de Playground antes de los tests (globalSetup). `test:all` también reconstruye el zip y ejecuta `tests/qa`.
- **V1:** hero a dos columnas con composición visual: red de nodos decorativa (máscara CSS con SVG del tema), terminal "Ejemplo ilustrativo" y chips Estable / Segura / Preparada para crecer. Sin cifras ni imágenes ficticias. El H1 pasa al tamaño `display-md` dentro de la columna.
- **V2:** el hueco venía del padding vertical doble entre secciones (en los 3 modos, no solo en claro) y de las partes de plantilla limitadas a 72ch. Ahora cada sección solo aporta padding superior; el espacio visible entre secciones queda en unos 105-155 px.
- **V3:** la banda CTA es una tarjeta con radio `lg` (24 px) y ancho de contenedor (1280 px); antes la estrechaba el límite de 72ch.
- **V4:** el botón de WhatsApp de la banda es blanco con texto Orient (6,34:1, AA en los 3 modos).
- **M4 / desviación 7:** los teléfonos de la prosa (FAQ y SLA) son el marcador `%telefono%`, sustituido por Ajustes > GeboArt.Dev al mostrar la página. El editor muestra el marcador. Los botones usan Block Bindings.
- **M5 / desviación 8:** tarjetas del blog sin imagen destacada con el isotipo decorativo (`alt` vacío, `aria-hidden`).

## Logo
Exportado de forma vectorial desde el PDF del manual con `pdftocairo` (poppler) y recortado al contenido: 5 SVG de 1,5 a 6 KB, punto `#FF7B00`. No es un SVG provisional.

## Desviaciones y decisiones
1. Secciones repetidas como **partes de plantilla** (`secundarios`, `banda-cta`, `canal-directo`, `aviso-emergencias`) en vez de patrones sincronizados (`wp_block`). Se editan una vez en el Editor del sitio; vigilar la deriva con `drift-check.mjs`.
2. Menú de escritorio desde 1280 px; por debajo, menú móvil con `<dialog>` (selector de modo y CTA con 44 px).
3. Cinta de tecnologías estática (sin movimiento, sin necesidad de pausa). El canvas decorativo del hero sí tiene botón de pausa y se desactiva con reduced motion.
4. El dialog se arma con bloques HTML de apertura y cierre alrededor de bloques reales; mantener `contentOnly` en la parte `header`.
5. CPT `gad_proyecto` consultable (necesario para el Query Loop) con `rewrite:false` y URL individual 404.
6. Filtro de proyectos con mejora progresiva por `fetch`; sin prueba de integración propia mientras haya un solo tipo.
7. La composición visual del hero usa SVG del tema como máscara CSS, no SVG en el contenido de la página, porque el contenido guardado sin `unfiltered_html` elimina `<svg>`.

## Pendientes
- Yoast (1 title, description y canonical), GTranslate, Chatway, atec/LiteSpeed y Jetpack no se pudieron probar en Playground. Verificar en la vista previa del servidor (G1b).
- Simulacro E1: hecho en la revisión 3 (6,9 min); queda repetirlo en el servidor real antes de G2. Los scripts de ops se probaron con un WordPress simulado y en Playground, no contra producción.
- Lighthouse móvil, `legacy-scan` y revisión con NVDA.
- Datos del dueño: correos y enlace de agenda en Ajustes (vacíos, por tanto ocultos; M2), metas de Yoast del copy §6 y URLs de las fichas de proyecto.
- Legales 801, 820 y 1129: conversión manual a bloques (1 clic por página, sin receta); debe quedar en el runbook de G2 (M7).
- Compuertas G1 a G4 en manos del dueño.

## G1b - borradores en producción (2026-12-08)

Autorizado por el dueño. Antes: tema `geboartdev` 1.0.0 inactivo y `hello-elementor` 3.5.2 activo (REST). Se ejecutó `drafts.mjs` en dry-run y luego con `--confirm`: 8 páginas nuevas, todas `draft`, sin `template`. No se tocó nada más (publicadas, 8104-8110, menús, `page_for_posts`, opciones, tema activo). Sin commit ni push.

| Id | Slug | Estado | Anónimo `/?page_id=<id>` |
|---|---|---|---|
| 8144 | tema-borrador-inicio | draft | 404 |
| 8145 | tema-borrador-portafolio | draft | 404 |
| 8146 | tema-borrador-contratar | draft | 404 |
| 8147 | tema-borrador-sobre-mi | draft | 404 |
| 8148 | tema-borrador-servicios | draft | 404 |
| 8149 | tema-borrador-como-trabajo | draft | 404 |
| 8150 | tema-borrador-forward-deployed-engineer | draft | 404 |
| 8151 | tema-borrador-para-agencias | draft | 404 |

Verificación posterior por REST (`context=edit`): los 8 con `status=draft` y slug `tema-borrador-*`; el tema activo sigue siendo `hello-elementor`. La plantilla (`page-portafolio`, `page-contratar`) se asigna al activar (G2). `smoke.mjs` no tiene `--preview`; la lista se generó a mano con el formato de 9.2.

### URL de vista previa (requieren sesión de administrador)

| Pantalla | URL |
|---|---|
| Inicio | https://geboartdev.com/?page_id=8144&preview=true&wp_theme_preview=geboartdev |
| Proyectos | https://geboartdev.com/?page_id=8145&preview=true&wp_theme_preview=geboartdev |
| Contratar | https://geboartdev.com/?page_id=8146&preview=true&wp_theme_preview=geboartdev |
| Sobre mí | https://geboartdev.com/?page_id=8147&preview=true&wp_theme_preview=geboartdev |
| Servicios | https://geboartdev.com/?page_id=8148&preview=true&wp_theme_preview=geboartdev |
| Cómo trabajo | https://geboartdev.com/?page_id=8149&preview=true&wp_theme_preview=geboartdev |
| Forward Deployed Engineer | https://geboartdev.com/?page_id=8150&preview=true&wp_theme_preview=geboartdev |
| Para agencias | https://geboartdev.com/?page_id=8151&preview=true&wp_theme_preview=geboartdev |
| Blog | https://geboartdev.com/blog/?wp_theme_preview=geboartdev |
| 404 | https://geboartdev.com/esta-pagina-no-existe-gad/?wp_theme_preview=geboartdev |
| Entrada | https://geboartdev.com/filtracion-de-datos-personales-de-usuarios-de-eu-academy/?wp_theme_preview=geboartdev |
