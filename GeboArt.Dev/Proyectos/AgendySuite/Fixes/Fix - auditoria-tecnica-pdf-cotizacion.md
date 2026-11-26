---
tags: [AgendySuite, fix]
---
# Fix - auditoria tecnica PDF de cotizacion (solo lectura, v0.3.2)

Enlace: [[Proyectos/AgendySuite/Inicio]]
Fecha: 2026-11-26 | Rol: frontend-dev | Archivo auditado: `CT260000020 - Carlos Alberto Marquez Rijo.pdf` (940 245 bytes). Sin cambios de codigo.

## Metodo
`pdfinfo`, `pdffonts`, `pdfimages -list/-j`, `pdftotext` (poppler) sobre copia en scratchpad; render a 100/200 ppi y lectura visual de ambas paginas. Codigo leido: `cotizaciones/[id]/page.tsx` (generatePDFBlob), `utils/pdfPaginado.ts`, `DocumentItemsTable`, `DocumentTotals`, `globals.css` (@page). `DocumentFooter.tsx` no se leyo linea a linea; su salida se evaluo solo en el PDF.

## Hechos medidos
- 2 paginas, 612x792 pt (Letter), PDF 1.3, productor jsPDF 4.2.1, sin Tagged, sin Title/Author/Subject/Lang.
- 1 sola imagen JPEG 1792x3402 px (6,1 MP), objeto 21 referenciado por las 2 paginas con desplazamiento (no hay una imagen por pagina). Resolucion efectiva 211 ppi. 936 KB = 99,6 % del archivo.
- `pdftotext` devuelve vacio: cero texto seleccionable/buscable. Las 14 fuentes estandar de jsPDF figuran declaradas pero no usadas (ninguna incrustada).
- Coherente con codigo: toJpeg quality 0.98, pixelRatio 2, ancho DOM 896 px (max-w-4xl) -> 1792 px.

## Hallazgos

| # | Hallazgo | Sev | Esf |
|---|---|---|---|
| 1 | Corte de pagina incorrecto: "OBSERVACIONES" (titulo) queda solo al final de la p.1 y su texto va en la p.2; la tarjeta de Totales queda partida (borde superior en p.1, filas desde el borde superior de p.2). Causa: `medirBloquesIndivisibles` solo cuenta TR/P/LI/H*/IMG y hojas de texto; el h3 cuenta como punto seguro por si solo y los contenedores con borde/padding (tarjeta de totales, caja de notas, grid) no son bloques, asi que el bottom del h3 es "seguro" aunque el bloque padre se rompe. | Alta | M |
| 2 | Texto no seleccionable ni buscable, no copiable (cuenta bancaria, RNC, correo), sin estructura para lectores de pantalla, sin Title/Lang. WCAG 1.1.1/1.3.1 no cumplidos en el PDF. | Alta | L (para texto real) |
| 3 | Pagina 2 sin encabezado, sin numero de documento ni "Pagina X de N"; contenido pegado al borde superior (0 mm de margen: "Subtotal:" a ~1 mm). Imprimiendo en impresora con margen fisico se recorta. Pagina 1 deja ~10 % en blanco inferior por el corte adelantado. | Media | M |
| 4 | Artefactos: el tapado blanco corta el borde redondeado de la tarjeta de totales en seco (visible a 200 ppi, p.1 derecha); sin linea blanca espuria detectada en el render. JPEG q0.98 a 211 ppi: legible, bordes finos y texto de 12 px levemente suaves al ampliar; el logo (raster) es aceptable. | Baja | S |
| 5 | Datos: la columna "Subtotal" por linea (30 000 / 9 000) no coincide con Precio (60 000 / 39 000) y no se muestra el descuento por linea; el lector no ve por que. Totales cuadran (102 600 - 60 000 = 42 600; +7 020 ITBIS = 49 620) y ITBIS es 18 % sobre subtotal con descuento. | Media | S |
| 6 | Datos/formato: etiqueta "%58.48 Descuento:" (convencion es "Descuento (58,48 %)"); moneda "RD$60,000.00" sin espacio; el fecha dd/mm/aaaa es correcta. Typo en descripcion de datos: "0-p20 GB" (dato del producto, no del codigo). Cuentas personales de personas fisicas en Metodos de pago (decision de negocio, confirmar). Salto de linea forzado entre `"Venta"` y "publicada" en Condiciones de pago (texto con \n mal ubicado). Sin duplicados de texto ni campos vacios visibles. | Baja | S |
| 7 | Consistencia pantalla/@page/PDF: el PDF se rasteriza del DOM de pantalla (896 px, `sm:p-12`), no del CSS de impresion (`print:p-0`, `print:text-slate-700`, `break-inside-avoid` de DocumentTotals). El PDF no aplica break-inside (es imagen); `@page { size: letter }` es global y sin margenes definidos. Imprimir desde el navegador (Ctrl+P) y el PDF generado producen paginaciones distintas. Sin impresion real del navegador para comparar: no verificado. | Media | M |
| 8 | Peso y tiempo: 940 KB para 2 paginas, crece con el alto total (~470 KB por pagina Letter a esta densidad); documentos de 5+ paginas rondarian 2-2,5 MB (extrapolacion, no medido). Tiempo de generacion y subida a Drive NO medidos (sin telemetria ni HAR); el costo dominante esperable es toJpeg a 1792x3402 en el hilo principal + `FormData` multipart. `handlePrintPDF` regenera el PDF completo solo para imprimir. | Media | M |

## Alternativas para el PDF

| Opcion | Ventajas | Riesgos | Esf |
|---|---|---|---|
| A. Subir pixelRatio a 3 / PNG | Nitidez impresa | Peso x2-3 (PNG de texto/colores planos puede ser grande), sigue sin texto | S |
| B. Paginar mejor sobre la imagen actual (bloques contenedores `data-pdf-block`, titulo+contenido atomicos, margen y cabecera repetida dibujada con jsPDF text) | Corrige 1 y 3, flujo igual, sin dependencias | Sigue siendo imagen | M |
| C. `jsPDF.html()` (html2canvas) | Texto real parcial | html2canvas no soporta CSS moderno (oklch/color-mix de Tailwind 4, ya fue la razon de usar html-to-image); fuentes Google no incrustadas | L, riesgo alto |
| D. @react-pdf/renderer (plantilla dedicada) | Texto real, fuentes incrustadas, paginacion, cabecera/pie y numeracion nativos, PDF liviano (<100 KB) | Segunda plantilla a mantener (duplica el diseno), sin Tailwind, logo por URL/CORS | L |
| E. Impresion del navegador (@media print + break-inside: avoid + @page margenes) | Texto real y cero dependencias para imprimir/descargar | No produce Blob para Drive/correo sin accion del usuario; depende del navegador | M (solo imprimir) |
| F. Servidor con Chromium headless (chromedp/Go o servicio) a partir de la ruta publica `/v/cotizacion/[token]` | PDF fiel con texto, paginacion CSS nativa, Blob unico para descarga/Drive/correo, sin trabajo en cliente | Infra: cPanel/CloudLinux probablemente no permite Chromium; en Render/Oracle si; autenticacion del render | L |

## Las 3 mejoras de mejor relacion impacto/esfuerzo
1. Corregir los cortes (hallazgo 1): marcar contenedores (tarjeta de totales, caja de observaciones, grid de notas/totales) con `data-pdf-block` y tratarlos como bloques indivisibles; no usar el bottom de un h3/titulo como corte (unirlo a su contenido). Esfuerzo M, impacto Alta; cubrir con test unitario en pdfPaginado con el caso Observaciones+Totales.
2. Margen superior e identidad en paginas 2+ (hallazgo 3): reservar 10-12 mm y dibujar con jsPDF `text()` "CT260000020 - Cliente" y "Pagina X de N" (texto real parcial, util tambien para buscar) y fijar `setProperties({title, author, subject})`. Esfuerzo M-S, impacto Media-Alta.
3. Aclarar datos (hallazgos 5-6): mostrar descuento por linea (columna o linea "Desc. -30 000") y renombrar la etiqueta a "Descuento (58,48 %)". Esfuerzo S, impacto Media. A mediano plazo, planear la opcion F/D para texto real (hallazgo 2) tras decidir infraestructura.

## No inspeccionado
Tiempos de generacion/subida a Drive; impresion real del navegador y vista en pantalla (solo codigo); metadatos de la copia subida a Drive; `DocumentFooter.tsx` en detalle; lectura con lector de pantalla.
