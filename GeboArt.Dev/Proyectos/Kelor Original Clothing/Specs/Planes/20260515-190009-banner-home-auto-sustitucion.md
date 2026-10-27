---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Banner Home auto-sustitucion por existencia

Fecha: 2026-05-15
Ruta objetivo: /Ecommerce/Ecommerce_Contenido - Banner Home

## Objetivo
Permitir configurar mas de 5 codigos en backend y publicar maximo 5 banners de producto con existencia, sustituyendo automaticamente agotados por los siguientes candidatos segun orden configurado.

## Alcance
- backend/CapaPresentacionTienda/Controllers/PublicController.cs
- frontend/components/BannerGallery.tsx
- backend/README.TECNICO.md
- frontend/README.TECNICO.md

## Cambios
1. Expandir pool de codigos para HOME_BANNER_PRODUCT_CODES (sin corte inicial a 5).
2. Filtrar en backend productos no publicables (sin existencia) antes del armado de galeria.
3. Limitar salida del slide de productos a maximo 5 y del slide de categorias a maximo 5.
4. Agregar traza de SKUs excluidos por falta de existencia o no encontrados.
5. Eliminar fallback visual de gallery en frontend para respetar regla de ocultar sin existencia.
6. Mantener comportamiento UI estable: 0 slides => null; 1 slide => sin controles; >1 => acordeon normal.

## Criterios de aceptacion
- Admin puede guardar mas de 5 codigos sin romper API.
- GET /api/public/banners retorna maximo 5 productos validos.
- Si un SKU se agota, otro SKU posterior configurado lo sustituye automaticamente.
- Si no hay productos validos, BannerGallery no renderiza bloque.
- Logs incluyen codigos excluidos para monitoreo.
