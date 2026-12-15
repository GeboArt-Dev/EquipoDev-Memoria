---
tags: [Smart Logic Solutions, fix]
---
# Fix - 280 filtros de pago compactos

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Issue #280, versión objetivo 2.31.3 (sin commit; la sube el CI).

## Problema
La Consulta de Facturación Entrega Domicilio mostraba cuatro filas de chips: Coordinación WhatsApp, Método, Transferencia e «Con incidencia de pago».

## Solución
- Coordinación WhatsApp no cambia (chips con scroll horizontal ordenado).
- Método, Transferencia e incidencia pasan a un control «Filtros de pago» en `WA_Pago_Metodo.js` (`htmlFiltros`): botón con `aria-expanded`/`aria-controls`, insignia con el nº de filtros activos (`aria-live`), dos selects con etiqueta y conteo por opción («Efectivo (12)», las de 0 al final y atenuadas salvo la elegida), casilla de incidencia y «Limpiar».
- Misma lógica: `coincide`, `contadores`, `cons.filtro`. No había persistencia en navegador y sigue sin haberla.
- El pliegue usa estado propio (`cons.abierto`) y no el collapse de Bootstrap, para que el repintado de conteos no lo cierre; se conserva el foco tras repintar.
- CSS en `WhatsAppBot.css` (`.wa-pago-*`), válido a 800 px (campos con wrap).

## Pruebas
JS 1281 en verde (`wa-pago-metodo.test.js`: filtros ajustados + 2 nuevas); C# 3277 en verde; compilación Debug correcta. Sin migración.

## Novedades
Nota 2.31.3 (Mejorado, Interno) en `Notas_Version.js`; `NOVEDADES.Interno` = `2026-12-v2313` en `Tutor.js`; README actualizado.
