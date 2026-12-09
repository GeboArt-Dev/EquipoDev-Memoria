---
tags: [GeboArtDev, implementacion]
estado: COMPLETA con pendientes listados
version: 1.1.0
---
# Implementación: rediseño visual del tema FDE 1.1.0

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · ADR 003 · UX rediseño visual · MASTER v1.1.1

## Entregables
- Tema `geboartdev` 1.1.0 (`Requires at least: 6.9`), zip regenerado en `tools/theme/dist/geboartdev.zip` (1.454 KB).
- Bloque `geboartdev/icono` y `scripts/build-icons.mjs`; estilos de bloque por archivo; filtro `render_block`; sin `topologia.js`.
- Generador de patrones en `tools/theme/gen/` (`npm run gen:patterns`): 17 patrones y 3 partes; portada en 10 bandas con los ids del ADR; Servicios, FDE, Cómo trabajo, Contratar, Sobre mí, Agencias y Portafolio rediseñados; 404 con icono.
- `ops/drafts.mjs --actualizar/--restaurar` con lista blanca 8144-8151, respaldo SHA-256, guarda de edición, verificación posterior (13 pruebas). No se ejecutó nada con `--confirm`.
- README 1.1.0, `readme.txt`, errata MASTER 1.1.1.

## Proyectos con imágenes (segunda entrega)
- Filtro `inc/proyectos-imagenes.php`: imagen por slug desde `assets/img/proyectos/manifest.json`; pie visible en los 5 ilustrativos; lazy salvo la primera; srcset en Iván De León Sax.
- Portafolio: 9 proyectos (CheckIn, OftalmologiaRD, Smart Logic Solutions, Andamios Dominicanos, ConstruccionesFF, Gilc.do, Payportinc, Iván De León Sax, Kelor Original Clothing); portada destaca los 3 primeros. Retirados: PwnedDRSecurity, TeteCreativa, KOMFORK, Llanesarias, ContactAmerica, RogalConstruction.
- Fuente única `tools/theme/migrate/proyectos.mjs` para el seed de Playground y `ops/seed-projects.mjs` (9 borradores, dry-run por defecto). En producción los proyectos deben crearse con ese script (`--confirm`, decisión del dueño); no se tocó producción.
- Zip 1.456 KB (<= 3 MB), incluye webp y manifest, sin `mockups/`.

## Revisión 2 (respuesta al QA RECHAZADO, vuelta 1)
- B-1 corregido: se elimina el encabezado sticky de `table.css`; el encabezado queda sobre las filas a 1440 px (prueba del QA en verde).
- M-1: tope 7.500 px registrado como punto 15 de la decisión y como Enmienda 1 del ADR 003. `altura.spec` mide a 1440×900 y a 1280×800 (ambos ≤ 7.500) y móvil 390 (≤ 12.000). Medido: 7.470 y 7.494 px escritorio, 11.138 px móvil. Recorte: marco de proyecto de portada a 8/3 y separación entre subsecciones de banda a gap-lg.
- M-2: a 320 px el aviso de emergencias pasa a una columna y el botón del teléfono parte el texto; 320 px y /sobre-mi/ y /para-agencias/ entran en la suite de responsive. 0 scroll horizontal.
- M-3: botón "Ver el sitio" en las tarjetas de portada y portafolio, desde la meta `gad_url` (solo https, nueva pestaña, `aria-label` con el nombre); no se imprime si la meta está vacía (maquetas). Se quita "puedes revisarlo en /portafolio/". `migrate/proyectos.mjs` lleva la URL de los 6 sitios publicados (la del manifest). Nota: en producción las URL entran con `ops/seed-projects.mjs` o editando cada proyecto.
- Menores: m-1 carrusel de proyectos con `role="region"` (el `ul` pasa a `div` para no dejar `li` huérfanos; se pierde la semántica de lista); m-2 terminal del hero a ancho completo de la columna; m-4 portafolio en 3 columnas desde 1024 px (Kelor ya no queda sola); m-5 capturas tomadas tras recorrer la página; m-6 se quitan "Resultado" y "Precio" repetidos en las fichas de Servicios.
- Documentados sin corregir: m-3 (ritmo vertical comprimido: consecuencia de la palanca L1, subir el padding devuelve la altura al límite), m-7 (el índice de FDE no marca la última sección con `aria-current` porque la página no alcanza el `rootMargin`), m-8 (desalineación de ~10 px en el pie y en "¿Es para ti?"), m-9 (el teléfono dentro de 3 `details`: está además visible fuera; pide aclarar el criterio C).

## Revisión 3 (re-QA RECHAZADO vuelta 2 y review con 2 Importantes)
- N-1 corregido: el pie "Interfaz ilustrativa del proyecto en desarrollo" pasa de superponerse al marco a ir debajo de la imagen, dentro de la tarjeta (el lienzo ya no recorta). Visible en todos los anchos y modos con colores de token (texto sobre `control`). El caso de QA "pie de maquetas visible" pasa sin tocarlo.
- I1: `drafts.mjs` detecta una edición por las revisiones de la página (`/pages/<id>/revisions?per_page=1`), con las fechas como respaldo si el servidor no expone revisiones (el dry-run lo avisa). Probado en Playground con una edición real (`tests/integration/drafts-playground.spec.mjs`, que usa un mu-plugin solo local, `playground/mu-rest-local.php`).
- Hallazgo del Playground: WordPress añade `"theme"` a los `template-part` al guardar, así que la verificación posterior por SHA fallaba con WordPress real aunque pasaba con el simulado. Se normaliza ese atributo al comparar (`normaliza`), con prueba unitaria.
- I2: `manifest.json` se fusiona con el existente; `--restaurar` aborta sin manifiesto y verifica id y slug del respaldo (m4); el slug se compara de forma literal (m5).
- Menores: m2 `core/buttons` declara `postId` con `uses_context`; m3 `seed-projects` valida antes de escribir, es idempotente (omite lo existente) y compara los términos de forma exacta; m7 la sincronía del generador cubre páginas y partes; m8 el presupuesto CSS suma `blocks/icono/style.css`; m9 README (18 patrones, 5 bloques, WP 6.9); m10 `screenshot.png` regenerado; m11 MIT de Feather en `readme.txt`; m12 se borran `_alt.mjs` y `_k.mjs`.
- Para 1.1.1 (documentados): m1 (conversión `ul` a `div` del carrusel por regex: sustituir por `WP_HTML_Processor` o mover el scroll al contenedor; Enmienda 2), m6 (el contrato del filtro de render solo se prueba por cadenas).
- Nota operativa: tras una primera escritura propia de `--actualizar`, repetirlo sobre la misma página exige `--incluir-editados`, porque la escritura propia también crea una revisión.

## Resultados reales de pruebas
- Unitarias + QA estático: 272 pass, 0 fail.
- Matriz WP: 6.9.12 subconjunto 52 pass; 7.1.5 completa 142 pass. `test:all` completo de una vez (lint PHP, zip, 278 unitarias, 142 de integración): verde. Capturas incluyen portafolio-oscuro-escritorio.png.
- Revisión 3: `test:all` de una vez en verde: 286 unitarias/QA y 166 de integración (incluye `drafts-playground.spec.mjs`). Zip regenerado.
- Revisión 2: `test:all` de una vez en verde: 278 unitarias/QA y 164 de integración (incluye los 16 casos de `qa-rediseno.spec.mjs`, sin debilitar). Antes (revisión 1): 139 pass, 0 fail, incluida axe en 15 URLs x 3 modos con acordeones cerrados y abiertos, y móvil 390 px.
- Capturas en `tools/theme/screenshots/`: portada 3 modos x móvil/escritorio, Servicios y FDE (oscuro, móvil/escritorio).

## Alturas medidas (portada completa)
- Escritorio 1440: 7.486 px en los 3 modos (objetivo 7.000; tope aceptado 7.500).
- Móvil 390: 11.128 px (límite 12.000).

## Desviaciones
- Escritorio en 7.486 y no 7.000: palanca L1 (padding de banda al 60 % de los tokens de §4.1) sin reducir ningún tamaño de letra. El test usa 7.500.
- Logos del stack en solo texto (guías de marca no verificables).
- Tests antiguos de hero, canvas y banda CTA reescritos; `fontSizes` pasa a 21 y `spacingSizes` a 11.
- Enlaces de texto con color `text` (no acento) para cumplir contraste 4,5:1 en el modo medio.

## Pendiente
- Aplicar a borradores: `drafts.mjs --actualizar` en dry-run y luego `--confirm` bajo decisión del dueño.
- Blog: motivo "/<>" en tarjetas sin imagen no implementado.
