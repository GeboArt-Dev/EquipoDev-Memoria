---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Pedido Registros recuperar celular de cliente al cargar pedido

## EXPLORE
- Confirmar donde se hidrata `#txtTelefono` al recuperar pedido desde lista/edicion.
- Verificar si el valor viene de `PEDIDOS_WEB.CELULAR` y cuando queda vacio.
- Identificar ruta segura para completar desde `CLIENTE.CELULAR` sin fallback de campos inexistentes.

## PLAN
1. Reusar la carga principal del pedido y detectar celular vacio.
2. Consultar cliente por codigo y completar `CELULAR` solo cuando aplique.
3. Refrescar header/resumen/state para mantener UI sincronizada.
4. Cubrir tanto flujo de lista como modal ver/editar.
5. Validar sintaxis JS.
6. Commit y push para actualizar PR activo.

## IMPLEMENT
- Se agrego `FlujoCompletarCelularDesdeClienteSiFalta(...)` en `pedido-registros.flujo.js`.
- Se aplico en `CARGAR_PEDIDO_DESDE_LISTA` y `EDITAR_PEDIDO_VER`.
- Se mantiene uso estricto de `CELULAR` real, sin fallback de columnas inexistentes.

## COMMIT + PR
- Commit: `a005429`.
- Rama: `fix/mejoras-correccion-errores`.
- PR actualizado: https://github.com/Kelor-Original-Clothing/backend/pull/45
