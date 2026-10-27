---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-04-11 - Fix Pedido_Consulta V2 board reset + estabilidad de presencia frontend

## Contexto
- Modulo afectado: `Backend /Pedidos/Pedido_Consulta` (UI V2).
- Sintoma reportado:
  - Al seleccionar un board distinto de `Local y Retiro en tienda`, segundos despues la vista regresa sola a ese board.
  - Pedidos creados desde frontend deben mantener presencia correcta en la consulta segun reglas del board.

## Hallazgos de exploracion
1. El reseteo ocurre en `Scripts/Pedidos/pedido-consulta.v2.tables.js`.
2. Durante `refreshAllBoards()`, se llama repetidamente a `selectFirstBoardWithRowsInCurrentEstado()` en refrescos parciales.
3. Esa funcion fuerza cambio de `selectedBoardKey` cuando el board actual queda temporalmente sin filas, pisando la seleccion del operador.
4. La mezcla de `delivery_pagina` hacia boards operativos se hace al final del refresh; antes de esa mezcla, algunos boards pueden verse vacios de forma transitoria.

## Objetivo
- Mantener la seleccion manual del board sin rebotes automaticos.
- Conservar autoseleccion solo cuando aporta valor en carga inicial o cuando el board actual es invalido.
- No romper reglas existentes de mezcla de pedidos web (`delivery_pagina`) ni permisos por board.

## Enfoque minimalista
1. Eliminar autoseleccion agresiva en refresco automatico.
2. Introducir una marca minima de interaccion manual para preservar board elegido por usuario.
3. Mantener fallback de board para escenarios de inicializacion o board no permitido/inexistente.
4. Evitar cambios en controllers/SP a menos que una validacion lo haga estrictamente necesario.

## Cambios propuestos (IMPLEMENT)
1. `state`: agregar bandera `boardSelectionPinnedByUser` (default `false`).
2. `selectBoard(key)`: permitir marcar seleccion manual (`true`) y opcion programatica (`false`).
3. `selectEstado(estadoKey)`: marcar pin manual cuando proviene de evento del usuario (cambio de combo).
4. `selectFirstBoardWithRowsInCurrentEstado()`:
   - no cambiar board si existe seleccion valida y esta pineada por usuario;
   - permitir fallback solo en inicializacion o cuando board actual no aplica.
5. Donde se llama `selectBoard` programaticamente (toast), usar modo no manual para no contaminar la intencion del pin.

## Verificacion
1. Cambiar board a `ENTREGA A DOMICILIO` o `ENVIO NACIONAL` y esperar >= 30s:
   - esperado: no regresar automaticamente a `Local y Retiro en tienda`.
2. Validar refresco de conteos y tabla:
   - esperado: datos siguen actualizando cada ciclo.
3. Validar flujo `delivery_pagina`:
   - esperado: pedidos web siguen mezclandose en boards destino.

## Commit
- Branch: actual de `backend`.
- Mensaje sugerido:
  - `fix(pedido-consulta-v2): preservar board seleccionado y evitar rebote a pendiente_local`
