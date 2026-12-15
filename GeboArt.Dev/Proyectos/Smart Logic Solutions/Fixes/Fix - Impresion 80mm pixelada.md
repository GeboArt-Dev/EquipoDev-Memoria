---
tags: [smart-logic-solutions, fix]
---
# Fix - Impresion 80mm pixelada (issue #149, v2.20.5)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Estado: implementado en la rama local `fix/149-impresion-80mm` (sin commit). Pendiente QA y prueba en la impresora física.

## RCA
- Los comprobantes son HTML impreso con `window.print()` (ventana nueva en `Global.imprimirTicket`, iframe en `Hoja_Despacho.js` y `Punto_Venta.js`). No hay canvas, imagen, PDF ni html2canvas en ningún comprobante de 80 mm; no se rasteriza nada en el navegador.
- Se diseñaba a 80 mm (`@page{size:80mm auto}`, cuerpo `width:80mm` o 76 mm) pero la EPSON imprime 72 mm (576 puntos). El controlador reduce la página al 90 % y deforma los trazos finos del texto normal; la negrita, más gruesa, sobrevive.
- El texto normal era Arial de 8 a 11 px (a veces cursiva) con grises (`#ddd`, `#ccc`, `#eee`) y filas con fondo `#f0f0f0` / `#2b3035`. La térmica es binaria: los grises y el antialiasing se traman en puntos sueltos.
- El test de la impresora sale nítido porque usa su fuente interna ESC/POS a 203 dpi.

## Decisión 72 vs 80 mm
Contenido fijo a 72 mm (cuerpo `width:72mm`) y `@page{size:auto;margin:0}`: así el controlador usa el papel que tenga configurado (72 u 80 mm) y el contenido siempre cabe en el área imprimible, sin reducción. Declarar `size:72mm` obligaba a que el papel del driver coincidiera exacto.

## Cambios
- `Global.TICKET_80` (ANCHO_MM, CSS) usado por `Global.imprimirTicket`: 72 mm, negro puro (`*{color:#000!important;opacity:1!important}`), peso 600, 12 px, sin sombras, `print-color-adjust:exact`.
- Todos los comprobantes: mínimo 12 px, sin fondos grises (la fila resaltada usa negrita 800 y bordes de 2 px), líneas negras, sin cursiva, ancho 72 mm. Cabecera de firmas: negro puro con texto blanco.
- Novedad interna 2.20.5 en `Notas_Version.js` (validada con `validar-nota.mjs`, válida) y clave `2026-12-v2205` en `Tutor.js`; README con la 2.20.5.

## Archivos (bajo CapaPresentacionAdmin)
`Js/Global.js`, `Js/Cierre_Caja/Cierre_Caja_Ticket.js`, `Js/Despacho/Hoja_Despacho.js`, `Js/Punto_Venta.js`, `Js/Notas_Version.js`, `Js/Tutor.js`, `Views/Home/_Detallado_Delivery_Asignada.cshtml`, `_Detallado_Envios_Asignada.cshtml`, `_Imprimir_Factura_Delivery_Recibidas_Total.cshtml`, `_Resumido_Delivery_Asignacion.cshtml`, `_Resumido_Envios_Asignacion.cshtml`, `Views/Reportes/Pago_Delivery_Reporte.cshtml`, `Views/Reportes/Reporte_Delivery.cshtml` (solo los tickets de 80 mm; los A4 no se tocan). Más `README.md`, `Tests/CierreCaja/cierre-caja-ticket.test.js` y `Tests/CierreCaja/ticket-80mm-nitidez.test.js` (nuevo).

## Revisión del code-reviewer (cambios pedidos)
- Mayor: las filas de resumen con `flex-wrap:nowrap !important` y etiqueta `nowrap; flex-shrink:0` cortaban montos largos a 72 mm (245 px útiles). Ahora `.resumen-row`/`.resumen-row-flex` usan `flex-wrap:wrap`, la etiqueta puede encogerse o partirse y `.field-value` lleva `margin-left:auto; white-space:nowrap`: el monto pasa a la línea siguiente alineado a la derecha. Aplicado en `_Resumido_Delivery_Asignacion`, `_Resumido_Envios_Asignacion`, `_Imprimir_Factura_Delivery_Recibidas_Total`, `Pago_Delivery_Reporte` y `Reporte_Delivery`.
- Medición con Chrome headless (`mk.js`, 272 px = 72 mm, todos los importes en `RD$ 1,234,567.00`): ninguna fila ni tabla desborda; cada sección mide 272 px.
- Menor: quitadas las líneas en blanco que dejó la cursiva eliminada en `.nota-mini` y `.hint-text`.
- Columna del importe: las tablas de detalle (`table-layout:fixed`) tenían columnas iguales de 64 px y «123,456.00» se salía 10 px. Se añadió `<colgroup>` (última columna 100 px; en las de delivery también 28 px el número y 118 px la factura) en `_Detallado_Envios_Asignada`, `_Detallado_Delivery_Asignada` y los tickets detallados de `Pago_Delivery_Reporte` y `Reporte_Delivery`. Medido con Chrome headless a 272 px con filas reales: sin desbordes. Test N11.
- Tests N9 (sin `flex-wrap:nowrap`, sin etiqueta nowrap+shrink 0, valor con `margin-left:auto`) y N10 (sin líneas en blanco dentro de reglas).

## Compatibilidad con cualquier térmica (requisito del dueño)
- Datos de la EPSON (GD307): 48 caracteres por línea con fuente A y 64 con fuente B, 576 puntos = 72 mm a 203 dpi, Print Density Normal, red 192.168.5.125:9100.
- Diseño adaptable: `width:100%` y `max-width:72mm` (centralizado en `Global.TICKET_80`; en 80 mm queda en 72 mm, en 58 mm usa todo el papel imprimible sin escalar). `<colgroup>` en porcentajes (se quitaron 28/118/100 px y los anchos de 25/85 px de las filas), logos y QR con `max-width:100%`, renglones de hora con una línea flexible, firmas con `min-width:0` y `overflow-wrap:anywhere`.
- Medición (Chrome headless, `mk3.js` + `rows2.js`, facturas de 9 dígitos y RD$ 1,234,567.00) a 181 px (48 mm), 272 px (72 mm) y 287 px (76 mm, queda en 272): 0 desbordes en los 11 comprobantes. Hoja de despacho y Punto de venta no se midieron (CSS equivalente).
- Compilación con `MvcBuildViews=true` sin errores. Tests N12 (sin anchos fijos > 48 mm, `max-width:72mm`, logos y QR) y N13.

## Guía de configuración del controlador (cualquier impresora térmica)
1. Papel: igual al ancho real del rollo (58, 72 u 80 mm) o «Roll Paper» de ese ancho.
2. Márgenes: ninguno.
3. Escala 100 %; sin «ajustar a página» ni «reducir al área imprimible»; en Chrome, Más ajustes > Escala 100 % y sin encabezados ni pies.
4. Sin tramado (halftone) ni ahorro de tóner; resolución máxima.
5. Opcional: si el texto sale claro, subir la densidad de impresión del firmware (Print Density) un paso, empezando desde Normal.

## Pruebas
- Nuevas N1 a N14 (14): sin `size:80mm`/76-80 mm, sin grises ni cursiva ni opacidad, sin `font-size` < 12 px, `Global.TICKET_80`, `imprimirTicket`, render del cierre y del retiro, hoja de despacho, barrido de todo `Js` y `Views`.
- JS: 974 de 974 en verde (antes 943). C#: 2630 aprobados, 0 fallidos (incluye el análisis Razor de las 75 vistas). Compilación de la solución en Debug sin errores.

## Qué falta verificar en la impresora física
Imprimir un cierre, un retiro, una asignación detallada y una hoja de despacho en la EPSON y comprobar nitidez del texto normal. Configuración del controlador:
- Papel: Roll Paper 72 mm (o 80 mm con área imprimible de 72 mm), sin márgenes.
- Escala 100 %, sin «ajustar a página»; en Chrome, Más ajustes > Escala 100 % y sin encabezados ni pies.
- Sin tramado/halftone; resolución máxima (203 dpi), sin «ahorro de tóner».
- Revisar el logo (`Logo_Blanco_Negro.webp`): no se tocó, si sale tramado hay que reexportarlo en blanco y negro puro.
Mejora posterior (fuera de alcance): impresión ESC/POS en modo texto.

## Rebase sobre development (revisión)
- La 2.20.3 ya la había publicado #139: se pasó a fast-forward sobre `origin/development` (stash con tag y `apply`), se resolvieron Notas_Version.js, Tutor.js y README.md conservando lo de #139 y esta nota queda como 2.20.5 (solo Interno, clave `2026-12-v2205`). `VERSION` queda en 2.20.3 (no se toca).
- `.tk` del ticket del cierre con `overflow-wrap:anywhere` (test N14). C#: 2631 aprobados; `MvcBuildViews=true` sin errores.

## Segunda sincronización (development en 2.20.4, #146)
Fast-forward con stash etiquetado; nota pasada a 2.20.5 (Interno, clave `2026-12-v2205`; Cliente v2204 y Delivery v2203 de development). JS 974 de 974 (desaparece el fallo de pago-liquidacion-gestion). C#: 2630 de 2631; falla Rev M6 (BotEntradaKeepAliveTests espera el mensaje de CI antiguo, #146 lo cambió), previo a este fix. `MvcBuildViews=true` sin errores.
