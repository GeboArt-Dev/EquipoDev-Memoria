---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-03-30 - Pedido Registros abrir lista de clientes con codigo vacio

## EXPLORE
- Revisar evento click de `#btnBuscar_Cliente_Header`.
- Confirmar flujo actual de busqueda en `pedido-registros.clientes.js`.

## PLAN
1. Cambiar click en header para evaluar `#txtCodigo_CLiente_Header`.
2. Si el codigo esta vacio, abrir directamente modal de lista de clientes.
3. Si el codigo tiene valor, mantener busqueda por codigo.
4. Validar sintaxis JS.
5. Commit y push para actualizar PR.

## IMPLEMENT
- En ejecucion.

## COMMIT + PR
- En ejecucion.
