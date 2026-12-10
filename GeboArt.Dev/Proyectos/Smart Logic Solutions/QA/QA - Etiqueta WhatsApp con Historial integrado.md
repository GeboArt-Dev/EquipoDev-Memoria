---
tags: [smart-logic-solutions, qa]
---
# QA - Etiqueta WhatsApp con Historial integrado (v2.10.1)

Proyecto: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Inicio]]
Rama: `feat/chip-historial-integrado` (sin commit, sobre development v2.10.0).

## Ejecucion
| Suite | Resultado |
|---|---|
| `node --test Tests/Etiquetas Tests/Notas Tests/Liquidacion Tests/WhatsAppBot` | 383 aprobadas, 0 fallidas |
| MSBuild Debug `SLS_MVC.sln` | OK, 0 errores |
| Suite C# (`WhatsAppUnitTests.exe`, csc como el CI) | 1821 aprobadas, 0 fallidas |
| `Test_Notas*` con VERSION y AppVersion en 2.10.1 (emulando el bump del CI) | OK (Notas 001, 003 y Novedades) |

VERSION y Web.config se restauraron a 2.10.0 tras la prueba (git diff vacio sobre ambos).

## Verificacion de criterios
| Criterio | Test asociado | Resultado |
|---|---|---|
| Entrega Domicilio: chip + boton Historial = una sola pastilla `<button>` con segmento `fa-circle-info` y divisor del color del chip | wa-chips: "htmlChipHistorial: pastilla unica con estado + icono de info"; CSS `.wa-chip-btn__info` (border-left con `currentColor`) | OK |
| Facturas API: misma pastilla via `htmlCelda` con `data-wa-origen="API"` | wa-api: "Chip con orden del bot: pastilla con Historial (origen API)" | OK |
| `title` = "<detalle> · Ver historial"; `aria-label` = "<estado>. <detalle>. Ver historial" (sin detalle: "Ver historial" / "<estado>. Ver historial") | wa-chips: "el detalle del chip va en title y aria-label, escapado" | OK |
| Estados sin historial (No aplica, Por recibir, —, sin orden, cargando, error) sin boton | wa-api: "Sin chip ... no hay pastilla ni boton"; wa-chips: htmlColumna cargando/error/sin | OK |
| Facturas API: columna de acciones omite Historial solo cuando la pastilla lo tiene | wa-api: `historialEnChip` (true con orden ok; false sin orden, cargando, fila no Delivery); `WAApiPanel.boton` | OK (la rama de `boton` con `estado` real solo se cubre por lectura de codigo) |
| Entrega Domicilio: no se repite el boton aparte con pastilla | wa-chips: "doesNotMatch wa-btn-traza" y un solo `data-wa-traza` | OK |
| Mismo modal Historial: delegacion `data-wa-traza` / `data-wa-origen` | Lectura: `WA_Panel` `[data-wa-traza]:not([data-wa-origen])` y `WA_Api` `[data-wa-traza][data-wa-origen]`; el atributo es el mismo que `botonTraza` | OK |
| XSS: texto, detalle, icono, familia, id y origen escapados; origen fuera de ENVIO/API se descarta | wa-chips: "sin chip no hay boton y el texto se escapa (XSS)", origen `X"><script>` | OK |
| Redibujo de DataTables no rompe el manejador | Lectura: delegacion en `document`; `redibujar()` hace `rows().invalidate("data")` + `draw(false)` y re-renderiza ambas columnas | OK |
| 44 px tactil por `::before`, sin afectar `.form-switch` | Lectura CSS: selectores solo `.wa-chip-btn*`; `switch-css.test.js` en verde | OK |
| Pantallas con `fa-clock-rotate-left` sin regresion (Mensajero, Empresa anticipo, Listas por ruta, Envio Nacional, WA_Config) | Lectura: `botonTraza` intacto; `WA_Listas_Ruta` filtra `[data-wa-traza].wa-btn-traza`, la pastilla no es `.wa-btn-traza` y no vive en el modal de Listas | OK |
| Novedad Interna + clave aviso `2026-12-v2101` + test sin fijar version | notas-version.test.js (`notaVigente("99.0.0")`), Test_Notas C# | OK |

## Bugs
| # | Severidad | Hallazgo |
|---|---|---|
| M-1 | Menor (documentacion, corregido en README) | La entrada 2.10.1 del README decia `title="Ver historial"` (sin el detalle); el diseno y el codigo usan "<detalle> · Ver historial". Corregido en README.md. |
| M-2 | Menor (a vigilar en manual) | `.wa-chip-btn` usa `white-space: nowrap` con `max-width: 100%`: un estado de texto largo en columna estrecha podria desbordar o recortarse en la tabla apilada movil. Sin bloqueo; confirmar en navegador. |
| M-3 | Menor | `htmlColumna` con `codigoId` vacio genera `data-wa-traza=""`; `idTraza` devuelve null y el clic no abre nada (comportamiento previo equivalente en `botonTraza`). Sin impacto real: las filas traen CODIGO_ID. |

0 bloqueantes, 3 menores. README: conteo JS 383 ya coincide con el vivo; no hay otros listados de conteo JS actuales (las cifras de versiones anteriores son historicas).

## Lista de verificacion manual en navegador (pendiente)
1. Entrega Domicilio: filas con chip (En ruta, Coordinada, etc.) muestran una pastilla con icono de info; clic abre el Historial de esa factura; Enter y Espacio tambien.
2. Foco: al cerrar el Historial el foco vuelve a la pastilla; anillo de foco visible (azul 3 px).
3. Hover: la pastilla se oscurece ligeramente; el divisor se ve en el color del estado.
4. Tooltip: muestra "<detalle> · Ver historial"; lector de pantalla anuncia "<estado>. <detalle>. Ver historial".
5. Facturas API: facturas Delivery con orden muestran la pastilla y la columna de acciones solo trae Eliminar; sin orden/No aplica/Por recibir no hay boton de historial (en Envio sigue su boton aparte si aplica).
6. Cambiar filtro, orden y pagina de la tabla de Facturas API: la pastilla sigue abriendo el Historial tras cada redibujo.
7. Movil (<576 px, tabla apilada): la pastilla no desborda la celda y el area tactil mide 44 px de alto.
8. Interruptores de Opciones > Bot WhatsApp (ventana de pruebas, envio automatico): siguen dibujandose como interruptor.
9. Mensajero, Empresa anticipo, Envio Nacional y Listas por ruta: su boton Historial sigue igual y abre el modal.
10. Contraste de las 8 familias de color (azul, teal, gris, verde, cian, indigo, ambar, rojo) con el divisor: legible.

## Veredicto
**APROBADO** (383 JS y 1821 C# en verde, build OK; 0 bloqueantes, 3 menores; pendiente la lista manual).
