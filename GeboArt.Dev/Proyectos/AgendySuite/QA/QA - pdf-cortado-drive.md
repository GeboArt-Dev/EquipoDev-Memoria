---
tags: [AgendySuite, qa]
---
# QA - pdf-cortado-drive
Proyecto: [[Proyectos/AgendySuite/Inicio]] | Fix: [[Fixes/Fix - PDF cortado en Drive]] | v0.3.1 | 2026-11-26 | qa-engineer

## Veredicto: APROBADO (con 1 hallazgo Medio no bloqueante)

## Ejecucion
| Comando | Resultado |
|---|---|
| `node --test frontend/src/__tests__/` | 105 pass / 0 fail (antes de añadir mis tests) |
| Tests nuevos `pdf_paginado_regresion.test.mjs` + `pdf_paginado.test.mjs` | 16 pass, 1 todo (QA-PDF-01), 0 fail |
| `npx tsc --noEmit` | sin errores |
| `npm run build` | OK |
| eslint `pdfPaginado.ts` | 0 problemas |
| eslint `cotizaciones/[id]/page.tsx` vs HEAD | 17 problemas = 17 en HEAD (12 err/5 warn), mismos errores solo con linea desplazada |
| eslint `facturas/[id]/page.tsx` vs HEAD | 28 = 28 en HEAD (19 err/9 warn), sin errores nuevos |

## Prueba real en navegador (Chrome headless + CDP, html-to-image + jsPDF reales del proyecto, helper transpilado, sin instalar nada)
Scratchpad: `C:\Users\geboa\AppData\Local\Temp\claude\41bbad5dcd2327ff\ed18ac76-6801-40d2-9dec-bddf03ffb274\scratchpad` (`build.cjs`, `cdp.cjs`).
Contenedor 896 px (max-w-4xl) con tabla; `toJpeg` pixelRatio 2.
| Caso | offsetHeight | Imagen capturada | Paginas PDF | Observacion |
|---|---|---|---|---|
| corto | 461 | 1792x922 | 1 | rect blanco solo cubre el resto de la hoja vacia |
| 2 paginas (22 filas) | 1430 | 1792x2860 | 2 | corte en limite de fila (283.68 mm), pag. 2 offset -283.68 |
| 80 filas | 4736 | 1792x9472 | 4 | 3 cortes seguros, sin hueco ni solape |
| bloque de 2000 px | 2381 | 1792x4762 | 2 | corte duro a 297 mm, sin bucle |
| marca de agua rotada | 1430 | - | 2 | la caja rotada anula parte de los puntos seguros (23 a 16); degrada a corte duro, sin perdida |
| ancestro `transform: scale(.8)` | 1430 | - | 2 | corte fuera de limite de fila (259 mm), sin perdida de contenido |
| altura 1267 / 1268 / 1270 px | - | - | 1 / 2 / 2 | ver QA-PDF-01 |
Imagen = exactamente 2x offsetWidth/offsetHeight: aspecto identico, la escala `pageW/offsetWidth` es coherente con la imagen capturada (pixelRatio no desfasa).

## Tabla de verificacion
| Criterio | Test asociado | Resultado |
|---|---|---|
| Documento <= A4 genera 1 pagina (limite exacto 297 mm) | pdf_paginado: "caso limite exacto", "documento corto" | OK |
| Documento largo (2, 3, 5+ paginas) no se corta; cobertura sin huecos ni solapes | pdf_paginado: "2 y 3 paginas"; regresion: "5+ paginas", "escala distinta de 1"; navegador real 2/4 paginas | OK |
| +1 px sobre A4 añade pagina | pdf_paginado: "un pixel sobre el limite" | OK (ver QA-PDF-01) |
| Cortes en puntos seguros (fila/parrafo) y fallback duro | pdf_paginado: "punto seguro", "sin punto seguro"; regresion: "bloque mas alto que una pagina", "5+ paginas"; navegador | OK |
| Tapado blanco no duplica contenido y no se dibuja con corte exacto | regresion: agregarImagenPaginada (2 tests) | OK |
| Medicion DOM ignora contenedores y vacios | regresion: medirBloquesIndivisibles | OK |
| Drive y descarga local usan el mismo PDF paginado | regresion: "mismo generatePDFBlob" (1 jsPDF, sin addImage directo, 3+ usos) | OK |
| No se alteran CSS/contenido ni impresion del navegador | revision de diff: el unico cambio del PDF son import + `agregarImagenPaginada`; medicion solo lectura (getBoundingClientRect) | OK |
| Sin pagina en blanco al final | regresion todo "cola de desborde" | FALLA (Media, QA-PDF-01) |

## Revision critica del helper
1. Unidades: offsetWidth/Height (px CSS) y captura a pixelRatio 2 mantienen proporcion; OK. `getBoundingClientRect` esta afectado por transforms de ancestros (offset* no): con scale(.8) los puntos seguros quedan mal ubicados (QA-PDF-02). En la app `#pdf-content` no tiene ancestro con transform conocido.
2. Tapado blanco: cubre solo de `usado` a fin de hoja y lo desplazado pertenece a la pagina siguiente; no tapa contenido valido. Ultima pagina: rect sobre area vacia, inocuo. Posible linea tenue por antialiasing en el borde del corte (JPEG, coordenadas fraccionarias): no verificable sin rasterizar el PDF.
3. Puntos seguros: TR/P/LI/H*/IMG/SVG/hojas con texto; bloques que atraviesan descartan el punto. Contenedores con fondo/borde (tarjetas) no son bloques: un corte entre lineas puede partir una tarjeta (cosmetico).
4. Limites: exacto A4, +1 px, 5+ paginas, bloque gigante, ancho 794: OK. Terminacion garantizada (minLlenado 0.6 > 0).
7. Pagina en blanco: ver QA-PDF-01.

## Bugs
### QA-PDF-01 (Media) - ultima pagina practicamente en blanco por desborde minimo
- Reproducir: documento de 1268 px de alto con ancho 896 (297.19 mm), o cualquier documento cuyo desborde sobre un multiplo de A4 sea menor que el padding inferior (p-12 = 48 px, ~11 mm).
- Esperado: PDF de 1 pagina (o la cola vacia absorbida). Obtenido: 2 paginas, la 2a con 0.19-11 mm de contenido (blanca). Probado en Chrome: h=1268 y 1270 px dan 2 paginas.
- Sugerencia al dev: medir el limite util con el `bottom` del ultimo bloque en vez de `offsetHeight`, o absorber colas menores a ~12 mm. Test marcado `todo` en `pdf_paginado_regresion.test.mjs`; el test existente "un pixel sobre el limite agrega pagina" fija el comportamiento actual y habra que ajustarlo.
### QA-PDF-02 (Baja) - puntos seguros incorrectos con ancestro transformado
- `getBoundingClientRect` incluye transform; `offsetHeight` no. Con scale(.8) el corte cae a mitad de fila (sin perdida de contenido). Sugerencia: normalizar por `rect.height/offsetHeight`.
### QA-PDF-03 (Baja) - limite de canvas
- pixelRatio 2 en documentos de ~8+ paginas (alto > ~16k px) puede superar limites de canvas en algunos navegadores. No reproducido.

## Sin validar
- Rasterizado visual del PDF final (bordes/antialiasing del corte, calidad JPEG) y apertura en visor.
- Subida real a Drive y descarga desde la app autenticada (sin BD ni sesion); la captura 4.png no se reprodujo con datos reales de cotizacion/factura.
- Facturas/NC/ND con datos reales ni la marca ANULADA/ribbon reales (se simulo con elementos equivalentes).
- Otros navegadores (Safari/Firefox).

## Tests añadidos
`frontend/src/__tests__/pdf_paginado_regresion.test.mjs` (8 tests; 1 `todo` por QA-PDF-01).
