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

## Resultados reales de pruebas
- Unitarias + QA estático: 272 pass, 0 fail.
- Matriz WP: 6.9.12 subconjunto 52 pass; 7.1.5 completa 142 pass. `test:all` completo de una vez (lint PHP, zip, 278 unitarias, 142 de integración): verde. Capturas incluyen portafolio-oscuro-escritorio.png.
- Integración Playwright (Playground PHP 8.2, WP latest): 139 pass, 0 fail, incluida axe en 15 URLs x 3 modos con acordeones cerrados y abiertos, y móvil 390 px.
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
