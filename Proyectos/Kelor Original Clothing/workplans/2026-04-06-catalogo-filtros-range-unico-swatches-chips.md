# 2026-04-06 - Catalogo filtros visuales (range unico + swatches/chips)

## Objetivo
Alinear los filtros de `/catalogo` con UI de `ProductCard`:
- Rango de precio con un solo control range.
- Colores como swatches.
- Tallas como chips.

## Explore
- Revisar `CatalogCollectionView.tsx` para panel de filtros actual.
- Revisar `ProductColorSwatches.tsx` y `ProductSizeChips.tsx` para replicar estilo visual.

## Plan
1. Simplificar estado de precio:
   - Eliminar `selectedPriceMin` editable.
   - Mantener `selectedPriceMax` como tope con un solo `range`.
   - Filtrar por `price >= minReal && price <= selectedPriceMax`.
2. UI de precio:
   - Mostrar Min fijo + Max seleccionado.
   - Renderizar un solo slider.
3. UI de color:
   - Usar `useColorCatalog` para `resolveColorHex` y `resolveColorLabel`.
   - Renderizar botones circulares tipo swatch con estado activo/inactivo.
4. UI de talla:
   - Renderizar botones chip con estilo equivalente a `ProductSizeChips`.
5. Validacion:
   - `npm run lint`
   - `npm run build`

## Implement
Pendiente.

## Commit
Pendiente.
