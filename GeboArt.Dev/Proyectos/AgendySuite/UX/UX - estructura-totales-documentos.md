---
tags: [AgendySuite, ux]
fecha: 2026-11-25
estado: Diseno definido para implementacion solicitada
---
# UX - Estructura de totales de documentos
Proyecto: [[AgendySuite]]
Spec: [[Spec - estructura-totales-documentos]]

## Composicion
Resumen compacto integrado en su ubicacion actual; no cambiar shell, notas, footer ni tablas de items. Dos columnas coherentes en todas las filas: etiqueta flexible a izquierda y valor alineado al borde derecho. Usar grid minmax(0,1fr) auto, gap horizontal 1rem, ancho completo en movil y ancho suficiente (aprox 24-26rem) en escritorio. Etiquetas pueden envolver; importes no. Cifras tabulares y moneda existente del documento.

## Orden y jerarquia
1. Subtotal: importe bruto antes del descuento, texto gris oscuro.
2. Descuento (60.61%): etiqueta verde esmeralda legible; importe gris oscuro con signo negativo. Porcentaje real con dos decimales. Mostrar fila aun con descuento cero (0.00%) para conservar la estructura pedida; no generar porcentaje indefinido cuando base es cero.
3. Separador fino gris con espacio vertical moderado.
4. Subtotal con descuento: neto antes de impuestos, peso medio.
5. ITBIS (18%): tasa real cuando es unica; ITBIS (tasas mixtas) cuando corresponde; ITBIS (0%) solo si dato confirma exencion. Si faltan tasas, usar ITBIS sin porcentaje. Importe positivo precedido por +, sin duplicar signos.
6. Separador fino gris.
7. TOTAL A PAGAR: etiqueta semibold y monto bold, ambos morado/acento primary. Tamano 16-20px; evitar 24px que desborde junto a etiqueta larga. Fondo opcional muy tenue, no necesario; mantener superficie administrativa plana.

## Accesibilidad, movil e impresion
Usar dl/dt/dd o estructura semantica equivalente y no depender exclusivamente del color: conservar signos, texto y separadores. Verde oscuro sobre blanco; en modo oscuro usar tono claro equivalente. Importes tabular-nums whitespace-nowrap text-right; columna etiqueta min-w-0. Ninguna fila debe cambiar la posicion horizontal de la columna monetaria. Mantener bloque unido al imprimir (break-inside: avoid), bordes visibles en escala de grises y colores de texto con suficiente contraste. No agregar iconos, emojis, degradados, tarjetas extra, animaciones ni dependencias.

## Hallazgos para arquitecto
Edicion de cotizacion usa ancho md:w-72, muestra subtotal neto y luego descuento, sin subtotal descontado explicito. Documento factura ya reconstruye bruto con total - impuestos + descuento, pero etiqueta Subtotal Neto resulta confusa. Vista publica tiene ITBIS (18%) fijo. Factura posee rama separada esDocumentoModificatorio: preservar notas credito/debito y sus saldos/ajustes; integrar solo resumen normal salvo evidencia de equivalencia contractual. Revisar exportacion/impresion de las mismas vistas.

## Validacion visual requerida
Revisar ejemplo 99,000 / 60,000 / 39,000 / 7,020 / 46,020; cero descuento; exentos; tasas mixtas; importes largos; 320px de ancho; modo oscuro e impresion. Este artefacto es diseno y revision de codigo existente, no certificacion visual del resultado implementado.
