---
tags: [AgendySuite, qa]
---
# QA - pdf-carta-comentario-items (v0.3.2)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · Fix: [[Fixes/Fix - PDF carta y comentario de items]] · Previo: [[QA/QA - pdf-cortado-drive]]

## Ejecución (2026-11-26)
- `go build ./... && go vet ./...` OK; `go test ./... -count=1` OK (todos los paquetes).
- `node --test frontend/src/__tests__/`: 132/132 tras añadir tests (inicial 129/130: test de versión fijo en 0.3.1, desactualizado).
- `npx tsc --noEmit` OK; `npm run build` OK.
- ESLint vs HEAD: DocumentItemsTable, textoComplementarioItem, pdfPaginado y componentes nuevos 0 problemas; `cotizaciones/[id]`, `facturas/[id]`, `v/cotizacion/[token]` no empeoran (16/17, 27/28, 4/5). Aumentos: `cotizaciones/nueva` 18 a 39 (+20 `no-unused-vars` de referencia/fecha/totales, trabajo previo no de v0.3.2), `cotizaciones/editar` +2, `facturas/editar` +1, `facturas/nueva` +1.
- Chrome headless (jsPDF letter, scripts del scratchpad, `build_qa.cjs` nuevo): anchos 704 y 896 px, 6/15/30/60 ítems con comentario colSpan, totales y texto real en la cola y marca de agua `.pointer-events-none`. Resultado: 1, 2, 3 y 5-6 páginas; ninguna página sobre 279,4 mm (máx 272,3 mm de contenido), cobertura final = alto del documento, sin página en blanco.

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| PDF letter 215,9 x 279,4 en cotización y factura/NC/ND, descarga y Drive | `pdf_carta_texto_item` (format letter, @page), `pdf_paginado_regresion` (único generatePDFBlob), headless | OK |
| Paginación sin pérdida a tamaño carta, sin página en blanco (704/896 px) | `pdf_carta_texto_item`, `pdf_paginado_regresion` QA-PDF-01, headless | OK |
| calcularColaMaxMm por padding real; omisión de `.pointer-events-none` | `pdf_paginado_regresion` (colaMax, medir decorativos), headless con marca de agua | OK |
| Comentario ancho (colSpan 5), componente compartido en 3 vistas, montos nowrap/derecha | `pdf_carta_texto_item` + nuevo test QA 6 th = 1 td + colSpan 5, TD_MONTO x3, sin `<table` inline | OK |
| Regla nota > maestro > nada; omite si igual al nombre | `pdf_carta_texto_item`, `notas_observaciones_item` | OK |
| `producto_descripcion` solo lectura, LEFT JOIN por producto_id Y empresa; sin producto/borrado devuelve "" | `config/db_test` rewriter, `item_nota_test`, nuevo `producto_descripcion_guard_test.go` (no en INSERT/UPDATE, JOIN con empresa) | OK |
| Vista pública solo expone ese campo del maestro | `cotizacion_handler_test` allowlist + nuevo test frontend (sin costo/precio/suplidor) | OK |
| Regresión footer, breadcrumbs, precio abierto | suites `footer_*`, `qa_footer_precio_abierto_breadcrumbs` | OK |

SQL revisado: alias `d`/`p`, `$3` (cotización) y `$2` (factura) correctos; rewriter produce `p."PR01_DESCRIPCION"` y `p."PR01_EMPRESA"` (verificado con volcado); PR001.id es SERIAL PRIMARY KEY, por lo que el JOIN no duplica filas; el campo no se escribe en ningún INSERT/UPDATE; no hay serialización de detalles en correo/PDF servidor/mapper DGII afectada (solo `omitempty` en JSON de la API autenticada).

## Tests añadidos/ajustados (solo archivos de test)
- `frontend/src/__tests__/footer_bloques_simple.test.mjs`: versionado ya no fija 0.3.1 (coherencia package.json/lock).
- `frontend/src/__tests__/pdf_carta_texto_item.test.mjs`: estructura de tabla compartida/NC-ND y vista pública sin campos del maestro.
- `backend/internal/repository/producto_descripcion_guard_test.go`: guarda de solo lectura y aislamiento por empresa.

## Bugs / hallazgos
| # | Severidad | Detalle |
|---|---|---|
| 1 | Baja | Test `footer_bloques_simple` fijaba versión 0.3.1: fallaba con 0.3.2 (corregido en el test). |
| 2 | Baja | Accesibilidad de la tabla: `th` sin `scope="col"` y celda vacía sin marcar; legible pero mejorable (WCAG AA no bloqueante). |
| 3 | Baja | `@page { size: letter }` global afecta cualquier impresión del navegador (ahora siempre carta, también para usuarios que impriman en A4 o listados). Aceptable en RD (carta es el estándar) pero es cambio de comportamiento global; dejar documentado. |
| 4 | Baja | `cotizaciones/nueva/page.tsx` acumula 20 variables sin usar (previo a v0.3.2); limpieza pendiente. |
| 5 | Info (decisión del dueño) | `PR01_DESCRIPCION` es texto libre: si alguna empresa guarda notas internas, ahora aparece al cliente en PDF y vista pública cuando el ítem no tiene nota. |

## No validado
- Integración real contra PostgreSQL del JOIN (sin BD segura disponible; solo reescritura SQL y guardas estáticas). Los tests de integración no se ejecutaron contra BD.
- Flujo real en navegador de la app (login, descarga y subida a Drive) y la impresión del navegador con `@page`; la prueba headless usa el pipeline jsPDF/html-to-image con HTML sintético equivalente, no las páginas reales ni DocumentItemsTable renderizado.
- Contraste y lector de pantalla (WCAG) no medidos.

## Veredicto: **APROBADO**
