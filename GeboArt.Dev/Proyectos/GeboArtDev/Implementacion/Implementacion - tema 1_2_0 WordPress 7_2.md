---
tags: [GeboArtDev, implementacion]
estado: COMPLETA (pendientes manuales listados)
version: 1.2.0
fecha: 2026-12-09
---
# Implementación: tema `geboartdev` 1.2.0 (aprovechamiento de WordPress 7.2)

Proyecto: [[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev]] · ADR 004 (aprobado con la enmienda 17: sin depender de Yoast) · complementa [[Implementacion - rediseno visual tema FDE]]

Nada se tocó en producción (sin REST de escritura, sin `--confirm`), no se leyó `.env` ni `wp-config.php`, y no hay commit ni push. Zip regenerado: `tools/theme/dist/geboartdev.zip` (1.476 KB).

## T0-7.2: resultado (Playground con WordPress 7.2 fijo)

`@wp-playground/cli` 3.1.67 arranca WordPress **7.2** (generador "WordPress 7.2", PHP 8.2.36) sin actualizar la CLI: R7 no se materializó. Se probó en 2 arranques: A, sin Yoast, y B, con Yoast SEO 29.0 desde wordpress.org (`GAD_YOAST=1`).

| Punto | Resultado | Efecto |
|---|---|---|
| a) `core/icon` | Existe. `wp_register_icon()` con una colección registrada **conserva** `stroke`, `stroke-width`, `stroke-linecap` y `stroke-linejoin` (contradice el [Probable] del ADR) y pasa `viewBox` a minúsculas. | C1 sigue descartado en 1.2.0 (47 usos, sprite cacheado y el set `stack` de marcas). Queda como candidato para un ADR futuro. |
| b) campo de texto | Esquema 7.2: `styles.elements.textInput` con `:focus`, `:focus-visible`, `:required`, `:user-valid`, `:user-invalid` y `::placeholder`. Selector real: `textarea, input:where([type=email],[type=number],[type=password],[type=search],[type=text],[type=tel],[type=url])`. | Nombre confirmado. Se usan 3 de los 6 estados (foco, no válido y marcador). |
| c) piloto `autoRegister` | **Pasa los 5 criterios** (ver F34). | F34 entra en 1.2.0. |
| d) carga especulativa | `wp_get_speculation_rules_configuration()` filtrable; por defecto `prefetch` + `conservative` solo para anónimos con enlaces permanentes. El filtro `wp_speculation_rules_href_exclude_paths( $rutas, $modo )` existe. El núcleo ya excluye `/*\?(.+)`, `/wp-*.php`, `/wp-admin/*` y `/wp-content/*`. | Se añaden de forma explícita `/*\?s=*`, `/*\?tipo=*` y `/wp-*`. |
| e) `core/group` | Atributo `tagName` (por defecto `div`) y soporte `ariaLabel: true`. | Sin cambios; el filtro de render sigue fijando el `nav` del índice. |
| f) `global-styles-inline-css` 7.1 frente a 7.2 | 31.274 B frente a 31.542 B. Cambios en 7.2: variables `--wp--preset--text-shadow--light/strong` y clases `.has-light-text-shadow` / `.has-strong-text-shadow`; `.alignleft/.alignright` pasan de `margin-inline-*` a `margin-left/right`. | Con el tema 1.2.0 el diff frente a 1.1.0 en 7.2 son solo 5 variables nuevas (F32 y `font-style`) y 4 reglas del campo de texto. |
| g) controles nuevos con valor libre | Ajustes efectivos del editor (1.1.0 en 7.2): `textShadow: true`, `defaultTextShadowPresets: true` y `textIndent: "subsequent"`. El resto (borde, color, tipografía y espaciado libres, dimensiones, posición y fondo) ya estaba cerrado. | Se bloquean los tres. Con 1.2.0 el editor reporta `false` en los tres. |
| h) migas | Ver detalle abajo. | F35, F36 y B12. |

**T0-7.2-h, detalle.**
- Marcado real: `<nav style="--separator: &quot;/&quot;" class="… wp-block-breadcrumbs" aria-label="Breadcrumbs"><ol><li><a href>…</a></li>…<li><span aria-current="page">…</span></li></ol></nav>`.
- El separador no es texto: sale de `content: var(--separator,"/")/""` (texto alternativo vacío), así que no se anuncia.
- El bloque no emite schema, ni microdatos, ni scripts. F36 no tiene que quitar nada.
- `block.json`: apiVersion 3; atributos `prefersTaxonomy`, `separator`, `showHomeItem`, `showCurrentItem` y `showOnHomePage`; contexto `postId`, `postType` y `templateSlug`.
- Filtro `block_core_breadcrumbs_items( $elementos )`: lista de `{ label, url?, allow_html? }`. Se aplica justo antes de pintar, y el elemento sin `url` lleva `aria-current="page"`.
- Filtro `block_core_breadcrumbs_post_type_settings( $ajustes, $tipo, $id )`: acepta `taxonomy` y `term`.
- Para las entradas, el núcleo ya usa taxonomías. Con 2 categorías toma la primera por nombre; el tema fija `taxonomy => category`.
- Orden confirmado: el bloque se pinta antes de `wp_footer`, así que la lista capturada existe cuando se imprime el JSON-LD (R9 descartado; el plan B no hizo falta).
- Yoast 29.0:
  - La pieza es `Yoast\WP\SEO\Generators\Schema\Breadcrumb`, y `WebPage.breadcrumb` apunta a `#breadcrumb`.
  - `wpseo_schema_needs_breadcrumb` **no existe** en 29.0, por eso no se usa.
  - Sin neutralizar, la página tenía **2** `BreadcrumbList` (medido). Con los dos filtros del tema, 1.

## Cambios por tarea

| Tarea | Estado | Cambios |
|---|---|---|
| F30 | Hecha | `style.css`, `readme.txt`, `GAD_VERSION`, `package.json`, `package-lock.json` y README en 1.2.0; `Requires at least: 7.2` y `Tested up to: 7.2`. `$schema` = `https://schemas.wp.org/wp/7.2/theme.json`. Fixture `fixtures/theme-json-wp-7.2.schema.json` y prueba `theme-json-schema.test` con `ajv` 8.18.0 (ya instalada; declarada en `devDependencies`). Playground fija 7.2 (`GAD_WP` solo para forzar otra) y se retira la matriz 6.9/7.1. |
| F31 | Hecha | `textShadow: false`, `defaultTextShadowPresets: false`, `textShadowPresets: []` y `textIndent: false`. Verificado en el editor de Playground. |
| F32 | Hecha | `styles.elements.textInput`: fondo, texto, borde, altura mínima, relleno, `:focus-visible`, `:user-invalid` (borde discontinuo) y `::placeholder`, solo con `var()`. Se retira la regla `.wp-block-search__input` de `base.css`. Nuevos tokens de capa `hairline`, `focus-width` y `focus-offset`. Prueba `campos-texto.test`. |
| F33 | Hecha | Sin cambios de CSS: ninguna tarjeta recibe `has-link-color` y los enlaces conservan el color de 1.1.0 (comprobado en 3 modos en blog y portafolio). |
| F35 | Hecha | `core/breadcrumbs` en `single.html` (sustituye a Yoast), `archive.html` y `page-legal.html`; `breadcrumbs.css` (332 B gzip) registrada con `wp_enqueue_block_style`; 0 `yoast` en plantillas, partes y patrones. El editor aplica la misma hoja (verificado). |
| F36 | Hecha | `gad_render_migas()` en `inc/render.php`: `aria-label` desde `metadata.name` o "Ruta de navegación", sobrescribiendo el del núcleo. Sin schema propio del bloque que quitar. |
| F34 | Hecha (piloto aprobado) | `logo` y `selector-modo` sin `editorScript`, con `supports.autoRegister: true`; se borran sus `editor.js` y `editor.asset.php`. |
| B10 | Hecha | `inc/rendimiento.php`: `prefetch` + `moderate` (prioridad máxima, respeta el `null` de WordPress) y exclusiones. |
| B12 | Hecha | `inc/migas.php`: taxonomía `category`, captura con prioridad `PHP_INT_MAX`, JSON-LD en `wp_footer`, y neutralización de Yoast a nivel de archivo con decisión interna (`WPSEO_VERSION`). |
| B11 | Hecha | `ops/drift-check.mjs` v2, solo lectura; salida 0, 2 (hallazgos) o 1 (error). |

**Piloto F34 (T0-7.2-c), 5 criterios.**
1. El insertador muestra "Logo GeboArt.Dev" y "Selector de modo de color" en español.
2. Cada `enum` genera un selector: dos desplegables, VARIANTE y ALTO.
3. La vista previa coincide con el front: mismo marcado, con `variante: isotipo` y `alto: 32` aplicados.
4. Ningún bloque existente queda como no válido: se analizó `header`, `footer` y `404`.
5. 0 errores en consola.

## Pruebas y cifras

- Unitarias y QA estático: **336 en verde** (antes 286). Nuevas: `theme-json-schema`, `campos-texto`, `migas` (10, con arnés PHP CLI), `rendimiento`, `sin-yoast`, `migas-plantillas`, `bloques` y `drift-check`. Se ampliaron `theme-json`, `redisenio-1-1`, `ops-flujos` y `qa-estatico` (QA-H07 y QA-H08).
- Integración en WordPress 7.2 (arranque A, sin Yoast): **205 en verde** con `npm run test:all`, tras lint PHP (40 archivos) y zip. Incluye `migas.spec` (28), `wp72.spec` (11), axe en 3 modos, altura, responsive, movimiento y la ruta de vuelta atrás.
- Arranque B (con Yoast 29.0): `migas.spec` **29 en verde**.
  - Exactamente 1 `BreadcrumbList` (`@id` termina en `#migas`) y 0 microdatos.
  - `WebPage.breadcrumb` ausente, con `WebPage`, `Article` y `WebSite` presentes.
  - Visible igual al JSON-LD en 7 URL × 3 modos: mismos niveles, texto, URL y orden, con `aria-current="page"` en el último.
  - 1 título, a lo sumo 1 canonical y 1 description.
- Presupuestos: CSS total **14,9 KB** gzip (tope 26) y JS **2,9 KB** (tope 7); `breadcrumbs.css` 332 B (tope 512 B).
- Altura de portada (tope 7.500): escritorio 1440 px **7.470**, escritorio 1280 px **7.494** y móvil 390 px **11.138** (tope 12.000), iguales a 1.1.0. 0 hosts externos y 0 módulos de la Interactivity API.
- Demostración de R11: con los filtros de Yoast desactivados hay 2 `BreadcrumbList`; con ellos, 1.

## Desviaciones del ADR

1. **`defaultTextShadowPresets: false` no quita el CSS.** WordPress sigue imprimiendo las variables y clases de los presets por defecto (igual que con `defaultFontSizes: false`); solo se oculta el control. La prueba comprueba que ningún elemento tiene sombra de texto y que ningún bloque usa los presets, no que el CSS esté limpio. Mitigación de R1: `drift-check` detecta `sombra-texto`.
2. **`textIndent: false` añadido** (no estaba en el ADR): control nuevo con valor libre que aparecía en el editor.
3. **`spacingScale: {steps: 0}` retirado.** El esquema 7.2 exige `steps >= 1`; con `spacingSizes` explícitos y `defaultSpacingSizes: false` no cambia ninguna variable (verificado por diff).
4. **`settings.custom` solo admite cadenas y números según el esquema.** Se eliminan los 19 `italic: false` (nada los leía) y los 2 `italic: true` de `emphasis` pasan a `font-style: "italic"`.
5. **Tokens nuevos** `layout.hairline`, `layout.focus-width` y `layout.focus-offset` para que el campo de texto no lleve medidas sueltas. Quedan fuera de MASTER; conviene añadirlos en la próxima revisión del design system.
6. **Altura de los enlaces de migas: 44 px**, no 24 (regla del equipo de 44 × 44 px).
7. **Solo 3 estados de campo** (`:focus-visible`, `:user-invalid` y `::placeholder`), como pide el encargo. `:required` y `:user-valid` quedan sin estilo. El estado no válido cambia además el trazo a discontinuo para no depender solo del color.
8. **`migas.test` usa un arnés PHP CLI** (`tests/unit/php/migas-harness.php`, con funciones de WordPress simuladas) y no el `fake-wp` de JS, porque la lógica está en PHP. Si no hay PHP, la prueba falla (se puede indicar con `PHP_BIN`). `rendimiento.test` usa el mismo método.
9. **Nombres de prueba.** `render-filter.test` y `estilos-bloque.test` del ADR quedaron dentro de `migas-plantillas.test` (por cadenas; el comportamiento real lo cubre `migas.spec`). `contraste.spec` no existe en el repo: el contraste se prueba con `campos-texto.test`, axe y `wp72.spec`.
10. **`drift-check`**: antes salía con 1 ante deriva; ahora 2 (el 1 queda para errores). Escanea plantillas, partes, estilos globales, las páginas conocidas, los patrones sincronizados y los proyectos, nunca las entradas.
11. **Corrección fuera de lista.** `.wp-block-post-navigation-link` con `overflow-wrap: anywhere`: una entrada vecina con título de una sola palabra larga desbordaba 441 px a 320 px (lo reveló la nueva semilla de pruebas). Sin esa regla fallaba `responsive: sin scroll horizontal`.
12. **Semilla de Playground ampliada** (`seed.php`): categoría hija "Hardening", etiqueta "Auditoría", entrada con 2 categorías, entrada en categoría hija y entrada con título largo con HTML escapado. Las fechas van 3 días atrás o más: con `gmdate` y la zona de Santo Domingo (UTC-4), una fecha de pocas horas deja la entrada como programada.

## Hallazgos para el dueño (no corregidos)

- **`--gad-r` vacía: corregido tras el hallazgo M-1 de QA** (ver sección siguiente).
- `core/breadcrumbs` con 2 categorías toma la primera por nombre. Si el dueño quiere una "categoría principal", hace falta una meta propia (Y9 del ADR, trabajo futuro).

## Corrección M-1: radio base de 12 px (2026-12-09)

- Causa: WordPress convierte la clave `DEFAULT` de `settings.custom.gad.radius` en `--default`, y `--gad-r` apuntaba a `--DEFAULT`, así que quedaba vacía y 5 componentes tenían radio 0.
- Arreglo: la clave pasa a `base` (12 px, MASTER §5) y `--gad-r` apunta a `--wp--custom--gad--radius--base`. Los usos de `var(--gad-r)` (enlace de salto, FAQ y su resumen, avisos, cita destacada y buscador) no cambian de nombre; los botones siguen en `--gad-r-full`.
- Pruebas de regresión: `tokens-radio.spec` (7: barrido de todo `var(--gad-…)` sin reserva usado en el CSS, que no resuelva a vacío, y radio computado de 12 px, en 3 modos; botones en píldora) y una unitaria en `theme-json.test` que prohíbe claves con mayúsculas en `settings.custom`. Con la clave `DEFAULT` restaurada fallan 6 de 7 y la unitaria; con el arreglo pasan.
- Se ajustó `tokens-master.test` (la clave `DEFAULT` de MASTER se compara con `base`).
- Verificación: 337 unitarias, 226 de integración (axe sin violaciones en 3 modos, alturas sin cambio) y `migas.spec` con Yoast; capturas de `tools/theme/screenshots` y zip regenerados; changelog de `readme.txt` actualizado.

## Pendiente (manual o de otros roles)

- QA: nota `QA - aprovechamiento WordPress 7_2`, revisión con NVDA de las migas y prueba de resultados enriquecidos de Google sobre una entrada (G1b').
- `drift-check` v2 contra producción (solo lectura, con credenciales del dueño): no se ejecutó.
- G1: subir `geboartdev-1.2.0.zip` inactivo, con el OK del dueño. Recordar: el tema exige WordPress 7.2.

[[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev]]
