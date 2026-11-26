---
tags: [AgendySuite, fix]
---
# Fix - PDF carta y comentario de items (v0.3.2)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · Relacionado: [[Fixes/Fix - PDF cortado en Drive]]

Pedido del dueño: tamaño carta (8 1/2 x 11), documento menos largo (comentario de ítem más ancho) y, sin comentario, mostrar la descripción del maestro de Servicios y Productos.

## Cambios (frontend-dev, 2026-11-26)
- jsPDF `format: "letter"` (215,9 x 279,4 mm) en `cotizaciones/[id]` y `facturas/[id]` (NC/ND comparten la página de facturas). `pdfPaginado.ts` ya lee el tamaño del pdf (`pageSize`); sin constantes 297/210.
- `@page { size: letter }` en `globals.css` (no existía regla de impresión): impresión del navegador = PDF.
- Nuevo `components/DocumentItemsTable.tsx` compartido por cotización, factura/NC/ND y vista pública `/v/cotizacion/[token]`. La nota/descripción ocupa Descripción-Subtotal (`colSpan={5}`, antes 3), padding de celda `px-5` a `px-3`, montos `whitespace-nowrap tabular-nums` alineados a la derecha.
- Nuevo `utils/textoComplementarioItem.ts`: nota del ítem; si vacía, `producto_descripcion` (maestro PR001); nunca repite el nombre del ítem ni muestra vacío.
- Tests: `pdf_carta_texto_item.test.mjs` (nuevo), `notas_observaciones_item.test.mjs` ajustado. Suite 130/130.
- Prueba real Chrome headless en Letter: docs de 111, 345, 1141 y 574 mm dan 1, 2, 5 y 3 páginas, ninguna sobre 279,4 mm.

## Evidencia sobre el maestro
- La línea guarda `descripcion = producto.nombre` (`frontend/src/app/cotizaciones/nueva/page.tsx:571`) y `nota` aparte; la descripción del maestro (`Producto.Descripcion`, `PR01_DESCRIPCION`, `backend/internal/models/producto.go:9`) NO viaja en el detalle.
- `CotizacionDetalle`/`FacturaDetalle` (`models/cotizacion.go:76-89`, `models/factura.go:76-89`) no tienen el campo y las consultas no hacen JOIN con PR001.

## Pendiente backend-dev
Añadir `ProductoDescripcion string json:"producto_descripcion,omitempty"` (solo lectura, no persistida) a ambos modelos de detalle y poblarlo con `LEFT JOIN "PR001" p ON p.id = d.producto_id AND p.empresa_id = <empresa del documento>` y `COALESCE(p."PR01_DESCRIPCION",'')` en: `cotizacion_repo.go` (GetCotizacionByID ~l.106, GetCotizacionByToken ~l.161) y `factura_repo.go` (~l.343). Sin otros campos del producto (costos, suplidor) en la vista pública. El frontend degrada a vacío si el campo falta.

## Backend implementado (backend-dev, 2026-11-26)
- `ProductoDescripcion` (`json:"producto_descripcion,omitempty"`, solo lectura, fuera de INSERT/UPDATE y esquema) en `CotizacionDetalle` y `FacturaDetalle`.
- `LEFT JOIN "PR001" p ON p.id = d.producto_id AND p.empresa_id = <empresa del documento>` con `COALESCE(p.descripcion,'')` en `GetCotizacionByID`, `GetCotizacionByToken` y `GetFacturaByID` (factura/NC/ND); una sola consulta por documento, sin N+1. Sin producto o producto borrado devuelve "". Columnas calificadas con alias para que el rewriter de `config/db.go` las traduzca.
- Vista publica: solo viaja `producto_descripcion` (nada de costo, suplidor ni precio del maestro). Tests: allowlist de llaves del detalle publico (`cotizacion_handler_test.go`), serializacion (`item_nota_test.go`) y reescritura SQL del JOIN (`config/db_test.go`). Sin cambio de esquema.
- Duda para el dueno: `PR01_DESCRIPCION` es texto libre del maestro; si alguna empresa guarda ahi notas internas, ahora se mostrara a clientes en PDF/vista publica cuando el item no tenga nota.
