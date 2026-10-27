---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-31 - Pedido_Registros: sincronizacion bidireccional de cantidad

## Contexto
En `/Pedidos/Pedido_Registros`, al agregar un item al carrito se actualiza la cantidad visible en el catálogo.
Pero cuando se reduce cantidad desde el carrito (restar/eliminar/editar), el catálogo no se sincroniza.

## EXPLORE
1. Revisar `pedido-registros.catalogo.js` y `pedido-registros.carrito.js`.
2. Identificar función de ajuste visual existente y puntos faltantes en eventos de carrito.

## PLAN
1. Exponer en `catalogo` una API pública para ajustar existencia visible por código.
2. En `carrito`, agregar helper de sincronización con delta:
   - `sumar` en carrito => delta `-1` en catálogo.
   - `restar` en carrito => delta `+1` en catálogo.
   - `eliminar` en carrito => delta `+cantidadActual`.
   - `editar cantidad` => delta `cantidadAnterior - cantidadNueva`.
3. Mantener comportamiento actual de recarga del carrito y validaciones.

## IMPLEMENT
- Cambios JS puntuales sin tocar endpoints ni SP.

## COMMIT + PR
- Commit en rama actual y PR con fix funcional de sincronización bidireccional.
