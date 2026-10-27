---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan de trabajo - 2026-04-17

## Contexto
Incidencias reportadas en home/carrito frontend:
1. Error 404 en consola al agregar producto al carrito.
2. Calificaciones no renderizadas correctamente en ProductCard del home.
3. Aparicion de items sin stock en inventario.

## Hallazgos de exploracion
- El 404 ocurre al invocar `tiendaApi.registrarNavegacionCliente` con endpoint `Productos/TIENDA_CLIENTE_NAVEGACION_INSERTAR_WEB` desde `trackAddToCartProduct`.
- `src/services/home.ts` usa `resolveRatingValue` que descarta valores `> 5`; contratos legacy pueden enviar escala distinta y se pierde rating.
- `components/home/ProductCard.tsx` controla visibilidad con `product.stock` del listado, sin usar stock consolidado de `detailSummary.colors`.

## Plan de implementacion
1. Ajustar tracking de `add_to_cart` para que sea opt-in por configuracion (deshabilitado por defecto).
2. Corregir normalizacion de rating en `home.ts` para soportar escala legacy y mantener rango 0..5.
3. Corregir criterio de visibilidad en `ProductCard`:
   - Si hay stock por colores en summary, usarlo para decidir visibilidad.
   - Si no hay summary util, usar stock del listado actual.
4. Ejecutar verificaciones (lint focal o build) para asegurar compilacion.
5. Revisar diff final y dejar listo para commit.

## Criterio de aceptacion
- Al agregar al carrito no aparece POST 404 de navegacion en consola.
- Las cards del home muestran rating cuando backend lo provee en formato legacy.
- Productos sin stock real (segun summary de variantes) no se renderizan en home.
