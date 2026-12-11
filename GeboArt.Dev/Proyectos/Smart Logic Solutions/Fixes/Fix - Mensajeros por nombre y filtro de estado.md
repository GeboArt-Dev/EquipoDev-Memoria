---
tags: [smart-logic-solutions, fix]
---
# Fix - Mensajeros por nombre y filtro de estado

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #101 · PR #104 · Rama `fix/101-mensajeros-orden-filtro` · Commit `284b7c7` · Nota de versión 2.11.7 · Parche
Fecha: 11/12/2026

## Orden de fusión
#102 -> #103 -> #104 (las notas de versión 2.11.5, 2.11.6 y 2.11.7 dependen de ese orden).

## RCA
`sp_Delivery_Consultar` ordena por ID e incluye inactivos, y `Delivery.js` no fijaba orden ni filtro. El SP lo usan otras pantallas, por eso se resolvió en el cliente.

## Solución
- Orden `[[1,"asc"]]` con clave sin acentos.
- `$.fn.dataTable.ext.search` limitado a la tabla "tabla", con `fila.ACTIVO`.
- Botones Activos | Inactivos | Todos.
- `Js/Delivery/Delivery_Filtro.js` con tests.

## Verificación
QA y reviewer APROBADO (1868 C#, 410 JS).
