---
tags: [smart-logic-solutions, review]
---
# Review: ajustes visuales del Cierre de caja, Stitch (v2.19.1, issue #197)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `fix/197-cierre-caja-visual`, cambios sin commitear contra `origin/development`. Relacionado con: [[Fix - Cierre de caja ajustes visuales Stitch]], [[ADR 017 - Cierre de caja diseño Stitch]], [[Review - Cierre de caja diseño Stitch]] y [[QA - Cierre de caja ajustes visuales Stitch]].

## Veredicto (primera pasada, 14/12/2026): CAMBIOS REQUERIDOS
1 Bloqueante, 1 Mayor, 3 Menores y 2 Sugerencias.

## Pruebas que ejecutó el revisor
- JS (suites del CI): 893 de 893 en verde.
- C# (`WhatsAppUnitTests.exe`): 2596 aprobadas, 0 fallidas.
- Medición en Chrome sin interfaz con el CSS real del repo y el menú lateral de 225 px:

| Ancho | Aside útil | Tabla con montos de 6 cifras | Tabla con montos de 5 cifras | «Transferencias» en el paso 2 |
|---|---|---|---|---|
| 1200 | 343 px | 411 px: hay scroll | 385 px: hay scroll | se parte a mitad de palabra |
| 1280 | 376 px | 411 px: hay scroll | 385 px: hay scroll | 1 línea |
| 1366 | 405 px | 411 px: hay scroll | cabe | 1 línea |
| 1440 | 443 px | cabe | cabe | 1 línea |
| 360 | — | — | — | 1 línea; la barra no desborda; «Cómo usarme» no solapa |
| 320 | — | — | — | se parte; la diferencia de la barra se queda con 34 px |

## Hallazgos
- **[Bloqueante]** `Cierre_Caja.js:1164-1166` y `Cierre_Caja.cshtml:74-77`: el criterio 1 del #197 no se cumple; el resumen del aside sigue con scroll horizontal entre 1200 y 1366 px. **Solución medida:** envolver el prefijo «RD$ » en `<span class="cc-moneda">` (contado, sistema y diferencia, respetando el signo), ocultarlo solo en el aside desde xl, cambiar el caption a «Resumen del cierre en RD$: contado, sistema y diferencia», añadir el texto visible «Montos en RD$» y una prueba AV5. Sin el prefijo, la tabla mide 343 px a 1200 y 376 px a 1280.
- **[Mayor]** `Cierre_Caja.cshtml:81` junto con `:152`: con `col-xl-7` y `overflow-wrap: anywhere` global, «Transferencias» se parte a 1200 px (regresión). **Solución:** padding lateral de `.5rem` en `#ccPasos .nav-link` entre 1200 y 1399.98 px, y `overflow-wrap: anywhere` solo bajo 576 px.
- **[Menor]** El ADR 017 sigue diciendo `col-xl-8/4`. Añadir una adenda «v2.19.1: aside `col-xl-5`, principal `col-xl-7` (#197)».
- **[Menor]** `Cierre_Caja.cshtml:80`: a 320 px, la insignia «Faltante» con `nowrap` puede invadir el total. Añadir `#ccBarraMovil .cc-barra-dif .badge { white-space: normal; }` bajo 576 px.
- **[Menor]** `cierre-caja-ajustes-visuales.test.js:18`: la primera aserción de AV2 ya era cierta antes del cambio. Dejar solo la del grupo derecho y documentar que la verificación de ancho es manual.
- **[Sugerencia]** `body:has(#ccBarraMovil...)` está bien acotado a la vista. Sin `:has`, el botón vuelve al comportamiento anterior; no hace falta alternativa por JS.
- **[Sugerencia]** `.75rem` en móvil: comprobar el zoom al 200 % (WCAG 1.4.4).

## Comprobado sin hallazgos
- Solo frontend: sin cambios de servidor, datos, `.csproj` ni `Web.config`.
- No vuelve el desborde de 768-1279 px (Fix 2.17.2/2.17.3).
- El encabezado queda en una fila desde xl.
- Novedades 2.19.1 «Corregido» con «Dónde:» y `para: ["Interno"]`; `Tutor.js` `2026-12-v2191`; README actualizado; ningún test fija la versión; sin secretos.

## Revalidación 14/12/2026
Veredicto: **CAMBIOS REQUERIDOS** (1 Bloqueante, 1 Menor). Las correcciones de la revisión anterior están bien; falla la base de la rama.

| Ancho | Aside útil | Tabla (6 / 5 cifras) | «Transferencias» |
|---|---|---|---|
| 1200 | 343 px | 343 / 343: sin scroll (sin margen) | 1 línea |
| 1280 | 376 px | 376 / 376: sin scroll | 1 línea |
| 1366 | 412 px | 412 / 412: sin scroll | 1 línea |
| 1440 | 443 px | 443 / 443: sin scroll | 1 línea |
| 360 | — | barra de 64 px sin desborde; ayuda sin solape | 1 línea |
| 320 | — | barra de 87 px; ayuda encima de la barra | se parte (aceptable en reflow) |

- Bloqueante anterior (scroll en el aside): resuelto con `.cc-moneda` oculto en el aside xl y «Montos en RD$» en cabecera y caption.
- Escape y signo: `esc` primero y reemplazo literal después; sin vía de XSS; el signo queda fuera del span.
- Mayor anterior («Transferencias» partida): resuelto. Menores anteriores: resueltos.
- Pruebas: JS 896 de 896 (AV5–AV7 nuevas); C# 2596 aprobadas, 0 fallidas.

### Hallazgos
- **[Bloqueante] Rama desactualizada:** `origin/development` ya está en v2.20.0 (PR #198, #136) y hay conflictos en `Notas_Version.js`, `Tutor.js` y `README.md`. Fusionar `origin/development`, pasar la nota a 2.20.1, `NOVEDADES.Interno = '2026-12-v2201'` (conservando `Delivery: '2026-12-v2200'`), entrada v2.20.1 del README encima de la v2.20.0 y repetir las suites.
- **[Menor]** `Tests/CierreCaja/entorno.js:18`: el mock de `html()` quita `cc-moneda` en todas las suites; aceptable porque AV5 fija el marcado, pero conviene documentarlo en el propio archivo.
- **[Sugerencia]** A 1200 px no queda margen: montos de 7 cifras volverían a mostrar scroll. Comprobarlo en development.

## Revisión final 14/12/2026 (tras fusionar development v2.20.0)
Veredicto: **APROBADO (LISTO PARA MERGE)**. Sin marcadores de conflicto; el código del #136 en `Cierre_Caja.js` queda intacto y `moneda()` solo afecta a `Html_Resumen` (en la ventana de validación el prefijo «RD$» se sigue viendo). Cambio en `notas-version.test.js` legítimo: Interno (`2026-12-v2201`) debe ser igual o posterior a Delivery, sin fijar versión. JS 942 de 942 y C# 2607 aprobadas, 0 fallidas. Validador de notas: 2.20.1 válida. Commit local `b183802` `fix(cierre-caja): …` (sin push ni PR, por decisión del dueño). Pendiente: comprobación en development con montos de 7 cifras a 1200 px.
