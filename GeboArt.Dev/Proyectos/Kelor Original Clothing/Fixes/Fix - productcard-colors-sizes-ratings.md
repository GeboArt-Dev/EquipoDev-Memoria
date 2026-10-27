---
tags: [kelor, fix]
origen: "docs/fixes/productcard-colors-sizes-ratings.md"
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: Carga Colores Tallas y Rating ProductCard

- **Fecha**: 2026-10-20
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
`useProductCard` bloqueaba incondicionalmente el `IntersectionObserver` cuando `minRating` era indefinido, impidiendo que las tarjetas de portada solicitaran su resumen por lotes. En consecuencia, `displayColorOptions` quedaba en arreglo vacío al ignorar `product.colorOptions` y tags, `displaySizeOptions` carecía de inferencia de tallas canónicas desde el título, y las estrellas no se calculaban, mostrando perpetuamente "Sin calificaciones".

## 2. Parche Aplicado
- **Archivos modificados**:
  - `frontend/src/hooks/useProductCard.ts`: Desbloqueo del registro de `IntersectionObserver` para encolar resúmenes diferidos a cualquier tarjeta visible en pantalla.
  - `frontend/components/home/ProductCard.tsx`: Integración de fallbacks inmediatos para colores (`colorOptions` y `tag` con `resolveColorHex`), tallas (`inferSizesFromTitle`) y propagación íntegra de calificaciones.
  - `frontend/src/lib/color-swatch.ts`: Expansión del catálogo de nombres de colores conocidos y exportación de `isKnownColorName`.
  - `frontend/src/lib/size-label.ts`: Creación y exportación del helper `inferSizesFromTitle` para detección de tallas canónicas (ej. "OS", "S", "M", "L", "XL", "Unica").
  - `README.md`: Documentación técnica de las funciones y decisiones de diseño implementadas.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `frontend/__tests__/components/product-card-colors-sizes-ratings-regression.test.tsx`
- **Comprobación**: Validación de 5 escenarios: ejecución del observer sin rating previo, renderizado de colores con `colorOptions`, soporte de tag de color, inferencia de talla canónica "OS" desde el título y renderizado de estrellas y puntuación de calificación.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `npm test --prefix frontend` && `npm run build --prefix frontend`
- **Resultado**: APROBADO (0 fallos, 37 suites y 136 tests en verde, compilación en Turbopack exitosa)
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (0 vulnerabilidades OWASP, sin secretos expuestos)

---
Proyecto: [[KOC]]
