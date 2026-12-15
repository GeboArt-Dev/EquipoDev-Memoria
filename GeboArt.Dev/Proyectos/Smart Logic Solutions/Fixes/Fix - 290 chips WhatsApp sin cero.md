---
tags: [Smart Logic Solutions, fix]
---
# Fix 290 - chips de Coordinación WhatsApp sin los de conteo 0

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Issue #290, versión 2.31.4 (sobre 2.31.3). Fix rápido autorizado por el dueño, sin spec ni ADR.

## Requisito
En Consulta («Facturación Entrega Domicilio») la fila «Coordinación WhatsApp» muestra solo los chips con conteo mayor a 0.

## Decisiones
- `WAChips.htmlFiltros` recibe la opción `ocultarCeros` (opt-in). Solo `WA_Panel.js` (Consulta) la activa; Facturas API (`WA_Api.js`) conserva el comportamiento anterior.
- Siempre visibles: «Todas» y el chip activo (aunque valga 0, para poder quitarlo).
- En modo `cargando` (puntos «…») y `error` no se oculta ninguno, para evitar parpadeo. Al repintar los conteos en modo `ok` aparecen o desaparecen.
- «Mensaje no entregado» pertenece a la pantalla Sin coordinar (botón estático propio, no WA_Chips); no se tocó.
- Misma lógica de filtrado (`coincide`) y accesibilidad (`role=group`, `aria-pressed`) sin cambios.

## Archivos
`CapaPresentacionAdmin/Js/WhatsAppBot/WA_Chips.js`, `WA_Panel.js`, `Notas_Version.js`, `Tutor.js` (NOVEDADES Interno 2026-12-v2314), `README.md`, `Tests/WhatsAppBot/wa-filtros-ocultar-ceros-290.test.js`.

## Pruebas
3277 de C# y 1288 de JS en verde; compilación Debug correcta. Sin migración.
