---
tags: [smart-logic-solutions, qa]
---
# QA - Cierre de caja ajustes visuales Stitch (v2.19.1, issue 197)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Fix: [[Fix - Cierre de caja ajustes visuales Stitch]]. QA previa: [[QA - Cierre de caja diseño Stitch]].

## Veredicto inicial: RECHAZADO (superado por la revalidación del 14/12/2026: APROBADO)

Motivo: el criterio 1 del #197 (resumen sin scroll horizontal ni montos partidos entre 1200 y 1440 px) no se cumple a 1200 px y es dudoso a 1280 px. El aside `col-xl-5` con la tabla compacta y `nowrap` sigue siendo más angosto que la tabla. Los otros tres criterios se cumplen por análisis estático.

## Medición del ancho (criterio 1)
Método: Chrome headless con `bootstrap.min.css` y `Site.css` del repo (misma fuente system-ui/Segoe UI). Se renderizó la tabla con las reglas nuevas (`.8125rem`, padding lateral `.3rem`, `nowrap`) y se midió su ancho intrínseco.

| Caso de la tabla compacta nowrap | Ancho |
|---|---|
| Contado y Sistema «RD$ 227,485.00», Diferencia «RD$ 0.00» (sin signo) | 385 px |
| Contado y Sistema «RD$ 227,485.00», Diferencia «− RD$ 150.00» | 412 px |
| Los tres montos «RD$ 227,485.00» con signo y chip «Faltante» | 426 px |
| Los tres montos «RD$ 12,485.00» con signo y chip | 404 px |
| Los tres montos «RD$ 2,485.00» con signo y chip | 381 px |

Ancho útil del aside (tarjeta con padding de 16 px por lado y gutter de 16 px). Se calibra con el dato del propio #197: a 1280 px el `col-xl-4` deja 288 px, lo que implica una fila de unos 1008 px. Con ±24 px de incertidumbre por la barra de scroll, el ancho es el mismo menos 1 px por cada px de viewport:

| Viewport | Ancho útil `col-xl-5` | Peor caso de tabla | Resultado |
|---|---|---|---|
| 1200 px | 339 a 349 px | 381 a 426 px | No cabe: scroll horizontal (`.table-responsive`) |
| 1280 px | 372 a 382 px | 381 a 426 px | No cabe con montos de 6 dígitos; al límite con montos de 4 dígitos |
| 1440 px | 439 a 449 px | 381 a 426 px | Cabe (7 dígitos o más, 459 px, no) |

Con `nowrap`, la tabla ya no parte los montos en dos líneas. Pero el contenido sobrepasa el ancho y reaparece la barra de scroll horizontal dentro de la tarjeta, que es el hallazgo 1 del issue. El texto de las notas del fix («La tabla del resumen necesita 377 px») se refería al ancho con montos partidos. Con `nowrap` la tabla necesita más.

Columna principal `col-xl-7` a 1200 px: unos 507 px útiles. El contador en tarjetas (`minmax(10.5rem, 1fr)`, 168 px) pasa de 3 a 2 columnas a 1200 px y se mantiene en 3 a partir de unos 1280 px. Los 3 pasos miden unos 160 px cada uno y sus textos se pliegan. No hay desborde, pero el contador queda más alto a 1200 px. Cambio menor que conviene revisar en el navegador.

## Tabla de verificación

| Criterio del #197 / punto QA | Evidencia | Resultado |
|---|---|---|
| 1. Resumen sin scroll ni montos partidos, 1200 a 1440 px | `.cc-tabla-resumen` + `nowrap` + `col-xl-5`; ver medición: la tabla (381 a 426 px) excede el aside a 1200 px (339 a 349) y, con montos de 6 dígitos, a 1280 px (372 a 382); AV1 solo valida que la regla exista, no el ancho | FALLA |
| 2. Encabezado en una fila desde 1200 px | `flex-xl-nowrap` en la fila y `flex-xl-nowrap flex-xl-shrink-0` en los controles; controles de unos 640 px y el título absorbe el resto plegándose; test AV2 | OK |
| 3. Títulos de los pasos completos a 360 px | `.75rem` + `overflow-wrap: anywhere`; «Transferencias» mide 80 px y el espacio útil por paso es de unos 86 px; test AV3 | OK |
| 4. Barra inferior sin solapamiento a 360 px | total y botón `nowrap`, diferencia flexible `min-width: 0`, botón de ayuda `bottom: 76px` (barra de 64 px + 12 px) con z-index 1040 sobre 1030; test AV4. Contenido ≈ 100 + 110 + gaps cabe en 336 px | OK |
| 5. Sin cambios de reglas, datos ni backend | `git diff origin/development`: solo `cshtml`, `Cierre_Caja.js` (una clase CSS), `Notas_Version.js`, `Tutor.js`, README y tests; ningún `.cs`, SQL ni contrato | OK |
| Sin regresión de desborde 768 a 1279 px (2.17.2) | La tarjeta `d-xl-none` del resumen mediano no cambia; las reglas nuevas del aside están bajo `min-width: 1200px`. Efecto lateral: a 1200 px el contador pasa a 2 columnas | OK (con nota) |
| Regla `body:has(...)` limitada | Está dentro del `<style>` de la vista, en `@media (max-width: 575.98px)`, y solo aplica si `#ccBarraMovil` no tiene `d-none`. Precedente en el repo: `body:has(.ac-franja)`. No hay alternativa sin `:has`: en navegadores sin soporte el botón sigue sobre «Ver resumen» (riesgo bajo en 2026) | OK (hallazgo menor) |
| Pruebas JS | `node --test` con las suites del CI: 893 aprobadas, 0 fallidas | OK |
| Pruebas C# | `csc` con la lista del CI: 2596 aprobadas, 0 fallidas | OK |
| MSBuild | `/restore /p:RestorePackagesConfig=true`, Debug, sin errores | OK |
| Novedades | Entrada 2.19.1 solo en `corregido`, 3 puntos con `para: ["Interno"]` y «Dónde:»; clave `Tutor.js` `Interno: '2026-12-v2191'`; README con el registro v2.19.1 y 893 / 2596 | OK |
| Pruebas sin fijar versión | Búsqueda de `2.19.1` y `v2191` en `Tests/`: solo en la prueba nueva de CSS, que no fija la versión | OK |
| Prueba real en navegador | Pendiente: la hace el orquestador tras el despliegue (1200, 1280, 1440 y 360 px) | PENDIENTE |

## Bugs

### B1 (Alta): el resumen sigue desbordando a 1200 y 1280 px
- Pasos: abrir Cierre de caja con facturas del día, viewport de 1200 px (o 1280 px) con el menú lateral abierto y montos de varios cientos de miles.
- Esperado: la tabla del resumen cabe sin scroll horizontal ni montos partidos.
- Obtenido: la tabla nowrap mide 381 a 426 px y el aside útil unos 339 a 349 px a 1200 px y unos 372 a 382 px a 1280 px. Aparece la barra de scroll horizontal en `.table-responsive`. Los montos ya no se parten.
- Sugerencia al dev (no se aplicó): reducir la tabla, por ejemplo con `Sistema` y `Diferencia` apilados o con la etiqueta del chip debajo; o ensanchar el aside a `col-xl-6` en 1200 a 1399 px; o abreviar el encabezado «Transferencias»; y ajustar AV1 para que la prueba mida la regla de ancho (p. ej. `overflow-x: visible` o `min-width: 0` verificables).

### B2 (Baja): sin alternativa si el navegador no soporta `:has`
- El botón «Cómo usarme» queda sobre «Ver resumen» en navegadores sin `:has`. Opcional: añadir `padding-right` a la barra o clase en `body` desde JS.

### B3 (Baja): el contador a 1200 px pasa de 3 a 2 columnas por `col-xl-7`
- Esperado: sin cambio de densidad. Obtenido: más altura. No bloquea.

## Pendiente
- Prueba visual en development.slsrd.com a 1200, 1280, 1440 y 360 px tras corregir B1.

## Revalidación 14/12/2026

Método: Chrome headless con `site-styles.min.css`, `SLS_Modulos_Comunes.css`, el `<style>` real de la vista, menú lateral de 225 px y marcado generado por `Html_Resumen`. Resumen con montos de 6 dígitos («RD$ 227,485.00», «RD$ 352,915.50», diferencia «− RD$ 1,250.00») y chip «Faltante». Se repitió con 15 px de scrollbar para el peor caso.

| Medición | Resultado | Veredicto |
|---|---|---|
| Resumen a 1200 / 1280 / 1366 / 1440 px (ancho útil sin / con scrollbar) | 343 / 376 / 412 / 443 px (337 / 370 / 406 / 437); `scrollWidth` = `clientWidth` en todos | OK: sin scroll horizontal ni montos partidos (B1 resuelto) |
| «Transferencias» a 1200 / 1280 / 1366 / 1440 px | 107 px, 1 línea (24 px de alto) en todos; «Arqueo de efectivo» y «Retiros y mensajeros» se pliegan por palabra a 1200-1280 | OK |
| 360 px: pasos y barra | «Transferencias» 80 px en 1 línea; barra de 64 px sin desborde (scroll = client = 345); sin solape con «Cómo usarme» (ayuda a 520, barra a 576) | OK |
| 320 px: pasos y barra | Títulos completos (con salto en mitad de palabra por `overflow-wrap`); barra con la diferencia en 2.ª fila (87 px), `scroll` = `client` = 305, sin solape (ayuda a 472, barra a 553) | OK |
| Accesibilidad de los montos | `.cc-moneda` (`display: none`) solo en el aside xl; el contexto de moneda queda en el `caption` («Resumen del cierre en RD$: …») y en el texto visible «Montos en RD$». En la tarjeta mediana, la hoja móvil y la ventana de validación el «RD$» se muestra completo | OK |
| Pruebas JS del CI | 896 aprobadas, 0 fallidas (AV5 y AV6 nuevas) | OK |
| Pruebas C# | 2596 aprobadas, 0 fallidas | OK |
| MSBuild `/restore /p:RestorePackagesConfig=true` | Sin errores | OK |

- B1 resuelto. B2 (sin alternativa a `:has`) y B3 (contador de 3 a 2 columnas a 1200 px) siguen como observaciones menores, no bloqueantes.
- El cambio del `html()` del stub en `entorno.js` solo quita el `span` para las comparaciones de texto; no afecta producción.
- Pendiente para el orquestador: prueba visual en development.slsrd.com a 1200, 1280, 1440 y 360 px.

### Veredicto final: APROBADO
