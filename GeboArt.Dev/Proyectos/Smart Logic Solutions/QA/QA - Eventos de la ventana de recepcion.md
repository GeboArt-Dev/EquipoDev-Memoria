---
tags: [Smart Logic Solutions, qa]
---
# QA - Eventos de la ventana de recepcion (v2.14.1, issue #124)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Worktree `D:\GeboArt.Dev\SLS-wt-124`, rama `fix/124-recepcion-eventos`, cambios sin commit. Fix: [[Fix - Eventos de la ventana de recepcion]].

## Verificacion
| Criterio | Test asociado | Resultado |
|---|---|---|
| Recarga completa: script sin jQuery, los eventos se enlazan al abrir la ventana | TJ-REG1, TJ-REG4 | OK |
| Cada apertura repetida no duplica handlers (`off(".ccrec")` + `on`) | TJ-REG2, TJ-REG4 (abre masiva 2 veces, 1 handler por selector) | OK |
| Todas las ventanas (masiva, individual, lista) pasan por `asegurarDom` | TJ-REG3 | OK |
| `input` en `#ccRecTransf` recalcula el efectivo esperado (600 -> 500; `#ccRecEfEnt` = 500.00) | TJ-REG4 (nuevo, flujo completo) | OK |
| Submit de `#ccRecForm` hace `preventDefault` (sin recarga) y llama a `Caja_Recepcion_Registrar` | TJ-REG4 | OK |
| Carga SPA (`$('#main-content').load`): jQuery ya existe, `iniciar()` enlaza al cargar y `asegurarDom` re-enlaza sin duplicar | TJ-REG2 (iniciar + enlazarEventos + abrir no suman handlers); por diseno, los handlers cuelgan de `document` | OK |
| Novedad 2.14.1 valida | `validar-nota.mjs` audiencia usuario | OK |

TJ-REG4 es un caso anadido por QA en `Tests/CierreCaja/caja-recepcion.test.js` (jQuery simulado con registro de handlers delegados en `document`, no jsdom; no hay jQuery real ni jsdom disponibles en el repo).

## Resultados literales
- `node --test` (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja; Node v26.13.0): `tests 590 / pass 590 / fail 0`.
- csc con las 40 fuentes del workflow + `WhatsAppUnitTests.exe`: `csc exit=0` (solo warnings), `RESULTADOS QA: 2114 APROBADOS, 0 FALLIDOS`.
- MSBuild Debug `SLS_MVC.sln`: exit 0, sin errores.
- `validar-nota.mjs ... --version 2.14.1`: `Resultado: válida` (exit 0). Aviso: no hay configuracion de notas para el proyecto, usa defaults.

## Otros scripts con dependencia de jQuery al cargar (no corregidos)
Busqueda de `if (window.jQuery)`, `raiz.jQuery(...)`, `$(function`, `$(document).ready` y `$`/`jQuery` a nivel superior en `Js` y `Views`.
- OK, con respaldo `DOMContentLoaded`/`readyState`: Cierre_Caja.js, Cierre_Caja_Historial.js, Recogida_Config.js, Hoja_Despacho.js, Empresas.js, Empresa_Anticipo.js, Entrega_Liquidacion_Registrar.js, Etiqueta_Despacho/Envio.js, Home_Empresas*.js, Ruta_Mensajeros.js, WA_Api.js, WA_Config_Panel.js, WA_Listas_Ruta.js, WA_Panel.js.
- OK, usan `raiz.jQuery` solo al invocarse (despues de cargar): Cierre_Caja_Autorizacion/Detalle/Impresion/Retiro/Trazabilidad.js. Layout.js, Tutor.js, Entrenamiento.js, Notas_Version.js, Global.js se cargan en el layout tras el bundle. `Delivery/Index.cshtml` pone sus `$()` dentro de `window.CargarDatosHome`.
- **Hallazgo H1 (menor, fuera de #122/#130/#124)**: `Js/Delivery/Delivery.js:9` ejecuta `$.fn.dataTable.ext.search.push(...)` a nivel superior; `Views/Delivery/Delivery.cshtml:80` lo incluye. En recarga completa de esa vista (modulo Mensajeros) corre antes de jQuery y lanza `ReferenceError: $ is not defined`, dejando sin cargar el resto del script. Afecta solo al modulo Mensajeros. Pendiente de confirmar en navegador (QA no tiene navegador).
- Ningun otro script que afecte funciones de #122, #130 o #124 presenta el patron. `Caja_Recepcion.js` era el unico (`if (raiz.jQuery) raiz.jQuery(...)` sin respaldo); queda cubierto por el fix.

## Otros hallazgos
- **H2 (documentacion, menor)**: README y nota del fix dicen 589 pruebas JS; con TJ-REG4 son 590. Actualizar el README al integrar.
- **H3 (observacion)**: no se pudo verificar en navegador real (recarga completa) ni sin el fix en TJ-REG4 (no se modifica produccion); la prueba se apoya en que, sin `enlazarEventos()` en `asegurarDom`, el conteo de handlers tras abrir seria 0.

## Bugs
Ninguno en la correccion.

## Veredicto: **APROBADO**
