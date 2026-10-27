---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Issue 110 - Follow-up board COD DELIVERY no visible en Pedido_Consulta

## Objetivo
Hacer que pedidos web de `Pago contra entrega` en modalidad `DELIVERY` aparezcan en `Backend > Pedidos > Pedido_Consulta` dentro de su board operativo.

## EXPLORE (sin cambios)
1. `PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB` separa pendientes envio/delivery con `TIPO=1`.
2. Para pedidos web (`VENDEDOR_ID=25`) existe board interno `delivery_pagina` (`ESTADO=6`) que recupera esos registros.
3. En V2 (`pedido-consulta.v2.tables.js`), el merge desde `delivery_pagina` hacia `ENTREGA A DOMICILIO`/`ENVIO NACIONAL` solo ocurre si `allowedBoards.delivery_pagina=true`.
4. `applyPermissionsFromItem(...)` dejaba `delivery_pagina=false` fijo, por lo que nunca se consultaba ese board interno.

## PLAN
1. Activar `delivery_pagina` usando el mismo permiso de `PEDIDOS_CONSULTA_PENDIENTE_ENVIOS_DELIVERY`.
2. Mantener sin cambios la logica de endpoint/estado/tipo para evitar regresiones.
3. Verificar build backend para validar sintaxis y empaquetado.
4. Commit en rama de issue y push.

## IMPLEMENT
- Archivo modificado:
  - `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v2.tables.js`
- Cambio aplicado:
  - `state.allowedBoards.delivery_pagina` pasa de `false` hardcodeado a permiso real del usuario.
- Efecto esperado:
  - Se carga board interno `delivery_pagina` y sus filas se mezclan en:
    - `pendiente_entrega_domicilio`
    - `pendiente_envio_nacional`
  - Pedidos COD web `DELIVERY` vuelven a ser visibles en `Pedido_Consulta`.

## COMMIT / PR
Pendiente al validar y confirmar con usuario.
