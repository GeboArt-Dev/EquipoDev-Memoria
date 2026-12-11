---
tags: [GeboArtDev, fix]
fecha: 2026-12-11
---
# Fix - gad_url solo https

Proyecto: [[GeboArtDev]] · ADR 005 §5.1 · review del plugin 1.0.0 / tema 1.2.1 (1 Importante, 2 Menores). El plugin sigue en 1.0.0 (no publicado).

## RCA
- `sanear_url_proyecto()` usaba solo `esc_url_raw( ..., array( 'https' ) )`, que deja pasar las URL relativas (`//otro.com`, `/ruta`, `#x`, `?x`), así que la meta `gad_url` podía guardar algo que no es https absoluto.
- Menor 2: `Api.getTodo` no validaba que cada página fuera una lista. Menor 3: un arreglo en un precio pasaba por `absint` y quedaba en 1 en vez de conservar el valor anterior.

## Parche
- `includes/proyectos.php`: tras `esc_url_raw` se exige `wp_parse_url` con esquema `https` y host no vacío (máximo 200 caracteres); todo lo demás da cadena vacía.
- `ops/lib.mjs`: `getTodo` lanza un error claro (con la ruta, redactado) si una página no es lista.
- `includes/ajustes.php`: un valor no escalar en un precio conserva el anterior y registra el error.

## Regresión
- Unitaria `plugin-ajustes.test` con arnés PHP (`php/proyectos-harness.php`): `//otro.com`, `/ruta`, `#x`, `?x`, `http://x.com`, `javascript:` y otros dan vacío; `https://x.com/` se conserva. Falla con el código anterior (comprobado revirtiéndolo) y pasa con el parche.
- E1 por REST (`plugin-core-e1.spec`): los mismos casos devuelven `gad_url` vacío y el válido se conserva.
- `ops-paginacion.test` (página que no es lista) y `plugin-ajustes.test` (arreglo en precio).
- Resultado: 373 unitarias y E1/A en Playground 7.2 en verde; `geboartdev-core.zip` regenerado.
