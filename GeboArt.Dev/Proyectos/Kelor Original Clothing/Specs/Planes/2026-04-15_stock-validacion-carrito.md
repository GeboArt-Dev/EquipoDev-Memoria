---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Validacion de stock en carrito (frontend)

## Objetivo
Restaurar validacion de cantidad disponible al agregar/incrementar en carrito, minimizando cambios y manteniendo logica comercial centralizada en backend.

## Alcance
- frontend/src/lib/cart-store.ts
- frontend/components/product/ProductDetailView.tsx
- frontend/components/home/ProductQuickView.tsx
- frontend/components/home/ProductCard.tsx
- frontend/components/cart/CartCheckoutView.tsx
- frontend/components/CartDrawer.tsx
- frontend/components/home/AddToCartButton.tsx

## Pasos
1. Extender modelo de carrito local con `availableQuantity` y mapear `CANTIDAD_DISPONIBLE` desde backend.
2. Aplicar tope local al agregar/actualizar cantidad cuando hay disponibilidad conocida.
3. Validar `respuesta/resultado` de mutaciones de carrito (insertar/operar/eliminar) para no asumir exito por HTTP 200.
4. Ajustar UI de detalle/quick/card para enviar disponibilidad y evitar agregar cuando no hay cupo.
5. Deshabilitar `+` en Drawer/Checkout cuando se alcanza disponibilidad conocida.
6. Ejecutar verificacion local (lint) y documentar resultado.
