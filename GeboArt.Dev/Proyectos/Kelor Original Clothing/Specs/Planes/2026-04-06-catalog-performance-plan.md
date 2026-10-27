---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan de mejora de performance (Catalogo)
Fecha: 2026-04-06
Ruta objetivo: /es/catalogo
Reporte base: .workplans/lighthouse-result.json

## Objetivo
Subir Performance en catalogo reduciendo trabajo JS y mejorando LCP sin introducir complejidad nueva.

## Hallazgos clave
1. LCP principal es imagen de tarjeta con `loading="lazy"`.
2. Hay carga masiva de summaries de detalle por tarjeta (N+1) desde `CatalogCollectionView`.
3. El cliente ejecuta logica extra para fusionar colores/tallas de summaries para hasta ~120 productos.

## Estrategia minimalista
1. Eliminar prefetch masivo de summaries en `CatalogCollectionView`.
2. Mantener filtros con datos ya presentes en `product.colorOptions` y `product.sizeOptions`.
3. Marcar imagen de tarjetas prioritarias (first fold) para discovery temprano del LCP.

## Cambios planeados

### 1) CatalogCollectionView (eliminar complejidad)
Archivo: `frontend/components/catalog/CatalogCollectionView.tsx`
- Quitar import de `product-detail-summary-client`.
- Quitar estado y estructuras de summaries por producto.
- Eliminar `useEffect` que recorre productos y dispara `fetchProductDetailSummary`.
- Simplificar merge de colores/tallas para usar solo metadatos de `products`.

Impacto esperado:
- Menos llamadas de red iniciales.
- Menos CPU en main thread por mapeos/merges de summaries.
- Menor peso de JS ejecutado en carga.

### 2) ProductCard + ProductGrid (LCP)
Archivos:
- `frontend/components/home/ProductCard.tsx`
- `frontend/components/catalog/ProductGrid.tsx`

Cambios:
- Agregar prop opcional `imagePriority` en `ProductCard`.
- Aplicar en `<Image>`: `priority`, `loading='eager'`, `fetchPriority='high'` cuando `imagePriority=true`.
- En `ProductGrid`, marcar `imagePriority` para primeras 4 tarjetas.

Impacto esperado:
- Imagen LCP discoverable y priorizada.
- Menor delay de request del recurso LCP.

## Verificacion
1. Ejecutar build/lint del frontend.
2. Repetir Lighthouse en modo produccion (sin extensiones, sin devtools).
3. Confirmar disminucion de:
- Numero de requests iniciales
- LCP
- TBT

## Riesgos
- Filtros de color/talla podrian depender mas del payload base (si backend envia metadatos incompletos).
Mitigacion:
- Fallback actual conserva comportamiento con datos base y evita fallo funcional.

## Criterio de exito
- Reduccion visible de requests `/api/public/card/summary` durante carga inicial de catalogo.
- LCP y Performance mejoran frente al baseline del reporte analizado.
