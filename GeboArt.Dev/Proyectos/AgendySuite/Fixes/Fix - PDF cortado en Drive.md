---
tags: [AgendySuite, fix]
---
# Fix - PDF cortado en Drive
Proyecto: [[Proyectos/AgendySuite/Inicio]] (2026-11-26, backend-dev, solo RCA)

## Causa raiz (frontend)
El PDF se genera en el navegador, no en el backend. `frontend/src/app/cotizaciones/[id]/page.tsx:127-164` (`generatePDFBlob`): captura `#pdf-content` como UNA imagen JPEG con html-to-image (l.138) y crea `new jsPDF({format:"a4"})` (l.152-156), luego `pdf.addImage(imgData,"JPEG",0,0,pdfWidth,pdfHeight)` (l.161) con `pdfHeight = offsetHeight*pdfWidth/offsetWidth` (l.159). Si el documento es mas alto que A4 (297 mm), la imagen sobrepasa la unica pagina y jsPDF la recorta: no hay addPage ni paginacion. Con el footer/totales/observaciones largos supera 1 pagina. Mismo patron en `frontend/src/app/facturas/[id]/page.tsx:241-250`. El backend solo sube el blob a Drive (google_service.go), sin tocar el contenido.
No es regresion del diff actual: ese bloque no cambia respecto a HEAD; los cambios recientes solo alargan el contenido.

## Cambio requerido (frontend-dev)
Paginar: tras calcular `pdfHeight`, si `pdfHeight > pageH` (297): bucle `let pos=0; addImage(img,'JPEG',0,pos,pdfWidth,pdfHeight); heightLeft=pdfHeight-pageH; while(heightLeft>0){ pos-=pageH; addPage(); addImage(img,'JPEG',0,pos,pdfWidth,pdfHeight); heightLeft-=pageH }`. Idem en facturas. Alternativa: pagina de altura personalizada `format:[pdfWidth,pdfHeight]` (una sola pagina larga). Evitar cortar filas/totales a mitad (opcional: saltos en bloques). Validar con npm run lint + build y cotizacion larga.

## Implementacion (frontend-dev, 2026-11-26, v0.3.1)
- Nuevo `frontend/src/utils/pdfPaginado.ts`: `calcularPaginas` (logica pura: offsets por pagina A4, sin huecos ni solapes), `filtrarPuntosSeguros`, `medirBloquesIndivisibles` (DOM) y `agregarImagenPaginada` (addImage por pagina con desplazamiento negativo + addPage).
- Mejora de cortes seguros implementada: el corte se adelanta al borde inferior de una fila/parrafo/titulo/linea de texto que ningun otro bloque atraviesa, solo si queda en el ultimo 40 % de la pagina; si no, corte duro. Cuando se adelanta, se tapa con un rectangulo blanco el resto de la pagina para no duplicar contenido de la siguiente.
- Usado en `cotizaciones/[id]/page.tsx` y `facturas/[id]/page.tsx` (`generatePDFBlob`); el blob se sube a Drive igual que antes. Escala/calidad sin cambios.
- Tests: `frontend/src/__tests__/pdf_paginado.test.mjs` (1, 2, 3 paginas, limite exacto, cobertura sin huecos, puntos seguros). Version frontend 0.3.1 (test de versionado actualizado).
- Pendiente de validar manualmente en navegador: PDF real multipagina (cortes visuales, tapado blanco, subida a Drive).

## Correccion QA-PDF-01 (frontend-dev, 2026-11-26)
- `calcularPaginas` acepta `ultimoContenidoPx` (bottom del ultimo bloque con contenido) y `colaMaxMm` (12 por defecto): si el alto total supera el contenido en <= 12 mm, el limite util pasa a ser el contenido y esa cola vacia (padding p-12) no genera pagina. `agregarImagenPaginada` lo calcula de los bloques medidos. Un bloque que cruza el limite sigue generando la pagina siguiente; sin `ultimoContenidoPx` el comportamiento es el anterior.
- Tests: el `todo` pasa a tests reales en `pdf_paginado_regresion.test.mjs` (cola vacia, contenido en cola, helper con DOM falso) y se agrego caso con/sin contenido en `pdf_paginado.test.mjs`. `node --test frontend/src/__tests__/`: 116 pass, 0 fail, 0 todo.
- Chrome headless (896 px, ultimo bloque terminando en alto-48): 1267 -> 1 pagina, 1268 -> 1, 1270 -> 1; con contenido real hasta alto-2 (1270) -> 2 paginas. tsc, build y eslint del helper OK.

## Correccion review (frontend-dev, 2026-11-26)
- [Medio] `colaMaxMm` ya no es fijo: `calcularColaMaxMm` = padding-bottom computado del documento * 210 / offsetWidth + 1 mm; 12 mm de respaldo si el padding es 0/NaN/invalido o no hay getComputedStyle. Nunca recorta contenido (solo absorbe espacio posterior al ultimo bloque). Con 704 px y cola de 48 px: 1 pagina.
- [Bajo] `medirBloquesIndivisibles` omite elementos dentro de `.pointer-events-none` (marca de agua ANULADA en cotizaciones/facturas [id]).
- [Bajo] README (devfix-pdf-cortado) documenta la absorcion de cola. Tests nuevos en `pdf_paginado_regresion.test.mjs`.
