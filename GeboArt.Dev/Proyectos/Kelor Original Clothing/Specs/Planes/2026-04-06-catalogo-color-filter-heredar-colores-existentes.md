---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-04-06 - Heredar colores existentes en filtro de catalogo

## Objetivo
Hacer que el filtro de color herede la semantica del catalogo de colores existente (CODIGO_ID/CODIGO/DESCRIPCION) para mantener coherencia visual.

## Explore
- Revisado useColorCatalog + color-swatch.
- Detectado: solo resuelve por nombre/hex, no por id/codigo numerico.

## Plan
1. Extender util de color para construir mapa alias por CODIGO_ID/CODIGO -> DESCRIPCION.
2. Extender resolveColorLabel para usar alias map antes de fallback.
3. Actualizar useColorCatalog para exponer resolucion con alias.
4. Mantener CatalogCollectionView usando resolveColorLabel/resolveColorHex (sin romper filtros).
5. Validar lint/build y subir.
