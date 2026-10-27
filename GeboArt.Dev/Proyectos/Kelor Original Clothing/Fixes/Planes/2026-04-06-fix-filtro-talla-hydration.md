---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix filtro de talla + hydration mismatch

Fecha: 2026-04-06
Scope: frontend
Rama: feat/catalog-filtros-precio-color-talla

## Objetivo
Restaurar visualizacion del filtro de talla en catalogo consumiendo tallas reales de DB (sin numericos) y eliminar mismatch de hidratacion reportado en layout.

## Pasos
1. Revisar y corregir cache de tallas en `src/services/productService.ts` para no persistir fallos.
2. Exponer lista global de tallas no numericas desde endpoint `PRODUCTO_SIZE_CONSULTA_ACTIVO_WEB`.
3. Propagar lista global de tallas hacia `app/[locale]/[slug]/page.tsx` y `CatalogCollectionView`.
4. Ajustar `CatalogCollectionView` para pintar filtro de talla desde lista global.
5. Encapsular `SiteHeader` en `Suspense` en `app/[locale]/layout.tsx` para evitar mismatch.
6. Validar (`npm run lint`, `npm run build`) y preparar commit.

## Criterio de aceptacion
- El bloque de talla se visualiza en catalogo con tallas no numericas.
- No se inyectan fallbacks numericos.
- No aparece warning de hydration mismatch vinculado al layout/header.
