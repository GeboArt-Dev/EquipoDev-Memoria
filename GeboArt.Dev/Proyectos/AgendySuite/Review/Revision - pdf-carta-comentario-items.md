---
tags: [AgendySuite, revision]
---

# Revisión ronda 2 - devfix PDF (v0.3.1) y ajuste v0.3.2 (PDF carta y comentario de ítems)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · Fecha: 2026-11-26 · Revisor: code-reviewer · Persistido por el orquestador (el revisor es solo lectura).
Relacionado: [[Fixes/Fix - PDF cortado en Drive]] · [[Fixes/Fix - PDF carta y comentario de items]] · [[QA/QA - pdf-carta-comentario-items]] · [[Review/Revision - pdf-cortado-drive]]

## Veredicto: APROBADO (0 bloqueantes, 0 altos; 1 Medio de decisión del dueño)
Verificación: go build/vet/test OK, 132/132 tests .mjs, tsc y build OK, eslint de archivos de la tarea 0 problemas o a la baja frente a HEAD, versión 0.3.2 en package.json, lock y README.
Correcciones de v0.3.1 conformes (`calcularColaMaxMm` desde padding real, omisión de `.pointer-events-none`).

## Hallazgos
- **Medio (decisión del dueño)** `cotizacion_repo.go:105-110,161-166`, `factura_repo.go:343-348`: `producto_descripcion` se lee en vivo del maestro (LEFT JOIN PR001).
  - Privacidad: `PR01_DESCRIPCION` es texto libre y ahora llega al cliente (PDF, correo, Drive, vista pública) cuando el ítem no tiene nota.
  - Inmutabilidad (más grave): si se edita el maestro después, una factura e-CF emitida o una cotización sellada/enviada se regenera con otro texto.
  - Mitigación recomendada: copiar `producto.descripcion` en `nota` al añadir el ítem (editable por el vendedor, guardada con el documento). Alternativas: opción de configuración, o aplicar el respaldo solo a documentos editables (`!EsInmutable`, facturas sin enviar a DGII).
- **Bajo** `globals.css:243-246`: `@page { size: letter; }` global. Acotable con `@page documento`.
- **Bajo** `pdfPaginado.ts:79`: `closest(".pointer-events-none")` sube por encima del contenedor; limitar a descendientes de `#pdf-content`.
- **Bajo** `DocumentItemsTable.tsx:30-35`: `th` sin `scope="col"`; celda vacía del comentario sin marcar.
- **Bajo (previo)** `pixelRatio: 2` supera límite de canvas en documentos muy largos.

## Lint: atribución
La tarea no tocó `cotizaciones/nueva`, `cotizaciones/editar`, `facturas/editar` ni `facturas/nueva`. El aumento viene de trabajo previo sin commit (precio abierto, footer, notas por ítem, fecha inmutable/duplicar desde referencia). En `cotizaciones/nueva/page.tsx`: 20 variables/imports muertos reales (`CopyPlus`, `ExternalLink`, `FechaEmisionControl`, `mapReferenciaToFormState`, `Cotizacion`, `referenciaId`, estados de referencia, `fechaInputRef`, `fechaEmisionManual`/`fechaEmision` y setters, `totalMonto`). Función a medio conectar: `?referencia_id=` se lee pero no se usa y `FechaEmisionControl` no se renderiza en ninguna parte. Pertenece a la tarea de fecha inmutable.

## Fuera de esta feature
- `config/db.go:1237`: `regexp.MustCompile` por consulta, alias y columna (CPU en todas las consultas); cachear patrones.
- Las consultas de detalle filtran solo por `CO02_COTIZACION`/`FA01_DOCUMENTO` sin empresa; si los números coinciden entre empresas se mezclarían líneas. No verificado si hay índice único por empresa. Revisar aparte.

## Sin validar
JOIN contra PostgreSQL real; flujo real en navegador (login, descarga, Drive, correo, ANULADA, impresión con `@page`); render real de `DocumentItemsTable`; contraste y lector de pantalla.
