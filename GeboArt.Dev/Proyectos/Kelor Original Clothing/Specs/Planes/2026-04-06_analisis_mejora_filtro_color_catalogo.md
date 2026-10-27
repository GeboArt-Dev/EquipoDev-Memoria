---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-04-06 - Analisis y mejora filtro color en /catalogo

## Objetivo
Lograr que el filtro de color en `/catalogo` represente colores reales de los items y filtre de forma coherente.

## Explore (sin cambios)

### Flujo actual
1. El catalogo carga productos base desde `home` y/o `productService`.
2. `colorOptions` se arma mezclando varias fuentes (`COLORES`, `COLOR`, `COLOR_NOMBRE`, `COLOR_ID`, `COLOR_HEX`).
3. En frontend, `CatalogCollectionView` combina:
   - colores del card (`product.colorOptions`)
   - colores de `card/summary` (detalle por producto) para primeros 48 productos.
4. El filtro compara por texto (label) y pinta swatch con `resolveColorHex`.

### Hallazgos clave
1. Se mezclan tipos de dato heterogeneos como si fueran el mismo concepto:
   - nombre de color
   - id de color
   - hex
2. El filtro trabaja por string de etiqueta, no por `COLOR_ID` canonico.
3. Se limita la captura de colores reales:
   - detalle solo para primeros 48 productos
   - opciones de color truncadas a 14
4. Cuando no hay mapeo, el swatch puede ser un color derivado por hash (no necesariamente real).
5. Puede haber duplicidad semantica (ejemplo: variaciones de etiqueta para el mismo color).

## Archivos revisados
- `frontend/components/catalog/CatalogCollectionView.tsx`
- `frontend/src/services/productService.ts`
- `frontend/src/services/home.ts`
- `frontend/src/lib/color-swatch.ts`
- `frontend/src/hooks/useColorCatalog.ts`
- `frontend/src/services/product-detail.ts`
- `frontend/app/api/public/card/summary/route.ts`

## Plan minimalista propuesto

### Fase 1 - Canonizar (imprescindible)
1. Definir una entidad unica de color para catalogo:
   - `id` (canonico)
   - `label`
   - `hex`
2. Crear normalizador unico en frontend para convertir `COLOR_ID|COLOR_NOMBRE|COLOR_HEX|COLORES` a la entidad canonica.
3. Cambiar el estado del filtro para guardar `id` en vez de `label`.

### Fase 2 - Coherencia de datos mostrados
1. Dejar de truncar silenciosamente colores a 14; si se limita por UX, agregar "ver mas".
2. Evitar depender de solo los primeros 48 para color real:
   - o subir limite dinamico por viewport/paginacion,
   - o enriquecer en server antes de render.
3. Usar `label` solo para UI; usar `id` para match de filtro.

### Fase 3 - Swatch confiable
1. Prioridad de color visual:
   - `COLOR_HEX` valido del item
   - mapeo por catalogo activo (`PRODUCTO_COLOR_CONSULTA_ACTIVO_WEB`)
   - fallback controlado neutral (no hash pseudo-aleatorio)
2. Cuando no exista color real confiable, mostrar estado "sin color definido" en vez de simular.

### Fase 4 - Simplificar
1. Eliminar caminos duplicados de parseo de color en `home` y `productService`.
2. Reusar un unico helper compartido para evitar divergencias futuras.

## Criterios de aceptacion
1. Si dos variantes comparten `COLOR_ID`, deben mapear al mismo filtro.
2. Un color visible en item debe existir en opciones de filtro (sin quedar fuera por truncado oculto).
3. Seleccionar un color debe devolver solo items con ese color real canonico.
4. No mostrar swatch engañoso cuando no hay dato real de color.

## Riesgos y mitigacion
1. Riesgo: Cambios en estructura actual de `colorOptions` afectan componentes existentes.
   - Mitigacion: introducir estructura nueva de forma aditiva y migrar por etapas.
2. Riesgo: costo de llamadas detalle por item.
   - Mitigacion: priorizar enriquecimiento server-side o cache por lote.

