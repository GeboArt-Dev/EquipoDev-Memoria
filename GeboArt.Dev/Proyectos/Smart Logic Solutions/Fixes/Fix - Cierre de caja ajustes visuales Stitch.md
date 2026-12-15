---
tags: [smart-logic-solutions, fix]
---
# Fix - Cierre de caja ajustes visuales Stitch (v2.19.1, issue 197)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Origen: v2.19.0 (#192, PR #196, ADR 017).

## RCA
1. A 1280 px el aside `col-xl-4` deja 288 px útiles y la tabla del resumen necesita 377 px: montos partidos y scroll horizontal.
2. El grupo derecho del encabezado tenía `flex-wrap` sin `flex-xl-nowrap`, así que Retiro e Imprimir bajaban de línea.
3. A 360 px el título del paso 2 («Transferencias») no cabe en un tercio del ancho a 1rem.
4. La barra inferior no impedía que el total se partiera y el botón global «Cómo usarme» (fixed, bottom 12 px) quedaba sobre ella.

## Cambios (solo vista, JS de presentación y CSS embebido)
- Aside `col-xl-5` y principal `col-xl-7`; tabla `cc-tabla-resumen` (clase añadida en `Html_Resumen`) con `.8125rem`, padding lateral reducido y `nowrap` solo dentro del aside desde 1200 px. No se reabre el desborde de 768-1279 px (2.17.3): allí sigue el resumen en línea.
- Encabezado: `flex-xl-nowrap flex-xl-shrink-0` en el grupo de controles.
- Pasos (<576 px): `.75rem` y `overflow-wrap: anywhere`.
- Barra móvil: total `nowrap`, diferencia flexible `.75rem`, botón sin salto; `body:has(#ccBarraMovil:not(.d-none)) .sls-ayuda-boton { bottom: 76px }` dentro del `<style>` de la vista, así no afecta otras pantallas.
- Novedad 2.19.1 (Interno), clave `2026-12-v2191`, README.

## Pruebas
- Nueva `Tests/CierreCaja/cierre-caja-ajustes-visuales.test.js` (AV1-AV4, una por hallazgo); actualizadas `cierre-caja-resumen-ancho` y `cierre-caja-rediseno` (col-xl-5/7).
- JS: 896 en verde. C#: 2596 en verde. MSBuild `/restore` sin errores. Validador de notas: válida (sin cambios en la nota tras el rechazo).
- La comprobación de anchos es manual (las pruebas estáticas no miden layout); ver mediciones abajo. Pendiente: confirmar en development.slsrd.com.

## Ronda 2: QA rechazado y revisión (cambios)
- RCA del rechazo: las pruebas estáticas solo comprobaban que las reglas CSS existían; no medían anchos, así que la tabla seguía con scroll horizontal entre 1200 y 1366 px (tabla 385-411 px contra 343-405 px útiles) y «Transferencias» se partía a 1200 px con `col-xl-7`.
- Resumen: el prefijo «RD$ » de contado, sistema y diferencia va en `<span class="cc-moneda">` (el signo − / + se conserva) y se oculta solo en el aside desde xl; la moneda se anuncia con «Montos en RD$» en la cabecera de la tarjeta y con el caption «Resumen del cierre en RD$: ...».
- Pasos: `overflow-wrap: anywhere` solo bajo 576 px; entre 1200 y 1399 px las pestañas usan `.5rem` de relleno lateral.
- Barra móvil: `.badge { white-space: normal }` bajo 576 px; bajo 360 px la barra crece (`height: auto`, `flex-wrap`), la diferencia pasa a una segunda fila y el botón «Cómo usarme» sube a 124 px (a 320 px el texto de diferencia quedaba en 19 px de ancho y 72 de alto).
- `Tests/CierreCaja/entorno.js` quita el span `cc-moneda` al simular `.html()` para que las pruebas de texto sigan leyendo «RD$ 550.00».
- Pruebas: AV2 sin la primera aserción (ya era cierta antes); nuevas AV5 (moneda), AV6 (pestañas 1200-1399), AV7 (insignia y barra bajo 360).

## Mediciones manuales (Chrome sin interfaz, CSS real de la vista, menú de 225 px, montos RD$ 227,485.00 y chip «Faltante»)
| Ancho | Resumen útil / contenido | Scroll | «Transferencias» (alto) |
|---|---|---|---|
| 1200 px | 343 / 343 | no | 1 línea (24 px) |
| 1280 px | 376 / 376 | no | 1 línea |
| 1366 px | 412 / 412 | no | 1 línea |
| 1440 px | 443 / 443 | no | 1 línea |
| 360 px | barra 64 px, sin solape con «Cómo usarme» | n/a | 1 línea (16 px de letra .75rem) |
| 320 px | barra 87 px (2 filas), sin solape | n/a | 2 líneas (corta por letras, sin recorte) |
