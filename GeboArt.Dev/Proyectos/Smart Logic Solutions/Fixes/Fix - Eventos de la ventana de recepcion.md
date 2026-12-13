---
tags: [Smart Logic Solutions, fix]
---
# Fix - Eventos de la ventana de recepcion (v2.14.1, issue #124)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Sintoma
En development, tras recargar `/Home/Home_Administrador` y abrir Asignacion, Recibir todas mostraba la ventana `#ccRecModal` sin eventos: no se recalculaba el efectivo, no se registraba. `jQuery._data(document,'events')` no tenia handlers `ccrec`; llamar a `CajaRecepcion.iniciar()` a mano lo arreglaba.

## Causa raiz
`Views/Shared/_Layout.cshtml` renderiza el cuerpo (`@RenderBody()`, linea 125) antes de cargar `main-bundle.min.js` (jQuery, linea 272). En recarga completa, los `<script>` de la vista corren sin jQuery. `Caja_Recepcion.js` solo programaba `iniciar()` con `if (raiz.jQuery) raiz.jQuery(...)`, asi que nunca se programaba. En carga SPA (`$('#main-content').load`) jQuery ya existe y funcionaba.

## Arreglo
- `Caja_Recepcion.js`: `asegurarDom()` (la usan masiva, individual, lista y cobro) llama a `enlazarEventos()`, idempotente porque hace `off(".ccrec")` antes de `on`. Se conserva el arranque con jQuery y se exporta `enlazarEventos`.
- Revision de los demas scripts: la lista, el detalle y Anular cobro enlazan sus eventos al abrir (`abrirLista`/`abrirCobro`, espacios `ccreclista`/`ccreccobro`); `Cierre_Caja_Trazabilidad.js` no se autoarranca, lo llama `Cierre_Caja_Historial.js` tras estar jQuery listo; `Cierre_Caja.js` e `Cierre_Caja_Historial.js` usan `DOMContentLoaded`/`readyState` (tras el bundle); `Caja_Recepcion_Reglas.js` es puro, sin jQuery. Ninguno dependia del mismo fallo.

## Pruebas
`Tests/CierreCaja/caja-recepcion.test.js`: TJ-REG1 (sin jQuery al cargar, handlers al abrir), TJ-REG2 (abrir varias veces no duplica), TJ-REG3 (asegurarDom enlaza). Sin el arreglo las 3 fallan. JS 590/590 con TJ-REG4 del QA; C# 2114/0; MSBuild Debug sin errores.
