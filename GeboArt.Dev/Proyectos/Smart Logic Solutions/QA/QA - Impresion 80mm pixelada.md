---
tags: [smart-logic-solutions, qa]
---
# QA - Impresion 80mm pixelada (#149, v2.20.3)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Verificacion
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1 Cierre de caja nitido en todos sus textos | ticket-80mm-nitidez N3, N6 (render real de cierre y retiro: sin <12px ni grises) + render Chrome headless | OK |
| 2 Sin escalado: diseno = area imprimible (72 mm) | N1 (sin size:80mm ni 76/80mm), N4 (TICKET_80 72mm, @page auto) + Chrome: body 272.13 px = 72 mm, maxRight 272.13 (sin desborde) en cierre y retiro | OK |
| 3 Resto de comprobantes iguales | N1-N3 sobre los 11 comprobantes + grep global (sin restos en tickets) | OK |
| 4 Prueba fisica EPSON | No verificable en entorno | PENDIENTE |
| 5 Novedades y README | Notas_Version.js 2.20.3 (sintaxis OK), Tutor.js NOVEDADES v2203, README v2.20.3 | OK |

## Resultados
- node --test Tests/: 951 pass / 0 fail (incluye ticket-80mm-nitidez.test.js).
- Build MSBuild Debug: correcto. Suite C# (WhatsAppUnitTests) no ejecutada: el cambio es solo JS/cshtml/README y la validacion de Notas esta cubierta por Tests/Notas en node.
- No-regresion: Global.imprimirTicket solo se invoca desde tickets (Cierre_Caja_Ticket, Home_A_F_D_Asignacion, Pago_Delivery_Reporte/Reporte_Delivery). Los @page A4 / A4 landscape (Pago_Delivery_Reporte 141, 865; Reporte_Delivery 179) y CSS_CARTA de Hoja_Despacho (letter) estan intactos.

## Bugs
Ninguno bloqueante.
- Menor/informativo: quedan font-size <12px, grises y cursiva solo en impresiones A4/carta, fuera de alcance (Hoja_Despacho.js CSS_CARTA, Pago_Delivery_Reporte.cshtml ~904-994 reporte A4 landscape, Pago_Facturas.cshtml:232 italic).
- Riesgo a validar en fisico: peso 600 con Arial puede salir mas "grueso"; texto largo podria envolver mas filas (ticket mas largo).

## Pendiente prueba fisica (EPSON, 576 puntos)
Imprimir cierre, retiro, hoja de despacho 80 mm, POS, asignaciones delivery/envios (detallado y resumido), pago delivery; confirmar nitidez, sin recorte lateral y que el driver no escale (escala 100 %).

## Veredicto: **APROBADO** (sujeto a prueba fisica)
