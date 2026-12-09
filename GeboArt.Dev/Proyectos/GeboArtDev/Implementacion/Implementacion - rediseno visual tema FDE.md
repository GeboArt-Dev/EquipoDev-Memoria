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

## Resultados reales de pruebas
- Unitarias + QA estático: 272 pass, 0 fail.
- Integración Playwright (Playground PHP 8.2): 139 pass, 0 fail, incluida axe en 15 URLs x 3 modos con acordeones cerrados y abiertos, y móvil 390 px.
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
- Matriz WP 6.9 (subconjunto) y 7.1 completa con `GAD_WP`: no ejecutada; solo la versión por defecto del Playground.
- Imágenes de proyectos y `manifest.json` (otro frontend-dev): los marcos usan la imagen destacada del CPT; falta el pie "Interfaz ilustrativa del proyecto en desarrollo" para tipo `interfaz-ilustrativa` y los proyectos CheckIn, Smart Logic Solutions y Kelor Original Clothing.
- Aplicar a borradores: `drafts.mjs --actualizar` en dry-run y luego `--confirm` bajo decisión del dueño.
- Blog: motivo "/<>" en tarjetas sin imagen no implementado.
