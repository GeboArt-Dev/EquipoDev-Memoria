---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Pedido Registros evitar CTA legacy en buscar cliente header

## EXPLORE
- Se confirmo el origen del CTA en `CLIENTE_BUSCAR_CODIGO` (clientes.js).
- El click de `#btnBuscar_Cliente_Header` ya tenia regla de abrir lista cuando codigo vacio (init.js).
- El comportamiento de `prueba` coincide con doble handler / JS cacheado: CTA primero y luego lista al cerrar.

## PLAN
1. Blindar el click de `#btnBuscar_Cliente_Header` con `off/on` namespaced.
2. Usar `preventDefault` + `stopImmediatePropagation` para evitar doble handler.
3. Mantener la regla: si codigo vacio, abrir lista directamente.
4. Agregar versionado en `_PedidoRegistrosScripts.cshtml` para bust cache en despliegue.
5. Validar sintaxis y preparar commit.

## IMPLEMENT
- `pedido-registros.init.js`:
  - `#btnBuscar_Cliente_Header` ahora usa `.off("click.pedidoHeaderBuscarCliente").on("click.pedidoHeaderBuscarCliente", ...)`.
  - Se agrego `evt.preventDefault()` y `evt.stopImmediatePropagation()`.
- `_PedidoRegistrosScripts.cshtml`:
  - Se agrego `pedidoScriptsVersion` basado en version del assembly.
  - Todos los scripts de Pedido Registros ahora cargan con `?v=` para evitar cache vieja.
- Validacion:
  - `node --check CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.init.js` OK.

## COMMIT + PR
- Commit: `83df4f0`
- Rama: `fix/mejoras-correccion-errores`
- PR actualizado: https://github.com/Kelor-Original-Clothing/backend/pull/45
