---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - frontend fix 404 tracking y stock <= 0

## Objetivo
- Eliminar el 404 al agregar item al carrito causado por tracking no esencial.
- Garantizar que productos con stock <= 0 no sean visibles en el frontend.

## Paso 1 - Tracking add_to_cart
- Revisar flujo de `trackAddToCartProduct`.
- Desactivar envio de evento `add_to_cart` a endpoint legacy inexistente.

## Paso 2 - Stock catalogo
- Ajustar `resolveCatalogStock` para priorizar campos reales de inventario.
- Filtrar resultados de `getProducts`/fetchers con `isVisibleProduct`.

## Paso 3 - Verificacion
- Ejecutar build del frontend.
- Validar cambios con diff minimo.
