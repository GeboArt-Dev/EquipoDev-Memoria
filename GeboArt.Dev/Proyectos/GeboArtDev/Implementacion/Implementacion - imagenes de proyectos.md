---
tags: [GeboArtDev, implementacion]
fecha: 2026-12-08
---
# Implementación - imágenes de proyectos (tema geboartdev 1.1.0)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]]

## Fuentes
- URL del portafolio: copy "sitio FDE v3 condensado" (11 sitios), inventario 2026-11-28 y página pública `portafolio` (REST anónima, id 2063).
- Capturas reales: Playwright, 1440x900, sin login, portada pública, sin editar. Ningún banner de cookies apareció; se cerró solo un widget de chat en Andamios Dominicanos.
- Maquetas (HTML+CSS estático, sin CDN) basadas en: CheckIn (MASTER.md y UX de panel), Smart Logic Solutions (UX Anticipo en liquidación y UX Bot WhatsApp y trazabilidad), Kelor (MASTER de diseño y tipos de prenda de sus notas). Datos ficticios, RD$ y fechas de diciembre 2026; sin logos de terceros, métricas de resultados ni datos reales.

## Sitios descartados
- komfork.com, llanesarias.com, contactamerica.net: el dominio ya no resuelve (DNS).
- pwneddrsecurity.com: página "Coming Soon" de Squarespace (noindex).
- tetecreativa.com: pantalla "¡Próximamente!" con cuenta regresiva.
- rogalconstruction.com: la portada se renderiza rota (sin cabecera ni contenido) en navegador limpio.
- Sin URL propia de GeboArt.Dev en el portafolio: OQ Lucia Roque y los de la lista antigua (Ivan De Leon Sax, Thaisconcepcion.com) no están en el copy v3; no se capturaron.

## Archivos
Imágenes (WebP, todas ≤150 KB) en `wp-content/themes/geboartdev/assets/img/proyectos/` + `manifest.json`:
- captura-real: ivandeleonsax (escritorio y móvil 390x844, añadido 2026-12-08, sitio en línea y sin roturas), andamios-dominicanos, construccionesff, gilc-do, oftalmologiard, payportinc (`<slug>-escritorio.webp`).
- interfaz-ilustrativa: checkin, checkin-quiosco (escritorio y `checkin-quiosco-movil.webp` 390x844), sls-consulta, sls-liquidacion, kelor.
Fuentes de las maquetas y scripts (no van al tema): `capture3.mjs` (escritorio y móvil), `tools/theme/mockups/{checkin,sls,kelor}/*.html`, `render.mjs`, `capture.mjs`, `capture2.mjs`.

Regenerar: `node mockups/render.mjs <dir>` y conversión a WebP con Pillow.
